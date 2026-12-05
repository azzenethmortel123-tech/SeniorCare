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

Schedule::command('federation:broadcast-reminders')
    ->dailyAt('06:00')
    ->timezone(config('app.timezone'));

Artisan::command('osca:daily-automation', function () {
    foreach (app(\App\Services\DailyAutomation::class)->run() as $task => $result) {
        $this->line(str_pad($task, 22) . $result);
    }
})->purpose('Nightly backup, broadcast reminders, masterlist reminder, monthly report notice and incentive list');

Schedule::command('osca:daily-automation')
    ->dailyAt('01:00')
    ->timezone(config('app.timezone'));

Schedule::command('portal-content:archive-expired')
    ->dailyAt('00:00')
    ->timezone(config('app.timezone'));

// Sends queued emails (notices to many seniors) in the background. Runs from the same
// "php artisan schedule:run" cron as the jobs above; it stops when the queue is empty.
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping();
