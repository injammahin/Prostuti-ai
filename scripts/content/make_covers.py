"""Render blog covers (1376x768 JPG) in the site's chalkboard style from new-posts.json."""
import json, os, subprocess, sys, html, hashlib
from PIL import Image
S = os.path.dirname(os.path.abspath(__file__))
PRIV = os.path.join(S, 'b10a_render')
OUT = r'c:\Users\Nur\Desktop\ai-exam\backend\public\covers\blog'
CHROME = r'C:\Program Files\Google\Chrome\Application\chrome.exe'
FONT = 'file:///C:/Windows/Fonts/Nirmala.ttc'
ICONS = {  # simple line drawings per category
    'bcs': '<rect x="40" y="30" width="200" height="260" rx="18"/><path d="M80 90h120M80 140h120M80 190h80"/><circle cx="285" cy="80" r="40"/><path d="M270 80l12 12 20-24"/>',
    'bank': '<path d="M40 120L170 40l130 80z"/><path d="M60 130v130M120 130v130M220 130v130M280 130v130M30 270h280"/><circle cx="170" cy="95" r="14"/>',
    'admission': '<path d="M30 110l150-60 150 60-150 60z"/><path d="M90 135v70c40 30 140 30 180 0v-70"/><path d="M320 110v90"/>',
    'guide': '<rect x="40" y="40" width="240" height="250" rx="16"/><path d="M80 100h160M80 150h160M80 200h120"/><path d="M230 230l50 50"/><circle cx="215" cy="215" r="34"/>',
    'tips': '<path d="M170 40a80 80 0 0 1 50 142v40h-100v-40a80 80 0 0 1 50-142z"/><path d="M130 250h80M140 280h60"/>',
    'primary': '<rect x="40" y="70" width="260" height="190" rx="12"/><path d="M40 70l130-40 130 40"/><path d="M150 260v-70h40v70"/>',
    'ntrca': '<rect x="50" y="40" width="230" height="250" rx="16"/><path d="M90 100h150M90 150h150M90 200h100"/><path d="M200 250l20 20 40-50"/>',
    'news': '<rect x="40" y="50" width="260" height="220" rx="14"/><path d="M70 90h200M70 130h90M70 170h90M70 210h90"/><rect x="180" y="125" width="90" height="95"/>',
}
TPL = """<!doctype html><html><head><meta charset="utf-8"><style>
@font-face{{font-family:N;src:url('{font}')}}
*{{margin:0;box-sizing:border-box}}
body{{width:1376px;height:768px;overflow:hidden;font-family:N,'Nirmala UI',sans-serif;color:#fff;
background:radial-gradient(ellipse at 30% 20%,#3a4246 0%,#262c2f 55%,#1d2224 100%)}}
.frame{{position:absolute;inset:34px;border:2px solid rgba(255,255,255,.75);border-radius:10px}}
.frame:after{{content:'';position:absolute;inset:10px;border:1px solid rgba(255,255,255,.35);border-radius:6px}}
.chip{{position:absolute;left:116px;top:108px;padding:14px 34px 14px 50px;border-radius:999px;background:linear-gradient(#3b82c4,#2563a8);
font:700 26px/1 Arial,sans-serif;letter-spacing:1px;box-shadow:0 6px 18px rgba(0,0,0,.35)}}
.chip:before{{content:'';position:absolute;left:24px;top:22px;width:10px;height:10px;border-radius:50%;background:#bfdbfe}}
h1{{position:absolute;left:116px;top:215px;width:700px;font-size:74px;line-height:1.28;font-weight:700}}
h1 span{{display:block;color:#60a5fa}}
.tag{{position:absolute;left:116px;top:440px;padding-left:16px;border-left:4px solid #60a5fa;font-size:34px;color:#e5e7eb}}
.site{{position:absolute;left:116px;bottom:70px;font:500 34px Arial,sans-serif;color:#e5e7eb}}
.art{{position:absolute;right:120px;top:120px;width:420px;height:420px;border-radius:32px;background:linear-gradient(145deg,#2f6db0,#1e4f86);
box-shadow:0 20px 50px rgba(0,0,0,.45);transform:rotate(-3deg)}}
.art2{{position:absolute;right:70px;top:380px;width:250px;height:190px;border-radius:26px;background:#eef2f5;box-shadow:0 18px 40px rgba(0,0,0,.4);transform:rotate(2deg)}}
.art svg{{position:absolute;left:40px;top:50px;width:340px;height:320px;fill:none;stroke:#fff;stroke-width:9;stroke-linecap:round;stroke-linejoin:round}}
.art2 svg{{position:absolute;left:20px;top:18px;width:210px;height:160px;fill:none;stroke:#1e4f86;stroke-width:12;stroke-linecap:round}}
.doodle{{position:absolute;left:440px;right:120px;bottom:60px;height:120px;fill:none;stroke:rgba(255,255,255,.7);stroke-width:3;stroke-linecap:round}}
</style></head><body><div class="frame"></div>
<div class="chip">{label}</div><h1>{l1}<span>{l2}</span></h1><div class="tag">{tag}</div><div class="site">bd3schools.com</div>
<div class="art"><svg viewBox="0 0 340 320">{icon}</svg></div>
<div class="art2"><svg viewBox="0 0 280 240"><path d="M30 50h40M100 50h140M30 110h40M100 110h140M30 170h40M100 170h100"/><path d="M28 50l10 10 18-20" /></svg></div>
<svg class="doodle" viewBox="0 0 900 120"><path d="M0 90c80-60 140 40 220 0s140-60 220 0 140 40 220 0 140-50 240-10" stroke-dasharray="10 12"/>
<circle cx="120" cy="50" r="30"/><path d="M120 30v20l14 10"/><circle cx="470" cy="55" r="28"/><path d="M445 55h50M470 28c-14 16-14 38 0 54M470 28c14 16 14 38 0 54"/>
<path d="M800 30l9 20 22 2-17 14 5 22-19-12-19 12 5-22-17-14 22-2z"/></svg>
</body></html>"""
posts = json.load(open(sys.argv[1] if len(sys.argv) > 1 else os.path.join(S, 'new-posts.json'), encoding='utf-8'))
OUT = sys.argv[2] if len(sys.argv) > 2 else OUT
for p in posts:
    c = p['cover']; slug = p['slug']
    page = TPL.format(font=FONT, label=html.escape(c['label'].upper()), l1=html.escape(c['line1']), l2=html.escape(c['line2']),
                      tag=html.escape(c['tagline']), icon=ICONS.get(p['category'], ICONS['guide']))
    hp = os.path.join(PRIV, 'cover.html'); open(hp, 'w', encoding='utf-8').write(page)
    png = os.path.join(PRIV, 'cover.png')
    subprocess.run([CHROME, '--headless=new', '--disable-gpu', '--hide-scrollbars', '--force-device-scale-factor=1',
                    '--window-size=1376,768', '--user-data-dir=' + os.path.join(PRIV, 'chrome'), f'--screenshot={png}', 'file:///' + hp.replace('\\', '/')], check=True, capture_output=True)
    Image.open(png).convert('RGB').save(os.path.join(OUT, slug + '.jpg'), quality=86, optimize=True, progressive=True)
    print('ok', slug)
