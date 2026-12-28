/*
 * A pin on a map (protocol Step 8): resources/views/partials/pin-map.blade.php. With the browser key: Google's map
 * (Maps JavaScript API), place search (Places API (New), PlaceAutocompleteElement) and a movable classic Marker
 * (no map ID needed). Always: "use my location". The page reports only the point: the checkout measures the
 * driving distance on the server; the admin saves the shop's pin with its form. Never a distance or a fee from here.
 */
let loading = null;

function loadGoogle(key, lang) {
  if (window.google?.maps?.importLibrary) return Promise.resolve();
  loading ??= new Promise((resolve, reject) => {
    const cb = "__tlMapsReady";
    window[cb] = () => resolve();
    const s = document.createElement("script");
    s.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&v=weekly&language=${lang}&region=JO&loading=async&callback=${cb}`;
    s.async = true;
    s.onerror = () => reject(new Error("maps"));
    document.head.appendChild(s);
  });
  return loading;
}

function setup(el) {
  if (el.dataset.ready) return;
  el.dataset.ready = "1";
  const d = el.dataset;
  const msg = el.querySelector("[data-pin-msg]");
  const say = text => { if (msg) msg.textContent = text || ""; };
  let map = null;
  let marker = null;

  function report(lat, lng) {
    lat = Math.round(lat * 1e6) / 1e6;
    lng = Math.round(lng * 1e6) / 1e6;
    if (d.mode === "state") {
      const id = el.closest("[wire\\:id]")?.getAttribute("wire:id");
      const wire = id && window.Livewire?.find(id);
      if (wire) { wire.set(d.latState, lat); wire.set(d.lngState, lng); }
    } else {
      window.Livewire?.dispatch("pin-picked", { lat, lng });
    }
  }

  function place(lat, lng, pan = true) {
    if (map) {
      const pos = { lat, lng };
      if (!marker) {
        marker = new google.maps.Marker({ map, position: pos, draggable: true });
        marker.addListener("dragend", e => report(e.latLng.lat(), e.latLng.lng()));
      } else {
        marker.setPosition(pos);
      }
      if (pan) { map.panTo(pos); if (map.getZoom() < 15) map.setZoom(16); }
    }
  }

  function pick(lat, lng) {
    place(lat, lng);
    report(lat, lng);
  }
  el.pinMap = { pick };

  el.querySelector("[data-pin-locate]")?.addEventListener("click", () => {
    if (!navigator.geolocation) { say(d.denied); return; }
    say(d.locating);
    navigator.geolocation.getCurrentPosition(
      p => { say(""); pick(p.coords.latitude, p.coords.longitude); },
      () => say(d.denied),
      { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 },
    );
  });

  const canvas = el.querySelector("[data-pin-canvas]");
  if (!d.key || !canvas) return;

  loadGoogle(d.key, d.lang).then(async () => {
    const { Map } = await google.maps.importLibrary("maps");
    const start = d.lat && d.lng ? { lat: +d.lat, lng: +d.lng } : { lat: +d.centerLat, lng: +d.centerLng };
    map = new Map(canvas, { center: start, zoom: d.lat ? 16 : 13, streetViewControl: false, mapTypeControl: false, fullscreenControl: false, clickableIcons: false, gestureHandling: "greedy" });
    // No pin until one is placed: an untouched default pin would charge a wrong fee.
    if (d.lat && d.lng) place(+d.lat, +d.lng, false);
    map.addListener("click", e => pick(e.latLng.lat(), e.latLng.lng()));

    try {
      const { PlaceAutocompleteElement } = await google.maps.importLibrary("places");
      const search = new PlaceAutocompleteElement({ includedRegionCodes: ["jo"], locationBias: { lat: +d.centerLat, lng: +d.centerLng } });
      search.setAttribute("placeholder", d.searchPh);
      el.querySelector("[data-pin-search]")?.appendChild(search);
      search.addEventListener("gmp-select", async ({ placePrediction }) => {
        const p = placePrediction.toPlace();
        await p.fetchFields({ fields: ["location"] });
        if (p.location) pick(p.location.lat(), p.location.lng());
      });
    } catch {
      // Search is a convenience; the map and "use my location" still work without it.
    }
  }).catch(() => {
    canvas.hidden = true;
    say(d.failed);
  });
}

function scan() { document.querySelectorAll("[data-pin-map]").forEach(setup); }
scan();
document.addEventListener("livewire:navigated", scan);
new MutationObserver(scan).observe(document.body, { childList: true, subtree: true });
