#!/usr/bin/env python3
"""
Regenerate ALL brand raster assets from public/favicon.svg — v3 Mallona
mark (v0.51.0).

The owner approved the Mallona palette sheet (#6D28D9 primary, #A21CAF
fuchsia, #E83EAA pink, #FF873D orange, #10091C dark, #F8F6FC light) and
the site logo/favicon were re-drawn on that palette. This script re-renders
every raster consumer of that mark so the whole project (browser tab,
PWA install, splash, launcher, apple-touch) shows the same badge:

  public/favicon.ico                 classic multi-size 16/32/48 ICO
  public/icon-192.png / -512.png     badge (circular, transparent corners)
  public/apple-touch-icon.png        180 full-bleed #10091C + badge @ 78%
  public/pwa/icons/{role}-192/512    purpose=any — badge, transparent corners
  public/pwa/icons/{role}-maskable   full-bleed #10091C + badge @ 80% (safe zone)
  public/pwa/icons/{role}-180        apple-touch per PWA (full-bleed)
"""
import os
import cairosvg
from PIL import Image

ROOT = '/home/z/insta-shop/public'
SVG = f'{ROOT}/favicon.svg'
ROLES = ('customer', 'seller')
BRAND_DARK = (16, 9, 28)          # #10091C — مشکی بنفش
BADGE_FRAC_APPLE = 0.78
BADGE_FRAC_MASKABLE = 0.80        # launcher safe zone


def badge(size: int) -> Image.Image:
    """Render favicon.svg (circular badge) at `size` — transparent corners."""
    png = cairosvg.svg2png(url=SVG, output_width=size, output_height=size)
    import io
    return Image.open(io.BytesIO(png)).convert('RGBA')


def full_bleed(size: int, badge_frac: float) -> Image.Image:
    """Opaque #10091C square + centered badge at `badge_frac` of the side."""
    canvas = Image.new('RGBA', (size, size), (*BRAND_DARK, 255))
    b = badge(int(size * badge_frac))
    canvas.alpha_composite(b, ((size - b.width) // 2, (size - b.height) // 2))
    return canvas


# ── favicon.ico: 16/32/48 (PIL writes a proper multi-size ICO) ──
badge(48).save(f'{ROOT}/favicon.ico', sizes=[(16, 16), (32, 32), (48, 48)])
print('favicon.ico ✓')

# ── root site icons ──
badge(192).save(f'{ROOT}/icon-192.png')
badge(512).save(f'{ROOT}/icon-512.png')
full_bleed(180, BADGE_FRAC_APPLE).convert('RGB').save(f'{ROOT}/apple-touch-icon.png')
print('icon-192/-512 + apple-touch ✓')

# ── PWA per-role icons ──
for role in ROLES:
    badge(192).save(f'{ROOT}/pwa/icons/{role}-192.png')
    badge(512).save(f'{ROOT}/pwa/icons/{role}-512.png')
    full_bleed(512, BADGE_FRAC_MASKABLE).save(f'{ROOT}/pwa/icons/{role}-maskable-512.png')
    full_bleed(180, BADGE_FRAC_APPLE).convert('RGB').save(f'{ROOT}/pwa/icons/{role}-180.png')
    print(role, 'pwa set ✓')

print('done')
