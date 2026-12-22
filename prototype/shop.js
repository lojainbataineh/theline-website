/* The Line prototype — shared ordering layer (Baianati).
   Cart, item sheet, note modal, cart bar, toast, header, logo, language, and the QR table session
   (table bar, 30-minute timer, call the waiter, people count for the per-person fee).
   Behaviour follows Baianati Platform's /menu page (baianati-reference/platform-ux.md,
   source/platform-pages/menu.*.html); only the look is The Line's. Nothing here sends an order or a message. */
(() => {
  "use strict";
  const D = window.TL_DATA;
  const P = Object.fromEntries(D.products.map(p => [p.id, p]));
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const fmt = n => (Math.round(n * 100) / 100).toFixed(2);
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

  /* ---------- language (shared strings; pages add their own with TL.strings) ---------- */
  const T = {
    ar: {
      proto: "نموذج تجريبي — لا يتم إرسال أي طلب", foot_line: "منورنا",
      nav_home: "الرئيسية", nav_menu: "المنيو", nav_order_ways: "طرق الطلب", order_now: "اطلب الآن",
      jod: "د.أ", min: "د", close: "إغلاق", call: "اتصل بنا",
      // table session — platform wording
      call_waiter: "استدعاء النادل", waiter_title: "النداء على موظف", waiter_note: "ملاحظة (اختياري)",
      waiter_ph: "أي تفاصيل إضافية لطاقم العمل...", send: "إرسال",
      waiter_sent: "نموذج: بالموقع الحقيقي بيوصل النداء لشاشة الطلبات وتطبيق الفريق.",
      table: "طاولة", street_unit: "طلبات السيارة", qr_remaining: "ينتهي الوقت خلال",
      qr_expired: "انتهت صلاحية جلسة QR. يرجى مسح رمز QR جديد للمتابعة.",
      people_title: "كم شخص على الطاولة؟", people_text: "بنضيف {fee} عن كل شخص على طلب الطاولة.",
      people_n: "عدد الأشخاص", start_order: "ابدأ الطلب",
      // item sheet — wording as on the platform
      add_item: "إضافة الصنف", options_h: "خيارات المنتج", optional: "اختياري", none: "بدون",
      prep: "مدة التحضير", required_err: "يرجى تعبئة جميع خيارات التخصيص المطلوبة.",
      note_q: "أي طلبات خاصة؟", note_add: "إضافة ملاحظة", note_edit: "تعديل",
      note_ph: "مثال: سكر خفيف، حليب لوز، بدون ثلج", note_save: "حفظ الملاحظة",
      note_long: "يجب ألا تتجاوز الملاحظة 250 حرفاً.", max_reached: "تم الوصول إلى الحد الأقصى للكمية المتاحة.",
      added: "تم إضافة المنتج إلى السلة!", unavailable: "غير متوفر",
      view_cart: "عرض السلة", qty_dec: "إنقاص الكمية", qty_inc: "زيادة الكمية", add_aria: "إضافة"
    },
    en: {
      proto: "Prototype — no order is ever sent", foot_line: "Welcome in",
      nav_home: "Home", nav_menu: "Menu", nav_order_ways: "How to order", order_now: "Order now",
      jod: "JOD", min: "min", close: "Close", call: "Call us",
      call_waiter: "Call Waiter", waiter_title: "Call a staff member", waiter_note: "Note (optional)",
      waiter_ph: "Any extra details for the team...", send: "Send",
      waiter_sent: "Prototype: on the real site the call reaches the orders screen and the team's app.",
      table: "Table", street_unit: "Car orders", qr_remaining: "Session expires in",
      qr_expired: "The QR session has expired. Please scan a new QR code to continue.",
      people_title: "How many people at the table?", people_text: "We add {fee} per person to a table order.",
      people_n: "Persons", start_order: "Start ordering",
      add_item: "Add Item", options_h: "Product options", optional: "optional", none: "None",
      prep: "Preparation time", required_err: "Please complete all required customization options.",
      note_q: "Any special requests?", note_add: "Add a note", note_edit: "Edit",
      note_ph: "e.g. less sugar, almond milk, no ice", note_save: "Save note",
      note_long: "Product note must be 250 characters or fewer.", max_reached: "Maximum available quantity reached.",
      added: "Product added to cart!", unavailable: "Not available",
      view_cart: "View cart", qty_dec: "Decrease quantity", qty_inc: "Increase quantity", add_aria: "Add"
    }
  };
  let lang = localStorage.getItem("tl_lang") || "ar";
  const t = k => T[lang][k] ?? T.ar[k] ?? k;
  const tf = (k, v) => t(k).replace(/\{(\w+)\}/g, (_, x) => v[x]);
  const nm = o => (lang === "ar" ? o.name_ar : o.name_en);
  const ds = p => (lang === "ar" ? p.desc_ar : p.desc_en);
  const money = n => `${fmt(n)} ${t("jod")}`;
  const langHooks = [];

  /* ---------- logo: the Instagram lockup (red THE, black LINE, green HOOKAH & COFFEE, the crossing line) ----------
     Drawn as a stand-in until the shop's vector file arrives (DESIGN.md §2). LINE follows currentColor. */
  const LOGO = `<svg class="logo-svg" viewBox="0 0 220 64" role="img" aria-label="The Line — Hookah &amp; Coffee">
    <text x="2" y="30" fill="#CE1126" font-family="Archivo Black, Arial Black, sans-serif" font-size="25" letter-spacing="-.5">THE</text>
    <text x="3" y="43" fill="#007A3D" font-family="Archivo Black, Arial Black, sans-serif" font-size="9.4" letter-spacing=".2">HOOKAH</text>
    <text x="2" y="54" fill="#007A3D" font-family="Archivo Black, Arial Black, sans-serif" font-size="9.4" letter-spacing="-.1">&amp;COFFEE</text>
    <text x="64" y="54" fill="currentColor" font-family="Archivo Black, Arial Black, sans-serif" font-size="49" letter-spacing="-2">LINE</text>
    <g stroke-width="2.6" stroke-linecap="butt"><path d="M137 2 147 15" stroke="#CE1126"/><path d="M147 15 156 27" stroke="#141212"/><path d="M156 27 164 38" stroke="#FFFFFF"/><path d="M164 38 176 54" stroke="#007A3D"/></g>
  </svg>`;
  const mountLogo = () => $$("[data-logo]").forEach(el => { el.innerHTML = LOGO; });

  /* ---------- QR table / sales-unit session (?table=…&source=qr; 30 minutes, platform qr_session_ttl_minutes) ---------- */
  const qs = new URLSearchParams(location.search);
  function parseTable(raw, source) {
    const n = (raw.match(/(\d+)/) || [])[1] || "";
    return { raw, n, street: /street|car/i.test(raw), qr: source === "qr",
      until: Date.now() + D.shop.qr_session_minutes * 60000, people: 0 };
  }
  let session = null;
  if (qs.get("table")) {
    session = parseTable(qs.get("table"), qs.get("source"));
    sessionStorage.removeItem("tl_qr_seen");
  } else {
    try { session = JSON.parse(sessionStorage.getItem("tl_table") || "null"); } catch { session = null; }
  }
  const saveSession = () => session ? sessionStorage.setItem("tl_table", JSON.stringify(session)) : sessionStorage.removeItem("tl_table");
  saveSession();
  // Sales-unit name as saved on the platform's orders: "طاولة 7 (#7)"
  const tableLabel = () => !session ? "" : session.street ? `${t("street_unit")} · ${session.n}` : `${t("table")} ${session.n} (\u2066#${session.n}\u2069)`;
  const isTable = () => !!(session && !session.street);

  /* ---------- cart (localStorage, shared by home, menu and checkout) ---------- */
  let cart;
  try { cart = JSON.parse(localStorage.getItem("tl_cart") || "[]").filter(l => P[l.id]); } catch { cart = []; }
  const cartHooks = [];
  const saveCart = () => { localStorage.setItem("tl_cart", JSON.stringify(cart)); cartHooks.forEach(f => f()); renderCartUI(); };
  const optVal = (p, s) => p.options.find(g => g.id === s.g)?.values.find(v => v.id === s.v);
  const unitPrice = l => P[l.id].price + l.sel.reduce((a, s) => a + (optVal(P[l.id], s)?.price || 0), 0);
  const linePrice = l => unitPrice(l) * l.qty;
  const selText = l => l.sel.map(s => optVal(P[l.id], s)).filter(Boolean).map(nm).join(" · ");
  const count = () => cart.reduce((a, l) => a + l.qty, 0);
  const subtotal = () => cart.reduce((a, l) => a + linePrice(l), 0);
  const qtyOf = id => cart.filter(l => l.id === id).reduce((a, l) => a + l.qty, 0);
  // Platform menuSimpleCartQty: the card stepper counts only the plain line (no options, no note)
  const simpleKey = id => id + "|[]|";
  const simpleQty = id => cart.find(l => l.key === simpleKey(id))?.qty || 0;
  // Platform menuRemainingQty: stock counter minus everything of this item already in the cart
  const remaining = id => Math.max(0, (P[id].stock ?? Infinity) - qtyOf(id));
  function addLine(id, qty, sel = [], note = "") {
    qty = Math.min(qty, remaining(id));
    if (qty <= 0) { toast(t("max_reached")); return false; }
    const key = id + "|" + JSON.stringify(sel) + "|" + note;
    const ex = cart.find(l => l.key === key);
    if (ex) ex.qty += qty; else cart.push({ key, id, qty, sel, note });
    saveCart();
    return true;
  }
  function setQty(key, qty) {
    const i = cart.findIndex(l => l.key === key);
    if (i < 0) return;
    const l = cart[i];
    if (qty > l.qty && remaining(l.id) <= 0) { toast(t("max_reached")); return; }
    if (qty <= 0) cart.splice(i, 1); else l.qty = qty;
    saveCart();
  }
  // Platform changeMenuSimpleProductQty(−1): lowers the plain line; does nothing on items with options
  function decProduct(id) {
    if (P[id].options.length) return;
    setQty(simpleKey(id), simpleQty(id) - 1);
  }
  // Platform addMenuProductDirectly: items with options open the sheet; plain items go straight in
  function addDirect(id) {
    const p = P[id];
    if (!p || !p.available) return;
    if (remaining(id) <= 0) { toast(t("max_reached")); return; }
    if (p.options.length) { openItem(id); return; }
    if (addLine(id, 1)) toast(t("added"));
  }

  /* ---------- toast (platform: 2400 ms) ---------- */
  let toastTimer;
  function toast(msg) {
    const el = $("#toast"); if (!el) return;
    el.textContent = msg; el.classList.add("on");
    clearTimeout(toastTimer); toastTimer = setTimeout(() => el.classList.remove("on"), 2400);
  }

  /* ---------- dialogs ---------- */
  // Open animation is CSS (styles.css "sheet-in"). Never tween a <dialog> with GSAP: it re-inserts the
  // element, which drops it out of the modal top layer (JO LION MIGRATION-LOG, Step 2).
  function openSheet(sel, html, keepOthers) {
    if (!keepOthers) $$("dialog[open]").forEach(d => d !== $(sel) && d.close());
    const d = $(sel); d.innerHTML = html;
    if (!d.open) d.showModal();
    return d;
  }
  const closeAll = () => $$("dialog[open]").forEach(d => d.close());
  document.addEventListener("click", e => {
    if (e.target.closest("[data-close]")) e.target.closest("dialog")?.close();
    else if (e.target.matches("dialog")) e.target.close(); // backdrop click
  });
  function ensure(id, cls) {
    if ($("#" + id)) return;
    const d = document.createElement("dialog"); d.id = id; d.className = cls; document.body.appendChild(d);
  }

  /* ---------- item sheet (platform: openMenuProductSheet / updateMenuSheetTotal / addActiveMenuProductToCart) ---------- */
  let cur = null;   // { p, qty, note }
  function openItem(id) {
    const p = P[id];
    if (!p || !p.available) return;
    if (remaining(id) <= 0) { toast(t("max_reached")); return; }
    ensure("itemSheet", "sheet item-sheet"); ensure("noteModal", "sheet small note-modal");
    cur = { p, qty: 1, note: "" };
    const groups = p.options.map(g => {
      const single = g.type !== "checkbox";
      const vals = g.values.map(v => `<label class="choice"><input type="${single ? "radio" : "checkbox"}" name="g${g.id}" value="${v.id}" data-price="${v.price}"><span>${esc(nm(v))}</span>${v.price ? `<span class="x">+ ${money(v.price)}</span>` : ""}</label>`).join("");
      const none = single && !g.required ? `<label class="choice"><input type="radio" name="g${g.id}" value="" checked><span>${t("none")}</span></label>` : "";
      return `<div class="og" data-g="${g.id}" data-req="${g.required}">
        <div class="og-h"><span>${esc(nm(g))}</span>${g.required ? `<span class="req-star" aria-hidden="true">*</span>` : `<span class="og-hint">(${t("optional")})</span>`}</div>
        ${none}${vals}<p class="og-err" hidden>${t("required_err")}</p></div>`;
    }).join("");
    const d = openSheet("#itemSheet", `
      <button class="sheet-x" data-close aria-label="${t("close")}">✕</button>
      <div class="is-img"><img src="${p.img}" alt="${esc(nm(p))}"></div>
      <div class="is-body">
        <h2 class="is-title" id="itemName">${esc(nm(p))}</h2>
        ${ds(p) ? `<p class="is-desc">${esc(ds(p))}</p>` : ""}
        <div class="is-price" id="isPrice"></div>
        ${groups ? `<h3 class="is-opts-h">${t("options_h")}</h3><form id="itemForm">${groups}</form>` : ""}
        <div class="note-row"><span class="note-q"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg><span><b>${t("note_q")}</b><small id="noteSum"></small></span></span>
          <button type="button" class="link-btn" id="noteOpen">${t("note_add")}</button></div>
      </div>
      <div class="sh-foot">
        <div class="stepper"><button class="ghost" id="iMinus" aria-label="${t("qty_dec")}">−</button><span id="iQty">1</span><button class="ghost" id="iPlus" aria-label="${t("qty_inc")}">+</button></div>
        <button class="btn primary" id="iAdd"></button>
      </div>`);
    d.setAttribute("aria-labelledby", "itemName");
    d.onchange = e => { const g = e.target.closest(".og"); if (g) { g.classList.remove("err"); $(".og-err", g).hidden = true; } updItem(); };
    $("#iMinus", d).onclick = () => { cur.qty = Math.max(1, cur.qty - 1); updItem(); };
    $("#iPlus", d).onclick = () => { if (cur.qty < remaining(p.id)) cur.qty++; else toast(t("max_reached")); updItem(); };
    $("#noteOpen", d).onclick = openNote;
    $("#iAdd", d).onclick = addCurrent;
    d.scrollTop = 0;
    updItem();
  }
  const itemUnit = () => cur.p.price + $$("#itemSheet input:checked").reduce((a, i) => a + (+i.dataset.price || 0), 0);
  function updItem() {
    const p = cur.p, u = itemUnit();
    $("#isPrice").innerHTML = `<b>${money(u)}</b>${p.prep ? `<span class="prep">⏱ ${t("prep")}: ${p.prep} ${t("min")}</span>` : ""}`;
    $("#iQty").textContent = cur.qty;
    $("#iAdd").textContent = `${t("add_item")} • ${money(u * cur.qty)}`;
    $("#noteSum").textContent = cur.note;
    $("#noteOpen").textContent = cur.note ? t("note_edit") : t("note_add");
  }
  function addCurrent() {
    const d = $("#itemSheet"); let firstErr = null; const sel = [];
    $$(".og", d).forEach(g => {
      const picked = $$("input:checked", g).filter(i => i.value);
      const bad = g.dataset.req === "true" && !picked.length;
      g.classList.toggle("err", bad); $(".og-err", g).hidden = !bad;
      if (bad && !firstErr) firstErr = g;
      picked.forEach(i => sel.push({ g: +g.dataset.g, v: +i.value }));
    });
    if (firstErr) { firstErr.scrollIntoView({ behavior: "smooth", block: "center" }); return; }
    if (!addLine(cur.p.id, cur.qty, sel, cur.note)) return;
    d.close(); toast(t("added"));
  }
  // Note modal (platform psMenuProductNoteModal: 250 characters, counter, Close / Save)
  function openNote() {
    const m = openSheet("#noteModal", `<div class="sh-in"><h3 class="nm-title">${t("note_q")}</h3>
      <textarea id="noteDraft" maxlength="250" placeholder="${t("note_ph")}">${esc(cur.note)}</textarea>
      <div class="count"><span id="noteCount">${cur.note.length}</span>/250</div>
      <div class="nm-actions"><button class="btn outline sm" data-close>${t("close")}</button><button class="btn primary sm" id="noteSave">${t("note_save")}</button></div></div>`, true);
    const ta = $("#noteDraft", m);
    ta.oninput = () => { $("#noteCount", m).textContent = ta.value.length; };
    $("#noteSave", m).onclick = () => {
      if (ta.value.length > 250) { toast(t("note_long")); return; }
      cur.note = ta.value.trim(); m.close(); updItem();
    };
    ta.focus();
  }

  /* ---------- header, cart bar, table bar ---------- */
  const BAG = '<svg width="20" height="20" viewBox="0 0 24 26" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 8h16l1 15H3zM8 11V6a4 4 0 0 1 8 0v5"/></svg>';
  function renderCartUI() {
    const n = count();
    $$(".bag-count").forEach(el => { el.textContent = n; el.hidden = !n; });
    const bar = $("#cartBar");
    if (bar) {
      bar.classList.toggle("on", n > 0);
      bar.setAttribute("aria-hidden", n > 0 ? "false" : "true");
      bar.tabIndex = n > 0 ? 0 : -1;
      bar.innerHTML = `<span class="cb-main">${BAG}${t("view_cart")}</span>
        <span class="cb-meta"><span class="cb-count">${n}</span><b>${money(subtotal())}</b></span>`;
    }
    document.documentElement.classList.toggle("has-cart", !!(bar && n > 0));
  }
  // Platform formatQrRemainingHuman + clock: "ينتهي الوقت خلال: 29 دقيقة (29:41)"
  function remainingText(sec) {
    const m = Math.floor(sec / 60), clock = `${String(m).padStart(2, "0")}:${String(sec % 60).padStart(2, "0")}`;
    let human;
    if (lang === "ar") human = m >= 1 ? (m === 1 ? "دقيقة" : m === 2 ? "دقيقتان" : m <= 10 ? `${m} دقائق` : `${m} دقيقة`) : `${sec} ث`;
    else human = m >= 1 ? `${m} ${m === 1 ? "minute" : "minutes"}` : `${sec} s`;
    return `${t("qr_remaining")}: ${human} (${clock})`;
  }
  let tick = 0;
  function renderTableBar() {
    const bar = $("#tableBar");
    if (!bar) return;
    bar.hidden = !session;
    document.documentElement.classList.toggle("has-table", !!session);
    if (!session) return;
    bar.innerHTML = `<span class="tb-meta"><b>${session.street ? "🚗" : "☕"} ${tableLabel()}</b><small id="tbTimer"></small></span>${D.shop.call_waiter && isTable() ? `<button class="btn primary xs" id="waiterBtn">🔔 ${t("call_waiter")}</button>` : ""}`;
    $("#waiterBtn")?.addEventListener("click", openWaiter);
    clearInterval(tick);
    const upd = () => {
      const sec = Math.max(0, Math.round((session.until - Date.now()) / 1000));
      if (!sec) { expire(); return; }
      const el = $("#tbTimer"); if (el) el.textContent = remainingText(sec);
    };
    upd(); tick = setInterval(upd, 1000);
  }
  function expire() {   // platform maybeExpireQrContext: clear the session and tell the guest
    clearInterval(tick); session = null; saveSession(); renderTableBar(); alert(t("qr_expired"));
    langHooks.forEach(f => f());
  }
  // Call the waiter (platform ensureCallWaiterModal): title, optional note, Close / Send
  function openWaiter() {
    ensure("waiterModal", "sheet small");
    const m = openSheet("#waiterModal", `<div class="sh-in"><h3 class="nm-title">${t("waiter_title")}</h3>
      <label class="field"><span>${t("waiter_note")}</span><textarea id="waiterNote" maxlength="1000" placeholder="${t("waiter_ph")}"></textarea></label>
      <div class="nm-actions"><button class="btn outline sm" data-close>${t("close")}</button><button class="btn primary sm" id="waiterSend">${t("send")}</button></div></div>`);
    $("#waiterSend", m).onclick = () => { m.close(); toast(t("waiter_sent")); };
    $("#waiterNote", m).focus();
  }
  // Per-person fee (admin-audit: ON, 0.50 JOD): the people count is asked once per visit when the guest
  // arrives by QR (platform ProductStoreState.setQrPersonCount, 1–99). The shop left the pop-up texts empty;
  // the platform's own default wording could not be read without a live table session (BRIEF 8.5).
  const people = () => (isTable() && session.qr ? session.people || 0 : 0);
  function maybeQrPop() {
    if (!isTable() || !session.qr || sessionStorage.getItem("tl_qr_seen")) return;
    sessionStorage.setItem("tl_qr_seen", "1");
    askPeople();
  }
  function askPeople() {
    ensure("qrPop", "sheet small");
    let n = session.people || 1;
    const m = openSheet("#qrPop", `<div class="sh-in center"><span class="qr-logo" data-logo></span>
      <h2 class="d-m">${t("people_title")}</h2><p class="lead">${tf("people_text", { fee: money(D.shop.per_person_fee) })}</p>
      <div class="stepper big" aria-label="${t("people_n")}"><button class="ghost" id="pMinus" aria-label="${t("qty_dec")}">−</button><span id="pN">${n}</span><button class="ghost" id="pPlus" aria-label="${t("qty_inc")}">+</button></div>
      <button class="btn primary block" id="pGo">${t("start_order")}</button></div>`);
    mountLogo();
    const show = () => { $("#pN", m).textContent = n; };
    $("#pMinus", m).onclick = () => { n = Math.max(1, n - 1); show(); };
    $("#pPlus", m).onclick = () => { n = Math.min(99, n + 1); show(); };
    const set = () => { session.people = n; saveSession(); langHooks.forEach(f => f()); };
    $("#pGo", m).onclick = () => { set(); m.close(); };
    m.addEventListener("close", () => { if (!session.people) set(); }, { once: true });   // dismissing keeps 1
  }

  function applyLang() {
    document.documentElement.lang = lang;
    document.documentElement.dir = lang === "ar" ? "rtl" : "ltr";
    $$("[data-i18n]").forEach(el => { el.textContent = t(el.dataset.i18n); });
    $$("[data-i18n-ph]").forEach(el => { el.placeholder = t(el.dataset.i18nPh); });
    $$(".lang").forEach(b => { b.textContent = lang === "ar" ? "EN" : "ع"; });
    mountLogo(); renderTableBar(); renderCartUI();
    langHooks.forEach(f => f());
  }
  document.addEventListener("click", e => {
    if (e.target.closest(".lang")) { lang = lang === "ar" ? "en" : "ar"; localStorage.setItem("tl_lang", lang); closeAll(); applyLang(); }
  });
  function footer() {
    const set = (id, f) => { const el = $("#" + id); if (el) f(el); };
    set("footPhone", el => { el.textContent = D.shop.phone; el.href = "tel:" + D.shop.phone; });
    set("footMail", el => { el.textContent = D.shop.email; el.href = "mailto:" + D.shop.email; });
    set("footIg", el => { el.href = D.shop.instagram; }); set("footFb", el => { el.href = D.shop.facebook; });
    set("footWa", el => { el.href = D.shop.whatsapp; }); set("waFloat", el => { el.href = D.shop.whatsapp; });
    set("callBtn", el => { el.href = "tel:" + D.shop.phone; });
    set("footAddr", el => { el.textContent = lang === "ar" ? D.shop.address_ar : D.shop.address_en; });
    set("footHours", el => { el.textContent = lang === "ar" ? D.shop.hours_ar : D.shop.hours_en; });
  }
  langHooks.push(footer);

  window.TL = {
    D, P, $, $$, fmt, esc, money, t, tf, nm, ds, qs,
    get lang() { return lang; },
    strings(add) { Object.keys(add).forEach(k => Object.assign(T[k], add[k])); },
    onLang(f) { langHooks.push(f); }, onCart(f) { cartHooks.push(f); },
    get session() { return session; }, isTable, tableLabel, people, askPeople,
    get cart() { return cart; }, addLine, setQty, decProduct, addDirect, count, subtotal, qtyOf, simpleQty, remaining,
    linePrice, unitPrice, selText,
    clearCart() { cart = []; saveCart(); },
    openItem, openSheet, closeAll, ensure, toast, applyLang, maybeQrPop
  };
})();
