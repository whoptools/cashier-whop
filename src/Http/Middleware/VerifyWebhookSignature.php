<?php

namespace WhopTools\Cashier\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use WhopTools\Cashier\Exceptions\InvalidWebhookSignature;
use WhopTools\Cashier\Webhooks\WebhookSignature;

class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('cashier-whop.webhook.secret');

        if (blank($secret)) {
            // A configuration error, not a bad request, so it surfaces in your
            // error tracker. Whop retries failed deliveries for about 3 days.
            throw new RuntimeException('Set WHOP_WEBHOOK_SECRET to receive Whop webhooks.');
        }

        $verifier = new WebhookSignature($secret, (int) config('cashier-whop.webhook.tolerance', 300));

        try {
            $verifier->verify(
                $request->getContent(),
                $request->header('webhook-id'),
                $request->header('webhook-timestamp'),
                $request->header('webhook-signature'),
            );
        } catch (InvalidWebhookSignature $exception) {
            return response($exception->getMessage(), 400);
        }

        return $next($request);
    }
}
