# Kartiora Design System (Extracted from Existing Platform)

Source files audited: `resources/views/public/landing.blade.php`, `resources/views/auth/login.blade.php`, `resources/views/layouts/storefront.blade.php`.

## Color Tokens
- `--kt-navy: #133984` (Primary brand navy — headings, nav links, key borders, dark bands)
- `--kt-navy-deep: #0A1636` (Dark footer & deep contrast band)
- `--kt-orange: #F97B27` (Primary action accent — used with restraint)
- `--kt-orange-hover: #E0600C` (Interactive hover state)
- `--kt-orange-text: #B84A00` (WCAG AA compliant orange for small text/labels on light backgrounds)
- `--kt-orange-tint: #FFF3EA` (Subtle highlight tint)
- `--kt-bg: #FFFFFF` (Primary page canvas)
- `--kt-surface: #F5F7F9` (Alternating light neutral surface)
- `--kt-ink: #132240` (Primary body & dark heading ink)
- `--kt-text: #27324A` (Body copy)
- `--kt-muted: #55627A` (Secondary copy — >= 4.5:1 on `#FFFFFF` and `#F5F7F9`)
- `--kt-line: #E3E8EE` (1px hairline border)

## Typography
- **Display / Headings:** `'Outfit', system-ui, -apple-system, sans-serif` (weights 600, 700, 800; tight tracking `-0.02em`)
- **Body / UI:** `'DM Sans', system-ui, -apple-system, sans-serif` (weights 400, 500, 600, 700; 16px base, 1.62 line-height, 60–68ch max measure)

## Spacing, Grid & Radius Language
- **Container:** `max-width: 1160px`, horizontal padding `20px`
- **Corner Radius:** Crisp editorial `12px` for cards/panels, `8px` for inputs/buttons (no 28px bubbly AI cards; pills reserved only for small tags)
- **Elevation:** Flat surfaces with `1px solid var(--kt-line)` hairlines; zero glassmorphism, zero heavy colored drop-shadows
- **Icons:** Single consistent `1.75px` stroke monochrome SVG line icons (zero emoji)
- **Motion:** Subtle 150ms color/border hover transitions only; honors `@media (prefers-reduced-motion: reduce)`.
