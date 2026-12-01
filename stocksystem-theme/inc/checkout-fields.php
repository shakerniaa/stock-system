<?php
/**
 * Checkout fields, rebuilt around how this shop actually sells:
 * Iran-only, phone-first, no corporate invoicing.
 *
 * What changed and why:
 *  - The legal/company invoice toggle (نوع فاکتور + نام شرکت + کد
 *    اقتصادی) is gone. The shop doesn't issue corporate invoices, so
 *    those three fields were asking every customer to answer a question
 *    that never had a consequence.
 *  - The country field is removed. The store only sells and ships
 *    inside Iran (woocommerce_allowed_countries = specific/IR), so the
 *    value is a constant and WooCommerce fills it from the store base.
 *  - Address order is province → city → street, which is how an
 *    Iranian address is actually said, and both are now dropdowns
 *    rather than free text (see inc/iran-cities.php).
 *  - Postcode must be exactly 10 digits — Iran's is fixed-length, and
 *    a wrong one means a parcel that doesn't arrive.
 *  - Email is optional; phone is required AND must be verified by SMS
 *    code (see inc/checkout-otp.php).
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Province options for a select, with an empty prompt. */
function stocksystem_province_options() {
	$countries = new WC_Countries();
	$states    = $countries->get_states( 'IR' );

	if ( empty( $states ) ) {
		return array();
	}

	// Alphabetical by Persian label — WooCommerce's own order is the
	// order they were added to its data file, which looks random.
	if ( function_exists( 'collator_create' ) ) {
		$collator = collator_create( 'fa_IR' );
		if ( $collator ) {
			$labels = array_values( $states );
			$keys   = array_keys( $states );
			array_multisort( $labels, SORT_ASC, $keys );
			$sorted = array();
			foreach ( $keys as $i => $code ) {
				$sorted[ $code ] = $labels[ $i ];
			}
			$states = $sorted;
		}
	} else {
		asort( $states );
	}

	return array( '' => __( 'استان را انتخاب کنید', 'stocksystem' ) ) + $states;
}

/** City options for whichever province is currently selected. */
function stocksystem_city_options( $province = '' ) {
	$options = array( '' => __( 'ابتدا استان را انتخاب کنید', 'stocksystem' ) );

	if ( ! $province ) {
		return $options;
	}

	$cities = stocksystem_cities_for_province( $province );

	if ( empty( $cities ) ) {
		return array( '' => __( 'شهر را وارد کنید', 'stocksystem' ) );
	}

	$options = array( '' => __( 'شهر را انتخاب کنید', 'stocksystem' ) );

	foreach ( $cities as $city ) {
		$options[ $city ] = $city;
	}

	// Nowhere in Iran should be unreachable just because it's missing
	// from our list; the checkout reveals a text box for this choice.
	$options['__other__'] = __( 'شهر من در فهرست نیست…', 'stocksystem' );

	return $options;
}

/**
 * Rebuilds the billing/shipping field sets.
 */
function stocksystem_checkout_fields( $fields ) {
	foreach ( array( 'billing', 'shipping' ) as $group ) {
		if ( ! isset( $fields[ $group ] ) ) {
			continue;
		}

		$prefix  = $group . '_';
		$current = WC()->customer ? WC()->customer->{"get_{$group}_state"}() : '';

		// Iran only: the country never varies, so don't ask. It stays in
		// the form as a hidden input because WooCommerce's own checkout
		// script reads #billing_country for every totals refresh; without
		// it the refresh posts an empty country and shipping zones stop
		// matching. No `country_to_state` class, so WooCommerce's
		// country-select script never rebuilds the province dropdown.
		$fields[ $group ][ $prefix . 'country' ] = array(
			'type'     => 'hidden',
			'default'  => 'IR',
			'required' => false,
			'class'    => array( 'ss-hidden-row' ),
			'priority' => 1,
		);

		// No corporate invoicing.
		unset( $fields[ $group ][ $prefix . 'company' ] );

		$fields[ $group ][ $prefix . 'first_name' ]['priority'] = 10;
		$fields[ $group ][ $prefix . 'first_name' ]['class']    = array( 'form-row-first' );
		$fields[ $group ][ $prefix . 'last_name' ]['priority']  = 20;
		$fields[ $group ][ $prefix . 'last_name' ]['class']     = array( 'form-row-last' );

		// Province → city → street, each a step narrower than the last.
		$fields[ $group ][ $prefix . 'state' ] = array(
			'type'     => 'select',
			'label'    => __( 'استان', 'stocksystem' ),
			'required' => true,
			'class'    => array( 'form-row-first', 'address-field' ),
			'options'  => stocksystem_province_options(),
			'priority' => 40,
		);

		$fields[ $group ][ $prefix . 'city' ] = array(
			'type'     => 'select',
			'label'    => __( 'شهر', 'stocksystem' ),
			'required' => true,
			'class'    => array( 'form-row-last', 'address-field', 'ss-city-field' ),
			'options'  => stocksystem_city_options( $current ),
			'priority' => 50,
		);

		// Revealed by assets/js/checkout.js only when «شهر من در فهرست
		// نیست» is picked, so it never adds noise to the normal path.
		$fields[ $group ][ $prefix . 'city_other' ] = array(
			'type'              => 'text',
			'label'             => __( 'نام شهر', 'stocksystem' ),
			'required'          => false,
			'class'             => array( 'form-row-wide', 'ss-city-other' ),
			'priority'          => 55,
			'custom_attributes' => array( 'autocomplete' => 'address-level2' ),
		);

		$fields[ $group ][ $prefix . 'address_1' ]['label']       = __( 'نشانی: خیابان، کوچه، پلاک', 'stocksystem' );
		$fields[ $group ][ $prefix . 'address_1' ]['placeholder'] = __( 'مثال: خیابان امام، کوچهٔ شهید رجایی، پلاک ۱۲', 'stocksystem' );
		$fields[ $group ][ $prefix . 'address_1' ]['priority']    = 60;
		$fields[ $group ][ $prefix . 'address_1' ]['class']       = array( 'form-row-wide', 'address-field' );

		$fields[ $group ][ $prefix . 'address_2' ]['label']       = __( 'واحد، طبقه یا توضیح نشانی', 'stocksystem' );
		$fields[ $group ][ $prefix . 'address_2' ]['placeholder'] = __( 'مثال: طبقهٔ سوم، واحد ۷', 'stocksystem' );
		$fields[ $group ][ $prefix . 'address_2' ]['required']    = false;
		$fields[ $group ][ $prefix . 'address_2' ]['priority']    = 70;
		$fields[ $group ][ $prefix . 'address_2' ]['class']       = array( 'form-row-wide', 'address-field' );
		// WooCommerce hides address_2 behind an "add" link by default.
		$fields[ $group ][ $prefix . 'address_2' ]['label_class'] = array();

		$fields[ $group ][ $prefix . 'postcode' ] = array(
			'type'              => 'text',
			'label'             => __( 'کد پستی (۱۰ رقم)', 'stocksystem' ),
			'required'          => true,
			'class'             => array( 'form-row-wide', 'address-field', 'ss-postcode' ),
			'priority'          => 80,
			'validate'          => array(),
			'placeholder'       => __( 'بدون خط تیره، ۱۰ رقم', 'stocksystem' ),
			'custom_attributes' => array(
				'inputmode'  => 'numeric',
				'maxlength'  => '10',
				'pattern'    => '[0-9۰-۹]{10}',
				'title'      => __( 'کد پستی باید دقیقاً ۱۰ رقم باشد.', 'stocksystem' ),
				'autocomplete' => 'postal-code',
			),
		);
	}

	// Phone: required, and verified before the order can be placed.
	$fields['billing']['billing_phone']['label']             = __( 'شمارهٔ موبایل', 'stocksystem' );
	$fields['billing']['billing_phone']['required']          = true;
	$fields['billing']['billing_phone']['priority']          = 30;
	$fields['billing']['billing_phone']['class']             = array( 'form-row-wide', 'ss-phone-field' );
	$fields['billing']['billing_phone']['placeholder']       = __( '۰۹xxxxxxxxx', 'stocksystem' );
	$fields['billing']['billing_phone']['custom_attributes'] = array(
		'inputmode'    => 'numeric',
		'autocomplete' => 'tel',
		'maxlength'    => '11',
	);

	// Email: genuinely optional — most customers here don't have one
	// they check, and the order confirmation goes by SMS.
	if ( isset( $fields['billing']['billing_email'] ) ) {
		$fields['billing']['billing_email']['required'] = false;
		$fields['billing']['billing_email']['label']    = __( 'ایمیل', 'stocksystem' );
		$fields['billing']['billing_email']['priority'] = 35;
		$fields['billing']['billing_email']['class']    = array( 'form-row-wide' );
	}

	// The recipient block doesn't need a second phone/email.
	unset( $fields['shipping']['shipping_phone'], $fields['shipping']['shipping_email'] );

	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'stocksystem_checkout_fields', 20 );

/**
 * Same treatment for the "addresses" screen in the account area, so a
 * saved address can't drift from what checkout accepts.
 */
add_filter( 'woocommerce_billing_fields', 'stocksystem_strip_country_company', 20 );
add_filter( 'woocommerce_shipping_fields', 'stocksystem_strip_country_company', 20 );

function stocksystem_strip_country_company( $fields ) {
	foreach ( array_keys( $fields ) as $key ) {
		if ( preg_match( '/_company$/', $key ) ) {
			unset( $fields[ $key ] );
		} elseif ( preg_match( '/_country$/', $key ) ) {
			// Hidden rather than removed: WooCommerce's address save reads
			// it, and Persian WooCommerce's city picker on «ویرایش نشانی»
			// keys off #billing_country being IR.
			$fields[ $key ]['type']     = 'hidden';
			$fields[ $key ]['default']  = 'IR';
			$fields[ $key ]['required'] = false;
			$fields[ $key ]['class']    = array( 'ss-hidden-row' );
		}
	}

	return $fields;
}

/** The account address form's hidden country is always IR too. */
function stocksystem_account_country_value( $value, $key ) {
	return 'billing_country' === $key || 'shipping_country' === $key ? 'IR' : $value;
}
add_filter( 'woocommerce_my_account_edit_address_field_value', 'stocksystem_account_country_value', 10, 2 );

/**
 * Persian WooCommerce (live site) has its own «شهرهای ایران» feature:
 * a footer script that swaps #billing_city for its own dropdown whenever
 * the province or country changes. On checkout that would throw away the
 * theme's province → city list and its «شهر من در فهرست نیست» option,
 * so the plugin's script is unhooked there. Its province names use the
 * same codes as WooCommerce's (THR, RKH, …), so the data stays
 * compatible; the account address form keeps the plugin's picker.
 */
function stocksystem_disable_pw_cities_on_checkout() {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_wc_endpoint_url( 'order-received' ) ) {
		return;
	}

	if ( ! function_exists( 'PW' ) || ! class_exists( 'Persian_Woocommerce_Address' ) ) {
		return;
	}

	$pw = PW();

	// Typed property: isset() is the only safe read if it was never set.
	if ( ! isset( $pw->address ) || ! $pw->address instanceof Persian_Woocommerce_Address ) {
		return;
	}

	$address = $pw->address;

	remove_action( 'wp_enqueue_scripts', array( $address, 'external_js' ) );
	remove_action( 'wp_footer', array( $address, 'inline_js' ), 0 );
	remove_action( 'wp_footer', array( $address, 'force_inline_js' ), 999999 );
	remove_filter( 'woocommerce_checkout_fields', array( $address, 'checkout_fields' ) );
}
add_action( 'wp', 'stocksystem_disable_pw_cities_on_checkout' );

/** The hidden country input always says IR, whatever the session holds. */
function stocksystem_checkout_country_value( $value, $input ) {
	return ( 'billing_country' === $input || 'shipping_country' === $input ) ? 'IR' : $value;
}
add_filter( 'woocommerce_checkout_get_value', 'stocksystem_checkout_country_value', 5, 2 );

/** Iran is the only destination, so lock the country server-side. */
function stocksystem_force_iran_country( $value ) {
	return 'IR';
}
add_filter( 'default_checkout_billing_country', 'stocksystem_force_iran_country', 20 );
add_filter( 'default_checkout_shipping_country', 'stocksystem_force_iran_country', 20 );

/**
 * The country field is gone from the form, so WooCommerce would read an
 * empty country from $_POST and fail its own address validation. Put it
 * back into the posted data before validation runs.
 */
function stocksystem_inject_country_into_post( $data ) {
	// Both, always: when the recipient is the buyer, WooCommerce copies
	// billing → shipping *before* this filter runs, so a missing billing
	// country would leave shipping_country empty and trip its «enter an
	// address» check.
	$data['billing_country']  = 'IR';
	$data['shipping_country'] = 'IR';

	return $data;
}
add_filter( 'woocommerce_checkout_posted_data', 'stocksystem_inject_country_into_post', 5 );

/* -------------------------------------------------------------------------
 * Validation
 * ---------------------------------------------------------------------- */

/**
 * Field-level rules. Each error is tied to its field key so the
 * checkout highlights the offending row rather than printing a loose
 * notice at the top of the page.
 */
function stocksystem_validate_checkout( $data, $errors ) {
	$groups = array( 'billing' => true );

	if ( ! empty( $data['ship_to_different_address'] ) ) {
		$groups['shipping'] = true;
	}

	foreach ( array_keys( $groups ) as $group ) {
		$prefix = $group . '_';

		// Postcode: exactly ten digits.
		$postcode = stocksystem_to_latin_digits( (string) ( $data[ $prefix . 'postcode' ] ?? '' ) );
		$postcode = preg_replace( '/\D/', '', $postcode );

		if ( '' === $postcode ) {
			$errors->add( $prefix . 'postcode_required', __( 'کد پستی را وارد کنید.', 'stocksystem' ), array( 'id' => $prefix . 'postcode' ) );
		} elseif ( 10 !== strlen( $postcode ) ) {
			$errors->add(
				$prefix . 'postcode_length',
				sprintf(
					/* translators: %s: number of digits entered */
					__( 'کد پستی باید دقیقاً ۱۰ رقم باشد؛ شما %s رقم وارد کرده‌اید.', 'stocksystem' ),
					stocksystem_to_persian_digits( strlen( $postcode ) )
				),
				array( 'id' => $prefix . 'postcode' )
			);
		}

		// City must belong to the chosen province, unless it was typed in.
		$province = (string) ( $data[ $prefix . 'state' ] ?? '' );
		$city     = (string) ( $data[ $prefix . 'city' ] ?? '' );

		if ( '' === $province ) {
			$errors->add( $prefix . 'state_required', __( 'استان را انتخاب کنید.', 'stocksystem' ), array( 'id' => $prefix . 'state' ) );
		}

		if ( '' === $city ) {
			$errors->add( $prefix . 'city_required', __( 'شهر را انتخاب کنید.', 'stocksystem' ), array( 'id' => $prefix . 'city' ) );
		} elseif ( '__other__' === $city ) {
			// Resolved to the typed name in stocksystem_resolve_other_city();
			// reaching here means that box was left empty.
			$errors->add( $prefix . 'city_other_required', __( 'نام شهر را بنویسید.', 'stocksystem' ), array( 'id' => $prefix . 'city_other' ) );
		} elseif ( $province && ! stocksystem_city_in_province( $city, $province ) && ! empty( stocksystem_cities_for_province( $province ) ) ) {
			$errors->add( $prefix . 'city_mismatch', __( 'شهر انتخاب‌شده با استان هم‌خوانی ندارد.', 'stocksystem' ), array( 'id' => $prefix . 'city' ) );
		}
	}

	// Phone: shape, then verification (inc/checkout-otp.php).
	$phone = stocksystem_normalize_phone( (string) ( $data['billing_phone'] ?? '' ) );

	if ( ! stocksystem_is_valid_phone( $phone ) ) {
		$errors->add( 'billing_phone_invalid', __( 'شمارهٔ موبایل را درست وارد کنید (مثل ۰۹۱۲۳۴۵۶۷۸۹).', 'stocksystem' ), array( 'id' => 'billing_phone' ) );
	}
}
add_action( 'woocommerce_after_checkout_validation', 'stocksystem_validate_checkout', 10, 2 );

/**
 * Turns «شهر من در فهرست نیست» + the typed name into a real city value,
 * and normalises the postcode to Latin digits, before WooCommerce
 * validates or stores anything.
 */
function stocksystem_resolve_other_city( $data ) {
	foreach ( array( 'billing', 'shipping' ) as $group ) {
		$prefix = $group . '_';

		if ( isset( $data[ $prefix . 'city' ] ) && '__other__' === $data[ $prefix . 'city' ] ) {
			$typed = isset( $data[ $prefix . 'city_other' ] ) ? sanitize_text_field( $data[ $prefix . 'city_other' ] ) : '';
			if ( '' !== trim( $typed ) ) {
				$data[ $prefix . 'city' ] = $typed;
			}
		}

		if ( ! empty( $data[ $prefix . 'postcode' ] ) ) {
			$data[ $prefix . 'postcode' ] = preg_replace( '/\D/', '', stocksystem_to_latin_digits( $data[ $prefix . 'postcode' ] ) );
		}
	}

	if ( ! empty( $data['billing_phone'] ) ) {
		$data['billing_phone'] = stocksystem_normalize_phone( $data['billing_phone'] );
	}

	return $data;
}
// Priority 10: after the country injection above, before validation.
add_filter( 'woocommerce_checkout_posted_data', 'stocksystem_resolve_other_city', 10 );

/**
 * WooCommerce only re-renders the city dropdown when the whole checkout
 * refreshes, so the options have to follow the province the customer
 * picked in this request.
 */
function stocksystem_city_options_follow_state( $fields ) {
	foreach ( array( 'billing', 'shipping' ) as $group ) {
		$prefix = $group . '_';

		if ( ! isset( $fields[ $group ][ $prefix . 'city' ] ) ) {
			continue;
		}

		// phpcs:ignore WordPress.Security.NonceVerification -- re-rendering a form, not acting on it.
		$posted = isset( $_POST[ $prefix . 'state' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $prefix . 'state' ] ) ) : '';

		if ( $posted ) {
			$fields[ $group ][ $prefix . 'city' ]['options'] = stocksystem_city_options( $posted );
		}
	}

	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'stocksystem_city_options_follow_state', 30 );

/**
 * Everything checkout.js needs. The city list is inlined (≈3 KB gzipped
 * for all 31 provinces) so changing province is instant, with no round
 * trip on a slow mobile connection.
 */
function stocksystem_checkout_js_config() {
	return array(
		'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
		'otpNonce'     => wp_create_nonce( 'stocksystem_otp' ),
		'receiptNonce' => wp_create_nonce( 'stocksystem_receipt' ),
		'resendIn'     => defined( 'STOCKSYSTEM_OTP_RESEND_SECONDS' ) ? STOCKSYSTEM_OTP_RESEND_SECONDS : 60,
		'maxReceipt'   => defined( 'STOCKSYSTEM_RECEIPT_MAX_BYTES' ) ? STOCKSYSTEM_RECEIPT_MAX_BYTES : 5242880,
		'cities'       => is_checkout() ? stocksystem_iran_cities() : array(),
		'i18n'         => array(
			'required'         => __( 'این فیلد را پر کنید.', 'stocksystem' ),
			'requiredNamed'    => __( '«%s» را پر کنید.', 'stocksystem' ),
			'selectNamed'      => __( '«%s» را انتخاب کنید.', 'stocksystem' ),
			'fixFields'        => __( 'چند مورد کامل نشده؛ موارد قرمز را بررسی کنید.', 'stocksystem' ),
			'postcode'         => __( 'کد پستی باید دقیقاً ۱۰ رقم باشد.', 'stocksystem' ),
			'postcodeCount'    => __( 'کد پستی باید ۱۰ رقم باشد؛ %s رقم وارد شده.', 'stocksystem' ),
			'phone'            => __( 'شمارهٔ موبایل باید ۱۱ رقم و با ۰۹ شروع شود.', 'stocksystem' ),
			'email'            => __( 'ایمیل درست نیست؛ اگر ایمیل ندارید خالی بگذارید.', 'stocksystem' ),
			'phoneUnverified'  => __( 'شمارهٔ موبایل را با کد پیامکی تأیید کنید.', 'stocksystem' ),
			'codeSentTo'       => __( 'کد به %s پیامک شد.', 'stocksystem' ),
			'resendIn'         => __( 'ارسال دوباره (%s)', 'stocksystem' ),
			'resend'           => __( 'ارسال دوباره', 'stocksystem' ),
			'sending'          => __( 'در حال ارسال…', 'stocksystem' ),
			'checking'         => __( 'در حال بررسی…', 'stocksystem' ),
			'code4'            => __( 'کد ۴ رقمی را کامل وارد کنید.', 'stocksystem' ),
			'network'          => __( 'ارتباط برقرار نشد. اینترنت را بررسی کنید و دوباره تلاش کنید.', 'stocksystem' ),
			'pickProvince'     => __( 'ابتدا استان را انتخاب کنید', 'stocksystem' ),
			'pickCity'         => __( 'شهر را انتخاب کنید', 'stocksystem' ),
			'otherCity'        => __( 'شهر من در فهرست نیست…', 'stocksystem' ),
			'cityName'         => __( 'نام شهر', 'stocksystem' ),
			'copied'           => __( 'کپی شد', 'stocksystem' ),
			'receiptTooBig'    => __( 'حجم فایل بیشتر از ۵ مگابایت است.', 'stocksystem' ),
			'receiptType'      => __( 'فقط تصویر یا PDF قابل قبول است.', 'stocksystem' ),
			'receiptFailed'    => __( 'آپلود فیش انجام نشد. دوباره تلاش کنید.', 'stocksystem' ),
			'recipient'        => __( 'مشخصات و نشانی گیرندهٔ سفارش را کامل کنید.', 'stocksystem' ),
		),
	);
}

/**
 * There is no invoicing, so «جزئیات صورتحساب» (billing details) names
 * something the customer isn't getting. Call the section what it is.
 */
function stocksystem_checkout_section_titles( $translation, $text, $domain ) {
	if ( 'woocommerce' !== $domain ) {
		return $translation;
	}

	if ( 'Billing details' === $text || 'Billing &amp; Shipping' === $text ) {
		return __( 'مشخصات و نشانی تحویل', 'stocksystem' );
	}

	return $translation;
}
add_filter( 'gettext', 'stocksystem_checkout_section_titles', 20, 3 );
