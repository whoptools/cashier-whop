# Changelog

## 0.0.1 - 2026-12-13

Initial alpha: the foundation the billing API will build on.

- Standard Webhooks signature verification that uses Whop's secret verbatim, with a replay window and support for multiple signatures. Checked against the specification's reference test vector.
- `POST /whop/webhook` route with signature middleware, outside the `web` group. It can be disabled to register your own controller.
- `WebhookReceived` and `WebhookHandled` events, plus `handle{EventType}` methods on an extendable controller.
- `WebhookSignature::headers()` for signing fake deliveries in tests.
- `WhopClient` for the REST API, with sandbox switching, an optional `Api-Version-Date` pin, and `WhopApiException` exposing Whop's error type and code.
- Laravel 12 and 13 on PHP 8.2 to 8.5.
