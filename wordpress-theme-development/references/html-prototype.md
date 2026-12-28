# HTML prototype first

Every theme starts as static HTML pages that the owner approves. PHP work begins only after that, and the approved pages are the reference for it.

## Two design choices for an existing site

| Choice | Prototype |
|---|---|
| **Keep the old design** | reproduce today's look with clean new HTML and CSS; list every small improvement (contrast, spacing, speed) for approval |
| **Change the design** | new look from design files, references or a proposal; content and URLs still come from the old site |

A new site (mode 1) uses the second.

## Pages to build

Build only those the site needs, using a real page of the old site as the sample.

| File | Template |
|---|---|
| `index.html` | home |
| `about.html` | about |
| `contact.html` | contact, with the form and its error and success states |
| `services.html`, `service.html` | service list and single service |
| `post.html` | single article, with comments if on |
| `category.html` | post category or blog archive, with pagination |
| `search.html`, `404.html` | search results and not found |

WooCommerce sites also need:

| File | Template |
|---|---|
| `product.html` | single product, simple and variable, out of stock |
| `product-category.html` | product category or shop, with filters, sorting and empty state |
| `cart.html` | filled and empty cart, coupon, notices |
| `checkout.html` | fields, shipping, payment, errors |
| `login.html` | login, register and lost password, as the site allows |

Header, footer, menus and buttons are identical on every page.

## Capturing the old design

- Screenshot each page at 375, 768 and 1440, including open menu, popups and hover states.
- Measure, do not estimate: run `scripts/measure-page.js` (tools.md) on the old page at 1440 and 375. It gives the sections in order and the computed font, size, colour, position and pictures of every text and image. Take the font name exactly as computed; `Playfair` and `Playfair Display` are different fonts.
- Build from what is rendered, not from the extracted text alone. The text list does not show background pictures, card proportions, hover texts, carousels, badges or pictures added by CSS.
- Use the original picture files under their original names.
- Write new, semantic markup. Do not copy builder markup, its CSS or its scripts.
- Reuse fonts, images and icons only if the owner has the right to them; do not copy a commercial theme's code.
- View cart, checkout and account states on staging or a local copy. Never place orders on the live site, and never put real customer data in a prototype.

## Rules

- Plain HTML with CSS and JS in files, no build step, already split into base, component and page files (code-structure.md) so they move into the theme as they are. No inline CSS or JS. Already follow performance.md and the accessibility rules.
- Real text in the chosen language, correct direction, responsive.
- For WooCommerce pages keep its standard class names and structure where possible, so the theme can style the default templates instead of overriding them.
- The prototype forms send nothing.

## Check before showing it

When the old design is kept, the owner compares every section with the live site. Find the differences first:

1. Measure the prototype at the same widths and run `wctCompare`. Every missing text, picture or background and every different font or size is fixed or goes on the list of intended changes.
2. Look at old and new side by side, **section by section, on every page type**, not only the home page. Include open menu, hover and carousel.
3. Repeat at 375 wide. Pages that share a template: check the one with the most and the one with the fewest sections.
4. Tell the owner which pages were compared by eye, which only by script, and which not at all.

Do not ask for approval while known differences are unlisted.

## Approval

Show the pages in a local preview, with old and new side by side when keeping the design. After approval, derive the field table from them, giving every visible text a home (theme-settings.md); later visual changes are made in the prototype and the theme together.
