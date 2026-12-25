<?php
return [
    'grace_days_default' => (int) env('STUDYFLOW_GRACE_DAYS', 3),
    'razorpay' => [
        'key' => env('RAZORPAY_KEY'),
        'secret' => env('RAZORPAY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],
];
