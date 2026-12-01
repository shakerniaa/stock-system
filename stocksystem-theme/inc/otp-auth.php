<?php
/**
 * OTP (SMS one-time-code) login/registration — decision #3: "پیش‌فرض:
 * ورود با کد پیامکی (OTP) — بدون نیاز به رمز عبور برای مشتری تازه.
 * اختیاری: کاربر می‌تواند در تنظیمات حساب رمز عبور تعیین کند." WordPress
 * core is password-based, so this is a from-scratch mu-plugin-style
 * layer, exactly as the decisions doc anticipated needing.
 *
 * Sending is abstracted behind stocksystem_send_otp_sms(): SMS through
 * Melipayamak (inc/sms-gateway.php) once configured, otherwise
 * an e-mail to the store admin. In WP_DEBUG only, the code is also
 * returned to the browser for testing.
 *
 * Users are identified by phone number (stored as user_login, sanitized
 * to digits). A placeholder email is generated if the customer doesn't
 * provide a real one at registration — WordPress requires a unique,
 * non-empty user email.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STOCKSYSTEM_OTP_TTL', 5 * MINUTE_IN_SECONDS );
define( 'STOCKSYSTEM_OTP_PLACEHOLDER_EMAIL_DOMAIN', 'customers.stocksystem.local' );
define( 'STOCKSYSTEM_OTP_RESEND_SECONDS', 60 );
define( 'STOCKSYSTEM_OTP_MAX_ATTEMPTS', 5 );

function stocksystem_normalize_phone( $phone ) {
	$digits = preg_replace( '/\D/', '', stocksystem_to_latin_digits( $phone ) );
	// Accept "989..." or "0912..." and normalize to the local "09..." form.
	if ( 0 === strpos( $digits, '98' ) && 12 === strlen( $digits ) ) {
		$digits = '0' . substr( $digits, 2 );
	}
	return $digits;
}

function stocksystem_is_valid_phone( $phone ) {
	return (bool) preg_match( '/^09\d{9}$/', $phone );
}

/**
 * Sends the OTP: by SMS through Melipayamak once «سرویس پیامک» is set up
 * (inc/sms-gateway.php), else e-mailed to the store.
 *
 * @return true|WP_Error WP_Error only when an SMS was attempted and failed.
 */
function stocksystem_send_otp_sms( $phone, $code ) {
	if ( function_exists( 'stocksystem_sms_is_configured' ) && stocksystem_sms_is_configured() ) {
		return stocksystem_sms_send_otp( $phone, $code );
	}

	// Text is edited in «استوک سیستم ← ایمیل و پیامک».
	$message = stocksystem_otp_message( $phone, $code );

	if ( has_action( 'stocksystem_otp_send' ) ) {
		do_action( 'stocksystem_otp_send', $phone, $message, $code );
		return true;
	}

	wp_mail(
		stocksystem_notify_email( 'otp' ),
		__( 'کد ورود پیامکی', 'stocksystem' ),
		sprintf(
			/* translators: 1: phone number, 2: message */
			__( 'پیامک به %1$s: %2$s', 'stocksystem' ),
			$phone,
			$message
		)
	);

	return true;
}

function stocksystem_ajax_request_otp() {
	check_ajax_referer( 'stocksystem_otp', 'nonce' );

	$phone = stocksystem_normalize_phone( $_POST['phone'] ?? '' );

	if ( ! stocksystem_is_valid_phone( $phone ) ) {
		wp_send_json_error(
			array(
				'code'    => 'invalid_phone',
				'message' => __( 'شمارهٔ موبایل معتبر نیست. آن را به شکل ۰۹۱۲۳۴۵۶۷۸۹ (۱۱ رقم) وارد کنید.', 'stocksystem' ),
			)
		);
	}

	// Rate limit: one request per STOCKSYSTEM_OTP_RESEND_SECONDS per phone. The
	// transient holds the time the next request is allowed, so the browser can
	// show an exact countdown instead of a vague "wait a bit".
	$next_allowed = (int) get_transient( 'stocksystem_otp_throttle_' . $phone );
	if ( $next_allowed > time() ) {
		$wait = $next_allowed - time();
		wp_send_json_error(
			array(
				'code'        => 'throttled',
				'retry_after' => $wait,
				'message'     => sprintf(
					/* translators: %s: seconds, Persian digits */
					__( 'کد قبلی هنوز معتبر است. برای دریافت کد جدید %s ثانیه صبر کنید.', 'stocksystem' ),
					stocksystem_to_persian_digits( $wait )
				),
			)
		);
	}

	$code = (string) wp_rand( 1000, 9999 );
	set_transient( 'stocksystem_otp_' . $phone, wp_hash_password( $code ), STOCKSYSTEM_OTP_TTL );
	set_transient( 'stocksystem_otp_throttle_' . $phone, time() + STOCKSYSTEM_OTP_RESEND_SECONDS, STOCKSYSTEM_OTP_RESEND_SECONDS );
	delete_transient( 'stocksystem_otp_attempts_' . $phone );

	$sent = stocksystem_send_otp_sms( $phone, $code );

	if ( is_wp_error( $sent ) ) {
		// Nothing reached the phone: forget this code and the resend wait so
		// the customer can simply try again.
		delete_transient( 'stocksystem_otp_' . $phone );
		delete_transient( 'stocksystem_otp_throttle_' . $phone );
		wp_send_json_error(
			array(
				'code'    => 'sms_failed',
				'message' => __( 'ارسال پیامک با مشکل روبه‌رو شد. چند لحظهٔ دیگر دوباره «ارسال کد» را بزنید؛ اگر باز هم نرسید با فروشگاه تماس بگیرید.', 'stocksystem' ),
			)
		);
	}

	$response = array(
		'message'    => __( 'کد ورود پیامک شد.', 'stocksystem' ),
		'phone'      => $phone,
		'resend_in'  => STOCKSYSTEM_OTP_RESEND_SECONDS,
		'expires_in' => STOCKSYSTEM_OTP_TTL,
	);
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		$response['debug_code'] = $code; // Never exposed outside WP_DEBUG.
	}

	wp_send_json_success( $response );
}
add_action( 'wp_ajax_stocksystem_request_otp', 'stocksystem_ajax_request_otp' );
add_action( 'wp_ajax_nopriv_stocksystem_request_otp', 'stocksystem_ajax_request_otp' );

/**
 * Checks a code against the stored hash for a phone, counting failed
 * attempts. Consumes the code on success. Shared by the login form and
 * the checkout's phone verification.
 *
 * @return true|WP_Error error data carries 'code' for the browser.
 */
function stocksystem_otp_check_code( $phone, $code ) {
	if ( ! stocksystem_is_valid_phone( $phone ) ) {
		return new WP_Error( 'invalid_phone', __( 'شمارهٔ موبایل معتبر نیست. به مرحلهٔ قبل برگردید و شماره را اصلاح کنید.', 'stocksystem' ) );
	}

	if ( 4 !== strlen( $code ) ) {
		return new WP_Error( 'invalid_format', __( 'کد ۴ رقمی را کامل وارد کنید.', 'stocksystem' ) );
	}

	$stored_hash = get_transient( 'stocksystem_otp_' . $phone );

	if ( ! $stored_hash ) {
		return new WP_Error( 'expired', __( 'این کد منقضی شده است. یک کد جدید دریافت کنید.', 'stocksystem' ) );
	}

	if ( ! wp_check_password( $code, $stored_hash ) ) {
		$attempts = (int) get_transient( 'stocksystem_otp_attempts_' . $phone ) + 1;

		if ( $attempts >= STOCKSYSTEM_OTP_MAX_ATTEMPTS ) {
			delete_transient( 'stocksystem_otp_' . $phone );
			delete_transient( 'stocksystem_otp_attempts_' . $phone );
			return new WP_Error( 'too_many', __( 'چند بار کد اشتباه وارد شد و این کد باطل شد. یک کد جدید دریافت کنید.', 'stocksystem' ) );
		}

		set_transient( 'stocksystem_otp_attempts_' . $phone, $attempts, STOCKSYSTEM_OTP_TTL );
		$remaining = STOCKSYSTEM_OTP_MAX_ATTEMPTS - $attempts;

		return new WP_Error(
			'wrong_code',
			sprintf(
				/* translators: %s: remaining attempts, Persian digits */
				__( 'کد واردشده درست نیست. %s فرصت دیگر دارید؛ کد را دوباره از پیامک بخوانید.', 'stocksystem' ),
				stocksystem_to_persian_digits( $remaining )
			),
			array( 'remaining' => $remaining )
		);
	}

	delete_transient( 'stocksystem_otp_' . $phone );
	delete_transient( 'stocksystem_otp_attempts_' . $phone );

	return true;
}

/** Sends a stocksystem_otp_check_code() error to the browser. */
function stocksystem_otp_send_error( WP_Error $error ) {
	$data = array(
		'code'    => $error->get_error_code(),
		'message' => $error->get_error_message(),
	);

	$extra = $error->get_error_data();
	if ( is_array( $extra ) ) {
		$data = array_merge( $extra, $data );
	}

	wp_send_json_error( $data );
}

function stocksystem_ajax_verify_otp() {
	check_ajax_referer( 'stocksystem_otp', 'nonce' );

	$phone = stocksystem_normalize_phone( $_POST['phone'] ?? '' );
	$code  = preg_replace( '/\D/', '', stocksystem_to_latin_digits( sanitize_text_field( wp_unslash( $_POST['code'] ?? '' ) ) ) );

	$checked = stocksystem_otp_check_code( $phone, $code );

	if ( is_wp_error( $checked ) ) {
		stocksystem_otp_send_error( $checked );
	}

	// Deliberately no name here: asking for it at the moment of login/signup is
	// friction. It is collected later (dashboard prompt / checkout).
	$user = stocksystem_find_or_create_user_by_phone( $phone );

	if ( is_wp_error( $user ) ) {
		wp_send_json_error(
			array(
				'code'    => 'account_error',
				'message' => $user->get_error_message(),
			)
		);
	}

	wp_set_current_user( $user->ID );
	wp_set_auth_cookie( $user->ID, true );
	do_action( 'wp_login', $user->user_login, $user );

	wp_send_json_success(
		array(
			'redirect' => wc_get_page_permalink( 'myaccount' ),
		)
	);
}
add_action( 'wp_ajax_stocksystem_verify_otp', 'stocksystem_ajax_verify_otp' );
add_action( 'wp_ajax_nopriv_stocksystem_verify_otp', 'stocksystem_ajax_verify_otp' );

/**
 * Finds the customer account for a phone number, or creates one on
 * first login — this is what makes OTP double as both login and
 * registration in a single flow (decision #3 doesn't ask for a
 * separate signup step for the OTP path).
 */
function stocksystem_find_or_create_user_by_phone( $phone, $name = '' ) {
	$existing = get_users(
		array(
			'meta_key'   => 'billing_phone',
			'meta_value' => $phone,
			'number'     => 1,
			'fields'     => 'all',
		)
	);

	if ( ! empty( $existing ) ) {
		return $existing[0];
	}

	// Fall back to matching by user_login too, in case the account
	// predates billing_phone meta being set (e.g. created via checkout).
	$by_login = get_user_by( 'login', $phone );
	if ( $by_login ) {
		return $by_login;
	}

	$placeholder_email = $phone . '@' . STOCKSYSTEM_OTP_PLACEHOLDER_EMAIL_DOMAIN;

	// A random password the customer never sees or needs — they log in via
	// OTP. Stored (in the clear, deliberately) so the account-details form
	// can silently satisfy WooCommerce's "enter your current password"
	// requirement the first time they choose to set a real one; see
	// woocommerce/myaccount/form-edit-account.php. It stops mattering, and
	// gets cleared, the moment they set a real password.
	$temp_password = wp_generate_password( 24 );

	$user_id = wc_create_new_customer( $placeholder_email, $phone, $temp_password );

	if ( is_wp_error( $user_id ) ) {
		return $user_id;
	}

	// wc_create_new_customer() doesn't accept a display_name arg — set it
	// directly, since WooCommerce's own account-details form later
	// requires display_name to be non-empty.
	wp_update_user(
		array(
			'ID'           => $user_id,
			'display_name' => $name ? $name : $phone,
		)
	);

	update_user_meta( $user_id, 'billing_phone', $phone );
	update_user_meta( $user_id, '_otp_temp_password', $temp_password );
	if ( $name ) {
		$name_parts = explode( ' ', $name, 2 );
		update_user_meta( $user_id, 'billing_first_name', $name_parts[0] );
		update_user_meta( $user_id, 'first_name', $name_parts[0] );
		if ( ! empty( $name_parts[1] ) ) {
			update_user_meta( $user_id, 'billing_last_name', $name_parts[1] );
			update_user_meta( $user_id, 'last_name', $name_parts[1] );
		}
	}

	/** A brand-new phone account (welcome SMS hooks in here). */
	do_action( 'stocksystem_customer_created', $user_id, $phone );

	return get_user_by( 'id', $user_id );
}

/**
 * Whether this user has set an optional password for the "ورود با رمز
 * عبور" path (account-details page sets this flag when they do).
 */
function stocksystem_user_has_password_login( $user_id ) {
	return (bool) get_user_meta( $user_id, '_has_set_password', true );
}

/**
 * Once an OTP-created account's random placeholder password gets
 * replaced with a real one (see form-edit-account.php override), stop
 * treating it as a placeholder — from here on WooCommerce's normal
 * "enter your current password to change it" rule applies, as it
 * should for a password that's actually theirs.
 */
function stocksystem_clear_otp_temp_password_flag( $user_id ) {
	if ( get_user_meta( $user_id, '_otp_temp_password', true ) ) {
		delete_user_meta( $user_id, '_otp_temp_password' );
		update_user_meta( $user_id, '_has_set_password', true );
	}
}
add_action( 'woocommerce_save_account_details', 'stocksystem_clear_otp_temp_password_flag' );

/**
 * form-edit-account.php intentionally drops two fields WooCommerce's own
 * save handler (WC_Form_Handler::save_account_details(), hooked on
 * wp_loaded at priority 20) hard-requires directly in $_POST, with no
 * fallback to the existing value:
 *
 *  - account_email: real email is optional for an OTP account (the
 *    placeholder "{phone}@customers.stocksystem.local" satisfies
 *    WordPress's own non-empty-email rule) — shown blank in the UI so
 *    the placeholder doesn't look like a real address, so submits empty
 *    if untouched.
 *  - account_display_name: this form uses first/last name instead and
 *    has no separate "display name" field at all, so it's never in
 *    $_POST to begin with.
 *
 * Both fixed the same way: filled in from the current account
 * (email) or first+last name (display name) before WooCommerce reads
 * $_POST, running at an earlier wp_loaded priority.
 */
function stocksystem_backfill_account_details_post() {
	if ( ! is_user_logged_in() || empty( $_POST['save_account_details'] ) ) {
		return;
	}

	$current_user = wp_get_current_user();

	if ( isset( $_POST['account_email'] ) && '' === trim( $_POST['account_email'] ) ) {
		$_POST['account_email'] = $current_user->user_email;
	}

	if ( empty( $_POST['account_display_name'] ) ) {
		$first = ! empty( $_POST['account_first_name'] ) ? wp_unslash( $_POST['account_first_name'] ) : $current_user->first_name;
		$last  = ! empty( $_POST['account_last_name'] ) ? wp_unslash( $_POST['account_last_name'] ) : $current_user->last_name;
		$name  = trim( $first . ' ' . $last );

		$_POST['account_display_name'] = $name ? $name : $current_user->display_name;
	}
}
add_action( 'wp_loaded', 'stocksystem_backfill_account_details_post', 5 );

/**
 * The phone field in the customized form-edit-account.php isn't one
 * WooCommerce's own save handler knows about.
 */
function stocksystem_save_account_phone( $user_id ) {
	if ( ! isset( $_POST['account_phone'] ) ) {
		return;
	}

	$phone = stocksystem_normalize_phone( $_POST['account_phone'] );

	if ( '' === $phone ) {
		return;
	}

	if ( ! stocksystem_is_valid_phone( $phone ) ) {
		wc_add_notice( __( 'شمارهٔ موبایل معتبر نیست.', 'stocksystem' ), 'error' );
		return;
	}

	update_user_meta( $user_id, 'billing_phone', $phone );
}
add_action( 'woocommerce_save_account_details', 'stocksystem_save_account_phone' );

/**
 * The account has a real name (not just the phone-number placeholder that
 * OTP sign-up creates).
 */
function stocksystem_user_has_name( $user_id ) {
	return '' !== trim( (string) get_user_meta( $user_id, 'first_name', true ) . (string) get_user_meta( $user_id, 'last_name', true ) );
}

/**
 * Dashboard "complete your name" prompt (shown to OTP-created accounts).
 */
function stocksystem_handle_save_name() {
	if ( ! is_user_logged_in() || ! isset( $_POST['stocksystem_name_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['stocksystem_name_nonce'] ) ), 'stocksystem_save_name' ) ) {
		wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
		exit;
	}

	$name = trim( preg_replace( '/\s+/u', ' ', sanitize_text_field( wp_unslash( $_POST['full_name'] ?? '' ) ) ) );

	if ( mb_strlen( $name ) < 3 || false === mb_strpos( $name, ' ' ) ) {
		// admin-post.php doesn't load WooCommerce's frontend notice API, so the
		// result travels as a query arg and dashboard.php prints it.
		wp_safe_redirect( add_query_arg( 'name_status', 'invalid', wc_get_page_permalink( 'myaccount' ) ) );
		exit;
	}

	$user_id    = get_current_user_id();
	$name_parts = explode( ' ', $name, 2 );

	wp_update_user(
		array(
			'ID'           => $user_id,
			'display_name' => $name,
			'first_name'   => $name_parts[0],
			'last_name'    => $name_parts[1],
		)
	);
	update_user_meta( $user_id, 'billing_first_name', $name_parts[0] );
	update_user_meta( $user_id, 'billing_last_name', $name_parts[1] );

	wp_safe_redirect( add_query_arg( 'name_status', 'saved', wc_get_page_permalink( 'myaccount' ) ) );
	exit;
}
add_action( 'admin_post_stocksystem_save_name', 'stocksystem_handle_save_name' );

/**
 * Lost-password field takes "mobile or email": turn a phone typed with
 * Persian digits / +98 into the stored user_login form before WooCommerce
 * looks the account up.
 */
function stocksystem_normalize_lost_password_login() {
	if ( empty( $_POST['wc_reset_password'] ) || empty( $_POST['user_login'] ) ) {
		return;
	}

	$login = trim( wp_unslash( $_POST['user_login'] ) );

	if ( false === strpos( $login, '@' ) ) {
		$phone = stocksystem_normalize_phone( $login );
		if ( stocksystem_is_valid_phone( $phone ) ) {
			$_POST['user_login'] = $phone;
		}
	}
}
add_action( 'wp_loaded', 'stocksystem_normalize_lost_password_login', 5 );
