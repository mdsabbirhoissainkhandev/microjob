<?php

return [
    'commission_percentage' => (int) env('MARKETPLACE_COMMISSION_PERCENTAGE', 10),
    'currency' => 'BDT',
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    'sslcommerz' => [
        'store_id' => env('SSLCOMMERZ_STORE_ID', 'testbox'),
        'store_password' => env('SSLCOMMERZ_STORE_PASSWORD', 'qwerty'),
        'sandbox' => (bool) env('SSLCOMMERZ_SANDBOX', true),
        'api_url' => env('SSLCOMMERZ_SANDBOX', true)
            ? 'https://sandbox.sslcommerz.com'
            : 'https://securepay.sslcommerz.com',
    ],
];
