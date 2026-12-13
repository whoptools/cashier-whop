# Cashier Whop

**Whop billing for Laravel, in the style of [Laravel Cashier](https://laravel.com/docs/billing).**

[![CI](https://github.com/whoptools/cashier-whop/actions/workflows/ci.yml/badge.svg)](https://github.com/whoptools/cashier-whop/actions/workflows/ci.yml)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4)](composer.json)
[![Laravel 12 | 13](https://img.shields.io/badge/Laravel-12%20%7C%2013-FF2D20)](composer.json)
[![MIT license](https://img.shields.io/github/license/whoptools/cashier-whop)](LICENSE)

A community-maintained package by [Yaroslav Shmarov](https://github.com/yshmarov). Not an official Whop or Laravel integration, and not endorsed by either.

[Create a Whop account](https://whop.com/start/?code=CAKARK).

> **Early alpha (0.0.x).** This release ships the foundation: signed webhooks, events and an API client. The Cashier-style billing API is being built in the open; see the [roadmap](#roadmap). Expect breaking changes before 1.0.

## Requirements

- PHP 8.2+
- Laravel 12 or 13
- A Whop company API key. Sandbox and production keys are separate.

## Installation

```bash
composer require whoptools/cashier-whop
```

The service provider is auto-discovered. Publish the config if you want to change the defaults:

```bash
php artisan vendor:publish --tag=cashier-whop-config
```

Add your credentials to `.env`:

```dotenv
WHOP_API_KEY=
WHOP_ACCOUNT_ID=biz_xxxxxxxxxxxxxx
WHOP_WEBHOOK_SECRET=ws_xxxxxxxxxxxxxxxx
WHOP_SANDBOX=true

# Optional: pin response shapes to a dated API version
WHOP_API_VERSION_DATE=2026-11-17
```

Whop has no PHP SDK, so this package talks to the REST API directly. `WHOP_SANDBOX=true` points it at `sandbox-api.whop.com`; use a key from [sandbox.whop.com](https://sandbox.whop.com) with it.

## Webhooks

The package registers `POST /whop/webhook`, named `cashier-whop.webhook`, outside the `web` middleware group, so no CSRF exemption is needed.

1. In your Whop dashboard's developer settings, create a webhook pointing at `https://your-app.com/whop/webhook` and subscribe it to the events you need.
2. Copy its signing secret into `WHOP_WEBHOOK_SECRET` **exactly as shown, including the `ws_` prefix.**

Every delivery is checked against the [Standard Webhooks](https://www.standardwebhooks.com/) signature Whop sends, with a 5-minute replay window. Whop signs with the literal bytes of the secret, while generic Standard Webhooks libraries base64-decode it first and reject every genuine delivery. This package handles that for you. Invalid signatures get a `400`; a missing secret throws, so it reaches your error tracker.

> **Use webhook API version `v1`.** It's the default for new webhooks and the only signed format. Whop's legacy `v2` and `v5` formats carry no signature, so this package rejects them. If an older webhook uses one of them, create a new webhook.

Whop expects a `2xx` within 5 seconds and retries anything else for about 3 days, then disables endpoints that keep failing. Do slow work in queued listeners.

### Listening for events

Each verified delivery dispatches `WebhookReceived`, then `WebhookHandled`:

```php
use Illuminate\Support\Facades\Event;
use WhopTools\Cashier\Events\WebhookReceived;

Event::listen(function (WebhookReceived $event) {
    if ($event->type() === 'payment.succeeded') {
        $paymentId = $event->data()['id'];
        // ...
    }
});
```

Whop delivers at least once, and every retry has the same `webhook-id` header, so make listeners idempotent. Built-in deduplication is on the roadmap.

### Handling events in a controller

Extend the controller and add `handle{EventType}` methods. `membership.activated` maps to `handleMembershipActivated()`:

```php
use WhopTools\Cashier\Http\Controllers\WebhookController;

class WhopWebhookController extends WebhookController
{
    protected function handleMembershipActivated(array $payload): void
    {
        // ...
    }
}
```

Register your controller in place of the default route:

```dotenv
WHOP_WEBHOOK_REGISTER_ROUTE=false
```

```php
use WhopTools\Cashier\Http\Middleware\VerifyWebhookSignature;

Route::post('whop/webhook', WhopWebhookController::class)
    ->middleware(VerifyWebhookSignature::class);
```

### Testing your webhook handling

Sign fake deliveries with the same class that verifies them:

```php
use WhopTools\Cashier\Webhooks\WebhookSignature;

$payload = json_encode(['type' => 'payment.succeeded', 'data' => ['id' => 'pay_123']]);
$headers = (new WebhookSignature(config('cashier-whop.webhook.secret')))->headers($payload);

$this->call('POST', '/whop/webhook', server: $this->transformHeadersToServerVars($headers), content: $payload)
    ->assertOk();
```

## API client

`WhopClient` is a thin wrapper over Laravel's HTTP client. It adds your key and version pin, picks the production or sandbox host, and throws `WhopApiException` on errors. The exception carries `status` and `body`, and `errorType()` and `errorCode()` read Whop's error fields.

```php
use WhopTools\Cashier\WhopClient;

$whop = app(WhopClient::class);
$account = config('cashier-whop.account_id');

$product = $whop->post('products', ['account_id' => $account, 'title' => 'Pro']);
$payments = $whop->get('payments', ['account_id' => $account]);
```

Fake it in tests with `Http::fake()`.

## Roadmap

The goal is the Laravel equivalent of [pay-whop](https://github.com/whoptools/pay-whop), held to the same standard of published evidence.

- `Billable` trait: hosted checkout, one-time charges and subscriptions (cancel, resume, pause)
- Refunds and disputes synced from webhooks, including ones issued from the Whop dashboard
- Exact money: decimal strings with per-currency precision, never floats
- Durable webhook deduplication and out-of-order protection
- Saved payment methods and off-session charges
- Marketplace sub-accounts, hosted onboarding and application fees
- A public sandbox demo and a verification log of real sandbox runs

## Related

- [pay-whop](https://github.com/whoptools/pay-whop): Whop payments for Ruby on Rails, through Pay
- [omniauth-whop](https://github.com/whoptools/omniauth-whop): Sign in with Whop for Ruby and Rails

## License

MIT. See [LICENSE](LICENSE).
