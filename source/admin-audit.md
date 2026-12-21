# ذا لاين كوفي هاوس — Admin Audit (Baianati Platform)

Read by Baianati on 21 Dec 2026 from the shop admin (theline.baianati.com/admin), including the values inside every settings form. Read-only: nothing was saved, switched, accepted or cancelled. **This file is the source of truth for how the shop is set up and used today.**

No customer names, phones or addresses in this file.

## Shop
- Store type: product store · channel: theline · tenant id 1 (customer accounts are stored as phone.<number>@tenant-1.local) · theme: not shown in this admin
- Store / branch location (delivery start point): address field "GVJC+723 مجمع عمان, Irbid, Jordan"; map pin at 32.538234, 35.865936 (Irbid). The contact address text is "شارع المدينة المنورة, Irbid" (both AR and EN fields)
- Contact: phone 0798109090 (navbar and contact page) · WhatsApp https://wa.me/9620798109090 (footer link and floating WhatsApp button, ON) · email thelinecoffeehouse@gmail.com (contact info; the terms and privacy pages say info@thelinecoffeehouse.com) · Instagram https://www.instagram.com/thelinecoffeehouse/ · Facebook https://www.facebook.com/profile.php?id=100085071737576 · no second phone

## Ordering channels
| Channel | How it works today |
| --- | --- |
| Home delivery | Switch ON, but **no distance bands are set**, so the checkout blocks every delivery (the admin says "No ranges yet — add at least one band or delivery will be blocked"). No delivery order exists. In practice: **not used** |
| Pickup from the branch | ON, no fee. Only 2 real pickup orders (Jun and Jul 2026), both cancelled, one with the note "Test flow". In practice: **not used** by customers |
| Table QR at sales units | **The only channel in use**: 67 of 69 orders. Each table is its own sales unit. The order shows "Table: TABLE <n>" and "Sale unit: TABLE <n>", with the note "[وحدة البيع: طاولة <n> (#<n>)]". A table order is saved with delivery method "Pickup at branch" plus the table. Tables seen in orders: 1, 2, 3, 4, 6, 9, 10, 11, 12, 13, 15, 16, 18, 19, 20, 21, 22 (highest: 22) |
| Car / street sales unit | Not used: no car orders seen. The platform supports it (car type, colour and hint labels exist at checkout; "Street Sale Unit" appears in the review filters) |

## Delivery pricing (Delivery management)
- Home delivery: ON (switch), but with 0 bands delivery is blocked at checkout
- Start point: the store location above (pin 32.538234, 35.865936)
- Bands: none (one empty row in the form, never saved)

| From km | To km | Price (JOD) | Fixed fee for band | Status |
| --- | --- | --- | --- | --- |
| — | — | — | — | no bands set |

- Beyond the last band: blocked (with no bands, every distance is blocked)
- How the fee is charged: not applicable (no bands). The platform offers "fixed fee for the whole band" or "distance × price per km" per band

## Checkout options
| Option | State |
| --- | --- |
| Card payment | OFF; no gateway configured (gateway form empty, PayTabs selected by default only). Gateways offered: PayTabs (Madfoatcom), MEPS (Jordan PayTabs), Network International (MPGS) |
| Visa on delivery / pickup | OFF |
| Cash on delivery / pickup | ON (all 69 orders are "Cash on delivery") |
| Home delivery (checkout switch) | ON (see delivery: blocked, no bands) |
| Per-person fee for QR orders | **ON, 0.50 JOD per person.** Seen in real orders, for example subtotal 9.00 → total 10.00 (2 people) and 4.00 → 4.50 (1 person) |
| QR order pop-up text | All four fields empty (title EN/AR, message EN/AR), so the platform's default texts are shown. Checkout explanation EN/AR: empty |
| Checkout and order-page labels | All empty (cart title, car type / colour / hint, map search placeholder), so platform defaults are used |

## Customer sign-in
- Every order, table QR orders included, is placed by a signed-in customer: name + phone, then a one-time code sent by WhatsApp ("أدخل اسمك ورقم هاتفك، ثم اضغط «إرسال الرمز» لاستلام رمز التحقق عبر واتساب"). Simple name + phone + OTP mode is ON. The account is created automatically (phone.<number>@tenant-1.local). 72 customers.

## CliQ
- OFF · Alias: empty · Account holder name: empty (nothing set). No CliQ payments.

## Storefront settings
- Brand colours: primary #f084aa (pink), secondary #295560 (dark teal), both changed from the platform defaults
- Call the waiter: **ON**, and used: requests seen from tables 9, 19 and 22 on the live operations screen and in notifications
- QR welcome pop-up: OFF (title "أهلاً بك" / "Welcome", button "متابعة" / "Continue")
- Other content tabs filled in: site title and tagline "ذا لاين كوفي هاوس" / "The Line Coffee House"; navbar logo text "ذا لاين" / "THE LINE", phone, branches link ON; branches page texts; search page title; footer links; terms and privacy pages (AR and EN); home about section (title "ذا لاين كوفي هاوس" / "THE LINE COFFEE HOUSE", CTA #contact); about page (3 paragraphs, 4 features, 4 stats: 1 branch, 100 customers, 300+ "meals daily", 4+ years; image is an Unsplash stock photo); contact info

## Orders and operations
- Number of orders and since when: 69 since 21 Jun 2026 (50 completed, 14 cancelled, 4 pending, 1 ready); 576.50 JOD in all, 511.50 JOD without cancelled · last 30 days (dashboard): 11 orders, 105.50 JOD, average 9.59 JOD, 11 buyers
- Channels seen in real orders: table (67); pickup (2, both cancelled, one a test); no delivery, no car
- Statuses used: Pending ("New order — pending"), Ready, Completed, Cancelled. Also available but not seen: Confirmed, Processing ("Preparing"), On the way. Most orders are moved to Completed
- Live operations screen ("Process Management"): Live, "Accepting orders" switch (ON), sound bell, 4 active orders. Each card: order number, age, customer, table, payment method, items with options and prices, sales-unit note, total, buttons Accept order / Cancel Order / Order details. A "Call Waiter requests" panel lists table calls with "Resolve request"
- Order detail (one of each type found): table order (PS20261216-0432) shows date, status steps, payment method, delivery method "Pickup at branch", table, sale unit, notes, customer name / phone / email, items with options, subtotal, grand total (with the per-person fee), Back, Print. Pickup order (PS20260711-0001, PS20260623-0001) shows the same, with "Shipping Address" = the store location and no table. No delivery or car order exists to open
- Orders list: filter by status, customer and table; Import, Export CSV, Export Excel, Create. Orders board: same list with items and an inline status select

## Catalog
- 89 products, all "simple" type; 87 active, 2 disabled (#88 كود ريد and #89 بوم بوم, cold drinks, out of stock). Prep time 5 minutes on every product; no cost or sale prices. 12 categories: 10 visible (Classic Coffee, Specilized Coffee, Frappe, Milkshakes, Mojito, Cold drink, Hot Drinks, Desserts, Hookah, Latte Bar) and 2 hidden (offers, Croissant). One product (#1 لاتيه) has no category in the export. Option types used: checkbox (Extra's: hazelnut / caramel / vanilla, free), select (sugar level; Red Bull or G +0.50; energy-drink type), multiselect (flavours +0.50 each; tea extras). Exported to source/products.xlsx (21 Dec 2026)

## Other modules
- Coupons: none · Reviews: order reviews ON, 2 reviews (both 5 stars, sales-unit orders) · Banners: 0 · Filters: 6 platform defaults, all inactive · Contact messages: 8, all spam or marketing · Reports used: sales, customers, products (no cost price, so the margin shows 100%) · Notifications: 200 (115 order pending, 41 order completed, plus call-waiter requests)

## Not visible in this shop admin
- Sales units and tables (platform level): table codes from real orders are "TABLE <n>" with sale unit "طاولة <n> (#<n>)", tables 1–22 (5, 7, 8, 14 and 17 not seen in orders)
- WhatsApp sender for sign-in codes: platform level
- QR link format: /?table=…&source=qr, 30-minute table session
