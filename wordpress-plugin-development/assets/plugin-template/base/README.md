# __NAME__

__DESCRIPTION__

- WordPress __WP__+, PHP __PHP__+
- Text domain `__SLUG__`, prefix `__PREFIX___`, namespace `__NS__`

## Development

No build step and no Composer packages at runtime. Checks, translation files and the release zip come from the `wp-plugin-development` skill:

```bash
node <skill>/scripts/check_plugin.mjs .
node <skill>/scripts/translate.mjs .
node <skill>/scripts/build_zip.mjs .
```
