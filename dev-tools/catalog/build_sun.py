"""
Sun Stock (Telegram channel, posts 11-17 Dec 2026) + Computer Kara Jonoub (no prices).

    python3 build_sun.py [out_dir]

Sun Stock prices are higher than the other suppliers', so the sale price is
cost + 8M (cost < 45M) / +9M (45-60M) / +10M (> 60M). Torob was unreachable on
2026-12-19, so these are rule-based, not market-checked. "❌ اتمام موجودی"
replies in the channel -> stock_status outofstock. Photos are retailer/review
photos found on the web (Bing), prefix `sun-*` in out/photos.
Kara items have no price in the channel: price from Torob (checked earlier the
same day), no supplier quote, only the "also at" note.
"""
import json
import os
import shutil
import sys
import zipfile

import build_ecg as E
from build_ecg import fa, esc, M, HERE, SHIP, PHOTO_NOTE, aio

SUN = 'سان استوک'
KARA = 'کانال کامپیوتر کارا جنوب (بدون قیمت؛ استعلام بگیرید)'
OFFICE = E.OFFICE
ENG = E.ENGINEERING

# key, brand, family, model, cpu_attr, cpu_gen, ram, ram_type, storage, screen_attr, gpu, gpu_type, cost, photo, soldout, kind, extra
#  gpu: marketing text or None (integrated)
ROWS = [
    ('dell-latitude-5570-i5-6th', 'Dell', 'Latitude', '5570', 'Intel Core i5', 'نسل ۶', 8, 'DDR4', 'SSD 256GB', '15.6', None, 47.1, 'sun-l5570', 0, 'lap'),
    ('dell-latitude-5580-i5-6th', 'Dell', 'Latitude', '5580', 'Intel Core i5', 'نسل ۶', 8, 'DDR4', 'SSD 256GB', '15.6', None, 47.6, 'sun-l5580', 0, 'lap'),
    ('dell-latitude-5580-i5-7th', 'Dell', 'Latitude', '5580', 'Intel Core i5', 'نسل ۷', 8, 'DDR4', 'SSD 256GB', '15.6', None, 50.1, 'sun-l5580', 0, 'lap'),
    ('dell-latitude-5590-i5-7th', 'Dell', 'Latitude', '5590', 'Intel Core i5', 'نسل ۷', 8, 'DDR4', 'SSD 256GB', '15.6', None, 50.9, 'sun-l5590', 0, 'lap'),
    ('dell-latitude-5590-i5-8th', 'Dell', 'Latitude', '5590', 'Intel Core i5', 'نسل ۸', 8, 'DDR4', 'SSD 256GB', '15.6', None, 57.4, 'sun-l5590', 0, 'lap'),
    ('dell-latitude-5400-i5-8th', 'Dell', 'Latitude', '5400', 'Intel Core i5', 'نسل ۸', 8, 'DDR4', 'SSD 256GB', '14', None, 54.0, 'sun-l5400', 0, 'lap'),
    ('dell-latitude-5480-i7-7820hq', 'Dell', 'Latitude', '5480', 'Intel Core i7', 'نسل ۷', 8, 'DDR4', 'SSD 256GB', '14', None, 55.2, 'sun-e5480', 0, 'lap'),
    ('dell-latitude-5480-i7-930mx', 'Dell', 'Latitude', '5480', 'Intel Core i7', 'نسل ۷', 8, 'DDR4', 'SSD 256GB', '14', 'NVIDIA GeForce 930MX', 58.2, 'sun-e5480', 0, 'lap'),
    ('dell-latitude-e5540-i5-4th', 'Dell', 'Latitude', 'E5540', 'Intel Core i5', 'نسل ۴', 8, 'DDR3', 'HDD 500GB', '15.6', None, 31.6, 'sun-e5540', 0, 'lap'),
    ('dell-precision-m2800-i5-4310m', 'Dell', 'Precision', 'M2800', 'Intel Core i5', 'نسل ۴', 8, 'DDR3', 'HDD 500GB', '15.6', 'AMD Radeon HD 8790M 2GB', 36.5, 'sun-m2800', 0, 'ws'),
    ('dell-precision-m6800-i7-4th', 'Dell', 'Precision', 'M6800', 'Intel Core i7', 'نسل ۴', 8, 'DDR3', 'SSD 256GB', '17.3', 'AMD Radeon 2GB', 42.6, 'sun-m6800', 0, 'ws'),
    ('dell-precision-7710-i7-6820hq', 'Dell', 'Precision', '7710', 'Intel Core i7', 'نسل ۶', 16, 'DDR4', 'SSD 512GB', '17.3', 'AMD Radeon Pro 2GB', 76.9, 'sun-p7710', 0, 'ws'),
    ('dell-precision-7710-i7-6920hq-m4000m', 'Dell', 'Precision', '7710', 'Intel Core i7', 'نسل ۶', 16, 'DDR4', 'SSD 512GB', '17.3', 'NVIDIA Quadro M4000M 4GB', 91.0, 'sun-p7710', 0, 'ws'),
    ('hp-zbook-17-g3-i7-6th', 'HP', 'ZBook', '17 G3', 'Intel Core i7', 'نسل ۶', 8, 'DDR4', 'SSD 256GB', '17.3', 'NVIDIA/AMD 2GB', 65.0, 'sun-zb17g3', 0, 'ws'),
    ('hp-zbook-15-g2-i7-4600m', 'HP', 'ZBook', '15 G2', 'Intel Core i7', 'نسل ۴', 8, 'DDR3', 'SSD 256GB', '15.6', 'NVIDIA Quadro 1GB', 39.0, 'sun-zb15', 0, 'ws'),
    ('hp-zbook-17-g2-i7-4600m', 'HP', 'ZBook', '17 G2', 'Intel Core i7', 'نسل ۴', 8, 'DDR3', 'SSD 256GB', '17.3', 'NVIDIA Quadro 1GB', 39.0, 'sun-zb17', 0, 'ws'),
    ('hp-zbook-17-g2-i7-4800mq-k1100m', 'HP', 'ZBook', '17 G2', 'Intel Core i7', 'نسل ۴', 8, 'DDR3', 'SSD 256GB', '17.3', 'NVIDIA Quadro K1100M 2GB', 42.0, 'sun-zb17', 1, 'ws'),
    ('hp-elitebook-8770w-i7-3630qm', 'HP', 'EliteBook', '8770w', 'Intel Core i7', 'نسل ۳', 8, 'DDR3', 'SSD 256GB', '17.3', 'NVIDIA Quadro K3000M 2GB', 40.0, 'sun-w8770', 0, 'ws'),
    ('hp-probook-450-g2-i5-5th-hdd', 'HP', 'ProBook', '450 G2', 'Intel Core i5', 'نسل ۵', 8, 'DDR3', 'HDD 500GB', '15.6', None, 36.1, 'sun-pb450g2', 0, 'lap'),
    ('hp-probook-450-g2-i5-5th-ssd', 'HP', 'ProBook', '450 G2', 'Intel Core i5', 'نسل ۵', 8, 'DDR3', 'SSD 256GB', '15.6', None, 41.6, 'sun-pb450g2', 0, 'lap'),
    ('hp-probook-450-g4-i5-7th', 'HP', 'ProBook', '450 G4', 'Intel Core i5', 'نسل ۷', 8, 'DDR4', 'SSD 256GB', '15.6', None, 54.0, 'sun-pb450g4', 0, 'lap'),
    ('hp-probook-650-g2-i5-6th', 'HP', 'ProBook', '650 G2', 'Intel Core i5', 'نسل ۶', 8, 'DDR4', 'SSD 256GB', '15.6', None, 50.6, 'sun-pb650g2', 0, 'lap'),
    ('hp-probook-650-g2-i7-6th', 'HP', 'ProBook', '650 G2', 'Intel Core i7', 'نسل ۶', 8, 'DDR4', 'SSD 256GB', '15.6', None, 53.6, 'sun-pb650g2', 1, 'lap'),
    ('hp-250-g7-i5-8th', 'HP', '', '250 G7', 'Intel Core i5', 'نسل ۸', 8, 'DDR4', 'SSD 256GB', '15.6', None, 62.0, 'sun-g250g7', 0, 'lap'),
    ('acer-aspire-e15-e5-573g-i7-5500u', 'Acer', 'Aspire', 'E15 E5-573G', 'Intel Core i7', 'نسل ۵', 16, 'DDR3', 'HDD 500GB', '15.6', 'NVIDIA GeForce 940M 2GB', 55.0, 'sun-aspire', 0, 'lap'),
]
DRAFT = {'hp-zbook-17-g3-i7-6th'}  # post says 15.6" but ZBook 17 is 17.3": owner to confirm


def price_for(cost):
    return cost + (8 if cost < 45 else 9 if cost <= 60 else 10)


def lap(r):
    key, brand, family, model, cpu, gen, ram, rtype, stor, screen, gpu, cost, photo, sold, kind = r
    cpu_fa = f'{cpu.replace("Intel ", "")} {gen}'
    disp = f'{brand} {family} {model}'.replace('  ', ' ')
    stor_fa = ('SSD ' if stor.startswith('SSD') else 'هارد ') + fa(stor.split()[1].replace('GB', ' گیگابایت'))
    stor_attr = stor.split()[1] + ' ' + stor.split()[0]
    is_ws = kind == 'ws'
    noun = 'ورک‌استیشن' if is_ws else 'لپ‌تاپ'
    name = f'{noun} استوک {disp} | {cpu_fa} | رم {fa(ram)} | {stor_fa}'
    gpu_fa = gpu or 'یکپارچه (روی پردازنده)'
    scr = fa(screen).replace('.', '٫') + ' اینچ'
    specs = [('مدل', disp), ('پردازنده', cpu_fa), ('رم', f'{fa(ram)} گیگابایت {rtype}'), ('حافظه', stor_fa), ('گرافیک', gpu_fa),
             ('نمایشگر', scr), ('وضعیت', 'استوک، تست‌شده')]
    if is_ws:
        intro = [f'{disp} یک ورک‌استیشن قابل‌حمل است با {cpu_fa}، {fa(ram)} گیگابایت رم و {stor_fa}؛ گرافیک {gpu_fa} آن برای نرم‌افزارهای مهندسی، نقشه‌کشی و طراحی مناسب است.',
                 'بدنهٔ مقاوم و صفحه‌کلید کامل دارد و برای کار سنگین‌تر از لپ‌تاپ اداری ساخته شده است.']
        suits = ['مهندسی، نقشه‌کشی و طراحی سه‌بعدی', 'رندر و کار با نرم‌افزارهای گرافیکی', 'کسی که ورک‌استیشن قابل‌حمل و ارزان می‌خواهد']
        before = ['وزن و ابعاد این مدل بیشتر از لپ‌تاپ اداری است', 'شارژر و باتری استوک است؛ عمر باتری مثل دستگاه نو نیست']
    else:
        intro = [f'{disp} یک لپ‌تاپ تجاری با بدنهٔ بادوام است. {cpu_fa}، {fa(ram)} گیگابایت رم و {stor_fa} برای کار اداری، حسابداری، آموزش و دانشجویی کافی است.',
                 'این دستگاه استوک است و پیش از ارسال بررسی و تست می‌شود.']
        suits = ['کار اداری، حسابداری و آموزش آنلاین', 'دانشجویان و استفادهٔ روزمره', 'کسی که لپ‌تاپ اقتصادی و بادوام می‌خواهد']
        before = ['برای بازی‌های سنگین و رندر سه‌بعدی طراحی نشده است', 'باتری استوک است و عمر آن مثل دستگاه نو نیست']
    attrs = [('cpu', [f'{cpu} {gen}']), ('cpu-gen', [gen]), ('ram', [f'{fa(ram)} گیگابایت']), ('ram-type', [rtype]),
             ('ذخیرهسازی', [stor_attr]), ('size', [scr]), ('gpu-type', ['مجزا (Dedicated)' if gpu else 'یکپارچه (Integrated)']),
             ('نوع-کاربری', ENG if is_ws else OFFICE)]
    if gpu:
        attrs.append(('gpu', [gpu]))
    return dict(key=key, kind='laptop', cat='لپ‌تاپ', brand=brand, cost=cost, price=price_for(cost), name=name,
                kw=f'{noun} استوک {disp}', en=disp, specs=specs, intro=intro, suits=suits, before=before,
                faq=[('وضعیت ظاهری و گرید دستگاه چیست؟', 'دستگاه‌ها گرید A و تمیز هستند و پیش از ارسال تست می‌شوند.')],
                photo=photo, sold=bool(sold), attrs=attrs, draft=key in DRAFT)


def kara_aio(key, brand, family, model, cpu_fa, ram, storage, price, size, photo, extras=()):
    m = aio(key, brand, family, model, cpu_fa, ram, storage, 0, price, size=size, extras=extras, photo=photo)
    m['attrs'] = None
    return m


KARA_AIO = [
    (kara_aio('lenovo-thinkcentre-m93z-aio-i5-4th', 'Lenovo', 'ThinkCentre', 'M93z', 'Core i5-4570S', 8, 'SSD ۲۵۶ گیگابایت', 44, '۲۴ اینچ Full HD لمسی', 'sun-m93z', [('دی‌وی‌دی', 'دارد')]),
     [('cpu', ['Intel Core i5 نسل ۴']), ('cpu-gen', ['نسل ۴']), ('ram', ['۸ گیگابایت']), ('ذخیرهسازی', ['256GB SSD']), ('size', ['۲۴ اینچ']), ('touchscreen', ['دارد']), ('gpu-type', ['یکپارچه (Integrated)'])]),
    (kara_aio('hp-touchsmart-7320-aio-i5-2nd', 'HP', 'TouchSmart', '7320', 'Core i5-2400S', 8, 'هارد ۵۰۰ گیگابایت', 25, '۲۲ اینچ لمسی', 'sun-ts7320', [('دی‌وی‌دی', 'دارد'), ('رم', '۸ گیگابایت DDR3')]),
     [('cpu', ['Intel Core i5 نسل ۲']), ('cpu-gen', ['نسل ۲']), ('ram', ['۸ گیگابایت']), ('ذخیرهسازی', ['500GB HDD']), ('size', ['۲۲ اینچ']), ('touchscreen', ['دارد']), ('gpu-type', ['یکپارچه (Integrated)'])]),
    (kara_aio('hp-eliteone-800-g1-aio-i5-4th', 'HP', 'EliteOne', '800 G1', 'Core i5-4690S', 8, 'SSD ۲۵۶ گیگابایت', 48, '۲۴ اینچ Full HD', 'sun-eo800', [('دی‌وی‌دی', 'دارد'), ('خروجی تصویر', 'VGA و Mix')]),
     [('cpu', ['Intel Core i5 نسل ۴']), ('cpu-gen', ['نسل ۴']), ('ram', ['۸ گیگابایت']), ('ذخیرهسازی', ['256GB SSD']), ('size', ['۲۴ اینچ']), ('gpu-type', ['یکپارچه (Integrated)'])]),
]


def photos_for(prefix):
    d = os.path.join(HERE, 'out', 'photos')
    fs = sorted(f for f in os.listdir(d) if f.startswith(prefix + '-') and f[len(prefix) + 1:-5].isdigit())
    return fs[:4]


def build(out_dir):
    img_dir = os.path.join(out_dir, 'images')
    if os.path.isdir(img_dir):
        shutil.rmtree(img_dir)
    os.makedirs(img_dir)
    photos = os.path.join(HERE, 'out', 'photos')
    products = []
    items = [(lap(r), 'sun') for r in ROWS] + [(m, 'kara') for m, _ in KARA_AIO]
    attrs_of = {m['key']: a for m, a in KARA_AIO}
    for m, src in items:
        images = []
        for i, f in enumerate(photos_for(m['photo'])):
            dst = f'{m["key"]}-{i + 1}.webp'
            shutil.copy(os.path.join(photos, f), os.path.join(img_dir, dst))
            images.append({'file': f'images/{dst}', 'alt': m['name'] + ('' if i == 0 else f' — نمای {fa(i + 1)}')})
        draft = m.get('draft') or not images
        title = f'قیمت و خرید {m["kw"]} | استوک سیستم'
        short = f'{m["name"]}؛ استوک و تست‌شده، ارسال به سراسر ایران.'
        attrs = m.get('attrs') or attrs_of.get(m['key'])
        p = {
            'mode': 'upsert', 'sku': 'SS-' + m['key'].upper(), 'name': m['name'], 'status': 'draft' if draft else 'publish',
            'category': m['cat'], 'brand': m['brand'], 'tags': [m['brand'], m['kind']],
            'short_description': f'<p>{esc(short)}</p>', 'description': E.page(m),
            'attributes': [{'slug': sl, 'values': v} for sl, v in attrs],
            'base_price': int(round(m['price'] * M)), 'images': images,
            'stock_status': 'outofstock' if m.get('sold') else 'instock',
            'seo': {'title': title if len(title) <= 70 else f'قیمت و خرید {m["kw"]}',
                    'desc': f'{short} قیمت و مشخصات {m["kw"]} در استوک سیستم.',
                    'focus': m['kw'], 'related': [f'قیمت {m["kw"]}', f'خرید {m["kw"]}']},
        }
        if src == 'sun':
            p['supplier'] = {'name': SUN, 'price': int(round(m['cost'] * M))}
        else:
            p['also_at'] = KARA
        if m['key'] == 'hp-250-g7-i5-8th':
            p['also_at'] = KARA
        products.append(p)
    # existing Latitude 5520: note that Kara has it too (price mode, no price change)
    products.append({'mode': 'price', 'match': {'sku': 'SS-DELL-LATITUDE-5520'}, 'also_at': KARA})
    with open(os.path.join(out_dir, 'products.json'), 'w', encoding='utf-8') as f:
        json.dump({'version': 1, 'products': products}, f, ensure_ascii=False, indent=1)
    zp = os.path.join(out_dir, 'stocksystem-products.zip')
    with zipfile.ZipFile(zp, 'w', zipfile.ZIP_DEFLATED) as z:
        z.write(os.path.join(out_dir, 'products.json'), 'products.json')
        for n in sorted(os.listdir(img_dir)):
            z.write(os.path.join(img_dir, n), 'images/' + n)
    print(len(products), 'items; drafts:', [p['sku'] for p in products if p.get('status') == 'draft'])
    return zp


if __name__ == '__main__':
    print(build(sys.argv[1] if len(sys.argv) > 1 else os.path.join(HERE, 'out', 'bundle-sun')))
