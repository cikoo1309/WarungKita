<?php

return [
    'business_name' => env('DAPURKITA_BUSINESS_NAME', 'DapurKita'),
    'business_timezone' => env('DAPURKITA_BUSINESS_TIMEZONE', 'Asia/Jakarta'),
    'currency' => env('DAPURKITA_CURRENCY', 'IDR'),

    'features' => [
        'cash_sessions' => env('DAPURKITA_FEATURE_CASH_SESSIONS', false),
        'supplier_payments' => env('DAPURKITA_FEATURE_SUPPLIER_PAYMENTS', true),
        'discounts' => env('DAPURKITA_FEATURE_DISCOUNTS', false),
        'sale_refunds' => env('DAPURKITA_FEATURE_SALE_REFUNDS', false),
        'multi_cash_drawer' => env('DAPURKITA_FEATURE_MULTI_CASH_DRAWER', false),
    ],
];
