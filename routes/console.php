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

// After each deploy (over SSH): php artisan osca:live-check. Same checks as System Health, plus the deploy itself.
Artisan::command('osca:live-check', function () {
    $health = app(\App\Services\SystemHealthService::class);
    $overview = $health->overview();
    $deploy = $health->deployment();
    $rows = [];
    $failed = 0;
    $add = function (string $status, string $check, string $value, ?string $fix = null) use (&$rows, &$failed) {
        $failed += $status === 'FAIL' ? 1 : 0;
        $rows[] = [$status, $check, $value . ($fix && $status !== 'OK' ? "\n→ {$fix}" : '')];
    };

    $commit = $deploy['commit'];
    $add('INFO', 'Deployed commit', $commit ? "{$commit['hash']} on {$commit['branch']}" . ($commit['updated_at'] ? ' (updated ' . $commit['updated_at']->diffForHumans() . ')' : '') : 'Not a git checkout');
    $add($deploy['environment'] === 'production' ? 'OK' : 'FAIL', 'APP_ENV', $deploy['environment'], 'Set APP_ENV=production in .env, then php artisan config:cache');
    $add(!$deploy['debug'] ? 'OK' : 'FAIL', 'APP_DEBUG', $deploy['debug'] ? 'true' : 'false', 'Set APP_DEBUG=false in .env, then php artisan config:cache');
    $add($deploy['https'] ? 'OK' : 'FAIL', 'APP_URL', $deploy['app_url'], 'APP_URL must start with https:// (links in emails and SMS use it)');
    $add($deploy['config_cached'] ? 'OK' : 'WARN', 'Config cache', $deploy['config_cached'] ? 'cached' : 'not cached', 'Run php artisan config:cache');
    $add($deploy['views_compiled'] > 0 ? 'OK' : 'WARN', 'View cache', $deploy['views_compiled'] . ' compiled view(s)', 'Run php artisan view:cache');
    $add($deploy['bootstrap_cache_writable'] ? 'OK' : 'FAIL', 'bootstrap/cache', $deploy['bootstrap_cache_writable'] ? 'writable' : 'not writable', 'Make bootstrap/cache writable by PHP');
    $add($deploy['missing_extensions'] === [] ? 'OK' : 'WARN', 'PHP ' . $deploy['php'] . ' extensions', $deploy['missing_extensions'] === [] ? 'all present' : 'missing: ' . implode(', ', $deploy['missing_extensions']), 'Turn them on in hPanel → Advanced → PHP Configuration');
    $add($overview['snapshot']['storage']['public_link'] ? 'OK' : 'FAIL', 'public/storage link', $overview['snapshot']['storage']['public_link'] ? 'present' : 'missing', 'Run php artisan storage:link');
    foreach ($overview['tiles'] as $tile) {
        // A backup older than a week or errors are worth a look, not a failed deploy.
        $status = $tile['ok'] ? 'OK' : (in_array($tile['key'], ['backup', 'errors', 'security'], true) ? 'WARN' : 'FAIL');
        $add($status, $tile['label'], trim($tile['value'] . ($tile['detail'] ? ' · ' . $tile['detail'] : '')), $tile['fix']);
    }
    foreach ($overview['info'] as $info) {
        $add('INFO', $info['label'], $info['value'] . ($info['detail'] ? ' · ' . $info['detail'] : ''));
    }

    $this->table(['Status', 'Check', 'Result'], $rows);
    $warnings = count(array_filter($rows, fn ($row) => $row[0] === 'WARN'));
    if ($failed > 0) {
        $this->error("{$failed} check(s) failed, {$warnings} warning(s). Fix the FAIL rows, then run this again.");

        return 1;
    }
    $this->info("All required checks passed ({$warnings} warning(s)). Do the manual checks in docs/LIVE_CHECKLIST.md.");

    return 0;
})->purpose('After a deploy: check settings, caches, cron, email queue, storage, database updates and backups');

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

// Heartbeat: shows that the cron runs (System Health and osca:live-check). Before the queue, which can take up to 50 s.
Schedule::call(fn () => \App\Services\SystemHealthService::beat())
    ->name('scheduler-heartbeat')
    ->everyMinute();

// Asks IPROG whether recent texts were delivered, so the SMS log does not stay "pending" until someone
// opens the SMS settings page. Before the queue, which can take up to 50 s.
Schedule::call(fn () => \App\Services\SmsService::refreshStatuses(30))
    ->name('sms:refresh-statuses')
    ->everyTenMinutes()
    ->withoutOverlapping();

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
