<?php
/**
 * Archive filter sidebar: query modification + URL/state helpers shared
 * by taxonomy-product_cat.php, taxonomy-product_brand.php, and search.php.
 * Source: 02 Category.dc.html (brand/CPU/RAM/price/in-stock),
 * 13 Search Results.dc.html §13-B (+ grading/battery/runtime facets).
 *
 * GET params: brand[], cpu[], ram[], grading[], min_price, max_price
 * (native WooCommerce — WC_Query::price_filter() already applies these),
 * battery_min, runtime, in_stock.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Taxonomy facets available in the sidebar, keyed by the GET param name.
 * Attribute taxonomies (cpu/ram) only appear once the store admin has
 * actually created them under Products → Attributes; taxonomy_exists()
 * keeps the facet from rendering (and from being queried) until then.
 */
function stocksystem_archive_taxonomy_facets() {
	return array(
		'brand'    => array(
			'taxonomy' => 'product_brand',
			'label'    => __( 'برند', 'stocksystem' ),
		),
		'grading'  => array(
			'taxonomy' => 'product_grading',
			'label'    => __( 'گرید ظاهری', 'stocksystem' ),
		),
		// Grouped by series: «Intel Core i5-1145G7» and «Intel Core i5
		// نسل ۱۱» are both «Core i5»; the generation has its own facet.
		'cpu'      => array(
			'taxonomy' => 'pa_cpu',
			'label'    => __( 'سری پردازنده', 'stocksystem' ),
			'group'    => 'stocksystem_cpu_series',
		),
		'cpu_gen'  => array(
			'taxonomy' => 'pa_cpu-gen',
			'label'    => __( 'نسل پردازنده', 'stocksystem' ),
			'sort'     => 'number',
		),
		'ram'      => array(
			'taxonomy' => 'pa_ram',
			'label'    => __( 'حافظهٔ RAM', 'stocksystem' ),
			'sort'     => 'number',
		),
	);
}

/**
 * Series a CPU belongs to, for the «سری پردازنده» filter.
 */
function stocksystem_cpu_series( $name ) {
	$name = html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' );
	$map  = array(
		'/Core\s*2\s*Duo/i'        => 'Intel Core 2 Duo',
		'/Core\s*Ultra\s*([579])/i' => 'Intel Core Ultra %s',
		'/Core\s*i([3579])/i'       => 'Intel Core i%s',
		'/Xeon/i'                    => 'Intel Xeon',
		'/Celeron/i'                 => 'Intel Celeron',
		'/Pentium/i'                 => 'Intel Pentium',
		'/Ryzen\s*([3579])/i'       => 'AMD Ryzen %s',
		'/Apple\s*M(\d)/i'         => 'Apple M%s',
	);
	foreach ( $map as $pattern => $label ) {
		if ( preg_match( $pattern, $name, $m ) ) {
			return isset( $m[1] ) ? sprintf( $label, $m[1] ) : $label;
		}
	}
	return trim( $name );
}

/** First number in a label («۱۶ گیگابایت» → 16, «نسل ۶ و ۷» → 6). */
function stocksystem_facet_number( $label ) {
	return preg_match( '/\d+/', stocksystem_to_latin_digits( (string) $label ), $m ) ? (int) $m[0] : PHP_INT_MAX;
}

/**
 * Checkbox options of a facet: value => [ label, term_ids[] ]. Values that
 * are written differently but mean the same («8GB», «۸ گیگابایت») become
 * one option, as do CPUs of one series.
 */
function stocksystem_facet_options( $param, array $facet ) {
	static $cache = array();
	if ( isset( $cache[ $param ] ) ) {
		return $cache[ $param ];
	}
	$cache[ $param ] = array();
	if ( ! taxonomy_exists( $facet['taxonomy'] ) ) {
		return array();
	}
	$terms = get_terms(
		array(
			'taxonomy'   => $facet['taxonomy'],
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}

	$options = array();
	foreach ( $terms as $term ) {
		if ( ! empty( $facet['group'] ) ) {
			$label = call_user_func( $facet['group'], $term->name );
		} elseif ( function_exists( 'stocksystem_attr_canonical_name' ) && 0 === strpos( $facet['taxonomy'], 'pa_' ) ) {
			$label = stocksystem_attr_canonical_name( $facet['taxonomy'], $term->name );
		} else {
			$label = $term->name;
		}
		$key = mb_strtolower( $label );
		if ( ! isset( $options[ $key ] ) ) {
			// Plain facets keep the term slug (old links still work).
			$value           = empty( $facet['group'] ) ? $term->slug : sanitize_title( $label );
			$options[ $key ] = array(
				'value' => $value,
				'label' => $label,
				'terms' => array(),
			);
		}
		$options[ $key ]['terms'][] = (int) $term->term_id;
	}

	if ( ! empty( $facet['sort'] ) && 'number' === $facet['sort'] ) {
		uasort(
			$options,
			function ( $a, $b ) {
				return stocksystem_facet_number( $a['label'] ) <=> stocksystem_facet_number( $b['label'] ) ?: strcmp( $a['label'], $b['label'] );
			}
		);
	} elseif ( ! empty( $facet['group'] ) ) {
		uasort(
			$options,
			function ( $a, $b ) {
				return strnatcasecmp( $a['label'], $b['label'] );
			}
		);
	}

	$cache[ $param ] = array_values( $options );
	return $cache[ $param ];
}

/** Term ids behind the values checked in ?$param[] (old term slugs too). */
function stocksystem_facet_selected_terms( $param, array $facet ) {
	if ( empty( $_GET[ $param ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return array();
	}
	$values = array_map( 'sanitize_title', (array) wp_unslash( $_GET[ $param ] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$ids    = array();
	foreach ( stocksystem_facet_options( $param, $facet ) as $option ) {
		if ( in_array( $option['value'], $values, true ) ) {
			$ids = array_merge( $ids, $option['terms'] );
		}
	}
	foreach ( $values as $slug ) {
		$term = get_term_by( 'slug', $slug, $facet['taxonomy'] );
		if ( $term ) {
			$ids[] = (int) $term->term_id;
		}
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Published products carrying $term, limited to the product category (or
 * search) being browsed. WordPress' stored term count is unreliable for the
 * brand taxonomy, and a per-category count is what a filter should show.
 */
function stocksystem_facet_term_count( $term, $term_ids = null ) {
	static $cache = array();
	$term_ids = $term_ids ? array_map( 'intval', (array) $term_ids ) : array( (int) $term->term_id );

	// The archive being browsed (category, brand or tag) narrows the counts.
	$scope_tax = is_tax( array( 'product_cat', 'product_brand', 'product_tag' ) ) ? get_queried_object()->taxonomy : '';
	$scope     = $scope_tax ? (int) get_queried_object_id() : 0;
	$search    = is_search() ? get_search_query( false ) : '';
	$key       = implode( ',', $term_ids ) . ':' . $scope_tax . ':' . $scope . ':' . $search;

	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}

	$tax_query = array(
		array(
			'taxonomy' => $term->taxonomy,
			'field'    => 'term_id',
			'terms'    => $term_ids,
		),
	);

	if ( $scope && $scope_tax !== $term->taxonomy ) {
		$tax_query[] = array(
			'taxonomy' => $scope_tax,
			'field'    => 'term_id',
			'terms'    => array( $scope ),
		);
	}

	$query_args = array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'no_found_rows'  => false,
		'tax_query'      => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
	);

	if ( $search ) {
		static $search_ids = array();
		if ( ! isset( $search_ids[ $search ] ) ) {
			$search_ids[ $search ] = function_exists( 'stocksystem_search_product_ids' ) ? stocksystem_search_product_ids( $search ) : null;
		}
		if ( null === $search_ids[ $search ] ) {
			$query_args['s'] = $search;
		} else {
			// Same matching as the results (inc/product-search.php).
			$query_args['post__in'] = $search_ids[ $search ] ? $search_ids[ $search ] : array( 0 );
		}
	}

	$query = new WP_Query( $query_args );

	$cache[ $key ] = (int) $query->found_posts;

	return $cache[ $key ];
}

/**
 * An empty «از/تا» price box arrives as min_price=&max_price=; WooCommerce
 * treats the empty max as 0 and filters out every product. Drop empties.
 */
function stocksystem_drop_empty_price_params() {
	foreach ( array( 'min_price', 'max_price' ) as $key ) {
		if ( isset( $_GET[ $key ] ) && '' === trim( (string) wp_unslash( $_GET[ $key ] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			unset( $_GET[ $key ], $_REQUEST[ $key ] );
		}
	}
}
add_action( 'init', 'stocksystem_drop_empty_price_params', 0 );

/**
 * Applies the sidebar's checkbox/toggle facets to the main archive query.
 * Price range is left to WooCommerce's own WC_Query::price_filter(),
 * which already reads min_price/max_price unconditionally.
 */
function stocksystem_apply_archive_filters( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( ! $query->is_post_type_archive( 'product' ) && ! $query->is_tax( array( 'product_cat', 'product_brand', 'product_tag' ) ) && ! $query->is_search() ) {
		return;
	}

	$tax_query = $query->get( 'tax_query' );
	if ( ! is_array( $tax_query ) ) {
		$tax_query = array();
	}

	foreach ( stocksystem_archive_taxonomy_facets() as $param => $facet ) {
		if ( empty( $_GET[ $param ] ) || ! taxonomy_exists( $facet['taxonomy'] ) ) {
			continue;
		}

		$ids = stocksystem_facet_selected_terms( $param, $facet );
		if ( ! $ids ) {
			continue;
		}

		$tax_query[] = array(
			'taxonomy' => $facet['taxonomy'],
			'field'    => 'term_id',
			'terms'    => $ids,
		);
	}

	if ( count( $tax_query ) > 1 && ! isset( $tax_query['relation'] ) ) {
		$tax_query['relation'] = 'AND';
	}

	if ( ! empty( $tax_query ) ) {
		$query->set( 'tax_query', $tax_query );
	}

	$meta_query = $query->get( 'meta_query' );
	if ( ! is_array( $meta_query ) ) {
		$meta_query = array();
	}

	if ( ! empty( $_GET['in_stock'] ) ) {
		$meta_query[] = array(
			'key'   => '_stock_status',
			'value' => 'instock',
		);
	}

	// Stock-specific facets (13-B): battery health %, runtime hours.
	// Meta keys per README "Custom data the theme needs".
	if ( ! empty( $_GET['battery_min'] ) ) {
		$meta_query[] = array(
			'key'     => '_battery_health',
			'value'   => (int) $_GET['battery_min'],
			'compare' => '>=',
			'type'    => 'NUMERIC',
		);
	}

	if ( ! empty( $_GET['runtime'] ) ) {
		$buckets = array(
			'low'  => array( 0, 2000 ),
			'mid'  => array( 2000, 5000 ),
			'high' => array( 5000, 999999 ),
		);
		$bucket = sanitize_key( $_GET['runtime'] );
		if ( isset( $buckets[ $bucket ] ) ) {
			$meta_query[] = array(
				'key'     => '_runtime_hours',
				'value'   => $buckets[ $bucket ],
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
			);
		}
	}

	if ( count( $meta_query ) > 1 && ! isset( $meta_query['relation'] ) ) {
		$meta_query['relation'] = 'AND';
	}

	if ( ! empty( $meta_query ) ) {
		$query->set( 'meta_query', $meta_query );
	}
}
add_action( 'pre_get_posts', 'stocksystem_apply_archive_filters' );

/**
 * Current request URL with $param's $value added to (or, for a single-
 * value param, replacing) its GET array — for a filter checkbox's no-JS
 * href fallback.
 */
function stocksystem_filter_add_url( $param, $value ) {
	$current = isset( $_GET[ $param ] ) ? (array) wp_unslash( $_GET[ $param ] ) : array();
	if ( ! in_array( $value, $current, true ) ) {
		$current[] = $value;
	}
	// 2-arg add_query_arg() operates on the current request URI (including
	// its existing query string), so every other active filter is kept.
	return esc_url( add_query_arg( $param, $current ) );
}

/**
 * Current request URL with $value removed from $param's GET array — used
 * by both the sidebar checkboxes (already-checked state) and the active
 * filter chips' "×" link.
 */
function stocksystem_filter_remove_url( $param, $value ) {
	$current = isset( $_GET[ $param ] ) ? (array) wp_unslash( $_GET[ $param ] ) : array();
	$current = array_diff( $current, array( $value ) );

	if ( empty( $current ) ) {
		return esc_url( remove_query_arg( $param ) );
	}

	return esc_url( add_query_arg( $param, $current ) );
}

/**
 * Flat list of active facet chips for the "فیلترهای فعال" row: taxonomy
 * checkboxes (with resolved term names) plus the price range, each with
 * a remove URL.
 */
function stocksystem_active_filter_chips() {
	$chips = array();

	foreach ( stocksystem_archive_taxonomy_facets() as $param => $facet ) {
		if ( empty( $_GET[ $param ] ) || ! taxonomy_exists( $facet['taxonomy'] ) ) {
			continue;
		}

		$options = stocksystem_facet_options( $param, $facet );
		foreach ( (array) wp_unslash( $_GET[ $param ] ) as $slug ) {
			$label = '';
			foreach ( $options as $option ) {
				if ( $option['value'] === sanitize_title( $slug ) ) {
					$label = $option['label'];
					break;
				}
			}
			if ( '' === $label ) {
				$term  = get_term_by( 'slug', sanitize_title( $slug ), $facet['taxonomy'] );
				$label = $term ? $term->name : '';
			}
			if ( '' === $label ) {
				continue;
			}
			$chips[] = array(
				'label'      => $label,
				'remove_url' => stocksystem_filter_remove_url( $param, $slug ),
			);
		}
	}

	if ( ! empty( $_GET['min_price'] ) || ! empty( $_GET['max_price'] ) ) {
		$min = ! empty( $_GET['min_price'] ) ? stocksystem_format_number( wp_unslash( $_GET['min_price'] ) ) : '';
		$max = ! empty( $_GET['max_price'] ) ? stocksystem_format_number( wp_unslash( $_GET['max_price'] ) ) : '';

		$chips[] = array(
			/* translators: 1: min price, 2: max price, Persian digits */
			'label'      => trim( sprintf( __( '%1$s تا %2$s تومان', 'stocksystem' ), $min, $max ) ),
			'remove_url' => esc_url( remove_query_arg( array( 'min_price', 'max_price' ) ) ),
		);
	}

	if ( ! empty( $_GET['in_stock'] ) ) {
		$chips[] = array(
			'label'      => __( 'فقط موجود', 'stocksystem' ),
			'remove_url' => esc_url( remove_query_arg( 'in_stock' ) ),
		);
	}

	return $chips;
}

/**
 * The bare archive URL with every filter param stripped, keeping only the
 * search query itself (on search.php) — "حذف همه".
 */
function stocksystem_clear_all_filters_url() {
	$filter_params = array_merge(
		array_keys( stocksystem_archive_taxonomy_facets() ),
		array( 'min_price', 'max_price', 'battery_min', 'runtime', 'in_stock' )
	);
	return esc_url( remove_query_arg( $filter_params ) );
}
