/* The Line prototype — checkout (Baianati).
   Baianati Platform's /checkout (source/platform-pages/checkout.*.html): step bar (cart → confirm & pay), cart lines
   and the order summary with the per-person fee rows, the WhatsApp-code sign-in sheet, the delivery method, car type
   and colour for street sales units, order notes, coupon, payment methods, then the success screen.
   Shop settings: source/admin-audit.md via prototype/data.js (table QR + pickup, cash only, per-person fee 0.50).
   Home delivery is built but OFF at launch (no distance bands; BRIEF 8.2). Nothing is ever sent from this page. */
(() => {
  "use strict";
  const { D, P, $, $$, esc, money, t, tf, nm } = TL;

  TL.strings({
    ar: {
      co_title: "سلة التسوق", from: "من", step_cart: "سلة التسوق", step_pay: "التأكيد والدفع",
      cart_empty: "سلة التسوق فارغة.", browse: "تصفح القائمة", remove: "حذف",
      summary: "ملخص الطلب", subtotal: "المجموع الفرعي", coupon_row: "كود الخصم", discounts: "خصومات على المنتجات",
      persons: "عدد الأشخاص", per_person: "الرسوم لكل شخص", persons_fee: "رسوم عدد الأشخاص", edit: "تعديل",
      shipping: "تكلفة الشحن", eta: "الوقت المتوقع للتوصيل", prep_eta: "وقت التحضير المتوقع", due: "المبلغ المستحق",
      eta_drive: "التحضير {p} د + وقت القيادة (Google)", eta_need_addr: "بعد إضافة العنوان",
      continue: "متابعة الطلب", confirm_pay: "التأكيد والدفع", back_cart: "رجوع للسلة",
      method: "طريقة التوصيل", fast: "توصيل سريع", fast_l: "توصيل خلال ٣٠–٤٥ دقيقة", pickup: "استلام من الفرع", pickup_l: "بدون رسوم توصيل",
      table_l: "بنجيبلك الطلب على الطاولة", street_l: "بنوصلك الطلب على السيارة",
      address: "العنوان", address_tap: "حدد موقعك — اضغط لإضافة عنوان", change: "تغيير",
      car_h: "نوع السيارة / لون السيارة", car_need: "مطلوب للطلبات من هذه وحدة البيع.", car_type: "نوع السيارة", car_color: "لون السيارة",
      notes: "ملاحظات الطلب (اختياري)", coupon: "رمز الخصم", apply: "تطبيق الرمز", coupon_proto: "نموذج: الرمز ما بينفحص هون.",
      pay_h: "طريقة الدفع", pay_online: "الدفع عبر الإنترنت", not_avail: "غير متوفر حالياً",
      pay_cash: "الدفع عند الاستلام", pay_cash_l: "الدفع نقداً عند استلام الطلب",
      // sign-in sheet (platform wording)
      signin: "تسجيل الدخول", signin_l: "أدخل اسمك ورقم هاتفك، ثم اضغط «إرسال الرمز» لاستلام رمز التحقق عبر واتساب.",
      name: "الاسم الكامل", phone: "رقم الهاتف", code: "رمز التحقق", send_code: "إرسال الرمز",
      signin_auto: "يُنشأ حساب جديد تلقائياً بعد التحقق — لا حاجة لصفحة تسجيل منفصلة.",
      code_proto: "نموذج: ما انبعت أي رمز. اكتب أي 4 أرقام.", signed_as: "مسجّل باسم",
      // address sheet (used only when the shop switches delivery on)
      addr_add: "إضافة عنوان", use_loc: "استخدام موقعي الحالي", loc_proto: "نموذج: الموقع ما بينقرأ هون.",
      map_ph: "الخريطة (Google Maps) بالموقع الحقيقي", addr_h: "عنوان التوصيل", addr_req: "جميع الحقول ذات * مطلوبة.",
      building: "المبنى / العنوان *", street: "الشارع *", apt: "رقم الشقة *", floor: "الطابق *", dirs: "توجيهات إضافية (اختياري)",
      addr_save: "حفظ العنوان", km: "كم", out_range: "خارج منطقة التوصيل",
      // validation
      need_fields: "عبّي الحقول المطلوبة.", need_addr: "أضف عنوان التوصيل أول.", need_car: "اكتب نوع ولون السيارة.",
      bad_phone: "رقم الهاتف لازم يكون 07XXXXXXXX.", bad_code: "اكتب رمز من 4 أرقام.",
      // success (platform wording)
      ok_title: "تمت عملية الدفع بنجاح!", ref: "رمز المرجع:", ok_prep: "التحضير المتوقع (الطلب):", ok_sum: "ملخص التوصيل",
      track: "تتبع الطلبات", home: "العودة إلى الصفحة الرئيسية", ok_proto: "هذا نموذج تجريبي: ما انبعت أي طلب ولا رسالة.",
      track_proto: "نموذج: صفحة تتبع الطلبات بتنبني بالموقع الحقيقي."
    },
    en: {
      co_title: "Shopping Cart", from: "from", step_cart: "Cart", step_pay: "Confirm and pay",
      cart_empty: "Your cart is empty.", browse: "Browse menu", remove: "Remove",
      summary: "Order summary", subtotal: "Subtotal", coupon_row: "Coupon code", discounts: "Product discounts",
      persons: "Persons", per_person: "Charge per person", persons_fee: "Person count charge", edit: "Edit",
      shipping: "Shipping", eta: "Est. delivery time", prep_eta: "Est. preparation time", due: "Amount due",
      eta_drive: "{p} min preparation + drive time (Google)", eta_need_addr: "After you add the address",
      continue: "Continue", confirm_pay: "Confirm and pay", back_cart: "Back to cart",
      method: "Delivery method", fast: "Fast delivery", fast_l: "Delivery in 30–45 minutes", pickup: "Pickup at branch", pickup_l: "No delivery fee",
      table_l: "We bring the order to your table", street_l: "We bring the order to your car",
      address: "Address", address_tap: "Set your location — tap to add an address", change: "Change",
      car_h: "Car type / Car color", car_need: "Required for orders from this sale unit.", car_type: "Car type", car_color: "Car color",
      notes: "Order notes (optional)", coupon: "Discount code", apply: "Apply", coupon_proto: "Prototype: codes are not checked here.",
      pay_h: "Payment method", pay_online: "Pay online", not_avail: "Not available at the moment",
      pay_cash: "Cash on delivery", pay_cash_l: "Pay with cash when you receive your order",
      signin: "Sign in", signin_l: "Enter your name and phone number, then tap Send code to receive a WhatsApp verification code.",
      name: "Full name", phone: "Phone number", code: "Verification code", send_code: "Send code",
      signin_auto: "New customers are registered automatically after verification — no separate sign-up needed.",
      code_proto: "Prototype: no code was sent. Type any 4 digits.", signed_as: "Signed in as",
      addr_add: "Add address", use_loc: "Use current location", loc_proto: "Prototype: location is not read here.",
      map_ph: "Map (Google Maps) on the real site", addr_h: "Delivery address", addr_req: "All fields marked with * are required.",
      building: "Building / title *", street: "Street *", apt: "Apartment no. *", floor: "Floor *", dirs: "Additional directions (optional)",
      addr_save: "Save address", km: "km", out_range: "Outside the delivery area",
      need_fields: "Fill in the required fields.", need_addr: "Add the delivery address first.", need_car: "Enter the car type and colour.",
      bad_phone: "The phone number must be 07XXXXXXXX.", bad_code: "Enter a 4-digit code.",
      ok_title: "Payment successful!", ref: "Your reference:", ok_prep: "Est. preparation (order):", ok_sum: "Delivery summary",
      track: "Track orders", home: "Back to home", ok_proto: "This is a prototype: no order or message was sent.",
      track_proto: "Prototype: the order tracking page comes with the real site."
    }
  });

  /* ---------- state (kept for the visit) ---------- */
  const S = JSON.parse(sessionStorage.getItem("tl_co") || "null") || {
    step: 1, method: D.shop.delivery_enabled && sessionStorage.getItem("tl_channel") === "delivery" ? "delivery" : "pickup",
    address: null, pay: "cash", notes: "", car: { type: "", color: "" }, user: null
  };
  if (!D.shop.delivery_enabled) S.method = "pickup";
  const save = () => sessionStorage.setItem("tl_co", JSON.stringify(S));
  const method = () => { const s = TL.session; return s ? (s.street ? "street" : "table") : S.method; };
  let done = null;   // success screen data

  const bandFee = km => { const b = D.shop.delivery_bands.find(([a, z]) => km >= a && km <= z); return b ? b[2] : null; };
  const prepMax = () => Math.max(0, ...TL.cart.map(l => P[l.id].prep || 0));
  // Platform getQrPersonCountCharge: count × rate, in a QR table session only
  function calc() {
    const sub = TL.subtotal(), m = method();
    const fee = m === "delivery" ? (S.address ? bandFee(S.address.km) : null) : 0;
    const blocked = m === "delivery" && (!D.shop.delivery_bands.length || (S.address && fee == null));
    const people = TL.people(), pfee = people * D.shop.per_person_fee;
    return { sub, m, fee, blocked, people, pfee, due: sub + (fee || 0) + pfee };
  }

  /* ---------- pieces ---------- */
  const stepBar = () => `<ol class="steps">${[["1", t("step_cart")], ["2", t("step_pay")]].map(([n, l]) =>
    `<li class="${+n === S.step ? "on" : +n < S.step ? "done" : ""}"><span>${n}</span>${l}</li>`).join("")}</ol>`;
  function summaryHTML() {
    const { sub, m, fee, blocked, people, pfee, due } = calc();
    const ship = m === "delivery" ? (blocked ? `<span class="blocked">${t("out_range")}</span>` : fee == null ? "—" : money(fee)) : money(0);
    const eta = m === "delivery" ? (S.address ? tf("eta_drive", { p: prepMax() }) : t("eta_need_addr")) : `${prepMax()} ${t("min")}`;
    // Per-person block (platform applyPersonCountSummaryPanels): shown when the fee is active and a count is set
    const personBlock = people ? `<div class="sum-person">
        <div class="sum"><span>${t("persons")}</span><span>${people} <button class="link-btn" id="editPeople">${t("edit")}</button></span></div>
        <div class="sum"><span>${t("per_person")}</span><span>${money(D.shop.per_person_fee)}</span></div>
        <div class="sum"><span>${t("persons_fee")}</span><span>${money(pfee)}</span></div>
        ${D.shop.per_person_note ? `<p class="hint">${esc(D.shop.per_person_note)}</p>` : ""}</div>` : "";
    return `<div class="sum-card"><h2>${t("summary")}</h2>
      <div class="sum"><span>${t("subtotal")}</span><b>${money(sub)}</b></div>
      <div class="sum"><span>${t("coupon_row")}</span><span>—</span></div>
      <div class="sum"><span>${t("discounts")}</span><span>${money(0)}</span></div>
      ${personBlock}
      <div class="sum"><span>${t("shipping")}</span><span>${ship}</span></div>
      <div class="sum"><span>${m === "delivery" ? t("eta") : t("prep_eta")}</span><span>${eta}</span></div>
      <div class="sum total"><span>${t("due")}</span><span>${money(due)}</span></div></div>`;
  }
  function linesHTML() {
    return TL.cart.map(l => {
      const p = P[l.id], extra = [TL.selText(l), l.note].filter(Boolean).join(" — ");
      return `<div class="cline"><img src="${p.img}" alt=""><div class="cl-body"><b>${esc(nm(p))}</b>${extra ? `<small>${esc(extra)}</small>` : ""}<span class="cl-price">${money(TL.linePrice(l))}</span></div>
        <div class="cl-act"><span class="mini-step"><button data-q="${esc(l.key)}" data-d="-1" aria-label="${t("qty_dec")}">−</button><b>${l.qty}</b><button data-q="${esc(l.key)}" data-d="1" aria-label="${t("qty_inc")}">+</button></span>
        <button class="cl-del" data-del="${esc(l.key)}" aria-label="${t("remove")}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg></button></div></div>`;
    }).join("");
  }
  const radioCard = (name, val, on, title, sub, extra = "", disabled = false) =>
    `<label class="rcard${disabled ? " off" : ""}"><input type="radio" name="${name}" value="${val}" ${on ? "checked" : ""} ${disabled ? "disabled" : ""}><span class="rc-t"><b>${title}</b><small>${sub}</small></span>${extra}</label>`;

  function step1() {
    if (!TL.cart.length) return `${stepBar()}<div class="co-empty"><p>${t("cart_empty")}</p><a class="btn primary" href="menu.html">${t("browse")}</a></div>`;
    return `${stepBar()}<div class="co-grid"><section class="co-main"><h1 class="co-h">${t("step_cart")} <span class="pill-n">${TL.count()}</span></h1>${linesHTML()}</section>
      <aside class="co-side">${summaryHTML()}<button class="btn primary block" id="goPay">${t("continue")}</button></aside></div>`;
  }
  function step2() {
    if (!TL.cart.length) { S.step = 1; save(); return step1(); }
    const m = method(), { blocked } = calc();
    let methodHTML;
    if (m === "table") methodHTML = `<div class="rcard sel"><span class="rc-t"><b>${TL.tableLabel()}</b><small>${t("table_l")}</small></span></div>`;
    else if (m === "street") methodHTML = `<div class="rcard sel"><span class="rc-t"><b>${TL.tableLabel()}</b><small>${t("street_l")}</small></span></div>
      <div class="co-box"><h3>${t("car_h")}</h3><p class="hint">${t("car_need")}</p>
        <label class="field"><span>${t("car_type")} *</span><input id="carType" value="${esc(S.car.type)}"></label>
        <label class="field"><span>${t("car_color")} *</span><input id="carColor" value="${esc(S.car.color)}"></label></div>`;
    else methodHTML = (D.shop.delivery_enabled ? radioCard("method", "delivery", m === "delivery", t("fast"), t("fast_l")) : "") +
      radioCard("method", "pickup", m === "pickup", t("pickup"), t("pickup_l"), `<span class="x">${esc(TL.lang === "ar" ? D.shop.address_ar : D.shop.address_en)}</span>`) +
      (m === "delivery" ? `<button class="addr-row" id="addrOpen"><span class="pin" aria-hidden="true">📍</span><span><b>${t("address")}</b><small>${S.address ? `<bdi>${esc(S.address.building)}</bdi>، <bdi>${esc(S.address.street)}</bdi>` : t("address_tap")}</small></span><span class="link-btn">${S.address ? t("change") : "+"}</span></button>` : "");
    // Payment cards as on the shop's checkout today: online card shown as not available, cash on
    const pays = [["online", t("pay_online"), t("not_avail"), true], ["cash", t("pay_cash"), t("pay_cash_l")]]
      .map(([k, a, b, off]) => radioCard("pay", k, !off && S.pay === k, a, b, "", off)).join("");
    return `${stepBar()}<div class="co-grid"><section class="co-main">
        ${S.user ? `<p class="signed">${t("signed_as")} <b>${esc(S.user.name)}</b> · <span dir="ltr">${esc(S.user.phone)}</span></p>` : ""}
        <h2 class="co-h2">${t("method")}</h2>${methodHTML}
        <label class="field"><span>${t("notes")}</span><textarea id="notes" maxlength="500">${esc(S.notes)}</textarea></label>
        <div class="coupon"><input id="coupon" placeholder="${t("coupon")}" aria-label="${t("coupon")}"><button class="btn outline sm" id="applyCoupon">${t("apply")}</button></div>
        <h2 class="co-h2">${t("pay_h")}</h2>${pays}
      </section>
      <aside class="co-side">${summaryHTML()}<button class="btn primary block" id="placeOrder" ${blocked ? "disabled" : ""}>${t("confirm_pay")}</button>
        <button class="btn outline block" id="backCart">${t("back_cart")}</button></aside></div>`;
  }
  function successHTML() {
    return `<div class="co-done"><div class="ok-ic" aria-hidden="true">✓</div><h1 class="d-m">${t("ok_title")}</h1>
      <p>${t("ref")} <b dir="ltr">${done.ref}</b></p><p>${t("ok_prep")} <b>${done.prep} ${t("min")}</b></p>
      <div class="co-box"><h3>${t("ok_sum")}</h3><p>${esc(done.summary)}</p><p><b>${t("due")}: ${money(done.due)}</b></p></div>
      <p class="proto-note">${t("ok_proto")}</p>
      <div class="btn-row center"><button class="btn primary" id="trackBtn">${t("track")}</button><a class="btn outline" href="index.html">${t("home")}</a></div></div>`;
  }
  function render() {
    const y = scrollY;
    $("#co").innerHTML = done ? successHTML() : S.step === 2 ? step2() : step1();
    scrollTo(0, y);
  }

  /* ---------- sign-in sheet (WhatsApp code; the account is created automatically; every order) ---------- */
  function openSignIn() {
    TL.ensure("signSheet", "sheet");
    const d = TL.openSheet("#signSheet", `<div class="sh-in"><div class="sh-top"><h2 class="d-m">${t("signin")}</h2><button class="ghost" data-close aria-label="${t("close")}">✕</button></div>
      <p class="hint">${t("signin_l")}</p>
      <label class="field"><span>${t("name")}</span><input id="sName" autocomplete="off"></label>
      <label class="field"><span>${t("phone")}</span><input id="sPhone" inputmode="tel" autocomplete="off" placeholder="07XXXXXXXX" dir="ltr"></label>
      <button class="btn outline sm block" id="sSend">${t("send_code")}</button>
      <label class="field" style="margin-top:12px"><span>${t("code")}</span><input id="sCode" inputmode="numeric" maxlength="6" autocomplete="one-time-code" dir="ltr" disabled></label>
      <button class="btn primary block" id="sGo" disabled>${t("signin")}</button>
      <p class="hint" style="margin-top:10px">${t("signin_auto")}</p></div>`);
    const ok = () => $("#sName", d).value.trim() && /^07\d{8}$/.test($("#sPhone", d).value.trim());
    $("#sSend", d).onclick = () => {
      if (!$("#sName", d).value.trim()) { TL.toast(t("need_fields")); return; }
      if (!ok()) { TL.toast(t("bad_phone")); return; }
      $("#sCode", d).disabled = false; $("#sGo", d).disabled = false; $("#sCode", d).focus(); TL.toast(t("code_proto"));
    };
    $("#sGo", d).onclick = () => {
      if (!ok()) { TL.toast(t("bad_phone")); return; }
      if (!/^\d{4,6}$/.test($("#sCode", d).value.trim())) { TL.toast(t("bad_code")); return; }
      S.user = { name: $("#sName", d).value.trim(), phone: $("#sPhone", d).value.trim() };
      S.step = 2; save(); d.close(); render(); scrollTo(0, 0);
    };
  }

  /* ---------- address sheet (only when delivery is switched on: building*, street*, apartment*, floor*, directions) ---------- */
  function openAddress() {
    TL.ensure("addrSheet", "sheet");
    const a = S.address || { building: "", street: "", apt: "", floor: "", dirs: "", km: 3 };
    const d = TL.openSheet("#addrSheet", `<div class="sh-in"><div class="sh-top"><h2 class="d-m">${t("addr_add")}</h2><button class="ghost" data-close aria-label="${t("close")}">✕</button></div>
      <div class="map-ph">${t("map_ph")}</div>
      <button class="btn outline sm block" id="useLoc">📍 ${t("use_loc")}</button>
      <h3 class="co-h3">${t("addr_h")}</h3><p class="hint">${t("addr_req")}</p>
      ${["building", "street", "apt", "floor"].map(k => `<label class="field"><span>${t(k)}</span><input data-a="${k}" value="${esc(a[k])}"></label>`).join("")}
      <label class="field"><span>${t("dirs")}</span><textarea data-a="dirs">${esc(a.dirs)}</textarea></label>
      <button class="btn primary block" id="aSave">${t("addr_save")}</button></div>`);
    $("#useLoc", d).onclick = () => TL.toast(t("loc_proto"));
    $("#aSave", d).onclick = () => {
      const v = Object.fromEntries($$("[data-a]", d).map(i => [i.dataset.a, i.value.trim()]));
      const miss = ["building", "street", "apt", "floor"].filter(k => !v[k]);
      $$("[data-a]", d).forEach(i => i.closest(".field").classList.toggle("err", miss.includes(i.dataset.a)));
      if (miss.length) { TL.toast(t("need_fields")); return; }
      S.address = { ...v, km: a.km }; save(); d.close(); render();
    };
  }

  /* ---------- events ---------- */
  document.addEventListener("click", e => {
    const q = e.target.closest("[data-q]");
    if (q) { const l = TL.cart.find(x => x.key === q.dataset.q); if (l) TL.setQty(l.key, l.qty + +q.dataset.d); return; }
    const del = e.target.closest("[data-del]");
    if (del) { TL.setQty(del.dataset.del, 0); return; }
    const id = e.target.closest("button")?.id;
    if (id === "goPay") { if (S.user) { S.step = 2; save(); render(); scrollTo(0, 0); } else openSignIn(); }
    if (id === "backCart") { S.step = 1; save(); render(); scrollTo(0, 0); }
    if (id === "addrOpen") openAddress();
    if (id === "editPeople") TL.askPeople();
    if (id === "applyCoupon") TL.toast(t("coupon_proto"));
    if (id === "trackBtn") TL.toast(t("track_proto"));
    if (id === "placeOrder") place();
  });
  document.addEventListener("change", e => {
    if (e.target.name === "method") { S.method = e.target.value; sessionStorage.setItem("tl_channel", S.method); save(); render(); }
    if (e.target.name === "pay") { S.pay = e.target.value; save(); render(); }
  });
  document.addEventListener("input", e => {
    if (e.target.id === "notes") S.notes = e.target.value;
    if (e.target.id === "carType") S.car.type = e.target.value;
    if (e.target.id === "carColor") S.car.color = e.target.value;
    save();
  });
  function place() {
    const m = method(), { blocked, due, people } = calc();
    if (m === "delivery" && !S.address) { TL.toast(t("need_addr")); openAddress(); return; }
    if (blocked) return;
    if (m === "street" && (!S.car.type.trim() || !S.car.color.trim())) { TL.toast(t("need_car")); $("#carType")?.focus(); return; }
    const where = m === "pickup" ? `${t("pickup")} — ${TL.lang === "ar" ? D.shop.address_ar : D.shop.address_en}`
      : m === "table" ? `${TL.tableLabel()}${people ? ` · ${t("persons")}: ${people}` : ""}`
      : m === "street" ? `${TL.tableLabel()} · ${S.car.type} / ${S.car.color}` : `${t("fast")} — ${S.address.building}، ${S.address.street}`;
    done = { ref: String(Math.floor(1e7 + Math.random() * 9e7)), prep: prepMax(), due, summary: where };
    TL.clearCart();
    S.step = 1; S.notes = ""; save();
    render(); scrollTo(0, 0);
  }

  TL.onCart(() => { if (!done) render(); });
  TL.onLang(() => { document.title = `${t("co_title")} — ${TL.lang === "ar" ? "ذا لاين كوفي هاوس" : "The Line Coffee House"}`; render(); });
  TL.applyLang();
})();
