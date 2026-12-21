<?php

/**
 * Per-Theme Editor Schemas & Shared/Theme-Specific Classification
 *
 * Built-in themes ('classic', 'editorial', 'boutique', 'harvest') declare their
 * supported sections, editor groups, theme-specific defaults, and validation rules here.
 * Dynamic zip themes ('ivory-studio', 'midnight-luxe', and any future uploaded theme)
 * automatically build their schema from their own theme.json manifest.
 */
return [
    'schema_version' => '1',

    // Keys classified as SHARED STORE CONTENT (stored once in store_settings, shared across all themes)
    'shared_keys' => [
        'announcement'   => ['text', 'link'],
        'header'         => ['store_name', 'logo', 'logo_alt'],
        'hero'           => ['slides'],
        'categories'     => ['items'],
        'promo'          => ['eyebrow', 'headline', 'text', 'image', 'image_alt', 'focal_point', 'cta_label', 'cta_link', 'countdown_end'],
        'custom_banners' => '*',
        'footer'         => ['about_text', 'contact_email', 'contact_phone', 'address', 'instagram', 'facebook', 'twitter', 'shipping_text', 'return_text'],
        'widgets'        => ['chat_label', 'notif_title', 'notif_message', 'notif_accept_label', 'notif_dismiss_label'],
    ],

    // Keys classified as THEME-SPECIFIC DESIGN (stored per (store_id, theme_key, status))
    'theme_specific_keys' => [
        'announcement'       => ['enabled', 'bg_color', 'text_color'],
        'header'             => ['show_logo', 'show_store_name', 'show_search', 'show_loyalty', 'sticky'],
        'hero'               => ['autoplay', 'autoplay_ms', 'overlay_darkness', 'text_alignment', 'text_color'],
        'categories'         => ['enabled', 'title', 'view_all_label'],
        'product_sections'   => '*',
        'promo'              => ['enabled'],
        'footer'             => ['enabled'],
        'widgets'            => ['chat_enabled', 'notif_enabled'],
        'section_order'      => '*',
        'section_visibility' => '*',
    ],

    // Built-in theme definitions
    'builtin_themes' => [
        'classic' => [
            'key'      => 'classic',
            'label'    => 'Classic',
            'kind'     => 'builtin',
            'sections' => ['announcement', 'header', 'hero', 'categories', 'product_sections', 'promo', 'custom_banners', 'footer', 'widgets', 'layout'],
            'defaults' => [
                'announcement'       => ['enabled' => true, 'bg_color' => '#003B95', 'text_color' => '#FFFFFF'],
                'header'             => ['show_logo' => true, 'show_store_name' => true, 'show_search' => true, 'show_loyalty' => true, 'sticky' => true],
                'hero'               => ['autoplay' => true, 'autoplay_ms' => 4500, 'overlay_darkness' => 45, 'text_alignment' => 'center', 'text_color' => 'auto'],
                'categories'         => ['enabled' => true, 'title' => 'Shop by Category', 'view_all_label' => 'View all'],
                'promo'              => ['enabled' => true],
                'footer'             => ['enabled' => true],
                'widgets'            => ['chat_enabled' => true, 'notif_enabled' => true],
                'section_order'      => ['hero', 'categories', 'products', 'promo', 'trust', 'reviews', 'footer'],
                'section_visibility' => ['hero' => true, 'categories' => true, 'products' => true, 'promo' => true, 'trust' => true, 'reviews' => true, 'footer' => true],
            ],
        ],
        'editorial' => [
            'key'      => 'editorial',
            'label'    => 'Editorial',
            'kind'     => 'builtin',
            'sections' => ['announcement', 'header', 'hero', 'categories', 'product_sections', 'promo', 'custom_banners', 'footer', 'widgets', 'layout'],
            'defaults' => [
                'announcement'       => ['enabled' => true, 'bg_color' => '#0F172A', 'text_color' => '#FFFFFF'],
                'header'             => ['show_logo' => true, 'show_store_name' => true, 'show_search' => true, 'show_loyalty' => true, 'sticky' => true],
                'hero'               => ['autoplay' => true, 'autoplay_ms' => 5000, 'overlay_darkness' => 40, 'text_alignment' => 'left', 'text_color' => 'light'],
                'categories'         => ['enabled' => true, 'title' => 'Shop by Space', 'view_all_label' => 'Explore all'],
                'promo'              => ['enabled' => true],
                'footer'             => ['enabled' => true],
                'widgets'            => ['chat_enabled' => true, 'notif_enabled' => true],
                'section_order'      => ['hero', 'categories', 'products', 'promo', 'trust', 'reviews', 'footer'],
                'section_visibility' => ['hero' => true, 'categories' => true, 'products' => true, 'promo' => true, 'trust' => true, 'reviews' => true, 'footer' => true],
            ],
        ],
        'boutique' => [
            'key'      => 'boutique',
            'label'    => 'Boutique',
            'kind'     => 'builtin',
            'sections' => ['announcement', 'header', 'hero', 'categories', 'product_sections', 'promo', 'custom_banners', 'footer', 'widgets', 'layout'],
            'defaults' => [
                'announcement'       => ['enabled' => true, 'bg_color' => '#FF7A00', 'text_color' => '#FFFFFF'],
                'header'             => ['show_logo' => true, 'show_store_name' => true, 'show_search' => true, 'show_loyalty' => true, 'sticky' => true],
                'hero'               => ['autoplay' => true, 'autoplay_ms' => 4000, 'overlay_darkness' => 35, 'text_alignment' => 'left', 'text_color' => 'auto'],
                'categories'         => ['enabled' => true, 'title' => 'Explore Collections', 'view_all_label' => 'See all'],
                'promo'              => ['enabled' => true],
                'footer'             => ['enabled' => true],
                'widgets'            => ['chat_enabled' => true, 'notif_enabled' => true],
                'section_order'      => ['hero', 'categories', 'products', 'promo', 'trust', 'reviews', 'footer'],
                'section_visibility' => ['hero' => true, 'categories' => true, 'products' => true, 'promo' => true, 'trust' => true, 'reviews' => true, 'footer' => true],
            ],
        ],
        'harvest' => [
            'key'      => 'harvest',
            'label'    => 'Artisan',
            'kind'     => 'builtin',
            'sections' => ['announcement', 'header', 'hero', 'categories', 'product_sections', 'promo', 'custom_banners', 'footer', 'widgets', 'layout'],
            'defaults' => [
                'announcement'       => ['enabled' => true, 'bg_color' => '#1B4D3E', 'text_color' => '#FFFFFF'],
                'header'             => ['show_logo' => true, 'show_store_name' => true, 'show_search' => true, 'show_loyalty' => true, 'sticky' => true],
                'hero'               => ['autoplay' => true, 'autoplay_ms' => 4500, 'overlay_darkness' => 30, 'text_alignment' => 'left', 'text_color' => 'light'],
                'categories'         => ['enabled' => true, 'title' => 'Highlighted Categories', 'view_all_label' => 'View all'],
                'promo'              => ['enabled' => true],
                'footer'             => ['enabled' => true],
                'widgets'            => ['chat_enabled' => true, 'notif_enabled' => true],
                'section_order'      => ['hero', 'categories', 'products', 'promo', 'trust', 'reviews', 'footer'],
                'section_visibility' => ['hero' => true, 'categories' => true, 'products' => true, 'promo' => true, 'trust' => true, 'reviews' => true, 'footer' => true],
            ],
        ],
    ],
];
