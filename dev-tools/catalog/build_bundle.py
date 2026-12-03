"""
Builds the product bundle zip that «استوک سیستم ← ایمپورت بستهٔ محصول»
imports (inc/product-bundle-import.php): products.json + generated
images.

    python3 dev-tools/catalog/build_bundle.py <out-dir>

Images are the manufacturers' own product photos (official HP, Dell,
Lenovo, Apple and Microsoft sites), squared to the store's white
1000×1000 format with square-photo.php into out/photos/. A model with no
photo there is imported as a draft.
"""

import html
import importlib
import json
import os
import shutil
import sys
import zipfile

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from models import RAM16, SSD512, SSD1T, UP_1T, UP_512, UP_RAM16  # noqa: E402

# Which batch to build: --models=<module> (default: models, the first list).
_batch = next((a.split('=', 1)[1] for a in sys.argv[1:] if a.startswith('--models=')), 'models')
_mod = importlib.import_module(_batch)
MODELS, PRICE_UPDATES = _mod.MODELS, _mod.PRICE_UPDATES

HERE = os.path.dirname(os.path.abspath(__file__))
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

    if m.get('cpu_options'):
        add('cpu', [name for name, _ in m['cpu_options']], True)
    else:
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
    if m.get('cpu_options'):
        deltas['cpu'] = {name: amount for name, amount in m['cpu_options']}
    if m['ram_options'] and len(m['ram_options']) > 1:
        deltas['ram'] = {m['ram']: 0, RAM16: UP_RAM16}
    if m['ssd_options'] and len(m['ssd_options']) > 1:
        if m['ssd'] == SSD512:
            deltas['ذخیرهسازی'] = {SSD512: 0, SSD1T: UP_1T - UP_512}
        else:
            deltas['ذخیرهسازی'] = {m['ssd']: 0, SSD512: UP_512, SSD1T: UP_1T}
    return deltas


# ---------------------------------------------------------------- bundle

def build(out_dir):
    if os.path.isdir(os.path.join(out_dir, 'images')):
        shutil.rmtree(os.path.join(out_dir, 'images'))
    os.makedirs(os.path.join(out_dir, 'images'))

    photos_dir = os.path.join(HERE, 'out', 'photos')
    products = []
    for m in MODELS:
        # Manufacturer photos, already squared to the store's format by
        # square-photo.php, named <photo-key>-1.webp, -2.webp, …
        prefix = m.get('photo', m['key'])
        files = sorted(f for f in os.listdir(photos_dir) if f.startswith(prefix + '-') and f[len(prefix) + 1:-5].isdigit())
        images = []
        for i, name in enumerate(files):
            shutil.copy(os.path.join(photos_dir, name), os.path.join(out_dir, 'images', name))
            alt = f'لپ تاپ استوک {m["name_en"]}' + ('' if i == 0 else f' — نمای {fa(i + 1)}')
            images.append({'file': f'images/{name}', 'alt': alt})

        defaults = {'ram': m['ram'], 'ذخیرهسازی': m['ssd']}
        if m.get('cpu_options'):
            defaults['cpu'] = m['cpu_options'][0][0]
        products.append({
            'mode': 'upsert',
            'sku': 'SS-' + m['key'].upper(),
            'name': m['title'],
            **({'slug': m['slug']} if m.get('slug') else {}),
            # No real photo yet → kept off the shop until one exists.
            # A model can also be held back on purpose (status='draft').
            'status': m.get('status', 'publish') if images else 'draft',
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
    print(build(args[0] if args else os.path.join(HERE, 'out', 'bundle')))
