<?php
/**
 * Stock System theme bootstrap.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// In WP_DEBUG the asset version changes every request, so a CSS/JS edit is
// never hidden behind a browser cache keyed on an unchanged ?ver=0.1.0
// (that stale-cache trap made a finished CSS change look like it hadn't
// applied). Production keeps the fixed theme version for real caching.
define( 'STOCKSYSTEM_VERSION', ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? '0.1.0.' . time() : '0.1.0' );
define( 'STOCKSYSTEM_DIR', get_template_directory() );
define( 'STOCKSYSTEM_URI', get_template_directory_uri() );

require STOCKSYSTEM_DIR . '/inc/setup.php';
require STOCKSYSTEM_DIR . '/inc/enqueue.php';
require STOCKSYSTEM_DIR . '/inc/customizer-settings.php';
require STOCKSYSTEM_DIR . '/inc/home-settings.php';
require STOCKSYSTEM_DIR . '/inc/hero-settings.php';
require STOCKSYSTEM_DIR . '/inc/home-rows.php';
require STOCKSYSTEM_DIR . '/inc/footer-badges.php';
require STOCKSYSTEM_DIR . '/inc/site-texts.php';
require STOCKSYSTEM_DIR . '/inc/nav-settings.php';
require STOCKSYSTEM_DIR . '/inc/admin-kit.php';
require STOCKSYSTEM_DIR . '/inc/admin-pages.php';
require STOCKSYSTEM_DIR . '/inc/admin-pages-site.php';
require STOCKSYSTEM_DIR . '/inc/site-extras.php';
require STOCKSYSTEM_DIR . '/inc/seo-meta.php';
require STOCKSYSTEM_DIR . '/inc/seo-housekeeping.php';
require STOCKSYSTEM_DIR . '/inc/schema.php';
require STOCKSYSTEM_DIR . '/inc/performance.php';
require STOCKSYSTEM_DIR . '/inc/menus.php';
require STOCKSYSTEM_DIR . '/inc/js-strings.php';
require STOCKSYSTEM_DIR . '/inc/persian-numerals.php';
require STOCKSYSTEM_DIR . '/inc/jalali-dates.php';
require STOCKSYSTEM_DIR . '/inc/taxonomies.php';
require STOCKSYSTEM_DIR . '/inc/term-meta-fields.php';
require STOCKSYSTEM_DIR . '/inc/nav-data.php';
require STOCKSYSTEM_DIR . '/inc/product-card.php';
require STOCKSYSTEM_DIR . '/inc/archive-filters.php';
require STOCKSYSTEM_DIR . '/inc/product-addons.php';
require STOCKSYSTEM_DIR . '/inc/product-configurator.php';
require STOCKSYSTEM_DIR . '/inc/product-test-report.php';
require STOCKSYSTEM_DIR . '/inc/attributes-bootstrap.php';
require STOCKSYSTEM_DIR . '/inc/product-specs.php';
require STOCKSYSTEM_DIR . '/inc/category-spec-templates.php';
require STOCKSYSTEM_DIR . '/inc/variation-pricing.php';
require STOCKSYSTEM_DIR . '/inc/upgrade-on-call.php';
require STOCKSYSTEM_DIR . '/inc/product-bundle-import.php';
require STOCKSYSTEM_DIR . '/inc/suppliers.php';
require STOCKSYSTEM_DIR . '/inc/supplier-quotes.php';
require STOCKSYSTEM_DIR . '/inc/ai-extraction.php';
require STOCKSYSTEM_DIR . '/inc/import-batches.php';
require STOCKSYSTEM_DIR . '/inc/ai-content.php';
require STOCKSYSTEM_DIR . '/inc/seo-autopilot-bridge.php';
require STOCKSYSTEM_DIR . '/inc/purchase-list.php';
require STOCKSYSTEM_DIR . '/inc/product-notify.php';
require STOCKSYSTEM_DIR . '/inc/order-statuses.php';
require STOCKSYSTEM_DIR . '/inc/wallet.php';
require STOCKSYSTEM_DIR . '/inc/iran-cities.php';
require STOCKSYSTEM_DIR . '/inc/checkout-fields.php';
require STOCKSYSTEM_DIR . '/inc/otp-auth.php';
require STOCKSYSTEM_DIR . '/inc/sms-gateway.php';
require STOCKSYSTEM_DIR . '/inc/checkout-otp.php';
require STOCKSYSTEM_DIR . '/inc/payment-settings.php';
require STOCKSYSTEM_DIR . '/inc/gateway-bank-transfer.php';
require STOCKSYSTEM_DIR . '/inc/order-receipt.php';
require STOCKSYSTEM_DIR . '/inc/order-discount.php';
require STOCKSYSTEM_DIR . '/inc/shipping-freight-collect.php';
require STOCKSYSTEM_DIR . '/inc/sms-notifications.php';
require STOCKSYSTEM_DIR . '/inc/shipping-label.php';
require STOCKSYSTEM_DIR . '/inc/thank-you-card.php';
require STOCKSYSTEM_DIR . '/inc/order-test-sheet.php';
require STOCKSYSTEM_DIR . '/inc/after-sale.php';
require STOCKSYSTEM_DIR . '/inc/order-workflow.php';
require STOCKSYSTEM_DIR . '/inc/order-delivery.php';
require STOCKSYSTEM_DIR . '/inc/attribute-normalize.php';
require STOCKSYSTEM_DIR . '/inc/lead-time.php';
require STOCKSYSTEM_DIR . '/inc/product-search.php';
require STOCKSYSTEM_DIR . '/inc/shop-assistant.php';
require STOCKSYSTEM_DIR . '/inc/student-laptops.php';
require STOCKSYSTEM_DIR . '/inc/live-chat.php';
require STOCKSYSTEM_DIR . '/inc/cart-reminder.php';
require STOCKSYSTEM_DIR . '/inc/order-admin-emails.php';
require STOCKSYSTEM_DIR . '/inc/account-endpoints.php';
require STOCKSYSTEM_DIR . '/inc/wishlist.php';
require STOCKSYSTEM_DIR . '/inc/compare.php';
require STOCKSYSTEM_DIR . '/inc/review-requests.php';
require STOCKSYSTEM_DIR . '/inc/woocommerce.php';
require STOCKSYSTEM_DIR . '/inc/mini-cart.php';
require STOCKSYSTEM_DIR . '/inc/content-pages.php';
require STOCKSYSTEM_DIR . '/inc/blog.php';
require STOCKSYSTEM_DIR . '/inc/repair.php';
require STOCKSYSTEM_DIR . '/inc/support-pages.php';
