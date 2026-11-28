<?php

use App\Models\ContactMessage;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('site:sync steam')->hourly()->withoutOverlapping();
Schedule::command('site:sync mal')->hourly()->withoutOverlapping();
Schedule::command('site:sync github')->hourly()->withoutOverlapping();
// More often, so "now playing" stays roughly current.
Schedule::command('site:sync spotify')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('site:forget-ip-addresses', function () {
    $this->info(ContactMessage::forgetOldIpAddresses().' IP addresses removed.');
})->purpose('Wipe contact-form IP addresses older than the retention period');

// Drops old sync history (see SyncRun::KEEP_DAYS) and contact messages past their retention period.
Schedule::command('model:prune')->daily();
Schedule::command('site:forget-ip-addresses')->daily();
