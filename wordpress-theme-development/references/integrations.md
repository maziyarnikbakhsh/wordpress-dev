# The developer's own plugins

Use them when the site needs live search or a custom login, or already runs them. Ask first. They are never required: without them the theme still works.

Check the plugin's current code for names before using them: these can change.

| Plugin | Repository | Check before rendering | Where | Without it |
|---|---|---|---|---|
| Smart Search | `maziyarnikbakhsh/smart-search` | `shortcode_exists( 'ssr_search' )` (inline bar) or `'ssr_search_modal'` (button and modal) | header; product search on shops, through the `SSR_Integrations` adapters | `get_search_form()` |
| Smart Login FA | `maziyarnikbakhsh/smart-login-fa` | `shortcode_exists( 'smart_login_button' )` for the header, `'smart_login_form'` for the login page | header, login page template, WooCommerce My Account | `wp_login_url()` |

- Put all of it in one file, `inc/integrations.php`, behind those checks.
- Give the header its own slots (`do_action( 'PREFIX_header_search' )` and `PREFIX_header_account`).
- Live search and login state load by AJAX or ESI, so guest pages still cache.
