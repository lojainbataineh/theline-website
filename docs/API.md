# The Line Coffee House — Dashboard app API (v1)

Baianati. The API for the shop team's dashboard app (Flutter, Android first). It does what the web live orders
screen (`/ops`) does, and it also saves the phone's push token. The app and `/ops` read open orders through the
same query (`App\Shop\LiveOrders`), so they always show the same orders.

- Base URL: `https://<shop domain>/api/v1`. Locally: `http://127.0.0.1:8000/api/v1`.
- Format: JSON. Send `Accept: application/json` on every request.
- Language: labels (`*_label`, item and option names, messages) are Arabic. Send `Accept-Language: en` for
  English. Any other value, or none, gives Arabic.
- Auth: Laravel Sanctum bearer tokens, one token per device: `Authorization: Bearer <token>`.
  Only team accounts (role `owner` or `staff`) can sign in. Roles follow the web admin (`/admin`) exactly:
  staff get the orders and the live screen (live, orders, shop status, waiter calls, push token); everything
  else is owner only (the menu, tables and QR cards, customers, contact messages, reports, settings), and the
  server answers staff there with `403` («هاي الميزة للمالك بس»), whatever the app shows. Tokens do not
  expire. They end on logout, or when the owner deletes the account in the web admin.
- Rate limits:
  - Sign-in: 10 requests a minute per IP, and 5 wrong passwords a minute per email and IP (then `429`).
  - Signed-in calls: 120 a minute per token.
- Times are ISO 8601 in Asia/Amman, for example `2026-12-22T21:42:05+03:00`.
- Money is a number in JOD with up to 2 decimals.

## Errors

| Status | When | Body |
|---|---|---|
| 401 | No token, or the token was revoked | `{"message": "Unauthenticated."}` |
| 403 | The account is no longer on the team, or an owner-only endpoint called by staff | `{"message": "..."}` |
| 404 | Unknown order, waiter call or category | `{"message": "..."}` |
| 409 | The order changed on another device (already accepted, already moved, or closed) | `{"message": "...", "order": {Order}}` |
| 422 | Validation | `{"message": "...", "errors": {"field": ["..."]}}` |
| 429 | Too many requests | `{"message": "..."}` |

On `409`, show the message and replace the card with the `order` in the answer. The server locks the order row
before every move, so two devices (two phones, or a phone and `/ops`) can never move one order twice. The stale
tap changes nothing and adds no history row.

## Order statuses

`pending` → `confirmed` → `processing` → `ready` → (`on_the_way`, delivery only) → `completed`.

- `cancelled` can be set from any open status, with a reason.
- The app never picks a status freely. Each order carries `next_status` (or `null`) and `can_cancel`.
- Show one main button labelled with `next_label`.

---

## Auth

### POST /auth/login

```json
{ "email": "team@example.com", "password": "…", "device_name": "Bar tablet" }
```

`201`:

```json
{
  "token": "12|Qm9…",
  "user": { "id": 3, "name": "Rami", "email": "team@example.com", "role": "staff", "role_label": "موظف", "locale": "ar" }
}
```

A wrong password, or an account that is not on the team, answers `422` with `errors.email`
(«البريد أو كلمة المرور غلط.» / "Wrong email or password.").

### POST /auth/logout

Revokes this device's token only. `204`. Call `DELETE /devices` first, so the phone stops getting pushes.

### GET /me

`200`: `{ "data": {User} }`. Use it when the app starts, to check the saved token.

### GET /guide-link?lang=ar|en

Staff and owner. Since 2026-12-30 the app no longer calls it: «دليل الاستخدام» opens the guide's PDF from the APK (`app/assets/guide/`) in the phone's PDF reader. The endpoint and the page stay for a link from the web. `lang` is optional (`ar` or `en`; default: the request's language); another value is `422`.

`200`: `{ "guide": "owner"|"staff", "url": "…/guide/owner?lang=ar&who=owner&expires=…&signature=…", "expires_in": 7200 }`

- The owner gets the owner's guide, staff the staff guide. The page is the site's own (`/guide/{guide}`, its own layout, ending with Baianati's credit line) and needs no web session: the link is signed and lasts two hours. Its images are signed links too.
- The owner's page has tabs to both guides; a staff link (`who=staff`) to the owner's guide is `403`. A changed, missing or expired signature is `403`: ask for a new link.
- The page is `noindex` and `Cache-Control: private, no-store`. The guides are the Markdown in `docs/user-guide/{ar,en}/{owner,staff}.md`, copied to `site/resources/guide/` by `docs/tools/make-user-guides.py`; a test fails when the copies differ.

---

## Side menu counts

### GET /counts

What is new in each section of the app's side menu, in one call: the numbers on the menu's badges. Any team account.
The keys are the app's section names, and each account gets its own sections only.

```json
{ "data": { "live": 2, "calls": 1, "messages": 3, "ratings": 1 } }
```

| Key | What it counts | Who gets it |
|---|---|---|
| `live` | New orders waiting for the team's answer (pending) | owner, staff |
| `calls` | Open waiter calls | owner, staff |
| `messages` | Unread customers' messages | owner only |
| `ratings` | Ratings waiting for a decision (pending) | owner only |

- Staff get `{ "live", "calls" }` and nothing else; the owner-only keys are left out, not sent as 0.
- A section with nothing new answers 0: the app shows no badge. A section that is not in the answer has no badge.
- The app asks with its present refresh (`/live`'s `poll_seconds`) and on each push, and once more right after the
  owner reads a message or decides a rating. Never ask on a faster loop of its own. The live orders' and the waiter
  calls' badges are drawn from `/live` itself, which is fresher.
- The web admin shows the same numbers as navigation badges (orders, ratings, customers' messages).

## Live screen

### GET /live

Everything the live screen shows, in one call. Ask again every `poll_seconds` (5) while the screen is open.

```json
{
  "receiving": true,
  "shop_status": {ShopStatus},
  "counts": { "pending": 1, "working": 2, "waiter_calls": 1 },
  "pending": [ {Order} ],
  "working": [ {Order} ],
  "waiter_calls": [ {WaiterCall} ],
  "poll_seconds": 5,
  "server_time": "2026-12-22T21:42:05+03:00"
}
```

- `shop_status` is the shop status (see "Shop status" below). Show it on top of the live screen; a change made on
  another device (another phone, `/ops` or the web admin) arrives with the next call.
- `receiving` stays for app builds from before the shop status: `true` while the status is open or busy.
- `pending` lists the orders waiting to be accepted, oldest first. Play the loud sound while it is not empty.
- `working` lists the other open orders (confirmed to on the way), oldest first.

### Order

A QR table order, the shop's main channel:

```json
{
  "id": 41,
  "number": 1007,
  "reference": "k3j9x0aq2m",
  "created_at": "2026-12-22T21:40:11+03:00",
  "age_minutes": 2,
  "status": "pending",
  "status_label": "قيد الانتظار",
  "next_status": "confirmed",
  "next_label": "قبول",
  "can_cancel": true,
  "channel": "table",
  "channel_label": "طلب على الطاولة",
  "place": "طاولة 7 (#7)",
  "sales_unit": { "id": 7, "name": "طاولة 7 (#7)", "label": "طاولة 7 (#7)", "table_code": "TABLE 7", "people": 2 },
  "customer": { "name": "Lina", "phone": "0790000000" },
  "payment": {
    "method": "cash", "method_label": "الدفع عند الاستلام",
    "status": "unpaid", "status_label": "الدفع عند الاستلام",
    "reference": null, "note": null, "receipt_url": null
  },
  "lines": [
    {
      "qty": 2, "name": "لاتيه", "name_ar": "لاتيه", "name_en": "Latte",
      "options": [ { "group": "إضافات", "name": "كراميل", "price": 0 } ],
      "options_text": "كراميل",
      "note": "سكر خفيف",
      "unit_price": 2.5, "total": 5
    }
  ],
  "notes": null,
  "prep_minutes": 5,
  "totals": { "subtotal": 5, "delivery_fee": 0, "person_fee": 1, "discount": 0, "total": 6 },
  "loyalty": null
}
```

Fields that depend on the order:

- **`channel`:** `delivery`, `pickup`, `table` or `street`.
  - `place` is `null` for pickup.
  - `sales_unit` is `null` unless the order came from a table or street QR. Its `people` is the people count
    for the per-person fee (`0` when there is none).
- **`totals.person_fee`:** the per-person fee of a QR table order (0.50 JOD a person today), already in `total`.
- **`address`** appears for delivery only: `building`, `street`, `apartment`, `floor`, `directions`,
  `distance_km`, `distance_estimated` (`true` when Google did not answer and the distance is the straight line × 1.3),
  `lat` and `lng` (the customer's pin, or `null` on older orders) and `map_url` (Google Maps: the pin, or a search
  for the address in Irbid). Delivery is off
  at launch.
- **`car`** appears for street orders only: `type` and `color`.
- **`history`** appears only in `GET /orders/{reference}` and in the answers to the order buttons. Each entry
  has `status`, `status_label`, `at`, `by` (the team member's name, or `null` for the customer) and `reason`
  (the cancel reason). From the order-times step it also has `kind` (`status`, or `time` for a −5 / +5 change,
  whose `status` stays the order's status), `minutes` (the minutes accepted with, or the change: `5` / `-5`) and
  `promised_at`. A time change's `status_label` reads «الوقت +5 د · الموعد الجديد 9:45 م».
- **`time`** (protocol Step 10, item 12; older apps ignore it and keep reading `prep_minutes`):
  ```json
  { "estimate_minutes": 21, "drive_minutes": 11, "accept_minutes": 21, "promised_at": "2026-12-29T18:45:00+03:00",
    "promised_clock": "6:45 م", "minutes_left": 12, "late": false, "can_change": true, "step": 5 }
  ```
  - `estimate_minutes`: worked out when the order was placed: the slowest item (an item without a time takes the
    «الوقت الافتراضي للمنتج» setting), the busy minutes, and for delivery the driving minutes (`drive_minutes`,
    from Google's Routes API, or the distance × «دقائق لكل كيلومتر») and the handover. `null` on older orders.
  - `accept_minutes`: the minutes the accept button starts from (the app's −5 / +5 change it before accepting).
  - `promised_at` / `promised_clock`: the time the customer sees (ready for table and pickup, arriving for
    delivery). Until accepted it is the order time + `estimate_minutes`.
  - `minutes_left` never goes below 0; `late` is `true` past the promised time while the shop still works on it.
  - `can_change`: the −5 / +5 buttons show (accepted and not yet handed over).
  - `prep_minutes` follows the team: the minutes accepted with, then each −5 / +5.
- **`payment.status`:** `unpaid`, `awaiting_review` (CliQ receipt uploaded), `paid` or `rejected`.
  - CliQ receipts are confirmed or rejected in the web admin (Orders → CliQ to review). The app only shows them.
  - CliQ is off today.
- **`loyalty`** (from the loyalty step): `null` while points are off and on orders placed before or without them.
  Otherwise `{ "points": 2, "state": "pending|added|none", "reward": null | { "name", "type", "points", "value" } }`.
  `points` were counted after offers and the reward, never on the per-person fee (nor delivery, unless the shop
  turns that on); `state` is `added` once the order is completed and `none` when it was cancelled.
  With «تبديل النقاط» it also carries `redeem`: `null` or `{ "points": 20, "discount": 5.0, "label": "خصم نقاط الولاء
  (20 نقطة)", "mode": "value|steps", "returned": false }` (`returned` once cancelled), and `balance`: the
  customer's points now, on `GET /orders/{order}` only (null in lists and for guests). `loyalty` is also present
  when only points were used. `totals.discount` stays the whole discount; `totals.points_discount` is the points
  part and `totals.other_discount` the rest.
- **`terms`** (from the legal-pages step): `{ "version": "2026-12-29", "accepted_at": "…" }`, the terms version the
  customer agreed to at checkout, or `null` on older orders. Older apps ignore it.
- **Lines** also carry `reward` (`true` on a free reward item, priced 0.00) and `list_price` (the price before an
  offer or a reward; `null` on older lines). `totals.discount` holds the reward's JOD discount.

### WaiterCall

```json
{
  "id": 9,
  "sales_unit": { "id": 7, "name": "طاولة 7 (#7)", "label": "طاولة 7 (#7)" },
  "note": "الفاتورة لو سمحت",
  "created_at": "2026-12-22T21:41:00+03:00",
  "age_minutes": 1
}
```

---

## Orders

`{order}` is the order's `reference`, not its number or id.

### GET /orders?status[]=…&channel=…&payment_method=…&from=…&until=…&search=…&page=…

Every order, newest first, 30 a page: the web admin's orders list (both roles). Filters, all optional:
`status[]` (one or more statuses), `channel` (`table`, `street`, `pickup`, `delivery`), `payment_method`,
`from` / `until` (`YYYY-MM-DD`, shop time) and `search` (reference, customer name or phone, or `#1020` /
`1020` for the order number). A bad value answers `422`.

```json
{
  "data": [ {Order} ],
  "links": { "first": "…", "last": "…", "prev": null, "next": "…" },
  "meta": { "current_page": 1, "last_page": 4, "per_page": 30, "total": 96 }
}
```

### GET /orders/today

Every order since midnight (shop time), newest first, in every status. For the "Today" tab.

```json
{
  "date": "2026-12-22",
  "summary": { "orders": 14, "cancelled": 1, "open": 3, "sales": 96.25 },
  "data": [ {Order} ]
}
```

`orders` and `sales` leave out cancelled orders.

### GET /orders/{order}

`200`: `{ "data": {Order with history} }`.

### POST /orders/{order}/accept

```json
{ "minutes": 15 }
```

Moves `pending` → `confirmed` and records who did it. `minutes` (optional, 0–240) is the time the team chose; the
customer is promised now + those minutes, and the history entry keeps them. Without a body (older app builds) the
order's `time.accept_minutes` is used. `200` `{ "data": {Order} }`, or `409`.

### POST /orders/{order}/time

```json
{ "change": 5 }
```

Moves an accepted order's promised time 5 minutes later (`5`) or sooner (`-5`); nothing else is accepted (`422`).
From a late order the step counts from now, and the time never goes before now. Writes a `kind: time` history entry,
and the customer's order page shows the new time within about 5 seconds. Staff may use it. `200` `{ "data": {Order} }`,
or `409` when the order can no longer change time (still pending, handed over or closed).

### POST /orders/{order}/status

```json
{ "status": "processing" }
```

- Allowed only when `status` equals the order's `next_status`.
- Any other move answers `409`, for example a skipped step, a step another device already made, or
  `on_the_way` for a table order.
- `pending` and `cancelled` are refused with `422`. Use accept and cancel instead.
- `200` `{ "data": {Order} }`.

### POST /orders/{order}/cancel

```json
{ "reason": "خلص الحليب" }
```

`reason` is required, 3–300 characters, and the customer sees it on the order page. `200` `{ "data": {Order} }`,
or `409` when the order is already closed.

### GET /orders/{order}/receipt

The CliQ receipt file (JPEG, PNG, WebP or PDF), sent with the bearer token. `404` when there is none.

---

## Shop status

One status for the whole shop, used by the storefront, `/ops`, the web admin and the app. Both roles can change it.

| Status | Customers | Storefront |
|---|---|---|
| `open` | Order as usual | Nothing extra |
| `busy` | Still order; the wait is longer by `extra_minutes` | A notice with the extra minutes on the menu, cart and checkout; the extra minutes are added to every preparation time shown and saved on the order (`prep_minutes`) |
| `paused` | Cannot order (the old switch turned off) | The closed bar; checkout is refused |

Busy ends by itself at `ends_at`. The server works the status out from `ends_at` every time it is read, so no
scheduled job is needed: after `ends_at`, every call answers `open`. `ends_at` is `null` when busy lasts until
someone changes it. Checkout reads the status again on the server before saving an order; if the extra wait
changed since the customer saw the page, the order is not saved and the customer sees the new time first.

Every change is recorded with who made it, where (`app`, `ops`, `admin`, `api` for the old switch) and when; the
web admin dashboard shows the latest changes.

### ShopStatus

```json
{
  "status": "busy",
  "accepts_orders": true,
  "takes_orders": true,
  "closed_by": null,
  "hours_open": true,
  "opens_at": null,
  "opens_label": null,
  "closes_at": "2026-12-27T02:00:00+03:00",
  "extra_minutes": 20,
  "ends_at": "2026-12-26T12:55:00+03:00",
  "changed_by": "The Line staff",
  "changed_at": "2026-12-26T11:55:00+03:00"
}
```

- `accepts_orders` is the team's switch only (not paused); older app builds read it, and `/live`'s `receiving`
  stays as before.
- Working hours (protocol Step 10, item 10): `takes_orders` says whether the site takes orders right now;
  `closed_by` is `"pause"` (the team's pause, which wins), `"hours"` (outside the weekly hours or inside the
  "stop before closing" minutes) or `null`. `hours_open` is whether the doors are open by the schedule (waiter calls
  follow it). While the hours close the shop, `opens_at` / `opens_label` («بنفتح بكرا الساعة 9:00 ص») say when it
  opens; `closes_at` is the end of today's hours while open.
- `extra_minutes` is `0` unless the status is `busy`.
- `changed_by` is the name of who made the last change; `null` for the value carried over from the old switch.
- Time left: `ends_at - server_time` (from `/live`); show it in whole minutes.

### GET /settings/status

`200`: `{ "data": {ShopStatus}, "server_time": "…" }`.

### PUT /settings/status

```json
{ "status": "busy", "extra_minutes": 20, "duration_minutes": 60 }
```

| Field | Rule |
|---|---|
| `status` | Required: `open`, `busy` or `paused` |
| `extra_minutes` | Required for `busy`: 10, 20, 30 or 45. Ignored otherwise |
| `duration_minutes` | For `busy`: 30, 60 or 120; leave out or send `null` for "until I turn it off". Ignored otherwise |

`200`: as `GET /settings/status`. `422` for any other value. Ask before `paused`: it closes ordering on the site.

### GET /settings/receiving and PUT /settings/receiving (older app builds)

Kept so installed APKs from before the shop status keep working.

- `GET` answers `{ "receiving": true }` while the status is open or busy.
- `PUT { "receiving": false }` sets `paused`.
- `PUT { "receiving": true }` sets `open` when the shop is paused, and leaves a busy shop busy.
- `200`: `{ "receiving": … }`. New builds use `/settings/status`.

---

## Admin tab: products and sales summary

The tab opens on the menu lists (categories); a list opens its own products. A product is in its own menu section
(`category_id`) and in every category it is linked to, as the platform allows: #87 Cheesecake Frappe is in Frappe
and in the hidden "offers", so it is listed (and counted) in both. Owner only (`403` for staff, as in the web
admin, where products and categories are owner only); names follow `Accept-Language`.

### GET /products/categories

The lists in the storefront menu's order (`sort`, then id; categories without an order last), hidden ones
included, with `visible: false`. Products in no category at all come
last as "Other products" (`id: null`) while there are any. `categories` is every category, for the product form.

```json
{
  "data": [
    {
      "id": 3, "name": "فرابيه", "name_ar": "فرابيه", "name_en": "Frappe", "visible": true,
      "image_url": "https://<shop domain>/images/categories/frappe.jpg",
      "products_count": 6, "available_count": 6, "hidden_count": 0
    },
    { "id": null, "name": "منتجات أخرى", "name_ar": "منتجات أخرى", "name_en": "Other products", "visible": true,
      "image_url": null, "products_count": 1, "available_count": 1, "hidden_count": 1 }
  ],
  "categories": [ { "id": 3, "name": "فرابيه" } ]
}
```

- `image_url`: the category's banner (menu section picture), or `null`.
- `available_count`: products with the "available" switch on. `hidden_count`: products off the menu
  (`listed_on_menu: false`).

### GET /products?category=…&search=…&page=…&per_page=…

With any of these, one page of products in item order (`sort`, then id), each in the product shape below plus
`category_ids` (every category it is in, its own section first; `[]` in none):

| Parameter | Meaning |
|---|---|
| `category` | A category id (hidden ones too), or `other` for the products in no category. Leave out for all |
| `search` | Part of the Arabic or English name, up to 100 characters |
| `page`, `per_page` | Page from 1; 1 to 100 a page, 30 by default |

```json
{
  "data": [ {product, "category_ids": [3, 129]} ],
  "links": { "first": "…", "last": "…", "prev": null, "next": "…" },
  "meta": { "current_page": 1, "last_page": 2, "per_page": 30, "total": 41 }
}
```

`422` for an unknown category or a bad page size. Without any of these parameters the answer is the full list
below, unchanged.

### GET /products (no parameters)

Every product once, under its own category, in the admin's category and item order. Categories without products
are left out of `data`. Products whose category no longer exists come last under "Other products". `categories`
lists every category, for the product form. Both roles.

```json
{
  "data": [
    {
      "id": 2,
      "name": "قهوة كلاسيكية",
      "products": [ {product} ]
    }
  ],
  "categories": [ { "id": 2, "name": "قهوة كلاسيكية" } ]
}
```

A product:

```json
{
  "id": 7, "name": "إسبريسو", "name_ar": "إسبريسو", "name_en": "Espresso",
  "description_ar": "شوت قهوة قوي ومركز", "description_en": "A strong, concentrated shot",
  "category_id": 2, "price": 2.0, "sale_price": null, "cost_price": null, "prep_time_min": 5,
  "calories": null, "allergens": [], "allergy_note_ar": null, "allergy_note_en": null,
  "image_url": "https://<shop domain>/images/products/espresso.webp", "has_image": true,
  "available": true, "listed_on_menu": true, "stock_qty": null,
  "option_groups": [
    {
      "id": 4, "name_ar": "السكر", "name_en": "Sugar", "type": "radio", "required": true,
      "values": [ { "id": 11, "name_ar": "بدون سكر (سادة)", "name_en": "No sugar", "price": 0.0 } ]
    }
  ]
}
```

- `name`: in the request's language. `image_url` falls back to the shop logo; `has_image` says whether the item
  has its own photo.
- `available`: the web admin's "available" switch. `false` means customers see the item but cannot order it.
- `listed_on_menu`: shown on `/menu`. Hidden but available items can still be ordered from their link.
- `stock_qty`: the stock counter; `null` means no limit.

The fields and limits below are the web admin's product form. Options have their own endpoint, below.

| Field | Rule |
|---|---|
| `name_ar`, `name_en` | Text, up to 255 characters. Required to add |
| `description_ar`, `description_en` | Text up to 2000 characters, or `null` |
| `category_id` | An existing category id, or `null` (on no menu section) |
| `price` | 0 to 999. Required to add |
| `sale_price` | 0 to 999, lower than `price`, or `null` |
| `cost_price` | 0 to 999, or `null`. For the reports' margin only |
| `prep_time_min` | 0 to 240, or `null` |
| `calories` | 0 to 5000, or `null` (protocol Step 10, item 33). Shown on the item sheet only when filled in |
| `allergens` | A list from `milk`, `eggs`, `nuts`, `peanuts`, `gluten`, `soy`, `sesame`, `fish`, `shellfish`, `mustard` (no repeats), or `[]` / `null` for none. Saved in that order. Shown only when some are set. Older app builds send neither field and nothing changes |
| `allergy_note_ar`, `allergy_note_en` | The optional free-text allergy note («ملاحظة الحساسية», e.g. «قد يحتوي على آثار مكسرات»), up to 300 characters each, or `null` / `""` to clear (trimmed; empty is saved as `null`). The item sheet shows it under «يحتوي على» in the site's language, the other language when that one is empty. Owner only, like every product field. A request without these keys leaves them as they are, so older app builds never erase them |
| `stock_qty` | 0 to 100000, or `null` for no limit |
| `available`, `listed_on_menu` | Boolean. Both `true` by default when adding |

### POST /products

Adds a product with the fields above. Its link name (slug) is made from `name_en` and kept unique. The product is
also linked to its category, as the web form does. `201`: `{ "data": {product} }`. `422` for a missing or bad field.

### PATCH /products/{id}

```json
{ "available": false }
{ "stock_qty": 5 }
{ "price": 3.25, "sale_price": null, "category_id": 4 }
```

Changes only the fields sent. Any other field (slug, sort and so on) is ignored. `422` for a bad value. `200`:

```json
{
  "data": {product, "category_ids": [3, 129]},
  "category_counts": [
    { "id": 3, "products_count": 6, "available_count": 5, "hidden_count": 0 },
    { "id": 129, "products_count": 1, "available_count": 0, "hidden_count": 0 }
  ]
}
```

`category_counts` holds the fresh counts of every list the product was or is in (`id: null` for "Other
products"), so the app updates its lists without reloading them.


Offer fields (protocol Step 10): `sale_starts_at` and `sale_ends_at` ("YYYY-MM-DD HH:MM", shop time, or `null` for always; the end must be after the start). Answers add `on_offer`: whether the sale price applies now.

### PUT /products/{id}/options

The item's options (sugar level, size, add-ons), with the web admin's options editor rules. The list sent replaces
the current one, in the order sent. A group or value sent with its `id` is changed in place; one without an `id` is
added; any current one left out is removed. Ids of another product are treated as new. Orders keep their own copy of
the chosen options, so past orders never change.

```json
{
  "groups": [
    {
      "id": 4, "name_ar": "السكر", "name_en": "Sugar", "type": "radio", "required": true,
      "values": [
        { "id": 11, "name_ar": "بدون سكر (سادة)", "name_en": "No sugar", "price": 0 },
        { "name_ar": "على الريحة", "name_en": "Light", "price": 0 }
      ]
    }
  ]
}
```

| Field | Rule |
|---|---|
| `groups` | Required, may be empty (no options). Up to 30 |
| `name_ar`, `name_en` | Required, up to 255 characters (group and value) |
| `type` | `radio` or `select` (one choice, circles or a list), `checkbox` (several) |
| `required` | Boolean, `false` when left out |
| `values` | At least 1, up to 50 per group |
| `price` | The value's extra price, 0 to 999 |

`200`: `{ "data": {product} }` with the saved `option_groups`. `422` for a bad field; nothing changes then.

### POST /products/{id}/image

`multipart/form-data` with `image`: a JPEG, PNG, WebP or GIF photo, up to 4 MB. The app resizes it to 640 px wide
first, as the web admin does. It is stored with the web admin's uploads. `200`: `{ "data": {product} }`.

### GET /reports/summary

Owner only (`403` for staff). The same numbers as the web admin's dashboard and reports (`App\Shop\SalesReport`):
cancelled orders are left out of sales.

```json
{
  "today": { "orders": 7, "sales": 18.5, "average": 2.64, "cancelled": 0 },
  "last_30_days": { "orders": 17, "sales": 50.0, "average": 2.94, "cancelled": 1 },
  "daily": [ { "date": "2026-11-24", "sales": 0 }, "… 30 days, oldest first, today last" ],
  "top_products": [ { "name": "إسبريسو", "qty": 6, "sales": 15.0 } ]
}
```

`top_products` holds the 5 best sellers of the last 30 days by quantity.

From the loyalty step, `today` and `last_30_days` also carry `offer_discounts` (sale prices: original price minus
paid price on the lines), `reward_discounts` (the value of points rewards used) and `rewards_used`. From «تبديل
النقاط» they also carry `points_discounts` (JOD), `points_redeemed` (points) and `points_orders`. Older apps
ignore them.

---

## Waiter calls

### GET /waiter-calls

`200`: `{ "data": [ {WaiterCall} ] }`, open calls only, newest first. Also included in `/live`.

### POST /waiter-calls/{id}/handle

Marks the call done and records who did it. `204`. Calling it again is harmless.

---

## Push token (Firebase Cloud Messaging)

### POST /devices

Call after sign-in, and whenever Firebase gives the app a new token.

```json
{ "token": "<FCM registration token>", "platform": "android", "device_name": "Bar tablet", "app_version": "1.0.0" }
```

- `platform` is `android` or `ios`. `device_name` (100) and `app_version` (20) are optional.
- One row is kept per token. If another account signs in on the same phone, the token moves to that account.
- `201` when new, `200` when updated: `{ "id": 4, "platform": "android" }`.
- Pushes are sent from Step 8 (see Pushes below).

### DELETE /devices

```json
{ "token": "<FCM registration token>" }
```

Removes the token from this account. `204`.

---

## Pushes (from Step 8)

The site sends a Firebase Cloud Messaging push to every device saved with `POST /devices` whose account is on
the team (`owner` or `staff`). It sends them after the customer's response, so the customer never waits for Firebase.

| `data.type` | When | Other `data` keys | Notification |
|---|---|---|---|
| `new_order` | An order is placed (any channel) | `order` (reference), `number` | «طلب جديد #1009», then the place · customer · total |
| `waiter_call` | A table asks for the waiter | `call` (id) | «نداء النادل», then the table and the note |
| `new_message` | A customer sends the contact form (not for a message dropped as spam). **Owners' devices only** | `message` (id) | «رسالة جديدة من سارة», then the start of the message |
| `new_rating` | A customer rates a completed order. **Owners' devices only** | `rating` (id) | «تقييم جديد ★★★★», then the order number · customer · the note |

- **Language:** texts follow the account's language (`users.locale`). In Arabic titles the order number sits in a
  left-to-right isolate, so it reads «#1009» and not «1009#».
- **Data only (protocol Step 8):** the message holds `data` alone, all strings: `type`, `title`, `body`, `channel`
  and the keys above, with Android priority HIGH and a 10-minute TTL. There is no Firebase `notification` payload:
  Android 16 mutes such notifications from the second on. The app shows each push itself
  (`app/lib/services/push.dart`), in a group of its own, so it rings with the app closed and the phone locked:

  | Type | Android channel | Sound (`res/raw`) |
  |---|---|---|
  | `new_order` | `theline_orders` | `theline_alarm` |
  | `waiter_call` | `theline_waiter` | `theline_waiter` (a softer three-note chime) |
  | `new_message`, `new_rating` | `theline_inbox` | `theline_inbox`: one short, soft two-note sound of about 1 second (`docs/tools/make-inbox-sound.py`), importance high, notification audio usage (not alarm). Owners only: staff devices never get these pushes |
  | `order_withdrawn` | `theline_quiet` | none: a customer cancelled before acceptance; it takes the place of that order's loud notification (protocol Step 10) |

  The app creates both channels on first start, at maximum importance with alarm audio usage. An app older than
  1.0.2 shows nothing for these pushes while it is closed: update the app and the site together.
- **Tapping the notification** opens the order (`new_order`; the order reference is the notification's payload),
  or the app on its live screen (`waiter_call`), or the section («رسائل العملاء» for `new_message`, «التقييمات» for
  `new_rating`; the payload is `section:messages` / `section:ratings`).
- **With the app open** no notification is shown: an inbox push plays the short sound once and refreshes the counts.
- **Dead tokens:** a token that Firebase reports as unregistered (404 or `UNREGISTERED`) is deleted. Other errors
  keep the token.
- **Credentials:** the server reads the service-account file from `FIREBASE_CREDENTIALS` in `.env`. When it is
  empty, no pushes are sent and everything else works.

## Customers' order notifications (Web Push, protocol Step 10, item 30)

Not part of the app's API; documented here so the whole notification picture is in one place.

- **Keys:** the site's own VAPID keys in `.env` (`VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, optional `VAPID_SUBJECT`,
  else `mailto:` the shop's email), made once by `php artisan push:keys`, which writes them without printing them
  and keeps keys already there (`--force` only for a site with none in use). Never change them on a live site.
- **Subscribe:** `POST /orders/{reference}/push` (web route, session and CSRF) with the browser's
  `PushSubscription.toJSON()` (`endpoint`, `keys.p256dh`, `keys.auth`). Only the order's own customer, only while
  the order is open (`422` otherwise, `404` for someone else's order), only an https address on a known push service
  (`fcm.googleapis.com`, `*.push.apple.com`, `*.push.services.mozilla.com`, `*.notify.windows.com`; `422` for any
  other). One row per browser (`push_subscriptions`, by the address' hash), kept with the customer and the page's
  language. Throttled to 10 a minute.
- **Sent** after the response, encrypted `aes128gcm` (RFC 8291) and signed with VAPID (RFC 8292), TTL 1 hour,
  urgency high, to every browser of the order's customer:

  | `type` | When | Body |
  |---|---|---|
  | `accepted` | The team accepts | «بيكون جاهز تقريباً الساعة 5:15 م» |
  | `ready` | The order is ready | per channel: table «بنجيبلك إياه عالطاولة هلأ», pickup «تفضّل استلمه من المحل», delivery «رح يطلع مع السائق بأقرب وقت», street «بنجيبلك إياه عالسيارة» |
  | `cancelled` | The shop cancels (never the customer's own cancel) | «السبب: …» |
  | `time` | The team moves the time −5 / +5 | «صار جاهز تقريباً الساعة …» |

  The payload is `{ title, body, url (the order page), tag ("order-<reference>"), type }`; `public/sw.js` shows it
  and opens the order on a tap. A `404` / `410` answer deletes the subscription; other errors keep it. Without keys
  nothing is sent and the team's action works as before.

---

## Categories (owner)

The app's «التصنيفات» screen in the admin tab. Every endpoint is owner only: staff get `403` («هاي الميزة للمالك
بس.»), with nothing changed, and the app hides the screen and the «+ فئة جديدة» button from them. The fields,
rules and messages are the web admin's (`App\Shop\CategoryRules`, used by both), and the policy is the same
(`CategoryPolicy`). The menu reads categories on every request (there is no menu cache), so a change shows in
the web admin and on `/menu` at once. A category shows on the menu only while it is visible and has a menu item.

### Category
```json
{
  "id": 3, "name": "فرابيه", "name_ar": "فرابيه", "name_en": "Frappe", "slug": "frappe",
  "visible": true, "sort": 3, "home_sort": 7,
  "image_url": "https://example.test/images/uploads/categories/abc.jpg", "image_tab_url": null,
  "products_count": 6, "can_delete": false
}
```
- `name` is in the request's language. `products_count` counts the products whose section this is.
- `can_delete` is false while any product is in the category (as its section or linked to it).

### GET /categories
Every category in menu order (`sort`, then id; those without an order last), hidden ones included:
`{ "data": [Category], "next_sort": 11 }`. `next_sort` is the order a new category gets (last).

### POST /categories
JSON `{ name_ar, name_en, slug, visible?, sort?, home_sort? }`. `201`: `{ "data": Category }`.
- `name_ar`, `name_en`: required, up to 255, unique («في فئة اسمها بالعربي «…». اختار اسم ثاني.»).
- `slug`: required, letters, numbers, `-` and `_` only, unique. The app fills it from the English name.
- `visible`: defaults to true. `sort`, `home_sort`: whole numbers 0–65535; an empty `sort` means last.

### PATCH /categories/{id}
The same fields, each optional; only those sent change. The category's own names do not count as taken.
`200`: `{ "data": Category }`.

### PUT /categories/{id}/visibility
`{ "visible": false }` (the «ظاهر بالمنيو» switch). `200`: `{ "data": Category }`.

### POST /categories/{id}/image
`multipart/form-data` with `slot` (`image`: the menu section picture, up to 4 MB; `image_tab`: the tab icon, up
to 2 MB) and `image` (JPEG, PNG, WebP or GIF). The app takes it from the camera or the gallery and resizes it
first (640 px and 160 px wide, as the web admin does). `200`: `{ "data": Category }`.

### DELETE /categories/{id}
`204` when the category is empty. With products: `422` and
`{"message": "ما بينحذف تصنيف فيه منتجات. انقل منتجاته أو أخفيه."}`; nothing is deleted.

---

## Admin sections (owner)

The app's drawer (☰) lists the web admin's sections. Every endpoint here is owner only: staff get `403`
(«هاي الميزة للمالك بس») even if they call it directly. Each one keeps the web admin's rules.

### Tables and QR cards

`SalesUnit`:

```json
{
  "id": 4, "kind": "table", "kind_label": "طاولة", "number": 7, "code": "TABLE 7", "name": "TABLE 7",
  "label": "طاولة 7 (#7)", "active": true,
  "qr_url": "https://…/?table=TABLE+7&source=qr", "qr_svg_url": "https://…/api/v1/sales-units/4/qr",
  "orders_count": 31, "can_delete": false
}
```

- `GET /sales-units`: every unit, tables first, by number.
- `POST /sales-units` `{ "kind": "table" | "street", "number": 1–999, "active": true }`: the code, name and QR link
  follow the kind and number. The same kind and number twice answers `422` on `number`. Answers `201`.
- `PATCH /sales-units/{id}`: any of `kind`, `number`, `active`. Changing kind or number moves the QR link.
- `DELETE /sales-units/{id}`: `204`. A unit with orders answers `409` ("switch it off instead").
- `GET /sales-units/{id}/qr`: the QR code as `image/svg+xml`, the same one the web admin shows and prints. With
  `?format=rows`: `{ "url": "…", "rows": ["0011…", …] }`, one string per row (`1` = dark), quiet zone included, for
  the app to draw.

### Customers

Read only, as on the web.

- `GET /customers?search=…&page=…`: 30 a page, by last order. Each row:
  `{ "id", "name", "phone", "orders_count", "orders_total", "last_order_at", "since" }`. `search` matches name or
  phone.
- `GET /customers/{id}`: the same row plus `orders` (the last 20, `{Order}`).

### Contact messages

- `GET /contact-messages?unread=1&replied=1&page=…`: 30 a page. Order: unread first, then the read ones, then the
  replied ones last; newest first in each. `unread=1` keeps the unread ones, `replied=1` the replied ones.
  `{ "unread": 2, "replied": 1, "data": [ {row} ], "meta": {…} }`, where a row is
  `{ "id", "name", "first_name", "email", "phone", "message", "read", "replied", "replied_at", "replied_via", "whatsapp_url", "mailto_url", "created_at" }`.
  - `whatsapp_url`: `https://wa.me/9627XXXXXXXX?text=…` (the number as `App\Shop\WhatsApp` writes it: 962, no
    leading 0; the text is a short greeting with the first name, in the message's language), or `null` without a phone.
  - `mailto_url`: `mailto:…?subject=…` with the subject "رد من ذا لاين | Reply from The Line", or `null` without an email.
  - `replied_via`: `whatsapp`, `email` or `null`.
- `POST /contact-messages/{id}/read`: marks it read (the app calls it when the owner opens the message); answers the message.
- `POST /contact-messages/{id}/replied` `{ "via": "whatsapp|email" }`: the owner says the reply was sent; sets
  `replied_at`, `replied_via` and, if it was unread, `read_at`. Answers the message. `422` for another `via`.
  **Nothing is ever sent by the site or the app**: the app opens `whatsapp_url` or `mailto_url`, the owner writes and
  sends there, the app then asks «هل تم الرد؟» and calls this only on yes.
- `DELETE /contact-messages/{id}`: `204`.

### Ratings (protocol Step 10)
`GET /ratings` (`low=1`: 1 and 2 stars only; `stars`: 1 to 5), the pending ones first and then all the others
(newest first in each), read only: `stars`, `low`, `reasons`
(labels), `comment`, `status` (`pending|approved|hidden`), `status_label`, `public_name` (the first name the site
shows), `created_at` and `order` (`number`, `reference`, `customer_name`, `customer_phone`). `status=pending|approved|hidden`
filters by tab. The answer also has `last_30_days` (`average` or `null`, `count`, `low`) and `counts`
(`{ "all", "pending", "approved", "hidden" }`). Customers rate a completed order once, on its page.

`PUT /ratings/{id}/status` `{ "status": "approved|hidden|pending" }`: «موافقة ونشر» shows the rating on «نبذة عنا»
(first name only, never the phone), «إخفاء» keeps it in the admin only. Answers `{ "data": {row}, "counts" }`. New
ratings are `pending`; who changed it and when are saved. «نبذة عنا» reads the approved ratings on every request
(no cache) and lists the 6 approved last, the one approved last first: an approval shows at once, even for an old
rating, and a hidden rating is gone at once.

### Branches («فروعنا»)
`GET /branches` (in the shop's order): `{ "data": [ { "id", "name_ar", "name_en", "name", "address_ar", "address_en",
"hours_ar", "hours_en", "phone", "map_url", "image_url", "sort", "active" } ] }`.
`POST /branches` (`201`) and `PATCH /branches/{id}`: `name_ar` (≤ 120) and `address_ar` (≤ 200) required;
`name_en`, `address_en`, `hours_ar/en` (≤ 120), `phone` (≤ 20, digits, + and spaces), `map_url` (optional, a full
`https://` link as Google Maps shares it, ≤ 500), `sort`, `active`. `PUT /branches/{id}/active` `{ "active": false }`: the row's switch (off = not on the
site). `POST /branches/{id}/image` (multipart `image`, ≤ 4 MB). `DELETE /branches/{id}`.

### Loyalty points (FEATURE-REVIEW item 13)

Every route below except the customer's read needs an owner whose team account has **«إدارة نقاط الولاء»**
(`users.manage_loyalty`, off by default; the owner turns it on per account in the web admin's Users page; staff
never hold it). Anyone else gets `403`. `/me` and every team user carry `manage_loyalty` (missing on older sites:
read it as `false`). Points are a ledger: the balance is always the sum of its rows, which are never edited.

- `GET /loyalty/settings`: `{ "data": { "loyalty": { "enabled", "earn": { "amount", "points" }, "include_delivery" } },
  "example": "5.00 د.أ ← 1 نقطة · …", "delivery_enabled": false }`.
- `PUT /loyalty/settings`: the same `data` shape. `amount` 0.10–1000 JOD, `points` 1–1000. Answers like GET.
  A change applies to new orders only: each order keeps the rule it was placed under.
- «تبديل النقاط» (BRIEF 8.17) in the same `loyalty` object, all optional in a PUT (an older build that leaves them out
  changes nothing of them): `"rewards_enabled": true`, `"redeem": { "enabled": false, "mode": "value|steps",
  "value": { "points": 1, "jod": 0.25 }, "steps": [ { "points": 20, "kind": "amount|percent", "amount": 2,
  "percent": null, "max": null } ], "min_points": null, "max_share": null }`. `value.points` 1–1000, `value.jod`
  0.001–100; a step's `points` 1–100000 and distinct, `amount` 0.05–1000, `percent` 1–100 with `max` 0.05–1000
  required; `min_points` 1–100000 or null; `max_share` 1–100 or null; the steps way needs a step when switched on.
  Errors come on the dotted key (`loyalty.redeem.steps.0.max`). GET also answers `redeem_example`, `redeem_costs`
  (`[ { "label", "text", "warn" } ]`) and `redeem_warn` (text or null). Every save is logged with `source: app`.
- `POST /loyalty/redeem-preview` `{ "earn_amount", "earn_points", "mode", "value_points", "value_jod", "steps" }`
  (any left out = saved value): `{ "data": { "example", "costs", "warn" } }` for the values being typed; saves nothing.
- `GET /loyalty/example?amount=5&points=1`: `{ "data": { "text": "…" } }`, the example line for 5, 9.60, 12.50 and
  30 JOD, counted as orders are.
- `GET /loyalty/rewards`: in order. `{ "data": [ {Reward} ], "types": [ { "value", "label" } ] }`. `free_delivery`
  is in `types` only while home delivery is on.
- `{Reward}`: `{ "id", "type": "discount|free_item|free_delivery", "type_label", "points", "name_ar", "name_en",
  "text_ar", "text_en", "discount_jod", "product_id", "product_name", "ends_on": "2027-01-31", "per_customer_limit",
  "active", "ended", "sort", "image_url", "times_used", "can_delete" }`.
- `GET /loyalty/products`: items a free item may be (available and listed): `[ { "id", "name", "price" } ]`.
- `POST /loyalty/rewards` (`201`) and `PATCH /loyalty/rewards/{id}`: the fields of `{Reward}` that are not computed.
  `discount_jod` is needed for `discount` (0.05–1000, two decimals); `product_id` for `free_item`;
  `per_customer_limit` and `ends_on` are optional.
- `PUT /loyalty/rewards/{id}/active` `{ "active": false }`: the row's quick switch.
- `PUT /loyalty/rewards/order` `{ "ids": [3, 1, 2] }`: the new order.
- `POST /loyalty/rewards/{id}/image` (multipart `image`, ≤ 4 MB).
- `DELETE /loyalty/rewards/{id}`: `204`; `409` when an order used it (switch it off instead).
- `GET /customers/{id}/loyalty` (any owner): `{ "data": { "balance", "pending", "can_adjust", "history": [ { "id",
  "type": "earn|reserve|spend|release|reverse|adjust", "type_label", "points", "order_number", "reason", "by",
  "at" } ] } }`. `pending` is the points of the customer's open orders.
- `GET /loyalty/adjustments` («سجل التعديلات»): manual changes, newest first, 30 a page: `{ "data": [ { "id",
  "points", "reason", "by", "at", "customer": { "id", "name", "phone" } } ], "meta" }`. Page 1 also carries
  `setting_changes` («سجل تغييرات الإعدادات», the last 30): `[ { "id", "by", "source": "admin|app", "at",
  "changes": [ { "key", "from", "to" } ] } ]`.
- `GET /loyalty/balances?q=` («نقاط ولاء العملاء»): customers with a points record, highest balance first, 30 a page:
  `{ "data": [ { "id", "name", "phone", "balance", "last_at" } ], "meta" }`; `q` searches the name or phone.
- `POST /customers/{id}/loyalty/adjust` `{ "points": -5, "reason": "…", "key": "<uuid v4>" }`: a manual change,
  with the permission. `points` ≠ 0, `reason` required (≤ 300). The same `key` twice counts once. A change may not
  take the balance below zero (`422`).

### Settings

`{group}` is one of the web admin's settings pages. `GET /settings/{group}` answers
`{ "group": "…", "data": { … } }`. `PUT /settings/{group}` takes the same `data` shape (every field of the page),
saves it with the web page's own tidying and cross-field checks, and answers the saved values. Errors are `422`
on the field path (for example `payments.cliq.alias`). Any other group answers `404`.

| Group | Fields (web admin limits) |
|---|---|
| `payments` | `payments.cash.enabled`, `payments.visa_on_delivery.enabled`, `payments.cliq.enabled` (booleans; at least one on), `payments.cliq.alias` (≤ 40) and `payments.cliq.account_name` (≤ 150), both required while CliQ is on. Online card stays off (no gateway). |
| `storefront` | `sales_units.call_waiter`, `sales_units.per_person_fee` (0–20), `sales_units.order_popup.title.ar/en` (≤ 120), `sales_units.order_popup.text.ar/en` and `sales_units.per_person_note.ar/en` (≤ 500; empty = the site's own wording), `contact.phone`, `contact.whatsapp` (URL), `contact.email`, `contact.instagram`, `contact.facebook` (URLs, optional), `contact.address.ar/en`, `contact.hours.ar/en`. |
| `content_header` | «القائمة العلوية»: `content.header.branches_link` (boolean) and `content.header.nav_home|nav_menu|nav_order_ways|nav_about|nav_branches|nav_contact.ar/en` (≤ 40). |
| `content_home` | `content.home.menu_h.ar/en` (≤ 80), `menu_teaser` (≤ 240), `full_menu` (≤ 40). |
| `content_about` | «نبذة عنا»: `content.about.show_ratings` (boolean), `title`, `headline`, `kicker`, `menu_h`, `ratings_h` (≤ 80), `intro` (≤ 600), `menu_l` (≤ 240), `cta` (≤ 40), each `.ar/en`. |
| `content_branches` | `content.branches.title.ar/en` (≤ 80), `intro` (≤ 300). |
| `content_footer` | `content.footer.line.ar/en` (≤ 80), `rights` (≤ 120). |
| `content_legal` | «الشروط والأحكام»: `content.legal.terms.ar/en` and `content.legal.privacy.ar/en` (≤ 20000), plain text: `## title {#id}` starts a section, `- ` a point. A text equal to the automatic one is saved empty (stays automatic); changed terms set `legal.terms_version` to today. |
| `delivery` | `delivery.enabled`, `pickup.enabled`, `delivery.bands` (`[{ "from", "to", "fee" }]`, in order, not overlapping; at least one band to switch delivery on), `delivery.min_order` (optional, JOD 0–100; empty or 0 is saved as `null` = no minimum; counts the items' total after offers, before the fee and rewards; delivery orders only), `delivery.origin.lat/lng`, `delivery.origin.address`. The map pin (`contact.map`) follows the origin. Bands with a gap, or a first band that does not start at 0, are saved; `GET` and `PUT` then also answer `warnings`: `["تنبيه: العناوين بين 3 و5 كم لن يتوفر لها توصيل."]` (in the request's language; the key is absent when there is none). |
| `hours` | «ساعات العمل» (protocol Step 10, item 10): `hours.days`, always 7 rows `{ "day": "sat"…"fri", "open": bool, "from": "HH:MM", "until": "HH:MM" }` (the end may be before the start: it runs past midnight, Asia/Amman), and `hours.stop_before_minutes` (whole minutes 0–180, today 0). Today 09:00–02:00 every day (Instagram bio, not confirmed by the shop). |
| `times` | «أوقات الطلبات» (protocol Step 10, item 12): `times.item_minutes` (whole minutes 0–120, today 5), `times.minutes_per_km` (0.5–15, today 3), `times.handover_minutes` (whole minutes 0–60, today 5). |

The app never changes a value the owner did not edit: it sends the page's current values back with the edits.
The `content_*` groups also answer `defaults`: `{ "content.about.intro.ar": "…" }`, the site's own wording (for
`content_legal`, the automatic texts). The app opens each empty box filled with it; a text sent back equal to it (or
empty) is saved empty and keeps following the site's wording.

## Admin panel (owner)

The app opens the Filament web admin (`/admin`) full screen in a WebView. There is no API endpoint for it: the owner
signs in on Filament's own login page with email and password **every time** the panel opens. The app's API token
never reaches the web admin, and signing in or out of the panel does not touch the app's sign-in, its token or the
push device (`POST /devices`).

The single-use login link (`POST /admin/login-link`, `POST /admin/app-login`) and its table `admin_login_links` were
removed (migration `2026_12_26_135141_drop_admin_login_links_table`). Both addresses now answer `404`.

### The app's WebView
- Its user agent ends with `TheLineDashboard`. The site uses that mark only to switch on the stricter in-app rules
  below; a computer browser keeps the normal Filament login.
- Before each opening: cookies, web storage and the cache are cleared, then `/admin/login` loads.
- On close (X, back from the first page) and when the app closes: a `POST /admin/logout` from the page with its
  CSRF token (Filament's own logout), then cookies, web storage, the cache and form data are cleared. If Android
  kills the app first, the next opening clears everything and the site's idle limit ends the session.
- Android autofill is switched off while the panel is open (`theline/autofill` channel) and back on after;
  the WebView saves no form data.
- Choosing a photo, the camera, printing and switching apps do nothing to the session.

### In-app rules on the site
- **Login page** (`App\Filament\Pages\Auth\Login`): no «تذكرني»; `autocomplete="off"` on the email and
  `new-password` on the password, so the browser neither offers nor saves it; a show-password button. A computer
  browser keeps «تذكرني» and `current-password`.
- **15 minutes without use** (`App\Http\Middleware\AdminAppSession`, on the panel and on Livewire requests): a page
  load, a field change or an action is use; a `wire:poll` refresh (the orders table, the dashboard widgets) is not.
  After 15 minutes the session is logged out and the page goes to `/admin/login`, which shows «خلصت الجلسة». The
  app also counts touches and typing, and after 15 minutes loads the login page itself.
- **Wrong attempts** (everywhere): Filament's limit of 5 a minute per IP, plus 5 wrong passwords per email and IP in
  15 minutes. A wrong password and an unknown email get the same message («البريد الإلكتروني أو كلمة المرور مش
  صحيحين.»); over the limit: «محاولات دخول كثير» — «استنّى :minutes دقيقة وجرّب كمان مرة.»

## Typical app flow

1. Sign in: `POST /auth/login`, keep the token in secure storage, then `POST /devices`.
2. Live screen: `GET /live` every `poll_seconds`. Play the sound while `counts.pending > 0`.
3. Buttons: accept; `status` with `next_status`; or cancel with a reason. On `409`, show the message and use
   the order in the answer.
4. Waiter call: `POST /waiter-calls/{id}/handle`.
5. Shop status: `PUT /settings/status` (open, busy with extra minutes and duration, or paused).
6. Admin tab: `GET /products/categories`; a list: `GET /products?category=<id or other>&page=1` and the next
   pages while scrolling; search all lists: `GET /products?search=…`. The switch: `PATCH /products/{id}`, then
   put `category_counts` on the list cards.
7. Admin panel (owner): no API call. The WebView opens `/admin/login` clean, the owner signs in there, and closing
   the panel logs out of the web admin only.
   Categories (owner): `GET /categories`; add with `POST /categories` (then `POST /categories/{id}/image` for each
   picture), edit with `PATCH`, the switch with `PUT /categories/{id}/visibility`, and `DELETE` (show the `422`
   message as it comes).
8. Sign out: `DELETE /devices`, then `POST /auth/logout`, then clear the WebView cookies.
