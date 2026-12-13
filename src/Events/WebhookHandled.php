<?php

namespace WhopTools\Cashier\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dispatched after a verified Whop delivery has been handled.
 */
class WebhookHandled
{
    use Dispatchable;
    use InteractsWithPayload;
}
