"""
Batch 2026-12-14 from the ECG list (گروه کامپیوتری ابراهیم‌زاده).

Already on the shop and priced above ECG + 15M, so unchanged: ProBook x360
435 G8, EliteBook 830 G8, EliteBook x360 1040 G7, ThinkPad T470s, Surface
Laptop 3 (draft, waiting for a photo).

New: ProBook 455 G7, three iPads, Zebra ET51, Surface Pro 6.
Laptops: ECG + 15M (owner's rule). Tablets are low-value, so ECG + ~10–12M,
kept near the Torob range (iPad 6 ≈ 34.5, iPad 8 ≈ 32.5, ET51 21–28.5).
The list says «9.7"» for all iPads; A2197/A2270 are 10.2" machines.
"""
import models_2026_12_06 as _a
from batch_1206_lenovo_hp import probook, PORTS_STD, PORTS_STD_T  # noqa: F401
from models_2026_12_06 import TEXT_WIN11, NOT_GAMING, RAM_TEXT_UP, OFFICE_SUITS, DISPLAY_15

SUPPLIER_NAME = 'ECG'
RAM2, RAM3, RAM4 = '۲ گیگابایت', '۳ گیگابایت', '۴ گیگابایت'
NO_ADAPTER = ' این دستگاه بدون آداپتور شارژ عرضه می‌شود.'

TABLET = dict(
    kind='tablet', kw='تبلت استوک', noun='تبلت', category='تبلت', storage_label='حافظه',
    ram_options=None, ssd_options=None, storage_type='eMMC/Flash', gpu_type=None, gpu=None, vram=None,
    touch='دارد', weight=None, weight_text=None, body=None, keyboard=None, fingerprint=None,
    webcam='دارد', color=None, wallpaper='mac', screen_ratio=(4, 3), device_types=['تبلت'],
    status='publish', market=None,
    ram_type=None, ram_slots=None, ram_upgrade='غیرقابل ارتقا (لحیم‌شده)', panel=None,
    ram_text='رم و حافظهٔ تبلت روی برد قرار دارد و قابل ارتقا نیست؛ پیکربندی مشخص‌شده همان چیزی است که دریافت می‌کنید.',
    gpu_text='پردازندهٔ گرافیکی در همان تراشهٔ اصلی قرار دارد و برای ویدئو، اپلیکیشن‌ها و بازی‌های معمولی کافی است؛ برای بازی‌های بسیار سنگین طراحی نشده است.',
    not_for='کارهای سنگین حرفه‌ای مانند تدوین و رندر',
)

MODELS = [
    probook('hp-probook-455-g7', '455 G7', 88, 'AMD Ryzen 5 4500U', 'Ryzen 4000', '۶ هسته', 73,
            cpu_facts=['پردازندهٔ AMD Ryzen 5 4500U با ۶ هسته و ۶ رشته', 'گرافیک داخلی Radeon Vega', 'سری Ryzen 4000 با پشتیبانی رسمی از ویندوز ۱۱'],
            gpu='AMD Radeon Vega', gpu_text='گرافیک یکپارچهٔ Radeon Vega برای کار اداری، پخش ویدئو و ویرایش عکس سبک کافی است؛ برای بازی‌های سنگین طراحی نشده است.',
            ports=['USB-A 3.0', 'USB-C', 'HDMI', 'RJ45', 'Jack صدا'], ports_text=['درگاه‌های USB-A', 'درگاه USB-C', 'خروجی HDMI', 'پورت شبکهٔ RJ45', 'جک صدا'],
            resolution='FHD (1920×1080)',
            intro='HP ProBook 455 G7 نسخهٔ AMD از سری ۴۵۰ است؛ نمایشگر ۱۵٫۶ اینچی Full HD، پردازندهٔ ۶ هسته‌ای Ryzen 5 4500U، رم ۸ گیگابایت و SSD ۲۵۶ گیگابایت. با پورت شبکه و نامبرپد برای حسابداری و کار اداری مناسب است.'),

    dict(TABLET, key='apple-ipad-6-a1893', photo='apple-ipad-6-a1893', brand='Apple', family='iPad',
         name_en='Apple iPad 6th Gen A1893', title='تبلت استوک اپل iPad نسل ۶ مدل A1893 | ۳۲ گیگابایت',
         focus='تبلت استوک iPad نسل 6', seo_lead='تبلت استوک اپل iPad نسل ۶ (A1893)',
         price=34, supplier=22, ram=RAM2, ssd='32GB',
         cpu_term='Apple A10 Fusion', cpu_gen=None, cores=None, cpu_title='Apple A10 Fusion',
         cpu_facts=['تراشهٔ Apple A10 Fusion', 'مدل Wi-Fi (بدون سیم‌کارت)'],
         size='۹٫۷ اینچ', size_text='۹٫۷ اینچ', resolution='Retina (2048×1536)', os='iPadOS',
         ports=['Lightning', 'Jack صدا'], ports_text=['درگاه Lightning برای شارژ و اتصال', 'جک صدا ۳٫۵ میلی‌متری'],
         intro='iPad نسل ششم (A1893) تبلت ۹٫۷ اینچی اپل با تراشهٔ A10 Fusion، رم ۲ گیگابایت و ۳۲ گیگابایت حافظه است؛ برای وب‌گردی، تماشای فیلم، مطالعه و آموزش کودکان و دانش‌آموزان یک تبلت ساده و مطمئن.' + NO_ADAPTER,
         display_text='نمایشگر Retina ۹٫۷ اینچی با رزولوشن ۲۰۴۸×۱۵۳۶ تصویری شفاف برای مطالعه و تماشای فیلم می‌دهد.',
         design_title='طراحی و ساخت', design_text='بدنهٔ آلومینیومی سبک با حسگر اثر انگشت Touch ID روی دکمهٔ هوم و پشتیبانی از Apple Pencil نسل اول.',
         os_text='iPadOS روی این دستگاه نصب می‌شود؛ این مدل فقط تا نسخه‌های مشخصی از iPadOS به‌روزرسانی می‌شود و برای اپلیکیشن‌های روزمره کافی است.',
         suits=['دانش‌آموز و کودک برای کلاس آنلاین و بازی‌های ساده', 'مطالعه، تماشای فیلم و وب‌گردی', 'کسی که تبلت ارزان اپل می‌خواهد'],
         faq=[('این تبلت سیم‌کارت می‌خورد؟', 'مدل A1893 فقط Wi-Fi دارد و سیم‌کارت نمی‌خورد.')]),
    dict(TABLET, key='apple-ipad-7-a2197', photo='apple-ipad-7-a2197', brand='Apple', family='iPad',
         name_en='Apple iPad 7th Gen A2197', title='تبلت استوک اپل iPad نسل ۷ مدل A2197 | ۳۲ گیگابایت',
         focus='تبلت استوک iPad نسل 7', seo_lead='تبلت استوک اپل iPad نسل ۷ (A2197)',
         price=35, supplier=23, ram=RAM3, ssd='32GB',
         cpu_term='Apple A10 Fusion', cpu_gen=None, cores=None, cpu_title='Apple A10 Fusion',
         cpu_facts=['تراشهٔ Apple A10 Fusion', 'مدل Wi-Fi (بدون سیم‌کارت)'],
         size='۱۰٫۲ اینچ', size_text='۱۰٫۲ اینچ', resolution='Retina (2160×1620)', os='iPadOS',
         ports=['Lightning', 'Jack صدا'], ports_text=['درگاه Lightning برای شارژ و اتصال', 'جک صدا ۳٫۵ میلی‌متری'],
         intro='iPad نسل هفتم (A2197) تبلت ۱۰٫۲ اینچی اپل با تراشهٔ A10 Fusion، رم ۳ گیگابایت و ۳۲ گیگابایت حافظه است؛ صفحهٔ کمی بزرگ‌تر از نسل ششم برای وب‌گردی، مطالعه و تماشای فیلم.' + NO_ADAPTER,
         display_text='نمایشگر Retina ۱۰٫۲ اینچی با رزولوشن ۲۱۶۰×۱۶۲۰ فضای بیشتری نسبت به نسل قبل برای مطالعه و تماشای فیلم دارد.',
         design_title='طراحی و ساخت', design_text='بدنهٔ آلومینیومی سبک با Touch ID روی دکمهٔ هوم؛ از Apple Pencil نسل اول و Smart Keyboard پشتیبانی می‌کند.',
         os_text='iPadOS روی این دستگاه نصب می‌شود؛ این مدل فقط تا نسخه‌های مشخصی از iPadOS به‌روزرسانی می‌شود و برای اپلیکیشن‌های روزمره کافی است.',
         suits=['دانش‌آموز و کودک برای کلاس آنلاین', 'مطالعه، تماشای فیلم و وب‌گردی', 'کسی که تبلت ارزان اپل با صفحهٔ بزرگ‌تر می‌خواهد'],
         faq=[('این تبلت سیم‌کارت می‌خورد؟', 'مدل A2197 فقط Wi-Fi دارد و سیم‌کارت نمی‌خورد.')]),
    dict(TABLET, key='apple-ipad-8-a2270', photo='apple-ipad-8-a2270', brand='Apple', family='iPad',
         name_en='Apple iPad 8th Gen A2270', title='تبلت استوک اپل iPad نسل ۸ مدل A2270 | ۳۲ گیگابایت',
         focus='تبلت استوک iPad نسل 8', seo_lead='تبلت استوک اپل iPad نسل ۸ (A2270)',
         price=36, supplier=24, ram=RAM3, ssd='32GB',
         cpu_term='Apple A12 Bionic', cpu_gen=None, cores=None, cpu_title='Apple A12 Bionic',
         cpu_facts=['تراشهٔ Apple A12 Bionic با موتور عصبی Neural Engine', 'مدل Wi-Fi (بدون سیم‌کارت)'],
         size='۱۰٫۲ اینچ', size_text='۱۰٫۲ اینچ', resolution='Retina (2160×1620)', os='iPadOS',
         ports=['Lightning', 'Jack صدا'], ports_text=['درگاه Lightning برای شارژ و اتصال', 'جک صدا ۳٫۵ میلی‌متری'],
         intro='iPad نسل هشتم (A2270) جدیدترین تبلت این گروه است: نمایشگر ۱۰٫۲ اینچی، تراشهٔ A12 Bionic، رم ۳ گیگابایت و ۳۲ گیگابایت حافظه. تراشهٔ قوی‌تر آن نسبت به نسل‌های قبل در اجرای اپلیکیشن‌ها و چندوظیفگی روان‌تر است.' + NO_ADAPTER,
         display_text='نمایشگر Retina ۱۰٫۲ اینچی با رزولوشن ۲۱۶۰×۱۶۲۰ برای مطالعه، آموزش و تماشای فیلم مناسب است.',
         design_title='طراحی و ساخت', design_text='بدنهٔ آلومینیومی سبک با Touch ID روی دکمهٔ هوم؛ از Apple Pencil نسل اول و Smart Keyboard پشتیبانی می‌کند.',
         os_text='iPadOS روی این دستگاه نصب می‌شود و تراشهٔ A12 این مدل را برای نسخه‌های جدیدتر iPadOS هم سازگار نگه می‌دارد.',
         suits=['دانش‌آموز و دانشجو برای کلاس آنلاین و یادداشت‌برداری', 'مطالعه، تماشای فیلم و وب‌گردی', 'کسی که تبلت اقتصادی و روان اپل می‌خواهد'],
         faq=[('این تبلت سیم‌کارت می‌خورد؟', 'مدل A2270 فقط Wi-Fi دارد و سیم‌کارت نمی‌خورد.')]),

    dict(TABLET, key='zebra-et51', photo='zebra-et51', brand='Zebra', family='ET51',
         name_en='Zebra ET51', title='تبلت استوک Zebra ET51 | اندروید ۱۴ | ۱۰٫۱ اینچ',
         focus='تبلت استوک Zebra ET51', seo_lead='تبلت استوک Zebra ET51 (۱۰٫۱ اینچ)',
         price=29, supplier=20, ram=RAM4, ssd='32GB', body='پلاستیک مقاوم', screen_ratio=(16, 10), wallpaper='win',
         cpu_term='Qualcomm Snapdragon 660', cpu_gen=None, cores='۸ هسته', cpu_title='Snapdragon 660',
         cpu_facts=['پردازندهٔ Qualcomm Snapdragon 660 هشت‌هسته‌ای', 'تبلت سازمانی با اندروید ۱۴'],
         size='۱۰٫۱ اینچ', size_text='۱۰٫۱ اینچ', resolution=None, os='Android 14',
         ports=['USB-C'], ports_text=['درگاه USB-C', 'اسلات کارت microSD برای افزایش حافظه'],
         intro='Zebra ET51 تبلت سازمانی ۱۰٫۱ اینچی زبرا با اندروید ۱۴، پردازندهٔ Snapdragon 660، رم ۴ گیگابایت و ۳۲ گیگابایت حافظه است؛ دستگاهی مقاوم‌تر از تبلت‌های خانگی که در انبارداری، فروش میدانی و خدمات بیشتر استفاده می‌شود.' + NO_ADAPTER,
         display_text='نمایشگر لمسی ۱۰٫۱ اینچی با نور کافی برای کار در محیط‌های روشن و استفادهٔ حرفه‌ای.',
         design_title='طراحی و ساخت', design_text='بدنهٔ مقاوم و ضدضربهٔ سازمانی؛ برای استفادهٔ طولانی و کار میدانی ساخته شده است.',
         os_text='اندروید ۱۴ روی این دستگاه نصب است و برای اپلیکیشن‌های سازمانی، انبارداری و فروش مناسب است.',
         suits=['انبارداری، فروشگاه و خدمات میدانی', 'اپلیکیشن‌های سازمانی و نرم‌افزارهای اندرویدی', 'کسی که تبلت مقاوم‌تر از مدل‌های خانگی می‌خواهد'],
         faq=[('Zebra ET51 برای چه کاری مناسب است؟', 'تبلت سازمانی برای انبارداری، فروش میدانی و اپلیکیشن‌های اندرویدی کسب‌وکار است.')]),

    dict(key='microsoft-surface-pro-6', photo='microsoft-surface-pro-6', brand='Microsoft', family='Surface',
         kind='laptop', status='draft', market=None, supplier=74, price=89,  # no clean official photo yet
         name_en='Microsoft Surface Pro 6', title='تبلت استوک Microsoft Surface Pro 6',
         kw='تبلت استوک', noun='تبلت', category='لپ‌تاپ',
         ram=_a.RAM8, ram_options=None, ssd=_a.SSD256, ssd_options=None,
         cpu_term='Intel Core i5-8350U', cpu_gen='نسل ۸', cores='۴ هسته', cpu_title='Core i5 نسل ۸',
         cpu_facts=['پردازندهٔ Core i5 نسل هشتم اینتل سری U', '۴ هسته و ۸ رشتهٔ پردازشی', 'گرافیک داخلی Intel UHD 620'],
         ram_type='LPDDR3', ram_slots='Onboard', ram_upgrade='غیرقابل ارتقا (لحیم‌شده)', storage_type='SSD NVMe',
         gpu_type='یکپارچه (Integrated)', gpu='Intel UHD Graphics 620', vram=None,
         size='۱۲ اینچ', size_text='۱۲٫۳ اینچ', resolution='PixelSense (2736×1824)', panel=None, touch='دارد',
         weight=None, weight_text=None, body='منیزیم', keyboard=None, fingerprint=None, webcam='دارد HD',
         os='ویندوز ۱۱', color=None, wallpaper='win', screen_ratio=(3, 2), device_types=['تبلت و لپ‌تاپ ۲ در ۱'],
         ports=['USB-A 3.0', 'Mini DisplayPort', 'Jack صدا'], ports_text=['درگاه USB-A 3.0', 'خروجی Mini DisplayPort', 'درگاه Surface Connect برای شارژ', 'جک صدا'],
         intro='Microsoft Surface Pro 6 تبلت ویندوزی ۲ در ۱ مایکروسافت با نمایشگر لمسی ۱۲٫۳ اینچی PixelSense، پردازندهٔ Core i5 نسل هشتم، رم ۸ گیگابایت و SSD ۲۵۶ گیگابایت است؛ هم مثل تبلت لمسی کار می‌کند و هم با پایهٔ تاشونده و ویندوز کامل، جای یک لپ‌تاپ سبک را می‌گیرد.' + NO_ADAPTER,
         display_text='نمایشگر لمسی ۱۲٫۳ اینچی PixelSense با رزولوشن ۲۷۳۶×۱۸۲۴ و نسبت ۳:۲ برای مطالعه، نوشتن و کار با اسناد بسیار مناسب است.',
         gpu_text='گرافیک داخلی Intel UHD 620 برای کار اداری، پخش ویدئو و ویرایش عکس سبک کافی است.',
         design_title='طراحی و ساخت', design_text='بدنهٔ باریک و سبک با پایهٔ تاشوی پشتی؛ دوربین جلو و عقب دارد و برای حمل و کار در هر جا آماده است.',
         ram_text='رم ۸ گیگابایت LPDDR3 و SSD روی دستگاه قرار دارد و قابل ارتقا نیست؛ این مقدار برای ویندوز و آفیس کافی است.',
         os_text='ویندوز ۱۱ روی این دستگاه نصب می‌شود.',
         suits=['کسی که تبلت ویندوزی با امکان کار اداری می‌خواهد', 'دانشجو برای یادداشت‌برداری و مطالعه', 'سفر و جلسات'],
         not_for='بازی و نرم‌افزارهای سنگین',
         faq=[('Surface Pro 6 کیبورد دارد؟', 'کیبورد Type Cover و قلم جدا فروخته می‌شوند و جزو این دستگاه نیستند مگر در توضیحات ذکر شود؛ پیش از خرید بپرسید.')]),
]

PRICE_UPDATES = []
