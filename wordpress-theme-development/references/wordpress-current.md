# Current WordPress methods

Checked against the official field guides on 2026-12-22 (latest release then: 7.2). WordPress moves fast, so at the start of every project:

1. Check the latest version (`https://api.wordpress.org/core/version-check/1.7/`) and the version on the target host.
2. If it is newer than 7.2, read its field guide on make.wordpress.org/core before writing code.
3. Use a feature only if the host's version has it, or provide a fallback. Record the chosen minimum in `style.css`.

## Themes

| Since | Method | Use it for |
|---|---|---|
| 6.5 to 6.7 | Block Bindings; editable custom sources from 6.7 | custom fields inside blocks |
| 7.0 | Font Library management screen | fonts an owner manages; theme fonts still belong in `theme.json` |
| 7.0 | Navigation overlays built from blocks, per-device block visibility, Breadcrumbs, Icons and Heading blocks, block-level custom CSS, PHP-only block registration | block themes: check core before writing a custom block or script |
| 7.1 | `@mobile` and `@tablet` styles and custom viewports in `theme.json` | responsive styles without hand-written media queries (core defaults 480px and 782px) |
| 7.1 | SVG Icon API | registering theme icons |
| 7.1 | the post editor is iframed | enqueue editor styles properly; test metaboxes and editor scripts |
| 7.2 | text shadow presets, more block design supports | design controls without extra CSS |
| 7.2 | jQuery Migrate updated ahead of jQuery 4 (planned later) | no new jQuery code; check deprecation notices |

- Block API version 3 for custom blocks.
- Interactivity API for front-end behaviour in blocks. From 7.2 `data-wp-ignore` is gone, and `data-wp-html` does **not** sanitise: pass only sanitised HTML.
- From 7.2, revisions keep only meta registered for revisions; enable `revisions_enabled` on text fields so editors can restore them.

## AI and MCP access

- The Abilities API (core since 6.9) is the way to offer actions to AI agents. Register an ability only for tasks plain REST fields cannot express.
- Every ability needs a schema and a permission check. From 7.2 `required_capabilities` can declare it.
- `meta.public` (7.1) exposes an ability to REST and MCP adapters. **Exposure is not authorisation.**

## PHP

WordPress itself still runs on PHP 7.4. This skill targets 8.1 or newer; check the host first.
