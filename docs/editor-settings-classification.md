# Storefront Editor — Settings Classification

Every setting in the Storefront Editor is classified as either **Shared Store Content** (follows the seller across every theme in `store_settings`) or **Theme-Specific Design** (scoped strictly per `(store_id, theme_key, status)` in `store_theme_settings`).

## 1. Shared Store Content (`store_settings`)

Follows the seller automatically when switching between Classic, Editorial, Boutique, Artisan, Ivory Studio, Midnight Luxe, or any future theme:

| Group | Key Path | Type | Description |
|---|---|---|---|
| Announcement | `announcement.text` | `text` | Announcement bar message |
| Announcement | `announcement.link` | `link` | Announcement bar destination URL |
| Header & Logo | `header.store_name` | `text` | Store display name |
| Header & Logo | `header.logo` | `image` | Store logo URL |
| Header & Logo | `header.logo_alt` | `text` | Logo alt text |
| Hero & Banners | `hero.slides` | `list` | Seller-authored hero banner slides (eyebrow, headline, subheadline, CTA, image, alt, focal point) |
| Categories | `categories.items` | `list` | Seller-managed category thumbnails & enabled list |
| Promo / Deal | `promo.eyebrow`, `promo.headline`, `promo.text`, `promo.image`, `promo.image_alt`, `promo.focal_point`, `promo.cta_label`, `promo.cta_link`, `promo.countdown_end` | `text` / `image` / `link` | Seller's featured deal copy & media |
| Custom Banners | `custom_banners` | `list` | Seller's custom offer banners |
| Footer & Contact | `footer.about_text`, `footer.contact_email`, `footer.contact_phone`, `footer.address`, `footer.instagram`, `footer.facebook`, `footer.twitter`, `footer.shipping_text`, `footer.return_text` | `text` / `textarea` / `link` | Store contact, social links, policies & address |
| Floating Widgets | `widgets.chat_label`, `widgets.notif_title`, `widgets.notif_message`, `widgets.notif_accept_label`, `widgets.notif_dismiss_label` | `text` | Seller's chat & notification copy |

## 2. Theme-Specific Design (`store_theme_settings`)

Stored, previewed, drafted, published, and versioned independently per theme:

| Group | Key Path | Type | Default | Ambiguity / Decision Note |
|---|---|---|---|---|
| Announcement | `announcement.enabled` | `boolean` | `true` | Controls section visibility per theme |
| Announcement | `announcement.bg_color` | `color` | `""` | Theme-specific color override |
| Announcement | `announcement.text_color` | `color` | `""` | Theme-specific color override |
| Header & Logo | `header.show_logo` | `boolean` | `true` | Layout toggle per theme |
| Header & Logo | `header.show_store_name` | `boolean` | `true` | Layout toggle per theme |
| Header & Logo | `header.show_search` | `boolean` | `true` | Header chrome toggle per theme |
| Header & Logo | `header.show_loyalty` | `boolean` | `true` | Header chrome toggle per theme |
| Header & Logo | `header.sticky` | `boolean` | `true` | Header behavior per theme |
| Hero & Banners | `hero.autoplay` | `boolean` | `true` | Animation/motion behavior per theme |
| Hero & Banners | `hero.autoplay_ms` | `number` | `4500` | Timing per theme |
| Hero & Banners | `hero.overlay_darkness` | `number` | `45` | Visual contrast per theme |
| Hero & Banners | `hero.text_alignment` | `select` | `center` | Layout alignment per theme |
| Hero & Banners | `hero.text_color` | `select` | `auto` | Visual styling per theme |
| Categories | `categories.enabled` | `boolean` | `true` | Section visibility per theme |
| Categories | `categories.title` | `text` | per-theme | Treated as theme-specific (e.g., "Shop by Space" vs "Browse Collections") |
| Categories | `categories.view_all_label` | `text` | `View all` | Label styling per theme |
| Product Sections | `product_sections` | `list` | per-theme | Section layout/limits/titles differ per theme |
| Promo / Deal | `promo.enabled` | `boolean` | `true` | Section visibility per theme |
| Footer | `footer.enabled` | `boolean` | `true` | Section visibility per theme |
| Floating Widgets | `widgets.chat_enabled` | `boolean` | `true` | Widget visibility per theme |
| Floating Widgets | `widgets.notif_enabled` | `boolean` | `true` | Widget visibility per theme |
| Layout | `section_order` | `list` | per-theme | Section ordering per theme |
| Layout | `section_visibility` | `object` | per-theme | Section visibility map per theme |
| Dynamic Zip Themes | `theme.json` `settings[]` keys (e.g. `primary_color`, `accent_color`, `hero_title`, `show_announcement_bar`, etc.) | per-schema | per-manifest | Declared dynamically in each zip theme's `theme.json` |
