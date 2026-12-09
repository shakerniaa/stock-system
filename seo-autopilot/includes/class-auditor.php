<?php
/**
 * Runs the rules. A page is (re)checked when it changed, when the rule
 * book changed, or when its last check is older than the recheck window.
 * After every full round the site-wide pass compares pages with each other
 * (duplicate titles and descriptions, sitemap, same-name archives) and the
 * fixer runs; whatever it changes is checked again in the next round.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Auditor {

	/** Checks one page against every page-scope rule that applies to it. */
	public static function check_page( $page ) {
		list( $code, $html, $seconds, $extra ) = SEOAP_Parser::fetch( $page['url'] );

		$data            = SEOAP_Parser::parse( 200 === $code ? $html : '' );
		$data['seconds'] = $seconds;
		if ( 0 === $code ) {
			$data['fetch_error'] = $extra;
		} elseif ( $code >= 300 && $code < 400 ) {
			$data['location'] = $extra;
		}

		$page['status_code'] = $code;
		$indexable           = SEOAP_Rules::is_indexable( $page, $data );

		foreach ( SEOAP_Rules::all() as $rule ) {
			if ( 'page' !== $rule['scope'] || ! SEOAP_Rules::applies( $rule, $page['subtype'] ) ) {
				continue;
			}
			if ( ( $rule['indexable_only'] && ! $indexable ) || ( 200 !== $code && 'http_ok' !== $rule['id'] ) ) {
				SEOAP_DB::set_result( $page['id'], $rule['id'], 'na', '' );
				continue;
			}
			list( $status, $detail ) = SEOAP_Rules::check( $rule, $page, $data );
			self::record( $page['id'], $rule['id'], $status, $detail );
		}

		unset( $data['text_sample'] ); // Only needed for the check above; keeps the table small.

		SEOAP_DB::update_page(
			$page['id'],
			array(
				'status_code'   => $code,
				'indexable'     => $indexable ? 1 : 0,
				'dirty'         => 0,
				'rules_version' => SEOAP_Rules::version(),
				'last_checked'  => current_time( 'mysql', true ),
				'data'          => $data,
			)
		);
	}

	/** Stores a result, honouring an exemption the owner gave. */
	public static function record( $page_id, $rule_id, $status, $detail ) {
		if ( 'fail' === $status ) {
			$reason = SEOAP_DB::exemption( $page_id, $rule_id );
			if ( null !== $reason ) {
				$status = 'exempt';
				$detail = $reason;
			} else {
				$key    = 0 === strpos( $rule_id, 'title_' ) ? '_seoap_title' : ( 0 === strpos( $rule_id, 'desc_' ) ? '_seoap_desc' : '' );
				$change = $key ? SEOAP_DB::last_change( $page_id, $key ) : null;
				if ( $change && ! $change['reverted'] ) {
					$detail .= ' — مقدار خودکار نوشته شده، ولی هنوز این قاعده را پاس نمی‌کند.';
				} elseif ( $change ) {
					$detail .= ' — اصلاح خودکار را برگردانده‌اید؛ دوباره انجام نمی‌شود.';
				}
			}
		}
		SEOAP_DB::set_result( $page_id, $rule_id, $status, $detail );
	}

	/** Pages due for a check, most urgent first. */
	public static function stale_ids( $limit = 500 ) {
		global $wpdb;
		$table   = SEOAP_DB::table( 'pages' );
		$version = SEOAP_Rules::version();
		$cutoff  = gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS * (int) SEOAP_Settings::get( 'recheck_hours' ) );
		return array_map(
			'intval',
			(array) $wpdb->get_col(
				$wpdb->prepare(
					"SELECT id FROM $table WHERE obj_type <> 'site' AND ( dirty = 1 OR rules_version < %d OR last_checked IS NULL OR last_checked < %s ) ORDER BY dirty DESC, last_checked ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL
					$version,
					$cutoff,
					$limit
				)
			)
		);
	}

	/**
	 * One unit of background work, bounded by time. Returns a summary.
	 */
	public static function tick( $budget = null ) {
		$budget  = $budget ? $budget : (int) SEOAP_Settings::get( 'batch_seconds' );
		$start   = microtime( true );
		$checked = 0;

		if ( get_option( 'seoap_needs_sync', 1 ) || time() - (int) get_option( 'seoap_last_sync' ) > 6 * HOUR_IN_SECONDS ) {
			SEOAP_Inventory::sync();
		}
		if ( SEOAP_Google::due() ) {
			SEOAP_Google::sync(); // Once a day; marks the site pass as needed.
		}
		SEOAP_Report::baseline();
		if ( SEOAP_Report::due() ) {
			SEOAP_Report::send( true );
		}

		foreach ( self::stale_ids( 200 ) as $id ) {
			if ( microtime( true ) - $start > $budget ) {
				break;
			}
			$page = SEOAP_DB::page( $id );
			if ( $page ) {
				self::check_page( $page );
				++$checked;
			}
		}

		$remaining = count( self::stale_ids( 100000 ) );
		$site_due  = time() - (int) get_option( 'seoap_last_site_pass' ) > HOUR_IN_SECONDS * (int) SEOAP_Settings::get( 'recheck_hours' );
		$did_site  = false;

		if ( 0 === $remaining && ( $checked > 0 || $site_due || get_option( 'seoap_site_pass_needed' ) ) ) {
			self::site_pass();
			SEOAP_Fixer::run();
			$did_site  = true;
			$remaining = count( self::stale_ids( 100000 ) ); // Fixes mark pages for a re-check.
		}

		// Phase 2: once every page is checked, spend what's left of the turn
		// on writing. Each written page is re-checked on the next turn.
		$written = 0;
		if ( 0 === $remaining && ! $did_site && microtime( true ) - $start < $budget * 0.5 ) {
			$written = SEOAP_Writer::run( (int) ( $start + $budget ), 2 );
			if ( $written ) {
				$remaining = count( self::stale_ids( 100000 ) );
			}
		}

		update_option( 'seoap_last_tick', time(), false );

		return array( 'checked' => $checked, 'remaining' => $remaining, 'site_pass' => $did_site, 'written' => $written );
	}

	/* ---- site-wide pass -------------------------------------------------- */

	public static function url_key( $url ) {
		$p = wp_parse_url( (string) $url );
		return strtolower( $p['host'] ?? '' ) . untrailingslashit( strtolower( rawurldecode( $p['path'] ?? '/' ) ) );
	}

	public static function site_pass() {
		$pages = array_filter(
			SEOAP_DB::pages( "obj_type <> 'site'" ),
			function ( $p ) {
				return null !== $p['last_checked'];
			}
		);
		$site  = SEOAP_DB::page_by_object( 'site', 0 );

		$not_indexable = array( 'post' => array(), 'term' => array() );
		foreach ( $pages as $p ) {
			$code = (int) $p['status_code'];
			if ( isset( $not_indexable[ $p['obj_type'] ] ) && ( ( 200 === $code && ! $p['indexable'] ) || ( $code >= 300 && $code < 400 ) ) ) {
				$not_indexable[ $p['obj_type'] ][] = (int) $p['obj_id'];
			}
		}
		if ( get_option( 'seoap_not_indexable' ) !== $not_indexable ) {
			update_option( 'seoap_not_indexable', $not_indexable, false );
			SEOAP_Fixer::clear_sitemap_cache();
		}

		self::duplicates( $pages, 'title', 'title_unique' );
		self::duplicates( $pages, 'desc', 'desc_unique' );
		self::name_cannibals( $pages );
		$sitemap = self::sitemap_urls();
		self::sitemap_consistency( $pages, $sitemap, $site );
		$inlinks = self::inlinks( $pages );
		self::in_google( $pages, $inlinks );
		if ( $site ) {
			self::robots_txt( $site );
			self::template_images( $pages, $site );
			SEOAP_DB::update_page( $site['id'], array( 'status_code' => 200, 'dirty' => 0, 'rules_version' => SEOAP_Rules::version(), 'last_checked' => current_time( 'mysql', true ) ) );
		}

		update_option( 'seoap_last_site_pass', time(), false );
		update_option( 'seoap_site_pass_needed', 0, false );
	}

	private static function duplicates( $pages, $field, $rule_id ) {
		$groups = array();
		foreach ( $pages as $p ) {
			if ( $p['indexable'] && '' !== (string) ( $p['data'][ $field ] ?? '' ) ) {
				$groups[ SEOAP_Parser::normalize( $p['data'][ $field ] ) ][] = $p;
			}
		}
		foreach ( $pages as $p ) {
			if ( ! $p['indexable'] || 200 !== (int) $p['status_code'] ) {
				SEOAP_DB::set_result( $p['id'], $rule_id, 'na', '' );
				continue;
			}
			$value = (string) ( $p['data'][ $field ] ?? '' );
			if ( '' === $value ) {
				SEOAP_DB::set_result( $p['id'], $rule_id, 'na', '' );
				continue;
			}
			$group = $groups[ SEOAP_Parser::normalize( $value ) ];
			if ( count( $group ) < 2 ) {
				self::record( $p['id'], $rule_id, 'pass', '' );
				continue;
			}
			$others = array();
			foreach ( $group as $other ) {
				if ( $other['id'] !== $p['id'] ) {
					$others[] = rawurldecode( wp_parse_url( $other['url'], PHP_URL_PATH ) );
				}
			}
			self::record( $p['id'], $rule_id, 'fail', sprintf( 'مشترک با %d صفحهٔ دیگر (%s): %s', count( $others ), implode( '، ', array_slice( $others, 0, 3 ) ), $value ) );
		}
	}

	/** Which taxonomy keeps a contested name: categories, then brands, then tags. */
	public static function taxonomy_rank( $taxonomy ) {
		if ( in_array( $taxonomy, array( 'product_cat', 'category' ), true ) ) {
			return 0;
		}
		if ( false !== strpos( $taxonomy, 'brand' ) ) {
			return 1;
		}
		if ( in_array( $taxonomy, array( 'product_tag', 'post_tag' ), true ) ) {
			return 3;
		}
		return 2;
	}

	private static function name_cannibals( $pages ) {
		$groups = array();
		foreach ( $pages as $p ) {
			if ( 'term' !== $p['obj_type'] ) {
				continue;
			}
			$term = get_term( (int) $p['obj_id'] );
			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}
			$p['taxonomy'] = $term->taxonomy;
			$p['name']     = $term->name;
			if ( $p['indexable'] ) {
				$groups[ SEOAP_Parser::normalize( $term->name ) ][] = $p;
			} else {
				SEOAP_DB::set_result( $p['id'], 'name_cannibal', 'na', '' );
			}
		}
		foreach ( $groups as $group ) {
			usort(
				$group,
				function ( $a, $b ) {
					return self::taxonomy_rank( $a['taxonomy'] ) <=> self::taxonomy_rank( $b['taxonomy'] ) ?: ( $a['obj_id'] <=> $b['obj_id'] );
				}
			);
			$keeper = array_shift( $group );
			self::record( $keeper['id'], 'name_cannibal', 'pass', '' );
			foreach ( $group as $p ) {
				$tax = get_taxonomy( $keeper['taxonomy'] );
				self::record( $p['id'], 'name_cannibal', 'fail', sprintf( 'هم‌نام با %s «%s» (%s)', $tax ? $tax->labels->singular_name : $keeper['taxonomy'], $keeper['name'], rawurldecode( wp_parse_url( $keeper['url'], PHP_URL_PATH ) ) ) );
			}
		}
	}

	/** Every URL the XML sitemap lists, as url_key => url. Empty array when unreachable. */
	public static function sitemap_urls() {
		$queue = array( SEOAP_SEO_Plugin::sitemap_url() );
		$seen  = array();
		$urls  = array();
		$ok    = false;
		while ( $queue && count( $seen ) < 200 ) {
			$map = array_shift( $queue );
			if ( isset( $seen[ $map ] ) ) {
				continue;
			}
			$seen[ $map ]  = true;
			list( $code, $xml ) = SEOAP_Parser::fetch( $map );
			if ( 200 !== $code ) {
				continue;
			}
			$ok = true;
			preg_match_all( '#<loc>\s*(.*?)\s*</loc>#s', $xml, $m );
			$is_index = false !== strpos( $xml, '<sitemapindex' );
			foreach ( $m[1] as $loc ) {
				$loc = html_entity_decode( $loc );
				if ( $is_index ) {
					$queue[] = $loc;
				} elseif ( ! preg_match( '/\.(jpe?g|png|gif|webp|avif|svg)$/i', $loc ) ) {
					$urls[ self::url_key( $loc ) ] = $loc;
				}
			}
		}
		update_option( 'seoap_sitemap_ok', $ok ? 1 : 0, false );
		return $urls;
	}

	private static function sitemap_consistency( $pages, $sitemap, $site ) {
		$ok    = (bool) get_option( 'seoap_sitemap_ok' );
		$known = array();
		foreach ( $pages as $p ) {
			$key           = self::url_key( $p['url'] );
			$known[ $key ] = true;
			if ( ! $ok ) {
				SEOAP_DB::set_result( $p['id'], 'sitemap_listed', 'na', '' );
				continue;
			}
			$listed = isset( $sitemap[ $key ] );
			if ( $p['indexable'] && ! $listed ) {
				self::record( $p['id'], 'sitemap_listed', 'fail', 'قابل ایندکس است ولی در نقشهٔ سایت نیست' );
			} elseif ( ! $p['indexable'] && $listed ) {
				self::record( $p['id'], 'sitemap_listed', 'fail', 200 === (int) $p['status_code'] ? 'noindex است ولی در نقشهٔ سایت آمده' : 'کد ' . $p['status_code'] . ' ولی در نقشهٔ سایت آمده' );
			} else {
				self::record( $p['id'], 'sitemap_listed', 'pass', '' );
			}
		}

		if ( ! $site ) {
			return;
		}

		self::record( $site['id'], 'site_sitemap', $ok && $sitemap ? 'pass' : 'fail', $ok ? ( $sitemap ? count( $sitemap ) . ' آدرس' : 'نقشهٔ سایت خالی است' ) : 'باز نشد: ' . SEOAP_SEO_Plugin::sitemap_url() );

		// URLs the sitemap lists that are not pages we know: check they work.
		$broken = array();
		foreach ( array_slice( array_diff_key( $sitemap, $known ), 0, 30, true ) as $url ) {
			if ( self::url_key( $url ) === self::url_key( home_url( '/' ) ) ) {
				continue;
			}
			list( $code ) = SEOAP_Parser::fetch( $url );
			if ( 200 !== $code ) {
				$broken[] = rawurldecode( wp_parse_url( $url, PHP_URL_PATH ) ) . ' (' . $code . ')';
			}
		}
		if ( $ok ) {
			self::record( $site['id'], 'site_sitemap_broken', $broken ? 'fail' : 'pass', implode( '، ', $broken ) );
		}
	}

	/**
	 * Who links to whom, from each page's main content (menus, header,
	 * footer and sidebars don't count). Returns url_key => number of other
	 * pages linking to it, or null while some page was checked before the
	 * parser collected links (the count would be short).
	 */
	private static function inlinks( $pages ) {
		foreach ( $pages as $p ) {
			if ( 200 === (int) $p['status_code'] && ! isset( $p['data']['links'] ) ) {
				foreach ( $pages as $q ) {
					SEOAP_DB::set_result( $q['id'], 'inlinks', 'na', '' );
				}
				return null;
			}
		}
		$count = array();
		foreach ( $pages as $p ) {
			$self = self::url_key( $p['url'] );
			foreach ( (array) ( $p['data']['links'] ?? array() ) as $key ) {
				if ( $key !== $self ) {
					$count[ $key ] = ( $count[ $key ] ?? 0 ) + 1;
				}
			}
		}
		foreach ( $pages as $p ) {
			if ( ! $p['indexable'] || 200 !== (int) $p['status_code'] || ! SEOAP_Rules::applies( SEOAP_Rules::get( 'inlinks' ), $p['subtype'] ) ) {
				SEOAP_DB::set_result( $p['id'], 'inlinks', 'na', '' );
				continue;
			}
			$n = $count[ self::url_key( $p['url'] ) ] ?? 0;
			if ( $n ) {
				self::record( $p['id'], 'inlinks', 'pass', sprintf( '%s صفحه لینک می‌دهند', number_format_i18n( $n ) ) );
			} else {
				self::record( $p['id'], 'inlinks', 'fail', 'هیچ صفحه‌ای از متن خود به این صفحه لینک نمی‌دهد (فقط منو، فوتر یا نقشهٔ سایت)' );
			}
		}
		return $count;
	}

	/** Seen in Google's results in the last 90 days (Search Console through Site Kit). */
	private static function in_google( $pages, $inlinks ) {
		$gsc = SEOAP_Google::data();
		$ok  = SEOAP_Google::available() && $gsc['at'] && ! empty( $gsc['from'] );
		foreach ( $pages as $p ) {
			if ( ! $ok || ! $p['indexable'] || 200 !== (int) $p['status_code'] ) {
				SEOAP_DB::set_result( $p['id'], 'in_google', 'na', '' );
				continue;
			}
			$stats = $gsc['rows'][ self::url_key( $p['url'] ) ] ?? null;
			if ( $stats && $stats[0] > 0 ) {
				self::record( $p['id'], 'in_google', 'pass', sprintf( '%s نمایش، %s کلیک، جایگاه میانگین %s', number_format_i18n( $stats[0] ), number_format_i18n( $stats[1] ), number_format_i18n( $stats[2], 1 ) ) );
				continue;
			}
			$age = SEOAP_Google::age_days( $p );
			if ( $age < 21 ) {
				SEOAP_DB::set_result( $p['id'], 'in_google', 'na', sprintf( 'تازه است (%s روز)', number_format_i18n( $age ) ) );
				continue;
			}
			$why = array();
			if ( is_array( $inlinks ) && SEOAP_Rules::applies( SEOAP_Rules::get( 'inlinks' ), $p['subtype'] ) && empty( $inlinks[ self::url_key( $p['url'] ) ] ) ) {
				$why[] = 'هیچ صفحه‌ای به آن لینک نمی‌دهد';
			}
			$sm = SEOAP_DB::result( $p['id'], 'sitemap_listed' );
			if ( $sm && 'fail' === $sm['status'] ) {
				$why[] = 'در نقشهٔ سایت نیست';
			}
			$thin = SEOAP_DB::result( $p['id'], 'thin_content' );
			if ( $thin && 'fail' === $thin['status'] ) {
				$why[] = 'متنش کم است';
			}
			self::record( $p['id'], 'in_google', 'fail', sprintf( 'در %s روز گذشته هیچ نمایشی در گوگل نداشته', number_format_i18n( SEOAP_Google::DAYS ) ) . ( $why ? ' — ' . implode( '، ', $why ) : '' ) );
		}
	}

	private static function robots_txt( $site ) {
		list( $code, $body ) = SEOAP_Parser::fetch( home_url( '/robots.txt' ) );
		if ( 200 !== $code ) {
			self::record( $site['id'], 'site_robots_txt', 'fail', 'robots.txt باز نشد (کد ' . $code . ')' );
			return;
		}
		// "Disallow: /" under "User-agent: *" or Googlebot blocks everything.
		$blocked = false;
		$agent   = '';
		foreach ( preg_split( '/\r?\n/', $body ) as $line ) {
			$line = trim( preg_replace( '/#.*/', '', $line ) );
			if ( preg_match( '/^user-agent:\s*(.+)$/i', $line, $m ) ) {
				$agent = strtolower( trim( $m[1] ) );
			} elseif ( preg_match( '/^disallow:\s*\/\s*$/i', $line ) && in_array( $agent, array( '*', 'googlebot' ), true ) ) {
				$blocked = true;
			}
		}
		if ( $blocked ) {
			self::record( $site['id'], 'site_robots_txt', 'fail', 'کل سایت برای گوگل بسته شده (Disallow: /)' );
		} else {
			SEOAP_DB::set_result( $site['id'], 'site_robots_txt', 'pass', false === stripos( $body, 'sitemap:' ) ? 'آدرس نقشهٔ سایت در robots.txt نیامده' : '' );
		}
	}

	private static function template_images( $pages, $site ) {
		$seen  = array();
		$total = 0;
		foreach ( $pages as $p ) {
			if ( 200 !== (int) $p['status_code'] ) {
				continue;
			}
			++$total;
			$on_page = array();
			foreach ( (array) ( $p['data']['images'] ?? array() ) as $img ) {
				if ( ! $img['main'] && ( null === $img['alt'] || '' === $img['alt'] ) && 'presentation' !== $img['role'] ) {
					$on_page[ $img['src'] ] = true;
				}
			}
			foreach ( array_keys( $on_page ) as $src ) {
				$seen[ $src ] = ( $seen[ $src ] ?? 0 ) + 1;
			}
		}
		$common = array();
		foreach ( $seen as $src => $n ) {
			if ( $n >= max( 3, 0.3 * $total ) ) {
				$common[] = ( wp_basename( $src ) ?: $src ) . ' (' . $n . ' صفحه)';
			}
		}
		self::record( $site['id'], 'site_template_img_alt', $common ? 'fail' : 'pass', implode( '، ', $common ) );
	}
}
