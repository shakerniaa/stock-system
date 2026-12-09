<?php
/**
 * Blog queue: imports an article package (post.json + article.md + images)
 * written elsewhere (a content studio, a writer) and puts it on the site on
 * its planned date, with its slug, meta description, focus keyword, featured
 * image and category. Links to articles that are not published yet stay as
 * plain text and become links the moment their target goes live.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Blog {

	const ID_META      = '_seoap_blog_id';
	const PENDING_META = '_seoap_blog_pending';
	const SRC_META     = '_seoap_blog_src';

	public static function hooks() {
		add_action( 'transition_post_status', array( __CLASS__, 'on_status' ), 20, 3 );
	}

	/** When an imported article goes live, every article waiting to link to it gets its link. */
	public static function on_status( $new, $old, $post ) {
		if ( 'publish' === $new && 'publish' !== $old && get_post_meta( $post->ID, self::ID_META, true ) ) {
			self::relink_all();
		}
	}

	/** Imported articles, newest first. */
	public static function posts() {
		return get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => array( 'publish', 'future', 'draft', 'pending' ),
				'posts_per_page' => 200,
				'meta_key'       => self::ID_META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
	}

	public static function find( $blog_id ) {
		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::ID_META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $blog_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Imports a package (a .zip or an unpacked folder). Importing the same
	 * article again updates it in place. Returns [ok, message, post_id].
	 */
	public static function import( $path ) {
		$dir = $path;
		$tmp = '';
		if ( is_file( $path ) ) {
			if ( ! class_exists( 'ZipArchive' ) ) {
				return array( false, 'PHP این سرور ZipArchive ندارد.', 0 );
			}
			$tmp = trailingslashit( get_temp_dir() ) . 'seoap-blog-' . wp_generate_password( 8, false );
			$zip = new ZipArchive();
			if ( true !== $zip->open( $path ) ) {
				return array( false, 'فایل zip باز نشد.', 0 );
			}
			for ( $i = 0; $i < $zip->numFiles; $i++ ) {
				$name = (string) $zip->getNameIndex( $i );
				if ( false !== strpos( $name, '..' ) || ! preg_match( '~^[\w./-]+$~', $name ) ) {
					$zip->close();
					return array( false, 'نام فایل نامعتبر در بسته: ' . $name, 0 );
				}
			}
			wp_mkdir_p( $tmp );
			$zip->extractTo( $tmp );
			$zip->close();
			$dir = $tmp;
		}
		$result = self::import_dir( untrailingslashit( $dir ) );
		if ( $tmp ) {
			self::rmdir( $tmp );
		}
		return $result;
	}

	private static function import_dir( $dir ) {
		$meta = json_decode( (string) @file_get_contents( $dir . '/post.json' ), true ); // phpcs:ignore
		$md   = (string) @file_get_contents( $dir . '/article.md' ); // phpcs:ignore
		if ( ! is_array( $meta ) || empty( $meta['id'] ) || '' === trim( $md ) ) {
			return array( false, 'بسته باید post.json (با id) و article.md داشته باشد.', 0 );
		}
		$blog_id = sanitize_key( $meta['id'] );
		$title   = sanitize_text_field( $meta['title'] ?? '' );
		if ( preg_match( '/^#\s+(.+)$/mu', $md, $m ) ) {
			$title = '' !== $title ? $title : trim( $m[1] );
			$md    = preg_replace( '/^#\s+.+\n?/mu', '', $md, 1 ); // The title is the post title, not an h1 in the text.
		}
		if ( '' === $title ) {
			return array( false, 'عنوان مقاله پیدا نشد.', 0 );
		}

		$post_id  = self::find( $blog_id );
		$existing = $post_id ? get_post( $post_id ) : null;

		// Images first: the text needs their addresses.
		$images = array();
		foreach ( (array) ( $meta['images'] ?? array() ) as $img ) {
			$file = (string) ( $img['file'] ?? '' );
			if ( '' === $file || ! is_file( $dir . '/' . $file ) ) {
				continue;
			}
			$att = self::attachment( $dir . '/' . $file, $blog_id . ':' . $file, sanitize_text_field( $img['alt'] ?? '' ), $post_id );
			if ( $att ) {
				$images[ $file ] = $att;
			}
		}

		$html = self::to_html( $md, $images );
		list( $html, $pending ) = self::resolve( $html );

		$date   = self::planned_date( (string) ( $meta['date'] ?? '' ) );
		$status = 'draft';
		if ( $existing && 'publish' === $existing->post_status ) {
			$status = 'publish';
		} elseif ( $date && $date > time() + 300 ) {
			$status = 'future';
		} elseif ( 'now' === SEOAP_Settings::get( 'blog_overdue' ) ) {
			$status = 'publish';
		}

		$post = array(
			'post_type'    => 'post',
			'post_title'   => $title,
			'post_name'    => sanitize_title( $meta['slug'] ?? $title ),
			'post_content' => $html,
			'post_excerpt' => sanitize_text_field( $meta['meta_description'] ?? '' ),
			'post_status'  => $status,
		);
		if ( 'future' === $status ) {
			// Not wp_date(): date plugins (Persian WooCommerce) rewrite its output into the
			// Jalali calendar, which stored «1405-09-20» as the post's local date.
			$post['post_date']     = ( new DateTime( '@' . $date ) )->setTimezone( wp_timezone() )->format( 'Y-m-d H:i:s' );
			$post['post_date_gmt'] = gmdate( 'Y-m-d H:i:s', $date );
		} elseif ( ! $existing || 'publish' !== $existing->post_status ) {
			$post['post_date']     = current_time( 'mysql' );
			$post['post_date_gmt'] = current_time( 'mysql', true );
			$post['edit_date']     = true;
		}
		$cat = self::category( $meta['category'] ?? null );
		if ( $cat ) {
			$post['post_category'] = array( $cat );
		}

		kses_remove_filters(); // Our own converter wrote this HTML; keep its data attributes.
		if ( $existing ) {
			$post['ID'] = $post_id;
			$result     = wp_update_post( wp_slash( $post ), true );
		} else {
			$result = wp_insert_post( wp_slash( $post ), true );
		}
		kses_init_filters();
		if ( is_wp_error( $result ) ) {
			return array( false, $result->get_error_message(), 0 );
		}
		$post_id = (int) $result;

		update_post_meta( $post_id, self::ID_META, $blog_id );
		$pending ? update_post_meta( $post_id, self::PENDING_META, $pending ) : delete_post_meta( $post_id, self::PENDING_META );
		foreach ( $images as $att ) {
			if ( ! wp_get_post_parent_id( $att ) ) {
				wp_update_post( array( 'ID' => $att, 'post_parent' => $post_id ) );
			}
		}
		self::drop_old_images( $post_id, $blog_id, $images );
		$featured = (string) ( $meta['featured'] ?? '' );
		if ( isset( $images[ $featured ] ) ) {
			set_post_thumbnail( $post_id, $images[ $featured ] );
		}
		self::seo_meta( $post_id, (string) ( $meta['meta_description'] ?? '' ), (string) ( $meta['keyword'] ?? '' ) );
		// The SEO plugin stored its share image (og:image) when the post was saved above, before the new featured
		// picture was set and the old one deleted: save once more so it reads the post as it is now.
		kses_remove_filters();
		wp_update_post( array( 'ID' => $post_id ) );
		kses_init_filters();
		if ( 'publish' === $status ) {
			self::relink_all(); // Its status hook ran before it was marked as ours.
		}

		$when = array(
			'publish' => 'منتشر شد',
			'future'  => 'برای ' . wp_date( 'l j F Y، H:i', $date ) . ' زمان‌بندی شد',
			'draft'   => 'پیش‌نویس ماند (تاریخش گذشته بود)',
		);
		$msg = '«' . $title . '» ' . ( $existing ? 'به‌روز شد و ' : '' ) . $when[ $status ] . '.';
		if ( $pending ) {
			$msg .= ' ' . count( $pending ) . ' لینک به مقاله‌های منتشرنشده با انتشارشان وصل می‌شود.';
		}
		return array( true, $msg, $post_id );
	}

	/** "2026-12-11T20:30" (site time) → timestamp; 0 when missing. */
	private static function planned_date( $value ) {
		if ( '' === $value ) {
			return 0;
		}
		try {
			$dt = new DateTimeImmutable( str_replace( 'T', ' ', $value ), wp_timezone() );
		} catch ( Exception $e ) {
			return 0;
		}
		return $dt->getTimestamp();
	}

	private static function category( $cat ) {
		if ( empty( $cat ) ) {
			return 0;
		}
		$slug = is_array( $cat ) ? sanitize_title( $cat['slug'] ?? '' ) : sanitize_title( $cat );
		$name = is_array( $cat ) ? sanitize_text_field( $cat['name'] ?? '' ) : sanitize_text_field( $cat );
		$term = $slug ? get_term_by( 'slug', $slug, 'category' ) : false;
		if ( ! $term && $name ) {
			$term = get_term_by( 'name', $name, 'category' );
		}
		if ( $term ) {
			return (int) $term->term_id;
		}
		$made = wp_insert_term( $name ? $name : $slug, 'category', array( 'slug' => $slug ) );
		return is_wp_error( $made ) ? 0 : (int) $made['term_id'];
	}

	private static function seo_meta( $post_id, $desc, $keyword ) {
		$keys = array(
			'yoast'    => array( '_yoast_wpseo_metadesc', '_yoast_wpseo_focuskw' ),
			'rankmath' => array( 'rank_math_description', 'rank_math_focus_keyword' ),
		);
		$plugin = SEOAP_Seo_Plugin::name();
		if ( ! isset( $keys[ $plugin ] ) ) {
			return;
		}
		if ( '' !== $desc ) {
			update_post_meta( $post_id, $keys[ $plugin ][0], $desc );
		}
		if ( '' !== $keyword ) {
			update_post_meta( $post_id, $keys[ $plugin ][1], $keyword );
		}
	}

	/** After an update, the article's pictures from earlier versions of its package go. */
	private static function drop_old_images( $post_id, $blog_id, $keep ) {
		$old = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_parent'    => $post_id,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::SRC_META, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $old as $att ) {
			$src = (string) get_post_meta( $att, self::SRC_META, true );
			if ( 0 === strpos( $src, $blog_id . ':' ) && ! in_array( (int) $att, array_map( 'intval', $keep ), true ) ) {
				wp_delete_attachment( $att, true );
			}
		}
	}

	/** One media item per package file: importing again reuses it unless the file changed. */
	private static function attachment( $file, $src_key, $alt, $parent ) {
		$hash  = md5_file( $file );
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::SRC_META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $src_key . ':' . $hash, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		if ( $found ) {
			$att = (int) $found[0];
		} else {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$copy = wp_tempnam( basename( $file ) );
			copy( $file, $copy );
			$att = media_handle_sideload( array( 'name' => basename( $file ), 'tmp_name' => $copy ), (int) $parent, $alt );
			if ( is_wp_error( $att ) ) {
				@unlink( $copy ); // phpcs:ignore
				return 0;
			}
			update_post_meta( $att, self::SRC_META, $src_key . ':' . $hash );
		}
		if ( '' !== $alt ) {
			update_post_meta( $att, '_wp_attachment_image_alt', $alt );
		}
		return $att;
	}

	/* ---- Markdown → HTML ------------------------------------------------- */

	/**
	 * The small Markdown the article packages use: ## / ### headings,
	 * paragraphs, - and 1. lists, | tables |, ``` code, **bold**, `code`,
	 * [links](…), ![images](…) and ---.
	 */
	public static function to_html( $md, $images = array() ) {
		$lines = explode( "\n", str_replace( "\r", '', $md ) );
		$out   = array();
		$para  = array();
		$list  = null;
		$n     = count( $lines );
		$flush_para = function () use ( &$para, &$out, $images ) {
			if ( ! $para ) {
				return;
			}
			if ( 1 === count( $para ) && preg_match( '/^!\[([^\]]*)\]\(([^)\s]+)\)$/u', trim( $para[0] ), $m ) ) {
				$out[] = self::figure( $m[1], $m[2], $images );
			} else {
				$out[] = '<p>' . implode( '<br>', array_map( function ( $l ) use ( $images ) { return self::inline( $l, $images ); }, $para ) ) . '</p>';
			}
			$para = array();
		};
		$flush_list = function () use ( &$list, &$out, $images ) {
			if ( ! $list ) {
				return;
			}
			$items = array_map( function ( $x ) use ( $images ) { return '<li>' . self::inline( $x, $images ) . '</li>'; }, $list['items'] );
			$out[] = '<' . $list['tag'] . '>' . implode( '', $items ) . '</' . $list['tag'] . '>';
			$list  = null;
		};
		for ( $i = 0; $i < $n; $i++ ) {
			$l = $lines[ $i ];
			if ( preg_match( '/^```/u', $l ) ) {
				$flush_para();
				$flush_list();
				$code = array();
				for ( $i++; $i < $n && ! preg_match( '/^```/u', $lines[ $i ] ); $i++ ) {
					$code[] = $lines[ $i ];
				}
				$out[] = '<pre dir="ltr"><code>' . esc_html( implode( "\n", $code ) ) . '</code></pre>';
				continue;
			}
			if ( preg_match( '/^\|.*\|\s*$/u', $l ) && isset( $lines[ $i + 1 ] ) && preg_match( '/^\|\s*:?-/u', $lines[ $i + 1 ] ) ) {
				$flush_para();
				$flush_list();
				$cells = function ( $row ) {
					return array_map( 'trim', explode( '|', trim( trim( $row ), '|' ) ) );
				};
				$head = $cells( $l );
				$rows = array();
				for ( $i += 2; $i < $n && preg_match( '/^\|/u', $lines[ $i ] ); $i++ ) {
					$rows[] = $cells( $lines[ $i ] );
				}
				--$i;
				$html = '<figure class="wp-block-table"><table><thead><tr>';
				foreach ( $head as $c ) {
					$html .= '<th>' . self::inline( $c, $images ) . '</th>';
				}
				$html .= '</tr></thead><tbody>';
				foreach ( $rows as $r ) {
					$html .= '<tr>' . implode( '', array_map( function ( $c ) use ( $images ) { return '<td>' . self::inline( $c, $images ) . '</td>'; }, $r ) ) . '</tr>';
				}
				$out[] = $html . '</tbody></table></figure>';
				continue;
			}
			if ( preg_match( '/^(#{2,4})\s+(.*)$/u', $l, $m ) ) {
				$flush_para();
				$flush_list();
				$h     = strlen( $m[1] );
				$out[] = "<h$h>" . self::inline( $m[2], $images ) . "</h$h>";
				continue;
			}
			if ( preg_match( '/^\s*(-{3,}|\*{3,})\s*$/u', $l ) ) {
				$flush_para();
				$flush_list();
				$out[] = '<hr>';
				continue;
			}
			$ul = preg_match( '/^\s*[-*]\s+(.*)$/u', $l, $mu );
			$ol = ! $ul && preg_match( '/^\s*[\d۰-۹]+[.)]\s+(.*)$/u', $l, $mo );
			if ( $ul || $ol ) {
				$flush_para();
				$tag = $ul ? 'ul' : 'ol';
				if ( ! $list || $list['tag'] !== $tag ) {
					$flush_list();
					$list = array( 'tag' => $tag, 'items' => array() );
				}
				$list['items'][] = $ul ? $mu[1] : $mo[1];
				continue;
			}
			if ( '' === trim( $l ) ) {
				$flush_para();
				$flush_list();
				continue;
			}
			$flush_list();
			$para[] = $l;
		}
		$flush_para();
		$flush_list();
		return implode( "\n", $out );
	}

	private static function figure( $alt, $src, $images ) {
		if ( isset( $images[ $src ] ) ) {
			$img = wp_get_attachment_image( $images[ $src ], 'large', false, array( 'alt' => $alt, 'loading' => 'lazy', 'style' => 'max-width:100%;height:auto' ) );
			// The width/height attributes give the browser the shape; height:auto keeps it when the theme narrows the
			// picture (without it the picture keeps its 576px height in a 640px column and looks stretched).
			return '<figure class="wp-block-image aligncenter seoap-figure">' . $img . '</figure>';
		}
		if ( preg_match( '~^https?://~', $src ) ) {
			return '<figure class="wp-block-image aligncenter"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" style="max-width:100%;height:auto"></figure>';
		}
		return ''; // A placeholder (TODO) or a file the package doesn't carry.
	}

	private static function inline( $s, $images ) {
		$codes = array();
		$s     = preg_replace_callback(
			'/`([^`]+)`/u',
			function ( $m ) use ( &$codes ) {
				$codes[] = '<code>' . esc_html( $m[1] ) . '</code>';
				return "\x01" . ( count( $codes ) - 1 ) . "\x01";
			},
			$s
		);
		$s = esc_html( $s );
		$s = preg_replace_callback( '/!\[([^\]]*)\]\(([^)\s]+)\)/u', function ( $m ) use ( $images ) { return self::figure( html_entity_decode( $m[1] ), html_entity_decode( $m[2] ), $images ); }, $s );
		$s = preg_replace( '/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $s );
		$s = preg_replace_callback(
			'/\[([^\]]+)\]\(([^)\s]+)\)/u',
			function ( $m ) {
				$url = html_entity_decode( $m[2] );
				if ( preg_match( '/^blog:([\w-]+)$/', $url, $b ) ) {
					return '<span data-seoap-blog="' . esc_attr( sanitize_key( $b[1] ) ) . '">' . $m[1] . '</span>';
				}
				if ( ! preg_match( '~^(https?:|/)~', $url ) ) {
					return $m[1]; // TODO and other placeholders: keep the words, drop the link.
				}
				$home     = wp_parse_url( home_url(), PHP_URL_HOST );
				$external = preg_match( '~^https?://~', $url ) && wp_parse_url( $url, PHP_URL_HOST ) !== $home;
				return '<a href="' . esc_url( $url ) . '"' . ( $external ? ' target="_blank" rel="noopener"' : '' ) . '>' . $m[1] . '</a>';
			},
			$s
		);
		return preg_replace_callback( "/\x01(\d+)\x01/", function ( $m ) use ( $codes ) { return $codes[ (int) $m[1] ]; }, $s );
	}

	/* ---- links between articles ----------------------------------------- */

	/** Turns waiting links whose article is live into real links. Returns [html, still-waiting ids]. */
	public static function resolve( $html ) {
		$pending = array();
		$html    = preg_replace_callback(
			'~<span data-seoap-blog="([\w-]+)">(.*?)</span>~su',
			function ( $m ) use ( &$pending ) {
				$target = self::find( $m[1] );
				if ( $target && 'publish' === get_post_status( $target ) ) {
					return '<a href="' . esc_url( get_permalink( $target ) ) . '">' . $m[2] . '</a>';
				}
				$pending[] = $m[1];
				return $m[0];
			},
			$html
		);
		return array( $html, array_values( array_unique( $pending ) ) );
	}

	public static function relink_all() {
		global $wpdb;
		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => array( 'publish', 'future', 'draft', 'pending' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::PENDING_META, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			list( $html, $pending ) = self::resolve( $post->post_content );
			if ( $html !== $post->post_content ) {
				// Straight to the table: no revision, no kses (cron has no user), no modified date bump.
				$wpdb->update( $wpdb->posts, array( 'post_content' => $html ), array( 'ID' => $id ) );
				clean_post_cache( $id );
				SEOAP_DB::mark_dirty( 'post', $id );
			}
			$pending ? update_post_meta( $id, self::PENDING_META, $pending ) : delete_post_meta( $id, self::PENDING_META );
		}
	}

	private static function rmdir( $dir ) {
		$items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $items as $item ) {
			$item->isDir() ? @rmdir( $item->getPathname() ) : @unlink( $item->getPathname() ); // phpcs:ignore
		}
		@rmdir( $dir ); // phpcs:ignore
	}
}
