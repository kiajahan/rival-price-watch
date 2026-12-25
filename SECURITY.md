# Security policy

## Supported versions

Security fixes go into the latest release only. Please update to it before reporting.

| Version | Supported |
|---|---|
| 0.5.x | Yes |
| Older than 0.5 | No |

## Reporting a problem

Please **do not** open a public issue, pull request or discussion for a security problem.

Report it privately with
[GitHub's private reporting form](https://github.com/kiajahan/rival-price-watch/security/advisories/new).
Only the maintainer can see it.

Helpful things to include:

- the plugin version, and your WordPress, WooCommerce and PHP versions
- what an attacker could do, and what they need first (for example a logged-in shop manager, or no login at all)
- steps or a request that shows the problem

You will get a reply in the report. Once a fix is released, the advisory is published
and you are credited, unless you ask not to be.

## Scope

In scope: the code in this repository (the plugin itself, its admin pages, the scheduled
price checks and the alert emails).

Out of scope: WordPress, WooCommerce and other plugins (report those to their own
projects), and the competitor sites the plugin reads prices from.
