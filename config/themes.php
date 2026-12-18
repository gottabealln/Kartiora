<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Required Theme Templates (Contract v1)
    |--------------------------------------------------------------------------
    | Every dynamic theme package MUST provide all templates listed below
    | inside its views/ directory (using dot notation, e.g. auth.login ->
    | views/auth/login.blade.php). Install validation fails if any are missing.
    */
    'required_templates' => [
        'home',
        'collection',
        'search',
        'product',
        'cart',
        'checkout',
        'order-confirmation',
        'auth.login',
        'auth.register',
        'auth.forgot-password',
        'auth.reset-password',
        'account.dashboard',
        'account.profile',
        'account.orders',
        'account.order-detail',
        'account.addresses',
        'account.wishlist',
        'pages.static',
        'pages.contact',
        'errors.404',
        'errors.500',
    ],

    /*
    |--------------------------------------------------------------------------
    | Optional Theme Templates
    |--------------------------------------------------------------------------
    | Templates that a theme may optionally provide. If absent, the platform
    | falls back to the closest standard template or default view.
    */
    'optional_templates' => [
        'returns.request',
        'track',
    ],

    /*
    |--------------------------------------------------------------------------
    | Supported Contract Versions
    |--------------------------------------------------------------------------
    */
    'supported_contracts' => ['1'],
];
