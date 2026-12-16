<?php
/**
 * «لپ‌تاپ مناسب هر رشته» — /student-laptop/.
 *
 * One indexable page for the searches students actually make («لپ تاپ
 * مناسب رشته حسابداری», «لپ تاپ برای مهندسی برق»…): per major, what the
 * software needs in plain words, then the three best in-stock picks from
 * the buying guide (inc/shop-assistant.php), server-rendered so Google sees
 * them, and a link into /guide/ to pick by budget.
 *
 * Each major has an anchor (#accounting, #civil…) so an Instagram DM can
 * link straight to the right section.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Majors, in page order. usage = stocksystem_guide_usages() key; budget =
 * a student's usual ceiling in million toman (the guide shows the closest
 * machines above it when nothing fits). Machines already shown in an
 * earlier section are skipped, so the page doesn't repeat itself.
 */
function stocksystem_majors() {
	return array(
		'accounting'  => array(
			'title' => __( 'حسابداری، مدیریت و اقتصاد', 'stocksystem' ),
			'also'  => __( 'مدیریت مالی، بازرگانی، صنعتی، دولتی، بانکداری', 'stocksystem' ),
			'usage' => 'office',
			'budget' => 100, // میلیون تومان؛ ۰ = بدون سقف
			'apps'  => __( 'اکسل، ورد، نرم‌افزارهای حسابداری (سپیدار، هلو، محک)، کلاس آنلاین', 'stocksystem' ),
			'need'  => array(
				__( 'پردازندهٔ Core i5 نسل ۸ به بالا کاملاً کافی است؛ i7 لازم نیست.', 'stocksystem' ),
				__( 'رم ۸ گیگ برای شروع، ۱۶ گیگ اگر هم‌زمان چند فایل اکسل سنگین و مرورگر باز می‌کنید.', 'stocksystem' ),
				__( 'هارد SSD (نه HDD) تا ویندوز و اکسل در چند ثانیه باز شوند.', 'stocksystem' ),
				__( 'صفحهٔ ۱۵.۶ اینچ با کیبورد عددی (Numpad) برای ورود عدد خیلی راحت‌تر است.', 'stocksystem' ),
			),
		),
		'computer'    => array(
			'title' => __( 'مهندسی کامپیوتر، نرم‌افزار و هوش مصنوعی', 'stocksystem' ),
			'also'  => __( 'علوم کامپیوتر، فناوری اطلاعات (IT)، HIT، علوم داده', 'stocksystem' ),
			'usage' => 'programming',
			'budget' => 130, // میلیون تومان؛ ۰ = بدون سقف
			'apps'  => __( 'VS Code، پایتون، Android Studio، ماشین مجازی و Docker، ژوپیتر', 'stocksystem' ),
			'need'  => array(
				__( 'رم ۱۶ گیگ مهم‌ترین چیز است؛ Android Studio و ماشین مجازی با ۸ گیگ کند می‌شوند.', 'stocksystem' ),
				__( 'پردازندهٔ Core i5 یا i7 نسل ۸ به بالا، و SSD حداقل ۲۵۶ (بهتر ۵۱۲) گیگ.', 'stocksystem' ),
				__( 'برای یادگیری هوش مصنوعی همین کافی است؛ آموزش مدل‌های بزرگ روی Google Colab یا سرور انجام می‌شود، نه لپ‌تاپ.', 'stocksystem' ),
				__( 'گرافیک مجزا برای برنامه‌نویسی لازم نیست؛ پولش را روی رم و پردازنده بگذارید.', 'stocksystem' ),
				__( 'دستگاه‌های زیر با رم پایه قیمت خورده‌اند؛ برای ارتقا به ۱۶ گیگ تماس بگیرید تا موجودی و قیمتش را هماهنگ کنیم.', 'stocksystem' ),
			),
		),
		'electrical'  => array(
			'title' => __( 'مهندسی برق، شیمی، نفت، صنایع و معدن', 'stocksystem' ),
			'also'  => __( 'برق قدرت و الکترونیک، انرژی، مواد، پلیمر، ریاضی و فیزیک', 'stocksystem' ),
			'usage' => 'programming',
			'budget' => 130, // میلیون تومان؛ ۰ = بدون سقف
			'apps'  => __( 'MATLAB و Simulink، Proteus، Aspen HYSYS، DIgSILENT، Minitab', 'stocksystem' ),
			'need'  => array(
				__( 'این نرم‌افزارها بیشتر به پردازنده و رم فشار می‌آورند تا کارت گرافیک.', 'stocksystem' ),
				__( 'Core i7 (ترجیحاً نسل ۸ به بالا) و رم ۱۶ گیگ برای شبیه‌سازی‌های پایان‌نامه و ارشد.', 'stocksystem' ),
				__( 'SSD تا نصب و اجرای MATLAB سریع باشد؛ گرافیک مجزا الزامی نیست.', 'stocksystem' ),
				__( 'قیمت‌های زیر با رم پایه است؛ ارتقای رم را تلفنی هماهنگ کنید.', 'stocksystem' ),
			),
		),
		'civil'       => array(
			'title' => __( 'عمران، معماری، مکانیک و نقشه‌کشی', 'stocksystem' ),
			'also'  => __( 'طراحی صنعتی، مکانیک خودرو، شهرسازی', 'stocksystem' ),
			'usage' => 'engineering',
			'budget' => 200, // میلیون تومان؛ ۰ = بدون سقف
			'apps'  => __( 'AutoCAD، ETABS و SAFE، Revit، SketchUp و Lumion، 3ds Max، SolidWorks و CATIA', 'stocksystem' ),
			'need'  => array(
				__( 'کارت گرافیک مجزا (ترجیحاً سری Quadro یا RTX) برای مدل سه‌بعدی و رندر لازم است.', 'stocksystem' ),
				__( 'پردازندهٔ سری H (مثل i7-8850H) که زیر بار طولانی افت نکند.', 'stocksystem' ),
				__( 'رم ۱۶ گیگ حداقل؛ برای رندر و پروژه‌های بزرگ ۳۲ گیگ.', 'stocksystem' ),
				__( 'لپ‌تاپ‌های ورک‌استیشن (Precision، ZBook) دقیقاً برای همین کارها ساخته شده‌اند.', 'stocksystem' ),
			),
		),
		'graphic'     => array(
			'title' => __( 'گرافیک، طراحی لباس و عکاسی', 'stocksystem' ),
			'also'  => __( 'طراحی داخلی، انیمیشن، تدوین سبک', 'stocksystem' ),
			'usage' => 'graphic',
			'budget' => 150, // میلیون تومان؛ ۰ = بدون سقف
			'apps'  => __( 'فتوشاپ، ایلاستریتور، کورل، لایت‌روم، CLO 3D و Optitex برای طراحی لباس', 'stocksystem' ),
			'need'  => array(
				__( 'صفحهٔ Full HD یا بالاتر با رنگ درست؛ برای گرافیک مهم‌ترین بخش لپ‌تاپ همین است.', 'stocksystem' ),
				__( 'رم ۱۶ گیگ برای فایل‌های لایه‌دار فتوشاپ.', 'stocksystem' ),
				__( 'برای CLO 3D و طراحی سه‌بعدی لباس، کارت گرافیک مجزا کمک زیادی می‌کند.', 'stocksystem' ),
			),
		),
		'medical'     => array(
			'title' => __( 'پزشکی، پرستاری و رشته‌های علوم پزشکی', 'stocksystem' ),
			'also'  => __( 'اتاق عمل، مامایی، پیراپزشکی، میکروبیولوژی، داروسازی، تجربی', 'stocksystem' ),
			'usage' => 'office',
			'budget' => 100, // میلیون تومان؛ ۰ = بدون سقف
			'apps'  => __( 'کتاب و جزوهٔ PDF، کلاس آنلاین، پاورپوینت، اطلس‌ها و نرم‌افزارهای آموزشی', 'stocksystem' ),
			'need'  => array(
				__( 'نرم‌افزار سنگینی ندارید؛ Core i5 و رم ۸ گیگ با SSD کاملاً کافی است.', 'stocksystem' ),
				__( 'وزن کم و باتری خوب مهم‌تر از قدرت است، چون لپ‌تاپ هر روز همراهتان است.', 'stocksystem' ),
				__( 'صفحهٔ لمسی یا مدل ۲ در ۱ برای خواندن و حاشیه‌نویسی روی PDF خیلی کاربردی است.', 'stocksystem' ),
			),
		),
		'humanities'  => array(
			'title' => __( 'علوم انسانی، روانشناسی، حقوق و دبیری', 'stocksystem' ),
			'also'  => __( 'دانشگاه فرهنگیان، زبان، علوم تربیتی، ادبیات', 'stocksystem' ),
			'usage' => 'office',
			'budget' => 80, // میلیون تومان؛ ۰ = بدون سقف
			'apps'  => __( 'ورد و پاورپوینت، SPSS، کلاس آنلاین، فیلم آموزشی', 'stocksystem' ),
			'need'  => array(
				__( 'یک لپ‌تاپ سالم با SSD و رم ۸ گیگ همهٔ کارهای این رشته‌ها را انجام می‌دهد.', 'stocksystem' ),
				__( 'برای این کار، لپ‌تاپ تجاری استوک با قیمت منطقی بهتر از لپ‌تاپ نوِ ارزان است: بدنه و کیبورد محکم‌تر و عمر بیشتر.', 'stocksystem' ),
			),
		),
	);
}

/** Server-rendered picks for every major; a machine shows in one section only. */
function stocksystem_majors_picks() {
	$out  = array();
	$seen = array();
	foreach ( stocksystem_majors() as $key => $major ) {
		$args = array(
			'device' => 'laptop',
			'usage'  => $major['usage'],
			'budget' => $major['budget'] * 1000000,
		);
		$res  = stocksystem_guide_recommend( $args + array( 'exclude' => $seen ) );
		if ( empty( $res['products'] ) ) {
			// Ran out of different machines: repeating beats an empty section.
			$res = stocksystem_guide_recommend( $args );
		}
		foreach ( $res['products'] as $p ) {
			$seen[] = (int) $p['id'];
		}
		$out[ $key ] = $res;
	}
	return $out;
}

/** /guide/ link for a use («با بودجهٔ خودتان»). */
function stocksystem_majors_guide_url( $usage ) {
	$id  = (int) get_option( 'stocksystem_guide_page' );
	$url = $id ? get_permalink( $id ) : home_url( '/guide/' );
	return add_query_arg( 'usage', $usage, $url );
}

/** The page; created once, with its Yoast title and description. */
function stocksystem_majors_page_ensure() {
	if ( get_option( 'stocksystem_majors_page' ) ) {
		return;
	}
	$page = get_page_by_path( 'student-laptop' );
	$id   = $page ? $page->ID : wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'لپ‌تاپ مناسب هر رشتهٔ دانشگاهی', 'stocksystem' ),
			'post_name'    => 'student-laptop',
			'post_content' => '',
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wp_page_template', 'page-templates/student-laptops.php' );
		update_post_meta( $id, '_yoast_wpseo_title', __( 'لپ تاپ مناسب هر رشته دانشگاهی | راهنمای خرید لپ تاپ دانشجویی %%sep%% %%sitename%%', 'stocksystem' ) );
		update_post_meta( $id, '_yoast_wpseo_metadesc', __( 'لپ تاپ مناسب رشته حسابداری، مهندسی کامپیوتر، برق، عمران، معماری، پزشکی و علوم انسانی: چه مشخصاتی لازم است و کدام مدل‌های موجود با چه قیمتی پیشنهاد می‌شود.', 'stocksystem' ) );
		update_post_meta( $id, '_yoast_wpseo_focuskw', __( 'لپ تاپ مناسب رشته', 'stocksystem' ) );
		update_option( 'stocksystem_majors_page', (int) $id, false );
	}
}
add_action( 'admin_init', 'stocksystem_majors_page_ensure' );

function stocksystem_majors_is_page() {
	return is_page_template( 'page-templates/student-laptops.php' );
}

function stocksystem_majors_enqueue() {
	if ( stocksystem_majors_is_page() ) {
		stocksystem_enqueue_style( 'stocksystem-student-laptops', 'components/student-laptops.css', array( 'stocksystem-buttons' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'stocksystem_majors_enqueue', 41 );

/** Link to the page, for other templates (guide page, blog). '' until it exists. */
function stocksystem_majors_url( $anchor = '' ) {
	$id = (int) get_option( 'stocksystem_majors_page' );
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		return '';
	}
	return get_permalink( $id ) . ( $anchor ? '#' . $anchor : '' );
}
