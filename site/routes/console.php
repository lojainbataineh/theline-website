<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// What the privacy policy no longer keeps (config shop.legal). The host needs the scheduler's cron line.
Schedule::command('shop:prune')->dailyAt('04:30');
