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
