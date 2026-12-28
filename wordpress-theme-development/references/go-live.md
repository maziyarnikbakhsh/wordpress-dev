# Launch and rollback

**Before**
1. Full backup of files and database, and confirm it restores.
2. Record the current state: template of each page, menus, front and posts pages, SEO and LiteSpeed settings, baseline speed.
3. Export Elementor form submissions.

4. Settle the launch conditions below. The launch question to the user lists each one as ready or open.

| Condition | Ready when |
|---|---|
| Captcha | the keys exist, their type matches the form's setting, their domain list has this site; the owner is there to enter them, or has decided to launch without |
| Forms | all security tests passed; the owner agrees to one real test message per form and can check the mailbox during the launch |
| Mail | SMTP or the host's mail works on the live server |
| Tracking | the list of external scripts and who prints each one after the switch |
| Speed | measured with external scripts, or the user knows it was not |

An open condition is a reason to wait. Launch with one open only if the user, having seen it, says so.

**Inactive install**
5. Upload the theme without activating it.
6. Import content only. An inactive theme has no admin screens: load its `inc/` files from WP-CLI and call the import function.
7. Confirm visitors see no change.

**Launch**
8. Activate the theme, import structure, assign menus, deactivate Elementor in the same window. An active Elementor Pro can keep placing its header and footer on the new theme.
9. Purge LiteSpeed, old generated CSS, host cache and CDN.
10. The owner enters the captcha keys. Send the real test message through each form; check every stored field and the notice.
11. Test main pages, schema and tracking on the real site.
12. Compare URLs, SEO and speed again; the launch is finished only when steps 10 and 11 passed. Watch 404s and Search Console for weeks.

**Rollback**
- Reactivate the old theme and Elementor; restore `_wp_page_template`, menus and posts page from the record.
- On a shop **never restore the old database**: orders since launch would be lost. Restore only those settings.

**Clean-up**
- Weeks later, with separate approval: remove Elementor and add-ons, after checking no published page depends on its data or shortcodes.
