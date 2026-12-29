# The Line Coffee House — Design Direction

Prepared by Baianati, 21 Dec 2026 (Step 4). Story scenes: `docs/STORYBOARD.md` and `data/scenes.json`. Prototype: `prototype/`.

## 1. Direction in one line
A Jordanian street café in Irbid that does coffee and hookah until 2 am: a black wordmark crossed by a line, red and green from the Instagram lockup, warm paper and concrete grey, real photos. The ordering screens keep Baianati Platform's UX (`baianati-reference/platform-ux.md`); only the look changes.

**Decision (Baianati project manager, Step 4):** the brand is the **Instagram lockup**, "THE" in red, "LINE" in black, "HOOKAH & COFFEE" in green, crossed by a red / black / white / green line. It replaces the plan in BRIEF 8.2 to keep the admin pink (#F084AA) and teal (#295560) as accents. The Arabic website logo «ذا لاين» stays the Arabic wordmark for places that need Arabic lettering (app icon text, print). Ready-made "about" texts from the old site are not used anywhere (see STORYBOARD copy rules).

## 2. Logo
| Use | File | Notes |
|---|---|---|
| Header, footer, QR pop-up | Inline SVG in `prototype/shop.js` (`LOGO`) | A **stand-in drawing** of the Instagram lockup, set in Archivo Black. "LINE" follows `currentColor`, so it is black on light and white on the dark footer (the shop's own photos use a white version). |
| Favicon (prototype) | `prototype/img/icon.jpg` | The 150 px Instagram avatar. |
| Arabic wordmark | `assets/brand/logo.png` | 8334 px PNG on white; kept for the app icon and print. |

We have no vector file of the Instagram lockup; the only copy is the 150 px avatar. Before launch the shop's designer should send the SVG or PDF. Until then the stand-in keeps the same parts and colours. Clear space: the height of "THE" on every side. Minimum width: 120 px.

## 3. Colour
Measured from `assets/brand/instagram-profile.jpg` (Python reading the pixels) and the website logo. The red measured #D4122E and the green measured #478067; the green is small and blurred toward the grey background in a 150 px image. Both match the Jordanian flag colours that the crossing line also uses, so the tokens use those values.

| Token | Value | Use | Contrast |
|---|---|---|---|
| `ink` | #141212 | Text, LINE, dark story scenes, active tab | 16.7:1 on paper |
| `paper` | #F4F2EE | Page background (warm off-white) | — |
| `white` | #FFFFFF | Cards, sheets | — |
| `concrete` | #C8C8C8 | Borders, the Instagram lockup's grey | ink on it 11.2:1 |
| `stone` | #66615C | Secondary text | 5.5:1 on paper, 6.1:1 on white |
| `line` | #E3DFD8 | Hairlines | — |
| `red` | #CE1126 | Primary buttons, cart bar, prices on light, progress bar | white on red 5.6:1; red text on paper 5.0:1 |
| `red-deep` | #A50E1F | Hover, error text, links | 7.0:1 on paper |
| `green` | #007A3D | Table bar, selected choices, done steps, totals | white on green 5.5:1; green text on paper 4.9:1 |
| `green-soft` | #E4F1E9 | Signed-in note | green text on it 4.7:1 |

Rules: red is for actions (one red button per view), green is for "chosen / your table / done". Never red and green side by side as two buttons. Every text pair above passes WCAG AA.

## 4. Type
Free Google Fonts (the platform's Loew Next Arabic is a paid font; BRIEF 8.2).
- **Archivo Black** for Latin display: heavy, wide capitals close to "LINE" in the lockup.
- **Alexandria** (400 / 600 / 700 / 800) for all Arabic, and for Latin body text: a geometric Arabic with a heavy cut that matches the rounded heavy «ذا لاين» wordmark. One family covers both scripts in running text.
- Display headings use `"Archivo Black", "Alexandria"`: Latin glyphs come from Archivo, Arabic falls through to Alexandria 800.

| Style | Size | Line height |
|---|---|---|
| `d-xl` (story hero) | clamp(46px, 8vw, 104px) | 1.02 Latin, 1.2 Arabic |
| `d-l` (scene titles) | clamp(34px, 5vw, 64px) | same |
| `d-m` (page titles, sheets) | clamp(24px, 3vw, 34px) | same |
| Section title (menu) | clamp(22px, 2.6vw, 28px), 800 | 1.2 |
| Lead | clamp(16px, 1.5vw, 19px) | 1.6 |
| Body | 16px | 1.6 |
| Small, hints | 13–13.5px | 1.45 |

## 5. Shapes and spacing
- Gutter 20 px on phones, 6 vw on desktop. Max content width 1240 px.
- Radius: 14 px cards, 22 px sheets, pill (999 px) buttons, chips and tabs.
- **The line motif:** a thin red diagonal (rotated 35°) beside page titles and in the story hero, and a red / black / green rule over the menu teaser. Use it once per view, never as a pattern.

## 6. Components
- **Buttons:** primary (red fill, white text), outline (2 px current colour), sizes 48 / 40 / 34 px high; at least 44 px tap height where alone.
- **Header** (all pages): fixed, 64 px on phones and 72 px on desktop, paper at 94 % with blur and a hairline. Logo, nav (desktop), EN / ع, cart with count, call button (menu, checkout) or "Order now" (home). A 3 px red progress bar under it on the home page.
- **Table bar** (QR session): 52 px, green, under the header: «طاولة 7 (#7)», the 30-minute timer «ينتهي الوقت خلال: …», and a white «استدعاء النادل» button.
- **Category tab bar** (menu): sticky under header + table bar; pills with a 34 px round category photo and the name, "All" first; active pill is ink with a red ring on the photo. Arrows on desktop.
- **Menu section:** title, count («7 منتجات»), round chevron that collapses the list.
- **Menu row:** white card, photo 118 × full height on the start side, name, two-line description, price, round red "+" or the − n + stepper.
- **Item sheet:** bottom sheet on phones, 560 px centred dialog on desktop; 16:9 photo, name, description, red price with prep time, option groups in bordered boxes with green radio and checkbox marks, the note row, sticky footer with quantity and «إضافة الصنف • price».
- **Cart bar:** red pill at the bottom, «عرض السلة», white count bubble, total.
- **Checkout:** step bar (red current, green done), white cards, radio cards with a red border when chosen, summary card with the per-person rows in a dashed block and a green total.
- **Toast:** ink pill above the cart bar.

## 7. Photography
- Products: the shop's own studio shots (white background, the lockup on the cup). Prototype copies are cut at the bottom-right to drop a small sparkle mark (`prototype/tools/build-images.py`); originals in `assets/` are untouched.
- Story: the shop's café photo (`home-about-bg.jpg`, the only real photo of the place we have) for the dark scenes; product shots on the light "studio" stage with `mix-blend-mode: multiply`, so white melts into the paper.
- Not used: the Unsplash stock photos (`about-image.jpg`, `contact-hero-unsplash.jpg`).

## 8. Motion
- Story: GSAP ScrollTrigger drives one number (story position in beats), smoothed with a lerp of 0.38. Scenes cross-fade over 0.6 beat; text panels fade and rise 48 px; posters push, float or tilt while there is no video. Numbers live in `data/scenes.json`.
- Videos (when the UI package arrives): H.264 MP4, at most 1280 px wide (720 px for phones), no audio, short keyframe interval, loaded whole as a Blob so scrubbing works without HTTP Range.
- Dialogs and sheets: **CSS only** (`sheet-in`, `sheet-up`, 0.32 s, ease-out). GSAP never touches a `<dialog>`.
- Small feedback: the cart count pops (GSAP, 0.15 s); the cart bar slides up 0.25 s; section collapse 0.3 s.
- `prefers-reduced-motion`, slow connections (Save-Data, 2G / 3G), weak devices and `?static`: the story becomes still scenes stacked on the page; no scrubbing, no transitions.

## 9. Accessibility
Arabic first (RTL), English second (LTR) with the EN / ع switch. Focus ring 2 px red. All tap targets 44 px or more. Numbers inside Arabic text are isolated (`<bdi>` or LRI / PDI) so "#7" and "V60" keep their order. Contrast as in section 3.

## 10. Baianati's credit line (protocol Step 10b)
"Powered by" and Baianati's logo on one row, the very last thing on every page and app screen. Baianati's credit, not the shop's brand: the look approved for JO LION on 2026-12-25, the same for every shop.

| | Website, team screens, admin | App |
|---|---|---|
| Logo | 100 × 38 px | 100 × 38 |
| Words | "Powered by", 13 px, left of the logo in both languages, 8 px apart | 12, paper |
| Height | 52 px with its padding | 48, with 20 above and 2 below |
| Tap area | at least 44 px high, words and logo together | 48 high |

- No background, box or border. On dark (the footer, the team screens, the error pages, the app): `baianati-white.png`, the dark grey letters white and the purple as it is. On light (the print page): `baianati.png`, the original colours. The web admin carries both and shows the one for its light or dark theme.
- Clear of everything: the footer gets room under it for the cart bar; below 346 px wide it moves aside for the WhatsApp button.
- Opens https://baianati.com in a new tab, or in the phone's browser from the app. Not printed on receipts.
- Files: `assets/baianati/baianati-wordmark.png` is the company's published file (214 × 82 px). `docs/tools/baianati-logo.py` makes the two site files at three times that size; never edit them by hand. An official SVG or white version replaces them as soon as there is one.
- Code: `site/resources/views/components/powered-by.blade.php` (`on` = dark, light or auto), `app/lib/widgets/powered_by.dart`.

## 11. Order stage pictures (protocol Step 10, item 12)
- One picture per stage of an order, shown on the customer's order page between the time and the steps:
  - `received.svg`: a ticket with a green tick;
  - `preparing.svg`: a coffee machine with steam;
  - `ready.svg`: a cup on a tray;
  - `on-the-way.svg`: a delivery scooter (delivery only);
  - `delivered.svg`: a cup with a red heart;
  - `cancelled.svg`: a spilled cup with a red cross;
  - `empty.svg`: an empty cup, for «طلباتي» with no orders.
- Style: simple line drawings, 4 px ink (#141212) strokes with round ends, on a paper (#F4F2EE) disc; red (#CE1126) and green (#007A3D) only for one accent each. They sit on the dark Option C cards as light medallions, 168 px square.
- Files live in `site/public/images/stages/`. Swap a file to change a picture: no code change. The page takes the first of `.svg`, `.webp` or `.png` with the stage's name; a missing file shows the logo (`brand-mark.png`).
- The picture floats gently (3.2 s up and down) while the order is open; still with `prefers-reduced-motion`. Its box has a fixed size, so the page never jumps when it changes.

### Replacing them later with a character
If the shop gets a character (protocol Step 10's character rule):
1. Look at the logo first and describe its style in words: the thin crossing line, the clean wordmark, the flat red and green on ink and paper.
2. Draw in that style with three flat brand colours (ink, red, green on paper); no gradients, no outlines thicker than the logo's.
3. A grown-up character with a job (a barista), never cute: no big eyes, no baby proportions.
4. One file per pose, named as the stages above, so the swap needs no code. Never redraw approved art to add something small: lay it over.
5. If a flag is ever added, lay it over as exact shapes in the flag's own colours, never redrawn by hand.

