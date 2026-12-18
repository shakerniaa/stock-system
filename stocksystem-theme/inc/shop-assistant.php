<?php
/**
 * «دستیار خرید» — the chat-style buying guide.
 *
 * Asks what the device is for and the budget (two questions; weight and
 * the like don't decide a purchase), then picks the three best in-stock
 * products — and for configurable ones the right configuration — from the
 * catalogue's own data: usage tags (pa_device-type), CPU generation and
 * tier, RAM, dedicated graphics, price. Each pick says in plain words why.
 *
 * It also understands typed sentences («لپ تاپ برای اتوکد تا ۱۲۰ میلیون»),
 * recognises support questions and hands them to a person (inc/live-chat.php),
 * and falls back to the product search for anything else.
 *
 * Shown as the floating «مشاوره خرید» chat on every page and full-page at
 * /guide/ (for Instagram links; ?usage=engineering&budget=120 jumps ahead).
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Vocabulary
 * ---------------------------------------------------------------------- */

/** What can be shopped for: key => [label, product_cat slugs]. */
function stocksystem_guide_devices() {
	return array(
		'laptop'  => array( __( 'لپ‌تاپ', 'stocksystem' ), array( 'laptop' ) ),
		'desktop' => array( __( 'کامپیوتر رومیزی و آل‌این‌وان', 'stocksystem' ), array( 'all-in-one', 'mini-case' ) ),
		'tablet'  => array( __( 'تبلت', 'stocksystem' ), array( 'tablet' ) ),
	);
}

/**
 * Uses. 'tags' are pa_device-type names that suit it, 'words' what people
 * type for it (normalized, see stocksystem_search_normalize()).
 */
function stocksystem_guide_usages() {
	return array(
		'office'      => array(
			'label' => __( 'اداری، دانشجویی، حسابداری', 'stocksystem' ),
			'short' => __( 'کارهای اداری و دانشجویی', 'stocksystem' ),
			'tags'  => array( 'اداری/دانشجویی', 'حسابداری', 'وب گردی', 'اولترابوک' ),
			'words' => array( 'اداری', 'دانشجو', 'دانشجویی', 'دانشگاه', 'حسابداری', 'حسابدار', 'اکسل', 'excel', 'ورد', 'آفیس', 'افیس', 'office', 'وب گردی', 'وبگردی', 'اینترنت', 'فیلم', 'کلاس', 'مدرسه', 'دانش آموز', 'روزمره', 'تایپ', 'سپیدار', 'هلو', 'محک' ),
		),
		'programming' => array(
			'label' => __( 'برنامه‌نویسی', 'stocksystem' ),
			'short' => __( 'برنامه‌نویسی', 'stocksystem' ),
			'tags'  => array( 'برنامه‌نویسی', 'اولترابوک' ),
			'words' => array( 'برنامه نویسی', 'برنامهنویسی', 'برنامه‌نویسی', 'برنامه نویس', 'کدنویسی', 'کد نویسی', 'پایتون', 'python', 'جاوا', 'java', 'اندروید استودیو', 'android studio', 'ویژوال', 'visual studio', 'داکر', 'docker', 'programming', 'coding', 'developer', 'دولوپر', 'فرانت', 'بک اند', 'شبکه', 'مجازی سازی', 'vmware' ),
		),
		'graphic'     => array(
			'label' => __( 'طراحی گرافیک و فتوشاپ', 'stocksystem' ),
			'short' => __( 'طراحی گرافیک', 'stocksystem' ),
			'tags'  => array( 'طراحی گرافیک', 'طراحی و ویرایش', 'طراحی و مهندسی' ),
			'words' => array( 'فتوشاپ', 'photoshop', 'گرافیک', 'گرافیست', 'ایلاستریتور', 'illustrator', 'ادیت عکس', 'لایت روم', 'lightroom', 'کورل', 'corel', 'طراحی', 'فیگما', 'figma', 'ui', 'عکاسی' ),
		),
		'engineering' => array(
			'label' => __( 'اتوکد، رندر، تدوین، مهندسی', 'stocksystem' ),
			'short' => __( 'کارهای مهندسی، رندر و تدوین', 'stocksystem' ),
			'tags'  => array( 'ورک‌استیشن', 'مهندسی', 'نقشه کشی', 'طراحی و مهندسی' ),
			'words' => array( 'اتوکد', 'autocad', 'رندر', 'render', 'تری دی', '3d', '3ds', 'مکس', 'سالیدورکس', 'سالید', 'solidworks', 'کتیا', 'catia', 'رویت', 'revit', 'تدوین', 'پریمیر', 'premiere', 'افتر', 'after effects', 'مهندسی', 'مهندس', 'نقشه کشی', 'نقشهکشی', 'اسکچاپ', 'sketchup', 'لومیون', 'lumion', 'متلب', 'matlab', 'معماری', 'سه بعدی', 'بلندر', 'blender', 'ورک استیشن', 'ورکاستیشن', 'workstation', 'ادیت فیلم', 'ادیت ویدیو', 'تدوینگر', 'آباکوس', 'انسیس', 'ansys', 'ایتبس', 'etabs', 'سیویل', 'civil' ),
		),
		'gaming'      => array(
			'label' => __( 'بازی', 'stocksystem' ),
			'short' => __( 'بازی', 'stocksystem' ),
			'tags'  => array( 'گیمینگ' ),
			'words' => array( 'بازی', 'گیم', 'گیمینگ', 'gaming', 'game', 'فیفا', 'fifa', 'pes', 'کالاف', 'gta', 'جی تی ای', 'کانتر', 'pubg', 'پابجی', 'فورتنایت', 'استریم' ),
		),
	);
}

/** Words that mean «I need a person» (order, warranty, problem…). */
function stocksystem_guide_support_words() {
	return array( 'سفارش', 'پیگیری', 'رهگیری', 'نرسیده', 'نرسید', 'ارسال شد', 'گارانتی', 'ضمانت', 'مرجوع', 'پس بدم', 'خراب', 'مشکل', 'ایراد', 'تعمیر', 'کارشناس', 'پشتیبان', 'پشتیبانی', 'اپراتور', 'آدرس', 'حضوری', 'تماس', 'شماره', 'تلفن', 'قسط', 'اقساط', 'چک', 'فاکتور', 'پرداخت', 'کارت به کارت', 'فیش', 'عمده', 'سازمانی', 'تعداد بالا', 'همکار', 'تخفیف', 'معاوضه', 'تعویض', 'فروش لپ', 'خرید لپ تاپ کارکرده', 'میخرید', 'می خرید' );
}

/* -------------------------------------------------------------------------
 * Catalogue: one row per buyable configuration
 * ---------------------------------------------------------------------- */

/** Number from «۱۶ گیگابایت», «نسل ۱۱», «15.6 inch»… */
function stocksystem_guide_number( $text ) {
	$text = str_replace( '٫', '.', stocksystem_to_latin_digits( (string) $text ) );
	return preg_match( '/\d+(?:\.\d+)?/', $text, $m ) ? (float) $m[0] : 0;
}

/**
 * Rough CPU strength on one scale: generation-equivalent + tier.
 * i5 gen 8 ≈ 12, i7 gen 11 ≈ 16.6, i7 gen 4 ≈ 9.6.
 */
function stocksystem_guide_cpu_power( $cpu, $gen ) {
	$cpu   = strtolower( (string) $cpu );
	$gen   = (string) $gen;
	$level = 0;

	if ( preg_match( '/ryzen\s*(\d{4})/i', $gen . ' ' . $cpu, $m ) ) {
		$series = (int) substr( $m[1], 0, 1 );
		$level  = array( 1 => 6, 2 => 7, 3 => 8.5, 4 => 10, 5 => 11, 6 => 12, 7 => 12.5, 8 => 13.5 )[ $series ] ?? 9;
	} elseif ( preg_match( '/\bm(\d)\b/i', $cpu, $m ) && false !== strpos( $cpu, 'apple' ) ) {
		$level = 11 + (int) $m[1];
	} elseif ( preg_match( '/core\s*2|celeron|pentium|atom|amd\s*e\d/', $cpu ) ) {
		$level = 2;
	} elseif ( preg_match( '/amd\s*a\d{1,2}\b/', $cpu ) ) {
		$level = 4; // A6/A10/A12 APUs: roughly a 4th-gen Core i3.
	} else {
		$level = stocksystem_guide_number( $gen );
		if ( ! $level && preg_match( '/i[3579][\s-]*(\d{4,5})/', $cpu, $m ) ) {
			$level = strlen( $m[1] ) >= 5 || '1' === $m[1][0] ? (int) substr( $m[1], 0, 2 ) : (int) $m[1][0];
		}
	}
	if ( ! $level ) {
		$level = 6; // Unknown generation: don't assume a recent one.
	}

	$tier = 5;
	if ( preg_match( '/\bi([3579])\b|core\s*i([3579])|ryzen\s*([3579])\b/', $cpu, $m ) ) {
		$tier = (int) ( $m[1] ?: ( $m[2] ?: $m[3] ) );
	} elseif ( false !== strpos( $cpu, 'xeon' ) ) {
		$tier = 7;
	} elseif ( preg_match( '/celeron|pentium|atom|m3|amd\s*[ae]\d/', $cpu ) ) {
		$tier = 2;
	}

	$power = $level + $tier * 0.8;
	if ( preg_match( '/\d{4,5}h[xqk]?\b|xeon/', $cpu ) ) {
		$power += 1.5; // H-series: made for sustained heavy work.
	}
	return $power;
}

/** Term names of a product's taxonomy attribute. */
function stocksystem_guide_terms( WC_Product $product, $taxonomy ) {
	$names = wc_get_product_terms( $product->get_id(), $taxonomy, array( 'fields' => 'names' ) );
	return is_wp_error( $names ) ? array() : array_values( $names );
}

/**
 * Every in-stock configuration of a device kind, cached until a product
 * changes. Each row: product facts + the configuration's price/RAM/CPU/URL.
 */
function stocksystem_guide_catalog( $device ) {
	$devices = stocksystem_guide_devices();
	if ( ! isset( $devices[ $device ] ) ) {
		return array();
	}
	$key  = 'ss_guide_cat6_' . $device . '_' . (int) get_option( 'stocksystem_suggest_rev', 0 ) . '_' . (int) get_option( 'stocksystem_search_terms_rev', 0 );
	$rows = get_transient( $key );
	if ( is_array( $rows ) ) {
		return $rows;
	}

	$rows     = array();
	$products = wc_get_products(
		array(
			'status'       => 'publish',
			'limit'        => 400,
			'category'     => $devices[ $device ][1],
			'stock_status' => 'instock',
			'visibility'   => 'catalog',
		)
	);

	foreach ( $products as $product ) {
		$base = array(
			'id'        => $product->get_id(),
			'name'      => html_entity_decode( $product->get_name(), ENT_QUOTES, 'UTF-8' ),
			'image'     => wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src( 'woocommerce_thumbnail' ),
			'tags'      => stocksystem_guide_terms( $product, 'pa_device-type' ),
			'brand'     => implode( ' ', wp_get_post_terms( $product->get_id(), 'product_brand', array( 'fields' => 'names' ) ) ?: array() ),
			'gpu'       => implode( ' / ', stocksystem_guide_terms( $product, 'pa_gpu' ) ),
			'dedicated' => (bool) array_filter( stocksystem_guide_terms( $product, 'pa_gpu-type' ), function ( $t ) { return false !== mb_strpos( $t, 'مجزا' ); } ),
			'size'      => stocksystem_guide_number( implode( ' ', array_slice( stocksystem_guide_terms( $product, 'pa_size' ), 0, 1 ) ) ),
			'res'       => implode( ' ', stocksystem_guide_terms( $product, 'pa_resolution' ) ),
			'touch'     => in_array( 'دارد', stocksystem_guide_terms( $product, 'pa_touchscreen' ), true ),
			'gen'       => implode( ' ', array_slice( stocksystem_guide_terms( $product, 'pa_cpu-gen' ), 0, 1 ) ),
			'upgrade'   => stocksystem_guide_number( implode( ' ', stocksystem_guide_terms( $product, 'pa_ram-upgrade' ) ) ),
			'url'       => $product->get_permalink(),
		);
		$cpus     = stocksystem_guide_terms( $product, 'pa_cpu' );
		$rams     = stocksystem_guide_terms( $product, 'pa_ram' );
		$storages = stocksystem_guide_terms( $product, 'pa_ذخیرهسازی' );
		$configs  = array();

		if ( $product->is_type( 'variable' ) ) {
			foreach ( $product->get_children() as $child_id ) {
				$variation = wc_get_product( $child_id );
				if ( ! $variation || ! $variation->is_in_stock() || ! $variation->is_purchasable() || '' === $variation->get_price() ) {
					continue;
				}
				$attrs  = $variation->get_attributes();
				$picked = array();
				$query  = array();
				foreach ( $attrs as $tax => $slug ) {
					if ( '' === (string) $slug ) {
						continue;
					}
					$slug          = rawurldecode( (string) $slug );
					$query[ 'attribute_' . $tax ] = $slug;
					$term          = taxonomy_exists( $tax ) ? get_term_by( 'slug', $slug, $tax ) : false;
					$picked[ $tax ] = $term ? $term->name : $slug;
				}
				$configs[] = array(
					'price'   => (float) wc_get_price_to_display( $variation ),
					'ram'     => isset( $picked['pa_ram'] ) ? $picked['pa_ram'] : ( $rams ? min( $rams ) : '' ),
					'cpu'     => isset( $picked['pa_cpu'] ) ? $picked['pa_cpu'] : ( $cpus ? $cpus[0] : '' ),
					'storage' => isset( $picked['pa_ذخیرهسازی'] ) ? $picked['pa_ذخیرهسازی'] : ( $storages ? $storages[0] : '' ),
					'query'   => $query,
				);
			}
		} elseif ( $product->is_purchasable() && '' !== $product->get_price() ) {
			$configs[] = array(
				'price'   => (float) wc_get_price_to_display( $product ),
				'ram'     => $rams ? $rams[0] : '',
				'cpu'     => $cpus ? $cpus[0] : '',
				'storage' => $storages ? $storages[0] : '',
				'query'   => array(),
			);
		}

		foreach ( $configs as $config ) {
			if ( $config['price'] <= 0 ) {
				continue;
			}
			$rows[] = $base + array(
				'price'   => $config['price'],
				'ram'     => stocksystem_guide_number( $config['ram'] ),
				'cpu'     => $config['cpu'],
				'storage' => $config['storage'],
				'power'   => stocksystem_guide_cpu_power( $config['cpu'], $base['gen'] ),
				'query'   => $config['query'],
			);
		}
	}

	set_transient( $key, $rows, 6 * HOUR_IN_SECONDS );
	return $rows;
}

/**
 * Budget buttons for a device kind, from what is actually in stock:
 * «تا X» steps at the 25/50/75/92th price percentiles, rounded nicely.
 */
function stocksystem_guide_budgets( $device ) {
	$prices = array();
	foreach ( stocksystem_guide_catalog( $device ) as $row ) {
		$prices[ $row['id'] ] = isset( $prices[ $row['id'] ] ) ? min( $prices[ $row['id'] ], $row['price'] ) : $row['price'];
	}
	$prices = array_values( $prices );
	sort( $prices );
	if ( count( $prices ) < 3 ) {
		return array();
	}

	$steps = array();
	foreach ( array( 0.3, 0.55, 0.8, 0.95 ) as $q ) {
		$price = $prices[ (int) floor( $q * ( count( $prices ) - 1 ) ) ];
		$unit  = $price >= 100000000 ? 20000000 : ( $price >= 20000000 ? 10000000 : 5000000 );
		$step  = (int) ( ceil( $price / $unit ) * $unit );
		if ( ! in_array( $step, $steps, true ) && ( ! $steps || $step > end( $steps ) * 1.08 ) ) {
			$steps[] = $step;
		}
	}

	$out = array();
	foreach ( $steps as $step ) {
		$out[] = array(
			'max'   => $step,
			'label' => sprintf( /* translators: %s: amount */ __( 'تا %s', 'stocksystem' ), stocksystem_guide_money_short( $step ) ),
		);
	}
	$out[] = array(
		'max'   => 0,
		'label' => __( 'بیشتر / مهم نیست', 'stocksystem' ),
	);
	return $out;
}

/** 120000000 → «۱۲۰ میلیون». */
function stocksystem_guide_money_short( $amount ) {
	$m    = $amount / 1000000;
	$text = $m < 10 && floor( $m ) != $m ? number_format( $m, 1, '٫', '' ) : number_format( $m, 0, '', '' ); // phpcs:ignore Universal.Operators.StrictComparisons
	return stocksystem_to_persian_digits( $text ) . ' ' . __( 'میلیون', 'stocksystem' );
}

/** «۱۲۰,۰۰۰,۰۰۰ تومان» in the shop's own format. */
function stocksystem_guide_money( $amount ) {
	return stocksystem_to_persian_digits( number_format( (float) $amount, 0, '', ',' ) ) . ' ' . __( 'تومان', 'stocksystem' );
}

/* -------------------------------------------------------------------------
 * Picking
 * ---------------------------------------------------------------------- */

/**
 * Score of one configuration for a use. Scores saturate where more power
 * doesn't help that use, so value wins (an office buyer with a big budget
 * still gets a sensible machine, not the most expensive one).
 * Returns null when it doesn't qualify at all.
 */
function stocksystem_guide_score( array $row, $usage, $device ) {
	$usages = stocksystem_guide_usages();
	$tags   = isset( $usages[ $usage ] ) ? $usages[ $usage ]['tags'] : array();
	// Workstation / gaming-class graphics vs a basic chip (MX, unnamed GeForce).
	$gpu    = ! $row['dedicated'] ? 0 : ( preg_match( '/quadro|rtx|gtx|\b[at]\d{3,4}\b|radeon pro|firepro/i', $row['gpu'] ) ? 2 : 1 );
	$match  = (bool) array_intersect( $tags, $row['tags'] );
	$power  = $row['power'];
	$ram    = $row['ram'];

	if ( 'tablet' === $device ) {
		return $power + $ram;
	}

	// Below this a machine isn't honestly fit for the job, whatever the price
	// (an i7 4th gen ≈ 9.6, i5 8th gen ≈ 12, i7 11th gen ≈ 16.6).
	$floor = array(
		'office'      => 7.5,
		'engineering' => 13,
		'gaming'      => 12.5,
		'graphic'     => 12,
		'programming' => 11.5,
	);
	if ( isset( $floor[ $usage ] ) && $power < $floor[ $usage ] ) {
		return null;
	}

	switch ( $usage ) {
		case 'engineering':
			if ( ! $row['dedicated'] && 'desktop' !== $device ) {
				return null;
			}
			return $power * 1.2 + min( $ram, 32 ) / 4 + array( 0, 2, 6 )[ $gpu ] + ( $match ? 3 : 0 );

		case 'gaming':
			if ( ! $row['dedicated'] ) {
				return null;
			}
			$geforce = preg_match( '/gtx|rtx\s*[234]0[5-9]0/i', $row['gpu'] ) ? 4 : ( 2 === $gpu ? 1 : -2 );
			return $power + min( $ram, 32 ) / 4 + $geforce + ( $match ? 2 : 0 );

		case 'graphic':
			if ( $ram && $ram < 8 ) {
				return null;
			}
			$screen = preg_match( '/2k|4k|uhd|qhd|retina|2256|2560|3840/i', $row['res'] ) ? 2 : ( preg_match( '/fhd|1920/i', $row['res'] ) ? 1 : 0 );
			return min( $power, 18 ) + min( $ram, 32 ) / 4 + array( 0, 1, 3 )[ $gpu ] + $screen + ( $match ? 2 : 0 );

		case 'programming':
			if ( $ram && $ram < 8 ) {
				return null;
			}
			return min( $power, 17 ) + min( $ram, 32 ) / 3 + ( $match ? 1 : 0 );

		default: // office: good enough + cheap wins; no paying for a workstation.
			$heavy = $row['dedicated'] || in_array( 'ورک‌استیشن', $row['tags'], true );
			return min( $power, 13.5 ) + min( $ram, 16 ) / 8 + ( $match ? 1.5 : 0 ) - ( $heavy ? 1.5 : 0 ) - $row['price'] / 40e6;
	}
}

/**
 * The picks. Returns [products => [...], more => int, note => string].
 *
 * @param array $args device, usage, budget (max, 0 = none), brand, exclude ids.
 */
function stocksystem_guide_recommend( array $args ) {
	$device  = isset( $args['device'] ) ? $args['device'] : 'laptop';
	$usage   = isset( $args['usage'] ) ? $args['usage'] : 'office';
	$budget  = isset( $args['budget'] ) ? (float) $args['budget'] : 0;
	$brand   = isset( $args['brand'] ) ? mb_strtolower( (string) $args['brand'] ) : '';
	$exclude = isset( $args['exclude'] ) ? array_map( 'intval', (array) $args['exclude'] ) : array();
	$catalog = array_filter(
		stocksystem_guide_catalog( $device ),
		function ( $row ) use ( $exclude ) {
			return ! in_array( (int) $row['id'], $exclude, true );
		}
	);
	$note    = '';

	$pick = function ( $limit_budget ) use ( $catalog, $usage, $device, $brand ) {
		$best = array();
		foreach ( $catalog as $row ) {
			if ( $limit_budget && $row['price'] > $limit_budget ) {
				continue;
			}
			if ( '' !== $brand && false === mb_strpos( mb_strtolower( $row['brand'] . ' ' . $row['name'] ), $brand ) ) {
				continue;
			}
			$score = stocksystem_guide_score( $row, $usage, $device );
			if ( null === $score ) {
				continue;
			}
			// Same score: the cheaper configuration is the better buy.
			$row['score'] = $score - $row['price'] / 1e9;
			if ( ! isset( $best[ $row['id'] ] ) || $row['score'] > $best[ $row['id'] ]['score'] ) {
				$best[ $row['id'] ] = $row;
			}
		}
		uasort(
			$best,
			function ( $a, $b ) {
				return $b['score'] <=> $a['score'];
			}
		);
		return array_values( $best );
	};

	$found = $pick( $budget );
	if ( ! $found && $budget ) {
		// Nothing fits: show the closest ones above the budget and say so.
		$all = $pick( 0 );
		usort(
			$all,
			function ( $a, $b ) {
				return $a['price'] <=> $b['price'];
			}
		);
		$found = array_slice( $all, 0, 3 );
		$note  = $found ? __( 'با این بودجه دستگاه مناسبی برای این کار موجود نداریم؛ نزدیک‌ترین گزینه‌ها این‌ها هستند:', 'stocksystem' ) : '';
	}
	if ( ! $found && ( 'engineering' === $usage || 'gaming' === $usage ) ) {
		$note = __( 'الان دستگاه با کارت گرافیک مجزا موجود نداریم. با کارشناس صحبت کنید تا موجودی بعدی را خبرتان کنیم.', 'stocksystem' );
	}

	$products = array();
	foreach ( array_slice( $found, 0, 3 ) as $i => $row ) {
		$products[] = stocksystem_guide_card( $row, $usage, $device, 0 === $i );
	}

	return array(
		'products' => $products,
		'more'     => max( 0, count( $found ) - 3 ),
		'note'     => $note,
		'all_url'  => stocksystem_guide_listing_url( $device, $budget ),
	);
}

/** Listing page for «همهٔ گزینه‌ها». */
function stocksystem_guide_listing_url( $device, $budget ) {
	$devices = stocksystem_guide_devices();
	$term    = get_term_by( 'slug', $devices[ $device ][1][0], 'product_cat' );
	$url     = $term ? get_term_link( $term ) : wc_get_page_permalink( 'shop' );
	return is_wp_error( $url ) ? home_url( '/' ) : ( $budget ? add_query_arg( 'max_price', (int) $budget, $url ) : $url );
}

/** One recommendation as sent to the chat. */
function stocksystem_guide_card( array $row, $usage, $device, $top ) {
	$spec = array();
	if ( $row['cpu'] ) {
		$cpu    = preg_replace( '/^(Intel|AMD)\s+/i', '', $row['cpu'] );
		$spec[] = $cpu . ( $row['gen'] && false === stripos( $cpu, 'ryzen' ) && ! preg_match( '/\d{4}|نسل/u', $cpu ) ? ' ' . $row['gen'] : '' );
	}
	if ( $row['ram'] ) {
		$spec[] = sprintf( /* translators: %s: GB */ __( 'رم %s گیگ', 'stocksystem' ), stocksystem_to_persian_digits( (int) $row['ram'] ) );
	}
	if ( $row['storage'] ) {
		$spec[] = $row['storage'];
	}
	if ( $row['dedicated'] && $row['gpu'] ) {
		$spec[] = preg_replace( '/^NVIDIA\s+(GeForce\s+)?/i', '', $row['gpu'] );
	}

	return array(
		'id'     => $row['id'],
		'name'   => $row['name'],
		'image'  => $row['image'],
		'spec'   => implode( ' · ', $spec ),
		'price'  => stocksystem_guide_money( $row['price'] ),
		'amount' => (float) $row['price'],
		'why'    => stocksystem_guide_reason( $row, $usage, $device, $top ),
		'url'    => $row['query'] ? add_query_arg( array_map( 'rawurlencode', $row['query'] ), $row['url'] ) : $row['url'],
	);
}

/** One sentence on why this fits — what a salesperson would say. */
function stocksystem_guide_reason( array $row, $usage, $device, $top ) {
	$gen = (int) stocksystem_guide_number( $row['gen'] );

	if ( 'tablet' === $device ) {
		return $top ? __( 'بهترین مشخصات در این بودجه.', 'stocksystem' ) : '';
	}
	// What it has (one sentence: «A، B و C دارد.»), then what it's good for.
	$has  = array();
	$more = array();
	if ( $row['dedicated'] && in_array( $usage, array( 'engineering', 'gaming', 'graphic' ), true ) ) {
		$has[] = __( 'کارت گرافیک مجزا', 'stocksystem' );
	}
	if ( preg_match( '/\d{4,5}h|xeon/i', $row['cpu'] ) && 'engineering' === $usage ) {
		$has[] = __( 'پردازندهٔ پرقدرت سری H', 'stocksystem' );
	}
	if ( $row['ram'] >= 32 ) {
		$has[] = __( 'رم ۳۲ گیگ', 'stocksystem' );
	} elseif ( $row['ram'] >= 16 && 'office' !== $usage ) {
		$has[] = __( 'رم ۱۶ گیگ', 'stocksystem' );
	} elseif ( $row['ram'] && $row['ram'] < 16 && $row['upgrade'] >= 16 && 'office' !== $usage ) {
		$more[] = __( 'رمش را بعداً می‌شود ارتقا داد.', 'stocksystem' );
	}
	if ( $gen >= 11 && $gen < 100 ) {
		$has[] = __( 'پردازندهٔ نسل جدید', 'stocksystem' );
	}
	if ( 'graphic' === $usage && preg_match( '/2k|4k|uhd|qhd|retina|2256|2560|3840/i', $row['res'] ) ) {
		$has[] = __( 'صفحه‌نمایش با وضوح بالا', 'stocksystem' );
	}
	if ( $row['touch'] ) {
		$has[] = __( 'صفحهٔ لمسی', 'stocksystem' );
	}
	if ( 'office' === $usage ) {
		$more[] = $top ? __( 'برای کارهای روزمره کافی است و قیمتش هم منطقی است.', 'stocksystem' ) : __( 'برای کارهای روزمره کافی است.', 'stocksystem' );
	}
	$out = array();
	if ( $has ) {
		$has  = array_slice( $has, 0, 3 );
		$last = array_pop( $has );
		/* translators: %s: features, «A، B و C» */
		$out[] = sprintf( __( '%s دارد.', 'stocksystem' ), $has ? implode( '، ', $has ) . ' ' . __( 'و', 'stocksystem' ) . ' ' . $last : $last );
	}
	return implode( ' ', array_merge( $out, $more ) );
}

/* -------------------------------------------------------------------------
 * Understanding typed text
 * ---------------------------------------------------------------------- */

/** Whole-word-ish search in normalized text. */
function stocksystem_guide_has( $haystack, $word ) {
	$word = stocksystem_search_normalize( $word );
	if ( '' === $word ) {
		return false;
	}
	// Short words must match whole («دل» is not «دلیل»); longer ones may
	// carry a suffix («برنامه‌نویسی‌ها», «رندرینگ»).
	return false !== mb_strpos( ' ' . $haystack . ' ', ' ' . $word . ( mb_strlen( $word ) < 4 ? ' ' : '' ) );
}

/**
 * What a typed message says: device, usage, budget, brand, support.
 * Fields not mentioned are left out.
 */
function stocksystem_guide_parse( $text ) {
	$raw  = stocksystem_to_latin_digits( (string) $text );
	$norm = stocksystem_search_normalize( $text );
	$out  = array();

	foreach ( stocksystem_guide_support_words() as $word ) {
		if ( stocksystem_guide_has( $norm, $word ) ) {
			$out['support'] = true;
			break;
		}
	}

	if ( preg_match( '/تبلت|آیپد|ایپد|ipad|tablet|گلکسی تب/u', $raw ) ) {
		$out['device'] = 'tablet';
	} elseif ( preg_match( '/آل ?این ?وان|all.?in.?one|کیس|رومیزی|دسکتاپ|desktop|مینی|آیمک|imac/iu', $raw ) ) {
		$out['device'] = 'desktop';
	} elseif ( preg_match( '/لپ ?تاپ|لپتاپ|laptop|نوت ?بوک|notebook|مک ?بوک|macbook/iu', $raw ) ) {
		$out['device'] = 'laptop';
	}

	// The most specific use wins (رندر beats طراحی).
	foreach ( array( 'engineering', 'gaming', 'programming', 'graphic', 'office' ) as $key ) {
		foreach ( stocksystem_guide_usages()[ $key ]['words'] as $word ) {
			if ( stocksystem_guide_has( $norm, $word ) ) {
				$out['usage'] = $key;
				break 2;
			}
		}
	}

	// «تا ۱۲۰ میلیون», «بین ۸۰ تا ۱۰۰ م», «85,000,000», «بودجه ۹۰». A bare
	// «840» or «5420» is a model number, so unit-less small numbers only
	// count next to a budget word.
	$budget_word = (bool) preg_match( '/بودجه|زیر|حداکثر|کمتر از|نهایت|قیمت|تا\s*\d|پول/u', $raw );
	if ( preg_match_all( '/(\d[\d,٬]*(?:\.\d+)?)\s*(میلیون|ملیون|میلیارد|تومن|تومان|هزار|م(?![\p{L}])|m\b)?/iu', $raw, $all, PREG_SET_ORDER ) ) {
		foreach ( $all as $m ) {
			$digits = str_replace( array( ',', '٬' ), '', $m[1] );
			$num    = (float) $digits;
			$unit   = isset( $m[2] ) ? mb_strtolower( $m[2] ) : '';
			if ( 'میلیارد' === $unit ) {
				$num *= 1e9;
			} elseif ( 'هزار' === $unit ) {
				$num *= 1000;
			} elseif ( $num < 1000 ) {
				$num *= 1e6;
			}
			$ok = '' !== $unit || strlen( $digits ) >= 7 || ( $budget_word && (float) $digits >= 10 && (float) $digits < 1000 );
			if ( $ok && $num >= 5e6 && $num <= 3e9 ) {
				$out['budget'] = isset( $out['budget'] ) ? max( $out['budget'], $num ) : $num;
			}
		}
	}

	foreach ( array( 'hp' => array( 'hp', 'اچ پی', 'اچپی' ), 'dell' => array( 'dell', 'دل' ), 'lenovo' => array( 'lenovo', 'لنوو', 'thinkpad', 'تینکپد' ), 'microsoft' => array( 'surface', 'سرفیس', 'مایکروسافت' ), 'apple' => array( 'apple', 'اپل', 'macbook', 'مکبوک' ) ) as $brand => $words ) {
		foreach ( $words as $word ) {
			if ( stocksystem_guide_has( $norm, $word ) ) {
				$out['brand'] = $brand;
				break 2;
			}
		}
	}

	if ( preg_match( '/^(سلام|درود|hi|hello|وقت ?بخیر|خسته نباشید)/iu', trim( $raw ) ) ) {
		$out['greeting'] = true;
	}

	return $out;
}

/* -------------------------------------------------------------------------
 * REST
 * ---------------------------------------------------------------------- */

function stocksystem_guide_routes() {
	register_rest_route(
		'stocksystem/v1',
		'/guide/hello',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => 'stocksystem_guide_rest_hello',
		)
	);
	register_rest_route(
		'stocksystem/v1',
		'/guide/recommend',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => 'stocksystem_guide_rest_recommend',
		)
	);
	register_rest_route(
		'stocksystem/v1',
		'/guide/understand',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => 'stocksystem_guide_rest_understand',
		)
	);
}
add_action( 'rest_api_init', 'stocksystem_guide_routes' );

/** Everything the chat needs to start: choices, budgets, who's online. */
function stocksystem_guide_rest_hello() {
	$devices = array();
	foreach ( stocksystem_guide_devices() as $key => $device ) {
		$budgets = stocksystem_guide_budgets( $key );
		if ( $budgets ) {
			$devices[] = array(
				'key'     => $key,
				'label'   => $device[0],
				'budgets' => $budgets,
			);
		}
	}
	$usages = array();
	foreach ( stocksystem_guide_usages() as $key => $usage ) {
		$usages[] = array(
			'key'   => $key,
			'label' => $usage['label'],
			'short' => $usage['short'],
		);
	}
	$response = rest_ensure_response(
		array(
			'devices' => $devices,
			'usages'  => $usages,
			'support' => function_exists( 'stocksystem_chat_status' ) ? stocksystem_chat_status() : null,
		)
	);
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

function stocksystem_guide_rest_recommend( WP_REST_Request $request ) {
	$devices = stocksystem_guide_devices();
	$usages  = stocksystem_guide_usages();
	$device  = sanitize_key( (string) $request->get_param( 'device' ) );
	$usage   = sanitize_key( (string) $request->get_param( 'usage' ) );

	return rest_ensure_response(
		stocksystem_guide_recommend(
			array(
				'device' => isset( $devices[ $device ] ) ? $device : 'laptop',
				'usage'  => isset( $usages[ $usage ] ) ? $usage : 'office',
				'budget' => max( 0, (float) $request->get_param( 'budget' ) ),
				'brand'  => sanitize_key( (string) $request->get_param( 'brand' ) ),
			)
		)
	);
}

/** Free text: what it means, plus products if it reads like a search. */
function stocksystem_guide_rest_understand( WP_REST_Request $request ) {
	$text = trim( mb_substr( sanitize_text_field( (string) $request->get_param( 'text' ) ), 0, 300 ) );
	$out  = stocksystem_guide_parse( $text );

	// Not about usage/budget/support: maybe a model name — search for it.
	if ( '' !== $text && empty( $out['usage'] ) && empty( $out['budget'] ) && empty( $out['support'] ) && empty( $out['greeting'] ) ) {
		$ids  = array_slice( (array) stocksystem_search_product_ids( $text ), 0, 3 );
		$hits = array();
		foreach ( $ids as $id ) {
			$product = wc_get_product( $id );
			if ( $product && $product->is_visible() ) {
				$hits[] = array(
					'id'    => $id,
					'name'  => html_entity_decode( $product->get_name(), ENT_QUOTES, 'UTF-8' ),
					'image' => wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src( 'woocommerce_thumbnail' ),
					'spec'  => '',
					'price' => $product->is_in_stock() ? stocksystem_search_price_text( $product ) : __( 'ناموجود', 'stocksystem' ),
					'why'   => '',
					'url'   => $product->get_permalink(),
				);
			}
		}
		if ( ! $hits || empty( $GLOBALS['stocksystem_search_exact'] ) ) {
			stocksystem_search_log_miss( $text, count( $hits ) );
		}
		$out['products'] = $hits;
		$out['all_url']  = add_query_arg( array( 's' => $text, 'post_type' => 'product' ), home_url( '/' ) );
	}

	return rest_ensure_response( $out );
}

/* -------------------------------------------------------------------------
 * Widget + /guide/ page
 * ---------------------------------------------------------------------- */

/** The page Instagram links to; created once. */
function stocksystem_guide_page_ensure() {
	if ( get_option( 'stocksystem_guide_page' ) ) {
		return;
	}
	$page = get_page_by_path( 'guide' );
	$id   = $page ? $page->ID : wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'مشاورهٔ خرید لپ‌تاپ', 'stocksystem' ),
			'post_name'    => 'guide',
			'post_content' => '',
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wp_page_template', 'page-templates/guide.php' );
		update_option( 'stocksystem_guide_page', (int) $id, false );
	}
}
add_action( 'admin_init', 'stocksystem_guide_page_ensure' );

function stocksystem_guide_is_page() {
	return is_page_template( 'page-templates/guide.php' );
}

function stocksystem_guide_enqueue() {
	if ( is_admin() ) {
		return;
	}
	stocksystem_enqueue_style( 'stocksystem-assistant', 'components/assistant.css', array( 'stocksystem-buttons' ) );
	stocksystem_enqueue_script( 'stocksystem-assistant', 'assistant.js', array() );

	$user  = wp_get_current_user();
	$phone = '';
	$name  = '';
	if ( $user && $user->exists() ) {
		$phone = stocksystem_normalize_phone( get_user_meta( $user->ID, 'billing_phone', true ) ?: $user->user_login );
		$phone = stocksystem_is_valid_phone( $phone ) ? $phone : '';
		$name  = trim( (string) get_user_meta( $user->ID, 'first_name', true ) );
	}

	wp_localize_script(
		'stocksystem-assistant',
		'stocksystemAssistant',
		array(
			'api'      => esc_url_raw( rest_url( 'stocksystem/v1/' ) ),
			'phone'    => $phone,
			'name'     => $name,
			'tracking' => stocksystem_guide_tracking_url(),
			'inline'   => stocksystem_guide_is_page(),
			'teaser'   => ! ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() || is_account_page() ) ) && ! ( function_exists( 'stocksystem_majors_is_page' ) && stocksystem_majors_is_page() ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'stocksystem_guide_enqueue', 40 );

function stocksystem_guide_tracking_url() {
	$pages = get_pages(
		array(
			'meta_key'   => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value' => 'page-templates/order-tracking.php', // phpcs:ignore WordPress.DB.SlowDBQuery
			'number'     => 1,
		)
	);
	return $pages ? get_permalink( $pages[0] ) : '';
}

/** Floating launcher (the panel itself is built by assistant.js). */
function stocksystem_guide_render_launcher() {
	if ( stocksystem_guide_is_page() ) {
		return;
	}
	$bars = stocksystem_opt( 'bars' );
	$side = ( ! empty( $bars['wa_on'] ) && 'left' === ( $bars['wa_side'] ?? '' ) ) ? 'right' : 'left';
	?>
	<div class="ss-assist ss-assist--<?php echo esc_attr( $side ); ?>" data-ss-assist>
		<div class="ss-assist__teaser" data-ss-teaser hidden>
			<button type="button" class="ss-assist__teaser-close" data-ss-teaser-close aria-label="<?php esc_attr_e( 'بستن', 'stocksystem' ); ?>">×</button>
			<?php esc_html_e( 'سلام! 👋 دنبال لپ‌تاپ مناسب کارتان هستید؟ در چند ثانیه کمکتان می‌کنم.', 'stocksystem' ); ?>
		</div>
		<button type="button" class="ss-assist__launcher" data-ss-open aria-haspopup="dialog" aria-expanded="false">
			<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 12a8 8 0 0 1-11.6 7.1L4 20l1-4A8 8 0 1 1 20 12z"></path><path d="M8.5 11h.01M12 11h.01M15.5 11h.01"></path></svg>
			<span class="ss-assist__label"><?php esc_html_e( 'مشاورهٔ خرید', 'stocksystem' ); ?></span>
			<span class="ss-assist__badge" data-ss-badge hidden></span>
		</button>
	</div>
	<?php
}
add_action( 'wp_footer', 'stocksystem_guide_render_launcher', 6 );
