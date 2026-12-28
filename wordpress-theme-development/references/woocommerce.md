# WooCommerce

Status: **experimental**. Written from WooCommerce practice, not yet proven on a project with this skill.

- Load shop code only when WooCommerce is active. Never touch products, orders or customers; the theme changes display only.
- Hooks and styles first. Override a template only when nothing else works; overrides go stale.
- List products whose descriptions were built with Elementor; they break when it is removed.
- Elementor Pro product and archive templates may differ per category: check display conditions.
- Declare `woocommerce` and gallery support (`wc-product-gallery-zoom`, `-lightbox`, `-slider`); refresh the cart count by fragments or blocks.
- Cart and checkout may be the blocks or the classic shortcodes: see which the site uses and keep it working; hooks of one do not run in the other.
- Before release, WooCommerce > Status shows no outdated template override.
- Shop assets stay off non-shop pages unless a header mini cart needs them.
- Read orders only through WooCommerce functions, for compatibility with high-performance order storage.

Test: archive, filters, simple and variable product, gallery, out of stock, coupon, tax and shipping, cart, checkout with the gateway in test mode, order received, order email, account, refund from wp-admin.
