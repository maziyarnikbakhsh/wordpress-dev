# Checks before "done"

Report every check as **pass**, **fail** or **not run**, with the reason. A check that did not run is never a pass, and a plugin with a failed or missing required check is not "ready".

Use the project's own commands first (`composer.json`, `package.json`, `tools/`, CI file). Do not install tools without asking: they take several hundred MB and a lot of data. If a tool is missing, do the rest, review by hand, and report "not run".

## The script

```bash
node scripts/check_plugin.mjs <plugin> --static   # code only, under a minute
node scripts/check_plugin.mjs <plugin>            # plus throwaway WordPress sites, several minutes: run it in the background
node scripts/check_plugin.mjs <plugin> --min      # plus the lowest WordPress, PHP and WooCommerce versions
node scripts/check_plugin.mjs <plugin> --only phpcs,hpos
```

| Name in the report | Checks |
| --- | --- |
| `syntax`, `phpcs`, `phpstan` | the code, with the plugin's own configuration if it has one |
| `files` | same version everywhere, headers, uninstall, direct access, files that must not ship |
| `translation` | every text translated in every shipped language |
| `order-code` | orders handled as posts, missing HPOS declaration |
| `wordpress` or `hpos` | activation, tests, uninstall with and without "delete all data" |
| `posts-orders`, `without-woo` | old order storage; no fatal error when WooCommerce is gone |
| `wpml-hooks` | a stand-in for WPML's documented hooks: **not** a test with WPML |
| `polylang` | the real, free Polylang with English and Persian |
| `plugin-check` | the official Plugin Check, on the files that would ship |
| `lowest` | with `--min` |

The sites run `tests/*.php` of the plugin, where `check( 'what must be true', $condition )` records a result. `tests/multilingual.php` runs on the sites with two languages, `tests/uninstall.php` turns on "delete all data". Add a test for every rule, permission and fixed bug.

The tools are installed once per machine with `node scripts/setup_tools.mjs --home <folder>` (several hundred MB; ask first, and choose a drive with space). All caches and temporary files stay in that folder. `--status` shows what is there.

## All checks

| Check | Required | How |
| --- | --- | --- |
| PHP syntax | always | `php -l` for every file, with the lowest supported version if available |
| Coding standard | always | `phpcs` with `WordPress` and `PHPCompatibilityWP` |
| Static analysis | new plugin, large change | PHPStan with `szepeviktor/phpstan-wordpress`, level 6 or the project's (`wp-phpstan` skill) |
| Security review | always | the list at the end of `security.md` |
| Behaviour | always | the steps below in a real WordPress |
| Automated tests | rules, calculations, permissions, fixed bugs | PHPUnit, or the project's own runner |
| WooCommerce | if used | the list in `woocommerce.md` |
| Languages | if multilingual | the list in `wpml-polylang.md` |
| Personal data | if stored | export and erase, `privacy.md` |
| Screens | if changed | Persian and English, light and dark, phone and desktop, keyboard |
| Plugin Check | WordPress.org; useful for all | `wp plugin check <slug>` (`wp-plugin-directory-guidelines` skill) |

A local WordPress without Docker: the `wp-playground` skill. Playground uses SQLite, so also test own SQL (indexes, `ON DUPLICATE KEY`, transactions) on MySQL or MariaDB before release. Never test on a live site.

## Behaviour, step by step

With `WP_DEBUG_LOG` on and an empty log at the end:

1. Activate on a clean site: no output, no notice.
2. Save every setting; reload; save again without changes: the stored value stays the same.
3. Do the main task as each kind of user: visitor, customer, editor, administrator.
4. Try what must fail: no nonce, wrong nonce, too low a role, another person's ID, empty, very long, Persian digits, `<script>`, quotes.
5. Send the same request twice quickly.
6. Update from the last released version with real old data.
7. Turn off WooCommerce or the language plugin: no fatal error.
8. Deactivate, activate, and delete with "delete data" off and on.

## Coding standard file

```xml
<?xml version="1.0"?>
<ruleset name="Smart Nik Orders">
	<file>.</file>
	<exclude-pattern>/(vendor|node_modules|dist|lib)/*</exclude-pattern>
	<arg name="extensions" value="php"/>
	<config name="minimum_wp_version" value="6.5"/>
	<config name="testVersion" value="8.1-"/>
	<rule ref="WordPress">
		<exclude name="WordPress.Files.FileName"/>
	</rule>
	<rule ref="PHPCompatibilityWP"/>
</ruleset>
```

Every `phpcs:ignore` names one rule and gives a reason. Do not silence a security rule to get a clean report.

## Report

```text
Plugin 1.2.0, WordPress 7.2, PHP 8.3, WooCommerce 11.4
PASS     syntax, coding standard, settings, permissions, HPOS
FAIL     block checkout: the field is not saved (src/Checkout.php:88)
NOT RUN  WPML: no licence on this machine; checked by reading only
Ready for release: no
```
