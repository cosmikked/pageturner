<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('backup:run --only-db')->dailyAt('02:00');
Schedule::command('backup:run --only-files')->weekly()->sundays()->at('03:00');
Schedule::command('reports:send-daily-sales')->dailyAt('06:00')->withoutOverlapping();
