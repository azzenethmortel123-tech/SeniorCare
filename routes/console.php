<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('portal-content:archive-expired', function () {
    $today = today()->toDateString();

    $events = DB::table('events')
        ->where('archived', 0)
        ->where('approval_status', 'approved')
        ->whereDate('date', '<', $today)
        ->update(['archived' => 1]);

    $announcements = DB::table('announcements')
        ->where('archived', 0)
        ->where('approval_status', 'approved')
        ->whereDate('date', '<', $today)
        ->update(['archived' => 1]);

    $this->info("Archived {$events} event(s) and {$announcements} announcement(s).");
})->purpose('Archive approved events and announcements after their scheduled date');

Artisan::command('federation:broadcast-reminders', function () {
    $count = app(\App\Services\FederationBroadcastReminders::class)->sendDue();
    $this->info("Sent reminders for {$count} broadcast(s) scheduled today.");
})->purpose('Remind Barangays on the day of a scheduled Federation broadcast');


Artisan::command('applications:overdue', function () {
    $count = \App\Services\ApplicationDeadlines::notifyOverdue();
    $this->info("Flagged {$count} application(s) past their processing time.");
})->purpose('Tell the office once about each application that went past its processing time');

// Sends a test push right away and shows what the push services answered (201 = delivered to the push service).
Artisan::command('push:test {--senior= : only this senior id} {--admin= : only this admin / barangay account id}', function () {
    if (!\App\Services\WebPush::ready()) {
        $this->error('The push_subscriptions table is missing: run php artisan migrate --force.');

        return 1;
    }
    $keys = \App\Services\WebPush::keys();
    $this->line('Public key: ' . ($keys['public'] ?? 'NONE (openssl could not make the keys)'));
    $this->line('curl: ' . (function_exists('curl_init') ? 'available' : 'MISSING'));
    $subscriptions = \Illuminate\Support\Facades\DB::table('push_subscriptions')
        ->when($this->option('senior'), fn ($q, $id) => $q->where('owner_type', 'senior')->where('owner_id', $id))
        ->when($this->option('admin'), fn ($q, $id) => $q->where('owner_type', '!=', 'senior')->where('owner_id', $id))
        ->get();
    $this->line('Devices: ' . $subscriptions->count());
    if ($subscriptions->isEmpty()) {
        return 0;
    }
    $sent = \App\Services\WebPush::sendNow($subscriptions);
    $this->table(['#', 'Account', 'Push service', 'Answer code', 'Details'], array_map(fn ($r) => [$r['id'], $r['owner'], $r['service'], $r['status'] ?: 'no connection', $r['answer']], \App\Services\WebPush::$lastResults));
    $this->info("Accepted for {$sent} device(s). Code 201 = sent; 403 = key problem; 404/410 = old device (removed); no connection = the server cannot reach the push service.");

    return 0;
})->purpose('Send a test push notification now and show the answer for each device');

Artisan::command('allowances:payout-reminders', function () {
    $count = app(\App\Services\AllowanceReleaseNotices::class)->remindDue();
    $this->info("Reminded {$count} senior(s) about tomorrow's payout.");
})->purpose('Day-before reminder to seniors on a pension / allowance release who have not claimed yet');

Artisan::command('osca:daily-automation', function () {
    foreach (app(\App\Services\DailyAutomation::class)->run() as $task => $result) {
        $this->line(str_pad($task, 22) . $result);
    }
})->purpose('Nightly backup, broadcast reminders, masterlist reminder, monthly report notice and incentive list');

// The scheduled jobs run inside the "php artisan schedule:run" cron itself (Artisan::call), not as
// separate processes: the live host disables proc_open, which Schedule::command() needs.
$inProcess = fn (string $command, array $options = []) => fn () => Artisan::call($command, $options);

Schedule::call($inProcess('portal-content:archive-expired'))
    ->name('portal-content:archive-expired')
    ->dailyAt('00:00')
    ->timezone(config('app.timezone'));

Schedule::call($inProcess('osca:daily-automation'))
    ->name('osca:daily-automation')
    ->dailyAt('01:00')
    ->timezone(config('app.timezone'));

Schedule::call($inProcess('federation:broadcast-reminders'))
    ->name('federation:broadcast-reminders')
    ->dailyAt('06:00')
    ->timezone(config('app.timezone'));

// Sends queued emails (notices to many seniors) every minute; stops when the queue is empty.
Schedule::call($inProcess('queue:work', ['--stop-when-empty' => true, '--tries' => 3, '--max-time' => 50]))
    ->name('queue:work')
    ->everyMinute()
    ->withoutOverlapping();

// Processing times can be in hours, so overdue applications are checked every hour.
Schedule::call($inProcess('applications:overdue'))
    ->name('applications:overdue')
    ->hourly()
    ->withoutOverlapping();

Schedule::call($inProcess('allowances:payout-reminders'))
    ->name('allowances:payout-reminders')
    ->dailyAt('08:00')
    ->timezone(config('app.timezone'));
