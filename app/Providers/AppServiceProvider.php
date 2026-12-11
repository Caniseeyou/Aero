<?php

namespace App\Providers;

use App\Models\Device;
use App\Services\WhatsApp\WahaGateway;
use App\Services\WhatsApp\WhatsAppGatewayInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(WhatsAppGatewayInterface::class, function () {
            return match (config('services.whatsapp.driver', 'waha')) {
                default => new WahaGateway(),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            $hasConnectedDevice = Auth::check() && Schema::hasTable('devices')
                ? Device::where('user_id', Auth::id())->where('status', 'connected')->exists()
                : false;

            $view->with('hasConnectedDevice', $hasConnectedDevice);
        });
    }
}
