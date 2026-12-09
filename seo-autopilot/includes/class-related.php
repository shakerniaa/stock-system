<?php
/**
 * «مقاله‌های مرتبط» on shop pages: articles link to categories and products
 * in their text; this shows each category, brand and product the articles
 * that link to it (then those that link to its parent categories), so the
 * links run both ways and no article is left with only the blog list
 * pointing at it.
 *
 * Nothing is written to posts: the block is drawn at view time from the
 * articles' own links, and turns off with its setting.
 *
 * Where it appears: after the product summary (woocommerce_after_single_product_summary)
 * and wherever a theme calls do_action( 'seoap_related_articles' ) on a
 * product archive; themes that don't, get it after the product loop
 * (woocommerce_after_shop_loop).
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Related {

	const CACHE = 'seoap_article_links';
	const MAX   = 3;

	private static $printed = false;

	public static function hooks() {
		add_action( 'transition_post_status', array( __CLASS__, 'flush' ), 10, 3 );
		add_action( 'save_post_post', array( __CLASS__, 'flush_any' ) );
		add_action( 'deleted_post', array( __CLASS__, 'flush_any' ) );
		if ( ! SEOAP_Settings::get( 'related_articles' ) ) {
			return;
		}
		add_action( 'seoap_related_articles', array( __CLASS__, 'render' ) );
		add_action( 'woocommerce_after_single_product_summary', array( __CLASS__, 'render' ), 30 );
		add_action( 'woocommerce_after_shop_loop', array( __CLASS__, 'render' ), 30 );
	}

	public static function flush( $new, $old, $post ) {
		if ( 'post' === $post->post_type && ( 'publish' === $new || 'publish' === $old ) ) {
			delete_transient( self::CACHE );
		}
	}

	public static function flush_any() {
		delete_transient( self::CACHE );
	}

	/** url_key => [post ids, newest first] for every published article's links. */
	public static function map() {
		$map = get_transient( self::CACHE );
		if ( is_array( $map ) ) {
			return $map;
		}
		$map  = array();
		$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$ids  = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => 500, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC', 'suppress_filters' => true ) );
		foreach ( $ids as $id ) {
			$content = (string) get_post_field( 'post_content', $id );
			if ( ! preg_match_all( '~<a\s[^>]*href=["\']([^"\']+)["\']~i', $content, $m ) ) {
				continue;
			}
			foreach ( array_unique( $m[1] ) as $href ) {
				$href = html_entity_decode( $href );
				$url  = 0 === strpos( $href, '/' ) && 0 !== strpos( $href, '//' ) ? home_url( $href ) : $href;
				if ( strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) !== $host ) {
					continue;
				}
				$key = SEOAP_Auditor::url_key( $url );
				if ( ! in_array( $id, $map[ $key ] ?? array(), true ) ) {
					$map[ $key ][] = $id;
				}
			}
		}
		set_transient( self::CACHE, $map, DAY_IN_SECONDS );
		return $map;
	}

	/** The articles for the page being viewed, most specific first. */
	public static function for_current() {
		$urls = array();
		if ( is_singular( 'product' ) ) {
			$urls[] = get_permalink();
			$urls   = array_merge( $urls, self::term_urls( wp_get_post_terms( get_the_ID(), 'product_cat' ) ) );
			foreach ( array( 'product_brand', 'pwb-brand', 'brand' ) as $tax ) {
				if ( taxonomy_exists( $tax ) ) {
					$urls = array_merge( $urls, self::term_urls( wp_get_post_terms( get_the_ID(), $tax ) ) );
				}
			}
		} elseif ( is_tax() || is_category() || is_tag() ) {
			$term = get_queried_object();
			if ( $term instanceof WP_Term ) {
				$urls = self::term_urls( array( $term ) );
			}
		}
		$current = is_singular() ? get_the_ID() : 0;
		$map     = self::map();
		$found   = array();
		foreach ( $urls as $url ) {
			foreach ( $map[ SEOAP_Auditor::url_key( $url ) ] ?? array() as $id ) {
				if ( $id !== $current && ! in_array( $id, $found, true ) ) {
					$found[] = $id;
				}
			}
			if ( count( $found ) >= self::MAX ) {
				break;
			}
		}
		return array_slice( $found, 0, self::MAX );
	}

	/** Term links, deepest terms first, then their parents. */
	private static function term_urls( $terms ) {
		if ( ! is_array( $terms ) ) {
			return array();
		}
		usort(
			$terms,
			function ( $a, $b ) {
				return count( get_ancestors( $b->term_id, $b->taxonomy ) ) - count( get_ancestors( $a->term_id, $a->taxonomy ) );
			}
		);
		$urls = array();
		foreach ( $terms as $term ) {
			$urls[] = get_term_link( $term );
		}
		foreach ( $terms as $term ) {
			foreach ( get_ancestors( $term->term_id, $term->taxonomy ) as $parent ) {
				$urls[] = get_term_link( (int) $parent, $term->taxonomy );
			}
		}
		return array_values( array_unique( array_filter( $urls, 'is_string' ) ) );
	}

	public static function render() {
		if ( self::$printed || is_admin() ) {
			return;
		}
		$ids = self::for_current();
		if ( ! $ids ) {
			return;
		}
		self::$printed = true;
		$card          = locate_template( 'template-parts/blog/card.php' );
		echo '<section class="seoap-related" aria-labelledby="seoap-related-title">';
		echo '<style>.seoap-related{margin:40px 0}.seoap-related h2{margin:0 0 16px}.seoap-related__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:24px}.seoap-related__grid>a{text-decoration:none}</style>';
		echo '<h2 id="seoap-related-title">' . esc_html( apply_filters( 'seoap_related_title', 'راهنما و مقاله‌های مرتبط' ) ) . '</h2><div class="seoap-related__grid">';
		foreach ( $ids as $id ) {
			if ( $card ) {
				get_template_part( 'template-parts/blog/card', null, array( 'post' => $id ) );
			} else {
				echo '<a href="' . esc_url( get_permalink( $id ) ) . '">' . get_the_post_thumbnail( $id, 'medium' ) . '<strong>' . esc_html( get_the_title( $id ) ) . '</strong></a>';
			}
		}
		echo '</div></section>';
	}
}
