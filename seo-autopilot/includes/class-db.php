<?php
/**
 * Storage: one row per page, one row per (page × rule), the change log
 * (every write the plugin makes, with the old value so it can be undone),
 * the review queue, and owner exemptions.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_DB {

	public static function table( $name ) {
		global $wpdb;
		return $wpdb->prefix . 'seoap_' . $name;
	}

	public static function maybe_upgrade() {
		if ( (int) get_option( 'seoap_db_version' ) >= SEOAP_DB_VERSION ) {
			return;
		}
		self::install();
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$pages   = self::table( 'pages' );
		$results = self::table( 'results' );
		$log     = self::table( 'log' );
		$review  = self::table( 'review' );
		$exempt  = self::table( 'exempt' );

		dbDelta( "CREATE TABLE $pages (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			obj_type varchar(10) NOT NULL,
			obj_id bigint(20) unsigned NOT NULL DEFAULT 0,
			subtype varchar(64) NOT NULL DEFAULT '',
			url text NOT NULL,
			status_code smallint(5) NOT NULL DEFAULT 0,
			indexable tinyint(1) NOT NULL DEFAULT 1,
			dirty tinyint(1) NOT NULL DEFAULT 1,
			rules_version int(11) NOT NULL DEFAULT 0,
			last_checked datetime DEFAULT NULL,
			data longtext,
			PRIMARY KEY  (id),
			UNIQUE KEY obj (obj_type,obj_id)
		) $charset;" );

		dbDelta( "CREATE TABLE $results (
			page_id bigint(20) unsigned NOT NULL,
			rule_id varchar(48) NOT NULL,
			status varchar(12) NOT NULL,
			detail text,
			checked datetime NOT NULL,
			PRIMARY KEY  (page_id,rule_id),
			KEY rule_status (rule_id,status)
		) $charset;" );

		dbDelta( "CREATE TABLE $log (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created datetime NOT NULL,
			page_id bigint(20) unsigned NOT NULL DEFAULT 0,
			rule_id varchar(48) NOT NULL DEFAULT '',
			obj_type varchar(10) NOT NULL,
			obj_id bigint(20) unsigned NOT NULL,
			meta_key varchar(64) NOT NULL,
			old_value longtext,
			new_value longtext,
			source varchar(16) NOT NULL DEFAULT 'auto',
			reverted tinyint(1) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY page_rule (page_id,rule_id)
		) $charset;" );

		dbDelta( "CREATE TABLE $review (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created datetime NOT NULL,
			page_id bigint(20) unsigned NOT NULL,
			rule_id varchar(48) NOT NULL,
			action varchar(32) NOT NULL,
			payload longtext,
			status varchar(12) NOT NULL DEFAULT 'open',
			PRIMARY KEY  (id),
			KEY page_rule (page_id,rule_id)
		) $charset;" );

		dbDelta( "CREATE TABLE $exempt (
			page_id bigint(20) unsigned NOT NULL,
			rule_id varchar(48) NOT NULL,
			reason text,
			created datetime NOT NULL,
			PRIMARY KEY  (page_id,rule_id)
		) $charset;" );

		update_option( 'seoap_db_version', SEOAP_DB_VERSION );
	}

	/* ---- pages ---------------------------------------------------------- */

	public static function page( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'pages' ) . ' WHERE id = %d', $id ), ARRAY_A );
		return $row ? self::hydrate( $row ) : null;
	}

	public static function page_by_object( $obj_type, $obj_id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'pages' ) . ' WHERE obj_type = %s AND obj_id = %d', $obj_type, $obj_id ), ARRAY_A );
		return $row ? self::hydrate( $row ) : null;
	}

	/** Every page row; data is decoded. */
	public static function pages( $where = '1=1' ) {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::table( 'pages' ) . " WHERE $where", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
		return array_map( array( __CLASS__, 'hydrate' ), $rows ? $rows : array() );
	}

	private static function hydrate( $row ) {
		$row['data'] = $row['data'] ? json_decode( $row['data'], true ) : array();
		if ( ! is_array( $row['data'] ) ) {
			$row['data'] = array();
		}
		return $row;
	}

	public static function update_page( $id, $fields ) {
		global $wpdb;
		if ( isset( $fields['data'] ) && is_array( $fields['data'] ) ) {
			$fields['data'] = wp_json_encode( $fields['data'], JSON_UNESCAPED_UNICODE );
		}
		$wpdb->update( self::table( 'pages' ), $fields, array( 'id' => $id ) );
	}

	public static function mark_dirty( $obj_type, $obj_id ) {
		global $wpdb;
		$wpdb->update( self::table( 'pages' ), array( 'dirty' => 1 ), array( 'obj_type' => $obj_type, 'obj_id' => $obj_id ) );
	}

	/* ---- results -------------------------------------------------------- */

	public static function set_result( $page_id, $rule_id, $status, $detail = '' ) {
		global $wpdb;
		$wpdb->replace(
			self::table( 'results' ),
			array(
				'page_id' => $page_id,
				'rule_id' => $rule_id,
				'status'  => $status,
				'detail'  => $detail,
				'checked' => current_time( 'mysql', true ),
			)
		);
	}

	public static function results_for_page( $page_id ) {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'results' ) . ' WHERE page_id = %d', $page_id ), ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[ $row['rule_id'] ] = $row;
		}
		return $out;
	}

	public static function result( $page_id, $rule_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'results' ) . ' WHERE page_id = %d AND rule_id = %s', $page_id, $rule_id ), ARRAY_A );
	}

	/** Pages failing a rule, newest check first. */
	public static function failing( $rule_id = '' ) {
		global $wpdb;
		$sql = 'SELECT r.*, p.obj_type, p.obj_id, p.subtype, p.url FROM ' . self::table( 'results' ) . ' r JOIN ' . self::table( 'pages' ) . " p ON p.id = r.page_id WHERE r.status = 'fail'";
		if ( $rule_id ) {
			$sql .= $wpdb->prepare( ' AND r.rule_id = %s', $rule_id );
		}
		return (array) $wpdb->get_results( $sql . ' ORDER BY r.rule_id, p.url', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	/** [rule_id => [status => count]] */
	public static function counts() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT rule_id, status, COUNT(*) AS n FROM ' . self::table( 'results' ) . ' GROUP BY rule_id, status', ARRAY_A );
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$out[ $row['rule_id'] ][ $row['status'] ] = (int) $row['n'];
		}
		return $out;
	}

	/* ---- exemptions ----------------------------------------------------- */

	public static function exemption( $page_id, $rule_id ) {
		global $wpdb;
		return $wpdb->get_var( $wpdb->prepare( 'SELECT reason FROM ' . self::table( 'exempt' ) . ' WHERE page_id = %d AND rule_id = %s', $page_id, $rule_id ) );
	}

	public static function set_exemption( $page_id, $rule_id, $reason ) {
		global $wpdb;
		$wpdb->replace( self::table( 'exempt' ), array( 'page_id' => $page_id, 'rule_id' => $rule_id, 'reason' => $reason, 'created' => current_time( 'mysql', true ) ) );
	}

	public static function remove_exemption( $page_id, $rule_id ) {
		global $wpdb;
		$wpdb->delete( self::table( 'exempt' ), array( 'page_id' => $page_id, 'rule_id' => $rule_id ) );
	}

	/* ---- change log ----------------------------------------------------- */

	public static function log_change( $args ) {
		global $wpdb;
		$wpdb->insert(
			self::table( 'log' ),
			array(
				'created'   => current_time( 'mysql', true ),
				'page_id'   => (int) ( $args['page_id'] ?? 0 ),
				'rule_id'   => (string) ( $args['rule_id'] ?? '' ),
				'obj_type'  => $args['obj_type'],
				'obj_id'    => (int) $args['obj_id'],
				'meta_key'  => $args['meta_key'],
				'old_value' => maybe_serialize( $args['old_value'] ),
				'new_value' => maybe_serialize( $args['new_value'] ),
				'source'    => $args['source'] ?? 'auto',
			)
		);
		return (int) $wpdb->insert_id;
	}

	public static function log_entries( $limit = 200 ) {
		global $wpdb;
		return (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'log' ) . ' ORDER BY id DESC LIMIT %d', $limit ), ARRAY_A );
	}

	public static function log_entry( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'log' ) . ' WHERE id = %d', $id ), ARRAY_A );
	}

	/**
	 * The latest change the plugin made to this field of this page, live or
	 * reverted. A reverted change means the owner rejected it: never redo it.
	 */
	public static function last_change( $page_id, $meta_key ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'log' ) . ' WHERE page_id = %d AND meta_key = %s ORDER BY id DESC LIMIT 1', $page_id, $meta_key ), ARRAY_A );
	}

	public static function mark_reverted( $id ) {
		global $wpdb;
		$wpdb->update( self::table( 'log' ), array( 'reverted' => 1 ), array( 'id' => $id ) );
	}

	/* ---- review queue --------------------------------------------------- */

	public static function add_review( $page_id, $rule_id, $action, $payload ) {
		global $wpdb;
		$exists = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table( 'review' ) . ' WHERE page_id = %d AND rule_id = %s AND action = %s', $page_id, $rule_id, $action ) );
		if ( $exists ) {
			return (int) $exists; // Open, approved or dismissed: never ask twice.
		}
		$wpdb->insert(
			self::table( 'review' ),
			array(
				'created' => current_time( 'mysql', true ),
				'page_id' => $page_id,
				'rule_id' => $rule_id,
				'action'  => $action,
				'payload' => wp_json_encode( $payload, JSON_UNESCAPED_UNICODE ),
			)
		);
		return (int) $wpdb->insert_id;
	}

	public static function reviews( $status = 'open' ) {
		global $wpdb;
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'review' ) . ' WHERE status = %s ORDER BY id', $status ), ARRAY_A );
		foreach ( $rows as &$row ) {
			$row['payload'] = json_decode( (string) $row['payload'], true );
		}
		return $rows;
	}

	public static function review( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'review' ) . ' WHERE id = %d', $id ), ARRAY_A );
		if ( $row ) {
			$row['payload'] = json_decode( (string) $row['payload'], true );
		}
		return $row;
	}

	public static function set_review_status( $id, $status ) {
		global $wpdb;
		$wpdb->update( self::table( 'review' ), array( 'status' => $status ), array( 'id' => $id ) );
	}
}
