# Audit (read-only)

For old classic themes and other builders, also read legacy-themes.md.

Read through SSH with WP-CLI (best; see tools.md), a backup, an MCP connection or public URLs. Change nothing. If something cannot be seen, say so in the plan.

## Where Elementor keeps things

| Item | Place |
|---|---|
| Page content | post meta `_elementor_data` (JSON) |
| Page template | `_wp_page_template`: `elementor_header_footer` or `elementor_canvas` |
| Theme Builder templates and popups | post type `elementor_library`, with display conditions |
| Global colours and fonts | the active kit (option `elementor_active_kit`) |
| Custom code | post type `elementor_snippet` |
| Form entries | `e_submissions` tables |
| Dynamic content | `__dynamic__` in widget settings |

## Checklist

- Pages, posts and products built with Elementor, and those using the WordPress editor
- Header, footer, archive, single, product and 404 templates and their conditions
- Popups, global widgets, loop grids, dynamic tags, custom CSS, custom and tracking code
- Forms: recipients, integrations, number of stored entries, and the form checks below
- Pictures set as background, in galleries and in custom CSS
- External scripts and iframes on each page type, with their weight (performance.md)
- Plugins, cache, SMTP, SEO plugin, language plugin, payment gateways
- Web server, LiteSpeed Cache state, QUIC.cloud link, object cache, CDN, overlapping speed plugins
- Title, description, canonical, noindex, schema, redirects per page
- Count of each widget type. **Report unknown widgets; never drop them silently.**

## Form checks

A form can look fine and lose data for months. The extraction script warns about the first four.

| Check | Why |
|---|---|
| Two fields with the same ID | only one value is stored; a phone number can overwrite every name |
| Failed actions in the log, and the date of the last one | messages that never arrived |
| Recipients outside the site's domain, or set for an action that is off | leftovers of a template or an old agency; confirm each with the owner, never carry over silently |
| Which captcha keys exist, v2 or v3 | the new form must support that type, or the owner must create new keys before launch |
| Stored values match their field | count only, such as how many names look like a phone number; do not print or copy visitors' data |
| Consent boxes already ticked, sensitive questions | see forms.md |

If data is being lost now, report it at once and offer a small fix on the old site, with its own approval and backup. Do not leave it for the new theme.

## Widget mapping

| Elementor | New theme |
|---|---|
| Heading, Text Editor | `text`, `textarea` or `rich` field |
| Image, Gallery | `image` field or repeater of attachment IDs |
| Button | label and URL; a theme option when identical everywhere |
| Icon List, Icon Box, Price List | repeater |
| Accordion, Toggle, Tabs | repeater rendered with `<details>`, plus FAQ schema |
| Form | custom-coded form (forms.md) |
| Posts, Loop Grid | WordPress query with a theme card |
| Nav Menu | WordPress menu |
| Popup | native `<dialog>`, only if approved |
| Shortcode, HTML | check one by one; a common hiding place for tracking code |
| Global widget | theme option or template part |

## Traps seen in real projects

- Headings often sit inside a Text Editor widget. Split on `<h2>`.
- A call-to-action paragraph can be left inside the last FAQ answer.
- `faq_schema` on an accordion creates FAQPage schema that disappears with Elementor.
- `post_content` is old and often incomplete. `_elementor_data` is the source.
- Elementor version 4 stores a different structure (widget names start with `e-`). Warn instead of producing partial output.
- Multilingual sites hold one `_elementor_data` per language. Extract each.
