<?php

namespace App\Console\Commands;

use App\Services\BigCapitalCompanyProfit;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class ImportCompanyProfits extends Command
{
    protected $signature = 'moex:import-profits {tickers?* : Тикеры MOEX} {--all : Вся доступная годовая отчётность МСФО}';

    protected $description = 'Обновить открытую годовую чистую прибыль по МСФО из BigCapital';

    public function handle(BigCapitalCompanyProfit $source): int
    {
        $tickers = array_map(strtoupper(...), $this->argument('tickers'));
        if ($tickers !== [] && $this->option('all')) {
            $this->error('Укажите тикеры или флаг --all.');

            return self::INVALID;
        }

        $lock = Cache::lock('moex:import-profits', 3600);
        if (! $lock->get()) {
            $this->warn('Импорт отчётности уже выполняется.');

            return self::SUCCESS;
        }

        try {
            try {
                $catalog = $source->ifrsCatalog();
            } catch (RuntimeException $exception) {
                $this->error($exception->getMessage());

                return self::FAILURE;
            }

            $now = now();
            DB::table('sources')->insertOrIgnore([
                'code' => 'bigcapital-reports',
                'name' => 'BigCapital — отчётность МСФО',
                'base_url' => BigCapitalCompanyProfit::CATALOG_URL,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $sourceId = DB::table('sources')->where('code', 'bigcapital-reports')->value('id');
            $limit = $tickers === [] && ! $this->option('all') ? 15 : null;
            $listings = $this->listings($sourceId, $tickers, array_keys($catalog), $limit);
            $this->info('Компаний в выборке BigCapital: '.$listings->count().'.');
            if ($listings->isEmpty() && $tickers !== []) {
                $this->error('В справочнике нет подходящих компаний с отчётностью МСФО BigCapital.');

                return self::INVALID;
            }

            foreach ($listings as $listing) {
                if (! $this->import($source, $sourceId, $listing->company_id, $listing->ticker, $catalog[$listing->ticker])) {
                    $this->warn('Импорт BigCapital прерван. Сохранённая отчётность доступна.');

                    return self::FAILURE;
                }
            }

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }

    private function listings(int $sourceId, array $tickers, array $availableTickers, ?int $limit): Collection
    {
        $latestAttempts = DB::table('import_runs')
            ->where('source_id', $sourceId)
            ->where('dataset', 'annual_profit')
            ->selectRaw("scope->>'company_id' as company_key, max(started_at) as last_attempt")
            ->groupByRaw("scope->>'company_id'");

        $activeListings = DB::table('instrument_listings as listing')
            ->join('instruments as instrument', 'instrument.id', '=', 'listing.instrument_id')
            ->where('listing.exchange', 'MOEX')
            ->where('listing.board', 'TQBR')
            ->whereNull('listing.valid_to');

        $requestedCompanies = (clone $activeListings)->whereIn('listing.ticker', $tickers)->select('instrument.company_id');

        return $activeListings
            ->leftJoinSub($latestAttempts, 'attempts', 'attempts.company_key', '=', DB::raw('CAST(instrument.company_id AS text)'))
            ->whereIn('listing.ticker', $availableTickers)
            ->when($tickers !== [], fn ($query) => $query->whereIn('instrument.company_id', $requestedCompanies))
            ->select('instrument.company_id', 'listing.ticker', 'attempts.last_attempt')
            ->selectRaw("CASE WHEN instrument.kind = 'common_share' THEN 0 ELSE 1 END AS priority")
            ->orderByRaw('attempts.last_attempt ASC NULLS FIRST')
            ->orderBy('priority')
            ->orderBy('listing.ticker')
            ->orderByDesc('listing.valid_from')
            ->get()
            ->unique('company_id')
            ->when($limit !== null, fn (Collection $listings) => $listings->take($limit));
    }

    private function import(BigCapitalCompanyProfit $source, int $sourceId, int $companyId, string $ticker, string $slug): bool
    {
        $runId = DB::table('import_runs')->insertGetId([
            'source_id' => $sourceId,
            'dataset' => 'annual_profit',
            'scope' => json_encode(['company_id' => $companyId, 'ticker' => $ticker], JSON_THROW_ON_ERROR),
            'status' => 'running',
        ]);

        try {
            $report = $source->annualHistory($slug);
            $sourceUrl = $source->sourceUrl($slug);
            $now = now();
            $rows = [];
            foreach ($report['points'] as $point) {
                $rows[] = [
                    'company_id' => $companyId,
                    'year' => $point['year'],
                    'net_profit_rub' => $point['netProfitRub'],
                    'source_url' => $sourceUrl,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $failed = $report['status'] === 'unavailable';
            DB::transaction(function () use ($report, $rows, $runId, $failed): void {
                DB::table('company_annual_profits')->upsert($rows, ['company_id', 'year'], [
                    'net_profit_rub', 'source_url', 'updated_at',
                ]);
                DB::table('import_runs')->where('id', $runId)->update([
                    'status' => $failed ? 'failed' : 'succeeded',
                    'finished_at' => DB::raw('CURRENT_TIMESTAMP'),
                    'counts' => json_encode(['status' => $report['status'], 'received' => count($rows)], JSON_THROW_ON_ERROR),
                    'error' => $failed ? $report['error'] : null,
                ]);
            });

            if ($failed) {
                $this->error($ticker.' — '.$report['error']);
            }

            $this->line($ticker.' — '.$report['status'].' ('.count($rows).' значений)');

            return ! $failed;
        } catch (Throwable $exception) {
            DB::table('import_runs')->where('id', $runId)->update([
                'status' => 'failed',
                'finished_at' => DB::raw('CURRENT_TIMESTAMP'),
                'error' => 'Ошибка обработки отчётности.',
            ]);

            throw $exception;
        }
    }
}
