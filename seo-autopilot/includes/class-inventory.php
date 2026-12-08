<?php
/**
 * The list of every public page the site has: the home page, every
 * published item of a public post type and every non-empty term of a
 * public taxonomy, plus one "site" row for site-wide checks. Nothing that
 * a visitor or Google can reach is left out, so nothing goes unchecked.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Inventory {

	public static function hooks() {
		add_action( 'save_post', array( __CLASS__, 'on_save_post' ), 20, 2 );
		add_action( 'edited_term', array( __CLASS__, 'on_edit_term' ), 20, 3 );
		add_action( 'created_term', array( __CLASS__, 'flag_sync' ) );
		add_action( 'delete_term', array( __CLASS__, 'flag_sync' ) );
		add_action( 'deleted_post', array( __CLASS__, 'flag_sync' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'on_status' ), 10, 3 );
	}

	public static function flag_sync() {
		update_option( 'seoap_needs_sync', 1, false );
	}

	public static function on_status( $new, $old, $post ) {
		if ( $new !== $old && ( 'publish' === $new || 'publish' === $old ) ) {
			self::flag_sync();
		}
	}

	public static function on_save_post( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		SEOAP_DB::mark_dirty( 'post', $post_id );
		if ( (int) get_option( 'page_on_front' ) === (int) $post_id ) {
			SEOAP_DB::mark_dirty( 'home', 0 );
		}
		// The item's own archives list it, so their content changed too.
		foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
			$terms = wp_get_post_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term_id ) {
					SEOAP_DB::mark_dirty( 'term', $term_id );
				}
			}
		}
	}

	public static function on_edit_term( $term_id ) {
		SEOAP_DB::mark_dirty( 'term', $term_id );
	}

	public static function post_types() {
		$types = get_post_types( array( 'public' => true ), 'names' );
		unset( $types['attachment'] );
		return array_values( apply_filters( 'seoap_post_types', $types ) );
	}

	public static function taxonomies() {
		$taxes = get_taxonomies( array( 'public' => true ), 'names' );
		unset( $taxes['post_format'] );
		return array_values( apply_filters( 'seoap_taxonomies', $taxes ) );
	}

	/**
	 * Brings the page table in line with the site: new items in, gone items
	 * out, changed URLs updated. Returns [added, removed].
	 */
	public static function sync() {
		global $wpdb;

		$want  = array();
		$front = (int) get_option( 'page_on_front' );

		$want['site:0'] = array( 'site', 0, 'site', home_url( '/' ) );
		$want['home:0'] = array( 'home', 0, 'home', home_url( '/' ) );

		foreach ( self::post_types() as $type ) {
			$ids = get_posts(
				array(
					'post_type'        => $type,
					'post_status'      => 'publish',
					'posts_per_page'   => -1,
					'fields'           => 'ids',
					'has_password'     => false,
					'suppress_filters' => true,
				)
			);
			foreach ( $ids as $id ) {
				if ( $id === $front ) {
					continue; // Checked as the home page.
				}
				$want[ 'post:' . $id ] = array( 'post', $id, 'post:' . $type, get_permalink( $id ) );
			}
		}

		foreach ( self::taxonomies() as $taxonomy ) {
			$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true ) );
			if ( is_wp_error( $terms ) ) {
				continue;
			}
			foreach ( $terms as $term ) {
				$link = get_term_link( $term );
				if ( ! is_wp_error( $link ) ) {
					$want[ 'term:' . $term->term_id ] = array( 'term', (int) $term->term_id, 'term:' . $taxonomy, $link );
				}
			}
		}

		$table = SEOAP_DB::table( 'pages' );
		$have  = array();
		foreach ( (array) $wpdb->get_results( "SELECT id, obj_type, obj_id, url, subtype FROM $table", ARRAY_A ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$have[ $row['obj_type'] . ':' . $row['obj_id'] ] = $row;
		}

		$added = 0;
		foreach ( $want as $key => $item ) {
			list( $obj_type, $obj_id, $subtype, $url ) = $item;
			if ( ! isset( $have[ $key ] ) ) {
				$wpdb->insert( $table, array( 'obj_type' => $obj_type, 'obj_id' => $obj_id, 'subtype' => $subtype, 'url' => $url, 'dirty' => 1, 'data' => '{}' ) );
				++$added;
			} elseif ( $have[ $key ]['url'] !== $url || $have[ $key ]['subtype'] !== $subtype ) {
				$wpdb->update( $table, array( 'url' => $url, 'subtype' => $subtype, 'dirty' => 1 ), array( 'id' => $have[ $key ]['id'] ) );
			}
		}

		$removed = 0;
		foreach ( array_diff_key( $have, $want ) as $row ) {
			$wpdb->delete( $table, array( 'id' => $row['id'] ) );
			$wpdb->delete( SEOAP_DB::table( 'results' ), array( 'page_id' => $row['id'] ) );
			++$removed;
		}

		update_option( 'seoap_needs_sync', 0, false );
		update_option( 'seoap_last_sync', time(), false );

		return array( $added, $removed );
	}

	/** Human name of a page for reports. */
	public static function label( $page ) {
		switch ( $page['obj_type'] ) {
			case 'site':
				return 'کل سایت';
			case 'home':
				return 'صفحهٔ اصلی';
			case 'post':
				return get_the_title( (int) $page['obj_id'] );
			case 'term':
				$term = get_term( (int) $page['obj_id'] );
				return ( $term && ! is_wp_error( $term ) ) ? $term->name : '#' . $page['obj_id'];
		}
		return $page['url'];
	}

	/** Short label of the page's kind ("محصول", "برچسب محصول" …). */
	public static function kind_label( $subtype ) {
		list( $kind, $name ) = array_pad( explode( ':', $subtype, 2 ), 2, '' );
		if ( 'post' === $kind ) {
			$obj = get_post_type_object( $name );
			return $obj ? $obj->labels->singular_name : $name;
		}
		if ( 'term' === $kind ) {
			$obj = get_taxonomy( $name );
			return $obj ? $obj->labels->singular_name : $name;
		}
		return 'home' === $kind ? 'صفحهٔ اصلی' : 'سایت';
	}

	public static function edit_link( $page ) {
		if ( 'post' === $page['obj_type'] ) {
			return get_edit_post_link( (int) $page['obj_id'], 'raw' );
		}
		if ( 'term' === $page['obj_type'] ) {
			$term = get_term( (int) $page['obj_id'] );
			return ( $term && ! is_wp_error( $term ) ) ? get_edit_term_link( $term ) : '';
		}
		if ( 'home' === $page['obj_type'] && get_option( 'page_on_front' ) ) {
			return get_edit_post_link( (int) get_option( 'page_on_front' ), 'raw' );
		}
		return '';
	}
}
