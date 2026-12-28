# SEO parity

The theme goes onto the same WordPress install, so URLs, Rank Math or Yoast data, sitemap and redirects stay put. The risk is in what **Elementor or the old theme** produced.

- **FAQ schema:** rebuild it from the FAQ fields and add it to the SEO plugin's graph (`rank_math/json_ld` or `wpseo_schema_graph`), not as a second script. It must match the visible questions.
- **Automatic descriptions:** pages without a custom one read the old `post_content`. Write descriptions for them.
- **Content score and WordPress search:** both read `post_content`, not fields. Decide in the plan: extend search, or sync plain text into `post_content` after launch.
- **H1:** one per page, the page title when the field is empty.
- **Tracking code:** move anything that lived in Elementor Custom Code before launch.
- **Headings and alt text:** keep the hierarchy and Media Library alt text.

## Paged archives

Rule: page 2 and later of every listing (categories, tags, products, shop, blog, authors) is `noindex, follow`, and its title carries the page number. Page 1 stays indexed. Both come from the SEO plugin, not from theme code.

With Rank Math:

- **Robots:** turn on Titles & Meta → Misc Pages → **Noindex Subpages** (`titles.noindex_archive_subpages`, off by default). It acts on every `is_paged()` request and leaves `follow`. Do not add a second robots tag or a `wp_robots` filter. If one listing must differ, use `rank_math/frontend/robots`.
- **Titles:** every title template of a listing keeps `%page%`, as in `%term% %page% %sep% %sitename%`. It prints nothing on page 1 and the separator with "Page N of M" later. A custom SEO title on a term, the shop page or the posts page replaces the template, so it needs `%page%` too. In other languages check that the words are translated.
- **Expected side effect:** on a noindex page Rank Math also drops canonical and rel prev/next. Do not add them back.
- Keep the `<h1>` as the archive's name.

In the theme: paginate with `the_posts_pagination()` or `paginate_links()`, so the links are real `<a href>` addresses, on the main query, so `is_paged()` is true. A custom query that pages on its own breaks the rule above and can answer 404. "Load more" buttons keep those links underneath.

Google may in time stop following links on a page that stays noindex, so every post and product must also be reachable from the sitemap or from internal links.

Changing the setting or the templates changes the live site: list it in the plan and do it at launch. It shows up as a robots and canonical difference in the before/after comparison; that difference is chosen, not a defect. Yoast uses other settings; check its output the same way.

## Before and after

Before launch record for every published URL: status, title, description, canonical, robots, H1, schema types. Compare after launch, then watch 404s and Search Console for some weeks.
