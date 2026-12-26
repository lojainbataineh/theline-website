/* The Line home page: the Option C pinned stage (Baianati), ported from the external UI package
   incoming-ui/TheLine-Option-C.zip (src/stage.tsx). Everything comes from the "reveal" scene in data/scenes.json:
   the bean opens along its crease, the iced latte rises on the stone, then one chapter per real menu item.
   Names and prices come from the live menu (window.TL_CONFIG.catalog), never from the scene file.
   Nothing here sends an order: the chapter title opens the shared item sheet (shop.js), the button opens the menu. */
import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { P, esc, money, lang, openItem } from "./shop";

const CFG = window.TL_CONFIG || {};
const tx = o => (o && (o[lang] ?? o.ar)) || "";
const ARROW_DOWN = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>';
const ARROW_OUT = '<svg width="0.6em" height="0.6em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg>';
const CREASE = "M50 0L46 10 51 22 44 43 51 55 46 65 49 75 45 83 50 100";

function stageHTML(def, chapters) {
  const r = def.reveal, i = r.intro;
  const drift = src => [1, 2, 3, 4].map(j => `<img alt="" class="drift part p${j}" src="${esc(src)}">`).join("");
  const plates = chapters.map((c, k) => `<div class="plate" data-k="${k}">${drift(c.ingredient)}<img class="drink" alt="" src="${esc(c.drink)}" style="object-position:${+c.focus || 50}% center"></div>`).join("");
  const rail = chapters.map((c, k) => `<button type="button" data-k="${k}" aria-label="${esc(P[c.product].name)}" aria-pressed="false"><img src="${esc(c.drink)}" alt="" loading="lazy"></button>`).join("");
  const btn = (def.buttons || [])[0];
  return `
  <div class="atmosphere lit" aria-hidden="true">
    <img class="roastScene" src="${esc(i.roast)}" alt="" fetchpriority="high">
    <div class="beam"></div><div class="halo"></div>
    ${[1, 2, 3, 4, 5, 6].map(n => `<img class="floating bean${n}" alt="" src="${esc(i.bean)}">`).join("")}
  </div>
  <div class="ghost" aria-hidden="true" dir="ltr">${esc(i.ghost_bean)}</div>
  <div class="focus">
    <img class="stone" src="${esc(i.stone)}" alt="">
    <div class="plates">${plates}</div>
    <div class="plate cup">
      <img alt="" class="arc" src="${esc(i.splash)}">
      <div class="rear"><img src="${esc(i.cup_rear)}" alt=""><img class="cupLogo" src="${esc(i.cup_mark)}" alt=""></div>
      ${drift(i.bean)}
      <div class="front"><img src="${esc(i.cup_front)}" alt=""><img class="cupLogo" src="${esc(i.cup_mark)}" alt=""></div>
    </div>
    <div class="opening on">
      <div class="flash"></div>
      <svg viewBox="0 0 100 100" aria-hidden="true">
        <defs>
          <clipPath id="rvLeft"><path d="M0 0H50L46 10 51 22 44 43 51 55 46 65 49 75 45 83 50 100H0Z"/></clipPath>
          <clipPath id="rvRight"><path d="M100 0H50L46 10 51 22 44 43 51 55 46 65 49 75 45 83 50 100H100Z"/></clipPath>
        </defs>
        <image class="half" href="${esc(i.bean)}" width="100" height="100" clip-path="url(#rvLeft)"/>
        <image class="half" href="${esc(i.bean)}" width="100" height="100" clip-path="url(#rvRight)"/>
        <path class="crease" pathLength="1" stroke-dasharray="1" stroke-dashoffset="1" d="${CREASE}" fill="none" stroke="#fff0d6" stroke-width=".75"/>
      </svg>
    </div>
  </div>
  <div class="rail" dir="ltr">${rail}</div>
  <div class="copy">
    <div class="heading"><small dir="ltr"></small><h1></h1><bdi class="rv-price"></bdi></div>
    ${btn ? `<button type="button" class="rv-cta" data-act="${esc(btn.action)}" data-cat="${btn.category ?? ""}">${esc(tx(btn.label))} ${ARROW_DOWN}</button>` : ""}
  </div>
  <div class="hint">${esc(tx(def.text?.cue))} ${ARROW_DOWN}</div>`;
}

export function initReveal(def, el) {
  const r = def.reveal || {};
  const chapters = (r.chapters || []).filter(c => P[c.product] && P[c.product].available && c.drink);
  if (!r.intro || !chapters.length) { el.hidden = true; return null; }
  const stops = chapters.map((c, k) => +(r.stops || [])[k] || 0.37 + k * 0.16);
  el.innerHTML = stageHTML(def, chapters);
  el.hidden = false;

  const q = s => el.querySelector(s), qa = s => [...el.querySelectorAll(s)];
  const heading = q(".heading"), small = q(".heading small"), h1 = q(".heading h1"), price = q(".rv-price");
  const ghost = q(".ghost"), atmo = q(".atmosphere"), stone = q(".stone"), cup = q(".plate.cup"), opening = q(".opening");
  const plates = qa(".plates .plate"), rail = qa(".rail button");
  const kicker = tx(def.text?.chapter_kicker) || "{n} / {total}";
  let scene = null;

  // scene: -2 = the bean opens, -1 = the iced latte, 0..n-1 = chapters
  function show(i) {
    if (i === scene) return;
    scene = i;
    const c = chapters[i], bean = i === -2;
    el.style.backgroundColor = c ? c.color : r.intro.color || "#572710";
    atmo.classList.toggle("lit", bean);
    opening.classList.toggle("on", bean);
    stone.classList.toggle("on", i === -1);
    cup.classList.toggle("on", i === -1);
    plates.forEach((p, k) => p.classList.toggle("on", k === i));
    rail.forEach((b, k) => b.setAttribute("aria-pressed", String(k === i)));
    ghost.textContent = c ? c.display : bean ? r.intro.ghost_bean : r.intro.ghost_cup;
    if (c) {
      const p = P[c.product];
      small.textContent = kicker.replace("{n}", "0" + (i + 1)).replace("{total}", "0" + chapters.length);
      h1.innerHTML = `<a href="#" data-product="${p.id}">${esc(p.name)} ${ARROW_OUT}</a>`;
      price.textContent = money(p.price);
      price.hidden = false;
    } else {
      small.textContent = r.intro.kicker || "";
      h1.textContent = tx(r.intro.title);
      price.hidden = true;
    }
    heading.classList.toggle("is-item", !!c);
  }

  el.addEventListener("click", e => {
    const a = e.target.closest("[data-product]");
    if (a) { e.preventDefault(); openItem(+a.dataset.product); return; }
    const b = e.target.closest(".rail button");
    if (b) seek(+b.dataset.k);
  });

  const conn = navigator.connection || {};
  const still = matchMedia("(prefers-reduced-motion: reduce)").matches || conn.saveData || new URLSearchParams(location.search).has("static");
  let trigger = null;
  function seek(k) {
    if (trigger) scrollTo({ top: trigger.start + (trigger.end - trigger.start) * (stops[k] + 0.05), behavior: "smooth" });
    else show(k);
  }

  if (still) { el.classList.add("is-still"); show(0); return { el }; }

  show(-2);
  gsap.registerPlugin(ScrollTrigger);
  const mm = gsap.matchMedia();
  mm.add({ phone: "(max-width: 767px)", wide: "(min-width: 768px)" }, ctx => {
    const plateWrap = q(".plates");
    const tl = gsap.timeline({
      defaults: { ease: "none" },
      scrollTrigger: {
        trigger: el, pin: true, start: "top top",
        end: () => "+=" + innerHeight * (ctx.conditions.phone ? (r.scroll_vh_phone || 240) : (r.scroll_vh || 420)) / 100,
        scrub: r.scrub ?? 0.55, invalidateOnRefresh: true
      },
      onUpdate() {
        const p = tl.progress();
        show(p < 0.125 ? -2 : p < stops[0] ? -1 : Math.max(0, stops.filter(v => p >= v).length - 1));
        // Release: the last drink fades as the stage unpins (the home page has no product card to fly into)
        plateWrap.style.opacity = p > 0.96 ? String(1 - (p - 0.96) / 0.04) : "";
      }
    });
    trigger = tl.scrollTrigger;
    tl.fromTo(".crease", { strokeDashoffset: 1 }, { strokeDashoffset: 0, duration: 4 }, 0)
      .to(".half", { x: k => (k ? "30vw" : "-30vw"), rotation: k => (k ? 45 : -45), duration: 10 }, 4)
      .to(".flash", { scaleX: 1, opacity: 1, duration: 6 }, 5)
      .to(".flash", { opacity: 0, duration: 3 }, 11)
      .to(".crease", { opacity: 0, duration: 1 }, 4)
      .to(".opening", { opacity: 0, duration: 2 }, 12)
      .fromTo(".arc", { rotation: -42, scale: 0.65 }, { rotation: 18, scale: 1, duration: 14 }, 11)
      .to(".floating", { y: k => -((k % 3) + 1) * 42, rotation: k => (k % 2 ? 38 : -52), duration: 14 }, 0)
      .to(".roastScene", { scale: 1.12, duration: 14 }, 0)
      .to(".front", { scale: 1.08, duration: 23 }, 14)
      .to(".rear", { scale: 1.03, duration: 23 }, 14)
      .to(".drift", { y: "-12svh", rotation: 65, duration: 96 }, 0)
      .to(".ghost,.rail", { opacity: 0, duration: 4 }, 96);
    const bar = document.getElementById("progress");
    const st = ScrollTrigger.create({ trigger: el, start: "top top", end: () => trigger.end, onUpdate: s => { if (bar) bar.style.width = s.progress * 100 + "%"; } });
    return () => { trigger = null; st.kill(); };
  }, el);
  return { el, mm };
}
