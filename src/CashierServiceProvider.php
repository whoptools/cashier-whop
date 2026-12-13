<?php

namespace WhopTools\Cashier;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use WhopTools\Cashier\Http\Controllers\WebhookController;
use WhopTools\Cashier\Http\Middleware\VerifyWebhookSignature;

class CashierServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/cashier-whop.php', 'cashier-whop');

        $this->app->singleton(WhopClient::class, function (Application $app): WhopClient {
            $config = $app['config']->get('cashier-whop');

            return new WhopClient(
                http: $app->make(HttpFactory::class),
                apiKey: $config['api_key'] ?? null,
                baseUrl: WhopClient::resolveBaseUrl((bool) ($config['sandbox'] ?? false), $config['api_url'] ?? null),
                timeout: (int) ($config['timeout'] ?? 30),
                apiVersionDate: $config['api_version_date'] ?? null,
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/cashier-whop.php' => $this->app->configPath('cashier-whop.php'),
            ], 'cashier-whop-config');
        }

        $this->registerWebhookRoute();
    }

    protected function registerWebhookRoute(): void
    {
        if (! $this->app['config']->get('cashier-whop.webhook.register_route', true)) {
            return;
        }

        if ($this->app->routesAreCached()) {
            return;
        }

        // Deliberately outside the `web` group: Whop cannot send a CSRF token,
        // and the signature check is what authenticates the request.
        Route::post($this->app['config']->get('cashier-whop.webhook.path', 'whop/webhook'), WebhookController::class)
            ->middleware(VerifyWebhookSignature::class)
            ->name('cashier-whop.webhook');
    }
}
