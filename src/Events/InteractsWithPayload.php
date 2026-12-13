<?php

namespace WhopTools\Cashier\Events;

trait InteractsWithPayload
{
    /**
     * @param  array<string, mixed>  $payload  The verified, decoded delivery body.
     */
    public function __construct(public readonly array $payload) {}

    /**
     * The event type, such as `payment.succeeded`.
     */
    public function type(): string
    {
        return $this->payload['type'];
    }

    /**
     * The object the event is about.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        $data = $this->payload['data'] ?? [];

        return is_array($data) ? $data : [];
    }
}
