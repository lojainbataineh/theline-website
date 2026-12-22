/* The Line storefront — menu page (Baianati).
   Baianati Platform's /menu UX (source/platform-pages/menu.*.html): sticky category tabs ("All" first), every category
   as a section on one page, scroll-spy that follows the section under the tab bar and slides the tab bar, a tab tap
   that scrolls to its section with a 1100 ms lock, collapsible sections, unavailable items grouped and disabled,
   list-row cards whose + turns into − n + (plain items only), the item sheet and the cart bar (shop.js).
   The sections are rendered by Blade (pages/menu.blade.php); this file only redraws the card actions. */
import { P, $, $$, esc, t, lang, TL, plainQtyOf, remaining, addDirect, decProduct, openItem, toast, firstError } from "./shop";

/* ---------- card actions (platform syncMenuProductQuantities) ---------- */
function actHTML(p) {
  if (!p.available) return `<span class="na-tag">${t("unavailable")}</span>`;
  const q = p.options.length ? 0 : plainQtyOf(p.id);
  const full = remaining(p.id) <= 0;
  if (!q) return `<button type="button" class="add-btn" data-add="${p.id}" aria-label="${t("add_aria")} ${esc(p.name)}">+</button>`;
  return `<span class="mini-step"><button type="button" data-dec="${p.id}" aria-label="${t("qty_dec")}">−</button><b>${q}</b><button type="button" data-add="${p.id}" aria-label="${t("qty_inc")}" class="${full ? "is-disabled" : ""}" aria-disabled="${full}">+</button></span>`;
}
const renderActs = () => $$("[data-act-for]").forEach(el => { const p = P[+el.dataset.actFor]; if (p) el.innerHTML = actHTML(p); });

/* ---------- search (filters rows inside the sections; tabs stay) ---------- */
let query = "";
function applySearch() {
  let shown = 0;
  $$(".msec").forEach(sec => {
    let n = 0;
    $$(".row", sec).forEach(r => { const ok = !query || r.dataset.search.includes(query); r.hidden = !ok; if (ok) n++; });
    const g = $(".na-group", sec);
    if (g) { g.hidden = !$$(".na-list .row", g).some(r => !r.hidden); if (query && !g.hidden) g.classList.add("open"); }
    sec.hidden = !n; shown += n;
  });
  $("#empty").hidden = shown > 0;
  spy();
}
$("#search").addEventListener("input", e => { query = e.target.value.trim().toLowerCase(); applySearch(); });
$("#searchForm").addEventListener("submit", e => { e.preventDefault(); query = $("#search").value.trim().toLowerCase(); applySearch(); scrollToKey("all"); });

/* ---------- scroll-spy (platform: bindMenuScrollCategorySync / syncActiveCategoryFromScroll / activateCategoryTab) ---------- */
let active = "all", lock = null, lockTimer = 0, raf = 0, scrolled = false;
// getMenuNavStickyOffset: bottom of the fixed header and table bar; getMenuStickyOffset: + tab bar + 12 px
const navBottom = () => Math.max(0, ...["#hdr", "#tableBar"].map(s => $(s)).filter(el => el && !el.hidden).map(el => el.getBoundingClientRect().bottom));
const stickyOffset = () => navBottom() + $("#catBar").offsetHeight + 12;
function markTab(key, slide = true) {
  active = String(key);
  $$(".cat-tab").forEach(b => { const on = b.dataset.tab === active; b.classList.toggle("on", on); if (on) b.setAttribute("aria-current", "true"); else b.removeAttribute("aria-current"); });
  if (!slide) return;
  // Slide the tab bar only when the active tab is not fully in view (8 px margin), centring it
  const strip = $("#catTabs"), tab = $(`.cat-tab[data-tab="${active}"]`);
  if (!tab) return;
  const sr = strip.getBoundingClientRect(), tr = tab.getBoundingClientRect();
  if (tr.left < sr.left + 8 || tr.right > sr.right - 8) {
    strip.scrollBy({ left: (tr.left + tr.width / 2) - (sr.left + sr.width / 2), behavior: "smooth" });
  }
}
// menuHasLeftAllZone: "All" stays active until the all-anchor and the first section header pass the line
function leftAll() {
  const line = stickyOffset() + 24;
  if ($("#allAnchor").getBoundingClientRect().bottom >= line) return false;
  const first = $(".msec:not([hidden]) .msec-h");
  return !!first && first.getBoundingClientRect().top <= line - 8;
}
function sync() {
  raf = 0;
  if (lock) { if (active !== lock) markTab(lock); return; }
  if (!scrolled || !leftAll()) { if (active !== "all") markTab("all", false); return; }
  const line = stickyOffset() + 16;
  const secs = $$(".msec:not([hidden])");
  let key = secs[0]?.dataset.sec || "all";
  for (const sec of secs) {
    if ($(".msec-h", sec).getBoundingClientRect().top <= line) key = sec.dataset.sec; else break;
  }
  if (key !== active) markTab(key);
}
// Every scroll asks for a sync on the next frame; a 140 ms scroll-end timer syncs once more (platform).
let endTimer = 0;
function spy() {
  if (scrollY > 8) scrolled = true;
  if (!raf) raf = requestAnimationFrame(sync);
  clearTimeout(endTimer); endTimer = setTimeout(() => { cancelAnimationFrame(raf); sync(); }, 140);
}
addEventListener("scroll", spy, { passive: true });
addEventListener("resize", spy);

const setCollapsed = (sec, closed) => { sec.classList.toggle("closed", closed); $(".msec-h", sec).setAttribute("aria-expanded", String(!closed)); };

// Platform scrollToMenuCategory: open the section, lock the spy for 1100 ms, smooth-scroll to the section header
// (or the all-anchor) minus the sticky offset.
function scrollToKey(key, instant) {
  key = String(key);
  const sec = key === "all" ? null : $(`#cat-${key}`);
  if (sec?.classList.contains("closed")) setCollapsed(sec, false);
  const target = key === "all" ? $("#allAnchor") : $(".msec-h", sec || document.createElement("div"));
  if (!target) return;
  lock = key; clearTimeout(lockTimer); lockTimer = setTimeout(() => { lock = null; spy(); }, instant ? 50 : 1100);
  markTab(key);
  if (sec?.hidden) return;
  // "All" lands 28 px above the first section, so "All" stays active after the lock (JO LION BRIEF 8.5)
  const y = target.getBoundingClientRect().top + scrollY - stickyOffset() - (key === "all" ? 28 : 0);
  scrollTo({ top: Math.max(0, y), behavior: instant ? "auto" : "smooth" });
}

/* ---------- clicks ---------- */
document.addEventListener("click", async e => {
  const tab = e.target.closest("[data-tab]");
  if (tab) { scrollToKey(tab.dataset.tab); return; }
  const add = e.target.closest("[data-add]");
  if (add) { addDirect(+add.dataset.add); return; }
  const dec = e.target.closest("[data-dec]");
  if (dec) { const r = await decProduct(+dec.dataset.dec); if (r.errors) toast(firstError(r.errors)); return; }
  const open = e.target.closest("[data-open]");
  if (open && !open.disabled && open.tagName === "BUTTON" && open.classList.contains("row-open")) { openItem(+open.dataset.open); return; }
  const col = e.target.closest("[data-collapse]");
  if (col) { const sec = col.closest(".msec"); setCollapsed(sec, !sec.classList.contains("closed")); setTimeout(spy, 320); return; }
  const na = e.target.closest("[data-na]");
  if (na) { const g = na.closest(".na-group"); g.classList.toggle("open"); na.setAttribute("aria-expanded", String(g.classList.contains("open"))); }
});
// Desktop arrows slide the tab bar 280 px (platform scrollCategories)
$("#catPrev").addEventListener("click", () => $("#catTabs").scrollBy({ left: (lang === "ar" ? 1 : -1) * 280, behavior: "smooth" }));
$("#catNext").addEventListener("click", () => $("#catTabs").scrollBy({ left: (lang === "ar" ? -1 : 1) * 280, behavior: "smooth" }));

TL.onCart(renderActs);
renderActs();

// Deep links: /menu#cat-9 opens at that section; /menu?item=71 (and old /product/… links) opens the item sheet
const hash = location.hash.match(/^#cat-(\d+)$/);
if (hash) {
  requestAnimationFrame(() => { scrolled = true; scrollToKey(hash[1], true); });
  // The browser's own anchor jump can land after ours; settle on the section once the page has loaded
  addEventListener("load", () => { scrolled = true; scrollToKey(hash[1], true); }, { once: true });
}
const item = +new URLSearchParams(location.search).get("item");
if (item && P[item]) openItem(item);
const q = new URLSearchParams(location.search).get("q");
if (q) { $("#search").value = q; query = q.trim().toLowerCase(); applySearch(); }
