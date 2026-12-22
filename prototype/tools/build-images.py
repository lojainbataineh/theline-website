"""Make light image copies for the prototype from assets/ (originals are never changed).

Run from the project root:  python3 -I prototype/tools/build-images.py
Uses macOS `sips` (on Windows: ImageMagick `magick` with the same sizes).
- img/p/<id>.jpg   product photos, 640 px wide. Landscape studio shots (about 1372 x 784) are first cut to
                   1270 x 700 from the top-left corner (top-right in the photo's own frame is kept) to drop the
                   small four-point sparkle mark in the bottom-right corner.
- img/c/<id>.jpg   112 px category tab circles, from image_menu_tab.
- img/scene/*.jpg  scene posters, max 1400 px.
"""
import json
import pathlib
import subprocess
import tempfile

ROOT = pathlib.Path(__file__).resolve().parents[2]
OUT = ROOT / "prototype/img"
menu = json.loads((ROOT / "data/menu.json").read_text(encoding="utf-8"))


def sips(*args):
    subprocess.run(["sips", *map(str, args)], check=True, capture_output=True)


def size(p):
    r = subprocess.run(["sips", "-g", "pixelWidth", "-g", "pixelHeight", str(p)], capture_output=True, text=True).stdout
    vals = [int(l.split(":")[1]) for l in r.splitlines() if "pixel" in l]
    return vals[0], vals[1]


def product(src, dst, width=640):
    with tempfile.TemporaryDirectory() as tmp:
        t = pathlib.Path(tmp) / "a.jpg"
        sips("-s", "format", "jpeg", src, "--out", t)
        w, h = size(t)
        if w >= 1300 and h < w * 0.62:   # landscape studio shot with the corner mark
            sips("-c", 700, 1270, "--cropOffset", 0, 0, t)
        w, h = size(t)
        sips(*(["-Z", width] if max(w, h) > width else []), "-s", "formatOptions", 78, t, "--out", dst)   # never upscale


for d in ("p", "c", "scene"):
    (OUT / d).mkdir(parents=True, exist_ok=True)

for p in menu["products"]:
    if p.get("image"):
        product(ROOT / p["image"], OUT / "p" / f"{p['id']}.jpg")
for c in menu["categories"]:
    if c.get("visible") and c.get("image_menu_tab"):
        with tempfile.TemporaryDirectory() as tmp:
            t = pathlib.Path(tmp) / "c.jpg"
            sips("-s", "format", "jpeg", ROOT / c["image_menu_tab"], "--out", t)
            w, h = size(t)
            s = min(w, h)
            sips("-c", s, s, t)
            sips("-Z", 112, "-s", "formatOptions", 80, t, "--out", OUT / "c" / f"{c['id']}.jpg")

# Scene posters: the shop's own café photo for the dark scenes, studio product shots for the light ones
POSTERS = {
    "cafe.jpg": "assets/banners/home-about-bg.jpg",
    "v60.jpg": "assets/products/35-v60.webp",
    "spanish-latte.jpg": "assets/products/7-spanish-latte.webp",
    "mojito.jpg": "assets/products/71-the-line-mojito.webp",
    "hookah.jpg": "assets/categories/hookah.webp",
}
for name, src in POSTERS.items():
    product(ROOT / src, OUT / "scene" / name, 1400)
print("images done")
