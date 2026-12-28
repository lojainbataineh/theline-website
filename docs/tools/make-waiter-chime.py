#!/usr/bin/env python3
"""The waiter-call chime (protocol Step 8): three slow rising bell notes, C5 E5 G5, softer than the new-order alarm,
so the team can tell a table's call from an order. Self-made, nothing licensed. The web screen plays the same
recipe with Web Audio (site/resources/js/ops.js).

  python3 docs/tools/make-waiter-chime.py

Writes app/assets/sounds/waiter_chime.wav (one chime, about 3 s, looped by the open app) and
app/android/app/src/main/res/raw/theline_waiter.wav (the chime twice, for the notification channel).
Android keeps a channel's sound once created: a new sound needs a new channel id.
"""
import math
import struct
import wave
from pathlib import Path

RATE = 22050
NOTES = [(0.0, 523.25), (0.45, 659.25), (0.9, 783.99)]  # start (s), frequency (Hz)
PARTIALS = [(1, 0.8), (2, 0.25), (3, 0.08)]


def chime(length: float) -> list[float]:
    out = [0.0] * int(RATE * length)
    for start, freq in NOTES:
        s0 = int(start * RATE)
        for i in range(int(1.45 * RATE)):
            t = i / RATE
            attack = min(1.0, t / 0.02)
            env = attack * math.exp(-t * 3.2)
            v = sum(level * math.sin(2 * math.pi * freq * mult * t) for mult, level in PARTIALS)
            if s0 + i < len(out):
                out[s0 + i] += env * v
    return out


def write(path: Path, samples: list[float]) -> None:
    peak = max(abs(x) for x in samples) or 1.0
    path.parent.mkdir(parents=True, exist_ok=True)
    with wave.open(str(path), 'wb') as w:
        w.setnchannels(1)
        w.setsampwidth(2)
        w.setframerate(RATE)
        w.writeframes(b''.join(struct.pack('<h', int(x / peak * 0.85 * 32767)) for x in samples))


root = Path(__file__).resolve().parents[2]
one = chime(3.0)
write(root / 'app/assets/sounds/waiter_chime.wav', one)
write(root / 'app/android/app/src/main/res/raw/theline_waiter.wav', one + one)
print('wrote waiter_chime.wav (3.0 s) and theline_waiter.wav (6.0 s)')
