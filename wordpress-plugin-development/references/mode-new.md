# Mode 1: a new plugin from scratch

Result: a working, tested plugin in its own repository, with an installable zip.

1. **Questions.** First the developer's name and website address, then one round from `intake.md`, at most seven, each with a recommendation. Skip what is already known.
2. **Is a plugin needed?** Say so if WordPress, WooCommerce or a plugin already on the site does it. Building it anyway is the user's choice.
3. **Plan, then wait for the go.** One page: what it does and does not do; screens; entry points with who may use them; stored data and how long; languages; WooCommerce parts; what will be tested; first version and later ones.
4. **Files.** `node scripts/scaffold_plugin.mjs <parent folder> --name "Smart Nik Orders" --author "<name>" --author-uri <website> --with woocommerce,rest,table,privacy`: only the parts that are needed. Then `git init` and a first commit. A GitHub repository needs the user's yes (`release.md`).
5. **Screens first.** For new admin screens or customer pages, an HTML demo in Persian and English, and approval before the PHP.
6. **Build in slices.** One complete function at a time, from storage to screen: rule, permission, texts, test. The most important or most uncertain one first. After each: `check_plugin.mjs --static`, commit.
7. **Remove the examples** of the scaffold: the "Message" setting, `/status` route, entries table. Nothing without a purpose ships.
8. **Check.** The full `check_plugin.mjs`, then the lines it prints as NOT RUN, by hand (`testing.md`). Go through the entry points as in step 3 of `mode-audit.md`.
9. **Hand over.** What it does, how to set it up, the report of the checks, what is missing, and the zip from `build_zip.mjs`.

Build version 1 small. Ideas that come up on the way go on a list for later, not into the code.
