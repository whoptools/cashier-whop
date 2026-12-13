<?php

namespace WhopTools\Cashier\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;

/**
 * An error response from the Whop API.
 *
 * Whop's errors look like {"error": {"type": "bad_request", "message": "…",
 * "code": "…"}}, where `code` is only present for some refusals.
 */
final class WhopApiException extends RuntimeException
{
    /**
     * @param  array<string, mixed>|null  $body
     */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly ?array $body = null,
    ) {
        parent::__construct($message, $status);
    }

    public static function fromResponse(Response $response): self
    {
        $body = $response->json();
        $body = is_array($body) ? $body : null;

        $detail = data_get($body, 'error.message');
        $message = "Whop API request failed with HTTP {$response->status()}";

        return new self(
            is_string($detail) && $detail !== '' ? "{$message}: {$detail}" : $message,
            $response->status(),
            $body,
        );
    }

    /**
     * Whop's machine-readable error type, such as `bad_request`.
     */
    public function errorType(): ?string
    {
        $type = data_get($this->body, 'error.type');

        return is_string($type) ? $type : null;
    }

    /**
     * The specific refusal reason, when Whop provides one.
     */
    public function errorCode(): ?string
    {
        $code = data_get($this->body, 'error.code');

        return is_string($code) ? $code : null;
    }
}
