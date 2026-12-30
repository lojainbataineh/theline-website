#!/usr/bin/env bash
# Reads the website QR code back from the share picture and from every print size, and checks that each gives
# exactly the shop's website address, and that every PDF embeds the Arabic font (never the printer's fonts).
# Needs zbar (zbarimg) and poppler (pdftoppm, pdffonts): brew install zbar poppler
# Run from app/:  flutter test test/website_qr_test.dart && tool/check_website_qr.sh
set -euo pipefail

expected='https://theline.baianati.com'
dir=build/website_qr
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
fail=0

check() { # $1 label, $2 image
  local got count
  got=$(zbarimg --quiet --raw -Sdisable -Sqrcode.enable "$2" 2>/dev/null || true)
  count=$(printf '%s\n' "$got" | grep -c . || true)
  if [[ $count -ge 1 ]] && [[ -z $(printf '%s\n' "$got" | grep -vxF "$expected" || true) ]]; then
    echo "OK    $1: $count code(s), all exactly $expected"
  else
    echo "FAIL  $1: got [$got]"
    fail=1
  fi
}

check share.png "$dir/share.png"
for size in poster counter stickers cards; do
  pdf="$dir/$size.pdf"
  pdftoppm -r 200 -png "$pdf" "$work/$size"
  for page in "$work/$size"*.png; do check "$size.pdf $(basename "$page")" "$page"; done
  if pdffonts "$pdf" | tail -n +3 | awk '{print $(NF-4)}' | grep -qv yes; then
    echo "FAIL  $size.pdf: a font is not embedded"; pdffonts "$pdf"; fail=1
  elif ! pdffonts "$pdf" | grep -q IBMPlexSansArabic; then
    echo "FAIL  $size.pdf: the Arabic font is missing"; fail=1
  else
    echo "OK    $size.pdf: IBM Plex Sans Arabic embedded"
  fi
done
exit $fail
