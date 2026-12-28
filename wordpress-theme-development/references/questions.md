# Grill-me question bank

Contents: format, round 0, round 1, round 2 (conditional), round 3, dependencies, fast mode.

Ask in the user's language. Format:

```text
❓ **Q1** - **<Decision>**: <question>
   a) ...
   b) ...

➡️ <recommendation and one-line reason>

---
```

## First question: the developer

Ask this before everything else, in both modes and in fast mode, unless already known.

**D1 Developer** - What is the developer's (or agency's) name, and the address of their website?

Free text, with no recommendation or guessed default. Use the answers for `Author` and `Author URI` in `style.css` and in the companion plugin header. A visible "designed by" link in the footer is added only if the site owner approves it. If the user skips it, leave those header lines out.

## Round 0: only if unknown

**Q0.0 Mode** - a) a new site from scratch b) a rebuild of an existing WordPress site. For a, follow new-site.md and skip Q0.1 and Q0.2.

**Q0.1 Access** - How should I read the site? a) SSH or WP-CLI, read-only b) a backup of files and database c) a WordPress MCP connection d) public URLs only.
Recommend a: fullest and fastest. With d, part of the settings stays invisible.

**Q0.2 Design** - a) keep the old design, lighter and cleaner b) change it, from existing design files c) change it, from a new proposal.
Recommend a for speed, b when design files exist. Every choice is approved as HTML pages first (html-prototype.md).

Then run the audit and summarise it in five to ten lines above round 1.

## Round 1: core decisions

**Q1 Content** - a) word for word, spelling fixes listed for approval b) shorter, following the new design c) key SEO pages in full, the rest short.
Recommend a. Cutting text can move rankings, so it deserves its own decision.

**Q2 Later editing** - a) text, images, sections on or off b) also reorder sections c) free layout in the Site Editor.
Recommend a with a hybrid theme. c means a block theme and more work.

**Q3 Languages** - a) stays single b) single now, more later c) already multilingual d) becomes multilingual in this project.
Follow the audit. For a single-language site recommend b: preparing early is cheap.

**Q4 Shop** - a) none b) full shop: cart, checkout, account c) catalogue or quote requests d) WooCommerce installed but unused.
Follow product and order counts. d gets no shop code.

**Q5 Name and prefix** - Propose one from the brand, with a prefix of four to ten letters (coding standards reject shorter ones).

**Q6 Elementor features** - For each one found (popup, slider, counter, animation): keep, simplify or remove?
Keep what helps sales or contact; remove decorative animation and sliders. List the real ones from this site.

**Q7 Third-party scripts** - For each one found (chat, pixel, map, video, push, duplicate analytics): keep, delay or remove?
Keep the main analytics; load chat and pixels after interaction; show map and video as an image until clicked; remove duplicates.

**Q8 Stops** - a) only at the approval gates b) after every phase. Recommend a.

## Round 2: ask only the parts the profile needs

### LiteSpeed
**Q9** - a) LiteSpeed server and page cache, plus QUIC.cloud for WebP/AVIF and CSS b) page cache and on-host optimisation only c) not a LiteSpeed host.
Recommend a if sending files to an outside service and its quota are acceptable, else b. For c, moving host, the QUIC.cloud CDN or another cache plugin is a separate decision.

### Forms
**Q10 Forms** - a) custom-coded, no plugin, with storage and email b) a form plugin c) a CRM.
Recommend a (see forms.md). Ask which forms need file uploads, several steps or payment; payment goes through the gateway or WooCommerce, never card fields in a custom form.

**Q11 Messages** - a) export old entries, keep new ones until an admin deletes them b) export old, delete new ones after a set time c) email only.
Recommend a unless law or the privacy policy sets a period. Email alone is not reliable.

**Q11b Sensitive fields** - Only if a form asks for health, birth date, ID or similar: a) keep them, email only a link to wp-admin, delete after 90 days b) remove them from the form c) keep as today.
Recommend b for what is not needed before the first call, else a. Mention that local law may apply (forms.md).

**Q11c Captcha** - State which keys the site has. a) keep that type b) create keys of the other type before launch c) no captcha. Recommend a.

### Multilingual
**Q12 Plugin** - WPML, Polylang or TranslatePress? Keep what is installed; changing translation plugin is its own migration.

**Q13 Coverage** - a) every page, untranslated ones hidden in that language b) main pages only, the rest fall back. Recommend a.

**Q14 Differences** - Do phone, address, logo, menu or currency differ per language? Recommend separate menus, shared rest.

### RTL languages
**Q15** - Font, digits and dates? A licensed local font, native digits for display but Latin in `tel:` links and data, a local calendar only with a plugin already in use.

### Shops
**Q16 Cart and checkout** - Classic or blocks today, and what does the gateway support? Keep the current type; changing checkout is separate work after launch.

**Q17 Product page** - What is custom (tabs, attributes, variations, video, related, descriptions built in Elementor)? Use default templates with hooks and styles.

**Q18 Features** - Filters, wishlist, compare, mini cart, live search: which are used today?

**Q19 Launch window** - When are orders fewest, and can ordering pause briefly?

### Other display plugins
**Q20** - For search, login and similar plugins, by real name: where do they appear? Every one gets a safe fallback when deactivated.

## Round 3: risk and delivery

**Q21 Unused pages** - Remove no URL in this project. Any removal needs a 301 and its own list.

**Q22 Defects found** - Fix them, with a before/after document for the owner. Legal claims, prices and licences are only flagged.

**Q23 Test environment** - a) local WordPress Playground b) staging c) both. Corporate: a. Shop or multilingual: c, because gateways, email and paid plugins cannot be fully tested locally.

**Q24 Language of documentation and admin** - Code and documentation in English, admin labels in the owner's language.

**Q25 Git and updates** - a) private repository, a ready ZIP per version, installed with approval b) a plus update notices in wp-admin c) automatic deploy d) local Git only. Recommend a. Also ask who owns the repository.

## Dependencies

| Answer | Effect |
|---|---|
| Host is not LiteSpeed | LiteSpeed hooks do nothing and do no harm; plan caching separately |
| Q1 = b or c | a text comparison for the owner is required |
| Q2 = c | block theme, see theme-architecture.md |
| Q3 = a | skip Q12 to Q14 |
| Q4 = a or d | skip Q16 to Q19 and phase 5 |
| Q4 = c | no cart or checkout; the quote button opens the form |
| Mode 1 (new site) | skip Q1, Q6, Q7, Q21, Q22 and the audit; ask N1 to N3 from new-site.md |

## Fast mode

If the user says "fast" or "all recommended", send one message: the profile, every assumption, and only the questions with no safe default. Then go to the plan.
