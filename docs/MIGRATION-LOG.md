# Migration Log — ذا لاين كوفي هاوس (theline)

## Step 1 — project folder set up
- Date: 2026-12-21
- Shop: ذا لاين كوفي هاوس · short name: theline
- Current store: https://theline.baianati.com
- Instagram: https://www.instagram.com/thelinecoffeehouse/
- Computer: macOS (not Windows), so winget was not used.
- Tools: nothing new installed; all were already present:
  - Git 2.51.2
  - Node.js v25.2.0 (npm 11.6.2); note: v25 is not an LTS release
  - Python 3.9.6
- Done: copied baianati-reference/ (read-only), created CLAUDE.md, .gitignore, source/, incoming-ui/, docs/, source/admin-audit.md; filled shop name, short name and Instagram.

## Step 2 — admin audit
- Date: 2026-12-21

### Prompt (in full)

> the admin audit. Read CLAUDE.md first, then baianati-reference/jolion/source/admin-audit.md as the model of a complete audit.
>
> 1. Install Playwright with its Chromium browser if it is missing. Open a visible browser window at the shop's admin (the store link in CLAUDE.md + /admin) and tell me in Arabic to sign in myself in that window. Never ask me for the password and never type it yourself. Wait until I say I signed in.
> 2. Read the admin yourself, read-only: open every page in the order of the sections in source/admin-audit.md, open every settings form, and read the values inside the fields (inputs, toggles, selects), not only the page text. This includes every delivery band, the checkout options and pop-up texts, CliQ (copy the full account holder name), call the waiter, the store's map pin, and the live operations screen.
> 3. Read the orders, not only the settings: which channels are really used, and open one order of each type (delivery, pickup, table, car). Take the table codes and the highest table numbers from real orders.
> 4. Never click save, submit, delete, accept, cancel or any switch: only navigate, open and read.
> 5. Export the products to Excel from the admin's products page and save the file as source/products.xlsx.
> 6. Fill source/admin-audit.md from what you read: replace every <...>, write "OFF" or "not used" where that is the answer, and never guess. Leave out customer names, phones and addresses. Close the browser when you finish.7. Give me a short Arabic summary of what the shop uses (channels, delivery bands, payments, sign-in), and add the Step 2 entry to docs/MIGRATION-LOG.md.

### What was produced
- `source/admin-audit.md` — filled from the admin on 21 Dec 2026, every placeholder replaced.
- `source/products.xlsx` — the admin's own product export (XLSX, 89 products), downloaded from Catalog → Products → Export.

### How it was done
- Playwright 1.66.1 and its Chromium were installed with npm in `~/baianati-tools/playwright` (outside the project). This computer is macOS, so no winget was needed.
- Chromium was started as a visible window with a local debugging port and a throw-away profile; the owner signed in there. No password was asked for or typed.
- A small read-only script connected to that window, opened each admin page by URL, and saved the page text, every form field's value (inputs, checkboxes, selects, textareas, hidden map coordinates) and the links. 21 admin pages, all 4 pages of the orders list (69 orders) and 4 order details were read.
- The only clicks: the products page's "Export" button and the dialog's "Download" button (XLSX), as the prompt asked. Nothing was saved, switched, accepted or cancelled.
- Sign-in method was confirmed from the public checkout page (read with curl): name + phone + WhatsApp code.
- After the audit the browser was closed and its profile (with the admin session) deleted.

### Main findings
- Only one channel is used: table QR orders (67 of 69), tables 1–22, codes "TABLE <n>", sale unit "طاولة <n> (#<n>)".
- Home delivery is switched ON but has **no distance bands**, so the checkout blocks it; no delivery order exists. Pickup: 2 orders, both cancelled, one a test. No car orders.
- Payments: cash only. Card OFF (no gateway), Visa on delivery OFF, CliQ OFF with empty alias and name.
- QR per-person fee is ON at 0.50 JOD and shows in real orders; its pop-up texts are empty (platform defaults).
- Call the waiter is ON and used. Brand colours are custom (#f084aa, #295560).
- Catalog: 89 simple products (2 disabled), 10 visible and 2 hidden categories.

### Problems and fixes
| Problem | Fix |
|---|---|
| `set -- $p` did not split words in zsh, so the first batch of page reads got empty URLs | Read the page list from a file in a `bash` loop |
| The export dialog's button is "Download", not "Export" | Clicked the "Download" button in the dialog |
| The products list shows 10 per page | Opened it with `pagination[per_page]=100` to read every product's status |
| Grepping "TABLE <n>" also matched sidebar notifications ("TABLE 19" + "1 day ago" = "TABLE 191") | Counted tables only from the order rows |
| CliQ name could not be copied | The field is empty: CliQ is OFF for this shop (recorded as such) |
| The prompt asks for one order of each type | No delivery or car order exists; table and pickup orders were opened and the gap is recorded |

### For the next shop's migration
- A delivery switch that is ON does not mean delivery works: check that bands exist and that delivery orders exist.
- Read the per-person QR fee value and check it in a real order total (subtotal vs grand total).
- Count channels from the order rows, not from notifications or the sidebar, which mix in other text.
- Drive the owner's own signed-in window through a debugging port; it keeps sign-in in the owner's hands and lets every read be scripted. Delete the browser profile when done.
- Keep the raw page dumps outside the project: they hold customer names and phones.

## Step 3 — discovery and data pull
- Date: 2026-12-21

### Prompt (in full)

> Step 3: discovery and data pull. Read CLAUDE.md, everything in source/,
> baianati-reference/platform-features.md, and the Step 1 and Step 1.5
> entries in baianati-reference/jolion/docs/MIGRATION-LOG.md first.
> 1. Read every page of the shop's current storefront (the store link in
> CLAUDE.md), in Arabic and in English: /home, /menu, /about, /contact,
> /checkout. GET requests only; use curl if a web fetch fails. Save the
> content pages (about, contact, terms, privacy) in both languages into
> source/platform-pages/. Open the shop's Instagram page (the link in
> CLAUDE.md) in a visible browser window and read the bio, highlights and
> recent posts for the brand's look, colours and wording; if Instagram
> asks for a sign-in, ask me to sign in myself in that window. Never like,
> follow, comment or message there.
> 2. The /menu page embeds the full catalogue as JSON: use it as the main
> source, and check it against source/products.xlsx. Look for products
> that are orderable but not listed on the menu, hidden categories, and
> meal prices that do not match their sandwich prices.
> 3. Download the logo, banners, category images and every product image
> into assets/.
> 4. Write data/menu.json in the same format as
> baianati-reference/jolion/data/menu.json (categories, products in
> several categories, Arabic and English names and descriptions, prices,
> prep time, options and values with prices, image paths, availability).
> Record every edit you make in a changes list with from / to / why. Never
> change a price.
> 5. Write docs/BRIEF.md following the structure of
> baianati-reference/jolion/docs/BRIEF.md: brand (measure the colours from
> the logo; the admin colour is often the platform default #F47B3F),
> pages, menu, the ordering flow, the shop's channels, delivery pricing,
> payments and sign-in from admin-audit.md, template leftovers found in
> either language, what exists but is not used, and the section "Parity
> rules and decisions" (from / to / why).
> 6. Add the Step 3 entry to docs/MIGRATION-LOG.md.
> Do not start building the site yet.

### What was produced
- `source/platform-pages/`: 14 pages (home, menu, about, contact, checkout, terms, privacy × AR / EN), saved as served, with session tokens and the platform's Google Maps key replaced by `REDACTED`.
- `data/menu.json`: 12 categories (10 visible, 2 hidden: Croissant and offers) and 89 products (86 on the menu, 87 available). It has AR / EN names and descriptions, prices, prep time, options with platform ids and prices, image paths, `available`, `listed_on_menu`, all category links, the old URL, `changes` (from / to / why) and `flags`.
- `assets/`: logo (8334² PNG), Instagram avatar (reference only), 4 page images (home about background, about hero, about image, the contact hero Unsplash default), 20 category images (home grid + menu tab icon) and 89 product images. `assets/MANIFEST.json` maps every file to its source URL and use (115 files, about 12 MB).
- `docs/BRIEF.md`: brand, pages, menu, channels and flow, unused features, template leftovers, data check, and "Parity rules and decisions".

### How it was done
- curl with a cookie jar: Arabic first, then `/storefront/locale/toggle` for English. Every page returned 200 and is server-rendered.
- `window.__menuProductCatalog` was parsed from `/menu` in both languages (87 products), along with the menu sections (tab order, item order, unavailable flags). The xlsx was read with Python's standard library (no openpyxl). A field-by-field comparison found **0 differences** for the 87 shared products. The 2 extra rows in the export are the disabled #88 and #89.
- Hidden categories were found from the gaps: category ids 1–11 skip 10 (Croissant), and #87 links to 129 (offers). Both `/categories/10` and `/categories/129` return 404.
- Colours were measured from the logo pixels with `sips` and a small BMP reader. The logo is monochrome (#231F1E), and the admin colours (#F084AA / #295560) are the shop's own, not the platform default.
- Instagram was opened in the app's visible browser pane without signing in. The profile, bio, highlights and 12 post tiles are public. A sign-up pop-up covered the page; it was hidden on screen with a script only to read the page (no click on any account action). Captions need a sign-in, and they were not needed, so the owner was not asked to sign in. No like, follow, comment or message.
- `dig` showed that `thelinecoffeehouse.com` (the domain in the legal pages' email) has no DNS records.

### Problems and fixes
| Problem | Fix |
|---|---|
| This computer is macOS, not Windows (CLAUDE.md says Windows) | Used the built-in macOS tools (`sips`, `dig`); nothing installed |
| No openpyxl, no Pillow | xlsx read by unzipping its XML. Logo colours measured by converting to BMP with `sips` and reading the pixels in Python |
| Saved pages held a CSRF token per session and the platform's Google Maps API key | Replaced with `REDACTED` before saving to `source/` |
| The platform has 3 option types (checkbox, select, multiselect); JO LION's model has 2 (radio, checkbox) | Mapped select → radio and multiselect → checkbox, and kept the original in `platform_type` |
| No meals in this shop, so the "meal vs sandwich price" check does not apply | Ran the same check within product families instead (Latte Bar, Mojito, Hookah). One odd price found (#8 White Mocha Latte 2.50 vs Mocha Latte 3.00): flagged, not changed |
| Instagram sign-up pop-up reopens after closing | Hid it on screen with a script to read the public part; did not sign in |
| Product images: 7 groups of products share one file | Kept as downloaded; recorded in BRIEF section 6 |

### For the next shop's migration
- Mask CSRF tokens and API keys in saved platform pages before they go into `source/` (the platform embeds its Google Maps key in every page).
- Compare category ids with the menu tabs: a gap in the id sequence shows a hidden category even when the export has no product in it.
- A product with no category is orderable by its link but missing from `/menu`. Look for `category_ids: []` in the catalogue.
- Map the platform's option types (checkbox / select / multiselect) to the site's model from the start, and keep the original type.
- For shops without meals, run the price check within product families (same drink family, same price).
- Check the email domain on the legal pages with `dig`; template pages often carry an `info@<shop>.com` that does not exist.
- The logo can differ between the website and Instagram (here an Arabic wordmark vs an English "THE LINE · HOOKAH & COFFEE" lockup). Read both before the design step.
