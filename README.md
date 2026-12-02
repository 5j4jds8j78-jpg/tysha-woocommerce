# Tysha — WooCommerce demo shop with a custom block theme and a Nova Poshta / WayForPay plugin

**▶ Чат-бот цього магазину в Telegram: [@TyshaTeaDemoBot](https://t.me/TyshaTeaDemoBot)** — консультує за каталогом «Тиші» ([код бота](https://github.com/5j4jds8j78-jpg/tysha-telegram-bot)).

> **Demo project.** "Тиша" is a fictional loose-leaf tea shop made for a portfolio.
> Nothing is sold, payments run in WayForPay **test mode**, and the Nova Poshta picker uses a
> built-in sample directory unless you add your own API key.

![Home page, desktop](screenshots/home-1440.jpg)

**Live demo (WordPress Playground, runs in your browser, nothing to install):**
[playground.wordpress.net/?blueprint-url=…/tysha-woocommerce/main/blueprint.json](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/5j4jds8j78-jpg/tysha-woocommerce/main/blueprint.json)

## What is inside

| Part | Path | What it does |
| --- | --- | --- |
| **Tysha** block theme | `theme/tysha/` | Full-site-editing theme: `theme.json` design tokens, 14 HTML templates (incl. WooCommerce catalog, product, cart, checkout), 8 PHP patterns, self-hosted variable fonts (Literata + Manrope, Latin + Cyrillic). |
| **UA Commerce Kit** plugin | `plugin/ua-commerce-kit/` | Nova Poshta shipping method with city/warehouse search, WayForPay payment gateway (sandbox), KeyCRM order export via Action Scheduler. |
| Demo content | `demo/` | Importer for 11 products (one variable), 4 categories, pages, shipping zone and payment settings; CC0 photos. |
| Playground blueprint | `blueprint.json`, `blueprint.local.json` | Installs WooCommerce + Ukrainian language, the theme and plugin from zip, imports the demo. The zips in `dist/` are committed on purpose: the public blueprint downloads them from this repository. |
| Tooling | `tools/` | Zip/blueprint builder, gettext builder (.pot/.po/.mo/.l10n.php), PHP lint, screenshot + end-to-end checkout script. |

### Theme highlights
- Design system in `theme.json` (palette, fluid type scale, spacing scale); ~1 small stylesheet for what `theme.json` cannot express. It is inlined by WordPress, so there is no extra render-blocking request.
- Editorial home page: split hero, numbered category index, featured products (Product Collection block), brewing-guide table, “how we work”, delivery/payment cards.
- Catalog with category chips, sorting and a 4/2-column grid; product page with gallery, variations and tabs; cart (block) and classic checkout styled to match.
- Performance: fonts preloaded, `font-display: swap`, `srcset` on theme images, `fetchpriority="high"` on the hero (LCP) image, jQuery and WooCommerce's classic helpers moved to the footer (opt out with the `tysha_scripts_in_footer` filter if a plugin needs jQuery in `<head>`), classic WooCommerce CSS skipped on block-only pages, emoji script removed.
- The “free delivery from …” amount shown by the theme is read from the Nova Poshta shipping method settings, so it cannot drift from what checkout charges.
- Store copy in the patterns is Ukrainian by design (this is a theme for one Ukrainian shop); UI strings use the `tysha` text domain.
- Accessible markup: real headings, alt texts, focus styles, reduced-motion support.

### Plugin highlights
- **Nova Poshta** (`includes/NovaPoshta/`)
  - Shipping method per zone: flat rate, “free from” threshold, optional live price via `InternetDocument::getDocumentPrice`.
  - Checkout picker: accessible combobox (ARIA 1.2, keyboard navigation), debounced search, request cancellation, `wc-ajax` endpoints with nonces.
  - API client for `api.novaposhta.ua/v2.0/json/` (`Address::getCities`, `Address::getWarehouses`) with transient cache and error logging; offline sample directory in test mode.
  - Server-side validation: only the refs are read from the form; they must be among the search results this customer received (kept per visitor in a short-lived transient) and the warehouse must belong to the city. Names come from those results, not from hidden inputs.
  - Search endpoints are rate-limited per visitor; a 60-second circuit breaker skips the API during an outage instead of making every keystroke wait for the timeout.
  - The choice is stored in order meta (HPOS-safe `WC_Order` API), the warehouse becomes the order's shipping address, refs are shown in the admin order screen.
  - “Simplify checkout” hides street / city / postcode only while Nova Poshta is selected; for other methods the fields are shown and validated.
- **WayForPay** (`includes/WayForPay/`)
  - Purchase API: signed form (HMAC-MD5 over the documented field order) posted to `secure.wayforpay.com/pay`.
  - One `orderReference` per payment attempt: reused on reload, in a second tab or after Back, renewed only after a declined attempt. Every reference issued to the order stays valid, so a late `Approved` for an earlier attempt still marks the order paid.
  - `serviceUrl` callback (`?wc-api=uack_wayforpay`): signature check → merchant → issued order reference → amount and currency → idempotent status change; signed `accept` response. Partial refunds only add an order note.
  - Admin notice while the gateway is enabled in test mode (the test secret is public).
  - Test mode: public WayForPay test merchant plus a **callback emulator** on the order-pay page. WayForPay cannot reach a site running inside Playground, so the emulator signs a callback and sends it through exactly the same code path.
- **KeyCRM** (`includes/KeyCRM/`) — when an order becomes *Processing* (or *Completed*) it is queued in Action Scheduler and exported to `POST /v1/order` in the background: products, shipping price and discount, so CRM totals match the payment. Retries with back-off only for network errors, 429 and 5xx; dry-run mode writes the request body (with e-mail and phone masked) to WooCommerce logs; manual “Send to KeyCRM” order action.
- WordPress practices: namespaces + PSR-4 style autoloader, `uack_` prefixes, Settings API (saveable by Shop Managers via `option_page_capability_*`; API keys are not printed back into the form), nonces, capability checks, sanitize on input / escape on output, i18n with a Ukrainian translation, activation / deactivation / multisite-aware `uninstall.php`, HPOS compatibility declared.

## Screenshots

| | 1440 px | 768 px | 360 px |
| --- | --- | --- | --- |
| Home | [view](screenshots/home-1440.jpg) | [view](screenshots/home-768.jpg) | [view](screenshots/home-360.jpg) |
| Catalog | [view](screenshots/catalog-1440.jpg) | [view](screenshots/catalog-768.jpg) | [view](screenshots/catalog-360.jpg) |
| Product | [view](screenshots/product-1440.jpg) | [view](screenshots/product-768.jpg) | [view](screenshots/product-360.jpg) |
| Checkout (Nova Poshta picker) | [view](screenshots/checkout-1440.jpg) | [view](screenshots/checkout-768.jpg) | [view](screenshots/checkout-360.jpg) |

Also: [cart](screenshots/cart-1440.jpg), [WayForPay order-pay page with sandbox](screenshots/wayforpay-order-pay-1280.jpg), [order received](screenshots/order-received-1280.jpg).

![Checkout with Nova Poshta warehouse search](screenshots/checkout-1440.jpg)

## Run it

**In the browser:** open the Playground link above. You are logged in as admin; the store front is the landing page.

**Locally with WordPress Playground CLI** (Node 20+, no PHP/MySQL needed):

```bash
python3 tools/build.py                 # builds dist/*.zip and blueprint.local.json
npx @wp-playground/cli server --port=9400 --site-url=http://127.0.0.1:9400 \
  --mount-before-install=./dist:/dist --blueprint=blueprint.local.json --login
```

**On a normal WordPress site:** install WooCommerce, upload `dist/tysha.zip` (Appearance → Themes) and
`dist/ua-commerce-kit.zip` (Plugins). Then add “Nova Poshta (warehouse)” to a shipping zone, enable
WayForPay in WooCommerce → Settings → Payments, and use the classic checkout
(`[woocommerce_checkout]` / “Classic Shortcode” block) on the checkout page.

For a fork, regenerate the public blueprint: `python3 tools/build.py --base-url https://raw.githubusercontent.com/<owner>/<repo>/main`.

## How it was tested

- `tools/shots.mjs` (Playwright) — screenshots at 360 / 768 / 1440 px plus an end-to-end run:
  checkout validation without a warehouse → address rows hidden for Nova Poshta and shown for pickup →
  WayForPay order: same `orderReference` after reload and in a second tab, new reference after an
  emulated decline, a late signed *Approved* callback for the **first** reference is accepted and pays
  the order → thank-you page with the warehouse as the shipping address → cash-on-delivery order with a
  tampered hidden warehouse name (ignored by the server) → forged callback rejected with HTTP 403.
  No console errors, no failed requests.
- `plugin/ua-commerce-kit/tests/run.php` — unit tests for WayForPay signatures and order references (14 passing).
- `tools/lint.php` — syntax check of every PHP file, run on PHP 8.3 and PHP 7.4 (the declared minimum).
- `WP_DEBUG` + `WP_DEBUG_LOG` on during all runs: no notices from the theme or plugin.
  (One notice about `woocommerce` translations loading early is printed by WooCommerce itself while the blueprint switches the site language; it is reproducible without this code.)
- Lighthouse (home page, local Playground server):

  | | Performance | Accessibility | Best practices | SEO |
  | --- | --- | --- | --- | --- |
  | Desktop | 94 | 96 | 100 | 92* |
  | Mobile (simulated slow 4G) | 70 | 96 | 100 | 100 |

  CLS 0, TBT ≈ 0–40 ms, desktop LCP 1.2 s. The mobile score is held back mainly by the Playground
  server itself: PHP runs in WebAssembly (≈ 1.8 s time to first byte) and responses are not gzipped.
  On normal hosting with page cache and compression these two items disappear.
  The remaining accessibility item comes from WooCommerce's Mini-Cart drawer markup; *SEO 92 on
  desktop = Playground serves no valid `robots.txt`.

## Honest limitations

- Demo integration. API field names follow the public documentation of Nova Poshta, WayForPay and
  KeyCRM; check them against your own accounts before production use.
- WayForPay real redirects need a publicly reachable site (for `serviceUrl`); inside Playground use the emulator.
- The Nova Poshta picker targets the classic checkout. Block checkout support would need the
  Checkout Blocks extensibility API (the plugin declares itself incompatible, so WooCommerce warns instead of silently hiding the field).
- Emails are not sent inside Playground (no mail server).
- Versions actually used in the test runs: WordPress 7.1.5, WooCommerce 11.3.1, PHP 8.3 (headers say “Tested up to 7.1 / WC 11.3”). On PHP 7.4 only the syntax check was run.

## Credits and license

Photos: CC0 (rawpixel, StockSnap), fonts: SIL OFL — see [CREDITS.txt](CREDITS.txt).
Code: GPL-2.0-or-later. Author: Eduard Tsapenko — built with an AI-assisted workflow (Claude), reviewed and tested.
