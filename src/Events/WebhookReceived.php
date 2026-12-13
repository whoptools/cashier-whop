<?php

namespace WhopTools\Cashier\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dispatched for every verified Whop delivery, before any handler runs.
 */
class WebhookReceived
{
    use Dispatchable;
    use InteractsWithPayload;
}
