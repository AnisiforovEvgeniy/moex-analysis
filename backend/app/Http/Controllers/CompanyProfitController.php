<?php

namespace App\Http\Controllers;

use App\Services\BigCapitalCompanyProfit;
use App\Services\CompanyDisplayName;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

final class CompanyProfitController extends Controller
{
    public function __invoke(string $ticker): JsonResponse
    {
        $ticker = strtoupper($ticker);
        $company = DB::table('instrument_listings as listing')
            ->join('instruments as instrument', 'instrument.id', '=', 'listing.instrument_id')
            ->join('companies as company', 'company.id', '=', 'instrument.company_id')
            ->where('listing.exchange', 'MOEX')
            ->where('listing.board', 'TQBR')
            ->where('listing.ticker', $ticker)
            ->orderByDesc('listing.valid_from')
            ->orderByDesc('listing.id')
            ->first(['company.id', 'company.name', 'instrument.kind']);

        abort_if($company === null, 404);

        $lastYear = now('Europe/Moscow')->year - 1;
        $reports = DB::table('company_annual_profits')
            ->where('company_id', $company->id)
            ->where('year', '<=', $lastYear)
            ->orderByDesc('year')
            ->get(['year', 'net_profit_rub', 'source_url']);
        $preferredReport = $reports->first(fn ($report) => str_starts_with($report->source_url, BigCapitalCompanyProfit::CATALOG_URL));
        $sourceUrl = ($preferredReport ?? $reports->first())?->source_url ?? BigCapitalCompanyProfit::CATALOG_URL;
        $profits = $reports->where('source_url', $sourceUrl)->pluck('net_profit_rub', 'year');
        $firstYear = min($lastYear - 4, $profits->keys()->min() ?? $lastYear);

        return response()->json([
            'ticker' => $ticker,
            'companyShortName' => CompanyDisplayName::format($ticker, $company->name, $company->kind),
            'sourceUrl' => $sourceUrl,
            'status' => $profits->isEmpty() ? 'missing' : 'available',
            'points' => array_map(static fn (int $year): array => [
                'year' => $year,
                'netProfitRub' => isset($profits[$year]) ? (float) $profits[$year] : null,
            ], range($firstYear, $lastYear)),
        ]);
    }
}
