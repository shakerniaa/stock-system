"""
Batch 2026-12-03: devices from the supplier channel t.me/keyhanlaptop
(stock list of 2026-12-02) that were not on the site yet.

Pricing rule from the owner: supplier price + 15–20M, but never above the
lowest Torob price for the same model and config. `supplier` and `market`
(million toman) are kept here so the choice can be checked later.
Where the two conditions conflict: the owner chose to list everything from
the 12-02 stock post, so low-margin ones are published at the market cap;
the two whose market price is below the supplier's (840 G7, Precision
5570) are drafts at supplier + 15M until the owner decides.
"""

from models import RAM8, RAM16, SSD256, SSD512, SSD1T  # noqa: F401

WIN = 'win'

COMMON_14 = dict(
    ram=RAM8, ram_options=[RAM8, RAM16], ssd=SSD256, ssd_options=[SSD256, SSD512, SSD1T],
    ram_type='DDR4', ram_slots='۲ اسلات', storage_type='SSD NVMe', storage_text='حافظهٔ SSD NVMe',
    gpu_type='یکپارچه (Integrated)', gpu='Intel Iris Xe', vram=None,
    size='۱۴ اینچ', size_text='۱۴ اینچ', resolution='FHD (1920×1080)', panel=None, touch='ندارد',
    body=None, keyboard=None, fingerprint=None, webcam='دارد HD', os='ویندوز ۱۱',
    wallpaper=WIN, screen_ratio=(16, 9),
)

MODELS = [
    dict(
        COMMON_14,
        key='dell-latitude-5430', photo='dell-latitude-5430', brand='Dell', family='Latitude',
        name_en='Dell Latitude 5430', title='لپ تاپ استوک Dell Latitude 5430',
        supplier=79.22, market=105, price=99, status='publish',
        cpu_term='Intel Core i5-1245U', cpu_gen='نسل ۱۲', cores='۱۰ هسته',
        cpu_title='Core i5-1245U', cpu_facts=['۱۰ هسته (۲ هستهٔ قدرتمند + ۸ هستهٔ کم‌مصرف) و ۱۲ رشتهٔ پردازشی', 'فرکانس توربو تا ۴٫۴ گیگاهرتز', 'معماری Alder Lake (نسل دوازدهم اینتل)', 'سری vPro با امکانات امنیتی سازمانی'],
        ram_upgrade='تا ۶۴GB', weight='۱٫۴ کیلوگرم', weight_text='حدود ۱٫۴ کیلوگرم', color='خاکستری',
        device_types=['اداری/دانشجویی', 'حسابداری'],
        ports=['Thunderbolt 4', 'USB-A 3.0', 'HDMI', 'RJ45', 'Jack صدا'],
        ports_text=['۲ درگاه Thunderbolt 4 (USB-C) برای شارژ، مانیتور و داک', '۲ درگاه USB-A', 'خروجی HDMI', 'پورت شبکهٔ RJ45', 'جک صدا'],
        intro='Dell Latitude 5430 از لپ‌تاپ‌های تجاری نسل جدید دل است که با پردازندهٔ Core i5 نسل دوازدهم (۱۰ هسته‌ای)، Thunderbolt 4 و پورت شبکه، هم سریع است و هم همهٔ نیازهای یک محیط کاری را پوشش می‌دهد. سری Latitude 5000 به دوام و کیبورد خوب معروف است و برای کار روزانه در اداره، شرکت و دانشگاه ساخته شده.',
        display_text='نمایشگر ۱۴ اینچی Full HD اندازهٔ استاندارد کار حرفه‌ای است؛ برای اکسل، کدنویسی و کار با دو پنجرهٔ کنار هم جای کافی دارد و بدنه را قابل حمل نگه می‌دارد.',
        gpu_text='گرافیک یکپارچهٔ Intel Iris Xe برای ویرایش عکس، تدوین سبک، طراحی دوبعدی و جلسات آنلاین کافی است.',
        design_text='بدنهٔ محکم سری Latitude با وزن حدود ۱٫۴ کیلوگرم، کیبورد راحت و دوربین با درپوش حریم خصوصی، این مدل را برای استفادهٔ طولانی در محیط کار آماده کرده است.',
        ram_text='رم ۸ گیگابایت DDR4 در دو اسلات تا ۶۴ گیگابایت قابل ارتقاست و نسخهٔ ۱۶ گیگابایتی را می‌توانید هنگام سفارش انتخاب کنید. حافظهٔ NVMe با ظرفیت ۲۵۶ گیگابایت هم به ۵۱۲ گیگابایت یا ۱ ترابایت قابل تغییر است.',
        os_text='ویندوز ۱۱ روی این دستگاه نصب می‌شود.',
        suits=['کارمندان و مدیران برای کار روزانه و جلسات آنلاین', 'حسابداری و کار با نرم‌افزارهای مالی', 'دانشجو برای پروژه و برنامه‌نویسی'],
        not_for='بازی‌های سنگین و نرم‌افزارهای سه‌بعدی حرفه‌ای',
        faq=[
            ('Core i5-1245U چند هسته دارد؟', '۱۰ هسته: ۲ هستهٔ پرقدرت برای کارهای سنگین و ۸ هستهٔ کم‌مصرف برای کارهای پس‌زمینه، با ۱۲ رشتهٔ پردازشی.'),
            ('رم Latitude 5430 قابل ارتقاست؟', 'بله؛ دو اسلات رم DDR4 دارد و تا ۶۴ گیگابایت ارتقا می‌یابد.'),
        ],
    ),
    dict(
        COMMON_14,
        key='dell-latitude-5440', photo='dell-latitude-5440', brand='Dell', family='Latitude',
        name_en='Dell Latitude 5440', title='لپ تاپ استوک Dell Latitude 5440',
        supplier=98.53, market=122, price=118, status='publish',
        cpu_term='Intel Core i5-1345U', cpu_gen='نسل ۱۳', cores='۱۰ هسته',
        cpu_title='Core i5-1345U', cpu_facts=['۱۰ هسته (۲ هستهٔ قدرتمند + ۸ هستهٔ کم‌مصرف) و ۱۲ رشتهٔ پردازشی', 'فرکانس توربو تا ۴٫۷ گیگاهرتز', 'معماری Raptor Lake (نسل سیزدهم اینتل)', 'سری vPro با امکانات امنیتی سازمانی'],
        ram_upgrade='تا ۶۴GB', weight='۱٫۴ کیلوگرم', weight_text='حدود ۱٫۴ کیلوگرم', color='خاکستری',
        device_types=['اداری/دانشجویی', 'حسابداری'],
        ports=['Thunderbolt 4', 'USB-A 3.0', 'HDMI', 'RJ45', 'Jack صدا'],
        ports_text=['۲ درگاه Thunderbolt 4 (USB-C) برای شارژ، مانیتور و داک', '۲ درگاه USB-A', 'خروجی HDMI', 'پورت شبکهٔ RJ45', 'جک صدا'],
        intro='Dell Latitude 5440 یکی از جدیدترین لپ‌تاپ‌های تجاری استوکِ بازار است: پردازندهٔ Core i5 نسل سیزدهم با ۱۰ هسته، Thunderbolt 4، پورت شبکه و کیفیت ساخت سری Latitude. اگر لپ‌تاپ استوکی می‌خواهید که تا سال‌ها از نظر سخت‌افزار و پشتیبانی ویندوز به‌روز بماند، این مدل انتخاب مطمئنی است.',
        display_text='نمایشگر ۱۴ اینچی Full HD با حاشیه‌های باریک، فضای کافی برای کار روزانه و قابلیت حمل را با هم فراهم می‌کند.',
        gpu_text='گرافیک یکپارچهٔ Intel Iris Xe برای ویرایش عکس، تدوین سبک، طراحی دوبعدی و جلسات آنلاین کافی است.',
        design_text='بدنهٔ مقاوم سری Latitude با وزن حدود ۱٫۴ کیلوگرم، کیبورد راحت، دوربین با درپوش حریم خصوصی و طراحی رسمی، این مدل را برای کار روزانه آماده کرده است.',
        ram_text='رم ۸ گیگابایت DDR4 در دو اسلات تا ۶۴ گیگابایت قابل ارتقاست و نسخهٔ ۱۶ گیگابایتی را می‌توانید هنگام سفارش انتخاب کنید. حافظهٔ NVMe با ظرفیت ۲۵۶ گیگابایت هم به ۵۱۲ گیگابایت یا ۱ ترابایت قابل تغییر است.',
        os_text='ویندوز ۱۱ روی این دستگاه نصب می‌شود.',
        suits=['کسانی که جدیدترین نسل لپ‌تاپ تجاری را با قیمت استوک می‌خواهند', 'برنامه‌نویسی، کار با چند برنامهٔ هم‌زمان و جلسات آنلاین', 'حسابداری و کار اداری سنگین'],
        not_for='بازی‌های سنگین و نرم‌افزارهای سه‌بعدی حرفه‌ای',
        faq=[
            ('فرق Latitude 5440 با 5430 چیست؟', '5440 پردازندهٔ نسل سیزدهم (Raptor Lake) با فرکانس توربوی بالاتری دارد؛ طراحی و پورت‌ها تقریباً مشابه‌اند.'),
            ('رم این لپ‌تاپ قابل ارتقاست؟', 'بله؛ دو اسلات رم دارد و تا ۶۴ گیگابایت ارتقا می‌یابد.'),
        ],
    ),
    dict(
        COMMON_14,
        key='hp-probook-640-g8', photo='hp-probook-640-g8', brand='HP', family='ProBook',
        name_en='HP ProBook 640 G8', title='لپ تاپ استوک HP ProBook 640 G8',
        supplier=81.51, market=99, price=99, status='publish',
        cpu_options=[('Intel Core i5-1145G7', 0), ('Intel Core i7-1185G7', 3_000_000)],
        supplier_i7=87.45, market_i7=102,
        cpu_term='Intel Core i5-1145G7', cpu_gen='نسل ۱۱', cores='۴ هسته',
        cpu_title='Core i5-1145G7 یا Core i7-1185G7', cpu_facts=['پردازنده‌های نسل یازدهم اینتل (Tiger Lake) سری vPro', '۴ هسته و ۸ رشتهٔ پردازشی', 'Core i5-1145G7: توربو تا ۴٫۴ گیگاهرتز', 'Core i7-1185G7: توربو تا ۴٫۸ گیگاهرتز', 'گرافیک داخلی Intel Iris Xe'],
        ram_upgrade='تا ۳۲GB', weight='۱٫۴ کیلوگرم', weight_text='حدود ۱٫۴ کیلوگرم', color='نقره‌ای',
        device_types=['اداری/دانشجویی', 'حسابداری'],
        ports=['USB-C', 'USB-A 3.0', 'HDMI', 'RJ45', 'Jack صدا'],
        ports_text=['درگاه USB-C برای شارژ و اتصال مانیتور', '۲ درگاه USB-A', 'خروجی HDMI', 'پورت شبکهٔ RJ45', 'جک صدا'],
        intro='HP ProBook 640 G8 لپ‌تاپ ۱۴ اینچی تجاری HP با پردازنده‌های نسل یازدهم اینتل است. این دستگاه با دو انتخاب پردازنده عرضه می‌شود: Core i5-1145G7 یا Core i7-1185G7، هر دو از سری vPro با گرافیک Iris Xe. بدنهٔ محکم، پورت شبکه و HDMI آن را برای محیط اداری و دانشگاه مناسب کرده است.',
        display_text='نمایشگر ۱۴ اینچی Full HD برای کار روزانه، اکسل و جلسات آنلاین اندازهٔ مناسبی است و دستگاه را قابل حمل نگه می‌دارد.',
        gpu_text='گرافیک یکپارچهٔ Intel Iris Xe برای ویرایش عکس، تدوین سبک و طراحی دوبعدی کافی است و از گرافیک‌های داخلی نسل‌های قبل اینتل بسیار قوی‌تر است.',
        design_text='بدنهٔ نقره‌ای سری ProBook با استانداردهای مقاومت نظامی و وزن حدود ۱٫۴ کیلوگرم، برای استفادهٔ روزانه و جابه‌جایی ساخته شده است.',
        ram_text='رم ۸ گیگابایت DDR4 در دو اسلات قابل ارتقاست و نسخهٔ ۱۶ گیگابایتی را می‌توانید هنگام سفارش انتخاب کنید. حافظهٔ NVMe با ظرفیت ۲۵۶ گیگابایت هم به ۵۱۲ گیگابایت یا ۱ ترابایت قابل تغییر است.',
        os_text='ویندوز ۱۱ روی این دستگاه نصب می‌شود.',
        suits=['کار اداری، حسابداری و جلسات آنلاین', 'دانشجو برای پروژه و برنامه‌نویسی', 'کسی که Core i7 نسل ۱۱ با قیمت مناسب می‌خواهد'],
        not_for='بازی‌های سنگین و نرم‌افزارهای سه‌بعدی حرفه‌ای',
        faq=[
            ('فرق نسخهٔ Core i5 و Core i7 چیست؟', 'هر دو ۴ هسته و ۸ رشته دارند؛ Core i7-1185G7 فرکانس توربوی بالاتر (۴٫۸ گیگاهرتز) و گرافیک Iris Xe قوی‌تری دارد و در کارهای سنگین‌تر کمی سریع‌تر است.'),
            ('رم این لپ‌تاپ قابل ارتقاست؟', 'بله؛ دو اسلات رم DDR4 دارد.'),
        ],
    ),
    dict(
        COMMON_14,
        key='dell-latitude-5420', photo='dell-latitude-5420', brand='Dell', family='Latitude',
        name_en='Dell Latitude 5420', title='لپ تاپ استوک Dell Latitude 5420',
        supplier=68.55, market=70, price=70, status='publish',  # owner asked to list everything from 12-02 (2026-12-03)
        cpu_options=[('Intel Core i5-1145G7', 0), ('Intel Core i7-1185G7', 21_000_000)],
        supplier_i7=79.22, market_i7=91,
        cpu_term='Intel Core i5-1145G7', cpu_gen='نسل ۱۱', cores='۴ هسته',
        cpu_title='Core i5 یا Core i7 نسل ۱۱', cpu_facts=['پردازنده‌های نسل یازدهم اینتل (Tiger Lake) سری vPro', '۴ هسته و ۸ رشتهٔ پردازشی', 'Core i7: توربو تا ۴٫۸ گیگاهرتز', 'گرافیک داخلی Intel Iris Xe'],
        ram_upgrade='تا ۶۴GB', weight='۱٫۴ کیلوگرم', weight_text='حدود ۱٫۴ کیلوگرم', color='خاکستری',
        device_types=['اداری/دانشجویی', 'حسابداری'],
        ports=['Thunderbolt 4', 'USB-A 3.0', 'HDMI', 'RJ45', 'Jack صدا'],
        ports_text=['درگاه Thunderbolt 4 (USB-C)', '۲ درگاه USB-A', 'خروجی HDMI', 'پورت شبکهٔ RJ45', 'جک صدا'],
        intro='Dell Latitude 5420 لپ‌تاپ ۱۴ اینچی تجاری دل با پردازنده‌های نسل یازدهم اینتل و گرافیک Iris Xe است و با دو انتخاب Core i5 و Core i7 عرضه می‌شود. بدنهٔ مقاوم سری Latitude، Thunderbolt 4 و پورت شبکه آن را برای کار روزانه در اداره و دانشگاه مناسب کرده است.',
        display_text='نمایشگر ۱۴ اینچی Full HD برای کار روزانه، اکسل و جلسات آنلاین اندازهٔ مناسبی است.',
        gpu_text='گرافیک یکپارچهٔ Intel Iris Xe برای ویرایش عکس، تدوین سبک و طراحی دوبعدی کافی است.',
        design_text='بدنهٔ مقاوم سری Latitude با وزن حدود ۱٫۴ کیلوگرم و کیبورد راحت، برای استفادهٔ طولانی ساخته شده است.',
        ram_text='رم ۸ گیگابایت DDR4 در دو اسلات تا ۶۴ گیگابایت قابل ارتقاست. حافظهٔ NVMe با ظرفیت ۲۵۶ گیگابایت هم به ۵۱۲ گیگابایت یا ۱ ترابایت قابل تغییر است.',
        os_text='ویندوز ۱۱ روی این دستگاه نصب می‌شود.',
        suits=['کار اداری، حسابداری و جلسات آنلاین', 'دانشجو برای پروژه و برنامه‌نویسی'],
        not_for='بازی‌های سنگین و نرم‌افزارهای سه‌بعدی حرفه‌ای',
        faq=[('رم Latitude 5420 قابل ارتقاست؟', 'بله؛ دو اسلات رم دارد و تا ۶۴ گیگابایت ارتقا می‌یابد.')],
    ),
    dict(
        COMMON_14,
        key='hp-elitebook-640-g9', photo='hp-elitebook-640-g9', brand='HP', family='EliteBook',
        name_en='HP EliteBook 640 G9', title='لپ تاپ استوک HP EliteBook 640 G9',
        supplier=90.44, market=95, price=95, status='publish',  # owner asked to list everything from 12-02 (2026-12-03)
        cpu_term='Intel Core i5-1245U', cpu_gen='نسل ۱۲', cores='۱۰ هسته',
        cpu_title='Core i5-1245U', cpu_facts=['۱۰ هسته (۲ هستهٔ قدرتمند + ۸ هستهٔ کم‌مصرف) و ۱۲ رشتهٔ پردازشی', 'فرکانس توربو تا ۴٫۴ گیگاهرتز', 'معماری Alder Lake (نسل دوازدهم اینتل)', 'سری vPro'],
        ram_upgrade='تا ۶۴GB', weight='۱٫۴ کیلوگرم', weight_text='حدود ۱٫۴ کیلوگرم', color='نقره‌ای',
        device_types=['اداری/دانشجویی', 'حسابداری'],
        ports=['Thunderbolt 4', 'USB-A 3.0', 'HDMI', 'RJ45', 'Jack صدا'],
        ports_text=['درگاه‌های USB-C / Thunderbolt 4', '۲ درگاه USB-A', 'خروجی HDMI', 'پورت شبکهٔ RJ45', 'جک صدا'],
        intro='HP EliteBook 640 G9 لپ‌تاپ ۱۴ اینچی تجاری HP با پردازندهٔ Core i5 نسل دوازدهم (۱۰ هسته‌ای) است. کیفیت ساخت سری Elite، پورت شبکه و Thunderbolt آن را برای کار روزانه در اداره و دانشگاه مناسب کرده است.',
        display_text='نمایشگر ۱۴ اینچی Full HD برای کار روزانه و جلسات آنلاین اندازهٔ مناسبی است.',
        gpu_text='گرافیک یکپارچهٔ Intel Iris Xe برای ویرایش عکس، تدوین سبک و طراحی دوبعدی کافی است.',
        design_text='بدنهٔ نقره‌ای سری EliteBook با وزن حدود ۱٫۴ کیلوگرم، برای استفادهٔ روزانه و جابه‌جایی ساخته شده است.',
        ram_text='رم ۸ گیگابایت DDR4 در دو اسلات تا ۶۴ گیگابایت قابل ارتقاست. حافظهٔ NVMe با ظرفیت ۲۵۶ گیگابایت هم به ۵۱۲ گیگابایت یا ۱ ترابایت قابل تغییر است.',
        os_text='ویندوز ۱۱ روی این دستگاه نصب می‌شود.',
        suits=['کار اداری، حسابداری و جلسات آنلاین', 'دانشجو برای پروژه و برنامه‌نویسی'],
        not_for='بازی‌های سنگین و نرم‌افزارهای سه‌بعدی حرفه‌ای',
        faq=[('رم EliteBook 640 G9 قابل ارتقاست؟', 'بله؛ دو اسلات رم دارد و تا ۶۴ گیگابایت ارتقا می‌یابد.')],
    ),
    dict(
        COMMON_14,
        key='hp-elitebook-840-g7', photo='hp-elitebook-840-g7', brand='HP', family='EliteBook',
        name_en='HP EliteBook 840 G7', title='لپ تاپ استوک HP EliteBook 840 G7',
        supplier=81.51, market=74, price=96, status='publish',  # owner prefers profit over the market cap (2026-12-03)
        gpu='Intel UHD Graphics',
        cpu_term='Intel Core i5-10310U', cpu_gen='نسل ۱۰', cores='۴ هسته',
        cpu_title='Core i5-10310U', cpu_facts=['۴ هسته و ۸ رشتهٔ پردازشی', 'فرکانس توربو تا ۴٫۴ گیگاهرتز', 'معماری Comet Lake (نسل دهم اینتل)', 'سری vPro با امکانات امنیتی سازمانی'],
        ram_upgrade='تا ۶۴GB', weight='۱٫۳ کیلوگرم', weight_text='حدود ۱٫۳ کیلوگرم', color='نقره‌ای', body='آلومینیوم',
        device_types=['اداری/دانشجویی', 'اولترابوک'],
        ports=['Thunderbolt 3', 'USB-A 3.0', 'HDMI', 'Jack صدا'],
        ports_text=['درگاه Thunderbolt 3 (USB-C) برای شارژ و اتصال مانیتور', '۲ درگاه USB-A', 'خروجی HDMI', 'جک صدا'],
        intro='HP EliteBook 840 G7 اولترابوک ۱۴ اینچی سری Elite با بدنهٔ آلومینیومی و پردازندهٔ Core i5-10310U نسل دهم است. کیفیت ساخت بالا، وزن حدود ۱٫۳ کیلوگرم و Thunderbolt 3 آن را برای کار روزانه و سفرهای کاری مناسب کرده است.',
        display_text='نمایشگر ۱۴ اینچی Full HD با حاشیه‌های باریک، برای کار روزانه، اکسل و جلسات آنلاین اندازهٔ مناسبی است.',
        gpu_text='گرافیک یکپارچهٔ Intel UHD برای کارهای اداری، پخش ویدئو و جلسات آنلاین کافی است.',
        design_text='بدنهٔ آلومینیومی سری Elite با وزن حدود ۱٫۳ کیلوگرم، کیبورد باکیفیت و بلندگوهای Bang & Olufsen، این مدل را به همراه شیک و سبک کار روزانه تبدیل می‌کند.',
        ram_text='رم ۸ گیگابایت DDR4 در دو اسلات تا ۶۴ گیگابایت قابل ارتقاست و نسخهٔ ۱۶ گیگابایتی را می‌توانید هنگام سفارش انتخاب کنید. حافظهٔ NVMe با ظرفیت ۲۵۶ گیگابایت هم به ۵۱۲ گیگابایت یا ۱ ترابایت قابل تغییر است.',
        os_text='ویندوز ۱۱ روی این دستگاه نصب می‌شود.',
        suits=['کارمند و مدیر برای کار روزانه و سفر', 'دانشجو برای کلاس و پروژه', 'کار اداری و جلسات آنلاین'],
        not_for='بازی و نرم‌افزارهای سنگین گرافیکی',
        faq=[('فرق EliteBook 840 G7 و 840 G8 چیست؟', '840 G7 پردازندهٔ نسل دهم و گرافیک UHD دارد؛ 840 G8 نسل یازدهم با گرافیک قوی‌تر Iris Xe و Thunderbolt 4.')],
    ),
    dict(
        key='dell-precision-5570', photo='dell-precision-5570', brand='Dell', family='Precision',
        name_en='Dell Precision 5570', title='لپ تاپ استوک Dell Precision 5570',
        supplier=214, market=210, price=229, status='publish',  # owner prefers profit over the market cap (2026-12-03)
        ram='۱۶ گیگابایت', ram_options=None, ssd=SSD512, ssd_options=[SSD512, SSD1T],
        cpu_term='Intel Core i7-12800H', cpu_gen='نسل ۱۲', cores='۱۲ هسته و بیشتر',
        cpu_title='Core i7-12800H', cpu_facts=['۱۴ هسته (۶ هستهٔ قدرتمند + ۸ هستهٔ کم‌مصرف) و ۲۰ رشتهٔ پردازشی', 'فرکانس توربو تا ۴٫۸ گیگاهرتز', 'معماری Alder Lake سری H (نسل دوازدهم اینتل)', 'سری vPro برای ورک‌استیشن‌ها'],
        ram_type='DDR5', ram_slots='۲ اسلات', ram_upgrade='تا ۶۴GB', storage_type='SSD NVMe', storage_text='حافظهٔ SSD NVMe',
        gpu_type='مجزا (Dedicated)', gpu='NVIDIA RTX A1000', vram='4GB',
        size='۱۵٫۶ اینچ', size_text='۱۵٫۶ اینچ', resolution='UHD+ (3840×2400)', panel=None, touch='دارد',
        weight='۱٫۸ کیلوگرم', weight_text='حدود ۱٫۸ کیلوگرم', body='آلومینیوم', keyboard='بک‌لایت‌دار', fingerprint=None,
        webcam='دارد HD', os='ویندوز ۱۱', color='نقره‌ای', wallpaper=WIN, screen_ratio=(16, 10),
        device_types=['ورک‌استیشن', 'مهندسی', 'طراحی گرافیک', 'نقشه کشی'],
        ports=['Thunderbolt 4', 'USB-C', 'SDXC Card Slot', 'Jack صدا'],
        ports_text=['۲ درگاه Thunderbolt 4', 'درگاه USB-C', 'کارت‌خوان SD', 'جک صدا'],
        intro='Dell Precision 5570 ورک‌استیشن باریک و سبک دل است که قدرت یک سیستم حرفه‌ای را در بدنه‌ای شبیه اولترابوک جمع کرده. پردازندهٔ ۱۴ هسته‌ای Core i7-12800H، کارت گرافیک حرفه‌ای NVIDIA RTX A1000 با ۴ گیگابایت حافظه، رم DDR5 و نمایشگر لمسی 4K، آن را برای طراحی، مهندسی و تدوین ایدئال کرده است.',
        display_text='نمایشگر ۱۵٫۶ اینچی لمسی با رزولوشن 4K و نسبت ۱۶:۱۰، تصویر بسیار شفاف و فضای عمودی بیشتری برای تایم‌لاین تدوین، نقشه‌ها و نرم‌افزارهای طراحی فراهم می‌کند.',
        gpu_text='کارت گرافیک حرفه‌ای NVIDIA RTX A1000 با ۴ گیگابایت حافظهٔ اختصاصی و درایورهای تأییدشده برای نرم‌افزارهای مهندسی، بار رندر، مدل‌سازی سه‌بعدی و شتاب‌دهی CUDA را بر عهده می‌گیرد.',
        design_text='بدنهٔ آلومینیومی باریک با وزن حدود ۱٫۸ کیلوگرم، کیبورد بک‌لایت و ترک‌پد بزرگ؛ Precision 5570 یکی از سبک‌ترین ورک‌استیشن‌های ۱۵ اینچی است.',
        ram_text='رم ۱۶ گیگابایت DDR5 در دو اسلات تا ۶۴ گیگابایت قابل ارتقاست. حافظهٔ NVMe با ظرفیت ۵۱۲ گیگابایت را هم می‌توانید هنگام سفارش به ۱ ترابایت تغییر دهید.',
        os_text='ویندوز ۱۱ روی این دستگاه نصب می‌شود.',
        suits=['طراحان و مهندسان برای SolidWorks، Revit، 3ds Max و AutoCAD', 'تدوین ویدئو و کار با Adobe Premiere و After Effects', 'کسانی که ورک‌استیشن قوی ولی سبک و شیک می‌خواهند'],
        not_for='کاربری اداری ساده؛ برای این کار مدل‌های اقتصادی‌تر انتخاب بهتری هستند',
        faq=[
            ('صفحهٔ Precision 5570 لمسی است؟', 'بله؛ این دستگاه نمایشگر لمسی 4K دارد.'),
            ('کارت گرافیک آن برای رندر مناسب است؟', 'بله؛ RTX A1000 کارت حرفه‌ای NVIDIA با ۴ گیگابایت حافظه است و برای رندر و نرم‌افزارهای مهندسی ساخته شده.'),
        ],
    ),
]

PRICE_UPDATES = []
