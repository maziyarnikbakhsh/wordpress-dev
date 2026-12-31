# Mode 2: rewriting a plugin

Result: new code, same data, same public names, and proof that nothing got lost. A rewrite is the most expensive and riskiest way to improve a plugin, so first check that it is the right one.

## Rewrite or improve?

| Improve in steps (`upgrade-old-plugin.md`) | Rewrite |
| --- | --- |
| Problems are in some places and can be fixed there | Rules, SQL and HTML are mixed everywhere, every fix breaks something else |
| Data model fits | Data model is wrong: orders as posts, everything in one option |
| Users are happy with how it works | It depends on something dead: old library, removed API, page builder |

Do a short audit first (`mode-audit.md`), recommend one of the two with the reasons, and let the user decide. "The code is ugly" alone is not a reason.

**Someone else's plugin:** check the licence. GPL code may be changed and shared under the GPL with its copyright notices; the name and logo usually may not be used. No licence or a nulled copy: do not take code from it. Build the function new, from what it does.

## Questions

First the developer's name and website address (`intake.md`): the header's current ones, or new ones? Then one round, only what the code does not answer:

1. Why rewrite, and what must be better afterwards?
2. Same plugin (same folder, an update keeps everything) or a new one next to it (with an import)? Recommend the same one when sites already use it.
3. Which functions are no longer needed? Recommend none until the inventory is there.
4. Which sites run it, which version, with how much data?
5. New lowest versions of WordPress and PHP?

## Steps

1. **Freeze the old version.** Tag it, keep its zip. It is the rollback and the reference.
2. **Inventory.** `node scripts/inventory_plugin.mjs <old plugin> --out <outside the plugin>/before.json` lists options, meta keys, tables, hooks, shortcodes, blocks, routes, AJAX actions, cron events, capabilities and admin pages. Names built at run time are marked: read those places. Admin fields: `admin_ui_inventory.mjs`.
3. **Behaviour.** Per function: what goes in, what comes out, who may do it, what is saved, which email goes out. Read the code, not only the readme. Odd behaviour may be a bug or a wish of a customer: list it and ask.
4. **Tests against the old plugin.** For the important behaviour (amounts, statuses, permissions, saved format), written so that they run against both. They pass on the old one first; known bugs are marked.
5. **Decision table, then wait for the go:**

   | Function or name | Keep | Change | Drop | Migration or alias |
   | --- | --- | --- | --- | --- |

6. **Build** in a branch, with the layout of `structure.md`, one function at a time, most important first. Copy a tested rule rather than inventing it again; do not copy a security hole with it.
7. **Data.** Read the old format first, then migrate in batches, repeatable, without deleting the old data in the same release (`lifecycle.md`).
8. **Compare.** `node scripts/inventory_plugin.mjs <new plugin> --compare before.json` must show nothing missing that is not in the decision table. Then the tests of step 4, and the full `check_plugin.mjs`.
9. **Update test with real old data:** old version with settings and entries on a copy of a site, install the new zip over it, compare settings, numbers of rows, one example of each kind, screens, emails. Then back to the old zip: it must still work.
10. **Release** as a major version, one site first, then a small share, then all (`release.md`). Remove aliases and old data in a later release at the earliest.

Slug, main file name and text domain stay in the same plugin: otherwise WordPress sees a different plugin, deactivates the old one, and updates stop.

No new functions during the rewrite. They come after the new version runs everywhere.
