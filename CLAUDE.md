# ذا لاين كوفي هاوس — Standalone Website (Baianati)

This is the project folder for ذا لاين كوفي هاوس, and the whole project is built inside it. baianati-reference/ holds Baianati's reference material: read it, never change it.

## Goal
Move the shop ذا لاين كوفي هاوس from Baianati Platform (https://theline.baianati.com) to its own website and hosting, with an Android APK dashboard app for the shop team. The new site keeps everything the shop uses today, looks better than the current one, and tells the brand's story with a scroll-driven home page. The result must match the finished JO LION migration in baianati-reference/jolion, in this shop's brand.
Shop name: ذا لاين كوفي هاوس · short name: theline · current store: https://theline.baianati.com · Instagram: https://www.instagram.com/thelinecoffeehouse/

## How we talk
- Talk with me in Arabic (Jordanian is fine), and ask your questions in Arabic.
- Write all documents, code, comments and commit messages in English.
- I am new to Claude Code. Explain what you do in simple Arabic, briefly.

## Work rules
- We work one step at a time. Do only what the current prompt asks; never start the next step on your own.
- Never invent menu items or prices. For everything else, follow the sections below.
- Never place an order, send a message or submit a form on theline.baianati.com. It is the live shop, and every order reaches it. Read it to understand how it works; never act on it.
- Never ask me for a password and never type one yourself. When a site needs a sign-in, open it in a visible browser window and let me sign in.
- Never write passwords, API keys or tokens into files, except .env. Key files live outside this folder, in the folder baianati-secrets\theline in my user folder, and never go into git.
- This computer is a Mac (recorded in the log's Step 1). Install any software a step needs yourself (Homebrew first) and record it in the log.
- Where an earlier step chose a tool that runs on any server over a macOS-only one (PHP GD instead of sips), keep it: the site must deploy on its own.
- Documents and code are Baianati's work: use the company name "Baianati", never a personal name.

## Reference project (JO LION)
baianati-reference/jolion is a finished Baianati migration (JO LION): site/ (Laravel storefront, orders, live screen, Filament admin, API), app/ (Flutter dashboard app with push), prototype/, data/, docs/ and source/.
- Build this shop the same way: same structure, features, UX, admin, API and app. Use its code as the model and adapt it to this shop.
- Before each step, read the matching step in baianati-reference/jolion/docs/MIGRATION-LOG.md, including "For the next shop's migration", and apply those lessons from the start.
- Never copy JO LION's brand, texts, menu, images, prices, settings or secrets. baianati-reference/ is read-only.
- JO LION's own rules file is baianati-reference/jolion/JOLION-CLAUDE.md; this file (CLAUDE.md) is the one that applies here.
- Baianati's migration protocol (JO LION worked example, version of 28 Dec 2026) is the current method. Its step numbers differ from this project's older numbering; the map is under "Protocol steps" below.
- JO LION's files mention a scroll-story reference site (reference/sal). It is not included and not needed: this shop's home-page story comes ready as a UI package in incoming-ui/ (see External home-page UI).

## Sources of truth (in this order)
1. source/admin-audit.md — how this shop is set up and used today on Baianati Platform
2. The live storefront and data/menu.json
3. baianati-reference/platform-features.md and baianati-reference/platform-ux.md — what Baianati Platform does and how its ordering screens behave
4. Decisions recorded in docs/BRIEF.md
Everything about how the shop works is in these. Never ask the shop owner anything.

## Parity first
The new site does what Baianati Platform does today for this shop: the same ordering channels, delivery pricing, payment methods, customer sign-in, order statuses and live orders screen. Change something only when admin-audit.md shows it is broken or unused, and record from / to / why.
UX parity: the menu, item sheet, cart bar and checkout keep Baianati Platform's UX and behaviour (baianati-reference/platform-ux.md, source/platform-pages/, baianati-reference/jolion); only the look changes to the shop's brand. The home-page scroll story is the only new experience.

## Decision rules
Decide on your own and record from / to / why: names, spelling, translations, category placement, duplicates, consistent option rules, hiding unused items, design, layout, motion and all technical choices.
Ask me (Baianati) only what none of the sources answers: at most 3 questions per step, in one message, each with your recommended answer. Never stop for a question that has a sensible default: use it and say which one.

## Stack (same as baianati-reference/jolion)
- Laravel (latest stable) + MySQL
- Storefront: Blade, Livewire, Alpine.js, Tailwind CSS; motion with GSAP + ScrollTrigger
- Web admin: Filament. API for the app: Laravel Sanctum
- Dashboard app: Flutter (Android APK first); Firebase Cloud Messaging push with a loud sound for new orders
- Arabic (RTL) is the default language, English second. Mobile first.

## Folders
- baianati-reference/ — Baianati's reference material: the templates, platform-features.md, platform-ux.md and jolion/ (the finished JO LION migration). Read-only, never in git.
- source/ — this shop's inputs (admin-audit.md, products.xlsx, platform-pages/).
- incoming-ui/ — external UI packages for the home-page scroll story. Empty until a package arrives.
- docs/ — BRIEF.md, DESIGN.md, STORYBOARD.md, API.md, FEATURE-REVIEW.md (missing features, by class and size; from protocol Step 9), MIGRATION-LOG.md. docs/tools/ — scripts the steps use.
- assets/, data/ (Step 3), prototype/ (Step 4), site/ (Steps 5–7), app/ (Step 8).

## External home-page UI
The home-page story is designed outside this project and arrives as a UI package in incoming-ui/ (an HTML build with its own assets and scripts; videos, WebGL or images). The current one is incoming-ui/TheLine-Option-C.zip, committed as delivered: its stage is rendered by site/resources/js/reveal.js (layout "reveal" in data/scenes.json), its CSS is scoped under .reveal in site/resources/css/app.css. The markup lives inside the shop layout (site/resources/views/pages/home.blade.php), so the table session, waiter button, cart bar and language switch keep working on the home page.
When a new package arrives, or when I say "new UI":
1. Read all of it: scenes, assets, scroll length, texts, buttons, motion, and its README. Say what kind of engine it is.
2. Map its content into data/scenes.json (texts in Arabic and English, buttons, products by id from data/menu.json, assets). The page renders from this file; never hard-code scenes. Buttons and products must point at real menu items and real ordering channels; drop the rest with a warning.
3. Carry its engine into site/resources/js/ with the smallest changes (ES modules, asset base URL, the live catalogue, the site's item sheet and language); keep its motion as designed. Scope its stylesheet so it cannot clash with the menu page.
4. Images web-sized (WebP, at most 1280 px wide); videos, if any, H.264 MP4 without audio with a short keyframe interval. Leave the originals untouched.
5. Replace any brand, text, price or link that is not this shop's with the shop's own: the catalogue is live, never a snapshot.
6. Check scrolling forward and back, Arabic and English, phone and desktop, with and without WebGL, then record it in docs/MIGRATION-LOG.md.

## Protocol steps (this project's numbering → the protocol's)
1–3 → Step 1 and 1.5 · 4 → Step 2 (2b, 2c) · 5 → Step 3 · 6 → Step 4a · 7 → Step 4b · 8, 9 → Step 5 · "New UI: Option C" → Step 6 · the app's side menu → Step 7. Still to do: Step 10b (credit line), Step 8 (alerts, live status, maps), Step 9 (feature review), Step 10 (picked features), Local running. Name new log entries by the protocol's step.

## Dashboard app rules (protocol Step 7)
The app's user is a café employee on a phone. Every admin form in the app shows every field of the web admin's form, one section after another, with a big label and an example under each field, choices as big chips (never a dropdown), one save button at the bottom, a confirmation before any delete, and the same empty / loading / error states everywhere (shared widgets in app/lib/widgets/). Quick switches (available, visible, active) sit on the list rows. A new module means: the API first (owner only unless staff need it, with the web admin's rules and tests, documented in docs/API.md), then the screen, then a check on the emulator against the local site.

## Alerts, live status and delivery distance (protocol Step 8)
- Every alert type has its own sound and its own Android notification channel: new orders the alarm (theline_orders, theline_alarm), waiter calls the chime (theline_waiter, made by docs/tools/make-waiter-chime.py). Android never changes a channel's sound after it is created: a new sound needs a new channel id. A new alert type means a new sound, a new channel, and a branch in site/resources/js/ops.js, app/lib/services/alarm.dart and app/lib/services/push.dart.
- Pushes to the team carry data only and the app shows the notification, each in a group of its own. Never send Firebase notification payloads: Android 16 mutes them from the second on. Check every push change on the emulator with the app closed, the screen off and two alerts in a row.
- Customer-facing order status is always live (about 5 seconds, and at once when the customer returns to the tab), on every page of the site, without a refresh.
- The delivery distance is always computed on the server from the two pins (Routes API). The browser sends a point, never a distance or a fee. When Google does not answer, the distance is an estimate and the order says so. Home delivery stays OFF at launch for this shop (BRIEF 8.2); the feature is built so the shop can switch it on after adding bands.
- Google Maps keys live in site/.env only (GOOGLE_MAPS_BROWSER_KEY, GOOGLE_MAPS_SERVER_KEY), from a Google Cloud project of this shop's own. Never reuse a key found in saved platform pages. Only current Google services: Maps JavaScript API, Places API (New), Routes API.

## Orders, points and customers' notifications (protocol Step 10)
- Every value the shop may change is a setting in the web admin and in the app (config/shop.php, ShopSettings, a settings page, the settings API, an app form). A new setting goes into all of them.
- Two people can act on one order at once: accept, cancel and anything that moves points lock the row first, and the loser gets a clear message. The customer cancels only while the order is pending.
- Points live in a ledger and the balance is always its sum. Never write a balance.
- An order line keeps the original price and the paid price.
- Customers' notifications are Web Push with the site's own keys in .env. Never change the keys of a live site, never ask on the first visit, never cache prices, pages or orders in the service worker.
- A shop character, if the shop gets one, is one file per pose. Never redraw approved art to add something small: lay it over.

## Baianati's credit line (protocol Step 10b)
- The last thing on every page and every app screen is "Powered by" and Baianati's logo, opening https://baianati.com. The same for every shop: it is Baianati's credit, not the shop's brand. Take it from baianati-reference/jolion as it is (look in its docs/DESIGN.md section 10); do not change it.
- A new page on the shop's layout gets it from the footer; a page with a layout of its own ends with the component and goes into its test. A new app screen ends with it too. Dialogs, bottom sheets, menus and loading states do not carry it.

## Git
- Every step ends with a commit that is pushed to origin (the private GitHub repository, branch main).
- Secrets and build output never go into git: .env, Firebase files, signing keys, APKs, node_modules, vendor, public/build, customers' data. Before a push, check what goes up; clean a saved page or an export of keys before its first commit.
- If a live key or a customer's data is found in a commit, do not push. Say where it is and ask.

## Migration log
At the end of every step, add an entry to docs/MIGRATION-LOG.md: step name, the prompt (copied in full), what you produced, problems and fixes, and what the next shop's migration should do differently. Every entry also carries the reusable prompt that finally worked, as a template: what belongs to this shop only is a {PLACEHOLDER} from the "Shop signature" sheet at the top of the log, and a new placeholder gets a row there with this shop's value.
