<?php
/**
 * Adapter for the SEO plugin the site runs (Yoast, Rank Math or none).
 *
 * The plugin never writes into the SEO plugin's own fields: those belong
 * to the owner. It keeps its values in its own meta and hands them to the
 * SEO plugin's output filters (see SEOAP_Frontend). Here we only read the
 * owner's own values, so a field the owner wrote is never replaced.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_SEO_Plugin {

	public static function name() {
		if ( defined( 'WPSEO_VERSION' ) ) {
			return 'yoast';
		}
		if ( defined( 'RANK_MATH_VERSION' ) ) {
			return 'rankmath';
		}
		return 'none';
	}

	public static function label() {
		$names = array( 'yoast' => 'Yoast SEO', 'rankmath' => 'Rank Math', 'none' => 'بدون افزونهٔ سئو' );
		return $names[ self::name() ];
	}

	/**
	 * True when the plugin can change titles / descriptions on this site:
	 * through Yoast or Rank Math, or (no SEO plugin) by printing them itself.
	 */
	public static function can_write_meta() {
		return 'none' !== self::name() || (bool) apply_filters( 'seoap_can_write_meta', (bool) apply_filters( 'seoap_print_description', true ) );
	}

	/**
	 * The owner's own title or description for an object, '' when unset.
	 *
	 * @param string $obj_type post|term.
	 * @param int    $obj_id   ID.
	 * @param string $field    title|desc.
	 */
	public static function own_value( $obj_type, $obj_id, $field ) {
		return (string) apply_filters( 'seoap_own_value', self::plugin_value( $obj_type, $obj_id, $field ), $obj_type, $obj_id, $field );
	}

	private static function plugin_value( $obj_type, $obj_id, $field ) {
		$plugin = self::name();

		if ( 'post' === $obj_type ) {
			$keys = array(
				'yoast'    => array( 'title' => '_yoast_wpseo_title', 'desc' => '_yoast_wpseo_metadesc' ),
				'rankmath' => array( 'title' => 'rank_math_title', 'desc' => 'rank_math_description' ),
			);
			return isset( $keys[ $plugin ] ) ? (string) get_post_meta( $obj_id, $keys[ $plugin ][ $field ], true ) : '';
		}

		if ( 'term' === $obj_type ) {
			if ( 'yoast' === $plugin && class_exists( 'WPSEO_Taxonomy_Meta' ) ) {
				$term = get_term( (int) $obj_id );
				if ( ! $term || is_wp_error( $term ) ) {
					return '';
				}
				return (string) WPSEO_Taxonomy_Meta::get_term_meta( $term, $term->taxonomy, $field );
			}
			if ( 'rankmath' === $plugin ) {
				return (string) get_term_meta( $obj_id, 'title' === $field ? 'rank_math_title' : 'rank_math_description', true );
			}
		}

		return '';
	}

	/** URL of the XML sitemap index the site publishes. */
	public static function sitemap_url() {
		return in_array( self::name(), array( 'yoast', 'rankmath' ), true ) ? home_url( '/sitemap_index.xml' ) : home_url( '/wp-sitemap.xml' );
	}
}
