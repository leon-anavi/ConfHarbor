<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Older MariaDB/MySQL on shared hosting limit index length.
        Schema::defaultStringLength(191);
        Model::preventLazyLoading(false);

        // Never build links in emails from the client supplied Host header.
        if (! $this->app->runningUnitTests()) {
            URL::forceRootUrl(rtrim(config('app.url'), '/'));
            if (str_starts_with(config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }
        }
    }
}
