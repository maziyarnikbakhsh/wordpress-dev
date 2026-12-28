# Code structure: no inline code, shared and page code apart

Applies to the HTML prototype, the theme and the settings panel.

## No inline CSS or JS

- No `style="..."`, `<style>`, `onclick="..."` or `<script>` with code in templates, template parts or field output. CSS and JS live in files and load through `wp_enqueue_style()` and `wp_enqueue_script()`.
- Why: files are cached, minified and reviewed; inline code is repeated on every page, is hard to override, and blocks a strict Content Security Policy.
- Pass data to JS with `data-*` attributes, not printed scripts. State changes in JS toggle a class or attribute, not styles.

Allowed exceptions, kept small and in one place:

| Need | How |
|---|---|
| colours chosen in theme settings | one `:root { --... }` block through `wp_add_inline_style()`, values sanitised |
| translated strings or config for a script | `wp_add_inline_script()` with `wp_json_encode()`, or script translations |
| a per-item value known only at run time (progress, focal point) | a single CSS custom property, after considering a class first |
| output of WordPress, the SEO plugin or LiteSpeed critical CSS | leave it; the theme does not add to it |

Anything else needs a comment with the reason.

## Three levels

| Level | Holds | Loads |
|---|---|---|
| **Base** | tokens, reset, typography, buttons, header, menu, footer | every page |
| **Component** | used by two or more templates: cards, FAQ, form, breadcrumbs, pagination, product card | templates that use it |
| **Page** | used by one template: home hero, contact map, checkout | that template only |

Code used once stays at page level; move it up when a second template needs it. Never copy it.

```text
assets/css/base.css              assets/js/base.js
assets/css/components/card.css   assets/js/components/filter.js
assets/css/pages/home.css        assets/js/pages/product.js
assets/css/admin/                assets/js/admin/
template-parts/                  shared PHP parts (card, cta, faq, page-hero)
page-templates/, single.php...   page-specific PHP only
inc/assets.php                   the one map of what loads where
```

- `inc/assets.php` holds one map: template => component and page files, with dependencies and versions. Templates do not enqueue on their own; a stylesheet requested after `<head>` arrives late and the page flashes.
- A section that is empty or switched off does not load its component file, where that can be known before `<head>`.
- WooCommerce files load only on shop screens; blog files only on blog screens. For blocks use `wp_enqueue_block_style()` or `block.json`.
- PHP works the same way: a part used twice becomes a template part or function that receives its data through `$args`; queries and logic stay in `inc/`, templates only print.
- Colours, spacing and type sizes come from custom properties in base, not repeated values.
- Balance: aim for base plus at most about three small CSS files per page. Merge components that always appear together; do not make a file for five lines.

## Checks

1. Run `scripts/check_theme.py`; every hit is an exception from the table above.
2. Open each template and list its CSS and JS: nothing from another page type is loaded, and base is identical everywhere.
3. Use the browser's coverage tool on the home page and one inner page; a file that is mostly unused belongs at another level.
4. Search for repeated rules and markup between page files; move real duplicates up.
