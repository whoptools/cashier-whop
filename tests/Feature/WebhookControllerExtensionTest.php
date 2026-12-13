<?php

namespace WhopTools\Cashier\Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use WhopTools\Cashier\Http\Controllers\WebhookController;
use WhopTools\Cashier\Http\Middleware\VerifyWebhookSignature;
use WhopTools\Cashier\Tests\TestCase;
use WhopTools\Cashier\Webhooks\WebhookSignature;

class WebhookControllerExtensionTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('cashier-whop.webhook.register_route', false);
    }

    protected function defineRoutes($router): void
    {
        $router->post('billing/whop', RecordingWebhookController::class)->middleware(VerifyWebhookSignature::class);
    }

    #[Test]
    public function the_default_route_can_be_disabled(): void
    {
        $this->assertFalse(Route::has('cashier-whop.webhook'));
    }

    #[Test]
    public function a_subclass_handles_event_types_by_method_name(): void
    {
        RecordingWebhookController::$handled = [];
        $payload = '{"type":"membership.activated","data":{"id":"mem_1"}}';
        $headers = (new WebhookSignature(self::WEBHOOK_SECRET))->headers($payload);

        $this->call('POST', '/billing/whop', [], [], [], $this->transformHeadersToServerVars($headers), $payload)->assertOk();

        $this->assertSame(['mem_1'], RecordingWebhookController::$handled);
    }
}

class RecordingWebhookController extends WebhookController
{
    public static array $handled = [];

    protected function handleMembershipActivated(array $payload): void
    {
        static::$handled[] = $payload['data']['id'];
    }
}
