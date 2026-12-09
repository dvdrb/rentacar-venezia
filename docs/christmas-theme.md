# Christmas presentation

The theme uses `rentacar_venezia_v2_christmas_active()` in `inc/christmas.php` as the only activation switch: December 1 at 00:00 through January 6 at 23:59:59, Europe/Rome, every year. It does not depend on the database timezone, options, cookies, scheduled jobs or query parameters. Returning false from this function disables all seasonal markup and the separate stylesheet. Original images and compiled assets are untouched.

The header and footer use the supplied hat, warm lights and mirrored pine. The header string becomes visible with the existing `.js` navigation initialization so it does not jump when the fallback menu collapses; with JavaScript disabled the other seasonal artwork and greeting remain, while the string is omitted. The hero retains its airport photograph, fetch priority, crop, form and CTAs. The optional architecture overlay shares the photograph's cover sizing and 70% center positioning; it loads only at widths of at least 1024px because the narrow crop would carry the roofline lights across the heading. Six small CSS radial gradients animate once for four seconds, then remain static; reduced motion disables the animation. Decorations are hidden from accessibility APIs and pointer events. The greeting uses the existing interface translation map and typography.

## Cache behavior and required purge

LiteSpeed Cache is installed in the Local clone; Nginx serves Local, so a real LiteSpeed server cache hit/miss cannot be exercised here. There is no `advanced-cache.php` page-cache drop-in. The theme integrates with the installed LiteSpeed API at `litespeed_control_finalize`, caps its existing TTL at the next Rome midnight and preserves shorter/zero TTLs. This operates all year so a November response cannot cross into December. Rome calendar arithmetic also covers daylight-saving changes. If LiteSpeed marks the response for stale delivery, the theme marks it uncacheable rather than allowing it to survive a boundary. HTML browsers/proxies receive `no-cache, must-revalidate, max-age=0`; static assets retain existing cache behavior.

**On a future approved deployment or rollback, purge all LiteSpeed pages once** (LiteSpeed Cache → Toolbox → Purge → Purge All) and purge any separate host/CDN HTML cache. Previously cached pages do not execute new PHP. Any independent CDN must honor revalidation and must not override the bounded TTL or serve stale HTML. No annual purge or WP-Cron job is required for newly generated responses. Stale-serving configurations may reduce page-cache effectiveness because these responses are deliberately uncacheable. No cache options or database settings were changed locally, and production was not accessed.

## Local validation — December 9, 2026

- `npm run check`, standalone Stylelint for `assets/christmas.css`, PHP syntax checks, all 26 PHP test scripts and all 37 deployment checks passed.
- Three new seasonal browser tests, the existing production smoke test **against Local**, and 15 focused existing theme browser regressions passed. Coverage includes four languages at 1440, 1024, 768, 390 and 320px, menu opening/Escape, language links, correct image crop/fetch priority, translated greetings, decorative accessibility, date selection, fleet search, reservation modal, validation, mocked reservation success and mocked contact success. The existing responsive regression also covers 430px.
- Four local server-clock simulations checked November 30 23:59:59, December 1 00:00:00, January 6 23:59:59 and January 7 00:00:00 Rome. Off-season homepage and contact pages emitted no seasonal markup, stylesheet or image requests. Simulations temporarily substituted the PHP clock in the local source only, allowed PHP opcode-cache revalidation, then restored the real clock; there is no public date override. Unit tests also cover UTC/Rome differences, subsequent years, both boundary TTLs, DST and stale-cache bypass.
- Screenshots inspected at desktop 1440×1000, tablet 768×1024 and mobile 390×1100; no horizontal overflow. The original JS-enhanced mobile/tablet navigation has an initial layout shift before `.js` hides the expanded fallback menu. The string waits for that existing initialization to avoid amplifying the shift. Final measured seasonal CLS was 0 desktop, 0.008 tablet and 0.012 mobile (baseline measurements were 0.012 tablet and 0.014 mobile). Existing navigation startup behavior remains unchanged.
- Reservation/contact checks stop at client validation or intercept accepted responses. Real successful submissions were intentionally excluded: reservation storage and rate limiting write to the database. Mail delivery and external integrations remain untested. Local isolation controls remain untouched.

Screenshots are outside Git at `/Users/dvdrb/Local Sites/rentacar-venezia-local/screenshots/christmas-20261209/`: `homepage-desktop.png`, `homepage-tablet.png`, `homepage-mobile.png`, their `-full.png` variants, `footer-{desktop,tablet,mobile}.png`, and `contact-desktop.png`.

## Added asset sizes (uncompressed)

| Asset | Bytes |
| --- | ---: |
| Santa hat SVG | 1,022 |
| Header lights SVG | 4,168 |
| Airport lights SVG | 6,851 |
| Pine WebP (480×285, transparent) | 76,188 |
| Seasonal CSS | 3,400 |
| Total | 91,629 |

The four supplied images are preserved byte for byte. The pine image is reused by all four corners. Narrow screens do not request the optional airport overlay. Outside the season none of these assets is requested by the theme. No libraries, JavaScript, dependencies, plugins, reservation/pricing logic, SEO changes or database migrations were added.
