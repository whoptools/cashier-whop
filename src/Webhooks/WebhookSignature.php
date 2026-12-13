<?php

namespace WhopTools\Cashier\Webhooks;

use InvalidArgumentException;
use Illuminate\Support\Str;
use WhopTools\Cashier\Exceptions\InvalidWebhookSignature;

/**
 * Verifies and produces Standard Webhooks signatures the way Whop does.
 *
 * Whop HMACs with the literal bytes of the secret it issues, `ws_` prefix
 * included. Generic Standard Webhooks libraries base64-decode the secret to
 * derive their key, which derives the wrong key for Whop, so this class takes
 * the secret verbatim. The signed content and header format are otherwise
 * exactly the Standard Webhooks specification:
 *
 *   webhook-signature: v1,base64(HMAC-SHA256(secret, "{id}.{timestamp}.{body}"))
 */
final class WebhookSignature
{
    public function __construct(
        private readonly string $secret,
        private readonly int $tolerance = 300,
    ) {
        if ($secret === '') {
            throw new InvalidArgumentException('A Whop webhook secret is required to verify signatures.');
        }
    }

    /**
     * @throws InvalidWebhookSignature
     */
    public function verify(
        string $payload,
        ?string $id,
        ?string $timestamp,
        ?string $signatureHeader,
        ?int $now = null,
    ): void {
        if (blank($id) || blank($timestamp) || blank($signatureHeader)) {
            throw InvalidWebhookSignature::missingHeaders();
        }

        if (! ctype_digit($timestamp)) {
            throw InvalidWebhookSignature::malformedTimestamp();
        }

        $now ??= time();

        if (abs($now - (int) $timestamp) > $this->tolerance) {
            throw InvalidWebhookSignature::timestampOutsideTolerance($this->tolerance);
        }

        $expected = $this->signature($id, (int) $timestamp, $payload);

        foreach (preg_split('/\s+/', trim($signatureHeader)) as $candidate) {
            [$version, $signature] = array_pad(explode(',', $candidate, 2), 2, '');

            if ($version === 'v1' && hash_equals($expected, $signature)) {
                return;
            }
        }

        throw InvalidWebhookSignature::noMatchingSignature();
    }

    /**
     * The `webhook-signature` header value for a delivery.
     */
    public function sign(string $id, int $timestamp, string $payload): string
    {
        return 'v1,'.$this->signature($id, $timestamp, $payload);
    }

    /**
     * Signed headers for a payload, as Whop would send them. Useful for
     * sending fake deliveries to your webhook route in tests.
     *
     * @return array{webhook-id: string, webhook-timestamp: string, webhook-signature: string}
     */
    public function headers(string $payload, ?string $id = null, ?int $timestamp = null): array
    {
        $id ??= 'msg_'.Str::random(24);
        $timestamp ??= time();

        return [
            'webhook-id' => $id,
            'webhook-timestamp' => (string) $timestamp,
            'webhook-signature' => $this->sign($id, $timestamp, $payload),
        ];
    }

    private function signature(string $id, int $timestamp, string $payload): string
    {
        return base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.{$payload}", $this->secret, true));
    }
}
