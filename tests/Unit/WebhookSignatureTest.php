<?php

namespace WhopTools\Cashier\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use WhopTools\Cashier\Exceptions\InvalidWebhookSignature;
use WhopTools\Cashier\Webhooks\WebhookSignature;

class WebhookSignatureTest extends TestCase
{
    private const SECRET = 'ws_test_0123456789abcdef';

    private const NOW = 1_800_000_000;

    #[Test]
    public function it_matches_the_standard_webhooks_reference_vector(): void
    {
        // The specification's published test vector. Its `whsec_` secret is
        // base64 for the key bytes; Whop uses its secret's bytes directly,
        // so passing the decoded bytes must reproduce the reference output.
        $key = base64_decode('MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw');
        $signer = new WebhookSignature($key);

        $this->assertSame(
            'v1,g0hM9SsE+OTPJTGt/tmIKtSyZlE3uFJELVlNIOLJ1OE=',
            $signer->sign('msg_p5jXN8AQM9LWM0D4loKWxJek', 1614265330, '{"test": 2432232314}'),
        );
    }

    #[Test]
    public function it_signs_with_the_literal_secret_including_its_prefix(): void
    {
        $signer = new WebhookSignature(self::SECRET);
        $expected = base64_encode(hash_hmac('sha256', 'msg_1.'.self::NOW.'.{}', self::SECRET, true));

        $this->assertSame("v1,{$expected}", $signer->sign('msg_1', self::NOW, '{}'));
    }

    #[Test]
    public function it_accepts_a_valid_signature(): void
    {
        $this->expectNotToPerformAssertions();

        $signer = new WebhookSignature(self::SECRET);
        $payload = '{"type":"payment.succeeded"}';

        $signer->verify($payload, 'msg_1', (string) self::NOW, $signer->sign('msg_1', self::NOW, $payload), self::NOW);
    }

    #[Test]
    public function it_accepts_when_any_of_several_signatures_matches(): void
    {
        $this->expectNotToPerformAssertions();

        $signer = new WebhookSignature(self::SECRET);
        $header = 'v1,bm90LXRoaXMtb25l v2,ignored '.$signer->sign('msg_1', self::NOW, '{}');

        $signer->verify('{}', 'msg_1', (string) self::NOW, $header, self::NOW);
    }

    #[Test]
    public function it_rejects_a_modified_payload(): void
    {
        $signer = new WebhookSignature(self::SECRET);
        $header = $signer->sign('msg_1', self::NOW, '{"amount":"10.00"}');

        $this->expectException(InvalidWebhookSignature::class);

        $signer->verify('{"amount":"99.00"}', 'msg_1', (string) self::NOW, $header, self::NOW);
    }

    #[Test]
    public function it_rejects_a_signature_bound_to_another_message_id(): void
    {
        $signer = new WebhookSignature(self::SECRET);
        $header = $signer->sign('msg_1', self::NOW, '{}');

        $this->expectException(InvalidWebhookSignature::class);

        $signer->verify('{}', 'msg_2', (string) self::NOW, $header, self::NOW);
    }

    #[Test]
    public function it_rejects_a_signature_made_with_another_secret(): void
    {
        $header = (new WebhookSignature('ws_other'))->sign('msg_1', self::NOW, '{}');

        $this->expectException(InvalidWebhookSignature::class);

        (new WebhookSignature(self::SECRET))->verify('{}', 'msg_1', (string) self::NOW, $header, self::NOW);
    }

    #[Test]
    public function it_rejects_a_signature_made_with_the_base64_decoded_secret(): void
    {
        // The mistake generic Standard Webhooks libraries make with Whop.
        $decoded = base64_decode(substr(self::SECRET, 3));
        $header = (new WebhookSignature($decoded))->sign('msg_1', self::NOW, '{}');

        $this->expectException(InvalidWebhookSignature::class);

        (new WebhookSignature(self::SECRET))->verify('{}', 'msg_1', (string) self::NOW, $header, self::NOW);
    }

    #[Test]
    public function it_rejects_stale_and_future_timestamps(): void
    {
        $signer = new WebhookSignature(self::SECRET, tolerance: 300);

        foreach ([self::NOW - 301, self::NOW + 301] as $timestamp) {
            $header = $signer->sign('msg_1', $timestamp, '{}');

            try {
                $signer->verify('{}', 'msg_1', (string) $timestamp, $header, self::NOW);
                $this->fail("Timestamp {$timestamp} should have been rejected.");
            } catch (InvalidWebhookSignature $exception) {
                $this->assertStringContainsString('300 seconds', $exception->getMessage());
            }
        }
    }

    #[Test]
    public function it_accepts_timestamps_at_the_edge_of_the_tolerance(): void
    {
        $this->expectNotToPerformAssertions();

        $signer = new WebhookSignature(self::SECRET, tolerance: 300);
        $timestamp = self::NOW - 300;

        $signer->verify('{}', 'msg_1', (string) $timestamp, $signer->sign('msg_1', $timestamp, '{}'), self::NOW);
    }

    #[Test]
    public function it_rejects_missing_headers(): void
    {
        $signer = new WebhookSignature(self::SECRET);
        $header = $signer->sign('msg_1', self::NOW, '{}');

        foreach ([[null, (string) self::NOW, $header], ['msg_1', null, $header], ['msg_1', (string) self::NOW, null], ['msg_1', (string) self::NOW, '']] as [$id, $timestamp, $signature]) {
            try {
                $signer->verify('{}', $id, $timestamp, $signature, self::NOW);
                $this->fail('Missing headers should have been rejected.');
            } catch (InvalidWebhookSignature $exception) {
                $this->assertStringContainsString('headers are required', $exception->getMessage());
            }
        }
    }

    #[Test]
    public function it_rejects_a_non_numeric_timestamp(): void
    {
        $signer = new WebhookSignature(self::SECRET);

        $this->expectExceptionMessage('Unix timestamp');

        $signer->verify('{}', 'msg_1', '2026-11-17T00:00:00Z', 'v1,abc', self::NOW);
    }

    #[Test]
    public function it_requires_a_secret(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new WebhookSignature('');
    }
}
