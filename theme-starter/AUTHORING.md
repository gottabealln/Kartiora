# Kartiora Theme Authoring Guide (Contract v1)

Follow these rules when building a zip theme package for Kartiora:

1. **Top-level `theme.json`**: Zip the contents of your theme folder directly so `theme.json` sits at the root (not inside a parent folder).
2. **Read data only through `$kt` and `$kt->setting()`**: Never assume loose controller variables.
3. **Never define variables or shadow reserved names**: Use `@foreach`, `@if`, and `<x-theme::...>` component props only. Never use `@php`, `<?php`, `extract()`, `compact()`, `DB::`, `env()`, or `config()`.
4. **Use anonymous components**: Place partials in `components/` and call them with `<x-theme::product-card :item="$item" />`.
5. **Prefix CSS with `kt-` and CSS vars with `--kt-`**: Apply `class="kt kt-{{ $kt->theme['slug'] }}" style="{{ $kt->cssVars() }}"` on `<body>`.
6. **JavaScript isolation**: Wrap all JS inside an IIFE or ES module and interact with the platform only through `window.Kartiora`.
7. **Assets via `theme_asset()`**: Always load CSS/JS/images with `{{ theme_asset('theme.css') }}`.


## Required Templates (All 21)
Every theme must include `views/layouts/app.blade.php` (carrying `data-theme="{{ e($kt->theme['slug']) }}"`) plus all 21 templates defined in `config/themes.php`:
`home`, `collection`, `search`, `product`, `cart`, `checkout`, `order-confirmation`, `auth.login`, `auth.register`, `auth.forgot-password`, `auth.reset-password`, `account.dashboard`, `account.profile`, `account.orders`, `account.order-detail`, `account.addresses`, `account.wishlist`, `pages.static`, `pages.contact`, `errors.404`, `errors.500`.
