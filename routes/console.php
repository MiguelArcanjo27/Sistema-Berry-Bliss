<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:sync-cloud')
    ->everyFiveMinutes()
    ->withoutOverlapping(10)
    ->when(fn (): bool => filled(config('services.sync.cloud_url')));
