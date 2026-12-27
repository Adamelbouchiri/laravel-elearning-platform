<?php

return [
    'pk' => env('STRIPE_KEY'),
    'sk' => env('STRIPE_SECRET'),

    // Proves that a webhook really comes from Stripe.
    'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),

    // Must be a currency with two decimals: prices are entered as 45.00.
    'currency' => env('STRIPE_CURRENCY', 'usd'),
];
