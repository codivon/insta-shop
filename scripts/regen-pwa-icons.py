#!/usr/bin/env python3
"""
Regenerate ALL phone-install raster assets — v4 «tile» design (v0.52.0).

The owner asked for a NEW icon for the INSTALLED PWA («آیکون های نسخه pwa،
نسخه ای که رو گوشی نصب میشود، آیکونش را میخوام عوض کنی»). The old install
icon re-used the circular site badge (thin ring + orbit) which turns muddy
at launcher sizes and shows dark transparent corners on home screens.

The new design is a native-app-style tile:

  full-bleed 4-stop brand gradient (#6D28D9 → #C026D3 → #E83EAA → #FF873D)
  + soft top-left light / bottom-right shade for depth
  + bold white rounded-terminal «M» monogram
  + one small white sparkle (echo of the site-logo orbit sparks)

Every phone-install consumer shows this tile — browser favicon stays the
circular badge (untouched):

  public/icon-192.png / -512.png     tile — admin manifest.json + install UI
  public/apple-touch-icon.png        180 tile (iOS masks corners itself)
  public/pwa/icons/{role}-192/512    tile — purpose=any (launcher masks)
  public/pwa/icons/{role}-maskable   tile — M+spark fit the 80% safe zone
  public/pwa/icons/{role}-180        apple-touch per PWA (full-bleed)

Note: M extent from center ≈ 181px and spark ≈ 177px on the 512 canvas —
both inside the maskable safe circle (r = 204.8), so ONE design serves
purpose=any AND purpose=maskable without scaling tricks.
"""
import io

import cairosvg
from PIL import Image

ROOT = '/home/z/insta-shop/public'
SVG = f'{ROOT}/favicon.svg'
ROLES = ('customer', 'seller')

# ── v4 tile — full-bleed gradient + bold white M + sparkle ──
TILE_SVG = '''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#6D28D9"/>
      <stop offset=".4" stop-color="#C026D3"/>
      <stop offset=".72" stop-color="#E83EAA"/>
      <stop offset="1" stop-color="#FF873D"/>
    </linearGradient>
    <radialGradient id="glow" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse"
                    gradientTransform="translate(96 88) scale(420)">
      <stop offset="0" stop-color="#FFFFFF" stop-opacity=".16"/>
      <stop offset=".55" stop-color="#FFFFFF" stop-opacity="0"/>
    </radialGradient>
    <radialGradient id="shade" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse"
                    gradientTransform="translate(470 480) scale(400)">
      <stop offset="0" stop-color="#10091C" stop-opacity=".24"/>
      <stop offset=".6" stop-color="#10091C" stop-opacity="0"/>
    </radialGradient>
  </defs>
  <rect width="512" height="512" fill="url(#bg)"/>
  <rect width="512" height="512" fill="url(#glow)"/>
  <rect width="512" height="512" fill="url(#shade)"/>
  <path d="M388 108 Q388 138 418 138 Q388 138 388 168 Q388 138 358 138 Q388 138 388 108 Z"
        fill="#FFFFFF" opacity=".92"/>
  <path d="M156 348 V160 L256 292 L356 160 V348" fill="none" stroke="#FFFFFF"
        stroke-width="62" stroke-linecap="round" stroke-linejoin="round"/>
</svg>'''


def tile(size: int) -> Image.Image:
    """Render the v4 gradient tile at `size` — full-bleed, opaque."""
    png = cairosvg.svg2png(bytestring=TILE_SVG.encode(),
                           output_width=size, output_height=size)
    return Image.open(io.BytesIO(png)).convert('RGBA')


def badge(size: int) -> Image.Image:
    """Render the circular site badge (favicon.svg) at `size` — favicon only."""
    png = cairosvg.svg2png(url=SVG, output_width=size, output_height=size)
    return Image.open(io.BytesIO(png)).convert('RGBA')


# ── favicon.ico: unchanged circular badge 16/32/48 (browser tab) ──
badge(48).save(f'{ROOT}/favicon.ico', sizes=[(16, 16), (32, 32), (48, 48)])
print('favicon.ico ✓ (badge, unchanged design)')

# ── root site icons = phone-install family (admin PWA + install UI) ──
tile(192).save(f'{ROOT}/icon-192.png')
tile(512).save(f'{ROOT}/icon-512.png')
tile(180).convert('RGB').save(f'{ROOT}/apple-touch-icon.png')
print('icon-192/-512 + apple-touch ✓ (tile)')

# ── PWA per-role icons = tile everywhere ──
for role in ROLES:
    tile(192).save(f'{ROOT}/pwa/icons/{role}-192.png')
    tile(512).save(f'{ROOT}/pwa/icons/{role}-512.png')
    tile(512).save(f'{ROOT}/pwa/icons/{role}-maskable-512.png')  # M+spark already inside safe zone
    tile(180).convert('RGB').save(f'{ROOT}/pwa/icons/{role}-180.png')
    print(role, 'pwa set ✓ (tile)')

print('done')
