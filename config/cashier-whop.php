<?php

return [

    /*
    |--------------------------------------------------------------------------
    | API credentials
    |--------------------------------------------------------------------------
    |
    | An account API key from Developer → API Keys in your Whop dashboard,
    | and the `biz_…` ID of the account it belongs to. Sandbox and production
    | keys are separate: use a sandbox key while WHOP_SANDBOX is true.
    |
    */

    'api_key' => env('WHOP_API_KEY'),

    'account_id' => env('WHOP_ACCOUNT_ID'),

    'sandbox' => (bool) env('WHOP_SANDBOX', false),

    /*
    |--------------------------------------------------------------------------
    | API version pin
    |--------------------------------------------------------------------------
    |
    | A date such as `2026-11-17`, sent as the Api-Version-Date header so
    | response shapes stay stable when Whop changes its API. Leave null to
    | receive the latest shapes.
    |
    */

    'api_version_date' => env('WHOP_API_VERSION_DATE'),

    /*
    |--------------------------------------------------------------------------
    | API base URL
    |--------------------------------------------------------------------------
    |
    | Leave null to use https://api.whop.com/api/v1, or the sandbox API when
    | `sandbox` is true. Set it only to point at a proxy or a mock server.
    |
    */

    'api_url' => env('WHOP_API_URL'),

    'timeout' => (int) env('WHOP_HTTP_TIMEOUT', 30),

    /*
    |--------------------------------------------------------------------------
    | Webhooks
    |--------------------------------------------------------------------------
    |
    | `secret` is the endpoint's signing secret exactly as Whop shows it,
    | including its `ws_` prefix. Do not strip or encode it.
    |
    | `tolerance` is how many seconds a delivery's timestamp may differ from
    | this server's clock before the delivery is rejected as a replay.
    |
    */

    'webhook' => [
        'secret' => env('WHOP_WEBHOOK_SECRET'),
        'path' => env('WHOP_WEBHOOK_PATH', 'whop/webhook'),
        'tolerance' => (int) env('WHOP_WEBHOOK_TOLERANCE', 300),
        'register_route' => (bool) env('WHOP_WEBHOOK_REGISTER_ROUTE', true),
    ],

];
