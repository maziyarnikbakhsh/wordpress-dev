# Mode 2: old classic themes and other builders

Read with audit.md. Elementor specifics are there; this covers everything else. An old theme often does the work of several plugins, and it all stops when the theme changes.

## Find what the old theme does

| Item | Where to look | Keep it by |
|---|---|---|
| Post types, taxonomies | `register_post_type`, `register_taxonomy` in theme or its plugin | registering the **same slugs** in the companion plugin |
| Custom fields | post meta, ACF or theme metaboxes | reading the same keys, or a tested migration |
| Shortcodes | `add_shortcode`; search all content | companion plugin, or replace in content with approval |
| Customizer and theme options | `theme_mods_{slug}`, theme option rows | copying into the new options |
| Widgets and sidebars | `sidebars_widgets`, `widget_*` | recreating only those in use |
| Menus and locations | theme mods | reassigning after activation |
| Page templates | `_wp_page_template` | mapping each to a new template |
| Snippets in `functions.php`, child theme, header and footer boxes | theme files and options | companion plugin, after reading each; tracking and verification codes matter |
| Image sizes | `add_image_size` | registering what content relies on |
| Schema, meta tags, breadcrumbs printed by the theme | page source | moving to the SEO plugin |

## Other builders

| Builder | Content lives in | Trap |
|---|---|---|
| WPBakery | shortcodes in `post_content` | raw `[vc_...]` text appears once removed |
| Divi | shortcodes or blocks in `post_content`, depending on version | same, plus theme builder layouts |
| Beaver Builder | post meta, with a plain copy in `post_content` | layout settings only in meta |
| Block-based page plugins | blocks in `post_content` | blocks break when the plugin goes |

Check the real storage on the site being converted; versions differ. Extract text from the **rendered page** as a second source for text coverage.

## Cautions

- Never edit the old theme or its database rows in place.
- Outdated or nulled themes may contain injected code: do not copy code across without reading it, and report anything suspicious.
- Rollback means reactivating the old theme and restoring templates, menus, widgets and settings.
