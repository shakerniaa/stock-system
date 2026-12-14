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
from models import RAM16, SSD512, SSD1T, UP_1T, UP_512, UP_512_TO_1T, UP_RAM16  # noqa: E402

# Which batch to build: --models=<module> (default: models, the first list).
_batch = next((a.split('=', 1)[1] for a in sys.argv[1:] if a.startswith('--models=')), 'models')
_mod = importlib.import_module(_batch)
MODELS, PRICE_UPDATES = _mod.MODELS, _mod.PRICE_UPDATES
SUPPLIER_NAME = getattr(_mod, 'SUPPLIER_NAME', None)  # recorded as the supplier quote
EXTRA = getattr(_mod, 'EXTRA', [])  # ready-made items (price/patch modes)

HERE = os.path.dirname(os.path.abspath(__file__))
FA = str.maketrans('0123456789', '۰۱۲۳۴۵۶۷۸۹')
MILLION = 1_000_000


def fa(text):
    return str(text).translate(FA)


def esc(text):
    return html.escape(str(text), quote=True)


# ---------------------------------------------------------------- copy

def kw_prefix(m):
    # 'لپ تاپ استوک' for laptops; desktops / all-in-ones set their own.
    return m.get('kw', 'لپ تاپ استوک')


def storage_text(m):
    raw = m['ssd']
    kind = m.get('storage_label') or ('هارد' if 'HDD' in raw else 'حافظهٔ SSD')
    size = raw.replace(' SSD', '').replace(' HDD', '')
    size = '۱ ترابایت' if size == '1TB' else fa(size.replace('GB', '')) + ' گیگابایت'
    return kind, size


def config_text(m):
    ram = m['ram'].replace(' گیگابایت', '')
    kind, size = storage_text(m)
    return f'رم {ram} گیگابایت و {kind} با ظرفیت {size}'


def spec_rows(m):
    rows = [
        ('پردازنده', m['cpu_title']),
        ('رم', m['ram'] + (f' {m["ram_type"]}' if m.get('ram_type') else '')),
        ('حافظه', ' '.join(reversed(storage_text(m))).replace('حافظهٔ ', '')),
    ]
    if m.get('size_text'):
        rows.append(('نمایشگر', m['size_text'] + (f' — {m["resolution"]}' if m.get('resolution') else '')))
    if m.get('gpu'):
        rows.append(('گرافیک', m['gpu'] + (f' ({m["vram"]})' if m.get('vram') else '')))
    elif m.get('vram'):
        rows.append(('گرافیک', 'مجزای NVIDIA با ' + fa(m['vram'].replace('GB', ' گیگابایت')) + ' حافظه'))
    if m.get('form_text'):
        rows.append(('نوع کیس', m['form_text']))
    if m.get('weight_text'):
        rows.append(('وزن', m['weight_text']))
    rows.append(('سیستم‌عامل', m['os']))
    rows.append(('وضعیت ظاهری', 'گرید A (در حد نو)'))
    return rows


def _gen_number(m):
    digits = ''.join(ch for ch in (m.get('cpu_gen') or '') if ch.isdigit() or ch in '۰۱۲۳۴۵۶۷۸۹')
    digits = digits.translate(str.maketrans('۰۱۲۳۴۵۶۷۸۹', '0123456789'))
    return int(digits) if digits.isdigit() and len(digits) <= 2 else None


def _kg(m):
    text = (m.get('weight_text') or '').translate(str.maketrans('۰۱۲۳۴۵۶۷۸۹٫', '0123456789.'))
    nums = [float(x) for x in __import__('re').findall(r'\d+(?:\.\d+)?', text)]
    return nums[0] if nums else None


def pros_cons(m):
    """Honest strengths and limitations, derived from the model's facts."""
    pros, cons = [], []
    gen = _gen_number(m)
    kg = _kg(m)
    if m.get('cpu_options'):
        pros.append('امکان انتخاب پردازنده (' + ' یا '.join(n.replace('Intel ', '') for n, _ in m['cpu_options']) + ') هنگام سفارش')
    if gen and gen >= 8 and m.get('os') != 'macOS':
        pros.append(f'پردازندهٔ نسل {fa(gen)} اینتل با پشتیبانی رسمی از ویندوز ۱۱')
    if (m.get('cores') or '').startswith(('۶', '۸', '۱۰', '۱۲')):
        pros.append(f'پردازندهٔ {m["cores"]}\u200cای برای اجرای هم‌زمان چند برنامه')
    if m.get('form_text', '').startswith('SFF'):
        pros.append('ابعاد کوچک، صدای کم و مصرف برق پایین')
    if 'Retina' in (m.get('resolution') or '') or '4K' in (m.get('resolution') or ''):
        pros.append('نمایشگر بسیار شفاف با رزولوشن بالا')
    if 'Ryzen' in (m.get('cpu_term') or '') and '5800U' in m.get('cpu_term', ''):
        pros.append('پردازندهٔ ۸ هسته‌ای با قدرت چندهسته‌ای بالا')
    if (m.get('gpu_type') or '').startswith('مجزا'):
        pros.append('کارت گرافیک مجزا برای نرم‌افزارهای گرافیکی و مهندسی')
    if m.get('ram_upgrade') and 'لحیم' not in m['ram_upgrade']:
        pros.append(f'رم قابل ارتقا ({fa(m["ram_upgrade"].replace("تا ", "تا "))})')
    ports = ' '.join(m.get('ports') or [])
    if 'Thunderbolt' in ports:
        pros.append('درگاه Thunderbolt برای شارژ، مانیتور و داک با یک کابل')
    if 'RJ45' in ports:
        pros.append('پورت شبکهٔ سیمی برای محیط اداری')
    if m.get('touch') == 'دارد':
        pros.append('صفحهٔ لمسی')
    if kg and kg <= 1.4:
        pros.append('وزن کم و مناسب جابه‌جایی روزانه')
    if m.get('keyboard') == 'دارای نامبرپد':
        pros.append('کیبورد کامل با بخش اعداد (نامبرپد)')

    if m.get('ram_upgrade') and 'لحیم' in m['ram_upgrade']:
        cons.append('رم روی برد لحیم شده و قابل ارتقا نیست')
    if gen and gen <= 7:
        cons.append('پردازندهٔ نسل قدیمی‌تر؛ برای نرم‌افزارهای سنگین امروزی سرعت محدودی دارد')
    if kg and kg >= 2.2:
        cons.append('وزن نسبتاً زیاد؛ بیشتر مناسب کار روی میز است')
    if (m.get('gpu_type') or '').startswith('یکپارچه'):
        cons.append('گرافیک یکپارچه؛ برای بازی‌های سنگین و رندر سه‌بعدی مناسب نیست')
    if m.get('kind', 'laptop') == 'laptop':
        cons.append('مانند هر دستگاه کارکرده، ظرفیت باتری نسبت به نو کمتر است؛ وضعیت باتری را پیش از خرید از ما بپرسید')
    if 'HDD' in m.get('ssd', ''):
        cons.append('هارد مکانیکی؛ برای سرعت بیشتر، ارتقا به SSD توصیه می‌شود')
    pros = list(m.get('extra_pros') or []) + pros
    return pros[:5], cons[:3]


CHECKS = {
    'laptop': ['نمایشگر: پیکسل سوخته، لکه و یکنواختی نور', 'کیبورد، تاچ‌پد و تمام پورت‌ها',
               'سلامت حافظه و پایداری سیستم زیر بار', 'وای‌فای، بلوتوث، وبکم، میکروفون و بلندگو', 'وضعیت باتری و شارژر'],
    'desktop': ['روشن شدن و پایداری سیستم زیر بار', 'سلامت هارد یا SSD', 'تمام پورت‌های جلو و پشت و خروجی‌های تصویر',
                'پورت شبکه و درایو نوری (در صورت وجود)', 'دمای پردازنده و صدای فن'],
    'tablet': ['نمایشگر و تاچ: پیکسل سوخته، لکه و پاسخ‌دهی لمس', 'سلامت حافظه و پایداری سیستم', 'وای‌فای و بلوتوث',
               'دوربین، میکروفون و بلندگو', 'درگاه شارژ و دکمه‌ها'],
    'aio': ['نمایشگر: پیکسل سوخته، لکه و یکنواختی نور', 'سلامت حافظه و پایداری سیستم زیر بار',
            'تمام پورت‌ها، وای‌فای و بلوتوث', 'وبکم، میکروفون و بلندگوها', 'سلامت شیشه و بدنه'],
}


def description(m):
    name = m['name_en']
    kw = f'{kw_prefix(m)} {name}'
    pros, cons = pros_cons(m)
    out = []
    out.append(f'<h2>بررسی {esc(kw)}</h2>')
    out.append(f'<p>{esc(m["intro"])}</p>')
    out.append(
        f'<p>دستگاهی که در استوک سیستم عرضه می‌شود با <strong>{esc(config_text(m))}</strong> ارائه می‌شود. '
        f'این {esc(m.get("noun", "لپ‌تاپ"))} کارکرده (استوک) است و وضعیت ظاهری آن <strong>گرید A</strong> است؛ یعنی بدنه در حد نو است. '
        f'اگر به دنبال قیمت مناسب {esc(kw)} با کیفیت ساخت یک دستگاه تجاری هستید، این مدل گزینهٔ قابل‌اعتمادی است.</p>'
    )

    out.append('<h3>نقاط قوت و محدودیت‌ها</h3>')
    out.append('<p><strong>نقاط قوت:</strong></p><ul>' + ''.join(f'<li>{esc(x)}</li>' for x in pros) + '</ul>')
    out.append('<p><strong>محدودیت‌ها:</strong></p><ul>' + ''.join(f'<li>{esc(x)}</li>' for x in cons) + '</ul>')

    out.append(f'<h3>پردازندهٔ {esc(m["cpu_title"])}</h3>')
    out.append('<ul>' + ''.join(f'<li>{esc(f)}</li>' for f in m['cpu_facts']) + '</ul>')

    out.append('<h3>رم، حافظه و امکان ارتقا</h3>')
    out.append(f'<p>{esc(m["ram_text"])}</p>')

    if m.get('display_text'):
        out.append(f'<h3>نمایشگر {esc(m.get("size_text", ""))}</h3>')
        out.append(f'<p>{esc(m["display_text"])}</p>')

    out.append('<h3>گرافیک</h3>')
    out.append(f'<p>{esc(m["gpu_text"])}</p>')

    out.append('<h3>' + esc(m.get('design_title', 'طراحی، بدنه و وزن')) + '</h3>')
    out.append(f'<p>{esc(m["design_text"])}</p>')

    out.append('<h3>پورت‌ها و ارتباطات</h3>')
    out.append('<ul>' + ''.join(f'<li>{esc(p)}</li>' for p in m['ports_text']) + '</ul>')

    out.append('<h3>سیستم‌عامل</h3>')
    out.append(f'<p>{esc(m["os_text"])}</p>')

    out.append(f'<h3>{esc(name)} برای چه کسانی مناسب است؟</h3>')
    out.append('<ul>' + ''.join(f'<li>{esc(x)}</li>' for x in m['suits']) + '</ul>')
    out.append(f'<p>این مدل برای {esc(m["not_for"])} انتخاب مناسبی نیست.</p>')

    out.append(f'<h3>مشخصات فنی {esc(name)}</h3>')
    out.append('<table><tbody>' + ''.join(
        f'<tr><th>{esc(k)}</th><td>{esc(v)}</td></tr>' for k, v in spec_rows(m)) + '</tbody></table>')

    out.append('<h3>پیش از ارسال چه چیزهایی بررسی می‌شود؟</h3>')
    out.append('<ul>' + ''.join(f'<li>{esc(x)}</li>' for x in CHECKS[m.get('kind', 'laptop')]) + '</ul>')

    out.append(f'<h3>خرید آنلاین {esc(kw)}</h3>')
    out.append(
        f'<p>{esc(kw)} را می‌توانید از فروشگاه اینترنتی استوک سیستم سفارش دهید؛ دستگاه پس از تست و بسته‌بندی '
        'به سراسر ایران ارسال می‌شود و هزینهٔ ارسال به‌صورت پس‌کرایه هنگام تحویل پرداخت می‌شود. '
        'معنای دقیق گریدهای ظاهری را در صفحهٔ <a href="/stock-condition/">وضعیت کالای استوک</a> و پاسخ پرسش‌های رایج '
        'دربارهٔ خرید و ارسال را در <a href="/faq/">سوالات متداول</a> ببینید. '
        'برای مشاوره پیش از خرید یا اطلاع از وضعیت دقیق همین دستگاه، با ما تماس بگیرید.</p>'
    )

    faq = list(m['faq']) + [(
        f'{m.get("noun", "لپ‌تاپ")} استوک گرید A یعنی چه؟',
        f'{m.get("noun", "لپ‌تاپ")} استوک دستگاه کارکرده‌ای است که پس از بررسی دوباره عرضه می‌شود. گرید A یعنی ظاهر دستگاه در حد نو است '
        'و خط‌وخش قابل توجهی ندارد.',
    )]
    out.append(f'<h3>پرسش‌های متداول دربارهٔ {esc(name)}</h3>')
    for q, a in faq:
        out.append(f'<h4>{esc(q)}</h4><p>{esc(a)}</p>')

    return '\n'.join(out)


def short_description(m):
    bits = [m['cpu_title'], f"رم {m['ram']}", m['ssd']] + ([f"نمایشگر {m['size_text']}"] if m.get('size_text') else [])
    if m.get('vram') and m.get('gpu_type', '').startswith('مجزا'):
        bits.append(f'گرافیک مجزا {m["vram"]}')
    lead = m['intro'].split('.')[0].split('؛')[0]
    return (f'<p>{esc(lead)}.</p>'
            f'<p>{esc(" · ".join(bits))} — گرید A، تست‌شده پیش از ارسال، ارسال به سراسر ایران.</p>')


def seo(m):
    name = m['name_en']
    lead = m.get('seo_lead') or f'{kw_prefix(m)} {name}'
    title = f'قیمت و خرید {lead}'
    if len(title) < 48:
        title += ' | استوک سیستم'
    ram = m['ram'].replace(' گیگابایت', 'GB')
    screen = f' و نمایشگر {m["size_text"]}' if m.get('size_text') else ''
    desc = (f'قیمت و خرید {lead} با {m["cpu_title"]}، رم {fa(ram)}، {m["ssd"]}{screen}؛ '
            'گرید A، تست‌شده و ارسال به سراسر ایران.')
    focus = m.get('focus') or f'{kw_prefix(m)} {name}'
    return {
        'title': title,
        'desc': desc,
        'focus': focus,
        'related': [f'قیمت {kw_prefix(m).replace(" استوک", "")} {name}', f'خرید {name}', f'{name} کارکرده'],
        'synonyms': f'{kw_prefix(m)} {name}، {name} استوک',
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
    if m.get('gpu_options'):
        add('gpu', [name for name, _ in m['gpu_options']], True)
    else:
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
    for slug, values in (m.get('extra_attrs') or {}).items():
        add(slug, values)
    return attrs


def price_deltas(m):
    deltas = {}
    if m.get('cpu_options'):
        deltas['cpu'] = {name: amount for name, amount in m['cpu_options']}
    if m.get('gpu_options'):
        deltas['gpu'] = {name: amount for name, amount in m['gpu_options']}
    if m['ram_options'] and len(m['ram_options']) > 1:
        deltas['ram'] = {m['ram']: 0, RAM16: m.get('ram_up', UP_RAM16)}
    if m.get('storage_deltas'):
        deltas['ذخیرهسازی'] = dict(m['storage_deltas'])
    elif m['ssd_options'] and len(m['ssd_options']) > 1:
        if m['ssd'] == SSD512:
            deltas['ذخیرهسازی'] = {SSD512: 0, SSD1T: UP_512_TO_1T}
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
            alt = f'{kw_prefix(m)} {m["name_en"]}' + ('' if i == 0 else f' — نمای {fa(i + 1)}')
            images.append({'file': f'images/{name}', 'alt': alt})

        defaults = {'ram': m['ram'], 'ذخیرهسازی': m['ssd']}
        if m.get('cpu_options'):
            defaults['cpu'] = m['cpu_options'][0][0]
        if m.get('gpu_options'):
            defaults['gpu'] = m['gpu_options'][0][0]
        products.append({
            'mode': 'upsert',
            'sku': 'SS-' + m['key'].upper(),
            'name': m['title'],
            **({'slug': m['slug']} if m.get('slug') else {}),
            # No real photo yet → kept off the shop until one exists.
            # A model can also be held back on purpose (status='draft').
            'status': m.get('status', 'publish') if images else 'draft',
            'category': m.get('category', 'لپ‌تاپ'),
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
            **({'supplier': {'name': SUPPLIER_NAME, 'price': int(m['supplier'] * MILLION)}} if SUPPLIER_NAME and m.get('supplier') else {}),
        })

    for u in PRICE_UPDATES:
        products.append({'mode': 'price', 'match': {'id': u['match_id']}, 'name': u['name'],
                         'base_price': u['price'] * MILLION})

    products.extend(EXTRA)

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
