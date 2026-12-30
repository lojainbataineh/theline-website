/* The Line storefront — shared ordering layer (Baianati).
   Cart calls, item sheet, note modal, cart bar, toast, dialogs and the QR table session (30-minute timer, call the
   waiter, people count for the per-person fee). Behaviour follows Baianati Platform's /menu page
   (baianati-reference/platform-ux.md, source/platform-pages/menu.*.html); only the look is The Line's.
   Ported from the approved prototype (prototype/shop.js): the cart now lives in the server session and every price
   and stock check runs there. */

const CFG = window.TL_CONFIG || {};
const catalog = CFG.catalog || { categories: [], products: [] };
export const P = Object.fromEntries(catalog.products.map(p => [p.id, p]));
export const $ = (s, r = document) => r.querySelector(s);
export const $$ = (s, r = document) => [...r.querySelectorAll(s)];
export const fmt = n => (Math.round(n * 100) / 100).toFixed(2);
export const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
export const t = k => (CFG.strings && CFG.strings[k]) ?? k;
export const tf = (k, vars) => t(k).replace(/:(\w+)/g, (m, x) => (x in vars ? vars[x] : m));
export const lang = CFG.locale || "ar";
export const money = n => `${fmt(n)} ${t("jod")}`;
export const session = CFG.session || null;

/* ---------- cart (server session) ---------- */
let state = CFG.cart || { count: 0, subtotal: 0, subtotal_label: money(0), qty: {}, plain: {} };
const cartHooks = [];
const csrf = () => $('meta[name="csrf-token"]')?.content || "";

async function post(method, url, body) {
  const res = await fetch(url, {
    method,
    credentials: "same-origin",
    headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": csrf(), "X-Requested-With": "XMLHttpRequest" },
    body: body ? JSON.stringify(body) : undefined
  });
  const data = await res.json().catch(() => ({}));
  return { res, data };
}
async function api(method, url, body) {
  const { res, data } = await post(method, url, body);
  if (res.status === 422) return { errors: data.errors || {}, message: data.message };
  if (!res.ok) { toast(t("error")); return { errors: { _: [t("error")] } }; }
  setState(data);
  return { state: data };
}
function setState(next) {
  state = { ...state, ...next, qty: next.qty || {}, plain: next.plain || {} };
  renderCartUI();
  cartHooks.forEach(f => f(state));
}
export const qtyOf = id => +(state.qty?.[id] || 0);
// Platform menuSimpleCartQty: the card stepper counts only the plain line (no options, no note)
export const plainQtyOf = id => +(state.plain?.[id] || 0);
// Platform menuRemainingQty: stock counter minus everything of this item already in the cart
export const remaining = id => { const s = P[id]?.stock; return s == null ? Infinity : Math.max(0, s - qtyOf(id)); };
export const addLine = (id, qty = 1, values = [], note = "") => api("POST", CFG.routes.lines, { product_id: id, qty, values, note });
export const decProduct = id => api("POST", `${CFG.routes.decrement}/${id}/decrement`);
export const setLineQty = (key, qty) => api("PATCH", `${CFG.routes.line}/${encodeURIComponent(key)}`, { qty });
export const firstError = errors => Object.values(errors || {}).flat()[0] || t("error");

// Platform addMenuProductDirectly: items with options open the sheet; plain items go straight in.
export async function addDirect(id) {
  const p = P[id];
  if (!p || !p.available) return;
  if (remaining(id) <= 0) { toast(t("max_reached")); return; }
  if (p.options.length) { openItem(id); return; }
  const r = await addLine(id, 1);
  toast(r.state ? t("added") : firstError(r.errors));
}

// The checkout (Livewire) announces cart changes so the header badge follows, and can raise a toast.
window.addEventListener("cart-updated", e => { const s = e.detail?.state || e.detail?.[0]?.state; if (s) setState(s); });
window.addEventListener("checkout-scroll", () => scrollTo({ top: 0, behavior: "smooth" }));
window.addEventListener("toast", e => { const m = e.detail?.message || e.detail?.[0]?.message; if (m) toast(m); });

/* ---------- toast (platform: 2400 ms) ---------- */
let toastTimer;
export function toast(msg) {
  const el = $("#toast"); if (!el) return;
  el.textContent = msg; el.classList.add("on");
  clearTimeout(toastTimer); toastTimer = setTimeout(() => el.classList.remove("on"), 2400);
}

/* ---------- dialogs ---------- */
// Open animation is CSS ("sheet-in"). Never tween a <dialog> with GSAP: it re-inserts the element, which drops it
// out of the modal top layer (JO LION MIGRATION-LOG, Step 2).
export function openSheet(sel, html, keepOthers) {
  if (!keepOthers) $$("dialog[open]").forEach(d => d !== $(sel) && d.close());
  const d = $(sel);
  if (html != null) d.innerHTML = html;
  if (!d.open) d.showModal();
  return d;
}
export const closeAll = () => $$("dialog[open]").forEach(d => d.close());
document.addEventListener("click", e => {
  if (e.target.closest("[data-close]")) e.target.closest("dialog")?.close();
  else if (e.target.matches("dialog")) e.target.close(); // backdrop click
});
export function ensure(id, cls) {
  if ($("#" + id)) return;
  const d = document.createElement("dialog"); d.id = id; d.className = cls; document.body.appendChild(d);
}

/* ---------- item sheet (platform: openMenuProductSheet / updateMenuSheetTotal / addActiveMenuProductToCart) ---------- */
let cur = null;   // { p, qty, note }
export function openItem(id) {
  const p = P[id];
  if (!p || !p.available) return;
  if (remaining(id) <= 0) { toast(t("max_reached")); return; }
  ensure("itemSheet", "sheet item-sheet"); ensure("noteModal", "sheet small note-modal");
  cur = { p, qty: 1, note: "" };
  const groups = p.options.map(g => {
    const single = g.type !== "checkbox";
    const vals = g.values.map(v => `<label class="choice"><input type="${single ? "radio" : "checkbox"}" name="g${g.id}" value="${v.id}" data-price="${v.price}"><span>${esc(v.name)}</span>${v.price ? `<span class="x">+ ${money(v.price)}</span>` : ""}</label>`).join("");
    const none = single && !g.required ? `<label class="choice"><input type="radio" name="g${g.id}" value="" checked><span>${t("none")}</span></label>` : "";
    return `<div class="og" data-g="${g.id}" data-req="${g.required}">
      <div class="og-h"><span>${esc(g.name)}</span>${g.required ? `<span class="req-star" aria-hidden="true">*</span>` : `<span class="og-hint">(${t("optional")})</span>`}</div>
      ${none}${vals}<p class="og-err" hidden>${t("required_err")}</p></div>`;
  }).join("");
  const d = openSheet("#itemSheet", `
    <button type="button" class="sheet-x" data-close aria-label="${t("close")}">✕</button>
    <div class="is-img"><img src="${p.img}" alt="${esc(p.name)}"></div>
    <div class="is-body">
      <h2 class="is-title" id="itemName">${esc(p.name)}</h2>
      ${p.desc ? `<p class="is-desc">${esc(p.desc)}</p>` : ""}
      <div class="is-price" id="isPrice"></div>
      ${p.kcal || p.allergens?.length || p.allergy ? `<div class="is-facts">${p.kcal ? `<span class="kcal">🔥 ${p.kcal} ${t("kcal")}</span>` : ""}${p.allergens?.length ? `<span class="allergens"><b>${t("contains")}:</b> ${esc(p.allergens.join(lang === "ar" ? "، " : ", "))}</span>` : ""}${p.allergy ? `<span class="allergy-note">${esc(p.allergy)}</span>` : ""}</div>` : ""}
      ${groups ? `<h3 class="is-opts-h">${t("options_h")}</h3><form id="itemForm" onsubmit="return false">${groups}</form>` : ""}
      <div class="note-row"><span class="note-q"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg><span><b>${t("note_q")}</b><small id="noteSum"></small></span></span>
        <button type="button" class="link-btn" id="noteOpen">${t("note_add")}</button></div>
      <p class="no-returns">${t("no_returns")}. <a href="${CFG.routes.returns}">${t("no_returns_more")}</a></p>
    </div>
    <div class="sh-foot">
      <div class="stepper"><button type="button" class="ghost" id="iMinus" aria-label="${t("qty_dec")}">−</button><span id="iQty">1</span><button type="button" class="ghost" id="iPlus" aria-label="${t("qty_inc")}">+</button></div>
      <button type="button" class="btn primary" id="iAdd"></button>
    </div>`);
  d.setAttribute("aria-labelledby", "itemName");
  d.onchange = e => { const og = e.target.closest(".og"); if (og) { og.classList.remove("err"); $(".og-err", og).hidden = true; } updItem(); };
  $("#iMinus", d).onclick = () => { cur.qty = Math.max(1, cur.qty - 1); updItem(); };
  $("#iPlus", d).onclick = () => { if (cur.qty < Math.min(99, remaining(p.id))) cur.qty++; else toast(t("max_reached")); updItem(); };
  $("#noteOpen", d).onclick = openNote;
  $("#iAdd", d).onclick = addCurrent;
  d.scrollTop = 0;
  updItem();
}
function itemUnit() {
  return cur.p.price + $$("#itemSheet input:checked").reduce((a, i) => a + (+i.dataset.price || 0), 0);
}
// A busy shop adds its extra wait to the item's preparation time.
const prepMinutes = p => (p.prep || 0) + (CFG.shop?.busy_extra || 0);
function updItem() {
  const p = cur.p, u = itemUnit();
  // An offer: the price before it, struck through (FEATURE-REVIEW item 11)
  const was = p.was ? p.was + (u - p.price) : null;
  $("#isPrice").innerHTML = `${was ? `<s class="was">${money(was)}</s> ` : ""}<b>${money(u)}</b>${prepMinutes(p) ? `<span class="prep">⏱ ${t("prep")}: ${prepMinutes(p)} ${t("min")}</span>` : ""}`;
  $("#iQty").textContent = cur.qty;
  $("#iAdd").textContent = `${t("add_item")} • ${money(u * cur.qty)}`;
  $("#noteSum").textContent = cur.note;
  $("#noteOpen").textContent = cur.note ? t("note_edit") : t("note_add");
}
function markGroupErrors(ids) {
  const d = $("#itemSheet"); let first = null;
  $$(".og", d).forEach(g => {
    const bad = ids.includes(+g.dataset.g);
    g.classList.toggle("err", bad); $(".og-err", g).hidden = !bad;
    if (bad && !first) first = g;
  });
  first?.scrollIntoView({ behavior: "smooth", block: "center" });
  return !!first;
}
async function addCurrent() {
  const d = $("#itemSheet"), values = [], missing = [];
  $$(".og", d).forEach(g => {
    const picked = $$("input:checked", g).filter(i => i.value);
    if (g.dataset.req === "true" && !picked.length) missing.push(+g.dataset.g);
    picked.forEach(i => values.push(+i.value));
  });
  if (markGroupErrors(missing)) return;
  const btn = $("#iAdd", d); btn.disabled = true;
  const r = await addLine(cur.p.id, cur.qty, values, cur.note);
  btn.disabled = false;
  if (r.errors) {
    const ids = Object.keys(r.errors).map(k => +(k.match(/^options\.(\d+)$/) || [])[1]).filter(Boolean);
    if (!markGroupErrors(ids)) toast(firstError(r.errors));
    return;
  }
  d.close(); toast(t("added"));
}
// Note modal (platform psMenuProductNoteModal: 250 characters, counter, Close / Save)
function openNote() {
  const m = openSheet("#noteModal", `<div class="sh-in"><h3 class="nm-title">${t("note_q")}</h3>
    <textarea id="noteDraft" maxlength="250" placeholder="${t("note_ph")}">${esc(cur.note)}</textarea>
    <div class="count"><span id="noteCount">${cur.note.length}</span>/250</div>
    <div class="nm-actions"><button type="button" class="btn outline sm" data-close>${t("close")}</button><button type="button" class="btn primary sm" id="noteSave">${t("note_save")}</button></div></div>`, true);
  const ta = $("#noteDraft", m);
  ta.oninput = () => { $("#noteCount", m).textContent = ta.value.length; };
  $("#noteSave", m).onclick = () => {
    if (ta.value.length > 250) { toast(t("note_long")); return; }
    cur.note = ta.value.trim(); m.close(); updItem();
  };
  ta.focus();
}

/* ---------- header badge and cart bar ---------- */
function renderCartUI() {
  const n = state.count;
  $$(".bag-count").forEach(el => { el.textContent = n; el.hidden = !n; });
  const bar = $("#cartBar");
  if (bar) {
    bar.classList.toggle("on", n > 0);
    bar.setAttribute("aria-hidden", n > 0 ? "false" : "true");
    bar.tabIndex = n > 0 ? 0 : -1;
    $("[data-cart-count]", bar).textContent = n;
    $("[data-cart-total]", bar).textContent = state.subtotal_label;
  }
  document.documentElement.classList.toggle("has-cart", !!(bar && n > 0));
}

/* ---------- table session: timer, call the waiter, people count ---------- */
// Platform formatQrRemainingHuman + clock: "ينتهي الوقت خلال: 29 دقيقة (29:41)"
function remainingText(sec) {
  const m = Math.floor(sec / 60), clock = `${String(m).padStart(2, "0")}:${String(sec % 60).padStart(2, "0")}`;
  let human;
  if (lang === "ar") human = m >= 1 ? (m === 1 ? "دقيقة" : m === 2 ? "دقيقتان" : m <= 10 ? `${m} دقائق` : `${m} دقيقة`) : `${sec} ث`;
  else human = m >= 1 ? `${m} ${m === 1 ? "minute" : "minutes"}` : `${sec} s`;
  return `${t("qr_remaining")}: ${human} (${clock})`;
}
const tableBar = $("#tableBar");
if (tableBar) {
  const until = Date.now() + (+tableBar.dataset.secondsLeft || 0) * 1000;
  let tick = 0;
  const upd = () => {
    const sec = Math.max(0, Math.round((until - Date.now()) / 1000));
    if (!sec) {   // platform maybeExpireQrContext: the server has dropped the session; tell the guest and reload
      clearInterval(tick); alert(t("qr_expired")); location.reload(); return;
    }
    $("#tbTimer").textContent = remainingText(sec);
  };
  upd(); tick = setInterval(upd, 1000);
}
// Call the waiter (platform ensureCallWaiterModal): the call shows on the live orders screen, then the button counts
// down the platform's 5-minute cooldown, which the server also checks.
const waiterSheet = $("#waiterSheet");
const waiterBtn = $("#waiterBtn");
let waiterTimer = 0;
function waiterCooldown(seconds) {
  clearInterval(waiterTimer);
  let left = Math.max(0, seconds | 0);
  const paint = () => {
    const mmss = `${String(Math.floor(left / 60)).padStart(2, "0")}:${String(left % 60).padStart(2, "0")}`;
    waiterBtn.disabled = left > 0;
    waiterBtn.textContent = left > 0 ? `⏱ ${mmss}` : waiterBtn.dataset.label;
    const wait = $("#waiterWait");
    wait.hidden = left <= 0;
    wait.textContent = t("waiter_wait").replace(":t", mmss);
  };
  paint();
  if (left > 0) waiterTimer = setInterval(() => { left--; paint(); if (left <= 0) clearInterval(waiterTimer); }, 1000);
}
if (waiterSheet && waiterBtn) {
  fetch(CFG.routes.waiterStatus, { credentials: "same-origin", headers: { Accept: "application/json" } })
    .then(r => r.json()).then(d => waiterCooldown(d.cooldown_remaining_seconds)).catch(() => {});
  waiterBtn.addEventListener("click", () => { $("textarea", waiterSheet).value = ""; waiterSheet.showModal(); $("textarea", waiterSheet).focus(); });
  $("#waiterForm").addEventListener("submit", async e => {
    e.preventDefault();
    const { res, data } = await post("POST", CFG.routes.waiter, { note: $("textarea", waiterSheet).value });
    if (res.ok) { waiterSheet.close(); toast(data.message || t("waiter_sent")); }
    else toast(data.message || t("error"));
    if (data.cooldown_remaining_seconds) waiterCooldown(data.cooldown_remaining_seconds);
  });
}
const qrPop = $("#qrPop");
export function askPeople() {
  if (!qrPop) return;
  let n = Math.max(1, session?.people || 1);
  const show = () => { $("#pN", qrPop).textContent = n; };
  show();
  $("#pMinus", qrPop).onclick = () => { n = Math.max(1, n - 1); show(); };
  $("#pPlus", qrPop).onclick = () => { n = Math.min(session?.max_people || 99, n + 1); show(); };
  $("#pGo", qrPop).onclick = async () => {
    const { res, data } = await post("POST", CFG.routes.people, { people: n });
    if (!res.ok) { toast(data.message || t("error")); return; }
    if (session) session.people = data.people;
    qrPop.close();
    window.Livewire?.dispatch("people-updated");
  };
  if (!qrPop.open) qrPop.showModal();
}
if (qrPop?.hasAttribute("data-open-on-load")) askPeople();
document.addEventListener("click", e => { if (e.target.closest("[data-edit-people]")) askPeople(); });

export const TL = {
  P, $, $$, fmt, esc, t, tf, lang, money, catalog, session,
  get state() { return state; },
  onCart(f) { cartHooks.push(f); },
  qtyOf, plainQtyOf, remaining, addLine, addDirect, decProduct, setLineQty, openItem, openSheet, closeAll, ensure, toast, askPeople
};
window.TL = TL;
