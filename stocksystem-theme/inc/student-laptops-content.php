<?php
/**
 * Content of the «لپ‌تاپ دانشجویی» pages: one entry per major. The machines
 * themselves are never written here — they come live from the catalogue
 * (inc/student-laptops.php), so new products show up on their own.
 *
 * Keys are the URL slugs (/student-laptop/accounting/): plain English.
 *
 * Voice: a shop advisor talking to a student. Short sentences, a reason for
 * every advice, «:» to lead a list item, few semicolons, no ad-speak.
 *
 * usage  = stocksystem_guide_usages() key the picks are scored for.
 * budget = a student's usual ceiling in million toman for «پیشنهاد ما».
 * also   = read as «دانشجوی {also} هستید؟», so end it with «یا …».
 * sources = [name, url] of the makers' own system-requirement pages, linked
 *           under «برای هر کار…» (checked 2026-12-19; Android Studio's page is
 *           closed to Iranian visitors, so it is left out).
 * require = hard needs on top of the use's bar: min_size (inch), numpad.
 * name   = shown on the tile, H1, title and crumb alike; kw = Yoast focus keyword.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function stocksystem_majors() {
	return array(
		'accounting'  => array(
			'label'    => __( 'حسابداری و مدیریت', 'stocksystem' ),
			'name'     => __( 'حسابداری و مدیریت', 'stocksystem' ),
			'kw'       => __( 'حسابداری', 'stocksystem' ),
			'icon'     => 'calculator',
			'also'     => __( 'اقتصاد، بازرگانی، بانکداری، مدیریت مالی یا مدیریت صنعتی و دولتی', 'stocksystem' ),
			'usage'    => 'office',
			'budget'   => 100,
			// Owner (2026-12-19): for accounting a 15 inch with a number pad comes first.
			'require'  => array( 'min_size' => 15, 'numpad' => true ),
			'metadesc' => __( 'لپ تاپ مناسب رشته حسابداری چه مشخصاتی دارد؟ برای اکسل، سپیدار و هلو چه پردازنده و رمی کافی است. پیشنهاد از لپ‌تاپ‌های موجود با قیمت روز، بر اساس بودجهٔ شما.', 'stocksystem' ),
			'intro'    => __( 'بیشتر وقت دانشجوی حسابداری با اکسل، نرم‌افزار حسابداری و کلاس آنلاین می‌گذرد و هیچ‌کدام لپ‌تاپ گران نمی‌خواهد. آنچه در عمل فرق ایجاد می‌کند سه چیز است: حافظهٔ SSD که همه‌چیز را سریع باز می‌کند، کیبوردی که ساعت‌ها عددنویسی با آن راحت باشد، و بدنه‌ای که چهار سال رفت‌وآمد را تحمل کند. کارت گرافیک قوی در این رشته فقط هزینهٔ اضافه است.', 'stocksystem' ),
			'need'     => array(
				__( 'پردازنده: Core i5 از نسل ۸ به بعد کافی است. i7 در اکسل و نرم‌افزار حسابداری تفاوت محسوسی ایجاد نمی‌کند.', 'stocksystem' ),
				__( 'رم: ۸ گیگ برای شروع خوب است. اگر معمولاً چند فایل اکسل بزرگ را همراه مرورگر باز نگه می‌دارید، ۱۶ گیگ راحت‌ترتان می‌کند.', 'stocksystem' ),
				__( 'حافظه: حتماً SSD. با هارد معمولی (HDD)، روشن شدن ویندوز و باز شدن فایل‌ها کند است.', 'stocksystem' ),
				__( 'کیبورد: لپ‌تاپ‌های ۱۵.۶ اینچی معمولاً کیبورد عددی دارند که وارد کردن عدد را خیلی سریع‌تر می‌کند.', 'stocksystem' ),
			),
			'apps'     => array(
				array( __( 'اکسل و ورد', 'stocksystem' ), __( 'هر پردازندهٔ نسل ۸ به بعد. برای فایل‌های خیلی بزرگ، رم ۱۶ گیگ.', 'stocksystem' ) ),
				array( __( 'سپیدار، هلو، محک، همکاران سیستم', 'stocksystem' ), __( 'ویندوز ۱۰ یا ۱۱، رم ۸ گیگ و SSD.', 'stocksystem' ) ),
				array( __( 'SPSS و EViews برای پروژه و پایان‌نامه', 'stocksystem' ), __( 'Core i5 با رم ۸ تا ۱۶ گیگ.', 'stocksystem' ) ),
				array( __( 'کلاس آنلاین (اسکای‌روم، ادوبی کانکت)', 'stocksystem' ), __( 'وب‌کم و میکروفون، که همهٔ لپ‌تاپ‌های تجاری دارند.', 'stocksystem' ) ),
			),
			'tiers'    => array(
				__( 'تا ۸۰ میلیون: یک لپ‌تاپ تجاری سالم با Core i5 و SSD که برای تمام دورهٔ کارشناسی کافی است.', 'stocksystem' ),
				__( 'تا ۱۲۰ میلیون: نسل جدیدتر، سبک‌تر و با باتری بهتر. بعضی مدل‌ها صفحهٔ لمسی هم دارند.', 'stocksystem' ),
				__( 'بیشتر از ۱۲۰ میلیون: رم ۱۶ گیگ، صفحهٔ باکیفیت‌تر و بدنهٔ سطح بالا. مناسب کسی که می‌خواهد بعد از دانشگاه هم سر کار با همین لپ‌تاپ کار کند.', 'stocksystem' ),
			),
			'faq'      => array(
				array( __( 'برای حسابداری Core i5 کافی است یا i7 بگیرم؟', 'stocksystem' ), __( 'i5 کافی است. اکسل و نرم‌افزارهای حسابداری با i7 چندان سریع‌تر نمی‌شوند. بهتر است اختلاف قیمت را خرج رم بیشتر یا SSD بزرگ‌تر کنید.', 'stocksystem' ) ),
				array( __( 'کیبورد عددی برای حسابداری لازم است؟', 'stocksystem' ), __( 'اگر هر روز با عدد سروکار دارید، خیلی به کارتان می‌آید. لپ‌تاپ‌های ۱۵.۶ اینچی معمولاً کیبورد عددی دارند و ۱۴ اینچی‌ها معمولاً ندارند. اگر لپ‌تاپ کوچک‌تر را ترجیح می‌دهید، یک کیبورد عددی USB هم همین کار را می‌کند.', 'stocksystem' ) ),
				array( __( 'مک‌بوک برای حسابداری مناسب است؟', 'stocksystem' ), __( 'بیشتر نرم‌افزارهای حسابداری ایرانی، مثل سپیدار و هلو، فقط روی ویندوز اجرا می‌شوند. برای این رشته لپ‌تاپ ویندوزی انتخاب مطمئن‌تری است.', 'stocksystem' ) ),
			),
		),
		'computer'    => array(
			'label'    => __( 'کامپیوتر و IT', 'stocksystem' ),
			'name'     => __( 'کامپیوتر و IT', 'stocksystem' ),
			'kw'       => __( 'کامپیوتر', 'stocksystem' ),
			'icon'     => 'code',
			'also'     => __( 'نرم‌افزار، علوم کامپیوتر، فناوری اطلاعات، HIT، هوش مصنوعی یا علوم داده', 'stocksystem' ),
			'usage'    => 'programming',
			'budget'   => 130,
			'metadesc' => __( 'لپ تاپ مناسب رشته کامپیوتر و برنامه نویسی چقدر رم می‌خواهد و برای هوش مصنوعی کارت گرافیک لازم است یا نه. پیشنهاد از لپ‌تاپ‌های موجود با قیمت روز، بر اساس بودجهٔ شما.', 'stocksystem' ),
			'intro'    => __( 'در برنامه‌نویسی، رم از هر قطعهٔ دیگری مهم‌تر است. وقتی کد می‌نویسید، ادیتور، مرورگری پر از تب و گاهی شبیه‌ساز اندروید یا ماشین مجازی هم‌زمان باز است و همه رم مصرف می‌کنند. کارت گرافیک برعکس، در این رشته کمتر از آنچه فکر می‌کنید به کار می‌آید؛ حتی برای یادگیری هوش مصنوعی.', 'stocksystem' ),
			'need'     => array(
				__( 'رم: ۱۶ گیگ. با ۸ گیگ، اندروید استودیو و ماشین مجازی به‌وضوح کند می‌شوند.', 'stocksystem' ),
				__( 'پردازنده و حافظه: Core i5 یا i7 از نسل ۸ به بعد، با SSD حداقل ۲۵۶ گیگ. ۵۱۲ گیگ بهتر است.', 'stocksystem' ),
				__( 'کارت گرافیک: لازم نیست. همان پول را خرج رم و پردازنده کنید.', 'stocksystem' ),
				__( 'ارتقای رم: قیمت‌ها با رم فعلی هر دستگاه است. اگر ۱۶ گیگ می‌خواهید، قبل از خرید تماس بگیرید تا ارتقا را هماهنگ کنیم.', 'stocksystem' ),
			),
			'apps'     => array(
				array( __( 'VS Code، پایتون، جاوا، C++', 'stocksystem' ), __( 'هر Core i5 نسل ۸ به بعد با رم ۸ گیگ.', 'stocksystem' ) ),
				array( __( 'Android Studio و شبیه‌ساز', 'stocksystem' ), __( 'رم ۱۶ گیگ و SSD. با ۸ گیگ کند است.', 'stocksystem' ) ),
				array( __( 'VMware، VirtualBox، Docker', 'stocksystem' ), __( 'رم ۱۶ گیگ یا بیشتر و پردازندهٔ حداقل ۴ هسته‌ای.', 'stocksystem' ) ),
				array( __( 'یادگیری هوش مصنوعی (Jupyter، TensorFlow)', 'stocksystem' ), __( 'همین مشخصات کافی است. مدل‌های بزرگ را روی Google Colab یا سرور آموزش می‌دهند، نه روی لپ‌تاپ.', 'stocksystem' ) ),
			),
			'sources'  => array(
				array( 'VS Code', 'https://code.visualstudio.com/docs/supporting/requirements' ),
				array( 'Docker Desktop', 'https://docs.docker.com/desktop/setup/install/windows-install/' ),
			),
			'tiers'    => array(
				__( 'تا ۸۰ میلیون: Core i5 نسل ۸ تا ۱۰ با SSD. برای شروع برنامه‌نویسی خوب است و رمش را بعداً می‌شود ارتقا داد.', 'stocksystem' ),
				__( 'تا ۱۲۰ میلیون: نسل ۱۱ به بعد، سریع‌تر و کم‌مصرف‌تر. تا آخر دانشگاه و سال‌های اول کار جواب می‌دهد.', 'stocksystem' ),
				__( 'بیشتر از ۱۲۰ میلیون: پردازنده‌های پرقدرت سری H با رم ۱۶ تا ۳۲ گیگ، برای ماشین مجازی، داکر و پروژه‌های بزرگ.', 'stocksystem' ),
			),
			'faq'      => array(
				array( __( 'برای هوش مصنوعی کارت گرافیک لازم است؟', 'stocksystem' ), __( 'برای یادگیری نه. تمرین‌ها و پروژه‌های دانشجویی روی پردازنده یا Google Colab اجرا می‌شوند. کارت گرافیک قوی فقط برای آموزش مدل‌های بزرگ لازم است که آن هم معمولاً روی سرور انجام می‌شود.', 'stocksystem' ) ),
				array( __( 'رم ۸ گیگ برای برنامه‌نویسی کافی است؟', 'stocksystem' ), __( 'برای شروع، طراحی وب و پایتون بله. برای اندروید استودیو، ماشین مجازی و داکر نه. اگر بودجه‌تان فعلاً به ۱۶ گیگ نمی‌رسد، لپ‌تاپی بگیرید که بعداً بشود رمش را ارتقا داد.', 'stocksystem' ) ),
				array( __( 'می‌شود روی این لپ‌تاپ‌ها لینوکس نصب کرد؟', 'stocksystem' ), __( 'بله. لپ‌تاپ‌های تجاری Dell، HP و Lenovo معمولاً بدون مشکل با لینوکس کار می‌کنند و درایورهایشان هم در دسترس است.', 'stocksystem' ) ),
			),
		),
		'electrical'  => array(
			'label'    => __( 'برق، نفت و شیمی', 'stocksystem' ),
			'name'     => __( 'برق، نفت و شیمی', 'stocksystem' ),
			'kw'       => __( 'برق', 'stocksystem' ),
			'icon'     => 'bolt',
			'also'     => __( 'برق قدرت و الکترونیک، مهندسی شیمی، نفت و گاز، صنایع، معدن، مواد، ریاضی یا فیزیک', 'stocksystem' ),
			'usage'    => 'programming',
			'budget'   => 130,
			'metadesc' => __( 'لپ تاپ مناسب رشته برق، نفت و شیمی: برای متلب، سیمولینک و Aspen چه پردازنده و رمی لازم است. پیشنهاد از لپ‌تاپ‌های موجود با قیمت روز، بر اساس بودجهٔ شما.', 'stocksystem' ),
			'intro'    => __( 'نرم‌افزارهای این رشته‌ها، مثل MATLAB، شبیه‌سازهای مدار و Aspen، کارشان محاسبه است، نه ساختن تصویر سه‌بعدی. برای همین سرعتشان به پردازنده و رم بستگی دارد و کارت گرافیک مجزا تقریباً تأثیری ندارد.', 'stocksystem' ),
			'need'     => array(
				__( 'پردازنده: Core i5 برای دورهٔ کارشناسی کافی است. برای شبیه‌سازی‌های ارشد و پایان‌نامه، Core i7 از نسل ۸ به بعد.', 'stocksystem' ),
				__( 'رم: ۱۶ گیگ، مخصوصاً برای سیمولینک و شبیه‌سازی‌های طولانی.', 'stocksystem' ),
				__( 'حافظه: SSD، تا MATLAB سریع نصب و اجرا شود. کارت گرافیک مجزا ضروری نیست.', 'stocksystem' ),
				__( 'ارتقای رم: قیمت‌ها با رم فعلی هر دستگاه است. برای ارتقا، قبل از خرید تماس بگیرید.', 'stocksystem' ),
			),
			'apps'     => array(
				array( __( 'MATLAB و Simulink', 'stocksystem' ), __( 'Core i5 به بالا، رم ۸ گیگ (۱۶ بهتر است) و SSD.', 'stocksystem' ) ),
				array( __( 'Proteus، Altium، PSpice', 'stocksystem' ), __( 'Core i5 و رم ۸ گیگ.', 'stocksystem' ) ),
				array( __( 'DIgSILENT، PSCAD، ETAP', 'stocksystem' ), __( 'برای شبکه‌های بزرگ، Core i7 و رم ۱۶ گیگ.', 'stocksystem' ) ),
				array( __( 'Aspen HYSYS، COMSOL، Minitab', 'stocksystem' ), __( 'Core i7 و رم ۱۶ گیگ. COMSOL هرچه رم بیشتری داشته باشد، بهتر کار می‌کند.', 'stocksystem' ) ),
			),
			'sources'  => array(
				array( 'MATLAB', 'https://www.mathworks.com/support/requirements/matlab-system-requirements.html' ),
				array( 'COMSOL', 'https://www.comsol.com/system-requirements' ),
			),
			'tiers'    => array(
				__( 'تا ۸۰ میلیون: Core i5 با SSD، که برای درس‌ها و پروژه‌های کارشناسی کافی است.', 'stocksystem' ),
				__( 'تا ۱۲۰ میلیون: Core i7 یا i5 نسل ۱۱ به بعد. شبیه‌سازی‌ها به‌وضوح سریع‌تر اجرا می‌شوند.', 'stocksystem' ),
				__( 'بیشتر از ۱۲۰ میلیون: پردازندهٔ پرقدرت سری H با رم ۱۶ تا ۳۲ گیگ، برای ارشد، پایان‌نامه و COMSOL.', 'stocksystem' ),
			),
			'faq'      => array(
				array( __( 'برای متلب کارت گرافیک لازم است؟', 'stocksystem' ), __( 'نه. MATLAB و Simulink روی پردازنده اجرا می‌شوند. کارت گرافیک فقط در محاسبات خاصی به کار می‌آید که در دورهٔ دانشجویی کمتر پیش می‌آید.', 'stocksystem' ) ),
				array( __( 'برای پایان‌نامهٔ ارشد برق، نفت یا شیمی چه لپ‌تاپی مناسب است؟', 'stocksystem' ), __( 'Core i7 نسل ۸ به بعد، رم ۱۶ گیگ و SSD. شبیه‌سازی‌های طولانی با رم کم مدام کند می‌شوند یا نیمه‌کاره می‌مانند.', 'stocksystem' ) ),
				array( __( 'برای ریاضی و فیزیک هم همین پیشنهادها مناسب است؟', 'stocksystem' ), __( 'بله. نرم‌افزارهای این رشته‌ها، مثل متلب، میپل، پایتون و لاتک، نیازهای مشابهی دارند.', 'stocksystem' ) ),
			),
		),
		'civil'       => array(
			'label'    => __( 'عمران و معماری', 'stocksystem' ),
			'name'     => __( 'عمران و معماری', 'stocksystem' ),
			'kw'       => __( 'عمران و معماری', 'stocksystem' ),
			'icon'     => 'building',
			'also'     => __( 'مکانیک، نقشه‌کشی، طراحی صنعتی، شهرسازی یا مکانیک خودرو', 'stocksystem' ),
			'usage'    => 'engineering',
			'budget'   => 200,
			'metadesc' => __( 'لپ تاپ مناسب عمران، معماری و مکانیک: برای اتوکد، رویت، ایتبس، لومیون و سالیدورکس چه کارت گرافیک و رمی لازم است. پیشنهاد از لپ‌تاپ‌های موجود با قیمت روز، بر اساس بودجهٔ شما.', 'stocksystem' ),
			'intro'    => __( 'اگر بین همهٔ رشته‌ها یکی باشد که واقعاً لپ‌تاپ قوی می‌خواهد، همین است. مدل سه‌بعدی و رندر به کارت گرافیک مجزا نیاز دارد و تحلیل سازه به پردازنده‌ای که در کار طولانی داغ نکند و سرعتش پایین نیاید. ورک‌استیشن‌های لپ‌تاپی، مثل Dell Precision و HP ZBook، دقیقاً برای همین کارها ساخته شده‌اند.', 'stocksystem' ),
			'need'     => array(
				__( 'کارت گرافیک: مجزا، ترجیحاً از سری Quadro یا RTX، برای مدل سه‌بعدی و رندر.', 'stocksystem' ),
				__( 'پردازنده: از سری H، مثل i7-8850H. حرف H در اسم پردازنده یعنی نسخهٔ پرقدرتی که در کار سنگین و طولانی کم نمی‌آورد.', 'stocksystem' ),
				__( 'رم: حداقل ۱۶ گیگ. برای رندر و پروژه‌های بزرگ، ۳۲ گیگ.', 'stocksystem' ),
			),
			'apps'     => array(
				array( __( 'AutoCAD دوبعدی', 'stocksystem' ), __( 'Core i5 و رم ۸ گیگ هم کافی است.', 'stocksystem' ) ),
				array( __( 'ETABS، SAFE، SAP2000', 'stocksystem' ), __( 'Core i7 سری H و رم ۱۶ گیگ. تحلیل روی پردازنده انجام می‌شود.', 'stocksystem' ) ),
				array( __( 'Revit، SketchUp، 3ds Max', 'stocksystem' ), __( 'کارت گرافیک مجزا با حافظهٔ ۴ گیگ یا بیشتر، و رم ۱۶ گیگ.', 'stocksystem' ) ),
				array( __( 'Lumion و V-Ray (رندر)', 'stocksystem' ), __( 'کارت گرافیک قوی (Quadro یا RTX) و رم ۱۶ تا ۳۲ گیگ.', 'stocksystem' ) ),
				array( __( 'SolidWorks و CATIA (مکانیک)', 'stocksystem' ), __( 'کارت گرافیک ورک‌استیشن (Quadro) و رم ۱۶ گیگ.', 'stocksystem' ) ),
			),
			'sources'  => array(
				array( 'AutoCAD', 'https://www.autodesk.com/support/technical/article/caas/sfdcarticles/sfdcarticles/System-requirements-for-AutoCAD-2026-including-Specialized-Toolsets.html' ),
				array( 'Revit', 'https://www.autodesk.com/support/technical/article/caas/sfdcarticles/sfdcarticles/System-requirements-for-Revit-2026-products.html' ),
				array( 'ETABS', 'https://www.csiamerica.com/products/etabs/system-requirements' ),
				array( 'SolidWorks', 'https://www.solidworks.com/support/system-requirements' ),
				array( 'Lumion', 'https://lumion.com/product/system-requirements' ),
			),
			'tiers'    => array(
				__( 'تا ۱۲۰ میلیون: معمولاً برای اتوکد دوبعدی و ایتبس کافی است، ولی برای رندر کم می‌آورد.', 'stocksystem' ),
				__( 'تا ۲۰۰ میلیون: ورک‌استیشن با کارت گرافیک Quadro یا RTX و رم ۱۶ گیگ، که کل دورهٔ دانشگاه را جواب می‌دهد.', 'stocksystem' ),
				__( 'بیشتر از ۲۰۰ میلیون: ورک‌استیشن‌های نسل جدید با گرافیک RTX و رم ۳۲ گیگ، برای رندر سنگین و کار حرفه‌ای.', 'stocksystem' ),
			),
			'faq'      => array(
				array( __( 'برای اتوکد کارت گرافیک لازم است؟', 'stocksystem' ), __( 'برای نقشه‌کشی دوبعدی نه؛ هر لپ‌تاپی با Core i5 کافی است. اما برای کار سه‌بعدی، رویت و رندر، کارت گرافیک مجزا لازم می‌شود.', 'stocksystem' ) ),
				array( __( 'ورک‌استیشن بهتر است یا لپ‌تاپ گیمینگ؟', 'stocksystem' ), __( 'برای نرم‌افزارهای مهندسی، ورک‌استیشن. درایور کارت‌های Quadro برای همین نرم‌افزارها تست و تأیید شده است، بدنه و خنک‌کننده‌اش برای کار طولانی ساخته شده و نمونهٔ استوکش هم از گیمینگ نو ارزان‌تر درمی‌آید.', 'stocksystem' ) ),
				array( __( 'برای معماری چقدر رم لازم است؟', 'stocksystem' ), __( 'حداقل ۱۶ گیگ. اگر با لومیون یا پروژه‌های بزرگ کار می‌کنید، ۳۲ گیگ. رم بیشتر ورک‌استیشن‌ها را بعداً هم می‌شود ارتقا داد.', 'stocksystem' ) ),
			),
		),
		'medical'     => array(
			'label'    => __( 'پزشکی و پرستاری', 'stocksystem' ),
			'name'     => __( 'پزشکی و پرستاری', 'stocksystem' ),
			'kw'       => __( 'پزشکی', 'stocksystem' ),
			'icon'     => 'medical',
			'also'     => __( 'اتاق عمل، مامایی، پیراپزشکی، داروسازی، دندانپزشکی یا میکروبیولوژی', 'stocksystem' ),
			'usage'    => 'office',
			'budget'   => 100,
			'metadesc' => __( 'لپ تاپ مناسب رشته پزشکی و پرستاری: برای کتاب PDF، کلاس آنلاین و اطلس چه کافی است و سبکی مهم‌تر است یا قدرت. پیشنهاد از لپ‌تاپ‌های موجود با قیمت روز، بر اساس بودجهٔ شما.', 'stocksystem' ),
			'intro'    => __( 'دانشجوی علوم پزشکی با لپ‌تاپ بیشتر کتاب و جزوه می‌خواند، سر کلاس آنلاین می‌نشیند و ارائه می‌دهد. نرم‌افزار سنگینی در کار نیست. در عوض لپ‌تاپ هر روز بین خانه، دانشکده و بیمارستان جابه‌جا می‌شود؛ پس وزن کم و باتری خوب از قدرت مهم‌تر است.', 'stocksystem' ),
			'need'     => array(
				__( 'پردازنده و رم: Core i5 با رم ۸ گیگ و SSD کافی است.', 'stocksystem' ),
				__( 'وزن و باتری: یک لپ‌تاپ سبک ۱۳ یا ۱۴ اینچی که بشود هر روز در کیف گذاشت و تا آخر روز شارژ داشته باشد.', 'stocksystem' ),
				__( 'صفحهٔ لمسی: مدل‌های لمسی و ۲ در ۱ برای خواندن و یادداشت‌نویسی روی PDF خیلی راحت‌اند.', 'stocksystem' ),
			),
			'apps'     => array(
				array( __( 'کتاب و جزوهٔ PDF', 'stocksystem' ), __( 'صفحهٔ باکیفیت. اگر لمسی باشد، می‌شود روی خود PDF یادداشت نوشت.', 'stocksystem' ) ),
				array( __( 'کلاس آنلاین و فیلم آموزشی', 'stocksystem' ), __( 'وب‌کم، صدای خوب و باتری‌ای که تا آخر کلاس دوام بیاورد.', 'stocksystem' ) ),
				array( __( 'اطلس‌ها و نرم‌افزارهای آناتومی', 'stocksystem' ), __( 'Core i5 و رم ۸ گیگ.', 'stocksystem' ) ),
				array( __( 'پاورپوینت و ارائهٔ کلاسی', 'stocksystem' ), __( 'هر لپ‌تاپی که خروجی HDMI داشته باشد.', 'stocksystem' ) ),
			),
			'tiers'    => array(
				__( 'تا ۸۰ میلیون: یک لپ‌تاپ تجاری سالم با SSD که همهٔ کارهای درسی را انجام می‌دهد.', 'stocksystem' ),
				__( 'تا ۱۲۰ میلیون: مدل‌های سبک ۱۳ و ۱۴ اینچی، گاهی لمسی، که هر روز همراه داشتنشان راحت است.', 'stocksystem' ),
				__( 'بیشتر از ۱۲۰ میلیون: بدنهٔ سطح بالا، صفحهٔ لمسی باکیفیت و رم ۱۶ گیگ؛ اگر لپ‌تاپ را برای سال‌ها می‌خواهید.', 'stocksystem' ),
			),
			'faq'      => array(
				array( __( 'برای پزشکی تبلت بهتر است یا لپ‌تاپ؟', 'stocksystem' ), __( 'برای خواندن، تبلت راحت است. ولی برای تایپ، ارائه و کار پژوهشی بالاخره لپ‌تاپ لازم می‌شود. لپ‌تاپ‌های لمسی ۲ در ۱ هر دو کار را انجام می‌دهند.', 'stocksystem' ) ),
				array( __( 'دانشجوی پزشکی لپ‌تاپ قوی لازم دارد؟', 'stocksystem' ), __( 'نه. اگر بودجهٔ بیشتری دارید، آن را خرج سبکی، باتری و صفحهٔ بهتر کنید، نه پردازنده و کارت گرافیک.', 'stocksystem' ) ),
				array( __( 'برای دانش‌آموز رشتهٔ تجربی هم مناسب است؟', 'stocksystem' ), __( 'بله. برای کلاس آنلاین و آزمون‌ها همین مشخصات کافی است و لپ‌تاپ تا دانشگاه هم همراهتان می‌ماند.', 'stocksystem' ) ),
			),
		),
		'humanities'  => array(
			'label'    => __( 'علوم انسانی و معلمی', 'stocksystem' ),
			'name'     => __( 'علوم انسانی و معلمی', 'stocksystem' ),
			'kw'       => __( 'علوم انسانی', 'stocksystem' ),
			'icon'     => 'book',
			'also'     => __( 'روانشناسی، حقوق، علوم تربیتی، زبان و ادبیات، علوم اجتماعی یا دانشگاه فرهنگیان', 'stocksystem' ),
			'usage'    => 'office',
			'budget'   => 80,
			'metadesc' => __( 'لپ تاپ مناسب علوم انسانی، روانشناسی، حقوق و دانشگاه فرهنگیان: یک لپ‌تاپ اقتصادی که کار دانشگاه را راه بیندازد. پیشنهاد از لپ‌تاپ‌های موجود با قیمت روز، بر اساس بودجهٔ شما.', 'stocksystem' ),
			'intro'    => __( 'در این رشته‌ها لپ‌تاپ بیشتر برای تایپ، ارائه، کلاس آنلاین و گاهی SPSS به کار می‌رود. هر لپ‌تاپ سالمی که SSD داشته باشد از پس این کارها برمی‌آید و لازم نیست پول زیادی خرج کنید.', 'stocksystem' ),
			'need'     => array(
				__( 'مشخصات: یک لپ‌تاپ سالم با SSD و رم ۸ گیگ برای همهٔ کارهای این رشته‌ها کافی است.', 'stocksystem' ),
				__( 'نو یا استوک: با بودجهٔ محدود، لپ‌تاپ تجاری استوک انتخاب بهتری از لپ‌تاپ نوِ ارزان است. بدنه و کیبوردش محکم‌تر است و سال‌های بیشتری کار می‌کند.', 'stocksystem' ),
			),
			'apps'     => array(
				array( __( 'ورد، پاورپوینت و تایپ مقاله', 'stocksystem' ), __( 'هر لپ‌تاپی که SSD داشته باشد.', 'stocksystem' ) ),
				array( __( 'SPSS و Amos (روانشناسی و علوم اجتماعی)', 'stocksystem' ), __( 'Core i5 و رم ۸ گیگ.', 'stocksystem' ) ),
				array( __( 'کلاس آنلاین و فیلم آموزشی', 'stocksystem' ), __( 'وب‌کم و باتری خوب.', 'stocksystem' ) ),
			),
			'tiers'    => array(
				__( 'تا ۸۰ میلیون: یک لپ‌تاپ تجاری سالم با SSD. برای این رشته‌ها منطقی‌ترین انتخاب همین است.', 'stocksystem' ),
				__( 'تا ۱۲۰ میلیون: سبک‌تر، با نسل جدیدتر و باتری بهتر.', 'stocksystem' ),
				__( 'بیشتر از ۱۲۰ میلیون: بدنهٔ سطح بالا و صفحهٔ لمسی. ضروری نیست، ولی کار را راحت‌تر می‌کند.', 'stocksystem' ),
			),
			'faq'      => array(
				array( __( 'ارزان‌ترین لپ‌تاپی که کار دانشگاه را راه بیندازد چیست؟', 'stocksystem' ), __( 'یک لپ‌تاپ تجاری با Core i5 و SSD. اگر بالای صفحه بودجهٔ «تا ۸۰ میلیون» را بزنید، همین‌ها را می‌بینید.', 'stocksystem' ) ),
				array( __( 'برای SPSS چه لپ‌تاپی لازم است؟', 'stocksystem' ), __( 'Core i5 با رم ۸ گیگ کافی است. تحلیل‌های پایان‌نامه هم روی همین مشخصات اجرا می‌شوند.', 'stocksystem' ) ),
				array( __( 'برای دانشجومعلم‌های دانشگاه فرهنگیان چه لپ‌تاپی مناسب است؟', 'stocksystem' ), __( 'یک لپ‌تاپ سبک با باتری خوب، برای کلاس و تدریس آنلاین. بعدها سر کلاس خودتان هم برای ارائه به کارتان می‌آید.', 'stocksystem' ) ),
			),
		),
		'graphic'     => array(
			'label'    => __( 'گرافیک و طراحی', 'stocksystem' ),
			'name'     => __( 'گرافیک و طراحی', 'stocksystem' ),
			'kw'       => __( 'گرافیک', 'stocksystem' ),
			'icon'     => 'pen',
			'also'     => __( 'طراحی لباس، عکاسی، طراحی داخلی، تصویرسازی، انیمیشن یا تدوین', 'stocksystem' ),
			'usage'    => 'graphic',
			'budget'   => 150,
			'metadesc' => __( 'لپ تاپ مناسب رشته گرافیک، طراحی لباس و عکاسی: برای فتوشاپ، ایلاستریتور و CLO 3D چه صفحه‌نمایش و رمی لازم است. پیشنهاد از لپ‌تاپ‌های موجود با قیمت روز، بر اساس بودجهٔ شما.', 'stocksystem' ),
			'intro'    => __( 'در کار طراحی، مهم‌ترین بخش لپ‌تاپ صفحه‌نمایش است: رنگ باید درست باشد و تصویر واضح. بعد از آن نوبت رم است تا فایل‌های پرلایه روان باز شوند. کارت گرافیک مجزا فقط برای طراحی سه‌بعدی و تدوین فیلم ضروری می‌شود.', 'stocksystem' ),
			'need'     => array(
				__( 'صفحه‌نمایش: Full HD یا بالاتر، با رنگ‌های درست. در طراحی، این مهم‌ترین مشخصه است.', 'stocksystem' ),
				__( 'رم: ۱۶ گیگ، برای فایل‌های پرلایهٔ فتوشاپ.', 'stocksystem' ),
				__( 'کارت گرافیک: برای CLO 3D و طراحی سه‌بعدی لباس، کارت گرافیک مجزا خیلی کمک می‌کند.', 'stocksystem' ),
			),
			'apps'     => array(
				array( __( 'فتوشاپ و لایت‌روم', 'stocksystem' ), __( 'رم ۱۶ گیگ، SSD و صفحهٔ Full HD.', 'stocksystem' ) ),
				array( __( 'ایلاستریتور، کورل، فیگما', 'stocksystem' ), __( 'Core i5 با رم ۸ تا ۱۶ گیگ.', 'stocksystem' ) ),
				array( __( 'CLO 3D، Optitex، Gerber (طراحی لباس)', 'stocksystem' ), __( 'کارت گرافیک مجزا و رم ۱۶ گیگ.', 'stocksystem' ) ),
				array( __( 'پریمیر و افترافکت', 'stocksystem' ), __( 'Core i7، کارت گرافیک مجزا و رم ۱۶ گیگ.', 'stocksystem' ) ),
			),
			'sources'  => array(
				array( 'Photoshop', 'https://helpx.adobe.com/photoshop/desktop/get-started/technical-requirements-installation/adobe-photoshop-on-desktop-technical-requirements.html' ),
				array( 'Illustrator', 'https://helpx.adobe.com/illustrator/desktop/get-started/learn-the-basics/technical-requirements.html' ),
				array( 'Premiere Pro', 'https://helpx.adobe.com/premiere/desktop/get-started/technical-requirements/adobe-premiere-pro-technical-requirements.html' ),
			),
			'tiers'    => array(
				__( 'تا ۸۰ میلیون: برای ایلاستریتور و کارهای دوبعدی سبک. فقط حتماً صفحه Full HD باشد.', 'stocksystem' ),
				__( 'تا ۱۲۰ میلیون: رم ۱۶ گیگ و نسل جدیدتر، که فتوشاپ را روان اجرا می‌کند.', 'stocksystem' ),
				__( 'تا ۲۰۰ میلیون و بیشتر: صفحهٔ با وضوح بالا و کارت گرافیک مجزا، برای CLO 3D، تدوین و کار حرفه‌ای.', 'stocksystem' ),
			),
			'faq'      => array(
				array( __( 'برای فتوشاپ کارت گرافیک لازم است؟', 'stocksystem' ), __( 'برای کارهای معمول نه. رم ۱۶ گیگ و SSD تأثیر بیشتری دارند. کارت گرافیک مجزا فقط بعضی فیلترها و افکت‌ها را سریع‌تر می‌کند.', 'stocksystem' ) ),
				array( __( 'برای طراحی لباس چه لپ‌تاپی بگیرم؟', 'stocksystem' ), __( 'برای الگوسازی دوبعدی با Optitex یا Gerber، یک لپ‌تاپ Core i5 کافی است. برای CLO 3D و طراحی سه‌بعدی، کارت گرافیک مجزا و رم ۱۶ گیگ لازم دارید.', 'stocksystem' ) ),
				array( __( 'صفحهٔ لمسی برای طراحی خوب است؟', 'stocksystem' ), __( 'برای اسکیس‌های سریع بله. ولی برای کار دقیق، یک قلم نوری (تبلت گرافیکی) جداگانه هم بهتر است و هم ارزان‌تر تمام می‌شود.', 'stocksystem' ) ),
			),
		),
	);
}

/** General questions, on the hub and under every major. */
function stocksystem_majors_common_faq() {
	return array(
		array( __( 'لپ‌تاپ استوک برای دانشگاه انتخاب خوبی است؟', 'stocksystem' ), __( 'اگر از سری‌های تجاری باشد، بله؛ مثل Dell Latitude و Precision، HP EliteBook و ZBook و Lenovo ThinkPad. این لپ‌تاپ‌ها برای سال‌ها کار روزانه در شرکت‌ها ساخته شده‌اند و بدنه، کیبورد و خنک‌کننده‌شان از لپ‌تاپ نوِ هم‌قیمت بهتر است. هر دستگاه پیش از ارسال تست می‌شود و برگهٔ نتیجهٔ تست همراهش می‌آید.', 'stocksystem' ) ),
		array( __( 'رم ۸ گیگ کافی است یا ۱۶ گیگ بگیرم؟', 'stocksystem' ), __( 'برای حسابداری، علوم پزشکی و علوم انسانی، ۸ گیگ کافی است. برای برنامه‌نویسی، متلب، اتوکد و نرم‌افزارهای مهندسی ۱۶ گیگ بگیرید، و برای رندر و پروژه‌های سه‌بعدی بزرگ ۳۲ گیگ.', 'stocksystem' ) ),
		array( __( 'امکان خرید قسطی دارید؟', 'stocksystem' ), __( 'فعلاً نه. فروش فقط نقدی است.', 'stocksystem' ) ),
		array( __( 'گارانتی دستگاه‌ها چطور است؟', 'stocksystem' ), sprintf( /* translators: %s: warranty text */ __( 'همهٔ دستگاه‌ها از روز تحویل %s دارند و پیش از ارسال تست می‌شوند. تا ۷ روز بعد از تحویل هم می‌توانید از خرید انصراف دهید.', 'stocksystem' ), stocksystem_business( 'warranty_text' ) ) ),
	);
}
