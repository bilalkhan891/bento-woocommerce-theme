# Bento WooCommerce Theme

A lightweight, conversion-focused **WooCommerce theme** with a soft "Bento Studio" look: frosted rounded cards, pill buttons, the Geist font and a single brand accent colour. The **layout follows the standard e-commerce structure** shoppers already know, so nothing is confusing; the design trends live only in the visual skin.

**🔴 Live demo: [mdhlstore.pk](https://mdhlstore.pk)** (the official MDHL products store in Pakistan, where this theme was built and runs in production).

![Bento WooCommerce theme on mdhlstore.pk](.github/preview.jpg)

## Features
- **Header:** logo, menu with a categories mega-menu, a search pill with live results, wishlist, cart (with count) and account buttons
- **Home:** hero banner (featured ★ product or image), trust/promises bar, shop-by-category grid, product rows (new, on sale, best sellers)
- **Product cards:** sale/new/sold-out badges, hover image, wishlist, quick view, **Add to cart + Buy now**
- **Shop:** filter drawer (categories, price, stock, sale, attributes), sort, active filter chips, pagination
- **Product page:** gallery, stock + SKU line, qty −/+, Add to cart + Buy now, promises box, tabs, **reviews with photos**, sticky add-to-cart bar on phones
- **Cart drawer** with AJAX add to cart, quantity and remove
- **Phone bottom bar** (Home, Shop, Filter/Search, Wishlist, Cart)
- Cash-on-delivery-first copy, WhatsApp contact shortcode, customizable promises and announcement bar
- Plain PHP + vanilla JS (no jQuery in theme code, no page builder), self-hosted 28 KB variable font

## Design system
Three CSS layers, all driven by design tokens (primitives → semantic → component):

| File | Role |
|---|---|
| `assets/css/tokens-bento.css` | Active tokens: colours, type scale, spacing, radius, shadows, motion, component sizes |
| `assets/css/tokens-showroom.css` | Alternative Apple-style token set with the **same token names** (swap it in `inc/assets.php`) |
| `assets/css/main.css` | Base layout and components |
| `assets/css/bento.css` | The Bento visual layer |

Change the brand colour in **Appearance → Customize → MDHL Store** (the settings panel keeps its original name) or edit the `--p-orange-*` tokens.

## Install
1. Download this repo as a ZIP (or `git clone` it into `wp-content/themes/`).
2. Activate WooCommerce, then activate **Bento WooCommerce** under Appearance → Themes.
3. Set your logo (Customize → Site Identity), menus (Primary, Footer: Shop, Footer: Help) and the store settings panel.
4. Star (★ Featured) a product to show it in the home hero.

Requires WordPress 6.4+, WooCommerce 8+, PHP 8.0+.

## Notes
- Function prefix and text domain are `mdhl` (the theme was first built for MDHL Store).
- The MDHL logo is **not** included; the theme shows your uploaded logo or the site name.
- Geist font © Vercel, SIL Open Font License 1.1.

## Credits
Designed and developed by **[Bilal Afridi](https://bilalafridi.com/)**. Built for and running on **[mdhlstore.pk](https://mdhlstore.pk)**.

## Licence
GPL-2.0-or-later. See [LICENSE](LICENSE).
