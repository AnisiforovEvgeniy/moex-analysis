<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class InvestmintProfitSeeder extends Seeder
{
    public function run(): void
    {
        $companyId = DB::table('companies')->where('inn', '7707083893')->value('id');
        if ($companyId === null) {
            return;
        }

        // Public annual IFRS table: 1,246,000 and 271,000 million rubles.
        $now = now();
        $rows = [];
        foreach ([2021 => 1_246_000_000_000, 2022 => 271_000_000_000] as $year => $value) {
            $rows[] = [
                'company_id' => $companyId,
                'year' => $year,
                'net_profit_rub' => $value,
                'source_url' => 'https://investmint.ru/sber/reports/',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('company_annual_profits')->insertOrIgnore($rows);
    }
}
