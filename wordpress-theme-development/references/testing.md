# Testing

Security checks are in security.md.

## WordPress Playground

- Throwaway test runs: `npx @wp-playground/cli run-blueprint`. Demo: `server` with `"login": true` in the blueprint.
- Use `127.0.0.1`, not `localhost`; mixing them blocks fonts.
- It starts slowly; an early 502 is normal.
- Set permalinks with `$wp_rewrite->set_permalink_structure()` and then flush; updating the option alone sends pages to home.
- Git Bash on Windows needs `MSYS_NO_PATHCONV=1` for mount paths.
- The demo resets on restart; tell the user.
- Gateways, paid plugins and real email need staging.

## Proofs

- **Text coverage:** `site_snapshot.py coverage` lists every sentence of the old extraction that the new pages miss.
- **URL and SEO comparison:** `site_snapshot.py take` before and after, then `compare` (tools.md).
- **Looks like the old site** (design kept): `measure-page.js` on both, then by eye, section by section (html-prototype.md).
- **Responsive:** 375, 768, 1440; no overflow, broken images or targets under 44px.
- **Tooling:** PHPCS (WordPress standard), PHPStan with the WordPress extension, Theme Check.
- **Panel in a real browser:** press Save in the panel and on a page with real content, and wait for `settings-updated=true`. Server-side saving tests miss a form that the browser itself refuses to send.
