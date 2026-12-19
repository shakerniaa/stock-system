<?php
/**
 * «مناسب دانشجوی رشته‌های …»: links from a laptop to the student pages it
 * would be picked on (stocksystem_majors_for_product()). Nothing when the
 * product is out of stock or suits none.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product = $args['product'] ?? null;
if ( ! $product instanceof WC_Product || ! function_exists( 'stocksystem_majors_for_product' ) ) {
	return;
}

$fits = stocksystem_majors_for_product( $product->get_id() );
if ( ! $fits ) {
	return;
}
?>
<div class="product-majors">
	<span class="product-majors__title">
		<?php echo stocksystem_majors_icon( 'grad' ); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed SVG. ?>
		<?php esc_html_e( 'مناسب دانشجوی رشته‌های:', 'stocksystem' ); ?>
	</span>
	<span class="product-majors__list">
		<?php foreach ( $fits as $fit ) : ?>
			<a data-track="product_major" href="<?php echo esc_url( $fit['url'] ); ?>"><?php echo esc_html( $fit['label'] ); ?></a>
		<?php endforeach; ?>
	</span>
</div>
