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
	<a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="btn btn--outline btn--block">
		<?php esc_html_e( 'مشاهدهٔ گزینه‌ها', 'stocksystem' ); ?>
	</a>
<?php else : ?>
	<?php
	$attributes = $product->get_variation_attributes();
	$first_tax  = ! empty( $attributes ) ? key( $attributes ) : '';
	$first_axis = ! empty( $attributes ) ? reset( $attributes ) : array();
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
	<?php if ( ! empty( $first_axis ) ) : ?>
		<span class="product-card__chips">
			<?php
			// Values of a global attribute are term slugs (percent-encoded
			// when Persian): show term names, in the attribute's own order
			// (۸GB before ۱۶GB), like the product page tiles.
			$labels = array();
			if ( taxonomy_exists( $first_tax ) ) {
				foreach ( wc_get_product_terms( $product->get_id(), $first_tax, array( 'fields' => 'all' ) ) as $term ) {
					if ( in_array( $term->slug, $first_axis, true ) || in_array( rawurlencode( $term->slug ), $first_axis, true ) ) {
						$labels[] = $term->name;
					}
				}
			}
			if ( ! $labels ) {
				$labels = array_map( 'rawurldecode', $first_axis );
			}
			// Capacities smallest first (term order isn't always set): 8 → 16 GB, 512GB → 1TB.
			$size = function ( $label ) {
				$latin = stocksystem_to_latin_digits( $label );
				if ( ! preg_match( '/^\s*(\d+(?:\.\d+)?)\s*(tb|ترابایت)?/iu', $latin, $m ) ) {
					return null;
				}
				return (float) $m[1] * ( empty( $m[2] ) ? 1 : 1024 );
			};
			if ( ! in_array( null, array_map( $size, $labels ), true ) ) {
				usort( $labels, fn( $a, $b ) => $size( $a ) <=> $size( $b ) );
			}
			?>
			<?php foreach ( array_slice( $labels, 0, 4 ) as $label ) : ?>
				<?php // Latin labels («512GB SSD») read left-to-right; Persian ones («۸ گیگابایت») must not, or they flip to «گیگابایت ۸». ?>
				<span class="product-card__chip<?php echo preg_match( '/\p{Arabic}/u', $label ) ? '' : ' ltr'; ?>"><?php echo esc_html( $label ); ?></span>
			<?php endforeach; ?>
		</span>
	<?php endif; ?>
	<a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="btn btn--outline btn--block">
		<?php esc_html_e( 'انتخاب گزینه‌ها', 'stocksystem' ); ?>
	</a>
<?php endif; ?>
