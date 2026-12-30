<?php

namespace App\Console\Commands;

use App\Services\MarketHistoryImport;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class ImportMoexHistory extends Command
{
    protected $signature = 'moex:import {tickers?* : Тикеры MOEX} {--market : Акции и депозитарные расписки TQBR} {--only= : Набор данных, prices или dividends} {--from= : Начало, YYYY-MM-DD} {--till= : Конец, YYYY-MM-DD} {--incremental : Догрузить свечи с контрольным повтором последних 7 дней}';

    protected $description = 'Загрузить котировки ISS и дивиденды Инвестминт в PostgreSQL';

    public function handle(MarketHistoryImport $import): int
    {
        require_once base_path('scripts/MoexMarketSources.php');

        $tickers = array_unique(array_map(strtoupper(...), $this->argument('tickers')));
        $market = (bool) $this->option('market');
        $only = $this->option('only');
        if ($only !== null && ! in_array($only, ['prices', 'dividends'], true)) {
            $this->error('Укажите --only=prices или --only=dividends.');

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

        $yesterday = new DateTimeImmutable('yesterday', new DateTimeZone('Europe/Moscow'))->format('Y-m-d');
        try {
            $from = $this->option('from') === null ? null : \isoDate($this->option('from'));
            $till = \isoDate($this->option('till') ?? $yesterday);
        } catch (\InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::INVALID;
        }

        if ($till > $yesterday || ($from !== null && $from > $till)) {
            $this->error('Укажите завершённый диапазон до вчерашнего дня включительно по Москве.');

            return self::INVALID;
        }

        $lock = Cache::lock('moex:market-history-import', 14400);
        if (! $lock->get()) {
            $this->warn('Другой импорт MOEX уже выполняется.');

            return self::FAILURE;
        }

        try {
            if ($market) {
                try {
                    $tickers = $only === 'prices' ? $this->marketTickers() : $this->marketBatch();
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
                foreach ($import->import($ticker, $from, $till, (bool) $this->option('incremental'), $only) as $dataset => $result) {
                    $summary = "{$ticker} {$dataset} #{$result['run']}";
                    if ($result['status'] === 'failed') {
                        $failed = true;
                        $this->error($summary.' — '.$result['error']);
                        if ($dataset === 'dividends' && str_contains($result['error'], 'HTTP 429')) {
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
    private function marketBatch(): array
    {
        $runs = DB::table('import_runs')
            ->where('dataset', 'dividends')
            ->whereIn('source_id', DB::table('sources')->select('id')->where('code', 'investmint'));
        $now = now()->toImmutable();
        $hourly = (clone $runs)->where('started_at', '>=', $now->subHour())->count();
        $daily = (clone $runs)->where('started_at', '>=', $now->subDay())->count();
        $limit = min(15, 18 - $hourly, 28 - $daily);
        if ($limit <= 0) {
            $this->info('Бюджет запросов Инвестминта на текущий период использован.');

            return [];
        }

        $tickers = $this->marketTickers();

        $lastAttempts = $runs->selectRaw("scope->>'ticker' as ticker, max(started_at) as last_attempt")
            ->groupByRaw("scope->>'ticker'")
            ->pluck('last_attempt', 'ticker');
        usort($tickers, static fn (string $a, string $b): int => strcmp($lastAttempts[$a] ?? '', $lastAttempts[$b] ?? '') ?: strcmp($a, $b));
        $batch = array_slice($tickers, 0, $limit);
        $this->info('Найдено бумаг TQBR: '.count($tickers).'. В текущей партии: '.count($batch).'.');

        return $batch;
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
