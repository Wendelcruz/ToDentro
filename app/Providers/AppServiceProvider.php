<?php

namespace App\Providers;

use App\Payments\AsaasGateway;
use App\Payments\InfinitePayGateway;
use App\Payments\PaymentGateway;
use App\Payments\SimulatedGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, fn () => match (config('todentro.payments.gateway')) {
            'infinitepay' => new InfinitePayGateway(config('todentro.payments.infinitepay')),
            'asaas' => new AsaasGateway(config('todentro.payments.asaas')),
            default => new SimulatedGateway,
        });
    }

    public function boot(): void
    {
        // Em desenvolvimento, acusa lazy loading e atributos não preenchíveis
        Model::shouldBeStrict(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
