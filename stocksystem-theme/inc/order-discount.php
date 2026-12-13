<?php
/**
 * Manual discount on a single order («تخفیف دستی»).
 *
 * The usual case: the item is 102,000,000 and the customer transfers
 * 100,000,000 — the owner types either the discount (2,000,000) or the
 * final amount (100,000,000) in the side box on the order screen, and the
 * order total drops to match before the transfer is confirmed.
 *
 * Stored as one fee line with a negative amount, so it shows up as its own
 * row («تخفیف ویژه») everywhere WooCommerce lists order totals: the
 * customer's order page, the emails, the admin screen and reports. Applying
 * it again replaces the previous one; an amount of 0 removes it.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const STOCKSYSTEM_DISCOUNT_META = '_stocksystem_manual_discount';

/** Statuses where the price can still be changed. */
function stocksystem_discount_editable( WC_Order $order ) {
	return ! $order->has_status( array( 'completed', 'cancelled', 'refunded', 'failed' ) );
}

/** The fee line that holds the manual discount, if any. */
function stocksystem_discount_item( WC_Order $order ) {
	foreach ( $order->get_fees() as $fee ) {
		if ( $fee->get_meta( STOCKSYSTEM_DISCOUNT_META ) ) {
			return $fee;
		}
	}
	return null;
}

/** Current manual discount, as a positive number. */
function stocksystem_discount_amount( WC_Order $order ) {
	$item = stocksystem_discount_item( $order );
	return $item ? abs( (float) $item->get_total() ) : 0;
}

/**
 * Applies (or with 0 removes) the manual discount and recalculates totals.
 *
 * @return true|WP_Error
 */
function stocksystem_apply_order_discount( WC_Order $order, $amount, $reason = '' ) {
	$amount = max( 0, (int) $amount );
	$old    = stocksystem_discount_item( $order );
	$before = (float) $order->get_total() + ( $old ? abs( (float) $old->get_total() ) : 0 );

	if ( $amount >= $before ) {
		return new WP_Error( 'too_much', __( 'تخفیف نمی‌تواند از کل مبلغ سفارش بیشتر باشد.', 'stocksystem' ) );
	}

	if ( $old ) {
		$order->remove_item( $old->get_id() );
	}

	if ( $amount > 0 ) {
		$fee = new WC_Order_Item_Fee();
		$fee->set_name( '' !== $reason ? $reason : __( 'تخفیف ویژه', 'stocksystem' ) );
		$fee->set_tax_status( 'none' );
		$fee->set_amount( -$amount );
		$fee->set_total( -$amount );
		$fee->add_meta_data( STOCKSYSTEM_DISCOUNT_META, '1', true );
		$order->add_item( $fee );
	}

	$order->calculate_totals( false );

	$order->add_order_note(
		$amount > 0
			? sprintf(
				/* translators: 1: discount, 2: new total */
				__( 'تخفیف دستی %1$s اعمال شد؛ مبلغ نهایی سفارش: %2$s', 'stocksystem' ),
				wp_strip_all_tags( wc_price( $amount ) ),
				wp_strip_all_tags( wc_price( $order->get_total() ) )
			)
			: sprintf(
				/* translators: %s: new total */
				__( 'تخفیف دستی برداشته شد؛ مبلغ سفارش: %s', 'stocksystem' ),
				wp_strip_all_tags( wc_price( $order->get_total() ) )
			),
		0,
		true
	);
	$order->save();

	return true;
}

/* -------------------------------------------------------------------------
 * Order screen box
 * ---------------------------------------------------------------------- */

function stocksystem_discount_meta_box() {
	$screens = array( 'shop_order' );
	if ( function_exists( 'wc_get_page_screen_id' ) ) {
		$screens[] = wc_get_page_screen_id( 'shop-order' );
	}
	foreach ( array_unique( $screens ) as $screen ) {
		add_meta_box( 'stocksystem-discount', __( 'تخفیف دستی', 'stocksystem' ), 'stocksystem_render_discount_box', $screen, 'side', 'high' );
	}
}
add_action( 'add_meta_boxes', 'stocksystem_discount_meta_box', 20 );

function stocksystem_render_discount_box( $post_or_order ) {
	$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
	if ( ! $order ) {
		return;
	}

	$current = stocksystem_discount_amount( $order );
	$total   = (float) $order->get_total();
	$base    = $total + $current; // Total before the manual discount.
	$unit    = html_entity_decode( get_woocommerce_currency_symbol( $order->get_currency() ) );

	if ( isset( $_GET['ss_discount'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$code = sanitize_key( wp_unslash( $_GET['ss_discount'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		printf(
			'<div class="notice inline %s" style="margin:0 0 10px"><p>%s</p></div>',
			'ok' === $code ? 'notice-success' : 'notice-error',
			esc_html( 'ok' === $code ? __( 'مبلغ سفارش به‌روز شد.', 'stocksystem' ) : __( 'تخفیف نمی‌تواند از کل مبلغ سفارش بیشتر باشد.', 'stocksystem' ) )
		);
	}

	echo '<p>' . esc_html__( 'مبلغ سفارش:', 'stocksystem' ) . ' <b>' . wp_kses_post( wc_price( $total ) ) . '</b>';
	if ( $current ) {
		echo '<br><span class="description">' . esc_html__( 'با احتساب تخفیف دستی', 'stocksystem' ) . ' ' . wp_kses_post( wc_price( $current ) ) . '</span>';
	}
	echo '</p>';

	if ( ! stocksystem_discount_editable( $order ) ) {
		echo '<p class="description">' . esc_html__( 'مبلغ سفارش تکمیل‌شده یا لغوشده را نمی‌شود تغییر داد.', 'stocksystem' ) . '</p>';
		return;
	}

	$url = wp_nonce_url(
		admin_url( 'admin-post.php?action=stocksystem_order_discount&order=' . $order->get_id() ),
		'stocksystem_order_discount_' . $order->get_id()
	);
	?>
	<div class="ss-discount" data-base="<?php echo esc_attr( $base ); ?>" data-url="<?php echo esc_url( $url ); ?>">
		<p style="margin:0 0 6px">
			<label for="ss-discount-final"><?php echo esc_html( sprintf( /* translators: %s: currency */ __( 'مبلغ نهایی (%s)', 'stocksystem' ), $unit ) ); ?></label>
			<input type="text" id="ss-discount-final" inputmode="numeric" dir="ltr" style="width:100%" placeholder="<?php echo esc_attr( number_format( $total ) ); ?>">
		</p>
		<p style="margin:0 0 6px">
			<label for="ss-discount-amount"><?php esc_html_e( 'یا مبلغ تخفیف', 'stocksystem' ); ?></label>
			<input type="text" id="ss-discount-amount" inputmode="numeric" dir="ltr" style="width:100%" value="<?php echo $current ? esc_attr( number_format( $current ) ) : ''; ?>">
		</p>
		<p style="margin:0 0 8px">
			<label for="ss-discount-reason"><?php esc_html_e( 'عنوان روی فاکتور', 'stocksystem' ); ?></label>
			<input type="text" id="ss-discount-reason" style="width:100%" placeholder="<?php esc_attr_e( 'تخفیف ویژه', 'stocksystem' ); ?>">
		</p>
		<button type="button" class="button button-primary ss-discount-apply" style="width:100%"><?php esc_html_e( 'اعمال روی سفارش', 'stocksystem' ); ?></button>
		<?php if ( $current ) : ?>
			<button type="button" class="button-link ss-discount-remove" style="margin-top:8px;color:#b32d2e"><?php esc_html_e( 'برداشتن تخفیف', 'stocksystem' ); ?></button>
		<?php endif; ?>
	</div>
	<script>
	(function () {
		var box = document.querySelector('.ss-discount');
		if (!box) { return; }
		var base = parseFloat(box.dataset.base) || 0;
		var fin = box.querySelector('#ss-discount-final');
		var amt = box.querySelector('#ss-discount-amount');
		var num = function (v) {
			v = String(v || '').replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); })
				.replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); })
				.replace(/\D/g, '');
			return v ? parseInt(v, 10) : 0;
		};
		var fmt = function (n) { return n ? n.toLocaleString('en-US') : ''; };
		fin.addEventListener('input', function () { var f = num(fin.value); amt.value = f && f < base ? fmt(base - f) : ''; });
		amt.addEventListener('input', function () { var a = num(amt.value); fin.value = a && a < base ? fmt(base - a) : ''; });
		var go = function (amount) {
			var reason = box.querySelector('#ss-discount-reason').value.trim();
			window.location = box.dataset.url + '&amount=' + amount + (reason ? '&reason=' + encodeURIComponent(reason) : '');
		};
		box.querySelector('.ss-discount-apply').addEventListener('click', function () {
			var a = num(amt.value);
			if (!a) { alert('مبلغ تخفیف یا مبلغ نهایی را بنویس.'); return; }
			if (a >= base) { alert('تخفیف از کل مبلغ سفارش بیشتر است.'); return; }
			if (confirm('مبلغ سفارش ' + fmt(base - a) + ' می‌شود (تخفیف ' + fmt(a) + '). ادامه؟')) { go(a); }
		});
		var rm = box.querySelector('.ss-discount-remove');
		if (rm) { rm.addEventListener('click', function () { if (confirm('تخفیف برداشته شود؟')) { go(0); } }); }
	})();
	</script>
	<?php
}

function stocksystem_handle_order_discount() {
	$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;

	if ( ! current_user_can( 'edit_shop_orders' ) || ! check_admin_referer( 'stocksystem_order_discount_' . $order_id ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ), 403 );
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		wp_die( esc_html__( 'سفارش پیدا نشد.', 'stocksystem' ) );
	}

	$code = 'err';
	if ( stocksystem_discount_editable( $order ) ) {
		$amount = (int) preg_replace( '/\D/', '', stocksystem_to_latin_digits( isset( $_GET['amount'] ) ? sanitize_text_field( wp_unslash( $_GET['amount'] ) ) : '' ) );
		$reason = isset( $_GET['reason'] ) ? sanitize_text_field( wp_unslash( $_GET['reason'] ) ) : '';
		$code   = true === stocksystem_apply_order_discount( $order, $amount, mb_substr( $reason, 0, 60 ) ) ? 'ok' : 'err';
	}

	wp_safe_redirect( add_query_arg( 'ss_discount', $code, $order->get_edit_order_url() ) );
	exit;
}
add_action( 'admin_post_stocksystem_order_discount', 'stocksystem_handle_order_discount' );
