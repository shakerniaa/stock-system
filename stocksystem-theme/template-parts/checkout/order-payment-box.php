<?php
/**
 * «پرداخت سفارش» block for a bank-transfer order that's still open:
 * either the upload form, or — once a receipt is in — a calm "we have
 * it, we're checking" state with the option to replace it.
 *
 * Shown on order-received (thank-you) and view-order.
 *
 * $args: order (WC_Order)
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$order = isset( $args['order'] ) ? $args['order'] : null;

if ( ! $order ) {
	return;
}

$has_receipt = stocksystem_order_has_receipt( $order );
// phpcs:ignore WordPress.Security.NonceVerification -- display of a redirect result.
$result = isset( $_GET['receipt'] ) ? sanitize_key( wp_unslash( $_GET['receipt'] ) ) : '';
?>
<section class="order-payment<?php echo $has_receipt ? ' has-receipt' : ''; ?>" id="order-payment">
	<?php if ( $result ) : ?>
		<?php list( $tone, $message ) = stocksystem_receipt_result_message( $result ); ?>
		<p class="order-payment__result is-<?php echo esc_attr( $tone ); ?>" role="status"><?php echo esc_html( $message ); ?></p>
	<?php endif; ?>

	<?php if ( $has_receipt ) : ?>
		<div class="order-payment__status">
			<span class="order-payment__status-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 8v4l3 2"></path></svg></span>
			<span>
				<strong><?php esc_html_e( 'فیش واریزی دریافت شد', 'stocksystem' ); ?></strong>
				<span><?php esc_html_e( 'واریز را بررسی می‌کنیم و پس از تأیید، سفارش برای تست نهایی و بسته‌بندی می‌رود. نتیجه با پیامک اطلاع داده می‌شود.', 'stocksystem' ); ?></span>
			</span>
		</div>
		<details class="order-payment__replace">
			<summary><?php esc_html_e( 'فیش اشتباه بود؟ فیش دیگری بفرستید', 'stocksystem' ); ?></summary>
			<?php get_template_part( 'template-parts/checkout/receipt-upload', null, array( 'mode' => 'order', 'order' => $order ) ); ?>
		</details>
	<?php else : ?>
		<div class="order-payment__head">
			<span class="order-payment__title"><?php esc_html_e( 'پرداخت سفارش', 'stocksystem' ); ?></span>
			<span class="order-payment__deadline">
				<?php
				printf(
					/* translators: %s: hours, Persian digits */
					esc_html__( 'سفارش شما تا %s ساعت رزرو است. مبلغ را واریز کنید و فیش را همین‌جا آپلود کنید تا سفارش نهایی شود.', 'stocksystem' ),
					esc_html( stocksystem_to_persian_digits( stocksystem_receipt_deadline_hours() ) )
				);
				?>
			</span>
		</div>

		<?php
		get_template_part(
			'template-parts/checkout/bank-accounts',
			null,
			array(
				'accounts' => stocksystem_bank_accounts(),
				'amount'   => $order->get_total(),
			)
		);
		?>

		<?php get_template_part( 'template-parts/checkout/receipt-upload', null, array( 'mode' => 'order', 'order' => $order ) ); ?>
	<?php endif; ?>
</section>
