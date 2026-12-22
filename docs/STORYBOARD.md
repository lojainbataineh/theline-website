# The Line Coffee House — Home Page Storyboard

Prepared by Baianati, 21 Dec 2026 (Step 4). Look and motion: `docs/DESIGN.md`. Data: `data/scenes.json`. Prototype: `prototype/index.html`.

> The final scenes, videos, timings and motion come ready in the external UI package (`incoming-ui/`, CLAUDE.md "External home-page UI"). This storyboard is the stand-in story with poster images. The page renders from `data/scenes.json`, so a package becomes a data mapping, not a rewrite.

## How the page works
One long scroll over a **sticky full-screen stage**. Each scene has a poster (later a video that moves frame by frame with the scroll); the next scene **cross-fades** in; a **text panel** slides in. A thin **red progress bar** under the header shows how far the story has gone. After the last scene, a short **menu teaser** (category circles) leads to the separate menu page. The menu, item sheet, cart bar and checkout are not part of the story: they are `menu.html` and `checkout.html`, with the platform's UX, and share one cart with the story.

### Scroll budget
1 beat = 29 % of the screen height (same as JO LION). 47 beats in all.

| # | Scene (id) | Theme | Beats | Panel visible |
|---|---|---|---|---|
| 1 | Welcome (`welcome`) | dark | 0 – 7 | 0 – 4 |
| 2 | Specialty coffee (`brew`) | studio | 7 – 13 | 8 – 12 (caption) |
| 3 | Build your latte (`build`) | studio | 13 – 22 | 13 – 21 |
| 4 | Your latte (`latte`) | studio | 22 – 29 | 23 – 28.5 |
| 5 | The Line Mojito (`mojito`) | studio | 29 – 35 | 30 – 34.5 |
| 6 | Hookah (`hookah`) | studio | 35 – 41 | 36 – 40.5 |
| 7 | At your table, or to go (`your-way`) | dark | 41 – 47 | 42 – end |
| → | Menu teaser | page | after 47 | normal page |

Header (always on top): logo · nav (Home, Build your latte, Menu, How to order) · EN / ع · cart with count · **Order now** · progress bar.

### Copy rules
- Arabic first (RTL), English second. Short, warm, a little Jordanian, as on the shop's Instagram.
- Only facts from the sources: items, descriptions, options and prep time from `data/menu.json`; address, hours (Instagram bio: 9 am – 2 am) and channels from `docs/BRIEF.md`.
- **No ready-made "about" text** from the old site (the "نؤمن في The Line…" paragraphs, the feature bullets and the stats): Baianati's project manager decided to drop them (Step 4).
- No prices written into copy: prices on screen are read live from the menu, so a price change never leaves a wrong number in a sentence.
- The shop's own line «منورنا» (printed on every cup) is the opening word and the footer line.

### Options check (before planning "build your X")
Only these items have options (`data/menu.json`): 12 of the 13 Latte Bar drinks (free Extras: Hazelnut, Caramel, Vanilla), Turkish Coffee (required sugar), the 16 Mojito-section drinks (optional With Red Bull / With G, +0.50), Red Bull (required type and flavours), Tea and Green Tea (free Extras). Burger-style "toppings" do not exist, so the build scene uses the Latte Bar's real Extras plus real desserts.

---

## Scene 1 — Welcome (dark)
**Poster:** the shop's own photo: a hand holding a chocolate-rimmed drink, a croissant on the wooden table, the white lockup in the corner (`img/scene/cafe.jpg`). **Clip idea for the package:** a slow push-in across the table.

**Panel (start side, large):**
- AR — H1: «منورنا» · accent: «قهوة وأراجيل في إربد» · text: «على شارع المدينة المنورة، من 9 الصبح لـ 2 بالليل. اطلب من طاولتك أو استلم من المحل.»
- EN — H1: "Welcome in." · accent: "Coffee & hookah in Irbid." · text: "On Al-Madina Al-Munawara St, 9 am to 2 am. Order from your table or pick up at the counter."
- Cue: «↓ انزل وشوف» / "↓ Scroll down"

| Button | Goes to |
|---|---|
| «اطلب الآن» / "Order now" (primary) | Channel sheet (at your table / pickup) → menu |
| «شوف المنيو» / "See the menu" (outline) | `menu.html` |

## Scene 2 — Specialty coffee (studio)
**Poster:** #35 V60 studio shot. **Clip idea:** a slow pour over a V60.

**Caption:**
- AR: «قهوة مختصة» — «بنحضّرها على طلبك بالـV60 والفرنش برس والكيميكس والآيروبرس، بحوالي 5 دقائق.»
- EN: "Specialty coffee" — "V60, French Press, Chemex and AeroPress — brewed when you order, in about 5 minutes."

| Button | Goes to |
|---|---|
| «شوف القهوة المختصة» / "See specialty coffee" (outline) | `menu.html#cat-2` (Specialty Coffee) |

## Scene 3 — Build your latte (studio)
**Poster:** #7 Spanish Latte. **Clip idea:** the drink built layer by layer: milk, espresso, then a syrup ribbon.

**Panel:** «ركّب لاتيهك» / "Build your latte", subtitle «لاتيه الإسباني — 3.00 د.أ» (live from the menu).

| Choice (AR / EN) | Real source | Price |
|---|---|---|
| «إضافات»: «بندق» · «كراميل» · «فانيلا» / Extras: Hazelnut · Caramel · Vanilla (any) | #7 option group 7 (checkbox, optional) | +0.00 each |
| «تيراميسو» / Tiramisu | #54 | +3.00 |
| «تشيزكيك» / Cheesecake | #25 | +3.50 |

Running total under the list. Button «كمّل ↓» / "Continue ↓" → scene 4.

## Scene 4 — Your latte (studio)
**Poster:** #7 again, tilting. **Panel:** name and description from the menu («إسبريسو، حليب مبخر، وحليب مكثف محلى»), the choices from scene 3 (e.g. «مع كراميل + تيراميسو»), live price, quantity − 1 +.

| Button | Goes to |
|---|---|
| «أضف للسلة» / "Add to bag" (primary) | Adds the latte with its Extras, and each dessert, to the shared cart; toast «تم إضافة المنتج إلى السلة!» |
| «عدّل» / "Customize" (outline) | Back to scene 3 |

## Scene 5 — The Line Mojito (studio)
**Poster:** #71 The Line Mojito. **Clip idea:** ice, mint and soda poured into the branded cup.

- AR: «موهيتو ذا لاين» — «ليمون طازج ونعناع وصودا وشراب الموهيتو. وبدك طاقة؟ زيده مع ريد بول أو مع جي.»
- EN: "The Line Mojito" — "Fresh lime, mint, soda and mojito syrup. Need a boost? Add Red Bull or G."

| Button | Goes to |
|---|---|
| «أضف موهيتو ذا لاين» / "Add The Line Mojito" (primary) | Item sheet for #71 (optional With Red Bull / With G, +0.50) |
| «كل الموهيتو والسموذي» / "All mojitos & smoothies" (outline) | `menu.html#cat-5` |

## Scene 6 — Hookah (studio)
**Poster:** the Hookah category photo (Nakhla two apples). **Clip idea:** coals placed on the head, a slow orbit around the glass base.

- AR: «أرجيلتك جاهزة» — «تفاحتين نخلة ومزايا، علكة بالقرفة، ليمون ونعنع، مستكة، روبي كراش ولوف — وإذا خلص الراس، اطلب راس جديد.»
- EN: "Your hookah's ready" — "Two Apples Nakhla and Mazaya, Gum with Cinnamon, Lemon with Mint, Mastic, Ruby Crush and Love — and when the head is done, order a new one."

| Button | Goes to |
|---|---|
| «شوف نكهات الأرجيلة» / "See hookah flavours" (primary) | `menu.html#cat-9` |

## Scene 7 — At your table, or to go (dark)
**Poster:** the café photo again. **Clip idea:** a table with the QR card, then a cup handed over the counter.

**Panel:** «على طاولتك أو من المحل» / "At your table, or to go", with the shop's real channels (BRIEF §4, §8):

| Card (AR / EN) | Line under it | Tap → |
|---|---|---|
| «على طاولتك» / "At your table" | «امسح الـQR على طاولتك، واستدعِ النادل من نفس الصفحة. 0.50 د.أ عن كل شخص.» (fee read from the settings) | Outside a table session: explains the QR, with a demo link. Inside one (`?table=…&source=qr`): «طاولتك جاهزة — طاولة 7 (#7)» → menu |
| «استلام من المحل» / "Pickup" | «شارع المدينة المنورة، إربد — بدون رسوم» | Remembers pickup → menu |

Home delivery is **not shown**: it is OFF at launch (no distance bands, BRIEF 8.2). When the shop adds bands and switches it on, a third card «توصيل للبيت» appears from the same setting. Street (car) units are not on the home page; the checkout asks for car type and colour only when a car-unit link is opened (parity).

---

## After the story
Menu teaser: «المنيو» with the 10 category circles (each opens `menu.html#cat-<id>`) and «شوف المنيو كامل». The floating cart bar shows on the home page too while the cart has items. Footer: logo, «منورنا», address, hours, phone, email, Instagram, Facebook, WhatsApp.
