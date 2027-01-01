# ذا لاين كوفي هاوس (The Line Coffee House) — Brief (Step 3: discovery)

Prepared by Baianati, 21 Dec 2026. `source/admin-audit.md` is the source of truth and wins on any conflict.

Sources read:
- `source/admin-audit.md`: the admin settings audit, with every settings value and the real orders (69).
- `source/products.xlsx`: the admin product export (89 rows, one sheet), read with Python's standard library.
- `baianati-reference/platform-features.md` and `platform-ux.md`: what Baianati Platform does and how its ordering screens behave.
- Live storefront, Arabic and English, read with curl (GET only; the pages are server-rendered and need no sign-in): `/home`, `/menu`, `/about`, `/contact`, `/checkout`, `/terms`, `/privacy`, plus `/categories`, `/manage-branches` and the product page of #1 Latte. All 14 main pages are saved in `source/platform-pages/` (`<page>.<ar|en>.html`), with session tokens and the platform's Maps key replaced by `REDACTED`. Nothing was added to a cart, no code was requested and no form was sent.
- Instagram `@thelinecoffeehouse`, opened in a visible browser window without signing in. The profile, bio, highlight names and the latest 12 post tiles are public. Captions need a sign-in, so they were not read. Nothing was liked, followed, commented or messaged.

The menu data is in `data/menu.json`. Downloaded media are listed in `assets/MANIFEST.json`.

---

## 1. Brand

### Name
- Arabic: **ذا لاين كوفي هاوس** (site title). Short: **ذا لاين** (navbar logo text and the logo itself).
- English: **The Line Coffee House** (site title). Short: **THE LINE** (navbar text). Home and about headings use capitals: "THE LINE COFFEE HOUSE".
- Instagram: "The Line Coffee House". Its avatar lockup reads "THE LINE · HOOKAH & COFFEE".
- Body copy uses "The Line" in Latin letters, even inside Arabic text ("نؤمن في The Line…").

### Logo
- **Website logo** `assets/brand/logo.png`: 8334 × 8334 PNG on an opaque white background (no transparency). It is the Arabic wordmark **«ذا لاين»** in a heavy rounded Arabic sans, with a thin diagonal line crossing it from top-left to bottom-right (the "line"). Monochrome. It is used as the navbar logo, the favicon and the apple-touch icon.
- **Instagram lockup** `assets/brand/instagram-profile.jpg` (150², reference only): "THE" in red, "LINE" in heavy black capitals, "HOOKAH & COFFEE" in small green capitals, and the diagonal drawn as a cracked red, green, black and white line. Cups in recent posts carry an English "THE LINE" lockup crossed by a diagonal line, with **«منورنا»** under it.
- We have no vector file and no transparent version. For the site and the app icon we will trace or mask the wordmark from the 8334 px PNG (Step 4).

### Colours
| Role | Value | Where it comes from |
|---|---|---|
| Logo ink | **#231F1E** (measured; darkest pixels #191514–#231F1E) | Website logo: a warm near-black |
| Paper | #FFFFFF | Logo background |
| Admin primary | **#F084AA** (pink) | Shop admin storefront colour, changed from the platform default (#F47B3F) by the shop |
| Admin secondary | **#295560** (dark teal) | Shop admin, changed from the default |
| Instagram red | ≈ #C41A2C (measured from the 150 px avatar, approximate) | "THE" in the Instagram lockup; the red heart on the cup lids |

Here the admin colours are not the platform default: the shop chose a pink and a dark teal. Pink also appears in the Instagram highlight covers (pink and blue watercolour line drawings). The logo is pure black on white.

### Look (Instagram and photos)
- Real photos of the café: a grey façade with a large white Arabic sign «ذا لاين», a glass front with a black grid, red leather diner booths on a black-and-white checkerboard floor, warm pendant lights and a pink "'80s" neon, plants on the walls, and a dessert display.
- Drinks are shown in kraft or beige paper cups and clear plastic cups, with the black "THE LINE" lockup, «منورنا», and a red heart on the lid. Warm, moody close-ups: latte art, an espresso pour, the grinder.
- Posts are short Jordanian-Arabic reels ("POV: ذا لاين فايبز", "لما المدير يحكيلنا جيبو زباين", "افكار حلوة رفضتها الادارة — REJECTED"). They are playful, young and self-mocking.
- Highlights: Menu, Story📸, Your visit, Drinks, Feedback, The line vibes, 🥐Croissant, World Cup vibes, Place, Tiktok. Covers are white with single-line drawings (faces, a rose) and pink and blue watercolour.
- A World Coffee Day post (1 Oct): "سبانش لاتيه بس ب 1 دينار". This was a one-day offer, recorded only as tone; it is not a price.

### Fonts
- Storefront: **Cairo** and **Tajawal** (Google Fonts, free), with **Loew Next Arabic Bold** loaded from the platform (`/fonts/LoewNextArabic-Bold.ttf`). Loew Next is commercial, so it was not downloaded.
- Logo lettering is artwork; no font file exists for it.

### Tone
Warm and welcoming on the site, and playful Jordanian Arabic on Instagram. Copy found:
- Home and about: "نؤمن في The Line أن القهوة ليست مجرد مشروب، بل تجربة متكاملة…" / "At The Line, we believe coffee is an experience…". The text speaks of Irbid's coffee culture, a place to meet friends, study or work, and friendly service.
- About features: سرعة في التحضير · تجربة كافيه مميزة · قائمة متنوعة وطلب سهل · جودة عالية وبن طازج (EN: Fast Preparation · Cozy Cafe Experience · Curated Menu · Premium Fresh Quality).
- Cup line: **«منورنا»**. Instagram bio: "coffee ☕️, croissants 🥐, hookah, and more."

### Contact facts
- Phone: **0798109090** · WhatsApp `https://wa.me/9620798109090` (footer and floating button).
- Email: **thelinecoffeehouse@gmail.com** (contact info). The terms and privacy pages say `info@thelinecoffeehouse.com`, but that domain has no DNS records (no MX, no A), so the address cannot receive mail (see section 6).
- Address: «شارع المدينة المنورة، إربد». The Arabic footer and contact page show the Google plus code "GVJC+723 مجمع عمان, Irbid, Jordan" instead. Instagram: "AL MADINA ALMONAWARA st, opposite to JO LION BURGER".
- Store pin (delivery start point): 32.538234, 35.865936 (Irbid).
- Opening hours: **9 am – 2 am** (Instagram bio; not on the site).
- Instagram `instagram.com/thelinecoffeehouse` (18.9K followers) · Facebook `facebook.com/profile.php?id=100085071737576` · Threads `@thelinecoffeehouse` · a linktr.ee `thelinecoffee`.

### Neighbour
The shop is opposite **JO LION Burger**, the finished Baianati migration in `baianati-reference/jolion`. JO LION's platform has its own sales units "ذا لاين-1…22", so guests at The Line's tables can also order JO LION food through JO LION's QR codes. This shop's own table QR codes (section 4) order from The Line's menu. These are two separate shops, each with its own tables, and nothing is shared.

---

## 2. Pages on the current storefront

| Page | URL | What is on it |
|---|---|---|
| Home | `/home` | Header (logo, nav, language toggle, account, wishlist, cart, call button) · **no slider** (0 banners) · "Product categories" grid (10 images) · about block "ذا لاين كوفي هاوس / THE LINE COFFEE HOUSE" with 4 feature bullets on a photo background · "Products" grid (filters panel, wishlist hearts; 15 products shown: Cheesecake Frappe and 14 Mojito-section drinks) · footer (contact, categories, quick links, message form, social) |
| Menu | `/menu` | Title, search, sticky category tabs with round images, 10 sections, item cards; tap → item sheet. Full catalogue embedded as JSON (`window.__menuProductCatalog`) |
| Categories | `/categories`, `/categories/{id}` | Category listing; hidden categories (10, 129) return 404 |
| Product | `/product/{slug}` | Image, name, description, price, prep time, options, note, quantity, add to cart |
| Branches | `/manage-branches` | In the nav; **empty** ("لا توجد فروع مطابقة لبحثك") |
| About | `/about` | Hero, "من نحن" with 3 paragraphs, 4 feature cards, 4 stats (1 branch, 100 customers, 300+ "meals daily", 4+ years), image (an Unsplash stock photo) |
| Contact | `/contact` | Headline "التواصل معنا", social links, email, phone, address, message form. The hero is the platform's default Unsplash photo |
| Checkout | `/checkout` | Cart → sign-in → confirm & pay (section 4) |
| Account | sign-in sheet, `/profile`, "طلباتي" | WhatsApp-code sign-in, profile, my orders, wishlist |
| Legal | `/terms`, `/privacy` | 7 numbered sections each, AR and EN, with contact at the end |
| Floating | every page | WhatsApp button, "قيّم طلبك" (rate your order) pop-up, "service package / pickup location" bar, toast "تم إضافة المنتج إلى السلة!" |

Language: Arabic RTL by default. The 🌐 / "English" link switches the session.

---

## 3. Menu structure

10 visible categories, in tab order. Counts are what `/menu` shows today (86 products on the menu).

| # | id | Category AR / EN (as on the site) | Items | Notes |
|---|---|---|---|---|
| 1 | 1 | قهوة كلاسيكية / Classic Coffee | 7 | Turkish coffee has a required sugar choice |
| 2 | 2 | قهوة متخصصة / Specilized Coffee | 4 | V60, French Press, Chemex, AeroPress (3.00 each) |
| 3 | 3 | فرابيه / Frappe | 6 | #87 Cheesecake is also in the hidden "offers" category |
| 4 | 4 | ميلك شيك / Milkshakes | 7 | 3.50 each |
| 5 | 5 | موهيتو / Mojito | 16 | Mojitos, mocktails, smoothies, lemonade and orange juice; every item has an optional "With Red Bull / With G +0.50" |
| 6 | 6 | مشروبات باردة / Cold drink | 5 | Red Bull has required type and flavour (+0.50 each). Code Red and Boom Boom are disabled |
| 7 | 7 | مشروبات ساخنة / Hot Drinks | 8 | Tea and green tea have free optional extras (lemon, jasmine, mango, peach) |
| 8 | 8 | الحلويات / Desserts | 6 | 3.00–4.00 |
| 9 | 9 | اراقيل / Hookah | 14 | 13 flavours (4.00; Nakhla two apples 4.50) + "New head" 2.00 |
| 10 | 11 | بار اللاتيه / Latte Bar | 13 | 12 of 13 have free optional Extras (hazelnut, caramel, vanilla) |

Hidden: **Croissant** (id 10, no products, the page returns 404) and **offers / العروض** (id 129, holds #87 only).

Prices: 0.50 (mineral water) to 4.50 JOD. Prep time: 5 min on every product. Currency: د.أ / JOD. No sale prices. No product has variants.

### Options (all that exist today; types as on the platform)
| Products | Group | Platform type | Required | Values |
|---|---|---|---|---|
| Latte Bar (12 items, not #4 Lotus Latte) | Extra's | checkbox | no | Hazelnut · Caramel · Vanilla (all +0) |
| #20 Turkish Coffee | ُSugar | select | yes | Sugar free · Medium · Extra sugar (+0) |
| Mojito section (16 items) | Extra's | select | no | With Red Bull +0.50 · With G +0.50 |
| #61 Red Bull | Type | select | yes | Original · Sugar Free · Coconut & Berry · Forest Fruits (+0) |
| #61 Red Bull, #88 Code Red, #89 Boom Boom | Flavor | multiselect | yes | 12 flavours, +0.50 each |
| #68 Green Tea, #70 Tea | Extra's | multiselect | no | Lemon · Jasmine · Mango · Peach (+0) |

Every item also has the free-text note "أي طلبات خاصة؟" (up to 250 characters) and a quantity stepper.

---

## 4. Ordering channels and flow today

### 4.1 Channels (from admin-audit.md and the order data)
| Channel | State | Real use |
|---|---|---|
| **Table QR at sales units** | ON. Each table is its own sales unit. The link `/?table=…&source=qr` starts a 30-minute table session. The order is saved as "Pickup at branch" + table "TABLE <n>" + sale unit "طاولة <n> (#<n>)" + note "[وحدة البيع: طاولة <n> (#<n>)]" | **The only channel in use: 67 of 69 orders.** Tables seen: 1–4, 6, 9–13, 15, 16, 18–22 (highest 22) |
| Pickup from the branch | ON, no fee | 2 orders, both cancelled, one a test. Not used by customers |
| Home delivery | Switch ON, but **no distance bands**, so the checkout blocks every delivery | 0 orders. Broken / not used |
| Car / street sales unit | Supported by the platform | 0 orders, no street units |

Sales units, tables and QR links are made at platform level by Baianati.

### 4.2 Delivery pricing
Start point: the store pin (32.538234, 35.865936). Bands: **none**. With no bands every distance is blocked, so home delivery cannot be completed today. The platform supports a flat fee per band or distance × price per km; neither is set.

### 4.3 Flow from item to order (table QR, the real path)
1. **Scan** the table QR → menu with the table context bar and **"call the waiter"** (ON and used: tables 9, 19 and 22 called).
2. **Browse** `/menu` → tap a card → item sheet: image, description, price, prep time (5 min), options, note, quantity → **add** → toast.
3. **Cart** (`/checkout`): lines, subtotal, and the **per-person fee block**: number of people, fee per person (**0.50 JOD**) and the fee total. For example, a 9.00 subtotal with 2 people comes to 10.00, and 4.00 with 1 person comes to 4.50. The QR pop-up texts (title and message, AR and EN) and the checkout explanation are empty, so the **platform default texts** show.
4. **Sign-in, every order, table orders included**: full name + phone → "إرسال الرمز" → code by **WhatsApp** → signed in. The account is created automatically (`phone.<number>@tenant-1.local`; 72 customers). The WhatsApp sender is set at platform level.
5. **Confirm & pay**: **cash only** ("Cash on delivery"; all 69 orders). Card OFF (no gateway), Visa on delivery OFF, CliQ OFF (no alias, no name). Then a success screen with the reference (e.g. `PS20261216-0432`).
6. **Team side**: live operations screen ("Process Management"): live list, "Accepting orders" switch, sound bell. Cards show the number, age, customer, table, payment, items with options, sales-unit note, total, and **Accept / Cancel / Details**. A **"Call Waiter requests" panel** has a "Resolve request" button. Order detail has status steps and **Print**.
7. **Statuses used**: Pending → Ready → Completed, or Cancelled (50 completed, 14 cancelled, 4 pending, 1 ready). Confirmed, Processing and On the way exist but are not used.
8. The QR welcome pop-up is OFF ("أهلاً بك / Welcome", button "متابعة / Continue").

### 4.4 Volume
69 orders since 21 Jun 2026; 511.50 JOD without the cancelled ones. Last 30 days: 11 orders, 105.50 JOD, average 9.59 JOD. 2 reviews, both 5 stars.

---

## 5. What exists but is not used

| Feature | State today |
|---|---|
| Home delivery | Switched ON, no bands, so it is blocked; 0 orders |
| Pickup from the branch | ON; 2 orders, both cancelled (one "Test flow") |
| Street (car) sales units | Supported; no units, no orders |
| Online card payment | OFF, no gateway |
| Visa on delivery / pickup | OFF |
| CliQ | OFF, alias and name empty |
| QR welcome pop-up | OFF |
| Statuses Confirmed / Processing / On the way | Never used; the team goes Pending → Ready → Completed |
| Branches page | In the nav, empty |
| Banners / home slider | 0 banners |
| Coupons | Field at checkout, no coupons |
| Product filters | 6 platform defaults, all inactive |
| Wishlist | Hearts everywhere; no sign of use |
| Hidden category "Croissant" | Exists, empty. Instagram talks about croissants, but none is on the menu |
| Email + password registration form | Left in the page code; sign-in is by WhatsApp code only |
| Contact form | 8 messages, all spam or marketing |
| Stock counts | Placeholders (10000, 100000, 1000), plus **Black Eye = 1** (see menu.json flag) |
| Cost and sale prices | Not set (so reports show a 100% margin) |

Used: table QR, per-person fee, call the waiter, WhatsApp sign-in, cash, the live operations screen, order reviews (2), and the sales, customers and products reports.

---

## 6. Template leftovers and copy problems (both languages)

| Where | AR | EN | Problem |
|---|---|---|---|
| Home feature bullets | منتجات عالية الجودة · خدمة عملاء ودعم جاهز · تشكيلة واسعة من المنتجات · **تجربة تسوق مريحة** | **High-quality food** · **Experienced, skilled staff** · A varied menu · Pleasant, clean atmosphere | The two lists say different things; the AR is shop-store wording ("تسوق") and the EN is restaurant wording ("food") |
| About stats | 1 «فرع في جميع أنحاء المملكة» · 100 · 300+ «وجبة يومياً» · 4+ | "Branches across the Kingdom" · "Meals daily" | Template labels: one branch "across the Kingdom", and "meals" for a coffee house. The numbers are not backed by the audit (72 customers, ~11 orders a month online) |
| About image / contact hero | — | — | Unsplash stock photos (the contact hero is the platform default) |
| Contact page | «عنوان المتجر» | "**Restaurant** location" | Template label |
| Address | Google plus code "GVJC+723 مجمع عمان, Irbid, Jordan" | Arabic text «شارع المدينة المنورة, Irbid» in the EN field | Mixed and unreadable |
| Terms / privacy email | info@thelinecoffeehouse.com | same | Domain does not exist (no DNS); the real email is the Gmail one |
| Terms / privacy | «الحجوزات» | "Reservations" | The shop has no reservations |
| Privacy AR | «سياسة الخصوصية» twice as heading | — | Duplicate heading |
| Category names | — | "Specilized Coffee", "Cold drink" | Spelling |
| Product names | — | "Chemic's", "Lutos Latte", "Cortados", "Mstka", "RedBull", frappe names without "Frappe" (#87 "Cheesecake" = the dessert's name), lower-case hookah names | Spelling (fixed in menu.json, see 8.3) |
| Option group names | "Extra's", "Type", "Flavor", "ُSugar" in the AR field | "ُSugar" has a stray Arabic damma | No Arabic; typo |
| Wishlist button label | `saas::app.product-store.wishlist.save` | same | Untranslated language key shown to screen readers |
| Product images | — | — | 7 groups of products share one photo (e.g. Espresso / Americano / Black Eye; Cappuccino / Flat White; Latte / Coconut / Almond Latte; Caramel / Cheesecake Frappe; Classic / Passion Smoothie) |

---

## 7. Data check: export vs live storefront

`data/menu.json` was built from the `/menu` page's embedded catalogue (AR and EN) and checked field by field against `source/products.xlsx`.

**Match:** for all 87 products in the catalogue, names (AR/EN), descriptions (AR/EN), prices, prep times, stock, images, URLs and option groups (type, required, values, prices) are **identical** in both sources. No product has a sale price.

### 7.1 Orderable but not on the menu, hidden categories
1. **#1 Latte (2.50)** is active and in the catalogue, and its product page opens and can be ordered, but it has **no category**, so it is not on `/menu`. Its slug is `latte-vanilla-caramel-hazelnut`, yet it has no Extras option, and its photo is the same file as #2 and #3. Kept as "active, not listed" for parity.
2. **#88 Code Red and #89 Boom Boom** (2.50, Cold drink) are disabled in the admin, so they are missing from the catalogue (89 in the export, 87 on the site). Kept as not available.
3. **Hidden categories:** Croissant (id 10, empty) and offers (id 129, with #87 Cheesecake Frappe, which also shows in Frappe).
4. The export has one category per product. Only #87 has two on the site (129 and 3).

### 7.2 Price checks
- This shop has **no meals or combos**, so the "meal vs sandwich" check has nothing to compare. The same check was run within each family instead:
  - Latte Bar: 3.00, except Cappuccino, Flat White and **White Mocha Latte (#8) at 2.50**, while Mocha Latte is 3.00. White mocha is usually the dearer one, so this may be a typo. Not changed.
  - Mojito section: 3.00, except The Line Mojito and Mixed Smoothie at 3.50 (both plausible).
  - Hookah: 4.00, except Two Apples Nakhla at 4.50 (premium tobacco, plausible).
  - Option prices are consistent: every energy-drink add-on and flavour is +0.50, and every syrup and tea extra is free.
- No price was changed anywhere.

### 7.3 Problems inside the data (same in both sources)
1. Spelling of names and option groups (section 6; fixed in menu.json).
2. **Green / Classic / Hawaii descriptions** may be swapped (Green = "classic mint and lime", Classic = "tropical fruit", Hawaii = "green apple and mint"). Flagged, not changed.
3. **#4 Lotus Latte** is the only Latte Bar drink without the free Extras. Flagged, not changed.
4. **Black Eye stock = 1**: if stock is enforced, it sells out after one order. Flagged.
5. **Red Bull**: both groups are required and every flavour is +0.50, so the lowest total is 3.00, not the 2.50 shown. Kept (platform behaviour).
6. The Mojito section holds smoothies and juices too. Kept (category placement is clear enough, and no new category is invented).
7. Product photos: 71 are 1372 × 784, and the others are 1376–1408 wide or portrait (600², 850 × 1243, 896 × 1200). They are bright studio-style shots on a white background, with the shop's cup lockup ("THE LINE · HOOKAH & COFFEE" + «منورنا», a red heart on the lid). A small four-point sparkle mark sits in the bottom-right corner of the ones checked (it looks like an AI image tool's mark). They do not show the café itself. Step 4 decides whether to crop out the mark.

### 7.4 Products whose options could not be read
None. All 34 products with options were read in full from both sources and match. What could not be checked without adding to a cart: how the platform shows a required multiselect (Red Bull flavour) when nothing is picked.

---

## 8. Parity rules and decisions

Rule (CLAUDE.md "Parity first"): the new site does what Baianati Platform does today for this shop. Something changes only when the audit shows it is broken or unused, and each change is recorded from / to / why. No price is changed.

### 8.1 Parity: the new site does the same as today
| Area | What the new site does |
|---|---|
| Table QR | Each table is its own sales unit with its own link `?table=…&source=qr` and a 30-minute table session. Seed: tables **1–22**, code "TABLE <n>", sale unit "طاولة <n> (#<n>)". A table order is saved as pickup at the branch + table + sales unit |
| Per-person fee | **ON, 0.50 JOD per person** for QR table orders, with the people count asked in the QR pop-up and shown in the summary (count, fee per person, fee total). Pop-up texts: the platform's default texts (the shop left its fields empty) |
| Call the waiter | **ON**: button in the table session; requests appear on the live screen and in the app with "Resolve" |
| Pickup from the branch | ON, no fee (it works; table orders are saved through it) |
| Sign-in | **Every customer, table orders included**: full name + phone + one-time code by WhatsApp; the account is created automatically; no registration page |
| Payments | **Cash** ("Cash on delivery / pickup"). Card, Visa on delivery and CliQ are built (as in JO LION) but **OFF**, as today |
| Order statuses | Pending → Confirmed → Processing → Ready → On the way → Completed, or Cancelled (all available; the team uses Pending → Ready → Completed) |
| Live orders | Live operations screen (web admin and the Android app): live list, sound on a new order, "Accepting orders" switch, cards with number, age, customer, table, payment, items with options and notes, sales-unit note, total, **Accept / Cancel / Details**, the **call-waiter panel**, order detail with **Print** |
| Orders list | Filters (status, customer, table), CSV / Excel export and import, manual order |
| Catalog | 10 visible + 2 hidden categories, products active but not listed (#1), disabled products (#88, #89), options with a price per value and required groups, CSV / Excel import and export |
| Other | Order reviews ON, contact form, notifications, reports (sales, customers, products), dashboard |

### 8.2 Changes from today (from / to / why)
| Area | From | To | Why |
|---|---|---|---|
| Home delivery | Switch ON, 0 bands, so checkout blocks every delivery | **OFF at launch.** The feature is built (bands, Maps, fee) and the shop can switch it on after adding bands | Broken today: it cannot be completed, and 0 orders exist. Showing a channel that always fails is worse than hiding it |
| Street (car) units | Supported, none set up | Built, no units seeded | Unused |
| Brand colours | Pink #F084AA + teal #295560 (admin), logo black #231F1E | **Instagram lockup colours:** red #CE1126, green #007A3D, ink #141212 on warm paper #F4F2EE and concrete #C8C8C8 (docs/DESIGN.md). Pink and teal are not used | Baianati project manager's decision in Step 4: "adopt the red and green Instagram logo". Replaces the Step 3 plan to keep pink and teal as accents |
| Logo | Arabic wordmark «ذا لاين» (website) | Instagram lockup "THE LINE · HOOKAH & COFFEE" in the header and footer (stand-in SVG until the vector arrives); the Arabic wordmark stays for the app icon and print | Same decision |
| About texts | Ready-made "about" paragraphs, feature bullets and stats | **Not used** anywhere (home, about, footer). Copy comes only from facts (menu, address, hours, channels) and the shop's own line «منورنا» | Baianati project manager's decision in Step 4: "remove the ready-made about texts" |
| Storefront font | Loew Next Arabic (paid) + Cairo / Tajawal | Free web fonts, picked in DESIGN.md | No licence for the new domain |
| Address | Plus code (AR) / Arabic text in the EN field | AR «شارع المدينة المنورة، إربد», EN "Al-Madina Al-Munawara St, Irbid", with the map pin | Readable in both languages; same place |
| Legal pages email | info@thelinecoffeehouse.com | thelinecoffeehouse@gmail.com | The domain does not exist; the Gmail is the admin contact |
| Legal pages "reservations" | Mentions reservations | "Orders and enquiries" | The shop takes no reservations |
| About stats | 1 branch "across the Kingdom", 100 customers, 300+ "meals" daily, 4+ years | Not shown | Template labels; the numbers are not backed by the audit |
| EN contact label | "Restaurant location" | "Our location" | Template label |
| Stock images | Unsplash about image and contact hero | The shop's own photos (product images now; café photos when supplied) | Stock photos are not the shop |
| Unused storefront parts | Empty Branches page, inactive filters, wishlist with no use | Hidden at launch; can be switched on | Unused (audit) |
| Menu spelling | See section 6 | Fixed in menu.json (8.3) | Spelling and consistency |
| Option group names | No Arabic ("Extra's", "Type", "Flavor"), "ُSugar" | Extras / إضافات, Sugar / السكر, Type / النوع, Flavor / النكهة | Translation and typo |
| Waiter call alert | Same bell as a new order | Its own chime, on the web screen, in the app and in pushes; the new-order sound is unchanged (protocol Step 8) | The team could not tell a table's call from an order |
| Customer's order page | Refreshed every 10 s on the order page only | Status, payment review and cancel reason appear by themselves within about 5 seconds, on every page, with a small chip and a toast (protocol Step 8) | The customer did not see at once that the order was accepted |
| Delivery distance | Typed in the browser by a demo slider (no Google key) | The customer places a pin (map and search with the browser key, "use my location" always); the server asks Google's Routes API for the driving distance and applies the bands; the pin, distance and fee are saved on the order. No pin until the customer places one. Straight line × 1.3, marked as an estimate, when Google does not answer. Home delivery stays OFF at launch (protocol Step 8) | Never trust a distance or a fee from the browser; an untouched default pin would charge a wrong fee |

### 8.3 Menu edits (all in `data/menu.json`, `changes` arrays, from / to / why)
- Categories: "Specilized Coffee" → **Specialty Coffee** and «قهوة متخصصة» → **«قهوة مختصة»**; "Cold drink" → **Cold Drinks**.
- Product names (EN only; 23): Vanilla / Cookies / Mocha / Cerelac / Cheesecake → **… Frappe**; Chemic's → **Chemex**; Lutos Latte → **Lotus Latte**; Cortados → **Cortado**; RedBull → **Red Bull**; Lemon-mint Smoothie → **Lemon Mint Smoothie**; Mixed Smoothies → **Mixed Smoothie**; Two apples nakhle → **Two Apples Nakhla**; Mstka → **Mastic**; 10 hookah names in title case.
- Options (34 products): group names translated and fixed as in 8.2; value "kiwi" → "Kiwi". Types, required flags, values and prices are unchanged. Platform `select` is stored as `radio` and `multiselect` as `checkbox` (the site's two types); the original type is kept in `platform_type`.
- Not changed, flagged only: #1 (no category), #4 (no Extras), #8 (price), #19 (stock 1), #61 (minimum total), #75–#77 (descriptions).

### 8.4 Not answered by any source (defaults in use, not blocking)
1. **Per-person pop-up texts**: the shop left them empty, so the platform's defaults show. Default: use the platform's default wording, as JO LION's code has it, in both languages.
2. **WhatsApp sender for sign-in codes**: set at platform level. Default: the same Baianati WhatsApp Business sender approach as JO LION, behind a pluggable sender.
3. **Domain and redirect**: Default: a 301 redirect from theline.baianati.com to the new domain, keeping the path and `?table=…&source=qr`, so the printed table QR codes keep working. Reprinting is the fallback.

### 8.5 Ordering UX
The menu, item sheet, cart bar and checkout keep Baianati Platform's UX (`baianati-reference/platform-ux.md`, `source/platform-pages/`, and JO LION's port). The behaviour was read from the saved `/menu` and `/checkout` pages in Step 4, and it is kept as it is:
- Scroll-spy line: header + table bar + tab bar + 12 px, then + 16 px.
- "All" stays active until the first section header passes that line.
- A tab tap locks the spy for 1100 ms.
- The tab bar slides only when the active tab is not fully in view (8 px margin).
- A 140 ms scroll-end check runs after scrolling stops.
- The desktop arrows slide the tab bar 280 px.
- The card stepper (− n +) shows only for items **without** options, and it counts only the plain line (no options, no note).
- "+" stops at the stock counter with «تم الوصول إلى الحد الأقصى للكمية المتاحة.».
- Section counts include orderable items only.
- The toast stays 2400 ms.

The few differences:

| Area | Platform today | Prototype / new site | Why |
|---|---|---|---|
| Section count wording | «1 منتج», «n منتجات» for every n | Arabic number agreement: «منتج واحد», «منتجان», «3–10 منتجات», «16 منتجاً» | Spelling (same fix as JO LION) |
| "All" tab tap | Scrolls to the all-anchor; the spy then switches to the first category | Lands 28 px higher, so "All" stays active | Tapping "All" should leave "All" selected (JO LION fix) |
| Untranslated buttons | "Close" in English on the Arabic note and call-waiter dialogs | «إغلاق» | Translation |
| Note placeholder | «مثال: بدون بصل، حار زيادة، الصوص على جنب» (restaurant example) | «مثال: سكر خفيف، حليب لوز، بدون ثلج» | Fits a coffee house; same field and limit (250) |
| Menu page title | «قائمة المنتجات» / "Product list", subtitle «تصفّح المنتجات واختر ما يناسبك» | Same | Kept (parity) |
| Wishlist hearts on cards | Shown, unused | Hidden | Unused (8.2) |
| Delivery method card | «توصيل سريع» and «استلام من الفرع»; delivery always fails (no bands) | Only «استلام من الفرع», with the shop address; the delivery card returns when the setting is on | Delivery OFF at launch (8.2) |
| Payment cards | «الدفع عبر الإنترنت — غير متوفر حالياً» + «الدفع عند الاستلام» | Same two | Parity (cash only) |
| Per-person fee rows | «عدد الأشخاص», «الرسوم لكل شخص», «رسوم عدد الأشخاص», checkout note (empty) | Same rows and wording, plus a small «تعديل» link next to the count that reopens the people question | A guest who closed the pop-up, or whose group grew, can fix the count before paying |
| People-count pop-up text | The shop's fields are empty, so the platform's default text shows. That text is only rendered inside a live table session, and it could not be read without one (we have no test table link) | Placeholder: «كم شخص على الطاولة؟» / «بنضيف 0.50 د.أ عن كل شخص على طلب الطاولة.», a 1–99 stepper, «ابدأ الطلب» | **To confirm:** read the platform's default wording from a Baianati test table link and copy it into both languages |
| When the people pop-up shows | Not visible without a session | Once per QR scan, on the first page opened | The count is needed before the cart total is right |
| Table bar label | Table sessions show the table and the timer «ينتهي الوقت خلال: …» | «طاولة 7 (#7)» (the sales-unit name on the shop's orders), the timer and «استدعاء النادل» | Same information, with the table name the team sees on the orders screen |
| Call the waiter | Modal «النداء على موظف», optional note (1000), Close / «إرسال»; a cooldown after a call | Same modal; the prototype answers with a toast; the cooldown comes with the real API | Parity; the cooldown length is set on the server |
| Icons | Font Awesome | Inline SVG | No icon font to download |

### 8.6 Step 5 build decisions (from / to / why)

| Area | From | To | Why |
|---|---|---|---|
| Build machine | CLAUDE.md expects Windows | macOS (Homebrew PHP 8.4, Composer, Node); MySQL 8.4 in Docker on port 3308 | This computer is a Mac; port 3306 is taken by another local MySQL |
| Web images | JO LION's `shop:sync-data` uses macOS `sips` | PHP GD (`App\Shop\WebImage`): 640 px product JPEGs with the sparkle-mark crop, category circles, favicon, logo PNG | Works on any server; the prompt asks for PHP |
| Table QR codes | Platform matches `?table=` exactly | Loose match: "TABLE 7", "table-7", "Table_7" and "7" all open table 7; unknown codes are ignored | Printed QR codes and hand-typed links keep working |
| #1 Latte (no category) | Orderable from its old product page, not on the menu | Not on the menu; `/product/…` opens its item sheet on `/menu?item=1` and it can be ordered | Parity: old links keep working |
| Stock counter | Platform checks it in the browser | Checked by the server cart (add, merge, quantity change) with the platform's message | A browser check alone can be bypassed |
| `/order/delivery` while delivery is OFF | — | The link still answers; checkout falls back to pickup | Old links never break; delivery returns with the setting |
| Sign-in | Name + phone + WhatsApp code; creates a customer | Step 5: name + phone kept in the session, local and test builds only; the "Send code" button is shown disabled | Orders, customers and WhatsApp codes come in the next steps; nothing is saved now |
| Confirm and pay | Saves and sends the order | Checks every rule, then shows a review that says nothing was saved or sent | The Step 5 prompt stops before an order is saved |
| Call the waiter | Sends the call to the orders screen | The modal works; Send closes it with a note that nothing was sent | The orders screen and API come later |
| Header link "Build your latte" | Prototype jumped to 2 % of the scene, where the panel is still faded and cannot be tapped | Jumps to 13 % of the scene | The chips must be tappable when the jump ends |
| About page | Template texts on the platform | Facts only: address and map, hours, how to order, menu categories with counts | PM decision (8.2) |

### 8.7 Step 6 decisions: orders and the live orders screen (from / to / why)

| Area | From | To | Why |
|---|---|---|---|
| New orders reaching the shop | Platform pushes them live to the operations screen | `/ops` asks the server every 5 s; a new order or waiter call shows without a reload | Same result for the team with no websocket server to run on shared hosting; the dashboard app gets Firebase push in its own step (JO LION Step 4a) |
| Order bell | Platform sound file | Bell drawn with Web Audio, repeating every 4 s while an order or a waiter call waits, behind a «شغّل الصوت» tap once per shift | No sound file to license; browsers block sound until a tap, so the tap is explicit |
| Order numbers | Platform references (PS20261216-0432) | New numbers from #1001, plus a random 10-character reference for the tracking link | The new site's orders are a new set; numbers are easy to guess, so the link uses the reference and only the customer who ordered can open it |
| Per-person fee on the order | Platform adds it to the grand total | Saved on the order as `people` and `person_fee`, shown on the board, the details, the print and the customer's page | The team and the customer see why the total is higher than the items (9.00 + 2 people = 10.00) |
| Table code on the order | "TABLE <n>" | The code as scanned (e.g. `table-19`), plus the sales unit and its name «طاولة <n> (#<n>)» | Same as the platform; the loose match already finds the unit |
| Tables seeded | Tables 1–22 (admin-audit.md; 5, 7, 8, 14 and 17 not seen in orders) | All 22 kept, codes `TABLE 1`–`TABLE 22`; no street units | Every table has a printed QR; the five unseen ones are tables that simply had no order yet |
| "On the way" | Available for every order | Delivery only | Table, pickup and street orders never travel |
| Visa on delivery, CliQ | OFF (admin-audit.md) | Built (CliQ receipt on the private disk, team-only link) and OFF | Parity; the shop can switch them on later from the admin |
| Waiter call cooldown | Platform: 5 minutes per table session | 5 minutes, kept in the session data, so it survives the customer's sign-in (which changes the session id) | The prompt asks for it, and JO LION found the session-id trap |
| Team sign-in in local builds | JO LION typed the dev password | A local-only «دخول بحساب الفريق التجريبي» button (the route does not exist outside `local`); the password is random in `.env` and nobody reads it | CLAUDE.md: never type a password |
| Team roles | JO LION 4a used `is_staff`, then moved to roles in 4b | `users.role` (owner / staff) from the start; both open `/ops` | Lesson from JO LION: no second migration later |
| App time zone | UTC | `Asia/Amman` | Order times on the board, the print and the customer's page must be the shop's local time |
| Team screen look | JO LION's dark board in its own colours | Dark board in The Line's tokens: ink background, red for actions and new orders, green for "open / on", amber only for waiting waiter calls and notes | Readable from across the bar; follows DESIGN.md's red-for-action, green-for-done rule |
| Waiter wording on the board | «نداءات الجرسون» (JO LION) | «نداءات النادل» | Matches the storefront's «استدعاء النادل» |
| Dev banner | "no order is saved or sent" | "orders are saved here only and never reach the shop" | Orders are now saved locally; the banner must stay true |

### 8.8 Step 7 decisions: web admin and the app API (from / to / why)

| Area | From | To | Why |
|---|---|---|---|
| Where the admin's settings live | `config/shop.php` only | A saved overlay (`shop_settings`) laid over `config('shop.…')` at boot, for a fixed list of keys (`ShopSettings::EDITABLE`) | The owner changes payments, delivery and texts without a developer, and the storefront code reads config as before |
| Home delivery switch | Platform: ON with no bands, so every delivery is blocked | Delivery cannot be switched on until at least one band is saved | admin-audit.md shows the ON-without-bands state is broken; the platform itself warns about it |
| Store location | Two copies: delivery start point and the map pin on the pages | One field in Delivery settings; saving it updates both | Same pin on the platform (admin-audit.md) |
| Per-person fee | Fixed in config | Editable (Storefront settings); 0 turns the fee and the people question off | It is a platform checkout option the shop uses |
| QR pop-up texts | Platform fields are empty, platform defaults shown | Editable title and text for the people pop-up, plus the checkout note; empty = the site's own wording with the fee | Parity: empty fields keep the default |
| CliQ settings | Alias only required | Alias and holder name both required when CliQ is on | A customer must see whose account the transfer goes to |
| Table QR cards (`/ops/qr`) | Open to every team member (Step 6) | Owner only, like the sales units they print | The prompt limits staff to orders and the live screen |
| Sales unit code | Kept when a unit's number changed | Code, name and match key follow the kind and number | Otherwise an edited unit would keep printing the old QR link |
| Order moves | Checked on the loaded order | The row is locked and re-read inside the transaction | Two devices tapping at the same moment can never move one order twice |
| Admin brand | JO LION orange and IBM Plex | Red #CE1126, green #007A3D, Alexandria, the «ذا لاين» wordmark (dark and light versions) | DESIGN.md tokens |
| Platform import, manual orders, product CSV import / export, coupons, banners, reviews | Platform modules | Not built | Unused in admin-audit.md |

### 8.9 Dashboard app: the admin tab by menu list (from / to / why)

| Area | From | To | Why |
|---|---|---|---|
| Admin tab products | One long list of every product, under section headings | The menu lists (categories) first; a list opens its own products, a page at a time, with a search inside it | Easier to find an item on a phone, and a long list stays fast |
| A product in two categories (#87 in Frappe and "offers") | Shown once, under its own section | Listed and counted in every category it is in | The platform allows it, and the owner looks for the item in either list |
| Products in no category (#1 Latte) | Under "Other products" at the end | An "Other products" list at the end | Still reachable to switch on and off |
| Hidden categories in the tab | Not shown | Shown to the owner, marked hidden; staff see the menu's categories only | The owner manages "offers" and Croissant; staff need what customers see |
| Search | Filtered the loaded list | Searches every list on the server and opens the product in its own list | Works with paged lists |
| Last opened list | Nothing | Marked on its card while the app runs, never saved | Faster to return to; nothing lasts past the session |
| Access | Staff: product list and switch; owner: categories | Unchanged | The prompt: do not widen what staff can do |

### 8.10 Dashboard app: the side menu with every web admin section (from / to / why)

| Area | From | To | Why |
|---|---|---|---|
| App navigation | Bottom tabs and a three-dot menu (admin panel, language, sign out) | A ☰ drawer from the right with every web admin section, the receiving switch, language and sign-out at the bottom; the bottom tabs stay | The owner reaches every admin section from the phone |
| Staff in the API | Same API as the owner except reports: they could list, add and edit products and categories | Live, orders, shop status, waiter calls and devices only; every other section answers `403` on the server | The prompt: the same roles as the web admin, enforced by the server, not just hidden |
| «الإدارة» tab | Shown to staff (product availability) | Owner only | The web admin gives staff orders and the live screen only |
| Sections in the app | Live, waiter calls, today, menu, reports summary | Plus all orders, tables and QR cards, customers, contact messages, fuller reports, payment and store settings | The prompt's list; each uses the web admin's rules through new API endpoints |
| Delivery settings | Web admin only | Also in the API; edited in the web admin from the drawer | Not in the prompt's list; the band editor stays on the web |
| Prices and settings values | — | Unchanged | Nothing was saved during the checks |

### 8.11 Additions beyond parity and fixes (protocol Step 10)
Picked by Baianati on 2026-12-28 from docs/FEATURE-REVIEW.md («موافق بلش» on items 2, 4, 5, 7, 8, 10, 11).

| Item | What it adds | Notes |
|---|---|---|
| 2. WhatsApp number | The links open https://wa.me/962798109090; the platform's link had an extra 0 after 962 | A wrong value saved in the admin is put right when saved and when read |
| 8. Contact form spam guard | A hidden field, a 3-second minimum and a 3-link limit; spam is answered as sent and never saved | The platform's 8 messages were all spam |
| 4. Rating after the order | A completed order asks "how was it?": 1 to 5 stars, quick reasons (taste, speed, service, place, price), a note. One per order, by its customer, never edited; "My orders" marks orders to rate. The owner reads them in the admin (1–2 stars marked, 30-day average) and in the app | Parity: the platform had order ratings ON. Never shown on the site |
| 7. The customer cancels before acceptance | A cancel button with a confirmation and an optional reason, only while pending. The order's row is locked, so an accept and a cancel cannot both win; the loser is told. The team's phones get a quiet notice that replaces the order's loud one | History shows "the customer" (no team member) |
| 5. Privacy page | Rewritten for what the site really keeps, under Jordan's Personal Data Protection Law No. 24 of 2023, with the rights and the contact | The old template claimed analytics the site does not use; a lawyer's look is still wise |
| 10. Order again | An ended order's items go back in the cart at today's prices; what is gone or changed is named; nothing is ordered. Order lines keep their option ids from now on; older lines are matched by option name | |
| 11. Offers | The sale price (with an optional start and end) shows struck through on the menu, the item sheet and the cart, with a badge; an "Offers" section fills itself at the top of the menu and disappears when none runs. Order lines keep the original price beside the price paid | The platform's hidden "offers" category stays unused: no upkeep |

### 8.12 Loyalty points by amount paid (FEATURE-REVIEW item 13, from / to / why)
Asked by Baianati on 2026-12-29; replaces any per-product points plan. **Off at launch**; the shop switches it on.

| Decision | From | To | Why |
|---|---|---|---|
| Earning | No points (the platform has none here) | "Every [amount] JOD = [points] points" on the items paid after offers and the reward, in full steps per order, counted in whole fils. Delivery only with its switch (off); never the per-person fee. All channels the same | One rule a café employee can explain |
| Rule snapshot | — | Each order keeps its points and the rule it was placed under; a later change never touches old orders. Orders placed before this step earn nothing | Customers are never surprised backwards |
| When points count | — | Pending while the order is open; added at completion; nothing on cancel (the customer's too). A completed order cancelled later takes its points back once | Today a completed order cannot be cancelled, so the take-back is built and tested but not reachable from the screens |
| Pending | — | Computed from the customer's open orders, not ledger rows | A rule change would otherwise leave stale rows |
| Ledger | — | `loyalty_entries`: earn, reserve, spend (0 points: the reserve already took them), release, reverse, adjust. One row per event with a unique key; rows are never edited or deleted; balance = sum | No double spend; a retried request counts once |
| Rewards | — | JOD discount, free menu item, free delivery (offered only while delivery is on, and at checkout only on a delivery order; 8.19). Points, Arabic and English name and text, picture, optional end date and per-customer limit; ordered and switched off from the list | Item 13 |
| Using a reward | — | One per order, chosen at checkout. Points reserved when the order is saved, spent at completion, returned once on cancel. A JOD discount never goes below zero, never touches the per-person or delivery fee, gives no change | Item 13 |
| Free item | — | Added at 0.00 with its required options chosen (optional extras are not offered on it). It must be available and listed, and counts against stock | A free item stays simple at the counter |
| A used reward | — | Can be switched off, not deleted | Old invoices keep naming it (they also keep a snapshot) |
| Permission | — | «إدارة نقاط الولاء» per owner account, off by default, set in the web admin's Users page; staff never hold it; checked on every API request and admin page | The app has no team accounts screen |
| Invoice | — | The order page and the 80 mm receipt show this invoice's points (with "added when the order is completed" while open), the reward and points spent, the balance and what is left to the next reward. With the system off they stay as before | Item 13 |
| Reports | One "discount" | Offer discounts (from the lines' original price) and reward discounts shown apart | Item 13 |
| Sign-in | — | Points belong to the phone-number account. Until the WhatsApp code (item 1) exists, points are only as safe as that sign-in | Recorded for launch |
| Terms | — | A draft «شروط النقاط» page in Arabic and English, linked from نقاطي and checkout, marked "draft" until Baianati approves it | The request's item 8 arrived cut off; this is the default used |


### 8.13 Privacy policy and terms (legal-pages step, from / to / why)
Asked and approved by Baianati on 2026-12-29 (texts in docs/LEGAL-DRAFT.md; the old texts in docs/LEGAL-OLD-2026-12-28.md).

| Decision | From | To | Why |
|---|---|---|---|
| Terms | The platform's general template (intellectual property, liability, links) | The site's real rules: account and phone, items, prices in JOD with the per-person fee, pending until the shop accepts, cash only, table and pickup, the customer cancels while pending, **no returns or exchanges** except a wrong or faulty item, general clauses, Jordanian law | Say only what is true today |
| Privacy | Step 10's rewrite (it named delivery, CliQ and car orders as if on) | Who we are, what is kept and why, who sees it (team, hosting, Firebase, Google Fonts, WhatsApp link), the two cookies, keeping periods, protection without big promises, rights under Law No. 24 of 2023, no marketing | Describe only what is active |
| Switched-off features | Always written | A line for delivery, CliQ or loyalty shows only while it is on (`App\Shop\LegalText`); the fee, session minutes, address and payment methods come from the settings | The pages stay true when the shop changes a setting |
| Keeping periods | None set | Orders (with ratings and waiter calls) 5 years, contact messages 1 year, sessions 2 hours idle; `php artisan shop:prune` runs daily at 04:30 and deletes older ones and customers left with nothing | Baianati's answer to the draft's question. The loyalty ledger is never pruned (the balance is its sum): the privacy line for it says so |
| Wording | The Top Secret prompt addressed women | One customer as «أنت», as the rest of the site | A coffee house for everyone |
| No-returns line | — | On the item sheet, the bag, the confirm step and the bottom of the receipt, linked to /terms#returns | The request |
| Refund policy (2026-12-30) | No returns or exchanges after receiving, except a wrong or faulty item; a no-returns line on the item sheet, bag, checkout box and receipt | A cancellation and refund policy on its own page (/refund-policy): free cancel before acceptance, wrong / missing / faulty items replaced or refunded if reported within {COMPLAINT_TIME}, shop cancellations refunded in full, cash refunds at the shop and card refunds within {REFUND_DAYS} working days, no refund for a change of mind after preparation. Terms section 7 points to it; the item sheet, bag and checkout show a short link «سياسة الإلغاء والاسترجاع»; the receipt prints its address; the admin and the app edit it; terms version 2026-12-30 | Baianati's request; the two values wait for the shop |
| Terms box | — | Unticked at the confirm step; the server refuses the order without it and saves `terms_accepted_at` and `terms_version` (config shop.legal.terms_version) on the order; the API adds `terms` (null on older orders) | Proof of what each customer agreed to; older apps ignore the new field |
| Links | Footer only | Footer, the phone menu, and the desktop bar from 1320 px (narrower bars already hold six links) | The request |
| Return promises | — | None existed anywhere on the site | Checked |

### 8.14 Admin sections after Karamish's app, and editable terms (from / to / why)
Asked by Baianati on 2026-12-29 with screenshots of the Karamish dashboard app; scope chosen by Baianati: "for The Line"
(no gifts or category pages), and ratings approved before the site shows them.

| Decision | From | To | Why |
|---|---|---|---|
| The app's «الإدارة» tab | Sales summary, categories card, products list | For the owner: cards (المنتجات، التصنيفات، التقييمات، محتوى الموقع، نبذة عنا، فروعنا، رسائل العملاء، المبيعات، نقاط الولاء), each its own screen. Staff keep the products with their switches | The request; staff need availability, not the owner's sections |
| Ratings | Never shown on the site | New ones wait («بانتظار الموافقة»); «موافقة ونشر» shows them on «نبذة عنا» with the first name only; «مخفية» stays in the admin. Tabs with counts in the app and the web admin. Existing ratings start pending | Baianati's answer. The privacy policy, the terms and the rating form now say so (they said "never published") |
| «فروعنا» | Platform page with the link ON (admin-audit.md), nothing here | `branches` table, web admin and app forms, /branches page; The Line's one Irbid branch added from its contact details; header and foot link with a switch | Parity with the platform |
| «محتوى الموقع» | Texts only in lang/ | The top menu, the home menu section, «نبذة عنا», the branches page and the foot editable in Arabic and English; empty = the site's wording | The request; nothing changes until the shop writes its own |
| «نبذة عنا» texts | Facts only, no about text (Step 4) | The headline, small line and intro are editable; facts stay | The shop may write its own story now |
| «الشروط والأحكام» | Lang files only | The whole terms and privacy texts editable (owner only); an untouched box stays automatic and follows the settings; edited terms get today's date as version | The request (an admin menu entry with edit rights) |
| «بدء التحضير» | The button on an accepted order | «تأكيد الطلب» (app, live screen, web admin) | The request. «قبول» on a new order stays |
| Names | «رسائل التواصل»، «التقارير» | «رسائل العملاء»، «المبيعات»; the sales screen has «جميع التقارير على الموقع» (opens the web admin's reports) | The request |
| Loyalty | Rule and rewards | Also «سجل التعديلات» (manual changes) and «نقاط ولاء العملاء» (balances, opening the customer's record) | The request |
| Products card text | Karamish: «مخزون» | «توفّر» | The Line has no stock counts, only availability |

### 8.15 Order times and the tracking page with a picture per stage (protocol Step 10, item 12; from / to / why)

| Decision | From | To | Why |
|---|---|---|---|
| How long an order takes | The slowest item + busy minutes, one number (`prep_minutes`) | The slowest item (an item without a time takes «الوقت الافتراضي للمنتج», 5), + busy minutes, + for delivery the driving minutes (Google Routes' duration, or km × «دقائق لكل كيلومتر», 3) and «وقت التسليم» (5). Kept on the order as `estimate_minutes` and `drive_minutes` | The brief. Starting values: every product has 5 minutes today; 3 min/km is city driving in Irbid; 5 minutes to pack and hand over |
| The time the customer sees | «وقت التحضير المتوقع: 5 د» | A promised time (`promised_at`): up to 20 minutes away a short range («خلال 5–10 دقايق»), further a clock time («جاهز تقريباً الساعة 9:45 م», «بيوصلك…» for delivery). Shown in the cart, at checkout and on the order page | The brief; a range is honest for short waits |
| Accepting | One tap, no time | The team accepts with the worked-out minutes or changes them with −5 / +5 first (live screen, web admin's accept dialog, app). Older app builds still accept with one tap | The brief |
| Moving the time later | Not possible | −5 / +5 on an accepted order until it is handed over (ready table and pickup orders are with the customer already). Each change is in the order history and reaches the customer's page within about 5 seconds, with a toast | The brief |
| Late | — | Never a negative countdown: the status stays and a calm «بنخلّصه بأقرب وقت» shows; the live screen marks the order «متأخر» | The brief |
| The order page | Steps and a facts list | Time first, one friendly sentence, the stage picture, the steps with their times worded per channel («بنجيبلك طلبك عالطاولة», «جاهز للاستلام», «بالطريق»), then the summary, call and WhatsApp, and only the actions that apply now (cancel while pending, rating when completed, order again when ended). Two columns on desktop | The brief |
| Stage pictures | None | Six line pictures in the brand colours, one file per stage in `site/public/images/stages/` (received, preparing, ready, on-the-way, delivered, cancelled), plus `empty.svg` for «طلباتي» with no orders. A missing file shows the logo (DESIGN.md §11) | The brief |
| Settings | — | «أوقات الطلبات» in the web admin (Shop) and in the app's side menu (Settings); the busy minutes stay on the shop status | Every value the shop may change is a setting (CLAUDE.md, protocol Step 10) |

### 8.16 Working hours, calories and allergens, home screen and customers' notifications (protocol Step 10, items 10, 33, 30; from / to / why)

| Decision | From | To | Why |
|---|---|---|---|
| Opening and closing | By hand only (the pause) | A weekly schedule per day (open or closed, from, until; the end may be after midnight) in Asia/Amman, plus «إيقاف الطلبات قبل الإغلاق» N minutes. Starting values: **09:00–02:00 every day, stop 0** | FEATURE-REVIEW item 6. The hours come from the Instagram bio; **the shop has not confirmed them**: the owner sets the real ones in «ساعات العمل» |
| Outside the hours | Orders accepted at any hour | The menu can be browsed, a bar says when the shop opens («المحل مسكّر هلأ — بنفتح بكرا الساعة 9:00 ص»), and the server refuses orders (table QR included) | An order at 3 am waits for nobody |
| The pause and busy | — | The pause («موقوف») wins while it is on, also inside the hours; busy keeps working inside the hours only. The live screen, /admin and the app say which one closes the shop | The brief |
| Waiter calls outside the hours | Always open at a seated table | Refused (and the button hidden) outside the hours; **the team's pause does not block them** | Guests already seated still need the waiter when the team pauses new orders; nobody is there after closing |
| Calories and allergens | Not built | Two optional product fields: calories and allergens from a fixed list (milk, eggs, nuts, peanuts, gluten, soy, sesame, fish, shellfish, mustard). The item sheet shows each only when filled in. In the web admin, the API and the app. Starting values: empty for every item (no source gives them) | FEATURE-REVIEW item 15; never invent menu facts |
| Home screen | Not built | A manifest with icons made from the logo (dark Option C background, cream logo), a service worker that keeps only static files and one offline page («ما في اتصال بالإنترنت», never "the site is down"), and an install card after the first order or on the second visit, closed for good once closed | FEATURE-REVIEW item 14 |
| Customers' notifications | Live status on the open page only | Standard Web Push with the site's own keys (`php artisan push:keys`). Asked only on the page of an open order, by a tap; sent on accepted (with the time), ready (per channel), cancelled by the shop (with the reason) and a changed time, after the response | FEATURE-REVIEW item 14. **Needs HTTPS on the real site; on an iPhone it works only once the site is added to the home screen** |
| Web Push library | `minishlink/web-push` (in the plan) | Written on PHP's openssl (RFC 8291 + RFC 8292, `app/Shop/Push/WebPush.php`), no new package | Composer refused to add any package: the locked Livewire, email-validator and openspout versions have security advisories (see 9.6). Turning the audit off was not an option |

### 8.17 Points exchange «تبديل النقاط» (from / to / why)
Asked by Baianati on 2026-12-30. Numbered 8.17 because branch `step10-rest` adds 8.16. Inside the present «نقاط الولاء» section (web admin and the app), never a second loyalty system. **Off at first.** Points are never exchanged for cash; no cash option ever existed in the code, so none was removed.

| Decision | From | To | Why |
|---|---|---|---|
| What points buy | Rewards only (discount, free item, free delivery) | Also a discount on the invoice's items, switched on with «تشغيل تبديل النقاط» | Asked |
| Way a: «قيمة لكل نقطة» | — | Every [1] point = [0.250] JOD off (any value, to 3 decimals). The customer uses all their points or a number they pick; points are used in whole groups, so a rounding never wastes points | Asked; whole groups keep the maths in whole fils |
| Way b: «خصم عند عدد نقاط» | — | Steps the admin adds, edits and deletes: [20] points = a fixed amount, or a percentage with a required largest discount in JOD. The customer picks a step they have reached; a step costs its full points even when the discount is capped by the items | Asked |
| Switching ways | — | The way not shown keeps its saved settings (web: a hidden field falls back to the saved value; app: both ways are always sent) | Asked |
| Limits | — | Fewest points to use, and the largest share of an invoice points may pay (both optional) | Asked |
| Rewards | Always offered while points are on | A separate «تشغيل الجوائز» switch (on, so nothing changes) | Asked |
| What it costs | — | Under the earning rule: "كل 100 دينار مشتريات بترجع للزبون بقيمة X دينار (X%)", one line per step ("up to" for a percentage step, from its largest discount), red above 10 % | Asked |
| One per order | — | One points discount or one reward per order. Items only: never the delivery fee or the per-person fee; the total never goes below zero; unused points stay | Asked |
| Server rules | — | Whole fils; the browser and the app send only the choice (`points` or `step`), never a value or total. The customer's row is locked while points move; reserve on save, spend on completion, release once on any cancel (also the customer's own before acceptance); a repeated reserve counts once | Asked; the present ledger already worked this way for rewards |
| Earning after a points discount | — | New points only on what is really paid for the items (after offers, the reward and the points discount) | Asked |
| Snapshot | — | The order keeps `points_redeemed`, `points_discount` and `points_redeem` (way and value or step). A later change affects new orders only | Asked |
| Invoice lines | One "discount" line | "خصم نقاط الولاء (20 نقطة): −5.00 د.أ" apart from other discounts on the receipt, the customer's order page, /ops, /admin and the app's order page, with the remaining points | Asked |
| Reports | Offer and reward discounts | Points discounts shown apart (amount, orders, points) | Asked |
| Settings log | Manual point changes only | New table `loyalty_setting_changes` (who, web or app, each key from → to), shown in the web page and as «سجل تغييرات الإعدادات» in the app's loyalty section | Approved plan |
| Permission | — | The present «إدارة نقاط الولاء» | Asked |
| Older app builds | — | The settings API takes the new keys as optional; an older build saving the earning rule leaves points exchange as it was. Order JSON keeps `totals.discount` and adds `points_discount`, `other_discount` and `loyalty.redeem` | Asked |


### 8.18 Allergy information (from / to / why)
Asked by Baianati on 2026-12-30.

| Decision | From | To | Why |
|---|---|---|---|
| A free-text note | Allergens from the fixed list only | An optional «ملاحظة الحساسية» in Arabic and English (`allergy_note_ar`, `allergy_note_en`, up to 300 characters each), empty for every product | Some facts do not fit the list ("قد يحتوي على آثار مكسرات") |
| One heading | Allergens among the pricing fields | Web admin and app: a section «معلومات الحساسية | Allergy information» with the helper line «اختياري. عبّيه فقط إذا متأكد من المكونات؛ المحل مسؤول عن صحة هذه المعلومات.», the 10 allergens and the note. Calories stay with the pricing fields. Nothing required | Asked; the shop answers for these facts |
| Item sheet | Calories and «يحتوي على» | The note under «يحتوي على», in the site's language (the other one when empty), as plain text. Nothing shows when calories, allergens and the note are all empty | Asked |
| Older app builds | — | The API saves the note only when a request sends it | They must never erase it |
| Starting data | Test values on «لاتيه اللوتس» (#4, local only) | Cleared; no product carries allergy data | Never invent menu facts |

### 8.19 Delivery fixes after a full delivery test (from / to / why)
Asked by Baianati on 2026-12-30, branch `delivery-fixes`. Home delivery stays OFF at launch (8.2); these apply once the shop switches it on.

| Decision | From | To | Why |
|---|---|---|---|
| Address outside the bands, checkout summary | «الوقت المتوقع» showed a time (e.g. 97 min) and the total showed the items without a fee | Time and due total show «—»; «خارج منطقة التوصيل» stays on the fee row; one line under the address: «العنوان خارج منطقة التوصيل. غيّر العنوان أو اختر الاستلام من الفرع.» / "This address is outside the delivery area. Change the address or choose pickup from the branch." The confirm button stays off and the server refuses, as before | A time and a total for an order that cannot be placed mislead the customer |
| Minimum order for delivery | None | Optional setting `delivery.min_order` in «الإعدادات ← التوصيل» (web admin, app, API): JOD 0–100, empty or 0 = none, default none | Asked |
| What the minimum counts | — | The items' total after offers, before the delivery fee and before any reward or points discount (the checkout's «المجموع الفرعي») | Asked, and kept: it is the number the customer sees, and using points never locks a customer out of delivery |
| Below the minimum | — | «الحد الأدنى للتوصيل X د.أ، أضف Y د.أ» / "Minimum for delivery is X JOD, add Y JOD" above the confirm button, the button off, and `PlaceOrder` refuses on the server. Pickup, table and street orders never have a minimum | Asked |
| Bands with a gap | Saved silently; addresses in the gap were refused at checkout | Still saved, with a warning naming each gap: «تنبيه: العناوين بين 3 و5 كم لن يتوفر لها توصيل.» Also a first band that does not start at 0 (gap from 0). Web admin: a notice that stays after the save; API: `warnings`; app: a live box under the band editor | A gap may be meant (a river, a highway), so it is not an error; the owner must know |
| Free-delivery reward | Hidden while delivery is off in the checkout and «نقاطي»; the bar to the next reward on «نقاطي» and the order page could still name it; with delivery on it was listed (greyed) on pickup and table orders | Never offered while delivery is off (the `offered` scope: checkout, «نقاطي», next-reward bar); at checkout listed only on a delivery order; the server refuses it on any other channel or with delivery off, as before. «تبديل النقاط» never pays a fee (unchanged, now tested) | Asked: never offered or applied while delivery is off or the order is not a delivery |

### 8.20 Ratings and customers' messages: publishing, alerts, counts, order and replies (from / to / why)
Asked by Baianati on 2026-12-30, branch `ratings-messages`.

| Decision | From | To | Why |
|---|---|---|---|
| Approved ratings on «نبذة عنا» | The 6 newest by the rating's own date. An older rating approved today stayed off the page once 6 newer ones were approved | The 6 approved last, the one approved last first (`OrderRating::forSite`), read on every request. Hiding removes it at once | "After the owner approves a rating it shows on the site at once". The status, the app's and the admin's actions, the switch and caching were checked and were right; the order and the limit were the cause |
| Alert for a new message or rating | None: the owner had to open the section | A data-only push to the owners' devices, type `new_message` / `new_rating`, on its own Android channel `theline_inbox` with a short soft sound (about 1 s, `docs/tools/make-inbox-sound.py`); with the app open the sound plays once | Asked. Not the order alarm and not the waiter chime, so the owner tells them apart |
| Who gets it | — | Owners only, never staff (the two sections are the owner's). A message dropped as spam alerts nobody | Asked |
| The live orders web screen | Plays the alarm and the chime | Unchanged: no inbox sound there | It is the team's shared screen, and this alert is the owner's only |
| Counts on the side menu | Live orders and waiter calls only | Also unread messages and pending ratings, from one call (`GET /counts`); staff get their own two only. The web admin already had badges on orders, messages and ratings; kept, the messages badge now in the warning colour | Asked. No other section has "new" items today (customers, tables, products and branches have none) |
| When the counts refresh | — | With the app's present refresh and on each push, and right after the owner reads a message or decides a rating. No new polling loop | Asked |
| Order of the ratings list | Newest first | Pending first, then all the others; newest first in each (app and web admin) | Asked. The task calls the first group «بانتظار الرد»; the shop's own label «بانتظار الموافقة» is kept, since a rating waits for an approval, not a reply |
| Order of the messages list | Newest first | Unread first, then the read ones, then «تم الرد» last; newest first in each (app and web admin). The app's chips: «الكل», «غير مقروءة», «تم الرد» | Asked |
| Replied state | None | `replied_at` and `replied_via` (whatsapp or email) on the message, set only when the owner says the reply was sent; a replied message is a read one | Asked |
| Reading a message | The app marked it read on opening; the web admin's view did not (its hook ran only after a submit, and a view has none) | Opening marks it read in both | Asked; the web admin's was a bug |
| Replying | The app had «WhatsApp» and «Email» buttons with a bare number and a bare address | «رد واتساب» (wa.me, the number as `App\Shop\WhatsApp` writes it, a greeting with the first name in the message's language) and «رد إيميل» (mailto: with the subject "رد من ذا لاين \| Reply from The Line"), each shown only when the message has a phone or an email; the links come from the server. Then «هل تم الرد؟» and replied only on yes. Web admin: the same two links and a «تم الرد» action that asks how | Asked. The site and the app never send anything themselves |
| Side menu order | «رسائل العملاء» above «التقييمات» | «رسائل العملاء» directly under «التقييمات», in the app and in the web admin's «التقارير والرسائل» group | Asked |

## 9. Before launch
Things that must be done before the site goes live (kept here so none is forgotten):
1. ~~WhatsApp code sign-in~~ Removed by Baianati on 2027-01-02: customers order with name and phone, no code. A profile belongs to the device, never to a phone number (`App\Shop\CustomerSession`).
2. **A lawyer approves the legal texts**: the privacy policy, the terms and conditions, and the loyalty points terms.
3. The host runs Laravel's scheduler (one cron line, `php artisan schedule:run` every minute), so `shop:prune` keeps the promised keeping periods.
4. The domain and the 301 redirect from theline.baianati.com (8.4, item 3).
5. Google Maps keys from the shop's own Google Cloud project, before home delivery is switched on.
6. Update the PHP packages that have security advisories (Composer blocks new packages until then): Livewire 4.4.x, egulias/email-validator 4.0.x, openspout 4.x (through Filament). Run the full tests after.
7. Confirm the opening hours with the shop and set them in «ساعات العمل» (today 09:00–02:00 every day, from the Instagram bio).
8. Run `php artisan push:keys` once on the server (HTTPS) and never again: new keys silence every customer's notifications.
9. Replace the test delivery bands (0–3 km 1 JOD, 3–7 km 2 JOD, on the local database since 2026-12-30) with the shop's real ones, or switch delivery off (8.2: OFF at launch).
