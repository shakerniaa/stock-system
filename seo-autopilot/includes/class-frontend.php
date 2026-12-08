<?php
/**
 * Puts the plugin's values on the page through the SEO plugin's own
 * output filters.
 *
 * A stored title/description is shown only while the page would
 * otherwise show exactly the value it replaced (or nothing). The moment
 * the owner writes their own — in the SEO plugin, the theme, anywhere —
 * the incoming value differs and theirs wins, with no clean-up needed.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Frontend {

	private static $active = array();

	public static function hooks() {
		$plugin = SEOAP_SEO_Plugin::name();

		if ( 'yoast' === $plugin ) {
			add_filter( 'wpseo_title', array( __CLASS__, 'title' ), 99 );
			add_filter( 'wpseo_metadesc', array( __CLASS__, 'desc' ), 99 );
			add_filter( 'wpseo_opengraph_title', array( __CLASS__, 'og_title' ), 99 );
			add_filter( 'wpseo_opengraph_desc', array( __CLASS__, 'og_desc' ), 99 );
			add_filter( 'wpseo_twitter_title', array( __CLASS__, 'og_title' ), 99 );
			add_filter( 'wpseo_twitter_description', array( __CLASS__, 'og_desc' ), 99 );
			add_filter( 'wpseo_robots_array', array( __CLASS__, 'yoast_robots' ), 99 );
			add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', array( __CLASS__, 'excluded_terms' ) );
			add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', array( __CLASS__, 'excluded_posts' ) );
		} elseif ( 'rankmath' === $plugin ) {
			add_filter( 'rank_math/frontend/title', array( __CLASS__, 'title' ), 99 );
			add_filter( 'rank_math/frontend/description', array( __CLASS__, 'desc' ), 99 );
			add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'rankmath_robots' ), 99 );
		} else {
			add_filter( 'pre_get_document_title', array( __CLASS__, 'title' ), 99 );
			add_filter( 'wp_sitemaps_taxonomies_query_args', array( __CLASS__, 'core_sitemap_terms' ) );
			add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'core_sitemap_posts' ) );
		}
		add_filter( 'wp_robots', array( __CLASS__, 'core_robots' ), 99 );

		if ( 'none' !== $plugin && SEOAP_Settings::get( 'compat_breadcrumb' ) ) {
			// The SEO plugin's graph already has a BreadcrumbList; WooCommerce prints a second one.
			add_filter( 'woocommerce_structured_data_breadcrumblist', '__return_empty_array', 99 );
		}

		if ( SEOAP_Settings::get( 'auto_alt' ) ) {
			add_filter( 'wp_get_attachment_image_attributes', array( __CLASS__, 'image_alt' ), 20, 2 );
		}

		// Audit requests must see what a visitor sees: no page cache, no admin bar.
		if ( isset( $_GET['seoap_check'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			add_filter( 'show_admin_bar', '__return_false' );
		}
	}

	/** [obj_type, obj_id] of the page being rendered, or null. */
	public static function current_object() {
		if ( is_front_page() ) {
			return null;
		}
		if ( is_home() ) {
			return get_option( 'page_for_posts' ) ? array( 'post', (int) get_option( 'page_for_posts' ) ) : null;
		}
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			return array( 'post', (int) wc_get_page_id( 'shop' ) );
		}
		if ( is_singular() ) {
			return array( 'post', (int) get_queried_object_id() );
		}
		if ( is_category() || is_tag() || is_tax() ) {
			return array( 'term', (int) get_queried_object_id() );
		}
		return null;
	}

	private static function meta( $obj, $key ) {
		return 'term' === $obj[0] ? (string) get_term_meta( $obj[1], $key, true ) : (string) get_post_meta( $obj[1], $key, true );
	}

	/** Our value when it should replace $incoming, else null. */
	private static function replacement( $field, $incoming ) {
		$obj = self::current_object();
		if ( ! $obj ) {
			return null;
		}
		$ours = self::meta( $obj, '_seoap_' . $field );
		if ( '' === $ours ) {
			return null;
		}
		$replaces = self::meta( $obj, '_seoap_' . $field . '_replaces' );
		$now      = SEOAP_Parser::normalize( SEOAP_Parser::clean( wp_strip_all_tags( (string) $incoming ) ) );
		if ( '' === $now || $now === SEOAP_Parser::normalize( $replaces ) || $now === SEOAP_Parser::normalize( $ours ) ) {
			self::$active[ $field ] = $ours;
			return $ours;
		}
		return null;
	}

	public static function title( $title ) {
		$ours = self::replacement( 'title', $title );
		return null === $ours ? $title : $ours;
	}

	public static function desc( $desc ) {
		$ours = self::replacement( 'desc', $desc );
		return null === $ours ? $desc : $ours;
	}

	/** Social tags follow the main tags: replaced only if those were. */
	public static function og_title( $title ) {
		return self::$active['title'] ?? $title;
	}

	public static function og_desc( $desc ) {
		return self::$active['desc'] ?? $desc;
	}

	/* ---- noindex approved in the review queue ----------------------------- */

	private static function noindexed() {
		$obj = self::current_object();
		return $obj && '' !== self::meta( $obj, '_seoap_noindex' );
	}

	public static function yoast_robots( $robots ) {
		if ( is_array( $robots ) && self::noindexed() ) {
			$robots['index'] = 'noindex';
			unset( $robots['max-snippet'], $robots['max-image-preview'], $robots['max-video-preview'] );
		}
		return $robots;
	}

	public static function rankmath_robots( $robots ) {
		if ( is_array( $robots ) && self::noindexed() ) {
			$robots['index'] = 'noindex';
		}
		return $robots;
	}

	public static function core_robots( $robots ) {
		if ( 'none' === SEOAP_SEO_Plugin::name() && self::noindexed() ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	public static function core_sitemap_posts( $args ) {
		$args['post__not_in'] = array_merge( (array) ( $args['post__not_in'] ?? array() ), self::not_indexable( 'post' ) );
		return $args;
	}

	public static function noindexed_term_ids() {
		return array_map(
			'intval',
			get_terms(
				array(
					'hide_empty' => false,
					'fields'     => 'ids',
					'meta_key'   => '_seoap_noindex', // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			)
		);
	}

	public static function excluded_terms( $ids ) {
		return array_merge( (array) $ids, self::noindexed_term_ids(), self::not_indexable( 'term' ) );
	}

	/**
	 * Pages the last check found noindex or redirecting: the sitemap must
	 * not list them (WooCommerce marks cart/checkout/account noindex
	 * itself, so the SEO plugin doesn't know to leave them out).
	 */
	public static function not_indexable( $obj_type ) {
		$ids = get_option( 'seoap_not_indexable', array() );
		return array_map( 'intval', (array) ( $ids[ $obj_type ] ?? array() ) );
	}

	public static function excluded_posts( $ids ) {
		return array_merge( (array) $ids, self::not_indexable( 'post' ) );
	}

	public static function core_sitemap_terms( $args ) {
		$args['exclude'] = array_merge( (array) ( $args['exclude'] ?? array() ), self::noindexed_term_ids(), self::not_indexable( 'term' ) );
		return $args;
	}

	/* ---- image alt fallback ------------------------------------------------ */

	public static function image_alt( $attr, $attachment ) {
		if ( isset( $attr['alt'] ) && '' !== trim( $attr['alt'] ) ) {
			return $attr;
		}
		$alt = SEOAP_Fixer::alt_for( $attachment->ID );
		if ( '' !== $alt ) {
			$attr['alt'] = $alt;
		}
		return $attr;
	}
}
