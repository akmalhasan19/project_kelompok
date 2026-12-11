<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('reservations:expire')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('reservations:release-no-show')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('reservations:complete')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('reservations:send-reminders')
    ->everyMinute()
    ->withoutOverlapping();
