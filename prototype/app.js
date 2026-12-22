/* The Line home page prototype (Baianati): the scroll story. Nothing here sends an order or a message.
   Scenes come from data/scenes.json only. Ordering (cart, item sheet, cart bar, language, table session) is shared
   with the menu and checkout pages: prototype/shop.js. The menu is its own page, prototype/menu.html. */
(() => {
  "use strict";
  const { D, P, $, $$, fmt, t, tf, nm, ds, money, qs } = TL;
  const clamp = v => Math.min(1, Math.max(0, v));

  TL.strings({
    ar: {
      skip: "تخطَّ القصة إلى المنيو", nav_build: "ركّب لاتيهك",
      total: "المجموع", add_to_bag: "أضف للسلة",
      options_needed: "اختار الخيارات المطلوبة أول", required: "مطلوب", plain: "بدون إضافات", qty: "الكمية", with: "مع",
      ch_table: "على طاولتك", ch_table_l: "امسح الـQR على طاولتك، واستدعِ النادل من نفس الصفحة. {fee} عن كل شخص.",
      ch_table_on: "طاولتك جاهزة — {t}", ch_pickup: "استلام من المحل", ch_pickup_l: "شارع المدينة المنورة، إربد — بدون رسوم",
      ch_delivery: "توصيل للبيت", ch_delivery_l: "الرسوم حسب المسافة",
      ch_title: "كيف بدك تطلب؟", ch_pick_then_menu: "اختار، وبعدين اختار طلبك من المنيو.",
      table_hint: "طلب الطاولة بيبدأ لما تمسح كود الـQR الموجود على الطاولة. جرّب الرابط التجريبي:",
      menu_h: "المنيو", menu_teaser: "كل الأصناف بصفحة وحدة — اختار فئة أو شوف المنيو كامل.", full_menu: "شوف المنيو كامل",
      hours: "ساعات العمل"
    },
    en: {
      skip: "Skip the story to the menu", nav_build: "Build your latte",
      total: "Total", add_to_bag: "Add to bag",
      options_needed: "Pick the required options first", required: "Required", plain: "No extras", qty: "Quantity", with: "with",
      ch_table: "At your table", ch_table_l: "Scan the QR on your table, and call the waiter from the same page. {fee} per person.",
      ch_table_on: "Your table is set — {t}", ch_pickup: "Pickup", ch_pickup_l: "Al-Madina Al-Munawara St, Irbid — no fee",
      ch_delivery: "Home delivery", ch_delivery_l: "Fee by distance",
      ch_title: "How do you want to order?", ch_pick_then_menu: "Pick one, then choose your order from the menu.",
      table_hint: "Table orders start when you scan the QR code on the table. Try the demo link:",
      menu_h: "Menu", menu_teaser: "Every item on one page — pick a category or see the whole menu.", full_menu: "See the whole menu",
      hours: "Opening hours"
    }
  });
  const lang = () => TL.lang;

  /* ---------- state ---------- */
  const state = { channel: sessionStorage.getItem("tl_channel") || null, build: { on: {}, opt: {} }, heroQty: 1 };

  /* ---------- story panels: every scene comes from data/scenes.json ---------- */
  // ?scenes=draft previews data/scenes-draft.json (a package mapping not yet made live). Only data/scenes-*.json files.
  const draft = (qs.get("scenes") || "").match(/^[a-z0-9-]{1,40}$/);
  const SCENES_URL = draft ? `../data/scenes-${draft[0]}.json` : "../data/scenes.json";
  let story = null;   // { cfg, total, scenes: [{ def, el, panel, img, video, a, z, pa, pz }] }
  let BUILD = null;   // set up from the first scene with layout "build"
  const tx = o => (o && (o[lang()] ?? o.ar)) || "";
  const warned = new Set();
  const warn = msg => { if (!warned.has(msg)) { warned.add(msg); console.warn("scenes.json: " + msg); } };
  const visibleCats = () => D.categories.filter(c => D.products.some(p => p.cat === c.id && p.available));
  const okProduct = id => { const ok = !!(P[id] && P[id].available); if (!ok) warn(`product ${id} is missing or unavailable on the menu; skipped`); return ok; };
  const okCategory = id => { const ok = visibleCats().some(c => c.id === id); if (!ok) warn(`category ${id} is not on the menu; the button opens the whole menu`); return ok; };

  function buttonHTML(b) {
    const prod = b.action === "item" || b.action === "add_item";
    if (prod && !okProduct(b.product)) return "";
    const arg = b.action === "scene" ? `data-scene="${b.scene || ""}" data-at="${b.at || 0}"`
      : b.action === "menu" ? `data-cat="${b.category != null && okCategory(b.category) ? b.category : ""}"`
      : prod ? `data-product="${b.product}"` : "";
    return `<button class="btn ${b.style === "outline" ? "outline" : "primary"}" data-act="${b.action}" ${arg}>${tx(b.label)}</button>`;
  }
  const btnRow = (bs, first = "") => (bs && bs.length) || first ? `<div class="btn-row">${first}${(bs || []).map(buttonHTML).join("")}</div>` : "";

  /* build: the base product's own option groups are the choices; add-ons are real products (ids from the scene) */
  function setupBuild(def) {
    const c = def.build || {};
    if (!okProduct(c.base)) return null;
    const rows = [];
    if (c.meal && okProduct(c.meal)) rows.push({ key: "meal", id: c.meal, delta: () => P[c.meal].price - P[c.base].price, label: () => nm(P[c.meal]) });
    // Add-ons are added as they are; one with a required choice belongs in the item sheet, not here
    (c.addons || []).filter(okProduct).forEach(id => {
      if (P[id].options.some(g => g.required)) { warn(`add-on ${id} has a required option; skipped`); return; }
      rows.push({ key: "a" + id, id, delta: () => P[id].price, label: () => nm(P[id]) });
    });
    return { scene: def.id, base: c.base, meal: c.meal, groups: P[c.base].options, rows };
  }
  const isOn = r => !!state.build.on[r.key];
  const buildMain = () => (state.build.on.meal ? BUILD.meal : BUILD.base);
  const optSel = () => Object.entries(state.build.opt).flatMap(([g, vs]) => vs.map(v => ({ g: +g, v })));
  const optPrice = () => optSel().reduce((a, s) => a + (P[BUILD.base].options.find(g => g.id === s.g)?.values.find(v => v.id === s.v)?.price || 0), 0);
  const missingReq = () => BUILD.groups.some(g => g.required && !(state.build.opt[g.id] || []).length);
  const buildTotal = () => P[buildMain()].price + optPrice() + BUILD.rows.filter(r => r.key !== "meal" && isOn(r)).reduce((s, r) => s + r.delta(), 0);

  function buildPanelHTML(d) {
    if (!BUILD) return "";
    const groups = BUILD.groups.map(g => {
      const picked = state.build.opt[g.id] || [];
      return `<div class="b-group"><p class="b-gh">${nm(g)} ${g.required ? `<span class="need">(${t("required")})</span>` : `<span class="og-hint">(${t("optional") || ""})</span>`}</p>
        <div class="chips">${g.values.map(v => `<button class="chip" data-bg="${g.id}" data-v="${v.id}" data-single="${g.type !== "checkbox"}" aria-pressed="${picked.includes(v.id)}">${nm(v)}${v.price ? ` <small>+${fmt(v.price)}</small>` : ""}</button>`).join("")}</div></div>`;
    }).join("");
    const rows = BUILD.rows.map(r => {
      const on = isOn(r);
      return `<button class="opt" data-b="${r.key}" aria-pressed="${on}"><span class="nm">${r.label()}</span><span class="pr">+${fmt(r.delta())}</span><span class="ck">${on ? "✓" : "+"}</span></button>`;
    }).join("");
    return `<h2 class="d-l">${tx(d.text?.title)}</h2><p class="sub">${nm(P[BUILD.base])} — ${money(P[BUILD.base].price)}</p>
      ${groups}${rows ? `<div class="build-rows">${rows}</div>` : ""}
      <div class="build-total"><span>${t("total")}</span> <b>${money(buildTotal())}</b></div>${btnRow(d.buttons)}`;
  }
  function chosenText() {
    const opts = optSel().map(s => P[BUILD.base].options.find(g => g.id === s.g)?.values.find(v => v.id === s.v)).filter(Boolean).map(nm);
    const adds = BUILD.rows.filter(isOn).map(r => nm(P[r.id]));
    const parts = [opts.length ? `${t("with")} ${opts.join(" · ")}` : "", adds.length ? "+ " + adds.join(" · ") : ""].filter(Boolean);
    return parts.length ? parts.join(" ") : t("plain");
  }
  function itemPanelHTML(d) {
    const it = d.item || {};
    const linked = !!(it.from_build && BUILD);
    if (!linked && !okProduct(it.product)) return "";
    const main = P[linked ? buildMain() : it.product];
    const price = (linked ? buildTotal() : main.price) * state.heroQty;
    return `<h2 class="d-xl">${tx(d.text?.title) || nm(main)}</h2><p class="lead">${ds(main)}</p>${linked ? `<p class="chosen">${chosenText()}</p>` : ""}
      <div class="hero-buy"><b class="price-l">${money(price)}</b>
        <div class="stepper" aria-label="${t("qty")}"><button class="ghost" data-act="qty" data-d="-1" aria-label="−">−</button><span>${state.heroQty}</span><button class="ghost" data-act="qty" data-d="1" aria-label="+">+</button></div></div>
      ${btnRow(d.buttons, `<button class="btn primary" data-act="add_scene" data-scene="${d.id}">${t("add_to_bag")}</button>`)}`;
  }
  function addFromScene(d) {
    const it = d.item || {}, q = state.heroQty;
    if (it.from_build && BUILD) {
      if (missingReq()) { TL.toast(t("options_needed")); jumpToScene(BUILD.scene, 0.13); return; }
      if (!TL.addLine(buildMain(), q, optSel())) return;
      BUILD.rows.filter(r => r.key !== "meal" && isOn(r)).forEach(r => TL.addLine(r.id, q, []));
    } else {
      const p = P[it.product];
      if (p.options.length) { TL.openItem(p.id); return; }
      if (!TL.addLine(p.id, q, [])) return;
    }
    TL.toast(t("added"));
  }

  const textPanel = (tag, cls) => d => `<${tag} class="${cls}">${tx(d.text?.title)}</${tag}>${d.text?.body ? `<p class="lead">${tx(d.text.body)}</p>` : ""}${btnRow(d.buttons)}`;
  const PANEL_HTML = {
    hero: d => `<h1 class="d-xl"><span>${tx(d.text?.title)}</span>${d.text?.title_accent ? ` <em>${tx(d.text.title_accent)}</em>` : ""}</h1>${d.text?.body ? `<p class="lead">${tx(d.text.body)}</p>` : ""}${btnRow(d.buttons)}${d.text?.cue ? `<p class="cue">${tx(d.text.cue)}</p>` : ""}`,
    caption: textPanel("h2", "d-l"),
    feature: textPanel("h2", "d-l"),
    build: buildPanelHTML,
    item: itemPanelHTML,
    channels: d => `<h2 class="d-l">${tx(d.text?.title)}</h2><div class="ways">${waysHTML()}</div>${btnRow(d.buttons)}`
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
    delivery: '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="6" cy="17" r="2.5"/><circle cx="18" cy="17" r="2.5"/><path d="M8.5 17h7M3 13h7l2-5h3l3 6.5M14 8h-2"/></svg>',
    pickup: '<svg width="30" height="30" viewBox="0 0 24 26" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 8h16l1 15H3zM8 11V6a4 4 0 0 1 8 0v5"/></svg>',
    table: '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/></svg>'
  };
  function waysHTML() {
    const tableOn = TL.isTable();
    const list = [["table", t("ch_table"), tableOn ? tf("ch_table_on", { t: TL.tableLabel() }) : tf("ch_table_l", { fee: money(D.shop.per_person_fee) })],
      ["pickup", t("ch_pickup"), t("ch_pickup_l")]];
    if (D.shop.delivery_enabled) list.push(["delivery", t("ch_delivery"), t("ch_delivery_l")]);
    return list.map(([k, a, b]) => `<button class="way${k === "table" && !tableOn ? " off" : ""}" data-ch="${k}" aria-pressed="${(tableOn ? "table" : state.channel) === k}">${ICON[k]}<span><b>${a}</b><small>${b}</small></span><span class="arr" aria-hidden="true">←</span></button>`).join("");
  }
  // Pickup (or delivery, when on) is remembered and preselected at checkout; then the menu opens.
  function chooseChannel(k) {
    if (k === "table" && !TL.isTable()) { openChannels(true); return; }
    state.channel = k;
    if (!TL.session) sessionStorage.setItem("tl_channel", k);
    TL.closeAll(); goMenu();
  }
  document.addEventListener("click", e => { const w = e.target.closest("[data-ch]"); if (w) chooseChannel(w.dataset.ch); });
  function openChannels(tableHint) {
    const demo = "menu.html?table=7&source=qr";
    TL.openSheet("#channelSheet", `<div class="sh-in"><div class="sh-top"><h2 class="d-m" id="chTitle">${t("ch_title")}</h2><button class="ghost" data-close aria-label="${t("close")}">✕</button></div>
      <p class="meta">${t("ch_pick_then_menu")}</p><div class="ways">${waysHTML()}</div>
      ${tableHint ? `<p class="note">${t("table_hint")}<br><a href="${demo}" dir="ltr"><b>${demo}</b></a></p>` : ""}</div>`);
  }

  /* ---------- menu teaser (the menu is its own page) ---------- */
  function renderTeaser() {
    $("#teaserCats").innerHTML = visibleCats().map(c => `<a class="tz-cat" href="menu.html#cat-${c.id}"><span><img src="${c.img}" alt="" width="64" height="64" loading="lazy"></span>${nm(c)}</a>`).join("");
  }

  /* ---------- navigation ---------- */
  function jumpToScene(id, at = 0) {
    if (!story) return;
    const s = story.scenes.find(x => x.def.id === id);
    if (staticMode) { (s || story.scenes[0]).el.scrollIntoView({ behavior: "smooth" }); return; }
    const beat = s ? s.a + at * (s.z - s.a) : 0;
    scrollTo({ top: $("#story").offsetTop + beat * beatPx(), behavior: reduced ? "auto" : "smooth" });
  }
  const goMenu = cat => { location.href = "menu.html" + (cat ? `#cat-${cat}` : ""); };
  document.addEventListener("click", e => {
    if (e.target.closest("[data-open=channels]")) { openChannels(false); return; }
    const a = e.target.closest("[data-act]"); if (!a) return;
    e.preventDefault();
    const d = a.dataset;
    switch (d.act) {
      case "channels": openChannels(false); break;
      case "bag": location.href = "checkout.html"; break;
      case "menu": goMenu(d.cat ? +d.cat : null); break;
      case "item": TL.openItem(+d.product); break;
      case "add_item": TL.addDirect(+d.product); break;
      case "scene": jumpToScene(d.scene, +d.at || 0); break;
      case "layout": { const s = story && story.scenes.find(x => x.def.layout === d.layout); if (s) jumpToScene(s.def.id, +d.at || 0); break; }
      case "qty": state.heroQty = Math.max(1, state.heroQty + +d.d); renderStory(); break;
      case "add_scene": { const s = story.scenes.find(x => x.def.id === d.scene); if (s) addFromScene(s.def); break; }
      default: warn(`unknown button action "${d.act}"`);
    }
  });

  /* ---------- story engine (scroll length, fades, video scrub: all from scenes.json) ---------- */
  const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const conn = navigator.connection || {};
  const slow = conn.saveData || /(^|-)(2g|3g)$/.test(conn.effectiveType || "") || (navigator.deviceMemory && navigator.deviceMemory <= 2) || (navigator.hardwareConcurrency && navigator.hardwareConcurrency <= 2);
  const staticMode = reduced || qs.has("static") || !window.gsap;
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

  function buildStage(cfg) {
    story = { cfg, total: 0, scenes: [] };
    const stage = $("#stage");
    let a = 0;
    cfg.scenes.forEach((def, k) => {
      const m = def.media || {};
      const el = document.createElement("div");
      el.className = `scene ${def.theme === "studio" ? "studio" : "dark"} l-${def.layout}`;
      el.dataset.scene = def.id;
      el.innerHTML = `<div class="media${m.fit === "contain" ? " product" : ""}">${m.poster ? `<img src="${m.poster}" alt="" ${k ? 'loading="lazy"' : 'fetchpriority="high"'}>` : ""}${m.video && useVideo ? `<video muted playsinline preload="auto"></video>` : ""}</div><div class="panel panel-${def.layout}"></div>`;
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
      if (op > 0) { s.loadVideo && s.loadVideo(); S[k + 1]?.loadVideo?.(); }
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
    $("#progress").style.width = clamp(b / story.total) * 100 + "%";
  }

  async function initStory() {
    let cfg;
    try {
      const r = await fetch(SCENES_URL, { cache: "no-cache" });
      if (!r.ok) throw new Error("HTTP " + r.status);
      cfg = await r.json();
      if (!Array.isArray(cfg.scenes) || !cfg.scenes.length) throw new Error("no scenes");
    } catch (err) {
      console.error("The story could not load data/scenes.json; the page shows the menu only.", err);
      $("#story").hidden = true;
      return;
    }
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
  function bump() { if (!reduced && window.gsap) gsap.fromTo(".bag-count", { scale: 1 }, { scale: 1.25, duration: .15, yoyo: true, repeat: 1, ease: "back.out(3)" }); }
  TL.onLang(() => { renderStory(); renderTeaser(); if (window.ScrollTrigger && !staticMode) ScrollTrigger.refresh(); });
  TL.onCart(bump);
  TL.applyLang();
  TL.maybeQrPop();
  initStory();
  if (location.hash === "#ways") openChannels(false);
})();
