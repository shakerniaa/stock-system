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
	$work  = in_array( 'ورک‌استیشن', $row['tags'], true ) || 2 === $gpu || preg_match( '/precision|zbook|thinkpad\s*p\d/i', $row['name'] );
	// Past a 10th–11th gen i5 more CPU doesn't help office work; a heavy
	// workstation is the wrong way to spend more on it.
	return min( $row['power'], 15 ) + min( $row['ram'], 16 ) / 4 + $big + $sharp + $light
		+ ( $row['touch'] ? 1.5 : 0 ) - ( $work ? 20 : 0 ); // Workstations only if nothing else fits.
}

/** What a machine has beyond what the use needs, in plain words (max 3). */
function stocksystem_majors_extras( array $row, $usage ) {
	$out  = array();
	$gen  = (int) stocksystem_guide_number( $row['gen'] );
	$easy = in_array( $usage, array( 'office' ), true );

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
			'note'     => $rows ? __( 'با این بودجه فعلاً لپ‌تاپی که برای این رشته کافی باشد نداریم. نزدیک‌ترین گزینه‌ها این‌ها هستند:', 'stocksystem' ) : '',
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

	if ( 0 === (int) $budget ) {
		$res = stocksystem_guide_recommend( array( 'device' => 'laptop', 'usage' => $major['usage'], 'budget' => $usual ) );
		foreach ( $res['products'] as $i => $p ) {
			$res['products'][ $i ]['label'] = 0 === $i && empty( $res['note'] ) ? __( 'پیشنهاد ما', 'stocksystem' ) : '';
		}
		$res['note'] = ! empty( $res['note'] ) && $res['products'] ? __( 'در محدودهٔ قیمت معمول این رشته فعلاً لپ‌تاپی موجود نداریم. نزدیک‌ترین گزینه‌ها:', 'stocksystem' ) : ( isset( $res['note'] ) ? $res['note'] : '' );
		return $res;
	}

	$limit = $budget < 0 ? INF : $budget * 1000000;
	$res   = stocksystem_majors_pick_budget( $major['usage'], $limit, $usual );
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
		<a class="majors-pick<?php echo $label ? ' majors-pick--top' : ''; ?><?php echo 0 === $n && $label ? ' majors-pick--first' : ''; ?>" href="<?php echo esc_url( $p['url'] ); ?>" style="--i:<?php echo (int) $n; ?>">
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

/** Short link: /student → hub, /student/civil → that major (query string kept). */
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
		'bulb'       => '<path d="M9 18h6M10 21h4"></path><path d="M12 3a6 6 0 0 0-3.6 10.8c.7.5 1.1 1.3 1.1 2.1V16h5v-.1c0-.8.4-1.6 1.1-2.1A6 6 0 0 0 12 3z"></path>',
	);
	if ( empty( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="majors-svg" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}
