# The Line Coffee House — Dashboard app API (v1)

Baianati. The API for the shop team's dashboard app (Flutter, Android first). It does what the web live orders
screen (`/ops`) does, and it also saves the phone's push token. The app and `/ops` read open orders through the
same query (`App\Shop\LiveOrders`), so they always show the same orders.

- Base URL: `https://<shop domain>/api/v1`. Locally: `http://127.0.0.1:8000/api/v1`.
- Format: JSON. Send `Accept: application/json` on every request.
- Language: labels (`*_label`, item and option names, messages) are Arabic. Send `Accept-Language: en` for
  English. Any other value, or none, gives Arabic.
- Auth: Laravel Sanctum bearer tokens, one token per device: `Authorization: Bearer <token>`.
  Only team accounts (role `owner` or `staff`) can sign in, and both roles have the same API. Tokens do not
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
| 403 | The account is no longer on the team | `{"message": "..."}` |
| 404 | Unknown order or waiter call | `{"message": "..."}` |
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

---

## Live screen

### GET /live

Everything the live screen shows, in one call. Ask again every `poll_seconds` (5) while the screen is open.

```json
{
  "receiving": true,
  "counts": { "pending": 1, "working": 2, "waiter_calls": 1 },
  "pending": [ {Order} ],
  "working": [ {Order} ],
  "waiter_calls": [ {WaiterCall} ],
  "poll_seconds": 5,
  "server_time": "2026-12-22T21:42:05+03:00"
}
```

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
  "totals": { "subtotal": 5, "delivery_fee": 0, "person_fee": 1, "discount": 0, "total": 6 }
}
```

Fields that depend on the order:

- **`channel`:** `delivery`, `pickup`, `table` or `street`.
  - `place` is `null` for pickup.
  - `sales_unit` is `null` unless the order came from a table or street QR. Its `people` is the people count
    for the per-person fee (`0` when there is none).
- **`totals.person_fee`:** the per-person fee of a QR table order (0.50 JOD a person today), already in `total`.
- **`address`** appears for delivery only: `building`, `street`, `apartment`, `floor`, `directions`,
  `distance_km` and `map_url` (Google Maps: the pin, or a search for the address in Irbid). Delivery is off
  at launch.
- **`car`** appears for street orders only: `type` and `color`.
- **`history`** appears only in `GET /orders/{reference}` and in the answers to the order buttons. Each entry
  has `status`, `status_label`, `at`, `by` (the team member's name, or `null` for the customer) and `reason`
  (the cancel reason).
- **`payment.status`:** `unpaid`, `awaiting_review` (CliQ receipt uploaded), `paid` or `rejected`.
  - CliQ receipts are confirmed or rejected in the web admin (Orders → CliQ to review). The app only shows them.
  - CliQ is off today.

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

No body. Moves `pending` → `confirmed` and records who did it. `200` `{ "data": {Order} }`, or `409`.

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

## Receiving orders switch

### GET /settings/receiving

`200`: `{ "receiving": true }`.

### PUT /settings/receiving

```json
{ "receiving": false }
```

`false` closes ordering on the site: customers see the closed bar and checkout is refused. Both roles can use it,
as on the web live screen. `200`: `{ "receiving": false }`.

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

- **Language:** texts follow the account's language (`users.locale`). In Arabic titles the order number sits in a
  left-to-right isolate, so it reads «#1009» and not «1009#».
- **Android delivery:** each push is high priority with a 10-minute TTL.
  - It uses the channel `theline_orders` with the sound `theline_alarm` (`res/raw/theline_alarm`), so it rings
    with the app closed and the phone locked.
  - The app creates that channel on first start, at maximum importance with alarm audio usage.
- **Tapping the notification** opens the order (`new_order`), or the app on its live screen (`waiter_call`).
- **Dead tokens:** a token that Firebase reports as unregistered (404 or `UNREGISTERED`) is deleted. Other errors
  keep the token.
- **Credentials:** the server reads the service-account file from `FIREBASE_CREDENTIALS` in `.env`. When it is
  empty, no pushes are sent and everything else works.

---

## Typical app flow

1. Sign in: `POST /auth/login`, keep the token in secure storage, then `POST /devices`.
2. Live screen: `GET /live` every `poll_seconds`. Play the sound while `counts.pending > 0`.
3. Buttons: accept; `status` with `next_status`; or cancel with a reason. On `409`, show the message and use
   the order in the answer.
4. Waiter call: `POST /waiter-calls/{id}/handle`.
5. Switch: `PUT /settings/receiving`.
6. Sign out: `DELETE /devices`, then `POST /auth/logout`.
