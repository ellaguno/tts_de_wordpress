#!/usr/bin/env python3
"""Generate the WordPress.org icon and banners (SVG sources + PNG exports).

Uses the SesoLibre brand mark (wings + head) and wordmark from mark-path.txt,
the Lato font, and Inkscape for PNG export.

    python3 .wordpress-org/build-assets.py
"""
import os
import subprocess

HERE = os.path.dirname(os.path.abspath(__file__))
MARK_D, MARK_T = open(os.path.join(HERE, 'mark-path.txt')).read().split('\n', 1)

# Brand-mark coordinate box (in the path's own user space).
MARK_X, MARK_Y, MARK_W, MARK_H = 129.0, 13.0, 284.0, 86.0

DEFS = '''<defs>
  <linearGradient id="brand" x1="0" y1="0" x2="1" y2="0.15">
    <stop offset="0" stop-color="#ffb21e"/><stop offset="0.45" stop-color="#f49200"/>
    <stop offset="0.75" stop-color="#ef3f5a"/><stop offset="1" stop-color="#e5007e"/>
  </linearGradient>
  <radialGradient id="bg" cx="0.5" cy="0.4" r="0.8">
    <stop offset="0" stop-color="#2e3a9e"/><stop offset="0.55" stop-color="#1b2170"/>
    <stop offset="1" stop-color="#0c0f3a"/>
  </radialGradient>
  <radialGradient id="bgwide" gradientUnits="userSpaceOnUse" cx="170" cy="105" r="660">
    <stop offset="0" stop-color="#2e3a9e"/><stop offset="0.45" stop-color="#1b2170"/>
    <stop offset="1" stop-color="#0c0f3a"/>
  </radialGradient>
  <clipPath id="markclip"><rect x="%s" y="%s" width="%s" height="%s"/></clipPath>
</defs>''' % (MARK_X, MARK_Y, MARK_W, MARK_H)


def mark(cx, cy, width, gid='brand'):
    """Brand mark scaled to `width`, centred on (cx, cy)."""
    s = width / MARK_W
    tx = cx - (MARK_X + MARK_W / 2) * s
    ty = cy - (MARK_Y + MARK_H / 2) * s
    return ('<g transform="translate(%.2f %.2f) scale(%.4f)"><g clip-path="url(#markclip)">'
            '<path transform="%s" d="%s" fill="url(#%s)"/></g></g>') % (tx, ty, s, MARK_T, MARK_D, gid)


def equalizer(cx, cy, bar_w, gap, heights, gid='brand', opacity=1.0):
    """Symmetric audio-level bars centred on (cx, cy), in a brand gradient."""
    n = len(heights)
    total = n * bar_w + (n - 1) * gap
    x0 = cx - total / 2
    out = ['<linearGradient id="%s" gradientUnits="userSpaceOnUse" x1="%.1f" y1="0" x2="%.1f" y2="0">'
           '<stop offset="0" stop-color="#ffb21e"/><stop offset="0.45" stop-color="#f49200"/>'
           '<stop offset="0.75" stop-color="#ef3f5a"/><stop offset="1" stop-color="#e5007e"/>'
           '</linearGradient>' % (gid, x0, x0 + total)]
    out.append('<g fill="url(#%s)" opacity="%s">' % (gid, opacity))
    for i, h in enumerate(heights):
        x = x0 + i * (bar_w + gap)
        out.append('<rect x="%.2f" y="%.2f" width="%.2f" height="%.2f" rx="%.2f"/>'
                   % (x, cy - h / 2, bar_w, h, bar_w / 2))
    out.append('</g>')
    return ''.join(out)


EQ = [14, 26, 42, 30, 56, 40, 70, 40, 56, 30, 42, 26, 14]


def icon_svg():
    body = [
        '<rect width="256" height="256" fill="url(#bg)"/>',
        mark(128, 92, 204),
        equalizer(128, 180, 9, 6, EQ, 'eqi'),
    ]
    return ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="256" height="256">'
            + DEFS + ''.join(body) + '</svg>')


BANNER_TEXT = {
    'en': ('Turn your posts into natural-sounding audio',
           '6 text-to-speech providers  ·  English &amp; Spanish  ·  Podcast-ready'),
    'es': ('Convierte tus entradas en audio con voz natural',
           '6 proveedores de voz  ·  Español e inglés  ·  Listo para pódcast'),
}


def banner_svg(lang):
    subtitle, features = BANNER_TEXT[lang]
    # Faint full-width waveform behind everything.
    wave = [8, 14, 22, 12, 30, 18, 40, 24, 16, 34, 20, 10, 26, 44, 28, 16, 36, 22, 12, 30,
            18, 48, 26, 14, 38, 20, 10, 24, 42, 30, 16, 34, 22, 12, 28, 18, 40, 24, 14, 32,
            20, 10, 26, 36, 18, 12, 30, 22]
    body = [
        '<rect width="772" height="250" fill="url(#bgwide)"/>',
        equalizer(386, 236, 6, 10, wave, 'eqbg', 0.10),
        mark(150, 98, 236),
        equalizer(150, 182, 10, 7, EQ, 'eqb'),
        '<text x="300" y="112" font-family="Lato" font-weight="900" font-size="50" fill="#ffffff" '
        'letter-spacing="0.5">TTS <tspan fill="url(#title)">SesoLibre</tspan></text>',
        '<linearGradient id="title" gradientUnits="userSpaceOnUse" x1="405" y1="0" x2="640" y2="0">'
        '<stop offset="0" stop-color="#ffb21e"/><stop offset="0.45" stop-color="#f49200"/>'
        '<stop offset="0.75" stop-color="#ef3f5a"/><stop offset="1" stop-color="#e5007e"/></linearGradient>',
        '<text x="302" y="150" font-family="Lato" font-weight="500" font-size="21" fill="#e6e8ff">%s</text>' % subtitle,
        '<text x="302" y="184" font-family="Lato" font-weight="600" font-size="14.5" fill="#9fa8ff" '
        'letter-spacing="0.3">%s</text>' % features,
    ]
    return ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 772 250" width="772" height="250">'
            + DEFS + ''.join(body) + '</svg>')


def export(svg_name, png_name, width):
    subprocess.run(['inkscape', os.path.join(HERE, svg_name), '--export-type=png',
                    '--export-filename=' + os.path.join(HERE, png_name), '-w', str(width)],
                   check=True, stderr=subprocess.DEVNULL)


def main():
    files = {'icon.svg': icon_svg(), 'banner-src-en.svg': banner_svg('en'), 'banner-src-es.svg': banner_svg('es')}
    for name, svg in files.items():
        with open(os.path.join(HERE, name), 'w') as f:
            f.write(svg)

    export('icon.svg', 'icon-256x256.png', 256)
    export('icon.svg', 'icon-128x128.png', 128)
    export('banner-src-en.svg', 'banner-772x250.png', 772)
    export('banner-src-en.svg', 'banner-1544x500.png', 1544)
    for locale in ('es_ES', 'es_MX'):
        export('banner-src-es.svg', 'banner-772x250-%s.png' % locale, 772)
        export('banner-src-es.svg', 'banner-1544x500-%s.png' % locale, 1544)
    print('done')


if __name__ == '__main__':
    main()
