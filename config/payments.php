<?php

return ['gateway' => env('PAYMENT_GATEWAY', 'stripe'), 'stripe_key' => env('STRIPE_KEY'), 'stripe_secret' => env('STRIPE_SECRET'), 'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'), 'currency' => strtoupper(env('STRIPE_TEST_CURRENCY', 'JOD')), 'usd_rate_micros' => (int) env('STRIPE_TEST_USD_RATE_MICROS', 0)];
