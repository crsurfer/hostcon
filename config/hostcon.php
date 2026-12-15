<?php

return [
    'mysite_url' => env('MYSITE_URL', 'http://127.0.0.1:8000'),
    'bridge_secret' => env('HOSTCON_BRIDGE_SECRET'),
    'simulate' => (bool) env('HOSTCON_SIMULATE_CHECKOUT', false),
    'stripe_secret' => env('HOSTCON_STRIPE_SECRET'),
    'stripe_webhook_secret' => env('HOSTCON_STRIPE_WEBHOOK_SECRET'),
    'stripe_annual_coupon' => env('HOSTCON_STRIPE_ANNUAL_COUPON'),
    'cloudflare_dns_token' => env('HOSTINO_CLOUDFLARE_DNS_TOKEN'),
    'storefront_qa' => (bool) env('HOSTINO_STOREFRONT_QA', false),
    'registrar_sandbox_token' => env('HOSTINO_REGISTRAR_SANDBOX_TOKEN'),
    'registrar_account_id' => env('HOSTINO_REGISTRAR_ACCOUNT_ID'),
    'admin_user_id' => env('HOSTINO_ADMIN_USER_ID'),
    'monthly' => 899,
    'first_year' => 7499,
    'yearly' => 8499,
];
