<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Delivery reliability
    |--------------------------------------------------------------------------
    | How many times the worker re-attempts a send when the gateway is
    | temporarily unavailable, and the back-off (seconds) between attempts.
    */
    'max_attempts' => (int) env('NOTIFICATION_MAX_ATTEMPTS', 3),

    'retry_backoff' => array_map(
        'intval',
        array_filter(explode(',', (string) env('NOTIFICATION_RETRY_BACKOFF', '5,15,30')))
    ),

    /*
    |--------------------------------------------------------------------------
    | Idempotency
    |--------------------------------------------------------------------------
    | How long an Idempotency-Key is remembered so a replayed request returns
    | the original batch instead of dispatching duplicates.
    */
    'idempotency_ttl' => (int) env('IDEMPOTENCY_TTL', 86400),

    /*
    |--------------------------------------------------------------------------
    | Mock gateway behaviour
    |--------------------------------------------------------------------------
    | The stub SMS/Email providers simulate the real world: a fraction of sends
    | fail transiently (retried), a fraction are permanently rejected, and the
    | asynchronous delivery receipt confirms or rejects after a short delay.
    */
    'gateway' => [
        'transient_failure_rate' => (float) env('GATEWAY_TRANSIENT_FAILURE_RATE', 0.15),
        'permanent_failure_rate' => (float) env('GATEWAY_PERMANENT_FAILURE_RATE', 0.05),
        'delivery_success_rate' => (float) env('GATEWAY_DELIVERY_SUCCESS_RATE', 0.9),
        'callback_min_delay' => (int) env('GATEWAY_CALLBACK_MIN_DELAY', 2),
        'callback_max_delay' => (int) env('GATEWAY_CALLBACK_MAX_DELAY', 6),
    ],

    /*
    |--------------------------------------------------------------------------
    | Per-channel send rate limits (messages / second)
    |--------------------------------------------------------------------------
    | Enforced in the worker via a Redis-backed limiter to protect downstream
    | providers from being overwhelmed by a large broadcast.
    */
    'rate_limits' => [
        'sms' => (int) env('GATEWAY_SMS_RATE_LIMIT', 50),
        'email' => (int) env('GATEWAY_EMAIL_RATE_LIMIT', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue names per priority class
    |--------------------------------------------------------------------------
    | Transactional traffic uses a dedicated queue that the worker drains before
    | the marketing queue, guaranteeing critical messages overtake bulk sends.
    */
    'queues' => [
        'transactional' => 'transactional',
        'marketing' => 'marketing',
    ],

];
