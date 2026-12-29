# Changelog

Files and dates are on the [releases page](https://github.com/kiajahan/rival-price-watch/releases). Made from `readme.txt` by `tools/build_changelog.py`.

## 0.5.6

- Fixed: in shops that use Polylang, "Check all now" checked only the language chosen in the admin bar, and Self-check only the default language. Both now cover the products of every language, and so does the alert email. Scheduled checks were not affected.
- Tested with WP Super Cache 3.1.7 and Polylang 3.9.3.

## 0.5.5

- Fixed: "KSh" on a competitor page is now read as Kenyan shilling (KES). "lei" is no longer read as a currency that does not exist: Romania and Moldova both use it, so the link shows "currency unknown" until you choose RON or MDL for it.
- Added Kenyan shilling, Romanian leu and Moldovan leu to the currency list.
- The Market filter on the overview has a Filter button and no longer reloads the page while you are choosing, which makes it usable with the keyboard. "Show all products" keeps the chosen market.
- The text about exchange rates now says what really happens: rivals are compared in the currency they sell in, and your shop price is the one that is converted.

## 0.5.4

- Fixed: when a competitor page gives its price only in meta tags, and lists a sale price there too, the old price was read. Now the sale price is read while the sale runs. Run "Check all now" once after updating.
- "Add competitor" now says why it stops at the link limit, instead of doing nothing. Thanks to sarthakshetty94.

## 0.5.3

- Fixed: when a competitor page lists both the old price and the sale price in its product data, the old price could be read instead of the sale price. Run "Check all now" once after updating.
- Competitor pages with small mistakes in their product data (a comma too many, a line break inside a text, comment marks around the data) can now be read. The Self-check of your own shop still reports such data, because search engines may not be able to read it.

## 0.5.2

- Fixed: a toman price could be read as rial, 10 times too low, when a number of one to three digits stood right before it on the page, such as a product code ("XC-190 200,000 toman"). Run "Check all now" once after updating.
- Screen readers now get a name for every column of the Self-check and product box tables, and each "Check again" button names its product.

## 0.5.1

- Fixed: a competitor page with a very large script could show "no price", or, on rial and toman pages, a price 10 times too high or too low.
- Fixed: product data is read on pages that are not in UTF-8 or contain a broken character, and when its type is written as a full schema.org address.
- Fixed: an exchange rate typed as "0,925" was saved as 925. Check your saved rates if you typed one like this.
- Fixed: alert emails keep their lines and escape names on sites that send HTML email, and "&" in a product name is shown correctly in plain email.
- Fixed: a duplicated product no longer inherits the original's alert records and Self-check result.
- Fixed: products scheduled for later are checked too, and Self-check no longer lists products that are not published.
- The product box shows where each price was read from as visible text. Uninstalling removes all of the plugin's temporary data.

## 0.5.0

- Track several variants at one URL and compare each with the matching WooCommerce variation.
- Use the same market price in the overview, filters, product editor and alerts. Show small differences accurately.
- Exclude preorders, presales and backorders from immediate offers. Add an option to require confirmed stock.
- Improve price extraction, alert retries, exchange rates, Self-check, error messages and keyboard accessibility. Add Turkish translations.
- After upgrading, run **Check all now** to refresh old stock readings. Review the selected variation and any foreign market prices for existing variable products.

## 0.4.0

- New: Arabic (العربية) translation, with all six Arabic plural forms. Thanks to SaleemAliMohmmed.
- Fixed: a link written with its default port (https://shop.example:443/p or http://shop.example:80/p) is now the same link as one without it. Price history and queued checks of such links are moved over automatically when you update (database version 4).
- Fixed: on the product edit screen, the variant and currency columns grow to fit long translated labels instead of cutting them off, and the table scrolls sideways on a narrow screen instead of squeezing a column.
- Translators: send only a .po file. tools/build_translations.py now compiles every language in languages/, taking the plural rules from each file.

## 0.3.0

- New: **Self-check** tab (WooCommerce → Rival Prices → Self-check). It reads your own product pages and reports product data that search engines and price-comparison sites cannot read or would read wrong: no product data, no price, no or wrong currency, toman labelled as rial (prices shown 10 times off), a price different from WooCommerce, the product published twice with different prices, stock that does not match, broken JSON-LD, and missing SKU/GTIN/MPN. Only your own site is read; products hidden from both catalogue and search are skipped. A warning shows when the store is in "Coming soon" mode.

## 0.2.13

- New: the Variant field has a "Match by" choice: "Words in the name" or "Exact SKU / barcode / MPN". In exact mode only an offer with exactly that code is compared, so "ABC" can never pick "ABC-XL".
- Fixed: variant words are matched as whole words, so "red" no longer matches "infrared" and "128" no longer matches "1280" ("128" still matches "128GB").
- Fixed: when a link's settings were changed just after a check had saved its result, the fresh check could be removed from the queue and wait for the next scheduled run. A settings change now replaces the queued check, so the worker still holding the old one cannot remove it, and "Check now" keeps checks queued while it was running.

## 0.2.12

- Fixed: a link set to one currency on a page that only sells in another (for example USD on a page with only a GBP offer) recorded the page's number in the link's currency (90 GBP saved as 90 USD). Such a link now shows "different currency" and is not compared. Choosing toman for a page labelled rial (or the other way round) still works.
- Fixed: machine-readable prices are read as one whole number, so ".99" is 0.99 (not 99) and "1e3" is 1000 (not 1). In price text, a number cut out of a longer one (".99", "1e3") is rejected instead of guessed.
- Fixed: a check result is now saved in the same database statement that makes sure the link's settings were not changed since the check began, so a settings change during a check can never be overwritten by a price read the old way.

## 0.2.11

- Fixed: when a check of a foreign rival failed (for example a timeout), the rival moved into your shop's market and the "Your price in …" box for its currency disappeared, so saving the product deleted that price. A failed check now keeps the rival in the currency it was last seen in, and saving only changes the market prices whose boxes were on the page.
- Fixed: a negative price on a competitor page (for example "-1" used as a placeholder) was read as a positive price and could trigger a false alert. The minus sign is now kept and such prices are rejected.

## 0.2.10

- Fixed: on a page with microdata offers in several currencies, a link set to one currency could get another offer's price and currency (for example 90 GBP instead of 100 USD), which could then be recorded as 90 USD. Each offer's currency is now kept apart from the link's.
- Fixed: saving a product while a competitor's site could not be looked up (for example during a DNS outage) removed that link and deleted its price history. A saved link is now kept; it is checked again at every fetch. New links that cannot be added are listed in an error after saving.
- Fixed: when a link's multiplier, currency or variant was changed while its page was being fetched, the price read the old way could be saved over the "settings changed" mark and the queued check removed. Such a result is now thrown away and the link is checked again.

## 0.2.9

- Fixed: for a rial or toman shop, a rival priced in the other unit is now compared in your own market, exactly (1 toman = 10 rials). Before, it got a separate market marked "≈" and asked for "Your price in IRR".
- Fixed: a mistyped alert email address is no longer replaced by the admin address without warning. The previous address is kept and Settings shows an error.
- Docs: the third-party services section now says the site address is not sent (true since 0.2.6), and the FAQ explains "variant not confirmed", "settings changed" and "currency unknown".

## 0.2.8

- Fixed: saving the settings (for example only the alert email) no longer moves the next automatic check to 10 minutes later. Only a change of the check frequency reschedules it.
- Fixed: when a product is deleted for good, its price history and queued checks are removed too. Moving it to the trash keeps them.
- Fixed: a page that claims an impossibly large price is reported as "no price found" instead of failing to save.
- Changed: only the background worker that holds a queued check can finish or retry it, so a stalled worker cannot remove another worker's job.

## 0.2.7

- Fixed: when one link was waiting for a retry (for example after "Check now" hit a timeout), the scheduled run checked nothing else that day. The scheduled run now always queues every link unless a full run is really still in progress.
- Fixed: after changing a link's settings, the same alert could be emailed again when the new check found the same price. The record of what was emailed is kept while the link waits for its new check.
- Fixed: cleaning up old history no longer removes a link's latest result, so links that were not checked for a while still show their last known price.
- Changed: "Check now" no longer fetches pages while a background batch is fetching; the links are queued instead, so a competitor never gets two requests from your shop at once.

## 0.2.6

- Privacy: checks no longer send your site's address to competitor sites. The user agent names only the plugin and its version.

## 0.2.5

- Security: a competitor page with thousands of microdata offers could make a check take minutes (introduced in 0.2.4). Microdata is now read in one pass, at most 500 offers are read, and text values are cut to 300 characters; a 7 MB page with 40,000 offers is read in about a second.
- Fixed: broken data from the exchange-rate service no longer stops the "Fill in today's official rates" button with an error; only positive numbers are used.

## 0.2.4

- Fixed: on pages with microdata, an offer's currency and stock are read only from that offer or the product that contains it, never from another offer on the page.
- Changed: when a link has a variant text, a price is compared only when the page shows it belongs to that variant. Otherwise the link shows "variant not confirmed" (the number found is kept for information). Meta-tag pages are checked against the page title, and microdata offers against their names and codes.
- Fixed: after changing a link's multiplier, currency or variant, its old price is no longer compared or emailed. The link shows "settings changed" and is queued for a new check; its history is kept.
- Fixed: the overview converts rival prices with today's exchange rates, so it always agrees with the per-currency markets and the alerts. A newly added rate is used at once.
- Fixed: a toman price written without separators (12500000 تومان), with spaces or in Arabic digits is now recognised when the product data labels it as rial.
- Changed: a bare "$" or "¥" no longer counts as US dollars or yen; choose the link currency for such pages. "US$", "CA$", "A$" and similar are still recognised.
- Fixed: shop managers who can open the Settings page can now also save it.

## 0.2.3

- Changed: a price is never assumed to be in your shop currency. When a page states no currency and none is chosen for the link, the link shows "currency unknown" and is not compared or used for alerts until you choose its currency.

## 0.2.2

- Fixed: a failed check (timeout, HTTP error) no longer resets the alert history. The link's last real answer is used for up to 7 days, so the same price is not emailed twice and a waiting alert is not dropped.
- Fixed: a waiting alert is checked again just before the email is sent, against today's own price, links, rival prices and threshold. Alerts that are no longer true are dropped; the email shows current prices.
- Fixed: when some offers on a page state a currency, offers without one are no longer compared with them. When the page states no currency at all, the result says which currency was assumed.

## 0.2.1

- Fixed: a variant hint that is an exact SKU, GTIN or MPN now always picks that offer, even when another offer whose code only contains it is cheaper.
- Fixed: for an AggregateOffer, the individual offers inside it are read first, so a sold-out variant's low price is no longer used and every variant can be matched. lowPrice is used only when there are no individual offers.
- Fixed: offers in different currencies are no longer compared as bare numbers. The link's currency is preferred, otherwise the page's first currency.
- Fixed: "Check now" no longer drops a queued retry when the check fails for a temporary reason (timeout, HTTP 429 / 5xx); the retry is kept or added.
- Fixed: a check whose result could not be saved to the database is tried again instead of being treated as done.
- Fixed: if a background batch stops unexpectedly, a recovery batch is already scheduled, so the queue continues on its own.

## 0.2.0

- Fixed: prices with three decimals (for example 1.234 KWD) in meta tags and microdata were read as 1234.
- Fixed: a nested offer lost its currency and its out-of-stock status.
- Fixed: currency meta tags written with `name=` were ignored.
- Fixed: alert emails could be lost. An alert is now marked as sent only after the email was really sent; failed emails are kept and tried again.
- Fixed: "Check now" on one product did not send an alert when all links were checked during the click.
- Fixed: two links that differ only by capital letters in the path were treated as one link.
- Fixed: deleting the plugin left exchange rates and per-currency prices behind.
- New: variant matching per link, and a "Test" button that previews what is read from a page.
- New: background checks use a job table. Each result is saved at once, failed pages (timeouts, HTTP 429/5xx) are retried, and an interrupted run continues by itself.
- New: alert threshold in percent.
- Faster overview page on large catalogues.

## 0.1.0

- First release.
