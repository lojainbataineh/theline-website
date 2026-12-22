/* The Line prototype — menu page (Baianati).
   Same UX and behaviour as Baianati Platform's /menu (source/platform-pages/menu.*.html): sticky category tabs
   ("All" first), every category as a section on one page, scroll-spy that follows the section under the tab bar and
   slides the tab bar, a tab tap that scrolls to its section with a 1100 ms lock, collapsible sections with item
   counts, unavailable items grouped and disabled, list-row cards whose + turns into − n + (plain items only, as on
   the platform), the item sheet and the floating cart bar (shop.js). */
(() => {
  "use strict";
  const { D, P, $, $$, esc, money, t, nm, ds, qs } = TL;

  TL.strings({
    ar: {
      mp_title: "قائمة المنتجات", mp_sub: "تصفّح المنتجات واختر ما يناسبك", search_ph: "ابحث عن منتجك...", search_btn: "بحث",
      all: "الكل", no_found: "لم يتم العثور على منتجات."
    },
    en: {
      mp_title: "Product list", mp_sub: "Browse the products and pick what suits you", search_ph: "Search for your product...", search_btn: "Search",
      all: "All", no_found: "No products found."
    }
  });

  // Section count: orderable items only, as the platform counts them (updateMenuSectionCount).
  // Platform words "1 منتج" / "n منتجات"; here with Arabic number agreement (BRIEF 8.5).
  function countText(n) {
    if (TL.lang !== "ar") return `${n} ${n === 1 ? "item" : "items"}`;
    return n === 1 ? "منتج واحد" : n === 2 ? "منتجان" : n <= 10 ? `${n} منتجات` : `${n} منتجاً`;
  }
  // Platform menuUnavailableLabelText
  function naText(n) {
    if (TL.lang !== "ar") return n === 1 ? "1 item currently unavailable" : `${n} items currently unavailable`;
    return n === 1 ? "منتج واحد غير متوفر حالياً" : `${n} منتجات غير متوفرة حالياً`;
  }

  const cats = D.categories.filter(c => D.products.some(p => p.cat === c.id));
  const itemsOf = c => D.products.filter(p => p.cat === c.id);
  const collapsed = new Set();     // sections the guest closed
  const naOpen = new Set();        // unavailable groups the guest opened
  let query = "";

  /* ---------- render ---------- */
  // Platform syncMenuProductQuantities: items with options keep "+" (it opens the sheet); plain items show
  // − n + for their plain line; "+" is disabled once the stock counter is reached.
  function actHTML(p) {
    if (!p.available) return `<span class="na-tag">${t("unavailable")}</span>`;
    const q = p.options.length ? 0 : TL.simpleQty(p.id);
    const full = TL.remaining(p.id) <= 0;
    if (!q) return `<button class="add-btn" data-add="${p.id}" aria-label="${t("add_aria")} ${esc(nm(p))}">+</button>`;
    return `<span class="mini-step"><button data-dec="${p.id}" aria-label="${t("qty_dec")}">−</button><b>${q}</b><button data-add="${p.id}" aria-label="${t("qty_inc")}" class="${full ? "is-disabled" : ""}" aria-disabled="${full}">+</button></span>`;
  }
  const rowHTML = p => `
    <article class="row${p.available ? "" : " na"}" data-id="${p.id}" data-search="${esc((p.name_ar + " " + p.name_en + " " + p.desc_ar + " " + p.desc_en + " " + D.categories.find(c => c.id === p.cat).name_ar + " " + D.categories.find(c => c.id === p.cat).name_en).toLowerCase())}">
      <button class="row-open" data-open="${p.id}" ${p.available ? "" : "disabled"} aria-label="${esc(nm(p))}"></button>
      <div class="row-img"><img src="${p.img}" alt="" loading="lazy" width="168" height="140"></div>
      <div class="row-body">
        <h3>${esc(nm(p))}</h3>
        ${ds(p) ? `<p>${esc(ds(p))}</p>` : ""}
        <div class="row-foot"><b class="row-price">${money(p.price)}</b><span class="row-act" data-act-for="${p.id}">${actHTML(p)}</span></div>
      </div>
    </article>`;
  function renderTabs() {
    $("#catTabs").innerHTML = `<button class="cat-tab" data-tab="all"><span class="cat-dot">${t("all").slice(0, 1)}</span><span>${t("all")}</span></button>` +
      cats.map(c => `<button class="cat-tab" data-tab="${c.id}"><span class="cat-dot"><img src="${c.img}" alt="" width="32" height="32"></span><span>${esc(nm(c))}</span></button>`).join("");
    markTab(active, false);
  }
  function renderSections() {
    $("#sections").innerHTML = cats.map(c => {
      const all = itemsOf(c), on = all.filter(p => p.available), off = all.filter(p => !p.available);
      const open = !collapsed.has(c.id);
      return `<section class="msec${open ? "" : " closed"}" id="cat-${c.id}" data-sec="${c.id}">
        <button class="msec-h" data-collapse="${c.id}" aria-expanded="${open}" aria-controls="secList-${c.id}">
          <span class="msec-t"><span class="msec-title">${esc(nm(c))}</span><span class="msec-count">${countText(on.length)}</span></span>
          <span class="chev" aria-hidden="true"></span></button>
        <div class="msec-body" id="secList-${c.id}"><div class="msec-in">
          ${on.map(rowHTML).join("")}
          ${off.length ? `<div class="na-group${naOpen.has(c.id) ? " open" : ""}">
            <button class="na-h" data-na="${c.id}" aria-expanded="${naOpen.has(c.id)}"><span>${naText(off.length)}</span><span class="chev" aria-hidden="true"></span></button>
            <div class="na-list">${off.map(rowHTML).join("")}</div></div>` : ""}
        </div></div></section>`;
    }).join("");
    applySearch();
  }
  function renderActs() { $$("[data-act-for]").forEach(el => { el.innerHTML = actHTML(P[+el.dataset.actFor]); }); }

  /* ---------- search (filters rows inside the sections; tabs stay) ---------- */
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
    $("#empty").textContent = t("no_found");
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

  // Platform scrollToMenuCategory / scrollToCategorySection: open the section, lock the spy for 1100 ms,
  // smooth-scroll to the section header (or the all-anchor) minus the sticky offset.
  function scrollToKey(key, instant) {
    key = String(key);
    if (key !== "all" && collapsed.has(+key)) {
      collapsed.delete(+key);
      const sec = $(`#cat-${key}`); sec?.classList.remove("closed"); $(".msec-h", sec)?.setAttribute("aria-expanded", "true");
    }
    const target = key === "all" ? $("#allAnchor") : $(`#cat-${key} .msec-h`);
    if (!target) return;
    lock = key; clearTimeout(lockTimer); lockTimer = setTimeout(() => { lock = null; spy(); }, instant ? 50 : 1100);
    markTab(key);
    if (key !== "all" && target.closest(".msec").hidden) return;
    // "All" lands 28 px above the first section, so "All" stays active after the lock (JO LION BRIEF 8.5)
    const y = target.getBoundingClientRect().top + scrollY - stickyOffset() - (key === "all" ? 28 : 0);
    scrollTo({ top: Math.max(0, y), behavior: instant ? "auto" : "smooth" });
  }

  /* ---------- clicks ---------- */
  document.addEventListener("click", e => {
    const tab = e.target.closest("[data-tab]");
    if (tab) { scrollToKey(tab.dataset.tab); return; }
    const add = e.target.closest("[data-add]");
    if (add) { TL.addDirect(+add.dataset.add); return; }
    const dec = e.target.closest("[data-dec]");
    if (dec) { TL.decProduct(+dec.dataset.dec); return; }
    const open = e.target.closest("[data-open]");
    if (open && !open.disabled) { TL.openItem(+open.dataset.open); return; }
    const col = e.target.closest("[data-collapse]");
    if (col) {
      const id = +col.dataset.collapse, sec = col.closest(".msec");
      if (collapsed.has(id)) collapsed.delete(id); else collapsed.add(id);
      sec.classList.toggle("closed", collapsed.has(id)); col.setAttribute("aria-expanded", !collapsed.has(id));
      setTimeout(spy, 320); return;
    }
    const na = e.target.closest("[data-na]");
    if (na) {
      const id = +na.dataset.na, g = na.closest(".na-group");
      if (naOpen.has(id)) naOpen.delete(id); else naOpen.add(id);
      g.classList.toggle("open", naOpen.has(id)); na.setAttribute("aria-expanded", naOpen.has(id));
    }
  });
  // Desktop arrows slide the tab bar 280 px (platform scrollCategories)
  $("#catPrev").addEventListener("click", () => $("#catTabs").scrollBy({ left: (TL.lang === "ar" ? 1 : -1) * 280, behavior: "smooth" }));
  $("#catNext").addEventListener("click", () => $("#catTabs").scrollBy({ left: (TL.lang === "ar" ? -1 : 1) * 280, behavior: "smooth" }));

  TL.onCart(renderActs);
  TL.onLang(() => { document.title = `${t("mp_title")} — ${TL.lang === "ar" ? "ذا لاين كوفي هاوس" : "The Line Coffee House"}`; renderTabs(); renderSections(); });
  TL.applyLang();
  TL.maybeQrPop();

  // Deep links from the home page: menu.html#cat-9 opens at that section; menu.html?item=71 opens the item sheet
  const hash = location.hash.match(/^#cat-(\d+)$/);
  if (hash) requestAnimationFrame(() => { scrolled = true; scrollToKey(hash[1], true); });
  const item = +qs.get("item");
  if (item && P[item]) TL.openItem(item);
})();
