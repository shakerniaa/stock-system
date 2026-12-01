<?php
/**
 * Store e-mails about orders.
 *
 * WooCommerce already e-mails the store on a new order, a cancelled order
 * and a failed order («ووکامرس ← تنظیمات ← ایمیل‌ها»). Unless a recipient
 * was typed there, those now go to the same address as every other store
 * notice («استوک سیستم ← ایمیل و پیامک»), so there is one place to change it.
 *
 * Also: accounts made from a phone number carry a placeholder address on
 * a domain that doesn't exist; mail to it is dropped instead of bouncing
 * (bounces hurt the host's mail reputation).
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** WooCommerce's store-facing e-mails. */
function stocksystem_store_order_email_ids() {
	return array( 'new_order', 'cancelled_order', 'failed_order' );
}

function stocksystem_store_order_email_recipient( $recipient, $object = null, $email = null ) {
	$id = is_object( $email ) && isset( $email->id ) ? $email->id : str_replace( 'woocommerce_email_recipient_', '', current_filter() );

	$settings = get_option( 'woocommerce_' . $id . '_settings' );
	$typed    = is_array( $settings ) && ! empty( $settings['recipient'] ) ? trim( $settings['recipient'] ) : '';

	// Only when nobody set a recipient in WooCommerce (it then defaults to the site admin).
	if ( '' === $typed || get_option( 'admin_email' ) === $typed ) {
		return stocksystem_notify_email( 'order' );
	}

	return $recipient;
}
foreach ( stocksystem_store_order_email_ids() as $stocksystem_email_id ) {
	add_filter( 'woocommerce_email_recipient_' . $stocksystem_email_id, 'stocksystem_store_order_email_recipient', 10, 3 );
}
unset( $stocksystem_email_id );

/** Strips placeholder (phone-account) addresses from every outgoing mail. */
function stocksystem_strip_placeholder_recipients( $atts ) {
	$to = is_array( $atts['to'] ) ? $atts['to'] : explode( ',', (string) $atts['to'] );

	$atts['to'] = array_values(
		array_filter(
			array_map( 'trim', $to ),
			function ( $address ) {
				return '' !== $address && false === stripos( $address, '@' . STOCKSYSTEM_OTP_PLACEHOLDER_EMAIL_DOMAIN );
			}
		)
	);

	return $atts;
}
add_filter( 'wp_mail', 'stocksystem_strip_placeholder_recipients', 5 );

/** Nobody left to send to: report success quietly instead of a mail error. */
function stocksystem_skip_empty_mail( $return, $atts ) {
	return ( null === $return && empty( $atts['to'] ) ) ? true : $return;
}
add_filter( 'pre_wp_mail', 'stocksystem_skip_empty_mail', 10, 2 );
