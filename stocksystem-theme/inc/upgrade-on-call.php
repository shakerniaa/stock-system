<?php
/**
 * «ارتقا با تماس» — RAM/storage upgrades are sold only after a phone check.
 *
 * Owner, 2026-12-15: extra RAM and drives are often not on hand, so an
 * upgraded configuration must not be bought blindly. With the switch on
 * («پرداخت بانکی» → «ارتقای رم و هارد»):
 *   - upgrade tiles say «تماس بگیرید» instead of «+X»;
 *   - picking one shows call/chat buttons instead of the price and the
 *     add-to-cart button, and WooCommerce itself refuses to add it
 *     (the variation is not purchasable);
 *   - price ranges (cards, schema, «از …») only count base configurations;
 *   - after agreeing on the phone, the owner (signed in) opens the product,
 *     picks the configuration and copies «لینک خرید برای مشتری». That link
 *     unlocks upgrades of that product for that browser for 3 days.
 *
 * An "upgrade" is a variation priced above the cheapest in-stock setup with
 * the same processor (and other non-RAM/storage options), on computers whose
 * options include RAM and/or storage. A higher processor alone is not an
 * upgrade (owner, 2026-12-16): it is bought directly.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const STOCKSYSTEM_UPGRADE_COOKIE = 'ss_upgrade';
const STOCKSYSTEM_UPGRADE_TTL    = 3 * DAY_IN_SECONDS;

function stocksystem_upgrade_call_enabled() {
	return (bool) stocksystem_opt( 'payx', 'upgrade_call' );
}

function stocksystem_upgrade_admin_fields( $pages ) {
	if ( ! isset( $pages['payx'] ) ) {
		return $pages;
	}
	$pages['payx']['sections'][] = array(
		'title'  => __( 'ارتقای رم و هارد', 'stocksystem' ),
		'help'   => __( 'روشن = کنار رم و هارد بالاتر به‌جای قیمت «تماس بگیرید» نوشته می‌شود و مشتری نمی‌تواند خودش آن را بخرد. بعد از هماهنگی تلفنی، وقتی وارد سایت هستی صفحهٔ همان محصول را باز کن، رم و هارد توافق‌شده را انتخاب کن و «کپی لینک خرید برای مشتری» را بزن و لینک را برای مشتری بفرست (پیامک، چت یا واتساپ). لینک تا ۳ روز همان محصول را با قیمت ارتقا برایش قابل خرید می‌کند. قیمت پایه همیشه مستقیم قابل خرید است.', 'stocksystem' ),
		'fields' => array(
			'upgrade_call' => array(
				'type'    => 'checkbox',
				'label'   => __( 'خرید ارتقا فقط بعد از تماس (قیمت ارتقا نمایش داده نشود)', 'stocksystem' ),
				'default' => 1,
			),
		),
	);
	return $pages;
}
add_filter( 'stocksystem_admin_pages', 'stocksystem_upgrade_admin_fields', 31 );

/* -------------------------------------------------------------------------
 * Which variations are upgrades
 * ---------------------------------------------------------------------- */

/**
 * Variation ids of a product that cost more than its base configuration.
 * Read from post meta, not through WooCommerce's price API, because the
 * filters below hook into that API.
 */
function stocksystem_upgrade_variation_ids( $parent_id ) {
	static $cache = array();

	$parent_id = (int) $parent_id;
	if ( isset( $cache[ $parent_id ] ) ) {
		return $cache[ $parent_id ];
	}

	$cache[ $parent_id ] = array();
	$parent              = wc_get_product( $parent_id );
	if ( ! $parent || ! $parent->is_type( 'variable' ) || ! stocksystem_upgrade_axes( $parent ) ) {
		return array();
	}

	// Variations are grouped by their OTHER options (processor, colour…):
	// within a group, anything above the group's cheapest setup is a RAM or
	// storage upgrade. So an i7 model at its base RAM/storage stays
	// buyable; only its extra RAM/storage needs a call.
	$groups = array();
	foreach ( $parent->get_children() as $child_id ) {
		$price = get_post_meta( $child_id, '_price', true );
		if ( '' === $price || 'publish' !== get_post_status( $child_id ) ) {
			continue;
		}
		$key = array();
		foreach ( wc_get_product_variation_attributes( $child_id ) as $name => $value ) {
			if ( ! stocksystem_upgrade_is_axis( $name ) ) {
				$key[ $name ] = $value;
			}
		}
		ksort( $key );
		$group = md5( wp_json_encode( $key ) );

		$groups[ $group ]['all'][ $child_id ] = (float) $price;
		if ( 'outofstock' !== get_post_meta( $child_id, '_stock_status', true ) ) {
			$groups[ $group ]['in'][ $child_id ] = (float) $price;
		}
	}

	foreach ( $groups as $group ) {
		$base = ! empty( $group['in'] ) ? min( $group['in'] ) : min( $group['all'] );
		foreach ( $group['all'] as $child_id => $price ) {
			if ( $price > $base ) {
				$cache[ $parent_id ][] = $child_id;
			}
		}
	}

	return $cache[ $parent_id ];
}

/** Whether a variation attribute (name or attribute_ key) is RAM or storage. */
function stocksystem_upgrade_is_axis( $name ) {
	$slug = rawurldecode( sanitize_title( preg_replace( '/^attribute_/', '', (string) $name ) ) );
	return (bool) preg_match( '/ram|ذخیره|storage|disk|ssd|hdd/u', $slug );
}

/**
 * Computers whose options include RAM or storage (one axis is enough).
 * A computer = it has a processor, or both RAM and storage options; a
 * hard drive or a RAM module sold in several sizes
 * is just a product with sizes, not an upgrade.
 */
function stocksystem_upgrade_axes( WC_Product_Variable $product ) {
	if ( '' === trim( (string) $product->get_attribute( 'pa_cpu' ) ) && ! stocksystem_is_hardware_configurator_product( $product ) ) {
		return false;
	}
	foreach ( array_keys( $product->get_variation_attributes() ) as $name ) {
		if ( stocksystem_upgrade_is_axis( $name ) ) {
			return true;
		}
	}
	return false;
}

function stocksystem_is_upgrade_variation( $variation ) {
	return $variation instanceof WC_Product_Variation
		&& in_array( $variation->get_id(), stocksystem_upgrade_variation_ids( $variation->get_parent_id() ), true );
}

/* -------------------------------------------------------------------------
 * Unlock links
 * ---------------------------------------------------------------------- */

function stocksystem_upgrade_sig( $product_id, $expires ) {
	return substr( wp_hash( 'ss-upgrade|' . (int) $product_id . '|' . (int) $expires ), 0, 16 );
}

/** «exp.sig» for the link the owner sends. */
function stocksystem_upgrade_token( $product_id ) {
	$expires = time() + STOCKSYSTEM_UPGRADE_TTL;
	return $expires . '.' . stocksystem_upgrade_sig( $product_id, $expires );
}

function stocksystem_upgrade_token_valid( $product_id, $token ) {
	if ( ! preg_match( '/^(\d{9,11})\.([a-f0-9]{16})$/', (string) $token, $m ) || (int) $m[1] < time() ) {
		return false;
	}
	return hash_equals( stocksystem_upgrade_sig( $product_id, $m[1] ), $m[2] );
}

/** Product id => token, from the browser's cookie (expired ones dropped). */
function stocksystem_upgrade_unlocked_list( $reset = false ) {
	static $list = null;
	if ( null !== $list && ! $reset ) {
		return $list;
	}
	$list = array();
	$raw  = isset( $_COOKIE[ STOCKSYSTEM_UPGRADE_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ STOCKSYSTEM_UPGRADE_COOKIE ] ) ) : '';
	foreach ( array_filter( explode( '_', $raw ) ) as $part ) {
		$bits = explode( '-', $part, 2 );
		if ( 2 === count( $bits ) && stocksystem_upgrade_token_valid( (int) $bits[0], $bits[1] ) ) {
			$list[ (int) $bits[0] ] = $bits[1];
		}
	}
	return $list;
}

function stocksystem_upgrade_unlocked( $product_id ) {
	return isset( stocksystem_upgrade_unlocked_list()[ (int) $product_id ] );
}

/** Opening an owner's link: remember the unlock for this browser. */
function stocksystem_upgrade_accept_link() {
	if ( empty( $_GET['ss_up'] ) || ! is_product() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- signed token, not a form.
		return;
	}
	$product_id = (int) get_queried_object_id();
	$token      = sanitize_text_field( wp_unslash( $_GET['ss_up'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! stocksystem_upgrade_token_valid( $product_id, $token ) ) {
		return;
	}

	$list                = stocksystem_upgrade_unlocked_list();
	$list[ $product_id ] = $token;

	$parts = array();
	foreach ( array_slice( $list, -10, null, true ) as $id => $tok ) {
		$parts[] = $id . '-' . $tok;
	}
	$value = implode( '_', $parts );
	setcookie( STOCKSYSTEM_UPGRADE_COOKIE, $value, time() + STOCKSYSTEM_UPGRADE_TTL, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
	$_COOKIE[ STOCKSYSTEM_UPGRADE_COOKIE ] = $value;
	stocksystem_upgrade_unlocked_list( true );

	// Never serve or store this page from the page cache.
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
}
add_action( 'template_redirect', 'stocksystem_upgrade_accept_link', 5 );

/** Locked = the switch is on and this browser has no link for the product. */
function stocksystem_upgrade_locked( $variation ) {
	return stocksystem_upgrade_call_enabled()
		&& stocksystem_is_upgrade_variation( $variation )
		&& ! stocksystem_upgrade_unlocked( $variation->get_parent_id() );
}

/* -------------------------------------------------------------------------
 * Enforcement and display
 * ---------------------------------------------------------------------- */

/** WooCommerce refuses to add a locked upgrade to the cart (and drops it from one). */
function stocksystem_upgrade_purchasable( $purchasable, $variation ) {
	if ( $purchasable && ! is_admin() && stocksystem_upgrade_locked( $variation ) ) {
		return false;
	}
	return $purchasable;
}
add_filter( 'woocommerce_variation_is_purchasable', 'stocksystem_upgrade_purchasable', 20, 2 );

/** The message WooCommerce shows in place of the price for a locked upgrade. */
function stocksystem_upgrade_call_html() {
	$phone = stocksystem_business( 'phone' );
	ob_start();
	?>
	<div class="upgrade-call">
		<p class="upgrade-call__text"><?php esc_html_e( 'قیمت و موجودی این ارتقا را از ما بپرسید. بعد از هماهنگی، لینک خرید با همین مشخصات را برایتان می‌فرستیم.', 'stocksystem' ); ?></p>
		<div class="upgrade-call__actions">
			<a class="btn btn--primary upgrade-call__btn" href="tel:<?php echo esc_attr( $phone ); ?>"><?php esc_html_e( 'تماس بگیرید', 'stocksystem' ); ?></a>
			<button type="button" class="btn btn--outline upgrade-call__btn" data-ss-assist-open="support"><?php esc_html_e( 'پرسیدن در چت', 'stocksystem' ); ?></button>
		</div>
	</div>
	<?php
	return trim( ob_get_clean() );
}

function stocksystem_upgrade_available_variation( $data, $product, $variation ) {
	if ( stocksystem_upgrade_locked( $variation ) ) {
		$data['price_html']        = stocksystem_upgrade_call_html();
		$data['availability_html'] = '';
		$data['ss_call']           = true;
	}
	return $data;
}
add_filter( 'woocommerce_available_variation', 'stocksystem_upgrade_available_variation', 20, 3 );

/** Price ranges (cards, «از …», structured data) count base configurations only. */
function stocksystem_upgrade_variation_prices( $prices, $product ) {
	if ( ! stocksystem_upgrade_call_enabled() ) {
		return $prices;
	}
	$hidden = stocksystem_upgrade_variation_ids( $product->get_id() );
	if ( ! $hidden ) {
		return $prices;
	}
	foreach ( array( 'price', 'regular_price', 'sale_price' ) as $key ) {
		if ( empty( $prices[ $key ] ) ) {
			continue;
		}
		$kept = array_diff_key( $prices[ $key ], array_flip( $hidden ) );
		if ( $kept ) {
			$prices[ $key ] = $kept;
		}
	}
	return $prices;
}
add_filter( 'woocommerce_variation_prices', 'stocksystem_upgrade_variation_prices', 20, 2 );

/**
 * With upgrades left out of the range, WooCommerce may see "one price for
 * every variation" and stop printing each variation's price — which an
 * unlocked customer (or the base setup) still needs to see.
 */
function stocksystem_upgrade_show_variation_price( $show, $product ) {
	return $show || ( stocksystem_upgrade_call_enabled() && stocksystem_upgrade_variation_ids( $product->get_id() ) );
}
add_filter( 'woocommerce_show_variation_price', 'stocksystem_upgrade_show_variation_price', 20, 2 );

function stocksystem_upgrade_prices_hash( $hash ) {
	$hash[] = 'ss-upgrade-call-' . ( stocksystem_upgrade_call_enabled() ? 1 : 0 );
	return $hash;
}
add_filter( 'woocommerce_get_variation_prices_hash', 'stocksystem_upgrade_prices_hash' );

/**
 * Tile label: does this RAM/storage option need a call? Yes when every
 * in-stock variation using it is an upgrade. Processor (and other) tiles
 * keep their «+X».
 */
function stocksystem_upgrade_tile_locked( WC_Product_Variable $product, $attribute_name, array $option ) {
	if ( ! $option['available'] || ! stocksystem_upgrade_call_enabled() || ! stocksystem_upgrade_is_axis( $attribute_name )
		|| stocksystem_upgrade_unlocked( $product->get_id() ) ) {
		return false;
	}
	$upgrades = stocksystem_upgrade_variation_ids( $product->get_id() );
	if ( ! $upgrades ) {
		return false;
	}
	$key = 'attribute_' . sanitize_title( $attribute_name );
	foreach ( $product->get_children() as $child_id ) {
		if ( in_array( $child_id, $upgrades, true ) || 'outofstock' === get_post_meta( $child_id, '_stock_status', true ) ) {
			continue;
		}
		$attrs = wc_get_product_variation_attributes( $child_id );
		$value = isset( $attrs[ $key ] ) ? $attrs[ $key ] : '';
		if ( '' === $value || rawurldecode( $value ) === rawurldecode( (string) $option['value'] ) ) {
			return false;
		}
	}
	return true;
}

/** Owner's tool under the configurator: copy a 3-day buying link for the chosen setup. */
function stocksystem_upgrade_owner_box( WC_Product $product ) {
	if ( ! stocksystem_upgrade_call_enabled() || ! current_user_can( 'edit_products' ) || ! stocksystem_upgrade_variation_ids( $product->get_id() ) ) {
		return;
	}
	?>
	<div class="upgrade-owner" data-upgrade-owner data-token="<?php echo esc_attr( stocksystem_upgrade_token( $product->get_id() ) ); ?>" data-url="<?php echo esc_url( $product->get_permalink() ); ?>">
		<strong><?php esc_html_e( 'فقط برای مدیر:', 'stocksystem' ); ?></strong>
		<?php esc_html_e( 'رم و هارد هماهنگ‌شده را انتخاب کن و لینک را برای مشتری بفرست (۳ روز اعتبار).', 'stocksystem' ); ?>
		<span class="upgrade-owner__price" data-upgrade-owner-price></span>
		<button type="button" class="btn btn--outline upgrade-owner__copy" data-upgrade-owner-copy data-done="<?php esc_attr_e( 'کپی شد ✓', 'stocksystem' ); ?>"><?php esc_html_e( 'کپی لینک خرید برای مشتری', 'stocksystem' ); ?></button>
	</div>
	<?php
}
