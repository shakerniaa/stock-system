"""
ECG price list 2026-12-15 (desktops, tiny, workstations, all-in-ones, parts).

    python3 build_ecg.py [out_dir]

Fixed-configuration simple products (no RAM/SSD options: the supplier sells
exactly these configurations). Prices in million toman: `cost` is ECG's,
`price` is near the Torob market, never below cost + ~8M (cost + 10-15M for
the expensive ones) — the owner prefers selling above market when the margin
would be thin. Products with no usable official photo are drafts.
Desktop case size is not in the list: all HP desktops are written as SFF
(owner's decision, 2026-12-15).
"""
import glob
import html
import json
import os
import shutil
import sys
import zipfile

HERE = os.path.dirname(os.path.abspath(__file__))
SUPPLIER = 'ECG'
M = 1_000_000
FA = str.maketrans('0123456789', '۰۱۲۳۴۵۶۷۸۹')


def fa(t):
    return str(t).translate(FA)


def esc(t):
    return html.escape(str(t), quote=True)


SHIP = ('هر دستگاه پیش از ارسال بررسی و تست می‌شود. سفارش به سراسر ایران با پست یا تیپاکس ارسال می‌شود و هزینهٔ ارسال '
        'به‌صورت پس‌کرایه هنگام تحویل پرداخت می‌شود. شرایط مرجوعی را در <a href="/terms/">قوانین و مقررات</a> ببینید.')
PHOTO_NOTE = 'عکس‌ها نمونهٔ استاندارد همین مدل از کاتالوگ سازنده است و ممکن است مشخصات دقیق همین دستگاه (مثل رم و حافظه) با عکس تفاوت جزئی داشته باشد؛ مشخصات اعلام‌شده در جدول معتبر است.'


def sff(key, model, cpu_en, cpu_fa, ram, storage, cost, price, intro_extra='', family='EliteDesk', brand_fa='اچ‌پی'):
    return dict(
        key=key, kind='desktop', cat='کیس و مینی‌پی‌سی', brand='HP', cost=cost, price=price,
        name=f'کیس استوک HP {family} {model} SFF | {cpu_fa} | رم {ram} | {storage}',
        kw=f'کیس استوک HP {family} {model}', en=f'HP {family} {model} SFF',
        specs=[('مدل', f'HP {family} {model} SFF (کیس کوچک رومیزی)'), ('پردازنده', cpu_fa), ('رم', f'{fa(ram)} گیگابایت'),
               ('حافظه', storage), ('گرافیک', 'یکپارچه (روی پردازنده)'), ('وضعیت', 'استوک، تست‌شده')],
        intro=[f'HP {family} {model} SFF یک کیس کوچک (Small Form Factor) اداری از HP است با {cpu_fa}؛ '
               'کامپیوتری بادوام و کم‌صدا که در ادارات و شرکت‌ها بسیار استفاده می‌شود.' + intro_extra,
               f'این دستگاه با {fa(ram)} گیگابایت رم و {storage} عرضه می‌شود و برای کار اداری، حسابداری، آموزش و استفادهٔ خانگی مناسب است.'],
        suits=['ادارات، شرکت‌ها و فروشگاه‌ها برای کار روزانه و حسابداری', 'آموزش آنلاین و استفادهٔ خانگی', 'کسی که کامپیوتر کم‌جا و کم‌مصرف می‌خواهد'],
        before=['برای بازی‌های سنگین و رندر سه‌بعدی طراحی نشده است', 'مانیتور، کیبورد و موس جزو بستهٔ این کیس نیست؛ در صورت نیاز از ما بپرسید']
               + (['رم این مدل DDR4 است؛ هنگام سفارش می‌توانید رم ۸ یا ۱۶ گیگابایت را انتخاب کنید و قیمت به‌صورت خودکار تغییر می‌کند'] if ram == 4 else []),
        faq=[('رم و حافظهٔ این کیس قابل ارتقاست؟', 'بله؛ کیس‌های SFF اسلات رم و جای SSD یا هارد دارند. اگر ارتقا می‌خواهید پیش از خرید با ما مشورت کنید.')],
        photo=key,
        **({'var_attrs': [('ram', {'۴ گیگابایت': 0, '۸ گیگابایت': 8 * M, '۱۶ گیگابایت': 18 * M})]} if ram == 4 else {}),
    )


def tiny(key, model, cpu_fa, cost, price, family, note, photo=None):
    return dict(
        key=key, kind='tiny', cat='کیس و مینی‌پی‌سی', brand='HP', cost=cost, price=price,
        name=f'مینی‌کیس استوک HP {family} {model} Tiny | {cpu_fa} | رم ۸ | SSD 256',
        kw=f'مینی‌کیس استوک HP {family} {model}', en=f'HP {family} {model} Tiny',
        specs=[('مدل', f'HP {family} {model} Tiny (مینی‌کیس)'), ('پردازنده', cpu_fa), ('رم', '۸ گیگابایت'), ('حافظه', 'SSD ۲۵۶ گیگابایت'),
               ('گرافیک', 'یکپارچه (روی پردازنده)'), ('وضعیت', 'استوک، تست‌شده'), ('آداپتور برق', note)],
        intro=[f'HP {family} {model} Tiny مینی‌کیسی در حد یک جعبهٔ کوچک است که پشت مانیتور نصب می‌شود یا روی میز جا می‌گیرد؛ پردازندهٔ {cpu_fa}، رم ۸ گیگابایت و SSD ۲۵۶ گیگابایتی آن برای کار اداری، حسابداری و آموزش روان است.',
               'مصرف برق کم و صدای ناچیز، آن را برای دفاتر، فروشگاه‌ها و میزهای کار شلوغ مناسب می‌کند.'],
        suits=['میز کار کم‌جا و نصب پشت مانیتور', 'اداری، حسابداری و فروشگاه', 'آموزش آنلاین'],
        before=[f'آداپتور برق: {note}', 'گرافیک یکپارچه است و برای بازی سنگین مناسب نیست', 'مانیتور، کیبورد و موس همراه آن نیست'],
        faq=[('مینی‌کیس با کیس معمولی چه فرقی دارد؟', 'اندازهٔ آن بسیار کوچک‌تر است و برق کمتری می‌گیرد، ولی قابلیت ارتقای کیس معمولی (مثل کارت گرافیک) را ندارد.')],
        photo=photo or key,
    )


def aio(key, brand, family, model, cpu_fa, ram, storage, cost, price, size=None, extras=(), photo=None, en=None, kind_note=''):
    en = en or f'{brand} {family} {model} All-in-One'
    specs = [('مدل', f'{brand} {family} {model} (آل‌این‌وان)'), ('پردازنده', cpu_fa), ('رم', f'{fa(ram)} گیگابایت'), ('حافظه', storage)]
    if size:
        specs.append(('نمایشگر', size))
    specs += list(extras) + [('وضعیت', 'استوک، تست‌شده')]
    return dict(
        key=key, kind='aio', cat='آل‌این‌وان', brand=brand, cost=cost, price=price,
        name=f'آل‌این‌وان استوک {brand} {family} {model} | {cpu_fa} | رم {fa(ram)} | {storage}',
        kw=f'آل‌این‌وان استوک {brand} {family} {model}', en=en, specs=specs,
        intro=[f'{brand} {family} {model} یک کامپیوتر آل‌این‌وان است؛ نمایشگر و کیس در یک بدنه جمع شده و فقط یک کابل برق لازم دارد. پردازندهٔ {cpu_fa}، {fa(ram)} گیگابایت رم و {storage} آن برای کار اداری، حسابداری، آموزش و استفادهٔ خانگی کافی است.' + kind_note,
               'نبود کیس جداگانه و سیم‌کشی ساده، میز را مرتب نگه می‌دارد و برای ویترین فروشگاه، پذیرش و دفاتر مناسب است.'],
        suits=['پذیرش، فروشگاه و دفاتر اداری', 'حسابداری و کار روزانه', 'آموزش آنلاین و استفادهٔ خانگی'],
        before=['برای بازی‌های سنگین و رندر سه‌بعدی طراحی نشده است', 'اجزای آل‌این‌وان به‌اندازهٔ کیس معمولی قابل ارتقا نیست؛ رم معمولاً قابل تعویض است ولی کارت گرافیک نه'],
        faq=[('آل‌این‌وان به مانیتور جدا نیاز دارد؟', 'خیر؛ نمایشگر داخل بدنه است.')],
        photo=photo or key,
    )


def imac(key, year, cpu_fa, cpu_gen, storage, cost, price, size, photo):
    return dict(
        key=key, kind='aio', cat='آل‌این‌وان', brand='Apple', cost=cost, price=price,
        name=f'آیمک استوک اپل {size} اینچ مدل {year} | Core i5 {cpu_gen} | رم ۸ | {storage}',
        kw=f'آیمک استوک اپل {size} اینچ {year}', en=f'Apple iMac {size} inch {year}',
        specs=[('مدل', f'Apple iMac {size}" مدل {year}'), ('پردازنده', f'Core i5 {cpu_gen}'), ('رم', '۸ گیگابایت'), ('حافظه', storage),
               ('نمایشگر', f'{fa(size)} اینچ'), ('وضعیت', 'استوک، تست‌شده')],
        intro=[f'آیمک {fa(size)} اینچی مدل {fa(year)} با پردازندهٔ Core i5 {cpu_gen}، رم ۸ گیگابایت و {storage}؛ بدنهٔ آلومینیومی باریک اپل و نمایشگر بزرگ آن برای طراحی ساده، کار اداری، آموزش و استفادهٔ خانگی مناسب است.',
               'سیستم‌عامل macOS با آخرین نسخهٔ پشتیبانی‌شده برای این مدل روی آن نصب است.'],
        suits=['کار اداری، آموزش و استفادهٔ خانگی', 'ویرایش عکس و کارهای طراحی سبک', 'فضایی که ظاهر مرتب و شیک می‌خواهد'],
        before=['برای بازی‌های سنگین و تدوین حرفه‌ای طراحی نشده است', 'نسخهٔ macOS قابل نصب برای مدل‌های قدیمی‌تر محدود است؛ پیش از خرید برای نرم‌افزار مورد نیازتان از ما بپرسید'],
        faq=[('آیمک ویندوز می‌خورد؟', 'بله؛ با Boot Camp روی این مدل‌ها ویندوز هم قابل نصب است. در صورت نیاز از ما بپرسید.')],
        photo=photo,
    )


def part(key, cat, brand, name, kw, price, cost, specs, intro, suits, before, faq, photo=None):
    return dict(key=key, kind='part', cat=cat, brand=brand, cost=cost, price=price, name=name, kw=kw, en=name,
                specs=specs, intro=intro, suits=suits, before=before, faq=faq, photo=photo or key)


def z4(key, cpu, vga, cost, price):
    return dict(
        key=key, kind='tower', cat='کیس و مینی‌پی‌سی', brand='HP', cost=cost, price=price,
        name=f'ورک‌استیشن استوک HP Z4 G4 | Xeon {cpu} | {vga} | رم ۸ | SSD 256',
        kw='ورک‌استیشن استوک HP Z4 G4', en=f'HP Z4 G4 Workstation Xeon {cpu}',
        specs=[('مدل', 'HP Z4 G4 Workstation (مینی‌تاور)'), ('پردازنده', f'Intel Xeon {cpu}'), ('رم', '۸ گیگابایت'), ('حافظه', 'SSD ۲۵۶ گیگابایت'),
               ('کارت گرافیک', vga), ('وضعیت', 'استوک، تست‌شده')],
        intro=[f'HP Z4 G4 ورک‌استیشن تک‌پردازنده‌ای HP برای کارهای مهندسی و گرافیکی است. این نسخه پردازندهٔ Intel Xeon {cpu}، رم ۸ گیگابایت، SSD ۲۵۶ گیگابایتی و کارت گرافیک حرفه‌ای {vga} دارد.',
               'رم و حافظه به‌سادگی قابل ارتقاست؛ بدنهٔ تاور فضای کافی برای افزودن هارد و قطعات دارد.'],
        suits=['نرم‌افزارهای CAD، معماری و مدل‌سازی سه‌بعدی', 'تدوین، رندر و کار گرافیکی', 'کسی که گرافیک حرفه‌ای و قابلیت ارتقای بالا می‌خواهد'],
        before=['رم پایه ۸ گیگابایت است؛ برای کار سنگین هنگام سفارش رم ۱۶ گیگابایت را انتخاب کنید (یک ماژول ۱۶ گیگابایتی ECC سازگار با همین دستگاه نصب می‌شود)', 'مانیتور، کیبورد و موس همراه آن نیست'],
        faq=[('رم این ورک‌استیشن تا چقدر ارتقا می‌یابد؟', 'Z4 G4 چهار اسلات رم DDR4 دارد و برای ظرفیت‌های بالا مناسب است؛ مدل دقیق را برای ارتقا با ما در میان بگذارید.')],
        photo=key,
        var_attrs=[('ram', {'۸ گیگابایت': 0, '۱۶ گیگابایت': 26 * M})],
    )


PRODUCTS = [
    # ------------------------------------------------------------ desktops (SFF)
    sff('hp-elitedesk-705-g4-sff-a10', '705 G4', 'A10', 'AMD A10', 4, 'هارد ۵۰۰ گیگابایت', 21, 30),
    sff('hp-elitedesk-705-g3-sff-a6', '705 G3', 'A6', 'AMD A6', 4, 'هارد ۵۰۰ گیگابایت', 19, 28),
    sff('hp-prodesk-600-g2-sff-i5', '600 G2', 'i5', 'Core i5 نسل ۶', 4, 'هارد ۵۰۰ گیگابایت', 25.5, 33, family='ProDesk'),
    sff('hp-prodesk-400-g4-sff-i5', '400 G4', 'i5', 'Core i5 نسل ۶', 4, 'هارد ۵۰۰ گیگابایت', 26.5, 34, family='ProDesk'),
    sff('hp-elitedesk-800-g4-sff-i5', '800 G4', 'i5', 'Core i5 نسل ۸', 8, 'هارد ۵۰۰ گیگابایت', 44, 53),
    sff('hp-elitedesk-800-g5-sff-i5', '800 G5', 'i5', 'Core i5 نسل ۹', 8, 'هارد ۵۰۰ گیگابایت', 52, 60),
    sff('hp-prodesk-400-g7-sff-i5', '400 G7', 'i5', 'Core i5 نسل ۱۰', 8, 'هارد ۵۰۰ گیگابایت', 79.5, 88, family='ProDesk'),
    sff('hp-elitedesk-800-g6-sff-i5', '800 G6', 'i5', 'Core i5 نسل ۱۰', 8, 'SSD ۲۵۶ گیگابایت', 79.5, 90),
    # ------------------------------------------------------------ tiny
    tiny('hp-elitedesk-705-g4-tiny-ryzen5', '705 G4', 'Ryzen 5 PRO', 32.5, 45, 'EliteDesk', 'آداپتور ۶۵ وات (۱۹٫۵ ولت ۳٫۳۳ آمپر) همراه دستگاه است'),
    tiny('hp-prodesk-600-g3-tiny-i5', '600 G3', 'Core i5 نسل ۷', 35.5, 49, 'ProDesk', 'آداپتور ۶۵ وات (۱۹٫۵ ولت ۳٫۳۳ آمپر) همراه دستگاه است'),
    dict(
        # ECG sells the bare unit (no RAM, no storage) at 4M; we fit RAM + SSD ourselves:
        # 4GB DDR4 SODIMM ~6M, 128GB SSD ~7M, adapter ~2.6M (Torob, 2026-12-15) -> base 28M.
        key='lenovo-thinkcentre-tiny-amd-e2', kind='tiny', cat='کیس و مینی‌پی‌سی', brand='Lenovo', cost=4, price=28,
        name='مینی‌کیس استوک Lenovo ThinkCentre Tiny | AMD E2 | رم ۴ | SSD 128',
        kw='مینی‌کیس استوک Lenovo ThinkCentre Tiny', en='Lenovo ThinkCentre Tiny AMD E2',
        specs=[('مدل', 'Lenovo ThinkCentre Tiny (مینی‌کیس)'), ('پردازنده', 'AMD E2'), ('رم', '۴ گیگابایت DDR4 (قابل انتخاب ۸ گیگابایت)'),
               ('حافظه', 'SSD ۱۲۸ گیگابایت (قابل انتخاب ۲۵۶ گیگابایت)'),
               ('گرافیک', 'یکپارچه (روی پردازنده)'), ('آداپتور برق', 'آداپتور ۶۵ وات همراه دستگاه است'), ('وضعیت', 'استوک، تست‌شده')],
        intro=['مینی‌کیس Lenovo ThinkCentre Tiny با پردازندهٔ AMD E2 بدنه‌ای بسیار کوچک و کم‌مصرف دارد و برای سیستم اداری سبک، پذیرش، کیوسک و نمایشگر تبلیغاتی مناسب است.',
               'این دستگاه با رم ۴ گیگابایت DDR4 و SSD ۱۲۸ گیگابایت آماده تحویل است و هنگام سفارش می‌توانید رم ۸ گیگابایت یا SSD ۲۵۶ گیگابایت را انتخاب کنید.'],
        suits=['سیستم اداری و حسابداری سبک', 'کیوسک، نمایشگر تبلیغاتی و پذیرش', 'کسی که یک مینی‌پی‌سی ارزان و کم‌مصرف می‌خواهد'],
        before=['پردازندهٔ AMD E2 برای کارهای سنگین و چندکاره‌ٔ زیاد مناسب نیست', 'مانیتور، کیبورد و موس همراه آن نیست'],
        faq=[('رم و SSD این دستگاه چه نوعی است؟', 'رم لپ‌تاپی (SODIMM) از نوع DDR4 و SSD کوچک M.2؛ قبل از ارسال نصب و تست می‌شود.')],
        photo='lenovo-thinkcentre-tiny-amd-e2',
        var_attrs=[('ram', {'۴ گیگابایت': 0, '۸ گیگابایت': 7 * M}), ('ذخیرهسازی', {'128GB SSD': 0, '256GB SSD': 5 * M})],
    ),
    # ------------------------------------------------------------ workstations
    z4('hp-z4-g4-w2223-rtx-a2000', 'W-2223', 'RTX A2000 ۶ گیگابایت', 110, 125),
    z4('hp-z4-g4-w2123-quadro-p2200', 'W-2123', 'Quadro P2200 ۵ گیگابایت', 114, 129),
    z4('hp-z4-g4-w2235-radeon-pro-mxrt8700', 'W-2235', 'Radeon Pro (Barco MXRT-8700) ۱۶ گیگابایت', 147, 165),
    # ------------------------------------------------------------ all in one
    aio('dell-optiplex-5250-aio-i5-6th', 'Dell', 'OptiPlex', '5250', 'Core i5 نسل ۶', 8, 'SSD ۲۵۶ گیگابایت', 47, 58, '۲۱٫۵ اینچ Full HD', extras=[('درایو DVD', 'ندارد')], photo='dell-optiplex-5250-aio'),
    aio('dell-optiplex-7440-aio-i5-6th', 'Dell', 'OptiPlex', '7440', 'Core i5 نسل ۶', 8, 'SSD ۲۵۶ گیگابایت', 50, 62, '۲۳ اینچ Full HD', photo='dell-optiplex-7440-aio'),
    aio('dell-optiplex-5250-aio-i5-7th', 'Dell', 'OptiPlex', '5250', 'Core i5 نسل ۷', 8, 'SSD ۲۵۶ گیگابایت', 52, 63, '۲۱٫۵ اینچ Full HD', photo='dell-optiplex-5250-aio'),
    aio('hp-eliteone-600-g2-aio-i5-6th', 'HP', 'ProOne', '600 G2', 'Core i5 نسل ۶', 8, 'SSD ۲۴۰ گیگابایت', 52, 64),
    aio('hp-proone-400-g3-aio-i5-7th-touch', 'HP', 'ProOne', '400 G3', 'Core i5 نسل ۷', 8, 'SSD ۲۵۶ گیگابایت', 57, 73, '۲۰ اینچ لمسی',
        extras=[('آداپتور برق', 'آداپتور ۹۰ وات (۱۹٫۵ ولت ۴٫۶۲ آمپر) همراه دستگاه است')], photo='hp-proone-400-g3-aio'),
    aio('dell-optiplex-5480-aio-i5-10th', 'Dell', 'OptiPlex', '5480', 'Core i5 نسل ۱۰', 8, 'SSD ۲۵۶ گیگابایت', 99, 115, '۲۳٫۸ اینچ Full HD', photo='dell-optiplex-5480-aio'),
    aio('dell-optiplex-7400-aio-i5-12th', 'Dell', 'OptiPlex', '7400', 'Core i5 نسل ۱۲', 8, 'SSD ۲۵۶ گیگابایت', 160, 175, '۲۳٫۸ اینچ Full HD',
        extras=[('کارت گرافیک', 'مجزا ۴ گیگابایت')], photo='dell-optiplex-7400-aio'),
    imac('apple-imac-21-5-2012-i5', 2012, '', 'نسل ۳', 'هارد ۱ ترابایت', 51.5, 62, '21.5', 'apple-imac-slim-22'),
    imac('apple-imac-21-5-2014-i5', 2014, '', 'نسل ۴', 'هارد ۵۰۰ گیگابایت', 53, 64, '21.5', 'apple-imac-slim-22'),
    imac('apple-imac-21-5-2017-i5', 2017, '', 'نسل ۷', 'هارد ۱ ترابایت', 72, 85, '21.5', 'apple-imac-slim-22'),
    imac('apple-imac-27-2013-i5', 2013, '', 'نسل ۴', 'هارد ۱ ترابایت', 72, 97, '27', 'apple-imac-27-2013'),
    # ------------------------------------------------------------ parts
    part('part-hdd-500-pc', 'قطعات و ارتقا', None, 'هارد اینترنال پی‌سی ۳٫۵ اینچ ۵۰۰ گیگابایت', 'هارد اینترنال پی‌سی ۵۰۰ گیگابایت', 4.5, 3,
         [('ظرفیت', '۵۰۰ گیگابایت'), ('اندازه', '۳٫۵ اینچ (مخصوص کیس)'), ('رابط', 'SATA'), ('وضعیت', 'استوک، تست‌شده')],
         ['هارد ۵۰۰ گیگابایتی ۳٫۵ اینچی برای کیس و کامپیوتر رومیزی؛ ارزان‌ترین راه برای جایگزینی هارد خراب یا افزودن حافظهٔ دوم.',
          'هر هارد پیش از ارسال تست می‌شود. برند هارد بسته به موجودی ممکن است متفاوت باشد.'],
         ['جایگزین هارد خراب کیس', 'ذخیرهٔ فایل و بک‌آپ'], ['در لپ‌تاپ جا نمی‌شود (لپ‌تاپ‌ها ۲٫۵ اینچی‌اند)', 'کیس شما باید درگاه SATA داشته باشد'],
         [('برای نصب ویندوز مناسب است؟', 'برای فایل و بک‌آپ مناسب است؛ برای ویندوز، SSD سرعت بسیار بیشتری دارد.')]),
    part('part-vga-2gb-ddr3', 'قطعات و ارتقا', None, 'کارت گرافیک ۲ گیگابایت DDR3 استوک', 'کارت گرافیک ۲ گیگابایت DDR3 استوک', 4.5, 3.5,
         [('حافظه', '۲ گیگابایت DDR3'), ('وضعیت', 'استوک، تست‌شده')],
         ['کارت گرافیک ۲ گیگابایتی DDR3 برای افزودن خروجی تصویر بهتر یا اتصال چند مانیتور به کیس‌های اداری؛ مناسب کار اداری و پخش ویدئو.',
          'مدل و برند کارت بسته به موجودی ممکن است متفاوت باشد؛ ظرفیت حافظهٔ اعلام‌شده ثابت است.'],
         ['افزودن خروجی تصویر به کیس اداری', 'اتصال مانیتور دوم'],
         ['برای بازی‌های جدید طراحی نشده است', 'کیس شما باید اسلات PCI Express داشته باشد؛ در کیس‌های SFF و Tiny ممکن است جا نشود، از ما بپرسید'],
         [('این کارت روی کیس من جا می‌شود؟', 'مدل کیس را برای ما بفرستید تا سازگاری و ارتفاع کارت (Low Profile یا معمولی) را بررسی کنیم.')]),
    part('part-mouse-apple', 'لوازم جانبی', 'Apple', 'موس استوک اپل', 'موس استوک اپل', 1.4, 0.7,
         [('برند', 'Apple'), ('وضعیت', 'استوک، تست‌شده')],
         ['موس اپل استوک و تست‌شده؛ مناسب جایگزینی موس آیمک یا مک.'],
         ['جایگزین موس آیمک یا مک'], ['مدل دقیق (سیمی یا بی‌سیم) را در صورت حساسیت پیش از خرید بپرسید'],
         [('این موس با ویندوز کار می‌کند؟', 'موس‌های اپل با ویندوز هم کار می‌کنند، ولی بعضی قابلیت‌ها فقط روی macOS فعال است.')]),
]

# photos on disk for some keys use a shared prefix
PHOTO_OF = {
    'hp-elitedesk-800-g4-sff-i5': 'ecg-800-g4',
    'hp-elitedesk-800-g6-sff-i5': 'ecg-800-g6',
    'hp-prodesk-400-g7-sff-i5': 'ecg-400-g7',
    'hp-z4-g4-w2223-rtx-a2000': 'ecg-z4',
    'hp-z4-g4-w2123-quadro-p2200': 'ecg-z4',
    'hp-z4-g4-w2235-radeon-pro-mxrt8700': 'ecg-z4',
    'hp-eliteone-600-g2-aio-i5-6th': 'ecg-eone600',
    'apple-imac-27-2013-i5': 'ecg-imac27',
    'part-hdd-500-pc': 'ecg-hdd500',
    'part-vga-2gb-ddr3': 'ecg-vga',
    'part-mouse-apple': 'ecg-mouse',
    'lenovo-thinkcentre-tiny-amd-e2': 'ecg-lenovo-tiny',
    'hp-elitedesk-705-g4-sff-a10': 'hp-705-g4-sff',
    'hp-elitedesk-705-g3-sff-a6': 'hp-705-g3-sff',
    'hp-prodesk-600-g2-sff-i5': 'hp-600-g2-sff',
    'hp-prodesk-400-g4-sff-i5': 'hp-400-g4-sff',
    'hp-elitedesk-800-g5-sff-i5': 'hp-800-g5-sff',
    'hp-elitedesk-705-g4-tiny-ryzen5': 'hp-705-g4-tiny',
    'hp-prodesk-600-g3-tiny-i5': 'hp-600-g3-tiny',
}
for p in PRODUCTS:
    p['photo'] = PHOTO_OF.get(p['key'], p['photo'])


# ------------------------------------------------------------ spec attributes
# Taxonomy attributes the shop's filters and «مشاورهٔ خرید» assistant read.
# Only facts that are certain; an unknown GPU model is left out.
OFFICE = ['اداری/دانشجویی', 'حسابداری', 'وب گردی']
ENGINEERING = ['ورک‌استیشن', 'مهندسی', 'نقشه کشی', 'طراحی گرافیک']
CPU = {  # key: (pa_cpu, pa_cpu-gen or None)
    'hp-elitedesk-705-g4-sff-a10': ('AMD A10', None),
    'hp-elitedesk-705-g3-sff-a6': ('AMD A6', None),
    'hp-prodesk-600-g2-sff-i5': ('Intel Core i5', 'نسل ۶'),
    'hp-prodesk-400-g4-sff-i5': ('Intel Core i5', 'نسل ۶'),
    'hp-elitedesk-800-g4-sff-i5': ('Intel Core i5', 'نسل ۸'),
    'hp-elitedesk-800-g5-sff-i5': ('Intel Core i5', 'نسل ۹'),
    'hp-prodesk-400-g7-sff-i5': ('Intel Core i5', 'نسل ۱۰'),
    'hp-elitedesk-800-g6-sff-i5': ('Intel Core i5', 'نسل ۱۰'),
    'hp-elitedesk-705-g4-tiny-ryzen5': ('AMD Ryzen 5 PRO', 'Ryzen 2000'),
    'hp-prodesk-600-g3-tiny-i5': ('Intel Core i5', 'نسل ۷'),
    'lenovo-thinkcentre-tiny-amd-e2': ('AMD E2', None),
    # Xeon W-2100 = Skylake (7th-gen era), W-2200 = Cascade Lake (10th-gen era)
    'hp-z4-g4-w2223-rtx-a2000': ('Intel Xeon W-2223', 'نسل ۱۰'),
    'hp-z4-g4-w2123-quadro-p2200': ('Intel Xeon W-2123', 'نسل ۷'),
    'hp-z4-g4-w2235-radeon-pro-mxrt8700': ('Intel Xeon W-2235', 'نسل ۱۰'),
    'dell-optiplex-5250-aio-i5-6th': ('Intel Core i5', 'نسل ۶'),
    'dell-optiplex-7440-aio-i5-6th': ('Intel Core i5', 'نسل ۶'),
    'dell-optiplex-5250-aio-i5-7th': ('Intel Core i5', 'نسل ۷'),
    'hp-eliteone-600-g2-aio-i5-6th': ('Intel Core i5', 'نسل ۶'),
    'hp-proone-400-g3-aio-i5-7th-touch': ('Intel Core i5', 'نسل ۷'),
    'dell-optiplex-5480-aio-i5-10th': ('Intel Core i5', 'نسل ۱۰'),
    'dell-optiplex-7400-aio-i5-12th': ('Intel Core i5', 'نسل ۱۲'),
    'apple-imac-21-5-2012-i5': ('Intel Core i5', 'نسل ۳'),
    'apple-imac-21-5-2014-i5': ('Intel Core i5', 'نسل ۴'),
    'apple-imac-21-5-2017-i5': ('Intel Core i5', 'نسل ۷'),
    'apple-imac-27-2013-i5': ('Intel Core i5', 'نسل ۴'),
}
GPU = {  # dedicated cards: key -> model name (None = dedicated, model not certain)
    'hp-z4-g4-w2223-rtx-a2000': 'NVIDIA RTX A2000 6GB',
    'hp-z4-g4-w2123-quadro-p2200': 'NVIDIA Quadro P2200 5GB',
    'hp-z4-g4-w2235-radeon-pro-mxrt8700': 'AMD Radeon Pro (Barco MXRT-8700) 16GB',
    'dell-optiplex-7400-aio-i5-12th': None,
    'apple-imac-21-5-2012-i5': None,   # every 21.5" 2012 iMac: GeForce GT 640M/650M
    'apple-imac-27-2013-i5': None,     # every 27" 2013 iMac: GeForce GT 755M/775M/780M
}
GPU_UNKNOWN = {'apple-imac-21-5-2017-i5'}  # sold with Iris Plus or Radeon Pro: don't guess
GPU_INTEGRATED = {'apple-imac-21-5-2014-i5': 'Intel HD Graphics 5000'}
SIZE_OF = {'hp-eliteone-600-g2-aio-i5-6th': '۲۱٫۵ اینچ'}  # ProOne 600 G2 is 21.5" only
STORAGE = {'هارد ۵۰۰ گیگابایت': '500GB HDD', 'هارد ۱ ترابایت': '1TB HDD',
           'SSD ۲۵۶ گیگابایت': '256GB SSD', 'SSD ۲۴۰ گیگابایت': '240GB SSD'}
SIZE = {'21.5': '۲۱٫۵ اینچ', '27': '۲۷ اینچ'}


def spec_attrs(m):
    """[(slug, [values])] for a model; [] for parts."""
    if m['kind'] == 'part':
        return []
    spec = dict(m['specs'])
    cpu, gen = CPU[m['key']]
    out = [('cpu', [cpu])]
    if gen:
        out.append(('cpu-gen', [gen]))
    if not any(sl == 'ram' for sl, _ in m.get('var_attrs', [])):
        out.append(('ram', [spec['رم'].split(' (')[0].replace(' DDR4', '')]))
    if not any(sl == 'ذخیرهسازی' for sl, _ in m.get('var_attrs', [])) and spec.get('حافظه') in STORAGE:
        out.append(('ذخیرهسازی', [STORAGE[spec['حافظه']]]))
    if m['key'] in GPU:
        out.append(('gpu-type', ['مجزا (Dedicated)']))
        if GPU[m['key']]:
            out.append(('gpu', [GPU[m['key']]]))
    elif m['key'] not in GPU_UNKNOWN:
        out.append(('gpu-type', ['یکپارچه (Integrated)']))
        if m['key'] in GPU_INTEGRATED:
            out.append(('gpu', [GPU_INTEGRATED[m['key']]]))
    screen = spec.get('نمایشگر', '')
    size = next((v for k, v in SIZE.items() if screen.startswith(fa(k).replace('.', '٫')) or screen.startswith(k + ' ') or screen == fa(k) + ' اینچ'), None)
    if not size and screen:
        size = screen.split(' اینچ')[0] + ' اینچ'
    size = SIZE_OF.get(m['key'], size)
    if size:
        out.append(('size', [size]))
    if spec.get('نمایشگر', '').find('لمسی') >= 0:
        out.append(('touchscreen', ['دارد']))
    out.append(('form-factor', [{'desktop': 'SFF', 'tiny': 'Micro/Mini PC', 'tower': 'Mini Tower'}[m['kind']]]) if m['kind'] in ('desktop', 'tiny', 'tower') else None)
    out = [x for x in out if x]
    if m['kind'] == 'tower':
        out.append(('device-type', ENGINEERING))
    elif m['key'] == 'dell-optiplex-7400-aio-i5-12th':
        out.append(('device-type', OFFICE + ['طراحی گرافیک']))
    else:
        out.append(('device-type', OFFICE))
    return out


def photos_for(prefix):
    d = os.path.join(HERE, 'out', 'photos')
    fs = sorted(f for f in os.listdir(d) if f.startswith(prefix + '-') and f[len(prefix) + 1:-5].isdigit())
    return fs[:4]


def page(m):
    out = [f'<h2>{esc(m["kw"])}</h2>']
    out += [f'<p>{esc(x)}</p>' for x in m['intro']]
    out.append('<h3>مشخصات</h3>')
    out.append('<table><tbody>' + ''.join(f'<tr><th>{esc(k)}</th><td>{esc(v)}</td></tr>' for k, v in m['specs']) + '</tbody></table>')
    out.append('<h3>برای چه کسانی مناسب است؟</h3><ul>' + ''.join(f'<li>{esc(x)}</li>' for x in m['suits']) + '</ul>')
    out.append('<h3>پیش از خرید بررسی کنید</h3><ul>' + ''.join(f'<li>{esc(x)}</li>' for x in m['before']) + '</ul>')
    out.append(f'<h3>تست و ارسال</h3><p>{esc(PHOTO_NOTE)} {SHIP}</p>')
    out.append(f'<h3>پرسش‌های متداول</h3>')
    for q, a in m['faq']:
        out.append(f'<h4>{esc(q)}</h4><p>{esc(a)}</p>')
    return '\n'.join(out)


def build(out_dir):
    img_dir = os.path.join(out_dir, 'images')
    if os.path.isdir(img_dir):
        shutil.rmtree(img_dir)
    os.makedirs(img_dir)
    photos = os.path.join(HERE, 'out', 'photos')
    products = []
    drafts = []
    for m in PRODUCTS:
        files = photos_for(m['photo'])
        images = []
        for i, f in enumerate(files):
            dst = f'{m["key"]}-{i + 1}.webp'
            shutil.copy(os.path.join(photos, f), os.path.join(img_dir, dst))
            images.append({'file': f'images/{dst}', 'alt': m['name'] + ('' if i == 0 else f' — نمای {fa(i + 1)}')})
        status = 'publish' if images else 'draft'
        if not images:
            drafts.append(m['key'])
        title = f'قیمت و خرید {m["kw"]} | استوک سیستم'
        short = f'{m["name"]}؛ استوک و تست‌شده، ارسال به سراسر ایران.'
        products.append({
            'mode': 'upsert', 'sku': 'SS-' + m['key'].upper(), 'name': m['name'], 'status': status,
            'category': m['cat'], **({'brand': m['brand']} if m.get('brand') else {}),
            'tags': [t for t in (m.get('brand'), m['kind']) if t],
            'short_description': f'<p>{esc(short)}</p>', 'description': page(m),
            'attributes': [{'slug': sl, 'values': list(vals), 'variation': True} for sl, vals in m.get('var_attrs', [])]
                          + [{'slug': sl, 'values': vals} for sl, vals in spec_attrs(m)],
            'base_price': int(round(m['price'] * M)),
            **({'price_deltas': {sl: vals for sl, vals in m['var_attrs']},
                'default_attributes': {sl: next(iter(vals)) for sl, vals in m['var_attrs']}} if m.get('var_attrs') else {}),
            'images': images,
            'supplier': {'name': SUPPLIER, 'price': int(round(m['cost'] * M))},
            'seo': {'title': title if len(title) <= 70 else f'قیمت و خرید {m["kw"]}',
                    'desc': f'{short} قیمت و مشخصات {m["kw"]} در استوک سیستم.',
                    'focus': m['kw'], 'related': [f'قیمت {m["kw"]}', f'خرید {m["kw"]}']},
        })
    with open(os.path.join(out_dir, 'products.json'), 'w', encoding='utf-8') as f:
        json.dump({'version': 1, 'products': products}, f, ensure_ascii=False, indent=1)
    zp = os.path.join(out_dir, 'stocksystem-products.zip')
    with zipfile.ZipFile(zp, 'w', zipfile.ZIP_DEFLATED) as z:
        z.write(os.path.join(out_dir, 'products.json'), 'products.json')
        for n in sorted(os.listdir(img_dir)):
            z.write(os.path.join(img_dir, n), 'images/' + n)
    print('drafts (no photo):', drafts)
    return zp


if __name__ == '__main__':
    print(build(sys.argv[1] if len(sys.argv) > 1 else os.path.join(HERE, 'out', 'bundle-ecg')))
