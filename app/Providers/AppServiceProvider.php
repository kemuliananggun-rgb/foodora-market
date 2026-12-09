<?php

namespace App\Providers;

use App\Mail\Transport\BrevoApiTransport;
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
        Mail::extend('brevo', function (array $config) {
            return new BrevoApiTransport(
                $config['api_key'] ?? '',
                (int) ($config['timeout'] ?? 10),
                $config['sender_email'] ?? null,
                $config['sender_name'] ?? null,
            );
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
