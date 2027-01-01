# Feature review — The Line Coffee House

Prepared by Baianati on 28 Dec 2026 (protocol Step 9). Nothing is built in this step. Each gap has its evidence, why it matters for this shop, its size and what it needs. Classes: **must** (blocks launch, breaks parity, or loses orders or money), **should**, **nice**. Everything is weighed against the shop's real numbers: 11 online orders and 105.50 JOD in the last 30 days, 67 of 69 orders from table QR codes (source/admin-audit.md).

Sizes: XS (under an hour), S (a day or less), M (two or three days), L (a week or more, or waits on an outside account).

## What exists today (from the code and docs)
Storefront in Arabic and English on the platform's paths; menu, item sheet and cart with the platform's UX; Option C home page; checkout for table QR (per-person fee, people count, call the waiter), pickup, street units and delivery (built, OFF); cash, with Visa on delivery and CliQ built and OFF; orders with statuses and history; customer tracking, live on every page; live orders screen with the order bell and the waiter chime; shop status open / busy / paused; Filament admin with every module the shop uses, roles owner and staff; reports; Sanctum API; Flutter staff app with every admin module, data-only pushes on their own channels; Google Maps distance (key in .env); Baianati's credit line; the shop's own error pages.

Works in development only: **customer sign-in** (name and phone, refused in production until the WhatsApp code exists).

## Must

| # | Gap | Evidence | Why it matters here | Size | Needs |
|---|---|---|---|---|---|
| 1 | **WhatsApp code sign-in** | `Checkout::signIn` refuses outside local and test builds; audit: every order is placed by a customer signed in with a WhatsApp code | Without it no customer can order on the live site: zero orders | L | A WhatsApp Business (Cloud API) sender and its message template; Baianati owns it (BRIEF 8.4) |
| 2 | **Wrong WhatsApp number in links** | `config/shop.php` `https://wa.me/9620798109090` (copied from the platform): the extra 0 after 962 | The floating button and footer link open a number that does not exist | XS | Nothing |
| 3 | **Launch: hosting, domain, HTTPS, redirect** | Not deployed; BRIEF 8.4 default | The printed table QR codes point at theline.baianati.com: without a 301 that keeps `?table=…&source=qr` every table stops ordering. HTTPS is needed for "use my location" and notifications | M | Domain, hosting, the redirect on the platform side; production `.env` (Firebase file, Google keys limited to the new domain) |
| 4 | **Order rating** ("rate your order") | Audit: order reviews ON, 2 reviews; platform-features "rate your order" pop-up; nothing in the code | Parity: a module the shop has and customers used | S | Nothing |
| 5 | **Privacy page under Jordan's data protection law** | Privacy text is the platform template; the site keeps names, phones, orders, push tokens and, with delivery, a location pin | Jordan's Personal Data Protection Law No. 24 of 2023 is in force; the page should say what is kept, why, for how long, and how to ask for deletion | S | The text; a lawyer's look is wise |

## Should

| # | Gap | Evidence | Why it matters here | Size | Needs |
|---|---|---|---|---|---|
| 6 | **Working hours, automatic open and close** | Instagram bio 9 am – 2 am; ordering opens and closes only by hand today | An order sent at 3 am waits for nobody | S | The real hours and last-order time from the shop |
| 7 | **Customer cancels before acceptance** | Only the team can cancel | A guest who ordered by mistake has to call or wave | S | Nothing |
| 8 | **Contact form spam guard** | Audit: 8 contact messages, all spam or marketing | The inbox fills with junk | XS | Nothing (honeypot field) |
| 9 | **Self-hosted fonts and their licence** | Layouts load Google Fonts; Option C delivered its own font files | Faster first paint; confirm the package fonts may be used on the shop's domain | S | Font licence from the UI designer |
| 10 | **"Order again"** | Not built | Regulars order the same drink at the table; one tap fills the cart at today's prices | S | Nothing |
| 11 | **Offers with a struck-through price** | Hidden "offers" category on the platform; sale price unused; a 1 JOD Spanish latte day on Instagram | The shop runs one-day offers; today they cannot show on the menu | S–M | Nothing |
| 12 | **Backups and error alerts on the server** | Not set up (no server yet) | A lost database loses every order and customer | S | The hosting |

## Nice

| # | Gap | Evidence | Why later | Size |
|---|---|---|---|---|
| 13 | Loyalty points | Brochure feature; not on this shop | 11 orders a month: too few to earn on yet | M |
| 14 | Add to home screen and customer notifications (Web Push) | Not built | Table guests see the live status already | M |
| 15 | Calories and allergens (optional per item) | Not built | Shown only where the shop fills them in | S |
| 16 | Coupons | Platform module; none set up | The shop never used them | M |
| 17 | Visitors on the dashboard | Platform dashboard shows visitors | Useful, not needed to run the shop | S |
| 18 | Manual order and order import in the admin | Platform has them; no use in the audit | Unused | M |
| 19 | The shop's own character on the tracking page | JO LION has one | A nice touch for later | M |

## Questions outside the code
1. **JoFotara (e-invoicing).** Since April 2025 e-invoicing through JoFotara is mandatory for VAT-registered businesses, B2C included. If The Line is VAT-registered, its accountant should say whether online orders need an invoice from this site or whether the café's own POS issues them.
2. **Hours.** The real opening hours and last-order time (needed for 6).
3. **WhatsApp sender.** Who owns the WhatsApp Business account that sends the sign-in codes (needed for 1).

## Decisions
- 2026-12-28: item 1 (WhatsApp code sign-in) deferred by Baianati («اجل فقره الكود والواتساب»). It stays a must before launch: production refuses sign-in until it exists.
- 2027-01-02: item 1 dropped by Baianati: no WhatsApp code for now. Customers order with name and phone in production too; a profile belongs to the device (a cookie), so a typed phone number never opens another customer's orders or points.

- 2026-12-28: Baianati picked 2, 4, 5, 7, 8, 10 and 11 for protocol Step 10 («موافق بلش»). Built the same day (BRIEF 8.11).
- 2026-12-29: item 13 (loyalty points) asked for by Baianati as points by amount paid, off at launch. Built on branch `loyalty` (BRIEF 8.12).
- 2026-12-30: items 6 (working hours), 15 (calories and allergens) and 14 (home screen and Web Push) asked for by Baianati as protocol Step 10 items 10, 33 and 30. Built on branch `step10-rest` (BRIEF 8.16). The hours start at 09:00–02:00 every day from the Instagram bio, not confirmed by the shop (question 2 below stays open).

## Build order
2 → 8 → 4 → 7 → 5 → 6 (when the hours come) → 10 → 11 → 1 (when the sender exists) → 3 and 12 (launch).
