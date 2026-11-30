<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('backup:clean')->daily()->at('01:00')->withoutOverlapping();
Schedule::command('backup:run --only-db')->daily()->at('02:00')->withoutOverlapping();
Schedule::command('backup:monitor')->daily()->at('03:00')->withoutOverlapping();
Schedule::command('meta-content:publish-scheduled')->everyMinute()->withoutOverlapping();
Schedule::command('marketplaces:sync-shopee-orders')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('projects:apply-retention')->daily()->at('04:00')->withoutOverlapping();
