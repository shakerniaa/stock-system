"""
Batch 2026-12-06: cooperation price list «LAPTAP SETAREGAN»
(Downloads/4.pdf — see list_2026_12_06.py for the transcribed rows).

Only models the site did not already have. Pricing (owner's rule):
supplier + 15M minimum, up to +20M when the Torob market allows, never
below +15M even when Torob is lower. `supplier` and `market` (million
toman) are kept so the choice can be re-checked. Rows the supplier left
without a price are not here; neither is the ambiguous «Lenovo 15 G2».

Only specs that are certain for the model are written as attributes;
anything the list doesn't pin down (exact CPU SKU, panel, resolution) is
described in general terms.
"""

from models import RAM8, RAM16, SSD256, SSD512, SSD1T, UP_512_TO_1T  # noqa: F401

WIN = 'win'

# ------------------------------------------------------------- shared bits

BASE = dict(
    ram=RAM8, ram_options=[RAM8, RAM16], ssd=SSD256, ssd_options=[SSD256, SSD512, SSD1T],
    ram_type='DDR4', ram_slots='۲ اسلات', ram_upgrade='قابل ارتقا', storage_type='SSD NVMe',
    gpu_type='یکپارچه (Integrated)', vram=None, touch='ندارد', panel=None, body=None,
    keyboard=None, fingerprint=None, webcam='دارد HD', os='ویندوز ۱۱', color=None,
    wallpaper=WIN, screen_ratio=(16, 9), weight=None, weight_text=None,
    device_types=['اداری/دانشجویی', 'حسابداری'],
)

# Workstations: 16GB / 512GB is the configuration the supplier lists; RAM
# is not offered as an option (slots/soldered differ per model), storage is.
WS = dict(
    BASE, ram=RAM16, ram_options=None, ssd=SSD512, ssd_options=[SSD512, SSD1T],
    storage_deltas={SSD512: 0, SSD1T: UP_512_TO_1T},
    device_types=['ورک‌استیشن', 'طراحی و مهندسی'],
    suits=['مهندسان و طراح‌ها برای نرم‌افزارهای CAD، معماری و مدل‌سازی سه‌بعدی',
           'تدوین، رندر و کار با نرم‌افزارهای گرافیکی',
           'کسانی که کارت گرافیک حرفه‌ای با گواهی نرم‌افزارهای مهندسی می‌خواهند'],
    not_for='کسی که فقط کار اداری سبک می‌کند (برای او مدل‌های Latitude و ProBook اقتصادی‌ترند)',
)

TEXT_WIN11 = 'ویندوز ۱۱ روی این دستگاه نصب می‌شود.'
TEXT_WIN10 = ('ویندوز ۱۰ روی این دستگاه نصب می‌شود. پردازندهٔ این نسل از نظر رسمی در فهرست سازگاری '
              'ویندوز ۱۱ نیست؛ برای کار روزانه ویندوز ۱۰ کاملاً کافی است.')

RAM_TEXT_UP = ('رم ۸ گیگابایت DDR4 در دو اسلات قابل ارتقاست و نسخهٔ ۱۶ گیگابایتی را می‌توانید هنگام سفارش انتخاب کنید. '
               'حافظهٔ SSD با ظرفیت ۲۵۶ گیگابایت هم به ۵۱۲ گیگابایت یا ۱ ترابایت قابل تغییر است.')
RAM_TEXT_FIXED = ('رم این مدل روی برد لحیم شده و بعداً قابل ارتقا نیست؛ به همین دلیل پیکربندی با همان مقدار رم عرضه می‌شود. '
                  'حافظهٔ SSD را می‌توانید هنگام سفارش به ظرفیت بالاتر تغییر دهید.')

GPU_IRIS = 'گرافیک یکپارچهٔ Intel Iris Xe برای ویرایش عکس، تدوین سبک، طراحی دوبعدی و جلسات آنلاین کافی است.'
GPU_UHD = 'گرافیک یکپارچهٔ Intel UHD برای کار اداری، پخش ویدئو و جلسات آنلاین کافی است؛ برای بازی و رندر سنگین طراحی نشده است.'

NOT_GAMING = 'بازی‌های سنگین و نرم‌افزارهای سه‌بعدی حرفه‌ای'

OFFICE_SUITS = ['کار اداری، حسابداری و جلسات آنلاین', 'دانشجو برای کلاس، پروژه و برنامه‌نویسی', 'کسی که لپ‌تاپ کارکردهٔ بادوام با قیمت مناسب می‌خواهد']

DISPLAY_15 = ('نمایشگر ۱۵٫۶ اینچی فضای کار بزرگ‌تری برای اکسل، حسابداری و کار با چند پنجرهٔ هم‌زمان می‌دهد و کیبورد کامل با '
              'بخش اعداد (نامبرپد) ورود سریع داده را راحت می‌کند.')
DISPLAY_14 = 'نمایشگر ۱۴ اینچی اندازهٔ استاندارد کار حرفه‌ای است؛ برای اکسل و کار با دو پنجره کنار هم جای کافی دارد و دستگاه را قابل حمل نگه می‌دارد.'


def lat(**kw):
    """Dell Latitude 5000/7000 style business laptop."""
    return dict(BASE, brand='Dell', family='Latitude', color='خاکستری', **kw)


MODELS = [
    # ====================================================================== Dell
    dict(
        BASE, key='dell-vostro-3500', photo='dell-vostro-3500', brand='Dell', family='Vostro',
        name_en='Dell Vostro 3500', title='لپ تاپ استوک Dell Vostro 3500',
        supplier=80, market=None, price=95, status='publish',
        cpu_term='Intel Core i5 نسل ۱۱', cpu_gen='نسل ۱۱', cores='۴ هسته',
        cpu_title='Core i5 نسل ۱۱',
        cpu_facts=['پردازندهٔ Core i5 نسل یازدهم اینتل (Tiger Lake)', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel Iris Xe'],
        gpu='Intel Iris Xe', ram_upgrade='تا ۳۲GB', size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution=None,
        keyboard='دارای نامبرپد', color='مشکی',
        ports=['USB-A 3.0', 'HDMI', 'SD Card Slot', 'Jack صدا'],
        ports_text=['درگاه‌های USB-A', 'خروجی HDMI', 'کارت‌خوان SD', 'جک صدا'],
        intro='Dell Vostro 3500 لپ‌تاپ ۱۵٫۶ اینچی دل برای کسب‌وکارهای کوچک و کار روزمره است؛ با پردازندهٔ Core i5 نسل یازدهم، گرافیک Iris Xe و نامبرپد کامل، برای حسابداری، آموزش و کارهای اداری انتخابی ساده و اقتصادی است.',
        display_text=DISPLAY_15, gpu_text=GPU_IRIS,
        design_text='بدنهٔ مشکی ساده و رسمی سری Vostro که برای استفادهٔ روزانه در دفتر، مغازه و خانه ساخته شده است.',
        ram_text=RAM_TEXT_UP.replace('در دو اسلات قابل ارتقاست', 'در دو اسلات تا ۳۲ گیگابایت قابل ارتقاست'),
        os_text=TEXT_WIN11, suits=OFFICE_SUITS, not_for=NOT_GAMING,
        faq=[('Vostro با Latitude چه فرقی دارد؟', 'Vostro سری اقتصادی دل برای کسب‌وکارهای کوچک است و Latitude سری سازمانی با امکانات امنیتی و مقاومت بیشتر؛ برای کار اداری روزمره هر دو کافی‌اند.')],
    ),
    lat(
        key='dell-latitude-7520', photo='dell-latitude-7520', name_en='Dell Latitude 7520', title='لپ تاپ استوک Dell Latitude 7520',
        supplier=95, market=None, price=110, status='publish',
        ram=RAM16, ram_options=None, ram_upgrade='تا ۶۴GB',
        cpu_term='Intel Core i5 نسل ۱۱', cpu_gen='نسل ۱۱', cores='۴ هسته', cpu_title='Core i5 نسل ۱۱',
        cpu_facts=['پردازندهٔ Core i5 نسل یازدهم اینتل (Tiger Lake) سری vPro', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel Iris Xe'],
        gpu='Intel Iris Xe', size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution=None, keyboard='دارای نامبرپد',
        ports=['Thunderbolt 4', 'USB-A 3.0', 'HDMI', 'Jack صدا'],
        ports_text=['درگاه‌های Thunderbolt 4 (USB-C) برای شارژ، مانیتور و داک', 'درگاه‌های USB-A', 'خروجی HDMI', 'جک صدا'],
        intro='Dell Latitude 7520 از سری ممتاز Latitude 7000 است: لپ‌تاپ ۱۵٫۶ اینچی سازمانی با پردازندهٔ Core i5 نسل یازدهم (vPro)، رم ۱۶ گیگابایت و Thunderbolt 4. این سری با بدنهٔ باکیفیت‌تر و امکانات امنیتی بیشتر از Latitude 5000 برای مدیران و کاربران حرفه‌ای ساخته شده است.',
        display_text=DISPLAY_15, gpu_text=GPU_IRIS,
        design_text='بدنهٔ مستحکم سری Latitude 7000 با کیفیت ساخت بالاتر از سری ۵۰۰۰ و کیبورد راحت، برای استفادهٔ طولانی در محیط کار آماده شده است.',
        ram_text='رم ۱۶ گیگابایتی این مدل در دو اسلات DDR4 قرار دارد و تا ۶۴ گیگابایت قابل ارتقاست. حافظهٔ SSD را هم می‌توانید هنگام سفارش به ۵۱۲ گیگابایت یا ۱ ترابایت تغییر دهید.',
        os_text=TEXT_WIN11, suits=['مدیران و کارمندانی که لپ‌تاپ سازمانیِ باکیفیت می‌خواهند', 'کار با چند برنامهٔ هم‌زمان و جلسات آنلاین', 'حسابداری و کار اداری سنگین'], not_for=NOT_GAMING,
        faq=[('رم Latitude 7520 قابل ارتقاست؟', 'بله؛ دو اسلات رم DDR4 دارد و تا ۶۴ گیگابایت ارتقا می‌یابد.')],
    ),
    lat(
        key='dell-latitude-5540', photo='dell-latitude-5540', name_en='Dell Latitude 5540', title='لپ تاپ استوک Dell Latitude 5540',
        supplier=105, market=None, price=120, status='publish', ram_upgrade='تا ۶۴GB',
        cpu_term='Intel Core i5 نسل ۱۳', cpu_gen='نسل ۱۳', cores='۱۰ هسته', cpu_title='Core i5 نسل ۱۳',
        cpu_facts=['پردازندهٔ Core i5 نسل سیزدهم اینتل (Raptor Lake) سری U', '۱۰ هسته (۲ هستهٔ قدرتمند + ۸ هستهٔ کم‌مصرف) و ۱۲ رشتهٔ پردازشی', 'گرافیک داخلی Intel Iris Xe'],
        gpu='Intel Iris Xe', size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution=None, keyboard='دارای نامبرپد',
        ports=['USB-C', 'USB-A 3.0', 'HDMI', 'RJ45', 'Jack صدا'],
        ports_text=['درگاه USB-C', 'درگاه‌های USB-A', 'خروجی HDMI', 'پورت شبکهٔ RJ45', 'جک صدا'],
        intro='Dell Latitude 5540 نسخهٔ ۱۵٫۶ اینچی از نسل جدید Latitude 5000 است؛ پردازندهٔ Core i5 نسل سیزدهم با ۱۰ هسته، USB-C، پورت شبکه و نامبرپد کامل. اگر لپ‌تاپ استوکی با سخت‌افزار نو و صفحهٔ بزرگ می‌خواهید که سال‌ها به‌روز بماند، این مدل یکی از جدیدترین گزینه‌هاست.',
        display_text=DISPLAY_15, gpu_text=GPU_IRIS,
        design_text='بدنهٔ مقاوم سری Latitude با کیبورد راحت و طراحی رسمی، برای کار روزانه در اداره و شرکت ساخته شده است.',
        ram_text='رم ۸ گیگابایت DDR4 در دو اسلات تا ۶۴ گیگابایت قابل ارتقاست و نسخهٔ ۱۶ گیگابایتی را می‌توانید هنگام سفارش انتخاب کنید. حافظهٔ SSD ۲۵۶ گیگابایتی هم به ۵۱۲ گیگابایت یا ۱ ترابایت قابل تغییر است.',
        os_text=TEXT_WIN11, suits=['کسانی که جدیدترین نسل لپ‌تاپ تجاری را با قیمت استوک می‌خواهند', 'کار اداری سنگین، حسابداری و جلسات آنلاین', 'برنامه‌نویسی و کار با چند برنامهٔ هم‌زمان'], not_for=NOT_GAMING,
        faq=[('Core i5 نسل ۱۳ چند هسته دارد؟', 'این پردازندهٔ سری U، ۱۰ هسته دارد: ۲ هستهٔ قدرتمند برای کارهای سنگین و ۸ هستهٔ کم‌مصرف برای کارهای پس‌زمینه، با ۱۲ رشتهٔ پردازشی.')],
    ),
    lat(
        key='dell-latitude-5530', photo='dell-latitude-5530', name_en='Dell Latitude 5530', title='لپ تاپ استوک Dell Latitude 5530',
        supplier=95, market=None, price=110, status='publish', ram_upgrade='تا ۶۴GB',
        cpu_term='Intel Core i5 نسل ۱۲', cpu_gen='نسل ۱۲', cores='۱۰ هسته', cpu_title='Core i5 نسل ۱۲',
        cpu_facts=['پردازندهٔ Core i5 نسل دوازدهم اینتل (Alder Lake) سری U', '۱۰ هسته (۲ هستهٔ قدرتمند + ۸ هستهٔ کم‌مصرف) و ۱۲ رشتهٔ پردازشی', 'گرافیک داخلی Intel Iris Xe'],
        gpu='Intel Iris Xe', size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution=None, keyboard='دارای نامبرپد',
        ports=['USB-C', 'USB-A 3.0', 'HDMI', 'RJ45', 'Jack صدا'],
        ports_text=['درگاه USB-C', 'درگاه‌های USB-A', 'خروجی HDMI', 'پورت شبکهٔ RJ45', 'جک صدا'],
        intro='Dell Latitude 5530 لپ‌تاپ تجاری ۱۵٫۶ اینچی دل با پردازندهٔ Core i5 نسل دوازدهم است؛ ترکیبی از سرعت نسل Alder Lake، USB-C و پورت شبکه که آن را برای محیط اداری و دانشگاه به انتخابی مطمئن تبدیل می‌کند.',
        display_text=DISPLAY_15, gpu_text=GPU_IRIS,
        design_text='بدنهٔ مقاوم سری Latitude با کیبورد راحت و طراحی رسمی؛ مناسب استفادهٔ طولانی روی میز کار.',
        ram_text='رم ۸ گیگابایت DDR4 در دو اسلات تا ۶۴ گیگابایت قابل ارتقاست و نسخهٔ ۱۶ گیگابایتی را می‌توانید هنگام سفارش انتخاب کنید. حافظهٔ SSD ۲۵۶ گیگابایتی هم به ۵۱۲ گیگابایت یا ۱ ترابایت قابل تغییر است.',
        os_text=TEXT_WIN11, suits=OFFICE_SUITS, not_for=NOT_GAMING,
        faq=[('رم Latitude 5530 قابل ارتقاست؟', 'بله؛ دو اسلات رم DDR4 دارد و تا ۶۴ گیگابایت ارتقا می‌یابد.')],
    ),
    lat(
        key='dell-latitude-5520', photo='dell-latitude-5520', name_en='Dell Latitude 5520', title='لپ تاپ استوک Dell Latitude 5520',
        supplier=85, supplier_i7=95, market=80, price=100, status='publish', ram_upgrade='تا ۶۴GB',
        cpu_options=[('Intel Core i5 نسل ۱۱', 0), ('Intel Core i7 نسل ۱۱', 10_000_000)],
        cpu_term='Intel Core i5 نسل ۱۱', cpu_gen='نسل ۱۱', cores='۴ هسته', cpu_title='Core i5 یا Core i7 نسل ۱۱',
        cpu_facts=['پردازنده‌های نسل یازدهم اینتل (Tiger Lake) سری vPro', '۴ هسته و ۸ رشتهٔ پردازشی', 'نسخهٔ Core i7 فرکانس توربوی بالاتری دارد', 'گرافیک داخلی Intel Iris Xe'],
        gpu='Intel Iris Xe', size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution=None, keyboard='دارای نامبرپد',
        ports=['USB-C', 'USB-A 3.0', 'HDMI', 'RJ45', 'Jack صدا'],
        ports_text=['درگاه USB-C', 'درگاه‌های USB-A', 'خروجی HDMI', 'پورت شبکهٔ RJ45', 'جک صدا'],
        intro='Dell Latitude 5520 یکی از پرفروش‌ترین لپ‌تاپ‌های تجاری ۱۵٫۶ اینچی است. این مدل با پردازنده‌های نسل یازدهم اینتل و گرافیک Iris Xe، با دو انتخاب Core i5 و Core i7 عرضه می‌شود و USB-C، پورت شبکه و نامبرپد کامل دارد.',
        display_text=DISPLAY_15, gpu_text=GPU_IRIS,
        design_text='بدنهٔ مقاوم سری Latitude با کیبورد راحت و طراحی رسمی، برای کار روزانه در اداره، دانشگاه و حسابداری ساخته شده است.',
        ram_text='رم ۸ گیگابایت DDR4 در دو اسلات تا ۶۴ گیگابایت قابل ارتقاست و نسخهٔ ۱۶ گیگابایتی را می‌توانید هنگام سفارش انتخاب کنید. حافظهٔ SSD ۲۵۶ گیگابایتی هم به ۵۱۲ گیگابایت یا ۱ ترابایت قابل تغییر است.',
        os_text=TEXT_WIN11, suits=OFFICE_SUITS, not_for=NOT_GAMING,
        faq=[('فرق نسخهٔ Core i5 و Core i7 چیست؟', 'هر دو ۴ هسته و ۸ رشته دارند؛ Core i7 فرکانس توربوی بالاتر و گرافیک Iris Xe قوی‌تری دارد و در کارهای سنگین‌تر کمی سریع‌تر است.')],
    ),
    dict(
        BASE, key='dell-inspiron-3511', photo='dell-inspiron-3511', brand='Dell', family='Inspiron',
        name_en='Dell Inspiron 3511', title='لپ تاپ استوک Dell Inspiron 3511',
        supplier=70, market=85, price=85, status='publish',
        cpu_term='Intel Core i5 نسل ۱۱', cpu_gen='نسل ۱۱', cores='۴ هسته', cpu_title='Core i5 نسل ۱۱',
        cpu_facts=['پردازندهٔ Core i5 نسل یازدهم اینتل (Tiger Lake)', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel Iris Xe'],
        gpu='Intel Iris Xe', ram_upgrade='تا ۳۲GB', size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution=None, keyboard='دارای نامبرپد',
        color='مشکی', device_types=['اداری/دانشجویی', 'وب گردی'],
        ports=['USB-A 3.0', 'HDMI', 'SD Card Slot', 'Jack صدا'],
        ports_text=['درگاه‌های USB-A', 'خروجی HDMI', 'کارت‌خوان SD', 'جک صدا'],
        intro='Dell Inspiron 3511 لپ‌تاپ ۱۵٫۶ اینچی خانگی و دانشجویی دل است؛ پردازندهٔ Core i5 نسل یازدهم، گرافیک Iris Xe و نامبرپد کامل، آن را برای وب‌گردی، کلاس آنلاین، تایپ و کارهای اداری به گزینه‌ای مقرون‌به‌صرفه تبدیل کرده است.',
        display_text=DISPLAY_15, gpu_text=GPU_IRIS,
        design_text='بدنهٔ مشکی ساده سری Inspiron که برای استفادهٔ خانگی و دانشجویی طراحی شده است. این سری مصرفی است و ساخت آن سبک‌تر از سری‌های تجاری Latitude است.',
        ram_text=RAM_TEXT_UP.replace('در دو اسلات قابل ارتقاست', 'در دو اسلات تا ۳۲ گیگابایت قابل ارتقاست'),
        os_text=TEXT_WIN11,
        suits=['دانشجویان برای کلاس آنلاین، پروژه و تایپ', 'استفادهٔ خانگی، وب‌گردی و تماشای فیلم', 'کار اداری سبک'], not_for=NOT_GAMING,
        faq=[('Inspiron برای کار اداری مناسب است؟', 'بله؛ برای کار اداری سبک و استفادهٔ دانشجویی مناسب است. برای محیط‌های سازمانی با امکانات امنیتی و مقاومت بیشتر، سری Latitude پیشنهاد می‌شود.')],
    ),
    lat(
        key='dell-latitude-5410', photo='dell-latitude-5410', name_en='Dell Latitude 5410', title='لپ تاپ استوک Dell Latitude 5410',
        supplier=65, market=68.2, price=80, status='publish', ram_upgrade='تا ۶۴GB',
        cpu_term='Intel Core i5 نسل ۱۰', cpu_gen='نسل ۱۰', cores='۴ هسته', cpu_title='Core i5 نسل ۱۰',
        cpu_facts=['پردازندهٔ Core i5 نسل دهم اینتل (Comet Lake) سری U', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel UHD'],
        gpu='Intel UHD Graphics', size='۱۴ اینچ', size_text='۱۴ اینچ', resolution=None,
        ports=['USB-C', 'USB-A 3.0', 'HDMI', 'RJ45', 'Jack صدا'],
        ports_text=['درگاه USB-C', 'درگاه‌های USB-A', 'خروجی HDMI', 'پورت شبکهٔ RJ45', 'جک صدا'],
        intro='Dell Latitude 5410 لپ‌تاپ تجاری ۱۴ اینچی دل با پردازندهٔ Core i5 نسل دهم است؛ بدنهٔ مقاوم سری Latitude و پورت شبکه را با قیمتی اقتصادی ارائه می‌دهد و برای کار اداری و دانشجویی گزینه‌ای کم‌هزینه و مطمئن است.',
        display_text=DISPLAY_14, gpu_text=GPU_UHD,
        design_text='بدنهٔ خاکستری مقاوم سری Latitude با کیبورد راحت؛ طراحی رسمی و جمع‌وجور برای حمل روزانه.',
        ram_text=RAM_TEXT_UP.replace('در دو اسلات قابل ارتقاست', 'در دو اسلات تا ۶۴ گیگابایت قابل ارتقاست'),
        os_text=TEXT_WIN11, suits=OFFICE_SUITS, not_for=NOT_GAMING,
        faq=[('پردازندهٔ نسل دهم ویندوز ۱۱ را پشتیبانی می‌کند؟', 'بله؛ پردازنده‌های نسل هشتم به بعد اینتل در فهرست رسمی سازگاری ویندوز ۱۱ هستند.')],
    ),
    lat(
        key='dell-latitude-5411', photo='dell-latitude-5411', name_en='Dell Latitude 5411', title='لپ تاپ استوک Dell Latitude 5411',
        supplier=70, market=99, price=90, status='publish', ram_upgrade='تا ۶۴GB',
        cpu_term='Intel Core i7 نسل ۱۰', cpu_gen='نسل ۱۰', cores='۶ هسته', cpu_title='Core i7 نسل ۱۰ (سری H)',
        cpu_facts=['پردازندهٔ Core i7 نسل دهم اینتل از سری H (کارایی بالا)', '۶ هسته و ۱۲ رشتهٔ پردازشی', 'گرافیک داخلی Intel UHD'],
        gpu='Intel UHD Graphics', size='۱۴ اینچ', size_text='۱۴ اینچ', resolution=None, device_types=['اداری/دانشجویی', 'حسابداری', 'برنامه‌نویسی'],
        ports=['USB-C', 'USB-A 3.0', 'HDMI', 'RJ45', 'Jack صدا'],
        ports_text=['درگاه USB-C', 'درگاه‌های USB-A', 'خروجی HDMI', 'پورت شبکهٔ RJ45', 'جک صدا'],
        intro='Dell Latitude 5411 در میان لپ‌تاپ‌های ۱۴ اینچی تجاری دل متفاوت است: به‌جای پردازندهٔ کم‌مصرف U، پردازندهٔ سری H با ۶ هستهٔ Core i7 دارد. اگر قدرت پردازشی بیشتری از یک لپ‌تاپ اداری معمولی می‌خواهید، این مدل با قیمتی مناسب این قدرت را در بدنهٔ ۱۴ اینچی می‌دهد.',
        display_text=DISPLAY_14,
        gpu_text='گرافیک یکپارچهٔ Intel UHD برای کار اداری، پخش ویدئو و ویرایش سبک عکس کافی است؛ قدرت اصلی این مدل در پردازندهٔ ۶ هسته‌ای آن است.',
        design_text='بدنهٔ مقاوم سری Latitude؛ به دلیل پردازندهٔ سری H، این مدل زیر بار سنگین گرم‌تر از مدل‌های سری U می‌شود و بهتر است روی سطح صاف استفاده شود.',
        ram_text=RAM_TEXT_UP.replace('در دو اسلات قابل ارتقاست', 'در دو اسلات تا ۶۴ گیگابایت قابل ارتقاست'),
        os_text=TEXT_WIN11, suits=['برنامه‌نویسی و کار با چند ماشین مجازی سبک', 'کار اداری سنگین با چند برنامهٔ هم‌زمان', 'کسی که پردازندهٔ قوی را در بدنهٔ ۱۴ اینچی می‌خواهد'], not_for='بازی‌های سنگین و رندر سه‌بعدی حرفه‌ای',
        faq=[('فرق پردازندهٔ سری H با سری U چیست؟', 'سری H توان پردازشی و تعداد هستهٔ بیشتری دارد (اینجا ۶ هسته)، در عوض مصرف و گرمای بیشتری هم دارد؛ سری U کم‌مصرف‌تر است.')],
    ),
    lat(
        key='dell-latitude-7420', photo='dell-latitude-7420', name_en='Dell Latitude 7420', title='لپ تاپ استوک Dell Latitude 7420',
        supplier=80, market=89, price=95, status='publish',
        ram=RAM16, ram_options=None, ram_type='LPDDR4x', ram_slots='Onboard', ram_upgrade='غیرقابل ارتقا (لحیم‌شده)',
        cpu_term='Intel Core i5 نسل ۱۱', cpu_gen='نسل ۱۱', cores='۴ هسته', cpu_title='Core i5 نسل ۱۱',
        cpu_facts=['پردازندهٔ Core i5 نسل یازدهم اینتل (Tiger Lake) سری vPro', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel Iris Xe'],
        gpu='Intel Iris Xe', size='۱۴ اینچ', size_text='۱۴ اینچ', resolution=None,
        ports=['Thunderbolt 4', 'USB-A 3.0', 'HDMI', 'Jack صدا'],
        ports_text=['درگاه‌های Thunderbolt 4 (USB-C) برای شارژ، مانیتور و داک', 'درگاه USB-A', 'خروجی HDMI', 'جک صدا'],
        intro='Dell Latitude 7420 لپ‌تاپ ۱۴ اینچی ممتاز و جمع‌وجور سری Latitude 7000 است؛ با رم ۱۶ گیگابایتی، پردازندهٔ Core i5 نسل یازدهم (vPro) و Thunderbolt 4، برای مدیران و کاربرانی که قابلیت حمل و کیفیت ساخت بالا را با هم می‌خواهند ساخته شده است.',
        display_text=DISPLAY_14, gpu_text=GPU_IRIS,
        design_text='بدنهٔ باکیفیت و باریک سری Latitude 7000 برای حمل روزانه و استفادهٔ حرفه‌ای در سفر و جلسات.',
        ram_text='رم ۱۶ گیگابایتی این مدل روی برد لحیم شده و قابل ارتقا نیست؛ برای کار روزانه و چند برنامهٔ هم‌زمان کافی است. حافظهٔ SSD را می‌توانید هنگام سفارش به ظرفیت بالاتر تغییر دهید.',
        os_text=TEXT_WIN11, suits=['مدیران و کاربرانی که لپ‌تاپ جمع‌وجور و باکیفیت می‌خواهند', 'سفر کاری و جلسات آنلاین', 'کار اداری و حسابداری'], not_for=NOT_GAMING,
        faq=[('رم Latitude 7420 قابل ارتقاست؟', 'خیر؛ رم این مدل روی برد لحیم شده است. به همین دلیل نسخهٔ ۱۶ گیگابایتی عرضه می‌شود.')],
    ),
    lat(
        key='dell-latitude-7320', photo='dell-latitude-7320', name_en='Dell Latitude 7320', title='لپ تاپ استوک Dell Latitude 7320',
        supplier=75, market=84, price=90, status='publish',
        ram=RAM16, ram_options=None, ram_type='LPDDR4x', ram_slots='Onboard', ram_upgrade='غیرقابل ارتقا (لحیم‌شده)',
        cpu_term='Intel Core i5 نسل ۱۱', cpu_gen='نسل ۱۱', cores='۴ هسته', cpu_title='Core i5 نسل ۱۱',
        cpu_facts=['پردازندهٔ Core i5 نسل یازدهم اینتل (Tiger Lake) سری vPro', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel Iris Xe'],
        gpu='Intel Iris Xe', size='۱۳ اینچ', size_text='۱۳ اینچ', resolution=None,
        ports=['Thunderbolt 4', 'USB-A 3.0', 'Jack صدا'],
        ports_text=['درگاه‌های Thunderbolt 4 (USB-C) برای شارژ، مانیتور و داک', 'درگاه USB-A', 'جک صدا'],
        intro='Dell Latitude 7320 کوچک‌ترین و قابل‌حمل‌ترین عضو این فهرست از سری Latitude 7000 است: نمایشگر ۱۳ اینچی، رم ۱۶ گیگابایت و پردازندهٔ Core i5 نسل یازدهم (vPro). برای کسی که لپ‌تاپ سبک، شیک و سازمانی می‌خواهد انتخاب مناسبی است.',
        display_text='نمایشگر ۱۳ اینچی لپ‌تاپ را بسیار قابل حمل می‌کند؛ مناسب سفر، کلاس و جلسه، هرچند برای کار طولانی با اکسل فضای کمتری از مدل‌های ۱۴ و ۱۵ اینچی دارد.',
        gpu_text=GPU_IRIS,
        design_text='بدنهٔ باریک و جمع‌وجور سری Latitude 7000 برای حمل روزانه و استفاده در سفر ساخته شده است. به‌دلیل باریکی بدنه، پورت‌ها کمتر از مدل‌های ضخیم‌تر است و به‌جای پورت شبکه می‌توان از مبدل استفاده کرد.',
        ram_text='رم ۱۶ گیگابایتی این مدل روی برد لحیم شده و قابل ارتقا نیست؛ برای کار روزانه کافی است. حافظهٔ SSD را می‌توانید هنگام سفارش به ظرفیت بالاتر تغییر دهید.',
        os_text=TEXT_WIN11, suits=['کسانی که لپ‌تاپ ۱۳ اینچی سبک و سازمانی می‌خواهند', 'سفر کاری، کلاس و جلسات آنلاین', 'کار اداری و حسابداری'], not_for=NOT_GAMING,
        faq=[('Latitude 7320 پورت شبکه دارد؟', 'بدنهٔ باریک این مدل پورت RJ45 ندارد؛ برای اتصال سیمی به شبکه می‌توان از مبدل USB-C به شبکه استفاده کرد.')],
    ),
]


PRICE_UPDATES = []
SUPPLIER_NAME = 'LAPTAP SETAREGAN'

# Other parts (they import the shared constants above, so this stays last).
import batch_1206_dell_pro as _b       # noqa: E402
import batch_1206_precision as _c      # noqa: E402
import batch_1206_lenovo_hp as _d      # noqa: E402
MODELS += _b.MODELS + _c.MODELS + _d.MODELS
