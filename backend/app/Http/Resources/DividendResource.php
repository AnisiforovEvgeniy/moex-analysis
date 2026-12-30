<?php

namespace App\Http\Resources;

use App\Services\CompanyDisplayName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class DividendResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $dividend = $this->resource;
        $gap = $dividend->gap;

        return [
            'id' => (string) $dividend->id,
            'ticker' => $dividend->ticker,
            'company' => $dividend->company,
            'companyShortName' => CompanyDisplayName::format($dividend->ticker, $dividend->company, $dividend->kind),
            'period' => $dividend->period,
            'recordDate' => $dividend->record_date,
            'amount' => (float) $dividend->amount,
            'currency' => $dividend->currency,
            'lastBuyDate' => $gap['lastBuy'],
            'lastBuyMethod' => $gap['method'],
            'exDate' => $gap['exDate'],
            'yieldPercent' => $dividend->yield_percent,
            'gapPercent' => $gap['gap'],
            'gapStatus' => $gap['status'],
            'gapClosedDate' => $gap['closed'],
            'sessionsToClose' => $gap['sessions'],
            'pricesThrough' => $dividend->prices_through,
        ];
    }
}
