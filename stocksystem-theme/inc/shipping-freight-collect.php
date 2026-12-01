<?php
/**
 * «ارسال پس‌کرایه» — freight collect: the parcel goes out with whichever
 * carrier suits the destination (تیپاکس، ماهکس، دکاپست، پست…) and the
 * customer pays the carrier on delivery. Nothing is charged at checkout.
 *
 * Done as a package-rates filter rather than a zone method on purpose:
 * it replaces whatever paid/flat/free rates the zones still carry, so
 * the shop can't accidentally quote a delivery price it doesn't charge,
 * and it needs no setup in WooCommerce's shipping-zone screens. In-store
 * pickup in Neyshabur is kept (it isn't a delivery) unless switched off.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STOCKSYSTEM_FREIGHT_RATE_ID', 'stocksystem_freight' );

/** Label and description, editable on «پرداخت بانکی». */
function stocksystem_freight_label() {
	return (string) stocksystem_opt( 'payx', 'freight_label' );
}

function stocksystem_freight_description() {
	return (string) stocksystem_opt( 'payx', 'freight_desc' );
}

function stocksystem_is_pickup_rate_id( $rate_id ) {
	return 0 === strpos( (string) $rate_id, 'local_pickup' ) || 0 === strpos( (string) $rate_id, 'pickup_location' );
}

function stocksystem_freight_collect_rates( $rates, $package ) {
	$freight = new WC_Shipping_Rate(
		STOCKSYSTEM_FREIGHT_RATE_ID,
		stocksystem_freight_label(),
		0,
		array(),
		STOCKSYSTEM_FREIGHT_RATE_ID
	);
	$freight->add_meta_data( 'پرداخت هزینهٔ ارسال', __( 'هنگام تحویل، به شرکت حمل', 'stocksystem' ) );

	$out = array( STOCKSYSTEM_FREIGHT_RATE_ID => $freight );

	if ( stocksystem_opt( 'payx', 'keep_pickup' ) ) {
		foreach ( $rates as $id => $rate ) {
			if ( stocksystem_is_pickup_rate_id( $id ) ) {
				$out[ $id ] = $rate;
			}
		}
	}

	return $out;
}
add_filter( 'woocommerce_package_rates', 'stocksystem_freight_collect_rates', 100, 2 );

/**
 * WooCommerce caches computed rates in the session by package hash, so
 * a customer mid-checkout during a deploy would keep seeing the old
 * flat-rate price. A marker in the package changes the hash.
 */
function stocksystem_freight_package_marker( $packages ) {
	foreach ( $packages as $i => $package ) {
		$packages[ $i ]['stocksystem_rates'] = 'freight-v1-' . (int) stocksystem_opt( 'payx', 'keep_pickup' );
	}

	return $packages;
}
add_filter( 'woocommerce_cart_shipping_packages', 'stocksystem_freight_package_marker' );

/** Freight collect pre-selected; it's the normal case. */
function stocksystem_default_freight_rate( $default, $rates ) {
	return isset( $rates[ STOCKSYSTEM_FREIGHT_RATE_ID ] ) ? STOCKSYSTEM_FREIGHT_RATE_ID : $default;
}
add_filter( 'woocommerce_shipping_chosen_method', 'stocksystem_default_freight_rate', 10, 2 );

/** Admin fields for shipping, appended to the payment page. */
function stocksystem_freight_admin_fields( $pages ) {
	if ( ! isset( $pages['payx'] ) ) {
		return $pages;
	}

	$pages['payx']['sections'][] = array(
		'title'  => __( 'روش ارسال', 'stocksystem' ),
		'help'   => __( 'فعلاً همهٔ سفارش‌ها پس‌کرایه ارسال می‌شوند: هزینهٔ ارسال در سایت گرفته نمی‌شود و مشتری هنگام تحویل به شرکت حمل می‌پردازد.', 'stocksystem' ),
		'fields' => array(
			'freight_label' => array(
				'type'    => 'text',
				'label'   => __( 'عنوان روش ارسال', 'stocksystem' ),
				'default' => __( 'ارسال پس‌کرایه', 'stocksystem' ),
			),
			'freight_desc'  => array(
				'type'    => 'textarea',
				'label'   => __( 'توضیح روش ارسال', 'stocksystem' ),
				'rows'    => 3,
				'default' => __( 'هزینهٔ ارسال در سایت دریافت نمی‌شود و هنگام تحویل بسته به شرکت حمل پرداخت می‌کنید. بسته به مقصد و شرایط، سفارش با تیپاکس، ماهکس، دکاپست یا پست ارسال می‌شود.', 'stocksystem' ),
			),
			'keep_pickup'   => array(
				'type'    => 'checkbox',
				'label'   => __( 'تحویل حضوری در فروشگاه هم نمایش داده شود (اگر در تنظیمات ووکامرس فعال باشد)', 'stocksystem' ),
				'default' => 1,
			),
		),
	);

	return $pages;
}
add_filter( 'stocksystem_admin_pages', 'stocksystem_freight_admin_fields', 20 );

/** Text for the price slot of a rate card: «پس‌کرایه» instead of «رایگان». */
function stocksystem_rate_price_text( $rate ) {
	if ( STOCKSYSTEM_FREIGHT_RATE_ID === $rate->get_id() ) {
		return __( 'پرداخت هنگام تحویل', 'stocksystem' );
	}

	if ( stocksystem_is_pickup_rate_id( $rate->get_id() ) && (float) $rate->get_cost() <= 0 ) {
		return __( 'رایگان', 'stocksystem' );
	}

	return '';
}

/** One-line description under a rate's name. */
function stocksystem_rate_description( $rate ) {
	if ( STOCKSYSTEM_FREIGHT_RATE_ID === $rate->get_id() ) {
		return stocksystem_freight_description();
	}

	if ( stocksystem_is_pickup_rate_id( $rate->get_id() ) ) {
		$address = stocksystem_business( 'address' );
		return $address
			? sprintf(
				/* translators: %s: store address */
				__( 'تحویل از فروشگاه: %s', 'stocksystem' ),
				$address
			)
			: '';
	}

	return '';
}

/**
 * Shipping line text for a zero-cost cart total. The shop never ships
 * for free: anything but in-store pickup is «پس‌کرایه».
 */
function stocksystem_shipping_cost_summary() {
	$chosen = WC()->session ? array_filter( (array) WC()->session->get( 'chosen_shipping_methods', array() ) ) : array();

	foreach ( $chosen as $rate_id ) {
		if ( ! stocksystem_is_pickup_rate_id( $rate_id ) ) {
			return __( 'پس‌کرایه (هنگام تحویل)', 'stocksystem' );
		}
	}

	return $chosen ? __( 'تحویل حضوری', 'stocksystem' ) : __( 'پس‌کرایه (هنگام تحویل)', 'stocksystem' );
}

/** True when every shipping line of the order is in-store pickup. */
function stocksystem_order_is_pickup( WC_Order $order ) {
	$methods = $order->get_shipping_methods();

	if ( ! $methods ) {
		return false;
	}

	foreach ( $methods as $method ) {
		if ( ! stocksystem_is_pickup_rate_id( $method->get_method_id() ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Shipping row on the customer's order pages: a real price when one was
 * charged, «تحویل حضوری» for pickup, otherwise «پس‌کرایه» — never «رایگان»,
 * which would read as the shop paying the courier.
 */
function stocksystem_order_shipping_text( WC_Order $order ) {
	$total = (float) $order->get_shipping_total() + (float) $order->get_shipping_tax();

	if ( $total > 0 ) {
		return wc_price( $total, array( 'currency' => $order->get_currency() ) );
	}

	return esc_html( stocksystem_order_is_pickup( $order ) ? __( 'تحویل حضوری', 'stocksystem' ) : __( 'پس‌کرایه (هنگام تحویل)', 'stocksystem' ) );
}

/** «روش ارسال» line; orders saved without a shipping line are freight collect too. */
function stocksystem_order_shipping_method_text( WC_Order $order ) {
	$name = trim( (string) $order->get_shipping_method() );

	return '' !== $name ? $name : stocksystem_freight_label();
}
