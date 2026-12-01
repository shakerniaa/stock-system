<?php
/**
 * Bank account cards — card number, account number and شبا with a
 * one-tap copy button each, plus the amount to transfer.
 *
 * Used at the payment step (inside the gateway's payment box) and on
 * the order-received / view-order pages above the receipt upload.
 *
 * $args:
 *   accounts (array)  rows from stocksystem_bank_accounts()
 *   amount   (float)  amount to transfer; 0 hides the amount line
 *   compact  (bool)   tighter layout for the order page
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$accounts = isset( $args['accounts'] ) ? (array) $args['accounts'] : array();
$amount   = isset( $args['amount'] ) ? (float) $args['amount'] : 0;

if ( empty( $accounts ) ) {
	return;
}

$copy_label = __( 'کپی', 'stocksystem' );
$copy_icon  = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"></rect><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"></path></svg>';
?>
<div class="bank-transfer">
	<?php if ( $amount > 0 ) : ?>
		<div class="bank-transfer__amount">
			<span><?php esc_html_e( 'مبلغ قابل واریز', 'stocksystem' ); ?></span>
			<strong><?php echo wp_kses_post( wc_price( $amount ) ); ?></strong>
		</div>
	<?php endif; ?>

	<?php foreach ( $accounts as $account ) : ?>
		<div class="bank-transfer__card">
			<?php if ( $account['bank'] || $account['owner'] ) : ?>
				<div class="bank-transfer__head">
					<?php if ( $account['bank'] ) : ?>
						<span class="bank-transfer__bank"><?php echo esc_html( $account['bank'] ); ?></span>
					<?php endif; ?>
					<?php if ( $account['owner'] ) : ?>
						<span class="bank-transfer__owner">
							<?php
							printf(
								/* translators: %s: account holder name */
								esc_html__( 'به نام %s', 'stocksystem' ),
								'<strong>' . esc_html( $account['owner'] ) . '</strong>'
							);
							?>
						</span>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<dl class="bank-transfer__rows">
				<?php
				$rows = array(
					'card'    => array( __( 'شمارهٔ کارت', 'stocksystem' ), $account['card'] ? stocksystem_format_card_number( $account['card'] ) : '', $account['card'] ),
					'account' => array( __( 'شمارهٔ حساب', 'stocksystem' ), $account['account'], $account['account'] ),
					'iban'    => array( __( 'شمارهٔ شبا', 'stocksystem' ), $account['iban'] ? stocksystem_format_iban( $account['iban'] ) : '', $account['iban'] ),
				);

				foreach ( $rows as $key => $row ) :
					if ( '' === $row[1] ) {
						continue;
					}
					?>
					<div class="bank-transfer__row bank-transfer__row--<?php echo esc_attr( $key ); ?>">
						<dt><?php echo esc_html( $row[0] ); ?></dt>
						<dd>
							<span class="bank-transfer__value ltr"><?php echo esc_html( $row[1] ); ?></span>
							<button type="button" class="bank-transfer__copy" data-copy="<?php echo esc_attr( $row[2] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: field name */ __( 'کپی %s', 'stocksystem' ), $row[0] ) ); ?>">
								<?php echo $copy_icon; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG. ?>
								<span><?php echo esc_html( $copy_label ); ?></span>
							</button>
						</dd>
					</div>
				<?php endforeach; ?>
			</dl>
		</div>
	<?php endforeach; ?>
</div>
