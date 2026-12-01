<?php
/**
 * Phone verification at checkout, and the account that comes with it.
 *
 * The phone number is how this shop reaches a customer (order SMS,
 * courier call, receipt follow-up), so an order can't be placed on an
 * unverified one. The customer taps «ارسال کد تأیید» next to the phone
 * field, types the 4-digit SMS code, and the number is marked verified
 * in their WooCommerce session. A logged-in customer whose account is
 * already on that number skips the step (they proved it at login).
 *
 * When the order is created, the verified number becomes the customer's
 * account — the existing one if the number is known, a new one if not —
 * and they're signed in, so «پیگیری سفارش» and «سفارش‌های من» just work
 * with no password ever being asked for. That is the same login-or-
 * register logic as the OTP login form (inc/otp-auth.php).
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STOCKSYSTEM_CHECKOUT_PHONE_SESSION_KEY', 'stocksystem_verified_phone' );

/**
 * The phone number this visitor has proven they own, or ''.
 * Session first (verified at this checkout), then the account.
 */
function stocksystem_checkout_verified_phone() {
	if ( WC()->session ) {
		$phone = (string) WC()->session->get( STOCKSYSTEM_CHECKOUT_PHONE_SESSION_KEY, '' );
		if ( $phone ) {
			return $phone;
		}
	}

	if ( is_user_logged_in() ) {
		$user = wp_get_current_user();

		// OTP-created accounts use the phone as the login, so that is
		// as good as a verification.
		if ( stocksystem_is_valid_phone( $user->user_login ) ) {
			return $user->user_login;
		}

		$meta = stocksystem_normalize_phone( (string) get_user_meta( $user->ID, 'stocksystem_phone_verified', true ) );
		if ( stocksystem_is_valid_phone( $meta ) ) {
			return $meta;
		}
	}

	return '';
}

/** Whether $phone (any format) is the verified one. */
function stocksystem_checkout_phone_is_verified( $phone ) {
	$phone = stocksystem_normalize_phone( (string) $phone );

	return $phone && stocksystem_checkout_verified_phone() === $phone;
}

function stocksystem_ajax_checkout_verify_phone() {
	check_ajax_referer( 'stocksystem_otp', 'nonce' );

	$phone = stocksystem_normalize_phone( $_POST['phone'] ?? '' );
	$code  = preg_replace( '/\D/', '', stocksystem_to_latin_digits( sanitize_text_field( wp_unslash( $_POST['code'] ?? '' ) ) ) );

	$checked = stocksystem_otp_check_code( $phone, $code );

	if ( is_wp_error( $checked ) ) {
		stocksystem_otp_send_error( $checked );
	}

	if ( ! WC()->session ) {
		wp_send_json_error( array( 'message' => __( 'نشست خرید پیدا نشد. صفحه را تازه کنید.', 'stocksystem' ) ) );
	}

	if ( ! WC()->session->has_session() ) {
		WC()->session->set_customer_session_cookie( true );
	}

	WC()->session->set( STOCKSYSTEM_CHECKOUT_PHONE_SESSION_KEY, $phone );

	wp_send_json_success(
		array(
			'phone'   => $phone,
			'message' => __( 'شمارهٔ موبایل تأیید شد.', 'stocksystem' ),
		)
	);
}
add_action( 'wp_ajax_stocksystem_checkout_verify_phone', 'stocksystem_ajax_checkout_verify_phone' );
add_action( 'wp_ajax_nopriv_stocksystem_checkout_verify_phone', 'stocksystem_ajax_checkout_verify_phone' );

/**
 * The verify widget, appended inside the phone field's own row so it
 * sits right under the input. Phrasing content only (span/button/
 * input): it lives inside WooCommerce's <p class="form-row">.
 */
function stocksystem_phone_field_verify_ui( $field, $key, $args, $value ) {
	if ( 'billing_phone' !== $key || ! is_checkout() || is_wc_endpoint_url() ) {
		return $field;
	}

	$verified_phone = stocksystem_checkout_verified_phone();
	$current        = stocksystem_normalize_phone( (string) $value );
	$is_verified    = $current && $current === $verified_phone;

	ob_start();
	?>
	<span class="phone-verify" data-phone-verify data-state="<?php echo $is_verified ? 'verified' : 'idle'; ?>" data-verified-phone="<?php echo esc_attr( $verified_phone ); ?>">
		<span class="phone-verify__idle">
			<button type="button" class="btn btn--outline phone-verify__send" data-pv-send><?php esc_html_e( 'ارسال کد تأیید', 'stocksystem' ); ?></button>
			<span class="phone-verify__why"><?php esc_html_e( 'برای ثبت سفارش، شماره با کد پیامکی تأیید می‌شود. حساب کاربری‌تان هم با همین شماره ساخته می‌شود.', 'stocksystem' ); ?></span>
		</span>
		<span class="phone-verify__sent">
			<span class="phone-verify__sent-label" data-pv-sent-label></span>
			<span class="phone-verify__code-row">
				<input type="text" class="phone-verify__code ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="4" placeholder="<?php esc_attr_e( 'کد ۴ رقمی', 'stocksystem' ); ?>" aria-label="<?php esc_attr_e( 'کد تأیید پیامکی', 'stocksystem' ); ?>" data-pv-code>
				<button type="button" class="btn btn--primary phone-verify__check" data-pv-check><?php esc_html_e( 'تأیید', 'stocksystem' ); ?></button>
			</span>
			<span class="phone-verify__links">
				<button type="button" class="phone-verify__link" data-pv-resend disabled><?php esc_html_e( 'ارسال دوباره', 'stocksystem' ); ?></button>
				<button type="button" class="phone-verify__link" data-pv-change><?php esc_html_e( 'ویرایش شماره', 'stocksystem' ); ?></button>
			</span>
		</span>
		<span class="phone-verify__done">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"></path></svg>
			<span><?php esc_html_e( 'شمارهٔ موبایل تأیید شد', 'stocksystem' ); ?></span>
			<button type="button" class="phone-verify__link" data-pv-change><?php esc_html_e( 'تغییر شماره', 'stocksystem' ); ?></button>
		</span>
		<span class="phone-verify__msg" data-pv-msg role="status" aria-live="polite"></span>
	</span>
	<?php
	$ui = ob_get_clean();

	$pos = strrpos( $field, '</p>' );

	return false === $pos ? $field . $ui : substr( $field, 0, $pos ) . $ui . substr( $field, $pos );
}
add_filter( 'woocommerce_form_field_tel', 'stocksystem_phone_field_verify_ui', 10, 4 );

/** No order on an unverified number. */
function stocksystem_checkout_require_verified_phone( $data, $errors ) {
	$phone = stocksystem_normalize_phone( (string) ( $data['billing_phone'] ?? '' ) );

	if ( ! stocksystem_is_valid_phone( $phone ) ) {
		return; // The format error is reported by stocksystem_validate_checkout().
	}

	if ( ! stocksystem_checkout_phone_is_verified( $phone ) ) {
		$errors->add(
			'billing_phone_unverified',
			__( 'شمارهٔ موبایل را با کد پیامکی تأیید کنید (دکمهٔ «ارسال کد تأیید» زیر شماره).', 'stocksystem' ),
			array( 'id' => 'billing_phone' )
		);
	}
}
add_action( 'woocommerce_after_checkout_validation', 'stocksystem_checkout_require_verified_phone', 20, 2 );

/**
 * Accounts are made from the verified phone, so WooCommerce's own
 * "create an account / choose a password" fields and the login
 * reminder would only be a second, competing way in.
 */
add_filter( 'pre_option_woocommerce_enable_guest_checkout', function () { return 'yes'; } );
add_filter( 'pre_option_woocommerce_enable_signup_and_login_from_checkout', function () { return 'no'; } );
add_filter( 'pre_option_woocommerce_enable_checkout_login_reminder', function () { return 'no'; } );
add_filter( 'woocommerce_checkout_registration_required', '__return_false' );
add_filter( 'woocommerce_checkout_registration_enabled', '__return_false' );

/**
 * Ties the new order to the customer's account (finding or creating it
 * from the verified phone) and signs them in.
 */
function stocksystem_checkout_attach_account( $order_id, $posted_data, $order ) {
	if ( ! $order instanceof WC_Order ) {
		$order = wc_get_order( $order_id );
	}

	if ( ! $order ) {
		return;
	}

	$phone = stocksystem_normalize_phone( (string) $order->get_billing_phone() );

	if ( ! stocksystem_checkout_phone_is_verified( $phone ) ) {
		return;
	}

	$user_id = (int) $order->get_customer_id();

	if ( ! $user_id ) {
		$name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$user = stocksystem_find_or_create_user_by_phone( $phone, $name );

		if ( is_wp_error( $user ) ) {
			$order->add_order_note( sprintf( /* translators: %s: error */ __( 'ساخت حساب مشتری انجام نشد: %s', 'stocksystem' ), $user->get_error_message() ) );
			return;
		}

		$user_id = $user->ID;
		$order->set_customer_id( $user_id );
		$order->save();
	}

	// The account remembers the address, so next time it's prefilled.
	$customer = new WC_Customer( $user_id );
	foreach ( array( 'first_name', 'last_name', 'state', 'city', 'address_1', 'address_2', 'postcode' ) as $prop ) {
		$getter = 'get_billing_' . $prop;
		$setter = 'set_billing_' . $prop;
		if ( $order->$getter() ) {
			$customer->$setter( $order->$getter() );
		}
	}
	$customer->set_billing_country( 'IR' );
	$customer->set_billing_phone( $phone );

	if ( ! $customer->get_first_name() && $order->get_billing_first_name() ) {
		$customer->set_first_name( $order->get_billing_first_name() );
		$customer->set_last_name( $order->get_billing_last_name() );
		$customer->set_display_name( trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) );
	}

	// A real email replaces the placeholder the OTP account was made with.
	$email = (string) $order->get_billing_email();
	if ( is_email( $email ) && false !== strpos( $customer->get_email(), '@' . STOCKSYSTEM_OTP_PLACEHOLDER_EMAIL_DOMAIN ) ) {
		$owner = email_exists( $email );
		if ( ! $owner || (int) $owner === $user_id ) {
			$customer->set_email( $email );
		}
	}
	if ( is_email( $email ) ) {
		$customer->set_billing_email( $email );
	}

	$customer->save();
	update_user_meta( $user_id, 'stocksystem_phone_verified', $phone );

	if ( ! is_user_logged_in() ) {
		$user = get_user_by( 'id', $user_id );
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true );
		do_action( 'wp_login', $user->user_login, $user );
	}

	if ( WC()->session ) {
		WC()->session->set( STOCKSYSTEM_CHECKOUT_PHONE_SESSION_KEY, null );
	}
}
add_action( 'woocommerce_checkout_order_processed', 'stocksystem_checkout_attach_account', 1, 3 );

/**
 * Prefills for a signed-in customer. woocommerce_checkout_get_value is a
 * short-circuit (null = "let WooCommerce decide"), so this returns null
 * for everything it doesn't own.
 *
 *  - phone: the saved billing phone, else the login if it is a phone.
 *  - email: never the placeholder address an OTP account was made with.
 */
function stocksystem_checkout_prefill( $value, $input ) {
	if ( null !== $value || ! is_user_logged_in() || ! in_array( $input, array( 'billing_phone', 'billing_email' ), true ) ) {
		return $value;
	}

	$user     = wp_get_current_user();
	$customer = WC()->customer;

	if ( 'billing_phone' === $input ) {
		$saved = $customer ? (string) $customer->get_billing_phone() : '';
		if ( '' === $saved && stocksystem_is_valid_phone( $user->user_login ) ) {
			return $user->user_login;
		}
		return null;
	}

	$email = $customer ? (string) $customer->get_billing_email() : '';
	if ( '' === $email ) {
		$email = (string) $user->user_email;
	}

	return false !== strpos( $email, '@' . STOCKSYSTEM_OTP_PLACEHOLDER_EMAIL_DOMAIN ) ? '' : null;
}
add_filter( 'woocommerce_checkout_get_value', 'stocksystem_checkout_prefill', 10, 2 );

/**
 * WooCommerce copies the account's email onto any order saved with an
 * empty one (WC_Order::maybe_set_user_billing_email). For a phone-only
 * account that's the internal placeholder address, which would then
 * show on the order and be used as the "customer" email recipient.
 * Email is optional here, so an order without one stays without one.
 */
function stocksystem_strip_placeholder_order_email( $order ) {
	$email = (string) $order->get_billing_email();

	if ( $email && false !== strpos( $email, '@' . STOCKSYSTEM_OTP_PLACEHOLDER_EMAIL_DOMAIN ) ) {
		$order->set_billing_email( '' );
	}
}
add_action( 'woocommerce_before_order_object_save', 'stocksystem_strip_placeholder_order_email' );
