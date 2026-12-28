#!/usr/bin/env python3
"""Baianati's credit-line logos (protocol Step 10b), made from the company's published wordmark.

  python3 docs/tools/baianati-logo.py assets/baianati/baianati-wordmark.png site/public/images

Writes baianati.png (original colours, for light backgrounds) and baianati-white.png (the dark grey letters white,
the purple as it is, for dark backgrounds), both three times the original size. The shape is never redrawn:
the image is enlarged by its own transparency, half-transparent edge pixels take the colour of the nearest solid
pixel (so no grey rim shows on dark), and only greyish pixels are turned white. Never edit the outputs by hand.
"""
import sys
from pathlib import Path
from PIL import Image, ImageFilter

src, out = Path(sys.argv[1]), Path(sys.argv[2])
im = Image.open(src).convert('RGBA')
w, h = im.size

# 1. Edge colours: spread the colour of solid pixels into the transparent and half-transparent ones.
rgb = Image.new('RGB', im.size)
solid = im.getchannel('A').point(lambda a: 255 if a >= 200 else 0)
rgb.paste(im.convert('RGB'), mask=solid)
filled = rgb.copy()
mask = solid.copy()
for _ in range(6):
    # average of solid neighbours, repeated outward
    blur = filled.filter(ImageFilter.BoxBlur(1))
    mblur = mask.filter(ImageFilter.BoxBlur(1))
    px, bp, mp, mm = filled.load(), blur.load(), mask.load(), mblur.load()
    for y in range(h):
        for x in range(w):
            if mp[x, y] == 0 and mm[x, y] > 0:
                k = mm[x, y] / 255
                r, g, b = bp[x, y]
                px[x, y] = (min(255, int(r / k)), min(255, int(g / k)), min(255, int(b / k)))
                mp[x, y] = 255
fixed = filled.convert('RGBA')
fixed.putalpha(im.getchannel('A'))

# 2. Enlarge three times, alpha-aware (premultiplied), so edges stay clean.
big = fixed.convert('RGBa').resize((w * 3, h * 3), Image.LANCZOS).convert('RGBA')
out.mkdir(parents=True, exist_ok=True)
big.save(out / 'baianati.png')

# 3. White version: greyish pixels (low saturation) become white; the purple keeps its colour.
white = big.copy()
p = white.load()
for y in range(white.height):
    for x in range(white.width):
        r, g, b, a = p[x, y]
        if a and max(r, g, b) - min(r, g, b) < 40:
            p[x, y] = (255, 255, 255, a)
white.save(out / 'baianati-white.png')
print('wrote', out / 'baianati.png', out / 'baianati-white.png', big.size)
