/*
 * Home screen and order notifications (protocol Step 10, item 30).
 * - Registers /sw.js (static files and the offline page only; never prices, pages or orders).
 * - The install card: after the first order or on the second visit, never once closed. Android shows the browser's
 *   own install prompt; an iPhone gets the "Share → Add to Home Screen" hint.
 * - The notification card on the page of an open order: permission is asked only when the customer taps it, never on
 *   the first visit. On an iPhone, Web Push works only from the site added to the home screen.
 */
const CFG = window.TL_CONFIG || {};
const P = CFG.pwa || {};
const s = key => (P.strings || {})[key] || key;
const store = {
  get: key => { try { return localStorage.getItem(key); } catch (e) { return null; } },
  set: (key, value) => { try { localStorage.setItem(key, value); } catch (e) { /* private mode */ } },
};
const standalone = () => window.matchMedia("(display-mode: standalone)").matches || navigator.standalone === true;
// An iPad on iPadOS says "Macintosh" in its user agent but has a touch screen
const iphone = () => /iphone|ipad|ipod/i.test(navigator.userAgent) || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1);

// --- Service worker -------------------------------------------------------------------------------------------
let registration = null;
if ("serviceWorker" in navigator && window.isSecureContext) {
  registration = navigator.serviceWorker.register("/sw.js", { scope: "/" }).catch(() => null);
}

// --- Visits and the first order -------------------------------------------------------------------------------
try {
  if (!sessionStorage.getItem("tl_seen")) {
    sessionStorage.setItem("tl_seen", "1");
    store.set("tl_visits", String((+store.get("tl_visits") || 0) + 1));
  }
} catch (e) { /* storage blocked */ }
if (/^\/orders\/[^/]+$/.test(location.pathname)) store.set("tl_ordered", "1");

// --- Install card ---------------------------------------------------------------------------------------------
let installEvent = null;
window.addEventListener("beforeinstallprompt", event => {
  event.preventDefault();
  installEvent = event;
  showInstall();
});
window.addEventListener("appinstalled", () => { store.set("tl_install_closed", "1"); document.getElementById("installCard")?.remove(); });

function wantsInstall() {
  if (standalone() || store.get("tl_install_closed") === "1") return false;
  if (document.body.dataset.page === "checkout") return false;
  return store.get("tl_ordered") === "1" || (+store.get("tl_visits") || 0) >= 2;
}

function showInstall() {
  if (document.getElementById("installCard") || !wantsInstall()) return;
  const ios = iphone() && !installEvent;
  if (!installEvent && !ios) return;
  const card = document.createElement("aside");
  card.id = "installCard";
  card.className = "install-card";
  card.setAttribute("role", "dialog");
  card.setAttribute("aria-labelledby", "installTitle");
  card.innerHTML = `<img src="/icons/icon-192.png" alt="" width="48" height="48">
    <div class="ic-text"><b id="installTitle">${s("install_title")}</b><small>${ios ? s("install_ios") : s("install_text")}</small></div>
    ${ios ? "" : `<button type="button" class="btn primary ic-add">${s("install_btn")}</button>`}
    <button type="button" class="ic-x" aria-label="${s("install_close")}">✕</button>`;
  card.querySelector(".ic-x").onclick = () => { store.set("tl_install_closed", "1"); card.remove(); };
  const add = card.querySelector(".ic-add");
  if (add) add.onclick = async () => {
    const event = installEvent; installEvent = null;
    card.remove();
    if (!event) return;
    event.prompt();
    const choice = await event.userChoice.catch(() => null);
    if (choice?.outcome === "accepted") store.set("tl_install_closed", "1");
  };
  document.body.appendChild(card);
}
if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", showInstall); else showInstall();

// --- Order notifications --------------------------------------------------------------------------------------
const b64 = text => {
  const pad = "=".repeat((4 - (text.length % 4)) % 4);
  const raw = atob((text + pad).replace(/-/g, "+").replace(/_/g, "/"));
  return Uint8Array.from(raw, c => c.charCodeAt(0));
};

function setupPushCard() {
  const card = document.getElementById("pushCard");
  if (!card || card.dataset.ready) return;
  card.dataset.ready = "1";
  const say = text => { card.querySelector(".pc-text").textContent = text; };
  const hideButtons = () => card.querySelectorAll("button").forEach(b => b.remove());

  if (!P.push_key || !window.isSecureContext || !("serviceWorker" in navigator)) return;
  const pushOk = "PushManager" in window && "Notification" in window;
  if (!pushOk) {
    // An iPhone gets Web Push only from the home-screen site
    if (iphone() && !standalone()) { say(s("card_iphone")); hideButtons(); card.hidden = false; }
    return;
  }
  if (Notification.permission === "denied") return;
  if (store.get("tl_push_later") === card.dataset.order) return;

  const subscribe = async () => {
    if (!(await registration)) throw new Error("no worker");
    const ready = await navigator.serviceWorker.ready;
    const sub = (await ready.pushManager.getSubscription())
      || await ready.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64(P.push_key) });
    const res = await fetch(card.dataset.url, {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content || "" },
      body: JSON.stringify(sub.toJSON()),
    });
    if (!res.ok) throw new Error(String(res.status));
  };

  // Already allowed: subscribe quietly for this order, no card
  if (Notification.permission === "granted") { subscribe().catch(() => {}); return; }

  card.hidden = false;
  card.querySelector(".pc-on").onclick = async () => {
    const permission = await Notification.requestPermission();
    if (permission !== "granted") { say(s("card_denied")); hideButtons(); return; }
    try { await subscribe(); say(s("card_done")); } catch (e) { say(s("card_failed")); }
    hideButtons();
  };
  card.querySelector(".pc-later").onclick = () => { store.set("tl_push_later", card.dataset.order); card.hidden = true; };
}
if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", setupPushCard); else setupPushCard();
document.addEventListener("livewire:navigated", setupPushCard);
