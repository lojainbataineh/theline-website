/*
 * The Line's service worker (protocol Step 10, item 30).
 * It keeps only static files (built CSS/JS, fonts, images, icons) and one offline page. It never keeps prices, pages,
 * the cart or orders: every page and every request to the site goes to the network, and when the network is gone a
 * page shows offline.html ("no connection"), which never says the site is down.
 * It also shows the customer's order notifications (Web Push) and opens the order when one is tapped.
 */
const CACHE = "theline-static-v1";
const OFFLINE = "/offline.html";
const PRECACHE = [OFFLINE, "/icons/icon-192.png"];
const STATIC = /^\/(build\/assets|fonts|images|icons|story)\//;

self.addEventListener("install", event => {
  event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener("activate", event => {
  event.waitUntil(
    caches.keys()
      .then(keys => Promise.all(keys.filter(key => key !== CACHE).map(key => caches.delete(key))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener("fetch", event => {
  const request = event.request;
  if (request.method !== "GET") return;
  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  // Pages: always the network; the offline page only when there is no connection
  if (request.mode === "navigate") {
    event.respondWith(fetch(request).catch(() => caches.match(OFFLINE)));
    return;
  }

  // Static files with a fixed address: from the cache, filled on first use. Everything else is not touched.
  if (STATIC.test(url.pathname)) {
    event.respondWith(
      caches.open(CACHE).then(cache => cache.match(request).then(hit => hit || fetch(request).then(response => {
        if (response.ok && response.type === "basic") cache.put(request, response.clone());
        return response;
      })))
    );
  }
});

self.addEventListener("push", event => {
  let data = {};
  try { data = event.data ? event.data.json() : {}; } catch (e) { data = { title: event.data && event.data.text() }; }
  event.waitUntil(self.registration.showNotification(data.title || "ذا لاين", {
    body: data.body || "",
    tag: data.tag || "theline",
    renotify: true,
    icon: "/icons/icon-192.png",
    badge: "/icons/icon-192.png",
    lang: "ar",
    dir: "auto",
    data: { url: data.url || "/orders" },
  }));
});

self.addEventListener("notificationclick", event => {
  event.notification.close();
  const target = new URL(event.notification.data && event.notification.data.url || "/orders", self.location.origin).href;
  event.waitUntil(
    self.clients.matchAll({ type: "window", includeUncontrolled: true }).then(list => {
      const open = list.find(client => client.url === target);
      return open ? open.focus() : self.clients.openWindow(target);
    })
  );
});
