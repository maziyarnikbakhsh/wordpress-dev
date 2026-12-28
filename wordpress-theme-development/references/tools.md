# Ready-made tools

Use these instead of writing them again. Anything a plain command does better is left to WP-CLI.

## Settings and field engine

```bash
python scripts/install_engine.py path/to/theme --prefix acme --domain acme-theme
```

Copies `assets/engine/` and the settings kit into the theme with its own prefix (functions, options, CSS classes, JS globals). Then add to `functions.php`:

```php
require get_theme_file_path( 'inc/engine/engine.php' );
```

| File in `inc/engine/` | Edit per project |
|---|---|
| `config-settings.php`: sections, cards and fields of the panel, accent, ready colours | yes, from the field table |
| `config-pages.php`: layouts, sections and page fields | yes, from the field table |
| `fields.php`, `controls.php`, `settings.php`, `settings-transfer.php`, `page-fields.php` | no; the same in every theme |

Running it again updates the engine and keeps both config files. A fix or new field type belongs in the skill's copy first. Never copy the example fields as they are: remove what the site does not use.

In templates (escape when printing):

| Call | Gives |
|---|---|
| `acme_option( 'phone' )` | a setting |
| `acme_field( 'hero', 'title' )` | a page field |
| `acme_section_on( 'faq' )` | the section's switch |
| `acme_rich( $value )` | safe HTML with paragraphs, for `rich` fields |
| `acme_tokens( $text )` | text with `{year}`, `{site}`, `{query}` replaced; then escape |

What it already does:
- Panel in Appearance > Theme settings; page fields in the edit screen; both in REST with schema and rights.
- Saves only what the editor changed, so REST, MCP and WP-CLI edits survive; refuses a form cut off by `max_input_vars`; refuses invalid colours, emails, links and IDs and names them.
- Secrets never reach the browser, REST or the export file.
- Colours with a `palette` slug change the theme.json palette for site and editor. In CSS use `var(--wp--preset--color--SLUG)`.
- Import shows the changes first; images and pages travel by path, not ID.
- `'editor' => false` on a layout replaces the block editor by the fields; the block editor hides them in a closed drawer. Old content stays in the database.
- Page fields are part of revisions. The page cache is purged once after settings change.

Limits: no repeater inside a repeater, no multi-select or preview inside a row. Call the getters from `init` on, not while `functions.php` loads. Multilingual sites still need the language plugin's registration (multilingual.md).

## Scripts

| Script | Runs | Does |
|---|---|---|
| `scripts/extract-content.php` | on the old site | every text in order per page, background and gallery pictures, Elementor templates, forms and their defects, number of entries, SEO titles, widget counts, unknown widgets |
| `scripts/measure-page.js` | in the browser | sections, fonts, sizes, colours, pictures and backgrounds as rendered; compares old page and prototype |
| `scripts/site_snapshot.py` | on your computer | records status, title, description, canonical, robots, H1, schema, external script hosts and text of every sitemap URL; compares two records; checks text coverage; `check` tests landmarks, headings and paged archives |
| `scripts/check_theme.py` | on your computer | inline CSS and JS, hard-coded visible text |

```bash
# before: the old site
ssh HOST "cd /path/to/site && wp eval-file -" < scripts/extract-content.php > content.json
python scripts/site_snapshot.py take https://example.com/ -o before.json

# after: the demo, then again on the live address
python scripts/site_snapshot.py take http://127.0.0.1:8881/ --paths before.json -o after.json
python scripts/site_snapshot.py compare before.json after.json
python scripts/site_snapshot.py coverage content.json after.json
python scripts/site_snapshot.py check after.json      # new sites: take after.json without --paths
python scripts/check_theme.py path/to/theme
```

Measuring a page: open it in the browser tool, run the content of `measure-page.js`, then `await wctMeasure()`; save the result, do the same on the prototype at the same width, and pass both to `wctCompare( before, after )`. It finds texts, pictures and backgrounds that are missing or look different. It does not see hover states, closed menus or pictures inside iframes. With entrance animations the position can still be off by some pixels.

Read `warnings` in `content.json` first.

`content.json` can hold form recipients and drafts: keep it out of Git.

## With SSH access

Prefer SSH with WP-CLI over REST or a browser for reading; it is faster and complete.

- Audit: `wp core version`, `wp plugin list`, `wp theme list`, `wp post list`, `wp menu list`, `wp option get`.
- Reading needs no gate. Anything that changes the live site still needs the user's yes for that step: installing, importing, `wp search-replace`, clearing data.
- Back up first: `wp db export` to a folder outside the web root.
- Run WP-CLI as the site's own user, not root, or file ownership breaks.
- Never print or copy `wp-config.php`, keys or customer data. Use the user's SSH alias; do not ask for passwords or private keys.
- Scripts are piped in as above, so nothing is left on the server.
