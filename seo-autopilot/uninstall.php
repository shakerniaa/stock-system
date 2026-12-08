<?php
/**
 * Removing the plugin removes everything it added: its tables, options and
 * the titles/descriptions/noindex flags it stored (so pages show exactly
 * what they showed before). Alt texts it filled in stay, as normal media
 * library data.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;
foreach ( array( 'pages', 'results', 'log', 'review', 'exempt', 'ai' ) as $table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'seoap_' . $table ); // phpcs:ignore WordPress.DB
}
$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '\\_seoap\\_%'" ); // phpcs:ignore WordPress.DB
$wpdb->query( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE '\\_seoap\\_%'" ); // phpcs:ignore WordPress.DB
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'seoap\\_%'" ); // phpcs:ignore WordPress.DB
wp_clear_scheduled_hook( 'seoap_tick' );
