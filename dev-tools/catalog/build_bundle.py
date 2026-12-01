"""
Builds the product bundle zip that «استوک سیستم ← ایمپورت بستهٔ محصول»
imports (inc/product-bundle-import.php): products.json + generated
images.

    python3 dev-tools/catalog/build_bundle.py <out-dir>

Images are original illustrations rendered with headless Chrome (a
drawn laptop + a spec card) — not manufacturer photos.
"""

import html
import json
import os
import subprocess
import sys
import zipfile

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from models import (MODELS, PRICE_UPDATES, MAC, RAM16, SSD512, SSD1T,  # noqa: E402
                    UP_1T, UP_512, UP_RAM16)

HERE = os.path.dirname(os.path.abspath(__file__))
FONTS = os.path.abspath(os.path.join(HERE, '..', '..', 'stocksystem-theme', 'assets', 'fonts'))
CHROME = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'
FA = str.maketrans('0123456789', '۰۱۲۳۴۵۶۷۸۹')
MILLION = 1_000_000


def fa(text):
    return str(text).translate(FA)


def esc(text):
    return html.escape(str(text), quote=True)


# ---------------------------------------------------------------- copy

def config_text(m):
    ram = m['ram'].replace(' گیگابایت', '')
    ssd = m['ssd'].replace('GB SSD', '').replace('1TB SSD', '۱ ترابایت')
    ssd = ssd if 'ترابایت' in ssd else fa(ssd) + ' گیگابایت'
    return f'رم {ram} گیگابایت و حافظهٔ SSD با ظرفیت {ssd}'


def spec_rows(m):
    rows = [
        ('پردازنده', m['cpu_title']),
        ('رم', m['ram'] + (f' {m["ram_type"]}' if m.get('ram_type') else '')),
        ('حافظه', fa(m['ssd'].replace('1TB SSD', '1 ترابایت SSD').replace('GB SSD', ' گیگابایت SSD'))),
        ('نمایشگر', m['size_text'] + (f' — {m["resolution"]}' if m.get('resolution') else '')),
    ]
    if m.get('gpu'):
        rows.append(('گرافیک', m['gpu'] + (f' ({m["vram"]})' if m.get('vram') else '')))
    elif m.get('vram'):
        rows.append(('گرافیک', 'مجزای NVIDIA با ' + fa(m['vram'].replace('GB', ' گیگابایت')) + ' حافظه'))
    rows.append(('وزن', m['weight_text']))
    rows.append(('سیستم‌عامل', m['os']))
    rows.append(('وضعیت ظاهری', 'گرید A (در حد نو)'))
    return rows


def description(m):
    name = m['name_en']
    out = []
    out.append(f'<h2>معرفی لپ‌تاپ استوک {esc(name)}</h2>')
    out.append(f'<p>{esc(m["intro"])}</p>')
    out.append(
        f'<p>نسخهٔ موجود در فروشگاه استوک سیستم با <strong>{esc(config_text(m))}</strong> عرضه می‌شود. '
        'این دستگاه کارکرده (استوک) است و وضعیت ظاهری آن <strong>گرید A</strong> ارزیابی شده؛ '
        'یعنی بدنه و صفحه در حد نو هستند و خط‌وخش قابل توجهی ندارند. '
        'هر دستگاه پیش از ارسال، تست فنی کامل می‌شود و بعد بسته‌بندی و ارسال می‌شود.</p>'
    )

    out.append(f'<h3>پردازندهٔ {esc(m["cpu_title"])}</h3>')
    out.append('<ul>' + ''.join(f'<li>{esc(f)}</li>' for f in m['cpu_facts']) + '</ul>')

    out.append('<h3>رم و حافظه</h3>')
    out.append(f'<p>{esc(m["ram_text"])}</p>')

    out.append(f'<h3>نمایشگر {esc(m["size_text"])}</h3>')
    out.append(f'<p>{esc(m["display_text"])}</p>')

    out.append('<h3>گرافیک</h3>')
    out.append(f'<p>{esc(m["gpu_text"])}</p>')

    out.append('<h3>طراحی، بدنه و وزن</h3>')
    out.append(f'<p>{esc(m["design_text"])}</p>')

    out.append('<h3>پورت‌ها و ارتباطات</h3>')
    out.append('<ul>' + ''.join(f'<li>{esc(p)}</li>' for p in m['ports_text']) + '</ul>')

    out.append('<h3>سیستم‌عامل</h3>')
    out.append(f'<p>{esc(m["os_text"])}</p>')

    out.append(f'<h3>{esc(name)} برای چه کسانی مناسب است؟</h3>')
    out.append('<ul>' + ''.join(f'<li>{esc(s)}</li>' for s in m['suits']) + '</ul>')
    out.append(f'<p>این مدل برای {esc(m["not_for"])} انتخاب مناسبی نیست.</p>')

    out.append('<h3>مشخصات کلیدی</h3>')
    out.append('<table><tbody>' + ''.join(
        f'<tr><th>{esc(k)}</th><td>{esc(v)}</td></tr>' for k, v in spec_rows(m)) + '</tbody></table>')

    out.append(f'<h3>خرید لپ‌تاپ استوک {esc(name)} از استوک سیستم</h3>')
    out.append(
        '<p>استوک سیستم در نیشابور لپ‌تاپ‌های استوک تجاری را پس از تست فنی و بررسی ظاهری عرضه می‌کند. '
        'سفارش را آنلاین ثبت کنید تا دستگاه پس از تست و بسته‌بندی به سراسر ایران ارسال شود '
        '(هزینهٔ ارسال به‌صورت پس‌کرایه هنگام تحویل پرداخت می‌شود) یا آن را حضوری از فروشگاه تحویل بگیرید. '
        'برای مشاوره پیش از خرید و اطلاع از وضعیت دقیق همین دستگاه، با ما تماس بگیرید.</p>'
    )

    faq = list(m['faq']) + [(
        'لپ‌تاپ استوک گرید A یعنی چه؟',
        'لپ‌تاپ استوک دستگاه کارکردهٔ سازمانی است که پس از بررسی دوباره عرضه می‌شود. گرید A یعنی ظاهر دستگاه در حد نو است؛ '
        'معیارهای دقیق گریدبندی را در صفحهٔ «وضعیت کالای استوک» سایت ببینید.',
    )]
    out.append('<h3>پرسش‌های متداول</h3>')
    for q, a in faq:
        out.append(f'<h4>{esc(q)}</h4><p>{esc(a)}</p>')

    return '\n'.join(out)


def short_description(m):
    bits = [m['cpu_title'], f"رم {m['ram']}", m['ssd'].replace('GB SSD', 'GB SSD'), f"نمایشگر {m['size_text']}"]
    if m.get('vram') and m.get('gpu_type', '').startswith('مجزا'):
        bits.append(f'گرافیک مجزا {m["vram"]}')
    lead = m['intro'].split('.')[0].split('؛')[0]
    return (f'<p>{esc(lead)}.</p>'
            f'<p>{esc(" · ".join(bits))} — گرید A، تست‌شده پیش از ارسال.</p>')


def seo(m):
    name = m['name_en']
    lead = m.get('seo_lead') or f'لپ تاپ استوک {name}'
    title = f'قیمت و خرید {lead}'
    if len(title) < 48:
        title += ' | استوک سیستم'
    ram = m['ram'].replace(' گیگابایت', 'GB')
    desc = (f'خرید {lead} با {m["cpu_title"]}، رم {fa(ram)}، {m["ssd"]} و نمایشگر {m["size_text"]}؛ '
            'گرید A، تست‌شده و ارسال به سراسر ایران از استوک سیستم نیشابور.')
    focus = m.get('focus') or f'لپ تاپ استوک {name}'
    return {
        'title': title,
        'desc': desc,
        'focus': focus,
        'related': [f'قیمت لپ تاپ {name}', f'خرید {name}', f'{name} کارکرده'],
        'synonyms': f'لپ‌تاپ استوک {name}، {name} استوک',
    }


# ---------------------------------------------------------------- attributes

def attributes(m):
    rams = m['ram_options'] or [m['ram']]
    ssds = m['ssd_options'] or [m['ssd']]
    attrs = []

    def add(slug, values, variation=False):
        values = [v for v in (values if isinstance(values, list) else [values]) if v]
        if values:
            attrs.append({'slug': slug, 'values': values, 'variation': variation and len(values) > 1})

    add('cpu', m['cpu_term'])
    add('cpu-gen', m.get('cpu_gen'))
    add('cpu-cores', m.get('cores'))
    add('ram', rams, True)
    add('ram-type', m.get('ram_type'))
    add('ram-slots', m.get('ram_slots'))
    add('ram-upgrade', m.get('ram_upgrade'))
    add('ذخیرهسازی', ssds, True)
    add('storage-type', m.get('storage_type'))
    add('gpu-type', m.get('gpu_type'))
    add('gpu', m.get('gpu'))
    add('vram', m.get('vram'))
    add('size', m.get('size'))
    add('resolution', m.get('resolution'))
    add('panel-type', m.get('panel'))
    add('touchscreen', m.get('touch'))
    add('weight', m.get('weight'))
    add('body-material', m.get('body'))
    add('keyboard', m.get('keyboard'))
    add('fingerprint', m.get('fingerprint'))
    add('device-type', m.get('device_types'))
    add('webcam', m.get('webcam'))
    add('ports', m.get('ports'))
    add('os', m.get('os'))
    add('color', m.get('color'))
    return attrs


def price_deltas(m):
    deltas = {}
    if m['ram_options'] and len(m['ram_options']) > 1:
        deltas['ram'] = {m['ram']: 0, RAM16: UP_RAM16}
    if m['ssd_options'] and len(m['ssd_options']) > 1:
        if m['ssd'] == SSD512:
            deltas['ذخیرهسازی'] = {SSD512: 0, SSD1T: UP_1T - UP_512}
        else:
            deltas['ذخیرهسازی'] = {m['ssd']: 0, SSD512: UP_512, SSD1T: UP_1T}
    return deltas


# ---------------------------------------------------------------- images

def font_face():
    faces = []
    for weight, file in ((400, 'Peyda-Regular'), (600, 'Peyda-SemiBold'), (700, 'Peyda-Bold'), (800, 'Peyda-ExtraBold')):
        faces.append(f"@font-face{{font-family:Peyda;font-weight:{weight};src:url('file://{FONTS}/{file}.woff2') format('woff2')}}")
    return ''.join(faces)


def laptop_svg(m, width):
    """Front-three-quarter open laptop, drawn — scaled to `width` px."""
    rw, rh = m['screen_ratio']
    body = m['body_color']
    dark = int(body[1:3], 16) < 0x80
    edge = '#1b1d20' if dark else '#9a9da3'
    key = '#15171a' if not dark else '#0d0e10'
    deck_top = '#3a3d42' if dark else '#dfe1e4'
    W = 600
    lid_w = 470
    lid_h = round(lid_w * rh / rw)
    lid_x = (W - lid_w) / 2
    lid_y = 30
    bez = 14
    scr_x, scr_y, scr_w, scr_h = lid_x + bez, lid_y + bez, lid_w - 2 * bez, lid_h - 2 * bez - 6
    base_y = lid_y + lid_h
    H = base_y + 120
    if m['wallpaper'] == MAC:
        wall = ('<linearGradient id="w" x1="0" y1="0" x2="1" y2="1">'
                '<stop offset="0" stop-color="#1d2b64"/><stop offset=".45" stop-color="#6a3093"/>'
                '<stop offset=".8" stop-color="#e0605e"/><stop offset="1" stop-color="#f8b26a"/></linearGradient>')
        bloom = ''
    else:
        wall = ('<radialGradient id="w" cx=".55" cy=".55" r=".75">'
                '<stop offset="0" stop-color="#3aa0ff"/><stop offset=".35" stop-color="#1450c8"/>'
                '<stop offset=".75" stop-color="#0a1f5c"/><stop offset="1" stop-color="#06112e"/></radialGradient>')
        cx, cy = scr_x + scr_w * .55, scr_y + scr_h * .55
        r = scr_h * .36
        bloom = ''.join(
            f'<ellipse cx="{cx:.0f}" cy="{cy:.0f}" rx="{r * 1.25:.0f}" ry="{r * .5:.0f}" '
            f'transform="rotate({a} {cx:.0f} {cy:.0f})" fill="#7cc4ff" opacity=".16"/>'
            for a in (0, 45, 90, 135))
    keys = []
    rows, cols = 5, 14
    kb_w, kb_h = lid_w * .80, 58
    kb_x = (W - kb_w) / 2
    kb_y = base_y + 16
    for r in range(rows):
        shrink = r * 2.2
        row_w = kb_w - shrink * 2
        kw = row_w / cols
        for c in range(cols):
            x = kb_x + shrink + c * kw
            y = kb_y + r * (kb_h / rows)
            keys.append(f'<rect x="{x + 1:.1f}" y="{y + 1:.1f}" width="{kw - 2.4:.1f}" height="{kb_h / rows - 2.4:.1f}" rx="1.6" fill="{key}" opacity=".85"/>')
    deck = (f'<path d="M{lid_x - 6},{base_y} L{lid_x + lid_w + 6},{base_y} '
            f'L{lid_x + lid_w + 58},{base_y + 98} L{lid_x - 58},{base_y + 98} Z" fill="{deck_top}"/>'
            f'<path d="M{lid_x - 58},{base_y + 98} L{lid_x + lid_w + 58},{base_y + 98} '
            f'L{lid_x + lid_w + 54},{base_y + 108} L{lid_x - 54},{base_y + 108} Z" fill="{edge}"/>')
    pad_w = 120
    pad = (f'<path d="M{W / 2 - pad_w / 2},{base_y + 80} L{W / 2 + pad_w / 2},{base_y + 80} '
           f'L{W / 2 + pad_w / 2 + 4},{base_y + 95} L{W / 2 - pad_w / 2 - 4},{base_y + 95} Z" '
           f'fill="{edge}" opacity=".35"/>')
    scale = width / W
    return f'''<svg xmlns="http://www.w3.org/2000/svg" width="{width}" height="{H * scale:.0f}" viewBox="0 0 {W} {H}">
<defs>{wall}<linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".18"/><stop offset=".5" stop-color="#fff" stop-opacity="0"/></linearGradient>
<radialGradient id="sh" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#000" stop-opacity=".22"/><stop offset="1" stop-color="#000" stop-opacity="0"/></radialGradient></defs>
<ellipse cx="{W / 2}" cy="{base_y + 112}" rx="{lid_w * .72}" ry="14" fill="url(#sh)"/>
<rect x="{lid_x}" y="{lid_y}" width="{lid_w}" height="{lid_h}" rx="14" fill="{edge}"/>
<rect x="{lid_x + 2}" y="{lid_y + 2}" width="{lid_w - 4}" height="{lid_h - 4}" rx="12" fill="#0b0c0e"/>
<rect x="{scr_x}" y="{scr_y}" width="{scr_w}" height="{scr_h}" rx="2" fill="url(#w)"/>{bloom}
<rect x="{scr_x}" y="{scr_y}" width="{scr_w}" height="{scr_h}" rx="2" fill="url(#g)"/>
<circle cx="{W / 2}" cy="{lid_y + 7}" r="2.2" fill="#2a2c30"/>
{deck}{''.join(keys)}{pad}
</svg>'''


def page(body, w=1000, h=1000):
    return f'''<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><style>
{font_face()}
*{{box-sizing:border-box;margin:0;padding:0}}
html,body{{width:{w}px;height:{h}px;overflow:hidden;background:#fff;font-family:Peyda,sans-serif;color:#04211F}}
</style></head><body>{body}</body></html>'''


def hero_html(m):
    return page(f'''
<div style="position:absolute;inset:0;background:radial-gradient(120% 80% at 50% 38%,#ffffff 0%,#f3f6f6 70%,#e9efee 100%)"></div>
<div style="position:absolute;left:0;right:0;top:150px;display:flex;justify-content:center">{laptop_svg(m, 860)}</div>
<div style="position:absolute;left:0;right:0;bottom:92px;text-align:center;direction:ltr">
  <div style="font-weight:800;font-size:46px;letter-spacing:-.5px">{esc(m['name_en'])}</div>
</div>
<div style="position:absolute;left:0;right:0;bottom:44px;text-align:center;font-weight:600;font-size:26px;color:#0b6f69">لپ‌تاپ استوک · گرید A · تست‌شده</div>
<div style="position:absolute;top:40px;right:48px;font-weight:700;font-size:22px;color:#0EBAAF">استوک سیستم</div>
''')


def spec_html(m):
    chips = ''.join(
        f'''<div style="display:flex;justify-content:space-between;align-items:center;gap:24px;padding:22px 30px;border-bottom:1px solid #dbe5e4">
<span style="font-weight:600;font-size:27px;color:#3d5856">{esc(k)}</span>
<span style="font-weight:700;font-size:29px;direction:rtl;unicode-bidi:isolate;text-align:left">{esc(v)}</span></div>'''
        for k, v in spec_rows(m)[:7])
    return page(f'''
<div style="position:absolute;inset:0;background:#f3f6f6"></div>
<div style="position:absolute;top:56px;left:0;right:0;text-align:center">
  <div style="font-weight:800;font-size:40px;direction:ltr">{esc(m['name_en'])}</div>
  <div style="font-weight:600;font-size:24px;color:#0b6f69;margin-top:8px">مشخصات دستگاه موجود</div>
</div>
<div style="position:absolute;top:190px;left:70px;right:70px;background:#fff;border-radius:22px;box-shadow:0 10px 40px rgba(4,33,31,.08);overflow:hidden">{chips}</div>
<div style="position:absolute;bottom:40px;left:0;right:0;text-align:center;font-weight:700;font-size:22px;color:#0EBAAF">استوک سیستم · نیشابور</div>
''')


def render(html_text, out_png, workdir):
    src = os.path.join(workdir, os.path.basename(out_png) + '.html')
    with open(src, 'w', encoding='utf-8') as f:
        f.write(html_text)
    subprocess.run([CHROME, '--headless=new', '--disable-gpu', '--hide-scrollbars', '--force-device-scale-factor=1',
                    '--allow-file-access-from-files', '--virtual-time-budget=3000', '--window-size=1000,1000',
                    f'--screenshot={out_png}', 'file://' + src],
                   check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)


def to_webp(png, webp):
    subprocess.run(['cwebp', '-quiet', '-q', '86', png, '-o', webp], check=True)


# ---------------------------------------------------------------- bundle

def build(out_dir, data_only=False):
    os.makedirs(os.path.join(out_dir, 'images'), exist_ok=True)
    work = os.path.join(out_dir, 'work')
    os.makedirs(work, exist_ok=True)

    products = []
    for m in MODELS:
        images = []
        for suffix, maker, alt in (
            ('1', hero_html, f'لپ تاپ استوک {m["name_en"]}'),
            ('2', spec_html, f'مشخصات لپ تاپ استوک {m["name_en"]}'),
        ):
            png = os.path.join(work, f'{m["key"]}-{suffix}.png')
            webp = os.path.join(out_dir, 'images', f'{m["key"]}-{suffix}.webp')
            if not (data_only and os.path.exists(webp)):
                render(maker(m), png, work)
                to_webp(png, webp)
            images.append({'file': f'images/{m["key"]}-{suffix}.webp', 'alt': alt})

        defaults = {'ram': m['ram'], 'ذخیرهسازی': m['ssd']}
        products.append({
            'mode': 'upsert',
            'sku': 'SS-' + m['key'].upper(),
            'name': m['title'],
            'status': 'publish',
            'category': 'لپ‌تاپ',
            'brand': m['brand'],
            'tags': [m['brand'], m['family']],
            'grade': 'a',
            'short_description': short_description(m),
            'description': description(m),
            'attributes': attributes(m),
            'base_price': m['price'] * MILLION,
            'price_deltas': price_deltas(m),
            'default_attributes': defaults,
            'images': images,
            'seo': seo(m),
        })

    for u in PRICE_UPDATES:
        products.append({'mode': 'price', 'match': {'id': u['match_id']}, 'name': u['name'],
                         'base_price': u['price'] * MILLION})

    with open(os.path.join(out_dir, 'products.json'), 'w', encoding='utf-8') as f:
        json.dump({'version': 1, 'products': products}, f, ensure_ascii=False, indent=1)

    zip_path = os.path.join(out_dir, 'stocksystem-products.zip')
    with zipfile.ZipFile(zip_path, 'w', zipfile.ZIP_DEFLATED) as z:
        z.write(os.path.join(out_dir, 'products.json'), 'products.json')
        for name in sorted(os.listdir(os.path.join(out_dir, 'images'))):
            z.write(os.path.join(out_dir, 'images', name), 'images/' + name)
    return zip_path


if __name__ == '__main__':
    args = [a for a in sys.argv[1:] if not a.startswith('--')]
    print(build(args[0] if args else os.path.join(HERE, 'out'), data_only='--data-only' in sys.argv))
