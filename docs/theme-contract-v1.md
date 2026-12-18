# Kartiora Theme Contract v1 (`"contract": "1"`)

Every dynamic theme uploaded to Kartiora declares `"contract": "1"` in `theme.json`. Contract v1 freezes the read-only `$kt` (`App\Theme\ThemeContext`) interface so themes never break across platform upgrades.

---

## 1. Single Injected Variable: `$kt`
Controllers never pass loose variables to theme views. All data is accessed through `$kt`:

- **`$kt->store`**: `id`, `name`, `slug`, `tagline`, `logo_url`, `currency`, `symbol`, `shipping_note`, `return_policy`
- **`$kt->cart`**: `count`, `subtotal`, `subtotal_paise`, `items` (`id`, `name`, `price`, `qty`, `image_url`)
- **`$kt->menu`**: array of `['label' => string, 'url' => string]`
- **`$kt->page`**: page-specific data (`title`, `products`, `product`, `categories`)
- **`$kt->theme`**: `slug`, `name`, `version`
- **`$kt->setting(string $key, mixed $default = null)`**: reads the seller's customized setting value (falling back to the manifest default)
- **`$kt->cssVars()`**: returns safely escaped `--kt-*` inline CSS custom properties for the root element

## 2. Assets & Components
- **Versioned Assets**: Always reference assets via `{{ theme_asset('theme.css') }}` → resolves to `/themes/{slug}/{version}/theme.css`.
- **Anonymous Components**: Place partials in `components/` and invoke via `<x-theme::product-card :product="$item" />`.

## 3. Reserved Variable Names (Forbidden to Shadow)
`kt`, `store`, `cart`, `page`, `errors`, `loop`, `slot`, `attributes`, `component`, `__env`, `app`, `request`, `session`.

## 4. Security & Isolation Rules
- **Blade**: `@php`, `<?php`, `<?=`, `extract()`, `compact()`, `$$`, `@inject`, `@use`, `env()`, `config()`, `DB::`, `eval`, `exec`, `system`, `shell_exec`, `file_get_contents`, and `include`/`require` are strictly rejected on upload.
- **CSS**: Prefix all classes with `kt-` and wrap the root element in `class="kt kt-{{ $kt->theme['slug'] }}" style="{{ $kt->cssVars() }}"`.
- **JS**: Run inside an IIFE or ES module and interact with the platform only via `window.Kartiora`.
- **SVG**: Scripts (`<script`) and inline event handlers (`on*=`) are rejected.


---

## Complete Required Template List (Full-Storefront Coverage)

Defined in `config/themes.php` (`themes.required_templates`). Every theme package MUST include `views/layouts/app.blade.php` (with `data-theme="{{ e($kt->theme['slug']) }}"` on `<body>`) and all 21 templates below:

| Template Key | File Path | Purpose |
|---|---|---|
| `home` | `views/home.blade.php` | Storefront landing page |
| `collection` | `views/collection.blade.php` | Category / product listing |
| `search` | `views/search.blade.php` | Storefront search results |
| `product` | `views/product.blade.php` | Product detail page (PDP) |
| `cart` | `views/cart.blade.php` | Shopping cart page |
| `checkout` | `views/checkout.blade.php` | Checkout flow |
| `order-confirmation` | `views/order-confirmation.blade.php` | Post-order confirmation |
| `auth.login` | `views/auth/login.blade.php` | Buyer sign-in |
| `auth.register` | `views/auth/register.blade.php` | Buyer registration |
| `auth.forgot-password` | `views/auth/forgot-password.blade.php` | Password reset request |
| `auth.reset-password` | `views/auth/reset-password.blade.php` | Password reset form |
| `account.dashboard` | `views/account/dashboard.blade.php` | Buyer account overview |
| `account.profile` | `views/account/profile.blade.php` | Buyer profile editor |
| `account.orders` | `views/account/orders.blade.php` | Buyer order history & tracking |
| `account.order-detail` | `views/account/order-detail.blade.php` | Single order details |
| `account.addresses` | `views/account/addresses.blade.php` | Saved shipping addresses |
| `account.wishlist` | `views/account/wishlist.blade.php` | Saved wishlist items |
| `pages.static` | `views/pages/static.blade.php` | About, Privacy, Terms, Refund, FAQ |
| `pages.contact` | `views/pages/contact.blade.php` | Store contact form |
| `errors.404` | `views/errors/404.blade.php` | Storefront 404 page |
| `errors.500` | `views/errors/500.blade.php` | Storefront 500 error page |
