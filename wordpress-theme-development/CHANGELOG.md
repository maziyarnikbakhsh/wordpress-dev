# Changelog

## 0.8.0

- The skill now lives in the `wordpress-dev` repository and replaces the older Theme Architect skill.
- Carried over from it: integration with Smart Search and Smart Login FA, menu locations and mobile menu rules, WooCommerce cart and checkout blocks, and `data-no-lazy` on the LCP image.

## 0.7.0

- HTML5 markup rules: landmarks, one `<main>` and `<h1>`, heading order, semantic elements.
- Rank Math: the theme prints no SEO tags; page 2 and later of every listing is `noindex, follow` with the page number in the title.
- `site_snapshot.py check` tests landmarks, headings and paged archives, and `take` follows the links to page 2.

## 0.6.0

Lessons from the first full rebuild made with the skill.

- Keeping the old design: new `measure-page.js` compares fonts, sizes, colours and pictures; the check section by section comes before the owner sees the prototype.
- Extraction also lists background and gallery pictures, and warns about duplicate field IDs, failed form actions and unknown recipients. Entries are only counted.
- Speed: a separate budget for external scripts, and measuring with them.
- Launch conditions: captcha keys and type, a real test of every form, mail, tracking.
- Forms: reCAPTCHA v2 and v3, and rules for sensitive information.
- Fixed: the browser refused to save links such as `/booking/` in the panel and page fields.

## 0.5.0

- PHP engine for the settings panel and page fields, with an installer that sets the theme's prefix: safe saving, REST, revisions, import and export.
- Scripts: Elementor text extraction, before/after comparison of URLs, SEO and texts, and a check for inline code and hard-coded text.
- New `tools.md` guide, including work over SSH with WP-CLI.
- Fixed the colour of error notices and the field layout in the edit screen.

## 0.4.0

- Settings panel is now a kit: `kit.html` shows every component, and any section, field or colour can be left out.
- Colour picker with ready colours and back to default; fields that depend on a switch.
- New rules: no inline CSS or JS, and base, component and page code kept apart (`code-structure.md`).

## 0.3.0

- Asks for the developer's name and website first.
- HTML prototype of the key templates before any theme code; keep or change the old design.
- Every visible text is editable: meta fields for pages, theme settings for templates.
- Standard theme settings panel, the same in every theme (LTR and RTL, light and dark).

## 0.2.0

- Renamed to `wordpress-custom-theme`.
- Two modes: new site, or rebuild of an existing WordPress site.
- New guides for new sites, classic themes and other page builders.

## 0.1.0

- First version: workflow, grill-me questions, audit, architecture, current WordPress methods (7.2), custom forms and security, SEO, performance and LiteSpeed, testing, launch and rollback, Git releases, experimental WooCommerce and multilingual guides.
