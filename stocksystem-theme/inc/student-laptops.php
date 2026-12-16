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

/**
 * Budget buttons: million toman; 0 = «پیشنهاد ما» (each major's own sensible
 * ceiling), -1 = «مهم نیست» (the best we have).
 */
function stocksystem_majors_budgets() {
	return array(
		0   => __( 'پیشنهاد ما', 'stocksystem' ),
		60  => __( 'تا ۶۰ میلیون', 'stocksystem' ),
		100 => __( 'تا ۱۰۰ میلیون', 'stocksystem' ),
		150 => __( 'تا ۱۵۰ میلیون', 'stocksystem' ),
		200 => __( 'تا ۲۰۰ میلیون', 'stocksystem' ),
		300 => __( 'تا ۳۰۰ میلیون', 'stocksystem' ),
		-1  => __( 'مهم نیست', 'stocksystem' ),
	);
}

/** ?budget= from the request, limited to the buttons. */
function stocksystem_majors_requested_budget() {
	$b = isset( $_GET['budget'] ) ? (int) $_GET['budget'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
	return array_key_exists( $b, stocksystem_majors_budgets() ) ? $b : 0;
}

/** «512GB SSD», «1TB HDD» → GB. */
function stocksystem_majors_storage_gb( $text ) {
	$text = strtolower( stocksystem_to_latin_digits( (string) $text ) );
	if ( preg_match( '/(\d+(?:\.\d+)?)\s*tb/', $text, $m ) ) {
		return (float) $m[1] * 1024;
	}
	return preg_match( '/(\d+)\s*gb/', $text, $m ) ? (float) $m[1] : 0;
}

/** 0 none, 1 basic dedicated (MX…), 2 workstation/gaming class. */
function stocksystem_majors_gpu_tier( array $row ) {
	if ( ! $row['dedicated'] ) {
		return 0;
	}
	return preg_match( '/quadro|rtx|gtx|\b[at]\d{3,4}\b|radeon pro|firepro/i', $row['gpu'] ) ? 2 : 1;
}

/**
 * How much machine this is, for a use — what a bigger budget buys. For
 * light uses that's comfort (new CPU, RAM, touch, light body, sharp
 * screen), not a heavy workstation; for heavy uses it's graphics and power.
 */
function stocksystem_majors_richness( array $row, $usage ) {
	$heavy = in_array( $usage, array( 'engineering', 'graphic', 'gaming' ), true );
	$res   = (string) $row['res'];
	$gpu   = stocksystem_majors_gpu_tier( $row );
	$sharp = preg_match( '/2k|4k|uhd|qhd|retina|2256|2560|3840/i', $res ) ? 1.5 : ( preg_match( '/fhd|1920/i', $res ) ? 0.5 : 0 );
	$big   = stocksystem_majors_storage_gb( $row['storage'] ) >= 512 ? 1 : 0;

	if ( $heavy || 'programming' === $usage ) {
		return min( $row['power'], 22 ) + min( $row['ram'], 64 ) / 4 + $big + $sharp
			+ ( 'programming' === $usage ? array( 0, 0.5, 1 )[ $gpu ] : array( 0, 2, 6 )[ $gpu ] );
	}

	$light = $row['size'] > 0 && $row['size'] <= 13.5 ? 1.5 : ( $row['size'] > 0 && $row['size'] <= 14 ? 1 : 0 );
	$work  = in_array( 'ورک‌استیشن', $row['tags'], true ) || 2 === $gpu;
	// Past a 10th–11th gen i5 more CPU doesn't help office work; a heavy
	// workstation is the wrong way to spend more on it.
	return min( $row['power'], 15 ) + min( $row['ram'], 16 ) / 4 + $big + $sharp + $light
		+ ( $row['touch'] ? 1.5 : 0 ) - ( $work ? 6 : 0 );
}

/** What a machine has beyond what the use needs, in plain words (max 3). */
function stocksystem_majors_extras( array $row, $usage ) {
	$out  = array();
	$gen  = (int) stocksystem_guide_number( $row['gen'] );
	$easy = in_array( $usage, array( 'office' ), true );

	if ( $row['ram'] >= 32 ) {
		$out[] = __( 'رم ۳۲ گیگ برای پروژه‌های سنگین', 'stocksystem' );
	} elseif ( $row['ram'] >= 16 && ( $easy || 'graphic' === $usage ) ) {
		$out[] = __( 'رم ۱۶ گیگ؛ چند برنامه و کلی تب هم‌زمان بدون کندی', 'stocksystem' );
	}
	if ( $gen >= 11 && $gen < 100 ) {
		$out[] = __( 'پردازندهٔ نسل جدید؛ سریع‌تر و کم‌مصرف‌تر', 'stocksystem' );
	}
	if ( 2 === stocksystem_majors_gpu_tier( $row ) && ! $easy ) {
		$out[] = __( 'کارت گرافیک حرفه‌ای برای رندر و سه‌بعدی', 'stocksystem' );
	} elseif ( $row['dedicated'] && $easy ) {
		$out[] = __( 'کارت گرافیک مجزا، اگر بعداً سراغ نرم‌افزار سنگین‌تر رفتید', 'stocksystem' );
	}
	if ( $row['touch'] ) {
		$out[] = __( 'صفحهٔ لمسی برای جزوه‌نویسی و PDF', 'stocksystem' );
	}
	if ( preg_match( '/2k|4k|uhd|qhd|retina|2256|2560|3840/i', (string) $row['res'] ) ) {
		$out[] = __( 'صفحهٔ با وضوح بالا و تصویر شفاف‌تر', 'stocksystem' );
	}
	if ( stocksystem_majors_storage_gb( $row['storage'] ) >= 512 ) {
		$out[] = __( 'حافظهٔ ۵۱۲ گیگ یا بیشتر', 'stocksystem' );
	}
	if ( $row['size'] > 0 && $row['size'] <= 13.5 ) {
		$out[] = __( 'سبک و جمع‌وجور برای هر روز همراه داشتن', 'stocksystem' );
	}
	return array_slice( $out, 0, 3 );
}

/**
 * Picks for one major at a chosen budget (toman; INF = no limit): the two
 * richest machines that fit — a bigger budget buys more, and we say what —
 * plus a cheaper one that still does the job, when there is one.
 */
function stocksystem_majors_pick_budget( $usage, $budget, $value_budget ) {
	$best  = array(); // id => richest config within budget.
	$cheap = array(); // id => cheapest qualifying config, any price.
	foreach ( stocksystem_guide_catalog( 'laptop' ) as $row ) {
		if ( null === stocksystem_guide_score( $row, $usage, 'laptop' ) ) {
			continue;
		}
		// A little credit for using the budget: someone ready to spend more
		// gets the nicer machine, not the cheapest of equals.
		$row['rich'] = stocksystem_majors_richness( $row, $usage ) + ( is_finite( $budget ) ? 2 * $row['price'] / $budget : 0 ) - $row['price'] / 1e10;
		if ( ! isset( $cheap[ $row['id'] ] ) || $row['price'] < $cheap[ $row['id'] ]['price'] ) {
			$cheap[ $row['id'] ] = $row;
		}
		if ( $row['price'] <= $budget && ( ! isset( $best[ $row['id'] ] ) || $row['rich'] > $best[ $row['id'] ]['rich'] ) ) {
			$best[ $row['id'] ] = $row;
		}
	}

	// Our usual pick for this use (the «پیشنهاد ما» first machine).
	$usual = stocksystem_guide_recommend( array( 'device' => 'laptop', 'usage' => $usage, 'budget' => $value_budget ) );
	$value = ! empty( $usual['products'][0] ) && empty( $usual['note'] ) && $usual['products'][0]['amount'] <= $budget ? $usual['products'][0] : null;

	$by_price = function ( $a, $b ) {
		return $a['price'] <=> $b['price'];
	};

	if ( ! $best ) {
		uasort( $cheap, $by_price );
		$rows = array_slice( array_values( $cheap ), 0, 3 );
		return array(
			'products' => array_map(
				function ( $row ) use ( $usage ) {
					return stocksystem_guide_card( $row, $usage, 'laptop', false );
				},
				$rows
			),
			'note'     => $rows ? __( 'با این بودجه دستگاه مناسبی برای این رشته موجود نداریم؛ نزدیک‌ترین گزینه‌ها این‌ها هستند:', 'stocksystem' ) : '',
		);
	}

	uasort(
		$best,
		function ( $a, $b ) {
			return $b['rich'] <=> $a['rich'];
		}
	);
	$ranked = array_values( $best );
	$rows   = array_slice( $ranked, 0, 2 );
	$labels = array( __( 'بهترین در این بودجه', 'stocksystem' ), '' );

	$products = array();
	foreach ( $rows as $i => $row ) {
		$card           = stocksystem_guide_card( $row, $usage, 'laptop', 0 === $i );
		$card['label']  = $labels[ $i ];
		$card['extras'] = stocksystem_majors_extras( $row, $usage );
		$products[]     = $card;
	}

	// A cheaper machine that still does the job: our usual pick, when it
	// saves real money; otherwise the next richest.
	if ( $value && $value['amount'] <= 0.8 * $rows[0]['price'] && ! in_array( (int) $value['id'], array_map( 'intval', wp_list_pluck( $rows, 'id' ) ), true ) ) {
		$value['label']  = __( 'اقتصادی‌تر، برای این کار کافی', 'stocksystem' );
		$value['extras'] = array();
		$products[]      = $value;
	} elseif ( isset( $ranked[2] ) ) {
		$card           = stocksystem_guide_card( $ranked[2], $usage, 'laptop', false );
		$card['label']  = '';
		$card['extras'] = stocksystem_majors_extras( $ranked[2], $usage );
		$products[]     = $card;
	}
	return array(
		'products' => $products,
		'note'     => '',
	);
}

/**
 * Picks for every major. With «پیشنهاد ما» a machine shows in one section
 * only; with a chosen budget each section stands alone.
 *
 * @param int $budget Million toman from stocksystem_majors_budgets().
 */
function stocksystem_majors_picks( $budget = 0 ) {
	$out  = array();
	$seen = array();
	foreach ( stocksystem_majors() as $key => $major ) {
		if ( 0 === (int) $budget ) {
			$args = array(
				'device' => 'laptop',
				'usage'  => $major['usage'],
				'budget' => $major['budget'] * 1000000,
			);
			$res  = stocksystem_guide_recommend( $args + array( 'exclude' => $seen ) );
			if ( empty( $res['products'] ) ) {
				$res = stocksystem_guide_recommend( $args ); // Repeating beats an empty section.
			}
		} else {
			// The visitor chose a budget: each section stands alone (they read
			// their own major), so no skipping machines shown elsewhere.
			$limit = $budget < 0 ? INF : $budget * 1000000;
			$res   = stocksystem_majors_pick_budget( $major['usage'], $limit, $major['budget'] * 1000000 );
			// Far more than the job needs: say what's enough, and what the extra buys.
			$first = ! empty( $res['products'] ) ? $res['products'][0] : null;
			$last  = ! empty( $res['products'] ) ? end( $res['products'] ) : null;
			if ( empty( $res['note'] ) && $last && ! empty( $last['label'] ) && $first['amount'] > 1.25 * $last['amount'] ) {
				$res['hint'] = sprintf(
					/* translators: %s: amount */
					__( 'برای کارهای این رشته، دستگاهی حدود %s هم کاملاً جواب می‌دهد (آخرین پیشنهاد). اگر بیشتر خرج کنید، چیزهایی که زیر هر دستگاه نوشته‌ایم را اضافه می‌گیرید.', 'stocksystem' ),
					stocksystem_guide_money_short( $last['amount'] )
				);
			}
		}
		foreach ( $res['products'] as $p ) {
			$seen[] = (int) $p['id'];
		}
		$out[ $key ] = $res;
	}
	return $out;
}

/** One section's picks as HTML (the page and the REST refresh share it). */
function stocksystem_majors_picks_html( array $res ) {
	ob_start();
	if ( ! empty( $res['hint'] ) ) {
		echo '<p class="majors__hint">' . esc_html( $res['hint'] ) . '</p>';
	}
	if ( ! empty( $res['note'] ) ) {
		echo '<p class="majors__note">' . esc_html( $res['note'] ) . '</p>';
	}
	foreach ( $res['products'] as $i => $p ) {
		$label = isset( $p['label'] ) ? $p['label'] : ( 0 === $i && empty( $res['note'] ) ? __( 'پیشنهاد اول', 'stocksystem' ) : '' );
		$spec  = '' === $p['spec'] ? '' : implode(
			' · ',
			array_map(
				function ( $v ) {
					return '<bdi>' . esc_html( $v ) . '</bdi>';
				},
				explode( ' · ', $p['spec'] )
			)
		);
		?>
		<a class="majors-pick" href="<?php echo esc_url( $p['url'] ); ?>">
			<span class="majors-pick__media"><img src="<?php echo esc_url( $p['image'] ); ?>" alt="<?php echo esc_attr( $p['name'] ); ?>" loading="lazy" width="120" height="120"></span>
			<span class="majors-pick__body">
				<?php if ( $label ) : ?>
					<span class="majors-pick__badge"><?php echo esc_html( $label ); ?></span>
				<?php endif; ?>
				<span class="majors-pick__name"><?php echo esc_html( $p['name'] ); ?></span>
				<?php if ( $spec ) : ?>
					<span class="majors-pick__spec"><?php echo $spec; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></span>
				<?php endif; ?>
				<?php if ( ! empty( $p['extras'] ) ) : ?>
					<span class="majors-pick__extras"><?php echo esc_html( __( 'این‌ها هم به کارتان می‌آید:', 'stocksystem' ) . ' ' . implode( '، ', $p['extras'] ) ); ?></span>
				<?php elseif ( $p['why'] ) : ?>
					<span class="majors-pick__why"><?php echo esc_html( $p['why'] ); ?></span>
				<?php endif; ?>
				<span class="majors-pick__price"><?php echo esc_html( $p['price'] ); ?></span>
			</span>
		</a>
		<?php
	}
	if ( empty( $res['products'] ) && empty( $res['note'] ) ) {
		echo '<p class="majors__note">' . esc_html__( 'الان دستگاه موجودی برای این بخش نداریم؛ از مشاور خرید بپرسید تا موجودی بعدی را خبرتان کنیم.', 'stocksystem' ) . '</p>';
	}
	return ob_get_clean();
}

/** GET stocksystem/v1/majors?budget=100 → { sections: { key: html } }. */
function stocksystem_majors_routes() {
	register_rest_route(
		'stocksystem/v1',
		'/majors',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function () {
				$out = array();
				foreach ( stocksystem_majors_picks( stocksystem_majors_requested_budget() ) as $key => $res ) {
					$out[ $key ] = stocksystem_majors_picks_html( $res );
				}
				return array( 'sections' => $out );
			},
		)
	);
}
add_action( 'rest_api_init', 'stocksystem_majors_routes' );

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
		stocksystem_enqueue_script( 'stocksystem-student-laptops', 'student-laptops.js', array() );
		wp_localize_script( 'stocksystem-student-laptops', 'stocksystemMajors', array( 'api' => esc_url_raw( rest_url( 'stocksystem/v1/majors' ) ) ) );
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
