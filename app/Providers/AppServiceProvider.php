<?php

namespace App\Providers;

use App\Services\SystemSettingsService;
use Illuminate\Mail\Events\MessageSending;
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
        Event::listen(MessageSending::class, static function (): bool {
            return SystemSettingsService::get('notifications_email_enabled', '1') === '1';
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
