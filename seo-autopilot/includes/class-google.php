<?php
/**
 * Search Console data, read through Site Kit (the site's own Google
 * connection): impressions, clicks and average position per page for the
 * last 90 days. A page with impressions is in Google's index; an indexable
 * page that has none after its first three weeks is reported (rule
 * in_google) with what usually keeps a page out: no links to it, not in the
 * sitemap, little text.
 *
 * Site Kit has no URL-inspection datapoint, so "seen in results" is the
 * signal. Search Console data lags two to three days.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Google {

	const OPTION = 'seoap_gsc';
	const DAYS   = 90;
	const ROUTE  = '/google-site-kit/v1/modules/search-console/data/searchanalytics';

	/** Site Kit is active and its Search Console module is set up. */
	public static function available() {
		return defined( 'GOOGLESITEKIT_VERSION' ) && is_array( get_option( 'googlesitekit_search-console_settings' ) );
	}

	public static function data() {
		$d = get_option( self::OPTION );
		return is_array( $d ) ? $d + array( 'rows' => array(), 'at' => 0, 'error' => '' ) : array( 'rows' => array(), 'at' => 0, 'error' => '' );
	}

	/** Due once a day. */
	public static function due() {
		$d = self::data();
		return self::available() && time() - (int) $d['at'] > DAY_IN_SECONDS;
	}

	/**
	 * Reads the per-page report. Site Kit answers only a user who connected
	 * it (or may see its data), so in cron the request runs as the module's
	 * owner. Returns [ok, message].
	 */
	public static function sync() {
		if ( ! self::available() ) {
			return array( false, 'Site Kit یا ماژول Search Console آن فعال نیست.' );
		}
		$settings = get_option( 'googlesitekit_search-console_settings' );
		$owner    = (int) ( $settings['ownerID'] ?? 0 );
		$before   = get_current_user_id();
		$as       = $before && current_user_can( 'manage_options' ) ? $before : $owner;
		if ( ! $as ) {
			return self::fail( 'مالک اتصال Site Kit پیدا نشد.' );
		}

		$end   = gmdate( 'Y-m-d', time() - 2 * DAY_IN_SECONDS ); // Search Console lags.
		$start = gmdate( 'Y-m-d', strtotime( $end . ' UTC' ) - ( self::DAYS - 1 ) * DAY_IN_SECONDS );

		wp_set_current_user( $as );
		$request = new WP_REST_Request( 'GET', self::ROUTE );
		$request->set_query_params( array( 'startDate' => $start, 'endDate' => $end, 'dimensions' => 'page', 'limit' => 5000 ) );
		$response = rest_do_request( $request );
		wp_set_current_user( $before );

		if ( $response->is_error() ) {
			$err = $response->as_error();
			return self::fail( 'Site Kit: ' . $err->get_error_message() );
		}
		$rows = $response->get_data();
		if ( ! is_array( $rows ) ) {
			return self::fail( 'پاسخ Site Kit قابل خواندن نبود.' );
		}

		$out = array();
		foreach ( $rows as $row ) {
			$url = $row['keys'][0] ?? '';
			if ( '' === $url ) {
				continue;
			}
			$key = SEOAP_Auditor::url_key( $url );
			// Several URLs (with ?query, #fragment) can fold into one page.
			$prev        = $out[ $key ] ?? array( 0, 0, 0 );
			$impr        = (int) ( $row['impressions'] ?? 0 );
			$pos         = $prev[0] + $impr ? ( $prev[2] * $prev[0] + (float) ( $row['position'] ?? 0 ) * $impr ) / ( $prev[0] + $impr ) : 0;
			$out[ $key ] = array( $prev[0] + $impr, $prev[1] + (int) ( $row['clicks'] ?? 0 ), round( $pos, 1 ) );
		}

		update_option( self::OPTION, array( 'at' => time(), 'from' => $start, 'to' => $end, 'rows' => $out, 'error' => '' ), false );
		update_option( 'seoap_site_pass_needed', 1, false );
		return array( true, sprintf( '%s صفحه در %s روز گذشته در نتایج گوگل دیده شده‌اند.', number_format_i18n( count( $out ) ), number_format_i18n( self::DAYS ) ) );
	}

	private static function fail( $message ) {
		$d          = self::data();
		$d['error'] = $message;
		$d['tried'] = time();
		// Keep the last good rows; try again in a few hours, not every tick.
		$d['at'] = max( (int) $d['at'], time() - DAY_IN_SECONDS + 6 * HOUR_IN_SECONDS );
		update_option( self::OPTION, $d, false );
		return array( false, $message );
	}

	/** [impressions, clicks, position] for a page URL, or null when unseen. */
	public static function stats( $url ) {
		$d = self::data();
		return $d['rows'][ SEOAP_Auditor::url_key( $url ) ] ?? null;
	}

	/** Days since the page went live: a post's date; a term's oldest published item. */
	public static function age_days( $page ) {
		global $wpdb;
		$ts = 0;
		if ( 'post' === $page['obj_type'] ) {
			$ts = (int) get_post_timestamp( (int) $page['obj_id'] );
		} elseif ( 'term' === $page['obj_type'] ) {
			$gmt = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT MIN(p.post_date_gmt) FROM {$wpdb->term_relationships} tr
					JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
					JOIN {$wpdb->posts} p ON p.ID = tr.object_id
					WHERE tt.term_id = %d AND p.post_status = 'publish'",
					(int) $page['obj_id']
				)
			);
			$ts  = $gmt ? strtotime( $gmt . ' UTC' ) : 0;
		}
		return $ts ? (int) floor( ( time() - $ts ) / DAY_IN_SECONDS ) : 9999;
	}
}
