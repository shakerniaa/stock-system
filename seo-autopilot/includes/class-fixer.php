<?php
/**
 * Fixes without AI. Rules it follows everywhere:
 *  - Never overwrite what the owner wrote (the SEO plugin's own fields).
 *  - Every write is logged with the old value and can be undone.
 *  - A change the owner undid is never made again.
 *  - A fix only counts when the page, fetched again, passes the rule.
 * Risky changes (noindex, unpublishing) go to the review queue instead.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Fixer {

	const TITLE_RULES = array( 'title_present', 'title_generic', 'title_unique', 'title_length' );
	const DESC_RULES  = array( 'desc_present', 'desc_unique', 'desc_length' );

	public static function run() {
		$failing = array();
		foreach ( SEOAP_DB::failing() as $row ) {
			$failing[ (int) $row['page_id'] ][ $row['rule_id'] ] = $row;
		}

		$taken = self::taken_values();
		$fixed = 0;

		foreach ( $failing as $page_id => $rules ) {
			$page = SEOAP_DB::page( $page_id );
			if ( ! $page ) {
				continue;
			}
			$changed = false;

			if ( SEOAP_Settings::get( 'auto_meta' ) && SEOAP_SEO_Plugin::can_write_meta() ) {
				if ( array_intersect_key( $rules, array_flip( self::TITLE_RULES ) ) ) {
					$changed = self::fix_meta( $page, 'title', array_keys( $rules ), $taken ) || $changed;
				}
				if ( array_intersect_key( $rules, array_flip( self::DESC_RULES ) ) ) {
					$changed = self::fix_meta( $page, 'desc', array_keys( $rules ), $taken ) || $changed;
				}
			}

			if ( isset( $rules['img_alt'] ) && SEOAP_Settings::get( 'auto_alt' ) ) {
				$changed = self::fix_alt( $page ) || $changed;
			}

			if ( isset( $rules['name_cannibal'] ) ) {
				$term = get_term( (int) $page['obj_id'] );
				if ( $term && ! is_wp_error( $term ) ) {
					SEOAP_DB::add_review( $page_id, 'name_cannibal', 'noindex_term', array( 'summary' => sprintf( 'noindex کردن %s «%s» و حذفش از نقشهٔ سایت — %s', self::tax_label( $term->taxonomy ), $term->name, $rules['name_cannibal']['detail'] ) ) );
				}
			}

			if ( isset( $rules['boilerplate_text'] ) && 'post' === $page['obj_type'] && self::is_sample_page( (int) $page['obj_id'] ) ) {
				SEOAP_DB::add_review( $page_id, 'boilerplate_text', 'unpublish', array( 'summary' => sprintf( 'برگهٔ نمونهٔ وردپرس «%s» به پیش‌نویس برود', get_the_title( (int) $page['obj_id'] ) ) ) );
			}

			if ( $changed ) {
				SEOAP_DB::update_page( $page_id, array( 'dirty' => 1 ) );
				++$fixed;
			}
		}

		if ( $fixed ) {
			update_option( 'seoap_site_pass_needed', 1, false );
		}
		return $fixed;
	}

	/* ---- titles and descriptions ----------------------------------------- */

	/** Normalised titles and descriptions already in use, for the uniqueness test. */
	private static function taken_values() {
		$taken = array( 'title' => array(), 'desc' => array() );
		foreach ( SEOAP_DB::pages( "obj_type <> 'site'" ) as $p ) {
			foreach ( array( 'title', 'desc' ) as $field ) {
				if ( ! empty( $p['data'][ $field ] ) ) {
					$taken[ $field ][ SEOAP_Parser::normalize( $p['data'][ $field ] ) ][] = (int) $p['id'];
				}
			}
		}
		return $taken;
	}

	private static function fix_meta( $page, $field, $failing_rules, &$taken ) {
		if ( ! in_array( $page['obj_type'], array( 'post', 'term' ), true ) ) {
			return false; // The home page title and description are the owner's call.
		}

		$key  = '_seoap_' . $field;
		$last = SEOAP_DB::last_change( $page['id'], $key );
		if ( $last ) {
			return false; // Already fixed once (or the owner undid it): never loop.
		}
		if ( '' !== SEOAP_SEO_Plugin::own_value( $page['obj_type'], (int) $page['obj_id'], $field ) ) {
			return false; // The owner wrote this one.
		}

		$current   = (string) ( $page['data'][ $field ] ?? '' );
		$candidate = 'term' === $page['obj_type'] ? self::term_candidate( (int) $page['obj_id'], $field ) : self::post_candidate( (int) $page['obj_id'], $field, $failing_rules );
		if ( '' === $candidate || SEOAP_Parser::normalize( $candidate ) === SEOAP_Parser::normalize( $current ) ) {
			return false;
		}

		$norm = SEOAP_Parser::normalize( $candidate );
		if ( ! empty( $taken[ $field ][ $norm ] ) && array_diff( $taken[ $field ][ $norm ], array( (int) $page['id'] ) ) ) {
			return false; // Would just create another duplicate.
		}

		self::set_meta( $page['obj_type'], (int) $page['obj_id'], $key, $candidate );
		self::set_meta( $page['obj_type'], (int) $page['obj_id'], $key . '_replaces', $current );
		SEOAP_DB::log_change(
			array(
				'page_id'   => $page['id'],
				'rule_id'   => implode( ',', array_intersect( $failing_rules, 'title' === $field ? self::TITLE_RULES : self::DESC_RULES ) ),
				'obj_type'  => $page['obj_type'],
				'obj_id'    => $page['obj_id'],
				'meta_key'  => $key,
				'old_value' => $current,
				'new_value' => $candidate,
			)
		);
		$taken[ $field ][ $norm ][] = (int) $page['id'];
		return true;
	}

	public static function set_meta( $obj_type, $obj_id, $key, $value ) {
		if ( 'term' === $obj_type ) {
			'' === $value ? delete_term_meta( $obj_id, $key ) : update_term_meta( $obj_id, $key, $value );
		} else {
			'' === $value ? delete_post_meta( $obj_id, $key ) : update_post_meta( $obj_id, $key, $value );
		}
	}

	private static function tax_label( $taxonomy ) {
		$obj = get_taxonomy( $taxonomy );
		return $obj ? $obj->labels->singular_name : $taxonomy;
	}

	/** Which template group a taxonomy belongs to. */
	private static function term_group( $taxonomy ) {
		$obj   = get_taxonomy( $taxonomy );
		$types = $obj ? (array) $obj->object_type : array();
		if ( in_array( 'product', $types, true ) ) {
			return 'shop';
		}
		return in_array( 'post', $types, true ) ? 'blog' : 'other';
	}

	public static function term_candidate( $term_id, $field ) {
		$term = get_term( $term_id );
		if ( ! $term || is_wp_error( $term ) ) {
			return '';
		}
		$group = self::term_group( $term->taxonomy );
		$tpl   = (string) SEOAP_Settings::get( 'tpl_' . $group . '_term_' . $field );
		$name  = $term->name;
		if ( mb_strlen( $name ) <= 1 ) {
			$name = self::tax_label( $term->taxonomy ) . ' ' . $name; // "A" → "درجه A".
		}

		$examples = array();
		$objects  = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'publish',
				'posts_per_page' => 3,
				'fields'         => 'ids',
				'tax_query'      => array( array( 'taxonomy' => $term->taxonomy, 'terms' => $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $objects as $id ) {
			$title      = preg_split( '/\s+[|–]\s+/u', html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) )[0];
			$examples[] = self::short( $title, 45 );
		}

		$parent = $term->parent ? get_term( $term->parent ) : null;
		$vars   = array(
			'{name}'   => $name,
			'{site}'   => get_bloginfo( 'name' ),
			'{count}'  => number_format_i18n( (int) $term->count ),
			'{parent}' => ( $parent && ! is_wp_error( $parent ) ) ? $parent->name : '',
			'{tax}'    => self::tax_label( $term->taxonomy ),
		);

		if ( 'title' === $field ) {
			$tpl = preg_replace( '/\[[^\]]*\]/u', '', $tpl );
			$out = strtr( $tpl, $vars + array( '{examples}' => '' ) );
			if ( mb_strlen( $out ) > 65 ) {
				$out = strtr( $tpl, array( '{site}' => '' ) + $vars + array( '{examples}' => '' ) );
				$out = trim( preg_replace( '/\s*[|–\-]\s*$/u', '', trim( $out ) ) );
			}
			return self::short( $out, 65 );
		}

		// Description: as many example names as fit in 160 characters.
		for ( $n = count( $examples ); $n >= 0; $n-- ) {
			$list = implode( '، ', array_slice( $examples, 0, $n ) );
			$more = (int) $term->count > $n;
			$body = preg_replace_callback(
				'/\[([^\]]*)\]/u',
				function ( $m ) use ( $more ) {
					return $more ? $m[1] : '';
				},
				$tpl
			);
			$out  = strtr( $body, $vars + array( '{examples}' => $list ) );
			$out  = trim( preg_replace( array( '/\s+([،.:؛])/u', '/(از جمله|:)\s*([،.])/u', '/\s{2,}/u' ), array( '$1', '$2', ' ' ), $out ) );
			if ( mb_strlen( $out ) <= 160 ) {
				return $out;
			}
		}
		return self::short( $out, 160 );
	}

	public static function post_candidate( $post_id, $field, $failing_rules ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return '';
		}
		if ( 'title' === $field ) {
			// A missing, placeholder or too-long title can be fixed from the
			// item's own name; a short one needs new words (phase 2).
			$name = SEOAP_Parser::clean( html_entity_decode( (string) $post->post_title, ENT_QUOTES, 'UTF-8' ) );
			if ( '' === $name || SEOAP_Rules::generic_title( $name ) ) {
				return '';
			}
			if ( array_intersect( $failing_rules, array( 'title_present', 'title_generic' ) ) ) {
				return self::short( $name . ' | ' . get_bloginfo( 'name' ), 65 );
			}
			if ( in_array( 'title_length', $failing_rules, true ) && mb_strlen( $name ) >= 30 && mb_strlen( $name ) <= 65 ) {
				return $name; // Too long only because of the " - Site name" suffix.
			}
			return '';
		}

		$source = (string) $post->post_excerpt; // For products: the short description.
		if ( '' === trim( wp_strip_all_tags( $source ) ) ) {
			$source = (string) $post->post_content;
		}
		$text = SEOAP_Parser::clean( wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( $source ) ) ) );
		if ( mb_strlen( $text ) < 40 ) {
			// Pages whose text comes from the theme: use what the page shows.
			$page = SEOAP_DB::page_by_object( 'post', $post_id );
			$text = (string) ( $page['data']['lead'] ?? '' );
		}
		if ( mb_strlen( $text ) < 40 ) {
			return '';
		}
		foreach ( SEOAP_Rules::boilerplate_phrases() as $phrase ) {
			if ( false !== mb_stripos( $text, $phrase ) ) {
				return ''; // Don't promote sample text into the search result.
			}
		}
		// Whole sentences up to 160 characters, else cut at a word.
		$out = '';
		foreach ( preg_split( '/(?<=[.!؟?])\s+/u', $text ) as $sentence ) {
			if ( mb_strlen( trim( $out . ' ' . $sentence ) ) > 160 ) {
				break;
			}
			$out = trim( $out . ' ' . $sentence );
		}
		return mb_strlen( $out ) >= 70 ? $out : self::short( $text, 158 );
	}

	/** Cut at a word boundary. */
	public static function short( $text, $max ) {
		$text = trim( (string) $text );
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$cut   = mb_substr( $text, 0, $max - 1 );
		$space = mb_strrpos( $cut, ' ' );
		$cut   = $space > $max * 0.6 ? mb_substr( $cut, 0, $space ) : $cut;
		return preg_replace( '/[\s،,.:;|–\-]+$/u', '', $cut ) . '…'; // rtrim() would split multibyte characters.
	}

	/* ---- image alt text --------------------------------------------------- */

	public static function attachment_from_src( $src ) {
		$url = home_url( $src );
		$id  = attachment_url_to_postid( $url );
		if ( ! $id ) {
			$id = attachment_url_to_postid( preg_replace( '/-\d+x\d+(\.[a-z0-9]+)$/i', '$1', $url ) ); // Resized copy.
		}
		if ( ! $id ) {
			$id = attachment_url_to_postid( preg_replace( '/-scaled(\.[a-z0-9]+)$/i', '$1', $url ) );
		}
		return (int) $id;
	}

	/** Alt text for an attachment: the item it belongs to, else its own cleaned-up title. */
	public static function alt_for( $attachment_id, $fallback_title = '' ) {
		$parent = (int) wp_get_post_parent_id( $attachment_id );
		if ( $parent && 'publish' === get_post_status( $parent ) ) {
			return get_the_title( $parent );
		}
		if ( '' !== $fallback_title ) {
			return $fallback_title;
		}
		$title = trim( preg_replace( '/[-_]+/', ' ', (string) get_the_title( $attachment_id ) ) );
		return preg_match( '/^(img|dsc|image|photo|screenshot)?\s*\d+$/i', $title ) ? '' : $title;
	}

	private static function fix_alt( $page ) {
		$fallback = in_array( $page['obj_type'], array( 'post', 'term' ), true ) ? SEOAP_Inventory::label( $page ) : '';
		$changed  = false;
		foreach ( SEOAP_Rules::images_without_alt( $page['data'] ) as $src ) {
			$id = self::attachment_from_src( $src );
			if ( ! $id || '' !== (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
				continue; // Not in the media library (or already has alt): the template prints it.
			}
			if ( SEOAP_DB::last_change( 0, '_wp_attachment_image_alt:' . $id ) ) {
				continue;
			}
			$alt = self::alt_for( $id, $fallback );
			if ( '' === $alt ) {
				continue;
			}
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
			SEOAP_DB::log_change(
				array(
					'page_id'   => 0, // Shared by every page that shows the image.
					'rule_id'   => 'img_alt',
					'obj_type'  => 'post',
					'obj_id'    => $id,
					'meta_key'  => '_wp_attachment_image_alt:' . $id,
					'old_value' => '',
					'new_value' => $alt,
				)
			);
			$changed = true;
		}
		return $changed;
	}

	/* ---- review queue ------------------------------------------------------ */

	public static function is_sample_page( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post || 'page' !== $post->post_type ) {
			return false;
		}
		return in_array( rawurldecode( $post->post_name ), array( 'sample-page', 'برگه-نمونه' ), true )
			|| false !== mb_strpos( $post->post_content, 'This is an example page' )
			|| false !== mb_strpos( $post->post_content, 'این یک برگه نمونه است' );
	}

	public static function approve( $review_id ) {
		$item = SEOAP_DB::review( $review_id );
		if ( ! $item || 'open' !== $item['status'] ) {
			return false;
		}
		$page = SEOAP_DB::page( (int) $item['page_id'] );
		if ( ! $page ) {
			SEOAP_DB::set_review_status( $review_id, 'dismissed' );
			return false;
		}

		if ( 'noindex_term' === $item['action'] ) {
			update_term_meta( (int) $page['obj_id'], '_seoap_noindex', 1 );
			SEOAP_DB::log_change( array( 'page_id' => $page['id'], 'rule_id' => $item['rule_id'], 'obj_type' => 'term', 'obj_id' => $page['obj_id'], 'meta_key' => '_seoap_noindex', 'old_value' => '', 'new_value' => '1', 'source' => 'approved' ) );
			self::clear_sitemap_cache();
		} elseif ( 'ai_meta' === $item['action'] ) {
			foreach ( (array) ( $item['payload']['values'] ?? array() ) as $field => $value ) {
				SEOAP_Writer::write_meta( $page, $field, $value, 'approved', 'ai_meta' );
			}
		} elseif ( 'ai_body' === $item['action'] ) {
			SEOAP_Writer::write_body( $page, (string) ( $item['payload']['html'] ?? '' ), 'approved' );
		} elseif ( 'unpublish' === $item['action'] ) {
			wp_update_post( array( 'ID' => (int) $page['obj_id'], 'post_status' => 'draft' ) );
			SEOAP_DB::log_change( array( 'page_id' => $page['id'], 'rule_id' => $item['rule_id'], 'obj_type' => 'post', 'obj_id' => $page['obj_id'], 'meta_key' => 'post_status', 'old_value' => 'publish', 'new_value' => 'draft', 'source' => 'approved' ) );
			SEOAP_Inventory::flag_sync();
		}

		SEOAP_DB::set_review_status( $review_id, 'approved' );
		SEOAP_DB::update_page( $page['id'], array( 'dirty' => 1 ) );
		update_option( 'seoap_site_pass_needed', 1, false );
		return true;
	}

	/** Puts back what a logged change replaced. */
	public static function revert( $log_id ) {
		$entry = SEOAP_DB::log_entry( $log_id );
		if ( ! $entry || $entry['reverted'] ) {
			return false;
		}
		$old  = maybe_unserialize( $entry['old_value'] );
		$id   = (int) $entry['obj_id'];
		$key  = $entry['meta_key'];
		$type = $entry['obj_type'];

		if ( 'post_status' === $key ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => $old ) );
			SEOAP_Inventory::flag_sync();
		} elseif ( 0 === strpos( $key, '_wp_attachment_image_alt' ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $old );
		} elseif ( 'post_content' === $key ) {
			// Take out only the added block, so edits made since then stay.
			$now  = (string) get_post_field( 'post_content', $id );
			$back = trim( preg_replace( '/\s*<!-- seoap -->.*?<!-- \/seoap -->/s', '', $now ) );
			if ( $back !== $now ) {
				$kses = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
				kses_remove_filters();
				wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $back ) ) );
				if ( $kses ) {
					kses_init_filters();
				}
			}
		} elseif ( ( $prev = SEOAP_DB::previous_live_change( (int) $entry['page_id'], $key, (int) $entry['id'] ) ) && '_seoap_noindex' !== $key ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition
			// An AI text replaced an earlier template fix: go back to that one.
			self::set_meta( $type, $id, $key, maybe_unserialize( $prev['new_value'] ) );
		} else {
			// Our own meta: remove it so the page shows what it showed before.
			self::set_meta( $type, $id, $key, '' );
			self::set_meta( $type, $id, $key . '_replaces', '' );
			if ( '_seoap_noindex' === $key ) {
				self::clear_sitemap_cache();
			}
		}

		SEOAP_DB::mark_reverted( $log_id );
		if ( $entry['page_id'] ) {
			SEOAP_DB::update_page( (int) $entry['page_id'], array( 'dirty' => 1 ) );
		}
		update_option( 'seoap_site_pass_needed', 1, false );
		return true;
	}

	public static function clear_sitemap_cache() {
		if ( class_exists( 'WPSEO_Sitemaps_Cache' ) ) {
			WPSEO_Sitemaps_Cache::clear();
		}
	}
}
