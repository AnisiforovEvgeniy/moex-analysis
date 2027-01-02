<?php

namespace Tests\Feature;

use App\Services\BigCapitalCompanyProfit;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class BigCapitalCompanyProfitTest extends TestCase
{
    public function test_it_selects_ifrs_issuers_and_converts_annual_profit_to_rubles(): void
    {
        $lastYear = now('Europe/Moscow')->year - 1;
        Http::preventStrayRequests();
        Http::fake([
            BigCapitalCompanyProfit::CATALOG_URL => Http::response(<<<'HTML'
                <table><tbody>
                    <tr><td><a href="/moex/sber/">Sberbank</a></td><td>SBER</td><td>IFRS</td></tr>
                    <tr><td><a href="/moex/kmtz/">KMTZ</a></td><td>KMTZ</td><td>RAS</td></tr>
                </tbody></table>
                HTML),
            'https://bigcapital.org/data/moex/sber.json' => Http::response([
                'y' => [$lastYear - 3, $lastYear - 2, $lastYear - 1, $lastYear, $lastYear + 1],
                'ni' => [-1.25, null, 0, 100.5, 200],
                'q' => ['ni' => [500]],
            ]),
        ]);

        $source = app(BigCapitalCompanyProfit::class);
        $this->assertSame(['SBER' => 'sber'], $source->ifrsCatalog());
        $this->assertSame([
            'status' => 'available',
            'error' => null,
            'points' => [
                ['year' => $lastYear - 3, 'netProfitRub' => -1250000.0],
                ['year' => $lastYear - 1, 'netProfitRub' => 0.0],
                ['year' => $lastYear, 'netProfitRub' => 100500000.0],
            ],
        ], $source->annualHistory('sber'));
    }

    public function test_it_rejects_misaligned_data_and_distinguishes_errors_from_missing_reports(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://bigcapital.org/data/moex/sber.json' => Http::response(['y' => [2023, 2024], 'ni' => [1]]),
            'https://bigcapital.org/data/moex/moex.json' => Http::response(status: 429),
            'https://bigcapital.org/data/moex/veon-rx.json' => Http::response(status: 404),
        ]);

        $source = app(BigCapitalCompanyProfit::class);
        $this->assertSame([], $source->annualHistory('sber')['points']);
        $this->assertSame('unavailable', $source->annualHistory('sber')['status']);
        $this->assertSame('unavailable', $source->annualHistory('moex')['status']);
        $this->assertSame('missing', $source->annualHistory('veon-rx')['status']);
    }
}
