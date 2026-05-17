<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('ops:backup-run')
    ->dailyAt('02:00')
    ->withoutOverlapping();

Schedule::command('ops:backup-clean')
    ->dailyAt('03:00')
    ->withoutOverlapping(); 

Schedule::command('ops:backup-monitor')
    ->dailyAt('03:15')
    ->withoutOverlapping();

Schedule::command('reports:send-weekly-backup-summary')
    ->sundays()
    ->at('05:30')
    ->withoutOverlapping();

Schedule::command('order:cleanup-pending')
    ->hourly(); 

Schedule::command('session:cleanup')
    ->dailyAt('01:30');

Schedule::command('notification:prune')
    ->weeklyOn(1, '04:00'); 

Schedule::command('log:rotate')
    ->sundays()
    ->at('04:30')
    ->withoutOverlapping(); 

Schedule::command('audit:archive')
    ->monthlyOn(1, '05:00')
    ->withoutOverlapping(); 

Schedule::command('reports:send-daily-sales')
    ->dailyAt('06:00')
    ->withoutOverlapping(); 
