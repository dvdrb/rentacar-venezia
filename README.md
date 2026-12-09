# Rentacar Venezia redesign workspace

This repository is the isolated custom-code workspace for the LocalWP clone at `/Users/dvdrb/Local Sites/rentacar-venezia-local/app/public`. Production deployment is explicitly out of scope for local development tasks.

## Structure

- `legacy/active-theme/`: read-only legacy reference.
- `theme/rentacar-venezia-v2/`: new theme source.
- `plugin/rentacar-core/`: site-specific plugin source.
- `mu-plugins/`: production site-specific canonical-route and historical vehicle redirects; copy these PHP files into `wp-content/mu-plugins/`.
- `docs/`, `tests/`, `scripts/`: audit, verification, and tooling materials.

LocalWP loads the new code directly through these links:

- `wp-content/themes/rentacar-venezia-v2` → `theme/rentacar-venezia-v2`
- `wp-content/plugins/rentacar-core` → `plugin/rentacar-core`

Verify with `ls -l` at the LocalWP destinations. The custom theme, custom plugin, site-specific MU plugins, docs, tests, and scripts are owned here. Never commit secrets, `wp-config.php`, uploads, database dumps, backups, archives, customer data, mailbox data, generated caches, dependencies, or environment files.

Future package ZIPs must be generated into an ignored directory from the owned `theme/` or `plugin/` source; never package or deploy the whole LocalWP installation.

Required sequence: approve audit; confirm business rules; scaffold theme/plugin properly; implement vehicle repository; global shell; fleet; vehicle pages; enquiry workflow; multilingual QA; SEO; performance and accessibility; testing. Production deployment is not part of this workspace.

## Production baseline (2026-12-09)

The custom runtime files match the production `.wpress` backup restored into LocalWP on 2026-12-09. The existing theme source and design assets already matched; synchronization adds the production reservation nonce refresh and the two routing MU plugins. Development tools, tests, and the read-only legacy reference are retained.

See [environment and database configuration](docs/environment.md) for restore provenance, required CMS settings, and the local-only isolation controls. Those controls and the production database must never be deployed or committed.
