<?php

return [
    // Business display settings
    'business_name' => env('GD_BUSINESS_NAME', 'GasDelivery'),
    'currency' => 'BDT',
    'currency_symbol' => '৳',
    'timezone' => env('GD_TIMEZONE', 'Asia/Dhaka'),

    // Default delivery charge added to new orders (admin can override per order)
    'delivery_fee' => (float) env('GD_DELIVERY_FEE', 0),

    // Live tracking
    'tracking' => [
        // A rider with no ping for this many minutes is shown as "offline" on the map
        'stale_after_minutes' => (int) env('GD_TRACKING_STALE_MINUTES', 5),
        // GPS trail rows older than this are pruned daily
        'retention_days' => (int) env('GD_TRACKING_RETENTION_DAYS', 7),
        // Max GPS points accepted per batch upload
        'max_batch' => 50,
    ],
];
