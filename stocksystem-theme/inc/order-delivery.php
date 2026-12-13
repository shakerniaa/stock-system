<?php
/**
 * «تحویل شد» without the owner having to chase it.
 *
 * Two ways an order in «تحویل به پیک/پست» becomes «تکمیل شده»:
 *  1. The customer taps «سفارش را تحویل گرفتم» on their order page or the
 *     tracking page.
 *  2. Nobody does anything: N days after it was handed to the carrier
 *     (setting, default 5) it completes on its own.
 * The owner's «✓ مشتری تحویل گرفت» button still works too. Whichever comes
 * first sets the completion date, which starts the warranty/return clock.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const STOCKSYSTEM_SHIPPED_META = '_stocksystem_shipped_at';

function stocksystem_delivery_admin_fields( $pages ) {
	if ( ! isset( $pages['payx'] ) ) {
		return $pages;
	}
	$pages['payx']['sections'][] = array(
		'title'  => __( 'تکمیل خودکار سفارش‌های ارسال‌شده', 'stocksystem' ),
		'help'   => __( 'سفارشی که در وضعیت «تحویل به پیک/پست» است، اگر مشتری زودتر دکمهٔ «تحویل گرفتم» را نزند، این تعداد روز بعد از ارسال خودکار «تکمیل شده» می‌شود (پیامک «تحویل شد» هم می‌رود). ۰ یعنی خاموش.', 'stocksystem' ),
		'fields' => array(
			'auto_complete_days' => array(
				'type'    => 'text',
				'label'   => __( 'تکمیل خودکار بعد از (روز)', 'stocksystem' ),
				'default' => '5',
			),
		),
	);
	return $pages;
}
add_filter( 'stocksystem_admin_pages', 'stocksystem_delivery_admin_fields', 33 );

function stocksystem_auto_complete_days() {
	$raw = stocksystem_opt( 'payx', 'auto_complete_days' );
	$raw = ( null === $raw || '' === $raw ) ? '5' : (string) $raw;
	return max( 0, (int) stocksystem_to_latin_digits( $raw ) );
}

/** When the order went to the carrier (older orders: last modified). */
function stocksystem_shipped_at( WC_Order $order ) {
	$at = (int) $order->get_meta( STOCKSYSTEM_SHIPPED_META );
	if ( ! $at && $order->get_date_modified() ) {
		$at = $order->get_date_modified()->getTimestamp();
	}
	return $at;
}

/** Timestamp it will complete on its own, or 0. */
function stocksystem_auto_complete_at( WC_Order $order ) {
	$days = stocksystem_auto_complete_days();
	if ( ! $days || ! $order->has_status( 'with-courier' ) ) {
		return 0;
	}
	return stocksystem_shipped_at( $order ) + $days * DAY_IN_SECONDS;
}

function stocksystem_mark_shipped_at( $order_id, $order = null ) {
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
	if ( $order ) {
		$order->update_meta_data( STOCKSYSTEM_SHIPPED_META, time() );
		$order->save_meta_data();
	}
}
add_action( 'woocommerce_order_status_with-courier', 'stocksystem_mark_shipped_at', 5, 2 );

/* -------------------------------------------------------------------------
 * Automatic completion (twice a day)
 * ---------------------------------------------------------------------- */

function stocksystem_schedule_auto_complete() {
	if ( ! wp_next_scheduled( 'stocksystem_auto_complete_orders' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', 'stocksystem_auto_complete_orders' );
	}
}
add_action( 'init', 'stocksystem_schedule_auto_complete' );

function stocksystem_run_auto_complete() {
	if ( ! stocksystem_auto_complete_days() ) {
		return;
	}
	$orders = wc_get_orders(
		array(
			'status' => array( 'with-courier' ),
			'limit'  => 200,
		)
	);
	foreach ( $orders as $order ) {
		$at = stocksystem_auto_complete_at( $order );
		if ( $at && time() >= $at ) {
			$order->update_status(
				'completed',
				sprintf( /* translators: %s: days */ __( 'تکمیل خودکار: %s روز از ارسال گذشت و مشتری اعلام مشکلی نکرد.', 'stocksystem' ), stocksystem_to_persian_digits( stocksystem_auto_complete_days() ) )
			);
		}
	}
}
add_action( 'stocksystem_auto_complete_orders', 'stocksystem_run_auto_complete' );

/* -------------------------------------------------------------------------
 * Customer button «سفارش را تحویل گرفتم»
 * ---------------------------------------------------------------------- */

/** Order page, orders list and tracking page all render the timeline. */
function stocksystem_render_received_button( WC_Order $order ) {
	if ( ! $order->has_status( 'with-courier' ) ) {
		return;
	}
	$at = stocksystem_auto_complete_at( $order );
	?>
	<form class="order-received" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
		onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( __( 'سفارش را سالم تحویل گرفتید؟', 'stocksystem' ) ) ); ?>);">
		<input type="hidden" name="action" value="stocksystem_customer_received">
		<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">
		<input type="hidden" name="key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
		<button type="submit" class="btn btn--primary"><?php esc_html_e( '✓ سفارش را تحویل گرفتم', 'stocksystem' ); ?></button>
		<span class="order-received__hint">
			<?php esc_html_e( 'بسته به دستتان رسید؟ این دکمه را بزنید.', 'stocksystem' ); ?>
			<?php if ( $at ) : ?>
				<?php echo esc_html( sprintf( /* translators: %s: date */ __( 'در غیر این صورت %s خودکار تحویل‌شده ثبت می‌شود؛ اگر تا آن روز نرسید با ما تماس بگیرید.', 'stocksystem' ), stocksystem_jdate( 'j F', $at ) ) ); ?>
			<?php endif; ?>
		</span>
	</form>
	<?php
}
add_action( 'stocksystem_order_timeline_after', 'stocksystem_render_received_button' );

function stocksystem_handle_customer_received() {
	$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
	$key      = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
	$order    = wc_get_order( $order_id );
	$back     = wp_get_referer();
	$done     = false;

	// The order key is only shown to whoever can already see the order.
	if ( $order && '' !== $key && hash_equals( $order->get_order_key(), $key ) && $order->has_status( 'with-courier' ) ) {
		$order->update_status( 'completed', __( 'مشتری خودش «تحویل گرفتم» را زد.', 'stocksystem' ) );
		$done = true;
	}

	wp_safe_redirect( add_query_arg( 'ss_received', $done ? '1' : '0', $back ? $back : home_url( '/' ) ) );
	exit;
}
add_action( 'admin_post_stocksystem_customer_received', 'stocksystem_handle_customer_received' );
add_action( 'admin_post_nopriv_stocksystem_customer_received', 'stocksystem_handle_customer_received' );
