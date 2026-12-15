"""
Monitors from the «اینتل بندر گناوه» Telegram list (2026-12-14).

    python3 build_monitors.py out/bundle-monitors

Same bundle format as build_bundle.py (products.json + images). Monitors
have no CPU/RAM, so they get their own small builder. Photos are the
manufacturers' own (Icecat / Acer's syndicated product shots), squared by
square-photo.php into out/photos/<key>-monitor-N.webp.

Prices in million toman. `cost` is what the supplier asked; `price` is the
shop price (checked against Torob 2026-12-15: used units of the same model).
"""
import html, json, os, shutil, sys, zipfile

HERE = os.path.dirname(os.path.abspath(__file__))
FA = str.maketrans('0123456789', '۰۱۲۳۴۵۶۷۸۹')
SUPPLIER_NAME = 'فروشگاه اینتل بندر گناوه'
M = 1_000_000


def fa(t): return str(t).translate(FA)
def esc(t): return html.escape(str(t), quote=True)


CONDITION = ('گرید B: روی بدنه یا قاب ممکن است خط‌وخش جزئی وجود داشته باشد، اما دستگاه کاملاً سالم است و '
             'ایراد عملکردی ندارد.')

MONITORS = [
    dict(
        key='hp-elitedisplay-e190i', brand='HP', family='EliteDisplay', cost=6, price=10,
        name_en='HP EliteDisplay E190i', title='مانیتور استوک HP E190i | ۱۹ اینچ IPS',
        size='۱۹ اینچ', size_text='۱۸٫۹ اینچ (معروف به ۱۹ اینچ)', resolution='1280×1024 (SXGA)', panel='IPS',
        response='۸ میلی‌ثانیه', ratio='۵:۴', speaker='ندارد', stand='قابل تنظیم ارتفاع', color='مشکی/نقره‌ای',
        ports=['VGA', 'DVI-D', 'DisplayPort', 'هاب USB 2.0'],
        facts=['پنل IPS با زاویهٔ دید ۱۷۸ درجه', 'نسبت تصویر ۵:۴ (مربعی‌تر از مانیتورهای عریض)', 'هاب USB با ۳ درگاه', 'ورودی VGA، DVI و DisplayPort'],
        intro='HP EliteDisplay E190i مانیتور ۱۹ اینچی سازمانی اچ‌پی با پنل IPS و نسبت تصویر ۵:۴ است؛ انتخابی اقتصادی برای کار اداری، حسابداری و دوربین مداربسته که به صفحهٔ مربعی‌تر نیاز دارند.',
        suits=['کار اداری، حسابداری و صفحه‌گسترده', 'سیستم‌های نظارتی و مداربسته', 'مانیتور دوم کنار سیستم اصلی'],
        not_for='بازی و تدوین ویدئوی Full HD', cons=['رزولوشن 1280×1024 است و Full HD نیست', 'اندازهٔ کوچک برای کارهای چندپنجره‌ای'],
        faq=[('رزولوشن این مانیتور چند است؟', 'رزولوشن 1280×1024 با نسبت ۵:۴ است و Full HD نیست.')],
    ),
    dict(
        key='hp-elitedisplay-e201', brand='HP', family='EliteDisplay', cost=8.5, price=12.5,
        name_en='HP EliteDisplay E201', title='مانیتور استوک HP E201 | ۲۰ اینچ',
        size='۲۰ اینچ', size_text='۲۰ اینچ', resolution='1600×900 (HD+)', panel=None,
        response='۵ میلی‌ثانیه', ratio='۱۶:۹', speaker='ندارد', stand='قابل تنظیم ارتفاع و چرخش', color='مشکی',
        ports=['VGA', 'DVI-D', 'DisplayPort', 'هاب USB 2.0'],
        facts=['رزولوشن 1600×900 با نسبت ۱۶:۹', 'پایهٔ قابل تنظیم ارتفاع، زاویه و چرخش (Pivot)', 'هاب USB با ۳ درگاه', 'ورودی VGA، DVI و DisplayPort'],
        intro='HP EliteDisplay E201 مانیتور ۲۰ اینچی عریض اچ‌پی با پایهٔ قابل‌تنظیم است؛ برای کار اداری، وب‌گردی و تماشای ویدئو گزینه‌ای مقرون‌به‌صرفه است.',
        suits=['کار اداری و کارمندی', 'وب‌گردی و تماشای فیلم', 'مانیتور دوم یا سیستم فروشگاهی'],
        not_for='بازی و کارهای رنگ‌حساس گرافیکی', cons=['رزولوشن 1600×900 است و Full HD نیست', 'بلندگوی داخلی ندارد'],
        faq=[('بلندگو دارد؟', 'خیر؛ برای صدا باید بلندگوی جدا وصل کنید.')],
    ),
    dict(
        key='dell-p2214h', brand='Dell', family='Professional', cost=11, price=14.5,
        name_en='Dell Professional P2214H', title='مانیتور استوک Dell P2214H | ۲۲ اینچ Full HD IPS',
        size='۲۲ اینچ', size_text='۲۱٫۵ اینچ (معروف به ۲۲ اینچ)', resolution='1920×1080 (Full HD)', panel='IPS',
        response='۸ میلی‌ثانیه', ratio='۱۶:۹', speaker='ندارد', stand='قابل تنظیم ارتفاع، چرخش و Pivot', color='مشکی',
        ports=['VGA', 'DVI-D', 'DisplayPort', 'هاب USB 2.0'],
        facts=['پنل IPS با رنگ دقیق و زاویهٔ دید ۱۷۸ درجه', 'رزولوشن Full HD', 'پایهٔ ارتفاع‌دار با امکان چرخش به حالت عمودی (Pivot)', 'هاب USB با ۳ درگاه'],
        intro='Dell Professional P2214H مانیتور ۲۲ اینچی (۲۱٫۵ اینچ) Full HD با پنل IPS و پایهٔ کاملاً قابل‌تنظیم است؛ از محبوب‌ترین مانیتورهای اداری دل با تصویر شفاف و زاویهٔ دید باز.',
        suits=['کار اداری، حسابداری و برنامه‌نویسی', 'طراحی و ویرایش عکس سبک', 'تماشای فیلم و استفاده در خانه'],
        not_for='بازی‌های رقابتی با نرخ تازه‌سازی بالا', cons=['نرخ تازه‌سازی ۶۰ هرتز', 'بلندگوی داخلی ندارد'],
        faq=[('پنل این مانیتور IPS است؟', 'بله؛ Dell P2214H پنل IPS با زاویهٔ دید ۱۷۸ درجه دارد.')],
    ),
    dict(
        key='dell-p2219h', brand='Dell', family='Professional', cost=13.5, price=18,
        name_en='Dell P2219H', title='مانیتور استوک Dell P2219H | ۲۲ اینچ Full HD IPS فریم‌لس',
        size='۲۲ اینچ', size_text='۲۱٫۵ اینچ (معروف به ۲۲ اینچ)', resolution='1920×1080 (Full HD)', panel='IPS',
        response='۵ میلی‌ثانیه (حالت Fast)', ratio='۱۶:۹', speaker='ندارد', stand='قابل تنظیم ارتفاع، چرخش و Pivot', color='مشکی',
        ports=['VGA', 'HDMI', 'DisplayPort', 'هاب USB 3.0'],
        facts=['قاب بسیار باریک سه‌طرفه (فریم‌لس)', 'پنل IPS با زاویهٔ دید ۱۷۸ درجه', 'ورودی HDMI و DisplayPort و VGA', 'هاب USB 3.0 با ۴ درگاه'],
        intro='Dell P2219H مانیتور ۲۲ اینچی (۲۱٫۵ اینچ) مدرن دل با قاب بسیار باریک، پنل IPS Full HD و ورودی HDMI است؛ ظاهری امروزی دارد و کنار هم چیدن چند مانیتور با آن زیبا و مرتب است.',
        suits=['کار اداری و چندمانیتوره', 'طراحی و ویرایش عکس سبک', 'تماشای فیلم و استفادهٔ روزمره'],
        not_for='بازی‌های رقابتی با نرخ تازه‌سازی بالا', cons=['نرخ تازه‌سازی ۶۰ هرتز', 'بلندگوی داخلی ندارد'],
        faq=[('ورودی HDMI دارد؟', 'بله؛ علاوه بر HDMI، ورودی DisplayPort و VGA هم دارد.')],
    ),
    dict(
        key='acer-b246hl', brand='Acer', family='B6', cost=12.8, price=16,
        name_en='Acer B246HL', title='مانیتور استوک Acer B246HL | ۲۴ اینچ Full HD اسپیکردار',
        size='۲۴ اینچ', size_text='۲۴ اینچ', resolution='1920×1080 (Full HD)', panel='TN',
        response='۵ میلی‌ثانیه', ratio='۱۶:۹', speaker='دارد', stand='قابل تنظیم ارتفاع', color='مشکی',
        ports=['VGA', 'DVI', 'جک صدا'],
        facts=['صفحهٔ بزرگ ۲۴ اینچی Full HD', 'بلندگوی داخلی', 'پایهٔ قابل تنظیم ارتفاع', 'ورودی VGA و DVI'],
        intro='Acer B246HL مانیتور ۲۴ اینچی Full HD با بلندگوی داخلی و پایهٔ قابل‌تنظیم است؛ فضای کاری بزرگ برای کار اداری، چندپنجره‌ای و تماشای فیلم با قیمتی اقتصادی.',
        suits=['کار اداری و چندپنجره‌ای', 'تماشای فیلم و استفادهٔ خانگی', 'فروشگاه و سیستم‌های نمایشی'],
        not_for='طراحی گرافیک و ویرایش رنگ‌حساس', cons=['پنل TN؛ زاویهٔ دید و دقت رنگ کمتر از IPS است', 'ورودی HDMI ندارد (VGA و DVI)'],
        faq=[('پنل این مانیتور IPS است؟', 'خیر؛ Acer B246HL پنل TN دارد؛ برای کار اداری و تماشای فیلم مناسب است ولی برای کارهای رنگ‌حساس IPS بهتر است.'),
             ('HDMI دارد؟', 'خیر؛ ورودی‌های آن VGA و DVI است.')],
    ),
    dict(
        key='samsung-s22e450d', brand='Samsung', family='S22E450D', cost=10, price=13.5,
        name_en='Samsung S22E450D', title='مانیتور استوک Samsung S22E450D | ۲۲ اینچ Full HD',
        size='۲۲ اینچ', size_text='۲۱٫۵ اینچ (معروف به ۲۲ اینچ)', resolution='1920×1080 (Full HD)', panel='TN',
        response='۵ میلی‌ثانیه', ratio='۱۶:۹', speaker='ندارد', stand='قابل تنظیم ارتفاع و زاویه', color='مشکی',
        ports=['VGA', 'DVI', 'DisplayPort'],
        facts=['رزولوشن Full HD روی صفحهٔ ۲۲ اینچی', 'پایهٔ قابل تنظیم ارتفاع و زاویه', 'ورودی VGA، DVI و DisplayPort', 'زمان پاسخ ۵ میلی‌ثانیه'],
        intro='Samsung S22E450D مانیتور ۲۲ اینچی (۲۱٫۵ اینچ) Full HD سری ۴۰۰ سامسونگ با پایهٔ قابل‌تنظیم و ورودی DisplayPort است؛ انتخابی اقتصادی و بادوام برای کار اداری و استفادهٔ روزمره.',
        suits=['کار اداری، حسابداری و فروشگاه', 'وب‌گردی و تماشای فیلم', 'مانیتور دوم کنار لپ‌تاپ یا سیستم اصلی'],
        not_for='طراحی گرافیک و ویرایش رنگ‌حساس', cons=['پنل TN؛ زاویهٔ دید و دقت رنگ کمتر از IPS است', 'بلندگوی داخلی و ورودی HDMI ندارد'],
        faq=[('پنل این مانیتور IPS است؟', 'خیر؛ Samsung S22E450D پنل TN دارد؛ برای کار اداری و تماشای فیلم مناسب است ولی برای کارهای رنگ‌حساس IPS بهتر است.'),
             ('HDMI دارد؟', 'خیر؛ ورودی‌های آن VGA، DVI و DisplayPort است.')],
    ),
]


def attrs(m):
    out = []
    def add(slug, vals):
        vals = [v for v in (vals if isinstance(vals, list) else [vals]) if v]
        if vals: out.append({'slug': slug, 'values': vals, 'variation': False})
    add('size', m['size']); add('resolution', m['resolution']); add('panel-type', m['panel'])
    add('response-time', m['response']); add('aspect-ratio', m['ratio']); add('speaker', m['speaker'])
    add('stand', m['stand']); add('ports', m['ports']); add('color', m['color'])
    return out


def description(m):
    name, kw = m['name_en'], f'مانیتور استوک {m["name_en"]}'
    o = [f'<h2>بررسی {esc(kw)}</h2>', f'<p>{esc(m["intro"])}</p>',
         f'<p>این مانیتور کارکرده (استوک) است و وضعیت ظاهری آن <strong>{esc(CONDITION)}</strong> '
         'عکس‌های محصول تصویر رسمی سازنده برای همین مدل است؛ دستگاه ارسالی ممکن است خط‌وخش جزئی داشته باشد.</p>',
         '<h3>نقاط قوت و محدودیت‌ها</h3>',
         '<p><strong>نقاط قوت:</strong></p><ul>' + ''.join(f'<li>{esc(x)}</li>' for x in m['facts']) + '</ul>',
         '<p><strong>محدودیت‌ها:</strong></p><ul>' + ''.join(f'<li>{esc(x)}</li>' for x in m['cons']) + '</ul>',
         f'<h3>{esc(name)} برای چه کسانی مناسب است؟</h3>',
         '<ul>' + ''.join(f'<li>{esc(x)}</li>' for x in m['suits']) + '</ul>',
         f'<p>این مدل برای {esc(m["not_for"])} انتخاب مناسبی نیست.</p>',
         f'<h3>مشخصات فنی {esc(name)}</h3>']
    rows = [('اندازه', m['size_text']), ('رزولوشن', m['resolution'])]
    if m['panel']: rows.append(('نوع پنل', m['panel']))
    rows += [('زمان پاسخ', m['response']), ('نسبت تصویر', m['ratio']), ('بلندگوی داخلی', m['speaker']),
             ('پایه', m['stand']), ('ورودی‌ها و درگاه‌ها', '، '.join(m['ports'])), ('رنگ', m['color']),
             ('وضعیت ظاهری', 'گرید B (خط‌وخش جزئی، کاملاً سالم)')]
    o.append('<table><tbody>' + ''.join(f'<tr><th>{esc(k)}</th><td>{esc(v)}</td></tr>' for k, v in rows) + '</tbody></table>')
    o += ['<h3>پیش از ارسال چه چیزهایی بررسی می‌شود؟</h3>',
          '<ul>' + ''.join(f'<li>{esc(x)}</li>' for x in ['پیکسل سوخته، لکه و یکنواختی نور صفحه', 'تمام ورودی‌های تصویر و کابل‌های همراه',
                                                         'دکمه‌ها و منوی تنظیمات', 'پایه و مفصل‌ها']) + '</ul>',
          f'<h3>خرید آنلاین {esc(kw)}</h3>',
          f'<p>{esc(kw)} را می‌توانید از فروشگاه اینترنتی استوک سیستم سفارش دهید؛ دستگاه پس از تست و بسته‌بندی به سراسر ایران ارسال می‌شود و '
          'هزینهٔ ارسال به‌صورت پس‌کرایه هنگام تحویل پرداخت می‌شود. معنای دقیق گریدهای ظاهری را در صفحهٔ '
          '<a href="/stock-condition/">وضعیت کالای استوک</a> و پاسخ پرسش‌های رایج را در <a href="/faq/">سوالات متداول</a> ببینید.</p>',
          f'<h3>پرسش‌های متداول دربارهٔ {esc(name)}</h3>']
    faq = list(m['faq']) + [('مانیتور استوک گرید B یعنی چه؟',
                             'یعنی دستگاه کارکرده است و ممکن است خط‌وخش جزئی ظاهری داشته باشد، اما کاملاً سالم است و تصویر و ورودی‌های آن ایراد ندارد.')]
    for q, a in faq: o.append(f'<h4>{esc(q)}</h4><p>{esc(a)}</p>')
    return '\n'.join(o)


def build(out_dir):
    shutil.rmtree(os.path.join(out_dir, 'images'), ignore_errors=True)
    os.makedirs(os.path.join(out_dir, 'images'))
    ph = os.path.join(HERE, 'out', 'photos')
    products = []
    for m in MONITORS:
        pre = m['key'] + '-monitor'
        files = sorted(f for f in os.listdir(ph) if f.startswith(pre + '-') and f[len(pre) + 1:-5].isdigit())
        images = []
        for i, f in enumerate(files):
            shutil.copy(os.path.join(ph, f), os.path.join(out_dir, 'images', f))
            images.append({'file': 'images/' + f, 'alt': f'مانیتور استوک {m["name_en"]}' + ('' if i == 0 else f' — نمای {fa(i + 1)}')})
        kw = f'مانیتور استوک {m["name_en"]}'
        bits = [m['size_text'], m['resolution']] + ([m['panel']] if m['panel'] else [])
        title = f'قیمت و خرید {kw}'
        if len(title) < 48: title += ' | استوک سیستم'
        products.append({
            'mode': 'upsert', 'sku': 'SS-' + m['key'].upper(), 'name': m['title'],
            'status': 'publish' if images else 'draft', 'category': 'مانیتور', 'brand': m['brand'],
            'tags': [m['brand'], m['family'], 'مانیتور'], 'grade': 'b',
            'short_description': f'<p>{esc(m["intro"].split("؛")[0].rstrip("."))}.</p><p>{esc(" · ".join(bits))} — گرید B (خط‌وخش جزئی، کاملاً سالم)، تست‌شده پیش از ارسال، ارسال به سراسر ایران.</p>',
            'description': description(m), 'attributes': attrs(m), 'base_price': int(m['price'] * M),
            'price_deltas': {}, 'default_attributes': {}, 'images': images,
            'seo': {'title': title, 'desc': f'قیمت و خرید {kw} با {m["size_text"]}، {m["resolution"]}؛ گرید B، خط‌وخش جزئی و کاملاً سالم، تست‌شده و ارسال به سراسر ایران.',
                    'focus': kw, 'related': [f'قیمت {m["name_en"]}', f'خرید {m["name_en"]}', f'{m["name_en"]} کارکرده'],
                    'synonyms': f'{kw}، {m["name_en"]} استوک'},
            'supplier': {'name': SUPPLIER_NAME, 'price': int(m['cost'] * M)},
        })
    with open(os.path.join(out_dir, 'products.json'), 'w', encoding='utf-8') as f:
        json.dump({'version': 1, 'products': products}, f, ensure_ascii=False, indent=1)
    zp = os.path.join(out_dir, 'stocksystem-products.zip')
    with zipfile.ZipFile(zp, 'w', zipfile.ZIP_DEFLATED) as z:
        z.write(os.path.join(out_dir, 'products.json'), 'products.json')
        for n in sorted(os.listdir(os.path.join(out_dir, 'images'))): z.write(os.path.join(out_dir, 'images', n), 'images/' + n)
    return zp


if __name__ == '__main__':
    print(build(sys.argv[1] if len(sys.argv) > 1 else os.path.join(HERE, 'out', 'bundle-monitors')))
