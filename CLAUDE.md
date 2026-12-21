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
- This computer runs Windows. Install any software a step needs yourself (winget first).
- baianati-reference/jolion was built on a Mac. Where it uses a macOS-only tool (sips, Homebrew, Laravel Herd or DBngin, macOS paths), use a Windows equivalent and record it in the log.
- Documents and code are Baianati's work: use the company name "Baianati", never a personal name.

## Reference project (JO LION)
baianati-reference/jolion is a finished Baianati migration (JO LION): site/ (Laravel storefront, orders, live screen, Filament admin, API), app/ (Flutter dashboard app with push), prototype/, data/, docs/ and source/.
- Build this shop the same way: same structure, features, UX, admin, API and app. Use its code as the model and adapt it to this shop.
- Before each step, read the matching step in baianati-reference/jolion/docs/MIGRATION-LOG.md, including "For the next shop's migration", and apply those lessons from the start.
- Never copy JO LION's brand, texts, menu, images, prices, settings or secrets. baianati-reference/ is read-only.
- JO LION's own rules file is baianati-reference/jolion/JOLION-CLAUDE.md; this file (CLAUDE.md) is the one that applies here.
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
- docs/ — BRIEF.md, DESIGN.md, STORYBOARD.md, API.md, MIGRATION-LOG.md.
- assets/, data/ (Step 3), prototype/ (Step 4), site/ (Steps 5–7), app/ (Step 8).

## External home-page UI
The scroll story (videos, scenes, timings, texts, motion) is designed outside this project and arrives ready as a UI package in incoming-ui/ at any time: an HTML build with its videos. Until it arrives, the home page follows baianati-reference/jolion's home-page structure with this shop's content and poster images.
When a package arrives, or when I say "new UI":
1. Read all of it: scenes, videos, which part of each video belongs to which scene, scroll length, texts, buttons, motion.
2. Map it into data/scenes.json. The page renders from this file; never hard-code scenes.
3. Make web versions of its videos (H.264 MP4, at most 1280 px wide, no audio, short keyframe interval, poster from the first frame). Leave the originals untouched.
4. Replace any brand, text, price or link that is not this shop's with the shop's own. Buttons lead to real menu items and real ordering channels.
5. Check scrolling forward and back on phone and desktop sizes, then record it in docs/MIGRATION-LOG.md.

## Migration log
At the end of every step, add an entry to docs/MIGRATION-LOG.md: step name, the prompt (copied in full), what you produced, problems and fixes, and what the next shop's migration should do differently.
