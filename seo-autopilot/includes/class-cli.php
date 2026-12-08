<?php
/**
 * wp seo-autopilot run|status|fix|sync
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_CLI {

	/**
	 * Checks pages until everything is up to date (or --seconds runs out).
	 *
	 * [--seconds=<n>]
	 * : Stop after this many seconds. Default: until done.
	 *
	 * [--all]
	 * : Re-check every page, not only the ones that are due.
	 */
	public function run( $args, $assoc ) {
		if ( isset( $assoc['all'] ) ) {
			global $wpdb;
			$wpdb->query( 'UPDATE ' . SEOAP_DB::table( 'pages' ) . ' SET dirty = 1' ); // phpcs:ignore WordPress.DB.PreparedSQL
			update_option( 'seoap_site_pass_needed', 1, false );
		}
		$limit = (int) ( $assoc['seconds'] ?? 0 );
		$start = time();
		do {
			delete_transient( 'seoap_lock' );
			$r = SEOAP_Scheduler::run( 30 );
			WP_CLI::log( sprintf( 'checked %d, remaining %d%s', $r['checked'], $r['remaining'], $r['site_pass'] ? ', site pass + fixes' : '' ) );
		} while ( ( $r['remaining'] > 0 || $r['site_pass'] ) && ( ! $limit || time() - $start < $limit ) );
		$this->status( array(), array() );
	}

	/** Coverage and failures per rule. */
	public function status( $args, $assoc ) {
		$pages   = SEOAP_DB::pages();
		$checked = count( array_filter( $pages, function ( $p ) { return null !== $p['last_checked']; } ) );
		WP_CLI::log( sprintf( 'pages %d, checked %d, rules v%d, SEO plugin: %s', count( $pages ), $checked, SEOAP_Rules::version(), SEOAP_SEO_Plugin::label() ) );
		$counts = SEOAP_DB::counts();
		$rows   = array();
		foreach ( SEOAP_Rules::all() as $id => $rule ) {
			$c      = $counts[ $id ] ?? array();
			$rows[] = array( 'rule' => $id, 'pass' => $c['pass'] ?? 0, 'fail' => $c['fail'] ?? 0, 'exempt' => $c['exempt'] ?? 0, 'na' => $c['na'] ?? 0, 'fix' => $rule['fix'] );
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'rule', 'pass', 'fail', 'exempt', 'na', 'fix' ) );
	}

	/** Lists failing pages, optionally for one rule. [<rule>] */
	public function fails( $args ) {
		$rows = array();
		foreach ( SEOAP_DB::failing( $args[0] ?? '' ) as $r ) {
			$rows[] = array( 'rule' => $r['rule_id'], 'url' => rawurldecode( wp_parse_url( $r['url'], PHP_URL_PATH ) ), 'detail' => mb_substr( (string) $r['detail'], 0, 140 ) );
		}
		WP_CLI\Utils\format_items( 'table', $rows, array( 'rule', 'url', 'detail' ) );
	}

	/**
	 * Undoes every change the plugin made and empties its tables.
	 *
	 * [--yes]
	 * : Confirm.
	 */
	public function reset( $args, $assoc ) {
		WP_CLI::confirm( 'Undo every change and forget all results?', $assoc );
		$n = 0;
		foreach ( SEOAP_DB::log_entries( 100000 ) as $entry ) {
			if ( ! $entry['reverted'] && SEOAP_Fixer::revert( (int) $entry['id'] ) ) {
				++$n;
			}
		}
		global $wpdb;
		foreach ( array( 'pages', 'results', 'log', 'review', 'exempt' ) as $t ) {
			$wpdb->query( 'DELETE FROM ' . SEOAP_DB::table( $t ) ); // phpcs:ignore WordPress.DB.PreparedSQL
		}
		foreach ( array( 'seoap_not_indexable', 'seoap_last_site_pass', 'seoap_last_sync' ) as $opt ) {
			delete_option( $opt );
		}
		update_option( 'seoap_needs_sync', 1, false );
		WP_CLI::success( "Reverted $n changes; tables emptied." );
	}

	/** Rebuilds the page list from the site. */
	public function sync() {
		list( $added, $removed ) = SEOAP_Inventory::sync();
		WP_CLI::success( "added $added, removed $removed" );
	}
}

WP_CLI::add_command( 'seo-autopilot', 'SEOAP_CLI' );
