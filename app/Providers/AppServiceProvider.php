<?php

namespace App\Providers;

use App\Services\SystemSettingsService;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Page links under the tables: the app uses Bootstrap, not Tailwind (Laravel's default markup showed huge arrow icons).
        Paginator::useBootstrapFive();

        // Security codes (OTP) are always sent, even when email notices are turned off.
        Event::listen(MessageSending::class, static function (MessageSending $event): bool {
            return $event->message->getHeaders()->has(\App\Mail\OtpCodeMail::HEADER)
                || SystemSettingsService::get('notifications_email_enabled', '1') === '1';
        });

        try {
            SystemSettingsService::applyMailConfig();
        } catch (Throwable $exception) {
            Log::warning('System mail settings could not be loaded.', [
                'exception' => $exception::class,
            ]);
        }
    }
}
