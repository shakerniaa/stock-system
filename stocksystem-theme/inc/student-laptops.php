<?php
/**
 * «لپ‌تاپ دانشجویی» — /student-laptop/ (hub: pick your major) and one page
 * per major (/student-laptop/accounting/ …: pick your budget, see three
 * machines). Short link: /student.
 *
 * Everything on sale comes live from the catalogue (the buying guide's
 * stocksystem_guide_catalog()), so new products appear on their own; the
 * cached HTML is purged whenever a product changes. The text per major is
 * in inc/student-laptops-content.php.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/student-laptops-content.php';

/**
 * Budget buttons, million toman. 0 = «پیشنهاد ما» (the major's own sensible
 * ceiling; shown before anyone picks), -1 = «مهم نیست».
 */
function stocksystem_majors_budgets() {
	return array(
		80  => __( 'تا ۸۰ میلیون', 'stocksystem' ),
		120 => __( 'تا ۱۲۰ میلیون', 'stocksystem' ),
		200 => __( 'تا ۲۰۰ میلیون', 'stocksystem' ),
		-1  => __( 'مهم نیست', 'stocksystem' ),
	);
}

/** ?budget= from the request: a button value, or 0. */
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
	// Tags aren't always filled in: the model line tells a workstation too.
	$work  = stocksystem_majors_is_workstation( $row );
	// Past a 10th–11th gen i5 more CPU doesn't help office work; a heavy
	// workstation is the wrong way to spend more on it.
	return min( $row['power'], 15 ) + min( $row['ram'], 16 ) / 4 + $big + $sharp + $light
		+ ( $row['touch'] ? 1.5 : 0 ) - ( $work ? 20 : 0 ); // Workstations only if nothing else fits.
}

/** Workstation class (tag, pro graphics or the model line). */
function stocksystem_majors_is_workstation( array $row ) {
	return in_array( 'ورک‌استیشن', $row['tags'], true ) || 2 === stocksystem_majors_gpu_tier( $row ) || preg_match( '/precision|zbook|thinkpad\s*p\d/i', $row['name'] );
}

/**
 * Does this configuration suit a major's use? The guide's own bar, and for
 * office majors not a workstation (more machine than the job, more weight).
 */
function stocksystem_majors_fits( array $row, $usage, $key = '' ) {
	if ( null === stocksystem_guide_score( $row, $usage, 'laptop' ) ) {
		return false;
	}
	if ( 'office' === $usage && stocksystem_majors_is_workstation( $row ) ) {
		return false;
	}
	$majors = $key ? stocksystem_majors() : array();
	$need   = isset( $majors[ $key ]['require'] ) ? $majors[ $key ]['require'] : array();
	if ( ! empty( $need['min_size'] ) && $row['size'] < $need['min_size'] ) {
		return false;
	}
	return empty( $need['numpad'] ) || stocksystem_majors_has_numpad( $row );
}

/**
 * Number pad on the keyboard. Not a product attribute, so it comes from the
 * model line: 15–17 inch business and home lines that have one (ProBook
 * 450/455/470/650, HP 250/255, ThinkPad E15/L15/E5xx/L5xx, Latitude 35xx/55xx,
 * Vostro/Inspiron 15, Precision 35xx/75xx/77xx, ZBook Power). Thin lines
 * (EliteBook 850, Latitude 7520, XPS, Precision 55xx, ZBook Firefly/Fury)
 * don't. A product tagged «کیبورد عددی» counts too.
 */
function stocksystem_majors_has_numpad( array $row ) {
	if ( in_array( 'کیبورد عددی', $row['tags'], true ) ) {
		return true;
	}
	if ( $row['size'] && $row['size'] < 15 ) {
		return false;
	}
	return (bool) preg_match( '/probook\s*(4[57]\d|6[57]\d)\b|\bhp\s*2[45]\d\b|thinkpad\s*[el](1[56]|5\d\d)\b|latitude\s*[35]5\d\d|vostro\s*[35]5\d\d|vostro\s*15|inspiron\s*(15|35\d\d)|precision\s*(35|75|77)\d\d|zbook\s*power/i', $row['name'] );
}

/**
 * Supplier order for the picks (owner, 2026-12-19): ECG first, then
 * ستارگان («LAPTAP SETAREGAN»), then the rest. 0, 1 or 2, from the
 * supplier quotes on record.
 */
function stocksystem_majors_supplier_rank( $product_id ) {
	static $rank = null;
	if ( null === $rank ) {
		$rank = array();
		if ( function_exists( 'stocksystem_supplier_quotes_table' ) ) {
			global $wpdb;
			$table = stocksystem_supplier_quotes_table();
			$rows  = $wpdb->get_results( "SELECT DISTINCT q.product_id, p.post_title FROM {$table} q INNER JOIN {$wpdb->posts} p ON p.ID = q.supplier_id" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
			foreach ( (array) $rows as $r ) {
				$r_rank = preg_match( '/ecg|ابراهیم\s*زاده|ابراهیم‌زاده/iu', $r->post_title ) ? 0 : ( preg_match( '/setaregan|ستارگان/iu', $r->post_title ) ? 1 : 2 );
				$id     = (int) $r->product_id;
				$rank[ $id ] = isset( $rank[ $id ] ) ? min( $rank[ $id ], $r_rank ) : $r_rank;
			}
		}
	}
	return isset( $rank[ (int) $product_id ] ) ? $rank[ (int) $product_id ] : 2;
}

/** What a machine has beyond what the use needs, in plain words (max 3). */
function stocksystem_majors_extras( array $row, $usage ) {
	$out  = array();
	$gen  = (int) stocksystem_guide_number( $row['gen'] );
	$easy = in_array( $usage, array( 'office' ), true );
	if ( $easy && stocksystem_majors_has_numpad( $row ) ) {
		$out[] = __( 'صفحهٔ ۱۵٫۶ اینچی و کیبورد عددی، برای عددنویسی سریع', 'stocksystem' );
	}

	if ( $row['ram'] >= 32 ) {
		$out[] = __( 'رم ۳۲ گیگ برای پروژه‌های سنگین', 'stocksystem' );
	} elseif ( $row['ram'] >= 16 && ( $easy || 'graphic' === $usage ) ) {
		$out[] = __( 'رم ۱۶ گیگ، برای باز بودن چند برنامه با هم بدون کندی', 'stocksystem' );
	}
	if ( $gen >= 11 && $gen < 100 ) {
		$out[] = __( 'پردازندهٔ نسل جدید، سریع‌تر و کم‌مصرف‌تر', 'stocksystem' );
	}
	if ( 2 === stocksystem_majors_gpu_tier( $row ) && ! $easy ) {
		$out[] = __( 'کارت گرافیک حرفه‌ای برای رندر و کار سه‌بعدی', 'stocksystem' );
	} elseif ( $row['dedicated'] && $easy ) {
		$out[] = __( 'کارت گرافیک مجزا، اگر بعدها نرم‌افزار سنگین‌تری لازم شد', 'stocksystem' );
	}
	if ( $row['touch'] ) {
		$out[] = __( 'صفحهٔ لمسی، برای یادداشت‌نویسی روی جزوه و PDF', 'stocksystem' );
	}
	if ( preg_match( '/2k|4k|uhd|qhd|retina|2256|2560|3840/i', (string) $row['res'] ) ) {
		$out[] = __( 'صفحه‌نمایش با وضوح بالا و تصویر شفاف‌تر', 'stocksystem' );
	}
	if ( stocksystem_majors_storage_gb( $row['storage'] ) >= 512 ) {
		$out[] = __( 'حافظهٔ ۵۱۲ گیگ یا بیشتر، با جای کافی برای فایل‌ها', 'stocksystem' );
	}
	if ( $row['size'] > 0 && $row['size'] <= 13.5 ) {
		$out[] = __( 'سبک و جمع‌وجور، راحت برای همراه داشتن هر روزه', 'stocksystem' );
	}
	return array_slice( $out, 0, 3 );
}

/**
 * Picks for one major at a chosen budget (toman; INF = no limit): the two
 * richest machines that fit — a bigger budget buys more, and we say what —
 * plus a cheaper one that still does the job, when there is one.
 */
function stocksystem_majors_pick_budget( $usage, $budget, $value_budget, $key = '' ) {
	$best  = array(); // id => richest config within budget.
	$cheap = array(); // id => cheapest qualifying config, any price.
	foreach ( stocksystem_guide_catalog( 'laptop' ) as $row ) {
		if ( ! stocksystem_majors_fits( $row, $usage, $key ) ) {
			continue;
		}
		$row['supplier_rank'] = stocksystem_majors_supplier_rank( $row['id'] );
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
			'note'     => $rows ? __( 'با این بودجه فعلاً لپ‌تاپی که برای این رشته کافی باشد نداریم. نزدیک‌ترین گزینه‌ها این‌ها هستند:', 'stocksystem' ) : '',
		);
	}

	// ECG first, then ستارگان, then the rest; the richest within each.
	uasort(
		$best,
		function ( $a, $b ) {
			return array( $a['supplier_rank'], $b['rich'] ) <=> array( $b['supplier_rank'], $a['rich'] );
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
	if ( $value && isset( $cheap[ (int) $value['id'] ] ) && $value['amount'] <= 0.8 * $rows[0]['price'] && ! in_array( (int) $value['id'], array_map( 'intval', wp_list_pluck( $rows, 'id' ) ), true ) ) {
		$value['label']  = __( 'اقتصادی‌تر، ولی کافی', 'stocksystem' );
		$value['extras'] = array();
		$value['why']    = __( 'برای کارهای این رشته کافی است و هزینهٔ کمتری دارد.', 'stocksystem' );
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
 * Picks for one major.
 *
 * @param string $key    Major key.
 * @param int    $budget Million toman from stocksystem_majors_budgets(), 0 = «پیشنهاد ما».
 */
function stocksystem_majors_pick( $key, $budget = 0 ) {
	$majors = stocksystem_majors();
	if ( ! isset( $majors[ $key ] ) ) {
		return array( 'products' => array() );
	}
	$major = $majors[ $key ];
	$usual = $major['budget'] * 1000000;

	// «پیشنهاد ما» = the same picking within the major's usual ceiling, so the
	// major's own needs (accounting: 15 inch with a number pad) and the
	// supplier order apply to it too.
	if ( 0 === (int) $budget ) {
		$res = stocksystem_majors_pick_budget( $major['usage'], $usual, $usual, $key );
		foreach ( $res['products'] as $i => $p ) {
			$res['products'][ $i ]['label'] = 0 === $i && empty( $res['note'] ) ? __( 'پیشنهاد ما', 'stocksystem' ) : '';
		}
		if ( ! empty( $res['note'] ) && $res['products'] ) {
			$res['note'] = __( 'در محدودهٔ قیمت معمول این رشته فعلاً لپ‌تاپی موجود نداریم. نزدیک‌ترین گزینه‌ها:', 'stocksystem' );
		}
		return $res;
	}

	$limit = $budget < 0 ? INF : $budget * 1000000;
	$res   = stocksystem_majors_pick_budget( $major['usage'], $limit, $usual, $key );
	// Far more than the job needs: say what's enough, and what the extra buys.
	$first = ! empty( $res['products'] ) ? $res['products'][0] : null;
	$last  = ! empty( $res['products'] ) ? end( $res['products'] ) : null;
	if ( empty( $res['note'] ) && $last && ! empty( $last['label'] ) && $first['amount'] > 1.25 * $last['amount'] ) {
		$res['hint'] = sprintf(
			/* translators: %s: amount */
			__( 'برای این رشته لپ‌تاپ حدود %s هم کافی است. اگر بیشتر خرج کنید، امکاناتی را که زیر هر دستگاه تیک خورده هم دارید.', 'stocksystem' ),
			stocksystem_guide_money_short( $last['amount'] )
		);
	}
	return $res;
}

/**
 * Blog posts to read next, by slug, published ones only (a renamed or
 * drafted post just drops out). The first is the closest match.
 *
 * @return array[] { url, title, excerpt }
 */
function stocksystem_majors_reading() {
	$out = array();
	foreach ( array( 'which-used-laptop-for-which-job', 'buy-used-laptop-checklist', 'what-is-stock-laptop' ) as $slug ) {
		$post = get_page_by_path( $slug, OBJECT, 'post' );
		if ( $post && 'publish' === $post->post_status ) {
			$out[] = array(
				'url'     => get_permalink( $post ),
				'title'   => get_the_title( $post ),
				'excerpt' => wp_trim_words( get_the_excerpt( $post ), 18, '…' ),
			);
		}
	}
	return $out;
}

/** «از ۷۰ میلیون» for a major's tile: its cheapest usual pick. */
function stocksystem_majors_from_price( $key ) {
	$res = stocksystem_majors_pick( $key, 0 );
	if ( empty( $res['products'] ) ) {
		return '';
	}
	return sprintf( /* translators: %s: amount */ __( 'از %s', 'stocksystem' ), stocksystem_guide_money_short( min( wp_list_pluck( $res['products'], 'amount' ) ) ) );
}

/** Picks as HTML (the page and the REST refresh share it). */
function stocksystem_majors_picks_html( array $res ) {
	ob_start();
	if ( ! empty( $res['hint'] ) ) {
		echo '<p class="majors__hint">' . stocksystem_majors_icon( 'bulb' ) . '<span>' . esc_html( $res['hint'] ) . '</span>' . '</p>';
	}
	if ( ! empty( $res['note'] ) ) {
		echo '<p class="majors__note">' . esc_html( $res['note'] ) . '</p>';
	}
	foreach ( $res['products'] as $n => $p ) {
		$label = isset( $p['label'] ) ? $p['label'] : '';
		$specs = '' === $p['spec'] ? array() : explode( ' · ', $p['spec'] );
		?>
		<a data-track="majors_pick" class="majors-pick<?php echo $label ? ' majors-pick--top' : ''; ?><?php echo 0 === $n && $label ? ' majors-pick--first' : ''; ?>" href="<?php echo esc_url( $p['url'] ); ?>" style="--i:<?php echo (int) $n; ?>">
			<span class="majors-pick__media"><img src="<?php echo esc_url( $p['image'] ); ?>" alt="<?php echo esc_attr( $p['name'] ); ?>" loading="lazy" width="120" height="120"></span>
			<span class="majors-pick__body">
				<?php if ( $label ) : ?>
					<span class="majors-pick__badge"><?php echo esc_html( $label ); ?></span>
				<?php endif; ?>
				<span class="majors-pick__name"><?php echo esc_html( preg_replace( '/^لپ\s?تاپ استوک\s+/u', '', $p['name'] ) ); ?></span>
				<?php if ( $specs ) : ?>
					<span class="majors-pick__chips">
						<?php foreach ( $specs as $spec ) : ?>
							<bdi><?php echo esc_html( $spec ); ?></bdi>
						<?php endforeach; ?>
					</span>
				<?php endif; ?>
				<?php if ( ! empty( $p['extras'] ) ) : ?>
					<span class="majors-pick__extras">
						<?php foreach ( array_slice( $p['extras'], 0, 2 ) as $extra ) : ?>
							<span><?php echo esc_html( $extra ); ?></span>
						<?php endforeach; ?>
					</span>
				<?php elseif ( ! empty( $p['why'] ) ) : ?>
					<span class="majors-pick__why"><?php echo esc_html( $p['why'] ); ?></span>
				<?php endif; ?>
				<span class="majors-pick__foot">
					<span class="majors-pick__price" data-majors-price><?php echo esc_html( $p['price'] ); ?></span>
					<span class="majors-pick__cta" aria-hidden="true"><?php esc_html_e( 'مشاهده', 'stocksystem' ); ?> <span>←</span></span>
				</span>
			</span>
		</a>
		<?php
	}
	echo stocksystem_majors_compare_html( $res['products'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	if ( empty( $res['products'] ) ) {
		echo '<p class="majors__note">' . esc_html__( 'الان لپ‌تاپ مناسبی برای این رشته موجود نداریم. به مشاور خرید پیام بدهید تا وقتی رسید خبرتان کنیم.', 'stocksystem' ) . '</p>';
	}
	return ob_get_clean();
}

/** GET stocksystem/v1/majors?major=accounting&budget=120 → { html }. */
function stocksystem_majors_routes() {
	register_rest_route(
		'stocksystem/v1',
		'/majors',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => function ( WP_REST_Request $request ) {
				$key = sanitize_key( (string) $request->get_param( 'major' ) );
				return array( 'html' => stocksystem_majors_picks_html( stocksystem_majors_pick( $key, stocksystem_majors_requested_budget() ) ) );
			},
		)
	);
}
add_action( 'rest_api_init', 'stocksystem_majors_routes' );

/* -------------------------------------------------------------------------
 * Pages
 * ---------------------------------------------------------------------- */

/**
 * The hub and one child page per major, created once (and any major added
 * later gets its page on the next admin visit).
 */
function stocksystem_majors_page_ensure() {
	$hub = (int) get_option( 'stocksystem_majors_page' );
	if ( ! $hub || ! get_post( $hub ) ) {
		$page = get_page_by_path( 'student-laptop' );
		$hub  = $page ? $page->ID : (int) wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => __( 'لپ‌تاپ دانشجویی مناسب هر رشته', 'stocksystem' ),
				'post_name'   => 'student-laptop',
			)
		);
		if ( ! $hub ) {
			return;
		}
		update_option( 'stocksystem_majors_page', $hub, false );
	}
	if ( 2 > (int) get_option( 'stocksystem_majors_pages_ver' ) ) {
		update_post_meta( $hub, '_wp_page_template', 'page-templates/student-laptops.php' );
		delete_post_meta( $hub, '_yoast_wpseo_title' ); // Title comes from stocksystem_majors_title().
		update_post_meta( $hub, '_yoast_wpseo_metadesc', __( 'لپ تاپ دانشجویی مناسب رشته شما کدام است؟ رشته و بودجه‌تان را انتخاب کنید و از بین لپ‌تاپ‌های تجاری استوک موجود، سه پیشنهاد با قیمت ببینید؛ از حسابداری و کامپیوتر تا عمران، پزشکی و گرافیک.', 'stocksystem' ) );
		update_post_meta( $hub, '_yoast_wpseo_focuskw', __( 'لپ تاپ دانشجویی', 'stocksystem' ) );
		wp_update_post( array( 'ID' => $hub, 'post_title' => __( 'لپ‌تاپ دانشجویی مناسب هر رشته', 'stocksystem' ) ) );
		update_option( 'stocksystem_majors_pages_ver', 2, false );
	}

	$children = (array) get_option( 'stocksystem_majors_children', array() );
	$changed  = false;
	if ( 3 > (int) get_option( 'stocksystem_majors_pages_ver' ) ) {
		// Rewritten copy: refresh the descriptions already stored.
		update_post_meta( $hub, '_yoast_wpseo_metadesc', __( 'لپ تاپ دانشجویی مناسب رشته شما کدام است؟ رشته و بودجه‌تان را انتخاب کنید و از بین لپ‌تاپ‌های تجاری استوک موجود، سه پیشنهاد با قیمت ببینید؛ از حسابداری و کامپیوتر تا عمران، پزشکی و گرافیک.', 'stocksystem' ) );
		foreach ( stocksystem_majors() as $key => $major ) {
			if ( ! empty( $children[ $key ] ) ) {
				update_post_meta( $children[ $key ], '_yoast_wpseo_metadesc', $major['metadesc'] );
			}
		}
		update_option( 'stocksystem_majors_pages_ver', 3, false );
	}
	if ( 4 > (int) get_option( 'stocksystem_majors_pages_ver' ) ) {
		// One name per major (tile = page), focus keyword from 'kw'.
		foreach ( stocksystem_majors() as $key => $major ) {
			if ( ! empty( $children[ $key ] ) && get_post( $children[ $key ] ) ) {
				wp_update_post( array( 'ID' => $children[ $key ], 'post_title' => sprintf( /* translators: %s: major */ __( 'لپ‌تاپ مناسب رشتهٔ %s', 'stocksystem' ), $major['name'] ) ) );
				update_post_meta( $children[ $key ], '_yoast_wpseo_metadesc', $major['metadesc'] );
				update_post_meta( $children[ $key ], '_yoast_wpseo_focuskw', sprintf( /* translators: %s: major */ __( 'لپ تاپ مناسب رشته %s', 'stocksystem' ), $major['kw'] ) );
			}
		}
		update_option( 'stocksystem_majors_pages_ver', 4, false );
	}
	foreach ( stocksystem_majors() as $key => $major ) {
		if ( ! empty( $children[ $key ] ) && get_post( $children[ $key ] ) ) {
			continue;
		}
		$id = (int) wp_insert_post(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => sprintf( /* translators: %s: major */ __( 'لپ‌تاپ مناسب رشتهٔ %s', 'stocksystem' ), $major['name'] ),
				'post_name'   => $key,
				'post_parent' => $hub,
			)
		);
		if ( $id ) {
			update_post_meta( $id, '_wp_page_template', 'page-templates/student-laptops.php' );
			update_post_meta( $id, '_ss_major', $key );
			update_post_meta( $id, '_yoast_wpseo_metadesc', $major['metadesc'] );
			update_post_meta( $id, '_yoast_wpseo_focuskw', sprintf( /* translators: %s: major */ __( 'لپ تاپ مناسب رشته %s', 'stocksystem' ), $major['kw'] ) );
			$children[ $key ] = $id;
			$changed          = true;
		}
	}
	if ( $changed ) {
		update_option( 'stocksystem_majors_children', $children, false );
	}
}
add_action( 'admin_init', 'stocksystem_majors_page_ensure' );

function stocksystem_majors_is_page() {
	return is_page_template( 'page-templates/student-laptops.php' );
}

/** The major of the current page, or '' on the hub. */
function stocksystem_majors_current() {
	if ( ! is_singular( 'page' ) ) {
		return '';
	}
	$key = (string) get_post_meta( get_queried_object_id(), '_ss_major', true );
	return isset( stocksystem_majors()[ $key ] ) ? $key : '';
}

/** Hub link, or a major's ('' until the pages exist). */
function stocksystem_majors_url( $key = '' ) {
	$id = $key ? (int) ( ( (array) get_option( 'stocksystem_majors_children', array() ) )[ $key ] ?? 0 ) : (int) get_option( 'stocksystem_majors_page' );
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		return '';
	}
	return get_permalink( $id );
}

/** «آذر ۱۴۰۵» — the picks are always today's, so the title says so. */
function stocksystem_majors_month() {
	return stocksystem_jalali_format( 'F Y', time() );
}

/** Search-result title for the hub and the major pages. */
function stocksystem_majors_title( $title ) {
	if ( ! stocksystem_majors_is_page() ) {
		return $title;
	}
	$key = stocksystem_majors_current();
	$own = $key
		? sprintf( /* translators: 1: major, 2: month */ __( 'لپ تاپ مناسب رشته %1$s [%2$s]', 'stocksystem' ), stocksystem_majors()[ $key ]['name'], stocksystem_majors_month() )
		: sprintf( /* translators: %s: month */ __( 'لپ تاپ دانشجویی مناسب هر رشته [%s]', 'stocksystem' ), stocksystem_majors_month() );
	return $own . ' | ' . get_bloginfo( 'name' );
}
add_filter( 'wpseo_title', 'stocksystem_majors_title', 30 );
add_filter( 'wpseo_opengraph_title', 'stocksystem_majors_title', 30 );
add_filter( 'pre_get_document_title', 'stocksystem_majors_title', 30 );

/** The page changes when the stock does: tell search engines when. */
function stocksystem_majors_schema_modified( $data ) {
	if ( stocksystem_majors_is_page() && is_array( $data ) ) {
		$changed = (int) get_option( 'stocksystem_majors_changed' );
		$own     = (int) get_post_modified_time( 'U', true, get_queried_object_id() );
		$data['dateModified'] = gmdate( 'c', max( $changed, $own ) );
	}
	return $data;
}
add_filter( 'wpseo_schema_webpage', 'stocksystem_majors_schema_modified' );

/** A product changed: these pages show stock, so their cached copies go. */
function stocksystem_majors_stock_changed() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	update_option( 'stocksystem_majors_changed', time(), false );
	if ( function_exists( 'wpsc_delete_post_cache' ) ) {
		$ids = array_merge( array( (int) get_option( 'stocksystem_majors_page' ) ), array_map( 'intval', (array) get_option( 'stocksystem_majors_children', array() ) ) );
		foreach ( array_filter( $ids ) as $id ) {
			wpsc_delete_post_cache( $id );
		}
	}
}
add_action( 'woocommerce_update_product', 'stocksystem_majors_stock_changed' );
add_action( 'woocommerce_product_set_stock_status', 'stocksystem_majors_stock_changed' );
add_action( 'woocommerce_variation_set_stock_status', 'stocksystem_majors_stock_changed' );

/** Short link: /student → hub, /student/civil → that major (query string kept; none = the Instagram DM tag). */
function stocksystem_majors_short_link() {
	if ( ! is_404() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! preg_match( '#^student(?:/([a-z-]+))?$#', $path, $m ) ) {
		return;
	}
	$target = stocksystem_majors_url( isset( $m[1] ) ? $m[1] : '' ) ?: stocksystem_majors_url();
	if ( $target ) {
		$query = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_QUERY ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		// The bare short link is what goes into Instagram DMs (an underscore
		// in a typed URL turns into italics there), so it carries their tag.
		if ( '' === $query ) {
			$query = 'utm_source=instagram&utm_medium=dm&utm_campaign=student-majors';
		}
		wp_safe_redirect( $target . ( '' !== $query ? '?' . $query : '' ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'stocksystem_majors_short_link', 1 );

function stocksystem_majors_enqueue() {
	if ( ! stocksystem_majors_is_page() ) {
		return;
	}
	stocksystem_enqueue_style( 'stocksystem-student-laptops', 'components/student-laptops.css', array( 'stocksystem-buttons' ) );
	stocksystem_enqueue_script( 'stocksystem-student-laptops', 'student-laptops.js', array() );
	wp_localize_script(
		'stocksystem-student-laptops',
		'stocksystemMajors',
		array(
			'api'    => esc_url_raw( rest_url( 'stocksystem/v1/majors' ) ),
			'major'  => stocksystem_majors_current(),
			'copied' => __( 'لینک کپی شد', 'stocksystem' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'stocksystem_majors_enqueue', 41 );

/**
 * Line icons for the student pages (24×24, stroke = currentColor), drawn in
 * the same style as the trust band — one colour, the site's teal.
 */
function stocksystem_majors_icon( $name ) {
	$paths = array(
		'calculator' => '<rect x="5" y="2.5" width="14" height="19" rx="2.5"></rect><rect x="8" y="5.5" width="8" height="4" rx="1"></rect><path d="M8.5 13h.01M12 13h.01M15.5 13h.01M8.5 16.5h.01M12 16.5h.01M15.5 16.5h.01"></path>',
		'code'       => '<rect x="2.5" y="4" width="19" height="13" rx="2"></rect><path d="M9 8.5L6.5 10.5 9 12.5M15 8.5l2.5 2 -2.5 2M13 8l-2 5"></path><path d="M8 20.5h8"></path>',
		'bolt'       => '<path d="M13.5 2.5L5 13.5h6.5L10.5 21.5 19 10.5h-6.5z"></path>',
		'building'   => '<path d="M3 21h18"></path><path d="M5 21V8l7-4.5L19 8v13"></path><path d="M9.5 21v-5h5v5"></path><path d="M9 11h.01M12 11h.01M15 11h.01"></path>',
		'medical'    => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"></rect><path d="M12 8v8M8 12h8"></path>',
		'book'       => '<path d="M12 6.5C10.5 5 8 4.5 3 4.5v14c5 0 7.5.5 9 2 1.5-1.5 4-2 9-2v-14c-5 0-7.5.5-9 2z"></path><path d="M12 6.5v14"></path>',
		'pen'        => '<path d="M12 19.5l7-7 2.5 2.5-7 7z"></path><path d="M18 13.5L16.5 6 3 2.5 6.5 16l7.5 1.5z"></path><path d="M3 2.5l6.6 6.6"></path><circle cx="11" cy="11" r="1.8"></circle>',
		'chat'       => '<path d="M20.5 11.5a8 8 0 0 1-11.6 7.1L3.5 20l1.4-4.6a8 8 0 1 1 15.6-3.9z"></path><path d="M8.5 11.5h.01M12.5 11.5h.01M16.5 11.5h.01"></path>',
		'share'      => '<circle cx="17.5" cy="5.5" r="2.5"></circle><circle cx="6.5" cy="12" r="2.5"></circle><circle cx="17.5" cy="18.5" r="2.5"></circle><path d="M8.7 13.3l6.6 3.9M15.3 6.8l-6.6 3.9"></path>',
		'box'        => '<path d="M21 8l-9-5-9 5 9 5z"></path><path d="M3 8v8l9 5 9-5V8"></path><path d="M12 13v8"></path>',
		'cpu'        => '<rect x="6" y="6" width="12" height="12" rx="2"></rect><rect x="9.5" y="9.5" width="5" height="5" rx=".5"></rect><path d="M9.5 2.5V6M14.5 2.5V6M9.5 18v3.5M14.5 18v3.5M2.5 9.5H6M2.5 14.5H6M18 9.5h3.5M18 14.5h3.5"></path>',
		'shield'     => '<path d="M12 3l8 3v6c0 4.5-3.2 7.8-8 9-4.8-1.2-8-4.5-8-9V6z"></path><path d="M9 12l2.2 2.2L15.5 10"></path>',
		'grad'       => '<path d="M2.5 9L12 4.5 21.5 9 12 13.5z"></path><path d="M6.5 11v4.5c0 1.4 2.5 3 5.5 3s5.5-1.6 5.5-3V11"></path><path d="M21.5 9v5"></path>',
		'bulb'       => '<path d="M9 18h6M10 21h4"></path><path d="M12 3a6 6 0 0 0-3.6 10.8c.7.5 1.1 1.3 1.1 2.1V16h5v-.1c0-.8.4-1.6 1.1-2.1A6 6 0 0 0 12 3z"></path>',
	);
	if ( empty( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="majors-svg" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/* -------------------------------------------------------------------------
 * Live facts for the text: tier lines, the «how we pick» box, the
 * comparison table and the product page's «مناسب رشتهٔ …» links.
 * ---------------------------------------------------------------------- */

/** The catalogue row behind a pick card (same product, same price). */
function stocksystem_majors_row_of( array $card ) {
	$first = null;
	foreach ( stocksystem_guide_catalog( 'laptop' ) as $row ) {
		if ( (int) $row['id'] !== (int) $card['id'] ) {
			continue;
		}
		if ( abs( $row['price'] - $card['amount'] ) < 1 ) {
			return $row;
		}
		$first = $first ? $first : $row;
	}
	return $first;
}

/** Models in stock that suit a use, priced in (min, max] million toman: [count, cheapest]. */
function stocksystem_majors_stock_in( $usage, $min, $max, $key = '' ) {
	$cheapest = array();
	foreach ( stocksystem_guide_catalog( 'laptop' ) as $row ) {
		$m = $row['price'] / 1000000;
		if ( $m <= $min || ( $max && $m > $max ) || ! stocksystem_majors_fits( $row, $usage, $key ) ) {
			continue;
		}
		$cheapest[ $row['id'] ] = isset( $cheapest[ $row['id'] ] ) ? min( $cheapest[ $row['id'] ], $row['price'] ) : $row['price'];
	}
	return array( count( $cheapest ), $cheapest ? min( $cheapest ) : 0 );
}

/**
 * A major's budget lines with what is in stock for each right now. The
 * range comes from the line itself: «تا ۸۰ میلیون: …» is (previous, 80],
 * «بیشتر از ۱۲۰ میلیون: …» is above 120, «تا ۲۰۰ و بیشتر» above the previous.
 *
 * @return array[] { head, text, count, from, budget }
 */
function stocksystem_majors_tiers( $key ) {
	$majors = stocksystem_majors();
	if ( ! isset( $majors[ $key ] ) ) {
		return array();
	}
	$usage   = $majors[ $key ]['usage'];
	$budgets = array_keys( stocksystem_majors_budgets() );
	$prev    = 0;
	$out     = array();
	foreach ( $majors[ $key ]['tiers'] as $line ) {
		$parts = explode( ': ', $line, 2 );
		$head  = 2 === count( $parts ) ? $parts[0] : '';
		$tier  = array( 'head' => $head, 'text' => 2 === count( $parts ) ? $parts[1] : $line, 'count' => null, 'from' => 0, 'budget' => 0 );
		$n     = (int) stocksystem_guide_number( $head );
		if ( $n ) {
			$open = false !== mb_strpos( $head, 'بیشتر' );
			// «بیشتر از ۱۲۰» = above 120; «تا ۲۰۰ و بیشتر» = above the previous line.
			$low = 0 === mb_strpos( $head, 'بیشتر' ) ? $n : $prev;
			list( $tier['count'], $tier['from'] ) = $open ? stocksystem_majors_stock_in( $usage, $low, 0, $key ) : stocksystem_majors_stock_in( $usage, $prev, $n, $key );
			$tier['budget'] = $open ? -1 : ( in_array( $n, $budgets, true ) ? $n : 0 );
			$prev           = $n;
		}
		$out[] = $tier;
	}
	return $out;
}

/** Laptop models in stock now (distinct products). */
function stocksystem_majors_stock_count() {
	return count( array_unique( wp_list_pluck( stocksystem_guide_catalog( 'laptop' ), 'id' ) ) );
}

/** «این پیشنهادها چطور انتخاب می‌شوند؟» — the method, with live numbers. */
function stocksystem_majors_how_html() {
	$count   = stocksystem_majors_stock_count();
	$changed = (int) get_option( 'stocksystem_majors_changed' );
	$test    = function_exists( 'stocksystem_page_url_by_template' ) ? stocksystem_page_url_by_template( 'page-templates/stock-condition.php', '' ) : '';
	$items   = array(
		array(
			'icon' => 'box',
			'head' => __( 'فقط از موجودی همین الان', 'stocksystem' ),
			'text' => $count
				? sprintf( /* translators: %s: number */ __( 'از بین %s مدل لپ‌تاپی که الان در انبار داریم انتخاب می‌کنیم. هر دستگاهی فروش برود از این صفحه حذف می‌شود و هر دستگاه تازه‌ای برسد خودش اضافه می‌شود.', 'stocksystem' ), stocksystem_to_persian_digits( $count ) )
				: __( 'فقط از لپ‌تاپ‌هایی که الان در انبار داریم انتخاب می‌کنیم. هر دستگاهی فروش برود از این صفحه حذف می‌شود.', 'stocksystem' ),
		),
		array(
			'icon' => 'cpu',
			'head' => __( 'سنجیده با نرم‌افزارهای هر رشته', 'stocksystem' ),
			'text' => __( 'پردازنده، رم، کارت گرافیک و حافظهٔ هر دستگاه را با نیاز نرم‌افزارهای همان رشته می‌سنجیم. دستگاهی که برای کارهای رشته کم بیاورد، پیشنهاد نمی‌شود.', 'stocksystem' ),
		),
		array(
			'icon' => 'shield',
			'head' => __( 'تست‌شده، با برگهٔ تست و گارانتی', 'stocksystem' ),
			'text' => __( 'هر لپ‌تاپ پیش از ارسال تست فنی کامل می‌شود و برگهٔ تست آن داخل جعبه است. درجهٔ ظاهری و سلامت باتری هم روی صفحهٔ هر محصول نوشته شده.', 'stocksystem' ),
			'link' => $test,
		),
	);
	ob_start();
	?>
	<section class="container majors-how" data-reveal>
		<h2><?php esc_html_e( 'این پیشنهادها چطور انتخاب می‌شوند؟', 'stocksystem' ); ?></h2>
		<div class="majors-how__list">
			<?php foreach ( $items as $item ) : ?>
				<div class="majors-how__item">
					<span class="majors-how__icon"><?php echo stocksystem_majors_icon( $item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?></span>
					<h3><?php echo esc_html( $item['head'] ); ?></h3>
					<p><?php echo esc_html( $item['text'] ); ?></p>
					<?php if ( ! empty( $item['link'] ) ) : ?>
						<a href="<?php echo esc_url( $item['link'] ); ?>"><?php esc_html_e( 'درجه‌بندی و تست دستگاه‌ها', 'stocksystem' ); ?> <span aria-hidden="true">←</span></a>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( $changed ) : ?>
			<p class="majors-how__date"><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'آخرین تغییر موجودی: %s', 'stocksystem' ), stocksystem_jdate( 'j F Y', $changed ) ) ); ?></p>
		<?php endif; ?>
	</section>
	<?php
	return ob_get_clean();
}

/** Side-by-side table of the picks (2 or more), refreshed with them. */
function stocksystem_majors_compare_html( array $products ) {
	$cols = array();
	foreach ( $products as $p ) {
		$row = stocksystem_majors_row_of( $p );
		if ( $row ) {
			$cols[] = array( 'card' => $p, 'row' => $row );
		}
	}
	if ( count( $cols ) < 2 ) {
		return '';
	}

	$fa   = 'stocksystem_to_persian_digits';
	$rows = array(
		__( 'پردازنده', 'stocksystem' )    => function ( $r ) {
			$cpu = preg_replace( '/^(Intel|AMD)\s+/i', '', (string) $r['cpu'] );
			return $cpu . ( $r['gen'] && false === stripos( $cpu, 'ryzen' ) && ! preg_match( '/\d{4}|نسل/u', $cpu ) ? ' ' . $r['gen'] : '' );
		},
		__( 'رم', 'stocksystem' )          => function ( $r ) use ( $fa ) {
			if ( ! $r['ram'] ) {
				return '';
			}
			$text = sprintf( /* translators: %s: GB */ __( '%s گیگ', 'stocksystem' ), $fa( (int) $r['ram'] ) );
			return $r['upgrade'] > $r['ram'] ? $text . ' ' . sprintf( /* translators: %s: GB */ __( '(تا %s قابل ارتقا)', 'stocksystem' ), $fa( (int) $r['upgrade'] ) ) : $text;
		},
		__( 'حافظه', 'stocksystem' )       => function ( $r ) {
			return (string) $r['storage'];
		},
		__( 'کارت گرافیک', 'stocksystem' ) => function ( $r ) {
			return $r['dedicated'] && $r['gpu'] ? preg_replace( '/^NVIDIA\s+(GeForce\s+)?/i', '', $r['gpu'] ) : __( 'داخلی', 'stocksystem' );
		},
		__( 'صفحه‌نمایش', 'stocksystem' )  => function ( $r ) use ( $fa ) {
			$size = $r['size'] ? sprintf( /* translators: %s: inches */ __( '%s اینچ', 'stocksystem' ), $fa( str_replace( '.', '٫', (string) (float) $r['size'] ) ) ) : '';
			return trim( $size . ' ' . $r['res'] );
		},
	);
	if ( array_filter( wp_list_pluck( wp_list_pluck( $cols, 'row' ), 'touch' ) ) ) {
		$rows[ __( 'صفحهٔ لمسی', 'stocksystem' ) ] = function ( $r ) {
			return $r['touch'] ? __( 'دارد', 'stocksystem' ) : __( 'ندارد', 'stocksystem' );
		};
	}

	ob_start();
	?>
	<div class="majors-compare">
		<h3 class="majors-compare__title"><?php esc_html_e( 'مقایسهٔ این پیشنهادها', 'stocksystem' ); ?></h3>
		<div class="majors-compare__scroll" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'جدول مقایسه', 'stocksystem' ); ?>">
			<table>
				<thead>
					<tr>
						<td></td>
						<?php foreach ( $cols as $col ) : ?>
							<th scope="col"><a href="<?php echo esc_url( $col['card']['url'] ); ?>"><?php echo esc_html( preg_replace( '/^لپ\s?تاپ استوک\s+/u', '', $col['card']['name'] ) ); ?></a></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $label => $cell ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<?php foreach ( $cols as $col ) : ?>
								<td><bdi><?php echo esc_html( $cell( $col['row'] ) ?: '—' ); ?></bdi></td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
					<tr class="majors-compare__price">
						<th scope="row"><?php esc_html_e( 'قیمت', 'stocksystem' ); ?></th>
						<?php foreach ( $cols as $col ) : ?>
							<td><?php echo esc_html( $col['card']['price'] ); ?></td>
						<?php endforeach; ?>
					</tr>
				</tbody>
			</table>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Majors a laptop suits, for the product page: any in-stock configuration
 * that passes stocksystem_majors_fits().
 *
 * @return array[] { key, label, url, icon }
 */
function stocksystem_majors_for_product( $product_id ) {
	$rows = array_filter(
		stocksystem_guide_catalog( 'laptop' ),
		function ( $row ) use ( $product_id ) {
			return (int) $row['id'] === (int) $product_id;
		}
	);
	if ( ! $rows ) {
		return array();
	}
	$out = array();
	foreach ( stocksystem_majors() as $key => $major ) {
		$url = stocksystem_majors_url( $key );
		if ( ! $url ) {
			continue;
		}
		foreach ( $rows as $row ) {
			if ( stocksystem_majors_fits( $row, $major['usage'], $key ) ) {
				$out[] = array( 'key' => $key, 'label' => $major['label'], 'url' => $url, 'icon' => $major['icon'] );
				break;
			}
		}
	}
	return $out;
}
