---
name: wordpress-mcp-theme-architect
description: >-
  Builds secure, Elementor-free WordPress Block Themes (FSE) and Hybrid Themes
  driven by MCP-ready REST metafields (Block Bindings, dynamic patterns, and
  metaboxes), compliant with latest WordPress standards, theme.json v3, Rank
  Math & Yoast SEO, WPML multilingual (wpml-config.xml), and WooCommerce.
  Use when scaffolding, developing, or extending a custom WordPress theme.
---

# WordPress MCP-Ready Theme Architect

Build production-grade, **Elementor-free** WordPress themes (Block Themes / FSE with `theme.json` v3, or Hybrid PHP + `theme.json` themes) where **pages are built with structured metafields** and **every field is MCP-ready** via the WordPress REST API from day one. Incorporates official `wp-block-themes` and `wordpress-block-theming` best practices alongside strict security, SEO (Rank Math & Yoast), WPML, and WooCommerce standards.

---

## 1. Core Principles

1. **Zero Page Builders (No Elementor):** Use native WordPress Block Themes (`theme.json` v3, `templates/*.html`, `parts/*.html`, `patterns/*.php`, `styles/*.json`) or Hybrid PHP templates.
2. **Latest WordPress & PHP Standards:** Target WordPress 6.7+ / 6.8+ (and 7.0+ ready) and PHP 8.1+. Follow WordPress Coding Standards (WPCS).
3. **Metafield-Driven Pages (MCP-Ready):**
   - **One key per field** (no leading `_`, prefixed with theme slug) stored as post/term/user meta or `register_setting`.
   - **Registered for REST (`show_in_rest`):** Registered on `init` (priority `20`) with `type` (full JSON schema for `array`/`object` and `enum` for `select`), `sanitize_callback` (wrapped in a closure), `auth_callback`, and `description` for AI/MCP agents.
   - **Single Source of Truth:** `inc/fields-config.php` drives REST registration, admin UI, diff-safe saving, Block Bindings/template helpers, `wpml-config.xml`, and `docs/fields.md`.
4. **How Metafields Render in Block-Built Pages:**
   - **Scalar fields (`text`, `url`, `image`):** Use **Block Bindings API** (`core/post-meta` + custom `mytheme/image` binding source) inside `templates/*.html` and `patterns/*.php` so Gutenberg and the frontend stay in sync and editable (WP 6.7+).
   - **Repeaters (`array`), `select` layout toggles, and conditional sections:** Use dynamic blocks (`render.php`), PHP-rendered patterns, or Hybrid PHP templates calling `mytheme_field()` with strict escaping.
5. **Strict Security:**
   - Every PHP file begins with `defined( 'ABSPATH' ) || exit;`.
   - Sanitize all inputs (`wp_unslash()` + type-specific sanitizer); escape all outputs late (`esc_html`, `esc_attr`, `esc_url`, `esc_textarea`, `wp_kses_post`). Never raw-echo meta.
   - Verify nonces (`wp_verify_nonce`) and capabilities (`current_user_can`) on every save and `auth_callback`.
   - Never use `extract()`, unparameterized SQL (`$wpdb->prepare()` required), or external CDN scripts/styles.
6. **One Admin UI Per Key:** A field lives in **one** place only: Block-Editor Sidebar (`sidebar => true`), Classic Metabox (`sidebar => false`), OR Block Bindings—never duplicated. Keep core "Custom Fields" panel off.
7. **SEO Hand-Off:** Never output `<title>`, meta descriptions, Open Graph, or duplicate Schema. Rank Math or Yoast SEO owns SEO metadata.
8. **Multilingual & RTL Ready:** Full text-domain coverage, `wpml-config.xml` for fields/CPTs/taxonomies/settings, `wpml_object_id` resolution, and RTL support.
9. **WooCommerce Compliant:** Native WooCommerce supports, hooks, Cart/Checkout Blocks compatibility, and REST-exposed product meta.
10. **Media Library (`wp-content/uploads/`) Only for Content Images:** Never bundle content/page/hero/product images inside the theme directory (`assets/images/`). All content images MUST live in WordPress Media Library (`wp-content/uploads/`)—uploaded via wp-admin or `POST /wp/v2/media`—and stored in metafields as integer **Attachment IDs**, rendered via `wp_get_attachment_image()` or the `mytheme/image` Block Binding so WordPress serves responsive `srcset`/`sizes` from `uploads/`. Only theme UI icons/SVGs and `screenshot.png` belong in the theme folder.

---

## 2. Grill-Me Design-Tree Discovery (Before Writing Code)

Before creating any file, interview the user relentlessly using the **Grill-Me** design-tree method in **rounds**. Never guess or silently assume an open branch:

- Work the design tree in rounds: ask the entire **current frontier** (all questions whose prerequisites are already settled) in one message, wait for answers, then recompute the frontier for the next round.
- Format every question with multiple choices and a clear recommended default so `"yes"` accepts your recommendation:
  ```text
  ❓ **Q1** - **<Decision Title>**: <Question & multiple-choice options>

  ➡️ <Recommended answer>

  ---
  ```
- **Decision Tree Branches to Cover:**
  1. **Theme Identity, Primary Language & Architecture (Ask in Round 1):** Primary language of the site (e.g., Persian/RTL vs English/LTR, plus whether WPML multilingual is needed), theme name, text-domain/slug, prefix (2–10 lowercase chars), and Block Theme (FSE + `theme.json` v3 + Block Bindings) vs Hybrid (PHP + `theme.json`).
  2. **Templates, CPTs & Metafields:** Required pages/templates (front-page, landing, services, about, contact, archive, etc.), CPTs/taxonomies, and each section's metafields + defaults.
  3. **Theme Options & Settings (`inc/settings.php`):** Which site-wide options belong in **Theme Options** (`register_setting` + `show_in_rest => true` + Admin Options Page under Appearance), e.g., header/footer variants, contact info, social links, announcement bar, WooCommerce display toggles, and typography/color presets in `theme.json`.
  4. **Custom In-House Plugins (`inc/integrations.php`):**
     - **Smart Search (`smart-search` / `SSR_Plugin`):** Choose between `[ssr_search]` (inline bar) vs `[ssr_search_modal]` (modal trigger) in the header, WooCommerce product search integration, and `SSR_Integrations` adapter compatibility.
     - **Smart Login FA (`smart-login-fa` / `SML_Loader`):** Choose between `[smart_login_button]` in the header and `[smart_login_form]` on a dedicated login/register page template, WooCommerce My Account integration, and LiteSpeed Cache-safe state.
  5. **Ecosystem & Localization:** SEO plugin (recommend **Rank Math SEO** by default, with Yoast SEO as an alternative), WPML secondary languages, WooCommerce pages/blocks, and Export/Import defaults.

Once the frontier is empty, present:
1. The full **Field Config & Options Table** (`key`, `label`, `type`, `section`, `post_types`, `ui` [bindings/sidebar/metabox/options], `default`, `help`, `wpml_action`)
2. The **Project Phase Plan** below (tailored to the approved scope)

Wait for explicit approval before writing any code. Execute **one phase at a time** using `git`: after each phase, run `php -l` on PHP files and `node --check` on JS files, show a short summary/diff, commit, and wait for user approval before starting the next phase.

### Project Phase Plan (Default 8 Phases)
- **Phase 1 — Scaffold & Design System:** `style.css`, `theme.json` (v3, self-hosted fonts, palette, typography, layout), `functions.php`, `inc/setup.php` (supports, textdomain, `register_nav_menus` for `primary`/`topbar`/`mobile`/`footer`, CPTs, taxonomies, `mytheme/image` Block Binding), `inc/assets.php` (conditional per-page asset loader), `parts/header.html`, `parts/footer.html`, `rtl.css`.
- **Phase 2 — MCP-Ready Field Engine & Theme Options:** `inc/fields-config.php`, `inc/fields.php` (REST registration, closure sanitizers, `auth_callback`, diff-safe metabox, `mytheme_field()`), `inc/settings.php` (Theme Options + `register_setting`), and optional `assets/js/fields-sidebar.js`.
- **Phase 3 — Templates, Patterns & Metafield-Built Pages:** `templates/*.html` (or Hybrid PHP templates) and `patterns/*.php` using Block Bindings (`core/post-meta`, `mytheme/image`) and escaped dynamic sections for repeaters/conditionals, referencing `uploads/` Attachment IDs.
- **Phase 4 — SEO, WPML & Custom Plugins Integration:** `inc/seo.php` (Rank Math default / Yoast breadcrumbs & clean hand-off), `wpml-config.xml` (fields, CPTs, taxonomies, admin-texts), `inc/integrations.php` (Custom Search & Custom Login plugins with guards & fallbacks).
- **Phase 5 — WooCommerce Support:** `inc/woocommerce.php` (gallery supports, hooks, AJAX cart fragments, product REST metafields), WooCommerce templates (`archive-product.html`, `single-product.html`, Cart/Checkout Blocks compatibility), and conditional WC asset isolation.
- **Phase 6 — Speed, LiteSpeed & Export/Import:** LiteSpeed Cache auto-purge hooks on REST/meta updates, `data-no-lazy="1"` / `fetchpriority="high"` on LCP hero, and `inc/import-export.php` (portable JSON Export/Import with automatic `uploads/` media remapping).
- **Phase 7 — Tooling, CI & Documentation:** `phpcs.xml.dist`, `phpstan.neon`, `.github/workflows/ci.yml`, `docs/blueprint.json`, and `docs/fields.md` (with `curl` verification commands).
- **Phase 8 — Full Verification & Sign-Off:** Run `php -l`, `phpcs`, `phpstan`, `node --check`, WordPress Playground (`@wp-playground/cli`), all 5 Security Tests, Theme Check, WooCommerce flow & asset isolation, and Responsive tests (Mobile `375×812`, Tablet `768×1024`, Desktop `1280×800`/`1440×900`, LTR & RTL).

---

## 3. Theme Directory Structure (Block Theme / FSE)

```text
mytheme/
  style.css                 Theme header (Text Domain, Tags: block-patterns, full-site-editing, rtl-language-support) + minimal CSS (footer margin reset, equal-cards)
  theme.json                Schema v3 central design system (settings, palette, typography, spacing, styles)
  functions.php             Requires inc/*.php cleanly
  wpml-config.xml           WPML translation rules for metafields, CPTs, taxonomies, admin-texts
  rtl.css                   RTL overrides (if not using pure logical CSS)
  templates/                HTML block templates (NO subdirectories)
    index.html
    front-page.html
    page.html
    single.html
    archive.html
    search.html
    404.html
    archive-product.html    WooCommerce shop/archive (when WC enabled)
    single-product.html     WooCommerce single product (when WC enabled)
  parts/                    Reusable template parts (MUST NOT be nested in subdirectories)
    header.html
    footer.html
  patterns/                 PHP block patterns (with Title, Slug, Categories header)
    hero-bound.php          Pattern using Block Bindings to page metafields
    cta.php
  styles/                   Optional style variations (*.json)
  inc/
    setup.php               Theme supports, textdomain, CPTs, taxonomies, block bindings
    assets.php              Local fonts/CSS/JS enqueuing with proper versioning
    fields-config.php       Single source of truth for all content fields
    fields.php              REST registration, metabox, diff-safe save, mytheme_field()
    settings.php            Site-wide settings (register_setting + Settings API page)
    seo.php                 Rank Math & Yoast breadcrumb/compatibility helpers
    woocommerce.php         Conditional WooCommerce supports, hooks, fragments, product meta
    integrations.php        Safe hooks/wrappers for custom Search & Login plugins (guarded with function_exists/shortcode_exists)
    import-export.php       Portable JSON export/import for pages, metafields, settings & uploads/ media remapping
  phpcs.xml.dist            WPCS + WordPress.Security ruleset (prefix & text-domain enforced)
  phpstan.neon              Static analysis with szepeviktor/phpstan-wordpress
  .github/workflows/ci.yml  CI: php -l, phpcs, phpstan, node --check, Playground smoke test
  assets/
    fonts/                  Self-hosted WOFF2 fonts (declared in theme.json fontFace)
    css/
    js/
      fields-sidebar.js     Gutenberg Document Settings sidebar for short metafields
  woocommerce/              Minimal PHP overrides only when hooks/blocks are insufficient
  languages/                .pot / translation files
  docs/
    blueprint.json          One-command WordPress Playground setup (theme + WC + SEO)
    fields.md               Complete key reference + REST/MCP verification commands
```

---

## 4. Block Theme & `theme.json` Best Practices

Incorporating `wp-block-themes` and `wordpress-block-theming` standards:

1. **`theme.json` (Schema v3):**
   - Set `"$schema": "https://schemas.wp.org/trunk/theme.json"` and `"version": 3`.
   - Enable `"appearanceTools": true`, configure `"layout": { "contentSize": "800px", "wideSize": "1280px" }`.
   - Define custom `"color.palette"` with `"defaultPalette": false` and `"defaultGradients": false`.
   - Define grounded 6-step `"typography.fontSizes"` using `clamp()` (body `1rem`, h1 ≤ `2.5rem–3.5rem`, body `lineHeight` `1.5–1.65`, heading `lineHeight` `1.1–1.3`).
   - Understand the **Style Hierarchy**: `core defaults → theme.json → child theme → user customizations (DB)`. If `theme.json` or `styles/*.json` edits appear ignored, check for user customizations saved in the Site Editor database.
2. **Block Markup & Landing Page Composition:**
   - **Full-bleed wrapper, constrained content:** Every major page section uses `<!-- wp:group {"align":"full","style":{"spacing":{"margin":{"top":"0"}}},"layout":{"type":"constrained"}} -->` so sections span edge-to-edge while inner content respects `contentSize`.
   - Set `"align":"wide"` on `wp:columns` blocks.
   - Header `wp:site-title` MUST use `"level":0` (renders `<p>`, not `<h1>`) so the page keeps a single `<h1>` for SEO.
   - Include `.wp-site-blocks > footer { margin-block-start: 0; }` in `style.css`.
   - **Prohibited in templates/patterns:** No `<inner-blocks>` tags (expand full markup), no decorative HTML comments (`<!-- Hero Section -->` — only `<!-- wp:... -->` block comments), no emojis, and no unverified external/stock image URLs.
3. **Template Parts Rule:** Files in `parts/` must live directly in `parts/` (never in nested subdirectories).
4. **WordPress Admin Navigation Menus (`Appearance → Menus`):**
   - Register four standard menu locations in `inc/setup.php` (`after_setup_theme`) via `register_nav_menus()`:
     - `primary` — Primary Header Menu
     - `topbar` — Topbar Menu (`depth => 1`)
     - `mobile` — Mobile Drawer Menu (falls back to `primary` if unassigned)
     - `footer` — Footer Menu (`depth => 1`)
   - Render them cleanly via a dynamic block or PHP pattern using `wp_nav_menu()` with `has_nav_menu()`, `container => 'nav'`, escaped `container_aria_label`, and `fallback_cb => false` (keeps `Appearance → Menus` and **WPML Menu Sync** working natively even in Block Themes).
   - Mobile menu drawer must support `aria-expanded`, `aria-controls`, `Esc` key close, and ≥ `44×44px` touch targets.

---

## 5. MCP-Ready Field Engine & Block Bindings

### A. Registration & Diff-Safe Engine (`inc/fields-config.php`, `inc/fields.php`)
- **Allowed types:** `text`, `textarea`, `rich`, `url`, `email`, `int`, `bool`, `image` (attachment ID), `select`, `array` (repeater with full JSON schema + `additionalProperties => false`).
- **No Default Placeholder Text:** Content fields MUST NOT have default placeholder text (`default => ''` for strings/urls/emails, `0` for `int`/`image`, `array()` for repeaters). Editors/AI must explicitly fill content.
- **Required Fields (`required => true`):** Show a `*` indicator and HTML5 `required` attribute in the metabox **only when the parent section is enabled** (so hidden sections never block saving), plus a non-blocking admin notice if an enabled section has empty required fields (keeping REST/MCP partial writes flexible).
- **Section Visibility Toggles (`mytheme_<section>_enabled`):** Every page section has a `bool` toggle (default `true`). In PHP templates/dynamic blocks, if `<section>_enabled` is `false` **OR all content fields in that section are empty**, skip rendering the section completely (**zero HTML output** — never use CSS `display: none` or `hidden`).
- **Empty Field Suppression:** If any individual field is empty, **do NOT render that field or its wrapper HTML tag** (e.g., no empty `<p></p>`, `<a class="button"></a>`, or `<img>`).
- **Client-Friendly Repeater Metabox (Zero JSON in Admin):** Never render raw JSON textareas in wp-admin. For variable-count `array` repeaters, render simple HTML inputs + media picker per row with **"Add Row" / "Remove"** buttons (managed by lightweight admin JS), while still registering the full `array` JSON schema in `show_in_rest` for MCP/REST. Use fixed numbered keys only for sections with a fixed item count.
- **Post type support:** Every post type with fields MUST have `'show_in_rest' => true` and `'custom-fields'` support.
- **Closure-wrapped sanitizers:** Always wrap `sanitize_callback` in a closure calling `mytheme_sanitize_field( $value, $field )` (never pass `esc_url_raw` directly).
- **Auth callbacks:** `edit_post` for post meta, `edit_term` for term meta, `edit_user` for user meta, `manage_options` for `register_setting`.
- **Diff-Safe Metabox Save:** Render `mytheme_orig[$key]` MD5 hashes. On `save_post`, compare with `hash_equals()` and only update fields the human changed—preserving REST/MCP writes made while the edit screen was open.

### B. Connecting Metafields to Block-Built Pages
1. **Block Bindings (`core/post-meta`) for Text, Headings & Buttons (WP 6.5+, editable 6.7+):**
   ```html
   <!-- wp:heading {"level":1,"metadata":{"bindings":{"content":{"source":"core/post-meta","args":{"key":"mytheme_hero_title"}}}}} -->
   <h1 class="wp-block-heading"></h1>
   <!-- /wp:heading -->

   <!-- wp:buttons -->
   <div class="wp-block-buttons"><!-- wp:button {"metadata":{"bindings":{"text":{"source":"core/post-meta","args":{"key":"mytheme_hero_button_label"}},"url":{"source":"core/post-meta","args":{"key":"mytheme_hero_button_url"}}}}} -->
   <div class="wp-block-button"><a class="wp-block-button__link wp-element-button"></a></div>
   <!-- /wp:button --></div>
   <!-- /wp:buttons -->
   ```
2. **Custom Image Binding Source (`mytheme/image`):**
   Since image metafields store integer attachment IDs (for clean REST/MCP uploads via `/wp/v2/media`), register `mytheme/image` in `inc/setup.php` using `register_block_bindings_source()` to resolve `url` and `alt` from the attachment ID.
3. **Dynamic Blocks / PHP Patterns for Conditional Rendering & Repeaters (Recommended for Metafield Pages):**
   Because static Block Bindings cannot strip empty wrapper HTML or hide an entire section server-side, register server-rendered blocks (`render.php`) or PHP patterns/templates that check `mytheme_field( '<section>_enabled' )` and skip empty fields/sections completely with full escaping (`esc_html`, `esc_attr`, `esc_url`, `wp_get_attachment_image`).
4. **Gutenberg Sidebar (`assets/js/fields-sidebar.js`):**
   For short fields marked `'sidebar' => true`, enqueue a no-build `PluginDocumentSettingPanel` script using `wp.coreData.useEntityProp( 'postType', postType, 'meta' )`.

---

## 6. SEO Integration (Rank Math & Yoast SEO)

1. Call `add_theme_support( 'title-tag' );` in `after_setup_theme`. Never output `<title>`, `<meta name="description">`, Open Graph, or duplicate Schema.
2. Keep one `<h1>` per page (from hero title binding/field or `wp:post-title {"level":1}`), proper `<h2>`–`<h6>` hierarchy, and media library `alt` attributes.
3. Provide `mytheme_breadcrumbs()` in `inc/seo.php` checking `function_exists( 'rank_math_the_breadcrumbs' )` and `function_exists( 'yoast_breadcrumb' )`.
4. Do not create custom SEO title/description meta fields; Rank Math and Yoast manage their own REST/MCP fields.

---

## 7. WPML Multilingual & RTL Standards

1. Call `load_theme_textdomain( 'mytheme', get_template_directory() . '/languages' );` on `after_setup_theme`.
2. Wrap all PHP/pattern strings in `esc_html__()`, `esc_html_e()`, `esc_attr__()`, `_n()`.
3. Maintain **`wpml-config.xml`** at theme root:
   - `<custom-fields>`: `action="translate"` for `text`, `textarea`, `rich`, `url`, `email`; `action="copy"` for `image`, `int`, `bool`, `select`.
   - `<custom-types>` and `<taxonomies>` with `translate="1"`.
   - `<admin-texts>` for `register_setting` options (`mytheme_phone`, `mytheme_footer_text`, etc.).
4. Resolve hardcoded post/page/attachment IDs via `apply_filters( 'wpml_object_id', $id, $type, true )`.
5. Support RTL using CSS logical properties (`margin-inline`, `padding-inline`, `text-align: start`) and `rtl.css`.

---

## 8. WooCommerce Standards & Support

Load `inc/woocommerce.php` only when `class_exists( 'WooCommerce' )`:
1. **Supports:** `woocommerce`, `wc-product-gallery-zoom`, `wc-product-gallery-lightbox`, `wc-product-gallery-slider`.
2. **Block Theme & Classic WooCommerce Pages:**
   - Support Shop/Product Archives (`archive-product.html`), Single Product (`single-product.html`), Product Categories/Tags, Cart, Checkout (compatible with **WooCommerce Cart & Checkout Blocks**), and My Account.
   - Prefer WooCommerce hooks and `woocommerce_add_to_cart_fragments` (properly escaped) over overriding core PHP templates in `woocommerce/`.
3. **MCP-Ready Product Meta:** Register custom product fields on `'product'` with `show_in_rest => true`, `'custom-fields'` support, `auth_callback`, and add them to `wpml-config.xml` (WooCommerce Multilingual compatible).

### Custom In-House Plugins (`inc/integrations.php`)
Integrate the user's **Smart Search** (`maziyarnikbakhsh/smart-search`) and **Smart Login FA** (`maziyarnikbakhsh/smart-login-fa`) plugins cleanly without hard-coupling:
- **Smart Search (`SSR_Plugin` / `SSR_Integrations`):**
  - Check `shortcode_exists( 'ssr_search' )` / `shortcode_exists( 'ssr_search_modal' )` (or `class_exists( 'SSR_Plugin' )`) before rendering; fall back to `get_search_form()` if deactivated.
  - Provide clean theme wrapper hooks/adapter support if registering with `SSR_Integrations`.
- **Smart Login FA (`SML_Loader`):**
  - Check `shortcode_exists( 'smart_login_button' )` for the header account/login slot and `shortcode_exists( 'smart_login_form' )` for dedicated auth page templates; fall back to `wp_login_url()` if deactivated.
- Expose dedicated header/template slots (`do_action( 'mytheme_header_search' )`, `do_action( 'mytheme_header_account' )`) and/or block pattern placeholders.
- Keep logged-in/login-modal state and live search AJAX-driven or ESI-safe so LiteSpeed Cache continues serving `hit` on public pages.

---

## 9. Performance, Accessibility, Extensibility & CI/CD

### Performance, LiteSpeed Compatibility & Core Web Vitals (LCP / CLS / INP)
- **Self-Hosted Fonts:** Store `.woff2` fonts in `assets/fonts/` and declare them in `theme.json` (`settings.typography.fontFamilies[].fontFace`). Avoid external Google Fonts CDNs.
- **Hero / LCP Image:** Render above-the-fold hero images with `loading="eager"`, `fetchpriority="high"`, and `data-no-lazy="1"` (so LiteSpeed Lazy Load never delays LCP); render below-the-fold images with `loading="lazy"` and explicit `width`/`height` or CSS `aspect-ratio` to prevent CLS.
- **No Inline CSS/JS Bloat:** Never hardcode `<style>` or `<script>` blocks inside templates, parts, or patterns. Keep all CSS and JS in external modular files under `assets/css/` and `assets/js/` (only use `wp_add_inline_script( ..., 'before' )` for minimal JSON config when strictly needed).
- **Strict Per-Page Conditional Enqueuing (`inc/assets.php`):**
  - Register assets first (`wp_register_style`, `wp_register_script`), then enqueue **only on the exact pages/templates/blocks that need them**:
    - WooCommerce CSS/JS ONLY on `is_woocommerce() || is_cart() || is_checkout() || is_account_page()` (never on Contact, About, or Blog pages).
    - Page-specific JS/CSS (e.g., contact page map/form, product gallery, sliders/accordions) ONLY when `is_page_template()`, `has_block()`, `is_singular()`, or `is_front_page()` matches.
    - Per-block CSS via `wp_enqueue_block_style()` so styles load only when that block exists on the page.
  - Use `array( 'strategy' => 'defer', 'in_footer' => true )` on non-critical scripts, and `filemtime()` or theme version (never `time()`/`rand()`).
- **LiteSpeed Cache Compatibility (100% Cache-Hit Friendly):**
  - Never call `session_start()` or set custom PHP cookies on public frontend requests (which bypasses LSCache).
  - Keep cached HTML identical for guests: load dynamic user/cart state via WooCommerce AJAX fragments (`woocommerce_add_to_cart_fragments`) or LiteSpeed ESI (`litespeed_esi_load-*`) when available.
  - Write clean, modular CSS/JS compatible with LiteSpeed **Minify, Combine, UCSS (Unique CSS), and Delay JS** (no `document.write()`, no hardcoded `<script>` tags).
  - **Auto-Purge on REST / MCP Meta Updates:** Hook `updated_post_meta` / `update_option` (for theme keys) to purge LiteSpeed Cache automatically when AI/MCP updates content:
    ```php
    if ( has_action( 'litespeed_purge_post' ) ) {
        do_action( 'litespeed_purge_post', $post_id );
    }
    ```

### Accessibility (WCAG 2.1 AA)
- Include a `.skip-link.screen-reader-text` targeting `#primary`, proper `<nav aria-label="...">` landmarks, keyboard-accessible menus, `@media (prefers-reduced-motion: reduce)` fallbacks, and ≥ 4.5:1 text contrast in `theme.json` palette.

### Extensibility & Child-Theme Readiness
- Always use `get_theme_file_uri()` and `get_theme_file_path()` (never `get_template_directory_*`) so child themes can override any asset or partial.
- Expose `apply_filters( 'mytheme_fields', $fields )` in `inc/fields-config.php` and `do_action()` hooks around major template sections.

### Theme & Page Data Export / Import (`inc/import-export.php`)
Enable seamless migration from local development to a fresh WordPress install (with plugins + theme):
- **Admin UI (`Appearance → Theme Import/Export`):** Protected by `current_user_can( 'manage_options' )` and `wp_verify_nonce()`.
- **Export (`mytheme-export.json`):** Exports theme `register_setting` options, `theme_mods`, pages/posts/CPTs (title, slug, status, `post_content`, template, and all registered metafields from `fields-config.php`), menus, and a media manifest (Attachment ID → source URL, filename, `alt_text`, title).
- **Import (Secure & Idempotent):**
  - Validates JSON structure and file extension/MIME type (`wp_check_filetype_and_ext()`).
  - Imports referenced media into `wp-content/uploads/` (only allowed image MIME types) and builds an `old_id => new_id` attachment map.
  - Upserts pages/CPTs by slug (avoiding duplicates on re-import), remaps all `image` metafields (including inside `array` repeaters) to the new `uploads/` Attachment IDs, and sanitizes every value through `mytheme_sanitize_field()`.
  - Also compatible with native WordPress WXR (`Tools → Export` / `WP-CLI`) since field keys have no leading `_`.

### AI / MCP Media & Code Quality Tooling
- **Media Uploads (`uploads/` Only) & `alt_text`:** When an AI/MCP workflow needs images for pages or products, upload them to the WordPress Media Library (`POST /wp/v2/media` → `wp-content/uploads/`) with `alt_text` set, then store the returned Attachment ID in the `image` metafield. Never hardcode theme-folder image paths for content.
- **Tooling & CI:** Include `phpcs.xml.dist` (`WordPress-Extra`, `WordPress.Security`), `phpstan.neon` (`phpstan-wordpress`), and `.github/workflows/ci.yml` running `php -l`, `phpcs`, `phpstan`, `node --check`, and a Playground smoke test.

---

## 10. WordPress Playground Testing

Test the theme locally in an isolated WordPress instance before touching any staging/live server using **WordPress Playground**:

1. **Quick Local Server (mount current theme):**
   ```bash
   npx @wp-playground/cli server --auto-mount=.
   ```
   Or mount explicitly to `wp-content/themes/mytheme` with a `blueprint.json` (in `docs/blueprint.json` or temp) that:
   - Enables `WP_DEBUG` and `WP_DEBUG_LOG`
   - Activates `mytheme`
   - Optionally installs `woocommerce` and `seo-by-rank-math` (or `wordpress-seo`) to verify integration
2. **What to Verify in Playground:**
   - Theme activates cleanly with **zero** PHP fatal errors, warnings, or deprecation notices.
   - `theme.json` styles, `templates/*.html`, `parts/*.html`, and `patterns/*.php` render properly in both Site Editor and frontend.
   - Metafields appear in `OPTIONS /wp-json/wp/v2/pages` (and CPTs/`product`) and writing via REST updates the live page via Block Bindings or dynamic templates.
   - WooCommerce Shop, Single Product, Cart, Checkout, and My Account pages render cleanly without JS/CSS errors.

---

## 11. Security Rules & Security Tests

### Mandatory Security Controls
- **Direct Access:** Every PHP file starts with `defined( 'ABSPATH' ) || exit;`.
- **Input Sanitization:** Unslash with `wp_unslash()` and sanitize per type (`sanitize_text_field`, `sanitize_textarea_field`, `wp_kses_post`, `esc_url_raw`, `sanitize_email`, `absint`, `rest_sanitize_boolean`).
- **Late Output Escaping:** Escape at the exact point of output (`esc_html`, `esc_attr`, `esc_url`, `esc_textarea`, `wp_kses_post`, `wp_json_encode`). Never raw-echo `mytheme_field()` or `get_post_meta()`.
- **CSRF & Capabilities:** Verify `wp_verify_nonce()` on every form/metabox save, `check_ajax_referer()` on AJAX, and `current_user_can()` on every save and REST `auth_callback`.
- **Database & Filesystem:** Use `$wpdb->prepare()` for any custom SQL; never use `extract()`, `eval()`, `unserialize()` on untrusted input, dynamic `include`/`require` from user input, or external CDN JS/CSS.

### Security Tests (Run Before Sign-Off)
1. **Static & Lint Checks:**
   - `php -l` on every `.php` file (0 syntax errors) and `node --check` on every `.js` file.
   - Scan codebase for unsafe patterns: raw `echo` of `mytheme_field(` / `get_post_meta(`, unescaped `$_GET`/`$_POST`/`$_REQUEST`, `eval(`, `extract(`, `unserialize(`, and un-prepared `$wpdb->` queries.
   - Run PHPCS with `WordPress` / `WordPress.Security` sniffs if installed.
2. **Broken Access Control (REST 401/403 Test):**
   - Attempt `POST /wp-json/wp/v2/pages/<id>` (meta update) and `POST /wp/v2/settings` using a `subscriber` or unauthenticated request — **must return `401` or `403`**.
3. **XSS & URL Injection Test:**
   - Write `<script>alert(1)</script>`, `" onmouseover="alert(1)`, and `javascript:alert(1)` into `text`, `textarea`, `url`, and `rich` fields via REST/metabox.
   - Verify `javascript:` URLs are stripped by `esc_url_raw()`/`esc_url()`, `<script>` tags are escaped in `text`/`textarea`, and `rich` strips `<script>`/`on*` handlers via `wp_kses_post()`.
4. **CSRF Nonce Tampering Test:**
   - Submit the post edit form with a missing or invalid `mytheme_fields_nonce` — verify no meta values are modified.
5. **Diff-Safe Concurrency Test:**
   - Open the edit screen, update a field via REST, then click Update in wp-admin without modifying that field — verify the REST value is preserved.

---

## 12. WordPress, WooCommerce & Responsive Web Standards Tests

### A. Official WordPress Standards Tests
- **Theme Check & WPCS:** Verify `style.css` headers, `text-domain` consistency, no deprecated WordPress functions, `wp_body_open()`, `language_attributes()`, `add_theme_support` declarations, and clean `phpcs` (`WordPress-Core`, `WordPress-Extra`, `WordPress.Security`) + `phpstan`.
- **Theme Check Plugin:** Run the official **Theme Check** plugin in WordPress Playground or staging with zero errors/required warnings.

### B. Official WooCommerce Standards Tests
- **Template Status:** In **WooCommerce → Status → Templates**, confirm zero outdated overrides (prefer hooks over copying files into `woocommerce/`).
- **Asset Isolation Check:** Confirm WooCommerce CSS/JS handles are **not** loaded on non-WooCommerce pages (e.g., Contact Us, About, Blog).
- **Full E-Commerce Flow:** Test Shop archive, Category filters, Single Product gallery (zoom/lightbox/slider), variable product selection, Add to Cart + AJAX mini-cart fragments, Cart, Checkout (classic & Blocks), My Account, and Order Received.

### C. Responsive Web Design Tests (Mobile, Tablet, Desktop & RTL)
Test all key pages (Home, Landing, Blog, Contact, Shop, Single Product, Cart, Checkout) in Playground/browser across three viewport tiers (in both LTR and RTL if multilingual):
- **Mobile (`375×812` & `360×800`):**
  - Zero horizontal overflow (`document.documentElement.scrollWidth <= window.innerWidth`).
  - Tap/touch targets ≥ `44×44px`, base body font ≥ `16px`, mobile navigation menu opens/closes smoothly with touch and keyboard (`Esc` / `Tab`).
- **Tablet (`768×1024` & `1024×768`):**
  - Multi-column grids (`wp:columns`, WooCommerce product grids) wrap cleanly without cramped cards or clipped text.
- **Desktop (`1280×800` & `1440×900`):**
  - `contentSize` (`800px`) and `wideSize` (`1280px`) / `alignfull` bands align cleanly with balanced visual rhythm.
- **Web Standards & Core Web Vitals:** Valid semantic HTML5 landmarks, single `<h1>` per page, `srcset`/`sizes` on `uploads/` images, ≥ `4.5:1` contrast, zero console/network errors, and Lighthouse checks (Performance, Accessibility, Best Practices, SEO).

---

## 13. Final Verification Checklist

- [ ] `php -l`, `phpcs` (`WordPress-Extra` + `WordPress.Security`), `phpstan`, and `node --check` pass with 0 errors.
- [ ] `WP_DEBUG` and `WP_DEBUG_LOG` produce zero notices/warnings/deprecations in WordPress Playground (`docs/blueprint.json`).
- [ ] All 5 Security Tests above pass (static scan, 401/403 auth, XSS/URL injection, CSRF nonce, diff-safe save).
- [ ] Performance, LiteSpeed & A11y: self-hosted fonts in `theme.json`, no inline `<style>`/`<script>` bloat, strict per-page conditional CSS/JS (`inc/assets.php`), `fetchpriority="high"` + `data-no-lazy="1"` on LCP hero, no `session_start()`, LSCache auto-purge on REST meta updates, ≥ 4.5:1 contrast, `skip-link`, `prefers-reduced-motion`.
- [ ] `theme.json` validates against schema v3; `parts/` has no subdirectories; Site Editor reflects styles; `primary`, `topbar`, `mobile`, and `footer` menus are managed from `Appearance → Menus`.
- [ ] REST `OPTIONS /wp/v2/pages` (and CPTs/`product`) exposes all fields with types and descriptions, and `POST` updates render on the live page.
- [ ] Metabox UX & Conditional Output: zero JSON in admin UI (simple Add/Remove repeater rows), no default placeholder text on content fields, conditional `required` on enabled sections, empty fields render zero wrapper HTML, and disabled sections output zero HTML (no CSS `display: none`).
- [ ] `wpml-config.xml` covers all custom fields, CPTs, taxonomies, and site-wide options.
- [ ] Rank Math / Yoast owns `<title>` and meta tags without duplication.
- [ ] WooCommerce Shop, Product, Cart, Checkout, and My Account pages render cleanly, with zero outdated template overrides and WooCommerce assets excluded from non-WC pages.
- [ ] Official WordPress Theme Check passes, and responsive tests across **Mobile (`375×812`)**, **Tablet (`768×1024`)**, and **Desktop (`1280×800` / `1440×900`)** pass with zero horizontal overflow and ≥ `44×44px` touch targets.
- [ ] Theme Export/Import (`inc/import-export.php`) exports pages, metafields, settings, and remaps `uploads/` media IDs cleanly on a fresh WordPress install.
- [ ] `docs/fields.md` documents every key, type, REST schema, and `curl` verification commands.

