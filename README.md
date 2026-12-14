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
- `wordpress-plugin-development/` *(planned)*

## Installation

Install with the Skills CLI:

```bash
npx skills add maziyarnikbakhsh/wordpress-dev -g -y
```
