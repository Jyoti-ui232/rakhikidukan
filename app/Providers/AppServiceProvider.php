<?php

namespace App\Providers;

use App\Services\Storefront\StorefrontContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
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
        Paginator::useBootstrapFive();

        RateLimiter::for('login', function (Request $request) {
            $email = (string) $request->input('email');

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        View::composer('*', function ($view): void {
            $name = $view->name();

            if (
                $name === 'layouts.storefront'
                || str_starts_with($name, 'storefront.')
                || str_starts_with($name, 'components.storefront.')
            ) {
                $view->with('storefront', app(StorefrontContext::class)->forView());
            }
        });
    }
}
