<?php
/**
 * Product search that understands how people type.
 *
 * WordPress' own search looks for the literal text anywhere in title and
 * description: «لپتاپ» (no space) or «سرفیس» found nothing, «دل» matched
 * «مدل» in every description, and results weren't ranked.
 *
 * Here each product has a small index (title, SKU, brand, categories,
 * tags, spec values) normalised the same way as the query:
 *   - Arabic ي/ك, Persian digits, half-spaces, hyphens → one form
 *   - «لپ تاپ»/«لپتاپ», «تینک پد»/«تینکپد», … joined
 *   - Persian names of brands and series ↔ English (لنوو = lenovo …)
 * Every word of the query must match the start of a word in the index
 * (numbers must match whole). Results are ranked: title > SKU > brand /
 * category > specs, in-stock first. If nothing matches all words, the
 * products matching the most words are shown instead of an empty page.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const STOCKSYSTEM_SEARCH_META    = '_ss_search_idx';
const STOCKSYSTEM_SEARCH_VERSION = '2';

/** Multi-word names joined into one word (applied to query and index alike). */
function stocksystem_search_phrases() {
	return array(
		'لپ تاپ'      => 'لپتاپ',
		'تینک پد'     => 'تینکپد',
		'تینک سنتر'   => 'تینکسنتر',
		'ایده پد'     => 'ایدیاپد',
		'آیدیا پد'    => 'ایدیاپد',
		'ایدیا پد'    => 'ایدیاپد',
		'اچ پی'       => 'اچپی',
		'الیت بوک'    => 'الیتبوک',
		'الیت دسک'    => 'الیتدسک',
		'پرو بوک'     => 'پروبوک',
		'پرو دسک'     => 'پرودسک',
		'زد بوک'      => 'زدبوک',
		'زی بوک'      => 'زدبوک',
		'مک بوک'      => 'مکبوک',
		'آل این وان'  => 'آلاینوان',
		'ال این وان'  => 'آلاینوان',
		'all in one'  => 'allinone',
		'mini pc'     => 'minipc',
		'مینی پی سی'  => 'minipc',
		'اس اس دی'    => 'ssd',
		'دست دوم'     => '',
	);
}

/** Groups of words that mean the same thing. */
function stocksystem_search_synonyms() {
	return array(
		array( 'lenovo', 'لنوو', 'لنو' ),
		array( 'thinkpad', 'تینکپد', 'تینک' ),
		array( 'thinkcentre', 'تینکسنتر' ),
		array( 'thinkbook', 'تینکبوک' ),
		array( 'ideapad', 'ایدیاپد' ),
		array( 'yoga', 'یوگا' ),
		array( 'legion', 'لیجن', 'لژیون' ),
		array( 'hp', 'اچپی' ),
		array( 'elitebook', 'الیتبوک' ),
		array( 'elitedesk', 'الیتدسک' ),
		array( 'probook', 'پروبوک' ),
		array( 'prodesk', 'پرودسک' ),
		array( 'zbook', 'زدبوک' ),
		array( 'pavilion', 'پاویلیون' ),
		array( 'dell', 'دل' ),
		array( 'latitude', 'لتیتود', 'لتیتیود', 'لاتیتود', 'لتیچود', 'لتیتوود' ),
		array( 'precision', 'پرسیژن', 'پرسیشن', 'پرسیجن' ),
		array( 'optiplex', 'اپتیپلکس', 'اپتی' ),
		array( 'vostro', 'وسترو' ),
		array( 'inspiron', 'اینسپایرون', 'اینسپیرون' ),
		array( 'xps' ),
		array( 'apple', 'اپل' ),
		array( 'macbook', 'مکبوک' ),
		array( 'imac', 'آیمک', 'ایمک' ),
		array( 'mac', 'مک' ),
		array( 'microsoft', 'مایکروسافت' ),
		array( 'surface', 'سرفیس', 'سورفیس' ),
		array( 'asus', 'ایسوس', 'اسوس' ),
		array( 'acer', 'ایسر' ),
		array( 'fujitsu', 'فوجیتسو' ),
		array( 'toshiba', 'توشیبا' ),
		array( 'samsung', 'سامسونگ' ),
		array( 'lg', 'الجی' ),
		array( 'intel', 'اینتل' ),
		array( 'amd', 'ایامدی' ),
		array( 'ryzen', 'رایزن' ),
		array( 'core', 'کور' ),
		array( 'xeon', 'زئون', 'زیون' ),
		array( 'celeron', 'سلرون' ),
		array( 'pentium', 'پنتیوم' ),
		array( 'nvidia', 'انویدیا' ),
		array( 'geforce', 'جیفورس' ),
		array( 'quadro', 'کوادرو' ),
		array( 'radeon', 'رادئون' ),
		array( 'gb', 'گیگ', 'گیگابایت' ),
		array( 'tb', 'ترا', 'ترابایت' ),
		array( 'ssd' ),
		array( 'hdd', 'هارد' ),
		array( 'ram', 'رم' ),
		array( 'laptop', 'لپتاپ', 'نوتبوک', 'notebook' ),
		array( 'monitor', 'مانیتور', 'نمایشگر' ),
		array( 'case', 'کیس' ),
		array( 'allinone', 'آلاینوان' ),
		array( 'minipc', 'مینی' ),
		array( 'gaming', 'گیمینگ' ),
		array( 'touch', 'لمسی', 'تاچ' ),
		array( 'keyboard', 'کیبورد' ),
		array( 'mouse', 'ماوس', 'موس' ),
		array( 'charger', 'شارژر' ),
		array( 'gen', 'نسل' ),
	);
}

/** Words that say nothing about which product («قیمت لپ تاپ استوک»). */
function stocksystem_search_stopwords() {
	return array( 'استوک', 'stock', 'خرید', 'قیمت', 'کارکرده', 'با', 'و', 'برای', 'مدل', 'سیستم', 'ارزان', 'فروش', 'refurbished', 'used' );
}

function stocksystem_search_normalize( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	$text = mb_strtolower( stocksystem_to_latin_digits( $text ) );
	$text = strtr(
		$text,
		array(
			'ي' => 'ی',
			'ى' => 'ی',
			'ك' => 'ک',
			'ة' => 'ه',
			'أ' => 'ا',
			'إ' => 'ا',
			'ؤ' => 'و',
			'ـ' => '',
		)
	);
	// Half-spaces, punctuation and symbols are word breaks.
	$text = preg_replace( '/[\x{200C}\x{200D}\x{200F}\x{200E}]/u', ' ', $text );
	$text = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $text );
	// «16gb» → «16 gb», «512گیگ» → «512 گیگ».
	$text = preg_replace( '/(\d)(?=[^\d\s])/u', '$1 ', $text );
	$text = ' ' . trim( preg_replace( '/\s+/u', ' ', $text ) ) . ' ';
	foreach ( stocksystem_search_phrases() as $from => $to ) {
		$text = str_replace( ' ' . $from . ' ', ' ' . $to . ' ', $text );
	}
	return trim( preg_replace( '/\s+/u', ' ', $text ) );
}

/** The product's searchable words, by field weight. */
function stocksystem_search_build_index( WC_Product $product ) {
	$id     = $product->get_id();
	$fields = array(
		't' => $product->get_name(),
		's' => $product->get_sku(),
		'b' => '',
		'a' => '',
	);
	if ( $product->is_type( 'variable' ) ) {
		foreach ( $product->get_children() as $child_id ) {
			$fields['s'] .= ' ' . get_post_meta( $child_id, '_sku', true );
		}
	}
	foreach ( array( 'product_brand', 'product_cat', 'product_tag', 'product_grading' ) as $taxonomy ) {
		if ( taxonomy_exists( $taxonomy ) ) {
			$fields['b'] .= ' ' . implode( ' ', wp_get_post_terms( $id, $taxonomy, array( 'fields' => 'names' ) ) );
		}
	}
	foreach ( $product->get_attributes() as $attribute ) {
		if ( $attribute->is_taxonomy() ) {
			$fields['a'] .= ' ' . implode( ' ', wp_get_post_terms( $id, $attribute->get_name(), array( 'fields' => 'names' ) ) );
		} else {
			$fields['a'] .= ' ' . implode( ' ', $attribute->get_options() );
		}
	}
	$index = array( 'v' => STOCKSYSTEM_SEARCH_VERSION . ':' . (int) get_option( 'stocksystem_search_terms_rev', 0 ) );
	foreach ( $fields as $key => $text ) {
		$index[ $key ] = stocksystem_search_normalize( $text );
	}
	// «T14», «G8», «840»: the number alone finds it too («لنوو ۱۴»).
	if ( preg_match_all( '/(?:^| )[a-z]+(\d+)(?= |$)/', $index['t'], $m ) ) {
		$index['t'] .= ' ' . implode( ' ', $m[1] );
	}
	return $index;
}

function stocksystem_search_index( $product_id ) {
	$index = get_post_meta( $product_id, STOCKSYSTEM_SEARCH_META, true );
	$want  = STOCKSYSTEM_SEARCH_VERSION . ':' . (int) get_option( 'stocksystem_search_terms_rev', 0 );
	if ( ! is_array( $index ) || ( $index['v'] ?? '' ) !== $want ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array();
		}
		$index = stocksystem_search_build_index( $product );
		update_post_meta( $product_id, STOCKSYSTEM_SEARCH_META, $index );
	}
	return $index;
}

/** Product saved → its index is rebuilt on the next search. */
function stocksystem_search_forget( $product_id ) {
	delete_post_meta( $product_id, STOCKSYSTEM_SEARCH_META );
}
add_action( 'woocommerce_update_product', 'stocksystem_search_forget' );
add_action( 'woocommerce_new_product', 'stocksystem_search_forget' );

/** A brand, category or spec renamed → every index is stale. */
function stocksystem_search_terms_changed( $term_id, $tt_id, $taxonomy ) {
	if ( 0 === strpos( $taxonomy, 'pa_' ) || in_array( $taxonomy, array( 'product_brand', 'product_cat', 'product_tag', 'product_grading' ), true ) ) {
		update_option( 'stocksystem_search_terms_rev', (int) get_option( 'stocksystem_search_terms_rev', 0 ) + 1, false );
	}
}
add_action( 'edited_term', 'stocksystem_search_terms_changed', 10, 3 );

/** Query → list of tokens, each a list of acceptable spellings. */
function stocksystem_search_tokens( $query ) {
	$words = array_filter( explode( ' ', stocksystem_search_normalize( $query ) ), 'strlen' );
	$stop  = array_map( 'stocksystem_search_normalize', stocksystem_search_stopwords() );
	$map   = array();
	foreach ( stocksystem_search_synonyms() as $group ) {
		$group = array_map( 'stocksystem_search_normalize', $group );
		foreach ( $group as $word ) {
			$map[ $word ] = $group;
		}
	}
	$tokens = array();
	foreach ( array_unique( $words ) as $word ) {
		if ( in_array( $word, $stop, true ) ) {
			continue;
		}
		$tokens[] = isset( $map[ $word ] ) ? $map[ $word ] : array( $word );
	}
	return $tokens;
}

/** Does any word of $text match one of $alternatives? */
function stocksystem_search_field_has( $text, array $alternatives ) {
	if ( '' === $text ) {
		return false;
	}
	foreach ( $alternatives as $alt ) {
		if ( '' === $alt ) {
			continue;
		}
		// Numbers match whole («16» isn't «1650»); words match their start,
		// and one-letter words only whole.
		$pattern = ctype_digit( $alt ) || mb_strlen( $alt ) < 2
			? '/(^| )' . preg_quote( $alt, '/' ) . '( |$)/u'
			: '/(^| )' . preg_quote( $alt, '/' ) . '/u';
		if ( preg_match( $pattern, $text ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Ranked product ids for $query, or null when the query has no usable
 * words (then WordPress' own search runs).
 */
function stocksystem_search_product_ids( $query ) {
	$tokens = stocksystem_search_tokens( $query );
	if ( ! $tokens ) {
		return null;
	}

	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'exclude-from-search' ),
					'operator' => 'NOT IN',
				),
			),
		)
	);

	// One query for all the meta below instead of one per product.
	update_meta_cache( 'post', $ids );

	$weights = array( 't' => 10, 's' => 9, 'b' => 6, 'a' => 3 );
	$full    = array();
	$partial = array();
	foreach ( $ids as $id ) {
		$index   = stocksystem_search_index( $id );
		$score   = 0;
		$matched = 0;
		foreach ( $tokens as $alternatives ) {
			// Every field that has the word counts: a laptop whose title
			// and category both say «لپ‌تاپ» beats RAM «برای لپ‌تاپ».
			$hit = 0;
			foreach ( $weights as $field => $weight ) {
				if ( stocksystem_search_field_has( $index[ $field ] ?? '', $alternatives ) ) {
					$hit += $weight;
				}
			}
			if ( $hit ) {
				++$matched;
				$score += $hit;
			}
		}
		if ( ! $matched ) {
			continue;
		}
		if ( 'instock' === get_post_meta( $id, '_stock_status', true ) ) {
			$score += 2;
		}
		// Ties: the pricier item first (a computer before its mouse).
		$price = min( 9999, (float) get_post_meta( $id, '_price', true ) / 1000000 ) / 10000;
		if ( $matched === count( $tokens ) ) {
			$full[ $id ] = $score + $price;
		} else {
			$partial[ $id ] = $matched * 1000 + $score + $price;
		}
	}

	$found = $full;
	$GLOBALS['stocksystem_search_exact'] = (bool) $full;
	if ( ! $found && count( $tokens ) > 1 ) {
		// Nothing has every word: show the closest ones rather than nothing.
		$best_count = $partial ? floor( max( $partial ) / 1000 ) : 0;
		$found      = array_filter(
			$partial,
			function ( $s ) use ( $best_count ) {
				return floor( $s / 1000 ) >= $best_count;
			}
		);
	}
	arsort( $found );
	return array_keys( $found );
}

/** Main search query: our ranked ids instead of WordPress' LIKE search. */
function stocksystem_search_pre_get_posts( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() ) {
		return;
	}
	$type = $query->get( 'post_type' );
	if ( $type && 'product' !== $type && array( 'product' ) !== (array) $type ) {
		return;
	}
	$ids = stocksystem_search_product_ids( $query->get( 's' ) );
	if ( null === $ids ) {
		return;
	}
	if ( empty( $GLOBALS['stocksystem_search_exact'] ) && ! isset( $_GET['paged'] ) && ! get_query_var( 'paged' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		stocksystem_search_log_miss( $query->get( 's' ), count( $ids ) );
	}
	$query->set( 'ss_ranked_search', 1 );
	$query->set( 'post__in', $ids ? $ids : array( 0 ) );
	$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $orderby || 'relevance' === $orderby ) {
		$query->set( 'orderby', 'post__in' );
		$query->set( 'order', 'ASC' );
	}
}
add_action( 'pre_get_posts', 'stocksystem_search_pre_get_posts', 50 );

/** The keyword SQL is replaced by post__in above. */
function stocksystem_search_drop_like( $search, $query ) {
	return $query->get( 'ss_ranked_search' ) ? '' : $search;
}
add_filter( 'posts_search', 'stocksystem_search_drop_like', 20, 2 );

/** Tab title of the results page in Persian (the SEO plugin's default was «You searched for …»). */
function stocksystem_search_title( $title ) {
	if ( is_search() ) {
		return sprintf( /* translators: 1: query, 2: site name */ __( 'جستجوی «%1$s» - %2$s', 'stocksystem' ), get_search_query(), get_bloginfo( 'name' ) );
	}
	return $title;
}
add_filter( 'wpseo_title', 'stocksystem_search_title', 20 );
add_filter( 'pre_get_document_title', 'stocksystem_search_title', 20 );

/* -------------------------------------------------------------------------
 * Live suggestions under the header search box
 * ---------------------------------------------------------------------- */

function stocksystem_search_suggest_route() {
	register_rest_route(
		'stocksystem/v1',
		'/search-suggest',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => 'stocksystem_search_suggest',
			'args'                => array(
				'q' => array(
					'type'     => 'string',
					'required' => true,
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'stocksystem_search_suggest_route' );

function stocksystem_search_suggest( WP_REST_Request $request ) {
	$query = trim( mb_substr( sanitize_text_field( (string) $request->get_param( 'q' ) ), 0, 80 ) );
	$key   = 'ss_sugg_' . md5( stocksystem_search_normalize( $query ) . '|' . (int) get_option( 'stocksystem_search_terms_rev', 0 ) . '|' . (int) get_option( 'stocksystem_suggest_rev', 0 ) );
	$data  = '' !== $query ? get_transient( $key ) : array();

	if ( false === $data ) {
		$data   = array(
			'categories' => array(),
			'products'   => array(),
			'total'      => 0,
			'url'        => add_query_arg( array( 's' => $query, 'post_type' => 'product' ), home_url( '/' ) ),
		);
		$tokens = stocksystem_search_tokens( $query );

		// Categories whose name has every word («لپ تاپ», «مانیتور»).
		if ( $tokens ) {
			$cats = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'hide_empty' => true,
				)
			);
			foreach ( is_wp_error( $cats ) ? array() : $cats as $cat ) {
				if ( 'uncategorized' === $cat->slug ) {
					continue;
				}
				$name = stocksystem_search_normalize( $cat->name );
				$all  = true;
				foreach ( $tokens as $alternatives ) {
					if ( ! stocksystem_search_field_has( $name, $alternatives ) ) {
						$all = false;
						break;
					}
				}
				if ( $all ) {
					$data['categories'][] = array(
						'name'  => $cat->name,
						'url'   => get_term_link( $cat ),
						'count' => stocksystem_to_persian_digits( $cat->count ),
					);
				}
			}
			$data['categories'] = array_slice( $data['categories'], 0, 3 );
		}

		$ids           = (array) stocksystem_search_product_ids( $query );
		$data['total'] = count( $ids );
		foreach ( array_slice( $ids, 0, 6 ) as $id ) {
			$product = wc_get_product( $id );
			if ( ! $product ) {
				continue;
			}
			$image              = wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' );
			$data['products'][] = array(
				'name'  => html_entity_decode( $product->get_name(), ENT_QUOTES, 'UTF-8' ),
				'url'   => $product->get_permalink(),
				'image' => $image ? $image : wc_placeholder_img_src( 'thumbnail' ),
				'price' => stocksystem_search_price_text( $product ),
				'stock' => $product->is_in_stock(),
			);
		}
		set_transient( $key, $data, 10 * MINUTE_IN_SECONDS );
	}

	$response = rest_ensure_response( $data );
	$response->header( 'Cache-Control', 'public, max-age=300' );
	return $response;
}

/** Price, stock or name changed: cached suggestions are stale. */
function stocksystem_search_suggest_flush() {
	update_option( 'stocksystem_suggest_rev', (int) get_option( 'stocksystem_suggest_rev', 0 ) + 1, false );
}
add_action( 'woocommerce_update_product', 'stocksystem_search_suggest_flush' );
add_action( 'woocommerce_product_set_stock_status', 'stocksystem_search_suggest_flush' );
add_action( 'woocommerce_variation_set_stock_status', 'stocksystem_search_suggest_flush' );

/** «۴۵٬۰۰۰٬۰۰۰ تومان», or «از …» when the price depends on the configuration. */
function stocksystem_search_price_text( WC_Product $product ) {
	if ( $product->is_type( 'variable' ) ) {
		$min  = (float) $product->get_variation_price( 'min', true );
		$max  = (float) $product->get_variation_price( 'max', true );
		$from = $min < $max;
	} else {
		$min  = (float) wc_get_price_to_display( $product );
		$from = false;
	}
	if ( $min <= 0 ) {
		return __( 'استعلام قیمت', 'stocksystem' );
	}
	$text = stocksystem_to_persian_digits( number_format( $min, 0, '.', ',' ) ) . ' ' . html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
	return $from ? sprintf( /* translators: %s: price */ __( 'از %s', 'stocksystem' ), $text ) : $text;
}

/* -------------------------------------------------------------------------
 * Searches that found nothing (or only a partial match)
 * ---------------------------------------------------------------------- */

/**
 * Logged so the owner sees what people look for and don't find — missing
 * stock, or a word the search should learn (a synonym or misspelling).
 */
function stocksystem_search_log_miss( $query, $partial_count = 0 ) {
	$norm = stocksystem_search_normalize( $query );
	if ( mb_strlen( $norm ) < 2 || mb_strlen( $norm ) > 80 || ( isset( $_SERVER['HTTP_USER_AGENT'] ) && preg_match( '/bot|crawl|spider|slurp/i', sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) ) ) {
		return;
	}
	$log = get_option( 'stocksystem_search_misses', array() );
	$log = is_array( $log ) ? $log : array();
	if ( ! isset( $log[ $norm ] ) ) {
		$log[ $norm ] = array( 'q' => mb_substr( sanitize_text_field( $query ), 0, 80 ), 'n' => 0, 'p' => 0, 'at' => 0 );
	}
	$log[ $norm ]['n']++;
	$log[ $norm ]['p']  = (int) $partial_count;
	$log[ $norm ]['at'] = time();
	if ( count( $log ) > 300 ) {
		uasort( $log, function ( $a, $b ) { return $b['at'] <=> $a['at']; } );
		$log = array_slice( $log, 0, 250, true );
	}
	update_option( 'stocksystem_search_misses', $log, false );
}

function stocksystem_search_misses_menu() {
	add_submenu_page(
		'edit.php?post_type=product',
		__( 'جستجوهای بی‌نتیجه', 'stocksystem' ),
		__( 'جستجوهای بی‌نتیجه', 'stocksystem' ),
		'manage_woocommerce',
		'stocksystem-search-misses',
		'stocksystem_search_misses_page'
	);
}
add_action( 'admin_menu', 'stocksystem_search_misses_menu', 60 );

function stocksystem_search_misses_page() {
	if ( isset( $_POST['ss_clear_misses'] ) && check_admin_referer( 'ss_clear_misses' ) ) {
		delete_option( 'stocksystem_search_misses' );
	}
	$log = get_option( 'stocksystem_search_misses', array() );
	$log = is_array( $log ) ? $log : array();
	uasort( $log, function ( $a, $b ) { return array( $b['n'], $b['at'] ) <=> array( $a['n'], $a['at'] ); } );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'جستجوهای بی‌نتیجه', 'stocksystem' ); ?></h1>
		<p class="description"><?php esc_html_e( 'چیزهایی که مشتری‌ها در سایت جستجو کرده‌اند و محصولی با همهٔ کلمه‌هایشان پیدا نشده. اگر کالایی است که ندارید، نشانهٔ تقاضاست؛ اگر کالا را دارید ولی پیدا نشده (غلط املایی یا اسم دیگر)، بگویید تا به جستجو یاد بدهیم.', 'stocksystem' ); ?></p>
		<?php if ( ! $log ) : ?>
			<p><?php esc_html_e( 'فعلاً موردی ثبت نشده.', 'stocksystem' ); ?></p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:760px">
				<thead><tr><th><?php esc_html_e( 'جستجو', 'stocksystem' ); ?></th><th><?php esc_html_e( 'دفعات', 'stocksystem' ); ?></th><th><?php esc_html_e( 'نتیجه', 'stocksystem' ); ?></th><th><?php esc_html_e( 'آخرین بار', 'stocksystem' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $log as $row ) : ?>
					<tr>
						<td><a href="<?php echo esc_url( add_query_arg( array( 's' => $row['q'], 'post_type' => 'product' ), home_url( '/' ) ) ); ?>" target="_blank"><?php echo esc_html( $row['q'] ); ?></a></td>
						<td><?php echo esc_html( stocksystem_to_persian_digits( $row['n'] ) ); ?></td>
						<td><?php echo $row['p'] ? esc_html( sprintf( /* translators: %s: count */ __( '%s نتیجهٔ نزدیک', 'stocksystem' ), stocksystem_to_persian_digits( $row['p'] ) ) ) : '<strong style="color:#b32d2e">' . esc_html__( 'هیچ', 'stocksystem' ) . '</strong>'; ?></td>
						<td><?php echo esc_html( stocksystem_to_persian_digits( human_time_diff( $row['at'] ) ) . ' ' . __( 'پیش', 'stocksystem' ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<form method="post" style="margin-top:12px">
				<?php wp_nonce_field( 'ss_clear_misses' ); ?>
				<button class="button" name="ss_clear_misses" value="1"><?php esc_html_e( 'پاک کردن فهرست', 'stocksystem' ); ?></button>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
