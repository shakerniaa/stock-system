<?php
/**
 * Receipt picker. Two modes:
 *
 *  checkout — sits inside the payment step. The file is sent on its own
 *             by assets/js/checkout.js the moment it's chosen (WooCommerce's
 *             AJAX checkout can't carry files), so there's no <form> here.
 *  order    — a real form posting to admin-post.php, used on the
 *             order-received and view-order pages.
 *
 * $args:
 *   mode     'checkout' | 'order'
 *   uploaded (bool)     checkout: a receipt is already parked in the session
 *   order    (WC_Order) order mode only
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mode     = isset( $args['mode'] ) && 'order' === $args['mode'] ? 'order' : 'checkout';
$uploaded = ! empty( $args['uploaded'] );
$order    = isset( $args['order'] ) ? $args['order'] : null;
$note     = stocksystem_opt( 'payx', 'receipt_note' );
$accept   = '.jpg,.jpeg,.png,.webp,.heic,.pdf,image/*,application/pdf';
$hours    = stocksystem_to_persian_digits( stocksystem_receipt_deadline_hours() );

$icon_upload = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4"></path><path d="M7 9l5-5 5 5"></path><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"></path></svg>';
$icon_done   = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"></path></svg>';
?>
<?php if ( 'checkout' === $mode ) : ?>
	<div class="receipt-upload<?php echo $uploaded ? ' is-uploaded' : ''; ?>" data-receipt-upload>
		<span class="receipt-upload__title"><?php esc_html_e( 'آپلود فیش واریزی', 'stocksystem' ); ?></span>
		<?php if ( $note ) : ?>
			<p class="receipt-upload__note"><?php echo esc_html( $note ); ?></p>
		<?php endif; ?>

		<label class="receipt-upload__drop" data-receipt-drop>
			<input type="file" class="receipt-upload__input" accept="<?php echo esc_attr( $accept ); ?>" data-receipt-input>
			<span class="receipt-upload__icon" data-receipt-icon-idle><?php echo $icon_upload; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
			<span class="receipt-upload__icon receipt-upload__icon--done" data-receipt-icon-done><?php echo $icon_done; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
			<span class="receipt-upload__text">
				<span class="receipt-upload__label" data-receipt-label
					data-idle="<?php esc_attr_e( 'انتخاب تصویر یا PDF فیش', 'stocksystem' ); ?>"
					data-busy="<?php esc_attr_e( 'در حال آپلود…', 'stocksystem' ); ?>"
					data-done="<?php esc_attr_e( 'فیش آپلود شد', 'stocksystem' ); ?>"
				><?php echo $uploaded ? esc_html__( 'فیش آپلود شد', 'stocksystem' ) : esc_html__( 'انتخاب تصویر یا PDF فیش', 'stocksystem' ); ?></span>
				<span class="receipt-upload__hint" data-receipt-hint><?php esc_html_e( 'JPG، PNG یا PDF · حداکثر ۵ مگابایت', 'stocksystem' ); ?></span>
			</span>
		</label>
		<button type="button" class="receipt-upload__remove" data-receipt-remove><?php esc_html_e( 'حذف و انتخاب دوباره', 'stocksystem' ); ?></button>

		<p class="receipt-upload__later">
			<?php
			printf(
				/* translators: %s: hours, Persian digits */
				esc_html__( 'الان امکان واریز ندارید؟ سفارش را ثبت کنید؛ تا %s ساعت برایتان رزرو می‌ماند و فیش را بعداً از صفحهٔ سفارش آپلود می‌کنید.', 'stocksystem' ),
				esc_html( $hours )
			);
			?>
		</p>
	</div>
<?php elseif ( $order ) : ?>
	<form class="receipt-upload receipt-upload--order" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-receipt-form>
		<input type="hidden" name="action" value="stocksystem_upload_receipt">
		<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">
		<input type="hidden" name="order_key" value="<?php echo esc_attr( $order->get_order_key() ); ?>">
		<?php wp_nonce_field( 'stocksystem_receipt_' . $order->get_id() ); ?>

		<span class="receipt-upload__title"><?php esc_html_e( 'آپلود فیش واریزی', 'stocksystem' ); ?></span>
		<?php if ( $note ) : ?>
			<p class="receipt-upload__note"><?php echo esc_html( $note ); ?></p>
		<?php endif; ?>

		<label class="receipt-upload__drop">
			<input type="file" name="receipt" class="receipt-upload__input" accept="<?php echo esc_attr( $accept ); ?>" required data-receipt-order-input>
			<span class="receipt-upload__icon"><?php echo $icon_upload; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?></span>
			<span class="receipt-upload__text">
				<span class="receipt-upload__label" data-receipt-order-label><?php esc_html_e( 'انتخاب تصویر یا PDF فیش', 'stocksystem' ); ?></span>
				<span class="receipt-upload__hint"><?php esc_html_e( 'JPG، PNG یا PDF · حداکثر ۵ مگابایت', 'stocksystem' ); ?></span>
			</span>
		</label>
		<button type="submit" class="btn btn--primary btn--block"><?php esc_html_e( 'ارسال فیش', 'stocksystem' ); ?></button>
	</form>
<?php endif; ?>
