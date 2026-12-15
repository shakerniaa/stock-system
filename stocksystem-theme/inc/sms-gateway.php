<?php
/**
 * SMS through Melipayamak (ملی‌پیامک), called directly from the theme.
 *
 * Verification codes go out as a *pattern* message over Melipayamak's
 * shared service line (REST `SendSMS/BaseServiceNumber`): the text is a
 * template approved in the Melipayamak panel ({0} = the code) and we send
 * only the template id plus the code. Service-line patterns are delivered
 * even to numbers that block advertising and need no dedicated sender line.
 *
 * Why not a plugin: the verification is part of the theme's own login and
 * checkout, which no SMS plugin drives, and «پیامک ووکامرس» was pulled from
 * wordpress.org for review (Nov 2026). The request format and return codes
 * follow Melipayamak's PHP SDK and docs.
 *
 * Settings: «استوک سیستم ← سرویس پیامک» (slug `sms`). The API key is kept
 * in wp_options and never printed back into the admin page.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STOCKSYSTEM_MELIPAYAMAK_REST', 'https://rest.payamak-panel.com/api/SendSMS/' );

/* -------------------------------------------------------------------------
 * Settings page
 * ---------------------------------------------------------------------- */

function stocksystem_sms_admin_page( $pages ) {
	$pages['sms'] = array(
		'group'    => 'ایمیل و پیامک',
		'title'    => __( 'سرویس پیامک (ملی‌پیامک)', 'stocksystem' ),
		'menu'     => __( 'سرویس پیامک', 'stocksystem' ),
		'intro'    => __( 'کد تأیید شمارهٔ موبایل (ورود به حساب و ثبت سفارش) از پنل ملی‌پیامک و با «پیامک الگو» روی خط خدماتی فرستاده می‌شود. تا این صفحه کامل و روشن نشود، کد به جای گوشی مشتری به ایمیل مدیر می‌رود.', 'stocksystem' ),
		'view'     => '',
		'sections' => array(
			array(
				'title'  => __( 'اتصال به پنل', 'stocksystem' ),
				'fields' => array(
					'enabled'  => array(
						'type'    => 'checkbox',
						'label'   => __( 'ارسال پیامک از طریق ملی‌پیامک روشن باشد', 'stocksystem' ),
						'default' => 0,
					),
					'username' => array(
						'type'        => 'text',
						'label'       => __( 'نام کاربری پنل ملی‌پیامک', 'stocksystem' ),
						'help'        => __( 'همان نام کاربری که با آن وارد پنل می‌شوی (معمولاً شمارهٔ موبایل).', 'stocksystem' ),
						'allow_empty' => true,
						'default'     => '',
					),
					'password' => array(
						'type'    => 'secret',
						'label'   => __( 'کلید API (یا رمز پنل)', 'stocksystem' ),
						'help'    => __( 'در پنل ملی‌پیامک از «توسعه‌دهندگان ← تنظیمات وب‌سرویس» کلید API بساز و اینجا بچسبان. اگر با رمز پنل خطای ۱۱۰ گرفتی، یعنی کلید API لازم است.', 'stocksystem' ),
						'default' => '',
					),
				),
			),
			array(
				'title'  => __( 'الگوی پیامک کد تأیید', 'stocksystem' ),
				'help'   => sprintf(
					/* translators: %s: suggested template text */
					__( 'در پنل ملی‌پیامک (login.melipayamak.com) به «ابزار ویژه ← وب‌سرویس خدماتی» برو، «درج متن جدید» را بزن، شرایط را تأیید کن و یک عنوان (مثلاً «کد تأیید») و این متن را بگذار — {0} جای کد است و باید دقیقاً همین شکل بماند: «%s». وقتی وضعیتش «تأیید شده» شد، عدد ستون «کد متن» را اینجا وارد کن.', 'stocksystem' ),
					stocksystem_sms_suggested_template()
				),
				'fields' => array(
					'otp_body_id' => array(
						'type'        => 'number',
						'label'       => __( 'کد الگوی کد تأیید (bodyId)', 'stocksystem' ),
						'placeholder' => __( 'مثلاً 123456', 'stocksystem' ),
						'min'         => 0,
						'default'     => '',
					),
				),
			),
		),
	);

	return $pages;
}
add_filter( 'stocksystem_admin_pages', 'stocksystem_sms_admin_page' );

/** The template text we suggest the owner registers in the panel. */
function stocksystem_sms_suggested_template() {
	// Melipayamak's rules: end with a verb, never end with {0}, and no site
	// address or link without a starred e-Namad.
	return __( '🔐 کد تأیید شما در استوک سیستم {0} است؛ این کد را به هیچ‌کس ندهید.', 'stocksystem' );
}

/* -------------------------------------------------------------------------
 * State
 * ---------------------------------------------------------------------- */

/** True when sending is switched on and the panel credentials are filled in. */
function stocksystem_sms_connected() {
	return stocksystem_opt( 'sms', 'enabled' )
		&& '' !== trim( (string) stocksystem_opt( 'sms', 'username' ) )
		&& '' !== trim( (string) stocksystem_opt( 'sms', 'password' ) );
}

/** True when verification codes go out by SMS (connected + OTP template set). */
function stocksystem_sms_is_configured() {
	return stocksystem_sms_connected() && (int) stocksystem_opt( 'sms', 'otp_body_id' ) > 0;
}

/** Persian text for Melipayamak's numeric return codes ('' when unknown). */
function stocksystem_melipayamak_error_text( $code ) {
	$map = array(
		'-110' => __( 'به جای رمز پنل باید «کلید API» وارد کنی.', 'stocksystem' ),
		'-109' => __( 'در پنل ملی‌پیامک باید آی‌پی مجاز تعریف کنی (آی‌پی سرور هاست).', 'stocksystem' ),
		'-108' => __( 'آی‌پی سرور سایت به‌خاطر تلاش‌های ناموفق مسدود شده است.', 'stocksystem' ),
		'-10'  => __( 'متغیرهای پیامک لینک دارند.', 'stocksystem' ),
		'-7'   => __( 'خطا در شمارهٔ فرستنده؛ با پشتیبانی ملی‌پیامک تماس بگیر.', 'stocksystem' ),
		'-6'   => __( 'خطای داخلی ملی‌پیامک؛ کمی بعد دوباره امتحان کن.', 'stocksystem' ),
		'-5'   => __( 'متن ارسالی با متغیرهای الگو جور نیست (الگو باید فقط یک متغیر {0} داشته باشد).', 'stocksystem' ),
		'-4'   => __( 'کد الگو اشتباه است یا هنوز تأیید نشده.', 'stocksystem' ),
		'-3'   => __( 'خط ارسال تعریف نشده است.', 'stocksystem' ),
		'-2'   => __( 'در هر ارسال فقط یک گیرنده مجاز است.', 'stocksystem' ),
		'-1'   => __( 'دسترسی وب‌سرویس در پنل ملی‌پیامک غیرفعال است.', 'stocksystem' ),
		'0'    => __( 'نام کاربری یا کلید API اشتباه است.', 'stocksystem' ),
		'2'    => __( 'اعتبار پنل پیامک تمام شده است.', 'stocksystem' ),
		'3'    => __( 'به سقف ارسال روزانهٔ پنل رسیده‌اید.', 'stocksystem' ),
		'4'    => __( 'محدودیت تعداد یا حجم پیامک.', 'stocksystem' ),
		'5'    => __( 'شمارهٔ فرستنده معتبر نیست.', 'stocksystem' ),
		'6'    => __( 'سامانهٔ ملی‌پیامک در حال به‌روزرسانی است.', 'stocksystem' ),
		'7'    => __( 'متن پیامک کلمهٔ فیلترشده دارد.', 'stocksystem' ),
		'9'    => __( 'ارسال از خطوط عمومی از طریق وب‌سرویس مجاز نیست.', 'stocksystem' ),
		'10'   => __( 'حساب کاربری ملی‌پیامک غیرفعال یا مسدود است.', 'stocksystem' ),
		'11'   => __( 'پیامک ارسال نشد (ممکن است شماره در لیست سیاه باشد).', 'stocksystem' ),
		'12'   => __( 'مدارک حساب ملی‌پیامک کامل نیست.', 'stocksystem' ),
		'14'   => __( 'متن پیامک لینک دارد.', 'stocksystem' ),
		'16'   => __( 'شمارهٔ گیرنده پیدا نشد.', 'stocksystem' ),
		'17'   => __( 'متن پیامک خالی است.', 'stocksystem' ),
		'18'   => __( 'شمارهٔ گیرنده نامعتبر است.', 'stocksystem' ),
		'19'   => __( 'از سقف ارسال ساعتی پنل گذشته‌اید.', 'stocksystem' ),
		'35'   => __( 'شمارهٔ گیرنده در لیست سیاه مخابرات است.', 'stocksystem' ),
	);

	$code = trim( (string) $code );

	// The docs print some codes as "110-"; normalise to "-110".
	if ( preg_match( '/^(\d+)-$/', $code, $m ) ) {
		$code = '-' . $m[1];
	}
	if ( in_array( $code, array( '108', '109', '110' ), true ) ) {
		$code = '-' . $code;
	}

	return isset( $map[ $code ] ) ? $map[ $code ] : '';
}

/* -------------------------------------------------------------------------
 * API calls
 * ---------------------------------------------------------------------- */

/**
 * One POST to Melipayamak's REST API.
 *
 * @return array|WP_Error {value: string, status: int, text: string}
 */
function stocksystem_melipayamak_call( $method, $params ) {
	$response = wp_remote_post(
		STOCKSYSTEM_MELIPAYAMAK_REST . $method,
		array(
			'timeout' => 15,
			'body'    => array_merge(
				array(
					'username' => trim( (string) stocksystem_opt( 'sms', 'username' ) ),
					'password' => trim( (string) stocksystem_opt( 'sms', 'password' ) ),
				),
				$params
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		return new WP_Error(
			'sms_http',
			sprintf(
				/* translators: %s: technical error */
				__( 'سایت نتوانست به ملی‌پیامک وصل شود (%s).', 'stocksystem' ),
				$response->get_error_message()
			)
		);
	}

	$body = trim( (string) wp_remote_retrieve_body( $response ) );
	$data = json_decode( $body, true );

	if ( ! is_array( $data ) ) {
		return new WP_Error(
			'sms_bad_response',
			sprintf(
				/* translators: 1: HTTP status, 2: start of the response */
				__( 'پاسخ نامعتبر از ملی‌پیامک (HTTP %1$d): %2$s', 'stocksystem' ),
				(int) wp_remote_retrieve_response_code( $response ),
				mb_substr( wp_strip_all_tags( $body ), 0, 120 )
			)
		);
	}

	return array(
		'value'  => isset( $data['Value'] ) ? (string) $data['Value'] : '',
		'status' => isset( $data['RetStatus'] ) ? (int) $data['RetStatus'] : 0,
		'text'   => isset( $data['StrRetStatus'] ) ? (string) $data['StrRetStatus'] : '',
	);
}

/**
 * Sends a pattern (service-line) message.
 *
 * @param string   $to      09xxxxxxxxx.
 * @param string[] $args    Template variables in order ({0}, {1}, …).
 * @param int      $body_id Approved template id.
 * @return string|WP_Error  Melipayamak's message id on success.
 */
function stocksystem_melipayamak_send_pattern( $to, $args, $body_id ) {
	$result = stocksystem_melipayamak_call(
		'BaseServiceNumber',
		array(
			'to'     => $to,
			'bodyId' => (int) $body_id,
			// Variables travel as one string separated by ";"; strip the
			// separator from the values so they can't shift places.
			'text'   => implode(
				';',
				array_map(
					function ( $arg ) {
						$arg = str_replace( ';', ' ', stocksystem_to_latin_digits( (string) $arg ) );
						// "100.000.000" reads as a web address to Melipayamak's link
						// check (code -10); group digits with commas instead.
						return preg_replace( '/(?<=\d)\.(?=\d)/', ',', $arg );
					},
					(array) $args
				)
			),
		)
	);

	if ( is_wp_error( $result ) ) {
		return $result;
	}

	// Success is a long numeric message id (recId); failures are short codes.
	if ( preg_match( '/^\d{10,}$/', $result['value'] ) ) {
		return $result['value'];
	}

	$code = '' !== $result['value'] ? $result['value'] : (string) $result['status'];
	$text = stocksystem_melipayamak_error_text( $code );

	return new WP_Error(
		'sms_rejected',
		sprintf(
			/* translators: 1: Persian explanation, 2: raw code */
			__( '%1$s (کد ملی‌پیامک: %2$s)', 'stocksystem' ),
			'' !== $text ? $text : ( '' !== $result['text'] ? $result['text'] : __( 'ارسال ناموفق بود.', 'stocksystem' ) ),
			$code
		)
	);
}

/** Remaining panel credit, or WP_Error. */
function stocksystem_melipayamak_credit() {
	$result = stocksystem_melipayamak_call( 'GetCredit', array() );

	if ( is_wp_error( $result ) ) {
		return $result;
	}

	if ( '' === $result['value'] || ! is_numeric( $result['value'] ) ) {
		$text = stocksystem_melipayamak_error_text( $result['value'] );
		return new WP_Error( 'sms_credit', '' !== $text ? $text : __( 'نام کاربری یا کلید API اشتباه است.', 'stocksystem' ) );
	}

	return (float) $result['value'];
}

/* -------------------------------------------------------------------------
 * Verification code
 * ---------------------------------------------------------------------- */

/**
 * Sends a verification code through the configured pattern. Records the
 * outcome for the settings page and, on failure, alerts the store by
 * e-mail (at most once an hour, so an empty credit doesn't flood the inbox).
 *
 * @return true|WP_Error
 */
function stocksystem_sms_send_otp( $phone, $code ) {
	$sent = stocksystem_melipayamak_send_pattern( $phone, array( $code ), (int) stocksystem_opt( 'sms', 'otp_body_id' ) );

	stocksystem_sms_record( $phone, $sent );

	if ( ! is_wp_error( $sent ) ) {
		return true;
	}

	if ( ! get_transient( 'stocksystem_sms_fail_alerted' ) ) {
		set_transient( 'stocksystem_sms_fail_alerted', 1, HOUR_IN_SECONDS );
		wp_mail(
			stocksystem_notify_email( 'otp' ),
			__( 'ارسال پیامک کد تأیید ناموفق بود', 'stocksystem' ),
			sprintf(
				/* translators: 1: error, 2: settings URL */
				__( "پیامک کد تأیید به مشتری نرسید؛ تا رفع مشکل، مشتری نمی‌تواند وارد حساب شود یا سفارش ثبت کند.\n\nخطا: %1\$s\n\nبررسی: %2\$s", 'stocksystem' ),
				$sent->get_error_message(),
				admin_url( 'admin.php?page=stocksystem-sms' )
			)
		);
	}

	return $sent;
}

/** Keeps the last send outcome (phone masked) for the settings page. */
function stocksystem_sms_record( $phone, $result ) {
	update_option(
		'stocksystem_sms_last',
		array(
			'time'  => time(),
			'phone' => substr( $phone, 0, 4 ) . '***' . substr( $phone, -4 ),
			'ok'    => ! is_wp_error( $result ),
			'note'  => is_wp_error( $result ) ? $result->get_error_message() : '',
		),
		false
	);
}

/* -------------------------------------------------------------------------
 * Admin: status panel + test send
 * ---------------------------------------------------------------------- */

function stocksystem_sms_status_panel( $slug ) {
	if ( 'sms' !== $slug ) {
		return;
	}

	$key    = 'stocksystem_sms_test_' . get_current_user_id();
	$detail = get_transient( $key );

	if ( is_array( $detail ) ) {
		delete_transient( $key );
		printf( '<div class="notice notice-%1$s"><p>%2$s</p></div>', $detail['ok'] ? 'success' : 'error', esc_html( $detail['message'] ) );
	}

	$configured = stocksystem_sms_is_configured();
	$connected  = stocksystem_sms_connected();
	$last       = get_option( 'stocksystem_sms_last' );
	$tests      = stocksystem_sms_test_options();
	?>
	<section class="ss-card">
		<div class="ss-card__head"><h2><?php esc_html_e( 'وضعیت', 'stocksystem' ); ?></h2></div>

		<?php if ( $connected ) : ?>
			<?php $credit = stocksystem_melipayamak_credit(); ?>
			<?php if ( $configured ) : ?>
				<p><strong style="color:#008a20">● <?php esc_html_e( 'روشن — کدهای تأیید با پیامک فرستاده می‌شوند.', 'stocksystem' ); ?></strong></p>
			<?php else : ?>
				<p><strong style="color:#b32d2e">● <?php esc_html_e( 'پنل وصل است ولی «کد الگوی کد تأیید» خالی است — کد ورود فعلاً به ایمیل مدیر می‌رود.', 'stocksystem' ); ?></strong></p>
			<?php endif; ?>
			<p>
				<?php if ( is_wp_error( $credit ) ) : ?>
					<span style="color:#b32d2e"><?php echo esc_html( sprintf( /* translators: %s: error */ __( 'اتصال به پنل برقرار نشد: %s', 'stocksystem' ), $credit->get_error_message() ) ); ?></span>
				<?php else : ?>
					<?php echo esc_html( sprintf( /* translators: %s: credit */ __( 'اتصال برقرار است — اعتبار پنل: %s', 'stocksystem' ), stocksystem_to_persian_digits( number_format( $credit ) ) ) ); ?>
				<?php endif; ?>
			</p>
		<?php else : ?>
			<p><strong style="color:#b32d2e">● <?php esc_html_e( 'خاموش — کد تأیید فعلاً به ایمیل مدیر می‌رود و مشتری آن را دریافت نمی‌کند.', 'stocksystem' ); ?></strong></p>
			<p class="description"><?php esc_html_e( 'برای روشن شدن: تیک «ارسال پیامک» را بزن، نام کاربری، کلید API و کد الگوها را وارد کن و ذخیره کن.', 'stocksystem' ); ?></p>
		<?php endif; ?>

		<?php if ( is_array( $last ) && ! empty( $last['time'] ) ) : ?>
			<p class="description">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: masked phone, 2: time ago, 3: result */
						__( 'آخرین ارسال: به %1$s، %2$s پیش — %3$s', 'stocksystem' ),
						stocksystem_to_persian_digits( $last['phone'] ),
						stocksystem_to_persian_digits( human_time_diff( (int) $last['time'] ) ),
						$last['ok'] ? __( 'موفق', 'stocksystem' ) : $last['note']
					)
				);
				?>
			</p>
		<?php endif; ?>

		<?php if ( $connected && $tests ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:12px">
				<input type="hidden" name="action" value="stocksystem_sms_test">
				<?php wp_nonce_field( 'stocksystem_sms_test' ); ?>
				<label for="ss-sms-test-kind"><?php esc_html_e( 'ارسال آزمایشی', 'stocksystem' ); ?></label>
				<select id="ss-sms-test-kind" name="kind">
					<?php foreach ( $tests as $kind => $label ) : ?>
						<option value="<?php echo esc_attr( $kind ); ?>"><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<label for="ss-sms-test"><?php esc_html_e( 'به:', 'stocksystem' ); ?></label>
				<input type="tel" id="ss-sms-test" name="phone" dir="ltr" placeholder="09123456789" inputmode="numeric" style="width:160px" required>
				<button type="submit" class="button"><?php esc_html_e( 'بفرست', 'stocksystem' ); ?></button>
			</form>
		<?php endif; ?>
	</section>
	<?php
}
add_action( 'stocksystem_kit_before_form', 'stocksystem_sms_status_panel' );

/** Messages that can be test-sent from the status panel: kind => label. */
function stocksystem_sms_test_options() {
	$options = array();

	if ( (int) stocksystem_opt( 'sms', 'otp_body_id' ) > 0 ) {
		$options['otp'] = __( 'کد تأیید', 'stocksystem' );
	}

	return apply_filters( 'stocksystem_sms_test_options', $options );
}

function stocksystem_sms_handle_test() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ) );
	}
	check_admin_referer( 'stocksystem_sms_test' );

	$phone = stocksystem_normalize_phone( isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '' );
	$kind  = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : 'otp';
	$tests = stocksystem_sms_test_options();
	$code  = (string) wp_rand( 1000, 9999 );

	if ( ! stocksystem_is_valid_phone( $phone ) ) {
		$result = new WP_Error( 'invalid_phone', __( 'شمارهٔ موبایل معتبر نیست (۱۱ رقم، با ۰۹ شروع شود).', 'stocksystem' ) );
	} elseif ( ! stocksystem_sms_connected() || ! isset( $tests[ $kind ] ) ) {
		$result = new WP_Error( 'not_configured', __( 'اول تنظیمات و کد الگوی این پیامک را وارد و ذخیره کن.', 'stocksystem' ) );
	} elseif ( 'otp' === $kind ) {
		$result = stocksystem_melipayamak_send_pattern( $phone, array( $code ), (int) stocksystem_opt( 'sms', 'otp_body_id' ) );
		stocksystem_sms_record( $phone, $result );
	} else {
		// Order/account messages: sample values in the template's order.
		$result = apply_filters( 'stocksystem_sms_test_send', new WP_Error( 'unknown', __( 'این پیامک قابل آزمایش نیست.', 'stocksystem' ) ), $kind, $phone );
		stocksystem_sms_record( $phone, $result );
	}

	set_transient(
		'stocksystem_sms_test_' . get_current_user_id(),
		array(
			'ok'      => ! is_wp_error( $result ),
			'message' => is_wp_error( $result )
				? sprintf( /* translators: %s: error */ __( 'ارسال نشد: %s', 'stocksystem' ), $result->get_error_message() )
				: ( 'otp' === $kind
					? sprintf(
						/* translators: 1: phone, 2: code */
						__( 'پیامک آزمایشی به %1$s فرستاده شد؛ باید کد %2$s برسد.', 'stocksystem' ),
						stocksystem_to_persian_digits( $phone ),
						stocksystem_to_persian_digits( $code )
					)
					: sprintf(
						/* translators: 1: message name, 2: phone */
						__( 'پیامک آزمایشی «%1$s» با مقادیر نمونه به %2$s فرستاده شد.', 'stocksystem' ),
						$tests[ $kind ],
						stocksystem_to_persian_digits( $phone )
					) ),
		),
		5 * MINUTE_IN_SECONDS
	);

	wp_safe_redirect( admin_url( 'admin.php?page=stocksystem-sms' ) );
	exit;
}
add_action( 'admin_post_stocksystem_sms_test', 'stocksystem_sms_handle_test' );
