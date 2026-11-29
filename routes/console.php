<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;


Schedule::command('rentals:expire')->everyMinute()->withoutOverlapping();
Schedule::command('documents:remind')->dailyAt('08:00')->timezone('Asia/Amman')->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
