# Choca Landing

A WordPress plugin that turns a page built with Elementor (free version) into a single-product sales landing page for WooCommerce, with a guided assistant that helps shoppers pick the right variant.

Built for Choca, an Argentine brand of dog leashes with a neoprene handle and a free poop-bag holder. Launched in November 2026 as the store's landing page.

> 🇪🇸 [Leer en español](README.es.md)

<p align="center"><img src="docs/demo.gif" alt="Choca Landing on mobile: the assistant asks two questions, recommends length and width, and the selection card updates with photo, stock and price" width="320"></p>

## The problem

Choca sells one product in many combinations of length, width and color, with small stock per variant. A grid of dropdowns made shoppers hesitate, and sales were lost. The plugin replaces that grid with a short, guided flow:

- **Choice assistant.** Asks where you usually walk and how big your dog is, and translates the answers into length and width. If a length only comes in one width, the second question is skipped.
- **Buttons and color swatches** instead of dropdowns. Only combinations that exist and are in stock are offered.
- **"Your selection" card.** Summarizes the chosen combination with its photo, stock and price.
- **Direct checkout.** "Buy now" adds to cart and goes straight to checkout.
- **Sticky mobile bar** with price, WhatsApp and buy button. On desktop, a floating WhatsApp button.
- **WhatsApp with context.** The prefilled message includes the selected combination.
- **Custom stock and price copy**: "Last one!", "Only 3 left", "From $12,900".
- **One entry point.** The Shop page, product pages and "Back to shop" links all lead to the landing page.
- **Branded checkout** with address labels in Argentine Spanish.

## How it works

The plugin does not replace WooCommerce; it sits on top of it.

- **PHP with WordPress and WooCommerce hooks.** Filters change copy and redirects; actions inject pieces into the add-to-cart form. No WooCommerce or theme files are modified, so updates don't break it.
- **JavaScript on top of WooCommerce's variation form.** The original `<select>` elements stay on the page, hidden. The script draws buttons over them and drives those selects, so WooCommerce keeps calculating price, stock and image. That's why payment and shipping plugins work with no extra code.
- **The full combination is resolved before WooCommerce is notified.** When a size change makes the selected color unavailable, the script picks a valid color first and only then triggers a single `change` event. This avoids WooCommerce's "no matching products" state (fixed in 1.7.2).
- **Cache-safe cart counter.** The header cart count is fetched with `wc-cart-fragments` instead of trusting cached HTML.
- **Shortcodes** to place each piece from Elementor.
- **Single source of configuration** (`choca_landing_config()`), shared between PHP and JavaScript through `wp_localize_script`.

## Requirements

- WordPress 6.0+, PHP 7.4+.
- WooCommerce, with a variable product that uses the global attributes `pa_largo` (length), `pa_ancho` (width) and `pa_color`.
- Elementor (free version works) or any builder that accepts shortcodes.

## Installation

1. Download this repository as a zip (Code → Download ZIP) and rename the folder to `choca-landing`.
2. In WordPress: Plugins → Add New → Upload Plugin, choose the zip and activate it.
3. Settings → Choca Landing: enter the WhatsApp number and choose the landing page.
4. Add the shortcodes to the landing page with the variable product ID.

## Shortcodes

| Shortcode | Renders |
| --- | --- |
| `[choca_compra id="123"]` | Gallery, title, price, assistant, selector and buy button |
| `[choca_barra id="123"]` | Sticky buy bar (mobile only) |
| `[choca_wa_flotante]` | Floating WhatsApp button (desktop only) |
| `[choca_carrito]` | Cart icon with item count, for the header |

## Customization

Everything editable lives in `choca_landing_config()`, at the top of `choca-landing.php`:

- The assistant's answers and which length or width each one maps to.
- The color of each swatch.
- The landing page copy.

The "low stock" threshold is the `CHOCA_STOCK_POCAS` constant. After changing CSS or JavaScript, bump `CHOCA_LANDING_VERSION` so browsers and caches load the new files.

## Files

```
choca-landing/
├── choca-landing.php        Logic: hooks, shortcodes, settings and redirects
├── assets/
│   ├── choca-landing.js     Assistant, buttons and "Your selection"
│   ├── choca-landing.css    Landing page styles
│   └── choca-checkout.css   Cart and checkout styles
├── CHANGELOG.md
├── LICENSE
├── README.md
└── README.es.md
```

## How it was built

The plugin was built with [Claude](https://claude.ai) (Anthropic) as a coding assistant. My role:

- Defined, together with the design lead, the business rules: which answers map to which length and width, what to show when stock runs low, and how a shopper should move from the landing page to checkout.
- Directed the implementation and reviewed each change against WooCommerce's behavior.
- Tested every version on the live store and iterated on real bugs (see the [CHANGELOG](CHANGELOG.md): the variant selector fix in 1.7.2 and the cache-safe cart counter in 1.6.1).

I'm using this codebase to deepen my PHP and WooCommerce hooks knowledge.

## Credits

Built by Confluencia, a studio from La Plata, Argentina.

- **Clara Di Sorbo**: plugin development and WordPress / WooCommerce / Elementor implementation.
- **Florencia**: user experience and design.

Business rules and the assistant logic were defined together.

## License

GPL-2.0-or-later, like WordPress.
