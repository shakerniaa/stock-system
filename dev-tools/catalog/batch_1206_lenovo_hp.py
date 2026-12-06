"""
2026-12-06 batch, part 4: Lenovo ThinkPad and HP business laptops + ZBook.
Imported by models_2026_12_06 (pricing rule in its docstring).
"""
from models import RAM8, RAM16, SSD256, SSD512, SSD1T, UP_512_TO_1T  # noqa: F401
import models_2026_12_06 as _a

BASE, WS = _a.BASE, _a.WS
TEXT_WIN11, TEXT_WIN10 = _a.TEXT_WIN11, _a.TEXT_WIN10
GPU_IRIS, GPU_UHD, NOT_GAMING = _a.GPU_IRIS, _a.GPU_UHD, _a.NOT_GAMING
RAM_TEXT_UP, RAM_TEXT_FIXED, OFFICE_SUITS = _a.RAM_TEXT_UP, _a.RAM_TEXT_FIXED, _a.OFFICE_SUITS
DISPLAY_15, DISPLAY_14 = _a.DISPLAY_15, _a.DISPLAY_14

GPU_MX = 'کارت گرافیک مجزای NVIDIA با ۲ گیگابایت حافظه برای ویرایش عکس سبک و کارهای گرافیکی ساده کمک می‌کند؛ برای بازی‌های سنگین یا رندر حرفه‌ای طراحی نشده است.'


def tp(**kw):
    d = dict(BASE, brand='Lenovo', family='ThinkPad', color='مشکی', keyboard='دارای نامبرپد')
    d.update(kw)
    return d


def hp(family, **kw):
    d = dict(BASE, brand='HP', family=family)
    d.update(kw)
    return d


PORTS_STD = ['USB-A 3.0', 'USB-C', 'HDMI', 'Jack صدا']
PORTS_STD_T = ['درگاه‌های USB-A', 'درگاه USB-C', 'خروجی HDMI', 'جک صدا']
ISV = 'این سری برای نرم‌افزارهای مهندسی و طراحی مانند AutoCAD، SolidWorks و Revit گواهی ISV دارد.'

MODELS = [
    # ================================================================ Lenovo
    tp(key='lenovo-thinkpad-l15-gen1', photo='lenovo-thinkpad-l15-gen1', name_en='Lenovo ThinkPad L15 Gen 1', title='لپ تاپ استوک Lenovo ThinkPad L15 Gen 1',
       supplier=75, market=None, price=90, status='publish', os='ویندوز ۱۰', os_text=TEXT_WIN10 if False else TEXT_WIN11,
       cpu_term='AMD Ryzen 7 PRO 4750U', cpu_gen='Ryzen 4000', cores='۸ هسته', cpu_title='Ryzen 7 PRO 4750U',
       cpu_facts=['پردازندهٔ AMD Ryzen 7 PRO 4750U سری ۴۰۰۰', '۸ هسته و ۱۶ رشتهٔ پردازشی', 'گرافیک داخلی Radeon Vega'],
       gpu='AMD Radeon Vega', size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution=None, ram_upgrade='تا ۳۲GB',
       ports=PORTS_STD, ports_text=PORTS_STD_T,
       intro='Lenovo ThinkPad L15 Gen 1 لپ‌تاپ ۱۵٫۶ اینچی سازمانی لنوو با پردازندهٔ ۸ هسته‌ای Ryzen 7 PRO است. هستهٔ بیشتر نسبت به لپ‌تاپ‌های هم‌قیمت، آن را برای کار با چند برنامه و نرم‌افزارهای اداری سنگین گزینه‌ای مناسب کرده است.',
       display_text=DISPLAY_15, gpu_text='گرافیک یکپارچهٔ Radeon Vega برای کار اداری، پخش ویدئو و ویرایش سبک کافی است؛ برای بازی و رندر سنگین طراحی نشده است.',
       design_text='بدنهٔ مشکی و مستحکم سری ThinkPad L با کیبورد راحت ThinkPad و نامبرپد کامل، برای استفادهٔ روزانه و طولانی در محیط کار ساخته شده است.',
       ram_text=RAM_TEXT_UP, suits=OFFICE_SUITS, not_for=NOT_GAMING,
       faq=[('پردازندهٔ Ryzen 7 PRO 4750U چند هسته دارد؟', '۸ هسته و ۱۶ رشته؛ برای هم‌زمانی چند برنامه از پردازنده‌های دوهسته‌ای و چهارهسته‌ای معمول این رده سریع‌تر است.')]),
    tp(key='lenovo-thinkpad-e15-gen1', photo='lenovo-thinkpad-e15-gen1', name_en='Lenovo ThinkPad E15 Gen 1', title='لپ تاپ استوک Lenovo ThinkPad E15 Gen 1',
       supplier=75, market=None, price=90, status='publish', os='ویندوز ۱۰', os_text=TEXT_WIN10,
       cpu_term='Intel Core i5 نسل ۱۰', cpu_gen='نسل ۱۰', cores='۴ هسته', cpu_title='Core i5 نسل ۱۰',
       cpu_facts=['پردازندهٔ Core i5 نسل دهم اینتل (Comet Lake) سری U', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel UHD'],
       gpu='Intel UHD Graphics', size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution=None, ram_upgrade='تا ۳۲GB',
       ports=PORTS_STD, ports_text=PORTS_STD_T,
       intro='Lenovo ThinkPad E15 Gen 1 لپ‌تاپ ۱۵٫۶ اینچی اقتصادی خانوادهٔ ThinkPad با پردازندهٔ Core i5 نسل دهم و نامبرپد کامل است؛ انتخابی ساده برای حسابداری، آموزش و کار اداری.',
       display_text=DISPLAY_15, gpu_text=GPU_UHD,
       design_text='بدنهٔ مشکی ساده با کیبورد راحت ThinkPad، مناسب تایپ زیاد و کار روزمره.',
       ram_text=RAM_TEXT_UP, suits=OFFICE_SUITS, not_for=NOT_GAMING,
       faq=[('این مدل با ویندوز ۱۱ کار می‌کند؟', 'روی دستگاه ویندوز ۱۰ نصب می‌شود؛ پردازندهٔ نسل دهم از نظر سخت‌افزاری امکان نصب ویندوز ۱۱ را هم دارد، ولی کارکرد روزمره با ویندوز ۱۰ کاملاً کافی است.')]),
    tp(key='lenovo-thinkpad-e15-gen2', photo='lenovo-thinkpad-e15-gen2', name_en='Lenovo ThinkPad E15 Gen 2', title='لپ تاپ استوک Lenovo ThinkPad E15 Gen 2',
       supplier=80, supplier_i7=85, market=None, price=95, status='publish',
       cpu_options=[('Intel Core i5-1135G7', 0), ('Intel Core i7-1165G7', 5_000_000)],
       cpu_term='Intel Core i5-1135G7', cpu_gen='نسل ۱۱', cores='۴ هسته', cpu_title='Core i5 یا Core i7 نسل ۱۱',
       cpu_facts=['پردازنده‌های Core i5 / Core i7 نسل یازدهم اینتل (Tiger Lake)', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel Iris Xe'],
       gpu='Intel Iris Xe', size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution=None, ram_upgrade='تا ۴۰GB',
       ports=['Thunderbolt 4', 'USB-A 3.0', 'HDMI', 'Jack صدا'], ports_text=['درگاه‌های USB-C (با پشتیبانی Thunderbolt 4)', 'درگاه‌های USB-A', 'خروجی HDMI', 'جک صدا'],
       intro='Lenovo ThinkPad E15 Gen 2 لپ‌تاپ ۱۵٫۶ اینچی سازمانی با پردازندهٔ نسل یازدهم و گرافیک Iris Xe است. می‌توانید هنگام سفارش بین Core i5 و Core i7 انتخاب کنید و رم و SSD را هم ارتقا دهید.',
       display_text=DISPLAY_15, gpu_text=GPU_IRIS,
       design_text='بدنهٔ مشکی ThinkPad با کیبورد راحت و نامبرپد کامل برای تایپ زیاد.',
       ram_text=RAM_TEXT_UP, os_text=TEXT_WIN11, suits=OFFICE_SUITS, not_for=NOT_GAMING,
       faq=[('تفاوت Core i5 و Core i7 این مدل چیست؟', 'هر دو ۴ هسته و ۸ رشته دارند؛ Core i7 فرکانس بالاتر و گرافیک Iris Xe با واحدهای بیشتر دارد و در کارهای سنگین‌تر کمی سریع‌تر است.')]),
    tp(key='lenovo-thinkpad-e480', photo='lenovo-thinkpad-e480', name_en='Lenovo ThinkPad E480', title='لپ تاپ استوک Lenovo ThinkPad E480',
       supplier=68, market=None, price=83, status='publish', os='ویندوز ۱۱', os_text=TEXT_WIN11,
       cpu_term='Intel Core i7 نسل ۸', cpu_gen='نسل ۸', cores='۴ هسته', cpu_title='Core i7 نسل ۸',
       cpu_facts=['پردازندهٔ Core i7 نسل هشتم اینتل (Kaby Lake Refresh) سری U', '۴ هسته و ۸ رشتهٔ پردازشی'],
       gpu_type='مجزا (Dedicated)', gpu='NVIDIA GeForce', vram='2GB', size='۱۴ اینچ', size_text='۱۴ اینچ', resolution=None, keyboard=None, ram_upgrade='تا ۳۲GB',
       ports=PORTS_STD, ports_text=PORTS_STD_T,
       intro='Lenovo ThinkPad E480 لپ‌تاپ ۱۴ اینچی جمع‌وجور ThinkPad با پردازندهٔ Core i7 نسل هشتم و کارت گرافیک مجزای ۲ گیگابایتی است؛ گزینه‌ای اقتصادی برای کار اداری و گرافیک سبک.',
       display_text=DISPLAY_14, gpu_text=GPU_MX,
       design_text='بدنهٔ ۱۴ اینچی و جمع‌وجور ThinkPad با کیبورد معروف راحت این برند.',
       ram_text=RAM_TEXT_UP, suits=OFFICE_SUITS, not_for=NOT_GAMING,
       faq=[('اندازهٔ صفحه‌نمایش E480 چقدر است؟', 'این مدل ۱۴ اینچ است و نامبرپد ندارد.')]),
    tp(key='lenovo-thinkpad-e470', photo='lenovo-thinkpad-e470', name_en='Lenovo ThinkPad E470', title='لپ تاپ استوک Lenovo ThinkPad E470',
       supplier=63, market=None, price=78, status='publish', os='ویندوز ۱۰', os_text=TEXT_WIN10,
       cpu_term='Intel Core i7 نسل ۷', cpu_gen='نسل ۷', cores='۲ هسته', cpu_title='Core i7 نسل ۷',
       cpu_facts=['پردازندهٔ Core i7 نسل هفتم اینتل (Kaby Lake) سری U', '۲ هسته و ۴ رشتهٔ پردازشی'],
       gpu_type='مجزا (Dedicated)', gpu='NVIDIA GeForce', vram='2GB', size='۱۴ اینچ', size_text='۱۴ اینچ', resolution=None, keyboard=None, ram_type='DDR4', ram_upgrade='تا ۳۲GB',
       ports=PORTS_STD, ports_text=PORTS_STD_T,
       intro='Lenovo ThinkPad E470 اقتصادی‌ترین ThinkPad این فهرست است: ۱۴ اینچ، پردازندهٔ Core i7 نسل هفتم و کارت گرافیک مجزای ۲ گیگابایتی برای کار اداری و گرافیک سبک.',
       display_text=DISPLAY_14, gpu_text=GPU_MX,
       design_text='بدنهٔ ۱۴ اینچی ساده و مقاوم ThinkPad.',
       ram_text=RAM_TEXT_UP, suits=['کار اداری ساده و تایپ', 'دانشجو برای کلاس و پروژه‌های سبک', 'کسی که کمترین قیمت را در رده ThinkPad می‌خواهد'], not_for=NOT_GAMING,
       faq=[('E470 ویندوز ۱۱ دارد؟', 'نه؛ پردازندهٔ نسل هفتم در فهرست رسمی ویندوز ۱۱ نیست و ویندوز ۱۰ روی آن نصب می‌شود.')]),

    # ==================================================================== HP
    hp('EliteBook', key='hp-elitebook-850-g7', photo='hp-elitebook-850-g7', name_en='HP EliteBook 850 G7', title='لپ تاپ استوک HP EliteBook 850 G7',
       supplier=103, market=None, price=118, status='publish', color='نقره‌ای', body='آلومینیوم',
       cpu_term='Intel Core i7 نسل ۱۰', cpu_gen='نسل ۱۰', cores='۴ هسته', cpu_title='Core i7 نسل ۱۰',
       cpu_facts=['پردازندهٔ Core i7 نسل دهم اینتل (Comet Lake) سری U', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel UHD'],
       gpu='Intel UHD Graphics', size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution=None, keyboard='دارای نامبرپد', ram_upgrade='تا ۶۴GB',
       ports=['Thunderbolt 3', 'USB-A 3.0', 'HDMI', 'Jack صدا'], ports_text=['درگاه USB-C (Thunderbolt 3)', 'درگاه‌های USB-A', 'خروجی HDMI', 'جک صدا'],
       intro='HP EliteBook 850 G7 لپ‌تاپ ۱۵٫۶ اینچی سازمانی HP با بدنهٔ آلومینیومی و پردازندهٔ Core i7 نسل دهم است؛ مدلی با ظاهر حرفه‌ای و امکانات امنیتی برای مدیران و کارمندان.',
       display_text=DISPLAY_15, gpu_text=GPU_UHD, design_text='بدنهٔ آلومینیومی سری EliteBook با کیفیت ساخت بالاتر از ProBook.',
       ram_text=RAM_TEXT_UP, os_text=TEXT_WIN11, suits=OFFICE_SUITS, not_for=NOT_GAMING,
       faq=[('EliteBook با ProBook چه فرقی دارد؟', 'EliteBook سری ممتاز و سازمانی HP با بدنهٔ بهتر و امکانات امنیتی بیشتر است و ProBook سری اقتصادی‌تر.')]),
]


def probook(key, name, price, cpu_term, gen, cores, supplier, extra=None, **kw):
    d = hp('ProBook', key=key, photo=key, name_en='HP ProBook ' + name, title='لپ تاپ استوک HP ProBook ' + name,
           supplier=supplier, market=None, price=price, status='publish', color='نقره‌ای',
           cpu_term=cpu_term, cpu_gen=gen, cores=cores, cpu_title=cpu_term.replace('Intel ', '').replace('AMD ', ''),
           cpu_facts=[f'پردازندهٔ {cpu_term.replace("Intel ", "").replace("AMD ", "")}', f'{cores} و رشته‌های پردازشی هم‌زمان'],
           size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution=None, keyboard='دارای نامبرپد', ram_upgrade='تا ۶۴GB',
           ports=PORTS_STD, ports_text=PORTS_STD_T,
           display_text=DISPLAY_15, design_text='بدنهٔ ساده و رسمی سری ProBook برای استفادهٔ روزانه در محیط کار.',
           ram_text=RAM_TEXT_UP, os_text=TEXT_WIN11, suits=OFFICE_SUITS, not_for=NOT_GAMING,
           faq=[('ProBook با EliteBook چه فرقی دارد؟', 'ProBook سری اقتصادی‌تر HP است و EliteBook بدنهٔ بهتر و امکانات سازمانی بیشتری دارد؛ برای کار اداری روزمره هر دو کافی‌اند.')])
    d.update(kw)
    return d


MODELS += [
    probook('hp-probook-450-g9', '450 G9', 120, 'Intel Core i5 نسل ۱۲', 'نسل ۱۲', '۱۰ هسته', 105,
            cpu_facts=['پردازندهٔ Core i5 نسل دوازدهم اینتل (Alder Lake)', 'معماری ترکیبی با هسته‌های قدرتمند و کم‌مصرف', 'گرافیک داخلی Intel Iris Xe'],
            gpu='Intel Iris Xe', gpu_text=GPU_IRIS,
            intro='HP ProBook 450 G9 لپ‌تاپ ۱۵٫۶ اینچی HP با پردازندهٔ Core i5 نسل دوازدهم و گرافیک Iris Xe است؛ انتخابی به‌روز و اقتصادی برای کار اداری و حسابداری.'),
    probook('hp-probook-450-g10', '450 G10', 128, 'Intel Core i5 نسل ۱۳', 'نسل ۱۳', '۱۰ هسته', 113,
            cpu_facts=['پردازندهٔ Core i5 نسل سیزدهم اینتل (Raptor Lake)', 'معماری ترکیبی با هسته‌های قدرتمند و کم‌مصرف', 'گرافیک داخلی Intel Iris Xe'],
            gpu='Intel Iris Xe', gpu_text=GPU_IRIS,
            intro='HP ProBook 450 G10 جدیدترین ProBook این فهرست است: ۱۵٫۶ اینچ، پردازندهٔ Core i5 نسل سیزدهم و گرافیک Iris Xe برای کار اداری و حسابداری.'),
    probook('hp-probook-455-g9', '455 G9', 114, 'AMD Ryzen 7', 'Ryzen 5000', '۸ هسته', 99,
            cpu_facts=['پردازندهٔ AMD Ryzen 7 با ۸ هسته', 'گرافیک داخلی Radeon Vega'],
            gpu='AMD Radeon Vega', gpu_text='گرافیک یکپارچهٔ Radeon Vega برای کار اداری، پخش ویدئو و ویرایش سبک کافی است.',
            intro='HP ProBook 455 G9 نسخهٔ AMD سری ۴۵۰ است؛ ۱۵٫۶ اینچ با پردازندهٔ Ryzen 7 و ۸ هسته برای کار با چند برنامهٔ هم‌زمان.'),
    probook('hp-probook-450-g7', '450 G7', 105, 'Intel Core i5 نسل ۱۰', 'نسل ۱۰', '۴ هسته', 90, os='ویندوز ۱۰', os_text=TEXT_WIN10,
            cpu_facts=['پردازندهٔ Core i5 نسل دهم اینتل (Comet Lake) سری U', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel UHD'],
            gpu='Intel UHD Graphics', gpu_text=GPU_UHD,
            intro='HP ProBook 450 G7 لپ‌تاپ ۱۵٫۶ اینچی اقتصادی HP با پردازندهٔ Core i5 نسل دهم برای حسابداری، آموزش و کار اداری است.'),
    probook('hp-probook-450-g7-i7', '450 G7', 114, 'Intel Core i7 نسل ۱۰', 'نسل ۱۰', '۴ هسته', 99, os='ویندوز ۱۰', os_text=TEXT_WIN10,
            title='لپ تاپ استوک HP ProBook 450 G7 | Core i7 | گرافیک مجزا', photo='hp-probook-450-g7',
            seo_lead='لپ تاپ استوک HP ProBook 450 G7 (Core i7، گرافیک مجزا)', focus='لپ تاپ استوک HP ProBook 450 G7 Core i7',
            cpu_facts=['پردازندهٔ Core i7 نسل دهم اینتل (Comet Lake) سری U', '۴ هسته و ۸ رشتهٔ پردازشی', 'کارت گرافیک مجزای NVIDIA با ۲ گیگابایت حافظه'],
            gpu_type='مجزا (Dedicated)', gpu='NVIDIA GeForce', vram='2GB', gpu_text=GPU_MX,
            intro='نسخهٔ Core i7 مدل HP ProBook 450 G7 با کارت گرافیک مجزای ۲ گیگابایتی؛ برای کسی که علاوه بر کار اداری، ویرایش عکس سبک یا گرافیک ساده هم دارد.'),
    probook('hp-probook-440-g7', '440 G7', 91, 'Intel Core i5 نسل ۱۰', 'نسل ۱۰', '۴ هسته', 76, os='ویندوز ۱۰', os_text=TEXT_WIN10,
            size='۱۴ اینچ', size_text='۱۴ اینچ', keyboard=None, display_text=DISPLAY_14,
            cpu_facts=['پردازندهٔ Core i5 نسل دهم اینتل (Comet Lake) سری U', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel UHD'],
            gpu='Intel UHD Graphics', gpu_text=GPU_UHD,
            intro='HP ProBook 440 G7 لپ‌تاپ ۱۴ اینچی اقتصادی و سبک‌تر از ۴۵۰ است؛ با پردازندهٔ Core i5 نسل دهم برای کار اداری و حمل راحت‌تر.'),
]

MODELS += [
    hp('EliteBook', key='hp-elitebook-830-g5', photo='hp-elitebook-830-g5', name_en='HP EliteBook 830 G5', title='لپ تاپ استوک HP EliteBook 830 G5',
       supplier=76, market=None, price=91, status='publish', color='نقره‌ای', body='آلومینیوم', os='ویندوز ۱۱', os_text=TEXT_WIN11,
       cpu_term='Intel Core i7 نسل ۸', cpu_gen='نسل ۸', cores='۴ هسته', cpu_title='Core i7 نسل ۸',
       cpu_facts=['پردازندهٔ Core i7 نسل هشتم اینتل (Kaby Lake Refresh) سری U', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel UHD 620'],
       gpu='Intel UHD Graphics', size='۱۳ اینچ', size_text='۱۳٫۳ اینچ', resolution=None, ram_upgrade='تا ۳۲GB',
       ports=['USB-C', 'USB-A 3.0', 'HDMI', 'Jack صدا'], ports_text=['درگاه USB-C', 'درگاه‌های USB-A', 'خروجی HDMI', 'جک صدا'],
       device_types=['اداری/دانشجویی', 'اولترابوک'],
       intro='HP EliteBook 830 G5 لپ‌تاپ ۱۳٫۳ اینچی کوچک و سبک EliteBook با بدنهٔ آلومینیومی و پردازندهٔ Core i7 نسل هشتم است؛ مناسب کسی که قابل‌حمل‌بودن برایش مهم است.',
       display_text='نمایشگر ۱۳٫۳ اینچی جمع‌وجور، دستگاه را سبک و قابل حمل نگه می‌دارد؛ برای کار طولانی با اکسل صفحه کمی کوچک‌تر از مدل‌های ۱۵ اینچی است.',
       gpu_text=GPU_UHD, design_text='بدنهٔ آلومینیومی و کوچک سری EliteBook با ظاهر حرفه‌ای.',
       ram_text=RAM_TEXT_UP, suits=['کسی که لپ‌تاپ سبک برای سفر و جلسه می‌خواهد', 'کار اداری و جلسات آنلاین', 'دانشجو'], not_for=NOT_GAMING,
       faq=[('اندازهٔ صفحه ۸۳۰ G5 چقدر است؟', '۱۳٫۳ اینچ؛ جمع‌وجورتر از مدل‌های ۱۴ و ۱۵٫۶ اینچی.')]),
]


def zbook(name, key, cpu, gen, cores, gpu, supplier, price, **kw):
    d = dict(WS, brand='HP', family='ZBook', key=key, photo=key, name_en='HP ZBook ' + name, title='لپ تاپ استوک HP ZBook ' + name,
             supplier=supplier, market=None, price=price, status='publish', color='خاکستری', size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution=None,
             cpu_term=cpu, cpu_gen=gen, cores=cores, cpu_title=cpu.replace('Intel ', ''),
             cpu_facts=[f'پردازندهٔ {cpu.replace("Intel ", "")}', f'{cores} و رشته‌های پردازشی هم‌زمان'],
             gpu_type='مجزا (Dedicated)', gpu=gpu, vram='4GB', keyboard='دارای نامبرپد', ram_type='DDR4', ram_slots='۲ اسلات', ram_upgrade='تا ۶۴GB',
             ports=['Thunderbolt 4', 'USB-A 3.0', 'HDMI', 'Jack صدا'], ports_text=['درگاه USB-C (Thunderbolt)', 'درگاه‌های USB-A', 'خروجی HDMI', 'جک صدا'],
             display_text='نمایشگر ۱۵٫۶ اینچی؛ رزولوشن و لمسی‌بودن به پیکربندی هر دستگاه بستگی دارد و برای مشخصات دقیق همین دستگاه با ما تماس بگیرید.',
             gpu_text=f'کارت گرافیک حرفه‌ای {gpu} با ۴ گیگابایت حافظه برای CAD، مدل‌سازی سه‌بعدی و تدوین مناسب است.',
             design_text='بدنهٔ مقاوم سری ZBook، ورک‌استیشن قابل حمل HP.',
             ram_text='رم ۱۶ گیگابایت DDR4 در اسلات‌های SODIMM قرار دارد و قابل ارتقاست. حافظهٔ SSD ۵۱۲ گیگابایتی هم هنگام سفارش به ۱ ترابایت قابل تغییر است.',
             os_text=TEXT_WIN11,
             faq=[('گواهی ISV یعنی چه؟', ISV)])
    d.update(kw)
    return d


MODELS += [
    zbook('Power G7', 'hp-zbook-power-g7', 'Intel Core i7 نسل ۱۰ (سری H)', 'نسل ۱۰', '۶ هسته', 'NVIDIA Quadro T2000', 165, 180,
          intro='HP ZBook Power G7 ورک‌استیشن ۱۵٫۶ اینچی اقتصادی HP با پردازندهٔ ۶ هسته‌ای سری H و کارت گرافیک حرفه‌ای Quadro T2000 است.'),
    zbook('Power G9', 'hp-zbook-power-g9', 'Intel Core i7 نسل ۱۲ (سری H)', 'نسل ۱۲', '۱۲ هسته', 'NVIDIA RTX A1000', 215, 230,
          intro='HP ZBook Power G9 ورک‌استیشن نسل دوازدهم با پردازندهٔ سری H و کارت گرافیک حرفه‌ای RTX A1000 برای CAD و رندر متوسط است.'),
    zbook('Firefly G7', 'hp-zbook-firefly-g7', 'Intel Core i7 نسل ۱۰ (سری U)', 'نسل ۱۰', '۴ هسته', 'NVIDIA Quadro P520', 165, 180,
          intro='HP ZBook Firefly G7 ورک‌استیشن سبک و جمع‌وجور HP با گرافیک حرفه‌ای Quadro P520 است؛ برای طراحی سبک و CAD دوبعدی در بدنه‌ای قابل‌حمل.',
          gpu_text='کارت گرافیک حرفه‌ای Quadro P520 با ۴ گیگابایت حافظه برای CAD دوبعدی و مدل‌سازی سبک مناسب است؛ برای رندر سنگین توصیه نمی‌شود.'),
    zbook('Firefly G8', 'hp-zbook-firefly-g8', 'Intel Core i7 نسل ۱۱', 'نسل ۱۱', '۴ هسته', 'NVIDIA T500', 175, 190,
          intro='HP ZBook Firefly G8 ورک‌استیشن سبک نسل یازدهم با گرافیک حرفه‌ای T500 برای طراحی سبک و CAD در بدنه‌ای قابل‌حمل است.',
          gpu_text='کارت گرافیک حرفه‌ای NVIDIA T500 با ۴ گیگابایت حافظه برای CAD و مدل‌سازی سبک مناسب است.'),
    zbook('Fury G7', 'hp-zbook-fury-g7', 'Intel Core i7 نسل ۱۰ (سری H)', 'نسل ۱۰', '۶ هسته', 'NVIDIA Quadro T2000', 170, 185,
          intro='HP ZBook Fury G7 ورک‌استیشن قدرتمند HP با پردازندهٔ ۶ هسته‌ای سری H و گرافیک حرفه‌ای Quadro T2000 برای CAD و رندر است.'),
    zbook('Fury G8', 'hp-zbook-fury-g8', 'Intel Core i7 نسل ۱۱ (سری H)', 'نسل ۱۱', '۸ هسته', 'NVIDIA T1200', 180, 195,
          gpu_options=[('NVIDIA T1200', 0), ('NVIDIA RTX A2000', 5_000_000)],
          gpu_text='کارت گرافیک حرفه‌ای NVIDIA (T1200 یا RTX A2000، هر دو با ۴ گیگابایت حافظه) برای CAD، رندر و تدوین حرفه‌ای مناسب است؛ نسخهٔ RTX A2000 از ری‌تریسینگ سخت‌افزاری هم پشتیبانی می‌کند.',
          intro='HP ZBook Fury G8 قدرتمندترین ZBook این فهرست است: پردازندهٔ ۸ هسته‌ای Core i7 سری H و گرافیک حرفه‌ای که می‌توانید بین T1200 و RTX A2000 انتخاب کنید.'),
]
