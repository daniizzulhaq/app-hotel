<?php

namespace App\Providers;

use App\Models\HotelSetting;
use App\View\Composers\AppLayoutComposer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        // Paksa semua URL https (mis. di balik ngrok / hosting ber-SSL). Atur APP_FORCE_HTTPS=true di .env.
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        // Bantu mendeteksi N+1 saat development (error jika relasi dimuat lazy).
        Model::preventLazyLoading(! $this->app->isProduction());

        View::composer('layouts.app', AppLayoutComposer::class);
        View::composer('layouts.guest', fn ($view) => $view->with('hotel', HotelSetting::current()));
    }
}
