<?php

namespace App\Console\Commands;

use App\Services\InvestmintCompanyProfit;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ImportCompanyProfits extends Command
{
    protected $signature = 'moex:import-profits {tickers?* : Тикеры MOEX}';

    protected $description = 'Обновить открытую годовую чистую прибыль по МСФО из Инвестминта';

    public function handle(InvestmintCompanyProfit $source): int
    {
        $lock = Cache::lock('moex:import-profits', 600);
        if (! $lock->get()) {
            $this->warn('Импорт отчётности уже выполняется.');

            return self::SUCCESS;
        }

        try {
            $now = now();
            DB::table('sources')->insertOrIgnore([
                'code' => 'investmint-reports',
                'name' => 'Инвестминт — отчётность',
                'base_url' => 'https://investmint.ru/',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $sourceId = DB::table('sources')->where('code', 'investmint-reports')->value('id');
            $tickers = array_map(strtoupper(...), $this->argument('tickers'));
            $listings = $this->listings($sourceId, $tickers);
            if ($listings->isEmpty() && $tickers !== []) {
                $this->error('Указанные тикеры отсутствуют в базе.');

                return self::INVALID;
            }

            foreach ($listings as $listing) {
                if (! $this->import($source, $sourceId, $listing->company_id, $listing->ticker)) {
                    $this->warn('Инвестминт не ответил. Сохранённая отчётность доступна.');

                    return self::FAILURE;
                }
            }

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }

    private function listings(int $sourceId, array $tickers): Collection
    {
        $latestAttempts = DB::table('import_runs')
            ->where('source_id', $sourceId)
            ->where('dataset', 'annual_profit')
            ->selectRaw("scope->>'company_id' as company_key, max(started_at) as last_attempt")
            ->groupByRaw("scope->>'company_id'");

        return DB::table('instrument_listings as listing')
            ->join('instruments as instrument', 'instrument.id', '=', 'listing.instrument_id')
            ->leftJoinSub($latestAttempts, 'attempts', 'attempts.company_key', '=', DB::raw('CAST(instrument.company_id AS text)'))
            ->where('listing.exchange', 'MOEX')
            ->where('listing.board', 'TQBR')
            ->whereNull('listing.valid_to')
            ->when($tickers !== [], fn ($query) => $query->whereIn('listing.ticker', $tickers))
            ->select('instrument.company_id', 'listing.ticker', 'attempts.last_attempt')
            ->selectRaw("CASE WHEN instrument.kind = 'common_share' THEN 0 ELSE 1 END AS priority")
            ->orderByRaw('attempts.last_attempt ASC NULLS FIRST')
            ->orderBy('priority')
            ->orderBy('listing.ticker')
            ->orderByDesc('listing.valid_from')
            ->get()
            ->unique('company_id')
            ->take($tickers === [] ? 15 : count($tickers));
    }

    private function import(InvestmintCompanyProfit $source, int $sourceId, int $companyId, string $ticker): bool
    {
        $runId = DB::table('import_runs')->insertGetId([
            'source_id' => $sourceId,
            'dataset' => 'annual_profit',
            'scope' => json_encode(['company_id' => $companyId, 'ticker' => $ticker], JSON_THROW_ON_ERROR),
            'status' => 'running',
        ]);

        try {
            $report = $source->annualHistory($ticker);
            $now = now();
            $rows = [];
            foreach ($report['points'] as $point) {
                if ($point['netProfitRub'] !== null) {
                    $rows[] = [
                        'company_id' => $companyId,
                        'year' => $point['year'],
                        'net_profit_rub' => $point['netProfitRub'],
                        'source_url' => $source->sourceUrl($ticker),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            $failed = $report['status'] === 'unavailable';
            DB::transaction(function () use ($report, $rows, $runId, $failed, $now): void {
                DB::table('company_annual_profits')->upsert($rows, ['company_id', 'year'], [
                    'net_profit_rub', 'source_url', 'updated_at',
                ]);
                DB::table('import_runs')->where('id', $runId)->update([
                    'status' => $failed ? 'failed' : 'succeeded',
                    'finished_at' => $now,
                    'counts' => json_encode(['status' => $report['status'], 'received' => count($rows)], JSON_THROW_ON_ERROR),
                    'error' => $failed ? $report['error'] : null,
                ]);
            });

            $this->line($ticker.' — '.$report['status'].' ('.count($rows).' значений)');

            return ! $failed;
        } catch (Throwable $exception) {
            DB::table('import_runs')->where('id', $runId)->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error' => 'Ошибка обработки отчётности.',
            ]);

            throw $exception;
        }
    }
}
