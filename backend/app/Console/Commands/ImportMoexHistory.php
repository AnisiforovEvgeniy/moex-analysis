<?php

namespace App\Console\Commands;

use App\Services\MarketHistoryImport;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

final class ImportMoexHistory extends Command
{
    protected $signature = 'moex:import {tickers* : Тикеры MOEX} {--from= : Начало, YYYY-MM-DD} {--till= : Конец, YYYY-MM-DD} {--incremental : Догрузить свечи с контрольным повтором последних 7 дней}';

    protected $description = 'Загрузить котировки ISS и дивиденды Инвестминт в PostgreSQL';

    public function handle(MarketHistoryImport $import): int
    {
        require_once base_path('scripts/MoexMarketSources.php');

        $tickers = array_unique(array_map(strtoupper(...), $this->argument('tickers')));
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

        $lock = Cache::lock('moex:market-history-import', 1800);
        if (! $lock->get()) {
            $this->warn('Другой импорт MOEX уже выполняется.');

            return self::FAILURE;
        }

        try {
            $failed = false;
            foreach ($tickers as $ticker) {
                foreach ($import->import($ticker, $from, $till, (bool) $this->option('incremental')) as $dataset => $result) {
                    $summary = "{$ticker} {$dataset} #{$result['run']}";
                    if ($result['status'] === 'failed') {
                        $failed = true;
                        $this->error($summary.' — '.$result['error']);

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
}
