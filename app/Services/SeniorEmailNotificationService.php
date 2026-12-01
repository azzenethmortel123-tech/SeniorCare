<?php

namespace App\Services;

use App\Mail\SeniorInformationMail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SeniorEmailNotificationService
{
    /** True the first time this exact notice goes to this address today. */
    public static function firstTimeToday(string $email, string $title, string $message, array $details = []): bool
    {
        $key = 'senior-email-sent:' . sha1(strtolower(trim($email)) . '|' . $title . '|' . $message . '|' . json_encode($details));

        return \Illuminate\Support\Facades\Cache::add($key, true, now()->endOfDay());
    }

    public function sendToSeniors(iterable $seniors, string $title, string $message, array $details = []): int
    {
        return $this->sendToSeniorsWithReport($seniors, $title, $message, $details)['notified'];
    }

    public function sendToSeniorsWithReport(iterable $seniors, string $title, string $message, array $details = []): array
    {
        $report = [
            'recipients' => 0,
            'notified' => 0,
            'email_sent' => 0,
            'email_failed' => 0,
            'email_skipped' => 0,
        ];

        foreach ($seniors as $senior) {
            $report['recipients']++;
            $delivered = false;

            if (empty($senior->email)) {
                $report['email_skipped']++;
            } elseif (!self::firstTimeToday((string) $senior->email, $title, $message, $details)) {
                // Already sent this exact notice today: do not repeat it.
                $report['email_skipped']++;
            } else {
                try {
                    Mail::to($senior->email)->send(new SeniorInformationMail(
                        $senior->first_name,
                        $title,
                        $message,
                        $details
                    ));
                    $delivered = true;
                    $report['email_sent']++;
                } catch (\Throwable $e) {
                    $report['email_failed']++;
                    Log::warning('Hindi naipadala ang broadcast email sa senior #' . ($senior->id ?? 'unknown') . ': ' . $e->getMessage());
                }
            }

            if ($delivered) {
                $report['notified']++;
            }
        }

        return $report;
    }
}
