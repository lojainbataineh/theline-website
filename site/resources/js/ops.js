/*
 * Live orders screen: a loud bell while new orders or waiter calls wait, as on Baianati Platform's operations screen.
 * Browsers block sound until someone taps the page, so the team taps "turn sound on" once per shift.
 * The board (Livewire, polling) writes data-ring (how many things wait) and data-latest (changes on each new one).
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
  const waiting = Number(board.dataset.ring) || 0;
  const latest = board.dataset.latest;
  const now = Date.now();
  const somethingNew = lastLatest !== null && latest !== lastLatest;

  if (waiting > 0 && (somethingNew || now - lastRing >= RING_EVERY_MS)) {
    bell();
    lastRing = now;
  }
  lastLatest = latest;
  // The board redraws its own part of the page every few seconds; keep the hint in step with the sound button
  const shownHint = document.getElementById("soundHint");
  if (shownHint) shownHint.hidden = enabled;
  document.title = waiting > 0 ? `(${waiting}) ${baseTitle}` : baseTitle;
  btn?.classList.toggle("alert", waiting > 0 && !enabled);
}, 1000);
