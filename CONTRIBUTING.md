# Contributing to Rival Price Watch

Thanks for helping. Bug reports, translations, docs, tests and code are all welcome. You don't need WordPress experience for every task. Issues labelled **good first issue** are small and come with clear steps.

## Before you start

- Look for an open issue first. If there is none, open one and say what you'd like to change, so we can agree on the approach before you spend time on it.
- **Claim an issue before you start.** Comment on it ("I'd like to take this"), and the maintainer will assign it to you. Please wait for that before opening a pull request, so two people don't do the same work. An issue that is already assigned is taken.
- If you can't continue, just say so in the issue. A claim with no update for 14 days may be passed to someone else.
- **good first issue** tasks are kept for people making their first contributions. If you have already had a pull request merged here, please leave them for newcomers and pick another issue.
- English or Persian (فارسی) is fine in issues and pull requests.

## Set up

1. Install a local WordPress with WooCommerce. Any local setup works (wp-env, Local, XAMPP, or PHP's built-in server).
2. Clone this repo into `wp-content/plugins/rival-price-watch` (or link it there) and activate the plugin.
3. PHP 7.4 or newer. The plain tests below need no WordPress.

## Tests

Run these before you open a pull request. Every test must pass:

```
php tests/test-extractor.php
php tests/test-currency.php
php tests/test-url-hash.php
php tests/test-selfcheck.php
php tests/integration/run.php /path/to/wordpress/wp-load.php
```

The integration tests create and delete test products in your local site. Competitor pages and email are faked, so nothing leaves the site. Never run them on a live shop.

If you fix a bug, add a test that fails without your fix. If you add a feature, add tests for it.

### Accessibility

For every change to an admin screen, check these by hand:

- **Keyboard only.** Put the mouse away. Every button, link and field can be reached with Tab and used with Enter or Space, you can always see where the focus is, and nothing happens just because you moved through a list.
- **Names.** Every field, button and table column has a name a screen reader can say. A button that repeats in every row names its product.
- **Not by colour alone.** Whatever a colour says is also there in words. Text has a contrast of at least 4.5 to 1 with its background.
- **Zoom and small screens.** At 200% zoom and at 390 pixels wide, nothing is cut off or covered.
- **Right to left.** Set the site language to Persian and look at the screen again.

## Code style

- Follow the [WordPress PHP coding standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/).
- Prefix everything: `RPW_` for classes, `rpw_` for functions, options, hooks and meta keys.
- Escape output, sanitize input, check capabilities and nonces on every admin action.
- Use `$wpdb->prepare()` for every query.
- New user-facing text goes through `__()` / `esc_html__()` with the `rival-price-watch` text domain. Then run `python tools/build_translations.py`, add the Persian text in `languages/rival-price-watch-fa_IR.po` (or leave it empty and say so in the pull request), and run the script again.
- The plugin must stay polite: no getting around blocks, CAPTCHAs or rate limits, and no hiding who is making a request.

## Pull requests

- One topic per pull request, with a short description of what changed and why.
- Link the issue (`Fixes #12`).
- Make sure GitHub Actions is green.
- For changes to the admin screens, add a before/after screenshot.
- AI tools are fine to use. Say so in the pull request, and only describe what you have checked yourself. Pull requests from automated accounts or agents are welcome only on issues they were assigned. Others may be closed without review.

## Translations

Persian (fa_IR), Arabic (ar) and Turkish (tr_TR) are included. To add another language:

1. Copy `languages/rival-price-watch.pot` to `languages/rival-price-watch-<locale>.po`, for example `rival-price-watch-de_DE.po`.
2. Translate it with Poedit or a similar tool. Set `Language` and `Plural-Forms` in the header.
3. Send the `.po` file in a pull request. You don't need to add `.mo` or `.l10n.php` files: the maintainer runs `python tools/build_translations.py`, which compiles every `.po` in `languages/` and lists any string that is still untranslated.

## Reporting a security problem

Please don't open a public issue for security problems. Use GitHub's **Report a vulnerability** button on the Security tab of this repository.

## License

By contributing, you agree that your contribution is licensed under GPLv2 or later, the same as the plugin.
