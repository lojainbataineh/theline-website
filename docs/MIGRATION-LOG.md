# Migration Log — ذا لاين كوفي هاوس (theline)

## Shop signature

What changes from one shop to the next, in the placeholders of Baianati's migration protocol (JO LION worked example, 28 Dec 2026). Reusable prompts in this log use these placeholders. Values come from source/admin-audit.md, docs/BRIEF.md and docs/DESIGN.md; "open" means no source answers it yet.

| Placeholder | The Line |
|---|---|
| {SHOP_NAME}, {SHOP_NAME_AR} | The Line Coffee House (lockup "THE LINE · HOOKAH & COFFEE"), ذا لاين كوفي هاوس; short name theline |
| {SHOP_TYPE}, {CITY} | Coffee house with hookah, Irbid (Al-Madina Al-Munawara St, opposite JO LION Burger) |
| {OLD_URL} | theline.baianati.com |
| {LOGO} | assets/brand/logo.png: Arabic wordmark «ذا لاين», heavy rounded sans, monochrome, crossed by a thin diagonal line. Brand lockup is the Instagram one (stand-in SVG; the vector is still open) |
| {BRAND_COLOURS} | ink #141212, red #CE1126, green #007A3D, paper #F4F2EE, concrete #C8C8C8 (DESIGN.md §3; Option C look on the storefront). Admin pink #F084AA and teal #295560 not used |
| {CHARACTER} | Open (none so far; "none" is an answer) |
| {COUNTRY}, {FLAG} | Jordan; the flag colours already run through the logo's crossing line |
| {LANGUAGES} | Arabic (Jordanian, RTL), English |
| {TONE} | Warm, welcoming, playful; «منورنا» |
| {CURRENCY}, {TIME_ZONE} | JOD, 2 decimals, د.أ; Asia/Amman |
| {CHANNELS} | Table QR at sales units (tables 1–22; 67 of 69 orders), pickup from the branch. Home delivery OFF at launch (no bands on the platform); street units built, none set up |
| {PAYMENTS} | Cash only. Card, Visa on delivery and CliQ built but OFF, as on the platform |
| {QR_PERSON_FEE} | 0.50 JOD per person on table orders, people count asked in the QR pop-up (new placeholder: JO LION has it OFF) |
| {DELIVERY_BANDS} | None (delivery OFF at launch); shop pin 32.538234, 35.865936 |
| {DELIVERY_MIN_ORDER} | None (optional setting «الحد الأدنى لطلب التوصيل», JOD 0–100; counts the items after offers, before the fee and rewards) (new placeholder) |
| {TEST_BANDS} | 0–3 km 1 JOD, 3–7 km 2 JOD: on the local database only, for testing; not the shop's (new placeholder) |
| {GUIDE_TEMPLATE} | Baianati's brochure template, `~/Desktop/baianati-guide-template.pdf` (6 pages, A4): read only, never copied into the repo (new placeholder) |
| {GUIDE_FONT} | IBM Plex Sans Arabic (OFL, already in `app/assets/fonts`), embedded; the template's Janna LT is a commercial font and is not installed (new placeholder) |
| {HOURS} | 09:00 to 02:00 every day (the end runs past midnight), Asia/Amman, stop orders 0 minutes before closing; from the Instagram bio, **not confirmed by the shop**; set in «ساعات العمل» |
| {TIMES} | 5 minutes on every product today; default item time 5, 3 minutes per km, handover 5 (settings «أوقات الطلبات»); busy mode adds its minutes |
| {LOYALTY} | Points by amount paid, every 5 JOD = 1 point by default, OFF at launch (BRIEF 8.12) |
| {POINTS_REDEEM} | «تبديل النقاط» OFF at first; default way every 1 point = 0.250 JOD, no limits; rewards stay on (BRIEF 8.17) |
| {LEGAL_KEEP} | Orders 5 years, contact messages 1 year, sessions 2 hours idle (BRIEF 8.13) |
| {DATA_LAW} | Jordan's Personal Data Protection Law No. 24 of 2023 |
| {RETURNS_POLICY} | Cancellation and refund policy on its own page (/refund-policy) since 2026-12-30: free cancel before acceptance; wrong, missing or faulty items replaced or refunded within {COMPLAINT_TIME}; shop cancellations refunded in full; cash refunds at the shop, card refunds within {REFUND_DAYS} working days; no refund for a change of mind after preparation (BRIEF 8.13). Until then: no returns or exchanges except a wrong or faulty item |
| {COMPLAINT_TIME} | Not decided yet: how long after receiving an order the customer may report a wrong, missing or faulty item (the shop fills it in the admin) (new placeholder) |
| {REFUND_DAYS} | Not decided yet: working days for a card refund, once card payment is active (the shop fills it in the admin) (new placeholder) |
| {REFUNDS_LINK} | «سياسة الإلغاء والاسترجاع» / "Cancellation and refund policy" (new placeholder) |
| {ORDERS_PER_MONTH} | 11 in 30 days (105.50 JOD, average 9.59 JOD); 69 since 21 Jun 2026 |
| {NOT_ACTIVE_YET} | WhatsApp code sign-in, home delivery and the map, online payment, discount codes: the user guides mark them «غير مفعّل بعد» / "not active yet" (new placeholder) |
| {SITE_URL} | https://theline.baianati.com (the shop keeps this address for now; the website QR code holds it) |
| {PRODUCTS_ICON} | A coffee cup (coffee house) |
| {PACKAGE_ID} | com.baianati.theline.dashboard |
| {SENDER_AND_KEYS} | Firebase: done (app file in place; FIREBASE_CREDENTIALS line in .env). GitHub private repo: done. Release signing key: done. Google Cloud key (Maps JS, Places New, Routes), WhatsApp sender, domain: open |
| {INBOX_CHANNEL}, {INBOX_SOUND} | `theline_inbox`, `theline_inbox.wav`: E6 then A6, 1.0 s, level 0.55, made by `docs/tools/make-inbox-sound.py`; owners only (new placeholder) |
| {REPLY_SUBJECT}, {REPLY_GREETING} | "رد من ذا لاين \| Reply from The Line"; «مرحباً {name}، معك ذا لاين كوفي هاوس.» / "Hello {name}, this is The Line Coffee House." (new placeholder) |
| {RATINGS_ON_ABOUT} | 6: how many approved ratings «نبذة عنا» shows, the ones approved last (new placeholder) |
| {GITHUB_REPO} | lojainbataineh/theline-website, branch master; public since 2026-12-30 (new placeholder) |

Step map, this log's numbering → the protocol's: 1–3 → 1 and 1.5 · 4 → 2 (2b, 2c) · 5 → 3 · 6 → 4a · 7 → 4b · 8, 9 → 5 · "New UI: Option C" → 6 · the app's side menu → 7. Still to do: 10b, 8, 9, 10, Local running.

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

## Step 4 — design direction and clickable prototype
Date: 21 Dec 2026.

### Prompt
> design direction and a clickable prototype. Read CLAUDE.md, docs/BRIEF.md, data/menu.json, assets/, baianati-reference/platform-ux.md, and the Step 2, 2b and 2c entries in baianati-reference/jolion/docs/MIGRATION-LOG.md first.
> 1. Save the shop's live /menu and /checkout pages (Arabic, and English through the locale toggle) into source/platform-pages/, GET requests only; never submit anything there. Read their markup, CSS and inline scripts, and port the behaviour, not only the look: scroll-spy thresholds, the click lock after a tab tap, what + and − do, what is counted, and the exact wording.
> 2. docs/DESIGN.md: colours and fonts from the shop's logo and Instagram, type scale, buttons, cards and motion rules.
> 3. docs/STORYBOARD.md: the home-page scenes with Arabic and English text, buttons and where they go, following baianati-reference/jolion/docs/STORYBOARD.md. Use only real items, options and channels; check which items have options before planning a "build your item" scene. The final scenes, videos and motion come ready in the UI package.
> 4. A clickable prototype in prototype/, built like baianati-reference/jolion/prototype:
>    - index.html: the home page rendered from data/scenes.json (same format as baianati-reference/jolion/data/scenes.json). If a UI package is already in incoming-ui/, map it in as CLAUDE.md says; otherwise use the structure and GSAP ScrollTrigger motion of baianati-reference/jolion/prototype/index.html, with this shop's texts and poster images from assets/;
>    - menu.html: the platform's menu UX (sticky category tabs with images, all categories on one page, scroll-spy, list cards whose + turns into − 1 +, item sheet, floating cart bar);
>    - checkout.html: the platform's two steps with the shop's real channels and payment methods.
>    Keep the story and the ordering pages separate, with one shared cart and sheet module. Animate dialogs with CSS, never with GSAP. Check fixed bars (header, table bar, cart bar) on a 375 px wide screen.
> 5. Record every small difference from the platform in docs/BRIEF.md (from / to / why).
> 6. Check it once on phone and desktop sizes in a visible window (deep video testing waits for the UI package), then add the Step 4 entry to docs/MIGRATION-LOG.md.
> Do not create the Laravel project yet.مدير المشروع قرر: نعتمد شعار إنستغرام الأحمر والأخضر، ونشيل نصوص من نحن الجاهزة.

(The last line, from Baianati's project manager: "adopt the red and green Instagram logo, and remove the ready-made About texts.")

### Produced
- `source/platform-pages/`: the `/menu` and `/checkout` pages (AR and EN) were already saved on the same day in Step 3 (GET only, tokens masked). They were reused, not fetched again, and set read-only (`chmod 444`). Their inline scripts were read for the behaviour listed in BRIEF 8.5.
- `docs/DESIGN.md`: Instagram lockup palette (red #CE1126, green #007A3D, ink, paper, concrete), measured sources and contrast ratios, Alexandria + Archivo Black, type scale, components, photography and motion rules.
- `docs/STORYBOARD.md`: 7 scenes, 47 beats, AR / EN copy, buttons and targets, the options check, copy rules (no About texts), channels.
- `data/scenes.json`: the same format as JO LION's; every product and category id is checked against the menu at load.
- `prototype/`: `index.html` (story), `menu.html`, `checkout.html`; `shop.js` is the one shared module (cart, item sheet, table session, people count, call waiter, toast, language); `menu.js`, `checkout.js`, `app.js` per page; `styles.css`; `data.js` (built from `data/menu.json` by `tools/build-data.py`); images by `tools/build-images.py` (89 product photos 3.7 MB, category circles, scene posters; prototype total 4.5 MB). Dialogs use CSS keyframes only; GSAP runs only the story.
- `docs/BRIEF.md`: 8.2 brand colours, logo and About texts rows (PM decision); 8.5 rewritten with the platform behaviour kept and 14 differences (from / to / why).
- `.claude/launch.json` for the browser pane.

### Decisions
- Colours: pink / teal → Instagram red / green (PM decision). The 150 px Instagram image blurs the green (#478067 measured); the flag green #007A3D was used since the crossing line in the lockup is the flag.
- Logo: no vector of the lockup exists, so an inline SVG stand-in is drawn in `shop.js`; the shop's designer should send the real file.
- Build scene: no item has burger-style toppings; the Spanish Latte's free Extras (Hazelnut, Caramel, Vanilla) plus two real desserts are the choices.
- Delivery is OFF at launch, so its card is hidden everywhere and comes back from the setting.
- People-count pop-up: the platform's default text cannot be read without a live table session; a placeholder is used and marked "to confirm" in BRIEF 8.5.

### Checks (browser pane, 375 × 812 and 1440 × 900)
- Story: all 7 scenes forward and back; build chips and add-ons (3.00 → 6.00), add to bag puts the latte with Caramel and the Tiramisu in the cart; cart bar and badge follow.
- Menu: scroll-spy correct for all 10 sections down and up, "All" at the top; tab taps land 0 px from the sticky line; plain "+" turns into − 1 +; Black Eye (stock 1) stops with the max message; Turkish Coffee blocks "Add" until sugar is chosen; Red Bull with a flavour shows 3.50.
- Table session (`?table=7&source=qr`): people pop-up, green bar with the 30-minute timer, call-waiter modal, bars stack without overlap (table bar bottom = tab bar top = 116 px).
- Checkout: table order 9.50 + 2 × 0.50 = 10.50, the same pattern as the shop's real orders; English pickup order on desktop 8.00 with no per-person rows; cash chosen, online disabled; success screen; cart emptied.
- Item sheet is a centred dialog on desktop. No console errors.

### Problems and fixes
| Problem | Fix |
|---|---|
| `preview_start` with a python command failed: macOS blocks python started by the app from reading the Desktop folder (PermissionError) | Ran `python3 -m http.server 8765` from the shell; `launch.json` holds only the URL, so the pane attaches to it |
| No Pillow / ImageMagick on this Mac (CLAUDE.md expects Windows) | `sips` for resize and crop; colours read from a BMP export in Python |
| `build-images.py` upscaled the 960 px café photo | Resize only when wider than the target |
| Product photos carry a small sparkle mark at the bottom right | Crop the landscape studio shots to 1270 × 700 before resizing; originals untouched |
| With items in the cart, the "prototype" label grew into a tall white strip on phones | The phone rule now also wins over the `.has-cart` rule |
| The toast wrapped into two lines | `width: max-content` with a max width |
| «طاولة 7 (#7)» showed as "(7#)" in Arabic | The number is wrapped in LRI / PDI marks |
| "V60" at the start of an Arabic sentence moved the full stop | Reworded the line so it starts with Arabic |
| Tapping "All" let the spy switch to the first category | Land 28 px higher (JO LION's fix) |
| The browser pane was hidden (the user followed remotely), so timers ran slowly and the first spy test misread | Re-ran with longer waits; results above are from the slow-timer run |

### For the next shop's migration
- Read the Instagram lockup and the website logo before any colour work, and ask early for a vector file; a 150 px avatar is not enough for a logo.
- Plan for a test table link from Baianati before Step 4: the people-count and other QR-only texts are rendered only inside a live table session.
- Wrap any "#n" or Latin word inside Arabic UI strings in LRI / PDI (or `<bdi>`) from the start.
- Test the fixed bars with items already in the cart: the `.has-cart` rules change positions.
- If the browser pane may be hidden, give timer-based checks (spy lock 1100 ms, scroll end 140 ms) generous waits.
- On macOS, run the static server from the shell, not through `preview_start` with a command.


## Step 5 — Laravel storefront

### Prompt (in full)
> build the real storefront in Laravel. Read CLAUDE.md, docs/MIGRATION-LOG.md and the Step 3 entry in baianati-reference/jolion/docs/MIGRATION-LOG.md first. Baianati approved the prototype.
> 1. Install what this Windows computer is missing: PHP 8.3+, Composer and MySQL. Run a project-only MySQL on a free port (Docker if it works here, otherwise the simplest local option) and record the port in .env and the log.
> 2. Create the Laravel project in site/ with the same structure as baianati-reference/jolion/site: config/shop.php for the shop's facts, the shop:sync-data command as the one way from data/ and assets/ into the site, Tailwind, Alpine.js, Livewire and GSAP. JO LION's shop:sync-data makes the web images with macOS sips; here make them with PHP (GD or Intervention Image). Install Laravel Boost. Keep committing to the git repository at the project root.
> 3. Catalogue: migrations, models and a seeder from data/menu.json (products in several categories, option groups and values with prices, availability, prep time, Arabic and English); copy the images from assets/.
> 4. Pages from the approved prototype, built like baianati-reference/jolion/site: home with the scroll story from data/scenes.json, menu (platform UX), item sheet, cart kept in the session, about, contact, terms, privacy with the shop's real texts. Arabic RTL by default with an English switch. Keep the platform's paths (/home, /menu, /checkout, /about, /contact, /product/…) so old links and QR codes keep working.
> 5. Checkout as "check, then review": its screens and every channel rule the shop uses (delivery bands, pickup, table and street units from /?table=…&source=qr), stopping before an order is saved.
> 6. Load each page once in a browser before writing tests. Feature tests for the menu, cart totals and delivery fees; check every page on phone and desktop sizes.
> 7. Commit, and add the Step 5 entry to docs/MIGRATION-LOG.md.
> Do not deploy anything, and never send anything to the live site.

### Produced
- **Machine:** this computer is macOS, not Windows. Already present: Homebrew PHP 8.4.14 (gd, pdo_mysql, mbstring, zip, exif, bcmath), Composer 2.9.1, Node 25, Docker Desktop 28.
- **Database:** project-only MySQL 8.4 in Docker.
  - Container `theline-mysql` on **127.0.0.1:3308**, volume `theline-mysql-data`, utf8mb4_unicode_ci, restarts with Docker.
  - Databases `theline` (site) and `theline_testing` (tests); user `theline`.
  - Passwords live in `~/baianati-secrets/theline/local-mysql.env` (mode 600) and in `site/.env` only.
- **`site/`:** Laravel 13.48, Livewire 4 (with Alpine), Laravel Boost 2.11, Tailwind 4 (Vite plugin), GSAP 3.15 from npm. The structure follows JO LION's site:
  - `config/shop.php` holds the shop's facts: contact, hours, map pin, delivery (OFF, no bands), pickup, sales units (22 tables, 30-minute session, 0.50 per person, call waiter), payments (cash only) and note limits.
  - `php artisan shop:sync-data` is the only way from `data/` and `assets/` into the site. It copies `menu.json` and `scenes.json` and makes 113 web images with PHP GD (`App\Shop\WebImage`), 2.7 MB.
  - Catalogue tables (migrations, models, factories and seeders): 12 categories, 89 products, 35 option groups, 119 values, 89 category links, 22 sales units. Platform ids and slugs are kept.
- **Pages** (Blade, ported from the prototype): `/home` (scroll story from `scenes.json` via `App\Shop\Story`, then the menu teaser), `/menu` (platform UX), item sheet, `/about` (facts only), `/contact` (Livewire form saves to `contact_messages`), `/terms` and `/privacy` (the shop's own texts, fixed as in BRIEF 8.2).
  - Arabic RTL by default; `/locale/en` and the platform's `/storefront/locale/toggle`.
  - Old links redirect: `/`, `/product/{slug}`, `/categories`, `/categories/{id}` and `/manage-branches`.
  - The QR table session is captured on any page from `?table=…&source=qr`. It brings the green bar with the timer, call the waiter and the people-count pop-up (`POST /table/people`, 1–99).
  - The cart lives in the session (`App\Shop\Cart`); prices and stock always come from the database.
- **Checkout** (Livewire), "check, then review":
  - Step 1 is the cart with the order summary. In a QR table session it adds the per-person rows and an «تعديل» link.
  - Then the sign-in sheet (name + phone; WhatsApp code later).
  - Step 2 holds the method: pickup; delivery cards and the address sheet with band fees only when the setting is on; or the table / street unit, where street units require car type and colour. Then notes (500), coupon (always refused: the shop has none) and payment (online shown as not available, cash).
  - "Confirm and pay" checks everything, then shows a review that says nothing was saved or sent. No order table exists yet.
- **JS:** `resources/js/shop.js` (cart calls, item sheet, note modal, cart bar, toast, table timer, waiter modal, people count), `menu.js` (scroll-spy and card steppers on server-rendered sections), `story.js` (GSAP ScrollTrigger story engine). Dialogs animate with CSS only.
- **Tests:** 64 PHPUnit feature tests, 475 assertions, all passing, on MySQL `theline_testing`:
  - `MenuTest`: seeded catalogue = `menu.json`; platform order; hidden categories; #88 / #89; #1 Latte; English.
  - `CartTest`: database prices, options, required and single-choice groups, foreign values, merge rules, note limit, stock cap, plain-line minus, price change, unavailable items.
  - `DeliveryPricingTest`: sample bands, boundaries, and no bands means blocked.
  - `CheckoutTest`: sign-in, pickup review, delivery off, delivery with bands, address fields, table per-person fee, the 1–99 limit, no fee without `source=qr`, street car details, unknown code, coupon, card, note limit, line changes.
  - `PagesTest`: every page in both languages, real texts, story, old links, QR capture and the pop-up once per scan, loose table codes, `/order/pickup`, contact form.
- **Other files:** `.claude/launch.json` entry `site` (PHP server with 4 workers); BRIEF 8.6 (Step 5 decisions).

### Checks in the browser pane (before the tests)
- **Home (desktop):** the story renders all scenes. The build scene adds caramel and cheesecake (3.00 → 6.50), and "add to bag" puts both lines in the server cart; the badge, cart bar and toast follow.
- **Table 7 QR:** the people pop-up opens once, the count is set to 3, then the green bar shows the timer and call the waiter.
- **Menu:** first-section cards are correct; the plain item "+" gives − 1 +; Black Eye stops at stock 1 with the platform message. The item sheet shows options and the prep time, and `#cat-9` lands on Hookah with its tab active. The old #1 Latte link opens its sheet.
- **Checkout:** 3 × 0.50 = 1.50 and «تعديل» to 2 gives 1.00 (total 11.00). A wrong phone shows the error. The coupon is refused. The review lists the table, people, items, note, cash and 11.00.
- **Phone (375 × 812):** home, menu, checkout, about, contact and the phone menu. Desktop (1211 px pane): home, menu, checkout, terms, about, contact and the waiter modal. No console errors.

### Problems and fixes
| Problem | Fix |
|---|---|
| CLAUDE.md says Windows; the machine is macOS | Used the installed Homebrew PHP and Docker; recorded in BRIEF 8.6 |
| Port 3306 taken by another local MySQL | Project MySQL in Docker on 3308 |
| Docker daemon not running | Started Docker Desktop, waited for the daemon |
| `source` of the secrets file left `DB_PASSWORD` empty in `.env` | `set -a; source …; set +a`, then wrote `.env` |
| No `timeout` command on macOS for `boost:install` | Ran it with `< /dev/null` |
| Seeder: "option_group_id cannot be null" for #88 / #89 (options without ids in `menu.json`) | Groups and values without ids are matched by product and position; those products are seeded last |
| `range(1, 0)` gives `[1, 0]` in PHP, so 0 street units seeded one | `for` loop |
| Header "Build your latte" jumped to 2 % of the scene, where the panel is still faded and ignores taps (same in the prototype) | Jump to 13 % |
| `/menu#cat-9` sometimes left "All" active: the browser's own anchor jump landed after ours | Jump again on `load` |
| `php artisan serve` handles one request at a time, so 89 lazy images queued and looked blank | `PHP_CLI_SERVER_WORKERS=4` in `launch.json` (dev only) |
| Checkout stayed scrolled down after a step change | Livewire dispatches `checkout-scroll`; `shop.js` scrolls to the top |
| Tests looked for raw JSON in the page; `Js::from` escapes quotes and slashes | Test the `Story` class output instead |

### For the next shop's migration
- Check the real OS first (`uname`) and note it in the log; the rules file may say another one.
- Start the project MySQL on a free port in Docker from the first command, and point `phpunit.xml` at a `_testing` database on it (not SQLite), as JO LION does.
- Seed products whose options have no ids by position, and seed them last.
- Server-render the menu sections (fast first paint, testable) and let JS only redraw the card actions.
- Run `php artisan serve` with `PHP_CLI_SERVER_WORKERS` > 1 in the browser pane, or images queue behind each other.
- When a header link jumps into a story scene, land where the panel is fully shown (panel `in` + ½ beat).
- Keep a test table and a test street unit in the factories so channel rules are testable without real QR codes.

## Step 6 — orders and the live orders screen

**Date:** 2026-12-22

### Prompt (in full)
> orders and the live orders screen. Read CLAUDE.md, docs/MIGRATION-LOG.md and the Step 4a entry in baianati-reference/jolion/docs/MIGRATION-LOG.md first. Build it like baianati-reference/jolion/site.
>
> 1. Save orders from checkout for every channel the shop uses, as the platform does: delivery (address, band fee), pickup, table (pickup + table + sales unit), street unit (car type and colour). Save each line as a snapshot with its options, notes and price. Totals, payment method, CliQ receipt in private storage. Statuses Pending → Confirmed → Processing → Ready → On the way (delivery only) → Completed, or Cancelled with a reason, with a history of who did what. Success page, "my orders" and a tracking page only the customer who ordered can open.
> 2. Sales units and tables: seed them from source/admin-audit.md and the table codes in the platform's real orders (match codes without case, spaces or dashes), with printable QR cards in the platform's link format (/?table=…&source=qr). Ignore unknown table codes.
> 3. Live orders screen /ops in Arabic, like the platform's operations screen: new orders arrive without a reload, a loud bell rings until someone handles the order (with a "turn sound on" tap at the start of a shift), Accept sets Confirmed, Cancel asks a reason, status buttons move an order on, and a "receiving orders" switch closes ordering on the site. "Call the waiter" from a table session shows here, with its cooldown kept across a sign-in.
> 4. Keep a dev-only sign-in until the WhatsApp step. Feature tests for every channel and status. Place a test order from a second browser tab while /ops is open and check it arrives with the bell.
> 5. Commit, and add the Step 6 entry to docs/MIGRATION-LOG.md.
>
> Do not deploy, and never send anything to the live site.

Before this prompt, the Step 7 prompt (web admin and API) arrived first. Step 6 had not been done, so Baianati was asked and chose «ابعتلي خطوة 6 أول» (send Step 6 first); Step 7 waits.

### Produced
- **New package:** `chillerlan/php-qrcode` 5 (the QR cards, as in JO LION). Checked against the installed Laravel 13 / PHP 8.4 before installing.
- **New tables:** `customers`, `orders` (with `people` and `person_fee`), `order_lines`, `order_status_changes`, `waiter_calls`, `shop_settings`, and `users.role` (owner / staff) with `users.locale`.
- **Saving an order (`App\Shop\PlaceOrder`), called by "Confirm and pay":**
  - **Pickup:** no fee, `delivery_method = pickup`.
  - **Delivery** (OFF at launch, built): address, distance and band fee; refused past the last band.
  - **Table:** pickup + the unit + its name «طاولة 7 (#7)» + the code as scanned, plus the people count and the per-person fee (0.50 JOD a person) when the session came from a QR scan.
  - **Street unit:** pickup + the unit + car type and colour (required).
  - Each line is a snapshot: Arabic and English names, unit price with options, quantity, the chosen options (group, value, price) and the note. A later menu change does not touch it.
  - Totals: subtotal, delivery fee, per-person fee, discount (0: no coupons) and total. Payment method and status: cash and Visa "unpaid", CliQ "awaiting receipt review" with the receipt on the private disk (`storage/app/private/receipts`), opened only from `/ops`.
  - Numbers from **#1001** under a row lock; a random 10-character reference for the tracking link. Order, lines and the first history row in one transaction; then the cart is cleared.
  - Refused while the shop is not receiving orders.
- **Statuses (`OrderStatus`, `Order::moveTo`):** Pending → Confirmed → Processing → Ready → (On the way, delivery only) → Completed, or Cancelled from any open status with a reason. Skips and moves from a finished order are refused. Every move is a row in `order_status_changes` (from, to, who, reason, time).
- **Customer pages:** the success screen once after placing (number, reference, prep time); `/orders` «طلباتي» (linked in the header and the phone menu); `/orders/{reference}` with steps and times, table and people, payment, lines, totals and the cancel reason, refreshing every 10 s, opened only by the customer who ordered.
- **Sales units:** the 22 tables from Step 5 (`TABLE 1`–`TABLE 22`, loose matching, unknown codes ignored). `/ops/qr` prints a card per active unit with an SVG QR of `https://<site>/?table=TABLE+n&source=qr`; `/ops/qr/{id}.svg` downloads one.
- **Live orders screen `/ops` (Arabic, team only):** two columns (new / in progress) and today's counters; refresh every 5 s; Web Audio bell every 4 s while an order or waiter call waits, behind «شغّل الصوت»; tab title shows the waiting count; «قبول» → Confirmed, then «بدء التحضير» → «جاهز» → («طلع مع السائق» for delivery) → «تم التسليم»; «إلغاء» with a required reason (3–300); «التفاصيل» with customer, table, unit, people, car or address, payment, receipt link, lines, notes, totals and the history with names; «طباعة» opens an 80 mm print page; the «استقبال الطلبات» switch closes ordering (storefront bar, checkout notice, server refusal); waiter calls at the top with «تم»; a tap on an order another device already moved shows a short notice and changes nothing.
- **Call the waiter (storefront):** the platform window with an optional note (1000), sent to `/ops`; a 5-minute cooldown on the button (⏱ 04:59) and on the server, kept in the session data so a customer sign-in does not reset it.
- **Team accounts:** `/ops/login` (email + password, 5 tries a minute); `php artisan shop:staff {email} --role=owner|staff` (password typed at the prompt). Local builds: `DevStaffSeeder` makes an owner from `DEV_STAFF_EMAIL` / `DEV_STAFF_PASSWORD` in `.env` (random, never read), and a local-only «دخول بحساب الفريق التجريبي» button signs in with it.
- **Customer sign-in:** still the dev-only name + phone (local and test builds); it now creates or finds the `customers` row and keeps its id in the session.
- **Other:** `config/shop.php` gains `orders` (first number 1001, poll 5 s / 10 s) and `dev_staff`; time zone `Asia/Amman`; `resources/js/ops.js`; BRIEF 8.7 (Step 6 decisions).
- **Tests:** 105 PHPUnit feature tests, 664 assertions, all passing on MySQL `theline_testing`. New or rewritten: `CheckoutTest` (every channel saved with its fields, line snapshots, numbering, closed shop, table code as scanned, per-person fee with and without `source=qr`, unknown table, card / CliQ / Visa OFF, Visa and CliQ when switched on with the private receipt, one account per phone), `OrderTrackingTest` (my orders, ownership, live status, on-the-way for delivery only, table and per-person fee, cancel reason), `WaiterCallTest` (session needed, note, cooldown, cooldown across a sign-in, street units, note limit), `Ops/OrderStatusTest` (every status, skips, reasons, finished orders), `Ops/BoardTest` (sign-in, guests and non-team refused, owner and staff, accept / advance / double tap / cancel, switch, waiter calls, details with history and receipt, print for the team only, the dev sign-in missing outside local, QR page and SVG download).

### Checks in the browser pane (local only; nothing was sent to theline.baianati.com)
- Desktop `/ops`: dev team sign-in, «شغّل الصوت» (the test bell made 12 oscillators).
- Second tab at phone size (375 × 812): `/?table=TABLE%207&source=qr` → people pop-up set to 2 → «استدعاء النادل» with a note. Within 5 s the call showed on `/ops`, the tab title read "(1)", and the bell rang (24 oscillators = 2 rings).
- Checkout: sign-in as a test customer; the waiter countdown was still running after the sign-in (04:39); note «سكر خفيف»; «التأكيد والدفع» → success screen for **#1001**. Within 5 s the order was on `/ops` with the table, «عدد الأشخاص: 2», the items with options, the note and **11.00 د.أ** (10.00 + 2 × 0.50), and the bell rang.
- «تم» on the waiter call, «قبول»: the bell stopped (0 oscillators, ring 0), and the customer's page moved to «مؤكد» by itself. «بدء التحضير», details with history and names, the print page and the QR page.
- «استقبال الطلبات» closed: the storefront shows «المحل مش مستقبل طلبات هلأ» under the table bar; reopened.
- `/ops` at phone size. No console errors in either tab.

### Problems and fixes
| Problem | Fix |
|---|---|
| The Step 7 prompt came before Step 6 was done | Asked Baianati; Step 6 first |
| JO LION's enums and User implement Filament interfaces; Filament is not installed yet | Ported without them; Step 7 adds them back with Filament |
| CLAUDE.md forbids typing a password, but `/ops` needs a team sign-in in the browser check | Random password written straight into `.env`, never read; a local-only dev sign-in route and button (absent outside `local`, tested) |
| Waiter and order notes showed as empty white boxes on `/ops` | The storefront's `.note` rule (white box) leaked in; `.ops .note` resets it |
| The «شغّل الصوت» hint came back after each 5-second refresh | `ops.js` sets the hint's `hidden` again every second (the hint lives inside the Livewire part that is redrawn) |
| Order times showed in UTC (08:51 instead of 11:51) | `app.timezone` = `Asia/Amman`, as JO LION |
| "Total" in the details showed in dark grey; «طاولة 7 (#7)» read backwards | Ops colour for `.sum.total`; `<bdi>` around unit names in details and print |
| Print showed «الدفع عند الاستلام · الدفع عند الاستلام» | The payment status prints only when it is not "unpaid" |
| "My orders" split «#1001 · طلب على الطاولة» over two lines on a phone | The number and channel sit in one inline span |
| Closed bar and table bar both use `--bar`; with both on, the table bar grew to 92 px | Table bar height fixed at 52 px; `--bar` is the sum for the page offset |
| MySQL JSON columns returned keys in another order, failing `assertSame` | `assertEquals` for JSON arrays |
| The board said «نداءات الجرسون» while the storefront says «استدعاء النادل» | «نداءات النادل» |

### Not tested
Real phones, Safari, printing on paper, and the bell with the screen locked (the dashboard app's push covers that).

### For the next shop's migration
- Check that the previous step is done before starting the one in the prompt; ask if the order is off.
- Port JO LION's models and enums without the Filament interfaces until Filament is installed, or install Filament first.
- Use `users.role` from day one (not `is_staff`).
- Plan the team sign-in for the browser check up front: a local-only dev sign-in with a random `.env` password, so nobody types a password.
- Set `app.timezone` to the shop's zone in the first Laravel step.
- Save the per-person fee and people count on the order as their own columns, not only inside the total.
- Scope the team screen's CSS (`.ops …`) so storefront rules such as `.note` do not leak in, and keep anything JS toggles outside the Livewire-redrawn part, or re-apply it after each refresh.

## Step 7 — web admin and the API for the dashboard app

**Date:** 2026-12-22

### Prompt (in full)
> web admin and the API for the dashboard app. Read CLAUDE.md, docs/MIGRATION-LOG.md and the Step 4b entry in baianati-reference/jolion/docs/MIGRATION-LOG.md first. Build it like baianati-reference/jolion/site.
>
> 1. Check each package's version constraints against what is installed before you plan. Build the settings layer first, so every admin page saves values the storefront already reads.
> 2. Filament admin at /admin in Arabic (English switch), covering what the shop uses in the platform admin (source/admin-audit.md):
>   - orders list with filters, search and CSV export, order details with print (80 mm), CliQ receipts confirmed by transfer reference or rejected with a reason the customer sees;
>   - catalogue: categories, products, options, prices, images, availability;
>   - sales units and tables (including street units with their QR), delivery bands and the store location;
>   - payment settings (cash, Visa on delivery, CliQ alias and holder name, card off until a gateway exists), storefront settings (call the waiter, QR pop-up texts, contact info), customers, contact messages, sales reports.
>   Two roles: owner (everything) and staff (orders and the live screen only), enforced in policies and page access and tested on every URL.
> 3. Sanctum API for the dashboard app, sharing one query with the live screen: staff login, live pending orders, order details, accept, cancel with reason, status changes (a second device moving the same order gets the fresh order back), the receiving-orders switch, waiter calls, saving the device's push token. Document it in docs/API.md. Test every endpoint, with Accept-Language set.
> 4. Commit, and add the Step 7 entry to docs/MIGRATION-LOG.md.
>
> Do not deploy, and never send anything to the live site.

### Version check (before any code)
- **Installed before this step:** Laravel 13.48, Livewire 4.4.13, `chillerlan/php-qrcode` 5.0.5 (Step 6), PHP 8.4.14.
- **Filament 5.12.7:** needs `chillerlan/php-qrcode` ^5, which is already installed. JO LION had to downgrade from 6; here there was no conflict, because Step 6 already followed that lesson.
- **Filament also needs the PHP `intl` extension.** Homebrew's `php` 8.4.14 build had none. Installed Homebrew `php@8.4` (8.4.29, with intl) and linked it as `php`, so the same 8.4 line now has intl. Everything else (gd, pdo_mysql, mbstring, zip, exif, bcmath) is unchanged.
- **Sanctum:** 4.5.0, the same line as JO LION.

### Produced
- **Settings layer (built first):**
  - `App\Shop\ShopSettings` saves the owner's values in `shop_settings` and lays them over `config('shop.…')` at boot. Only the keys in `EDITABLE` can be saved: payments, delivery, store location, pickup, call the waiter, per-person fee, pop-up and checkout texts, and contact details.
  - The storefront code still reads `config()`. New config keys: `delivery.origin.address` (the platform's "GVJC+723 مجمع عمان, Irbid, Jordan"), `contact.city`, and `sales_units.order_popup` (empty, so the site's own wording shows).
  - The people pop-up now reads the saved title and text, and falls back to the site's wording with the fee.
- **Web admin at `/admin`** (Filament 5):
  - Arabic and right to left by default. An English switch in the user menu is saved per account.
  - Look: The Line red and green, Alexandria, and the «ذا لاين» wordmark. Dark and light logo versions were made from `logo-wordmark-512.png` with PHP GD.
  - **Orders:**
    - Tabs: open / CliQ to review / all.
    - Search by number, name or phone. Filters for status, channel, payment, sales unit, customer and dates.
    - Refresh every 10 s, a pending count in the menu, and CSV export (UTF-8 with BOM, follows the filters, includes people and the per-person fee).
    - The order page shows the table, people, per-person fee and history.
    - Buttons: accept, the next step, cancel with a reason, confirm CliQ with the transfer reference, reject CliQ with a reason the customer sees, and print (the 80 mm page from Step 6).
  - **Menu:**
    - Categories and products, with option groups and values, prices, sale and cost price, prep time, stock, availability, menu listing and image upload.
    - Uploaded images go to `public/images/uploads/`, which is gitignored.
    - The main category can be empty, so #1 Latte stays off the menu but orderable from its link.
  - **Sales units:** tables and street units. Code and name come from the kind and number («طاولة 7 (#7)», `TABLE 7`). Each unit has a QR pop-up with an SVG download, and "print all" opens `/ops/qr`.
  - **Settings (owner only):**
    - Payments: cash, Visa on delivery, and CliQ with alias and holder name. Card is shown but locked off.
    - Delivery: delivery and pickup switches, bands, and the store location.
    - Storefront: call the waiter, the per-person fee, the pop-up and checkout texts in Arabic and English, and contact details.
  - **Other areas:** customers (read only), contact messages, team accounts (with the last-owner guard) and reports (sales, orders, average, per-person fees, delivery fees, cancelled, margin where a cost exists, daily chart, top products, top customers, by channel).
  - **Roles:**
    - Staff see the dashboard, orders and the live screen. Every other admin URL answers 403, enforced in policies and `canAccess`.
    - `/ops/qr` and the QR downloads are now owner only.
    - The live screen links to the admin.
- **API v1** (`/api/v1`, Sanctum, team accounts only):
  - Login, logout, me.
  - `live` (the same `LiveOrders` query as `/ops`), today, order details, accept, status, cancel with a reason, and the receipt.
  - The receiving switch, waiter calls, and saving and removing push tokens.
  - Answers in Arabic, or English with `Accept-Language: en`.
  - Order moves now lock the order row and read it again, so a stale tap answers 409 with the fresh order and adds no history row.
  - Documented in `docs/API.md`.
- **Data:** new tables `personal_access_tokens` and `device_tokens`. The other columns the admin needs (`users.role` and `locale`, CliQ review fields, `cost_price`) were already there from Steps 5–6.
- **Docs:** `docs/API.md` and BRIEF 8.8 (Step 7 decisions).
- **Tests:** 178 pass, 1,179 assertions, on MySQL `theline_testing`. 73 are new:
  - **Admin:** every admin URL as owner (200) and as staff (403, or 200 for the dashboard and orders), listed from the route table so a new page cannot slip through. Also order buttons and stale moves, CliQ confirm and reject, CSV and print, catalogue edits reaching the menu and cart, #1 Latte without a category, every settings page changing the storefront, bands and payment checks, sales units and QR (including an edited number), team accounts, customers, messages and reports.
  - **API:** every endpoint with `Accept-Language` set, including 401, 403, 404, 409, 422 and 429. A second device that taps after the live screen has moved the order gets 409 with the fresh order and the other person's name in its history. The app and `/ops` are checked to show the same orders. Arabic and English labels are checked.
  - Pint and `npm run build` are clean.

### Checks in the browser pane and with curl (local only; nothing was sent to theline.baianati.com)
- **Sign-in:** the team session from Step 6's local dev button; no password was typed.
- **Desktop:**
  - The dashboard, then the orders list with the all tab.
  - Order **#1003**, a new local table order (table 3, 1 person, 2.50 د.أ). Accepted from the admin: the toast showed, and the history named who accepted.
  - Storefront settings and reports.
- **curl against the local server,** with a temporary token made in the database and removed afterwards:
  - me (Arabic) and live (English): Table 3 (#3) with person_fee 0.5.
  - A second accept answered **409** with the fresh order and the Arabic stale message.
  - processing → 200; a skip to completed → 409; cancel with no reason → 422.
  - Order details in English, with the history.
  - The receiving switch off showed «المحل مش مستقبل طلبات هلأ» on `/menu`, then it was switched back on.
  - Waiter calls, device save (201) and remove (204), today, an unknown order (404), then logout and 401.
- **Phone 375 × 812:** orders list, product edit and sales units. No sideways overflow. No console errors.

### Problems and fixes
| Problem | Fix |
|---|---|
| Filament needs PHP `intl`; Homebrew's `php` 8.4.14 had none | Installed `php@8.4` 8.4.29 (with intl) and linked it as `php` |
| JO LION's delivery bands needed at least one row; The Line has none | No minimum. Delivery cannot be switched on with zero bands, so the broken platform state cannot come back |
| JO LION's tests and texts used its brand, tables, products and addresses | Rewritten with The Line's tables, items (لاتيه, قهوة تركية, #15 Espresso) and address; a grep for the old brand now finds only code comments that credit JO LION's lessons |
| QR file name had a space ("theline-qr-TABLE 7.svg") | `Str::slug` gives `theline-qr-table-7.svg` |
| Editing a sales unit's number kept the old code and QR link | The model now rebuilds code, name and match key when the kind or number changes |
| A product without an image fell back to `logo-256.png`, which this site does not have | Falls back to `logo-wordmark-512.png` |
| The black wordmark PNG showed as a white box in the dark admin | Made dark-ink and white-ink transparent versions with GD; `darkModeBrandLogo` |
| The dashboard's empty table said «لا يوجد orders», and the order lines showed «Qty» / «Name» at narrow widths | Arabic empty-state heading and labels on the line fields |
| The sales units list showed «طاولة 7 (#7)» twice | The second line shows only when it differs |
| The API's sign-in errors had no English (`lang/en/ops.php` did not exist) | Added the two messages the API uses; the `/ops` screen itself stays Arabic only |
| A test helper replaced the wrong `foreach` (the 5-try limit test) | Restored, then re-run |
| MySQL JSON returned the saved bands as integers and with other key order | `assertEquals` for JSON values |

### Follow-up: admin price test and the local server (same day)
Baianati asked to open the admin, change an item's price, check it on the menu, then put it back. Then: stop the old server on port 8000, run the site again on 8000 with the new PHP, check saving there, commit the image-link fix and record both problems.

- **Price test:** #15 Espresso went from 2.00 to 2.25 in the admin. The menu card and the item sheet showed 2.25. The price was then set back to 2.00, and the image stayed as it was. This was repeated on the restarted server at `127.0.0.1:8000`, with the same result and no console errors.

| Problem | Fix |
|---|---|
| The product image preview in the admin did not load when the admin was opened on another address than `APP_URL` (`localhost:8002` against `127.0.0.1:8000`). The browser blocked the image (CORS), so a save risked touching the image field | The `site_images` disk now gives relative links (`/images/…`), so the preview loads on any host the admin is opened on. The catalogue tests pass |
| An older `php artisan serve` from an earlier session was still on port 8000, running Homebrew PHP 8.4.14 without `intl`. Saving from the admin there failed with "Class IntlChar not found"; nothing was saved. The browser preview had moved to 8002 because 8000 was taken | Stopped that server (with Baianati's go-ahead) and started the site again on 8000; the process now runs PHP 8.4.29 with `intl`. `.claude/launch.json` now has `"autoPort": false` for the site, so it fails instead of moving to another port that does not match `.env` |

- **For the next shop's migration:**
  - After changing PHP, restart every running dev server and check its PHP with `ps`. A server started before the change keeps the old PHP.
  - Keep the dev server on the port in `APP_URL`, with `autoPort: false`.
  - Give uploaded images relative URLs, so the admin works on any host name.

### Not tested
Uploading a real image through the browser (covered by the form code and tests, not clicked), printing on a real 80 mm printer, and the Flutter app itself (next step).

### For the next shop's migration
- Check that PHP has `intl` before `composer require filament/filament`. Homebrew's main `php` build may not have it; `php@8.4` does.
- Generate the admin-access test from the route table (every `filament.admin.*` GET route, with a real record), so a new page is checked for staff automatically.
- Lock and re-read the order row inside `moveTo`, not only check the loaded model, so two devices at the same moment cannot both move it.
- When a shop's platform setting is in a broken state (delivery ON with no bands), refuse that state in the admin instead of copying it.
- Make the admin logo from the wordmark as transparent dark and light PNGs on day one; a logo on white turns into a white box in dark mode.
- Keep the QR card pages under the same owner-only policy as the sales units.

## Step 8 — the shop's dashboard app (Android APK)

**Date:** 2026-12-22

### Prompt (in full)
> the shop's dashboard app (Android APK) in Flutter. Read CLAUDE.md, docs/MIGRATION-LOG.md, docs/API.md and the Step 5 entry in baianati-reference/jolion/docs/MIGRATION-LOG.md first.
>
> 1. Firebase first. Open console.firebase.google.com in a visible browser window and let me sign in myself with the Baianati Google account. Then guide me in simple Arabic, one screen at a time: a project named "<short name>-dashboard", Google Analytics off, an Android app with package id com.baianati.<short name>.dashboard, download google-services.json, then Project settings > Service accounts > Generate new private key. When both files are downloaded, take them from my Downloads folder: google-services.json into the app, the service-account key into the folder baianati-secrets\<short name> in my user folder, point .env at it, and delete both from Downloads. Never show their contents and never commit them.
> 2. Install what is missing: the Flutter SDK, Android Studio with the Android SDK and an emulator, and Java. Record the Flutter version in the log.
> 3. Copy baianati-reference/jolion/app into app/ as the starting point, and change only what belongs to the shop: package id, app name, logo, launcher icon, splash, colours from docs/DESIGN.md and the API address. The API and push code stay as they are.
> 4. The site sends a push to every staff device on a new order and on a waiter call, with a loud custom sound on its own Android notification channel, also when the phone is locked and the app is closed.
> 5. The API address is set per build: local for testing now, the real domain later.
> 6. Build a debug APK and test it on the emulator against the local site: with the app closed, an order placed on the site arrives with sound, and tapping the push opens the order; accept, cancel, status changes and the switch work. Check the launcher icon and splash on a cold start.
> 7. Commit, and add the Step 8 entry to docs/MIGRATION-LOG.md.
>
> Do not publish anything, and never send anything to the live site.ملاحظة: هاد الجهاز Mac مش Windows. فولدر الأسرار يكون ~/baianati-secrets/theline

Baianati's note: this computer is a Mac, not Windows, and the secrets folder is `~/baianati-secrets/theline`. So the macOS tools from JO LION's log were used as they are, with no Windows equivalents needed.

### Firebase (done by Baianati in the browser pane, guided screen by screen)
- **Sign-in:** Baianati signed in to Google. Firebase then required 2-Step Verification on the account before it opened the console, and Baianati turned it on.
- **Project:** `theline-dashboard`, with Gemini off and Google Analytics off.
- **Android app:** `com.baianati.theline.dashboard`, nickname "The Line Dashboard", no SHA-1.
  - The first try registered the package reversed (`baianati.theline.dashboard.com`). Firebase cannot rename a package, so a second Android app was added with the right id. Only the package ids in the downloaded file were read, to check it; the wrong file went to the Trash.
  - The `google-services.json` in use lists both apps. The Gradle plugin uses only the entry that matches the app's id, so the extra one is harmless. Baianati may remove the wrong app in Project settings → Your apps.
- **Service-account key:** generated in Project settings → Service accounts. Only its `type` and `project_id` were read, to check it.
- **Where the files live:**
  - `app/android/app/google-services.json` (mode 600, gitignored).
  - `~/baianati-secrets/theline/firebase-service-account.json` (folder 700, file 600), outside the project.
  - `FIREBASE_CREDENTIALS` in `site/.env` points to that file. `site/.env.example` has the key, empty.
  - Neither file is left in Downloads. Their contents were never shown, and `git status --ignored` lists them as ignored.
- **On the production server:** upload the key by hand outside the web root, and set `FIREBASE_CREDENTIALS` in that server's `.env`.

### Setup on this Mac
| Tool | Before | After |
|---|---|---|
| Flutter | 3.47.9 (Dart 3.13), in `~/develop/flutter` | **Flutter 3.50.4, Dart 3.14.4** (`flutter upgrade`). JO LION's app needs Dart ^3.14 and the `material_ui` package that came with 3.50 |
| Android Studio | Installed | Unchanged |
| Android SDK | Platforms 35 and 36, build-tools 35–36.1, emulator, platform-tools | Added **platform 37.0 and build-tools 37.0.0** (the notification packages need compileSdk 37). Gradle added CMake 3.22.1 by itself |
| Java | Oracle Java 26 on the PATH, too new for Gradle | Flutter now uses Android Studio's bundled JBR (`flutter config --jdk-dir`). No separate Java install |
| Emulator | `Medium_Phone_API_36.1` was full ("not enough space") | New AVD **`theline_pixel`** (Pixel 7, Android 16 with Google Play, 6 GB data, hardware keyboard). The existing emulators were left untouched |

- **sdkmanager naming:** this sdkmanager (the new "Android CLI") names packages `platforms/android-37.0`, with a slash and a minor version. `platforms;android-37` is not found.

### What was produced
- **App `app/`** (copied from JO LION's app, without its build outputs or Firebase file):
  - **Identity:**
    - Package `com.baianati.theline.dashboard`; Dart package `theline_dashboard`; the Kotlin folder was moved to match.
    - Launcher label «ذا لاين». In-app title «ذا لاين — لوحة المحل» / "The Line — Shop dashboard".
    - The device name sent with the push token is "The Line app (Android)".
  - **Logo and icons:** made with PHP GD from the Arabic wordmark (`assets/brand/logo.png`, the file DESIGN.md keeps for the app icon).
    - `assets/images/logo.png`: the wordmark in white on transparent, for the dark screens.
    - Launcher icon: the white wordmark and a short red / white / green rule (DESIGN's line motif) on ink.
      - An **adaptive icon** (`mipmap-anydpi-v26`): an ink background with the wordmark as foreground and monochrome layer.
      - Legacy PNGs for older launchers.
    - **Splash:**
      - Before Android 12: the ink background with the wordmark.
      - Android 12 and later: the system splash on ink with the adaptive icon.
  - **Colours from DESIGN.md** on the app's dark stage:
    - ink #141212 background, paper #F4F2EE text, red #CE1126 for the one main action with white text, green #007A3D for "receiving on".
    - A lifted green #6FCF97 for highlights on ink (notes, channel chip, waiter, "ready").
    - red-deep #A50E1F for the "notifications denied" banner; a lighter red #E5323F for errors and "cancelled".
    - The theme field names stay as in the shared code, so no screen file changed.
  - **Push channel:** `theline_orders` with the sound `res/raw/theline_alarm`, at importance max with alarm audio usage, plus the status-bar icon `ic_stat_theline`.
    - The sound is JO LION's own synthesised 7.3 s alarm, made by Baianati and carrying no brand, renamed for this shop.
  - **Wording:** the site's «النادل» replaces «الويتر» in the waiter tab and the channel description.
  - **API address per build:** `--dart-define=API_BASE=…`. The default is `http://10.0.2.2:8000`, the emulator's view of this Mac's local site. Plain http is allowed only in debug builds. The commands are in `app/README.md`.
  - **Unchanged from JO LION:** the API client, models, live polling, the alarm loop and the push code.
- **Site:**
  - **Sending pushes:** `App\Shop\Push\FcmClient` (FCM HTTP v1, an openssl-signed JWT, the OAuth token cached for 50 minutes) and `App\Shop\Push\StaffPush`, ported from JO LION.
    - The site pushes to every team device on a new order (`PlaceOrder`, after the cart is cleared) and on a waiter call.
    - Pushes go after the response, in each account's language.
    - Dead tokens are deleted.
  - **Config:** `config/services.php` → `fcm` (credentials path, channel `theline_orders`, sound `theline_alarm`). Texts are in `lang/{ar,en}/app_push.php`, with «نداء النادل» as the waiter push title.
  - **Tests:** `phpunit.xml` sets `FIREBASE_CREDENTIALS` empty, so tests can never reach Firebase with the real key.
  - **Rate limits:** each limit now has its own counter (`throttle:…,api-login`, `api`, `table-people`, `waiter-call`). See Problems.
  - **`docs/API.md`:** the push payloads, channel, sound and tap behaviour.
- **Tests:**
  - Site: 185 pass (1,207 assertions). New: `StaffPushTest` (6 tests) and a waiter-call rate-limit test.
  - App: `flutter analyze` is clean, and the 2 model tests pass.

### Emulator check against the local site (`theline_pixel`, Android 16, debug APK; nothing sent to theline.baianati.com)
| Check | Result |
|---|---|
| Cold start: splash with the wordmark on ink, then sign-in, RTL, brand colours | Pass. The first start after install waits about 8 s for Firebase |
| Sign-in with the local dev team account (password read from `.env` into `adb input`, never shown) | Pass. The device token was saved (`device_tokens` = 1), the channel `theline_orders` was created, and the notification permission was granted |
| **App closed** (swiped away and its process killed, not force-stopped) with the screen off. Order **#1004** (pickup, cash) placed on the local storefront | Pass. Android started the app's messaging service, and the system played `android.resource://…/raw/theline_alarm` with `USAGE_ALARM` on `theline_orders`. The notification read «طلب جديد #1004» / «استلام من الفرع · زبون تجربة · 2.00 د.أ» |
| Tapping the notification | Pass. It opened order #1004 with «قبول», and the in-app alarm was ringing (1 active track) |
| Accept | Pass. Confirmed, with "The Line owner (dev)" in the history. The alarm stopped (0 active tracks) |
| Status changes | Pass: «بدء التحضير» → «جاهز» → «تم التسليم», and the server shows `completed` |
| Cancel #1003 with the reason "Out of beans" | Pass. The server shows `cancelled` with the reason |
| Receiving switch | Pass. Off asks first, the banner turns red, and the local `/menu` shows «المحل مش مستقبل طلبات». Back on: the bar is gone |
| **Waiter call** from table 5 (QR session) with the note «مي لو سمحت», app closed and screen off | Pass. Same sound; «نداء النادل» / «طاولة 5 (#5) — مي لو سمحت». The waiter tab showed it with a badge, and «تم» stopped the alarm |
| Today tab | Pass: 3 orders, 16.00 د.أ, 1 cancelled, 0 open |
| Launcher icon on the home screen | Fixed, then passed. It is now the full ink circle with the wordmark (see Problems) |
| Not covered | A real phone with a PIN lock screen, battery savers and OEM app killers, and a release build with its own signing key. Check these on the shop's phone at handover |

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| JO LION's dark night / orange theme | Ink / paper / red / green from DESIGN.md, still dark | The team uses it at the bar until 2 am. DESIGN's rule "red for the one action, green for on / done" maps directly |
| Brand green #007A3D for text on ink | Lifted green #6FCF97 for highlights; #007A3D kept for the switch | #007A3D on ink is about 3:1, too low for small text |
| JO LION's square PNG launcher icon | An adaptive icon plus legacy PNGs | Android 16's launcher shrank the square PNG into a white circle |
| A new alarm sound | JO LION's synthesised alarm, renamed `theline_alarm` | It is Baianati's own sound with no brand in it. The channel and sound names are the shop's |
| Key in `site/storage/app/firebase/` (JO LION) | `~/baianati-secrets/theline/firebase-service-account.json`, with an absolute path in `.env` | CLAUDE.md: key files live outside the project folder |
| The app's «الويتر» | «النادل» | It matches the storefront and `/ops` (Step 6) |
| Using the full `Medium_Phone_API_36.1` emulator after a wipe | A new AVD `theline_pixel` | Wiping could delete Baianati's other work on that emulator |
| All `throttle:x,y` limits sharing one counter per user or IP | A named counter per limit | See Problems |

### Problems and fixes
| Problem | Fix |
|---|---|
| Firebase refused the console until 2-Step Verification was on | Baianati turned it on; it is an account security setting, so it was left to them |
| The Android app was registered with the package reversed | A second Android app with the right id; the wrong file went to the Trash after only its package ids were read |
| Flutter 3.47 cannot build JO LION's app (Dart ^3.14, `material_ui`) | `flutter upgrade` to 3.50.4 |
| `sdkmanager "platforms;android-37"` was not found | The new Android CLI names it `platforms/android-37.0` |
| The existing emulator had no space for the APK | A new AVD with a 6 GB data partition |
| `am kill` did nothing while the app was in front | Go home first, then kill the cached process; the push still started the app |
| Android's stylus tutorial caught the `adb input text` for the cancel reason | Closed it and set `stylus_handwriting_enabled 0` on the emulator |
| **The waiter call answered 429 "Too Many Attempts" on the first try.** Laravel's plain `throttle:x,y` uses one key per signed-in user (or IP) for every route. The app polls `/api/v1/live` every 5 s as the owner, so it used up the 10-a-minute waiter limit of a browser signed in as the same owner | Each limit now has its own counter: `api-login`, `api`, `table-people`, `waiter-call`. A new test fails without the fix and passes with it |
| The launcher icon showed as a small square in a white circle | An adaptive icon. The pre-12 splash `<bitmap>` now points at the foreground PNG, because a `<bitmap>` cannot use an adaptive XML icon |

### For the next shop's migration
- Before the Firebase step, make sure the Google account already has 2-Step Verification on, or plan for it.
- Have Baianati paste the package id, not type it, and check the downloaded `google-services.json` package ids (only those) before moving on.
- Run `flutter --version` first. JO LION's app needs Flutter 3.50 or later (Dart 3.14).
- Use the Android CLI package names with a slash and a minor version (`platforms/android-37.0`).
- Make a dedicated AVD for the shop. Do not reuse or wipe one that may hold other work.
- Ship an adaptive launcher icon from the start, and check it on the home screen, not only in the app list or splash.
- Give every `throttle` a named counter (`throttle:10,1,waiter-call`). Without one, the dashboard app's polling eats the storefront's limits for the same user.
- Set `FIREBASE_CREDENTIALS` empty in `phpunit.xml`, so tests never reach Firebase with a real key in `.env`.
- Keep the key outside the project and point `.env` at it with an absolute path.

## Step 9 — the dashboard app on a real Android phone

**Date:** 2026-12-22

### Prompt (in full)
> test the app on a real Android phone on the same Wi-Fi as this computer. Read CLAUDE.md and docs/MIGRATION-LOG.md first.
>
> 1. Serve the local site on this computer's local network address, and if Windows Firewall blocks it, allow it after asking me.
> 2. Build a debug APK whose API address is that address. Keep the emulator build as it is.
> 3. Tell me in simple Arabic how to get the APK onto my phone and install it (including allowing installs from this source).
> 4. When I say it is installed, place a test order on the local site and ask me in Arabic to check each of these, one at a time: the push arrives with sound with the screen locked, with the app closed from the recent apps, and with battery saving on.
> 5. Add the Step 9 entry to docs/MIGRATION-LOG.md with the phone model and the results.

### Setup
- **Phone:** ZTE Blade A56, on the same Wi-Fi as this Mac. The Android version was not recorded.
- **Local network address:** `192.168.1.214` (en0).
- **Site on the network:** a new `site-lan` entry in `.claude/launch.json` runs `php artisan serve --host=0.0.0.0 --port=8001`.
  - The existing `site` entry (127.0.0.1:8000, used by the emulator) is unchanged.
  - Links follow the request host, so `APP_URL` did not need to change.
- **Firewall:** this computer is a Mac, and its application firewall is off (`socketfilterfw --getglobalstate`: disabled). Nothing had to be allowed.
- **Phone APK:** `flutter build apk --debug --dart-define=API_BASE=http://192.168.1.214:8001`, saved as `app/build/app/outputs/flutter-apk/theline-dashboard-lan-debug.apk`.
  - The emulator APK (`app-debug.apk`, `http://10.0.2.2:8000`) was put back as it was.
  - Each file was checked for its own address in `kernel_blob.bin`.
- **Getting it onto the phone:**
  - A one-off `python3 -m http.server 8002`, serving a folder that held only the APK. Baianati downloaded it in Chrome on the phone.
  - Installed it after allowing installs from Chrome and passing Play Protect's warning.
  - Signed in with the dev team account from `site/.env`, typed by Baianati.
  - The download server was stopped after the install.
- **Token:** the phone registered as `device_tokens` id 3. The emulator, still running on this Mac, kept id 2 and received every push too.

### Results (local site only; nothing sent to theline.baianati.com)
| # | Check | Order | Result |
|---|---|---|---|
| 1 | App open, then screen locked | #1005 | **Pass**: push with the alarm sound on the lock screen |
| 2a | App swiped away from recent apps, screen locked | #1006 | **Fail**: no push. The order showed only once the app was opened (it polls the site) |
| 2b | Same, after setting the app's battery to unrestricted and allowing background activity and auto-start | #1007 | **Fail**: no push on the phone (the emulator rang) |
| 2c | App **locked in recent apps** (🔒 on its card), screen locked | #1008 | **Pass**: push with sound |
| 3 | Battery saving on, app locked in recent apps, screen locked | #1009 | **Pass**: push with sound |

- The site logged no push errors for any order, and FCM accepted every send: no token was deleted as dead.

### Problems and fixes
| Problem | Fix |
|---|---|
| On the ZTE Blade A56, swiping the app away from recent apps stops it completely. FCM does not deliver to a stopped app, so no push arrives until the app is opened again. The phone's battery settings did not change this | **Lock the app in recent apps.** The system then keeps it, and pushes arrive with sound, also with battery saving on. This is a phone setting, not a code change. Tell the shop team to lock the app on every staff phone and never swipe it away |
| A waiter call rang only "when I opened the app", with no notification in the bar | The app was in the foreground when the push came (its token was re-registered seconds before). Before each check, confirm the app is closed or in the background and the screen is locked. The `device_tokens.updated_at` time shows when the app last started |
| The push that appeared "on the laptop" for #1007 looked like a pass | It came from the emulator (`theline_pixel`) still running on this Mac. When testing a real phone, close the emulator or log out its token first |

### Follow-up checks (same day, app still locked in recent apps)
| # | Check | Trigger | Result |
|---|---|---|---|
| 4 | Tap the push | Order #1010 (pickup, cash) | **Pass**: the app opened order #1010 with «قبول» |
| 5a | Waiter call, table 5 | Calls #3 (14:44) and #4 (16:26) | **Not a valid check**: the phone re-registered its token 14 s before call #4, so the app had just been opened. In the foreground the app rings its own alarm and shows no tray notification, as designed |
| 5b | Waiter call, table 6, app locked in recent apps, screen locked | Call #5, note «تجربة شاشة مقفولة» | **Pass**: «نداء النادل» on the lock screen with sound |
| 6 | Phone restarted and unlocked once, app **not** opened, screen locked | Order #1011 (table 6, 2.50 د.أ with the people fee) | **Pass**: push with sound |

- Table 5 could not call again right away: the storefront shows its cooldown timer in place of the waiter button, so table 6 was used.

### Not tested (deferred)
- **Release build with its own signing key:** deferred to Step 12.
- **ZTE's "ultra" power-saving mode:** deferred to the shop's own phone at handover. It is on the handover checklist below.
- Test orders #1005–#1011 and waiter calls #3–#5 are in the local database only. Most were never confirmed or completed.

### Handover checklist (staff phones)
Run these on each of the shop's own phones at handover, with the release build:
- [ ] Install the app, sign in, and allow notifications.
- [ ] Lock the app in recent apps (🔒), and tell the team never to swipe it away.
- [ ] App battery: unrestricted, with background activity and auto-start allowed where the phone offers them.
- [ ] A test order arrives with sound: with the screen locked, with battery saving on, and after a restart without opening the app.
- [ ] A waiter call arrives with sound with the screen locked.
- [ ] **Ultra / super power-saving mode** (ZTE and similar phones): turn it on, place a test order, and record whether the push arrives. If it does not, tell the team not to use that mode on the shop's phone. Deferred from Step 9.

### For the next shop's migration
- Before testing a real phone, stop the emulator, or remove its device token, so every result comes from the phone.
- Serve the site on `0.0.0.0` on its own port and build the phone APK with `--dart-define=API_BASE=http://<LAN IP>:<port>`. Keep the emulator build and its server untouched.
- Serving the APK from a one-file folder over the LAN is the easiest install for a non-technical user. It needs no cable and no USB debugging.
- Before each push check, make sure the app is not in the foreground: a foreground push rings in the app and shows no notification, which can look like a failure.
- Each table has a cooldown between waiter calls; use another table for a quick repeat.
- Expect OEM phones (ZTE, Xiaomi, Oppo, Huawei and others) to stop a swiped-away app. Add "lock the app in recent apps" and "battery: unrestricted" to the handover checklist for staff phones, and test the shop's own phone at handover.

## Release signing for the dashboard app (brought forward from Step 12)

**Date:** 2026-12-23

### Prompt (in full)
> Release signing

It was Baianati's answer to "what do we work on next?" after a baseline check of the app. That check changed no file, and its results are below.

### Baseline check before the change (local only; nothing sent to theline.baianati.com)
| Check | Result |
|---|---|
| Firebase service-account key at the path in `FIREBASE_CREDENTIALS` | First **missing**: `~/baianati-secrets/theline` held only `.DS_Store`. Baianati put the file back. It is a valid service-account file for `theline-dashboard` (mode 600), and Google issued an access token with it. Its contents were never shown |
| `flutter analyze`, `flutter test` | Clean; 2 tests pass |
| Site tests (`theline_testing` database, Firebase off) | 185 pass |
| Emulator `theline_pixel`, app closed (process killed) and screen locked; table order **#1012** placed on the local storefront | Push «طلب جديد #1012» at importance max, with `theline_alarm` played by the system. Tapping it opened #1012. Accept → processing → ready → completed worked, and the alarm stopped |

### Produced
- **Upload key:** `~/baianati-secrets/theline/theline-upload.jks`. PKCS12, alias `theline-upload`, RSA 4096, valid 10,000 days (until May 2054), `CN=The Line Coffee House, O=Baianati, C=JO`.
  - The password was generated with `openssl rand` and passed to `keytool` through an environment variable. It was never shown or typed.
  - It is stored only in `~/baianati-secrets/theline/key.properties` (`storeFile`, `keyAlias`, `storePassword`, `keyPassword`). Both files are mode 600 and outside the project.
  - Certificate SHA-256: `A6:E7:B4:8C:88:EA:28:F1:32:6E:58:C9:C0:6F:1D:02:C0:D0:44:F3:43:5B:F8:BE:3B:27:2C:F9:05:F6:2B:A1`.
- **`app/android/app/build.gradle.kts`:**
  - Reads `key.properties` from the secrets folder, or from the path in `THELINE_KEY_PROPERTIES`.
  - Signs release builds with it.
  - Stops a release build with a clear message when the file is missing. The old fallback to the debug key is gone.
- **`app/README.md`:** a "Release signing" section with where the files live, the fingerprint and the backup rule.
- **`app/android/.gitignore`:** now ignores `/build/`, which the release build created.

### Checks
| Check | Result |
|---|---|
| `flutter build apk --release` | Built `app-release.apk` (54.5 MB) |
| `apksigner verify --print-certs` | v2 signature, DN `CN=The Line Coffee House, O=Baianati, C=JO`, SHA-256 equal to the keystore's and different from the debug key's |
| Release manifest and resources | `com.baianati.theline.dashboard`, label «ذا لاين», 1.0.0, `usesCleartextTraffic=false`. `raw/theline_alarm` and `drawable/ic_stat_theline` survive resource shrinking |
| Release build with `THELINE_KEY_PROPERTIES=/nonexistent/...` | Stops: "Release signing: … was not found" |
| `flutter build apk --debug` | Still builds, signed with the Android debug key as before |

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Release signed with the debug key (Flutter template) | The shop's own upload key; no fallback | A debug-signed release cannot be updated later with a real key, and any machine's debug key could replace it |
| `android/key.properties` inside the project (Flutter's guide) | `key.properties` and the keystore in `~/baianati-secrets/theline` | CLAUDE.md: key files live outside the project and never go into git |
| A password chosen by a person | A random 32-character password, never shown | CLAUDE.md: never type or show a password |

### Not done
- **The real domain:** a release build for the shop needs `--dart-define=API_BASE=https://<shop domain>`. The test `app-release.apk` uses the default `http://10.0.2.2:8000`, which a release build cannot reach (no cleartext), so it is only a signing check. Do not install it.
- **Backup of the upload key:** Baianati should copy both files to a safe place, for example the password manager. Without them, no update can be installed over the app.
- **Firebase SHA fingerprint:** not needed. FCM does not check the signing certificate.

### For the next shop's migration
- Set up release signing when the app is copied, not at the end. Put the keystore and `key.properties` in the shop's secrets folder, and make a release build stop when they are missing.
- In `build.gradle.kts`, import `java.util.Properties` at the top. Inside the script, `java.` refers to Gradle's `java` extension, so `java.util.Properties()` does not compile.
- Pass keystore passwords to `keytool` with `-storepass:env` and `-keypass:env`, never on the command line.
- Check that the secrets folder still holds the Firebase key before any push test. It was found empty a day after Step 9.

## Dashboard app: order motion, newest-first lists and the admin tab (phase 1)

### Prompts
> موافق على تنفيذ ميزة Smooth Motion Animations للطلبات في The Line Dashboard. ابدأ بالتنفيذ وفق الخطة التي اقترحتها، مع الالتزام بالتالي: 1. أضف حركات Fade وSlide للطلبات الجديدة. 2. أضف Animated removal للطلبات المكتملة أو الملغاة. 3. أضف انتقالًا سلسًا عند تغيير حالة الطلب. 4. أضف Hero transition لرقم الطلب عند الانتقال إلى Order Details. 5. استخدم ملف motion.dart لتوحيد Animation Durations وCurves. 6. استخدم flutter_animate فقط عند الحاجة، واستفد من Flutter built-in animations لتجنب التعقيد غير الضروري. شروط مهمة: حافظ على منطق API وPolling كما هو تمامًا. استخدم reference لمقارنة الطلبات ومنع إعادة تحريك جميع الكروت عند كل تحديث. لا تغيّر تصميم الشاشات أو ألوانها أو أحجامها. لا تغيّر أي Backend code. تجنب تكرار الطلبات أو فقدان حالتها أثناء الحركة. تأكد من معالجة empty states بشكل صحيح. افحص الأداء وتجنب إعادة بناء القائمة بالكامل دون داعٍ. بعد التنفيذ: شغّل Flutter analyze. شغّل الاختبارات المتاحة. أصلح أي أخطاء ناتجة عن التعديلات. اعرض لي الملفات التي تم تعديلها وملخص التغييرات. لا تعمل commit أو push أو deploy. اعمل محليًا فقط.

> بدي تعدّل ترتيب الطلبات في شاشة الطلبات (Orders Dashboard) بحيث يكون أحدث طلب هو أول طلب ظاهر بالأعلى، والطلبات الأقدم تظهر تحته بالتسلسل. المطلوب: 1. رتّب الطلبات تنازليًا حسب تاريخ ووقت إنشاء الطلب (Newest First). 2. طبّق الترتيب على جميع قوائم الطلبات، بما فيها الطلبات الجديدة والطلبات قيد التنفيذ والطلبات المكتملة، حسب طريقة عرضها الحالية. 3. تأكد أن الترتيب يتحدث تلقائيًا عند وصول طلب جديد من خلال آلية التحديث الحالية (Polling). 4. إذا كان تاريخ الطلب غير متوفر، تعامل معه بطريقة آمنة دون التسبب بأخطاء. 5. لا تغيّر تصميم الواجهة أو شكل كروت الطلبات أو ألوانها. 6. لا تعدّل Backend أو API أو Firebase أو FCM. 7. حافظ على جميع وظائف الطلبات الحالية دون أي تأثير. 8. افحص طريقة ترتيب البيانات الحالية وحدد المكان الصحيح للتعديل، وتجنب تكرار منطق الترتيب في أكثر من مكان إذا أمكن. بعد التنفيذ: شغّل `flutter analyze` وأصلح أي أخطاء ناتجة عن التعديل. اختبر أن أحدث طلب يظهر دائمًا بالأعلى، حتى بعد وصول طلب جديد. أخبرني بالملفات التي عدّلتها وكيف نفذت الترتيب. مهم: التعديلات Local فقط. لا تعمل Commit أو Push أو Deploy.

> بدنا ياها تكون ابلكيشن مش داشبورد / مع ابلكيشن الطلبات / Approved, start phase 1

### Produced
- **Order motion** (committed in f8a656b; Flutter built-ins only, no new package):
  - `app/lib/widgets/motion.dart` holds the shared durations and curves, the status and button swap, the order route and the order-number Hero.
  - `app/lib/widgets/order_list.dart` diffs the lists by order reference, so only new orders animate in and only finished ones animate out.
  - Reduced motion is honoured.
- **Newest first** (f8a656b): `newestFirst()` in `app/lib/api/models.dart` sorts the live lists and today's list.
  - Equal times fall back to the higher id.
  - A missing or bad `created_at` no longer crashes the app; such an order goes last and shows `--:--`.
- **Admin tab, phase 1:** a fourth tab «الإدارة» in the orders app. The web admin is unchanged.
  - API, documented in `docs/API.md`:
    - `GET /products`: every product once, under its category, in admin order.
    - `PATCH /products/{id}`: only `available` and `stock_qty`; other fields are ignored.
    - `GET /reports/summary`: owner only. Built on `App\Shop\SalesReport`, so the numbers equal the web dashboard's.
  - App, `app/lib/screens/admin_tab.dart`:
    - The owner's summary: today, last 30 days, average, cancelled, top 5.
    - Product availability with search, one switch per item and a stock window (empty = no limit).
    - Changes show at once and go back with the site's message if refused.
    - The stat card moved to `widgets/common.dart` and is shared with the Today tab.
  - Tests:
    - `site/tests/Feature/Api/AdminApiTest.php` (6).
    - `app/test/admin_models_test.dart` (3), `order_sort_test.dart` (4), `order_list_test.dart` (5).

### Checks
| Check | Result |
|---|---|
| Site test suite | 191 passed |
| `flutter analyze` / `flutter test` | No issues / 14 passed |
| Emulator, admin tab (owner) | Summary shows 18.50 JOD and 7 orders today, 50.00 JOD and 17 orders in 30 days, 2.94 average: the same as the web dashboard |
| Emulator, availability | Macchiato switched off in the app: the database says unavailable and `/menu` drops its add button. Switched on again: restored |
| Emulator, stock window | Opens with the current count; going back saves nothing |
| Emulator, newest first | #1017 appeared above #1016 after the next poll, without reopening the app |
| Real phone (ZTE, Wi-Fi debugging) | Motion and newest-first build installed and checked. The admin-tab build was not installed: the phone changed address and Wireless debugging turned off |

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Admin only on the web | Admin sections added inside the orders app as well, in phases | The shop asked for one app. The web admin stays as the full tool |
| Both roles have the same API | `/reports/summary` is owner only | Same rule as the web admin, where reports are owner only |
| — | The app changes availability and stock only, not prices or names | Phase 1 scope. Editing items comes in phase 3 |

### For the next shop's migration
- Plan the admin tab with the app from the start; build its API on the same report and model code as the web admin, so the numbers never differ.
- A debug APK is about 200 MB; installing it over Wi-Fi debugging takes minutes. Install by cable, or use a release build, for quick phone checks.
- Wireless debugging turns off when the phone's address changes. Find the new address with `adb mdns services` before connecting.

## Dashboard app: add and edit products from the admin tab (phase 3, products)

### Prompt
> ضيف خيار اضافه منتج جديد والتعديل

### Produced
- **API** (both roles; the web admin lets only the owner edit products, see the decisions below; documented in `docs/API.md`):
  - `POST /products` adds a product.
    - Its link name (slug) is made from the English name and kept unique.
    - It is linked to its category the same way the web form does.
  - `PATCH /products/{id}` now changes any product form field that is sent; slug, sort and other fields are still ignored.
  - `POST /products/{id}/image` stores the photo with the web admin's uploads (`site_images`, `images/uploads/products`, image, up to 4 MB).
  - `GET /products` also lists every category, for the form. Each product now carries all its form fields.
  - The fields and limits are the web admin's product form (names required, prices 0–999, the sale price below the price, prep time 0–240).
  - Arabic validation messages and field names were added for these rules.
- **App:**
  - `app/lib/screens/product_form_screen.dart`: one screen to add and edit, opened from «إضافة منتج» or by tapping a product in the admin tab.
    - The photo is picked from the gallery and resized to 640 px wide on the phone.
    - The same limits are checked before sending, and the site's message is shown if it refuses.
    - If the photo fails after a new product is saved, saving again edits that product instead of adding a second one.
  - A tap on a product now opens the form; its stock is edited there (the separate stock window was removed).
- **Tests:** `AdminApiTest` now has 11 tests (add, edit, category move, sale price rule, photo upload, bad file). Added one app model test.

### Checks
| Check | Result |
|---|---|
| Site test suite | 196 passed |
| `flutter analyze` / `flutter test` | No issues / 15 passed |
| Emulator, empty form | Both names show «هاد الحقل مطلوب»; nothing is sent |
| Emulator, sale price 3.5 with price 3 | «لازم يكون أقل من السعر»; nothing is sent |
| Emulator, add | A test product with a photo, «قهوة مختصة», price 3, sale price 2.5 was saved. The photo was 640 px wide, and the product showed on `/menu` and in the admin tab |
| Emulator, edit | The form opened with the saved values and photo; the name, a price of 4 and a cleared sale price were saved |
| Clean-up | The test product, its photo and the gallery test picture were removed from the local data |
| Real phone | Not installed: Wireless debugging is off |

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Products edited only in the web admin | Added and edited in the app too; item options (sizes, add-ons) stay in the web admin | Options are a nested editor that is slow to use on a phone. The form says where to edit them |
| Slug typed by hand in the web form | Made from the English name in the app | The team should not need to know about links; the web admin can still change it |
| Several categories per product in the web form | The app sets the main category only; extra categories stay in the web admin | The menu sections use the main category |
| No photo package in the app | `image_picker` (Flutter's official package) | Needed to pick a photo from the phone; it also resizes before upload |
| Tap on a product opened a stock window | Tap opens the full edit form | One place to change an item, stock included |

### For the next shop's migration
- Add the product form API in the same step as the availability API, with the web form's rules in one place.
- Resize photos on the phone before upload; the server then stores a small file, the same as the web admin's.

## New UI: Option C home-page stage and storefront look

### Prompt
"افحص ملفات UI المرفقة وقارنها بالمشروع الحالي. أريد دمج تصميم الـ UI داخل مشروعي الحالي، مع الحفاظ على جميع الوظائف والبيانات والـ Backend الموجود. لا تنشئ مشروعاً جديداً ولا تحذف أي شيء من المشروع الحالي. ادمج التصميم بطريقة صحيحة، واجعل الواجهة تعمل بالكامل مع المشروع."

### What the package is
- `incoming-ui/TheLine-Option-C.zip` (extracted to `TheLine-Option-C/`, left untouched): a standalone React + Vite storefront demo with local-only ordering, sign-in and checkout simulations, its own catalog snapshot, image layers, 12 motion-study films and QA logs.
- The design: a dark theme (`#100c09` page, `#382119` panel, cream text, gold `#c78746` rules, mint `#a8e4c3` buttons; Alexandria, IBM Plex Sans Arabic, Anton).
- The home page is one pinned stage scrubbed over 4.2 viewport heights (2.4 on phones). A coffee bean splits along its crease, an iced latte rises on a stone, then four drink chapters with a selector rail.
- The four chapters use real product ids (87, 84, 81, 85) whose names and prices match `data/menu.json`.

### Produced
- **Not taken from the package:** its React app, demo cart, demo OTP, demo checkout and catalog snapshot. Parity rules keep Baianati's ordering UX and our Laravel backend. Only the look and the home-page stage were merged.
- **`data/scenes.json`:** a new `reveal` layout (the stage): scroll length, scrub, chapter stops, intro layers and texts, chapters (product id, ghost word, colour, layers) and the web films. The Step 4 sample scenes were moved, unchanged, to `data/scenes-step4-sample.json`.
- **Media:**
  - Image layers were copied to `prototype/img/scene/option-c/`, and `shop:sync-data` puts them in `public/story/img/scene/option-c/`.
  - Web films are in `prototype/media/option-c/` and go to `public/story/media/option-c/`: H.264, 1280 px landscape and 720 px portrait, no audio, keyframe every 6 frames, faststart, and a JPEG poster from the first frame.
  - The originals in the package are unchanged.
- **`site/app/Shop/Story.php`:** resolves the stage's media to URLs. It drops a chapter (with its stop) whose item is missing or unavailable, so every chapter opens a real menu item.
- **`site/resources/js/reveal.js`** (new): the stage, ported from `src/stage.tsx` to plain JS + GSAP ScrollTrigger.
  - It renders from the scene only; names and prices come from the live menu.
  - A chapter title opens the shared item sheet (`shop.js`). The rail seeks to a chapter, and the button opens `/menu`.
  - With reduced motion or Save-Data, the stage is still and shows the first chapter.
  - `story.js` mounts it and still runs any other scenes after it.
- **`site/resources/css/app.css`:** the stage CSS (from `stage.module.css`, scoped to `.reveal`), plus an "Option C look" layer for the whole storefront.
  - The layer re-points the storefront tokens to the dark palette and restyles surfaces, header, sheets, checkout, orders, footer, toast and cart bar.
  - All markup and behaviour stay the same. The team screens (`body.ops`) and Filament are untouched.
- **Header and footer:** the new `partials/brand.blade.php` lockup (the shop's own Arabic mark from its Baianati logo, inverted, beside "THE LINE / Coffee House Irbid"). The drawn `partials/logo` stays for QR cards and ops.
- **Fonts:** Anton and IBM Plex Sans Arabic were added. The theme colour is now `#100c09`.
- **Tests:** the home story test now checks the stage. A new test checks that an unavailable chapter item is dropped.
- **Tools:** FFmpeg was installed with Homebrew (this computer is a Mac). `.claude/launch.json` gained `site-alt` (port 8010), because port 8000 was in use by another session.

### Checks
| Check | Result |
|---|---|
| Site test suite | 197 passed |
| Desktop 1440 × 900, Arabic | Bean → split → iced latte on stone → chapters 01–04 with ghost word, colour, price and rail state; matches the package's own screenshots |
| Scroll back | Chapters return in reverse order to the bean (BERRY → MANGO → THE LINE) |
| Phone 375 × 812 | Heading top, rail under the drink, button at the bottom, no sideways overflow |
| English 1280 × 800 | LTR copy, "Mango Smoothie 3.00 JOD", Explore menu |
| Chapter title | Opens the real item sheet with the item's options and price |
| Menu, checkout | New look; same tabs, rows, sheet and steps; no console errors |

### Problems and fixes
- A closed item sheet stayed visible below the footer (`.item-sheet{display:flex}` beat the browser's closed-dialog rule; this was there before). Fixed with `.item-sheet:not([open]){display:none}`.
- The header lockup was clipped on phones. It is smaller under 560 px, and the words hide under 360 px.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Step 4 sample scenes (photo posters) | Option C stage as the only home scene; samples kept in `scenes-step4-sample.json` | CLAUDE.md: the package defines the home-page story |
| Package chapter title → product page | → the shared item sheet | Baianati UX parity: items open in the sheet |
| Package release flies the drink into a menu card | The drink fades as the stage unpins | The home page has no product cards; this is the package's own fallback |
| Light red/green storefront | Option C dark palette on every storefront page | The package's design; only the look changes |
| Package films drive nothing | Web versions made and listed in `scenes.json` `films`, not played | The package says the stage is driven by image layers; the films are kept ready |
| Package demo flows (OTP, checkout, failure simulation) | Not merged | Our real Livewire checkout, sign-in and orders stay |

### For the next shop's migration
- Check first whether a UI package is a whole app or only a home page. Merge only its look and story; keep the real flows.
- Map package chapters to real product ids and read names and prices from the menu at run time, so a price change never needs a scene edit.
- Re-point the storefront CSS tokens in one theme layer instead of rewriting each rule; then fix the few places that used text colour as a background.

## Dashboard app: item options in the product form

### Prompt
> على ابلكيشن الadmin ضيفل خيارات المنتج يعني مثلا اقدر احدد تصنيف منتج القهوه التركية اذا ساده او وسط من ااتطبيق نفسه مش من الداش بورد

### Produced
- **API:**
  - `PUT /products/{id}/options` replaces a product's option groups and values in the order sent, with the web admin's options editor rules:
    - both names required, type `radio` / `select` / `checkbox`, required or not
    - at least one value per group, each value's extra price 0–999
  - Groups and values sent with their id are changed in place; new ones are added and left-out ones removed.
  - Ids of another product are treated as new.
  - Every product in the API now carries its `option_groups`.
  - Orders keep their own copy of the chosen options (`order_lines.options`), so past orders never change.
- **App:**
  - A «خيارات الصنف» section in the product form, with each group, its values and their extra prices.
  - «إضافة خيار» opens `app/lib/screens/option_group_screen.dart`. It has the names, «اختيار واحد / أكثر من اختيار», «إجباري», and the values with add, remove and reorder; deleting a group asks first.
  - The options are saved with the product, and only when they changed.
  - After the first save the app keeps the ids the site returned, so a retry never adds them twice.
- **Tests:** 2 new site tests and 1 new app test.

### Checks
| Check | Result |
|---|---|
| Site test suite | 199 passed |
| `flutter analyze` / `flutter test` | No issues / 16 passed |
| Emulator, Turkish coffee | The form shows «السكر · اختيار واحد · إجباري» with its three values. A test value (+0.25) added in the app was saved: the old values kept their ids and the new value appeared in the menu data on `/menu` |
| Emulator, removing it | Deleted in the app and saved. The data is identical to the copy taken before the test (sort numbers set back by hand; the app numbers them from 0, which changes nothing on the menu) |
| Real phone | Not installed: not connected |

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Item options only in the web admin | Edited in the app too | The shop asked to change options such as Turkish coffee's sugar level from the app |
| The web admin's three types | The app shows «اختيار واحد» (radio, or select when it already was) and «أكثر من اختيار» (checkbox) | Circles and a list behave the same for the customer; the web admin can still pick the list look |
| — | The app numbers groups and values from 0 when it saves | Only the order matters on the menu |

### For the next shop's migration
- Build the options endpoint with the product form: a shop edits options as often as prices.
- Keep option edits as one replace-the-list call with ids, so the app never has to track adds and deletes one by one.

## Shop status: open, busy and paused

### Prompt
> Add a "busy" state for the shop. Read CLAUDE.md, docs/MIGRATION-LOG.md and docs/API.md first, then find how the receiving-orders switch works now and extend it. Do not build a second, separate switch.
> 1. One shop status with three values: open, busy, paused. Paused behaves exactly like the switch being off today. Migrate the current value.
> 2. Busy: customers can still order. Staff pick the extra delay (10, 20, 30 or 45 minutes) and when it ends (30 min, 1 hour, 2 hours, or until I turn it off). When it expires the status returns to open by itself, computed from the saved end time so it does not depend on a cron job.
> 3. Storefront: a clear Arabic/English notice with the extra delay on the menu, cart and checkout pages. Add the delay to any preparation time already shown. Check the status again on the server at checkout.
> 4. Control it from the Flutter app, /ops and the Filament admin, for both owner and staff. Show the current status in colour with the time left, and refresh it on other devices the way live orders already refresh.
> 5. API: return status, extra minutes and end time. Keep the old receiving-orders endpoint working so installed APKs do not break. Update docs/API.md.
> 6. Record who changed the status and when.
> 7. Test all three states, expiry, both roles, and a change from one device showing on another. Run the full test suite, build a new test APK, commit, and update docs/MIGRATION-LOG.md.
> Do not deploy, and never send anything to the live site.

### Produced
- **One status instead of the switch.**
  - `App\Shop\ShopStatus` is saved as the one shop setting `shop_status`: status, extra minutes, end time, and who changed it and when.
  - `ShopSettings::receivingOrders()` now asks it (open or busy means yes), so every place that checked the switch follows the status.
  - The `receiving_orders` setting is gone; there is no second switch.
- **Migration** `2026_12_26_114719_create_shop_status_changes_table`:
  - Carries the switch over: on becomes open, off becomes paused.
  - Records that as the first history row.
  - Its `down()` turns the status back into the switch.
  - Local result: the switch was off, so the local shop is paused.
- **Expiry without a job.** Busy keeps `ends_at`. Every read compares it with the clock, so busy reads as open from that moment on, on every screen and in the API.
- **History.** Table `shop_status_changes` holds status, extra minutes, end time, user, source (`app`, `ops`, `admin`, `api` for the old switch, `migration`) and time. The web admin shows the latest five.
- **Storefront:**
  - On the menu and checkout (the cart) there is a bar: «المحل مشغول هلأ، طلبك رح يتأخر حوالي 20 دقيقة زيادة» / "We are busy right now: your order may take about 20 minutes longer".
  - Checkout also has a note under the steps.
  - The extra minutes are added to the item sheet's preparation time, the checkout estimate and the order's saved `prep_minutes`, which the tracking page shows.
  - The home page and other pages stay clean.
- **Server checks at checkout:**
  - Livewire and `PlaceOrder` read the status again.
  - Paused refuses the order.
  - If the extra wait changed after the page was shown, the order is not saved; the customer sees the new time and confirms again.
- **`/ops`:** the switch became a coloured status block, with the time left, who changed it last, and three buttons.
  - «مشغول» opens a picker for the extra wait and the duration.
  - «موقوف» asks first.
  - It refreshes with the board's 5-second poll.
- **Web admin:**
  - A «حالة المحل» widget is at the top of the dashboard for the owner and staff, with the same buttons and picker and the recent changes.
  - It refreshes every 10 s and loads at once (not lazily).
- **API:**
  - New `GET/PUT /settings/status`.
  - `/live` adds `shop_status` and keeps `receiving`.
  - The old `/settings/receiving` still works: off sets paused, on opens a paused shop, and a busy shop stays busy.
  - `docs/API.md` has a new "Shop status" section.
- **App:** `app/lib/widgets/shop_status_bar.dart` replaces the switch on the live screen.
  - The bar is green, amber or red, with the extra wait and minutes left.
  - «تغيير» opens a sheet with the three statuses. Busy reveals the extra wait and duration chips; paused asks first.
  - It follows the 5-second live refresh.
  - It still reads an older server that only sends `receiving`.
- **Tests:** `site/tests/Feature/ShopStatusTest.php` (16 tests) and `app/test/shop_status_test.dart` (4). The two tests of the old switch now use the status.

### Checks
| Check | Result |
|---|---|
| Site test suite | 215 passed |
| `flutter analyze` / `flutter test` | No issues / 20 passed |
| Three states, expiry (time travel), both roles, old endpoint, history, server re-check at checkout | Covered by `ShopStatusTest` |
| Local `/menu`, busy +20 | The busy bar shows under the table bar; espresso's sheet shows «مدة التحضير: 25 د» (5 + 20) |
| Local `/checkout`, busy | The busy note shows |
| `/ops` → emulator | Busy +30 for 2 hours set on `/ops`; the emulator showed it amber with «باقي 120 د» on its next refresh |
| Emulator → `/ops` and web admin | Paused set in the app (with the confirm); `/ops` turned red on its own refresh; the admin widget and its history show it with the name, source and time |
| Real phone | Not installed in this step; the LAN test APK is built |

### Problems and fixes
- Filament loads dashboard widgets lazily, so the status widget was missing from the first page load. Set `$isLazy = false` and added it to the custom dashboard's widget list.
- In the app, «+30 د» showed as «30+ د» in Arabic, because Flutter moves the plus sign in right-to-left text. The Arabic texts now read «30 د زيادة» and, under «التأخير الزيادة», «30 د». The web keeps «+30 د», which renders correctly.
- The status set with tinker for the browser check is recorded as source `admin`; it is local only.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| A receiving switch (on/off) | One status: open, busy, paused | The shop needs "still open, but slower"; paused is the old "off" |
| — | The busy notice only on the menu and checkout (cart) pages | That is where a customer decides to order; the home page story stays clean |
| — | The extra minutes are saved in the order's `prep_minutes` | The tracking page and the team then show the time the customer was told |
| — | The old endpoint leaves a busy shop busy when an old build sends `receiving: true` | An older APK knows only on/off and must not end a busy period by accident |

### For the next shop's migration
- Build the shop status (open, busy, paused) from the start instead of an on/off switch, with its history table.
- Work out time limits from a saved end time when the value is read, not with a scheduled job.
- In Flutter, keep signs such as "+" out of Arabic strings; use a word ("زيادة") instead.

## Dashboard app: admin panel inside the app

### Prompt
> Add an admin panel entry to the Flutter dashboard app. Read CLAUDE.md, docs/MIGRATION-LOG.md and docs/API.md first.
> 1. In the three-dot menu at the top of the app, add "لوحة الإدارة" (English: "Admin panel"). Show it to the owner role only.
> 2. It opens the existing Filament admin (/admin) in a full-screen WebView inside the app. Do not rebuild admin pages in Flutter.
> 3. Automatic sign-in: the app calls a new Sanctum endpoint that returns a single-use login link, valid for 60 seconds, stored hashed, owner only and rate limited. Opening it starts a normal web session for that same user and redirects to /admin. Never put the API token in a URL or a log.
> 4. The WebView may open only our own site's host. Other links open in the phone's browser. Logging out of the app also clears the WebView cookies.
> 5. Everything must work from the phone: editing prices and products, uploading images from camera and gallery, saving forms, CSV export downloads, and order printing through Android print. Android's back button goes back inside the panel first, then returns to the app. Add loading, no-internet and expired-session screens with a retry button.
> 6. Check every admin page at phone width, in Arabic RTL, and fix tables, forms or buttons that are cut off.
> 7. Test: owner gets in; staff gets 403 from the endpoint even when calling it directly; a used or expired link fails. Run the full test suite, build a new test APK, commit, and update docs/API.md and docs/MIGRATION-LOG.md.
> Do not deploy, and never send anything to the live site.

### Produced
- **Single-use login link (site):**
  - Table `admin_login_links` (user, `token_hash` SHA-256, `expires_at`, `used_at`) and model `AdminLoginLink`.
    - `issue()` makes a 64-character secret and stores only its hash.
    - `redeem()` marks it used in one atomic update and accepts it only while unused, within 60 s, and while the user is still the owner.
    - Links that expired more than a day ago are pruned when a new one is issued.
  - `POST /api/v1/admin/login-link`: owner only (`403` for staff), 5 a minute per user. Answers `{url, token, expires_in}`.
  - `POST /admin/app-login` (web): takes `token` from the form body, starts the web session and redirects to `/admin`. A bad link ends any session and redirects to `/admin/login`. 10 a minute per IP. Left out of the CSRF check, since the single-use token takes the CSRF token's place.
- **App:** «لوحة الإدارة» in the three-dot menu, for the owner only. It opens `AdminPanelScreen` (`flutter_inappwebview`):
  - It asks for the link, then posts the token as the request body. The token is never in a URL, and `AdminLink.toString()` hides it.
  - Only the API's scheme, host and port open inside; other links and new windows outside go to the phone's browser. New windows from our site (the receipt) open in place.
  - Close and refresh buttons, a progress bar, and three screens: loading, «ما في إنترنت» and «انتهت الجلسة», each with «جرّب كمان مرة». Retry gets a fresh link.
  - Back goes back inside the panel first, then closes it.
  - Downloads: a page script catches Livewire's blob download (and plain downloads from our host), and a `theline/downloads` channel in `MainActivity` saves the file to Downloads (MediaStore on Android 10+), then shows a toast.
  - Print: `window.print()` calls Android's print screen.
  - Upload fields offer camera and gallery. A `FileProvider` with `res/xml/webview_capture_paths.xml` covers only the app's own files folder for the camera photo.
  - Sign-out deletes the WebView cookies and web storage.
- **Phone width (Filament, Arabic RTL):**
  - Pages: dashboard, orders, order view, customers, customer view, products, product create and edit, categories, sales units, users, contact messages, reports, the three settings pages, and the receipt.
  - No page was wider than the screen, but most tables scrolled sideways and hid the status, total, the «متوفر» switch and the row actions.
  - Secondary columns now show from `md` up: date, customer, channel, place and payment; image, options and «ظاهر بالمنيو»; email and language.
  - Categories and users put edit and delete in one «⋮» menu.
  - Every table now fits 411 px with its key columns and actions.
- **Tests:**
  - `site/tests/Feature/Api/AdminLinkTest.php` (8): owner gets in; staff `403` directly; guest `401`; customer `403`; used and expired links fail; unknown, missing and GET fail; a demoted owner's link fails; `429` on the 6th call.
  - `app/test/admin_panel_test.dart` (3): who sees the entry, the host rule, and the token kept out of `toString`.

### Checks
| Check | Result |
|---|---|
| Site test suite | 223 passed |
| `flutter analyze` / `flutter test` | No issues / 23 passed |
| Emulator: menu → panel | Owner opens the dashboard already signed in |
| Back button | Products → back → dashboard → back → app home |
| Camera upload + save new product | Photo from the camera uploaded; product saved with its image (temporary item, then deleted) |
| Gallery upload + price edit | Photo from the Android photo picker; price 1.75 → 2.25; «تم الحفظ» |
| CSV export (Orders) | `theline-orders-….csv` in Downloads, Arabic with BOM; toast shown |
| Print (order #1019) | Android print screen with the receipt (cancelled, nothing printed) |
| Outside link | Opened in Chrome; back returned to the panel unchanged |
| Expired session (cookies cleared) | «انتهت الجلسة»; retry signed in again |
| No internet (Wi-Fi and data off) | «ما في إنترنت»; retry after reconnecting loaded the dashboard |
| App sign-out | WebView cookies: 2 → 0 |
| Real phone | Not installed in this step; the LAN test APK is built |

### Problems and fixes
- `flutter_inappwebview` 6.1.5 does not build with this Android Gradle Plugin (`getDefaultProguardFile('proguard-android.txt')` is no longer supported). Pinned `6.2.0-beta.3`, whose Android part fixes it.
- The panel stayed on the loading screen: `_signIn` read `AppScope` from `initState`. It now runs after the first frame.
- The camera photo never reached the page: the plugin needs a `FileProvider` the app must declare (logcat: "Couldn't find meta-data for provider"). Added it, limited to the app's own files folder.
- The `/admin/orders/19` address used in the first width check was a 404: orders use their reference in admin URLs. Rechecked with the real one.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| — | WebView of the existing Filament admin | As asked; one admin to maintain |
| Token in a link URL | Token in a POST body to `/admin/app-login` | URLs end up in history and server logs |
| `flutter_inappwebview` 6.1.5 (stable) | 6.2.0-beta.3 | The stable one does not build with the current Android Gradle Plugin |
| — | WebView remote debugging only in debug builds | Needed for testing; release builds keep it off |
| All columns on phones | Secondary columns from `md` up; row actions in one menu | Status, total, switches and actions must be visible without sideways scrolling |

### For the next shop's migration
- Add the admin panel entry with the dashboard app from the start, and design the Filament tables for 400 px: pick each table's phone columns and use `visibleFrom('md')` for the rest.
- Declare the `flutter_inappwebview` `FileProvider` in the app manifest at once, or camera uploads silently fail.
- Filament record URLs may use a route key (here the order reference), not the id: take sample URLs from the list pages.

## Admin: products by category, and a new category from the product form

### Prompt
> Two changes to products in the Filament admin. Read CLAUDE.md and
> docs/MIGRATION-LOG.md first, then look at how the product list, product
> form and category resource work now. If any part already exists, keep it
> and do only what is missing.
>
> A. Products list grouped by category
> 1. Replace the one long list with one section per category, in the same
> order as the storefront menu. Each header shows the category name and its
> number of products.
> 2. Sections start collapsed and open with a tap. Pagination must never
> split a category or hide products.
> 3. Search covers all categories and opens the ones with matches. Add a
> category filter.
> 4. Keep every current action (edit, price, availability, image). Each
> section gets "+ منتج جديد", which opens the form with that category
> already selected.
> 5. Products without a category go in a last section, "بدون فئة". Do not
> move or change any existing product.
>
> B. New category from the product form
> 1. In product create and edit, add "+ فئة جديدة" to the category field
> with Filament's create-option form, reusing the existing category form
> and validation.
> 2. After saving, select the new category automatically and keep
> everything already typed in the product form.
> 3. Reject a duplicate Arabic or English name with a clear Arabic message.
> 4. Owner only, enforced by the category policy.
> 5. The category shows on the storefront once it has an available product.
> Clear any menu cache. Empty categories stay hidden from customers.
>
> Both must work well at phone width in Arabic RTL, including inside the
> app's admin panel WebView. Avoid one query per product or category. Test
> both parts, including that the product total is the same before and after
> and that staff are refused. Run the full test suite, commit, and update
> docs/MIGRATION-LOG.md.
> Do not deploy, and never send anything to the live site.

### Already there (kept)
- The category filter on the products list.
- The image, price, «متوفر» and «ظاهر بالمنيو» columns and the edit action.
- Products owner-only (`ProductPolicy`), and the storefront hiding empty categories (`Catalog::sections()` drops a category with no menu items).
- There is no menu cache to clear: the menu is read fresh on every request. Only shop settings are cached.

### Produced
- **A. Products list (`ProductsTable`, `ListProducts`):**
  - One section per menu section (`category_id`) in the menu's order (category `sort`, then id), with «بدون فئة» last.
  - Each header shows the name, the count in Arabic plural forms («منتج واحد», «7 منتجات», «16 منتج»), and «+ منتج جديد».
  - The list is not paginated, so all 90 products are on one page and no section is split.
  - Sections start closed and open with a tap. When a search or filter is set, the page opens every section left (the ones with matches); clearing them closes the sections again. A tap or a switch change in between is left alone.
  - «+ منتج جديد» opens `/admin/products/create?category_id=…`. `CreateProduct` checks the category exists and fills it in.
  - Queries: product counts per category come from one grouped query; categories are eager-loaded. The page runs under 20 queries in all.
- **B. New category (`ProductForm`, `CategoryResource::form`):**
  - «+ فئة جديدة» next to the «التصنيف الرئيسي» field on create and edit. It opens `CategoryResource::form()` itself (same fields, validation, image uploads), in one column on phones.
  - After saving, Filament selects the new category and leaves the rest of the product form as typed.
  - The shared category form gained:
    - unique Arabic and English names, with «في فئة اسمها بالعربي «…». اختار اسم ثاني.» (MySQL compares names without letter case);
    - a default order of last + 1;
    - for a new category only, the link (slug) is filled in from the English name.
  - Owner only: the action asks `Gate::allows('create', Category::class)` (`CategoryPolicy`).
- **Arabic validation:** `unique` and `alpha_dash` were missing from `lang/ar/validation.php` and showed as `validation.unique`. Added; the product form's link field benefits too.
- **Tests:** `tests/Feature/Admin/ProductSectionsAdminTest.php` (11):
  - sections in menu order with «بدون فئة» last, all products listed and none moved;
  - query count;
  - search and filter;
  - «+ منتج جديد» filling the category;
  - a category made from the create and edit forms, chosen, last in order, with the product count unchanged; hidden from the menu while empty and shown with an available product;
  - duplicate names refused with the Arabic message;
  - editing a category keeps its own name;
  - staff refused, and the button hidden when only the category policy says no.

### Checks
| Check | Result |
|---|---|
| Site test suite | 234 passed |
| Browser, desktop and 375 px | 11 sections in menu order, counts add up to 90; search «لاتيه» opened 2 sections with 8 products, keeping focus in the search box; the category filter opened one section; clearing closed them all |
| New category in the browser | Duplicate «فرابيه» / «frappe» refused in Arabic; «فئة تجربة» saved with sort 11, chosen, typed product names kept; not on `/menu` while empty; the edit page's window works too |
| App WebView (emulator, 411 px) | Sections fit with no sideways scroll; a tapped section shows price, «متوفر» and «تعديل»; «+ منتج جديد» opened the form with «فرابيه»; the «فئة جديدة» window fits; image from the camera and tab icon from the gallery uploaded; saved and chosen |
| Data | Test categories and their images deleted; 12 categories and 90 products, as before |

### Problems and fixes
- Filament decides closed sections once, when the table loads, so a search could not open them. `ListProducts` now compares the search and filters on each render and, when they change, opens or closes the sections in the page. This has to run in Livewire's `rendering` hook: a `js()` call made in `dehydrate` is never sent.
- Filament filters apply with a button, so `updatedTableFilters` would not see them. The render-time comparison covers both.
- `->authorize('create', Category::class)` on the create-option action checked the **product** policy, because Filament puts the page's model first in the arguments. Replaced with a closure that asks the category policy. The policy test caught it.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| A paginated list sorted by id | Sections by menu category, no pagination | As asked; 90 products load fine, and a page break would split a section |
| «تصنيف» everywhere in the admin | The new buttons and section say «فئة» («+ فئة جديدة», «بدون فئة») | The prompt's wording; the field labels keep «التصنيف» |
| The slug typed by hand | Filled in from the English name for a new category | The small window stays quick on a phone; an existing slug is never changed |
| A new category's order empty | Last + 1 | A new category goes last on the menu unless the owner picks another place |
| A category of only unavailable items | Still shows its items as unavailable | Platform parity (unchanged); only a category with no menu items is hidden |

### For the next shop's migration
- Group the admin products list by menu section from the start, unpaginated, with counts from one grouped query.
- In Filament, use a closure for `authorize()` on an action that checks a different model than its page.
- Ship `unique` and `alpha_dash` in the Arabic validation file.

## Dashboard app: category management in the admin tab

### Prompt
> Add category management to the "الإدارة" tab in the bottom navigation of
> the Flutter dashboard app, as native Flutter screens, not the WebView.
> Read CLAUDE.md, docs/MIGRATION-LOG.md and docs/API.md first, then look at
> what the الإدارة tab contains now and match its design. Keep everything
> already there, and keep the admin panel in the three-dot menu.
> 1. Add a "التصنيفات" entry in the tab. It lists all categories in menu
> order with Arabic and English names, product count and a "ظاهر بالمنيو"
> switch, plus search.
> 2. "إضافة تصنيف" opens a form with the same fields and validation as the
> Filament category form: Arabic name, English name, slug, visible in menu,
> order, home page order, image and tab icon. Fill the slug from the English
> name automatically, still editable. Default order is last.
> 3. Tapping a category opens the same form for editing. Delete asks for
> confirmation and is refused with a clear Arabic message if the category
> has products.
> 4. In the tab's product add/edit screen, if there is one, add "+ فئة جديدة"
> beside the category field. After saving, select the new category and keep
> everything already typed.
> 5. Add the Sanctum endpoints needed: list, create, update, visibility,
> delete, and image upload from camera and gallery. Share the validation
> and policy with Filament so the rules exist in one place. Reject duplicate
> names.
> 6. Owner only: hide it from staff in the app and return 403 from the API.
> 7. Changes must show in the Filament admin and on the storefront menu
> right away. Clear any menu cache.
> 8. Test every endpoint and both roles, run the full test suite, build a
> new test APK, open it on the emulator, commit, and update docs/API.md and
> docs/MIGRATION-LOG.md.
> Do not deploy, and never send anything to the live site.

### What was produced
- **One set of rules:** `site/app/Shop/CategoryRules.php` holds the category fields' rules (required, 255 long,
  unique names and slug, `alpha_dash` slug, order 0–65535), the Arabic duplicate-name messages, the image limits
  and folder, and the next order (last + 1). The Filament category form (`CategoryResource::form()`) and the new
  API both use it.
- **Policy:** `CategoryPolicy::delete` now gives its reason: staff get «هاي الميزة للمالك بس.» (403), and a
  category with products gets «ما بينحذف تصنيف فيه منتجات. انقل منتجاته أو أخفيه.» (422). Filament still hides
  its delete button for both.
- **API (Sanctum, owner only):** `Api/V1/CategoryController` and `Http/Resources/V1/CategoryResource`:
  `GET/POST /categories`, `PATCH /categories/{id}`, `PUT /categories/{id}/visibility`,
  `POST /categories/{id}/image` (`slot` image or image_tab) and `DELETE /categories/{id}`. Documented in
  docs/API.md, "Categories (owner)".
- **Menu cache:** there is none. The menu (`App\Shop\Catalog`) and Filament read categories on each request,
  so nothing needs clearing; the tests check the menu right after each change.
- **App:**
  - `screens/categories_screen.dart`: the list in menu order with picture, name in the app language, the other
    language's name, product count and «مخفي», a «ظاهر بالمنيو» switch (moves at once, goes back if refused),
    search over both names and the slug, pull to refresh, and «إضافة تصنيف».
  - `screens/category_form_screen.dart`: the Filament form's fields and checks; the slug follows the English
    name until typed by hand; order prefilled with the next one; image (640 px) and tab icon (160 px) from the
    camera or the gallery (`widgets/photo_picker.dart`); delete with a confirmation and the server's message.
    A category saved before a picture failed is not added twice on retry.
  - Admin tab: a «التصنيفات» card under the sales summary, owner only; the product list reloads after it.
  - Product form: «+ فئة جديدة» beside the category field (owner only). The new category joins the list and is
    chosen; everything typed stays.
- **Tests:** `site/tests/Feature/Api/CategoryApiTest.php` (10): list order and counts, create (last, in
  Filament), the shared rules, edit, visibility off the menu, a new category reaching the menu with a product,
  both image slots and bad files, delete refused with products and allowed when empty, staff `403` on all six
  endpoints with nothing changed, guest `401` and customer `403`. `app/test/category_test.dart` (2).

### Checks
| Check | Result |
|---|---|
| Site test suite | 244 passed (Filament admin tests 60 passed after the form change) |
| `flutter analyze` / `flutter test` | No issues / 25 passed |
| APKs | LAN `theline-dashboard-lan-debug.apk` (API 192.168.1.214:8001) and the emulator build, installed |
| Emulator, owner | «التصنيفات» card; 12 categories in menu order with counts; a duplicate «Frappe» refused in Arabic; slug `qa-test-cat` filled from the name; saved with order 11; search; image from the camera and tab icon from the gallery saved and shown; switch off saved; shown in Filament at once; «+ فئة جديدة» in the product form saved «QAsecond» (order 12), chose it and kept the typed name; deleting «فرابيه» refused with the Arabic message; both test categories deleted |
| Staff | Covered by the API tests (403 on every endpoint) and the app's owner check; no staff sign-in was made on the emulator |
| Data | Test categories, their uploaded files and the emulator's test picture removed; 12 categories as before |

### Problems and fixes
- Categories without an order (the hidden «كرواسون» and «العروض») sorted first in MySQL. The list now puts
  them last.
- Coming back from a form reopened the keyboard on the search box; the app now clears focus before opening a
  screen.
- `dart format` reformatted untouched files; those were restored, and only the changed lines were kept.
- A Livewire table test inside a Sanctum API test found no records (the API guard stays active); the test
  checks the web admin page as the owner instead.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Category rules only in the Filament form | `App\Shop\CategoryRules`, used by Filament and the API | The prompt: rules in one place |
| Delete refused as a plain 403 | 422 with the reason; 403 only for staff | The app can show why |
| A new category from the product form with order 11 typed in | Order left empty, the site puts it last | The product form does not load the category list's next order |
| The list title in Arabic always | Name in the app language, the other underneath | Matches the rest of the app in English |

### For the next shop's migration
- Put each resource's validation in one `App\Shop\…Rules` class from the start, and have policies return
  `Response` with the reason, so the API and Filament agree.
- Sort nullable `sort` columns with `orderByRaw('sort is null')` first.
- Run `dart format` only on the files you changed.

## Dashboard app: "Add category" beside "Add product" in the admin tab

### Prompt
> In the الإدارة tab of the Flutter app, add a "+ إضافة تصنيف" button beside
> the existing "+ إضافة منتج" button in the "توفّر المنتجات" header.
> 1. It opens the existing add-category form directly. Reuse that form, do
> not build a new one.
> 2. "إضافة منتج" stays the main filled red button. "إضافة تصنيف" is the
> same size and shape, but outlined.
> 3. The title and two buttons will not fit on one line on a phone, so put
> the title on its own line and the two buttons under it, side by side with
> equal width. No cut-off or wrapped text on small screens or with large
> system font.
> 4. After saving, return to the same tab, show a success message, and
> refresh the categories so the new one can be chosen in "إضافة منتج"
> without restarting the app.
> 5. Owner only, like the التصنيفات entry.
> 6. Test it, build a new test APK, open it on the emulator, commit, and
> update docs/MIGRATION-LOG.md.
> Do not deploy, and never send anything to the live site.

### What was produced
- `app/lib/widgets/products_header.dart`: the «توفّر المنتجات» header. The title is on its own line, with the two
  buttons under it, each `Expanded` to the same width and 52 px tall with the same rounded shape. «إضافة منتج» is
  filled; «إضافة تصنيف» is outlined in the brand red. Each label is one line in a `FittedBox(scaleDown)`, so it
  shrinks instead of wrapping or cutting off.
- `admin_tab.dart`: the header is used there. «إضافة تصنيف» is shown to the owner only and opens the existing
  `CategoryFormScreen`. After a save, it returns to the tab, shows «انضاف التصنيف «…»» and reloads the
  products and categories.
- `CategoryFormScreen`: when it is opened without the next order (from this button or from the product form's
  «+ فئة جديدة»), it fetches that order from `GET /categories`, so the field shows "last" here as well.
- `app/test/products_header_test.dart` (5 tests):
  - at 320 px with system font ×1 and ×2, and in English at ×1.3 and ×2, the buttons have equal width and
    height, sit under the title, and each label is on one line inside its button;
  - staff see only «إضافة منتج».

### Checks
| Check | Result |
|---|---|
| `flutter analyze` / `flutter test` | No issues / 30 passed |
| APKs | LAN `theline-dashboard-lan-debug.apk` and the emulator build, installed |
| Emulator, owner | Title on its own line, two equal buttons (filled and outlined). «إضافة تصنيف» opened the form with order 11. Saved «QAheader», came back to the tab with «انضاف التصنيف»; «إضافة منتج» listed «QAheader» at once |
| Emulator, system font ×2 | Both labels on one line, nothing cut off; the font was set back to ×1 |
| Data | The test category was deleted; 12 categories, as before |

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Title and «إضافة منتج» on one row | Title above, the two buttons in a row under it | As asked; two buttons do not fit beside the title on a phone |
| The form's own «انحفظ» on return | Replaced by «انضاف التصنيف «…»» | One clear message naming the new category |

### For the next shop's migration
- Lay out the admin tab's section headers as a title line plus a row of equal `Expanded` buttons from the
  start, and test them at 320 px with system font ×2.

## Dashboard app: the admin tab by menu list

### Prompt
> Change request: group the products in the dashboard app's "Management" (الإدارة) tab by category. Read CLAUDE.md, docs/MIGRATION-LOG.md, docs/BRIEF.md, docs/API.md and the code of the Flutter app's Management tab (today it shows one flat list of all products with an availability switch, a "not available" label and a "hidden from the menu" label), the category and product models, the existing category endpoints (if category management in the app was already built, reuse it), and the product endpoints first. Explain in simple Arabic what you do.
>
> Goal: the Management tab opens on a list of categories (the menu's lists). Tapping a category opens a screen with only the products of that category.
>
> Backend (Sanctum API, documented in docs/API.md):
> 1. An endpoint that returns the categories in the same order as the storefront menu, with Arabic and English names, the banner thumbnail if the category has one, the number of products, the number of available products and the number of hidden products. Include hidden categories for the owner, marked as hidden.
> 2. Products by category: the existing product endpoint takes a category filter and pagination, plus a search term. A product that belongs to several categories (the platform allows this) must appear in each of them. Keep every existing endpoint and response field working, with Accept-Language.
> 3. The availability switch keeps using the existing endpoint, and the response returns the fresh product and the fresh category counts, so the screen updates without a full reload. Keep the access rules exactly as they are now (do not widen what staff can do; test it).
>
> Flutter app (Arabic RTL, same look and colours as the rest of the app, docs/DESIGN.md):
> 4. Categories screen: a clear card per category with its banner thumbnail or an icon, its name, and a short line such as "12 منتج · 10 متوفر". A hidden category is marked. Pull to refresh, a loading skeleton, an empty state and an error state with a retry button. Keep the "receiving orders" switch at the top of the screen as it is today.
> 5. Category products screen: the category name as the title, a back button (the system back button works too), the products of that category with the same cards as today (name, price, availability switch, status labels), a search box that filters inside the category, and pull to refresh. Load products in pages so a long category stays fast. After a switch is toggled, the card and the counts on the categories screen update right away, and a failed change rolls back with a clear message.
> 6. A search field on the categories screen that finds a product across all categories and opens it in the right list. Remember the last opened category only for the current session.
> 7. Keep the push and sound code, the orders tab and the Today tab untouched. Build a new debug APK against the local site and test it on the emulator: open the Management tab, open a category, toggle a product and see the counts change, use back, use search, and check a product that lives in two categories.
>
> Tests and finish:
> 8. Feature tests for the categories endpoint with counts and order, the category filter and pagination, the multi-category product, the roles, and the switch response. Run flutter analyze and the app tests.
> 9. Add the change to docs/MIGRATION-LOG.md and docs/BRIEF.md (from / to / why), then commit.
>
> Do not deploy anything, and never send anything to the live site.

### What was produced
- **Membership in one place:** `site/app/Shop/ProductCategories.php`.
  - A product is in its section (`products.category_id`) and in every category linked in `category_product`.
  - It gives each category's counts (products, available, hidden from the menu) in one grouped query, the
    products in a category (or in none), and a product's category ids.
- **API:**
  - `GET /products/categories` (both roles): lists in menu order with counts and the banner thumbnail. The owner
    also gets hidden categories with `visible: false`. «منتجات أخرى» (`id: null`) comes last for products in no
    category.
  - `GET /products` takes optional `category` (an id or `other`), `search`, `page` and `per_page`, and then answers
    with a page (`data`, `links`, `meta`) whose products carry `category_ids`. Without them the answer is the old
    grouped list, unchanged.
  - `PATCH /products/{id}` keeps `data` and adds `category_counts` for every list the product was or is in.
  - Access is unchanged: staff keep the list and the switch, and `/categories` stays owner only.
- **App:**
  - The tab:
    - The sales summary, the «التصنيفات» entry and the «إضافة منتج» / «إضافة تصنيف» header stay. The
      receiving-orders bar above the tab is untouched.
    - Under them: a search across all lists, then one card per list with the banner or an icon, the name, and
      «12 منتج · 10 متوفر» (plus «· 1 مخفي»).
    - Marks for «مخفية عن المنيو» and «آخر قائمة فتحتها». The last-opened mark is a static field: it lasts while
      the app runs only.
    - Loading skeleton, empty and error states with a retry button, and pull to refresh.
  - `screens/category_products_screen.dart`:
    - The list's name as the title, with the app bar's and the system back.
    - Search inside the list, pages of 30 loaded while scrolling, and pull to refresh.
    - The same product cards (`widgets/product_row.dart`, moved out of the tab).
    - A switch moves at once and hands the answer's counts to the lists. A failed change goes back with «ما انحفظ
      التغيير على «…»، رجعناه زي ما كان.» and the server's reason.
  - A search result opens the product's own list (its section first, «منتجات أخرى» when in none), filtered to
    its name.
  - The orders tab, Today tab, push and sound code are unchanged.
- **Tests:**
  - `site/tests/Feature/Api/ProductCategoriesApiTest.php` (9):
    - order and counts, hidden lists for the owner only, names by language;
    - pages and bad filters, the two-category product, search inside a list and across all;
    - the unfiltered list unchanged;
    - the switch's counts, a product moving between categories;
    - guest, customer and staff access.
  - `app/test/product_lists_test.dart` (3).

### Checks
| Check | Result |
|---|---|
| Site test suite | 253 passed |
| `flutter analyze` / `flutter test` | No issues / 33 passed |
| APKs | LAN `theline-dashboard-lan-debug.apk` (API 192.168.1.214:8001) and the emulator build, installed |
| Emulator: the lists | 12 lists in menu order with banners and counts. «كرواسون» and «العروض» marked hidden; «منتجات أخرى» last with «لاتيه» marked «مخفي من المنيو» |
| Emulator: the switch | «فرابيه» opened with its 6 products. Turning off «فرابيه تشيزكيك» changed «فرابيه» to «6 منتجات · 5 متوفر» and «العروض» to «0 متوفر» with no reload. The same product was in «العروض» and was turned back on there; both counts came back |
| Emulator: back and search | The system back and the app bar's back both return to the lists, with the last list marked; the mark was gone after an app restart. Searching "cheese" found «فرابيه تشيزكيك» in «فرابيه، العروض» and opened it in «فرابيه», filtered |
| Not checked on the device | A failed switch (the local server was not stopped, since another session runs it), and a second page: every list has under 30 products. Both are covered by code paths and the API tests |
| Data | #87 is available again; nothing else changed |

### Problems and fixes
- A test sent an Arabic search word in the URL unencoded and matched nothing. The app encodes it (Dio
  `queryParameters`), and the test now uses `http_build_query`.
- On the emulator, a Back press with the keyboard already closed left the app (the tab's existing behaviour).
  That broke one round of the manual check; it was repeated from a clean start.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| A new endpoint for a category's products | Filters on the existing `GET /products`, switched on only by the new parameters | The prompt; old app builds keep the grouped answer |
| Staff see every category | Staff see the menu's categories; hidden ones for the owner only | As asked; staff can still filter a hidden category by id, which shows nothing they could not already switch |
| A product in two lists searched from the lists screen | Opens in its own section first | That is where customers see it |
| "Last opened" restored as a screen | A mark on the card | Reopening a screen by itself would surprise the team; the mark is enough to find it |

### For the next shop's migration
- Build the admin tab around the menu lists from the start, with category membership (section plus links) in
  one class and the switch answering with fresh counts.
- Encode non-Latin query strings in feature tests.

## Dashboard app: the admin panel signs in with the login page

### Prompt
> Change how "لوحة الإدارة" in the app's three-dot menu signs in. Read
> CLAUDE.md, docs/MIGRATION-LOG.md and docs/API.md first.
> 1. Remove the automatic sign-in completely: the app code, the single-use
> login link endpoint, its route, stored tokens and tests. Remove any
> leftover table with a new migration.
> 2. Every time the panel is opened, show the normal Filament login page
> asking for email and password, even if the owner signed in a minute ago.
> 3. End the panel session when it is closed with X or the back button, and
> when the app is closed: log out on the server and clear the WebView
> cookies, cache and storage. Also clear them before each opening, in case
> the app was killed.
> 4. Remove "remember me" inside the app, and do not save or autofill the
> password. Keep it working in a normal computer browser.
> 5. Choosing a photo, using the camera, printing or briefly switching apps
> must not sign the user out or lose a half-filled form.
> 6. After 15 minutes without use inside the app, ask for the login again.
> 7. Limit wrong attempts, with a clear Arabic message that does not reveal
> whether the email exists.
> 8. The menu entry stays owner only. Signing in or out of the panel must
> not sign the user out of the app itself or stop order notifications.
> 9. The login page must look right on a phone in Arabic RTL, with a
> show-password button and the keyboard not covering the fields.
> 10. Test all of this, run the full test suite, build a new test APK, open
> it on the emulator, commit, and update docs/API.md and
> docs/MIGRATION-LOG.md.
> Do not deploy, and never send anything to the live site.

### What was produced
- **Removed:** `AdminLinkController`, `AdminAppLoginController`, the `AdminLoginLink` model and factory, both
  routes, the CSRF exception for `admin/app-login`, `AdminLinkTest`, and in the app `adminLoginLink()` and
  `AdminLink`. A new migration drops `admin_login_links` with every stored link; the old create migration stays
  so the history runs in order.
- **Site:**
  - `App\Filament\Pages\Auth\Login` (registered with `->login(Login::class)`): inside the app, no «تذكرني», no
    autofill hints, a show-password button. The in-app flag is set on mount and locked. Wrong attempts: 5 per
    email and IP in 15 minutes on top of Filament's 5 a minute, one message for a wrong password and an unknown
    email.
  - `App\Http\Middleware\AdminAppSession` (panel middleware and the `web` group, for Livewire requests): for the
    app's WebView only, 15 minutes without use logs out and redirects to the login page, which says «خلصت الجلسة».
    `wire:poll` refreshes are not use.
  - The shop's Arabic and English login messages in `lang/vendor/filament-panels/*/auth/pages/login.php`.
- **App** (`screens/admin_panel_screen.dart`, `MainActivity.kt`):
  - Every opening clears cookies, web storage and the cache, turns autofill off, and loads `/admin/login`.
  - X, back from the first page, and the app closing: Filament's logout from the page, then everything cleared
    again and autofill back on. The app's token and push device are never touched.
  - A 15-minute idle timer reset by touches, typing and page loads; a return from the camera, gallery, print or
    another app checks it but does nothing else.
  - The focused field scrolls to the middle when the keyboard opens.
  - After sign-in the login page leaves the history, so back from the dashboard closes the panel.
- **Tests:** `site/tests/Feature/Admin/AdminAppLoginTest.php` (12): the removed routes and table; the in-app login
  page and its form; a computer browser keeps «تذكرني»; signing in from the app is never remembered; the locked
  flag; the same message for both failures; the attempt limit and its Arabic notice; 15 minutes ends an in-app
  session but not a browser's; polls are not use; logging out of the panel keeps the API token and the push
  device. `app/test/admin_panel_test.dart` now checks the login address, the idle rule and the user-agent mark.

### Checks
| Check | Result |
|---|---|
| Site test suite | 257 passed |
| `flutter analyze` / `flutter test` | No issues / 35 passed |
| APKs | LAN `theline-dashboard-lan-debug.apk` (API 192.168.1.214:8001) and the emulator build, installed |
| Emulator: opening | The login page in Arabic RTL with email, password, the show-password button and no «تذكرني»; the user agent ends with `TheLineDashboard` |
| Emulator: keyboard | Both fields and the sign-in button stay above the keyboard; no autofill suggestions |
| Emulator: wrong sign-in | A made-up email showed «البريد الإلكتروني أو كلمة المرور مش صحيحين.» |
| Emulator: closing | X and Back both return to the orders with the app still signed in; reopening shows a clean, empty login page |
| Not checked on the device | Signing in with the real owner account, uploads and the 15-minute limit while signed in: they need the owner's password, which is never typed by Baianati's tools. The site side is covered by the tests |

### Problems and fixes
- The keyboard first covered the sign-in button: the WebView shrank but the page did not scroll. A small page
  script now scrolls the focused field to the middle on focus and on resize.
- Filament's notifications are pulled after the page loads, so the «خلصت الجلسة» notice is tested on the login
  component, not in the first HTML.
- The user factory gives every user a remember token, so the "never remembered" test starts from none.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| A single-use link signs the owner in | Filament's login page every time | The prompt: the panel must ask for the password, even a minute later |
| One idle rule for every browser | 15 minutes for the app's WebView only, marked by its user agent | The prompt keeps a computer browser as it is; the mark only makes rules stricter, so faking it gains nothing |
| Polls count as use | A `wire:poll` refresh is not use | The orders table refreshes every 10 seconds and would keep the session alive forever |
| Attempts limited per IP only | Also 5 wrong per email and IP in 15 minutes | Filament's 5 a minute alone allows 300 guesses an hour |

### For the next shop's migration
- Open the web admin in the app with its normal login page from the start; never build a sign-in link from the
  API token.
- Mark the WebView in its user agent and keep in-app rules on the site, so they hold even if the app is killed.
- Do not count `wire:poll` requests as use in any idle limit.

## Dashboard app: the side menu with every web admin section

### Prompt
> بدي أعدّل تطبيق الداشبورد (app/):
> 1. ضيف زر ☰ (ثلاث خطوط) فوق بالجنب، بيفتح قائمة جانبية (Drawer) من اليمين لأنه التطبيق عربي.
> 2. القائمة فيها كل أقسام لوحة الأدمن على الموقع (/admin): الطلبات الحية، طلبات اليوم، كل الطلبات، المنيو (الكاتيجوري والأصناف والخيارات والتوفر)، الطاولات وكروت QR، إعدادات الدفع، إعدادات المتجر، الزباين، رسائل التواصل، التقارير، ومفتاح استقبال الطلبات، وتسجيل الخروج تحت.
> 3. الصلاحيات نفس الموقع بالزبط: المالك (owner) بيشوف كل الأقسام، والموظف (staff) بيشوف الطلبات وشاشة الطلبات الحية بس. والسيرفر لازم يرفض أي طلب من staff لقسم مش إله، مش بس يخفيه من القائمة.
> 4. إذا في قسم مش موجود بالـ API، ضيفه للـ API بنفس صلاحيات الأدمن، واكتب الاختبارات، وحدّث docs/API.md.
> 5. ورجيني أول شكل القائمة على المحاكي قبل ما تكمّل كل الأقسام.
> 6. سجّل التعديل بـ docs/MIGRATION-LOG.md وبـ docs/BRIEF.md (من / إلى / ليش). ما تغيّر أي سعر، وما تبعت إشي للموقع الحقيقي.

The drawer was shown on the emulator first; Baianati approved it ("Approved, continue") before the sections
were built.

### What was produced
- **App drawer** (`widgets/app_drawer.dart`): a ☰ button at the start of the app bar (right in Arabic) opens a
  drawer from the right. Header with the account and role; the order-receiving switch (on = open, off = paused
  after a confirmation, busy shown as such); groups Orders (live, waiter calls, today, all orders), Shop (menu,
  tables and QR, customers, contact messages, reports), Settings (payments, store), the web admin (owner), then
  the language and sign-out at the bottom. The old three-dot menu moved into it. `AdminSection.visibleTo()` gives
  staff the Orders group only, and the «الإدارة» tab is hidden for staff.
- **Section screens** (`screens/sections/`): all orders (search, status filter, 30 a page, opens the order),
  tables and QR cards (add, edit, switch on/off, delete without orders, the QR code drawn from the site's own
  modules, copy and open the link), customers (search, figures, last 20 orders, tap to call), contact messages
  (unread filter and count, opening marks read, reply by phone, WhatsApp or email, delete after a confirmation),
  reports (the sales summary plus sales day by day), payment and store settings (the web pages' fields; the whole
  page is sent back, so untouched values stay; leaving with unsaved edits asks first).
- **Site:**
  - `EnsureOwner` middleware (`owner` alias) on one route group: products, categories, reports, sales units,
    customers, contact messages and settings answer staff with `403` «هاي الميزة للمالك بس». Staff keep live,
    orders, shop status, waiter calls, devices and `/me`.
  - New endpoints: `GET /orders` (the web orders list's filters and search), `/sales-units` (CRUD, `409` when a
    unit with orders is deleted, `/qr` as SVG or `?format=rows`), `/customers` and `/customers/{id}`,
    `/contact-messages` (list, read, delete), `GET|PUT /settings/{payments|storefront|delivery}`.
  - The Filament settings pages' `keys()`, `prepareValues()` and `checkValues()` are now public static, so the
    API saves with exactly the web page's tidying and cross-field checks. `QrCode::rows()` gives the modules.
- **Tests:** `AdminSectionsApiTest` (32, with a data set of 23 owner endpoints refused to staff, nothing changed
  by a refused call); `AdminApiTest` and `ProductCategoriesApiTest` now act as the owner, and staff are refused on
  the menu. App: `drawer_sections_test.dart` (3) and `settings_paths_test.dart` (2).
- **Docs:** `docs/API.md` (roles, `GET /orders`, "Admin sections (owner)").

### Checks
| Check | Result |
|---|---|
| Site test suite | 289 passed (one earlier run stopped with "Premature end of PHP process" in an unrelated board test; the rerun passed whole) |
| `flutter analyze` / `flutter test` | No issues / 40 passed |
| APKs | LAN `theline-dashboard-lan-debug.apk` (API 192.168.1.108:8001) and the emulator build, installed on emulator-5554 |
| Emulator (owner) | Drawer, all orders, tables, a QR card (scannable shape, finder patterns not mirrored in RTL), customers, messages (empty state), reports with the daily bars, payment and store settings with the saved values |
| Not checked on the device | The staff view (needs a staff password, which Baianati's tools never type; covered by the unit and API tests), and saving settings from the app (covered by the API tests; nothing was saved, so no setting or price changed) |

### Problems and fixes
- The API let staff add and edit products and categories through the product routes, although the web admin is
  owner only there. Fixed by the owner route group; the old staff tests were moved to the owner.
- The app has no SVG library, and adding one needs approval: the QR card is drawn from `?format=rows` instead.
- Two emulator taps landed on the Android home screen and opened a Google sign-in screen; it was closed with Back
  and nothing was typed.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Staff could use product and category API routes | Owner only on the server | The prompt: the same roles as the web admin, refused on the server |
| Three-dot menu (admin panel, language, sign out) | The drawer | One place for every section |
| «الإدارة» tab for everyone | Owner only | Staff see orders and the live screen only |
| Delivery settings in the app | API only (`/settings/delivery`); the app edits them in the web admin from the drawer | Not in the prompt's list, and distance bands need the web's table editor |
| Printing QR cards in the app | Show, copy and open the link; print from the web admin | The web admin already prints the card at size |

### For the next shop's migration
- Put every owner-only API route in one `owner` middleware group from the start, and test a data set of every
  owner endpoint as staff.
- Make settings page rules static and shared, so the API and Filament can never drift apart.
- Send QR codes to the app as module rows; no image library is needed on either side.

## Step 10b — Baianati's credit line on every page and app screen
- Date: 2026-12-28. Protocol Step 10b (JO LION worked example, version of 28 Dec 2026). A standing step: the line is Baianati's credit, so nothing in it belongs to the shop signature.

### Prompt (in full)
Baianati's words, in order: «اقرآ هاد الملف كثير منيح بدي اطبقه على بروجكت the line واعطيني خطوة بخطوة من البداية كيف ابلش» (with the protocol PDF), then «بلش» on the proposed order (10b first), then «بلش» again for this step. The look is not decided again here: it was approved for JO LION in four rounds (2026-12-24 and 25).

### Reusable prompt
The protocol's Step 10b reusable prompt, unchanged. For this project the files were made here, because baianati-reference/jolion predates Step 10b and holds none of them.

### What was produced
- Logo: `assets/baianati/baianati-wordmark.png` (the company's published file, sent by Baianati in chat; the network here cannot reach baianati.com). `docs/tools/baianati-logo.py` (Python with Pillow, so it runs without the Mac's PHP) makes `site/public/images/baianati.png` and `baianati-white.png` at 642 × 246, and the white one also goes to `app/assets/images/`.
- Site: the component `components/powered-by.blade.php`, with inline styles so it works without the site's stylesheet. It ends the footer (every storefront page), the team screens' layout (`/ops`, sign-in, QR cards), the order print page (on screen only; hidden in print), every Filament page and its sign-in page (render hook `panels::footer`, both logos switched by the admin's theme), and the shop's own error pages.
- New: the shop's own error pages 403, 404, 419, 429, 500 and 503 (`resources/views/errors/`), in both languages, standalone (no database, no Vite), so the line is on them too. The framework's plain pages had no line and no brand.
- Footer: the © line no longer ends with "· Baianati"; the new line says it, with the link.
- `config/shop.php` 'credit' (URL and label).
- App 1.0.1: `PoweredBy` in `app/lib/widgets/powered_by.dart`, the last item of every screen's scrolling list (live, waiter, today, orders, order page, products, categories, forms, customers, tables, messages, reports, settings, sign-in). Not in the drawer, dialogs, sheets or loading states. The admin panel screen shows the web admin, which carries the line itself.
- Tests: `site/tests/Feature/PoweredByTest.php` (the page list read from the routes, exactly one line each; print, admin and error pages), `app/test/powered_by_test.dart` (the widget's size, and a scan that fails when a screen scrolls without the line).

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| "© … · Baianati" in the footer | The © line without the company | The credit line says it, with the link |
| Framework error pages | The shop's own, bilingual, standalone | The protocol puts the line on error pages; they must also work when the site does not |
| JO LION's `baianati-logo.php` (not in the reference copy) | `docs/tools/baianati-logo.py`, same method | Same output; runs anywhere Python and Pillow are |
| JO LION's `PageList` refactor in the app | `PoweredBy` added as the last item of each existing list | Same result with a smaller change; the source-scan test keeps new screens honest |

### Checked (local site on 127.0.0.1:8000, the app's built-in browser)
- Exactly one line on /home, /menu, /about, /contact, /terms, /privacy, /checkout, /orders, /ops/login, the admin and the 404 page.
- Phone 375 px: the footer ends with the line, beside the WhatsApp button without touching it; the logo loads at 642 px wide and shows at 100. Phone 320 px: the 404 page and the admin (dark theme, the white logo shown and the coloured one hidden).

- Run by Baianati on the Mac: `PoweredByTest` 4 passed (38 assertions); `npm run build` clean; `flutter analyze` no issues; `flutter test` 42 passed.

### Problems and fixes
- PHPUnit 12 stopped before running any test: `phpunit.xml` lists `tests/Unit`, which had been gone since Step 5. Added `tests/Unit/.gitkeep`.
- The full suite ran out of PHP's default 128 MB in BoardTest (seen once before, in Step 7). `phpunit.xml` now sets memory_limit 512M for tests only; the whole suite then passed (run by Baianati).
- The network here cannot reach baianati.com, so the logo could not be downloaded; Baianati sent the published file in chat.

### Not checked yet
- The admin's light theme; English pages. (The app was checked on a real phone; see "Real-phone check of Steps 10b and 8".)

## Step 8 (parts 1 and 2) — own sound per alert, and the customer's live order status
- Date: 2026-12-28. Protocol Step 8 (JO LION worked example, version of 28 Dec 2026). Part 3 (Google Maps delivery) waits for this shop's own Google Cloud key; home delivery stays OFF at launch (BRIEF 8.2).

### Prompt (in full)
«بلش», on the proposal to start Step 8 with the two parts that need nothing from Baianati: «صوت للجرسون غير صوت الطلب الجديد … حالة الطلب لايف عند الزبون».

### Reusable prompt
The protocol's Step 8 reusable prompt, points 1 and 2 (and the tests of point 4 that belong to them). Points 3 and 6 (map, key) come with part 3.

### What was produced
- **Sounds.** `docs/tools/make-waiter-chime.py` makes the waiter chime (three slow rising bell notes, C5 E5 G5): `app/assets/sounds/waiter_chime.wav` (3 s) for the open app and `res/raw/theline_waiter.wav` (6 s) for the new channel `theline_waiter`. `ops.js` plays the same recipe with Web Audio. The new-order bell, alarm and channel are unchanged. The board writes `data-orders` and `data-calls`; with both waiting the bell rings first and the chime follows 2.2 s later, repeating every 5.5 s. In the app `Alarm` plays a pattern: the alarm for orders, the chime for calls, and with both the alarm twice, then the chime.
- **Pushes.** `StaffPush` sends data only (`type`, `title`, `body`, `channel`, the ids); no Firebase `notification` payload. The app's background handler shows each push on the channel of its type, in a group of its own, category alarm; a tap opens the order through the notification's payload. App 1.0.2.
- **Live status.** `GET /live/orders` (`LiveOrdersController`, `ReadOnlySession` middleware, so polling never writes the session) lists the customer's open orders and those that ended in the last 30 minutes, with a `stamp` that changes on every status, payment review and cancel. `resources/js/orders-live.js`, on every storefront page for a signed-in customer: every 4 s while an order is open, nothing while the tab is hidden, at once when it comes back, and stops when no order is open. On a change: a toast («طلبك #1001: …», the payment review when only that changed, the cancel reason with a cancel), a chip with the open order on every other page, the order page redrawn through Livewire's `order-changed` event (its own 10-second `wire:poll` is gone), and the pills on "My orders" updated in place.
- **Tests.** Site: `LiveOrdersTest` (9), `StaffPushTest` and `OrderTrackingTest` updated. App: `test/alerts_test.dart`.
- **Docs.** API.md (pushes), BRIEF 8.2 (two rows), CLAUDE.md (the waiter channel).

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| One bell for orders and calls | A chime for calls; the order sound untouched | The team already knows the order sound |
| Notifications shown by Firebase | Data only, shown by the app, one group each | Android 16 mutes grouped notifications from the second on (JO LION Step 8) |
| Livewire polling every 10 s on the order page | A read-only endpoint polled every 4 s from every page; the order page redraws on a change | Under 5 seconds, no session writes, works on any page |
| A notification while the app is open | None: the open app's own alarm rings | No double sound |

### Checked (run by Baianati on the Mac)
- Site: the whole suite 301 passed and 1 failed: the new test that looks for the live-status URL in the page expected one backslash before each "/", but the URL sits inside `JSON.parse('…')`, where it gets two. Pattern fixed; `LiveOrdersTest` then 9 passed.
- `npm run build` clean; `flutter analyze` no issues; `flutter test` 45 passed.

### Not checked yet
- The emulator: app open, and app closed with the screen off, an order, a second order and a waiter call in a row (alarm, alarm, chime); a tap on an order's notification.
- Two tabs (customer and `/ops`) at phone and desktop size: acceptance, a step and a cancellation reaching the customer within 5 seconds.
- The sounds by ear.

## Step 8 (part 3) — delivery distance by map
- Date: 2026-12-28. Protocol Step 8, point 3 and its tests. Built and tested without a Google key; the real map waits for this shop's own key. Home delivery stays OFF at launch (BRIEF 8.2).

### Prompt (in full)
«خطوة 8», on the choice between the map part of Step 8 (needs the Google Cloud key) and Step 9.

### What was produced
- `App\Shop\Maps\DrivingDistance`: Routes API `computeRoutes`, DRIVE, field mask `routes.distanceMeters`, 5-second limit, an answer kept 10 minutes per rounded pair of points. No server key, an error, no route or a time-out: the straight line × 1.3, marked `estimated`.
- Checkout: the address sheet shows `partials/pin-map.blade.php` (map, place search with Places API (New) `PlaceAutocompleteElement`, a movable classic Marker, "use my location"; no pin until one is placed). The page sends only the point (`pin-picked`); the server measures, shows the distance (marked when estimated) and the fee, measures again on save (a distance set by hand in the page changes nothing), and again at "Confirm" only when the shop has moved its pin. The demo slider stays only for a local build without a server key.
- The order keeps the pin and `estimated` in its address; `Order::mapUrl()` and `distanceEstimated()`. Map links and the estimate mark on the live screen, in the admin's order page and in the API (`lat`, `lng`, `distance_estimated`).
- Admin delivery settings: the same map above the lat / lng fields; it fills them. The app reaches it through its web admin panel.
- Keys: `GOOGLE_MAPS_BROWSER_KEY` and `GOOGLE_MAPS_SERVER_KEY` in `site/.env` only (`config/services.php`, `.env.example`); `phpunit.xml` empties both, so no test asks Google.
- Tests: `DrivingDistanceTest` (6), six new checkout tests (a band from a faked Routes answer, tampering, a pin needed, out of area, no key, a moved shop pin); the two older delivery tests now say they use the demo slider.

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| Distance from a demo slider | Server-side driving distance from the pin; the slider only on a local build without a key | Never trust the browser |
| A map pin on a default point | No pin until the customer places one | An untouched pin would charge a wrong fee |
| AdvancedMarkerElement (needs a map ID) | The classic Marker | One setting less per shop (JO LION Step 8) |
| The shop's pin from an app screen of its own | The web admin's map, which the app opens in its admin panel | One map, one key; delivery settings are already edited in the web admin from the app |
| Fee worked out again at order time | The fee shown is the fee charged; measured again only when the shop moved its pin | No surprise at the last tap |

### Checked (run by Baianati on the Mac)
- `npm run build` clean. The suite first failed 13 tests because it ran before the build (the manifest had no `pin-map.js`): build first, then test. Then 313 passed and 1 failed: the moved-pin test stubbed Routes twice, and `Http::fake` keeps the first stub for a URL; it now uses `Http::sequence()`. `CheckoutTest` then passed whole.

### Problems and fixes
- Run `npm run build` before `php artisan test` whenever a new script is added: pages that load it fail until the manifest has it.
- Two `Http::fake` stubs for one URL: the second never answers. Use `Http::sequence()`.

### Not checked yet
- The real map, search and a real driving distance: no Google key for this shop yet.
- The map screens in the browser at phone and desktop size (delivery is OFF, so it shows only once switched on).

## Real-phone check of Steps 10b and 8
- Date: 2026-12-28. Baianati, on a real Android phone over wireless debugging, the debug build against the Mac's site on the local network (port 8001). Reported: «عملت التيست الهم كلهم وزبطو».
- Passed:
  1. The credit line at the end of the app's screens; a tap opens baianati.com.
  2. A new order with the app open rings the order alarm and stops once accepted.
  3. A waiter call with the app open rings the chime and stops once handled.
  4. App closed and screen off: an order, a second order and a waiter call in a row each ring with their own sound, as three separate notifications.
  5. A tap on an order's notification opens that order.
  6. The customer's order page in the phone's browser follows an acceptance from the app within 5 seconds, without a refresh.
- Delivery map: tried by Baianati with two test bands (0–3 km 1 JOD, 3–7 km 2 JOD, made up for the test, not the shop's prices); the Google key is in site/.env. Afterwards delivery was switched off again and both bands removed, as agreed for launch; the shop's pin is unchanged.

## Step 9 — feature gap review
- Date: 2026-12-28. Protocol Step 9. Nothing built. The repository has been on GitHub since this project's Step 1 (private, branch master), so the GitHub half of the step was already done; the history was scanned for Google keys earlier today (none).

### Prompt (in full)
«بلش», on the proposal to start Step 9.

### What was produced
- `docs/FEATURE-REVIEW.md`: what exists, 5 must, 7 should and 7 nice items with evidence, size and needs, three questions outside the code (JoFotara e-invoicing, the real hours, the WhatsApp sender) and a build order.
- Found while reviewing: the WhatsApp links carry the platform's wrong number `9620798109090` (item 2), the same bug JO LION had.
- The numbered short list went to Baianati to pick from; the choice becomes Step 10.

## Step 10 — the features Baianati picked from the review
- Date: 2026-12-28. Protocol Step 10.

### Prompt (in full)
«ليش بدنا واتساب لشو؟» → «اجل فقره الكود والواتساب» (item 1 deferred) → «شو الخطوة يلي بعد» → «موافق بلش» on the proposal: 2, 8, 4, 7, 5, 10, 11 (they need nothing from outside).

### What was produced (details in BRIEF 8.11)
- 2: `App\Shop\WhatsApp::normalize`, the config fixed, `ShopSettings` puts a saved wrong number right. Test `WhatsAppLinkTest`.
- 8: `ContactForm` honeypot, 3-second minimum, 3-link limit. Tests in `PagesTest`.
- 4: `order_ratings` table, `OrderRating` model and policy, the rating form on the order page, "rate" marks in "My orders", the Filament "Ratings" page and a rating section on the order page, `GET /api/v1/ratings`, the app's Ratings screen in the side menu. Test `OrderRatingTest`.
- 7: `Order::cancelByCustomer` (row lock, pending only), the cancel button on the order page, `StaffPush::withdrawn` and the app's quiet channel `theline_quiet` that replaces the loud notification. Tests `CustomerCancelTest`, `StaffPushTest`, `app/test/alerts_test.dart`.
- 5: the privacy page rewritten in both languages. Test in `PagesTest`.
- 10: `App\Shop\OrderAgain`, the button on an ended order, the note on the checkout; lines keep option ids. Test `OrderAgainTest`.
- 11: `sale_starts_at`, `sale_ends_at` on products and `list_price` on order lines; `Product::onOffer()` drives every price; struck prices on menu rows, the item sheet and the cart; the Offers section; dates in the admin form, the API (`on_offer`) and the app's product form. Test `OffersTest`.
- App 1.0.2 (unchanged number; not released since Step 8).

### Decisions (from / to / why)
| From | To | Why |
|---|---|---|
| WhatsApp code sign-in (item 1) | Deferred | Baianati's choice; still a must before launch |
| A rating pop-up on every page (platform) | The rating on the order page and a mark in "My orders" | No pop-up over a guest who is ordering; the order page is where they look after |
| A customer cancel shown on the team's board for a while (JO LION) | The order leaves "new orders" and a quiet push replaces the loud one | Same result for the team with less screen code; the history says "the customer" |
| Offer cost in the reports | Not in this step | Order lines keep the list price, so the report can be added without a data change |

### Checked (run by Baianati on the Mac)
- `php artisan migrate`, `npm run build`; the site suite first had 1 failure: the line-snapshot test expected options without the new `id`; updated, then all passed (339).
- `flutter analyze` no issues; `flutter test` first had 1 failure: a product answer without `on_offer` (an older site) now counted the full price; the app falls back to the old rule when the field is missing, with a test. Then all passed.

### Not checked yet
- The new screens by hand: the rating form and the admin's Ratings page, the customer's cancel with the team's quiet notice on a phone, order again, the Offers section with a real offer, the privacy page, the app's Ratings screen and the offer dates in its product form.


## Step 10 — loyalty points by amount paid (FEATURE-REVIEW item 13)
- Date: 2026-12-29 · Branch: `loyalty` (from master after committing Step 10 as `ffddd1f`)

### Prompt (in full, as it arrived; it was cut off in item 8)
> Task (from the session that started this one):
> Background (from the session that started this one):
> Project: The Line coffee house migration (Baianati) in /Users/MacBook/Desktop/TheLine-website on macOS; follow CLAUDE.md strictly (talk to the user in simple Jordanian Arabic, code/docs/commits in English, one step at a time, plan first and wait for OK). The repo's main branch is `master` (CLAUDE.md says main), clean and pushed at 444111e (checkout pin-map height fix). A branch `backup/motion-effects` and one stash hold a rejected motion/image experiment: leave them alone. Local services: MySQL in Docker `theline-mysql` (127.0.0.1:3308), `php artisan serve` on 0.0.0.0:8000 (emulator, browser) and on 0.0.0.0:8001 (phone APK, Mac LAN IP 192.168.1.144); Android emulator `emulator-5554` runs the dashboard app 1.0.2+3; the user's real phone (ZTE) is on Wi-Fi adb at 192.168.1.157:34997 when awake. After any app change, rebuild both the phone APK (`--dart-define=API_BASE=http://<LAN IP>:8001`, saved as theline-dashboard-lan-debug.apk) and the emulator APK, and install. Settings live in `shop_settings` via `App\Shop\ShopSettings`; sessions are JSON in the database; local test customer is name "طلب تجريبي", phone 0790000000 (dev sign-in needs no code). Home delivery was briefly turned on locally for a test and is off again; it must stay off at launch. Push alerts, waiter chime and live order status were all verified on the emulator and the real phone today.
>
> Task:
> The user's request, verbatim (it arrived cut off in the middle of item 8; ask the user for the rest of item 8 and anything after it when you show the plan):
>
> Loyalty points by amount paid, for The Line (theline). Read CLAUDE.md,
> docs/MIGRATION-LOG.md, docs/BRIEF.md, docs/DESIGN.md, docs/API.md and
> docs/FEATURE-REVIEW.md (item 13) first.
>
> This replaces any earlier plan that gave points per product. Check that git is
> clean, whether any loyalty work already exists, that the phone app's admin
> side menu is finished, and how customers sign in now (name + phone in local and
> test builds; the WhatsApp code is deferred, FEATURE-REVIEW item 1). If
> per-product points were already built, change that work instead of building a
> second system, and remove the per-product points. If the admin side menu is
> missing, stop and tell me. Then show me a short plan in simple Arabic and wait
> for my OK. Work on the branch loyalty; create it from master if it does not
> exist.
>
> 1. Admin controls, in the phone app's side menu ("نقاط الولاء") and in /admin
> - Turn the system on or off. It starts off.
> - Earning rule: "كل [amount] دينار = [number] نقطة". Example: every 5 JOD = 1
> point. Both numbers are set by the admin. Show a live example under it for
> orders of 5, 12.50 and 30 JOD (the shop's average order is about 9.60 JOD).
> - Rewards: when the customer reaches a number of points, they can take a
> reward. Create, edit, order and stop rewards: points needed, name and text in
> Arabic and English, picture, type, optional end date and optional limit per
> customer. Types: fixed discount in JOD, or a free item from the menu (for
> example a free coffee). Free delivery is a third type that shows only while
> home delivery is switched on (it is OFF at launch, BRIEF 8.2).
> - See a customer's balance and history. Only an owner with the permission
> below can add or remove points by hand, with a required reason.
> - One permission, "إدارة نقاط الولاء", off by default, for the rule and the
> rewards; the owner turns it on per team account. Staff never get it. The
> server checks it on every API request and on every /admin page.
>
> 2. Calculating
> - Count the amount paid for items after any offer price or reward discount,
> without the delivery fee and never the per-person fee of table orders. Add a
> switch to include the delivery fee, off by default.
> - Count full steps only, per order: with 5 JOD = 1 point, 12.50 JOD gives 2
> points and 4.50 JOD gives 0. Calculate money in whole fils, never with
> rounding errors.
> - Save the rule and the points on the order when it is placed. Changing the
> rule later never changes old orders.
> - Points are pending until the order is completed, then they are added. A
> cancelled order gives nothing, also when the customer cancelled it before
> acceptance (FEATURE-REVIEW item 7). If a completed order is later cancelled,
> take its points back once. Give no points for orders placed before this step.
> - Table QR orders (most of the shop's orders), pickup, street units and
> delivery all earn the same way.
>
> 3. Customer invoice: the printed receipt (/ops print, 80 mm) and the customer's
> order page both show
> - "نقاط هذه الفاتورة: X", with "تُضاف عند اكتمال الطلب" while pending;
> - the reward used and the points spent, if any;
> - "رصيدك الحالي: X نقطة" and how many points are left to the next reward.
> If the system is off, the receipt and the order page stay exactly as they are
> now.
>
> 4. Using a reward
> - At checkout the customer chooses one available reward per order. Show the
> points to be spent and the new total before they confirm.
> - Reserve the points when the order is saved, spend them when it is completed,
> and return them once if it is cancelled.
> - A discount never makes the total less than zero and gives no cash back. The
> per-person fee and the delivery fee are never discounted by a JOD reward.
> - A free item is added to the order at 0.00 with its required options chosen
> by the customer (sugar level, milk, size…), counts against its stock if the
> item has one, and must be available and listed on the menu.
> - The server calculates everything. Never trust points or prices sent by the
> browser or the app.
>
> 5. Points record: every earn, reserve, spend, return and manual change is its
> own row that is never edited, with the order, date and account. The balance
> comes from these rows. Two orders at once must not spend the same points, and
> a repeated request must not count twice.
>
> 6. Website, Arabic and English, in the current Option C design
> - Cart and checkout: "هذا الطلب بيعطيك X نقطة" (neutral wording, the shop's
> customers are men and women).
> - Account page "نقاطي", linked from "طلباتي": balance, pending points,
> history, rewards, and a bar to the next reward.
> - A visitor who is not signed in sees that they must sign in to collect
> points. Points belong to the customer account of the phone number. Say in the
> plan that points are only as safe as the sign-in: real protection needs the
> WhatsApp code (item 1), which is deferred.
> - The live order status on every page (orders-live.js) keeps working; a
> completed order's toast may mention the points added.
>
> 7. Staff see the points and the reward on the order in the phone app, /ops and
> /admin. Sales reports show reward discounts separately from offer discounts.
> Keep current API fields working for older app builds.
>
> 8. Write a short "شروط النقاط" draft in Arabic and English for me to approve,
> linked from "نقاطي" and

Follow-ups from Baianati: «Commit it, then plan OK», then «complete» (twice).

### What was produced (decisions in BRIEF 8.12)
- **Site** (part 1, commit `b98e49c`): tables `loyalty_rewards`, `loyalty_entries`, loyalty columns on `orders`,
  `order_lines.reward`, `users.manage_loyalty`; `App\Shop\Loyalty\` (Fils, Rule, Points, Quote, Rewards,
  RewardRules); `PlaceOrder` quotes the reward twice (before saving the receipt and again after locking the
  customer row) and reserves points; `Order::moveTo` moves points with the status inside its transaction.
- **Settings** `shop.loyalty.*` in config/shop.php, ShopSettings, the web page «نقاط الولاء» and the API. Off.
- **Web admin:** rule page with the live example (5, 9.60, 12.50, 30 JOD), rewards (reorder, quick switch, no
  delete once used), the customer's points tab and «تعديل النقاط» action, the Users toggle, the order's loyalty
  section, offer and reward discounts apart on the sales summary.
- **Storefront:** reward picker and earn line at checkout, «نقاطي» page and draft «شروط النقاط» (Arabic and
  English), link from «طلباتي», the invoice block on the order page and the 80 mm receipt, marks on /ops, points in
  the completed toast.
- **API:** `/loyalty/*`, `/customers/{id}/loyalty(/adjust)`, order `loyalty`, line `reward` and `list_price`,
  report fields (docs/API.md). Older app builds keep working: only fields were added.
- **App** (1.0.2+3): side-menu section «نقاط الولاء» (only for an owner with the permission), the rule form,
  rewards list with switches and order arrows, the reward form with every web field (type chips, item picker
  with search, date picker, photo), the customer's points card and «تعديل النقاط» form (one request key per form),
  🎁 on order cards and the order screen's points section. Shared `widgets/form_fields.dart` (BigField,
  FieldLabel, ChoiceChips, newRequestKey).

### Checked
- `php artisan test`: 372 passed (33 new loyalty tests: points, API, site, admin). `npm run build` OK.
- `flutter analyze`: no issues; `flutter test`: 53 passed.
- Emulator against the local site: the section appears only after the permission is on; a free-item reward was
  created; the rule form's live example follows the typing; the customer got +25 by hand and the site's «نقاطي»
  showed it; a table order with the free Americano showed 0.00 «🎁», points spent 20, balance 5 and "15 to the next
  reward" on the order page, and the reward on the app's order card and screen. Points switched back OFF after.
- Phone APK (LAN 192.168.1.144:8001) installed on the ZTE.

### Problems and fixes
- `Illuminate\Validation\Rule` clashed with the loyalty `Rule` in Checkout: imported it as `LoyaltyRule`.
- MySQL reorders JSON keys: the rule-snapshot test compares arrays, not strings.
- A Filament test called an action twice after a validation error: split into two tests.
- The order card did not show a free item: added the 🎁 line and the reward line.

### Not checked yet
- Printing the 80 mm receipt on paper; English pages by hand; a completed order's toast with points on a phone.
- Taking points back from a completed order that is later cancelled: built and tested, but no screen allows it.

### For the next shop's migration
- Ask for the per-person fee and delivery rule before writing the quote: the reward must know what it may discount.
- Put the permission in the Users page from the start; the app has no team screen to carry it.
- Keep pending points computed from open orders, not ledger rows; rows only for real movements.

### Reusable prompt (template)
> Build loyalty points by amount paid for {SHOP_NAME} ({OLD_URL}) on a branch of its own, off at launch.
> Owner controls in /admin and the app's side menu behind one permission per owner account: on/off, "every
> [amount] {CURRENCY} = [n] points" with a live example around {ORDERS_PER_MONTH}'s average order, rewards (discount,
> free menu item, free delivery only while delivery is on) with names in {LANGUAGES}, picture, end date, limit,
> order and stop; a customer's balance and history and a manual change with a reason. Count the items paid after
> offers and the reward in whole minor units, never {QR_PERSON_FEE}, delivery only with its switch; keep the rule
> on the order; pending until completed, nothing on cancel, taken back once. One reward per order, reserved at save,
> spent at completion, returned on cancel; a free item at 0.00 with its required options, counted against stock.
> A ledger of rows never edited, balance = sum, each event keyed once. Show points on checkout, a «My points» page,
> the order page and the receipt; reports split offer and reward discounts; keep older API fields. Draft the points
> terms for approval. Say that points are only as safe as the customer sign-in.

## Step 10 — privacy policy and terms and conditions (legal-pages)
- Date: 2026-12-29 · Branch: `legal-pages` (from `loyalty`, which equals master at `2365844`). Not merged: waits
  for Baianati's OK.

### Prompt (in full)
Baianati pasted a prompt written for another shop (Top Secret Fashion) and wrote «بدي ااكد انه ما يكون في ارجاع».
Asked which shop it was for, they answered «اعملي نفسه ل the line», and approved the draft with «Approved, add
them» (orders kept 5 years, contact messages 1 year). The pasted prompt:

> Write and add the privacy policy and the terms and conditions for topsecret.
> Read CLAUDE.md, docs/MIGRATION-LOG.md, docs/BRIEF.md and docs/DESIGN.md first.
> Check that git is clean and work on a new branch, legal-pages, from the
> current branch.
>
> First check how the site really works: what customer data is saved and where,
> cookies and browser storage, outside services (WhatsApp, Firebase, maps),
> delivery bands, payment and cancelling. Describe only what is true and active
> now. Do not mention merchants, card payments, international shipping or
> identity documents. Use https://foodlysooq.com/en/privacy-policy only to see
> which topics such a page covers. Never copy its text or its name.
>
> Write in clear, simple Arabic (addressing women customers, as the site does)
> and matching English. Then show me both full texts and wait for my OK before
> putting them on the site.
>
> A. Privacy policy (/privacy)
> 1. Who we are: Top Secret Fashion, Irbid, with the contact details from the
> site.
> 2. What we collect and why: name, phone, address or location, orders, notes,
> reviews and loyalty points, only where the site really uses them.
> 3. Who receives it: the shop's staff, delivery, and the technical services we
> really use. We do not sell customer data.
> 4. Cookies and browser storage, how long data is kept, and how it is
> protected, with no exaggerated promises. If no keeping period is set, ask me.
> 5. The customer's rights: see, correct or delete her data, withdraw consent
> and object, and how to ask us. Follow Jordan's Personal Data Protection Law
> No. 24 of 2023.
> 6. Marketing messages only with her consent, with an easy way to stop.
> 7. Changes to the policy, and the date of the last update.
>
> B. Terms and conditions (/terms)
> 1. Using the site, account and correct phone number and address.
> 2. Products: pictures and colours may look slightly different on each screen.
> The customer must check size, colour and description before ordering.
> 3. Prices in Jordanian dinars; the delivery fee is shown before confirming.
> 4. Orders depend on availability and the shop's confirmation. Cash only.
> 5. Delivery and pickup, by the site's real rules. Do not promise a delivery
> time that the shop has not given.
> 6. Cancelling: possible by contacting the shop before the order leaves.
> 7. Returns, as its own clear section, with this exact text:
> Arabic: "جميع المبيعات نهائية، ولا يوجد إرجاع أو تبديل بعد استلام الطلب، بما
> في ذلك تغيير الرأي أو اختيار مقاس أو لون غير مناسب. يُستثنى من ذلك وصول قطعة
> معيبة أو مختلفة عن الطلب، ويُرجى التواصل معنا فور ملاحظة ذلك. لا تنتقص هذه
> الشروط من أي حق يمنحه القانون الأردني للمستهلك."
> English: "All sales are final. There are no returns or exchanges after
> delivery, including for a change of mind or an unsuitable size or colour. The
> exception is an item that arrives defective or different from the order;
> please contact us as soon as you notice. These terms do not reduce any right
> given to consumers by Jordanian law."
> 8. Loyalty points, only if the system is switched on.
> 9. Reviews, use of our pictures and logo, changes to the terms, Jordanian law,
> and contact details.
>
> C. On the site, after my OK
> 1. Replace the current /privacy and /terms texts. Keep a copy of the old texts
> in docs/. Keep the same URLs and the current design, and make the pages easy
> to read on a phone.
> 2. Links in the footer and the top menu.
> 3. Product page and bag, a short line: "لا يوجد إرجاع أو تبديل، إلا للقطعة
> المعيبة أو المختلفة عن الطلب", linked to the returns section.
> 4. Checkout: an unticked box "قرأتُ الشروط والأحكام وسياسة عدم الإرجاع وأوافق
> عليها", with links. The server refuses the order without it. Save the date and
> the version of the terms on the order. Keep older API clients working.
> 5. The same short line at the bottom of the printed invoice.
> 6. Remove any other text that promises returns or exchanges.
>
> D. Test Arabic and English at 390 and 1440 px, all links, and one order on the
> test database with and without the box. Run all older tests. Add "a lawyer
> approves the legal texts" to the before-launch list in docs/BRIEF.md. Commit
> and update docs/MIGRATION-LOG.md. Do not merge until I approve. Do not deploy
> anything, and never send anything to the live site.
>
> At the end, tell me in simple Arabic what is done and what I still need to
> decide.

### What was produced (decisions in BRIEF 8.13)
- `site/lang/{ar,en}/legal.php`: both texts, approved; `App\Shop\LegalText` hides lines for switched-off
  features (delivery, CliQ, loyalty, per-person fee, pickup) and fills the shop's values; one view
  `partials/legal-page.blade.php` with a numbered contents list, section anchors and a highlighted returns section,
  larger type and line height on phones. The old texts are in docs/LEGAL-OLD-2026-12-28.md.
- Links: footer (already), the phone menu, the desktop bar from 1320 px.
- The no-returns line on the item sheet (shop.js), the bag and the confirm step, and the bottom of the receipt.
- The terms box at checkout (`acceptTerms`, `accepted` rule); orders save `terms_accepted_at` and `terms_version`
  (migration `2026_12_29_145412`); the API's order adds `terms`.
- `php artisan shop:prune` (with `--dry-run`), daily at 04:30: orders and waiter calls older than 5 years, contact
  messages older than 12 months, customers left with no orders and no points; never the loyalty ledger.
- BRIEF section 9 "Before launch" (new), with "a lawyer approves the legal texts"; docs/API.md.

### Checked
- `php artisan test`: 380 passed (8 new in LegalPagesTest; the older checkout tests now tick the box).
- Browser at 390 px and 1440 px, Arabic and English: both pages, the contents links and #returns, the phone menu and
  the desktop bar, the item sheet and bag line, the box in both languages. Every link on /terms answers 200.
- A local order without the box was refused with the message; with it, order #1028 saved version 2026-12-29.

### Problems and fixes
- The pasted prompt was for another shop: asked first, then adapted (a coffee house, no sizes; delivery off).
- The site's reset hid list bullets and numbers on the legal pages: set them back. Section anchors landed under the
  header and table bar: scroll margin 150 px.
- `ShopStatusTest`: ticking the box is a round trip that re-reads the status the customer saw, so the test ticks it
  before the status changes.
- Pruning the loyalty ledger would change balances: the ledger is kept, and the privacy line says so.

### Not checked yet
- The printed receipt on paper; the scheduler on the real host.

### For the next shop's migration
- Build the legal pages from the settings (features on or off) from the start, so they never describe a switched-off
  channel.
- Decide the keeping periods with the shop before writing the privacy policy, and ship the clean-up job with it.

### Reusable prompt (template)
> Write the privacy policy and terms for {SHOP_NAME} on a branch of its own. First check what the site really saves,
> its cookies and outside services, {CHANNELS}, {PAYMENTS} and cancelling; describe only what is active and hide
> lines for switched-off features. Privacy: who we are ({CITY}, the contact settings), what is kept and why, who sees
> it, cookies, keeping periods ({LEGAL_KEEP}) with a daily clean-up, protection without big promises, rights under
> {DATA_LAW}, marketing only with consent, changes and date. Terms: account and phone, items, prices in {CURRENCY}
> with {QR_PERSON_FEE}, confirmation, receiving, cancelling, returns ({RETURNS_POLICY}), loyalty only when on,
> general clauses and contact. Show both texts in {LANGUAGES} and wait for OK. Then: the pages, links in the footer
> and the top menu, a short returns line on the item sheet, the bag and the receipt, an unticked terms box at checkout
> that the server requires and saves with the terms version, tests in both languages at 390 and 1440 px, and "a lawyer
> approves the legal texts" on the before-launch list. Do not merge until approved.


## Protocol Step 7 follow-up — app: order date, status bar and order age
- Date: 2026-12-29 · Branch: `legal-pages` (committed with the legal pages; not merged yet)

### Prompts (in full)
> ضيف داخل الطلب نفسو في خانة الطلبات اريد عند الدخول ان يظهر تاريخ الطلب باليوم والشهر والسنة والساعة والدقيقة

> [a screenshot: «● حالة المحل: مفتوح» with an underlined «تغيير», and «● متصل · آخر تحديث 3:39 م» under it] عدل على حالة الطلب لتكون هيك
> وايضا بجانب الطلب يكون منذ ساعات ودقائق ليس فقط منذ دقائق

> اعمل commit للتعديلات وارفعها

### What was produced
- Order screen: a date line «تاريخ الطلب: 29/12/2026 · 15:01» (day, month, year, hour, minute), `dateTime()` in
  widgets/common.dart.
- Shop status bar: «● حالة المحل: مفتوح» in one bold line, «تغيير» as an underlined text button; busy keeps its
  time-left line. Under the band, «● متصل · آخر تحديث 3:43 م» (red «غير متصل» when the live refresh fails), from
  `AppState.updatedAt`, 12-hour clock `clock12()`.
- Order age: minutes under an hour, then «منذ 22 س 35 د» (`waited()`), on the order cards and the order screen.
- Tests: app/test/order_date_test.dart. `flutter analyze` clean, `flutter test` 56 passed. Installed on the phone
  on the cable (CLK-LX2, adb restarted: it was stuck) and on the emulator; checked on the emulator.

### For the next shop's migration
- Show the full order date on the order screen and hours in the order age from the start: orders can wait for
  more than an hour.

### Reusable prompt (template)
> In the {SHOP_NAME} dashboard app, show the full order date (day/month/year hour:minute) on the order screen, write
> the order age in hours and minutes past an hour, and make the shop status bar one line «● حالة المحل: …» with an
> underlined «تغيير» and a «● متصل · آخر تحديث …» line under it. Test, then install on the emulator and the phone.


## Protocol Step 10 follow-up — admin sections after Karamish's app, editable terms
- Date: 2026-12-29 · Branch: `admin-sections` (not merged)

### Prompts (in full)
> هسه بدي ابعث لك بعض من التعديلات بدك تضيفها بخانة الإدارة. كيف موجود مثلا التصنيفات والمنتجات، اي اشي مش موجود بدك تضيفه. مثلا هسه راح تلاقي التقييمات، وايضا راح تلاقي مثلا الفروع او فروعنا. تقيد بالنص اللي انا بعث لك اياه بنفس اللغة.اريد تعديل التقميمات لتصبح   لا توجد تقييمات حتى الآن
>
> يمكن للعميل تقييم طلبه عبر الموقع الإلكتروني بعد اكتماله. ستظهر التقييمات في هذه الصفحة، ولن يتم نشرها على الموقع إلا بعد موافقتك عليها.
>
> ويُفضّل تعديل أسماء التبويبات لتصبح:
> - جميع التقييمات
> - بانتظار الموافقة
> - معتمدة
> - مخفية                       وايضا      في الصورة التي تحتوي على الطلبات اريد تعديل بدء التحضير الى (تأكيد الطلب)     داخل خانة محتوى الموقع اريد ازالة كلمات زي ما كان اول       وايضا تحت عنوان محتوى الموقع اريد تعديل النص ليصب تعديل المحتوى على الويب سايت           في خانة المبيعات اريد تعديل كل التقارير على الموقع لتصبح جميع التقاريع على الموقع             في خانة نقاط الولاء في سجل التعديلات اريد ازالة الكلام (مين غير شو ومتى )    وايضا ارصدة الزباين لتصبح نقاط ولاء العملاء والنص الذي في الاسفل ليصبح عرض رصيد نقاط الولاء لكل عميل وسجل معاملاته                   في خانة نبذة عنا ازالة النص الذي يحتوي زي ما كانت من الاول   ليصبح إدارة وتحديث محتوى قسم «نبذة عنا» المعروض للعملاء على الموقع الإلكتروني وايضا اريد اضافة خانة رسائل العملاء واعمله بناءا على تطبيقي the line

> [eight screenshots of the Karamish dashboard app: the admin cards, محتوى الموقع, التقييمات, المبيعات, فروعنا, رسائل العملاء]

> Answers: «فروعنا» and «محتوى الموقع»: "for The Line" (one branch, no gifts page). Ratings: approval and publishing.

> ضيفلي الشروط والاحكام على الموقع عندي menu bar للادمن ويكون معه صلاحيات تعديل

### What was produced
- Site: `App\Shop\SiteContent` (texts per page with the lang wording as default, saved as shop settings
  `content.*`), used by the header, foot, home and about; `branches` table, `Branch` model, /branches page; ratings
  `status` (pending / approved / hidden, who and when), approved ones on «نبذة عنا» (first name only, switchable);
  `LegalText` reads the shop's own text (`## title {#id}`, `- point`) and writes the automatic text in that format.
- Web admin: nav group «محتوى الموقع» (القائمة العلوية، الصفحة الرئيسية، نبذة عنا، نصوص صفحة الفروع، أسفل الموقع،
  الشروط والأحكام, «فروعنا»); ratings tabs (جميع التقييمات، بانتظار الموافقة، معتمدة، مخفية) with «موافقة ونشر» and «إخفاء».
  «بدء التحضير» → «تأكيد الطلب»; «رسائل التواصل» → «رسائل العملاء».
- API: `PUT /ratings/{id}/status`, `counts`; `/branches` CRUD, active, image; `GET /loyalty/adjustments`,
  `GET /loyalty/balances`; settings groups `content_header … content_legal` with `defaults`.
- App: the «الإدارة» tab as cards for the owner; screens for branches (list + form), site content (cards + forms
  with the site's wording under each box), terms editor, ratings tabs with approve / hide, loyalty change log and
  balances; «جميع التقارير على الموقع» opens the web admin at /admin/reports; empty states with the given texts.
- Legal texts and the rating form now say an approved rating may show with the first name.
- Tests: tests/Feature/Shop/SiteContentAndBranchesTest.php (9). Site suite 389 passed; `flutter analyze` clean,
  `flutter test` 56 passed. Checked on the emulator against the local site: cards, ratings approve (shown on /about,
  then hidden again), branches list and form, content pages, terms editor. Installed on the phone on the cable.

### Problems and fixes
- `dart format lib` rewrapped every app file at 80 columns (the project does not use it): the files were restored
  and the edits applied again. New screens keep the formatter's style.
- A Filament page's slug comes from `getDefaultSlug()`, not `getSlug()` (that one is for resources and clusters).
- In tests, `Sanctum::actingAs` makes the default guard sanctum: web admin pages need `actingAs($user, 'web')`.
- Blade escapes `&` in links: assert `e($url)`.

### For the next shop's migration
- Build «محتوى الموقع» (texts with the lang wording as default) and «فروعنا» with the admin from the start, and plan
  ratings with approval from the first rating feature; say on the privacy page whether ratings are published.
- Never run `dart format` on the whole app.

### Reusable prompt (template)
> In {SHOP_NAME}'s dashboard app, make the owner's «الإدارة» tab a list of cards (products, categories, ratings, site
> content, about, branches, customer messages, sales, loyalty), as in the reference app. Add what the shop lacks: site
> content (each text in Arabic and English, empty = the site's wording), branches (from the shop's contact details,
> with a page and a menu link), ratings approved before the site shows them (tabs: all, pending, approved, hidden),
> the loyalty change log and balances, and the terms and privacy texts editable by the owner (untouched = automatic).
> Web admin first with the same rules, then the API and the app; update the legal texts if what the site does changes.
> Test, then install on the emulator and the phone.

## Protocol Step 7 follow-up — every editable section in the app's side menu, formal Arabic
- Date: 2026-12-29 · Branch: `admin-sections` (not merged)

### Prompt (in full)
> هل تذكر الثلاث شحطات في التطبيق اريد منك اضافة داخلها اي شيئ يمكن تعديله وسوا ذكرته او لم تذكره في الثلاث شحطات وخانة نبذة عنا ايضا ضيها في الثلاث شحطات واريد منك في خانة الادارة اضافة فروعنا مع امكانية التعديل ولا تختر كلمات بلغة عاميه

### What was produced
- The app's side menu (☰) now lists everything the owner can edit, in four groups:
  - الطلبات (unchanged);
  - المحل: الإدارة، المنتجات، التصنيفات، الطاولات وبطاقات QR، العملاء، رسائل العملاء، التقييمات، فروعنا، نقاط الولاء (owner with the permission)، المبيعات;
  - محتوى الموقع: القائمة العلوية، الصفحة الرئيسية، نبذة عنا، نصوص صفحة الفروع، أسفل الموقع، الشروط والأحكام;
  - الإعدادات: إعدادات الدفع، إعدادات المتجر، and a new «التوصيل والاستلام» (pickup and home delivery switches, the distance bands with add and delete, the shop pin). It is the web admin's delivery page through the existing `delivery` settings group. Delivery stays OFF.
  Staff still see the orders only.
- «فروعنا» was already a card in «الإدارة» with add, edit, delete, photo and the on-site switch. Its texts are now formal.
- Formal Arabic (no dialect) for every team-facing text:
  - the app (`app/lib/l10n.dart`, about 230 strings);
  - the web admin (`lang/ar/admin.php`);
  - the live screen and sign-in (`lang/ar/ops.php`);
  - the team pushes (`lang/ar/app_push.php`);
  - the loyalty admin texts (`lang/ar/loyalty.php` `admin` and `api`).
  The wording changes «المنيو» → «قائمة الطعام», «الزبون» → «العميل» and «كاش» → «نقداً». The customer-facing site keeps its own voice: it was not part of the request.
- Tests updated for the new wording. Site 389 passed. App analyze clean, 56 tests passed. Checked on the emulator (menu groups, delivery screen, band row, leave-without-saving). Installed on the phone.

### For the next shop's migration
- Write the team's texts (app, web admin, live screen) in formal Arabic from the start; keep dialect, if any, for the customer side only.
- Every settings group the web admin has gets an app screen and a menu entry in the same step.

### Reusable prompt (template)
> In {SHOP_NAME}'s dashboard app, put every section the owner can edit in the side menu, grouped (orders, shop, site content with each page, settings including delivery), staff keeping the orders only. Write every team-facing text (app, web admin, live screen, pushes) in formal Arabic, update the tests for the wording, then install on the emulator and the phone.

## Protocol Step 7 follow-up — filled content boxes, branch map link, products icon
- Date: 2026-12-29 · Branch: `admin-sections` (not merged)

### Prompt (in full)
> عدل في نبذة عنا بدي تعبي البوكسات كامله حسب المعلومات الموحوده بالويبسايت واحذف الكلام يلي تحت البوكسات.......في خانة فروعنا استبدل خط الطول وخط العرض برابط الموقع يبدا ب https..........وبدنا نعدل لوغو المنتجات بلوغو يتناسب مع منتجات ذا لاين

### What was produced
- Content pages: every box opens with what the site shows now (the shop's text, else the site's wording), in the app and the web admin, and the line under each box is gone. `SiteContent::prepare` saves a text equal to the site's wording as empty, so an unchanged box keeps following the site (as the terms already did). Applies to all six content pages, «نبذة عنا» included.
- Branches: one «رابط الموقع على الخريطة» field (`map_url`, a full `https://` link as Google Maps shares it) replaces latitude and longitude, in the app form, the web admin and the API. Migration `replace_branch_pin_with_map_link` turns the Irbid branch's pin into a Google Maps link and drops `lat` / `lng`. The site's «الخريطة» button opens the link.
- The products icon is a coffee cup (`Icons.local_cafe_outlined`) in the «الإدارة» card, the side menu and the product thumbnails, instead of a diamond.
- Tests: a new test for the filled boxes and unchanged saves; the branches test uses the link and refuses non-https. Site 390 passed; app analyze clean, 56 tests passed. Checked on the emulator; installed on the phone.

### For the next shop's migration
- Open edit boxes filled with the live text, never empty with a hint under them; treat an unchanged text as "the site's own".
- Ask the shop for a map link, not coordinates, wherever only a "open in maps" button needs it (delivery distance still needs the pin).

### Reusable prompt (template)
> In {SHOP_NAME}'s dashboard app and web admin, open every site-content box filled with the text the site shows now and remove the hints under the boxes; replace a branch's latitude and longitude with one https map link; use an icon that fits the shop's products ({PRODUCTS_ICON}).

## Protocol Step 7 follow-up — an icon for every order status
- Date: 2026-12-29 · Branch: `admin-sections`

### Prompt (in full)
> صح طلبت تغير الايقونات للطلب جاهز وقيد التحضير ليه مش مبيني؟ → Add them now

### What was produced
- Each order status has its own icon:
  - new: a bell;
  - accepted: a tick;
  - preparing: a coffee machine (☕ on the site);
  - ready: a serving bell (🛎️);
  - on the way: a scooter;
  - delivered: a double tick;
  - cancelled: a cross.
- Where the icons show:
  - App: the status chips on the order cards, the order screen and its history (`statusIcon` in `app/lib/widgets/common.dart`), and the main step button («تأكيد الطلب» with the coffee machine, «جاهز» with the serving bell).
  - Site: the live screen's pills and step buttons, the customer's tracker steps and pill, «طلباتي» and the floating live chip (`OrderStatus::icon()`, `status_icon` in the live orders JSON).
- Site 390 passed, app 56 passed. Checked on the emulator and the local order page. The phone was not connected, so it was not installed there.

### Reusable prompt (template)
> Give every order status in {SHOP_NAME}'s app, live screen and customer tracker its own icon (preparing and ready first), the same idea everywhere.

## Protocol Step 10 (item 12) — order times and the tracking page with a picture per stage
- Date: 2026-12-29 · Branch: `order-tracking` (from master 0a5ef9f; not merged, not pushed)

### Prompt (in full)
> Order times and the tracking page with a picture per stage, for The Line
> (theline). Protocol Step 10, item 12 (docs: baianati-reference and the JO LION
> protocol). Read CLAUDE.md, docs/MIGRATION-LOG.md, docs/BRIEF.md, docs/DESIGN.md
> and docs/API.md first.
>
> Check that git is clean and which branch you are on; work on a new branch
> order-tracking made from master. Check what exists already: the order page
> (Livewire OrderTracker, live through orders-live.js), prep_minutes on orders,
> the shop status open / busy / paused with its extra minutes (ShopStatus), the
> live screen /ops and the staff app. Reuse them; never build a second busy mode.
> Then show me a short plan in simple Arabic and wait for my OK.
>
> 1. Times
> - An order takes as long as its slowest item (prep_time_min; an item without a
> time uses a default setting, 5 minutes to start, as every item has today). A
> delivery adds the driving time from Google's Routes API (the key is in .env;
> otherwise distance × minutes per km) and a handover margin. The shop's busy
> extra minutes are added, as today.
> - Show the estimate before ordering (cart and checkout) and after.
> - The team accepts with the computed minutes or changes them with large −5 / +5
> buttons, on /ops, in /admin and in the staff app; the team can move the time
> later the same way. Every change reaches the customer's page live (the
> existing orders-live.js, under 5 seconds) and goes into the order's history.
> - Every value is a setting in the web admin and in the app (default item
> time, minutes per km, handover), with the starting values listed in the report.
>
> 2. The tracking page (the customer's order page)
> - Follow the big delivery apps: on top the time as a clock time or a short
> range ("جاهز تقريباً الساعة 9:45" / "خلال 5–10 دقايق") and one friendly
> sentence; then the picture of the stage; then a few steps with their times,
> worded per channel (table: "بنجيبلك طلبك عالطاولة"; pickup: "جاهز
> للاستلام"; delivery: "بالطريق"); at the bottom a short summary, call,
> WhatsApp, and only the actions that apply now (the customer's cancel while
> pending, rating when completed, order again when ended).
> - Never a negative countdown: once late, a calm note ("بنخلّصه بأقرب وقت")
> beside an unchanged status. Reduced motion respected; no layout jump when the
> status changes. Arabic and English, phone first, in the current Option C look.
>
> 3. The pictures, one per stage
> - Stages: received, preparing, ready, on the way (delivery only), delivered,
> cancelled; plus empty lists and the error pages if it fits.
> - Build them now as simple line icons in the brand's colours (docs/DESIGN.md:
> ink, red #CE1126, green #007A3D, paper): a ticket, a coffee machine with steam,
> a cup on a tray, a scooter, a cup with a heart, a spilled cup. One file per
> stage in site/public/images/stages/, swappable without code; a missing file
> shows the logo.
> - Leave a short note in docs/DESIGN.md on how to replace them later with a
> character drawn in the logo's style (the protocol's character rule: look at
> the logo first, describe its style, three flat brand colours, a grown-up
> character with a job, never cute; any flag laid over as exact shapes).
>
> 4. Staff side: the time and its changes on the order in /ops, /admin and the
> app; the app's −5 / +5 buttons as big as the other order buttons.
>
> 5. Tests: the slowest item decides; the default for an item without a time;
> busy minutes added; delivery with the Routes answer faked and without a key;
> accept with changed minutes; −5 / +5 later and the history; a late order shows
> no negative time; each channel's wording; the API fields for the app. Keep the
> current API fields working for older app builds. Run all older site and app
> tests, npm run build before php artisan test.
>
> 6. Check the page in the browser at 375 and 1280 px in Arabic and English for
> each stage, and guide me on my real Android phone: accept an order with +5,
> move it later, and watch the customer's page change.
>
> 7. Commit on the branch order-tracking, and update docs/API.md, docs/BRIEF.md,
> docs/DESIGN.md and docs/MIGRATION-LOG.md (with the reusable prompt). Do not
> push to GitHub unless I ask. Do not merge until I approve. Do not deploy
> anything, and never send anything to theline.baianati.com.
>
> At the end, tell me in simple Arabic what is done, what is not, and how the
> team changes an order's time from the app.
>
> (Plan answer: "Approve, merge first".)

### What was produced
- **Times** (`site/app/Shop/OrderTimes.php`):
  - the slowest item decides; an item without a time takes `shop.times.item_minutes` (5);
  - the busy minutes are added (ShopStatus, as before);
  - delivery adds Google Routes' duration (the field mask now asks `routes.distanceMeters,routes.duration`), or km × `shop.times.minutes_per_km` (3) without an answer, plus `shop.times.handover_minutes` (5);
  - the order keeps `estimate_minutes`, `drive_minutes` and `promised_at` (migration `add_order_times`); history rows gain `minutes` and `promised_at`.
- **Before ordering:** the cart and checkout show «جاهز خلال 5 د تقريباً» / «بيوصل خلال … د تقريباً».
- **The team** accepts with the worked-out minutes or changes them with −5 / +5, then moves the promised time with −5 / +5 until handover:
  - live screen (`/ops`): a big stepper on each card;
  - web admin: an accept dialog with the minutes, «أبكر 5 د» / «أبطأ 5 د» buttons, the time and its changes in the order view;
  - app: a stepper above the order buttons, as tall as they are (52), on the cards and the order screen;
  - API: `POST /orders/{order}/accept` takes optional `minutes`; new `POST /orders/{order}/time` (`change` ±5); a `time` block on every order; `kind` / `minutes` in the history. Old fields unchanged.
- **The customer's page** (`order-tracker.blade.php`): time first (a range up to 20 minutes, else a clock time), one friendly sentence, the stage picture, the steps with times worded per channel, then summary, call, WhatsApp and only the actions that apply now. Late = a calm note, never a negative time. The live JSON carries `time_line`, `promised_clock` and a quiet `time_stamp`; a time change toasts «طلبك #n: الموعد الجديد …».
- **Pictures:** `site/public/images/stages/` (six stages + `empty.svg`), line drawings in the brand colours; the logo when a file is missing. DESIGN.md §11 has the character note.
- **Settings:** «أوقات الطلبات» in the web admin and the app's side menu; `times` settings API group. Starting values: default item 5 min, 3 min per km, handover 5 min.
- Tests: site 406 passed (15 new in `OrderTimesTest`; DrivingDistance and tracker tests updated), app 60 passed (4 new). `npm run build` ran before the tests.
- Checked in the browser at 375 and 1280 px, Arabic and English: received, preparing, ready (table), on the way (delivery), delivered with rating, cancelled with order again. On the emulator: accepted order #1030 with +5 (10 minutes); the customer's page showed the promised time. Both APKs installed (phone over Wi-Fi, emulator).

### Problems and fixes
- `moveTo()` saved no minutes at first: the new `$minutes` was not passed into the transaction's closure (`use (...)`). The tests caught it.
- A 5-minute order showed «خلال 5–10 دقايق»; the range now starts from (minutes left − 1), so 1–5 minutes reads «خلال 5 دقايق».
- The first cancelled picture read as a bag; redrawn as a tipped cup with a spill.

### For the next shop's migration
- Build order times together with the order page in Step 6, not after: the accept button, the history and the live JSON all need the time, and adding it later touches every one of them.
- Ask Routes for `routes.duration` from the start, next to the distance.
- Keep the stage pictures as files named by stage, so a later character is a file swap.

### Reusable prompt (template)
> Order times and the tracking page with a picture per stage, for {SHOP_NAME}. An order takes as long as its slowest item ({TIMES}; an item without a time uses a default setting); delivery adds Google Routes' driving time (else distance × minutes per km) and a handover margin; busy minutes are added. Show the estimate before and after ordering. The team accepts with the computed minutes or changes them with big −5 / +5 buttons on the live screen, the web admin and the app, and can move the time later the same way; every change goes into the order history and reaches the customer's page live. Every value is a setting in the web admin and the app. The tracking page shows the time (a clock time or a short range) and one friendly sentence, then the stage picture, the steps with their times worded per channel ({CHANNELS}), then a summary, call, WhatsApp and only the actions that apply now; never a negative countdown. One simple line picture per stage in {BRAND_COLOURS}, one file each in `site/public/images/stages/`, the logo when missing, and a DESIGN.md note on a later {CHARACTER}. Tests for each rule; keep older app builds working. Check at 375 and 1280 px in both {LANGUAGES}, then on a real phone. Commit on a branch; do not push, merge or deploy.

## Protocol Step 10 (items 10, 33, 30) — working hours, calories and allergens, home screen and customers' notifications
- Date: 2026-12-30 · Branch: `step10-rest` (from master 7ca5376; not merged, not pushed). In this shop's FEATURE-REVIEW these are items 6, 15 and 14.

### Prompt (in full)
> Step 10, the remaining items for The Line (theline): working hours, calories and allergens, home screen and customer notifications. Protocol Step 10, items 10, 33 and 30 (the JO LION worked example). Read CLAUDE.md, docs/MIGRATION-LOG.md, docs/BRIEF.md, docs/DESIGN.md, docs/API.md and docs/FEATURE-REVIEW.md first.
>
> Check that git is clean and which branch you are on; work on a new branch step10-rest made from master (after order-tracking is merged, if it exists). Check what exists already and reuse it: ShopStatus (open / busy / paused), ShopSettings and the settings API, orders-live.js, the staff app's settings. Then show me a short plan in simple Arabic and wait for my OK. Build one item at a time, one commit each, in this order: 10, 33, 30.
>
> Every value the shop may change is a setting in the web admin and in the app, with a sensible starting value; list the starting values in the report. Arabic and English, phone first, the current Option C look. The server enforces every rule; the page only shows it.
>
> 10. Working hours
> A weekly schedule per day (open or closed, from, until; the end may be after midnight) in Asia/Amman, starting with 09:00 to 02:00 every day (the Instagram bio; the shop has not confirmed it, so say so in the report), and "stop orders N minutes before closing", starting at 0. Outside the hours the menu can be browsed, a bar says when the shop opens, and the server refuses orders, table QR orders and waiter calls included. The existing pause ("موقوف") wins while it is on; busy keeps working inside the hours. The live screen, /admin and the app say which one is closing the shop (the schedule or the pause).
>
> 33. Calories and allergens
> Two optional product fields: calories, and allergens from a fixed list (milk, eggs, nuts, peanuts, gluten, soy, sesame, fish, shellfish, mustard). The item sheet shows each only when it is filled in, and nothing otherwise. In the admin's product form, the API and the app's product form.
>
> 30. Home screen and customer notifications
> A web app manifest with icons made from the logo (assets/brand/), a service worker that keeps only static files and one offline page (never prices, pages or orders; the offline page says "no connection" and does not pretend the site is down), and an install card after the first order or on the second visit, closed for good once closed. Standard Web Push with the site's own keys, made by a command that writes them into .env without printing them. Ask for permission only on the page of an open order, never on the first visit. Send on acceptance with the time, ready (worded per channel: table, pickup, delivery), cancelled by the shop with the reason, and a changed time; after the response, never blocking the team. Accept only the known push services' addresses, and delete a subscription that is gone. Say in the plan that notifications need HTTPS on the real site, and that on an iPhone they work only once the site is added to the home screen.
>
> Tests: hours across midnight, a closed day, stop-before-closing, the pause winning, a table order and a waiter call outside the hours; calories and allergens shown only when filled; the push keys command, a subscription saved only from an order page, each push type with the push service faked, a dead subscription removed, an unknown push address refused; the API fields for the app, older fields kept for older app builds. Run all older site and app tests, npm run build before php artisan test.
>
> Check every customer flow in the browser at 375 and 1280 px in both languages, and guide me on my real Android phone: close the shop by the schedule, read an item's allergens, add the site to the home screen, and get a notification when an order is accepted (local http may block notifications; say so and test what can be tested).
>
> Commit on the branch step10-rest, and update docs/API.md, docs/BRIEF.md, docs/FEATURE-REVIEW.md and docs/MIGRATION-LOG.md (with the reusable prompts and the shop-signature value {HOURS}). Do not push to GitHub unless I ask. Do not merge until I approve. Do not deploy anything, and never send anything to theline.baianati.com.
>
> At the end, tell me in simple Arabic what is done, what is not, and how to set the hours and an item's allergens from the app.
>
> (Plan answer: "OK, start".)

### What was produced
- **Item 10, working hours** (commit ee7710d):
  - `App\Shop\OpeningHours`: the week from `shop.hours.days` (a missing day is closed), windows that run past midnight, `takesOrders()` (inside the window and before end − stop minutes), `opensAt()` / `opensLabel()`;
  - `ShopStatus::closedBy()`: `pause` wins, then `hours`; `activeExtraMinutes()` keeps busy inside the hours only; `/live` and the status API gain `takes_orders`, `closed_by`, `hours_open`, `opens_at`, `opens_label`, `closes_at` (`accepts_orders` and `receiving` unchanged);
  - the storefront bar «المحل مسكّر هلأ — بنفتح بكرا الساعة 9:00 ص»; checkout refuses with the same text; the waiter button and calls are refused (423) outside the hours;
  - the live screen and the web admin's status widget say «مغلق حسب ساعات العمل · يفتح…» or «موقوف من الفريق»; the app's status bar the same;
  - settings: «ساعات العمل» in the web admin (7 day rows, time pickers, stop minutes), the `hours` settings API group, and an app screen with a card per day (open / closed chips, big from / until time buttons).
- **Item 33, calories and allergens** (commit 3f99c7c): `products.calories`, `products.allergens` (`App\Shop\Allergens`, fixed list, kept in its order); the item sheet line «🔥 5 سعرة · يحتوي على: حليب، مكسرات» only when filled in; web admin number + checkboxes; API fields; app number field + chips.
- **Item 30, home screen and Web Push** (commit bc3fb47):
  - `public/manifest.webmanifest` and icons made by `docs/tools/make-app-icons.php` (PHP GD, from `assets/brand/logo.png`: cream logo on #100c09; 192, 512, maskable 512, apple-touch 180);
  - `public/sw.js`: precaches only `offline.html` and one icon, caches `/build/assets`, `/fonts`, `/images`, `/icons`, `/story` on first use, pages always from the network; `offline.html` says «ما في اتصال بالإنترنت» and that the site is fine;
  - `resources/js/pwa.js`: registers the worker; the install card after the first order or the second visit (Android: the browser's prompt; iPhone: the Share hint), never again once closed; the notification card on the page of an open order, asking only on a tap;
  - `app/Shop/Push/WebPush.php` (RFC 8291 aes128gcm + RFC 8292 VAPID on openssl), `CustomerPush` (accepted with the time, ready per channel, cancelled by the shop with the reason, changed time; after the response; 404/410 deletes), `push_subscriptions`, `POST /orders/{reference}/push` (own open order, known push hosts only), `php artisan push:keys` (writes `.env`, prints nothing, keeps existing keys).
- **Starting values:** hours 09:00–02:00 every day (not confirmed by the shop), stop before closing 0; calories and allergens empty for every item; push keys made locally only (not on any server).
- **Tests:** site 429 passed (new: `WorkingHoursTest` 8, `CaloriesAllergensTest` 3, `CustomerPushTest` 9 (the browser's side decrypts each message and the VAPID header is checked), `HomeScreenTest` 3); `tests/TestCase.php` opens the shop around the clock for every other test. App 61 passed, `flutter analyze` clean. `npm run build` ran before the tests.
- **Browser checks** (127.0.0.1, 375 and 1280 px, Arabic and English): the hours bar and the checkout refusal with Wednesday closed (the setting was put back); the item sheet with and without calories/allergens (the test values were removed again); the notification card and the install card (shown by hand, as the built-in browser blocks notifications and service workers); closing the install card keeps it closed.

### Problems and fixes
- `composer require minishlink/web-push` failed: Composer's audit blocks every resolution while locked Livewire 4.4, egulias/email-validator 4.0 and openspout 4.x have advisories. Web Push was written on openssl instead (about 150 lines, two RFCs), with a test that decrypts each message; the package updates went into BRIEF 9.6.
- Every older test would fail at night once orders follow the hours: the base `TestCase` now opens all seven days 00:00–00:00.
- A customer's own cancel goes through `moveTo()` too: it would have pushed "the shop cancelled". `moveTo()` gained `notifyCustomer`, false for that path.
- The emulated phone in the built-in browser (Android UA, touch points on a Mac) was read as an iPad; the iPad check now needs "Macintosh" in the user agent.
- The built-in browser does not run service workers, and Chrome on the emulator stopped at its first-run terms (not accepted on the owner's behalf): the real push check is on the owner's phone.

### Not tested
- A real notification end to end (needs a secure address: `adb reverse` to `localhost` on the phone, or HTTPS on the server).
- Install on an iPhone.

### For the next shop's migration
- Put working hours into ShopStatus in Step 6, with the base `TestCase` opening the shop around the clock from the start.
- Make the push keys and the manifest part of the launch checklist; run `push:keys` once on the server and never again.
- Check `composer require` early: an audit block on locked packages stops every new package, and is better fixed by updating them before launch.

### Reusable prompts (templates)
> **Working hours.** A weekly schedule per day (open or closed, from, until; the end may run past midnight) in {TIME_ZONE}, starting with {HOURS}, and "stop orders N minutes before closing". Outside the hours the menu stays open, a bar says when the shop opens, and the server refuses orders (table QR included) and waiter calls. The team's pause wins; busy works inside the hours only. The live screen, the web admin and the app say which one closes the shop. A settings page, the settings API and an app form; tests across midnight, a closed day, stop-before-closing, the pause winning, a table order and a waiter call outside the hours; the base test case opens the shop around the clock.

> **Calories and allergens.** Two optional product fields: calories, and allergens from a fixed list (milk, eggs, nuts, peanuts, gluten, soy, sesame, fish, shellfish, mustard). The item sheet shows each only when filled in. In the web admin's product form, the API and the app's product form (chips). Never fill them in for the shop.

> **Home screen and customers' notifications.** A manifest with icons made from {LOGO} with PHP GD, a service worker that keeps only static files and one offline page ("no connection", never "the site is down"; never prices, pages or orders), and an install card after the first order or on the second visit, closed for good once closed. Standard Web Push with the site's own keys from a command that writes `.env` without printing them; permission asked only by a tap on the page of an open order. Send after the response on accepted (with the time), ready (worded per {CHANNELS}), cancelled by the shop (with the reason) and a changed time; known push services only; delete a subscription reported gone. Tests with the push service faked, decrypting what was sent. Say that it needs HTTPS and that an iPhone needs the site on the home screen.

## Loyalty follow-up — points exchange «تبديل النقاط»
- Date: 2026-12-30 · Branch: `loyalty-redeem` (from master 7ca5376; local commit only, not merged, not pushed). Branch `step10-rest` is separate; merging both later may touch the same lines in `ShopSettings`, `config/shop.php`, `OrderResource`, the lang files and these docs.
- Local database backed up first: `~/baianati-backups/theline/theline-before-loyalty-redeem-20261230-1104.sql` (outside the repo).

### Prompt (in full)
> Add "تبديل النقاط" inside the existing "نقاط الولاء" section of The Line
> (theline): the staff app's side menu and /admin. Do not create a new page, menu
> item or second loyalty system. Points are never exchanged for cash. If an
> earlier version added a cash option, remove it safely.
>
> The project: ~/Desktop/TheLine-website (site/ and app/), on this Mac.
>
> Order of work
> 1. Read CLAUDE.md, docs/API.md, docs/BRIEF.md (8.11 and the loyalty section)
> and docs/MIGRATION-LOG.md. Check git; if there is unfinished work, stop and
> tell me. Check what loyalty has now (app/Shop/Loyalty: Rule, Points, Rewards,
> Quote, RewardRules; LoyaltyReward with the types discount, free_item,
> free_delivery; LoyaltyEntry): extend it, do not repeat it.
> 2. Show me a short plan in simple Arabic and wait for my OK. Work on a local
> branch loyalty-redeem made from master; continue on it if it exists.
> 3. Only add fields or tables; never delete or change existing points, orders,
> rewards or customers. Back up the local database (a mysqldump of the project's
> own container) before the first migration.
>
> What the admin sets, in the same section, under the present earning rule
> (every 5 JOD = 1 point today)
> 4. A switch "تشغيل تبديل النقاط", off at first.
> 5. "طريقة الخصم": the admin chooses one of two:
> a) "قيمة لكل نقطة": كل [1] نقطة = [0.250] دينار خصم على الفاتورة. Any value
> works. Live example under it: "20 نقطة = خصم 5 دنانير".
> b) "خصم عند عدد نقاط": a list of steps the admin adds, edits and deletes, such
> as "20 نقطة = خصم 2 دينار" or "40 نقطة = خصم 20%". Each step is a fixed amount
> or a percentage; a percentage has a largest discount in JOD.
> Show only the fields of the chosen way. Changing the way keeps the other one's
> settings saved.
> 6. Limits, both optional: the smallest number of points to use, and the largest
> part of an invoice that points can pay.
> 7. "الجوائز": keep the present rewards (discount, free item, free delivery) as
> a separate on/off option, as they work now.
> 8. Show what it costs, with the present earning rule: "كل 100 دينار مشتريات
> بترجع للزبون بقيمة X دينار (X%)", with a warning above 10%. For steps, show it
> for each step.
>
> What the customer sees, on the website (Arabic and English, neutral wording:
> the shop's customers are men and women; the current Option C look)
> 9. "نقاطي" page: the balance and what it gives now, such as "رصيدك 20 نقطة =
> خصم 5 دنانير", or how many points are left to the next step or reward.
> 10. Checkout: a clear button "استخدم نقاطك" / "Use your points". With way (a)
> the customer uses all their points or a number they pick; with way (b) they
> pick a step they have reached. They see the discount, the points left and the
> new total before confirming. Nothing is used unless they choose it.
> 11. One points discount or one reward per order. Points discount items only:
> never the delivery fee and never the per-person fee of table orders. The total
> never goes below zero, and unused points stay in the balance.
> 12. The receipt (/ops print, 80 mm) and the customer's order page show a line
> such as "خصم نقاط الولاء (20 نقطة): -5.00 د.أ", then the total and the
> remaining points. Show the same in /ops, /admin and the app's order page.
>
> Rules on the server
> 13. Calculate in whole fils. Never trust points, values or totals sent by the
> app or browser. The same points can never be used twice (lock the customer's
> points while they move; a repeated request counts once).
> 14. Reserve the points when the order is saved, spend them when it is
> completed, and return them once if it is cancelled, also when the customer
> cancels before acceptance. New points are earned only on the amount really
> paid for items, after the points discount.
> 15. Save the way and the value used on the order. A later change by the admin
> affects new orders only.
> 16. Use the present "إدارة نقاط الولاء" permission, and record admin changes in
> the present loyalty change log. Show points discounts separately from offer
> and reward discounts in the sales reports. Older app builds must keep working
> (keep the present API fields).
>
> Tests, on the test database only
> 17. 20 points at 0.250 JOD on a 12 JOD order and on a 3 JOD order; 10 points at
> 0.500 JOD; a fixed step and a percentage step with its largest discount; not
> enough points; both limits; switching between the two ways; a reward still
> working; a table order with the per-person fee; cancelling before acceptance,
> before completion and after completion; two orders at once; a repeated request;
> a changed value with an old order; an account without the permission by API
> and /admin. Orders without points keep exactly the same totals. Run all older
> site and app tests (npm run build before php artisan test), then guide me on
> my real Android phone, one check at a time.
>
> Do not change the side menu, Baianati's credit line or other pages. Local
> commits only. Do not push to GitHub, merge or deploy unless I clearly ask in
> this chat, and never send anything to theline.baianati.com.
>
> At the end, tell me in simple Arabic what was added and how to set each option
> from the app.
>
> (Plan answer: "OK, start", with the two recommendations: a new settings-change log table, and the branch from master.)

### What was produced
- **Settings** (`config/shop.php` `loyalty.rewards_enabled`, `loyalty.redeem.*`; `ShopSettings::EDITABLE`; the web page «نقاط الولاء» in `LoyaltySettings`; the settings API; the app's rule form):
  - «تشغيل تبديل النقاط» (off), «طريقة الخصم» (value per point or steps), only the chosen way's fields, a live example ("20 نقطة = خصم 5.00 د.أ"), the steps editor (amount or percentage with its largest discount), the two optional limits, the cost per 100 JOD under the earning rule with a warning above 10 %, and «تشغيل الجوائز» (on).
  - Switching ways keeps the other way's settings.
- **Server** (`app/Shop/Loyalty/Redeem.php`, `Rewards::quote`, `Quote`, `Points`, `PlaceOrder`): whole fils; only the customer's choice comes in; the customer's row is locked; one points discount or one reward; items only; never below zero; reserve / spend / release once through the present ledger (`Points::heldBy` = reward + redeemed points); a repeated reserve counts once; new points only on what is paid for the items.
- **Orders** gain `points_redeemed`, `points_discount`, `points_redeem` (migration `add_points_redeem_to_orders`; only added columns). New table `loyalty_setting_changes` with `LoyaltySettingChange::record()` from the web page (`SettingsPage::saved` hook) and the API.
- **Customer pages** (Arabic and English, neutral wording): checkout «استخدم نقاطك» (all points or a number for way a, a reached step for way b; the discount, points left and new total before confirming; nothing used unless chosen); «نقاطي» shows "رصيدك 20 نقطة = خصم 5.00 د.أ" and the points to the next step.
- **Invoice lines**: "خصم نقاط الولاء (20 نقطة): −5.00 د.أ" apart from other discounts on the 80 mm receipt, the customer's order page, /ops, the /admin order view and the app's order page, with the points used and the balance.
- **Reports**: points discounts apart in the sales summary (web widget and `ReportController`).
- **App**: the rule form gains the whole section (chips for the way and each step's type, big fields with examples, a delete confirmation per step, the cost card from `POST /loyalty/redeem-preview`); the loyalty card shows the exchange on / off and its way; «سجل تغييرات الإعدادات» in the loyalty section; the order page's points line.
- **Tests**: `tests/Feature/Loyalty/PointsRedeemTest.php` (20 tests: every case of item 17); full site suite and app tests passed; `flutter analyze` clean.
- **Checks**: browser at 375 px (checkout with 20 points on a 2.50 order: 10 used, 10 left, total 0.00; the «نقاطي» line); emulator: the form, the steps way, a save from the app (logged as `app`), the log screen. Both APKs built, the emulator copy installed; the phone was not connected.
- Local data added for the check (additive only): a test customer 0790000099 with a +20 adjustment. Local loyalty settings were put back to off.

### Problems and fixes
- A hidden Filament field sends nothing, so switching ways would have wiped the other way: `prepareValues` now falls back to the saved value for a missing or null key.
- The settings PUT would have reset the new keys for an older app build: only the keys a request sends (plus the earning rule) are saved.
- Value way rounding: points are used in whole groups (`intdiv`), so a 3 JOD order with 20 points at 0.250 uses 12 and keeps 8.
- The app's example card first reused the earning rule's heading («متوسط طلب المحل»); it has its own now. The checkout total said «بعد المكافأة» with points; it says «المجموع الجديد» now.
- In tests, the checkout signs in through `signIn` (the session key is private), and the admin page's permission is checked with `Livewire::test(...)->assertForbidden()` (a plain GET redirects to the admin sign-in).

### For the next shop's migration
- Build the loyalty settings with "keys a request leaves out keep their saved value" from the start; older app builds then survive every new setting.
- Keep one ledger and one "held points" helper for everything that spends points (rewards, exchange): reserve / spend / release need no new code per feature.
- Log settings changes in their own table from the first loyalty step.

### Reusable prompt (template)
> Add «تبديل النقاط» inside the existing «نقاط الولاء» section of {SHOP_NAME} (web admin and the app), never a second loyalty system and never cash. Under the earning rule ({LOYALTY}): a switch (off), the way — value per point (every [1] point = [0.250] JOD, live example) or steps ([20] points = an amount, or a percentage with a largest JOD discount) — showing only the chosen way's fields and keeping the other's settings, two optional limits (fewest points, largest share of an invoice), what it costs per 100 JOD with a warning above 10 % (per step), and a separate switch for the present rewards ({POINTS_REDEEM}). Customers ({LANGUAGES}, neutral wording) see on «نقاطي» what their balance gives and how far the next step is, and at checkout a clear «استخدم نقاطك» with the discount, points left and new total before confirming; nothing is used unless chosen. One points discount or one reward per order, items only (never delivery or the per-person fee {QR_PERSON_FEE}), never below zero. Server: whole fils, only the choice comes in, lock the customer while points move, reserve on save / spend on completion / return once on any cancel, new points only on what is paid, snapshot the way and value on the order. Show the points line on the receipt, the order page, the live screen, the web admin, the app and apart in reports. Use the present loyalty permission; log settings changes; keep older app builds working. Only add columns or tables; back up the local database first. Tests for every rule on the test database; run all site and app tests; check on a real phone. Local commits only.

## Protocol Step 7 follow-up — the website's QR code in the app's side menu
- Date: 2026-12-30 · Branch: `website-qr` (from master 7ca5376; not merged, not pushed)

### Prompt (in full)
> Add a "رمز QR للموقع | Website QR code" option to the side menu of The Line's staff app (Flutter, `app/` in ~/Desktop/TheLine-website), so the shop can share or print it. Customers scan it and order from the website, not from the app.
>
> Work only in app/. Do not change the website, API or database. Only add this option and its tests, plus its entry in docs/MIGRATION-LOG.md.
>
> The QR code opens exactly: https://theline.baianati.com (the shop keeps this address; the domain and server are not changing now). Never use a local or test address. Do not send any request to that site; only put its address in the code.
>
> Before changing anything
> 1. Read CLAUDE.md and docs/MIGRATION-LOG.md. Check git; if there is unfinished work, stop and tell me. Make a local branch, website-qr, from master. Show me a short plan in simple Arabic and wait for my OK.
>
> Menu
> 2. Put the item in the side menu's "المحل" group, right after "الطاولات ورموز QR" (AdminSection in app/lib/widgets/app_drawer.dart). Use a QR icon in the same style as the others. Every signed-in team account can open it (staff too). Keep the other items and Baianati's credit line as they are.
>
> The page
> 3. One tap opens a page with a large QR code, The Line's logo above it (app/assets/images/logo.png), the website address below it, and two large buttons: "مشاركة" and "طباعة". The page ends with Baianati's credit line like every other screen.
> 4. Make the code on the phone itself, so it works without internet and without any outside QR service. Black on white, with a clear white border, at the highest error-correction level. Do not put a logo inside the code.
> 5. "مشاركة": opens the phone's normal share window with a sharp picture (at least 2000 px) and the website address, for WhatsApp, email or saving.
> 6. "طباعة": first choose the size: A4 poster, A5 for the counter, table stickers (8 × 8 cm, 6 on an A4 page) or small cards (8 on an A4 page). Show a preview, then open the phone's normal print window, where it can also be saved as PDF.
> 7. The printed design: white background to save ink, The Line's logo, then Arabic "امسح الرمز واطلب من موقعنا" and English "Scan to order from our website", the large code, then the address theline.baianati.com. Nothing cut or stretched, and Arabic letters joined correctly (embed an Arabic font in the PDF; never rely on the printer's fonts).
> 8. If sharing or printing fails or there is no printer, show a simple message in Arabic or English and suggest saving as PDF.
> 9. The page works in Arabic (right to left) and English (left to right).
>
> Use small, well-known packages only if needed (for example a QR package, a share package and a PDF / print package), and tell me their names and versions in the plan before adding them. Ask for no unneeded phone permissions.
>
> Check
> 10. Read the code back by program from the shared picture and from each PDF size: it must give exactly https://theline.baianati.com.
> 11. Test at 320, 360, 390 and 430 px, in both languages, and without internet. Run flutter analyze and all older app tests, and check on the emulator that a new local order still arrives with its sound while the app is closed.
> 12. Build the debug app with API_BASE=http://192.168.1.214:8001 and install it over the present app on my phone (adb install -r), keeping its data and login. Then guide me: share the code, save the PDF, and scan it with another phone.
>
> Local commits only. Do not push anything to GitHub, merge or deploy unless I clearly ask in this chat, and never send anything to theline.baianati.com.
>
> At the end, show me the page and the print sizes, and tell me in simple Arabic how to print.
>
> → After the plan: "OK, start"

### What was produced
- **Side menu**: «رمز QR للموقع» / "Website QR code" (`AdminSection.websiteQr`, `Icons.qr_code_scanner`) in «المحل», right after «الطاولات وبطاقات QR». Every team account sees it, staff included (`ownerOnly: false`); the other items and the credit line are unchanged.
- **The page** (`app/lib/screens/website_qr_screen.dart`): a white card with the logo (the app's white logo drawn black), a large code and `https://theline.baianati.com` under it; two big buttons «مشاركة» and «طباعة»; Baianati's credit line at the end. Arabic RTL and English LTR.
- **The code** (`app/lib/services/website_qr.dart`): made on the phone with the `qr` package, level H, a 4-module white border, black on white, nothing inside it. The address is `AppConfig.websiteUrl`, a constant (never a build setting), so no build can carry a local or test address.
- **Share**: a 2400 × 3200 px PNG (logo, «امسح الرمز واطلب من موقعنا», "Scan to order from our website", the code, the address) and the address as text, through the phone's own share window (`share_plus`).
- **Print**: the size as big chips (A4 poster; A5 for the counter; table stickers 8 × 8 cm, 6 on A4; small cards 9 × 6.5 cm, 8 on A4), a preview of the real PDF page (`Printing.raster`), then the phone's print window (`printing`), where "Save as PDF" is offered too. A «حفظ كملف PDF» button shares the PDF file. White pages; the code drawn as vector squares; IBM Plex Sans Arabic (Regular and Bold, OFL, `app/assets/fonts/`, the font the site uses) embedded in every PDF; each block scales down to fit its box, never stretched or cut; light grey cut lines around stickers and cards.
- **Failures**: share or print errors, or no print service, show a short message in the app's language that suggests saving as PDF (with the button).
- **Packages**: `qr` 3.0.3 (4.0.1 was planned, but `pdf` needs qr 3.x through `barcode`), `share_plus` 13.3.1, `pdf` 3.14.0, `printing` 6.0.0. No new Android permission (the two packages add only their own file providers).
- **Tests**: `test/website_qr_test.dart`: the exact address and no local address; level H, border, same modules as the `qr` package; the share PNG (≥ 2000 px) and the four PDFs are made and written to `app/build/website_qr/`; the page at 320, 360, 390 and 430 px in Arabic and English (no overflow, logo above, address below, buttons ≥ 56 px, «مشاركة» first in reading order, credit line); «طباعة» opens the four sizes. `test/drawer_sections_test.dart`: staff see the item; it sits right after the tables.
- **Read back** (`app/tool/check_website_qr.sh`, zbar + poppler): share.png 1 code, poster 1, counter 1, stickers 6, cards 8, every one exactly `https://theline.baianati.com`; every PDF embeds IBM Plex Sans Arabic (Bold and Regular), no printer font. The picture shared on the emulator (pulled from the app's cache, 2400 × 3200) reads the same.
- **Checks**: `flutter analyze` clean; all 73 app tests passed. Emulator with Wi-Fi and data off: the page, the share window (picture + address), the stickers preview and the print window (ISO A4) all work. English page checked. App process killed and screen off: a local pickup order (#1032) started the app through the push and rang `theline_alarm` (USAGE_ALARM) on `theline_orders`. The debug build with `API_BASE=http://192.168.1.214:8001` was installed over the phone's app (`adb install -r`; first install date kept, so data and sign-in stay); the emulator has the plain build.
- **Checked on the phone by Baianati** (2026-12-30): sharing the picture, saving the PDF and scanning the code with a second phone all worked.
- **Installed on this Mac**: zbar 0.23.95 and poppler 26.12.0 (Homebrew), for the read-back check only.
- Local data added for the check: orders #1031 and #1032 (pickup, test customer) in the local database only.

### Problems and fixes
- `qr` 4.0.1 conflicts with `pdf` (qr ^3 through `barcode`): used qr 3.0.3, the same encoder the PDF package relies on.
- The app's logo is white (for the dark app), so on white paper it would vanish: it is tinted black and trimmed to its drawing on the phone (`QrArtAssets.blackLogo`), for the screen, the picture and the PDFs.
- The key `qr_print_hint` already existed (the tables screen): the new hint is `wqr_print_hint`.
- Adjacent module squares can show hairline seams in some viewers: each row's dark modules are drawn as one rectangle per run.

### For the next shop's migration
- Keep the public site address as a constant beside the API base, not a build setting, so a QR code can never carry a dev address.
- Check the shop's logo colour before laying it on white: app logos are often white for dark screens.
- Pick the QR package version that the PDF package already depends on.
- A shell check with `zbarimg` and `pdffonts` reads every printed code back and proves the font is embedded; run it after any change to the design.

### Reusable prompt (template)
> Add a «رمز QR للموقع» / "Website QR code" item to {SHOP_NAME}'s dashboard app side menu (group «المحل», right after the tables), open to every team account. The page shows {LOGO} above a large QR code for {SITE_URL} made on the phone (level H, white border, black on white, nothing inside), the address under it, and big «مشاركة» (a ≥ 2000 px picture + the address through the phone's share window) and «طباعة» buttons: choose A4 poster, A5 counter, table stickers 8 × 8 cm (6 per A4) or small cards (8 per A4), see a preview, then the phone's print window (also Save as PDF). Printed design: white, logo, «امسح الرمز واطلب من موقعنا» / "Scan to order from our website", the code, the address; an Arabic font embedded; nothing cut or stretched. Failures suggest saving as PDF. {LANGUAGES}, RTL and LTR. Small well-known packages only (names and versions in the plan), no new permissions. Read the code back by program from the picture and every PDF; test 320–430 px in both languages and offline; run all app tests; check an order alarm with the app closed; install over the phone's app keeping its data. App only; local commits only; never contact {SITE_URL}.

## Protocol Step 10 follow-up (item 33) — allergy information: a free-text note and one heading
- Date: 2026-12-30 · Branch: `allergy-info` (from master 965c3d4; local commit, not merged, not pushed)
- Local database backed up first: `~/baianati-secrets/theline/db-backups/theline-before-allergy-note-20261230-1227.sql` (outside the repo).

### Prompt (in full)
> Add an optional free-text "Allergy information" field to products in The
> Line, and group the allergen controls under one heading for the admin.
>
> The project: ~/Desktop/TheLine-website, on this Mac. Read CLAUDE.md first.
> Check git: if there is unfinished work, stop and tell me. Make a local branch,
> allergy-info, from master. Show me a short plan in simple Arabic and wait for
> my OK.
>
> What exists now (protocol Step 10, item 33): products.calories and
> products.allergens (10 fixed checkboxes, App\Shop\Allergens), shown on the
> storefront item sheet only when filled in.
>
> 1. Database: one new nullable field on products for the allergy note, in
>    Arabic and English, following the way the project already stores
>    products' translated texts. Up to 300 characters per language. Empty by
>    default for every product.
> 2. Web admin product form: a section titled "معلومات الحساسية | Allergy
>    information" holding the 10 allergen checkboxes and the new text field
>    (label "ملاحظة الحساسية | Allergy note", placeholder e.g. "قد يحتوي على
>    آثار مكسرات"). Keep calories where it is, outside this section. Under the
>    section heading, one helper line: "اختياري. عبّيه فقط إذا متأكد من
>    المكونات؛ المحل مسؤول عن صحة هذه المعلومات." Nothing in the section is
>    required.
> 3. Staff app product form: the same section, title and helper line, with the
>    chips and the new text field, in both languages. Only accounts that can
>    edit products today can edit it.
> 4. API: add the field to the product resource and to the product
>    create/update validation, nullable, max 300 per language. Older app
>    versions that do not send it must not erase it.
> 5. Storefront item sheet: if the note is filled in, show it under the
>    "يحتوي على" line in the site's language (fall back to the other language
>    only if the site's language is empty). If calories, allergens and the note
>    are all empty, show nothing, as today. Escape the text; no HTML.
> 6. Clear the test values I put on product #4 (لاتيه اللوتس): calories and
>    allergens back to empty, on the local database only. No product should
>    carry allergy data I did not get from the shop.
> 7. Tests: the field saves and clears from the admin and the API, an old-app
>    update without the field keeps it, the sheet shows it only when filled,
>    both languages, and text is escaped. Run npm run build, php artisan test,
>    flutter analyze and flutter test. Check the admin form and the item sheet
>    in the browser at 360 and 430 px.
> 8. Update docs/API.md, docs/BRIEF.md and docs/MIGRATION-LOG.md (with a
>    reusable prompt).
>
> Local commits only. Do not push anything to GitHub, merge or deploy unless I
> clearly ask in this chat, and never send anything to theline.baianati.com.
> At the end, tell me in simple Arabic where the admin fills it and where the
> customer sees it.
>
> → After the plan: "OK, start"

### What was produced
- **Database**: migration `add_allergy_note_to_products` adds `allergy_note_ar` and `allergy_note_en` (string 300, nullable, after `allergens`), like the products' other translated texts. Empty for every product. `Product::allergyNote()` gives the site language's note, else the other one.
- **Web admin** (`ProductForm`): a new section «معلومات الحساسية» / "Allergy information" with the helper line as its description, the 10 allergen checkboxes (moved from the pricing section) and two notes («ملاحظة الحساسية (عربي)» with the placeholder «قد يحتوي على آثار مكسرات», and the English one, LTR). Calories stay in the pricing section. Nothing required; empty notes are saved as null.
- **App** (`product_form_screen.dart`): the same section with its title, helper line, the chips and two big note fields with examples, in Arabic and English. Only the owner reaches the product form, as before.
- **API**: `allergy_note_ar` / `allergy_note_en` in `ProductResource`; validation `sometimes|nullable|string|max:300`; trimmed, empty = null. A request without them keeps them.
- **Item sheet**: the catalogue carries `allergy` (the note in the site's language, with the fallback); `shop.js` draws it under «يحتوي على» with `esc()`, full width; nothing when calories, allergens and the note are all empty.
- **Data**: the test values on «لاتيه اللوتس» (#4, calories 280, milk / gluten / soy) were cleared in the local database; no product carries calories, allergens or a note now.
- **Tests**: `tests/Feature/Shop/AllergyNoteTest.php` (8 tests: empty by default; admin saves, clears and limits; API saves, clears and limits; an older app's full update keeps the note; staff are refused; the sheet's language and fallback both ways; the page carries the note encoded, never as HTML). `app/test/allergy_note_test.dart` (the model reads the note; the form's section in Arabic and English). Site 457 passed; app analyze clean, 78 passed.
- **Browser** (360 and 430 px): the admin section with its heading, helper line, checkboxes and notes; the item sheet in Arabic (a note holding `<b>` showed the tag as text) and in English. The temporary note was removed afterwards.

### Problems and fixes
- `HasTranslations::tr()` falls back from English to Arabic only; the note needs both ways, so it has its own `allergyNote()`.
- The catalogue reaches the page through `Js::from` (inside `JSON.parse('…')`), so "<" arrives doubly escaped; the test checks for the encoded form and that `shop.js` draws the note with `esc()`.

### For the next shop's migration
- Build the allergens and a free-text note together, under one heading with a responsibility line, from the first allergens step.
- Give every new product field `sometimes` validation so older app builds never erase it.

### Reusable prompt (template)
> Add an optional free-text allergy note to {SHOP_NAME}'s products in {LANGUAGES} (two nullable fields, 300 characters each, empty for every product) and group it with the fixed allergens under one heading «معلومات الحساسية | Allergy information» with the helper line «اختياري. عبّيه فقط إذا متأكد من المكونات؛ المحل مسؤول عن صحة هذه المعلومات.», in the web admin and the staff app (calories stay outside the section; nothing required; only those who edit products today). API: in the resource and the validation, nullable, max 300, kept when an older app leaves it out. Item sheet: under «يحتوي على», in the site's language with the other as fallback, escaped; nothing when calories, allergens and the note are empty. Clear any test allergy values on the local database; no product carries allergy data the shop did not give. Tests for admin, API, older app, sheet languages and escaping; check at 360 and 430 px; update API, BRIEF and the log. Local commits only.

## Documentation — user guides for the owner, the team and customers (Arabic and English)

Branch `user-guides` from master 4d43b1f. Not a protocol step: the hand-over documents for the shop.

### Prompt (in full)
> Write The Line's user guides: one for the shop owner (admin), one for the staff, one for customers. Arabic and English.
>
> The project: ~/Desktop/TheLine-website, on this Mac. Read CLAUDE.md, docs/BRIEF.md and docs/FEATURE-REVIEW.md first. Check git: if there is unfinished work, stop and tell me. Make a local branch, user-guides, from master. Show me a short plan in simple Arabic (the table of contents of each guide) and wait for my OK.
>
> Where: docs/user-guide/, with ar/ and en/ folders, one Markdown file per guide (owner.md, staff.md, customer.md) and their screenshots in docs/user-guide/images/. Then make a PDF of each guide in each language (6 PDFs) in docs/user-guide/pdf/, with The Line's logo on the cover, Baianati's credit line at the end, and Arabic joined correctly (embed an Arabic font).
>
> Write only what the code really does now. Read the code for each step; never describe a feature that does not exist. Mark deferred things (WhatsApp code sign-in, delivery while it is closed) as "not active yet" instead of explaining them.
>
> How to write
> - Simple Arabic and simple English, short numbered steps, one action per step. Say what the person taps and what they will see.
> - One real screenshot for each main step, from the local site at 127.0.0.1:8000 and the staff app on the emulator. Phone-size screenshots (390 px) for the customer and staff, desktop for the admin panel.
> - Use demo data only. No real customer names or phone numbers, no keys, no passwords. Never open or screenshot theline.baianati.com.
> - Each guide starts with "what you need" and ends with "common problems" and who to contact.
>
> 1. Owner (admin panel and the app's admin sections): signing in; products, categories and options; prices, offers and dates; calories and allergy information (the shop is responsible for them, and they show only when filled in); working hours and pausing orders; shop status; tables and their QR codes; the website QR code; delivery settings and the map (not active yet); loyalty points, rewards and the points exchange; ratings; customers; reports; site content, branches and legal pages; team accounts and roles; what to do if the app stops getting orders.
> 2. Staff (the staff app and the live orders screen): signing in; the order alarm and waiter calls and what each sound means; accepting, preparing, ready, done and cancelling an order; printing; reward marks on orders; the shop status bar; keeping notifications on (battery saver, do not disturb), and what to do when sounds do not come.
> 3. Customer (the website): opening the menu and ordering from home or from a table QR; the cart, notes and options; terms; tracking the order and its stages; cancelling before it is accepted; calling the waiter; rating; order again; offers; points and how to use them; installing the site on the phone and order notifications; contacting the shop on WhatsApp. Keep this one short: a customer reads one page at most.
>
> Check
> - Open every PDF, check each page and the Arabic letters, and that every screenshot matches its step.
> - Check every step against the running site and app once more.
>
> Local commits only. Do not push anything to GitHub, merge or deploy unless I clearly ask in this chat, and never send anything to theline.baianati.com. At the end, tell me where the PDFs are.
>
> → After the plan (owner 16 sections, staff 10, customer 10): "OK, start"

### What was produced
- **Guides** (`docs/user-guide/ar|en/owner.md, staff.md, customer.md`): short numbered steps with the exact labels the site and the app show (every Arabic and English label was looked up in `site/lang`, `app/lib/l10n.dart` or Filament's own translations before it went in). Each starts with "what you need" and ends with common problems and who to contact. Not active yet, named and not explained: WhatsApp code sign-in, home delivery and the map, online payment (the discount code box is left out: it accepts no code).
- **Screenshots** (`docs/user-guide/images/`, 65 JPEGs): customer pages at 390 px in both languages, the live orders screen at 768 px (Arabic only, as the screen is), the app on the emulator in both languages (resized to 540 px wide with PHP GD), the admin panel at 1280×800 in both languages. Demo data only; the one phone number that could be real was replaced on the page by 0790000000 before the shot.
- **PDFs** (`docs/user-guide/pdf/theline-{owner,staff,customer}-guide-{ar,en}.pdf`; owner 19 pages, staff 10, customer 7): a cover with the shop's wordmark, IBM Plex Sans Arabic embedded (RTL for Arabic), phone screenshots beside their steps, admin screenshots full width, and Baianati's credit line ("Powered by" + logo, linking to https://baianati.com) as the last thing.
- **Script** `docs/tools/make-user-guides.py`: Markdown → HTML → WeasyPrint; stops when a guide points at a missing image. Run with `~/.venvs/theline-docs/bin/python docs/tools/make-user-guides.py`.
- **Installed**: Homebrew `weasyprint` (WeasyPrint 70.0); a Python venv `~/.venvs/theline-docs` with `markdown` 3.11.5 (pip --user is refused by Homebrew's Python under PEP 668).
- **Local state** used for the shots and put back: points switched on briefly (now off again), one demo waiter call (table 4, written straight into the database so no push reached the phone; handled), the admin and app languages switched and switched back.

### Problems and fixes
- The local-only "development" banner showed in the customer shots and widened the English page to 419 px at 390: hidden with injected CSS for the shots.
- The live orders screen (`/ops`) is 428 px wide at 390 px (its top bar, board and nav overflow): a real layout bug, left for a follow-up; its shots were taken at 768 px.
- Admin screenshots taken in the same batch as the navigation came out dim (the page was still fading in): wait, then screenshot in its own call.
- WeasyPrint: a flex cover put the Arabic logo off the page (block layout instead); floats sent every section to a new page and table cells split from their pictures (a two-column table row kept whole, holding only the steps just before each picture, with the heading kept on its first row).
- The app does not print and has no battery prompt: the staff guide says printing is from the live orders screen or the admin, and gives battery / do-not-disturb advice as Android settings.
- The customer guide cannot be one page with real screenshots; it is 7 short pages (about two steps a page).

### For the next shop's migration
- Write the guides from the lang files, not from memory: grep each label before it goes in, including the framework's own button words.
- Hide any environment banner before screenshots, and mask any phone number that is not a test number.
- Fix the live orders screen at phone width before taking staff shots, or take them at tablet width.

### Reusable prompt (template)
> Write {SHOP_NAME}'s user guides in {LANGUAGES}: owner (admin panel and the app's admin sections), staff (the team app and the live orders screen) and customer (the website, short). Read the code for every step and use the exact labels from the lang files; describe nothing that does not exist, and mark {NOT_ACTIVE_YET} as "not active yet" without explaining them. Short numbered steps, one action each; each guide starts with "what you need" and ends with common problems and who to contact. One real screenshot per main step from the local site and the emulator (customer and staff at phone size, admin at desktop), demo data only, no real names or phones, never the live store {OLD_URL}. Markdown in docs/user-guide/ar|en, images in docs/user-guide/images, and six PDFs in docs/user-guide/pdf with {LOGO} on the cover, an embedded Arabic font and Baianati's credit line at the end (docs/tools/make-user-guides.py). Check every PDF page, the Arabic joining and each screenshot against its step; put back any local setting changed for the shots. Local commits only.

## Fix — the live orders screen at phone width

Branch `ops-phone-width` from master 3b7d79d. Found while taking the user guides' staff screenshots.

### Prompt (in full)
> Fix it here
>
> (The question it answers: "Should I fix the live orders screen at phone width here?" — /ops was 428 px wide on a 390 px phone.)

### What was produced
- `site/resources/css/app.css`: below 640 px the top nav of `/ops` (live orders, table QR codes, admin) may wrap onto a second line (`flex-wrap:wrap; min-width:0`). Its three links never wrap inside themselves (`white-space:nowrap`), so together they were 408 px wide and pushed the whole page sideways.
- Checked in the browser: `/ops` at 360, 390 and 430 px and the order details window at 360 px are exactly the screen's width (no element outside it); `/ops/qr` at 360 px too; at 768 px the nav stays on one line as before.

### Problems and fixes
- No other element overflowed: the header, board and nav were only shifted by the nav's width.

### For the next shop's migration
- Check every staff page at 360 px for horizontal overflow (`scrollWidth` against `clientWidth`) when it is built, not only the customer pages.

### Reusable prompt (template)
> {SHOP_NAME}'s live orders screen (/ops) is wider than a phone. Find the element that sets the width at 360–430 px, fix it in the stylesheet without changing the tablet and desktop layout, and check /ops, its windows and /ops/qr at 360, 390, 430 and 768 px. Log entry; local commit only.

## Documentation follow-up — fuller user guides, and «دليل الاستخدام» in the app's side menu

Branch `guide-in-app` from master 3b7d79d. Not a protocol step: it builds on the user guides entry above.

### Prompt (in full)
> بدي اعدل دليل المستخدم وتضيفه بالثلاث نقاط يون شامل
>
> → Clarified with three questions. Where in the app: "قائمة التطبيق ☰ (Recommended)". What "comprehensive" means: "نفس الأقسام بتفصيل أكثر". How it opens: "صفحة بالموقع للفريق (Recommended)".

### What was produced
- **Fuller guides** (`docs/user-guide/ar|en/*.md`): the same sections, with more steps and explanation. Owner: every box of the product form, the option types, category fields, how Busy and Paused work, table codes, points maths, ratings tabs, orders search and CSV, every report figure, the content pages, branches, payments, website settings, changing a password, removing a leaver, two more common problems. Staff: what each tab and screen part shows, reading an order, the promised-time and late marks, the "changed on another device" message, the Today tab, charging the phone. Customer: language, the table session's 30 minutes, the category bar and search, required and optional options, the note limit, the order summary, the order number, live updates, the shop's cancel reason, rating reasons, more common problems. Every new label was grepped in `site/lang`, `app/lib/l10n.dart` and Filament's own files; four claims were dropped or corrected on checking (the customer is not "remembered" for long, My orders needs sign-in, the number of people shows on the live screen only, the time buttons read −5 / +5).
- **PDFs** rebuilt: owner 21 pages (ar) / 23 (en), staff 11 / 13, customer 7 / 8.
- **The site page `/guide/{owner|staff}`** (`GuideController`, `App\Shop\UserGuide`, `guide.blade.php`, `lang/*/guide.php`): the guide in the reader's language on a page of its own (dark, Alexandria, RTL or LTR), images inline, ending with `<x-powered-by>`. It needs no web session: the link is signed for two hours, and so are its images. The owner's page has tabs to both guides; a staff link to the owner's guide is 403. `noindex`, `private, no-store`.
- **The API** `GET /api/v1/guide-link?lang=` (staff and owner) returns the signed link for the reader's guide. Documented in docs/API.md.
- **The guides travel with the site**: `make-user-guides.py` now copies the owner and staff Markdown and only their images into `site/resources/guide/` (the site deploys without docs/), and a test fails when the copies differ.
- **The app**: «دليل الاستخدام» / "User guide" in the side menu, above the language, for everyone. `GuideScreen` asks for the link, then shows the page in a WebView (JavaScript off; other sites open in the phone's browser), with the shared loading and error states; an expired link shows the retry state, which fetches a new one.
- **Tests**: site `GuideTest` (12 tests: auth, roles, language, signatures, expiry, images, the credit line, the copies in step, no stray Markdown); app `guide_test.dart` (own-site check, labels). Site suite 469 tests pass; app analyze clean, 80 tests pass. Built and installed on the emulator and the phone.

### Problems and fixes
- The admin panel in the app (`AdminPanelScreen`) asks for the password every time it opens; a signed link avoids that for a read-only page and keeps the app's token out of the WebView.
- The site cannot read `docs/` once deployed: the guides are copied into `site/resources/guide/`, with a test to keep the copies honest.
- On the emulator the site page showed stray `**` in 34 places: the PDF's Markdown reader opens bold after an attached «و» («و**«…»**»), CommonMark on the site does not. The «و» moved inside the bold (`**و«…»**`), and a test now fails when a rendered guide still has `**` or an unconverted image path.

### For the next shop's migration
- Put the guides in the team app from the start: a signed, read-only site page needs no password and is always the site's latest text.
- Arabic Markdown read by two renderers: never attach a letter to `**` (write `**و«…»**`, not `و**«…»**`), and test the rendered HTML for stray marks.
- When expanding a guide, check every new sentence against the code, not only every label: behaviour claims ("it remembers you", "it shows the people count") are where mistakes creep in.

### Reusable prompt (template)
> Make {SHOP_NAME}'s user guides fuller (the same sections, more steps and explanation, every label and claim checked in the code) and put them in the team app: «دليل الاستخدام» in the side menu opens a site page that shows the owner's guide to the owner (with a tab to the staff guide) and the staff guide to staff, in the app's language, through a signed two-hour link from the API (no password). Copy the guides into the site so it deploys without docs/, test that the copies match, end the page with Baianati's credit line, document the API, rebuild the PDFs, and check on the emulator against the local site. Local commits only.

## Legal follow-up — a cancellation and refund policy in place of the no-returns rule

Branch `refund-policy` from master e45eb5c. Not a protocol step: it changes BRIEF 8.13 (the no-returns line) at Baianati's request, 2026-12-30.

### Prompt (in full)
> 2. Refund, return and cancellation policy, on its own page. Remove the "no returns" rule everywhere it appears: the terms, the item sheet line under each product, the checkout, the points terms, the app if it shows it, and the guides in docs/user-guide (rebuild the PDFs). Search the whole project for it in Arabic and English and show me every place. Replace it with this policy, in Arabic and English:
> - Cancelling: the customer can cancel free of charge before the shop accepts the order (as the site already does).
> - Wrong, missing or bad items: the customer tells the shop within {COMPLAINT_TIME} of receiving the order (WhatsApp, phone or at the counter); the shop replaces the item or refunds its price.
> - Orders the shop cancels: refunded in full.
> - Refunds: cash orders in cash at the shop; card orders (when card payment is active) back to the same card within {REFUND_DAYS} working days.
> - Change of mind after the order is prepared is not refunded, because food and drinks are made fresh for each order.
> Use {PLACEHOLDER}s for values the shop must decide and list them for me. On the item sheet and the checkout, replace the old line with a short link "سياسة الإلغاء والاسترجاع | Cancellation and refund policy".

### Where the rule was (search in Arabic and English)
- `site/lang/ar|en/legal.php`: terms section `returns` ("جميع الطلبات نهائية…" / "All orders are final…") and the keys `no_returns`, `no_returns_more`, `accept_returns`, `accept_required`.
- `site/resources/js/shop.js` (item sheet line), `layouts/shop.blade.php` (its strings and `routes.returns`), `livewire/checkout.blade.php` (bag line and accept box), `ops/print.blade.php` (receipt), `app.css` (`.no-returns`).
- Tests: `LegalPagesTest`, `PagesTest`, `SiteContentAndBranchesTest`.
- Docs: `LEGAL-DRAFT.md` (§7 ar/en, section C), `BRIEF.md` 8.13, this log's `{RETURNS_POLICY}` row, the customer guides' checkbox label.
- Not present: the points terms (`lang/*/loyalty.php`) and the app (its «لا يمكن استرجاعها» lines are delete dialogs, unrelated).

### What was produced
- **A third legal page `/refund-policy`** (`route('refunds')`, `PageController::refunds`, `pages/refunds.blade.php` on `partials.legal-page`), from `lang/*/legal.php` `refunds`: cancelling, wrong / missing / faulty items (with the contact numbers), orders the shop cancels, how we refund (cash; card "when card payment is active"), change of mind, rights under Jordanian law. `{COMPLAINT_TIME}` and `{REFUND_DAYS}` stand in the text as written.
- **Terms section 7** is now «الإلغاء والاسترجاع» / "Cancellations and refunds" (id `refunds`), pointing to the policy as part of the terms.
- **Short link** «سياسة الإلغاء والاسترجاع» / "Cancellation and refund policy" (`.policy-link`) on the item sheet and under the bag's amount due; the checkout box reads «قرأتُ الشروط والأحكام وسياسة الإلغاء والاسترجاع وأوافق عليها» with both links; the receipt prints the policy's name and address.
- **Links** in the footer and the mobile menu. Not in the desktop top bar: at 1320 px a tenth link made every link wrap onto two lines.
- **A setting**: the shop edits the policy in the web admin («الشروط والأحكام», `LegalContent`) and in the app (`LegalScreen`, a third section), through `content.legal.refunds.{ar,en}` and the settings API. Changing the terms or the policy gives a new terms version; the help text in both tells the shop to replace the two placeholders. `terms_version` → 2026-12-30.
- **Docs**: LEGAL-DRAFT (§7, section C, a new section D with the policy), BRIEF 8.13 (from / to / why row), this log's signature sheet (`{RETURNS_POLICY}` updated, `{COMPLAINT_TIME}` and `{REFUND_DAYS}` added).
- **Guides**: customer — the policy link on the item sheet and checkout, the new checkbox label, a new section 6 «الإلغاء والاسترجاع» with a screenshot, a common problem; owner §14 — the policy in the legal list and how to fill the two values; staff — how refunds work. Four screenshots retaken, two added; the six PDFs and the site copy rebuilt.
- **Tests**: site — the policy page in both languages, the terms point to it, the shop fills it and the version changes, no lang file keeps the old wording, links in the menu, footer, item sheet, bag, accept box and receipt (473 tests: 472 passed on the full run; the one failure was a one-second timing race in `AdminAppLoginTest` that passes alone and is unrelated). App — `refund_policy_test.dart`; analyze clean, 82 passed.

### Problems and fixes
- The storefront config JSON escapes quotes as `\u0022`: the test asserts on the escaped form.
- A settings API call leaves the test in English: set the locale back before reading the Arabic page.
- The desktop top bar had no room for a third legal link; the policy stays reachable from the footer, the mobile menu, the terms and every ordering step.
- The phone was not connected over adb at the end, so only the emulator got the new build; install `theline-dashboard-lan-debug.apk` on the phone when it is back.

### For the next shop's migration
- Ship the refund policy as its own legal page from the start, with the shop's open values as placeholders the admin can fill, rather than a one-line no-returns rule.
- Any new header link: check the desktop bar at its narrowest desktop width before adding it.

### Reusable prompt (template)
> Replace {SHOP_NAME}'s no-returns rule with a cancellation and refund policy on its own page, in Arabic and English. Search the whole project (terms, item sheet, checkout, receipt, points terms, app, guides, docs) and list every place. Policy: free cancelling before the shop accepts; wrong, missing or faulty items reported within {COMPLAINT_TIME} are replaced or refunded; orders the shop cancels are refunded in full; cash refunds at the shop, card refunds to the same card within {REFUND_DAYS} working days; no refund for a change of mind after preparation. Make it a legal page the shop edits in the web admin and the app (a change gives a new terms version), point the terms to it, put a short "{REFUNDS_LINK}" link on the item sheet, the bag and the checkout box, print its address on the receipt, update the guides and rebuild the PDFs, add tests, and list the placeholders for the shop.

## App follow-up — «دليل الاستخدام» opens the guide's PDF from the APK in the phone's PDF reader

Branch `guide-pdf` from master a5bc800. Not a protocol step: it changes how the app shows the user guides (entry "fuller user guides" above).

### Prompt (in full)
> عدل على دليل المستخدم بدل ما يفتح مباشرة بس افتح عليه يفتح ملف pdf وكمان بدي يكون من ال apk مش من الويب
>
> → A first version drew the PDF's pages inside the app on its own screen. Baianati: «لا ما تحفظ التعديل مش هيك بدي». It was dropped (branch deleted), and asked how the PDF should open: "In the phone's PDF reader".

### What was produced
- **The PDFs in the APK**: `docs/tools/make-user-guides.py` also copies the team's four PDFs (owner and staff, Arabic and English) into `app/assets/guide/`, listed in `pubspec.yaml` (about 4.3 MB more in the APK).
- **`openUserGuide`** (`app/lib/services/user_guide.dart`): the side menu item copies the reader's PDF (owner: owner's guide; staff: staff guide; the app's language) from the APK to the app's cache and opens it in the phone's own PDF reader (`open_filex`, through its FileProvider). No screen of its own, no network. No reader on the phone: a short message.
- **Removed from the app**: `GuideScreen` (the WebView) and the `guideLink` API call. The site's `/guide` page and `GET /api/v1/guide-link` stay; docs/API.md says the app no longer calls them.
- **New packages**: `open_filex`, `path_provider`. `open_filex` declares storage and media read permissions; the app's manifest removes them (`tools:node="remove"`), since the guide is the app's own file.
- **Tests**: `guide_test.dart` checks each of the four PDFs is in the app, is a PDF and is byte-for-byte the docs copy; the asset per language; the messages in both languages. Analyze clean, 83 passed.
- **Checked on the emulator**: the item opens the owner's Arabic guide in Google Drive's PDF viewer; Back returns to the app.

### Problems and fixes
- The first version (pages drawn on an in-app screen) was not what Baianati wanted: ask how a file should open (in the app or in the phone's reader) before building a viewer.
- `open_filex` adds READ_MEDIA_* and READ_EXTERNAL_STORAGE to the merged manifest: removed.
- The phone was off adb at the end; `theline-dashboard-lan-debug.apk` waits for it.

### For the next shop's migration
- Ship the team's guides as PDFs in the APK, opened in the phone's PDF reader, from the start; keep a test that the app's copies match the docs.
- After adding a plugin, read the merged manifest's permissions and remove what the app does not need.

### Reusable prompt (template)
> In {SHOP_NAME}'s dashboard app, make «دليل الاستخدام» open the user guide's PDF from the APK (not the web) in the phone's own PDF reader: copy the team's guides' PDFs into the app's assets with the guide script, open the reader's guide (owner or staff, the app's language), show a message when the phone has no PDF reader, remove permissions the plugin adds that the app does not need, test that the app's copies match the docs, and check on the emulator.

## Delivery follow-up — small delivery fixes found in a full delivery test

Branch `delivery-fixes` from master a61d6c8. Not a protocol step: fixes to protocol Step 8's delivery (BRIEF 8.19). Local commits only; nothing pushed, merged or deployed.

**Before launch: replace the test delivery bands with the shop's real ones, or switch delivery off.** (The local database has delivery ON with the test bands 0–3 km 1 JOD and 3–7 km 2 JOD, and the shop's pin as it was; no minimum order is set.)

### Prompt (in full)
> Small delivery fixes for The Line, found in a full delivery test.
>
> The project: ~/Desktop/TheLine-website, on this Mac. Read CLAUDE.md first. Check git: if there is unfinished work, stop and tell me. Make a local branch, delivery-fixes, from master. Show me a short plan in simple Arabic and wait for my OK.
>
> 1. Out of the delivery area: when the saved address is outside the bands, the checkout summary still shows "الوقت المتوقع" (e.g. 97 min) and a total without a delivery fee. Hide the time and the due total there (show "—"), keep the "خارج منطقة التوصيل" message, and show one short line under the address: "العنوان خارج منطقة التوصيل. غيّر العنوان أو اختر الاستلام من الفرع." with the English. The confirm button stays disabled and the server keeps refusing, as now.
>
> 2. Minimum order for delivery: a new optional setting in the admin's delivery settings, "الحد الأدنى لطلب التوصيل | Minimum order for delivery" (JOD, empty or 0 = none, default none). It counts the items' total after offers and before the delivery fee and rewards (say in the plan if you think another base is better). Below it, the checkout shows "الحد الأدنى للتوصيل X د.أ، أضف Y د.أ" with the English, the confirm button is disabled, and PlaceOrder refuses on the server. Pickup and table orders are never affected. Add it to the app's delivery settings screen and to the API settings, with validation (0–100).
>
> 3. Gaps between bands: when the admin saves bands with a gap (e.g. 0–3 then 5–7), save them but show a clear warning naming the gap: "تنبيه: العناوين بين 3 و5 كم لن يتوفر لها توصيل." Also a first band that does not start at 0. Same warning in the app if it edits bands.
>
> 4. The "free delivery" reward: check that while delivery is off, or the order is not a delivery, a free-delivery reward is never offered or applied, in the checkout, My points, the points exchange and the API. If something shows it, fix it; if not, add a test that proves it.
>
> Tests for each point: out-of-area summary, minimum order below/at/above (and not for pickup or table), a tampered request below the minimum refused by the server, gap and non-zero-start warnings, and the reward. Run npm run build, php artisan test, flutter analyze and flutter test. Check the checkout in the browser at 360 and 430 px in both languages, using test bands on the local database only, and leave delivery on with the test bands (0–3 km 1 JOD, 3–7 km 2 JOD) on the local database, keeping the shop's pin as it is. Add a line to docs/MIGRATION-LOG.md: "Before launch: replace the test delivery bands with the shop's real ones, or switch delivery off."
>
> Update docs/BRIEF.md, docs/API.md, the owner guide in docs/user-guide (and rebuild its PDFs) and docs/MIGRATION-LOG.md with a reusable prompt.
>
> Local commits only. Do not push anything to GitHub, merge or deploy unless I clearly ask in this chat, and never send anything to theline.baianati.com. At the end, tell me in simple Arabic what changed and where the owner sets the minimum.
>
> → Plan shown in Arabic; Baianati: «موافق، ابدأ». The base for the minimum was kept as asked (items after offers, before the fee and rewards).

### What was produced
- **Out of the area** (`Checkout::totals`, `checkout.blade.php`): `totals` gains `out_of_area`; while the order is blocked the time and the due total are «—»; `checkout.out_range_help` under the address row. The button and the server refusal are unchanged.
- **Minimum order** (`config shop.delivery.min_order`, `ShopSettings::EDITABLE`, `DeliverySettings`, `SettingsController`, the app's `deliveryFields`): `DeliveryPricing::minimumOrder()` and `shortOfMinimum()`; the checkout shows `checkout.min_order` above the confirm button and turns it off; `Checkout::placeOrder` and `PlaceOrder::handle` both refuse (`minimum`). Empty or 0 is saved as null.
- **Gaps** (`DeliveryPricing::gaps` / `gapWarnings`): a new `SettingsPage::warnings()` hook; the web page sends a persistent warning notice after the save, the API answers `warnings`, the app shows a live box under the band editor (`bandGaps`, same rule in Dart).
- **Free delivery**: two things showed it and were fixed. (1) `Points::nextReward` (the bar on «نقاطي» and the order page's points block) could name a free-delivery reward while delivery was off: the `LoyaltyReward::offered` scope now leaves it out, which covers the checkout, «نقاطي» and the bar in one place. (2) With delivery on, the checkout listed it greyed out on pickup and table orders: `Rewards::options` now lists it on a delivery order only. Applying it was already refused by `Rewards::whyNot`; «تبديل النقاط» never touched a fee. All of it is now tested.
- **Tests**: `DeliveryFixesTest` (17), 5 more in `SettingsAdminTest`, 2 more in `AdminSectionsApiTest`; app `delivery_bands_test.dart` (6). Site 496 passed, app analyze clean and all tests passed, `npm run build` clean.
- **Browser** (local site, a fresh session on `localhost:8000`, 360 and 430 px, Arabic and English): out-of-area address (pin 41 km away, measured by the server) and an order below a temporary 5 JOD minimum; no sideways scroll. The temporary minimum was removed afterwards.
- **Docs**: BRIEF 8.19 and "Before launch" item 9, API.md (the `delivery` group and `warnings`), owner guides §9 in both languages, the PDFs and the site and app copies rebuilt.
- **App**: phone APK (`theline-dashboard-lan-debug.apk`, API 192.168.1.176:8001) and the emulator build installed. Checked on the emulator: «التوصيل والاستلام» shows the two test bands, the new «الحد الأدنى لطلب التوصيل» box with its example, and the warning box when the first band is removed (left without saving).
- **Not checked by eye**: the web admin's warning notice (covered by tests only).

### Problems and fixes
- The browser pane's session on `127.0.0.1:8000` was a table session (no delivery choice): the check used `localhost:8000`, which has its own cookies, instead of clearing the first one.
- Filament's `assertNotified('title')` looks at the last notice only: the test asserts the warning, not «تم الحفظ» before it.
- With delivery on, the checkout opens on «توصيل سريع», so pickup tests must pick pickup first.

### For the next shop's migration
- Build these into protocol Step 8 from the start: «—» for the time and total of an order that cannot be placed, the minimum order setting, the gap warning, and free delivery left out of every "offered" list while delivery is off.
- Put "what is offered" in one query scope, so a new place that lists rewards cannot forget a rule.
- Keep a second local host name for browser checks that need a clean session.

### Reusable prompt (template)
> Small delivery fixes for {SHOP_NAME}. Make a local branch from the default branch, show a short plan and wait for my OK. (1) When the saved address is outside the delivery bands, the checkout summary shows «—» for the time and the due total, keeps the out-of-area message, and shows under the address: "العنوان خارج منطقة التوصيل. غيّر العنوان أو اختر الاستلام من الفرع." with the English; the confirm button stays off and the server keeps refusing. (2) Add an optional "minimum order for delivery" setting ({DELIVERY_MIN_ORDER}; {CURRENCY}, 0–100, empty or 0 = none) to the web admin, the app and the settings API: it counts the items after offers, before the delivery fee and rewards; below it the checkout says "الحد الأدنى للتوصيل X، أضف Y", the button is off and PlaceOrder refuses; pickup and table orders are never affected. (3) Bands with a gap, or a first band that does not start at 0, are saved with a warning that names the gap, in the web admin, the API and the app. (4) Prove with tests, and fix if needed, that a free-delivery reward is never offered or applied while delivery is off or the order is not a delivery (checkout, My points, points exchange, API). Add tests for each point, including a tampered request below the minimum; run the site's and the app's builds and tests; check the checkout at 360 and 430 px in {LANGUAGES} with test bands ({TEST_BANDS}) on the local database only and note in the log to replace them before launch. Update the brief, the API document, the owner guide and its PDFs, and the log. Local commits only.

## User guides — restyled to Baianati's brochure template

Branch `guide-template` from `delivery-fixes` (d470339), because the owner guide's delivery section was written there and that branch is not merged into master yet. Not a protocol step. Local commits only; nothing pushed, merged or deployed. The plan and a sample page (owner guide, Arabic) were shown and approved before the six were built.

### Prompt (in full)
> Restyle The Line's user guides (6 PDFs) to match Baianati's brochure
> template exactly.
>
> The project: ~/Desktop/TheLine-website, on this Mac. The template is
> ~/Desktop/baianati-guide-template.pdf (6 pages, A4). Read CLAUDE.md, look at
> every page of the template as images, and read docs/user-guide/ and
> docs/tools/make-user-guides.py. Check git: if there is unfinished work, stop
> and tell me. Make a local branch, guide-template, from master. Show me a
> short plan in simple Arabic and one sample page (owner guide, Arabic) as an
> image, and wait for my OK before building all six.
>
> Do not copy the template file into the repo; only read it.
>
> Match the template's design:
> - A4 portrait, white page, generous margins, right to left for Arabic.
> - Purple quarter-circle shapes in the top-right and bottom-left corners
>   (#8B77B4).
> - Header: Baianati's logo top-left (site/public/images/baianati.png), and a
>   small purple line top-right: "بياناتي | دليل ذا لاين" / "Baianati | The
>   Line guide".
> - Each section starts on a new page as in the template: a small purple
>   eyebrow line, a large dark title, a grey lead paragraph of one or two
>   lines.
> - Screenshots in rounded frames (about 16 px radius). Where a screen is
>   shown, frame it like the template's mock window: a light grey top bar
>   with three dots and a short centred caption.
> - Text blocks in two columns with purple headings (#5F4882) and dark body
>   text, as on pages 1, 2, 5 and 6.
> - Numbered steps as a row of rounded light boxes (#F6F3F9) joined by small
>   arrows, as on pages 1 and 6, when a section has 3 or 4 short steps; longer
>   steps stay a numbered list.
> - One dark purple banner (#5F4882, white text, rounded) per section for the
>   key point, as in the template.
> - Tables like page 4: light header row, thin lines, no heavy borders.
> - Footer on every page: a thin line, "baianati.com | info@baianati.com" on
>   the left, the section name and the page number "01 / 12" on the right.
> - Cover page: like page 1 of the template, with The Line's logo
>   (app/assets/images/logo.png) beside the title, the guide's name, and a
>   real screenshot as the large image.
> - Fonts: the template uses Janna LT. Use it only if it is installed on
>   this Mac and its licence allows embedding; otherwise tell me in the plan
>   and propose a close free Arabic font (embedded in the PDF). Arabic letters
>   must join correctly everywhere.
>
> Content
> - Keep every step, screenshot and fact of the present guides; change the
>   layout, not the meaning. Fix anything that is no longer true (refund
>   policy, delivery fixes, minimum order, «دليل الاستخدام» opening the PDF).
> - English versions use the same design left to right.
> - Rebuild all six PDFs in docs/user-guide/pdf/, and the copies the site and
>   the app use (the APK's guide PDFs), with the same file names.
>
> Check
> - Open every page of all six PDFs as images: nothing cut, overlapping or
>   stretched, the Arabic joined, page numbers right, the corners and footer on
>   every page.
> - Compare the sample page with the template side by side and list what
>   still differs.
> - Run the guide tests, php artisan test, flutter analyze and flutter test,
>   and check «دليل الاستخدام» still opens the new PDF on the emulator.
> - Add an entry to docs/MIGRATION-LOG.md with a reusable prompt.
>
> Local commits only. Do not push anything to GitHub, merge or deploy unless I
> clearly ask in this chat, and never send anything to theline.baianati.com.
> At the end, tell me where the PDFs are.

### What was produced
- **`docs/tools/make-user-guides.py`, rewritten for the template's design.** A4, white, margins 31 / 15 / 22 mm. The two quarter circles (#8B77B4) and the footer's thin line are one SVG drawn as the page's background; Baianati's logo is a second page background (top-left); the purple line "بياناتي | دليل ذا لاين" / "Baianati | The Line guide", the contact line, the section's name (`string-set`) and "01 / 34" are page margin boxes, so they are on every page.
- **The Markdown stays plain** (the site's `/guide` page renders the same files with HTML stripped), and the script reads its conventions: every `## ` section starts a page with an eyebrow ("guide's name | Section N of M"), the large title and, as the grey lead, the section's first paragraph; a `**Heading:**` paragraph becomes a purple heading, and two short blocks next to each other share a row of two columns; a list of four or more short points runs in two columns; a numbered list of 3 or 4 short steps becomes the row of light boxes (#F6F3F9) joined by arrows, longer lists stay numbered lists; a `> ` quote is the section's key point and becomes the dark purple banner (#5F4882) at the section's end, and the build stops if a section has none; admin and live-screen shots sit in a mock window (grey bar, three dots, the caption), phone shots in a rounded frame beside their steps; tables have a light header row and thin lines.
- **Cover:** the shop's name, the guide's title with The Line's logo beside it, the subtitle as the lead, a real screenshot as the large image (owner: the dashboard; staff: the live orders screen; customer: the menu), the guide's introduction, and a banner with the version line. The last page ends with "Powered by" and Baianati's logo.
- **Content** (all six Markdown files): a lead paragraph where a section had none and one key point per section (45 sections in each language), all taken from facts already in that section. Fixed what was no longer true: the delivery settings are under «المحل» ← «التوصيل والاستلام» (Shop → Delivery and pickup), not "Settings → Delivery"; «دليل الاستخدام» opens the reader's own guide as a PDF in the phone's PDF reader (it no longer "has your guide and the team's guide"). The refund policy, the delivery fixes and the minimum order were already right and were kept.
- **Six PDFs** in `docs/user-guide/pdf/` with the same file names (owner 34 pages, staff 19, customer 14, in each language), the copies in `site/resources/guide` (Markdown and images) and `app/assets/guide` (the four team PDFs). `site/resources/views/guide.blade.php` styles the key point (`blockquote`).
- **Checks:** every page of the six PDFs opened as images (corners, header, footer and page numbers on every page; Arabic joined; nothing cut or overlapping); `php artisan test` 496 passed; guide tests 12 passed; `flutter analyze` clean; `flutter test` 89 passed; new debug APKs on the phone and the emulator; on the emulator «دليل الاستخدام» opens the new owner guide in the PDF reader.
- **Still different from the template:** the font ({GUIDE_FONT} instead of Janna LT); the eyebrow is the guide's name and the section's number, not a marketing line; the windows hold the shop's real dark screens, not a drawn light mock-up; step boxes are a little taller where a step has two lines; the logo is drawn without the template's grey box behind it; pages with little content are left with white space, since every section starts a page.

### Problems and fixes
- WeasyPrint places a page background from the page's content box, not the sheet: the corners and the logo were shifted by the margins. Fix: negative offsets equal to the margins.
- A line under the footer drawn with margin-box borders had gaps between the three boxes. Fix: the line is part of the background SVG.
- Tall screenshots (the live orders screen) in a full-width window were taller than a page: the window's bar stayed on one page and the picture went to the next. Fix: the script reads each picture's size from its header and narrows the window so the picture is at most 135 mm high.
- The guides indent a list inside a list by 2 or 3 spaces, which the site's CommonMark reads but Python-Markdown does not (it wants 4): the inner points were printed inline. Fix: the script widens the indent before rendering.
- The bell «🛎» printed as a box with a question mark (no font draws it without the emoji selector). Fix: the script adds the selector.
- A banner could fall alone on a new page. Fix: `break-before: avoid` on the banner.
- English text after a heading started with a small letter ("**Someone left the team:** delete their account"). Fix: the script capitalises it.
- On the emulator the PDF reader first showed the old guide: it was still open on the same file name. After closing the reader the new PDF opened. A reader that is left open can show the old copy until it is closed.

### For the next shop's migration
- Write the guides for this design from the start: every section opens with one plain sentence (the lead) and has one `> ` line (the key point); steps that are a row of boxes are 3 or 4 lines of at most about 75 letters, each starting with a verb.
- Keep the Markdown plain: the same files feed the site's page and the PDFs. All design lives in the script.
- Check the font first: a commercial font that is not installed and licensed for embedding is not used; say so in the plan and embed a free one.
- Look at every page as an image after each build; small pictures of 8 pages a sheet are enough to see broken pages, then zoom into the doubtful ones.
- Never copy the template into the repo; keep the side-by-side comparison outside it too.

### Reusable prompt (template)
> Restyle {SHOP_NAME}'s user guides (owner, staff, customer; {LANGUAGES}) to match {GUIDE_TEMPLATE} exactly; read the template as images and never copy it into the repo. Make a local branch, show a short plan and one sample page (owner guide, Arabic) as an image, and wait for my OK. Design: A4, white, the two purple quarter circles (#8B77B4), Baianati's logo top-left and "بياناتي | دليل {SHOP_NAME_AR}" (the short name) top-right, every section on a new page with an eyebrow, a large title and a grey lead, screens in a mock window (grey bar, three dots, caption), phone shots in rounded frames, two columns with purple headings (#5F4882), a row of light boxes (#F6F3F9) with arrows for 3 or 4 short steps, one dark purple banner per section for the key point, tables with a light header and thin lines, a footer with a thin line, "baianati.com | info@baianati.com", the section's name and "01 / 12", and a cover with the shop's logo beside the title and a real screenshot. Font: the template's only if it is installed and licensed for embedding, otherwise {GUIDE_FONT}, embedded. Keep every step, screenshot and fact; add a lead and one key point per section from facts already there; fix what is no longer true. Keep the Markdown plain (the site renders it) and put the design in docs/tools/make-user-guides.py. Rebuild the PDFs with the same file names and the site's and the app's copies. Check every page as an image, compare a page with the template side by side and list what differs, run the site's and the app's tests, rebuild the app and check «دليل الاستخدام» opens the new PDF on the emulator. Local commits only.

## Ratings and customers' messages — publishing, the inbox sound, counts, list order and replies

Branch `ratings-messages` from `guide-template` (55f0ebe), on Baianati's yes: master does not have `delivery-fixes` and `guide-template` yet, and the owner guide had to be edited on top of the new design. Not a protocol step: additions to protocol Step 8 (a new alert type) and Step 10 (ratings, BRIEF 8.20). Local commits only; nothing pushed, merged or deployed. The plan was shown in Arabic and approved before any change.

### Prompt (in full)
> Ratings and customers' messages in The Line's staff app and web admin: publish approved ratings, sounds, unread counts, order of lists, replies.
>
> The project: `~/Desktop/TheLine-website`, on this Mac. Read `CLAUDE.md` first. Check git: if there is unfinished work, stop and tell me. Make a local branch, `ratings-messages`, from master (see the background about two unmerged branches first, and raise it in the plan). Show me a short plan in simple Arabic and wait for my OK.
>
> 1. Approved ratings do not show on the website. Today a rating is pending, approved or hidden (`OrderRating`, `RatingStatus`), and «نبذة عنا» (about page) should show approved ones with the first name only. Find why an approved rating does not appear (status saved from the app or the admin, the query, a limit, caching, a minimum number of stars, the content switch) and fix it. After the owner approves a rating it shows on the site at once, newest first. Hiding it removes it at once. Test the whole way: rate as a customer, approve from the app and from the web admin, see it on the about page, hide it, gone.
>
> 2. A short sound for new messages and new ratings. When a customer sends a contact message or rates an order, the owner's phone gets a push with a short, soft sound of its own (not the order alarm, not the waiter chime), on its own Android channel (e.g. `theline_inbox`), data-only like the other pushes. Make the sound with a small script in `docs/tools` like the waiter chime (about 1 second). Owners only; never for staff.
>
> 3. Unread counts as numbers on every section in the app's side menu, and on the web admin's navigation where Filament allows a badge:
>    - live orders: new orders waiting; waiter calls: open calls;
>    - customers' messages: unread; ratings: waiting for a decision;
>    - any other section that has "new" items. A section with nothing new shows no badge. Counts update with the app's present refresh (and on each push), never with a new polling loop faster than today's. One API call returns all counts (e.g. `GET /api/v1/counts`), respecting roles: staff see only their own sections' counts.
>
> 4. Order of the lists (app and web admin):
>    - Ratings: first «بانتظار الرد» (pending), newest first, then all the others newest first.
>    - Customers' messages: first unread, newest first; then the rest ("الكل") newest first; then «تم الرد» (replied) last. Add a replied state to messages (`replied_at` and how: whatsapp or email), set when the owner replies from the app or the admin, and opening a message marks it read.
>
> 5. Replying to a message: on the message screen, two buttons, «رد واتساب» and «رد إيميل», shown only when the message has a phone or an email. WhatsApp opens wa.me with the customer's number (normalized like `App\Shop\WhatsApp`) and a short greeting with their first name; email opens the phone's mail app (mailto:) with the subject "رد من ذا لاين | Reply from The Line". The app never sends anything by itself: the owner writes and sends in WhatsApp or the mail app. After tapping, ask "هل تم الرد؟" and mark replied only on yes.
>
> 6. Side menu order: move «رسائل العملاء» to sit directly under «التقييمات» (`AdminSection` in `app/lib/widgets/app_drawer.dart`), and the same order in the web admin's navigation.
>
> Tests for each point (rating visible after approval and gone after hiding, the counts per role, the list orders, replied state, the reply links, the push channel for owners only). Run `npm run build`, `php artisan test`, `flutter analyze` and `flutter test`. Check on the emulator: a new message and a new rating each make the short sound with the app closed, the badges appear and clear, and the reply buttons open WhatsApp and mail. Use test data only; never message a real customer.
>
> Update `docs/API.md`, `docs/BRIEF.md`, the owner guide in `docs/user-guide` (and rebuild its PDFs) and `docs/MIGRATION-LOG.md` with a reusable prompt.
>
> Local commits only. Do not push anything to GitHub, merge or deploy unless I clearly ask in this chat, and never send anything to theline.baianati.com. At the end, tell me in simple Arabic what changed and how to test it on my phone.

### What was produced
- **Why an approved rating did not show (point 1).** Everything named in the prompt was checked on the local site and was right: the status is saved from the app (`PUT /ratings/{id}/status`) and from the web admin, «نبذة عنا» has no cache and no minimum of stars, and the switch «إظهار آراء العملاء المعتمدة» was on. The local database simply had no approved rating (3 pending, 1 hidden), and a rating approved through the API showed on the page at once. The one real fault was the query: the page took the {RATINGS_ON_ABOUT} newest ratings by their own date, so an older rating approved today never appeared once {RATINGS_ON_ABOUT} newer ones were approved. Now `OrderRating::forSite()` lists the ones approved last (`status_at`), the last approved first.
- **Inbox push (point 2).** `StaffPush::newMessage` / `newRating` (types `new_message`, `new_rating`), data-only, to owners' devices only, sent after the customer's response from `ContactForm::send` (never for a message dropped as spam) and `OrderTracker::rate`. Channel {INBOX_CHANNEL} with {INBOX_SOUND} (`docs/tools/make-inbox-sound.py`), importance high, notification audio usage. In the app: the channel, `channelFor`, `groupFor`, `payloadFor` (a tap opens the section), and `Alarm.playInbox()` when the app is open. No branch in `site/resources/js/ops.js`: the live screen is the team's shared screen and this alert is the owner's only (BRIEF 8.20).
- **Counts (point 3).** `GET /api/v1/counts` (`CountsController`): `live`, `calls` for every team account; `messages`, `ratings` for the owner only. The app reads it inside `refreshLive` (so with the present refresh and on each push) and after reading a message or deciding a rating; `AppState.badgeFor(section)` feeds the drawer. The web admin already had badges on orders, messages and ratings.
- **List order (point 4).** `OrderRating::inboxOrder()` (pending first) and `ContactMessage::inboxOrder()` (unread, read, replied), used by the API and as Filament's default sort. Migration `add_reply_to_contact_messages_table` (`replied_at`, `replied_via`).
- **Replies (point 5).** `ContactMessage::whatsappUrl()` / `mailtoUrl()` build the links on the server ({REPLY_GREETING}, {REPLY_SUBJECT}); `POST /contact-messages/{id}/replied`. App: «رد واتساب», «رد إيميل», then «هل تم الرد؟». Web admin: the two links and a «تم الرد» action that asks how; its view action now marks the message read.
- **Menu order (point 6).** `AdminSection.messages` directly after `ratings`; Filament sort 2 (ratings) and 3 (messages).
- **Tests.** Site: `RatingsAndMessagesTest` (10) and one more in `StaffPushTest`; 507 passed. App: `ratings_messages_test.dart` (8) and `alerts_test.dart`; 97 passed, `flutter analyze` clean, `npm run build` clean.
- **Emulator.** With the app closed and the screen off, a message sent from the local contact page and a rating push arrived as two notifications on {INBOX_CHANNEL}, and the system log shows the sound played for each (8 seconds apart). The drawer showed 2 on «التقييمات» and 1 on «رسائل العملاء»; opening the message cleared its badge at once. «رد واتساب» opened wa.me (in Chrome: the emulator has no WhatsApp) and «رد إيميل» opened Gmail's compose; «ليس بعد» left the message as it was and «نعم، تم الرد» moved it to «تم الرد» (via email). New debug APKs are on the emulator and the phone.
- **Docs.** `docs/API.md` (counts, pushes, contact messages, ratings), BRIEF 8.20, the owner guide's sections 11 and 13 in both languages and the six PDFs rebuilt (owner 35 pages; the changed pages checked as images).
- **Left in the local database:** one test message («تجربة اختبار», replied) and rating #4 approved (it shows on the local «نبذة عنا»).

### Problems and fixes
- A first check script run through `php artisan tinker <file>` never ended (tinker stayed open with a transaction). Fix: `tinker --execute` with stdin closed. Tests cover the same ground now.
- `dart format` without the project's width reformatted 67 files. Fix: the untouched files were restored from git and the four touched ones re-edited by hand. Do not run `dart format` on the whole app.
- In a test, `Livewire::test()` of a Filament page gave no component after `Sanctum::actingAs`. Fix: check the web admin first, then the API.
- Filament's `ViewAction::after()` never runs (a view has no submit), so opening a message in the web admin had never marked it read. Fix: `mountUsing`.
- The user guide's PDFs are inside the APK: after the guide was rebuilt the APKs were built and installed again.

### For the next shop's migration
- A public list with a limit is ordered by the date of the owner's decision, not by the item's own date; test "an old one approved today shows first".
- Build the reply links on the server and let the app only open them; the app asks before it marks anything as replied.
- One counts endpoint keyed by the app's section names; owner-only keys are left out for staff, not sent as 0.
- An owner-only alert gets its own channel and sound and has no branch on the team's shared web screen.
- Check "app closed, screen off, two alerts in a row" in the system log (`RingtonePlayer: play uri=`), since the emulator cannot be heard.

### Reusable prompt (template)
> Ratings and customers' messages for {SHOP_NAME}'s staff app and web admin. Make a local branch, show a short plan and wait for my OK. (1) «نبذة عنا» shows the {RATINGS_ON_ABOUT} ratings the owner approved last, the last approved first, read on every request: an approval shows at once (also for an old rating) and a hidden one is gone at once; first name only. (2) A customer's new contact message (not spam) and a new rating send a data-only push to the owners' devices only, on the Android channel {INBOX_CHANNEL} with {INBOX_SOUND} made by a script in docs/tools (about 1 second, softer than the order alarm and the waiter chime); with the app open the sound plays once; a tap opens the section; no sound on the team's live web screen. (3) One call, GET /api/v1/counts, keyed by the app's section names: new orders and open waiter calls for every team account, unread messages and pending ratings for the owner only; badges in the app's side menu and Filament's navigation, none when 0; refreshed with the app's present refresh, on each push and after the owner acts, never on a new loop. (4) Ratings list: pending first, then the others; messages list: unread, then read, then replied; newest first in each; in the API and as the web admin's default order. Messages get replied_at and replied_via (whatsapp, email); opening a message marks it read. (5) «رد واتساب» (wa.me, the number as App\Shop\WhatsApp writes it, {REPLY_GREETING}) and «رد إيميل» (mailto: with the subject {REPLY_SUBJECT}), each only when the message has a phone or an email, links built on the server; the app and the site send nothing; then «هل تم الرد؟» and replied only on yes. (6) «رسائل العملاء» directly under «التقييمات» in the app and the web admin. Tests for each point; npm run build, php artisan test, flutter analyze, flutter test; on the emulator with the app closed and the screen off, two alerts in a row each play the sound (check the system log), the badges appear and clear, the reply buttons open WhatsApp and mail; test data only. Never run dart format on the whole app. Update docs/API.md, docs/BRIEF.md, the owner guide and its PDFs, rebuild and reinstall the APKs after the guide, and add a log entry. Local commits only.

## Repository — three branches merged into master, and the GitHub repository made public

Not a protocol step. Asked by Baianati on 2026-12-30 in two messages: first the merge and the push, then the prompt below (the merge was already done when it arrived, so its checks were run again on master).

### Prompt (in full)
> Merge ratings-messages into master with --no-ff. It already contains
> delivery-fixes and guide-template, so this one merge brings all three.
>
> Before merging, check git: if there is unfinished work, stop and tell me.
> After merging, run npm run build, php artisan migrate (local database only),
> php artisan test, then in app/ flutter pub get, flutter analyze and flutter
> test. If anything fails, stop and tell me; do not push.
>
> When everything passes, push master to GitHub (this is my clear request to
> push). Then list the branches already merged into master and ask me before
> deleting any of them with git branch -d (never -D). Keep
> backup/motion-effects.
>
> Then prepare to make the GitHub repository lojainbataineh/theline-website
> public. Before changing anything on GitHub:
> 1. Scan the whole history of every branch, not only the present files, for
>    secrets: .env files, API keys (AIza..., FCM / Firebase service-account
>    JSON, private keys), passwords, tokens, keystores (*.jks, *.keystore,
>    key.properties), google-services.json, signing files, and anything in
>    .gitignore that was committed before it was ignored. Use gitleaks or
>    trufflehog if you can install them; otherwise a careful git log -p
>    search. Never print a secret's value; name the file, commit and type.
> 2. Scan for personal data: real customer names, phone numbers, emails or
>    addresses (source/, data/, docs/, tests, seeders, screenshots in
>    docs/user-guide/images), and personal paths or emails that should not
>    be public.
> 3. Check that the README says what the project is, and tell me there is no
>    LICENSE file (without one, the code is public to read but not free to
>    reuse); do not add a licence unless I choose one.
> 4. Show me the results in simple Arabic and wait for my clear OK.
>    If anything secret is in the history, do not make the repo public:
>    tell me which keys must be changed (rotated) first and how to clean the
>    history, and wait.
> 5. Only after my OK: gh repo edit lojainbataineh/theline-website
>    --visibility public --accept-visibility-change-consequences, then
>    confirm with gh repo view that it is public.
>
> Never send anything to theline.baianati.com. At the end, tell me in simple
> Arabic what was merged, the test results, that master on GitHub matches the
> Mac, and the repository's visibility.

### What was produced
- **Merge.** `ratings-messages` into master with `--no-ff` (merge commit 1689235); it carried `delivery-fixes` and `guide-template`. No conflicts; origin/master had nothing new.
- **Checks on master.** `npm run build` clean; `php artisan migrate` on the local database: nothing to migrate; `php artisan test` 507 passed; `flutter pub get`; `flutter analyze` clean; `flutter test` 97 passed. Then master was pushed, and the local and the remote commit are the same.
- **Branches merged into master** (listed, none deleted: Baianati has not answered): admin-sections, allergy-info, delivery-fixes, guide-in-app, guide-pdf, guide-template, legal-pages, loyalty, loyalty-redeem, ops-phone-width, order-tracking, ratings-messages, refund-policy, step10-rest, user-guides, website-qr. `backup/motion-effects` is not merged and stays, with the old stash.
- **Secrets scan, whole history of every ref.** Installed `gitleaks` 8.30.1 with Homebrew: `gitleaks git --log-opts="--all" --redact=100`, 0 findings in the 63 commits it reads. Added a search of our own over all 75 commits and the stash (`git log --all --reflog -p` and `--name-only`): no `.env`, `google-services.json`, service-account JSON, keystore, `key.properties`, APK or private key was ever committed, and no Google key, token or password value is in any patch. `site/.env.example` has every secret value empty. The password hits are test values and translations. The saved platform pages in `source/platform-pages` carry "REMOVED" in place of their tokens.
- **Personal data scan.** No real customer's name, phone or address: `source/admin-audit.md` has none by its own rule, `source/products.xlsx` holds products only, the tests and factories use test numbers, and the guide screenshots that show orders and accounts were looked at as images (test customer and `.test` accounts only). Present and already public: the shop's own phone and email. Told to Baianati before the change: every commit carries a personal email address as author, and the log names local network addresses and a home folder path.
- **README and licence.** No README at the repository's root and no LICENSE file; Baianati was told what that means and chose to go public as it is. No licence was added.
- **Visibility.** After Baianati's clear yes: `gh repo edit {GITHUB_REPO} --visibility public --accept-visibility-change-consequences`; `gh repo view` answers `"visibility":"PUBLIC"`. On GitHub: master and three older branches (admin-sections, legal-pages, loyalty).

### Problems and fixes
- `gitleaks` reported 63 commits scanned of 75 (it skips merge commits and the stash's helper commits). Fix: a second search of our own over every commit, by file name and by pattern, with values masked.
- A value could have been printed by a careless search. Fix: every search printed the file, the commit and the kind of value only (its length or "placeholder"), never the value.

### For the next shop's migration
- Scan the whole history before a repository changes visibility, with a tool and with a search of your own; report file, commit and type, never the value.
- Set the commit email to a company address (or GitHub's no-reply address) before the first commit: changing it later means rewriting the whole history.
- Write a root README and decide the licence before the repository is public.
- Keep network addresses, device names and home folder paths out of the log from the start.

### Reusable prompt (template)
> Merge {BRANCH} into master with --no-ff. Before merging, check git and stop if there is unfinished work. After merging run npm run build, php artisan migrate (local database only), php artisan test, then in app/ flutter pub get, flutter analyze and flutter test; if anything fails, stop and do not push. When everything passes, push master (this is my clear request to push), list the branches merged into master and ask before deleting any with git branch -d (never -D). Then prepare to make {GITHUB_REPO} public, changing nothing on GitHub first: (1) scan the whole history of every ref for secrets with gitleaks (install it) and with a search of your own over every commit and the stash, by file name and by pattern, never printing a value; (2) scan for personal data in source/, data/, docs/, tests, seeders and the guide's screenshots (look at them as images), and for personal emails and paths, the commit author's email included; (3) check the README and the LICENSE and say what is missing, adding no licence unless I choose one; (4) show me the results in simple Arabic and wait for my clear OK; if a secret is in the history, do not go public: say which keys to rotate and how to clean the history; (5) only after my OK, gh repo edit {GITHUB_REPO} --visibility public --accept-visibility-change-consequences and confirm with gh repo view. Never send anything to {OLD_URL}.

## User guides — the owner's guide brought up to date with ratings and customers' messages

Not a protocol step. Asked by Baianati on 2026-12-30, after the repository went public.

### Prompt (in full)
> تاكدت اذا ال user guide معدل بعد كل التعديلات

(Did you check that the user guide is updated after all the changes?) The check found the text right and the pictures old, with three small gaps. Then:

> كمّل النواقص

(Finish what is missing.)

### What was produced
- **The check.** The owner's guide already described the ratings and the customers' messages; the copies in `site/resources/guide` and `app/assets/guide` matched `docs/user-guide`; the PDFs were newer than the text. The staff guide and the customer guide needed nothing: staff get neither the new sound nor the two sections, and the customer guide already says a rating may be published under the first name.
- **Pictures.** `admin-ratings-{ar,en}.jpg` taken again from the local admin (the new order, and the numbers next to «التقييمات» and «رسائل العملاء» in the side menu). New, from the emulator, in both languages: `app-drawer-counts` (the numbers in the app's side menu), `app-message-reply` (an open message with «رد واتساب» and «رد إيميل»), `app-message-replied` (the question «هل تم الرد؟»). Test data only: one more test message sent through the local contact form.
- **Text, Arabic and English.** Section 2: what the numbers in the side menu mean, and who sees which. Section 11 and the customers' messages part of section 13: a tap on the notification opens that section. Section 16: the short sound follows the phone's notification volume, not the alarm volume.
- **Build.** Six PDFs rebuilt (the owner's guide is now 37 pages); pages 5, 28 and 29 looked at as images in both languages. The guide tests pass (12).
- **App.** No code change; the guide is inside the APK, so the phone APK (`theline-dashboard-lan-debug.apk`) and the emulator build were rebuilt and installed on both.

### Problems and fixes
- Filament's side menu, opened in a narrow window, leaves a dark layer over the page, and the screenshot comes out dimmed. Fix: hide `.fi-sidebar-close-overlay` with a style before the screenshot, and wait a second after the page loads.
- A phone picture in the guide sits beside the text before it. A list followed by two pictures would have put both beside one block. Fix: the list is cut in two, each part followed by its own picture.
- Opening a message to photograph it marks it read, so the list could not be photographed after it. Fix: photograph the list first, or set `read_at` back to null on the local test row.

### For the next shop's migration
- A feature is not finished until the guide's pictures are taken again: check the guide's images in the same step as the text, and list in the log which pictures a feature touches.
- When a new alert uses a different Android usage (notification, not alarm), say in the guide's troubleshooting section which volume it follows.
- Keep one test message unread and one replied in the local database: the guide's pictures need both states.

### Reusable prompt (template)
> Check that {SHOP_NAME}'s user guides ({LANGUAGES}) match the app and the admin as they are now, after {FEATURE}: the text of every section it touches, every picture that shows a changed screen, the copies in site/resources/guide and app/assets/guide, and the PDFs' dates. Tell me in simple Arabic what is up to date and what is missing, and wait. On my yes: take the pictures again from the local site and the emulator with test data only (both languages), fix the text, rebuild the PDFs with docs/tools/make-user-guides.py, look at the changed pages as images, run the guide tests, rebuild and install the app on the emulator and the phone (the guide is inside the APK), and add the log entry. Local commit only.

## Ordering without a WhatsApp code
- Date: 2027-01-02. Deployed to the test address `theline-new.baianati.com`.

### What was asked
Baianati: remove the WhatsApp code from the site now, deploy the change and put it on git.

### What was produced
- **Sign-in**: name and phone only, in production too. The code field, its button and the development note are gone; the sheet is titled «لمين الطلب؟».
- **Privacy**: a phone proves nothing without a code, so `App\Shop\CustomerSession` ties a profile to the device: a random value in the `tl_device` cookie (one year), its SHA-256 in `customers.device_hash`. `customers.phone` is no longer unique.
- **Limits** (config `shop.limits`): new profiles and orders per device, address and phone.
- **Texts**: the privacy policy names the device cookie; the points terms no longer mention a code.
- **Tests**: `SignInWithoutCodeTest`; the loyalty tests open the customer by session, because a phone no longer does.

### What to know
- Clearing the browser's data or changing the phone starts a new profile: earlier orders and points do not show there. Decide this before loyalty points are switched on.
- The same person on two devices is two customers in the admin's list and reports.
- The user guides (Markdown and PDF) were not changed.
