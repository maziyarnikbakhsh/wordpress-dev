# WordPress Development Agent Skills

A curated collection of AI agent skills for building secure, high-performance, Elementor-free WordPress themes and plugins.

## Structure

- [`wordpress-theme-development/`](./wordpress-theme-development/SKILL.md) — **WordPress Custom Theme** (skill name `wordpress-custom-theme`):
  - A new site from scratch, or a rebuild that keeps URLs, content, SEO, forms and orders
  - Read-only audit, approved HTML prototype, approval gates and rollback
  - Every visible text editable; a ready settings panel and field engine, open to REST and MCP
  - HTML5 markup, Rank Math hand-off, `noindex, follow` on paged archives
  - Custom-coded forms with security tests, WooCommerce, multilingual & RTL
  - LiteSpeed Cache, speed budgets, scripts for checks and before/after comparison
  - [Changelog](./wordpress-theme-development/CHANGELOG.md), MIT license
- [`wordpress-plugin-development/`](./wordpress-plugin-development/SKILL.md) — **WordPress Plugin Development** (skill name `wp-plugin-development`):
  - Three modes: a new plugin from scratch, a rewrite that keeps data and public names, an assessment of code quality and security that changes nothing
  - Also small changes and step-by-step upgrades of old plugins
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
