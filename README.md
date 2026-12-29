# Rival Price Watch

[![Latest release](https://img.shields.io/github/v/release/kiajahan/rival-price-watch)](https://github.com/kiajahan/rival-price-watch/releases/latest)
[![Tests](https://github.com/kiajahan/rival-price-watch/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/kiajahan/rival-price-watch/actions/workflows/tests.yml)
[![License GPL-2.0-or-later](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)](LICENSE)

Track competitor prices from your WooCommerce dashboard. See which products a rival sells for less, follow price history and get an email when a competitor undercuts you.

[Install](#install) · [Compare your first product](#compare-your-first-product) · [Screenshots](#screenshots) · [Developer guide](#development)

![Test a competitor link, compare the best offer with your price and spot a mismatch on your own product page](.github/media/demo.gif)

## Install

Requires WordPress 6.5+, WooCommerce 8.0+ and PHP 7.4+.

1. [Open the latest release](https://github.com/kiajahan/rival-price-watch/releases/latest) and download `rival-price-watch-<version>.zip` under **Assets**.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, select the ZIP, install it and activate the plugin.
3. Open **WooCommerce → Rival Prices** to review the dashboard and settings.

## Compare your first product

1. Edit a WooCommerce product and paste a competitor's product URL into **Rival prices**.
2. If the page lists several variants, enter a SKU, barcode or identifying words such as `256GB black`. Click **Test** to confirm the offer matches.
3. Save the product and open **WooCommerce → Rival Prices**. The **Difference** column shows the gap between your price and the best rival offer.

If a price looks wrong, open **Self-check** to compare your WooCommerce data with the price your storefront publishes.

## How comparisons work

- **Reads prices automatically** from the product data shops publish for Google (schema.org JSON-LD, Open Graph, microdata), so most WooCommerce, Shopify and modern stores work without setup.
- **Markets by currency.** Rivals are grouped by the currency they sell in (USD, EUR, GBP, IRT, …) and compared in that currency. Set your own price per market, or let the plugin convert your shop price with your exchange rates (marked ≈).
- **48 currencies**, with Iranian rial ⇄ toman handled automatically, and a fix for Iranian shops that label toman prices as IRR in their data.
- **Difference as % and amount**, overview of all products (largest percentage difference first), price-history chart, email alerts grouped by currency.
- **Right product, right version.** When a competitor page lists several versions, match the one you sell by SKU, barcode or words ("256GB black"). A **Test** button shows exactly what was read from a page.
- **Several versions on one page.** Add a row per version (for example red and blue) at the same link; each keeps its own history and alerts. On variable products each one is compared with the matching WooCommerce variation, picked by SKU/barcode or chosen in **Your variation**. A version without a clear local match is never compared.
- **Only offers you can buy now.** Preorders, presales and back-orders are not compared or alerted. Optionally require the rival to confirm stock.
- **Reliable background checks and alerts.** Checks run as a durable job queue with retries; an alert email that fails to send is kept and retried, never silently dropped.
- **Polite by design:** identifies itself, pauses between requests, never tries to get around blocks or CAPTCHAs.
- **Self-check of your own shop.** Reads your own product pages the way search engines and price-comparison sites do, and lists products with missing or wrong product data: no price, wrong currency, toman labelled as rial, a price that differs from WooCommerce, the product published twice with different prices, stock mismatch, broken JSON-LD, missing SKU/barcode.
- **Translations:** Persian (fa_IR), Arabic (ar) and Turkish (tr_TR), with right-to-left layout for Persian and Arabic.
- Only administrators and shop managers see it; nothing is added to the shop front end.

## Screenshots

<details>
<summary>View the dashboard, product editor, alert email, settings and self-check</summary>

**WooCommerce → Rival Prices:** every product with your price, the best rival offer and the difference, largest percentage difference first.

![Overview of all products with the cheapest rival and the price difference](docs/screenshots/overview.png)

**The same screen in Persian**, right to left, in a shop that sells in toman.

![Persian overview with right-to-left layout and prices in toman](docs/screenshots/overview-fa.png)

**Product edit screen:** paste competitor links, test what is read from each page, and compare prices market by market. Under each price you see where it was read from.

<img src="docs/screenshots/product-box.png" alt="Rival prices box on the product edit screen, with competitor links and prices grouped by currency" width="600">

**Alert email:** one email per check run, with every product that became cheaper elsewhere. It is plain text, so it looks a little different in each mail program.

<img src="docs/screenshots/email.png" alt="Alert email listing three products with your price, the rival's price and a link to each rival page" width="700">

**Settings:** how often to check, availability, email alerts, the pause between requests, history length and your exchange rates.

![Settings tab with check frequency, availability, email alerts and exchange rates](docs/screenshots/settings.png)

**Self-check:** reads your own product pages and lists missing or wrong product data, such as a published price that differs from WooCommerce.

![Self-check tab listing a product whose published price differs from WooCommerce](docs/screenshots/self-check.png)

</details>

What changed in each version: [CHANGELOG.md](CHANGELOG.md) or the [releases](https://github.com/kiajahan/rival-price-watch/releases).

## Troubleshooting

Each link shows its own status under **WooCommerce → Rival Prices**. Click **Test** next to a link on the product page to see exactly what is read.

| What you see | What it means | What to do |
|---|---|---|
| **error** with HTTP 403 or 429 | The site blocks automatic visits. | Set a longer pause between requests in Settings, or remove the link. The plugin does not get around blocks. |
| **no price found** | The page has no price data in a standard format, or adds it with JavaScript. | Try another shop. A developer can add support with [`rpw_extracted_price`](docs/hooks.md#rpw_extracted_price). |
| **variant not found**, **variant not confirmed** or the wrong price | The page sells several versions. | Put the exact SKU or barcode of the right version in **Variant** and click **Test**. |
| **currency unknown** | The page shows a sign that several currencies use, such as `$` or `lei`. | Choose the currency for that link. |
| **needs an exchange rate** | The rival sells in another currency. | Add the rate in Settings, or set your own price for that currency on the product. |
| **Last checked** is old | Scheduled checks are not running. | See below. |

### Are the scheduled checks running?

1. Open **WooCommerce → Rival Prices**. The top line shows the time of the **next automatic check**. "Automatic checks are off" means that Settings is set to check only on demand.
2. Come back after that time. The **Last checked** column should be newer, and the line should show a later time.
3. If the time has passed and nothing changed, WordPress's scheduled tasks are not running. They only start when someone visits the site, so a quiet shop can miss them. Ask your host for a real cron job that opens `https://your-shop.example/wp-cron.php` every 15 minutes.

With WP-CLI, `wp cron event list` shows the same schedule: look for `rpw_run_checks`. `wp cron event run rpw_run_checks` starts a check now.

## Caching and multilingual plugins

Tested on 29 December 2026 with WordPress 7.2 and WooCommerce 11.3, one plugin at a time:

| Plugin | What was tested |
|---|---|
| WP Super Cache 3.1.7 | **Check all now**, the scheduled check and the admin screens work as usual. After a price change in WooCommerce, the product page and Self-check show the new price. When another tool writes a price straight into the database, visitors keep seeing the old one: Self-check reports it, and it is solved by deleting the cache. |
| Polylang 3.9.3 (free) | Full checks, Self-check and the alert email cover the products of every language, whatever language is chosen in the admin bar. This needs version 0.5.6 or newer. A translation is a product of its own: it starts without competitor links, so add the ones for that language. |

Other caching and multilingual plugins may work too, but have not been tested.

## Development

```
includes/      plugin code (price extractor, currency conversion, checker, admin screens, product box)
languages/     translation template and translations (Persian, Arabic, Turkish)
tests/         plain-PHP tests (extractor, currency, link identity, self-check) and tests/integration (runs inside WordPress)
tools/         translation files, changelog, zip and a check for broken links
```

Run the tests (no WordPress needed):

```
php tests/test-extractor.php
php tests/test-currency.php
php tests/test-url-hash.php
php tests/test-selfcheck.php
```

Run the integration tests (queue, retries, alert emails, upgrades, several watches per link, variations) inside a **local test site** with WooCommerce and this plugin active. They create and delete test products; competitor pages and email are faked, so nothing leaves the site:

```
php tests/integration/run.php /path/to/wordpress/wp-load.php
```

Both sets run on every push in GitHub Actions (`.github/workflows/tests.yml`), together with the official [Plugin Check](https://wordpress.org/plugins/plugin-check/) on the files that ship in the zip.

Rebuild translations after changing strings:

```
python tools/build_translations.py
```

Developer hooks: `rpw_request_args` (HTTP request arguments), `rpw_batch_seconds` (how long one background batch may run), `rpw_selfcheck_request_args` (request arguments for reading your own pages) and `rpw_extracted_price` (add support for a site that publishes no structured price data). Each one, with its arguments and an example, is in [docs/hooks.md](docs/hooks.md).

## Contributing

Bug reports, translations, docs, tests and code are all welcome. Read [CONTRIBUTING.md](CONTRIBUTING.md) for setup, tests and code style. New here? Start with an issue labelled [good first issue](https://github.com/kiajahan/rival-price-watch/labels/good%20first%20issue). English or Persian is fine.

Everyone taking part is expected to follow the [Code of Conduct](CODE_OF_CONDUCT.md). Found a security problem? Please report it privately, as described in [SECURITY.md](SECURITY.md).

## Thanks

- [SaleemAliMohmmed](https://github.com/SaleemAliMohmmed): the Arabic translation, column help for keyboard and screen readers, and a links table that keeps its buttons in view
- [BernardoCarvajal](https://github.com/BernardoCarvajal): nine more currency symbols
- [sarthakshetty94](https://github.com/sarthakshetty94): a clear message at the link limit
- [Beehtrix](https://github.com/Beehtrix): the developer hooks page, Self-check answers and tests

## Related projects

- [Catalog Checkup](https://github.com/kiajahan/catalog-checkup): finds WooCommerce products customers cannot buy, such as ones with no price or a broken buy link.
- [Product Price Reader](https://github.com/kiajahan/product-price-reader): the price reading part of this plugin as a PHP library.

## License

GPLv2 or later. `readme.txt` is the plugin's readme in the WordPress format.
