<?php

namespace App\Providers;

use App\Socialite\MicrosoftProvider;
use Illuminate\Support\ServiceProvider;
use Laravel\Socialite\Facades\Socialite;

class MicrosoftSocialiteServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Socialite::extend('microsoft', function ($app) {
            $config = $app['config']['services.microsoft'];
            return Socialite::buildProvider(MicrosoftProvider::class, $config);
        });
    }
}