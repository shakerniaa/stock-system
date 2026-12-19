<?php
/**
 * Terms/privacy/FAQ content. Source: 14 Support Pages.dc.html (14-A
 * terms template, 14-B FAQ, 14-D privacy). 14-C's installment guide +
 * live calculator is **not built** — installments are out of scope for
 * v1 per decision #6, and a calculator with no real product/gateway
 * behind it would just be UI theater.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Terms & conditions body, as [id, title, html] sections — same shape
 * as stocksystem_repair_steps() rather than real post_content, so the
 * page can build its own sticky-TOC sidebar without re-parsing HTML.
 * Warranty length comes from stocksystem_business() so it never drifts
 * from the 1-month figure again (decision #5 — the design's own 18/6-
 * month table is exactly the kind of drift that correction guards
 * against, so it's replaced with one paragraph instead of carried
 * over). Sections 5–7 (shipping, disputes) aren't written out in the
 * source file at all — it stops after section 4 — so this fills them
 * in from decisions #4/#7 rather than leaving a numbered gap. An
 * installments section is deliberately not numbered in here per
 * decision #6 — nothing to explain about a feature that doesn't exist.
 */
/**
 * Screen halo / backlight bleed is not a fault; lines, dead pixels or
 * dead pixels that show on every colour are (owner, 2026-12-19; «لکه» dropped as easy to misread). One wording,
 * used by the terms, the FAQ, the test sheet and the product test report.
 */
function stocksystem_display_policy() {
	return __( 'هالهٔ نور یا نشت نور بک‌لایت (روشنایی کم در لبه‌ها یا گوشه‌های صفحه که فقط روی زمینهٔ مشکی دیده می‌شود) در نمایشگرهای LCD طبیعی است و ایراد یا خرابی محسوب نمی‌شود. خرابی صفحه‌نمایش یعنی خط یا پیکسل سوخته‌ای که روی همهٔ رنگ‌ها به‌وضوح دیده شود.', 'stocksystem' );
}

/** Short form for the test sheet and the product page. */
function stocksystem_display_policy_short() {
	return __( 'هاله یا نشت نوری که فقط روی زمینهٔ مشکی دیده شود، ایراد نیست؛ ایراد صفحه یعنی خط یا پیکسل سوخته‌ای که روی همهٔ رنگ‌ها دیده شود.', 'stocksystem' );
}

function stocksystem_display_policy_faq() {
	return array(
		'category' => 'warranty',
		'question' => __( 'هاله یا نشت نور روی صفحه ایراد حساب می‌شود؟', 'stocksystem' ),
		'answer'   => __( 'نه. کمی هاله یا نشت نور از لبه‌های صفحه که فقط روی زمینهٔ مشکی یا در اتاق تاریک دیده می‌شود، در بیشتر نمایشگرهای LCD، حتی دستگاه نو، طبیعی است و خرابی محسوب نمی‌شود. خرابی صفحه یعنی خط یا پیکسل سوخته‌ای که روی همهٔ رنگ‌ها به‌وضوح دیده شود. این موارد پیش از ارسال تست و در برگهٔ تست ثبت می‌شوند و اگر در دورهٔ گارانتی پیش بیایند، مشمول گارانتی‌اند.', 'stocksystem' ),
	);
}

/**
 * Once: add the display rule to terms and FAQ text already saved in the
 * admin (defaults only cover sites that never saved), and bump the terms
 * page's «آخرین بازنگری».
 */
function stocksystem_display_policy_migrate() {
	$ver = (int) get_option( 'stocksystem_display_policy_ver' );
	if ( 3 <= $ver ) {
		return;
	}
	// v3: grade A's promise matches the rule too (term description is live
	// data, seeded only on theme switch).
	$grade_a = get_term_by( 'slug', 'a', 'product_grading' );
	if ( $grade_a && false !== strpos( $grade_a->description, 'لکه' ) ) {
		wp_update_term( $grade_a->term_id, 'product_grading', array( 'description' => str_replace( 'صفحه بدون پیکسل سوخته یا لکه', 'صفحه بدون خط و پیکسل سوخته', $grade_a->description ) ) );
	}
	if ( 2 === $ver ) {
		update_option( 'stocksystem_display_policy_ver', 3, false );
		return;
	}
	if ( 1 === $ver ) {
		// v2: «لکه» could be misread — the rule is lines and dead pixels only.
		$swap = array(
			'خرابی صفحه‌نمایش یعنی خط، پیکسل سوخته یا لکه‌ای که' => 'خرابی صفحه‌نمایش یعنی خط یا پیکسل سوخته‌ای که',
			'خرابی صفحه یعنی خط، پیکسل سوخته یا لکه‌ای که'       => 'خرابی صفحه یعنی خط یا پیکسل سوخته‌ای که',
		);
		foreach ( array( 'stocksystem_terms', 'stocksystem_faq' ) as $name ) {
			$value = get_option( $name );
			if ( is_array( $value ) ) {
				$json  = wp_json_encode( $value, JSON_UNESCAPED_UNICODE );
				$fixed = strtr( $json, $swap );
				if ( $fixed !== $json ) {
					update_option( $name, json_decode( $fixed, true ) );
				}
			}
		}
		update_option( 'stocksystem_display_policy_ver', 3, false );
		return;
	}

	$terms = get_option( 'stocksystem_terms' );
	if ( is_array( $terms ) && ! empty( $terms['sections'] ) && is_array( $terms['sections'] ) && false === strpos( wp_json_encode( $terms['sections'], JSON_UNESCAPED_UNICODE ), 'هاله' ) ) {
		$at = 0;
		foreach ( $terms['sections'] as $i => $row ) {
			if ( isset( $row['title'] ) && false !== strpos( $row['title'], 'تعریف' ) ) {
				$at = $i;
				break;
			}
		}
		$terms['sections'][ $at ]['body'] = trim( $terms['sections'][ $at ]['body'] ) . ' ' . stocksystem_display_policy();
		update_option( 'stocksystem_terms', $terms );
	}

	$faq = get_option( 'stocksystem_faq' );
	if ( is_array( $faq ) && ! empty( $faq['items'] ) && is_array( $faq['items'] ) && false === strpos( wp_json_encode( $faq['items'], JSON_UNESCAPED_UNICODE ), 'هاله' ) ) {
		$at = count( $faq['items'] );
		foreach ( $faq['items'] as $i => $row ) {
			if ( isset( $row['question'] ) && false !== strpos( $row['question'], 'باتری' ) ) {
				$at = $i + 1;
				break;
			}
		}
		array_splice( $faq['items'], $at, 0, array( stocksystem_display_policy_faq() ) );
		update_option( 'stocksystem_faq', $faq );
	}

	$page = function_exists( 'stocksystem_page_url_by_template' ) ? get_pages( array( 'meta_key' => '_wp_page_template', 'meta_value' => 'page-templates/terms.php', 'number' => 1 ) ) : array();
	if ( $page ) {
		wp_update_post( array( 'ID' => $page[0]->ID ) ); // Touch: «آخرین بازنگری» = today.
	}
	if ( function_exists( 'wpsc_delete_post_cache' ) ) {
		foreach ( array( '/terms/', '/faq/' ) as $path ) {
			$id = url_to_postid( home_url( $path ) );
			if ( $id ) {
				wpsc_delete_post_cache( $id );
			}
		}
	}

	update_option( 'stocksystem_display_policy_ver', 3, false );
}
add_action( 'admin_init', 'stocksystem_display_policy_migrate' );

function stocksystem_terms_sections_default() {
	$sections = array(
		array(
			'id'    => 'definition',
			'title' => __( '۱. تعریف کالای استوک', 'stocksystem' ),
			'body'  => __( 'کالای استوک، دستگاه کارکردهٔ دست‌دوم است که در کارگاه ما تست سخت‌افزاری کامل شده و بر اساس جدول درجه‌بندی (A تا C) قیمت‌گذاری می‌شود. خش، رنگ‌پریدگی بدنه و کاهش ظرفیت باتری در محدودهٔ اعلام‌شدهٔ هر درجه، ایراد محسوب نمی‌شود. درجهٔ هر دستگاه و درصد سلامت باتری، هم در صفحهٔ محصول و هم روی برگهٔ تست داخل جعبه درج می‌شود.', 'stocksystem' ) . ' ' . stocksystem_display_policy(),
		),
		array(
			'id'    => 'order-price',
			'title' => __( '۲. ثبت سفارش و قیمت', 'stocksystem' ),
			'body'  => __( 'قیمت‌ها تا لحظهٔ پرداخت معتبرند. اگر پس از ثبت سفارش، کالا موجود نباشد یا قیمت به‌دلیل خطای سیستمی اشتباه درج شده باشد، سفارش لغو و مبلغ حداکثر ظرف ۷۲ ساعت کاری بازگردانده می‌شود. سفارش با پرداخت موفق قطعی می‌شود، نه با افزودن به سبد. فاکتور رسمی با احتساب مالیات، در صورت درخواست هنگام ثبت سفارش صادر می‌شود.', 'stocksystem' ),
		),
		array(
			'id'    => 'warranty',
			'title' => __( '۳. گارانتی و پشتیبانی', 'stocksystem' ),
			'body'  => null, // Rendered specially in the template — pulls stocksystem_business('warranty_text').
		),
		array(
			'id'    => 'returns',
			'title' => __( '۴. انصراف از خرید و مرجوعی', 'stocksystem' ),
			'body'  => __( 'طبق ماده ۳۷ قانون تجارت الکترونیکی، تا ۷ روز کاری پس از تحویل حق انصراف از خرید دارید. درخواست را از «حساب کاربری ← سفارش‌ها» ثبت کنید و تا هماهنگی ما دستگاه را ارسال نکنید. دستگاه باید در همان وضعیت تحویل برگردد: بدون آسیب یا خط‌وخش تازه، بدون باز شدن یا تعویض قطعه، همراه جعبه، شارژر، برگهٔ تست و همهٔ متعلقات؛ هزینهٔ آسیب یا کسری متعلقات از مبلغ بازپرداختی کسر می‌شود. هزینهٔ ارسال برگشت با خریدار است، مگر اینکه ایراد فنی یا مغایرت با مشخصات اعلام‌شده تأیید شود. مبلغ پس از رسیدن و بررسی دستگاه به حساب شما برگردانده می‌شود.', 'stocksystem' ),
		),
		array(
			'id'    => 'shipping',
			'title' => __( '۵. ارسال و تحویل', 'stocksystem' ),
			'body'  => null, // Rendered specially — pulls stocksystem_business('address').
		),
		array(
			'id'    => 'disputes',
			'title' => __( '۶. حل اختلاف', 'stocksystem' ),
			'body'  => __( 'هر اختلاف ابتدا از طریق پشتیبانی حل می‌شود. در صورت عدم توافق، مرجع رسیدگی مراجع قانونی ذی‌صلاح در جمهوری اسلامی ایران است.', 'stocksystem' ),
		),
	);

	return $sections;
}

/** Default terms sections as editable rows (title + body text) — warranty/shipping bodies filled in from the store settings. */
function stocksystem_terms_rows_default() {
	$rows = array();

	foreach ( stocksystem_terms_sections_default() as $section ) {
		if ( 'warranty' === $section['id'] ) {
			$body = sprintf( /* translators: %s: warranty text */ __( 'همهٔ دستگاه‌ها از روز تحویل، %s دارند. هر دستگاه پیش از ارسال تست می‌شود و نتیجه در «برگهٔ تست» همراه دستگاه و در صفحهٔ سفارش شما ثبت است؛ ایرادی که در این برگه آمده، مشمول گارانتی نیست. در دورهٔ گارانتی، ایراد فنی پس از بررسی تعمیر می‌شود و اگر تعمیر ممکن نباشد، دستگاه تعویض یا مبلغ آن بازپرداخت می‌شود. ضربه، نفوذ مایعات، نوسان برق، باز شدن دستگاه یا تعویض قطعه توسط دیگران گارانتی را باطل می‌کند. درخواست گارانتی را از «حساب کاربری ← سفارش‌ها ← همان سفارش» ثبت کنید.', 'stocksystem' ), stocksystem_business( 'warranty_text' ) );
		} elseif ( 'shipping' === $section['id'] ) {
			$body = __( 'سفارش‌ها پس از تست فنی و بسته‌بندی، با پست یا تیپاکس به سراسر کشور ارسال می‌شوند. هزینهٔ ارسال به‌صورت پس‌کرایه هنگام تحویل به شرکت حمل پرداخت می‌شود و در مبلغ سفارش حساب نمی‌شود. امکان تحویل حضوری سفارش هم وجود دارد.', 'stocksystem' );
		} else {
			$body = $section['body'];
		}
		$rows[] = array( 'title' => $section['title'], 'body' => $body );
	}

	return $rows;
}

/** Terms sections for the page: id, title, body (text/HTML). Edited in «استوک سیستم ← قوانین». */
function stocksystem_terms_sections() {
	$sections = array();

	foreach ( stocksystem_opt( 'terms', 'sections' ) as $i => $row ) {
		$sections[] = array( 'id' => 'section-' . ( $i + 1 ), 'title' => $row['title'], 'body' => $row['body'] );
	}

	return apply_filters( 'stocksystem_terms_sections', $sections );
}

/**
 * General FAQ, [category, question, answer], for /faq/. Category keys
 * feed the horizontal filter chips; 'quality'/'warranty'/'shipping'/
 * 'repair' only — no 'payment installments' category, matching the
 * terms page's silence on installments.
 */
function stocksystem_general_faq_items_default() {
	$items = array(
		array(
			'category' => 'quality',
			'question' => __( 'استوک با کارکرده چه فرقی دارد؟', 'stocksystem' ),
			'answer'   => __( 'کالای استوک، دستگاه کارکرده‌ای است که چرخهٔ استفادهٔ قبلی‌اش نامعلوم است. ما هر دستگاه استوک را تست و درجه‌بندی می‌کنیم و برگهٔ تست می‌دهیم.', 'stocksystem' ),
		),
		array(
			'category' => 'quality',
			'question' => __( 'درجه‌بندی A تا C یعنی چه؟', 'stocksystem' ),
			'answer'   => __( 'درجه فقط به وضعیت ظاهری بدنه و قاب مربوط است، نه سلامت فنی — سلامت فنی همهٔ درجه‌ها یکسان تست می‌شود. جزئیات کامل در صفحهٔ «وضعیت کالای استوک».', 'stocksystem' ),
		),
		array(
			'category' => 'warranty',
			'question' => __( 'اگر باتری زود خالی شد چه؟', 'stocksystem' ),
			'answer'   => __( 'درصد سلامت باتری هر دستگاه پیش از فروش اعلام می‌شود. افت غیرعادی باتری نسبت به عدد اعلام‌شده، در بازهٔ گارانتی مشمول تعویض است.', 'stocksystem' ),
		),
		stocksystem_display_policy_faq(),
		array(
			'category' => 'quality',
			'question' => __( 'امکان تست حضوری پیش از خرید هست؟', 'stocksystem' ),
			'answer'   => __( 'بله؛ در خرید حضوری می‌توانید پیش از خرید دستگاه را روشن و تست کنید. برای خرید اینترنتی هم گزارش تست هر دستگاه پیش از ارسال ثبت می‌شود.', 'stocksystem' ),
		),
		array(
			'category' => 'quality',
			'question' => __( 'ویندوز نصب است؟', 'stocksystem' ),
			'answer'   => __( 'ویندوز با لایسنس دیجیتال دستگاه نصب و فعال تحویل داده می‌شود. برای جزئیات مجوزهای اضافه (آفیس و مانند آن)، حین خرید با ما هماهنگ کنید.', 'stocksystem' ),
		),
		array(
			'category' => 'returns',
			'question' => __( 'مرجوعی چطور کار می‌کند؟', 'stocksystem' ),
			'answer'   => __( 'تا ۷ روز کاری پس از تحویل می‌توانید از خرید انصراف دهید (ماده ۳۷ قانون تجارت الکترونیکی) و تا پایان دورهٔ گارانتی، برای ایراد فنی درخواست گارانتی ثبت کنید؛ هر دو از «حساب کاربری ← سفارش‌ها». دستگاه باید سالم، بدون تغییر و با جعبه، برگهٔ تست و همهٔ متعلقات برگردد. هزینهٔ ارسال برگشت در انصراف با خریدار است و اگر ایراد فنی تأیید شود با ما.', 'stocksystem' ),
		),
		array(
			'category' => 'shipping',
			'question' => __( 'ارسال به شهرستان چند روز طول می‌کشد؟', 'stocksystem' ),
			'answer'   => __( 'بسته به مقصد و روش ارسال (پست یا تیپاکس) معمولاً چند روز کاری. کد رهگیری مرسوله را شرکت حمل مستقیم برایتان پیامک می‌کند.', 'stocksystem' ),
		),
		array(
			'category' => 'repair',
			'question' => __( 'تعمیر دستگاهی که از جای دیگر خریده‌ام را هم انجام می‌دهید؟', 'stocksystem' ),
			'answer'   => __( 'بله، تعمیرات تخصصی ما محدود به دستگاه‌های فروخته‌شده در استوک سیستم نیست. جزئیات در صفحهٔ «تعمیرات تخصصی».', 'stocksystem' ),
		),
	);

	if ( ! stocksystem_repair_enabled() ) {
		$items = array_values(
			array_filter(
				$items,
				function ( $item ) {
					return 'repair' !== ( $item['category'] ?? '' );
				}
			)
		);
	}

	return $items;
}

/** FAQ items: the rows saved in «استوک سیستم ← سوالات متداول», else the defaults. */
function stocksystem_general_faq_items() {
	return apply_filters( 'stocksystem_general_faq_items', stocksystem_opt( 'faq', 'items' ) );
}

/**
 * Category chip labels, in the order the filter row shows them.
 */
function stocksystem_faq_categories_default() {
	return array(
		'quality'  => __( 'کیفیت و درجه‌بندی', 'stocksystem' ),
		'warranty' => __( 'گارانتی', 'stocksystem' ),
		'shipping' => __( 'ارسال', 'stocksystem' ),
		'returns'  => __( 'مرجوعی', 'stocksystem' ),
		'repair'   => __( 'تعمیرات', 'stocksystem' ),
	);
}

/** Category filter chips: key => label, from «استوک سیستم ← سوالات متداول». */
function stocksystem_faq_categories() {
	$out = array();

	foreach ( stocksystem_opt( 'faq', 'categories' ) as $row ) {
		if ( '' !== $row['key'] && '' !== $row['label'] ) {
			$out[ $row['key'] ] = $row['label'];
		}
	}

	return $out;
}
