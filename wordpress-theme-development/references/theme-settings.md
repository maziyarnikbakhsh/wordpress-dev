# Editable texts and the theme settings panel

Contents: the rule, where each text lives, the panel, building it in WordPress, security, tests.

## The rule

**Every visible text on the site can be edited in wp-admin. No visible text is hard-coded in a template.** Each one has exactly one home:

| Text | Edited in |
|---|---|
| On a page (home, about, contact, services...) | that page's meta fields, grouped by section: headings, paragraphs, buttons, card and FAQ items, notes, image captions |
| Title and body of an article or product | the article or product itself |
| Name and description of a category | the category |
| On a template with no page of its own: blog, category, search, 404, shop, product, cart, checkout, login, header, footer | **theme settings** |
| Shared by many pages: phone, email, address, hours, call to action, small labels | **theme settings**, entered once |
| Menu links | WordPress menus |
| Gateway, shipping and order email texts | WooCommerce's own settings |

- A page field may override a shared text; when empty it uses the shared one.
- Deciding case: "Is there a page in the Pages list for this?" Yes: meta field. No: theme settings. Pages that WordPress or WooCommerce assigns (blog, shop, cart, checkout, account) count as templates, because the template prints their texts.
- Working labels (Read more, Search, Next) have a translated default so nothing breaks when empty. Marketing texts have **no** default; empty means not shown.
- Screen-reader-only labels stay in translation files, not in settings.
- Allowed tokens such as `{year}`, `{site}` and `{query}` come from a fixed list and are escaped when printed.
- Key, general options (logo, colours, contact, header, footer, form recipient, analytics ID) also live in theme settings. Do not add design options nobody asked for; each one costs testing and speed.

Put every text in the field table during planning, with its home.

## The panel

**Every theme built with this skill has the same settings panel.** Someone who has used one can use them all, and one tested interface is safer than a new one each time. The reference is `assets/settings-panel/`: open `index.html` in a browser (English and Persian, light and dark) and use the PHP engine that prints the same markup (tools.md). Do not design another panel, use the Customizer, an options framework or plain WordPress form tables instead, unless the user asks for it.

| Same in every theme | Changes per project |
|---|---|
| layout: header bar, sidebar with search, cards, save bar | theme name, initials, version, developer |
| order and names of the sections and groups | which sections and fields exist |
| field types, spacing, type sizes, icons, light and dark | one accent colour (`--wpui-primary`) |
| behaviour of save, discard, repeaters, images, messages | texts and language |

A need the panel does not cover: build it from existing components first. If a new component is unavoidable, add it to `assets/settings-panel/` so later themes get it too, and tell the user.

| File | Use |
|---|---|
| `index.html` | reference for structure and every field type; the engine prints the part between the "settings page callback" comments |
| `kit.html` | every component on one page: pick field types from here |
| `wpui.css`, `wpui.js` | base components: switches, tabs, save bar, toasts |
| `settings.css`, `settings.js` | image picker, repeater, colour picker, fields that depend on a switch, find a setting |
| `preview.css`, `preview.js` | preview only, never ship |

Sections: Overview; Site-wide (Brand, Contact and social, Header, Footer); Template texts (Shared texts, Blog, Search and 404, Shop and product, Cart/checkout/login); System (Contact form, Integrations, Import and export).

### It is a kit, not a fixed form

`index.html` is an example. Each theme has more or fewer sections and fields, taken from its field table; the scripts keep working when any section, field or colour is missing. Every field type has one component:

| Field type | Component in `kit.html` |
|---|---|
| `bool` | **switch**, never a plain checkbox |
| `color` | **colour picker**: picker, hex code, ready colours (use the brand palette), back to default |
| `text`, `textarea`, `url`, `email`, `tel`, `int` | inputs; `rich` uses `wp_editor()` |
| `select` | two to four short options: buttons; more: a list |
| several choices | searchable multi-select |
| `image` | Media Library picker with preview |
| `array` | repeater with add, order and remove |

- Fields that matter only when a switch is on get `data-depends="<switch id>"`. They stay in the form, so their values are kept.
- A section with no fields is not printed, nor its sidebar item or group title.
- The colour preview and contrast badges appear only when the theme offers brand colours. A colour the design does not let the owner change is not a setting.
- A new field needs only an entry in the config: panel, REST, sanitising and import all follow from it.

Adapt the content, not the design:
- Remove sections and fields the site does not use. Shop sections appear only when WooCommerce is active.
- Add the project's own fields to the matching section, using the existing field types.
- Set theme name, version and developer (question D1) in the header, and `--wpui-primary` to a brand colour with at least 4.5:1 contrast.
- The Overview list is computed from real settings, showing what is still missing.

Page meta fields use the same CSS, components and repeaters in the edit screen, so both places look alike: one collapsible group per section with its on/off switch.

## Building it in WordPress

The engine in tools.md already does the points below. They explain why it works this way, and what to keep when changing it.

- `add_theme_page()` (Appearance > Theme settings) with `manage_options`.
- The installer renames the `wpui` prefix to the theme's, or two plugins using the kit would clash.
- Load the files only on this screen, plus `wp_enqueue_media()`. Bundle any admin font locally.
- Settings are defined in `config-settings.php`, in the same style as page fields, and registered with `register_setting()` and `show_in_rest`; the panel is generated from that definition.
- **One form** for all sections, or saving one empties the others. A very long form can exceed PHP's `max_input_vars`: send a last hidden field and refuse to save when it is missing.
- Skip unchanged settings on save (hash check), so REST or MCP edits survive.
- Print interface strings through `__()`; pass JS strings as `wpuiL10n` and `wpuiThemeL10n`.
- Colours print as CSS custom properties and feed the editor palette through `wp_theme_json_data_theme`, so editor and site match.
- After saving, purge the page cache once.
- Multilingual: text settings are registered for translation (`admin-texts` in `wpml-config.xml` or the language plugin's string API); images, switches and IDs are shared unless the plan says otherwise.

## Security

- Settings API nonce plus capability; sanitise every field by type (`sanitize_hex_color`, `sanitize_email`, `esc_url_raw`, a strict pattern for IDs).
- No box for raw code or scripts. Integrations take an ID and the theme writes the code.
- Secret keys are never printed back, returned by REST or exported.
- Escape on output even though the value came from an administrator.

## Tests

1. **Nothing hard-coded:** on a local copy, fill every text field and setting with a unique marker, open each template and state (empty cart, no results, 404, form error). Any visible text without a marker is hard-coded, except editor content, menus, WooCommerce's own texts and data such as dates and prices.
2. Every marker appears somewhere; a field that changes nothing is removed.
3. Empty every optional field: no empty headings, buttons or boxes, and no PHP warnings.
4. Save one section; the others keep their values.
5. Remove one section and add one field of each type; the panel still works with no script errors. Switches save both on and off; dependent fields show and hide; an invalid colour is refused.
6. Repeater: add, move, remove, empty completely, save, reload.
7. Same interface: screenshot the built panel beside `assets/settings-panel/index.html` at the same width. Only the items in the "changes per project" column may differ.
8. Panel in LTR, RTL, dark, 375px wide and by keyboard only.
