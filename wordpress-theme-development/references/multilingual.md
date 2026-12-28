# Multilingual and RTL

Status: **experimental**. Not yet proven on a project with this skill.

- Each language has its own `_elementor_data`: extract and compare text per language.
- Generate `wpml-config.xml` from the field config: text `translate`; images and switches `copy`; include custom types, taxonomies and theme options.
- Test translated repeaters early on a real page; most errors are there.
- Pass page IDs through `wpml_object_id` or `pll_get_post`, or links jump to the wrong language.
- Compare URLs, hreflang and menus per language before and after.
- TranslatePress ties translations to output strings: editing the source text drops its translation.
- Import keeps language and translation links and never finds a page by slug alone.

RTL: CSS logical properties, mirrored off-canvas and directional icons, `dir="ltr"` on email and phone inputs, convert native digits to Latin before `tel:` links and validation.
