<?php

namespace WhopTools\Cashier\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use WhopTools\Cashier\CashierServiceProvider;

abstract class TestCase extends Orchestra
{
    protected const WEBHOOK_SECRET = 'ws_test_0123456789abcdef';

    protected function getPackageProviders($app): array
    {
        return [CashierServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('cashier-whop.api_key', 'apik_test');
        $app['config']->set('cashier-whop.webhook.secret', self::WEBHOOK_SECRET);
    }
}
