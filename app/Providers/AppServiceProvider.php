<?php

namespace App\Providers;

use App\Mail\Transport\GoogleAppsScriptTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        /*
         * Register the Google Apps Script mail transport.
         * This routes OTP email through HTTPS (port 443) to avoid
         * Railway's outbound SMTP block on ports 587 / 465.
         */
        Mail::extend('google-apps-script', function (array $config) {
            return new GoogleAppsScriptTransport(
                webhookUrl: $config['webhook_url'] ?? '',
                fromName:   $config['from_name'] ?? config('app.name', 'Foodora Market'),
                timeout:    (int) ($config['timeout'] ?? 15),
            );
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
