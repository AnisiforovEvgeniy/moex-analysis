<?php

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

final class DividendHistory
{
    public const array SORT_FIELDS = ['ticker', 'company', 'exDate', 'amount', 'yieldPercent', 'gapClosedDate', 'sessionsToClose'];

    public const array MATRIX_SORT_FIELDS = ['ticker', 'company', 'paymentStreak', 'yieldPercent', 'exDate', 'sessionsToClose'];

    public const array MATRIX_SHARE_TYPES = ['common_share', 'preferred_share'];

    private const array SQL_SORT_COLUMNS = ['ticker' => 'listing.ticker', 'amount' => 'dividend.amount'];

    /** @param array{ticker?: string, date_from?: string, date_to?: string, ex_year?: int, per_page?: int, sort?: string, direction?: 'asc'|'desc'} $filters */
    public function page(array $filters): LengthAwarePaginator
    {
        $sort = $filters['sort'] ?? null;
        $direction = $filters['direction'] ?? 'desc';
        $sqlColumn = $sort === null ? null : (self::SQL_SORT_COLUMNS[$sort] ?? null);
        $query = $this->dividendsQuery()
            ->when(isset($filters['ticker']), fn ($query) => $query->where('listing.ticker', $filters['ticker']))
            ->when(isset($filters['date_from']), fn ($query) => $query->where('dividend.record_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn ($query) => $query->where('dividend.record_date', '<=', $filters['date_to']))
            ->when($sqlColumn !== null, fn ($query) => $query->orderBy($sqlColumn, $direction))
            ->orderByDesc('dividend.record_date')
            ->orderByDesc('dividend.id')
            ->orderBy('listing.id')
            ->select([
                'dividend.id', 'listing.id as listing_id', 'listing.ticker', 'company.name as company', 'instrument.kind',
                'dividend.period', 'dividend.record_date', 'dividend.last_buy_date',
                'dividend.amount', 'dividend.currency', 'dividend.status',
            ]);

        $perPage = $filters['per_page'] ?? 100;
        $year = isset($filters['ex_year']) ? (string) $filters['ex_year'] : null;
        $sortInMemory = $sort !== null && $sqlColumn === null;
        if ($year === null && ! $sortInMemory) {
            $page = $query->paginate($perPage)->withQueryString();

            return $page->setCollection($this->withGapData($page->getCollection()));
        }

        if ($year !== null) {
            $this->restrictToYearCandidates($query, $year);
        }

        $matches = $query->get();
        $needsGapData = $year !== null || ($sortInMemory && $sort !== 'company');
        if ($needsGapData) {
            $matches = $this->withGapData($matches);
        }
        if ($year !== null) {
            $matches = $matches
                ->filter(static fn (stdClass $row): bool => str_starts_with($row->gap['exDate'] ?? '', $year.'-'))
                ->values();
        }
        if ($sortInMemory) {
            $matches = $this->sortDividends($matches, $sort, $direction);
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $rows = $matches->forPage($page, $perPage)->values();

        return (new LengthAwarePaginator($needsGapData ? $rows : $this->withGapData($rows), $matches->count(), $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ]))->withQueryString();
    }

    /** @param array{ticker?: string, share_type?: string, per_page?: int, sort?: string, sort_year?: int, direction?: 'asc'|'desc', sorts?: list<array{field: string, direction: 'asc'|'desc', year?: int}>} $filters */
    public function matrix(array $filters): LengthAwarePaginator
    {
        $issuers = $this->matrixInstruments($filters);
        $payouts = $this->dividendsQuery()
            ->whereIn('listing.id', $issuers->pluck('listing_id'))
            ->orderByDesc('dividend.record_date')
            ->orderByDesc('dividend.id')
            ->get([
                'dividend.id', 'listing.id as listing_id', 'listing.ticker',
                'dividend.record_date', 'dividend.last_buy_date', 'dividend.amount', 'dividend.currency',
            ]);

        $sorts = $filters['sorts'] ?? [[
            'field' => $filters['sort'] ?? 'paymentStreak',
            'direction' => $filters['direction'] ?? (isset($filters['sort']) ? 'asc' : 'desc'),
            'year' => $filters['sort_year'] ?? null,
        ]];
        $sortByPayout = collect($sorts)->contains(static fn (array $sort): bool => in_array($sort['field'], ['yieldPercent', 'exDate', 'sessionsToClose'], true));
        if ($sortByPayout) {
            $payouts = $this->withGapData($payouts);
        }

        $byTicker = $payouts->groupBy('ticker');
        $streaks = $issuers->map(static fn (stdClass $issuer): array => self::paymentStreak($byTicker->get($issuer->ticker, collect())));
        $sortValues = $issuers->map(static function (stdClass $issuer) use ($byTicker, $sorts, $sortByPayout, $streaks): array {
            $latestByYear = $sortByPayout
                ? $byTicker->get($issuer->ticker, collect())->filter(static fn (stdClass $row): bool => $row->gap['exDate'] !== null)
                    ->sortBy('gap.exDate')->keyBy(static fn (stdClass $row): string => substr($row->gap['exDate'], 0, 4))
                : collect();

            $values = [];
            foreach ($sorts as $sort) {
                $latest = $latestByYear->get($sort['year'] ?? '');
                $values[] = match ($sort['field']) {
                    'ticker' => $issuer->ticker,
                    'company' => str_replace('ё', 'е', mb_strtolower(CompanyDisplayName::format($issuer->ticker, $issuer->company, $issuer->kind))),
                    'paymentStreak' => $streaks[$issuer->ticker]['years'],
                    'yieldPercent' => $latest?->yield_percent,
                    'exDate' => $latest?->gap['exDate'],
                    'sessionsToClose' => self::matrixSessionsToClose($latest?->gap),
                };
            }

            return $values;
        });

        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = $filters['per_page'] ?? 25;
        $tickers = $sortValues->sort(static function (array $a, array $b) use ($sorts): int {
            foreach ($sorts as $key => $sort) {
                $comparison = self::compareValues($a[$key], $b[$key], $sort['direction']);
                if ($comparison !== 0) {
                    return $comparison;
                }
            }

            return 0;
        })->keys()->forPage($page, $perPage);
        if (! $sortByPayout) {
            $this->withGapData($byTicker->only($tickers->all())->collapse());
        }

        $rows = $tickers->map(static function (string $ticker) use ($byTicker, $streaks, $issuers): array {
            $payments = $byTicker->get($ticker, collect());
            $issuer = $issuers[$ticker];

            return [
                'ticker' => $ticker,
                'kind' => $issuer->kind,
                'companyShortName' => CompanyDisplayName::format($ticker, $issuer->company, $issuer->kind),
                'paymentStreak' => $streaks[$ticker],
                'payments' => $payments
                    ->groupBy(static fn (stdClass $row): string => $row->gap['exDate'] === null ? 'undated' : substr($row->gap['exDate'], 0, 4))
                    ->map(static fn (Collection $year): array => $year
                        ->sortBy([['gap.exDate', 'asc'], ['record_date', 'asc'], ['id', 'asc']])
                        ->values()
                        ->map(static fn (stdClass $payment): array => [
                            'id' => (string) $payment->id,
                            'exDate' => $payment->gap['exDate'],
                            'recordDate' => $payment->record_date,
                            'yieldPercent' => $payment->yield_percent,
                            'amount' => (float) $payment->amount,
                            'currency' => $payment->currency,
                            'sessionsToClose' => self::matrixSessionsToClose($payment->gap),
                            'gapStatus' => $payment->gap['status'],
                            'gapClosedDate' => $payment->gap['closed'],
                            'pricesThrough' => $payment->prices_through,
                        ])->all())
                    ->toArray() ?: (object) [],
            ];
        })->values();

        return (new LengthAwarePaginator($rows, $issuers->count(), $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ]))->withQueryString();
    }

    /** @return array{years: int, from: ?int, through: ?int} */
    private static function paymentStreak(Collection $payments): array
    {
        if ($payments->isEmpty()) {
            return ['years' => 0, 'from' => null, 'through' => null];
        }

        $years = $payments->map(static fn (stdClass $row): int => (int) substr($row->record_date, 0, 4))
            ->unique()->sortDesc()->values();
        $through = $years->first();
        $from = $through;

        foreach ($years->skip(1) as $year) {
            if ($year !== $from - 1) {
                break;
            }

            $from = $year;
        }

        return ['years' => $through - $from + 1, 'from' => $from, 'through' => $through];
    }

    /** @param array{status: string, sessions: ?int}|null $gap */
    private static function matrixSessionsToClose(?array $gap): ?int
    {
        return ($gap['status'] ?? null) === 'no_gap' ? 0 : ($gap['sessions'] ?? null);
    }

    private static function compareValues(mixed $a, mixed $b, string $direction): int
    {
        if ($a === null || $b === null) {
            return (int) ($a === null) <=> (int) ($b === null);
        }

        return $direction === 'asc' ? $a <=> $b : $b <=> $a;
    }

    private function sortDividends(Collection $rows, string $sort, string $direction): Collection
    {
        $values = $rows->map(static fn (stdClass $row): mixed => match ($sort) {
            'company' => str_replace('ё', 'е', mb_strtolower(CompanyDisplayName::format($row->ticker, $row->company, $row->kind))),
            'exDate' => $row->gap['exDate'],
            'yieldPercent' => $row->yield_percent,
            'gapClosedDate' => $row->gap['closed'],
            'sessionsToClose' => $row->gap['sessions'],
        });

        $ordered = $values->sort(static fn (mixed $a, mixed $b): int => self::compareValues($a, $b, $direction));

        return $ordered->keys()->map(static fn (int $key): stdClass => $rows[$key]);
    }

    private function restrictToYearCandidates(Builder $query, string $year): void
    {
        $yearStart = new DateTimeImmutable($year.'-01-01');
        $yearEnd = new DateTimeImmutable($year.'-12-31');
        $buyDates = [$yearStart->modify('-7 days')->format('Y-m-d'), $yearEnd->format('Y-m-d')];
        $estimatedRegistryDates = [$buyDates[0], $yearEnd->modify('+14 days')->format('Y-m-d')];

        $query->where(function ($query) use ($buyDates, $estimatedRegistryDates): void {
            $query->whereBetween('dividend.last_buy_date', $buyDates)
                ->orWhere(function ($query) use ($estimatedRegistryDates): void {
                    $query->whereNull('dividend.last_buy_date')
                        ->whereBetween('dividend.record_date', $estimatedRegistryDates);
                });
        });
    }

    /** @return array{years: list<string>, hasUndated: bool, companies: list<array{ticker: string, company: string, companyShortName: string, kind: string}>} */
    public function filterOptions(): array
    {
        $dividends = $this->dividendsQuery()
            ->orderBy('listing.id')
            ->orderBy('dividend.id')
            ->get(['listing.id as listing_id', 'listing.ticker', 'company.name as company', 'instrument.kind',
                'dividend.record_date', 'dividend.last_buy_date', 'dividend.amount', 'dividend.currency']);

        $dates = $this->withGapData($dividends)->pluck('gap.exDate');
        $years = $dates
            ->filter()->map(static fn (string $date): string => substr($date, 0, 4))
            ->unique()->sortDesc()->values()->all();

        $companies = $this->matrixInstruments([])->values()
            ->map(static fn (stdClass $row): array => [
                'ticker' => $row->ticker,
                'company' => $row->company,
                'kind' => $row->kind,
                'companyShortName' => CompanyDisplayName::format($row->ticker, $row->company, $row->kind),
            ])->all();

        return ['years' => $years, 'hasUndated' => $dates->containsStrict(null), 'companies' => $companies];
    }

    private function matrixInstruments(array $filters): Collection
    {
        return $this->listedInstrumentsQuery()
            ->when(isset($filters['ticker']), fn (Builder $query) => $query->where('listing.ticker', $filters['ticker']))
            ->when(isset($filters['share_type']), fn (Builder $query) => $query->where('instrument.kind', $filters['share_type']))
            ->orderBy('listing.ticker')
            ->orderByDesc('listing.valid_from')
            ->orderByDesc('listing.id')
            ->get(['listing.id as listing_id', 'listing.ticker', 'company.name as company', 'instrument.kind'])
            ->unique('ticker')->keyBy('ticker');
    }

    private function listedInstrumentsQuery(): Builder
    {
        return DB::table('instrument_listings as listing')
            ->join('instruments as instrument', 'instrument.id', '=', 'listing.instrument_id')
            ->join('companies as company', 'company.id', '=', 'instrument.company_id')
            ->where('listing.exchange', 'MOEX')
            ->where('listing.board', 'TQBR')
            ->whereNull('listing.valid_to');
    }

    private function dividendsQuery(): Builder
    {
        return $this->listedInstrumentsQuery()
            ->join('dividends as dividend', 'dividend.instrument_id', '=', 'instrument.id')
            ->join('sources as source', 'source.id', '=', 'dividend.source_id')
            ->where('source.code', 'investmint')
            ->whereNotNull('dividend.record_date');
    }

    private function withGapData(Collection $dividends): Collection
    {
        $byListing = $dividends->groupBy('listing_id');
        foreach ($byListing->keys()->chunk(20) as $listings) {
            $this->calculateGapBatch($byListing->only($listings->all())->collapse());
        }

        return $dividends->values();
    }

    private function calculateGapBatch(Collection $dividends): void
    {

        $candles = DB::table('prices_daily as price')
            ->join('sources as source', 'source.id', '=', 'price.source_id')
            ->where('source.code', 'moex-iss')
            ->whereIn('price.instrument_listing_id', $dividends->pluck('listing_id')->unique()->all())
            ->orderBy('price.trade_date')
            ->get(['price.instrument_listing_id', 'price.trade_date', 'price.open', 'price.high', 'price.close'])
            ->groupBy('instrument_listing_id')
            ->map(static fn (Collection $rows): array => $rows
                ->mapWithKeys(static fn (stdClass $row): array => [$row->trade_date => (array) $row])->all());

        foreach ($dividends as $dividend) {
            $series = $candles->get($dividend->listing_id, []);
            $gap = DividendGap::calculate($dividend->record_date, $series, $dividend->last_buy_date);
            $dividend->gap = $gap;
            $dividend->prices_through = array_key_last($series);
            $dividend->yield_percent = $gap['base'] !== null && in_array($dividend->currency, ['RUB', 'SUR', 'RUR'], true)
                ? (float) $dividend->amount / $gap['base'] * 100
                : null;
        }
    }
}
