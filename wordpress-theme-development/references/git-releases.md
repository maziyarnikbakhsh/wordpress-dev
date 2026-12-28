# Git, versions and updates

## In Git or not

In: theme code, tests, docs, CI, field definitions, seed content without personal data.
Out: backups, databases, media, form entries, orders, keys, passwords, `.env`, `wp-config.php`, `vendor/`, `node_modules/`, logs, ZIPs.

Git restores **code**, not text. Text comes back from backups and WordPress revisions; tell the owner.

## Versions

- The number lives in `style.css`; tag, ZIP and asset versions follow it.
- `1.0.1` fix, `1.1.0` new section or feature, `2.0.0` needs data migration or manual work.
- `0.x` before launch; the live site starts at `1.0.0`.
- After `1.0.0` never rename a field key without a migration script, or content seems to vanish.
- `main` is always installable; changes go through short branches with green CI.

## Release

1. Update `Version` and `CHANGELOG.md`.
2. Tag `vX.Y.Z`.
3. CI checks that tag and version match, runs the tests, and builds a ZIP with exactly one folder named like the theme, without tests or dev files.
4. Attach the ZIP to the release.

Do not install GitHub's "Source code (zip)": its folder name carries the version and WordPress treats it as another theme, losing settings and menus.

## Delivering to the site

| Way | For | Note |
|---|---|---|
| Install the ZIP after approval | most sites | no keys on the site |
| Update notices in wp-admin | several sites, one theme | `Update URI` header with `update_themes_{hostname}`, WordPress 6.1+; a private repository needs a relay or read-only token |
| Automatic deploy | teams with staging | restricted SSH key in GitHub secrets, manual approval before production |

Install only tagged versions and never edit files on the host. After each install purge cache, check pages and the form, note the version. Roll back by installing the previous ZIP.

## Before the first push

Scan the whole history, not just current files, for secrets, backups and personal data. Keep the repository private by default. The user signs in to GitHub themselves; no tokens in chat.
