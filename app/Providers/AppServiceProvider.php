<?php

namespace App\Providers;

use App\Services\GatewayAdapterFactory;
use App\Services\GatewayService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(GatewayAdapterFactory::class, function () {
            $g1 = config('services.gateway1');
            $g2 = config('services.gateway2');

            return new GatewayAdapterFactory(
                $g1['url'] ?? '',
                $g1['email'] ?? '',
                $g1['token'] ?? '',
                $g2['url'] ?? '',
                $g2['auth_token'] ?? '',
                $g2['auth_secret'] ?? '',
            );
        });

        $this->app->singleton(GatewayService::class, function ($app) {
            return new GatewayService($app->make(GatewayAdapterFactory::class));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
