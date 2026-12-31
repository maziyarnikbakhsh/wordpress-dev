# Mode 3: assessing code quality and security

Result: a report the owner can decide with. **Nothing is changed**, not even an obvious bug. Fixes come later, when the user picks them.

## Rules

- Work on a copy or read only. No test against a live site, and no attack on a site whose owner did not ask for it.
- Every finding has file, line, a path to the problem and the effect. No path found: it is a hint, not a finding, and is listed as one.
- Tool output is not a finding. Read the code at each hit; many are false alarms.
- Say what was not looked at.
- Do not write secrets from the code into the report: name the place.

## Steps

1. **Scope.** Whole plugin or a part? Which version, from where (own, client, WordPress.org, shop, unknown), used where? Ask only if it matters and is not visible.
2. **Overview.** Size, age, structure, libraries, outside services, `node scripts/inventory_plugin.mjs <plugin>`, then `node scripts/check_plugin.mjs <plugin> --static --all`. Without a configuration of its own, the report separates security, database, WordPress and compatibility from pure style. Plugins from an unknown source: only `--static`, do not start them before step 4 is done.
3. **Entry points.** A table of all of them, from the search list at the end of `security.md`:

   | Entry point | Who can reach it | Permission | Nonce or signature | Ownership | Validation | Output | Result |
   | --- | --- | --- | --- | --- | --- | --- | --- |

   Begin with what visitors and customers can reach. Follow each input to where it ends: SQL, HTML, file, remote call, `eval`, redirect, email, and settings, roles or a login (privilege escalation, `security.md`).
4. **Hidden risks.** Obfuscated code (`eval`, `base64_decode`, `gzinflate`, `str_rot13`, long encoded strings), calls to unknown hosts, created administrators, licence bypasses, keys in the code, old libraries with known holes. For public plugins, look up known vulnerabilities of this version (WPScan, Patchstack, NVD) and link the source.
5. **Quality.** The areas below, with examples rather than long lists.
6. **Behaviour,** when the plugin may be started: the full `check_plugin.mjs`. For a suspected hole, a harmless proof in that throwaway WordPress.
7. **Second look.** Try to disprove each serious finding: is there a check further up, is the value fixed, can that role do it anyway? Drop what does not hold.

## Severity

| Level | Meaning | Example |
| --- | --- | --- |
| Critical | A visitor, or anyone who can register, takes over the site or gets all data | SQL injection without login, upload of PHP, a subscriber who can make themselves administrator |
| High | Large harm with a customer account, or money or personal data at risk | other people's orders by changing the ID, unpaid order marked as paid |
| Medium | Needs a click by an administrator or special circumstances; or data can be lost | missing nonce on "delete", stored script from an editor |
| Low | Little effect, or a second protection is missing | version shown, missing escaping of a fixed value |
| Hint | No path to harm, but worth improving | style, old function |

## Marks

One mark per area, with one sentence of reasons: **good**, **acceptable**, **weak**, **dangerous**, or **not checked**. No points and no percentages: they look exact and are not.

| Area | Look at |
| --- | --- |
| Security | steps 3 and 4 |
| Data and correctness | money, dates, double requests, transactions, error handling |
| Structure | separation of rules, SQL and HTML; size of functions; repeated code; global names |
| Compatibility | PHP, WordPress, HPOS, block checkout, other plugins |
| Speed | queries in loops, autoloaded options, files on every page, remote calls |
| Languages | translatable texts, WPML and Polylang, right-to-left |
| Privacy and uninstall | `privacy.md`, `lifecycle.md` |
| Tests and releases | tests, changelog, versions, clean zip |

The total is never better than the security mark.

## Report

In the user's language, short, for a reader who may not be a developer. As a file outside the plugin folder if the user wants to keep or pass it on.

```text
# <Plugin> <version>: assessment, <date>

Verdict: safe to use / usable after fixes 1 and 2 / do not use. One or two sentences why.
Recommendation: keep / improve in steps / rewrite / replace.

Marks: table of the areas
Findings: number, level, title; what can happen; file:line; how to fix; effort (small, medium, large)
What is good: two or three points, honestly
Not checked: list with reasons
Next steps: in order
```

At the end, ask which findings to fix. Then work as in `upgrade-old-plugin.md`, or `mode-rewrite.md` if that was the recommendation.

A security hole in someone else's plugin: tell the user, and offer to help with a private message to its developer. Do not publish it.
