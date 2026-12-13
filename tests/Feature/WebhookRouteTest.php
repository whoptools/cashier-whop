<?php

namespace WhopTools\Cashier\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use WhopTools\Cashier\Events\WebhookHandled;
use WhopTools\Cashier\Events\WebhookReceived;
use WhopTools\Cashier\Tests\TestCase;
use WhopTools\Cashier\Webhooks\WebhookSignature;

class WebhookRouteTest extends TestCase
{
    private function deliver(string $payload, ?array $headers = null): TestResponse
    {
        $headers ??= (new WebhookSignature(self::WEBHOOK_SECRET))->headers($payload);

        return $this->call('POST', '/whop/webhook', [], [], [], $this->transformHeadersToServerVars($headers + [
            'Content-Type' => 'application/json',
        ]), $payload);
    }

    #[Test]
    public function it_dispatches_events_for_a_signed_delivery(): void
    {
        Event::fake([WebhookReceived::class, WebhookHandled::class]);

        $payload = json_encode([
            'id' => 'msg_1',
            'type' => 'payment.succeeded',
            'data' => ['id' => 'pay_1', 'total' => '10.00'],
        ]);

        $this->deliver($payload)->assertOk();

        Event::assertDispatched(WebhookReceived::class, fn (WebhookReceived $event) => $event->type() === 'payment.succeeded'
            && $event->data() === ['id' => 'pay_1', 'total' => '10.00']);
        Event::assertDispatched(WebhookHandled::class);
    }

    #[Test]
    public function it_rejects_an_unsigned_delivery(): void
    {
        Event::fake();

        $this->deliver('{"type":"payment.succeeded"}', [])->assertStatus(400);

        Event::assertNotDispatched(WebhookReceived::class);
    }

    #[Test]
    public function it_rejects_a_delivery_signed_with_another_secret(): void
    {
        Event::fake();

        $payload = '{"type":"payment.succeeded"}';
        $headers = (new WebhookSignature('ws_attacker'))->headers($payload);

        $this->deliver($payload, $headers)->assertStatus(400);

        Event::assertNotDispatched(WebhookReceived::class);
    }

    #[Test]
    public function it_rejects_a_verified_body_that_is_not_an_event(): void
    {
        Event::fake();

        $this->deliver('["not","an","event"]')->assertStatus(400);

        Event::assertNotDispatched(WebhookReceived::class);
    }

    #[Test]
    public function it_fails_loudly_without_a_configured_secret(): void
    {
        config(['cashier-whop.webhook.secret' => null]);
        $this->withoutExceptionHandling();

        $this->expectExceptionMessage('WHOP_WEBHOOK_SECRET');

        $this->deliver('{"type":"payment.succeeded"}');
    }

    #[Test]
    public function it_is_exempt_from_csrf_and_named(): void
    {
        $route = app('router')->getRoutes()->getByName('cashier-whop.webhook');

        $this->assertNotNull($route);
        $this->assertSame('whop/webhook', $route->uri());
        $this->assertNotContains('web', $route->gatherMiddleware());
    }
}
