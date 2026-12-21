# ذا لاين كوفي هاوس — Admin Audit (Baianati Platform)

Read by Baianati on <date> from the shop admin (theline.baianati.com/admin), including the values inside every settings form. **This file is the source of truth for how the shop is set up and used today.**

How to fill it: replace every line in < > with what you read in the admin. Write "OFF" or "not used" when that is the answer; never leave a section empty. No customer names, phones or addresses in this file. See baianati-reference/jolion/source/admin-audit.md for a filled example.

## Shop
- Store type: <product store / other> · theme: <name>
- Store / branch location (delivery start point): <address and where the map pin is>
- Contact: <phone, WhatsApp, email, Instagram, Facebook, address>

## Ordering channels
| Channel | How it works today |
| --- | --- |
| Home delivery | <ON / OFF, and how it is priced> |
| Pickup from the branch | <ON / OFF, fee> |
| Table QR at sales units | <used or not; the table names and numbers seen in real orders, for example "table-5"> |
| Car / street sales unit | <used or not; any car orders seen> |

## Delivery pricing (Delivery management)
- Home delivery: <ON / OFF>
- Start point: <the store location>
- Bands:

| From km | To km | Price (JOD) | Fixed fee for band | Status |
| --- | --- | --- | --- | --- |
| <0> | <…> | <…> | <on / off> | <available / not> |

- Beyond the last band: <blocked / other>
- How the fee is charged: <flat fee for the whole band, or distance × price per km>

## Checkout options
| Option | State |
| --- | --- |
| Card payment | <ON / OFF; gateway configured or not, which one> |
| Visa on delivery / pickup | <ON / OFF> |
| Cash on delivery / pickup | <ON / OFF> |
| Per-person fee for QR orders | <ON / OFF and amount> |
| QR order pop-up text | <title and text, Arabic and English> |
| Checkout and order-page labels | <empty, or the texts> |

## Customer sign-in
- <how customers sign in today, for example name + phone + WhatsApp code>

## CliQ
- <ON / OFF> · Alias: <alias> · Account holder name: <full name, copied from the field>

## Storefront settings
- Brand colours: <primary, secondary>
- Call the waiter: <ON / OFF>
- QR welcome pop-up: <ON / OFF and its texts>
- Other content tabs: <what is filled in>

## Orders and operations
- Number of orders and since when: <…> · last 30 days: <orders, total>
- Channels seen in real orders: <delivery / pickup / table / car>
- Statuses used: <…>
- Live operations screen: <used, receiving switch, sound>
- Order detail (one order of each type opened): <what each shows>

## Catalog
- <number of products, product types, visible and hidden categories, option types used>

## Other modules
- Coupons: <none / list> · Reviews: <ON / OFF, count> · Banners: <count> · Contact messages: <count> · Reports used: <…>

## Not visible in this shop admin
- Sales units and tables (platform level): <table codes taken from real orders>
- WhatsApp sender for sign-in codes: platform level
- QR link format: /?table=…&source=qr, 30-minute table session
