=== Rival Price Watch ===
Contributors: lazykia
Tags: woocommerce, price tracking, competitor prices, price monitor, price alert
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.5.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Track competitor prices for your WooCommerce products. Daily checks, price history and an email when a rival is cheaper.

== Description ==

Rival Price Watch tells you when a competitor sells the same product for less.

1. Open a product and paste the link of the same product on one or more competitor sites.
2. The plugin visits those pages on a schedule and reads their price.
3. **WooCommerce → Rival Prices** shows every product, your price, the best rival offer and the difference. Products with the largest percentage discount appear first.
4. You get one email when a competitor becomes cheaper than you.

**How prices are read**

Most online shops publish their product data in a standard format (schema.org) so that Google can show prices in search results. Rival Price Watch reads that same data, so it works with most WooCommerce, Shopify and other modern stores with no setup. It also understands Open Graph price tags and microdata.

**Features**

* **Self-check of your own shop:** reads your own product pages the way search engines and price-comparison sites do, and lists products whose product data is missing or wrong: no price, wrong or missing currency, toman labelled as rial, a price that differs from WooCommerce (old page cache), the product published twice with different prices, stock that does not match, broken JSON-LD, missing SKU/barcode. Only pages of your own site are read
* Up to 10 competitor links per product
* Pick the right version of a product (SKU, barcode, or words such as "256GB black") when a competitor page lists several
* A "Test" button shows exactly what is read from a link before you save it
* Optional alert threshold: only email when a rival is cheaper by at least X percent
* Checks twice a day, daily, weekly or only on demand
* Large catalogues are checked in small background batches
* Price history chart on each product
* Comparisons and alerts exclude out-of-stock items, preorders, presales and backorders. Enable **Availability** in Settings to also exclude unknown stock.
* Shows the difference as a percentage and as an amount in your currency
* Markets by currency: rivals are grouped by the currency they sell in (USD, EUR, IRT, ...) and compared in that currency. Set your own price per market (for example 79 USD or 72 EUR); without it the shop price is converted (marked ≈)
* Overview filter per market, and alert emails grouped by currency
* 48 well-known currencies: your exchange rates convert your shop price to the rival's currency when you have not set a price for that market, and show rival prices in your shop currency in the overview. Rates can be entered by hand or filled in with one click (official rates from open.er-api.com, only when you click)
* Iranian rial and toman (IRT) are converted to each other automatically. For rial and toman shops, rates are entered by hand because official rates are far from the market rate
* A price multiplier per link, for sites that show prices without tax
* Reads prices written with Persian or Arabic digits and both 1,234.56 and 1.234,56 styles
* Fully translatable; Persian (فارسی) and Arabic (العربية) translations and right-to-left layout included
* Compatible with WooCommerce High-Performance Order Storage

**Polite by design**

Checks identify themselves with a clear user agent (the name of the plugin only; your site's address is not sent), wait between requests (3 seconds by default), and never try to get around blocks or CAPTCHAs. If a site blocks automatic visits, the product shows "error" for that link with the reason. Only monitor sites whose terms allow it.

**For developers**

* `rpw_request_args` filters the HTTP request arguments.
* `rpw_extracted_price` lets you read prices from a site that does not publish structured data.

== Third-party services ==

This plugin connects to outside services only in these cases:

**Competitor product pages you add.** To read prices, the plugin downloads the web pages whose links you enter in a product's "Rival prices" box, on the schedule you choose or when you click "Check now". Only a normal page request is sent, with a user agent naming this plugin and its version. Your site's address is not sent. No customer, order or personal data is sent.

**Your own product pages.** Only when an administrator runs the Self-check, the plugin requests the product pages of your own site, one at a time, the same way a visitor would. No other site is contacted for this.

**ExchangeRate-API (open.er-api.com).** Only when an administrator clicks "Fill in today's official rates" under Settings → Exchange rates, the plugin requests https://open.er-api.com/v6/latest/USD to get current exchange rates. No data about your site, products or customers is sent. The button is not shown for shops that use the Iranian rial or toman.

* Service: https://www.exchangerate-api.com/
* Terms of use: https://www.exchangerate-api.com/terms
* Privacy policy: https://www.exchangerate-api.com/privacy

== Installation ==

1. Upload the plugin and activate it. WooCommerce must be active.
2. Edit a product and fill the **Rival prices** box.
3. Click **Check now** to see the first result, or wait for the schedule.
4. Adjust the schedule and alert email under **WooCommerce → Rival Prices → Settings**.

== Frequently Asked Questions ==

= A link shows "no price found" =

That page does not publish price data in a standard format. A developer can add support with the `rpw_extracted_price` filter.

= The price is from the wrong version of the product =

Some pages list several versions (colours, storage sizes) of one product. Fill in the **Variant** field of that link with the SKU or barcode of the right version, or with words that describe it (for example `256GB black`). Click **Test** to see which product and price are read.

= I did not get an alert email =

If WordPress cannot send the email, the alert is kept and sending is tried again, and a notice on the Rival Prices page tells you why it failed. Check that your site can send email (an SMTP plugin usually fixes it).

= A link shows "error" with HTTP 403 or 429 =

The site is blocking automatic visits. Increase the pause between requests, or remove that link. The plugin will not try to bypass blocks.

= Checks don't run on time =

WordPress runs scheduled tasks when someone visits your site. On quiet sites, add a real cron job on your server that calls wp-cron.php.

= How does the Variant field match? =

Under the Variant field, choose how it is matched:

* **Words in the name** (default): every word you type must appear as a whole word in the offer's name, colour, size, codes or link. "red" does not match "infrared" and "128" does not match "1280", but "128" still matches "128GB".
* **Exact SKU / barcode / MPN**: the offer's SKU, barcode (GTIN) or MPN must be exactly the code you typed (capital letters do not matter). "ABC" never matches "ABC-XL"; if no offer has that exact code, the link shows "variant not found" and is not compared.

= Can I track multiple versions on the same page? =

Add a separate row for each version and use a different Variant value in each row. Each watch keeps its own history. On variable products, a unique local SKU or barcode matching the hint selects the WooCommerce variation. If the codes differ, use **Your variation** to select the local product variation. A hint without a clear local match pauses comparisons and alerts until you choose one. Leaving both fields at their defaults compares the product as a whole.

= How are offers across markets compared? =

Each comparison uses the local variation and currency. You can set a separate foreign price for each variation. A general product price applies to the product as a whole. Without a local market price the plugin converts the WooCommerce price using your rates. The overview shows the largest percentage saving relative to your price. Without a rate, a manual market price still allows a comparison in the original currency.

= A link says "variant not confirmed" =

You filled in the **Variant** field, and a price was found, but the page does not show that it belongs to that variant. It is not compared, so a wrong version can never trigger an alert. Use the SKU or barcode of the right version, or clear the field if the page only sells one version.

= A link says "settings changed, waiting for a new check" =

You changed that link's multiplier, currency or variant. Its last price was read the old way, so it is set aside until the next check, which is queued automatically.

= A link says "different currency" =

You chose a currency for that link, but the page states that it sells in another one (for example the link is set to USD and the page only offers GBP). The number is not in your chosen currency, so it is not compared. Choose the page's currency (or Auto-detect) for the link. Rial and toman are the exception: choosing one of them for a page labelled with the other is allowed, because many shops label toman prices as rial.

= A link says "currency unknown" =

The page shows a price but does not say which currency it is in. Choose the currency for that link (the Currency column in the product's Rival prices box).

= A link says "needs an exchange rate" =

That competitor sells in another currency. Go to WooCommerce → Rival Prices → Settings → Exchange rates and fill in the rate for that currency.

= Why does Self-check say my shop is in "Coming soon" mode? =

WooCommerce's "Coming soon" mode is on for your store. Visitors and search engines then see the coming-soon page instead of your products, so the Self-check finds no product data. Turn that mode off, or run the check again after the store is live.

= Some products are missing from Self-check =

Self-check reads published products that visitors can see. It skips drafts, password-protected products, and products hidden from both the catalogue and search (catalog visibility "Hidden"). Those products do not appear in search results, so there is nothing to check. Make a product visible to include it.

= Does Self-check contact other sites? =

No. It requests only your own product pages, one at a time, the same way a visitor would. No other site is contacted, and no product or customer data is sent.

= Does the plugin contact any other service? =

Only the competitor pages you add, your own product pages when you run the Self-check, and open.er-api.com if you click "Fill in today's official rates". Nothing else is sent anywhere.

= Does it change my prices? =

No. It only reads and reports. Your prices are never changed.

== Screenshots ==

1. Overview of all products and their cheapest rival.
2. The Rival prices box on a product, with price history.
3. Settings.
4. The Self-check tab, listing products with missing or wrong product data.

== Changelog ==

= 0.5.6 =
* Fixed: in shops that use Polylang, "Check all now" checked only the language chosen in the admin bar, and Self-check only the default language. Both now cover the products of every language, and so does the alert email. Scheduled checks were not affected.
* Tested with WP Super Cache 3.1.7 and Polylang 3.9.3.

= 0.5.5 =

* Fixed: "KSh" on a competitor page is now read as Kenyan shilling (KES). "lei" is no longer read as a currency that does not exist: Romania and Moldova both use it, so the link shows "currency unknown" until you choose RON or MDL for it.
* Added Kenyan shilling, Romanian leu and Moldovan leu to the currency list.
* The Market filter on the overview has a Filter button and no longer reloads the page while you are choosing, which makes it usable with the keyboard. "Show all products" keeps the chosen market.
* The text about exchange rates now says what really happens: rivals are compared in the currency they sell in, and your shop price is the one that is converted.

= 0.5.4 =

* Fixed: when a competitor page gives its price only in meta tags, and lists a sale price there too, the old price was read. Now the sale price is read while the sale runs. Run "Check all now" once after updating.
* "Add competitor" now says why it stops at the link limit, instead of doing nothing. Thanks to sarthakshetty94.

= 0.5.3 =

* Fixed: when a competitor page lists both the old price and the sale price in its product data, the old price could be read instead of the sale price. Run "Check all now" once after updating.
* Competitor pages with small mistakes in their product data (a comma too many, a line break inside a text, comment marks around the data) can now be read. The Self-check of your own shop still reports such data, because search engines may not be able to read it.

= 0.5.2 =

* Fixed: a toman price could be read as rial, 10 times too low, when a number of one to three digits stood right before it on the page, such as a product code ("XC-190 200,000 toman"). Run "Check all now" once after updating.
* Screen readers now get a name for every column of the Self-check and product box tables, and each "Check again" button names its product.

= 0.5.1 =

* Fixed: a competitor page with a very large script could show "no price", or, on rial and toman pages, a price 10 times too high or too low.
* Fixed: product data is read on pages that are not in UTF-8 or contain a broken character, and when its type is written as a full schema.org address.
* Fixed: an exchange rate typed as "0,925" was saved as 925. Check your saved rates if you typed one like this.
* Fixed: alert emails keep their lines and escape names on sites that send HTML email, and "&" in a product name is shown correctly in plain email.
* Fixed: a duplicated product no longer inherits the original's alert records and Self-check result.
* Fixed: products scheduled for later are checked too, and Self-check no longer lists products that are not published.
* The product box shows where each price was read from as visible text. Uninstalling removes all of the plugin's temporary data.

= 0.5.0 =

* Track several variants at one URL and compare each with the matching WooCommerce variation.
* Use the same market price in the overview, filters, product editor and alerts. Show small differences accurately.
* Exclude preorders, presales and backorders from immediate offers. Add an option to require confirmed stock.
* Improve price extraction, alert retries, exchange rates, Self-check, error messages and keyboard accessibility. Add Turkish translations.
* After upgrading, run **Check all now** to refresh old stock readings. Review the selected variation and any foreign market prices for existing variable products.

= 0.4.0 =
* New: Arabic (العربية) translation, with all six Arabic plural forms. Thanks to SaleemAliMohmmed.
* Fixed: a link written with its default port (https://shop.example:443/p or http://shop.example:80/p) is now the same link as one without it. Price history and queued checks of such links are moved over automatically when you update (database version 4).
* Fixed: on the product edit screen, the variant and currency columns grow to fit long translated labels instead of cutting them off, and the table scrolls sideways on a narrow screen instead of squeezing a column.
* Translators: send only a .po file. tools/build_translations.py now compiles every language in languages/, taking the plural rules from each file.

= 0.3.0 =
* New: **Self-check** tab (WooCommerce → Rival Prices → Self-check). It reads your own product pages and reports product data that search engines and price-comparison sites cannot read or would read wrong: no product data, no price, no or wrong currency, toman labelled as rial (prices shown 10 times off), a price different from WooCommerce, the product published twice with different prices, stock that does not match, broken JSON-LD, and missing SKU/GTIN/MPN. Only your own site is read; products hidden from both catalogue and search are skipped. A warning shows when the store is in "Coming soon" mode.

= 0.2.13 =
* New: the Variant field has a "Match by" choice: "Words in the name" or "Exact SKU / barcode / MPN". In exact mode only an offer with exactly that code is compared, so "ABC" can never pick "ABC-XL".
* Fixed: variant words are matched as whole words, so "red" no longer matches "infrared" and "128" no longer matches "1280" ("128" still matches "128GB").
* Fixed: when a link's settings were changed just after a check had saved its result, the fresh check could be removed from the queue and wait for the next scheduled run. A settings change now replaces the queued check, so the worker still holding the old one cannot remove it, and "Check now" keeps checks queued while it was running.

= 0.2.12 =
* Fixed: a link set to one currency on a page that only sells in another (for example USD on a page with only a GBP offer) recorded the page's number in the link's currency (90 GBP saved as 90 USD). Such a link now shows "different currency" and is not compared. Choosing toman for a page labelled rial (or the other way round) still works.
* Fixed: machine-readable prices are read as one whole number, so ".99" is 0.99 (not 99) and "1e3" is 1000 (not 1). In price text, a number cut out of a longer one (".99", "1e3") is rejected instead of guessed.
* Fixed: a check result is now saved in the same database statement that makes sure the link's settings were not changed since the check began, so a settings change during a check can never be overwritten by a price read the old way.

= 0.2.11 =
* Fixed: when a check of a foreign rival failed (for example a timeout), the rival moved into your shop's market and the "Your price in …" box for its currency disappeared, so saving the product deleted that price. A failed check now keeps the rival in the currency it was last seen in, and saving only changes the market prices whose boxes were on the page.
* Fixed: a negative price on a competitor page (for example "-1" used as a placeholder) was read as a positive price and could trigger a false alert. The minus sign is now kept and such prices are rejected.

= 0.2.10 =
* Fixed: on a page with microdata offers in several currencies, a link set to one currency could get another offer's price and currency (for example 90 GBP instead of 100 USD), which could then be recorded as 90 USD. Each offer's currency is now kept apart from the link's.
* Fixed: saving a product while a competitor's site could not be looked up (for example during a DNS outage) removed that link and deleted its price history. A saved link is now kept; it is checked again at every fetch. New links that cannot be added are listed in an error after saving.
* Fixed: when a link's multiplier, currency or variant was changed while its page was being fetched, the price read the old way could be saved over the "settings changed" mark and the queued check removed. Such a result is now thrown away and the link is checked again.

= 0.2.9 =
* Fixed: for a rial or toman shop, a rival priced in the other unit is now compared in your own market, exactly (1 toman = 10 rials). Before, it got a separate market marked "≈" and asked for "Your price in IRR".
* Fixed: a mistyped alert email address is no longer replaced by the admin address without warning. The previous address is kept and Settings shows an error.
* Docs: the third-party services section now says the site address is not sent (true since 0.2.6), and the FAQ explains "variant not confirmed", "settings changed" and "currency unknown".

= 0.2.8 =
* Fixed: saving the settings (for example only the alert email) no longer moves the next automatic check to 10 minutes later. Only a change of the check frequency reschedules it.
* Fixed: when a product is deleted for good, its price history and queued checks are removed too. Moving it to the trash keeps them.
* Fixed: a page that claims an impossibly large price is reported as "no price found" instead of failing to save.
* Changed: only the background worker that holds a queued check can finish or retry it, so a stalled worker cannot remove another worker's job.

= 0.2.7 =
* Fixed: when one link was waiting for a retry (for example after "Check now" hit a timeout), the scheduled run checked nothing else that day. The scheduled run now always queues every link unless a full run is really still in progress.
* Fixed: after changing a link's settings, the same alert could be emailed again when the new check found the same price. The record of what was emailed is kept while the link waits for its new check.
* Fixed: cleaning up old history no longer removes a link's latest result, so links that were not checked for a while still show their last known price.
* Changed: "Check now" no longer fetches pages while a background batch is fetching; the links are queued instead, so a competitor never gets two requests from your shop at once.

= 0.2.6 =
* Privacy: checks no longer send your site's address to competitor sites. The user agent names only the plugin and its version.

= 0.2.5 =
* Security: a competitor page with thousands of microdata offers could make a check take minutes (introduced in 0.2.4). Microdata is now read in one pass, at most 500 offers are read, and text values are cut to 300 characters; a 7 MB page with 40,000 offers is read in about a second.
* Fixed: broken data from the exchange-rate service no longer stops the "Fill in today's official rates" button with an error; only positive numbers are used.

= 0.2.4 =
* Fixed: on pages with microdata, an offer's currency and stock are read only from that offer or the product that contains it, never from another offer on the page.
* Changed: when a link has a variant text, a price is compared only when the page shows it belongs to that variant. Otherwise the link shows "variant not confirmed" (the number found is kept for information). Meta-tag pages are checked against the page title, and microdata offers against their names and codes.
* Fixed: after changing a link's multiplier, currency or variant, its old price is no longer compared or emailed. The link shows "settings changed" and is queued for a new check; its history is kept.
* Fixed: the overview converts rival prices with today's exchange rates, so it always agrees with the per-currency markets and the alerts. A newly added rate is used at once.
* Fixed: a toman price written without separators (12500000 تومان), with spaces or in Arabic digits is now recognised when the product data labels it as rial.
* Changed: a bare "$" or "¥" no longer counts as US dollars or yen; choose the link currency for such pages. "US$", "CA$", "A$" and similar are still recognised.
* Fixed: shop managers who can open the Settings page can now also save it.

= 0.2.3 =
* Changed: a price is never assumed to be in your shop currency. When a page states no currency and none is chosen for the link, the link shows "currency unknown" and is not compared or used for alerts until you choose its currency.

= 0.2.2 =
* Fixed: a failed check (timeout, HTTP error) no longer resets the alert history. The link's last real answer is used for up to 7 days, so the same price is not emailed twice and a waiting alert is not dropped.
* Fixed: a waiting alert is checked again just before the email is sent, against today's own price, links, rival prices and threshold. Alerts that are no longer true are dropped; the email shows current prices.
* Fixed: when some offers on a page state a currency, offers without one are no longer compared with them. When the page states no currency at all, the result says which currency was assumed.

= 0.2.1 =
* Fixed: a variant hint that is an exact SKU, GTIN or MPN now always picks that offer, even when another offer whose code only contains it is cheaper.
* Fixed: for an AggregateOffer, the individual offers inside it are read first, so a sold-out variant's low price is no longer used and every variant can be matched. lowPrice is used only when there are no individual offers.
* Fixed: offers in different currencies are no longer compared as bare numbers. The link's currency is preferred, otherwise the page's first currency.
* Fixed: "Check now" no longer drops a queued retry when the check fails for a temporary reason (timeout, HTTP 429 / 5xx); the retry is kept or added.
* Fixed: a check whose result could not be saved to the database is tried again instead of being treated as done.
* Fixed: if a background batch stops unexpectedly, a recovery batch is already scheduled, so the queue continues on its own.

= 0.2.0 =
* Fixed: prices with three decimals (for example 1.234 KWD) in meta tags and microdata were read as 1234.
* Fixed: a nested offer lost its currency and its out-of-stock status.
* Fixed: currency meta tags written with `name=` were ignored.
* Fixed: alert emails could be lost. An alert is now marked as sent only after the email was really sent; failed emails are kept and tried again.
* Fixed: "Check now" on one product did not send an alert when all links were checked during the click.
* Fixed: two links that differ only by capital letters in the path were treated as one link.
* Fixed: deleting the plugin left exchange rates and per-currency prices behind.
* New: variant matching per link, and a "Test" button that previews what is read from a page.
* New: background checks use a job table. Each result is saved at once, failed pages (timeouts, HTTP 429/5xx) are retried, and an interrupted run continues by itself.
* New: alert threshold in percent.
* Faster overview page on large catalogues.

= 0.1.0 =
* First release.
