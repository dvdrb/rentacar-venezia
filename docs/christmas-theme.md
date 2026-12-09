# Christmas presentation

The theme uses `rentacar_venezia_v2_christmas_active()` in `inc/christmas.php` as the only activation switch: December 1 at 00:00 through January 6 at 23:59:59, Europe/Rome, every year. It does not depend on the database timezone, options, cookies, scheduled jobs or query parameters. Returning false from this function disables all seasonal markup and the separate stylesheet. Original images and compiled assets are untouched.

The header and footer use the supplied hat, warm lights and mirrored pine. The header string becomes visible with the existing `.js` navigation initialization so it does not jump when the fallback menu collapses; with JavaScript disabled the other seasonal artwork and greeting remain, while the string is omitted.

During the season the hero uses a native `<picture>`: the dedicated mobile photograph below 768px, and the desktop photograph at desktop/tablet widths. Both retain their supplied dimensions and the existing absolute cover positioning, dark readability gradient, layout and high fetch priority. Only the selected source is requested. Outside the season the original airport image markup returns, with no seasonal source or asset requests. The artificial airport-light overlay has been removed, including its now-unused SVG.

The PNG originals on Desktop remain untouched. Production WebPs were encoded with the existing `cwebp` tool at quality 88, method 6, preserving full dimensions (1672×941 desktop, 1122×1402 mobile). Their combined size is about 91% smaller than the source PNGs. Desktop hero pine corners are 25% wider and brighter; mobile and footer pine sizing remains restrained. Continuous hero-only snowfall uses 30 CSS particles on desktop and 15 below 768px. Their size, opacity, duration (12–20 seconds), negative start delay and horizontal drift vary deterministically. Only transforms animate. A keyboard-accessible, translated “Pause snowfall” checkbox pauses and hides the particles without JavaScript; unchecking resumes them. Reduced motion hides the snowfall and its unnecessary control entirely. The baked-in snow in the photographs is static and remains visible. The pause choice lasts for the current page; no storage or scripts are added. The greeting remains below the CTAs, with unchanged translations, a slightly larger warm-gold treatment and a small inline SVG snowflake. Decorations remain hidden from accessibility APIs and pointer events.

## Cache behavior and required purge

LiteSpeed Cache 7.9.4 is installed in the Local clone; Nginx serves Local, so a real LiteSpeed server cache hit/miss cannot be exercised here. There is no `advanced-cache.php` page-cache drop-in.

The theme uses the installed `litespeed_control_finalize` action. It first checks `litespeed_control_cacheable`, then reads the effective `litespeed_control_ttl` (including private, configured or custom TTLs). The setter is called **only when that positive TTL would expire after the next seasonal boundary**: December 1 00:00 or January 7 00:00, Europe/Rome. For example, a seven-day lifetime on December 9 is unchanged; a two-day lifetime on January 6 is shortened to January 7. No daily-midnight cap remains. Calendar arithmetic accounts for year rollover and daylight-saving changes.

Uncacheable responses are left alone. Private responses retain their private flag and their existing TTL unless it crosses a boundary. Stale-enabled cacheable responses are marked hard no-cache with the installed `Control::set_nocache_hard()` method, without altering their TTL or privacy. The ordinary `litespeed_control_set_nocache` action is insufficient here: LiteSpeed's forced-cache flag can override its soft no-cache flag. The hard flag takes precedence. As before, enabling stale serving can therefore reduce cache effectiveness on seasonal pages.

The theme emits **no HTTP Cache-Control override**. WordPress and plugin browser/proxy directives remain untouched. Static asset behavior is unchanged.

**On a future approved deployment or rollback, purge all LiteSpeed pages once** (LiteSpeed Cache → Toolbox → Purge → Purge All) and purge any separate host/CDN HTML cache. Previously cached pages do not execute new PHP. Verify cache MISS/HIT headers and boundary expiry on the actual LiteSpeed host before release. Independent host/CDN/browser caches are outside this LiteSpeed TTL API: their HTML policies must expire or purge at the same two boundaries and must not serve stale seasonal HTML. Preserve WordPress's private/no-cache directives when configuring them.

The installed plugin's **Forced Public Cache URI** path returns before `litespeed_control_finalize`. Do not apply that override to seasonal pages; remove/exclude any such rules or arrange explicit boundary purges before release. Other extensions that override TTL/cacheability after this callback also require review. With ordinary LiteSpeed caching, newly generated pages expire at the seasonal boundary without WP-Cron or an annual purge. No cache options or database settings were changed locally, and production was not accessed.

### Cache correction validation

`tests/php/christmas-theme-test.php` covers unchanged multi-day TTLs, exact/over-boundary expiry, both seasons, UTC/Rome conversion, year rollover, DST, nonpositive TTLs, uncacheable responses and absence of the removed header hook.

`tests/php/christmas-litespeed-api-test.php` loads the **installed, unmodified** LiteSpeed API/Control classes and WordPress hook dispatcher without bootstrapping WordPress or connecting to its database. It checks configured public/private TTL lookup, the real TTL setter, cacheability/private flags, actual `X-LiteSpeed-Cache-Control` output, uncacheable responses, and hard no-cache protection for stale public/private/forced-cache responses. Run it explicitly alongside the ordinary PHP tests:

```sh
LITESPEED_PLUGIN_DIR="/path/to/wordpress/wp-content/plugins/litespeed-cache" \
  "$PHP_BIN" tests/php/christmas-litespeed-api-test.php
```

Without that environment variable the installed-plugin test reports a skip, so source-only checkouts remain testable. This verifies the installed API contract, not server cache storage. Cache correction regressions: all 27 PHP scripts (including the explicit installed-plugin test), `npm run check`, 37 deployment checks, the three seasonal browser tests and existing Local smoke test passed. Local HTTP checks confirm the homepage no longer receives a theme Cache-Control override, while WordPress login retains `no-cache, must-revalidate, max-age=0, no-store, private`. Visual files, translations and supplied assets are unchanged by this correction.

## Local validation — December 9, 2026

- `npm run check`, standalone Stylelint for `assets/christmas.css`, PHP syntax checks, all 26 PHP test scripts and all 37 deployment checks passed.
- Three new seasonal browser tests, the existing production smoke test **against Local**, and 15 focused existing theme browser regressions passed. Coverage includes four languages at 1440, 1024, 768, 390 and 320px, menu opening/Escape, language links, correct image crop/fetch priority, translated greetings, decorative accessibility, date selection, fleet search, reservation modal, validation, mocked reservation success and mocked contact success. The existing responsive regression also covers 430px.
- Four local server-clock simulations checked November 30 23:59:59, December 1 00:00:00, January 6 23:59:59 and January 7 00:00:00 Rome. Off-season homepage and contact pages emitted no seasonal markup, stylesheet or image requests. Simulations temporarily substituted the PHP clock in the local source only, allowed PHP opcode-cache revalidation, then restored the real clock; there is no public date override. Unit tests also cover UTC/Rome differences, subsequent years, both boundary TTLs, DST and stale-cache bypass.
- Screenshots inspected at desktop 1440×1000, tablet 768×1024 and mobile 390×1100; no horizontal overflow. The original JS-enhanced mobile/tablet navigation has an initial layout shift before `.js` hides the expanded fallback menu. The string waits for that existing initialization to avoid amplifying the shift. Final measured seasonal CLS was 0 desktop, 0.008 tablet and 0.012 mobile (baseline measurements were 0.012 tablet and 0.014 mobile). Existing navigation startup behavior remains unchanged.
- Reservation/contact checks stop at client validation or intercept accepted responses. Real successful submissions were intentionally excluded: reservation storage and rate limiting write to the database. Mail delivery and external integrations remain untested. Local isolation controls remain untouched.

Screenshots are outside Git at `/Users/dvdrb/Local Sites/rentacar-venezia-local/screenshots/christmas-20261209/`: `homepage-desktop.png`, `homepage-tablet.png`, `homepage-mobile.png`, their `-full.png` variants, `footer-{desktop,tablet,mobile}.png`, and `contact-desktop.png`.

## Final hero refinement validation

All 27 PHP scripts (including the installed LiteSpeed API test), `npm run check`, seasonal CSS Stylelint, and homepage PHP lint passed. The three seasonal browser tests, existing Local smoke test, and 15 focused theme browser regressions passed again. Coverage checks the single selected hero request at each breakpoint, decoded images, fetch priority, all four languages, responsive overflow, continuous snowfall, keyboard pause/resume, reduced motion, navigation/language switching, date selection, fleet search and form validation/mocked success. Live successful form delivery remains excluded to avoid database writes.

Seasonal boundary simulations verified that inactive homepages retain the original image and request neither seasonal hero, CSS nor decorations. The seasonal activation and cache PHP are byte-for-byte unchanged by the visual refinement. Updated desktop, tablet and mobile captures are in the same screenshot folder listed above.

## Final asset sizes (uncompressed)

| Asset | Bytes |
| --- | ---: |
| Desktop hero WebP | 200,324 |
| Mobile hero WebP | 179,542 |
| Santa hat SVG | 1,022 |
| Header lights SVG | 4,168 |
| Pine WebP (480×285, transparent) | 76,188 |
| Seasonal CSS | 3,620 |
| Total on disk | 464,864 |

Each homepage requests one hero source, not both: seasonal artwork plus CSS total 285,322 bytes on desktop/tablet or 264,540 bytes on mobile, before HTTP compression. The hero replaces the original image request during the season. The pine image is reused by all corners. Outside the season none of these seasonal assets is requested by the theme. No libraries, JavaScript, dependencies, plugins, reservation/pricing logic, SEO changes or database migrations were added.

## Winter tyres notice — equipment period awaiting confirmation

A single `template-parts/global/winter-tyres-notice.php` is included above the vehicle grid on both homepage and fleet page. It reuses the existing `.notice` styling and a decorative SVG snowflake; all four exact supplied translations use the existing interface map. This notice is independent of the Christmas activation condition and seasonal CSS.

**The owner confirmed “during cold season”; exact start/end dates are still required.** The claim is disabled by default, rather than assuming that the Christmas dates describe tyre equipment. The template currently requires the explicit boolean `RENTACAR_WINTER_TYRES_CONFIRMED` to render. Do not enable it as a perpetual claim. Once the actual equipment period is confirmed, replace this pending gate with the confirmed window (or manage the confirmation flag only while the statement is accurate). Purge affected homepage/fleet caches when enabling or disabling the notice; existing cache TTL behavior is unchanged. No database, plugin settings or environment configuration were changed.

Local verification temporarily enabled the gate in source only, then restored it. Both locations rendered the exact IT/EN/RO/RU notices at 1440px and 390px, above their grids and without overflow. Preview screenshots are `winter-notice-{home,fleet}-{1440,390}-preview.png` in the screenshot folder. These screenshots demonstrate appearance, not an enabled business claim. A focused PHP test checks the disabled default, confirmed rendering, shared integration, icon accessibility and independence from Christmas. Updated checks: all 28 PHP scripts, installed LiteSpeed API contract, owned-code PHP lint, `npm run check`, seasonal Stylelint and 19 browser regressions passed. Continuous snow captures are `snowfall-1440.png` and `snowfall-390.png`.

LocalWP remains running for manual inspection. No merge or deployment was performed.
