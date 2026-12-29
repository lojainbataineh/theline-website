/*
 * The customer's order status, live on every page without a refresh (protocol Step 8): accepted, every step,
 * cancelled with its reason, and the payment review, within about 5 seconds. Polls GET /live/orders (read-only
 * session) every few seconds while an order is open, rests while the tab is hidden, asks at once when the tab
 * comes back, and stops when no order is open. On a change: a toast, a small chip with the order, and the order
 * page or "My orders" redraws in place.
 */
import { $, $$, t, tf, toast } from "./shop";

const CFG = window.TL_CONFIG || {};
const url = CFG.routes && CFG.routes.liveOrders;

if (url) {
  let timer = null;
  let known = null; // reference -> {stamp, status}, from the previous answer
  let busy = false;

  const chip = document.createElement("a");
  chip.className = "live-chip";
  chip.hidden = true;
  chip.setAttribute("role", "status");
  chip.setAttribute("aria-live", "polite");
  document.body.appendChild(chip);

  const onOrderPage = () => $("[data-live-order]")?.dataset.liveOrder || null;

  function paintChip(orders) {
    const open = orders.filter(o => o.open);
    const shown = open.find(o => o.reference !== onOrderPage());
    if (!shown) { chip.hidden = true; return; }
    chip.href = shown.url;
    chip.className = `live-chip st-${shown.status}`;
    chip.innerHTML = `<b dir="ltr">#${shown.number}</b><span></span>`;
    chip.querySelector("span").textContent = `${shown.status_icon ?? ""} ${shown.status_label}`.trim();
    chip.hidden = false;
  }

  function paintMyOrders(orders) {
    for (const o of orders) {
      const pill = $(`[data-live-ref="${o.reference}"] [data-live-pill]`);
      if (!pill) continue;
      pill.textContent = `${o.status_icon ?? ""} ${o.status_label}`.trim();
      pill.className = `st-pill st-${o.status}`;
    }
  }

  function announce(o, before) {
    // Same status and payment, new promised time (the team's −5 / +5): say the new time.
    const timeOnly = before.status === o.status && before.payment === o.payment_status && before.promised !== o.promised_clock;
    // Same status, new payment review (a CliQ receipt confirmed or rejected): say the payment instead.
    const what = before.status === o.status ? o.payment_label : o.status_label;
    let msg = timeOnly && o.promised_clock ? tf("live_time", { n: o.number, time: o.promised_clock }) : tf("live_toast", { n: o.number, status: what });
    if (o.status === "cancelled" && o.cancel_reason) msg += ` — ${o.cancel_reason}`;
    if (o.status === "completed" && before.status !== o.status && o.points_added) msg += ` · ${o.points_added}`;
    toast(msg);
    if (o.reference === onOrderPage() && window.Livewire) window.Livewire.dispatch("order-changed");
  }

  async function check() {
    if (busy) return;
    busy = true;
    clearTimeout(timer);
    let next = null;
    try {
      const res = await fetch(url, { headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" }, credentials: "same-origin", cache: "no-store" });
      if (res.ok) {
        const data = await res.json();
        const orders = data.orders || [];
        if (known) {
          for (const o of orders) {
            const before = known.get(o.reference);
            if (before && before.stamp !== o.stamp) announce(o, before);
            // The minutes passed (the range or the late note changed): redraw the order page quietly.
            else if (before && before.time !== o.time_stamp && o.reference === onOrderPage() && window.Livewire) window.Livewire.dispatch("order-changed");
          }
        }
        known = new Map(orders.map(o => [o.reference, { stamp: o.stamp, status: o.status, payment: o.payment_status, promised: o.promised_clock, time: o.time_stamp }]));
        paintChip(orders);
        paintMyOrders(orders);
        next = data.poll_seconds;
      } else {
        next = 15; // a server hiccup: try again a little later
      }
    } catch {
      next = 15; // offline: try again a little later
    } finally {
      busy = false;
    }
    if (next && !document.hidden) timer = setTimeout(check, next * 1000);
  }

  document.addEventListener("visibilitychange", () => {
    if (document.hidden) clearTimeout(timer);
    else check();
  });

  check();
}
