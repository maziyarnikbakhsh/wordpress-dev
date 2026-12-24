# WordPress Development Agent Skills

A curated collection of AI agent skills for building secure, high-performance, Elementor-free WordPress themes and plugins.

## Structure

- [`wordpress-theme-development/`](./wordpress-theme-development/SKILL.md) — **WordPress MCP-Ready Theme Architect**:
  - Block Themes (FSE / `theme.json` v3) & Hybrid Themes without Elementor
  - MCP-ready REST metafields (single source of truth, Block Bindings, diff-safe metaboxes)
  - Strict security & automated security checks (WPCS, PHPStan, REST auth, XSS/CSRF tests)
  - Rank Math & Yoast SEO hand-off
  - WPML multilingual (`wpml-config.xml`) & RTL support
  - WooCommerce & Cart/Checkout Blocks standards
  - LiteSpeed Cache compatibility & Core Web Vitals optimization
  - Media Library (`wp-content/uploads/`) enforcement
  - Portable Theme & Page JSON Export/Import with automatic `uploads/` media remapping
  - WordPress Playground testing (`@wp-playground/cli` & `blueprint.json`)
- [`wordpress-plugin-development/`](./wordpress-plugin-development/SKILL.md) — **WordPress Plugin Development** (skill name `wp-plugin-development`):
  - New plugins, small changes, upgrades of old plugins and reviews, with a short round of questions before a new plugin
  - Security, personal data, activation, upgrade and uninstall
  - WPML & Polylang multilingual, Persian translation & RTL
  - WooCommerce: HPOS, block and shortcode checkout, payment, shipping, emails, multi-currency
  - Admin UI kits (Smart Nik and neutral), light/dark, LTR/RTL
  - Scripts: plugin scaffold, full check in throwaway WordPress sites, translation files, release zip
  - Testing report (pass / fail / not run), GitHub versioning, installable release zips & SmartWP updates
  - Based on [WordPress/agent-skills](https://github.com/WordPress/agent-skills), GPL-2.0-or-later (see its `LICENSE`)

The two skills are separate: each folder works on its own, and theme work never goes into the plugin skill or the other way round.

## Installation

Install with the Skills CLI:

```bash
npx skills add maziyarnikbakhsh/wordpress-dev -g -y
```
