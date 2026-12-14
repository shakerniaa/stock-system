<?php
/**
 * Search-suggestions dropdown shell. Activates from the 3rd character
 * typed into its paired input (assets/js/navigation.js, matched via
 * aria-controls), separating matched categories from matched products.
 * Source: 13 Search Results §13-A.
 *
 * Rendered twice — once for the desktop masthead search, once for the
 * mobile header search — each with its own id, since they can't share
 * one absolutely-positioned panel.
 *
 * Filled by assets/js/navigation.js from the stocksystem/v1/search-suggest
 * REST route (inc/product-search.php).
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$id = ! empty( $args['id'] ) ? $args['id'] : 'search-suggestions';
?>
<div id="<?php echo esc_attr( $id ); ?>" class="search-suggestions" role="listbox" data-endpoint="<?php echo esc_url( rest_url( 'stocksystem/v1/search-suggest' ) ); ?>" hidden></div>
