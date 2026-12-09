<?php
/**
 * Plugin Name: سئوی خودکار (SEO Autopilot)
 * Description: هر صفحهٔ سایت را در برابر همهٔ قواعد سئو بررسی می‌کند، ایرادهای بی‌خطر را خودش رفع می‌کند و بقیه را برای تأیید یا اقدام فهرست می‌کند.
 * Version: 0.6.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Text Domain: seo-autopilot
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SEOAP_VERSION', '0.6.0' );
define( 'SEOAP_DB_VERSION', 2 );
define( 'SEOAP_FILE', __FILE__ );
define( 'SEOAP_DIR', plugin_dir_path( __FILE__ ) );
define( 'SEOAP_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'db', 'settings', 'seo-plugin', 'inventory', 'parser', 'rules', 'auditor', 'fixer', 'ai', 'writer', 'blog', 'google', 'related', 'report', 'updater', 'frontend', 'scheduler', 'admin' ) as $seoap_file ) {
	require_once SEOAP_DIR . 'includes/class-' . $seoap_file . '.php';
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once SEOAP_DIR . 'includes/class-cli.php';
}

register_activation_hook( __FILE__, array( 'SEOAP_Scheduler', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SEOAP_Scheduler', 'deactivate' ) );

add_action( 'plugins_loaded', function () {
	SEOAP_DB::maybe_upgrade();
	SEOAP_Inventory::hooks();
	SEOAP_Frontend::hooks();
	SEOAP_Blog::hooks();
	SEOAP_Related::hooks();
	SEOAP_Updater::hooks();
	SEOAP_Scheduler::hooks();
	if ( is_admin() ) {
		SEOAP_Admin::hooks();
	}
} );
