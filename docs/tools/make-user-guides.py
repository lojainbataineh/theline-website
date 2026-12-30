#!/usr/bin/env python3
"""Build the user guides' PDFs (Baianati).

Reads docs/user-guide/{ar,en}/{owner,staff,customer}.md and writes six PDFs to docs/user-guide/pdf/:
a cover with the shop's logo, the guide, and Baianati's credit line ("Powered by" + logo) at the end.
Arabic pages are right-to-left with IBM Plex Sans Arabic embedded, so the letters join correctly.

It also copies the team's guides (owner, staff) and their screenshots into site/resources/guide, where the site
shows them on its /guide page (App\\Shop\\UserGuide); the site deploys without docs/. And it copies the team's four
PDFs into app/assets/guide, which the dashboard app shows from the APK («دليل الاستخدام», GuideScreen).

Needs: Python "markdown" (pip install markdown) and the WeasyPrint command (brew install weasyprint).
Run from anywhere:  python3 docs/tools/make-user-guides.py
"""

from __future__ import annotations

import html
import re
import shutil
import subprocess
import sys
import tempfile
from pathlib import Path

import markdown

ROOT = Path(__file__).resolve().parents[2]
GUIDES = ROOT / "docs" / "user-guide"
OUT = GUIDES / "pdf"
FONTS = ROOT / "app" / "assets" / "fonts"
SHOP_LOGO = ROOT / "site" / "public" / "images" / "logo-wordmark-512.png"
CREDIT_LOGO = ROOT / "site" / "public" / "images" / "baianati.png"
CREDIT_URL = "https://baianati.com"
SITE_GUIDES = ROOT / "site" / "resources" / "guide"
TEAM_GUIDES = ("owner", "staff")
APP_GUIDES = ROOT / "app" / "assets" / "guide"

SHOP_NAME = {"ar": "ذا لاين كوفي هاوس", "en": "The Line Coffee House"}
VERSION_LINE = {"ar": "الإصدار: ديسمبر 2026", "en": "Version: December 2026"}


def front_matter(text: str) -> tuple[dict[str, str], str]:
    """Split the simple key: value block between --- lines from the body."""
    meta: dict[str, str] = {}
    match = re.match(r"^---\n(.*?)\n---\n", text, re.S)
    if match:
        for line in match.group(1).splitlines():
            key, _, value = line.partition(":")
            meta[key.strip()] = value.strip()
        text = text[match.end():]
    return meta, text


def body_html(md_text: str) -> str:
    """Markdown to HTML; a lone image becomes a figure with its alt text as the caption."""
    out = markdown.markdown(md_text, extensions=["tables", "sane_lists"])
    out = re.sub(
        r'<p><img alt="([^"]*)" src="([^"]+)"\s*/?></p>',
        lambda m: (
            f'<figure class="{kind(m.group(2))}">'
            f'<img src="{m.group(2)}" alt="{m.group(1)}"><figcaption>{m.group(1)}</figcaption></figure>'
        ),
        out,
    )
    out = beside_steps(out)
    # The first h1 repeats the cover's title: drop it.
    return re.sub(r"<h1>.*?</h1>", "", out, count=1)


def beside_steps(out: str) -> str:
    """Put each phone screenshot beside the steps just before it (since the last picture or heading).

    The heading stays with its first row, so it is never left alone at the foot of a page.
    """
    parts = re.split(r"(?=<h2>)", out)
    for i, part in enumerate(parts):
        if not part.startswith("<h2>"):
            continue
        head, _, tail = part.partition("</h2>")
        pieces = re.split(r'(<figure class="[a-z]+">.*?</figure>)', tail, flags=re.S)
        built, text = [], ""
        for piece in pieces:
            if piece.startswith('<figure class="phone">'):
                built.append(f'<div class="row"><div class="txt">{text}</div><div class="pic">{piece}</div></div>')
                text = ""
            elif piece.startswith("<figure"):
                built.append(text + piece)
                text = ""
            else:
                text += piece
        built.append(text)
        if built and built[0].startswith('<div class="row">'):
            parts[i] = f'<div class="sec">{head}</h2>{built[0]}</div>' + "".join(built[1:])
        else:
            parts[i] = head + "</h2>" + "".join(built)
    return "".join(parts)


def kind(src: str) -> str:
    """phone: app and customer shots (beside the steps); tablet: the live orders screen; wide: the admin panel."""
    name = Path(src).name
    if name.startswith(("app-", "customer-")):
        return "phone"
    return "tablet" if name.startswith("staff-") else "wide"


def css(lang: str) -> str:
    rtl = lang == "ar"
    return f"""
@font-face {{ font-family: Plex; src: url('{(FONTS / "IBMPlexSansArabic-Regular.ttf").as_uri()}'); font-weight: 400; }}
@font-face {{ font-family: Plex; src: url('{(FONTS / "IBMPlexSansArabic-Bold.ttf").as_uri()}'); font-weight: 700; }}
@page {{
  size: A4; margin: 20mm 18mm 20mm 18mm;
  @bottom-center {{ content: counter(page); font-family: Plex; font-size: 9pt; color: #8a817c; }}
}}
@page cover {{ margin: 0; @bottom-center {{ content: none; }} }}
html {{ font-family: Plex, sans-serif; font-size: 11pt; line-height: 1.65; color: #231f1e; }}
body {{ margin: 0; }}
.cover {{ page: cover; height: 297mm; box-sizing: border-box; padding-top: 78mm; text-align: center; background: #fff;
  break-after: page; }}
.cover img {{ width: 70mm; display: block; margin: 0 auto; }}
.cover h1 {{ font-size: 26pt; margin: 14mm 0 4mm; color: #231f1e; }}
.cover .sub {{ font-size: 13pt; color: #5b524d; margin: 0 20mm; }}
.cover .shop {{ margin-top: 18mm; font-size: 11pt; color: #8a817c; }}
h2 {{ font-size: 15pt; color: #b3262e; margin: 7mm 0 3mm; padding-bottom: 1.5mm; border-bottom: 0.6pt solid #e4d9cf;
  break-after: avoid; }}
h3 {{ font-size: 12pt; break-after: avoid; }}
p, li {{ orphans: 2; widows: 2; }}
ol, ul {{ padding-{"right" if rtl else "left"}: 7mm; padding-{"left" if rtl else "right"}: 0; margin: 2mm 0 3mm; }}
li {{ margin: 0.8mm 0; }}
strong {{ color: #000; }}
code {{ font-family: Plex; direction: ltr; unicode-bidi: embed; background: #f3ede6; padding: 0 1.5mm; border-radius: 1mm; }}
table {{ width: 100%; border-collapse: collapse; margin: 3mm 0; font-size: 10pt; break-inside: avoid; }}
th, td {{ border: 0.6pt solid #e4d9cf; padding: 2mm 2.5mm; text-align: {"right" if rtl else "left"}; vertical-align: top; }}
th {{ background: #f6f1ea; }}
figure {{ margin: 4mm 0 6mm; text-align: center; break-inside: avoid; }}
figure img {{ border: 0.6pt solid #d9cfc6; border-radius: 2mm; }}
.row {{ display: table; width: 100%; table-layout: fixed; break-inside: avoid; }}
.txt, .pic {{ display: table-cell; vertical-align: top; }}
.pic {{ width: 44mm; padding-{"right" if rtl else "left"}: 5mm; }}
figure.phone {{ margin: 1mm 0 4mm; }}
figure.phone img {{ width: 42mm; }}
figure.wide img {{ width: 100%; }}
figure.tablet img {{ width: 105mm; }}
.sec {{ break-inside: avoid; }}
figcaption {{ font-size: 9pt; color: #6d6460; margin-top: 1.5mm; }}
.credit {{ margin-top: 8mm; padding-top: 5mm; border-top: 0.6pt solid #e4d9cf; text-align: center; direction: ltr;
  break-inside: avoid; }}
.credit a {{ color: #3B3636; text-decoration: none; font-size: 10pt; }}
.credit img {{ width: 26mm; vertical-align: middle; margin-left: 2mm; }}
"""


def page(lang: str, meta: dict[str, str], body: str) -> str:
    title = html.escape(meta.get("title", ""))
    subtitle = html.escape(meta.get("subtitle", ""))
    return f"""<!DOCTYPE html>
<html lang="{lang}" dir="{"rtl" if lang == "ar" else "ltr"}">
<head><meta charset="utf-8"><title>{title}</title><style>{css(lang)}</style></head>
<body>
<section class="cover">
  <img src="{SHOP_LOGO.as_uri()}" alt="{SHOP_NAME[lang]}">
  <h1>{title}</h1>
  <p class="sub">{subtitle}</p>
  <p class="shop">{SHOP_NAME[lang]} · {VERSION_LINE[lang]}</p>
</section>
<main>{body}</main>
<div class="credit"><a href="{CREDIT_URL}">Powered by <img src="{CREDIT_LOGO.as_uri()}" alt="Baianati"></a></div>
</body></html>"""


def sync_to_site() -> None:
    """Copy the team's guides and only the screenshots they use into the site (stale copies removed)."""
    used: set[str] = set()
    for lang in ("ar", "en"):
        (SITE_GUIDES / lang).mkdir(parents=True, exist_ok=True)
        for guide in TEAM_GUIDES:
            source = GUIDES / lang / f"{guide}.md"
            shutil.copyfile(source, SITE_GUIDES / lang / source.name)
            used.update(Path(m).name for m in re.findall(r"\]\(\.\./images/([^)]+)\)", source.read_text(encoding="utf-8")))
    images = SITE_GUIDES / "images"
    images.mkdir(parents=True, exist_ok=True)
    for old in images.glob("*.jpg"):
        if old.name not in used:
            old.unlink()
    for name in sorted(used):
        shutil.copyfile(GUIDES / "images" / name, images / name)


def main() -> int:
    OUT.mkdir(parents=True, exist_ok=True)
    built = []
    with tempfile.TemporaryDirectory() as tmp:
        for lang in ("ar", "en"):
            for guide in ("owner", "staff", "customer"):
                source = GUIDES / lang / f"{guide}.md"
                meta, text = front_matter(source.read_text(encoding="utf-8"))
                missing = [m for m in re.findall(r"\]\(([^)]+\.(?:jpg|png))\)", text) if not (source.parent / m).is_file()]
                if missing:
                    sys.exit(f"{source.relative_to(ROOT)}: missing images: {', '.join(missing)}")
                doc = Path(tmp) / f"{lang}-{guide}.html"
                doc.write_text(page(lang, meta, body_html(text)), encoding="utf-8")
                target = OUT / f"theline-{guide}-guide-{lang}.pdf"
                # Base URL = the guide's folder, so ../images/... resolves.
                subprocess.run(
                    ["weasyprint", "--base-url", str(source.parent) + "/", str(doc), str(target)],
                    check=True,
                )
                built.append(target)
    sync_to_site()
    APP_GUIDES.mkdir(parents=True, exist_ok=True)
    for target in built:
        if target.name.split("-")[1] in TEAM_GUIDES:
            shutil.copyfile(target, APP_GUIDES / target.name)
    for target in built:
        print(target.relative_to(ROOT))
    print(SITE_GUIDES.relative_to(ROOT))
    print(APP_GUIDES.relative_to(ROOT))
    return 0


if __name__ == "__main__":
    sys.exit(main())
