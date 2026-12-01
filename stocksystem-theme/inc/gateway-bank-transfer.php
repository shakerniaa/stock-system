<?php
/**
 * «کارت‌به‌کارت یا واریز به حساب» — the shop's only payment method
 * until an online gateway is available.
 *
 * WooCommerce ships `bacs`, but its account table is plain <td>s with
 * English labels, it has no card-number or IBAN concept, and it has
 * nowhere to attach a receipt. This gateway shows the numbers the way
 * an Iranian customer expects (card number in 4-digit blocks, شبا with
 * the IR prefix, one-tap copy) and hands the order to the receipt flow
 * in inc/order-receipt.php.
 *
 * Settings deliberately live on the theme's «پرداخت بانکی» page rather
 * than in WooCommerce's gateway screen, so the owner edits bank details
 * in the same place as the rest of the shop's content.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function stocksystem_register_bank_gateway( $gateways ) {
	$gateways[] = 'WC_Gateway_Stocksystem_Bank';

	return $gateways;
}
add_filter( 'woocommerce_payment_gateways', 'stocksystem_register_bank_gateway' );

function stocksystem_init_bank_gateway() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) || class_exists( 'WC_Gateway_Stocksystem_Bank' ) ) {
		return;
	}

	class WC_Gateway_Stocksystem_Bank extends WC_Payment_Gateway {

		public function __construct() {
			$this->id                 = 'stocksystem_bank';
			$this->has_fields         = true;
			$this->method_title       = __( 'واریز به حساب (قالب استوک سیستم)', 'stocksystem' );
			$this->method_description = __( 'شماره حساب، شماره کارت و شبا را در «استوک سیستم ← پرداخت بانکی» وارد کن. مشتری پس از ثبت سفارش فیش واریزی را آپلود می‌کند.', 'stocksystem' );
			$this->order_button_text  = __( 'ثبت سفارش', 'stocksystem' );

			$this->init_form_fields();
			$this->init_settings();

			$this->title       = stocksystem_opt( 'payx', 'method_title' );
			$this->description = stocksystem_opt( 'payx', 'instructions' );
			// A shop with no bank numbers entered yet must not offer a
			// method that leads to a blank screen.
			$this->enabled = ( 'no' === $this->get_option( 'enabled', 'yes' ) || ! stocksystem_has_bank_accounts() ) ? 'no' : 'yes';

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		}

		public function init_form_fields() {
			$this->form_fields = array(
				'enabled' => array(
					'title'   => __( 'فعال/غیرفعال', 'stocksystem' ),
					'type'    => 'checkbox',
					'label'   => __( 'پرداخت با واریز به حساب فعال باشد', 'stocksystem' ),
					'default' => 'yes',
				),
				'note'    => array(
					'title'       => __( 'شماره‌ها', 'stocksystem' ),
					'type'        => 'title',
					'description' => sprintf(
						/* translators: %s: admin page URL */
						__( 'عنوان، توضیح و شماره‌های حساب از این صفحه خوانده می‌شود: <a href="%s">پرداخت بانکی</a>', 'stocksystem' ),
						esc_url( admin_url( 'admin.php?page=stocksystem-payx' ) )
					),
				),
			);
		}

		/** The payment step: how to pay, and where. */
		public function payment_fields() {
			$accounts = stocksystem_bank_accounts();

			if ( $this->description ) {
				echo '<p class="bank-transfer__intro">' . esc_html( $this->description ) . '</p>';
			}

			if ( empty( $accounts ) ) {
				echo '<p class="bank-transfer__empty">' . esc_html__( 'شمارهٔ حساب هنوز ثبت نشده است. لطفاً برای پرداخت تماس بگیرید.', 'stocksystem' ) . '</p>';
				return;
			}

			get_template_part(
				'template-parts/checkout/bank-accounts',
				null,
				array(
					'accounts' => $accounts,
					'amount'   => WC()->cart ? WC()->cart->get_total( 'edit' ) : 0,
				)
			);

			stocksystem_checkout_receipt_field();
		}

		/**
		 * Nothing is captured here — the money moves in the customer's
		 * own bank app. The order is parked on-hold (stock reserved)
		 * until a receipt arrives and the owner confirms it.
		 */
		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );

			if ( ! $order ) {
				return array( 'result' => 'failure' );
			}

			$order->update_status(
				'on-hold',
				stocksystem_order_has_receipt( $order )
					? __( 'فیش واریزی رسیده؛ منتظر بررسی واریز.', 'stocksystem' )
					: sprintf(
						/* translators: %s: deadline in hours, Persian digits */
						__( 'در انتظار واریز و آپلود فیش (مهلت %s ساعت).', 'stocksystem' ),
						stocksystem_to_persian_digits( stocksystem_receipt_deadline_hours() )
					)
			);

			wc_reduce_stock_levels( $order_id );

			if ( WC()->cart ) {
				WC()->cart->empty_cart();
			}

			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}

		/** Repeated on the thank-you page and in the order emails. */
		public function thankyou_page( $order_id ) {
			// Rendered by inc/order-receipt.php instead, which also has
			// the upload form; nothing to add here.
		}
	}
}
// The theme loads after plugins_loaded, so WooCommerce's classes are
// already autoloadable here; defining the class now (rather than on a
// later hook) means it exists however early something asks for gateways.
stocksystem_init_bank_gateway();

/**
 * The dev/offline gateway from the build phase has no place next to a
 * real one — two "pay later" buttons is just a way to lose an order.
 */
function stocksystem_hide_placeholder_gateways( $gateways ) {
	if ( is_admin() ) {
		return $gateways;
	}

	if ( isset( $gateways['stocksystem_bank'] ) && 'yes' === $gateways['stocksystem_bank']->enabled ) {
		unset( $gateways['stocksystem_dev'], $gateways['bacs'], $gateways['cheque'] );

		// Cash only makes sense when the customer is standing in the
		// shop. A parcel sent پس‌کرایه with Tipax can't be paid in cash
		// to us, so «پرداخت در محل» is only offered with in-store pickup.
		if ( isset( $gateways['cod'] ) && ! stocksystem_chosen_shipping_is_pickup() ) {
			unset( $gateways['cod'] );
		}
	}

	return $gateways;
}
add_filter( 'woocommerce_available_payment_gateways', 'stocksystem_hide_placeholder_gateways', 20 );

/** Whether every chosen shipping rate in the session is in-store pickup. */
function stocksystem_chosen_shipping_is_pickup() {
	if ( ! WC()->session ) {
		return false;
	}

	$chosen = (array) WC()->session->get( 'chosen_shipping_methods', array() );

	if ( empty( $chosen ) ) {
		return false;
	}

	foreach ( $chosen as $rate_id ) {
		if ( 0 !== strpos( (string) $rate_id, 'local_pickup' ) && 0 !== strpos( (string) $rate_id, 'pickup_location' ) ) {
			return false;
		}
	}

	return true;
}
