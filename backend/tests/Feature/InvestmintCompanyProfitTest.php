<?php

namespace Tests\Feature;

use App\Services\InvestmintCompanyProfit;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class InvestmintCompanyProfitTest extends TestCase
{
    public function test_annual_report_reads_only_public_profit_in_rubles(): void
    {
        $lastYear = now('Europe/Moscow')->year - 1;
        $lossYear = $lastYear - 3;
        $zeroYear = $lastYear - 2;
        $hiddenYear = $lastYear - 1;

        Http::preventStrayRequests();
        Http::fake([
            'https://investmint.ru/sber/reports/' => Http::response(<<<HTML
                <table>
                    <thead><tr><th>Показатель</th><th>9М {$lastYear}</th></tr></thead>
                    <tbody><tr><td>Чистая прибыль</td><td>700</td></tr></tbody>
                </table>
                <h3>Отчётность по МСФО</h3>
                <p>млн ₽ · МСФО</p>
                <table>
                    <thead><tr><th>Показатель</th><th>{$lossYear}</th><th>{$zeroYear}</th><th>{$hiddenYear}</th><th>{$lastYear}</th></tr></thead>
                    <tbody>
                        <tr><td>Прибыль до налогообложения</td><td>30</td><td>10</td><td>90</td><td>100</td></tr>
                        <tr>
                            <td>Чистая прибыль (убыток)</td>
                            <td>−1&nbsp;250,5</td>
                            <td>0</td>
                            <td><button data-value="9900"><span hidden>9900</span>░░░░</button></td>
                            <td>—</td>
                        </tr>
                    </tbody>
                </table>
                HTML),
        ]);

        $result = app(InvestmintCompanyProfit::class)->annualHistory('SBER');

        $this->assertSame('available', $result['status']);
        $this->assertSame([
            $lastYear - 4 => null,
            $lossYear => -1_250_500_000.0,
            $zeroYear => 0.0,
            $hiddenYear => null,
            $lastYear => null,
        ], array_column($result['points'], 'netProfitRub', 'year'));
        Http::assertSentCount(1);
    }

    public function test_restricted_source_produces_null_values(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://investmint.ru/lkoh/reports/' => Http::response('', 403)]);

        $result = app(InvestmintCompanyProfit::class)->annualHistory('LKOH');

        $this->assertSame('restricted', $result['status']);
        $this->assertSame(array_fill(0, 5, null), array_column($result['points'], 'netProfitRub'));
    }
}
