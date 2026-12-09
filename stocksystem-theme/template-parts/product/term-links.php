<?php
/**
 * «بیشتر ببینید»: links from a product to its series tags (ThinkPad,
 * EliteBook…) and its cosmetic grade — the archive pages that otherwise
 * had no link from any page's content (SEO Autopilot's orphan rule).
 *
 * Skipped: the merchandising flags the theme uses internally (featured,
 * new-arrival, clearance…), and any term the SEO plugin marked noindex.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product = $args['product'] ?? null;

if ( ! $product instanceof WC_Product ) {
	return;
}

$flags   = array( 'featured', 'new-arrival', 'clearance', 'bestseller', 'free-shipping' );
$skipped = array();
if ( function_exists( 'get_option' ) ) {
	$not_indexable = get_option( 'seoap_not_indexable', array() );
	$skipped       = array_map( 'intval', (array) ( $not_indexable['term'] ?? array() ) );
}

$links = array();
foreach ( array( 'product_tag', 'product_grading' ) as $taxonomy ) {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		continue;
	}
	$terms = wc_get_product_terms( $product->get_id(), $taxonomy, array( 'fields' => 'all' ) );
	foreach ( $terms as $term ) {
		if ( in_array( $term->slug, $flags, true ) || in_array( (int) $term->term_id, $skipped, true )
			|| get_term_meta( $term->term_id, '_seoap_noindex', true ) || ! $term->count ) {
			continue;
		}
		$url = get_term_link( $term );
		if ( is_wp_error( $url ) ) {
			continue;
		}
		$label   = 'product_grading' === $taxonomy ? sprintf( __( 'گرید ظاهری %s', 'stocksystem' ), $term->name ) : $term->name;
		$links[] = array( 'url' => $url, 'label' => $label, 'count' => $term->count );
	}
}

if ( empty( $links ) ) {
	return;
}
?>
<nav class="product-term-links" aria-label="<?php esc_attr_e( 'بیشتر ببینید', 'stocksystem' ); ?>">
	<span class="product-term-links__title"><?php esc_html_e( 'بیشتر ببینید:', 'stocksystem' ); ?></span>
	<?php foreach ( $links as $link ) : ?>
		<a class="archive-header__chip" href="<?php echo esc_url( $link['url'] ); ?>">
			<?php echo esc_html( $link['label'] ); ?>
			<span><?php echo esc_html( stocksystem_to_persian_digits( $link['count'] ) ); ?></span>
		</a>
	<?php endforeach; ?>
</nav>
