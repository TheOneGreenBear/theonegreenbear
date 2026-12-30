<?php

use App\Mail\CarReminder;
use App\Models\CarDeadline;
use App\Models\ContactMessage;
use App\Models\Setting;
use App\Models\StationReading;
use App\Services\Machine;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('site:sync steam')->hourly()->withoutOverlapping();
Schedule::command('site:sync mal')->hourly()->withoutOverlapping();
Schedule::command('site:sync github')->hourly()->withoutOverlapping();
// More often, so "now playing" stays roughly current.
Schedule::command('site:sync spotify')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('site:read-gauges', function (Machine $machine) {
    StationReading::create($machine->measure());
    $this->info('Reading stored.');
})->purpose('Store how the computer the site runs on is doing, for the field station page');

Schedule::command('site:read-gauges')->cron('*/'.StationReading::EVERY_MINUTES.' * * * *')->when(fn () => Setting::get('station.enabled'));

Artisan::command('site:car-reminders', function () {
    $due = CarDeadline::orderBy('due_on')->get()->filter(fn (CarDeadline $deadline) => $deadline->reminderDue() !== null)->values();

    if ($due->isEmpty() || ! config('site.owner_email')) {
        $this->info('Nothing to remind the owner of.');

        return;
    }

    Mail::to(config('site.owner_email'))->send(new CarReminder($due));
    // Only once it has gone out: when sending fails, the next run tries again.
    $due->each(fn (CarDeadline $deadline) => $deadline->update(['reminded_at' => $deadline->reminderDue()]));
    $this->info($due->map->label()->implode(', ').': reminder sent.');
})->purpose('Email the owner before the MOT, service, road tax or insurance of the car runs out');

// Every hour of the day, so a reminder still goes out when the site was down in the morning.
Schedule::command('site:car-reminders')->hourly()->timezone(config('site.timezone'))->between('8:00', '20:00')->withoutOverlapping();

Artisan::command('site:forget-ip-addresses', function () {
    $this->info(ContactMessage::forgetOldIpAddresses().' IP addresses removed.');
})->purpose('Wipe contact-form IP addresses older than the retention period');

Artisan::command('site:prune-cache', function () {
    $store = config('cache.stores.'.config('cache.default'));

    if ($store['driver'] !== 'database') {
        $this->info('The cache is not kept in the database, so there is nothing to remove.');

        return;
    }

    $removed = DB::connection($store['connection'])->table($store['table'])->where('expiration', '<=', now()->getTimestamp())->delete();

    $this->info("{$removed} expired cache entries removed.");
})->purpose('Delete expired cache entries (the database cache only drops one when it is next asked for)');

// Keeps the database small, and removes the IP addresses in expired rate-limit counters.
Schedule::command('site:prune-cache')->hourly();

// Drops old sync history (see SyncRun::KEEP_DAYS) and contact messages past their retention period.
Schedule::command('model:prune')->daily();
Schedule::command('site:forget-ip-addresses')->daily();
// Password reset links that were never used; they hold an email address.
Schedule::command('auth:clear-resets')->daily();
