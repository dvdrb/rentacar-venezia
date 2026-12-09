# Environment

## Production baseline — 2026-12-09

- Local URL: `http://rentacar-venezia-local.local/`; document root: `/Users/dvdrb/Local Sites/rentacar-venezia-local/app/public`.
- Source: Desktop backup `rentacarvenezia-it-20261209-155120-q9671gvyx234.wpress`, exported from `https://rentacarvenezia.it` with All-in-One WP Migration 7.114.
- Backup SHA-256: `327dfb3735d1b9f9b2d4632140c4c85c35398fb7a06899984c2b8799228dd756`.
- Restored using the installed All-in-One WP Migration native upload/import pipeline, including checksum validation, database migration, and serialized URL/path replacement; permalinks flushed afterward.
- Rollback backup outside Git: `/Users/dvdrb/Local Sites/rentacar-venezia-local/backups/pre-production-baseline-20261209/`. Contains pre-import site/config files, stopped MySQL data, a logical database export, and the original linked custom code.
- Preserved Local runtime: PHP 8.3.30, Nginx 1.26.1, MySQL 8.4.0, WordPress 7.1. The export reports PHP 8.5.13 and WordPress 7.1.5; imported and installed database schema versions both equal 61833. No core/runtime upgrade was performed.
- Active theme: `rentacar-venezia-v2`; custom business plugin: `rentacar-core`. Theme/plugin development symlinks into this repository were detached before import and restored only after verifying equality.
- All 111 relevant runtime files match the archive byte for byte: 66 theme files, 43 custom-plugin files, and two site-specific MU plugins. Existing theme assets needed no duplication. No repository-only custom source was removed; production only adds nonce-refresh behavior to the two changed PHP files.
- Hostinger provider MU plugins, WordPress core, third-party plugins, uploads, backups, logs, credentials, and customer records remain outside Git. The importer replaces matching files; pre-existing inactive local-only plugins/themes are retained.

## Database-managed configuration

A Git checkout alone does not recreate the CMS. Preserve or restore the database and media separately through the migration tool; never commit their exports.

- Static Italian homepage: page ID 3158; no posts page. Permalinks: `/%postname%/`; UTC offset 0 with no named timezone.
- Polylang supplies Italian (default), English, Romanian, and Russian, with translated page/vehicle relations and language directory URLs. WPML is not the active multilingual provider.
- Navigation locations: Italian primary/footer menus 1098/1100; English 1102/1104; Romanian 1106/1108; Russian 1110/1112. These assignments and the custom-logo attachment are theme mods in the database.
- `mu-plugins/rc-how-it-works-route.php` requires English page ID 5035 and maps it to `/en/how-it-works/`, redirecting `/en/how-it-works-2/`. Preserve that page and its translation relation. The second MU plugin preserves historical translated vehicle redirects.
- Vehicle records, ACF groups/fields, seasonal pricing, gallery attachment IDs, editorial page bodies, template assignments, translated menus, SEO metadata, and redirects are database/media managed. The active theme has no Additional CSS content at this baseline.
- The reservation recipient is stored in `rentacar_core_reservation_recipient`. SMTP credentials, connected-service tokens, plugin options, and private reservation records are database-only and must not be copied into documentation or source.
- WPCode includes a published Ahrefs header snippet; analytics/header integrations remain database-managed and are disabled locally. Draft snippets are not part of the active custom source.

## Local isolation — never deploy

- `wp-config.php` fixes home/site URLs to the local hostname, sets the environment to `local`, disables scheduled WP-Cron and automatic updates, and blocks external WordPress HTTP requests.
- Local-only `wp-content/mu-plugins/000-local-isolation.php` intercepts all `wp_mail` calls, rejects external HTTP calls, disables SMTP/Site Kit/header-injection/GTM plugins at runtime, blocks direct cron execution, and sends noindex and restrictive Content Security Policy headers.
- The local PHP-FPM pool template and generated pool config disable raw cURL/socket/mail/process functions and remote URL file access. PHP/server versions and other settings are preserved. CLI database tooling retains its normal process support.
- Browser validation also blocks non-local requests. No real email, webhook, analytics request, WhatsApp message, or production form submission was sent. Intercepted mail reports success to exercise form flows.

## Validation

- PHP lint, JavaScript syntax, `npm run check`, all 25 PHP test scripts, and the existing production browser smoke test passed.
- Desktop 1440×1000 and mobile 390×844 checks passed: homepage, all seven primary-navigation routes, all four language choices, vehicle pages, modal validation, trip estimates, contact form, and canonical/historical redirects; no page errors, local HTTP failures, or horizontal overflow.
- A real local reservation with a deliberately stale nonce refreshed it through the uncached endpoint and completed successfully. A real local contact submission also completed; both used synthetic data and intercepted mail. The synthetic reservation was removed afterward.
- Homepage screenshots outside Git: `/Users/dvdrb/Local Sites/rentacar-venezia-local/screenshots/production-baseline-20261209/homepage-desktop.png` and `homepage-mobile.png`. Reduced-motion preference and scrolling reveal all content before capture.
- External integrations and live delivery are intentionally untested. No Christmas changes or production deployment are included.
