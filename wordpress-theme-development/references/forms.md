# Custom-coded forms (no form plugin)

Default: every form is written for the project, with no form plugin. Use a plugin or CRM only when the user asks. A custom form means **this code is now the security boundary**, so it ships only after all the tests below pass.

Contents: where the code lives, request pipeline, anti-spam, files, storage and privacy, caching, tests.

## Where the code lives

Messages and their admin screens go in the companion plugin so they survive a theme change. One definition per form (fields, type, required, max length, allowed choices) drives markup, validation, email and admin view.

## Request pipeline, in this order

1. Accept `POST` only, through one handler (the page itself, `admin-post.php`, or a REST route with a real `permission_callback`).
2. Verify the nonce. For guests a nonce is weak protection against forgery, not against bots.
3. Honeypot, minimum fill time, rate limit per visitor and a global cap. Store only a salted hash of the IP, and trust proxy headers only when the proxy is known.
4. Reject oversized requests; ignore unknown fields; refuse arrays where text is expected.
5. `wp_unslash`, sanitise by type, then validate: required, length, format, choices against the allow list.
6. Captcha, if configured, verified server-side; see "Captcha" below. If the captcha service is down, decide in the plan whether to accept and flag, or refuse.
7. Store, then email. A failed email is flagged on the message, never lost.
8. Redirect (`wp_safe_redirect`) after success so a refresh cannot resend.

## Captcha

- Support both reCAPTCHA v2 (checkbox) and v3 (score), chosen in the settings beside the keys. Keys belong to one type and to listed domains; a v2 key in a v3 form fails. The audit says which keys the site has.
- Server check: `success`, `hostname`, and for v3 also `action` and `score`. Test with a mocked reply for success, refusal, wrong host, low score and timeout.
- Load the script when the visitor first touches the form, not with the page.
- The owner enters the keys in the settings panel; never ask for them in chat.
- Without keys the form still has the honeypot, time and rate checks. Launching that way is the owner's decision, not a detail for the report afterwards (go-live.md).

## Email safety

- Recipient comes only from settings, never from the request.
- `From` is the site's own address; the visitor goes in `Reply-To`, only after `is_email`.
- Strip line breaks from anything used in subject or headers.
- Send plain text, or escape every value in HTML mail and in the admin view (stored XSS hides there).
- Never send an auto-reply that repeats the visitor's text; it turns the form into a spam relay.
- Cells exported to CSV that start with `=`, `+`, `-`, `@` are prefixed, to stop spreadsheet formula injection.

## File uploads

Ask first whether they are needed. If so: allow list of types checked with `wp_check_filetype_and_ext`, size and count limits, random names, stored outside public URLs or served only through a capability-checked download, never SVG or HTML or scripts. Delete with the message.

## Storage and privacy

Private post type or a prepared custom table, admin-only capability, not in REST or search, with delete, personal data export and erase, and the retention period the owner chose. Never log message contents.

## Sensitive information

Health, date of birth, ID numbers, finances, children, religion and similar. Decide in the plan, field by field:

- **Ask less:** is the field needed before the first call? Remove it, or make it optional.
- **Email:** only "new message" and a link to wp-admin. Never the sensitive values, and not in the subject. Mailboxes are copied, forwarded and kept for ever.
- **Access:** a separate capability for reading messages, not every editor. No values in logs, analytics events, URLs or cached pages.
- **Retention:** a short period the owner chooses, deleted by a scheduled task, including the copies in backups the project made.
- **Consent box:** never ticked in advance; link the privacy policy.
- **Old entries:** export only with approval, to a private folder outside the web root; never to Git or the chat.
- **Law:** health data in the USA may fall under HIPAA, in the EU under GDPR; other places have their own rules. A normal web host, email or captcha service may not be allowed. Say so plainly, recommend that the owner asks a lawyer or compliance adviser, and never state that the form is compliant.

## Caching

A nonce in a cached page expires: exclude the form page from LiteSpeed cache or serve the nonce through ESI. Never cache the success or error state for other visitors.

## Admin and visitor experience

Real labels, errors announced and linked to fields, entered values kept after an error, keyboard use. Translate errors, emails, captcha language and `aria-label`s.

## Security tests, all required

| Attempt | Expected |
|---|---|
| missing, wrong and reused-after-expiry nonce | rejected, nothing stored |
| `<script>`, event handlers, `javascript:` in every field | harmless in admin, email and page |
| `\r\nBcc:` in name, email and subject | no extra header or recipient |
| SQL fragments in every field | stored as text, no database error |
| array instead of string, unknown fields, huge body | rejected without PHP warnings |
| choice value not on the list | rejected |
| honeypot filled, instant submit, repeated submits | rejected or limited |
| anonymous and subscriber access to messages by URL, REST, feed, search, export | refused |
| upload of `.php`, double extension, wrong MIME, oversized | rejected |
| mail server failing | message stored and flagged |
| refresh after success | one message only |

Run these as a script on the local or staging copy, never against a live site, and report the results. After launch, with the owner's yes, send one real message through **each** form and confirm that every field is stored right and the notice arrives. Export any old plugin's stored entries before removing it.
