# Theme architecture

Contents: choice, fixed rules, field engine, block themes, import and export.

## Choice

Default to a **hybrid theme** (PHP templates plus `theme.json`). Choose a block theme only when the owner will really change layouts in the Site Editor. Target the host's versions, at least WordPress 6.7 and PHP 8.1.

## Fixed rules

- No page builder. Prefix of four letters or more. Theme folder equals the text domain.
- Content that must outlive the theme (messages, portfolio) goes in a small companion plugin, or it vanishes from wp-admin on a theme change.
- Content images live only in the Media Library, stored as attachment IDs. The theme folder holds icons, `screenshot.png` and, if wanted, the first logo. Logo stays replaceable and removable; ask for light and dark versions.
- Every PHP file starts with `defined( 'ABSPATH' ) || exit;`. Unslash and sanitise input, escape at output, check nonce and capability on every save.
- Secrets never appear in REST, the repository, exports or logs.
- Accessibility: touch targets of 44px including footer links, 4.5:1 contrast, visible focus, keyboard use, reduced motion.
- Do not print `<title>`, meta descriptions, robots, canonical, rel prev/next, Open Graph or JSON-LD. The SEO plugin owns them: add `add_theme_support( 'title-tag' )` and call `wp_head()`, and change its output only through its filters. With Rank Math, breadcrumbs are `rank_math_the_breadcrumbs()`. See seo.md.
- Menu locations with `register_nav_menus()`: `primary`, `topbar`, `mobile` (falls back to `primary`) and `footer`, only those the design uses. Print them with `wp_nav_menu()`, `fallback_cb => false`. The mobile menu sets `aria-expanded` and `aria-controls` and closes with Esc.
- Use `get_theme_file_path()` and `get_theme_file_uri()` so a child theme can override.
- Never reuse WordPress globals as variable names in templates or tests (`$page`, `$more`, `$id`, `$link`, `$title`, `$tag`, `$error`).

## HTML5 markup

- `<!doctype html>`, `language_attributes()` on `<html>`, so `lang` and `dir` are right.
- One `<header>` for the site, one `<main id="content">` per page, one `<footer>`. Menus, breadcrumbs and pagination sit in `<nav>` with an `aria-label`. A skip link to `#content` is the first focusable element.
- A post or product, in full or as a card, is an `<article>`. A `<section>` has its own heading; a box without one is a `<div>`. Side columns are `<aside>`.
- One `<h1>`, then no skipped levels. Pick a heading for its place in the outline, not for its font size; footer and widget titles follow the same rule.
- `<button>` for actions, `<a href>` for addresses, `<ul>` or `<ol>` for lists, `<time datetime>` for dates, `<figure>` with `<figcaption>` for captioned images, a `<label>` for every form field.
- A switched-off or empty section prints no landmark or wrapper either.

`site_snapshot.py check` tests the landmarks, headings and paged archives on the rendered pages (tools.md).

## Field engine

- `inc/engine/config-settings.php` and `config-pages.php` are the only places a field is defined (tools.md). REST registration, metabox, saving, translation rules and docs are generated from it.
- One key per field, no leading underscore, one editing place.
- Types: `text`, `textarea`, `rich`, `url`, `email`, `int`, `bool`, `image`, `select`, `color`, `array`. Each has one component in the settings kit (theme-settings.md).
- Register on `init` priority 20 with type, description, `sanitize_callback` and `auth_callback` (`edit_post` for post meta, `manage_options` for settings), and `show_in_rest` with a full schema. Arrays use `additionalProperties: false`.
- Wrap sanitizers in a closure; passing `esc_url_raw` directly receives the wrong second argument.
- Save only what the person changed: keep a hash of each original value in the form and skip unchanged fields, so a REST or MCP write made meanwhile survives.
- Admins never see JSON: repeaters have add, remove and reorder buttons.
- An empty field prints no HTML. A switched-off or empty section is not rendered, never hidden with CSS.
- No visible text is hard-coded; see theme-settings.md for where each text is edited.
- No placeholder or marketing text as a default; it ends up live one day. Working labels such as "Search" have a translated default.
- Required fields apply only while their section is on; for REST, warn instead of failing.

## Block themes

- `theme.json` version 3; define palette, type scale with `clamp()`, layout widths and local fonts.
- `parts/` and `templates/` have no subfolders. Saved Site Editor changes override the files; check for them when an edit seems ignored.
- Simple fields use Block Bindings (`core/post-meta`; a custom source to turn an image ID into URL and alt).
- Repeaters and conditional sections need server-rendered blocks or patterns, because a binding cannot remove an empty wrapper.
- One `<h1>` per page: give the header site title `level: 0`.
- Keep classic menus (`wp_nav_menu`) if translation menu sync is needed.

## Content import and export

- A JSON file referring to images by uploads path and pages by slug (by language and translation group when multilingual). Never download during import.
- Running it twice changes nothing.
- Two modes: **content only** (fields, options, drafts; invisible to visitors) and **structure** (templates, front page, menus, featured images).
- Admin only, nonce checked, JSON type and size checked, every value sanitised through the field engine.
