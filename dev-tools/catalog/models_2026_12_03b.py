"""
Batch 2026-12-03 (b): desktops and an iMac the owner asked for.

* HP ProDesk 400 G5 SFF — supplier channel «فروشگاه کامپیوتری حسین زاده»,
  2026-12-03: 44M. Owner prefers profit over the market cap → 44 + 15.
* HP ProDesk 600 G3 SFF — config given by the owner, no cost price yet:
  draft at a provisional price near the market (Torob 32.6–46M).
* iMac 21.5" Retina 4K 2019 — same channel, posted without a price:
  draft at a provisional price until the cost is known.
"""
from models import RAM8, RAM16, SSD256, SSD512, UP_RAM16  # noqa: F401

HDD500 = '500GB HDD'
WIN = 'win'

DESKTOP = dict(
    kind='desktop', kw='کیس استوک', noun='کیس', category='کیس و مینی‌پی‌سی',
    ram=RAM8, ram_options=[RAM8, RAM16], ssd=HDD500, ssd_options=[HDD500, SSD256, SSD512],
    ram_type='DDR4', storage_type='HDD', gpu_type='یکپارچه (Integrated)', gpu='Intel HD Graphics 630', vram=None,
    size=None, size_text=None, resolution=None, panel=None, touch=None, weight=None, weight_text=None,
    body=None, keyboard=None, fingerprint=None, webcam=None, color='مشکی', wallpaper=WIN, screen_ratio=(16, 9),
    display_text=None, design_title='کیس و ابعاد', device_types=None, form_text='SFF (کیس کوچک رومیزی)',
    extra_attrs={'form-factor': 'SFF'},
    # HDD swapped for an SSD (Torob 2026-12-03: 256GB ≈ 10–14M, 512GB ≈ 16–18M).
    storage_deltas={HDD500: 0, SSD256: 12_000_000, SSD512: 18_000_000},
)

MODELS = [
    dict(
        DESKTOP,
        key='hp-prodesk-400-g5-sff', photo='hp-prodesk-400-g5-sff', brand='HP', family='ProDesk',
        name_en='HP ProDesk 400 G5 SFF', title='کیس استوک HP ProDesk 400 G5 SFF | Core i5 نسل ۹',
        supplier=44, market=49, price=59, status='publish',
        cpu_term='Intel Core i5', cpu_gen='نسل ۹', cores='۶ هسته',
        cpu_title='Core i5 نسل ۹', cpu_facts=['پردازندهٔ Core i5 نسل نهم اینتل (Coffee Lake)', '۶ هستهٔ پردازشی', 'فرکانس توربو بالای ۴ گیگاهرتز', 'گرافیک داخلی Intel UHD 630'],
        gpu='Intel UHD Graphics 630',
        ram_slots='۲ اسلات', ram_upgrade='تا ۳۲GB', os='ویندوز ۱۱',
        ports=['USB-A 3.0', 'USB-A 2.0', 'DisplayPort', 'VGA', 'RJ45', 'Jack صدا'],
        ports_text=['درگاه‌های USB-A 3.0 و USB 2.0 در جلو و پشت', 'خروجی DisplayPort و VGA', 'پورت شبکهٔ RJ45', 'درایو نوری DVD', 'جک صدا'],
        intro='HP ProDesk 400 G5 SFF یک کیس کوچک (Small Form Factor) اداری از HP است که با پردازندهٔ ۶ هسته‌ای Core i5 نسل نهم، برای کارهای روزمرهٔ اداری، حسابداری، آموزش و استفادهٔ خانگی، سرعت و پایداری خوبی دارد. ابعاد کوچک آن زیر یا کنار مانیتور جا می‌شود و مصرف برق کمی دارد.',
        gpu_text='گرافیک داخلی Intel UHD 630 برای کار اداری، پخش ویدئوی 4K و نرم‌افزارهای سبک کافی است. برای کار گرافیکی سنگین‌تر، کیس SFF جای نصب کارت گرافیک کم‌ارتفاع (Low Profile) دارد.',
        design_text='کیس SFF حدود یک‌سوم یک کیس معمولی جا می‌گیرد، روی میز یا زیر مانیتور قرار می‌گیرد و صدای فن آن کم است. قاب مشکی ساده و رسمی HP برای محیط اداری و خانه مناسب است.',
        ram_text='رم ۸ گیگابایت DDR4 در دو اسلات تا ۳۲ گیگابایت قابل ارتقاست و نسخهٔ ۱۶ گیگابایتی را می‌توانید هنگام سفارش انتخاب کنید. هارد ۵۰۰ گیگابایتی را هم می‌توانید هنگام سفارش با SSD با ظرفیت ۲۵۶ یا ۵۱۲ گیگابایت عوض کنید که سرعت روشن‌شدن و اجرای برنامه‌ها را چند برابر می‌کند.',
        os_text='ویندوز ۱۱ روی این دستگاه نصب می‌شود.',
        suits=['ادارات، شرکت‌ها و فروشگاه‌ها برای کار روزانه و حسابداری', 'آموزش آنلاین و استفادهٔ خانگی', 'کسی که کامپیوتر کم‌جا و کم‌مصرف می‌خواهد'],
        not_for='بازی‌های سنگین و رندر سه‌بعدی',
        faq=[
            ('کیس SFF یعنی چه؟', 'SFF یا Small Form Factor کیس کوچک رومیزی است که فضای کمی می‌گیرد ولی قطعات استاندارد کامپیوتر رومیزی را دارد.'),
            ('هارد این کیس را می‌شود SSD کرد؟', 'بله؛ هنگام سفارش می‌توانید SSD با ظرفیت ۲۵۶ یا ۵۱۲ گیگابایت را به‌جای هارد انتخاب کنید.'),
        ],
    ),
    dict(
        DESKTOP,
        key='hp-prodesk-600-g3-sff', photo='hp-prodesk-600-g3-sff', brand='HP', family='ProDesk',
        name_en='HP ProDesk 600 G3 SFF', title='کیس استوک HP ProDesk 600 G3 SFF | Core i5-7500',
        supplier=None, market=32.6, price=44, status='publish',  # owner's price (2026-12-06); market 32.6-46M
        cpu_term='Intel Core i5-7500', cpu_gen='نسل ۷', cores='۴ هسته',
        cpu_title='Core i5-7500', cpu_facts=['۴ هسته و ۴ رشتهٔ پردازشی', 'فرکانس پایه ۳٫۴ و توربو تا ۳٫۸ گیگاهرتز', 'معماری Kaby Lake (نسل هفتم اینتل)', 'گرافیک داخلی Intel HD 630'],
        ram_slots='۴ اسلات', ram_upgrade='تا ۶۴GB', os='ویندوز ۱۰',
        ports=['USB-A 3.0', 'USB-A 2.0', 'DisplayPort', 'VGA', 'RJ45', 'Jack صدا'],
        ports_text=['درگاه‌های USB-A 3.0 و USB 2.0 در جلو و پشت', 'دو خروجی DisplayPort و یک VGA (امکان اتصال چند مانیتور)', 'پورت شبکهٔ RJ45', 'جک صدا'],
        intro='HP ProDesk 600 G3 SFF کیس کوچک اداری HP با پردازندهٔ Core i5-7500 است؛ کامپیوتری بادوام و کم‌مصرف که در شرکت‌ها و ادارات بسیار استفاده می‌شود. چهار اسلات رم و دو خروجی DisplayPort آن را برای کار روزانه و حتی چندمانیتوره مناسب کرده است.',
        gpu_text='گرافیک داخلی Intel HD 630 برای کار اداری و پخش ویدئو کافی است و با دو خروجی DisplayPort می‌توانید چند مانیتور وصل کنید.',
        design_text='کیس SFF فضای کمی روی میز می‌گیرد، صدای کمی دارد و برای استفادهٔ طولانی در محیط اداری ساخته شده است.',
        ram_text='رم ۸ گیگابایت DDR4 در چهار اسلات تا ۶۴ گیگابایت قابل ارتقاست و نسخهٔ ۱۶ گیگابایتی را می‌توانید هنگام سفارش انتخاب کنید. هارد ۵۰۰ گیگابایتی را هم می‌توانید با SSD با ظرفیت ۲۵۶ یا ۵۱۲ گیگابایت عوض کنید.',
        os_text='ویندوز ۱۰ روی این دستگاه نصب می‌شود.',
        suits=['ادارات و شرکت‌ها برای کار روزانه و حسابداری', 'استفادهٔ خانگی و آموزش آنلاین', 'میز کار با دو مانیتور'],
        not_for='بازی‌های سنگین و رندر سه‌بعدی',
        faq=[('رم این کیس تا چقدر ارتقا می‌یابد؟', 'چهار اسلات DDR4 دارد و تا ۶۴ گیگابایت رم پشتیبانی می‌کند.')],
    ),
    dict(
        key='apple-imac-21-5-2019', photo='apple-imac-21-5-2019', brand='Apple', family='iMac',
        kind='aio', kw='آیمک استوک', noun='آیمک', category='آل‌این‌وان',
        name_en='Apple iMac 21.5 Retina 4K 2019', title='آیمک استوک اپل ۲۱٫۵ اینچ Retina 4K مدل 2019 | Core i7',
        focus='آیمک استوک 2019 21.5 اینچ', seo_lead='آیمک استوک ۲۱٫۵ اینچ 2019 (Retina 4K)',
        supplier=95, market=135, price=120, status='publish',  # ECG list 2026-11-18: 2019 iMac 22in 95M; owner: +25M
        ram=RAM8, ram_options=None, ssd=SSD256, ssd_options=None,
        cpu_term='Intel Core i7-8700', cpu_gen='نسل ۸', cores='۶ هسته',
        cpu_title='Core i7-8700', cpu_facts=['۶ هسته و ۱۲ رشتهٔ پردازشی', 'فرکانس پایه ۳٫۲ و توربو تا ۴٫۶ گیگاهرتز', 'معماری Coffee Lake (نسل هشتم اینتل)'],
        ram_type='DDR4', ram_slots='۲ اسلات', ram_upgrade='تا ۳۲GB', storage_type='SSD NVMe',
        gpu_type='مجزا (Dedicated)', gpu='AMD Radeon Pro 555X', vram='2GB',
        size='۲۱٫۵ اینچ', size_text='۲۱٫۵ اینچ', resolution='Retina 4K (4096×2304)', panel='IPS', touch='ندارد',
        weight=None, weight_text=None, body='آلومینیوم', keyboard=None, fingerprint=None,
        webcam='دارد HD', os='macOS', color='نقره‌ای', wallpaper='mac', screen_ratio=(16, 9),
        device_types=None, extra_attrs={'stand': 'ثابت', 'aio-connect': 'تمام‌یکپارچه', 'speaker': 'دارد', 'refresh-rate': '60Hz'},
        ports=['Thunderbolt 3', 'USB-A 3.0', 'SDXC Card Slot', 'Gigabit Ethernet', 'Jack صدا'],
        ports_text=['۲ درگاه Thunderbolt 3 (USB-C)', '۴ درگاه USB-A 3.0', 'کارت‌خوان SDXC', 'پورت شبکهٔ گیگابیتی', 'جک صدا'],
        intro='آیمک ۲۱٫۵ اینچ ۲۰۱۹ با نمایشگر Retina 4K، یکی از محبوب‌ترین آیمک‌های اینتلی اپل است. این دستگاه با پردازندهٔ ۶ هسته‌ای Core i7-8700، کارت گرافیک Radeon Pro با ۲ گیگابایت حافظه و SSD، هم برای کار روزمره و هم برای ویرایش عکس، طراحی و تدوین سبک، یک کامپیوتر همه‌کارهٔ شیک و کم‌جاست.',
        display_text='نمایشگر ۲۱٫۵ اینچی Retina 4K با رزولوشن ۴۰۹۶×۲۳۰۴، پوشش رنگ گستردهٔ P3 و روشنایی ۵۰۰ نیت، تصویری بسیار شفاف و دقیق برای کارهای گرافیکی، عکاسی و تماشای فیلم دارد.',
        gpu_text='کارت گرافیک AMD Radeon Pro 555X با ۲ گیگابایت حافظهٔ اختصاصی، برای ویرایش عکس، طراحی دوبعدی و تدوین سبک کارآمد است.',
        design_title='طراحی و ساخت',
        design_text='بدنهٔ آلومینیومی یکپارچه با لبهٔ بسیار باریک، بلندگوهای داخلی و دوربین FaceTime HD؛ کل کامپیوتر در خود نمایشگر جا شده و فقط کیبورد و ماوس روی میز لازم است.',
        ram_text='رم ۸ گیگابایت DDR4 در دو اسلات تا ۳۲ گیگابایت قابل ارتقاست (ارتقا نیاز به باز کردن نمایشگر دارد و باید در تعمیرگاه انجام شود). حافظهٔ SSD با ظرفیت ۲۵۶ گیگابایت سرعت بالایی در اجرای برنامه‌ها دارد.',
        os_text='macOS روی این دستگاه نصب می‌شود؛ این مدل از نسخه‌های جدید macOS هم پشتیبانی می‌کند.',
        suits=['طراحان، عکاس‌ها و تدوین‌گران مبتدی تا نیمه‌حرفه‌ای', 'دفتر کار و خانه که کامپیوتر کم‌جا و شیک می‌خواهند', 'کسانی که می‌خواهند با هزینهٔ کمتر وارد دنیای مک شوند'],
        not_for='بازی‌های سنگین و رندر سه‌بعدی حرفه‌ای',
        faq=[
            ('آیمک ۲۰۱۹ از کدام نسخهٔ macOS پشتیبانی می‌کند؟', 'آیمک‌های ۲۰۱۹ از نسخه‌های جدید macOS پشتیبانی رسمی دارند.'),
            ('رم آیمک ۲۱٫۵ اینچ قابل ارتقاست؟', 'بله؛ دو اسلات رم دارد، اما برای ارتقا باید نمایشگر باز شود و بهتر است در تعمیرگاه انجام شود.'),
        ],
    ),
]

PRICE_UPDATES = []
