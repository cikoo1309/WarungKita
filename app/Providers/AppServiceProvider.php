<?php

namespace App\Providers;

use App\Services\SettingsService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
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
        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(5)->by(
                Str::lower((string) $request->input('email')).'|'.$request->ip(),
            );
        });

        View::composer('*', function ($view): void {
            $defaults = [
                'businessName' => config('dapurkita.business_name'),
                'businessTimezone' => config('dapurkita.business_timezone'),
                'currency' => config('dapurkita.currency'),
            ];

            try {
                $settings = app(SettingsService::class)->all();
                $defaults = [
                    'businessName' => $settings['business_name'],
                    'businessTimezone' => $settings['business_timezone'],
                    'currency' => $settings['currency'],
                ];
            } catch (Throwable) {
                //
            }

            $view->with($defaults);
        });
    }
}
