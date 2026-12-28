# Speed and LiteSpeed

Contents: measuring, budget, theme rules, purge hooks, plugin settings, launch.

## Measure

- Field data (Search Console, CrUX) is what Google uses, but it is a 28-day average and small sites may have none.
- Lab data (mobile Lighthouse) gives an immediate comparison: five runs per page, take the median.
- Record first visit (`miss`) and second (`hit`) separately. A local server shows size and structure, not real TTFB, and usually none of the live site's external scripts.
- Pages: home, one service or product, one archive, one post. Note LCP, CLS, TBT, TTFB, CSS, JS and image weight, requests, third-party scripts.

## Budget

| Metric | Target |
|---|---|
| LCP | 2.5 s or less |
| INP | 200 ms or less |
| CLS | 0.1 or less |
| TTFB, cached | 200 ms or less near the server |
| Theme CSS, compressed | 30 KB corporate, 60 KB shop |
| Theme JS, compressed, without WooCommerce | 15 KB corporate, 30 KB shop |
| Mobile LCP image | 150 KB or less |

The first three are Google's "good" thresholds (75th percentile). The rest are starting points to adjust per site. A feature that breaks the budget is simplified before moving on.

## External scripts

Analytics, ads, maps, captcha, chat and video often weigh more than the whole theme. A local copy without them can score 20 points higher than the same theme live, so a local score is never a promise.

1. In the audit, list every external script per page type with its weight and blocking time. `site_snapshot.py` records the hosts it finds in the HTML; the browser's network list shows what those load in turn.
2. Give them a **separate budget line** in the plan: theme weight, external weight, total. Agree with the owner which stay.
3. Before the demo report, measure twice: without them (the theme) and **with the same tags on** (what visitors get). Use the live IDs only when the test visit cannot count as a real conversion; otherwise add the weight and blocking time measured on the old site and say it is an estimate.
4. Load by need:

| Script | Load |
|---|---|
| Analytics, tag manager | once, async; look for duplicates from plugins |
| Ads and conversion tags | as today by default. A delay can lose conversions, so it is a setting, off until the owner agrees and conversions are tested |
| Captcha | when the visitor first touches the form |
| Map | picture or button, loaded on click |
| Video | picture with a play button |
| Chat | after interaction or some seconds |

5. Report live numbers after launch beside the old ones, also where they got worse, and say what causes it.

## Theme rules

- No jQuery, slider or animation library in the theme. Native first (`<details>`, `<dialog>`, scroll-snap), then small deferred JS.
- CSS and JS only on the pages that need them, never inline: code-structure.md.
- Local WOFF2 fonts, at most two above the fold, `font-display: swap`.
- LCP image in the HTML (not a CSS background), `fetchpriority="high"`, not lazy (`data-no-lazy="1"` keeps LiteSpeed off it), correct `srcset` and `sizes`. Other images lazy with dimensions.
- Guest pages use no `session_start()`, cookies or fixed nonce, so they cache.

## Purge hooks

Verify names in the official LSCWP API documentation before writing code.

- A page field changed from wp-admin or MCP: `do_action( 'litespeed_purge_post', $post_id )`. If other pages show that field, purge all.
- A theme option, menu or logo changed: `litespeed_purge_all`, once per request.
- Imports purge once at the end.
- Form page: `litespeed_control_set_nocache`, or `litespeed_nonce` with ESI.
- Cart count and user name load by AJAX or ESI so the page stays identical for everyone.
- Without the plugin these hooks do nothing.

## Plugin settings: start small

After each step check menu, form, cart and layout, then measure. Leave off whatever shows no gain.

1. Page cache, browser cache, object cache if the host has Redis or Memcached.
2. WebP or AVIF; confirm the LCP image is still not lazy. The theme can make its own sizes as WebP with `image_editor_output_format`; then keep PNG originals out of `srcset`, and handle images with one WebP size, for which WordPress prints no `srcset`.
3. CSS and JS minification.
4. Only if needed: UCSS, Guest Mode, delayed third-party JS.

- File combining rarely helps over HTTP/2 and can break things: off by default.
- UCSS can strip styles of menus, dialogs and clicked states.
- Never delay the menu, form or cart scripts.
- One tool per job: no second plugin doing lazy load, minify, WebP or HTML caching.
- Cart, checkout and account never come from public cache: test with two browsers.
- Review old exclusions written for Elementor.

## At launch

Export LiteSpeed settings first. After activation purge everything and regenerate CSS, or Elementor-era styles stay on the new theme. Open the main pages to warm the cache. Measure the same day, and field data after about 28 days.
