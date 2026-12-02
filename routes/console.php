<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
*/
$env = config('app.env');
$email = env('MAIL_USERNAME');

if ($env === 'live') {
    Schedule::command('backup:run')->dailyAt('23:30');
    Schedule::command('pos:sendSubscriptionExpiryAlert')->daily();
}

if ($env === 'demo' && !empty($email)) {
    Schedule::command('pos:dummyBusiness')
        ->cron('0 */3 * * *')
        ->emailOutputTo($email);
}
