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
			WP_CLI::log( sprintf( 'checked %d, remaining %d%s%s', $r['checked'], $r['remaining'], $r['site_pass'] ? ', site pass + fixes' : '', ! empty( $r['written'] ) ? ', AI calls ' . $r['written'] : '' ) );
		} while ( ( $r['remaining'] > 0 || $r['site_pass'] || ! empty( $r['written'] ) ) && ( ! $limit || time() - $start < $limit ) );
		$this->status( array(), array() );
	}

	/**
	 * Runs the AI writer on pages that still fail.
	 *
	 * [--limit=<n>]
	 * : Most model calls. Default 5.
	 *
	 * [--dry-run]
	 * : List the jobs and the size of each prompt; call nothing.
	 *
	 * [--force]
	 * : Ignore the daily cap (the monthly budget still applies).
	 */
	public function write( $args, $assoc ) {
		$jobs = SEOAP_Writer::jobs();
		if ( isset( $assoc['dry-run'] ) ) {
			$rows   = array();
			$system = mb_strlen( SEOAP_Writer::system_prompt() );
			foreach ( $jobs as $job ) {
				$facts  = SEOAP_Writer::facts( $job['page'] );
				$rows[] = array(
					'page'   => rawurldecode( $job['page']['url'] ),
					'kind'   => $job['kind'] . ( 'meta' === $job['kind'] ? ':' . implode( '+', array_map( function ( $f, $m ) { return $f . '(' . $m . ')'; }, array_keys( $job['fields'] ), $job['fields'] ) ) : '' ),
					'chars'  => $system + mb_strlen( $facts ? $facts['text'] : '' ) + 300,
				);
			}
			WP_CLI\Utils\format_items( 'table', $rows, array( 'page', 'kind', 'chars' ) );
			WP_CLI::log( count( $jobs ) . ' jobs' );
			return;
		}
		$limit = (int) ( $assoc['limit'] ?? 5 );
		$calls = 0;
		foreach ( $jobs as $job ) {
			if ( $calls >= $limit ) {
				break;
			}
			if ( ! isset( $assoc['force'] ) && SEOAP_Writer::writes_today() >= (int) SEOAP_Settings::get( 'ai_daily' ) ) {
				WP_CLI::warning( 'Daily cap reached (ai_daily). Use --force to go past it.' );
				break;
			}
			$calls += SEOAP_Writer::process( $job );
		}
		$this->ai( array(), array() );
	}

	/** AI calls and cost, this month and in total. */
	public function ai( $args, $assoc ) {
		foreach ( array( 'month' => gmdate( 'Y-m-01 00:00:00' ), 'total' => '1970-01-01 00:00:00' ) as $label => $since ) {
			$t = SEOAP_DB::ai_totals( $since );
			WP_CLI::log( sprintf( '%s: %d calls, %d in / %d out tokens, $%.4f — applied %d, proposed %d, rejected %d, errors %d', $label, $t['calls'], $t['tin'], $t['tout'], $t['cost'], $t['applied'], $t['proposed'], $t['rejected'], $t['errors'] ) );
		}
		foreach ( array_slice( SEOAP_DB::ai_rows( 10 ), 0, 10 ) as $r ) {
			WP_CLI::log( sprintf( '  #%d page %d %s %s $%.4f %s', $r['id'], $r['page_id'], $r['kind'], $r['status'], $r['cost'], mb_substr( (string) $r['note'], 0, 160 ) ) );
		}
	}

	/** Coverage and failures per rule. */
	/**
	 * Imports an article package (zip or folder): wp seoap blog <path>
	 */
	public function blog( $args ) {
		list( $ok, $msg ) = SEOAP_Blog::import( $args[0] ?? '' );
		$ok ? WP_CLI::success( $msg ) : WP_CLI::error( $msg );
	}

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
