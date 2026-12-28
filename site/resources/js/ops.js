/*
 * Live orders screen: a loud bell while new orders wait and a softer chime while waiter calls wait, so the team can
 * tell a table's call from an order (protocol Step 8). With both open the bell rings first and the chime follows.
 * Browsers block sound until someone taps the page, so the team taps "turn sound on" once per shift.
 * The board (Livewire, polling) writes data-orders and data-calls (how many wait) and data-latest (changes on each new one).
 * The app plays the same two sounds (app/lib/services/alarm.dart); docs/tools/make-waiter-chime.py makes its files.
 */
const RING_EVERY_MS = 4000;
const btn = document.getElementById("soundBtn");
const hint = document.getElementById("soundHint");
const baseTitle = document.title;
let ctx = null;
let enabled = false;
let lastRing = 0;
let lastLatest = null;

/* Two loud strikes, "ding-dong", made of a bright tone and its overtone */
function strike(at, freq) {
  const out = ctx.createGain();
  out.gain.setValueAtTime(0.0001, at);
  out.gain.exponentialRampToValueAtTime(1, at + 0.01);
  out.gain.exponentialRampToValueAtTime(0.0001, at + 0.9);
  out.connect(ctx.destination);
  for (const [mult, type] of [[1, "triangle"], [2, "sine"], [3, "square"]]) {
    const osc = ctx.createOscillator();
    const g = ctx.createGain();
    osc.type = type;
    osc.frequency.value = freq * mult;
    g.gain.value = mult === 1 ? 0.9 : mult === 2 ? 0.45 : 0.08;
    osc.connect(g).connect(out);
    osc.start(at);
    osc.stop(at + 0.95);
  }
}

function bell() {
  if (!ctx || !enabled) return;
  const t = ctx.currentTime + 0.02;
  strike(t, 988);
  strike(t + 0.32, 784);
  strike(t + 0.9, 988);
  strike(t + 1.22, 784);
}

/* Waiter call: three slow rising bell notes, C5 E5 G5 (the same recipe as the app's waiter_chime.wav) */
function chimeNote(at, freq) {
  const out = ctx.createGain();
  out.gain.setValueAtTime(0.0001, at);
  out.gain.exponentialRampToValueAtTime(0.8, at + 0.02);
  out.gain.exponentialRampToValueAtTime(0.0001, at + 1.4);
  out.connect(ctx.destination);
  for (const [mult, level] of [[1, 0.8], [2, 0.25], [3, 0.08]]) {
    const osc = ctx.createOscillator();
    const g = ctx.createGain();
    osc.type = "sine";
    osc.frequency.value = freq * mult;
    g.gain.value = level;
    osc.connect(g).connect(out);
    osc.start(at);
    osc.stop(at + 1.45);
  }
}

function chime(delay = 0) {
  if (!ctx || !enabled) return;
  const t = ctx.currentTime + 0.02 + delay;
  chimeNote(t, 523.25);
  chimeNote(t + 0.45, 659.25);
  chimeNote(t + 0.9, 783.99);
}

/* Orders: the bell. Calls: the chime. Both: the bell, then the chime 2.2 s later, so they never overlap. */
function ring(orders, calls) {
  if (orders > 0) bell();
  if (calls > 0) chime(orders > 0 ? 2.2 : 0);
}

function paintButton() {
  if (!btn) return;
  btn.textContent = enabled ? btn.dataset.on : btn.dataset.off;
  btn.classList.toggle("on", enabled);
  if (hint) hint.hidden = enabled;
}

btn?.addEventListener("click", async () => {
  if (enabled) {
    enabled = false;
  } else {
    ctx ??= new (window.AudioContext || window.webkitAudioContext)();
    await ctx.resume();
    enabled = true;
    bell();
  }
  paintButton();
});
paintButton();

setInterval(() => {
  const board = document.querySelector("[data-ring]");
  if (!board) return;
  const orders = Number(board.dataset.orders) || 0;
  const calls = Number(board.dataset.calls) || 0;
  const waiting = orders + calls;
  const latest = board.dataset.latest;
  const now = Date.now();
  const somethingNew = lastLatest !== null && latest !== lastLatest;

  // Bell and chime together last about 4.5 s, so the pair repeats a little slower than the bell alone.
  const every = orders > 0 && calls > 0 ? 5500 : RING_EVERY_MS;
  if (waiting > 0 && (somethingNew || now - lastRing >= every)) {
    ring(orders, calls);
    lastRing = now;
  }
  lastLatest = latest;
  // The board redraws its own part of the page every few seconds; keep the hint in step with the sound button
  const shownHint = document.getElementById("soundHint");
  if (shownHint) shownHint.hidden = enabled;
  document.title = waiting > 0 ? `(${waiting}) ${baseTitle}` : baseTitle;
  btn?.classList.toggle("alert", waiting > 0 && !enabled);
}, 1000);
