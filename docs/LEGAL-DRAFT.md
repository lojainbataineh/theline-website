# Legal pages draft — ذا لاين كوفي هاوس (for Baianati's OK)

**Approved by Baianati on 2026-12-29** («Approved, add them»), with orders kept 5 years and contact messages 1 year. The site's texts are in `site/lang/{ar,en}/legal.php`. One line changed after approval: the loyalty points record is not deleted after 5 years, because the balance is counted from it. It is kept while the account exists (this line shows only while points are on). A lawyer still has to approve the texts before launch (BRIEF section 9).

**Changed on 2026-12-30 at Baianati's request:** the no-returns rule (terms section 7, the item sheet line, the checkout box, the receipt) is gone. In its place is a **cancellation and refund policy** on its own page, `/refund-policy` (section D below), linked from terms section 7, the item sheet, the bag, the checkout box, the receipt, the footer and the menus. `{COMPLAINT_TIME}` and `{REFUND_DAYS}` wait for the shop's decision; the shop fills them in the admin («الشروط والأحكام») or the app. The terms version moved to 2026-12-30.

How to read it:
- Lines marked **[only while …]** show on the site only while that feature is switched on in the admin. Today
  delivery, CliQ and loyalty points are off, so those lines stay hidden. This keeps the pages true when the shop
  switches a feature on.
- Values in `{braces}` come from the site's settings, so they follow the admin. Today's values: phone
  0798109090, WhatsApp 962798109090, email thelinecoffeehouse@gmail.com, per-person fee 0.50 JOD, table session
  30 minutes.
- The **keeping periods** in section 5 of the privacy policy are a proposal and wait for your decision.
- The site addresses one customer as «أنت», the same way the rest of the site does. It does not address women only,
  as the Top Secret prompt did.

What the site really does today (checked in the code):
- **Customer sign-in:** name and phone, nothing else.
- **What it saves:** orders with their items, options, notes, total, channel, table and people count; waiter calls
  with the table and note; ratings; contact-form messages; and the session (IP address and browser).
- **Browser storage:** a session cookie (2 hours idle) and the XSRF cookie, and nothing else: no localStorage, no
  service worker, no analytics, no ad trackers.
- **Outside services:** Google Fonts (loaded from Google), Firebase for the team's phone alerts (order number,
  place, customer name, total), and the hosting company. Google Maps only runs with delivery, which is off.
  WhatsApp is just a link.
- **Payment:** cash only.
- **How orders are received:** at the table by QR, or pickup at the branch. Delivery is off.
- **Cancelling:** the customer can cancel on the order page only while the order is pending; after that only the
  team can.
- **Marketing:** the site sends no marketing messages.

---

## A. سياسة الخصوصية (/privacy)

**سياسة الخصوصية**
آخر تحديث: 29 كانون الأول 2026

تشرح هذه الصفحة ببساطة ما المعلومات التي يحفظها موقع ذا لاين كوفي هاوس عنك، ولماذا، ومن يراها، وكيف تطلب الاطلاع عليها أو تصحيحها أو حذفها، وفق قانون حماية البيانات الشخصية الأردني رقم 24 لسنة 2023.

### 1. من نحن
ذا لاين كوفي هاوس (The Line Coffee House)، مقهى في شارع المدينة المنورة، إربد، الأردن. نحن المسؤولون عن معلوماتك على هذا الموقع.
الهاتف: {0798109090} · واتساب: {962798109090} · البريد الإلكتروني: {thelinecoffeehouse@gmail.com}

### 2. ما الذي نجمعه ولماذا
نحفظ فقط ما نحتاجه لتحضير طلبك والتواصل معك:
- **اسمك ورقم هاتفك** عند تسجيل الدخول لتطلب: لنعرف طلبك ونتصل بك بخصوصه.
- **طلبك:** الأصناف والخيارات والملاحظات والمبلغ والوقت وطريقة الاستلام (على الطاولة أو من الفرع)، ورقم الطاولة وعدد الأشخاص إن طلبت من الطاولة: لتحضير الطلب وتسليمه، ولتتابع حالته، ولسجلات المحل.
- **نداء النادل:** رقم الطاولة وملاحظتك إن كتبت واحدة.
- **تقييمك للطلب:** النجوم والأسباب والملاحظة، فقط إن اخترت أن تقيّم. لا ننشر التقييمات على الموقع.
- **رسائل صفحة «تواصل معنا»:** الاسم والبريد والهاتف والرسالة: للرد عليك.
- **معلومات تقنية:** عنوان IP ونوع المتصفح خلال جلسة الزيارة: لتشغيل الموقع وحمايته.
- **[فقط عند تشغيل التوصيل]** عنوان التوصيل وموقعه على الخريطة: لحساب أجرة التوصيل وإيصال الطلب.
- **[فقط عند تشغيل CliQ]** صورة إيصال التحويل: للتأكد من الدفع.
- **[فقط عند تشغيل نقاط الولاء]** سجل نقاطك: ما ربحته وما استعملته، مربوطاً برقم هاتفك.

لا نطلب منك أي وثيقة شخصية ولا بيانات بطاقة بنكية.

### 3. من يطّلع على معلوماتك
- **فريق المحل:** يرى طلبك واسمك ورقمك ليحضّر الطلب ويتصل بك عند الحاجة.
- **[فقط عند تشغيل التوصيل]** من يوصل الطلب يرى اسمك ورقمك وعنوانك.
- **خدمات تقنية تعمل لصالحنا فقط:**
  - شركة الاستضافة التي يعمل عليها الموقع وتُحفظ عليها قاعدة بياناته.
  - Google Firebase: لإرسال تنبيه الطلب الجديد إلى هواتف فريق المحل. يحمل التنبيه رقم الطلب ومكانه واسمك والمبلغ.
  - Google Fonts: خطوط الموقع تُحمَّل من Google، فيصلها عنوان IP ونوع المتصفح.
  - **[فقط عند تشغيل التوصيل]** خرائط Google: لاختيار موقع التوصيل وحساب المسافة.
- **واتساب:** زر واتساب يفتح محادثة معنا في تطبيق واتساب، وما تكتبه هناك تحكمه سياسة واتساب.

لا نبيع معلوماتك، ولا نعطيها لأحد لأغراض الإعلان.

### 4. ملفات الارتباط (Cookies) والتخزين في المتصفح
نستعمل ملفات الارتباط الضرورية لتشغيل الموقع فقط:
- **ملف الجلسة:** يحفظ دخولك والسلة واللغة وجلسة الطاولة، وينتهي بعد ساعتين بلا استعمال.
- **ملف الحماية (XSRF-TOKEN):** يحمي النماذج من الاستعمال المزوّر.

لا نستعمل ملفات للإعلانات أو لتتبعك في مواقع أخرى، ولا أدوات لإحصاء الزوار، ولا نحفظ شيئاً آخر في متصفحك.

### 5. مدة الاحتفاظ بالمعلومات ⟵ تنتظر قرارك
- الطلبات وما فيها (ومعها التقييمات ونداءات النادل [وسجل النقاط]): **{5 سنوات}** من تاريخ الطلب، لسجلات المحل، ثم تُحذف.
- رسائل «تواصل معنا»: **{سنة واحدة}**، ثم تُحذف.
- الجلسة: تنتهي بعد ساعتين بلا استعمال، وتُحذف من الخادم.
- إذا طلبت حذف معلوماتك قبل ذلك نحذفها، إلا ما يلزمنا القانون بالاحتفاظ به.

### 6. حماية المعلومات
يعمل الموقع عبر اتصال مشفّر (HTTPS)، والوصول إلى الطلبات محصور بحسابات فريق المحل المحمية بكلمات مرور. لا يوجد نظام محمي بالكامل، وإذا حدث تسرّب يمسّ معلوماتك فسنبلغك ونبلغ الجهة المختصة كما يطلب القانون.

### 7. حقوقك
يحق لك وفق القانون رقم 24 لسنة 2023:
- أن تطّلع على معلوماتك وتحصل على نسخة منها.
- أن تصحّح معلوماتك إن كانت خاطئة.
- أن تطلب حذفها حين لا يلزمنا الاحتفاظ بها.
- أن تسحب موافقتك على أي شيء اختياري، مثل التقييم.
- أن تعترض على استعمال معلوماتك.
- أن تقدّم شكوى إلى الجهة المختصة بحماية البيانات الشخصية.

**كيف تطلب ذلك:** راسلنا على البريد الإلكتروني أو على واتساب من الرقم الذي طلبت به، حتى نتأكد أنك صاحب المعلومات. نرد عليك بأقرب وقت، وخلال المدة التي يحددها القانون.

### 8. الرسائل التسويقية
لا نرسل رسائل تسويقية. نتصل بك فقط بخصوص طلبك. إن أرسلنا رسائل تسويقية يوماً، فسيكون ذلك فقط بموافقتك المسبقة، ومع طريقة سهلة لإيقافها في أي وقت.

### 9. تغييرات هذه السياسة
عند تغيير هذه السياسة ننشر النص الجديد في هذه الصفحة مع تاريخ آخر تحديث، وإذا كان التغيير مهماً نوضحه على الموقع.

### تواصل معنا
ذا لاين كوفي هاوس، شارع المدينة المنورة، إربد، الأردن
الهاتف: {0798109090} · واتساب: {962798109090} · البريد: {thelinecoffeehouse@gmail.com}

---

## A. Privacy policy (/privacy)

**Privacy policy**
Last updated: 29 December 2026

This page explains, in plain words, what information The Line Coffee House's website keeps about you, why, who sees it, and how you can ask to see, correct or delete it, under Jordan's Personal Data Protection Law No. 24 of 2023.

### 1. Who we are
The Line Coffee House (ذا لاين كوفي هاوس), a coffee house on Al-Madina Al-Munawara St, Irbid, Jordan. We are responsible for your information on this website.
Phone: {0798109090} · WhatsApp: {962798109090} · Email: {thelinecoffeehouse@gmail.com}

### 2. What we collect and why
We keep only what we need to prepare your order and reach you:
- **Your name and phone number** when you sign in to order: to know your order and call you about it.
- **Your order:** items, options, notes, amount, time and how you receive it (at your table or pickup at the branch), and the table number and number of people for table orders: to prepare and hand over the order, to let you follow it, and for the shop's records.
- **Waiter calls:** the table number and your note, if you write one.
- **Your rating:** stars, reasons and comment, only if you choose to rate. Ratings are never shown on the website.
- **"Contact us" messages:** name, email, phone and message: to answer you.
- **Technical information:** IP address and browser type during your visit: to run and protect the website.
- **[only while delivery is on]** Your delivery address and its pin on the map: to work out the delivery fee and deliver.
- **[only while CliQ is on]** A photo of your transfer receipt: to confirm the payment.
- **[only while loyalty points are on]** Your points record: what you earned and used, linked to your phone number.

We never ask for an identity document or bank card details.

### 3. Who sees your information
- **The shop's team:** sees your order, name and number to prepare it and call you if needed.
- **[only while delivery is on]** The person delivering sees your name, number and address.
- **Technical services that work for us only:**
  - The hosting company the website and its database run on.
  - Google Firebase: sends the new-order alert to the team's phones. The alert carries the order number, place, your name and the total.
  - Google Fonts: the website's fonts load from Google, which receives your IP address and browser type.
  - **[only while delivery is on]** Google Maps: to pick the delivery point and work out the distance.
- **WhatsApp:** the WhatsApp button opens a chat with us in WhatsApp; what you write there is covered by WhatsApp's policy.

We do not sell your information or give it to anyone for advertising.

### 4. Cookies and browser storage
We use only the cookies the website needs to work:
- **Session cookie:** keeps your sign-in, bag, language and table session; it ends after 2 hours without use.
- **Security cookie (XSRF-TOKEN):** protects forms from forged use.

We use no advertising or cross-site tracking cookies, no visitor analytics, and store nothing else in your browser.

### 5. How long we keep information ⟵ waiting for your decision
- Orders and their details (with ratings, waiter calls [and the points record]): **{5 years}** from the order date, for the shop's records, then deleted.
- "Contact us" messages: **{1 year}**, then deleted.
- Sessions: end after 2 hours without use and are deleted from the server.
- If you ask us to delete your information sooner, we do, except what the law requires us to keep.

### 6. How we protect it
The website runs over an encrypted connection (HTTPS), and only the shop team's password-protected accounts can see orders. No system is fully secure; if a breach affects your information, we will tell you and the competent authority as the law requires.

### 7. Your rights
Under Law No. 24 of 2023 you may:
- See your information and get a copy of it.
- Correct it if it is wrong.
- Ask us to delete it when we are not required to keep it.
- Withdraw your consent to anything optional, such as a rating.
- Object to how your information is used.
- Complain to the competent personal data protection authority.

**How to ask:** write to us by email, or on WhatsApp from the number you ordered with, so we can check the information is yours. We answer as soon as we can and within the period the law sets.

### 8. Marketing messages
We do not send marketing messages; we contact you only about your order. If we ever send marketing messages, it will be only with your prior consent and with an easy way to stop them at any time.

### 9. Changes to this policy
When this policy changes, we publish the new text on this page with the date of the last update, and explain important changes on the website.

### Contact us
The Line Coffee House, Al-Madina Al-Munawara St, Irbid, Jordan
Phone: {0798109090} · WhatsApp: {962798109090} · Email: {thelinecoffeehouse@gmail.com}

---

## B. الشروط والأحكام (/terms)

**الشروط والأحكام**
آخر تحديث: 29 كانون الأول 2026 (الإصدار 2026-12-29)

باستعمالك موقع ذا لاين كوفي هاوس وطلبك منه، فأنت توافق على هذه الشروط. اقرأها قبل أن تطلب.

### 1. استعمال الموقع والحساب
- الموقع مخصص للطلب من المقهى للاستعمال الشخصي.
- لتطلب، تسجّل الدخول باسمك ورقم هاتفك. أدخل رقماً صحيحاً يخصك، لأن الفريق يتصل عليه بخصوص طلبك، ولأن طلباتك [ونقاطك] مربوطة به.
- أنت مسؤول عن صحة ما تدخله: الاسم والرقم ورقم الطاولة [والعنوان عند التوصيل].
- يُمنع استعمال الموقع لطلبات وهمية أو مزعجة، ويحق لنا إلغاؤها.

### 2. الأصناف
- الصور للتوضيح، وقد يختلف شكل الصنف أو لونه قليلاً عن الصورة، أو من شاشة إلى أخرى.
- راجع الصنف وحجمه وخياراته (مثل السكر والحليب والإضافات) ووصفه قبل أن تؤكد الطلب.
- إذا كانت عندك حساسية من أي مكوّن، اكتبها في ملاحظات الطلب أو اسأل الفريق قبل الطلب.

### 3. الأسعار
- الأسعار بالدينار الأردني، كما تظهر على الموقع وقت الطلب.
- طلبات الطاولة عبر رمز QR عليها رسوم {0.50} دينار عن كل شخص، وتظهر في ملخص الطلب.
- **[فقط عند تشغيل التوصيل]** أجرة التوصيل تُحسب حسب المسافة وتظهر قبل تأكيد الطلب.
- المبلغ المستحق كاملاً يظهر قبل أن تؤكد الطلب.
- العروض لمدة محددة، وكما تظهر على الموقع.

### 4. الطلب والتأكيد والدفع
- يصل طلبك إلى المحل ويبقى «قيد الانتظار» حتى يقبله الفريق. القبول يعتمد على توفر الأصناف وعلى أن المحل يستقبل الطلبات في ذلك الوقت.
- يحق للمحل رفض الطلب أو إلغاؤه إذا لم يتوفر صنف أو كانت المعلومات غير صحيحة، ويظهر لك ذلك في صفحة الطلب.
- الدفع نقداً عند الاستلام فقط.

### 5. الاستلام
- **على الطاولة:** بعد مسح رمز QR على طاولتك، يحضر الفريق طلبك إلى الطاولة. جلسة الطاولة تدوم {30} دقيقة.
- **من الفرع:** تستلم طلبك من المقهى في شارع المدينة المنورة، إربد.
- وقت التحضير الظاهر تقديري، وليس وعداً بموعد محدد.
- التوصيل للبيت غير متاح حالياً. **[عند تشغيله يظهر بدلاً من هذا السطر:]** نوصل داخل المناطق التي يظهرها الموقع، وتظهر الأجرة قبل التأكيد، والوقت الظاهر تقديري.

### 6. إلغاء الطلب
- تستطيع إلغاء طلبك بنفسك من صفحة الطلب ما دام «قيد الانتظار»، أي قبل أن يقبله المحل.
- بعد القبول، تواصل مع المحل بالهاتف أو واتساب. يستطيع الفريق إلغاء الطلب إن لم يبدأ تحضيره بعد.

### 7. الإلغاء والاسترجاع
متى تستطيع إلغاء طلبك، وماذا تفعل إذا وصلك صنف خاطئ أو ناقص أو فيه عيب، وكيف نُرجع المبلغ: كل ذلك في سياسة الإلغاء والاسترجاع، وهي جزء من هذه الشروط. (رابط إلى القسم D)

### 8. نقاط الولاء **[فقط عند تشغيلها]**
تربح نقاطاً على طلباتك المكتملة وتستبدلها بمكافآت عند الطلب، وفق «شروط النقاط» (رابط). النقاط ليس لها قيمة نقدية ولا تُحوَّل إلى مال.

### 9. أحكام عامة
- **التقييمات:** تقييمك يصل إلى المحل فقط ولا يُنشر. اكتب بأدب، ودون معلومات شخصية عن غيرك.
- **الصور والشعار:** صور الموقع وشعار ذا لاين وتصميمه ملك ذا لاين كوفي هاوس، ولا يجوز نسخها أو استعمالها تجارياً دون إذن منا.
- **توفر الموقع:** نحاول أن يبقى الموقع يعمل دائماً، لكنه قد يتوقف أحياناً للصيانة أو لأسباب خارجة عن إرادتنا.
- **تغيير الشروط:** ننشر أي تغيير في هذه الصفحة مع تاريخ آخر تحديث. يخضع كل طلب للشروط المعمول بها وقت تأكيده.
- **القانون:** تخضع هذه الشروط للقوانين الأردنية، وتختص بالنظر في أي خلاف المحاكم الأردنية المختصة.

### تواصل معنا
ذا لاين كوفي هاوس، شارع المدينة المنورة، إربد، الأردن
الهاتف: {0798109090} · واتساب: {962798109090} · البريد: {thelinecoffeehouse@gmail.com}

---

## B. Terms and conditions (/terms)

**Terms and conditions**
Last updated: 29 December 2026 (version 2026-12-29)

By using The Line Coffee House's website and ordering from it, you agree to these terms. Please read them before you order.

### 1. Using the website and your account
- The website is for ordering from the coffee house, for personal use.
- To order, you sign in with your name and phone number. Use a correct number of your own: the team calls it about your order, and your orders [and points] are linked to it.
- You are responsible for what you enter: name, number and table number [and address for delivery].
- Fake or nuisance orders are not allowed, and we may cancel them.

### 2. Items
- Pictures are for illustration; an item may look slightly different from its picture, or from one screen to another.
- Check the item, its size, options (such as sugar, milk and extras) and description before you confirm.
- If you are allergic to any ingredient, write it in the order notes or ask the team before ordering.

### 3. Prices
- Prices are in Jordanian dinars, as shown on the website when you order.
- Table orders by QR code carry a fee of {0.50} JOD per person, shown in the order summary.
- **[only while delivery is on]** The delivery fee depends on the distance and is shown before you confirm.
- The full amount due is shown before you confirm.
- Offers run for a set time, as shown on the website.

### 4. Orders, confirmation and payment
- Your order reaches the shop and stays "pending" until the team accepts it. Acceptance depends on the items being available and on the shop taking orders at that time.
- The shop may refuse or cancel an order when an item is unavailable or the details are wrong; you will see this on the order page.
- Payment is cash on receipt only.

### 5. Receiving your order
- **At your table:** after you scan the QR code on your table, the team brings your order to the table. A table session lasts {30} minutes.
- **Pickup:** you collect your order from the coffee house on Al-Madina Al-Munawara St, Irbid.
- The preparation time shown is an estimate, not a promised time.
- Home delivery is not available at the moment. **[When it is switched on, this line becomes:]** We deliver within the areas the website shows; the fee is shown before you confirm, and the time shown is an estimate.

### 6. Cancelling an order
- You can cancel your order yourself on the order page while it is "pending", that is, before the shop accepts it.
- After that, contact the shop by phone or WhatsApp. The team can cancel the order if it has not started preparing it.

### 7. Cancellations and refunds
When you can cancel your order, what to do if an item is wrong, missing or faulty, and how we refund you: it is all in the cancellation and refund policy, which is part of these terms. (Link to section D)

### 8. Loyalty points **[only while they are on]**
You earn points on your completed orders and use them for rewards when ordering, under the "Points terms" (link). Points have no cash value and cannot be exchanged for money.

### 9. General
- **Ratings:** your rating reaches the shop only and is never published. Please be polite and do not include other people's personal details.
- **Pictures and logo:** the website's pictures, The Line's logo and its design belong to The Line Coffee House and may not be copied or used commercially without our permission.
- **Availability:** we try to keep the website running, but it may stop at times for maintenance or for reasons outside our control.
- **Changes:** we publish any change on this page with the date of the last update. Each order follows the terms in force when it is confirmed.
- **Law:** these terms are governed by Jordanian law, and the competent Jordanian courts decide any dispute.

### Contact us
The Line Coffee House, Al-Madina Al-Munawara St, Irbid, Jordan
Phone: {0798109090} · WhatsApp: {962798109090} · Email: {thelinecoffeehouse@gmail.com}

---

## C. Short lines for the site (after the OK)

- **Item sheet and bag:** a short link «سياسة الإلغاء والاسترجاع» / "Cancellation and refund policy" to /refund-policy. (Until 2026-12-30: a no-returns line.)
- **Checkout box (unticked):** «قرأتُ الشروط والأحكام وسياسة الإلغاء والاسترجاع وأوافق عليها» / "I have read and agree to the terms and conditions and the cancellation and refund policy", with links. The server refuses the order without it.
- **Bottom of the printed receipt:** «سياسة الإلغاء والاسترجاع: {the page's address}».

---

## D. Cancellation and refund policy (2026-12-30, page /refund-policy)

Values in `{CAPITALS}` are for the shop to decide. The texts are in `site/lang/{ar,en}/legal.php` under `refunds`.

### سياسة الإلغاء والاسترجاع
متى تستطيع إلغاء طلبك من ذا لاين كوفي هاوس، وماذا يحدث إذا وصلك صنف خاطئ أو ناقص أو فيه عيب، وكيف نُرجع المبلغ.

1. **إلغاء الطلب:** تستطيع إلغاء طلبك مجاناً من صفحة الطلب قبل أن يقبله المحل، أي ما دام «قيد الانتظار». بعد أن يقبل المحل الطلب، تواصل معنا بالهاتف أو واتساب.
2. **صنف خاطئ أو ناقص أو فيه عيب:** أخبرنا خلال {COMPLAINT_TIME} من استلام طلبك، على واتساب أو بالهاتف أو على الكاونتر، فنستبدل الصنف أو نُرجع ثمنه. (مع أرقام التواصل)
3. **الطلبات التي يلغيها المحل:** إذا ألغى المحل طلبك، نُرجع لك المبلغ كاملاً.
4. **كيف نُرجع المبلغ:** الطلبات المدفوعة نقداً: نُرجع المبلغ نقداً في المحل. الطلبات المدفوعة بالبطاقة (عند تفعيل الدفع بالبطاقة): يعود المبلغ إلى نفس البطاقة خلال {REFUND_DAYS} أيام عمل.
5. **تغيير الرأي:** لا نُرجع ثمن الطلب إذا تغيّر رأيك بعد تحضيره، لأننا نحضّر الطعام والمشروبات طازجة لكل طلب.
6. **حقوقك في القانون:** لا تنتقص هذه السياسة من أي حق يمنحه القانون الأردني للمستهلك.

### Cancellation and refund policy
When you can cancel an order from The Line Coffee House, what happens if an item is wrong, missing or faulty, and how we refund you.

1. **Cancelling an order:** you can cancel your order free of charge on the order page before the shop accepts it, that is, while it is "pending". After the shop accepts it, contact us by phone or WhatsApp.
2. **Wrong, missing or faulty items:** tell us within {COMPLAINT_TIME} of receiving your order, on WhatsApp, by phone or at the counter, and we will replace the item or refund its price. (With the contact numbers)
3. **Orders the shop cancels:** if the shop cancels your order, we refund it in full.
4. **How we refund:** cash orders are refunded in cash at the shop. Card orders (when card payment is active) are refunded to the same card within {REFUND_DAYS} working days.
5. **Change of mind:** we do not refund an order because of a change of mind after it is prepared, because food and drinks are made fresh for each order.
6. **Your rights under the law:** this policy does not reduce any right given to consumers by Jordanian law.
