<?php
/**
 * Front-end performance. Nothing here changes what a visitor sees — it only
 * removes weight and render-blocking work the theme does not use:
 *
 *   • WordPress extras a classic shop theme never needs: emoji scripts/styles,
 *     block-editor CSS on pages without blocks, head links (generator, RSD,
 *     WLW, shortlink, oEmbed);
 *   • jQuery Migrate (WooCommerce 11 and the theme don't use the old APIs);
 *   • jQuery itself is deferred (WooCommerce's scripts already are) so it no
 *     longer blocks rendering — scripts that need it are deferred with it,
 *     and WordPress keeps the order;
 *   • the three most used Peyda weights are preloaded (no font-swap flash on
 *     the first paint);
 *   • the hero's first image is marked as the priority image.
 *
 * Minified/bundled CSS and JS are handled in inc/enqueue.php (assets/dist).
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * WordPress extras
 * ---------------------------------------------------------------------- */

function stocksystem_perf_cleanup_head() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'emoji_svg_url', '__return_false' );

	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'rest_output_link_wp_head' );
	remove_action( 'template_redirect', 'rest_output_link_header', 11 );
	remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
}
add_action( 'init', 'stocksystem_perf_cleanup_head' );

/** Block-editor CSS only where the page really has blocks (blog posts written in the editor). */
function stocksystem_perf_dequeue_block_css() {
	if ( is_singular() && has_blocks( get_post() ) ) {
		return;
	}

	foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles', 'wc-blocks-style', 'wc-blocks-vendors-style' ) as $handle ) {
		wp_dequeue_style( $handle );
	}
}
add_action( 'wp_enqueue_scripts', 'stocksystem_perf_dequeue_block_css', 100 );
add_action( 'wp_footer', 'stocksystem_perf_dequeue_block_css', 1 );

// Global-styles / SVG duotone filters are only for block themes.
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );

/* -------------------------------------------------------------------------
 * jQuery: no Migrate, deferred
 * ---------------------------------------------------------------------- */

add_action(
	'wp_default_scripts',
	function ( $scripts ) {
		if ( is_admin() || ! isset( $scripts->registered['jquery'] ) ) {
			return;
		}
		$scripts->registered['jquery']->deps = array_values( array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) ) );
	}
);

function stocksystem_perf_defer_jquery() {
	if ( is_admin() || is_customize_preview() ) {
		return;
	}

	// Pages with an address form keep jQuery blocking: Iranian state/city
	// plugins (Persian WooCommerce, PWS) print inline jQuery code right after
	// the form, which runs before a deferred jQuery exists and shows
	// «کتابخانه جیکوئری قبل از کدهای مربوط به شهرهای ایران لود نشده است!».
	if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_wc_endpoint_url( 'edit-address' ) ) ) {
		return;
	}

	// WordPress only defers a script when everything that depends on it is deferred
	// too, so the theme's own jQuery-dependent scripts are marked as well.
	foreach ( array( 'jquery-core', 'stocksystem-product-configurator', 'stocksystem-checkout' ) as $handle ) {
		wp_script_add_data( $handle, 'strategy', 'defer' );
	}
}
add_action( 'wp_enqueue_scripts', 'stocksystem_perf_defer_jquery', 100 );

/* -------------------------------------------------------------------------
 * Fonts
 * ---------------------------------------------------------------------- */

function stocksystem_perf_preload_fonts() {
	foreach ( array( 'Regular', 'SemiBold', 'ExtraBold' ) as $weight ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( STOCKSYSTEM_URI . '/assets/fonts/Peyda-' . $weight . '.woff2' )
		);
	}
}
add_action( 'wp_head', 'stocksystem_perf_preload_fonts', 1 );

/* -------------------------------------------------------------------------
 * Images
 * ---------------------------------------------------------------------- */

/**
 * Attributes for a theme-rendered <img>: the first $eager images of a kind on a
 * page load normally (they are usually above the fold), the rest are lazy.
 *
 * @param string $kind  Counter name ('product-card', 'blog-card', …).
 * @param int    $eager How many to leave eager.
 * @return array loading/decoding attributes for wp_get_attachment_image() & co.
 */
function stocksystem_image_attrs( $kind, $eager = 4 ) {
	static $seen = array();

	$seen[ $kind ] = isset( $seen[ $kind ] ) ? $seen[ $kind ] + 1 : 1;

	if ( $seen[ $kind ] > $eager ) {
		return array( 'loading' => 'lazy', 'decoding' => 'async', 'fetchpriority' => 'low' );
	}

	// WordPress would mark the first image on the page "high"; on the home page that is the hero's.
	return array( 'decoding' => 'async', 'fetchpriority' => ( 1 === $seen[ $kind ] && ! is_front_page() ) ? 'high' : 'auto' );
}

// New uploads: WordPress generates its sizes as WebP (about a third smaller than
// JPEG/PNG) when the server's image library supports it; the original file is kept.
add_filter(
	'image_editor_output_format',
	function ( $formats ) {
		if ( function_exists( 'wp_image_editor_supports' ) && wp_image_editor_supports( array( 'mime_type' => 'image/webp' ) ) ) {
			$formats['image/jpeg'] = 'image/webp';
			$formats['image/png']  = 'image/webp';
		}

		return $formats;
	}
);

add_filter(
	'wp_editor_set_quality',
	function ( $quality, $mime_type ) {
		return 'image/webp' === $mime_type ? 82 : $quality;
	},
	10,
	2
);

// Templates print product/post images through wp_kses_post(), which silently
// dropped srcset, sizes, loading and decoding — so every image was fetched at
// one size and none were lazy. Allow those (all inert) on <img>.
add_filter(
	'wp_kses_allowed_html',
	function ( $tags, $context ) {
		if ( 'post' === $context && isset( $tags['img'] ) ) {
			$tags['img'] = array_merge(
				$tags['img'],
				array(
					'srcset'        => true,
					'sizes'         => true,
					'loading'       => true,
					'decoding'      => true,
					'fetchpriority' => true,
				)
			);
		}

		return $tags;
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * Database
 * ---------------------------------------------------------------------- */

/**
 * get_option() for the theme's own settings. A *missing* option is never in
 * WordPress's autoload cache, so each one cost a query on every page; creating
 * it once (empty, autoloaded) puts all of them into the single autoload read.
 */
function stocksystem_get_option( $name ) {
	$value = get_option( $name, null );

	if ( null === $value ) {
		add_option( $name, array(), '', 'yes' );
		$value = array();
	}

	return $value;
}

/* -------------------------------------------------------------------------
 * Cached template parts
 * ---------------------------------------------------------------------- */

/**
 * Prints a template part whose HTML is the same on every page and for every
 * visitor (the mega menu: ~45 queries), from a transient. The key changes
 * whenever a product/stock (stocksystem_suggest_rev) or a category, brand or
 * menu (stocksystem_nav_rev) changes, so it is never stale for long; it also
 * expires after 6 hours.
 */
function stocksystem_cached_part( $slug ) {
	if ( is_customize_preview() ) {
		get_template_part( $slug );
		return;
	}
	// Template files' mtimes: a theme update rebuilds it (the version constant is fixed live).
	$code = @filemtime( get_theme_file_path( $slug . '.php' ) ) . '.' . @filemtime( get_theme_file_path( 'inc/nav-data.php' ) ) . '.' . @filemtime( get_theme_file_path( 'template-parts/header/mega-menu-pane.php' ) );
	$key  = 'ss_part_' . md5( $slug . '|' . $code . '|' . (int) get_option( 'stocksystem_suggest_rev', 0 ) . '|' . (int) get_option( 'stocksystem_nav_rev', 0 ) . '|' . home_url() );
	$html = get_transient( $key );
	if ( false === $html ) {
		ob_start();
		get_template_part( $slug );
		$html = ob_get_clean();
		set_transient( $key, $html, 6 * HOUR_IN_SECONDS );
	}
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped when rendered.
}

function stocksystem_nav_rev_bump() {
	update_option( 'stocksystem_nav_rev', (int) get_option( 'stocksystem_nav_rev', 0 ) + 1, false );
}
add_action( 'created_term', 'stocksystem_nav_rev_bump' );
add_action( 'edited_term', 'stocksystem_nav_rev_bump' );
add_action( 'delete_term', 'stocksystem_nav_rev_bump' );
add_action( 'wp_update_nav_menu', 'stocksystem_nav_rev_bump' );
add_action( 'customize_save_after', 'stocksystem_nav_rev_bump' );
add_action( 'woocommerce_new_product', 'stocksystem_nav_rev_bump' );
add_action( 'before_delete_post', 'stocksystem_nav_rev_bump' );
add_action( 'trashed_post', 'stocksystem_nav_rev_bump' );

