#!/usr/bin/env python3
"""Build the user guides' PDFs (Baianati) in Baianati's brochure design.

Reads docs/user-guide/{ar,en}/{owner,staff,customer}.md and writes six PDFs to docs/user-guide/pdf/.
The design follows Baianati's guide template (A4, white page, purple quarter circles in two corners, Baianati's logo
and a purple line in the header, a footer with a thin line, the section's name and "01 / 12"):

- a cover with the shop's logo beside the title and a real screenshot as the large image;
- every "## " section on a new page: a small purple line, a large title, a grey lead (the section's first paragraph);
- "**Heading:**" paragraphs become purple headings; two short blocks next to each other share a row of two columns;
- a numbered list of 3 or 4 short steps becomes a row of light boxes joined by arrows; longer lists stay lists;
- a "> " quote is the section's key point: one dark purple banner at the section's end;
- admin and live-screen shots sit in a mock window (grey bar, three dots, the caption); phone shots get a rounded frame
  beside the steps before them; tables have a light header row and thin lines.

Arabic pages are right-to-left with IBM Plex Sans Arabic embedded (the template's Janna LT is a commercial font that
is not installed here), so the letters join correctly. English pages use the same design left to right.

It also copies the team's guides (owner, staff) and their screenshots into site/resources/guide, where the site
shows them on its /guide page (App\\Shop\\UserGuide); the site deploys without docs/. And it copies the team's four
PDFs into app/assets/guide, which the dashboard app opens from the APK («دليل الاستخدام»).

Needs: Python "markdown" and the WeasyPrint command (brew install weasyprint).
Run:  ~/.venvs/theline-docs/bin/python docs/tools/make-user-guides.py
"""

from __future__ import annotations

import html
import re
import shutil
import struct
import subprocess
import sys
import tempfile
import xml.etree.ElementTree as ET
from pathlib import Path

import markdown

ROOT = Path(__file__).resolve().parents[2]
GUIDES = ROOT / "docs" / "user-guide"
OUT = GUIDES / "pdf"
FONTS = ROOT / "app" / "assets" / "fonts"
SHOP_LOGO = ROOT / "app" / "assets" / "images" / "logo.png"
CREDIT_LOGO = ROOT / "site" / "public" / "images" / "baianati.png"
CREDIT_URL = "https://baianati.com"
SITE_GUIDES = ROOT / "site" / "resources" / "guide"
TEAM_GUIDES = ("owner", "staff")
APP_GUIDES = ROOT / "app" / "assets" / "guide"

SHOP_NAME = {"ar": "ذا لاين كوفي هاوس", "en": "The Line Coffee House"}
VERSION_LINE = {"ar": "الإصدار: ديسمبر 2026", "en": "Version: December 2026"}
HEADER_LINE = {"ar": "بياناتي | دليل ذا لاين", "en": "Baianati | The Line guide"}
SECTION_OF = {"ar": "القسم {n} من {total}", "en": "Section {n} of {total}"}
STEP = {"ar": "الخطوة {n}", "en": "Step {n}"}
# The large image on each guide's cover: a real screenshot from the guide itself.
COVER_SHOT = {"owner": "admin-dashboard-{lang}.jpg", "staff": "staff-ops-board.jpg", "customer": "customer-menu-{lang}.jpg"}

# The template's colours
PURPLE = "#8B77B4"
DEEP = "#5F4882"
SOFT = "#F6F3F9"
LINE = "#e3deea"
GREY = "#8d8894"
INK = "#25212c"

# Page margins in mm (top, side, bottom): the header and footer sit inside them.
TOP, SIDE, BOTTOM = 31, 15, 22
# The tallest picture inside a mock window, in mm
WINDOW_MAX_HEIGHT = 135

# A step whose first word is one of these gets "Step 1" as its box title instead of that word.
NOT_A_VERB = {
    "في", "من", "إذا", "على", "عند", "عندما", "ثم", "إلى", "لكل", "هذا", "هذه", "أو", "بعد", "قبل", "تحت", "حتى", "لا", "كل",
    "in", "on", "from", "if", "at", "for", "the", "to", "then", "when", "your", "a", "an", "each", "under", "after",
    "before", "this", "or", "until", "do", "it", "you",
}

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


def kind(src: str) -> str:
    """phone: app and customer shots (beside the steps); window: the admin panel and the live orders screen."""
    return "phone" if Path(src).name.startswith(("app-", "customer-")) else "window"


def digits(value: int | str, lang: str) -> str:
    return str(value).translate(str.maketrans("0123456789", "٠١٢٣٤٥٦٧٨٩")) if lang == "ar" else str(value)


def inner(el: ET.Element) -> str:
    """The element's content as HTML, without its own tag."""
    out = html.escape(el.text or "", quote=False)
    for child in el:
        out += ET.tostring(child, encoding="unicode", method="html")
    return out.strip()


def outer(el: ET.Element) -> str:
    tail, el.tail = el.tail, None
    out = ET.tostring(el, encoding="unicode", method="html")
    el.tail = tail
    return out


def plain(el: ET.Element) -> str:
    return "".join(el.itertext()).strip()


def image_of(el: ET.Element) -> ET.Element | None:
    """The picture of a paragraph that holds only a picture."""
    if el.tag == "p" and len(el) == 1 and el[0].tag == "img" and not (el.text or "").strip() and not (el[0].tail or "").strip():
        return el[0]
    return None


def leader(el: ET.Element) -> tuple[str, str] | None:
    """A "**Heading:** text" paragraph, as (heading, the rest as HTML); None for any other block."""
    if el.tag != "p" or len(el) == 0 or el[0].tag != "strong" or (el.text or "").strip():
        return None
    first = plain(el[0])
    whole = plain(el)
    if first.endswith(":"):
        rest = html.escape(el[0].tail or "", quote=False) + "".join(
            ET.tostring(child, encoding="unicode", method="html") for child in el[1:]
        )
        rest = rest.strip()
        # Under a heading the text starts a sentence of its own
        return first[:-1].strip(), rest[:1].upper() + rest[1:]
    if whole.endswith(":") and len(whole) <= 70:
        return whole[:-1].strip(), ""
    return None


class Unit:
    """A piece of a section: an optional purple heading and the blocks under it."""

    def __init__(self, heading: str = "") -> None:
        self.heading = heading
        self.blocks: list[ET.Element | str] = []

    def text_length(self) -> int:
        return sum(len(b) if isinstance(b, str) else len(plain(b)) for b in self.blocks)

    def is_short_text(self) -> bool:
        """Fits a column: a heading, a little text, no table and no long list."""
        if not self.heading or not self.blocks or self.text_length() > 330:
            return False
        for block in self.blocks:
            if isinstance(block, str):
                continue
            if block.tag in ("table", "ol") or (block.tag == "ul" and (len(block) > 3 or block.find(".//ul") is not None or block.find(".//ol") is not None)):
                return False
        return True


def steps_row(ol: ET.Element, lang: str) -> str | None:
    """A numbered list of 3 or 4 short steps as a row of boxes joined by arrows; None when it does not fit."""
    items = list(ol)
    if not 3 <= len(items) <= 4:
        return None
    if any(li.find(".//ol") is not None or li.find(".//ul") is not None or li.find(".//p") is not None for li in items):
        return None
    if any(len(plain(li)) > 78 for li in items):
        return None
    # The box's title is the step's first word when every step starts with a plain verb; "Step 1" otherwise.
    firsts = []
    for li in items:
        word, _, rest = (li.text or "").strip().partition(" ")
        firsts.append((word, rest))
    verbs = all(word and word.strip(":،,.").lower() not in NOT_A_VERB and re.fullmatch(r"[^\W\d_]{3,}", word) and (rest or len(li)) for (word, rest), li in zip(firsts, items))
    cells = []
    for number, (li, (word, rest)) in enumerate(zip(items, firsts), start=1):
        if verbs:
            title = f"{digits(number, lang)}. {html.escape(word)}"
            text = html.escape(rest + (" " if rest and len(li) else ""), quote=False) + "".join(ET.tostring(c, encoding="unicode", method="html") for c in li)
        else:
            title = STEP[lang].format(n=digits(number, lang))
            text = inner(li)
        cells.append(f'<div class="step"><b>{title}</b><span>{text.strip()}</span></div>')
    arrow = '<div class="arrow">' + ("←" if lang == "ar" else "→") + "</div>"
    return '<div class="steps">' + arrow.join(cells) + "</div>"


def image_size(path: Path) -> tuple[int, int]:
    """Width and height of a PNG or JPEG, read from the file's header (no imaging library needed)."""
    data = path.read_bytes()
    if data[:8] == b"\x89PNG\r\n\x1a\n":
        return struct.unpack(">II", data[16:24])
    i = 2
    while i < len(data):
        marker, length = data[i + 1], struct.unpack(">H", data[i + 2:i + 4])[0]
        if 0xC0 <= marker <= 0xCF and marker not in (0xC4, 0xC8, 0xCC):
            height, width = struct.unpack(">HH", data[i + 5:i + 9])
            return width, height
        i += 2 + length
    return 16, 9


def window(img: ET.Element) -> str:
    alt = html.escape(img.get("alt", ""))
    # A tall shot gets a narrower window, so the window never grows past the page.
    width, height = image_size(GUIDES / "images" / Path(img.get("src", "")).name)
    fit = min(210 - 2 * SIDE, round(WINDOW_MAX_HEIGHT * width / height))
    narrow = f' style="width: {fit}mm"' if fit < 210 - 2 * SIDE else ""
    return (
        f'<div class="win"{narrow}><div class="bar"><span class="dots"><i></i><i></i><i></i></span>{alt}</div>'
        f'<img src="{img.get("src")}" alt="{alt}"></div>'
    )


def phone(img: ET.Element) -> str:
    alt = html.escape(img.get("alt", ""))
    return f'<figure class="phone"><img src="{img.get("src")}" alt="{alt}"><figcaption>{alt}</figcaption></figure>'


def table(el: ET.Element) -> str:
    return f'<div class="tbl">{outer(el)}</div>'


def render_block(block: ET.Element | str, lang: str, narrow: bool) -> str:
    if isinstance(block, str):
        return f"<p>{block}</p>"
    if block.tag == "ol" and not narrow:
        row = steps_row(block, lang)
        if row:
            return row
    if block.tag == "table":
        return table(block)
    if block.tag == "ul" and not narrow and len(block) >= 4 and block.find(".//ul") is None and block.find(".//ol") is None and all(len(plain(li)) <= 150 for li in block):
        block.set("class", "two")
    return outer(block)


def render_unit(unit: Unit, lang: str, narrow: bool) -> str:
    head = f"<h3>{html.escape(unit.heading)}</h3>" if unit.heading else ""
    return f'<div class="unit">{head}{"".join(render_block(b, lang, narrow) for b in unit.blocks)}</div>'


def render_units(units: list[Unit], lang: str, narrow: bool) -> str:
    """Units in order; two short text units next to each other share a row of two columns."""
    out, i = [], 0
    while i < len(units):
        if not narrow and i + 1 < len(units) and units[i].is_short_text() and units[i + 1].is_short_text():
            a, b = (render_unit(u, lang, True) for u in units[i:i + 2])
            out.append(f'<div class="cols"><div class="col">{a}</div><div class="col">{b}</div></div>')
            i += 2
        else:
            out.append(render_unit(units[i], lang, narrow))
            i += 1
    return "".join(out)


def render_flow(blocks: list[ET.Element], lang: str) -> tuple[str, str]:
    """A section's blocks as HTML, and its key point (the text of its "> " quote)."""
    banner = ""
    segments: list[tuple[list[Unit], ET.Element | None]] = []
    units: list[Unit] = []
    for block in blocks:
        if block.tag == "blockquote":
            banner = " ".join(inner(p) for p in block.iter("p")) or inner(block)
            continue
        img = image_of(block)
        if img is not None:
            segments.append((units, img))
            units = []
            continue
        lead = leader(block)
        if lead:
            units.append(Unit(lead[0]))
            if lead[1]:
                units[-1].blocks.append(lead[1])
            continue
        if not units:
            units.append(Unit())
        # A plain paragraph after a heading's list starts a block of its own
        elif block.tag == "p" and units[-1].heading and any(not isinstance(b, str) and b.tag in ("ol", "ul", "table") for b in units[-1].blocks):
            units.append(Unit())
        units[-1].blocks.append(block)
    segments.append((units, None))

    out = []
    for units, img in segments:
        if img is not None and kind(img.get("src", "")) == "phone":
            text = render_units(units, lang, True)
            out.append(f'<div class="row"><div class="txt">{text}</div><div class="pic">{phone(img)}</div></div>')
        else:
            out.append(render_units(units, lang, False))
            if img is not None:
                out.append(window(img))
    return "".join(out), banner


def sections(md_text: str) -> tuple[list[ET.Element], list[tuple[str, list[ET.Element]]]]:
    """The blocks before the first "## " (the cover's text) and each section as (title, blocks)."""
    # The guides indent a list inside a list by 2 or 3 spaces (as the site's CommonMark reads them); Python-Markdown wants 4.
    md_text = re.sub(r"(?m)^ {2,3}(?=(?:-|\d+\.) )", "    ", md_text)
    # The bell (U+1F6CE) is drawn as an emoji only with the emoji selector after it; without it, it prints as a box.
    md_text = re.sub("\U0001F6CE(?!\uFE0F)", "\U0001F6CE\uFE0F", md_text)
    rendered = markdown.markdown(md_text, extensions=["tables", "sane_lists"])
    root = ET.fromstring(f"<root>{rendered}</root>")
    intro: list[ET.Element] = []
    out: list[tuple[str, list[ET.Element]]] = []
    for el in root:
        if el.tag == "h1":
            continue
        if el.tag == "h2":
            out.append((plain(el), []))
        elif out:
            out[-1][1].append(el)
        else:
            intro.append(el)
    return intro, out


def body_html(lang: str, guide: str, meta: dict[str, str], md_text: str) -> str:
    title = html.escape(meta.get("title", ""))
    intro, parts = sections(md_text)
    numbered = sum(1 for name, _ in parts if re.match(r"[0-9٠-٩]+\.", name))
    flow, _ = render_flow(intro, lang)
    shot = COVER_SHOT[guide].format(lang=lang)
    hero = f'<div class="hero {kind(shot)}"><img src="../images/{shot}" alt=""></div>'
    out = [f"""
<section class="cover" data-name="{title}">
  <p class="eyebrow">{SHOP_NAME[lang]}</p>
  <div class="cover-title"><h1>{title}</h1><img src="{SHOP_LOGO.as_uri()}" alt="{SHOP_NAME[lang]}"></div>
  <p class="lead">{html.escape(meta.get("subtitle", ""))}</p>
  {hero}
  {flow}
  <div class="banner">{SHOP_NAME[lang]} · {VERSION_LINE[lang]}</div>
</section>"""]
    for index, (name, blocks) in enumerate(parts):
        match = re.match(r"([0-9٠-٩]+)\.\s*(.*)", name)
        eyebrow = title
        if match:
            eyebrow += " | " + SECTION_OF[lang].format(n=match.group(1), total=digits(numbered, lang))
        lead = ""
        if blocks and blocks[0].tag == "p" and image_of(blocks[0]) is None and leader(blocks[0]) is None:
            lead = f'<p class="lead">{inner(blocks[0])}</p>'
            blocks = blocks[1:]
        flow, banner = render_flow(blocks, lang)
        if not banner:
            sys.exit(f"{guide} ({lang}), section «{name}»: no key point (a line that starts with \"> \")")
        last = index == len(parts) - 1
        credit = f'<div class="credit"><a href="{CREDIT_URL}">Powered by <img src="{CREDIT_LOGO.as_uri()}" alt="Baianati"></a></div>' if last else ""
        out.append(f"""
<section class="sec" data-name="{html.escape(match.group(2) if match else name)}">
  <p class="eyebrow">{eyebrow}</p>
  <h2>{html.escape(name)}</h2>
  {lead}
  {flow}
  <div class="banner">{banner}</div>
  {credit}
</section>""")
    return "".join(out)


def corners_svg() -> str:
    """The page's fixed drawing: the two purple quarter circles and the footer's thin line."""
    return f"""<svg xmlns="http://www.w3.org/2000/svg" width="210mm" height="297mm" viewBox="0 0 210 297">
  <circle cx="210" cy="0" r="23" fill="{PURPLE}"/>
  <circle cx="0" cy="297" r="16" fill="{PURPLE}"/>
  <rect x="{SIDE}" y="{297 - BOTTOM + 3.2}" width="{210 - 2 * SIDE}" height="0.18" fill="{LINE}"/>
</svg>"""


def css(lang: str, corners: Path) -> str:
    rtl = lang == "ar"
    start, end = ("right", "left") if rtl else ("left", "right")
    foot = f"font-family: Guide; font-size: 7.5pt; vertical-align: top; padding-top: 6mm;"
    return f"""
@font-face {{ font-family: Guide; src: url('{(FONTS / "IBMPlexSansArabic-Regular.ttf").as_uri()}'); font-weight: 400; }}
@font-face {{ font-family: Guide; src: url('{(FONTS / "IBMPlexSansArabic-Bold.ttf").as_uri()}'); font-weight: 700; }}
@page {{
  size: A4; margin: {TOP}mm {SIDE}mm {BOTTOM}mm {SIDE}mm;
  background: url('{corners.as_uri()}') -{SIDE}mm -{TOP}mm / 210mm 297mm no-repeat,
    url('{CREDIT_LOGO.as_uri()}') 0 -{TOP - 7}mm / 40mm auto no-repeat, #fff;
  @top-right {{ content: "{HEADER_LINE[lang]}"; font-family: Guide; font-weight: 700; font-size: 8pt; color: {DEEP};
    vertical-align: top; padding-top: 13mm; padding-right: 6mm; direction: {"rtl" if rtl else "ltr"}; }}
  @bottom-left {{ content: "baianati.com  |  info@baianati.com"; {foot} color: {GREY}; width: 40%; direction: ltr; text-align: left; }}
  @bottom-center {{ content: string(section); {foot} color: {GREY}; width: 46%; direction: {"rtl" if rtl else "ltr"};
    text-align: right; padding-right: 5mm; }}
  @bottom-right {{ content: counter(page, decimal-leading-zero) "  /  " counter(pages, decimal-leading-zero); {foot}
    color: {DEEP}; width: 14%; direction: ltr; text-align: right; }}
}}
html {{ font-family: Guide, sans-serif; font-size: 9.5pt; line-height: 1.75; color: #2b2733; }}
body {{ margin: 0; }}
section {{ string-set: section attr(data-name); break-before: page; }}
section.cover {{ break-before: auto; }}
.eyebrow {{ font-size: 8.5pt; font-weight: 700; color: {DEEP}; margin: 0 0 2mm; }}
h1, h2 {{ font-size: 22pt; font-weight: 400; line-height: 1.35; color: {INK}; margin: 0 0 4mm; }}
.lead {{ font-size: 10pt; color: {GREY}; margin: 0 0 5mm; }}
.lead strong {{ color: #6f6a77; }}
h3 {{ font-size: 11pt; font-weight: 700; color: {DEEP}; margin: 0 0 1.5mm; break-after: avoid; }}
p {{ margin: 0 0 2.5mm; orphans: 2; widows: 2; }}
strong {{ font-weight: 700; color: {INK}; }}
a {{ color: {DEEP}; text-decoration: none; }}
code {{ font-family: Guide; direction: ltr; unicode-bidi: embed; background: #F3F1F6; padding: 0 1.2mm; border-radius: 3pt; }}
ol, ul {{ padding-{start}: 6mm; padding-{end}: 0; margin: 0 0 3mm; }}
li {{ margin: 0.6mm 0; break-inside: avoid; }}
li > ul, li > ol {{ margin: 0.6mm 0 1mm; }}
ol > li::marker {{ color: {DEEP}; font-weight: 700; }}
ul > li::marker {{ color: {PURPLE}; }}
ul.two {{ columns: 2; column-gap: 9mm; }}
.unit {{ margin: 0 0 4.5mm; }}
.unit > :last-child {{ margin-bottom: 0; }}
.cols {{ display: table; width: 100%; table-layout: fixed; margin: 0 0 4.5mm; break-inside: avoid; }}
.col {{ display: table-cell; vertical-align: top; padding-{end}: 8mm; }}
.col:last-child {{ padding-{end}: 0; }}
.col .unit {{ margin: 0; }}
.steps {{ display: table; width: 100%; table-layout: fixed; border-collapse: separate; margin: 1mm 0 4mm; break-inside: avoid; }}
.step, .arrow {{ display: table-cell; }}
.step {{ background: {SOFT}; border: 0.6pt solid {LINE}; border-radius: 6pt; padding: 3mm 2.5mm; text-align: center; vertical-align: top; }}
.step b {{ display: block; color: {DEEP}; font-size: 10.5pt; margin-bottom: 0.8mm; }}
.step span {{ font-size: 8.5pt; line-height: 1.6; display: block; }}
.arrow {{ width: 6.5mm; text-align: center; vertical-align: middle; color: {PURPLE}; font-size: 11pt; }}
.win {{ border: 0.6pt solid {LINE}; border-radius: 12pt; overflow: hidden; margin: 1mm auto 5mm; background: #fff; break-inside: avoid; }}
.win .bar {{ background: #F3F1F6; height: 8.5mm; position: relative; text-align: center; font-size: 7.5pt; color: {GREY}; line-height: 8.5mm;
  padding: 0 22mm; white-space: nowrap; overflow: hidden; }}
.win .dots {{ position: absolute; left: 4mm; top: 3.4mm; line-height: 0; }}
.win .dots i {{ display: inline-block; width: 1.8mm; height: 1.8mm; border-radius: 50%; background: #cfc9d8; margin-right: 1.3mm; }}
.win img {{ display: block; width: 100%; }}
.row {{ display: table; width: 100%; table-layout: fixed; margin: 0 0 4.5mm; break-inside: avoid; }}
.txt, .pic {{ display: table-cell; vertical-align: top; }}
.pic {{ width: 50mm; padding-{start}: 8mm; }}
figure.phone {{ margin: 0; text-align: center; }}
figure.phone img {{ width: 50mm; border: 0.6pt solid {LINE}; border-radius: 12pt; display: block; }}
figcaption {{ font-size: 7.5pt; color: {GREY}; margin-top: 1.5mm; line-height: 1.5; }}
.tbl {{ border: 0.6pt solid {LINE}; border-radius: 12pt; overflow: hidden; margin: 1mm 0 5mm; }}
table {{ width: 100%; border-collapse: collapse; font-size: 9pt; }}
th, td {{ padding: 2.6mm 4mm; text-align: {start}; vertical-align: top; border-top: 0.5pt solid {LINE}; }}
th {{ background: #F3F1F6; color: {DEEP}; font-weight: 700; border-top: 0; }}
tr {{ break-inside: avoid; }}
td:first-child {{ width: 34%; color: {INK}; }}
.banner {{ background: {DEEP}; color: #fff; border-radius: 9pt; padding: 4.5mm 7mm; font-size: 12.5pt; font-weight: 700; line-height: 1.6;
  text-align: center; margin: 2mm 0 0; break-inside: avoid; break-before: avoid; }}
.banner strong {{ color: #fff; }}
.cover-title {{ display: table; width: 100%; margin: 0 0 3mm; }}
.cover-title h1 {{ display: table-cell; vertical-align: middle; font-size: 26pt; margin: 0; }}
.cover-title img {{ display: table-cell; width: 20mm; padding: 2mm; background: #141212; border-radius: 8pt; }}
.hero {{ border-radius: 12pt; overflow: hidden; margin: 0 0 6mm; border: 0.6pt solid {LINE}; }}
.hero.window img {{ display: block; width: 100%; height: 96mm; object-fit: cover; object-position: top; }}
.hero.phone {{ background: {SOFT}; text-align: center; padding: 6mm 0 0; height: 96mm; }}
.hero.phone img {{ width: 62mm; border-radius: 12pt 12pt 0 0; }}
.credit {{ margin-top: 6mm; text-align: center; direction: ltr; break-inside: avoid; font-size: 8.5pt; }}
.credit a {{ color: {GREY}; }}
.credit img {{ width: 22mm; vertical-align: middle; margin-left: 2mm; }}
"""


def page(lang: str, guide: str, meta: dict[str, str], md_text: str, corners: Path) -> str:
    title = html.escape(meta.get("title", ""))
    return f"""<!DOCTYPE html>
<html lang="{lang}" dir="{"rtl" if lang == "ar" else "ltr"}">
<head><meta charset="utf-8"><title>{title} — {SHOP_NAME[lang]}</title><meta name="author" content="Baianati">
<style>{css(lang, corners)}</style></head>
<body>{body_html(lang, guide, meta, md_text)}</body></html>"""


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
        corners = Path(tmp) / "corners.svg"
        corners.write_text(corners_svg(), encoding="utf-8")
        for lang in ("ar", "en"):
            for guide in ("owner", "staff", "customer"):
                source = GUIDES / lang / f"{guide}.md"
                meta, text = front_matter(source.read_text(encoding="utf-8"))
                missing = [m for m in re.findall(r"\]\(([^)]+\.(?:jpg|png))\)", text) if not (source.parent / m).is_file()]
                if missing:
                    sys.exit(f"{source.relative_to(ROOT)}: missing images: {', '.join(missing)}")
                doc = Path(tmp) / f"{lang}-{guide}.html"
                doc.write_text(page(lang, guide, meta, text, corners), encoding="utf-8")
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
