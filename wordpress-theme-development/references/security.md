# Security

Contents: rules, review, tools, dynamic tests, live site, report.

Security is checked at the end of every phase that adds input, output or an endpoint, and in full before the demo gate. A failed item blocks the gate.

## Rules while writing

| Area | Rule |
|---|---|
| Output | escape late, by context: `esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`; `wp_json_encode` for script data |
| Input | `wp_unslash`, then sanitise by type; validate choices against an allow list |
| Actions | nonce **and** `current_user_can`; a nonce alone is not permission |
| REST and abilities | a real `permission_callback`; schema with `additionalProperties: false`; no private data in public responses |
| Database | WordPress APIs first; otherwise `$wpdb->prepare` |
| Files | no includes from input; uploads through WordPress with type and size checks |
| Redirects | `wp_safe_redirect` |
| Remote calls | `wp_safe_remote_*` for user-supplied URLs, with timeouts |
| Forms | honeypot, rate limit, length limits, no header injection in email |
| Secrets | never in repo, REST, export, HTML or logs |
| Privacy | collect only what is needed; connect stored messages to export and erase |

## Code review

Search and read every hit: `$_GET`, `$_POST`, `$_REQUEST`, `$_SERVER`, `$_FILES`, `echo`, `<?=`, `$wpdb`, `eval`, `extract`, `unserialize`, `include`, `file_put_contents`, `wp_redirect`, `__return_true`, `innerHTML`, `asDangerousHTML`.

## Tools

- PHPCS with the WordPress standard, including its security sniffs; every suppression carries a reason
- PHPStan with the WordPress extension
- Theme Check for themes, Plugin Check for the companion plugin
- A secret scan of the whole Git history
- Known vulnerabilities in the site's plugins and PHP version (report them; updating is the owner's decision)

## Dynamic tests

1. Anonymous and subscriber writes to meta, settings and abilities return 401 or 403.
2. `<script>`, event handlers and `javascript:` URLs sent through every input are removed or escaped.
3. A missing or tampered nonce changes nothing.
4. Import rejects a wrong file type, oversized and malformed JSON, and non-admins.
5. The form rejects bots and repeated submissions; its messages are not publicly readable.
6. Draft and private content never appears in public output or REST.
7. Concurrent save: a REST change survives saving an older edit screen.

Turn these into a script that runs in Playground and in CI.

## Test only what is yours

Run attack-style tests on the local or staging copy, never against a live site or a third-party service. On the live site only verify: HTTPS, no debug output, no directory listing, no exposed backup or `.git`, and that admin-only endpoints refuse anonymous requests.

## Report

State what ran, what passed, what failed and what was not checked. These checks cover the theme and its companion plugin. They are not a penetration test of the server or of third-party plugins; say so to the owner, and suggest a dedicated review for shops and sites with personal or health data.
