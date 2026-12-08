<?php
/**
 * Background work: a small, time-boxed batch every five minutes, so even
 * a big catalogue is covered every day without slowing the site.
 *
 * WP-Cron only runs when someone visits. On a quiet site add a real cron
 * job on the host: wget -q -O - https://example.com/wp-cron.php?doing_wp_cron
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Scheduler {

	const HOOK = 'seoap_tick';

	public static function hooks() {
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) );
		add_action( self::HOOK, array( __CLASS__, 'run' ) );
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + 60, 'seoap_5min', self::HOOK );
		}
	}

	public static function schedules( $schedules ) {
		$schedules['seoap_5min'] = array( 'interval' => 300, 'display' => 'هر ۵ دقیقه (سئوی خودکار)' );
		return $schedules;
	}

	public static function activate() {
		SEOAP_DB::install();
		update_option( 'seoap_needs_sync', 1, false );
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/** One batch, never two at once. */
	public static function run( $budget = null ) {
		if ( get_transient( 'seoap_lock' ) ) {
			return array( 'locked' => true );
		}
		set_transient( 'seoap_lock', 1, 4 * MINUTE_IN_SECONDS );
		try {
			if ( function_exists( 'set_time_limit' ) ) {
				@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			}
			$result = SEOAP_Auditor::tick( $budget );
		} finally {
			delete_transient( 'seoap_lock' );
		}
		return $result;
	}
}
