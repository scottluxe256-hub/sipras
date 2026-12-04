<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sipras:notify-overdue-complaints')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('sipras:notify-due-maintenance')->dailyAt('07:00')->withoutOverlapping();
