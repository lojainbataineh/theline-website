#!/usr/bin/env python3
"""The inbox sound (owners only): one short, soft two-note "pling" (E6 then A6, about 1 second) for a customer's new
message or a new rating. Much shorter and softer than the new-order alarm and the waiter chime, and higher, so the
owner tells the three apart without looking. Self-made, nothing licensed.

  python3 docs/tools/make-inbox-sound.py

Writes app/assets/sounds/inbox.wav (played once by the open app) and
app/android/app/src/main/res/raw/theline_inbox.wav (the notification channel theline_inbox).
Android keeps a channel's sound once created: a new sound needs a new channel id.
"""
import math
import struct
import wave
from pathlib import Path

RATE = 22050
LENGTH = 1.0
NOTES = [(0.0, 1318.51), (0.16, 1760.0)]  # start (s), frequency (Hz)
PARTIALS = [(1, 0.9), (2, 0.12)]
LEVEL = 0.55  # quieter than the chime (0.85)


def pling() -> list[float]:
    out = [0.0] * int(RATE * LENGTH)
    for start, freq in NOTES:
        s0 = int(start * RATE)
        for i in range(len(out) - s0):
            t = i / RATE
            env = min(1.0, t / 0.012) * math.exp(-t * 6.5)
            out[s0 + i] += env * sum(level * math.sin(2 * math.pi * freq * mult * t) for mult, level in PARTIALS)
    fade = int(0.05 * RATE)
    for i in range(fade):
        out[-1 - i] *= i / fade
    return out


def write(path: Path, samples: list[float]) -> None:
    peak = max(abs(x) for x in samples) or 1.0
    path.parent.mkdir(parents=True, exist_ok=True)
    with wave.open(str(path), 'wb') as w:
        w.setnchannels(1)
        w.setsampwidth(2)
        w.setframerate(RATE)
        w.writeframes(b''.join(struct.pack('<h', int(x / peak * LEVEL * 32767)) for x in samples))


root = Path(__file__).resolve().parents[2]
sound = pling()
write(root / 'app/assets/sounds/inbox.wav', sound)
write(root / 'app/android/app/src/main/res/raw/theline_inbox.wav', sound)
print(f'wrote inbox.wav and theline_inbox.wav ({LENGTH:.1f} s)')
