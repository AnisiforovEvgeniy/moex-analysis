<?php

use App\Console\Commands\ImportCompanyProfits;
use App\Console\Commands\ImportMoexHistory;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('moex:sync', function (): int {
    $imports = [
        [ImportMoexHistory::class, ['--market' => true, '--only' => 'prices', '--incremental' => true]],
        [ImportMoexHistory::class, ['--market' => true, '--only' => 'dividends']],
        [ImportCompanyProfits::class, []],
    ];

    $failed = false;
    foreach ($imports as [$command, $arguments]) {
        try {
            $failed = $this->call($command, $arguments) !== 0 || $failed;
        } catch (Throwable $exception) {
            report($exception);
            $this->error($exception->getMessage());
            $failed = true;
        }
    }

    return $failed ? 1 : 0;
})->purpose('Обновить котировки TQBR и очередные партии дивидендов и отчётности');

Schedule::command('moex:sync')
    ->dailyAt('06:00')
    ->timezone('Europe/Moscow')
    ->withoutOverlapping(240)
    ->appendOutputTo(storage_path('logs/moex-sync.log'));
