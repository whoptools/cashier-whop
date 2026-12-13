<?php

namespace WhopTools\Cashier\Exceptions;

use RuntimeException;

final class InvalidWebhookSignature extends RuntimeException
{
    public static function missingHeaders(): self
    {
        return new self('The webhook-id, webhook-timestamp and webhook-signature headers are required.');
    }

    public static function malformedTimestamp(): self
    {
        return new self('The webhook-timestamp header must be a Unix timestamp in seconds.');
    }

    public static function timestampOutsideTolerance(int $tolerance): self
    {
        return new self("The webhook timestamp is more than {$tolerance} seconds from the current time.");
    }

    public static function noMatchingSignature(): self
    {
        return new self('No webhook signature matched the payload.');
    }
}
