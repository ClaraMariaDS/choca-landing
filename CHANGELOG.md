# Changelog

## Unreleased
- Plugin version lives in a single constant (`CHOCA_LANDING_VERSION`) used for cache busting.
- Added GPL-2.0-or-later license (header and LICENSE file).

## 1.7.3 (2026-12-06)
- "What's included": same padding on the last item as on the others.
- FAQ: padding above and below each answer.

## 1.7.2 (2026-12-06)
- Selector: the full combination is resolved before notifying WooCommerce. Previously, switching to a size where the selected color didn't exist showed "no products" and cleared the width.
- WooCommerce's "no matching products" notice is hidden (the selector never offers non-existent combinations).
- FAQ: no extra margin after each answer.
- Checkout: inner spacing in the order summary card.

## 1.7.1 (2026-12-06)
- "Your selection": thumbnail alone in the left column; text, stock and price on the right.
- Removed the border the theme added to the stock text.
- Cart with products: centered, no longer overflows on mobile.

## 1.7.0 (2026-12-06)
- Mobile: title and price before the gallery; thumbnails in a single swipeable row.
- "Your selection" shows the photo of the chosen variant; tapping it scrolls to the gallery.
- Empty cart centered, brand-styled button, no "New in store" block.

## 1.6.1 (2026-12-06)
- Cart counter fetches the real number (wc-cart-fragments) instead of trusting cached HTML.
- Links to the Shop page point straight to the landing page (`woocommerce_get_shop_page_permalink` filter).

## 1.6.0 (2026-11-27)
- Version released at the launch of the Choca store.
