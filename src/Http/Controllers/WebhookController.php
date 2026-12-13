<?php

namespace WhopTools\Cashier\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use WhopTools\Cashier\Events\WebhookHandled;
use WhopTools\Cashier\Events\WebhookReceived;

/**
 * Receives Whop deliveries that VerifyWebhookSignature has authenticated.
 *
 * Every delivery dispatches WebhookReceived, then WebhookHandled once any
 * matching handler has run. To handle an event type directly, extend this
 * controller and add a method named after it, e.g. `payment.succeeded` maps
 * to handlePaymentSucceeded(array $payload).
 */
class WebhookController
{
    public function __invoke(Request $request): Response
    {
        $payload = json_decode($request->getContent(), true);

        if (! is_array($payload) || ! is_string($payload['type'] ?? null)) {
            return response('Webhook payload must be a JSON object with a type.', 400);
        }

        WebhookReceived::dispatch($payload);

        $method = 'handle'.Str::studly(str_replace('.', '_', $payload['type']));

        if (method_exists($this, $method)) {
            $this->{$method}($payload);
        }

        WebhookHandled::dispatch($payload);

        return response('Webhook handled', 200);
    }
}
