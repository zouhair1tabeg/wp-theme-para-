# ParaAtlas — WordPress / WooCommerce Theme

Custom child theme for **Hello Elementor**, built for the **ParaAtlas** online parapharmacy in Morocco (Local WP development site). It provides a complete storefront: custom header and footer, redesigned home page, simplified shop and category archives, a redesigned cart/checkout experience, a branded order receipt with PDF export, and a French/Arabic language and display-currency switcher.

The theme is self-contained, has no build step, and does not modify WordPress core or plugin files.

## Branches & Releases

| Branch | Version | Tag | Description |
| --- | --- | --- | --- |
| `main` | `1.7.6` | `v1.7.6` | Baseline theme before the Customizer and UI updates. |
| `feat/customizer-and-ui` | `1.8.0` | `v1.8.0` | Customizer controls, footer wiring, hidden archive breadcrumbs and UI polish. |
| `feat/customizer-and-ui` | `1.9.0` | — | First-visit language/currency popup, header switchers, Arabic RTL (TranslatePress) and display-only EUR/USD prices. |
| `feat/customizer-and-ui` | `1.10.0` | — | Order manager role, French order workflow statuses with stock handling, enriched and phone-friendly orders list. |
| `feat/customizer-and-ui` | `1.11.0` | — | Redesigned single order screen for the order manager role, with simplified customer/products/notes cards and hidden sensitive metaboxes. |
| `feat/customizer-and-ui` | `1.11.1` | — | Stock is now reserved immediately when an order is placed (`Nouvelle`) and restored on `Annulée` or `Retour`, without ever reducing twice. |
| `feat/customizer-and-ui` | `1.11.2` | — | `Nouvelle` orders only offer **Confirmer** and **Annuler**; **En livraison** appears after confirmation. |

```bash
git checkout main                 # baseline v1.7.6
git checkout feat/customizer-and-ui # latest v1.11.2
```

## Key UI Features

- **Single-row category pills** — the shop and product-category filter pills stay on one line and scroll horizontally on every viewport (`flex-wrap: nowrap`, `overflow-x: auto`, `flex-shrink: 0`), with a hidden scrollbar and a green active pill. The active pill is automatically scrolled into view on load.
- **Hidden archive breadcrumb** — the breadcrumb (`Accueil / Boutique / [Category]`) is removed from the shop and product-category archives. Product pages keep their breadcrumb.
- **Compact footer** — four-column footer on desktop and a compact two-column layout on mobile, with address/phone placeholders (`[Adresse à compléter]`, `[Téléphone à compléter]`), payment note and a right-hand mention.
- **Home categories** — categories with a thumbnail render as visual cards; categories without one render as compact specialty links.
- **Order receipt & PDF** — a white receipt card with the ParaAtlas logo, customer and order details, product images, prices in `139,00 DH` format and dates such as `30 décembre 2026`; downloadable PDF (`recu-de-commande-{id}.pdf`) with guest access secured by the order key.
- **Responsive & accessible header** — sticky-ready header, mobile menu toggle with `aria-expanded`, Escape/outside-click closing, and a live cart counter synced with the WooCommerce Store API.
- **Language & currency chooser** — a first-visit popup (Français/العربية, MAD/EUR/USD; closing keeps French + MAD) and compact header switchers on desktop and mobile. The choice is remembered in cookies/localStorage.
- **Arabic translation & RTL** — TranslatePress (free) provides French (default) and Arabic under `/ar/` with RTL layout and the Cairo font; no real flags are used for Arabic.
- **Display-only EUR/USD** — prices in shop, cart and checkout can be shown in EUR or USD using editable rates, while carts, orders, emails and receipts remain in MAD with a clear notice on cart/checkout.
- **Order management for employees** — a dedicated « Gestionnaire de commandes » role limited to orders, with clear French workflow statuses, stock-aware transitions, quick actions, filters and a phone-friendly card layout.

## Order Management (« Gestionnaire de commandes »)

Implemented in `inc/order-manager.php`, `assets/css/admin-orders.css` and `assets/js/admin-orders.js`; no WordPress or WooCommerce core files are modified.

- **Role** — `paraatlas_order_manager`, labelled « Gestionnaire de commandes », is created automatically by the theme. It can view, search and edit orders, change their status and add private notes. It has no capability to delete orders, issue refunds, or manage products, settings, plugins, users, themes, Elementor, EMCP or MCP.
- **Admin access** — after login the employee lands directly on **Commandes**. Only the Commandes menu is shown. Direct URLs to any other admin screen return `403`, and the same applies to order trash/delete/refund actions. Bulk actions are limited to status changes.
- **REST & AJAX** — a strict allowlist permits only order-related operations and the receipt PDF endpoint. Sensitive REST namespaces (`/wc/v3`, `/wc-admin`, `/wp/v2/users|plugins|themes|settings`, Elementor, EMCP/MCP, etc.) return `403` for authenticated employees.
- **Workflow statuses** — the six main statuses are `Nouvelle` (`wc-pending`), `Confirmée` (`wc-processing`), `En livraison` (`wc-en-livraison`), `Livrée` (`wc-completed`), `Annulée` (`wc-cancelled`) and `Retour` (`wc-retour`). On hold and failed remain available; the refunded status is hidden from employees.
- **Stock handling** — new cash-on-delivery orders start as `Nouvelle` (pending) and immediately reserve stock when placed. Stock is restored when an order becomes `Annulée` or `Retour`. WooCommerce's `_order_stock_reduced` flag and per-item `_reduced_stock` meta keep the helpers idempotent, so confirming, moving to delivery or switching statuses repeatedly never reduces stock twice.
- **Orders list** — columns show order number/date, client, clickable phone (`tel:`), city, products with quantities, total, payment method, a coloured status pill and quick actions (next workflow status, **Modifier**, **Reçu PDF**). Status filters have matching colours.
- **Phone-friendly list** — at `1180px` and below each order becomes a labelled card with full-width values and tappable action buttons; no horizontal page scroll is required.
- **Single order screen** — for the order manager role the edit page uses the same visual language: a header with order number, date, status badge, large next-status buttons (including **Confirmer** for new orders) and **Reçu PDF**; a customer card with converted `+212` phone links for **Appeler**/WhatsApp; a products card with image, name, SKU, quantity, unit price and line total; and a full-width notes card with the private note form and history. Customer details are edited only after clicking **Modifier**. Custom fields, attribution, customer history, PDF document data, email sender and refunds are hidden for this role; administrators keep the standard WooCommerce metaboxes. The cards stack in one column on mobile.

To create an employee, go to **Utilisateurs > Ajouter un utilisateur** and choose the role **Gestionnaire de commandes**.

## Customizer Overview

All theme settings are available in **Apparence > Personnaliser > Réglages ParaAtlas** (Appearance > Customize > ParaAtlas Settings). The panel contains **31 controls** across four sections:

| Section | Controls | Settings |
| --- | --- | --- |
| **Couleurs** (Colors) | 7 | Primary green, accent, soft background, cream background, main background, main text, secondary text. Each color falls back to the theme default, is sanitized with `sanitize_hex_color`, and feeds the `:root` CSS custom properties. The dark green and line tint are derived automatically from the primary color. |
| **En-tête** (Header) | 6 | Brand text (falls back to the site title), custom logo image, navigation menu, header CTA text and URL, cart icon toggle. |
| **Pied de page** (Footer) | 16 | Description under the logo, Navigation column toggle/title/menu, Categories column toggle/title/count (1–12), Contact column toggle/title, address, phone, payment/delivery note, “Nous écrire” CTA text and URL, copyright with `{year}` / `{site}` placeholders, and the right-hand bottom note. |
| **Devises** (Currencies) | 2 | Display-only exchange rates for EUR and USD (`1 MAD = rate`). Sanitized with `paraatlas_sanitize_rate`; defaults `0.092` and `0.1`. |

Safety details:

- Every setting has a default matching the original `1.7.6` design; an empty or invalid value falls back safely.
- Sanitization callbacks: `sanitize_hex_color`, `sanitize_text_field`, `sanitize_textarea_field`, `esc_url_raw`, `absint`, plus theme helpers `paraatlas_sanitize_checkbox`, `paraatlas_sanitize_cats_count` and `paraatlas_sanitize_menu_id`.
- Settings use `postMessage` live preview where possible (`assets/js/customizer-preview.js`); structural changes reload the preview.
- Address and phone keep the dashed placeholder style until real values replace the bracketed defaults.

## Local WP Installation

1. Open the ParaAtlas site in **Local WP** (site URL used during development: `http://wp-code.local`).
2. Copy or clone this repository into the theme directory:

   ```bash
   cd wp-content/themes
   git clone https://github.com/zouhair1tabeg/wp-theme-para-.git paraatlas
   ```

   For an existing Local WP installation, place the repository content in `wp-content/themes/paraatlas`.
3. Make sure the parent theme **Hello Elementor** is installed (the theme declares `Template: hello-elementor`).
4. In **Apparence > Thèmes**, activate **ParaAtlas**.
5. Required plugins: **WooCommerce** and **TranslatePress Multilingual** (free) for the French/Arabic switcher. Optional: **PDF Invoices & Packing Slips for WooCommerce** for the custom receipt PDF templates under `woocommerce/pdf/custom/`. Arabic uses the bundled Cairo webfont; no currency plugin is required (the theme handles display-only conversion).
6. No build step is required: styles and scripts are enqueued directly from `style.css` and `assets/`.

### Pages & endpoints used by the theme

| Page | URL |
| --- | --- |
| Home | `/` |
| Shop | `/boutique/` |
| Category archive | `/product-category/{slug}/` |
| Product | `/product/{slug}/` |
| Cart | `/panier/` |
| Checkout | `/commande/` |
| My account | `/mon-compte/` |

## Repository Structure

```
paraatlas/
├── functions.php              # Asset enqueue, currency/price filters, includes
├── header.php                 # Custom header, navigation, mobile menu, cart
├── footer.php                 # Customizer-driven compact footer
├── style.css                  # Theme header (version) + design system & layout
├── assets/
│   ├── css/
│   │   ├── woocommerce.css    # Shop, category, product, cart, checkout styles
│   │   └── admin-orders.css   # Order manager list, status pills, phone cards, single order screen
│   └── js/
│       ├── header.js          # Mobile menu, scroll state, cart count sync
│       ├── shop.js            # Active category pill centering
│       ├── preferences.js     # First-visit popup, language/currency switchers
│       ├── admin-orders.js    # Order card labels, customer edit toggle, cancel/return confirmations
│       └── customizer-preview.js
├── inc/
│   ├── currency.php           # Display-only EUR/USD conversion, notices, Store API
│   ├── customizer.php         # Panel, 31 settings/controls, sanitization, CSS vars
│   ├── home-sections.php      # Home trust bar, categories split, sections
│   ├── order-manager.php      # Order manager role, statuses, stock, admin/REST guard
│   ├── preferences.php        # Switcher markup, popup, preference cookies
│   └── woocommerce.php        # Shop hero, pills, archive/product hooks, receipt card
└── woocommerce/pdf/custom/    # Custom receipt PDF template and styles
```

## Rollback

No database migration is required. To return to the previous baseline or switch between versions:

```bash
cd wp-content/themes/paraatlas

git checkout main                  # rollback to v1.7.6 baseline
git checkout feat/customizer-and-ui # return to v1.11.2
```

If you are on `feat/customizer-and-ui` and only want to restore the files without switching branch:

```bash
git checkout main -- .
```

Customizer values are stored in WordPress theme mods. To reset a single value from WP-CLI:

```bash
wp theme mod remove paraatlas_color_primary
```

## Development Notes

- Edit only files under `wp-content/themes/paraatlas`.
- Do not commit WordPress core, plugins, uploads, databases, archives or logs — `.gitignore` excludes them.
- Keep the theme version in `style.css` (`Version:`) in sync with release tags.
- After changes, run `php -l` on modified PHP files, `node --check` on modified JS files, and check `wp-content/debug.log`.
