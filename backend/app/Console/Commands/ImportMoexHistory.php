<?php

namespace App\Console\Commands;

use App\Services\MarketHistoryImport;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use JsonException;
use RuntimeException;

final class ImportMoexHistory extends Command
{
    protected $signature = 'moex:import {tickers?* : Тикеры MOEX} {--market : Акции и депозитарные расписки TQBR} {--only= : Набор данных, prices, dividends или upcoming} {--from= : Начало, YYYY-MM-DD} {--till= : Конец, YYYY-MM-DD} {--incremental : Догрузить свечи с контрольным повтором последних 7 дней} {--upcoming-file= : Локальный JSON с ранее полученными ответами Инвестминта}';

    protected $description = 'Загрузить котировки ISS и дивиденды Инвестминт в PostgreSQL';

    public function handle(MarketHistoryImport $import): int
    {
        require_once base_path('scripts/MoexMarketSources.php');

        $tickers = array_unique(array_map(strtoupper(...), $this->argument('tickers')));
        $market = (bool) $this->option('market');
        $only = $this->option('only');
        if ($only !== null && ! in_array($only, ['prices', 'dividends', 'upcoming'], true)) {
            $this->error('Укажите --only=prices, --only=dividends или --only=upcoming.');

            return self::INVALID;
        }

        if ($market === ($tickers !== [])) {
            $this->error('Укажите тикеры или флаг --market.');

            return self::INVALID;
        }

        foreach ($tickers as $ticker) {
            if (! preg_match('/\A[A-Z0-9][A-Z0-9._-]{0,35}\z/', $ticker)) {
                $this->error("Недопустимый тикер: {$ticker}");

                return self::INVALID;
            }
        }

        $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Moscow'));
        $yesterday = $today->modify('-1 day')->format('Y-m-d');
        $upcoming = $only === 'upcoming';
        try {
            $from = $this->option('from') === null
                ? ($upcoming ? $today->format('Y-m-d') : null)
                : \isoDate($this->option('from'));
            $defaultTill = $upcoming ? ($today->format('Y') + 1).'-12-31' : $yesterday;
            $till = \isoDate($this->option('till') ?? $defaultTill);
        } catch (\InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::INVALID;
        }

        if (($from !== null && $from > $till) || (! $upcoming && $till > $yesterday)
            || ($upcoming && $from < $today->format('Y-m-d'))) {
            $this->error($upcoming
                ? 'Укажите диапазон объявленных выплат начиная с сегодняшнего дня по Москве.'
                : 'Укажите завершённый диапазон до вчерашнего дня включительно по Москве.');

            return self::INVALID;
        }

        $payloads = [];
        if (($file = $this->option('upcoming-file')) !== null) {
            if (! $upcoming || $market || ! is_file($file) || ! is_readable($file)) {
                $this->error('Файл ответов используйте с явными тикерами и --only=upcoming.');

                return self::INVALID;
            }

            try {
                $payloads = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $this->error('Файл ответов не содержит корректный JSON.');

                return self::INVALID;
            }

            foreach ($tickers as $ticker) {
                if (! is_array($payloads[$ticker] ?? null)) {
                    $this->error("В файле нет ответа для {$ticker}.");

                    return self::INVALID;
                }
            }
        }

        $lock = Cache::lock('moex:market-history-import', 14400);
        if (! $lock->get()) {
            $this->warn('Другой импорт MOEX уже выполняется.');

            return self::FAILURE;
        }

        try {
            if ($market) {
                try {
                    $tickers = $only === 'prices' ? $this->marketTickers() : $this->marketBatch($upcoming);
                    if ($only === 'prices') {
                        $this->info('Найдено бумаг TQBR: '.count($tickers).'.');
                    }
                } catch (RuntimeException $exception) {
                    $this->error($exception->getMessage());

                    return self::FAILURE;
                }
            }

            $failed = false;
            foreach ($tickers as $ticker) {
                foreach ($import->import($ticker, $from, $till, (bool) $this->option('incremental'), $only, $payloads[$ticker] ?? null) as $dataset => $result) {
                    $summary = "{$ticker} {$dataset} #{$result['run']}";
                    if ($result['status'] === 'failed') {
                        $failed = true;
                        $this->error($summary.' — '.$result['error']);
                        if ($dataset !== 'prices_daily' && (str_contains($result['error'], 'HTTP 429') || str_contains($result['error'], 'rate_limited'))) {
                            $this->warn('Инвестминт исчерпал лимит. Оставшиеся бумаги будут доступны для следующей партии.');

                            return self::FAILURE;
                        }

                        continue;
                    }
                    $this->info($summary." — получено {$result['received']}, добавлено {$result['inserted']}, обновлено {$result['updated']}, без изменений {$result['unchanged']}");
                }
            }

            return $failed ? self::FAILURE : self::SUCCESS;
        } finally {
            $lock->release();
        }
    }

    /** @return list<string> */
    private function marketBatch(bool $upcoming): array
    {
        $runs = DB::table('import_runs')
            ->whereIn('dataset', ['dividends', 'dividends_upcoming'])
            ->whereIn('source_id', DB::table('sources')->select('id')->whereIn('code', ['investmint', 'investmint-upcoming']));
        $now = now()->toImmutable();
        $networkRuns = (clone $runs)->whereRaw("COALESCE(scope->>'replay', 'false') = 'false'");
        $hourly = (clone $networkRuns)->where('started_at', '>=', $now->subHour())->count();
        $daily = $networkRuns->where('started_at', '>=', $now->subDay())->count();
        $limit = min(15, 18 - $hourly, 28 - $daily);
        if ($limit <= 0) {
            $this->info('Бюджет запросов Инвестминта на текущий период использован.');

            return [];
        }

        $tickers = $upcoming ? [] : $this->storedMarketTickers();
        if ($tickers === []) {
            $tickers = $this->marketTickers();
        }

        $lastAttempts = $runs->where('dataset', $upcoming ? 'dividends_upcoming' : 'dividends')->selectRaw("scope->>'ticker' as ticker, max(started_at) as last_attempt")
            ->groupByRaw("scope->>'ticker'")
            ->pluck('last_attempt', 'ticker');
        usort($tickers, static fn (string $a, string $b): int => strcmp($lastAttempts[$a] ?? '', $lastAttempts[$b] ?? '') ?: strcmp($a, $b));
        $batch = array_slice($tickers, 0, $limit);
        $this->info('Найдено бумаг TQBR: '.count($tickers).'. В текущей партии: '.count($batch).'.');

        return $batch;
    }

    /** @return list<string> */
    private function storedMarketTickers(): array
    {
        return DB::table('instrument_listings as listing')
            ->join('instruments as instrument', 'instrument.id', '=', 'listing.instrument_id')
            ->where(['listing.exchange' => 'MOEX', 'listing.board' => 'TQBR'])
            ->whereNull('listing.valid_to')
            ->where('listing.valid_from', '<=', now('Europe/Moscow')->toDateString())
            ->whereNotNull('instrument.isin')
            ->whereIn('instrument.kind', ['common_share', 'preferred_share', 'depositary_receipt'])
            ->pluck('listing.ticker')
            ->all();
    }

    /** @return list<string> */
    private function marketTickers(): array
    {
        $securities = \issRows('/engines/stock/markets/shares/boards/TQBR/securities.json', 'securities', [
            'securities.columns' => 'SECID,SECTYPE',
        ]);
        $tickers = collect($securities)
            ->filter(static fn (array $security): bool => in_array((string) $security['SECTYPE'], ['1', '2', 'D'], true))
            ->pluck('SECID')
            ->filter(static fn (mixed $ticker): bool => is_string($ticker) && preg_match('/\A[A-Z0-9][A-Z0-9._-]{0,35}\z/', $ticker) === 1)
            ->unique()
            ->values()
            ->all();
        if ($tickers === []) {
            throw new RuntimeException('Каталог ISS TQBR не вернул тикеры акций и депозитарных расписок.');
        }

        return $tickers;
    }
}
