# Questions before a new plugin

Ask only for a new plugin or a large feature. A bug fix, a small change or a request that already gives the answers gets no questions. Never ask what the code, the site or the project's `CLAUDE.md` can tell you.

## First question: the developer

Ask this before everything else for a new plugin and for a rewrite, unless this conversation or the project's `CLAUDE.md` already answers it:

> What is the developer's (or agency's) name, and the address of their website?

Free text, with no recommendation and no guessed default: not the brand's owner, not the Git or computer user name. In a rewrite, name the author and website in the old header and ask whether they stay. The question may open the same round as the ones below; it does not count towards the seven.

Use the answers in:

- `Author` and `Author URI` of the main file: `scaffold_plugin.mjs --author "…" --author-uri https://…`
- the developer line of the admin screens: `by` in the Smart Nik kit (`ui-kit.md`), `wpui-brand__by` in the neutral kit (`components.md`)

No website: leave out `Author URI` and the developer line. Question skipped: do not invent a name; `AUTHOR NEEDED` stays in the header and `check_plugin.mjs` fails until it is filled in.

## The other questions

Ask in the user's language, all in one round, each with a recommended answer, so that "yes" accepts everything. At most seven:

1. **Goal:** what must be possible afterwards that is not possible now? One sentence, and one thing that is out of scope.
2. **Users:** who uses it: administrators, shop managers, customers, visitors? This decides the capabilities.
3. **Brand:** Nik Marketing (its plugins are called "Smart Nik …"), AzarPixel or a client (table below)? Recommend Nik Marketing.
4. **Languages:** one language, WPML or Polylang? Which texts does the owner type and need translated?
5. **WooCommerce:** not needed, optional or required? Does it touch orders, checkout, prices, payment, shipping or emails?
6. **Data:** what is stored, is it personal, how long is it kept?
7. **Delivery:** own updates (SmartWP), handed to a client, or WordPress.org? Free or paid?

Then write a short plan and wait for the go: screens, entry points (routes, AJAX actions, shortcodes, cron), stored data, capabilities, and what will be tested.

## Brand profiles

| | Nik Marketing (default) | AzarPixel | Client |
| --- | --- | --- | --- |
| Plugin name | `Smart Nik <Name>` | free | free |
| Author and website | ask, first question | ask, first question | ask, first question |
| Slug, text domain | `smart-nik-<name>` | `apx-<name>` | `<client>-<name>` |
| Prefix (options, hooks, tables) | `smartnik_<name>_` | `apx_<name>_` | `<client>_<name>_` |
| Namespace | `SmartNik\<Name>\` | `AzarPixel\<Name>\` | `<Client>\<Name>\` |
| Admin design | Smart Nik UI kit (`ui-kit.md`) | neutral kit (`components.md`) | core screens, or the neutral kit |
| Updates | SmartWP | ask | ask |

An existing plugin keeps its own names, whatever this table says: `smart-speed` does not become `smart-nik-speed`. Prefixes have at least four characters and never start with `wp_`, `wordpress_` or `woocommerce_`.

## Lowest versions

New plugin: PHP 8.1 and WordPress 6.5, tested up to the current release. An existing plugin keeps its declared minimum; raising it is the owner's decision. Do not use a function newer than the declared minimum without a fallback.
