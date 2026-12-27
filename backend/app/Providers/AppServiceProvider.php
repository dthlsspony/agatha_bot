<?php

namespace App\Providers;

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
        // За HTTPS-прокси цепочка Caddy -> контейнер доходит до php-fpm как http,
        // поэтому схему https принудительно включаем в production.
        if ($this->app->environment('production')) {
            URL::forceHttps();
        }
    }
}
