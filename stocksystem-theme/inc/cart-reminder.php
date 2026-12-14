<?php
/**
 * «هنوز توی سبدته» — one SMS reminder for a cart left behind.
 *
 * Only for signed-in customers (the only carts with a known mobile number;
 * sign-in here is by mobile). Sent once, 3–24 hours after the cart was last
 * touched, only between 10:00 and 21:00, only if the item is still in stock
 * and no order came in meanwhile, and at most once a week per customer.
 * Needs the «یادآوری سبد خرید» pattern on the «سرویس پیامک» page.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Remembers when a signed-in customer's cart last changed. */
function stocksystem_cart_touch() {
	if ( ! is_user_logged_in() || ! WC()->cart ) {
		return;
	}
	$user_id = get_current_user_id();
	if ( WC()->cart->is_empty() ) {
		delete_user_meta( $user_id, '_ss_cart_at' );
		return;
	}
	$hash = md5( wp_json_encode( array_keys( WC()->cart->get_cart() ) ) );
	if ( get_user_meta( $user_id, '_ss_cart_hash', true ) !== $hash ) {
		update_user_meta( $user_id, '_ss_cart_hash', $hash );
		update_user_meta( $user_id, '_ss_cart_at', time() );
		delete_user_meta( $user_id, '_ss_cart_reminded' );
	}
}
add_action( 'woocommerce_add_to_cart', 'stocksystem_cart_touch', 20 );
add_action( 'woocommerce_cart_item_removed', 'stocksystem_cart_touch', 20 );

/** Bought: nothing to remind. */
function stocksystem_cart_forget( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( $order && $order->get_customer_id() ) {
		delete_user_meta( $order->get_customer_id(), '_ss_cart_at' );
	}
}
add_action( 'woocommerce_checkout_order_processed', 'stocksystem_cart_forget' );
add_action( 'woocommerce_new_order', 'stocksystem_cart_forget' );

function stocksystem_cart_reminder_schedule() {
	if ( ! wp_next_scheduled( 'stocksystem_cart_reminders' ) ) {
		wp_schedule_event( time() + 600, 'hourly', 'stocksystem_cart_reminders' );
	}
}
add_action( 'init', 'stocksystem_cart_reminder_schedule' );

function stocksystem_cart_reminders_run() {
	if ( ! function_exists( 'stocksystem_sms_event_enabled' ) || ! stocksystem_sms_event_enabled( 'cart_reminder' ) ) {
		return;
	}
	$hour = (int) current_datetime()->format( 'G' );
	if ( $hour < 10 || $hour >= 21 ) {
		return;
	}

	$users = get_users(
		array(
			'number'     => 50,
			'fields'     => 'ID',
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'AND',
				array(
					'key'     => '_ss_cart_at',
					'value'   => array( time() - DAY_IN_SECONDS, time() - 3 * HOUR_IN_SECONDS ),
					'compare' => 'BETWEEN',
					'type'    => 'NUMERIC',
				),
				array(
					'key'     => '_ss_cart_reminded',
					'compare' => 'NOT EXISTS',
				),
			),
		)
	);

	foreach ( $users as $user_id ) {
		update_user_meta( $user_id, '_ss_cart_reminded', time() );

		if ( time() - (int) get_user_meta( $user_id, '_ss_cart_last_reminder', true ) < WEEK_IN_SECONDS ) {
			continue;
		}
		// Ordered since (e.g. on another device)?
		$since = (int) get_user_meta( $user_id, '_ss_cart_at', true );
		if ( wc_get_orders( array( 'customer_id' => $user_id, 'date_created' => '>' . $since, 'limit' => 1, 'return' => 'ids' ) ) ) {
			continue;
		}

		$cart = get_user_meta( $user_id, '_woocommerce_persistent_cart_' . get_current_blog_id(), true );
		$item = null;
		foreach ( ( is_array( $cart ) && isset( $cart['cart'] ) ? $cart['cart'] : array() ) as $line ) {
			$product = wc_get_product( ! empty( $line['variation_id'] ) ? $line['variation_id'] : $line['product_id'] );
			if ( $product && $product->is_in_stock() && $product->is_purchasable() ) {
				$item = $product;
				break;
			}
		}
		if ( ! $item ) {
			continue;
		}

		$parent = $item->is_type( 'variation' ) ? wc_get_product( $item->get_parent_id() ) : $item;
		$name   = trim( preg_replace( '/^(لپ ?تاپ|تبلت|آیمک|مینی ?کیس|کیس)\s+(استوک\s+)?/u', '', html_entity_decode( $parent->get_name(), ENT_QUOTES, 'UTF-8' ) ) );
		$name   = mb_substr( preg_replace( '/\s*\|.*$/u', '', $name ), 0, 40 );
		$first  = trim( (string) get_user_meta( $user_id, 'first_name', true ) );
		$user   = get_userdata( $user_id );
		$phone  = get_user_meta( $user_id, 'billing_phone', true ) ?: ( $user ? $user->user_login : '' );

		if ( stocksystem_sms_send_direct( 'cart_reminder', $phone, array( '' !== $first ? $first : __( 'مشتری', 'stocksystem' ), $name ) ) ) {
			update_user_meta( $user_id, '_ss_cart_last_reminder', time() );
		}
	}
}
add_action( 'stocksystem_cart_reminders', 'stocksystem_cart_reminders_run' );
