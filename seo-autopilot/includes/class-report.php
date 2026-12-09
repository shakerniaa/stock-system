<?php
/**
 * The weekly report: what the plugin did, what changed in Google, what
 * waits for the owner. Sent once a week (day and hour in settings) by
 * email, and as a short SMS when a Melipayamak pattern code is set.
 *
 * SMS goes through the filter seoap_sms_send( null, $phones, $args, $body_id ):
 * the site's theme or SMS plugin does the sending and returns true or a
 * WP_Error. seoap_sms_phones gives the default numbers.
 *
 * "New" and "fixed" issues compare against the snapshot the last scheduled
 * report kept; a test send doesn't move it.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Report {

	const SNAPSHOT = 'seoap_report_snapshot';
	const SENT     = 'seoap_report_sent';

	/** The SMS pattern to create in the Melipayamak panel: every variable labelled, no link. */
	const SMS_PATTERN = "{site} - گزارش هفتگی سئو\nایراد باز: {0}\nاصلاح خودکار این هفته: {1}\nمنتظر تأیید شما: {2}\nنمایش در گوگل این هفته: {3}\nکلیک از گوگل این هفته: {4}\nهزینه هوش مصنوعی این ماه به دلار: {5}";

	public static function due() {
		if ( ! SEOAP_Settings::get( 'report_enabled' ) ) {
			return false;
		}
		$now  = new DateTime( 'now', wp_timezone() );
		$sent = get_option( self::SENT );
		$last = is_array( $sent ) ? (string) ( $sent['scheduled_day'] ?? '' ) : '';
		return (int) $now->format( 'w' ) === (int) SEOAP_Settings::get( 'report_day' )
			&& (int) $now->format( 'G' ) >= (int) SEOAP_Settings::get( 'report_hour' )
			&& $last !== $now->format( 'Y-m-d' );
	}

	/** Takes the first snapshot (silently), so the first weekly report can already say what's new. */
	public static function baseline() {
		if ( false !== get_option( self::SNAPSHOT ) || ! get_option( 'seoap_last_site_pass' ) ) {
			return;
		}
		$d = self::collect();
		update_option( self::SNAPSHOT, array( 'at' => time(), 'fails' => $d['fail_keys'], 'seen' => $d['seen'] ), false );
	}

	/** Everything the report says, as plain values. */
	public static function collect() {
		global $wpdb;
		$week_ago = time() - WEEK_IN_SECONDS;
		$since    = gmdate( 'Y-m-d H:i:s', $week_ago );
		$snap     = get_option( self::SNAPSHOT );
		$snap     = is_array( $snap ) ? $snap : array();
		$cov      = SEOAP_Admin::coverage();

		$fails = array();
		$sql   = 'SELECT r.page_id, r.rule_id, r.detail FROM ' . SEOAP_DB::table( 'results' ) . " r WHERE r.status = 'fail'";
		foreach ( $wpdb->get_results( $sql, ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$fails[ $r['page_id'] . '|' . $r['rule_id'] ] = $r;
		}
		$new_fails = isset( $snap['fails'] ) ? array_diff_key( $fails, array_flip( $snap['fails'] ) ) : array();
		$fixed     = isset( $snap['fails'] ) ? count( array_diff( $snap['fails'], array_keys( $fails ) ) ) : null;

		$changes = array();
		foreach ( SEOAP_DB::log_entries( 2000 ) as $e ) {
			if ( $e['created'] >= $since && ! $e['reverted'] ) {
				$changes[] = $e;
			}
		}

		$seen = array();
		foreach ( $wpdb->get_results( 'SELECT p.url FROM ' . SEOAP_DB::table( 'results' ) . ' r JOIN ' . SEOAP_DB::table( 'pages' ) . " p ON p.id = r.page_id WHERE r.rule_id = 'in_google' AND r.status = 'pass'", ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL
			$seen[] = SEOAP_Auditor::url_key( $r['url'] );
		}
		$newly_seen = isset( $snap['seen'] ) ? array_values( array_diff( $seen, $snap['seen'] ) ) : array();

		$count = function ( $rule, $status ) use ( $wpdb ) {
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . SEOAP_DB::table( 'results' ) . ' WHERE rule_id = %s AND status = %s', $rule, $status ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		};

		$published = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'date_query' => array( array( 'after' => gmdate( 'Y-m-d H:i:s', $week_ago ), 'column' => 'post_date_gmt' ) ), 'numberposts' => 20 ) );
		$next      = get_posts( array( 'post_type' => 'post', 'post_status' => 'future', 'orderby' => 'date', 'order' => 'ASC', 'numberposts' => 3 ) );

		return array(
			'site'       => get_bloginfo( 'name' ),
			'pages'      => $cov['pages'],
			'fails'      => $cov['fails'],
			'open'       => array_sum( $cov['fails'] ),
			'review'     => $cov['review'],
			'new_fails'  => $new_fails,
			'fixed'      => $fixed,
			'changes'    => $changes,
			'ai_week'    => SEOAP_DB::ai_totals( $since ),
			'ai_month'   => SEOAP_AI::month_spend(),
			'ai_budget'  => (float) SEOAP_Settings::get( 'ai_budget' ),
			'google'     => SEOAP_Google::available() ? SEOAP_Google::weeks() : null,
			'seen'       => $seen,
			'newly_seen' => $newly_seen,
			'unseen'     => $count( 'in_google', 'fail' ),
			'orphans'    => $count( 'inlinks', 'fail' ),
			'published'  => $published,
			'next'       => $next,
			'fail_keys'  => array_keys( $fails ),
			'first'      => ! isset( $snap['fails'] ),
		);
	}

	/** Persian digits, ASCII thousands comma (۱,۲۳۴) — the site's convention. */
	public static function n( $v, $dec = 0 ) {
		return strtr( number_format( (float) $v, $dec, '.', ',' ), array( '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹', '.' => '٫' ) );
	}

	private static function page_link_by_id( $page_id ) {
		$page = SEOAP_DB::page( (int) $page_id );
		return $page ? '<a href="' . esc_url( $page['url'] ) . '">' . esc_html( SEOAP_Inventory::label( $page ) ) . '</a>' : '#' . (int) $page_id;
	}

	private static function trend( $now, $before ) {
		if ( ! $before ) {
			return $now ? ' (هفتهٔ قبل: ۰)' : '';
		}
		$pct = round( 100 * ( $now - $before ) / $before );
		return sprintf( ' (هفتهٔ قبل: %s، %s%s٪)', self::n( $before ), $pct >= 0 ? '+' : '−', self::n( abs( $pct ) ) );
	}

	/** The email body (also the preview in the admin). */
	public static function html( $d ) {
		$h   = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;font-size:14px;line-height:1.9;color:#1d2327;max-width:640px">';
		$h  .= '<h2 style="margin:0 0 4px">گزارش هفتگی سئو — ' . esc_html( $d['site'] ) . '</h2>';
		$h  .= '<p style="margin:0 0 16px;color:#646970">' . esc_html( SEOAP_Admin::jdate( time() - WEEK_IN_SECONDS ) . ' تا ' . SEOAP_Admin::jdate( time() ) ) . '</p>';
		$sec = function ( $title ) {
			return '<h3 style="margin:20px 0 6px;border-bottom:1px solid #dcdcde;padding-bottom:4px">' . esc_html( $title ) . '</h3>';
		};

		// Google.
		$h .= $sec( 'گوگل' );
		$g  = $d['google'];
		if ( is_array( $g ) ) {
			$h .= '<p>نمایش در نتایج گوگل در ۷ روز منتهی به ' . esc_html( SEOAP_Admin::jdate( strtotime( $g['to'] . ' 12:00 UTC' ) ) ) . ': <b>' . self::n( $g['this'][0] ) . '</b>' . esc_html( self::trend( $g['this'][0], $g['prev'][0] ) ) . '<br>';
			$h .= 'کلیک: <b>' . self::n( $g['this'][1] ) . '</b>' . esc_html( self::trend( $g['this'][1], $g['prev'][1] ) ) . '</p>';
		} elseif ( is_wp_error( $g ) ) {
			$h .= '<p>دادهٔ گوگل خوانده نشد: ' . esc_html( $g->get_error_message() ) . '</p>';
		} else {
			$h .= '<p>Site Kit وصل نیست؛ دادهٔ گوگل ندارد.</p>';
		}
		$h .= '<p>صفحه‌های دیده‌شده در گوگل (۹۰ روز): <b>' . self::n( count( $d['seen'] ) ) . '</b> · دیده‌نشده: <b>' . self::n( $d['unseen'] ) . '</b> · صفحهٔ یتیم: <b>' . self::n( $d['orphans'] ) . '</b></p>';
		if ( $d['newly_seen'] ) {
			$h .= '<p>تازه در گوگل دیده شدند:</p><ul>';
			foreach ( array_slice( $d['newly_seen'], 0, 10 ) as $key ) {
				$path = substr( $key, strpos( $key, '/' ) !== false ? strpos( $key, '/' ) : strlen( $key ) );
				$h   .= '<li dir="ltr" style="text-align:right">' . esc_html( '' !== $path ? $path : '/' ) . '</li>';
			}
			$h .= '</ul>';
		}

		// Site health.
		$h .= $sec( 'سلامت سئوی سایت' );
		$h .= '<p>' . self::n( $d['pages'] ) . ' صفحه زیر نظر است. ایراد باز: <b>' . self::n( $d['open'] ) . '</b> (خطا ' . self::n( $d['fails']['error'] ) . '، هشدار ' . self::n( $d['fails']['warning'] ) . '، پیشنهاد ' . self::n( $d['fails']['notice'] ) . ').';
		if ( ! $d['first'] ) {
			$h .= ' این هفته <b>' . self::n( count( $d['new_fails'] ) ) . '</b> ایراد تازه پیدا شد و <b>' . self::n( (int) $d['fixed'] ) . '</b> ایراد رفع شد.';
		}
		$h .= '</p>';
		if ( $d['new_fails'] ) {
			$h .= '<ul>';
			foreach ( array_slice( $d['new_fails'], 0, 10 ) as $f ) {
				$rule = SEOAP_Rules::get( $f['rule_id'] );
				$h   .= '<li>' . self::page_link_by_id( $f['page_id'] ) . ': ' . esc_html( $rule ? $rule['title'] : $f['rule_id'] ) . '</li>';
			}
			$h .= '</ul>';
		}

		// What the plugin did.
		$h .= $sec( 'کارهای خودکار این هفته' );
		$h .= '<p>اصلاح خودکار: <b>' . self::n( count( $d['changes'] ) ) . '</b> (همه از تب «تغییرات خودکار» برگرداندنی‌اند).<br>';
		$h .= 'هوش مصنوعی: ' . self::n( (int) $d['ai_week']['calls'] ) . ' درخواست، ' . esc_html( self::n( (float) $d['ai_week']['cost'], 3 ) ) . ' دلار این هفته؛ این ماه ' . esc_html( self::n( $d['ai_month'], 2 ) ) . ' از بودجهٔ ' . esc_html( self::n( $d['ai_budget'], 2 ) ) . ' دلار.</p>';

		// Blog.
		$h .= $sec( 'بلاگ' );
		if ( $d['published'] ) {
			$h .= '<p>منتشرشده این هفته:</p><ul>';
			foreach ( $d['published'] as $p ) {
				$h .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>';
			}
			$h .= '</ul>';
		} else {
			$h .= '<p>این هفته مقاله‌ای منتشر نشد.</p>';
		}
		if ( $d['next'] ) {
			$h .= '<p>نوبت بعد: ';
			$h .= implode( '، ', array_map( function ( $p ) { return esc_html( get_the_title( $p ) . ' (' . SEOAP_Admin::jdate( get_post_timestamp( $p ) ) . ')' ); }, $d['next'] ) );
			$h .= '</p>';
		} else {
			$h .= '<p><b>هیچ مقاله‌ای زمان‌بندی نشده.</b> برای نظم انتشار، بستهٔ مقالهٔ بعدی را وارد کنید.</p>';
		}

		// Waiting for the owner.
		$h .= $sec( 'منتظر شما' );
		$h .= '<p>' . ( $d['review'] ? '<b>' . self::n( $d['review'] ) . '</b> مورد در «منتظر تأیید»' : 'چیزی منتظر تأیید نیست' ) . '. ';
		$h .= '<a href="' . esc_url( admin_url( 'admin.php?page=seo-autopilot' ) ) . '">باز کردن سئوی خودکار</a></p>';
		$h .= '</div>';
		return $h;
	}

	/** The SMS pattern's values, in the order of {0}…{5}. */
	public static function sms_args( $d ) {
		$g = is_array( $d['google'] ) ? $d['google']['this'] : array( 0, 0 );
		return array( $d['open'], count( $d['changes'] ), $d['review'], $g[0], $g[1], number_format( $d['ai_month'], 2 ) );
	}

	public static function sms_phones() {
		$own = trim( (string) SEOAP_Settings::get( 'report_sms_phones' ) );
		if ( '' !== $own ) {
			return array_values( array_filter( array_map( 'trim', preg_split( '/[\s,،؛;]+/u', $own ) ) ) );
		}
		return (array) apply_filters( 'seoap_sms_phones', array() );
	}

	public static function email_to() {
		$to = trim( (string) SEOAP_Settings::get( 'report_email' ) );
		return '' !== $to ? $to : get_option( 'admin_email' );
	}

	/**
	 * Builds and sends. $scheduled: the weekly run (moves the snapshot).
	 * Returns array( 'email' => true|string, 'sms' => true|string|null ).
	 */
	public static function send( $scheduled = false ) {
		$d   = self::collect();
		$out = array( 'email' => null, 'sms' => null );

		$to = self::email_to();
		if ( $to ) {
			$subject = sprintf( 'گزارش هفتگی سئو — %s: %s ایراد باز، %s منتظر تأیید', $d['site'], self::n( $d['open'] ), self::n( $d['review'] ) );
			$ok      = wp_mail( $to, $subject, self::html( $d ), array( 'Content-Type: text/html; charset=UTF-8' ) );
			$out['email'] = $ok ? true : 'wp_mail ناموفق بود (تنظیم ایمیل هاست را بررسی کنید).';
		}

		$body = (int) SEOAP_Settings::get( 'report_sms_body' );
		if ( SEOAP_Settings::get( 'report_sms' ) && $body ) {
			$phones = self::sms_phones();
			if ( ! $phones ) {
				$out['sms'] = 'شماره‌ای برای پیامک نیست.';
			} else {
				$r          = apply_filters( 'seoap_sms_send', null, $phones, self::sms_args( $d ), $body );
				$out['sms'] = true === $r ? true : ( is_wp_error( $r ) ? $r->get_error_message() : 'سرویس پیامکی پیدا نشد (قالب یا افزونهٔ پیامک باید فیلتر seoap_sms_send را پاسخ دهد).' );
			}
		}

		$sent = get_option( self::SENT );
		$sent = is_array( $sent ) ? $sent : array();
		$sent = array_merge( $sent, array( 'at' => time(), 'result' => $out, 'kind' => $scheduled ? 'weekly' : 'test' ) );
		if ( $scheduled ) {
			$sent['scheduled_day'] = ( new DateTime( 'now', wp_timezone() ) )->format( 'Y-m-d' );
			update_option( self::SNAPSHOT, array( 'at' => time(), 'fails' => $d['fail_keys'], 'seen' => $d['seen'] ), false );
		}
		update_option( self::SENT, $sent, false );
		return $out;
	}
}
