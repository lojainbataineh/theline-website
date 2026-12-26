/* The Line home page: the scroll story (Baianati). Nothing here sends an order or a message.
   Scenes come from data/scenes.json only (passed in as window.TL_STORY by pages/home.blade.php after
   App\Shop\Story has resolved media paths and dropped buttons that point at items no longer on the menu).
   Ordering (cart, item sheet, cart bar, table session) is shared with the menu and checkout: shop.js.
   Ported from the approved prototype (prototype/app.js). */
import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { P, $, $$, fmt, t, tf, esc, money, session, TL, addLine, openItem, addDirect, openSheet, closeAll, toast, firstError } from "./shop";
import { initReveal } from "./reveal";

const CFG = window.TL_CONFIG || {};
const clamp = v => Math.min(1, Math.max(0, v));
const qs = new URLSearchParams(location.search);
const lang = CFG.locale || "ar";

/* ---------- state ---------- */
const state = { build: { on: {}, opt: {} }, heroQty: 1 };

/* ---------- story panels ---------- */
let story = null;   // { cfg, total, scenes: [{ def, el, panel, img, video, a, z, pa, pz }] }
let BUILD = null;   // set up from the first scene with layout "build"
const tx = o => (o && (o[lang] ?? o.ar)) || "";
const warned = new Set();
const warn = msg => { if (!warned.has(msg)) { warned.add(msg); console.warn("scenes.json: " + msg); } };
const okProduct = id => { const ok = !!(P[id] && P[id].available); if (!ok) warn(`product ${id} is missing or unavailable on the menu; skipped`); return ok; };

function buttonHTML(b) {
  const prod = b.action === "item" || b.action === "add_item";
  if (prod && !okProduct(b.product)) return "";
  const arg = b.action === "scene" ? `data-scene="${esc(b.scene || "")}" data-at="${+b.at || 0}"`
    : b.action === "menu" ? `data-cat="${b.category ?? ""}"`
    : prod ? `data-product="${b.product}"` : "";
  return `<button type="button" class="btn ${b.style === "outline" ? "outline" : "primary"}" data-act="${esc(b.action)}" ${arg}>${esc(tx(b.label))}</button>`;
}
const btnRow = (bs, first = "") => (bs && bs.length) || first ? `<div class="btn-row">${first}${(bs || []).map(buttonHTML).join("")}</div>` : "";

/* build: the base product's own option groups are the choices; add-ons are real products (ids from the scene) */
function setupBuild(def) {
  const c = def.build || {};
  if (!okProduct(c.base)) return null;
  const rows = [];
  if (c.meal && okProduct(c.meal)) rows.push({ key: "meal", id: c.meal, delta: () => P[c.meal].price - P[c.base].price, label: () => P[c.meal].name });
  // Add-ons are added as they are; one with a required choice belongs in the item sheet, not here
  (c.addons || []).filter(okProduct).forEach(id => {
    if (P[id].options.some(g => g.required)) { warn(`add-on ${id} has a required option; skipped`); return; }
    rows.push({ key: "a" + id, id, delta: () => P[id].price, label: () => P[id].name });
  });
  return { scene: def.id, base: c.base, meal: c.meal, groups: P[c.base].options, rows };
}
const isOn = r => !!state.build.on[r.key];
const buildMain = () => (state.build.on.meal ? BUILD.meal : BUILD.base);
const optSel = () => Object.entries(state.build.opt).flatMap(([g, vs]) => vs.map(v => ({ g: +g, v })));
const findVal = s => P[BUILD.base].options.find(g => g.id === s.g)?.values.find(v => v.id === s.v);
const optPrice = () => optSel().reduce((a, s) => a + (findVal(s)?.price || 0), 0);
const missingReq = () => BUILD.groups.some(g => g.required && !(state.build.opt[g.id] || []).length);
const buildTotal = () => P[buildMain()].price + optPrice() + BUILD.rows.filter(r => r.key !== "meal" && isOn(r)).reduce((s, r) => s + r.delta(), 0);

function buildPanelHTML(d) {
  if (!BUILD) return "";
  const groups = BUILD.groups.map(g => {
    const picked = state.build.opt[g.id] || [];
    return `<div class="b-group"><p class="b-gh">${esc(g.name)} ${g.required ? `<span class="need">(${t("required")})</span>` : `<span class="og-hint">(${t("optional")})</span>`}</p>
      <div class="chips">${g.values.map(v => `<button type="button" class="chip" data-bg="${g.id}" data-v="${v.id}" data-single="${g.type !== "checkbox"}" aria-pressed="${picked.includes(v.id)}">${esc(v.name)}${v.price ? ` <small>+${fmt(v.price)}</small>` : ""}</button>`).join("")}</div></div>`;
  }).join("");
  const rows = BUILD.rows.map(r => {
    const on = isOn(r);
    return `<button type="button" class="opt" data-b="${r.key}" aria-pressed="${on}"><span class="nm">${esc(r.label())}</span><span class="pr">+${fmt(r.delta())}</span><span class="ck">${on ? "✓" : "+"}</span></button>`;
  }).join("");
  return `<h2 class="d-l">${esc(tx(d.text?.title))}</h2><p class="sub">${esc(P[BUILD.base].name)} — ${money(P[BUILD.base].price)}</p>
    ${groups}${rows ? `<div class="build-rows">${rows}</div>` : ""}
    <div class="build-total"><span>${t("total")}</span> <b>${money(buildTotal())}</b></div>${btnRow(d.buttons)}`;
}
function chosenText() {
  const opts = optSel().map(findVal).filter(Boolean).map(v => v.name);
  const adds = BUILD.rows.filter(isOn).map(r => P[r.id].name);
  const parts = [opts.length ? `${t("with")} ${opts.join(" · ")}` : "", adds.length ? "+ " + adds.join(" · ") : ""].filter(Boolean);
  return parts.length ? parts.join(" ") : t("plain");
}
function itemPanelHTML(d) {
  const it = d.item || {};
  const linked = !!(it.from_build && BUILD);
  if (!linked && !okProduct(it.product)) return "";
  const main = P[linked ? buildMain() : it.product];
  const price = (linked ? buildTotal() : main.price) * state.heroQty;
  return `<h2 class="d-xl">${esc(tx(d.text?.title) || main.name)}</h2><p class="lead">${esc(main.desc || "")}</p>${linked ? `<p class="chosen">${esc(chosenText())}</p>` : ""}
    <div class="hero-buy"><b class="price-l">${money(price)}</b>
      <div class="stepper" role="group" aria-label="${t("qty")}"><button type="button" class="ghost" data-act="qty" data-d="-1" aria-label="${t("qty_dec")}">−</button><span>${state.heroQty}</span><button type="button" class="ghost" data-act="qty" data-d="1" aria-label="${t("qty_inc")}">+</button></div></div>
    ${btnRow(d.buttons, `<button type="button" class="btn primary" data-act="add_scene" data-scene="${esc(d.id)}">${t("add_to_bag")}</button>`)}`;
}
async function addFromScene(d) {
  const it = d.item || {}, q = state.heroQty;
  if (it.from_build && BUILD) {
    if (missingReq()) { toast(t("options_needed")); jumpToScene(BUILD.scene, 0.13); return; }
    const r = await addLine(buildMain(), q, optSel().map(s => s.v));
    if (r.errors) { toast(firstError(r.errors)); return; }
    for (const row of BUILD.rows.filter(x => x.key !== "meal" && isOn(x))) {
      const ra = await addLine(row.id, q, []);
      if (ra.errors) { toast(firstError(ra.errors)); return; }
    }
  } else {
    const p = P[it.product];
    if (p.options.length) { openItem(p.id); return; }
    const r = await addLine(p.id, q, []);
    if (r.errors) { toast(firstError(r.errors)); return; }
  }
  toast(t("added"));
}

const textPanel = (tag, cls) => d => `<${tag} class="${cls}">${esc(tx(d.text?.title))}</${tag}>${d.text?.body ? `<p class="lead">${esc(tx(d.text.body))}</p>` : ""}${btnRow(d.buttons)}`;
const PANEL_HTML = {
  hero: d => `<h1 class="d-xl"><span>${esc(tx(d.text?.title))}</span>${d.text?.title_accent ? ` <em>${esc(tx(d.text.title_accent))}</em>` : ""}</h1>${d.text?.body ? `<p class="lead">${esc(tx(d.text.body))}</p>` : ""}${btnRow(d.buttons)}${d.text?.cue ? `<p class="cue">${esc(tx(d.text.cue))}</p>` : ""}`,
  caption: textPanel("h2", "d-l"),
  feature: textPanel("h2", "d-l"),
  build: buildPanelHTML,
  item: itemPanelHTML,
  channels: d => `<h2 class="d-l">${esc(tx(d.text?.title))}</h2><div class="ways">${waysHTML()}</div>${btnRow(d.buttons)}`
};
function renderStory() {
  if (!story) return;
  story.scenes.forEach(s => {
    const f = PANEL_HTML[s.def.layout];
    if (!f) warn(`scene "${s.def.id}" has unknown layout "${s.def.layout}"; its panel stays empty`);
    s.panel.innerHTML = f ? f(s.def) : "";
  });
}
$("#stage").addEventListener("click", e => {
  if (!BUILD) return;
  const c = e.target.closest("[data-bg]");
  if (c) {
    const g = +c.dataset.bg, v = +c.dataset.v, cur = state.build.opt[g] || [];
    state.build.opt[g] = cur.includes(v) ? cur.filter(x => x !== v) : c.dataset.single === "true" ? [v] : [...cur, v];
    renderStory(); return;
  }
  const b = e.target.closest("[data-b]");
  if (b) { const k = b.dataset.b; state.build.on[k] = !state.build.on[k]; renderStory(); }
});

/* ---------- channels: the shop's real ones (BRIEF §4, §8): table QR, pickup; delivery only when switched on ---------- */
const ICON = {
  delivery: '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="6" cy="17" r="2.5"/><circle cx="18" cy="17" r="2.5"/><path d="M8.5 17h7M3 13h7l2-5h3l3 6.5M14 8h-2"/></svg>',
  pickup: '<svg width="30" height="30" viewBox="0 0 24 26" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 8h16l1 15H3zM8 11V6a4 4 0 0 1 8 0v5"/></svg>',
  table: '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/></svg>'
};
const unitOn = () => !!session;
function waysHTML() {
  const list = [["table", unitOn() ? session.label : t("ch_table"), unitOn() ? tf("ch_table_on", { t: session.label }) : tf("ch_table_l", { fee: CFG.shop.person_fee_label })],
    ["pickup", t("ch_pickup"), t("ch_pickup_l")]];
  if (CFG.shop.delivery) list.push(["delivery", t("ch_delivery"), t("ch_delivery_l")]);
  const picked = unitOn() ? "table" : CFG.channel;
  return list.map(([k, a, b]) => `<button type="button" class="way${k === "table" && !unitOn() ? " off" : ""}" data-ch="${k}" aria-pressed="${picked === k}">${ICON[k]}<span><b>${esc(a)}</b><small>${esc(b)}</small></span><span class="arr" aria-hidden="true">${lang === "ar" ? "←" : "→"}</span></button>`).join("");
}
// Pickup (or delivery, when on) goes through /order/{channel}, which remembers it for checkout and opens the menu.
function chooseChannel(k) {
  if (k === "table") { if (unitOn()) { closeAll(); goMenu(); } else openChannels(true); return; }
  closeAll();
  location.href = `${CFG.routes.order}/${k}`;
}
document.addEventListener("click", e => { const w = e.target.closest("[data-ch]"); if (w) chooseChannel(w.dataset.ch); });
function openChannels(tableHint) {
  openSheet("#channelSheet", `<div class="sh-in"><div class="sh-top"><h2 class="d-m" id="chTitle">${t("ch_title")}</h2><button type="button" class="ghost" data-close aria-label="${t("close")}">✕</button></div>
    <p class="meta">${t("ch_pick_then_menu")}</p><div class="ways">${waysHTML()}</div>
    ${tableHint ? `<p class="note">${t("table_hint")}</p>` : ""}</div>`);
}

/* ---------- navigation ---------- */
const goMenu = cat => { location.href = CFG.routes.menu + (cat ? `#cat-${cat}` : ""); };
document.addEventListener("click", e => {
  if (e.target.closest("[data-open=channels]")) { openChannels(false); return; }
  const a = e.target.closest("[data-act]"); if (!a) return;
  e.preventDefault();
  const d = a.dataset;
  switch (d.act) {
    case "channels": openChannels(false); break;
    case "bag": location.href = CFG.routes.checkout; break;
    case "menu": goMenu(d.cat ? +d.cat : null); break;
    case "item": openItem(+d.product); break;
    case "add_item": addDirect(+d.product); break;
    case "scene": jumpToScene(d.scene, +d.at || 0); break;
    case "layout": { const s = story && story.scenes.find(x => x.def.layout === d.layout); if (s) jumpToScene(s.def.id, +d.at || 0); break; }
    case "qty": state.heroQty = Math.min(99, Math.max(1, state.heroQty + +d.d)); renderStory(); break;
    case "add_scene": { const s = story.scenes.find(x => x.def.id === d.scene); if (s) addFromScene(s.def); break; }
    default: warn(`unknown button action "${d.act}"`);
  }
});

/* ---------- story engine (scroll length, fades, video scrub: all from scenes.json) ---------- */
const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
const conn = navigator.connection || {};
const slow = conn.saveData || /(^|-)(2g|3g)$/.test(conn.effectiveType || "") || (navigator.deviceMemory && navigator.deviceMemory <= 2) || (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2);
const staticMode = reduced || qs.has("static");
const useVideo = !staticMode && !slow && !qs.has("novideo");
if (staticMode) document.documentElement.classList.add("static");
else gsap.registerPlugin(ScrollTrigger);
const beatPx = () => innerHeight * ((story && story.cfg.beat_vh) || 29) / 100;
const mix = (a, b, k) => "#" + [0, 2, 4].map(i => Math.round(parseInt(a.substr(i + 1, 2), 16) * (1 - k) + parseInt(b.substr(i + 1, 2), 16) * k).toString(16).padStart(2, "0")).join("");
const bgMix = k => mix("#141212", "#F4F2EE", k);   // ink → studio paper
// How a poster moves while its scene has no video (local = 0..1 through the scene)
const STILL = {
  push: l => `scale(${1.04 + l * 0.12}) translate3d(${(l - .5) * -2}%,0,0)`,
  float: l => `translate3d(0,${(1 - l) * 4}%,0) scale(${0.92 + l * 0.1}) rotate(${(l - .5) * 2}deg)`,
  tilt: l => `translate3d(0,${(1 - l) * 4}%,0) scale(${0.92 + l * 0.1}) rotate(${(l - .5) * 5}deg)`
};

function jumpToScene(id, at = 0) {
  if (!story) return;
  const s = story.scenes.find(x => x.def.id === id);
  if (staticMode) { (s || story.scenes[0]).el.scrollIntoView({ behavior: "smooth" }); return; }
  const beat = s ? s.a + at * (s.z - s.a) : 0;
  scrollTo({ top: $("#story").offsetTop + beat * beatPx(), behavior: reduced ? "auto" : "smooth" });
}

function buildStage(cfg) {
  story = { cfg, total: 0, scenes: [] };
  const stage = $("#stage");
  let a = 0;
  cfg.scenes.forEach((def, k) => {
    const m = def.media || {};
    const el = document.createElement("div");
    el.className = `scene ${def.theme === "studio" ? "studio" : "dark"} l-${def.layout}`;
    el.dataset.scene = def.id;
    el.innerHTML = `<div class="media${m.fit === "contain" ? " product" : ""}">${m.poster ? `<img src="${esc(m.poster)}" alt="" ${k ? 'loading="lazy"' : 'fetchpriority="high"'}>` : ""}${m.video && useVideo ? `<video muted playsinline preload="auto"></video>` : ""}</div><div class="panel panel-${def.layout}"></div>`;
    stage.appendChild(el);
    const z = a + (+def.beats || 6), p = def.panel || { in: 0, out: z - a };
    story.scenes.push({ def, el, a, z, pa: a + p.in, pz: a + p.out, panel: $(".panel", el), img: $(".media img", el), video: $(".media video", el) });
    a = z;
  });
  story.total = a;
  $("#story").style.setProperty("--beats", a);
  document.documentElement.style.setProperty("--beat", (cfg.beat_vh || 29) + "vh");
}

const pending = new Map();
function seek(v, time) {
  pending.set(v, time);
  if (!v.seeking && Math.abs(v.currentTime - time) > 0.001) v.currentTime = time;
}
// Each clip is downloaded whole and played from a Blob URL, so scrubbing works on servers without HTTP Range
// support. The first two clips load at once; each later clip loads when it or the scene before it shows.
function setupVideos() {
  const mobile = matchMedia("(max-width: 820px)").matches;
  story.scenes.forEach((s, k) => {
    const v = s.video; if (!v) return;
    const m = s.def.media;
    const fail = why => { warn(`video for scene "${s.def.id}" did not load (${why}); the poster stays`); v.remove(); s.video = null; };
    v.addEventListener("loadedmetadata", () => { v.parentElement.classList.add("has-video"); render(curB); }, { once: true });
    v.addEventListener("error", () => fail("decode"), { once: true });
    v.addEventListener("seeked", () => { const t2 = pending.get(v); if (t2 != null && Math.abs(v.currentTime - t2) > 0.001) v.currentTime = t2; });
    s.loadVideo = () => {
      if (s.loading) return; s.loading = true;
      fetch((mobile && m.video_mobile) || m.video)
        .then(r => { if (!r.ok) throw new Error("HTTP " + r.status); return r.blob(); })
        .then(b => { if (s.video) v.src = URL.createObjectURL(b); })
        .catch(e => fail(e.message));
    };
    if (k < 2) s.loadVideo();
  });
}

let curB = 0;
function render(b) {
  curB = b;
  const S = story.scenes, last = S.length - 1, fps = story.cfg.fps || 24;
  let st = 0;
  S.forEach((s, k) => {
    const local = clamp((b - s.a) / (s.z - s.a));
    let op = k ? clamp((b - s.a + 0.3) / 0.6) : 1;
    if (k < last && b > s.z + 0.3) op = 0;
    s.el.style.opacity = op;
    s.el.classList.toggle("on", op > 0.001);
    if (op > 0) { s.loadVideo?.(); S[k + 1]?.loadVideo?.(); }
    st = st * (1 - op) + (s.def.theme === "studio" ? op : 0);   // later scenes cover earlier ones
    const v = s.video, m = s.def.media || {};
    if (v && v.parentElement.classList.contains("has-video")) {
      if (op > 0 && v.readyState >= 1) {
        const t0 = +m.start || 0, t1 = m.end != null ? +m.end : v.duration - 0.05;
        seek(v, Math.round((t0 + local * (t1 - t0)) * fps) / fps);
      }
    } else if (s.img) {
      s.img.style.transform = (STILL[m.still_motion] || STILL[s.def.theme === "studio" ? "float" : "push"])(local);
    }
    const po = Math.min(clamp((b - s.pa) * 2), clamp((s.pz - b) * 2));
    s.panel.style.opacity = po;
    s.panel.style.transform = `translate3d(0,${(1 - po) * 48}px,0)`;
    s.panel.style.pointerEvents = po > 0.5 ? "auto" : "none";
  });
  $("#stage").style.background = bgMix(st);
  document.documentElement.classList.toggle("on-light", st > 0.5);
  const bar = $("#progress"); if (bar) bar.style.width = clamp(b / story.total) * 100 + "%";
}

function initStory() {
  const all = window.TL_STORY;
  if (!all || !Array.isArray(all.scenes) || !all.scenes.length) { $("#story").hidden = true; return; }
  // The Option C stage (layout "reveal") is its own pinned section (reveal.js); any other scenes follow it here
  const revealDef = all.scenes.find(s => s.layout === "reveal");
  if (revealDef && $("#reveal")) initReveal(revealDef, $("#reveal"));
  const cfg = { ...all, scenes: all.scenes.filter(s => s.layout !== "reveal") };
  if (!cfg.scenes.length) { $("#story").hidden = true; return; }
  buildStage(cfg);
  const bdef = cfg.scenes.find(s => s.layout === "build");
  BUILD = bdef ? setupBuild(bdef) : null;
  $$('[data-act="layout"]').forEach(el => { el.hidden = !cfg.scenes.some(s => s.layout === el.dataset.layout); });
  renderStory();
  if (staticMode) { story.scenes.forEach(s => s.el.classList.add("on")); return; }
  if (useVideo) setupVideos();
  const lerp = cfg.scroll_lerp || 0.38;
  let target = 0, smooth = 0, raf = 0;
  const tick = () => {
    const d = target - smooth;
    smooth = Math.abs(d) < 0.002 || Math.abs(d) > 9 ? target : smooth + d * lerp;
    render(smooth);
    raf = smooth === target ? 0 : requestAnimationFrame(tick);
  };
  ScrollTrigger.create({
    trigger: "#story", start: "top top", end: "bottom bottom",
    onUpdate: self => { target = self.progress * story.total; if (!raf) raf = requestAnimationFrame(tick); },
    onRefresh: self => { target = smooth = self.progress * story.total; render(smooth); }
  });
  render(0);
  ScrollTrigger.refresh();
}

/* ---------- boot ---------- */
TL.onCart(() => { if (!reduced) gsap.fromTo(".bag-count", { scale: 1 }, { scale: 1.25, duration: .15, yoyo: true, repeat: 1, ease: "back.out(3)" }); });
initStory();
if (location.hash === "#ways") openChannels(false);
