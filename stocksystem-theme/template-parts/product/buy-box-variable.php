<?php
/**
 * Buy box — variable product, two renderings of the same underlying
 * WC_Product_Variable depending on how much its variations' prices
 * spread:
 *  - state 6 "N configurations": attribute chips + "select options"
 *  - state 10 "price range": "X تا Y" + "view options"
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var WC_Product_Variable $product */
$product     = $args['product'];
$has_range   = stocksystem_variable_has_price_range( $product );
?>

<?php if ( $has_range ) : ?>
	<?php $prices = $product->get_variation_prices( true ); ?>
	<span class="product-card__price-range">
		<?php echo esc_html( stocksystem_format_number( min( $prices['price'] ) ) ); ?>
		<span class="product-card__price-range-sep"><?php esc_html_e( 'تا', 'stocksystem' ); ?></span>
		<?php echo esc_html( stocksystem_format_number( max( $prices['price'] ) ) ); ?>
	</span>
	<?php stocksystem_card_chips_html( $product ); ?>
	<a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="btn btn--outline btn--block">
		<?php esc_html_e( 'مشاهدهٔ گزینه‌ها', 'stocksystem' ); ?>
	</a>
<?php else : ?>
	<?php
	$prices     = $product->get_variation_prices( true );
	// Upgrades sold by phone (inc/upgrade-on-call.php) leave only the base
	// price here, so it reads «از …»: the lowest price, not the only one.
	$from       = function_exists( 'stocksystem_upgrade_call_enabled' ) && stocksystem_upgrade_call_enabled() && stocksystem_upgrade_variation_ids( $product->get_id() );
	?>
	<?php if ( ! empty( $prices['price'] ) ) : ?>
		<span class="product-card__price">
			<?php if ( $from ) : ?>
				<span class="product-card__price-from"><?php esc_html_e( 'از', 'stocksystem' ); ?></span>
			<?php endif; ?>
			<span class="product-card__price-current"><?php echo esc_html( stocksystem_format_number( min( $prices['price'] ) ) ); ?></span>
		</span>
	<?php endif; ?>
	<?php stocksystem_card_chips_html( $product ); ?>
	<a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="btn btn--outline btn--block">
		<?php esc_html_e( 'انتخاب گزینه‌ها', 'stocksystem' ); ?>
	</a>
<?php endif; ?>
