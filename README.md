# JCALPRO Pulse Deck

A compact WordPress administrator utility by **Joseph (Joe) Calcagno** · [jcal.pro](https://jcal.pro/).

Pulse Deck provides a WordPress diagnostics dashboard with hosting environment details and an interactive five-request, same-origin REST latency test. It helps administrators investigate response times and identify performance bottlenecks.

## Install

1. Zip the complete `jcalpro-pulse-deck` folder (or use the supplied install ZIP).
2. In a **staging** WordPress site, go to Plugins → Add New → Upload Plugin.
3. Install and activate, then open **JCALPRO → Pulse Deck**.
4. Click **Run 5-request pulse**.

Requires WordPress 6.2+ and PHP 7.4+ with a modern browser.

Pulse Deck uses the shared JCALPRO menu, even when installed on its own. Existing JCALPRO tools appear under the same menu when active.

## What it measures

- Five sequential, challenge-matched, authenticated WordPress REST responses, only on button click.
- Fastest, median and slowest elapsed browser-to-REST round-trip time (including JSON processing), with a color-coded per-request and full-run median rating.
- Median PHP/WordPress processing time, from PHP request start until the REST callback prepares its response. This excludes network and response delivery; it is not a full server timer.
- WordPress and PHP versions, PHP memory limit, object-cache status, current theme and site-active plugin count.

The chart scales to the largest sample within a run. The rating uses the rounded median response time: Excellent (under 200 ms), Good (200–399 ms), Poor (400–799 ms), Needs help (800 ms or more). These are indicative plugin-specific thresholds, not an official performance or site-health standard. An incomplete test never receives an overall rating. This is **not** a public-page speed test, a load test, a TTFB measurement, or a server-only benchmark. Network latency and browser processing affect every sample. A partial run reports only completed samples.

## Security and scope

- The admin page and REST endpoint both require `manage_options`.
- The REST call uses WordPress cookie authentication and the `wp_rest` nonce. The capability check independently authorizes access.
- A bounded, validated probe token is echoed to detect unexpected or cached responses.
- Fetches are same-origin, have an eight-second per-request timeout, and refuse redirects.
- REST responses use the WordPress JSON response mechanism and no-store/private cache headers.
- The view escapes dynamic values; JavaScript renders results using `textContent`.
- No custom tables, direct database connections, custom persistent writes, cron jobs, tracking, external network requests, or PHP deserialization.
- WordPress owns its database connection for the life of the request. This plugin deliberately leaves that shared connection alone.
- Assets load only on its own admin screen. Deactivating and removing it leaves no plugin-created database records.

The plugin does not collect passwords, configuration files, client information or server paths. WordPress authentication cookies and the REST nonce are sent only to the same-origin WordPress endpoint.

## Source layout

| File | Purpose |
| --- | --- |
| `jcalpro-pulse-deck.php` | WordPress plugin header and bootstrap |
| `includes/class-jcalpro-pulse-deck.php` | Namespaced hooks, capability checks, REST route and snapshot |
| `includes/class-jcalpro-navigation.php` | Shared, guarded JCALPRO administration menu |
| `views/admin-page.php` | Escaped, accessible admin markup |
| `assets/jcalpro-pulse-deck.css` | Scoped, branded responsive styles |
| `assets/jcalpro-pulse-deck.js` | Asynchronous requests and chart rendering |
| `tests/pulse-deck.test.cjs` | Dependency-free JavaScript behavior tests |

## Development notes

Source is intentionally unminified and dependency-free. The PHP uses the `JcalPro\PulseDeck` namespace; DOM selectors, style variables, asset handles and REST namespace are prefixed with `jcalpro-`.

Pulse Deck is an independently developed WordPress diagnostics utility.

Run `node --test tests/pulse-deck.test.cjs` to exercise the browser controller with simulated DOM and REST responses. This is not a live WordPress or visual browser test.

Before production use, test on a representative staging site: verify administrator access, confirm non-administrators cannot access the screen or authenticated REST route, test a successful pulse and blocked REST API, and confirm plugins, themes and site options remain unaffected by activation/deactivation.

## License

GPL-2.0-or-later. See LICENSE.
