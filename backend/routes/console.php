<?php

use App\Console\Commands\ImportMoexHistory;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(ImportMoexHistory::class, ['SBER', 'LKOH', '--incremental'])
    ->dailyAt('08:15')
    ->timezone('Europe/Moscow')
    ->withoutOverlapping(30)
    ->appendOutputTo(storage_path('logs/moex-import.log'));
