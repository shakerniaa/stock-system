<?php
/**
 * Crawl housekeeping found through Search Console (2026-12-03):
 *
 * 1. URLs from the previous shop on this domain (/product/332/hp-zbook-15-g2/
 *    and the like) still get crawled and return 404. They are 301-redirected
 *    to the closest current product (matched on the model words in the old
 *    slug) or, failing that, to the laptop category — the link equity they
 *    carry lands on a live page instead of being thrown away.
 *
 * 2. WordPress publishes an RSS feed for every product, category, tag,
 *    brand and comment thread. Google crawled dozens of them ("crawled –
 *    currently not indexed"), spending crawl budget on duplicates. Only the
 *    main blog feed is kept; the others redirect to the page they belong to
 *    and their <link rel="alternate"> tags are no longer printed.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * 1. Legacy shop URLs
 * ---------------------------------------------------------------------- */

function stocksystem_legacy_url_target( $path ) {
	if ( ! preg_match( '#^/product/\d+/([^/]+)/?#', $path, $m ) ) {
		return '';
	}

	// "hp-zbook-15-g2" → "zbook 15 g2": the brand alone matches too much.
	$words = array_filter(
		explode( '-', strtolower( urldecode( $m[1] ) ) ),
		function ( $word ) {
			return '' !== $word && ! in_array( $word, array( 'hp', 'dell', 'lenovo', 'apple', 'asus', 'acer', 'microsoft' ), true );
		}
	);

	if ( $words ) {
		$found = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				's'              => implode( ' ', $words ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( $found ) {
			return get_permalink( $found[0] );
		}
	}

	$laptops = get_term_by( 'slug', 'laptop', 'product_cat' );
	$link    = $laptops ? get_term_link( $laptops ) : '';

	return ( $link && ! is_wp_error( $link ) ) ? $link : home_url( '/shop/' );
}

function stocksystem_redirect_legacy_urls() {
	if ( ! is_404() ) {
		return;
	}

	$path   = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$target = stocksystem_legacy_url_target( $path );

	if ( $target ) {
		wp_safe_redirect( $target, 301 );
		exit;
	}
}
add_action( 'template_redirect', 'stocksystem_redirect_legacy_urls', 1 );

/* -------------------------------------------------------------------------
 * 2. Feeds: keep the main blog feed only
 * ---------------------------------------------------------------------- */

remove_action( 'wp_head', 'feed_links_extra', 3 );

function stocksystem_redirect_extra_feeds() {
	if ( ! is_feed() ) {
		return;
	}

	// The main posts feed (/feed/) stays; everything else goes to its page.
	if ( ! is_singular() && ! is_tax() && ! is_category() && ! is_tag() && ! is_author() && ! is_post_type_archive() && ! is_comment_feed() ) {
		return;
	}

	$request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$path    = (string) wp_parse_url( $request, PHP_URL_PATH );
	if ( 0 === strpos( $path, '/comments/' ) ) {
		$path = '/';
	}
	$parent  = preg_replace( '#/(?:feed|rss2?|atom|rdf)(?:/(?:rss2?|atom|rdf))?/?$#', '/', $path );

	wp_safe_redirect( home_url( $parent ? $parent : '/' ), 301 );
	exit;
}
add_action( 'template_redirect', 'stocksystem_redirect_extra_feeds', 1 );
