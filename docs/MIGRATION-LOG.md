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
