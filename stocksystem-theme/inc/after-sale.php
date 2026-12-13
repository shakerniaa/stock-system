<?php
/**
 * After-sale requests: «انصراف از خرید» and «گارانتی».
 *
 * The customer opens the order in «حساب کاربری ← سفارش‌ها» and, while the
 * window is open, files a request: type, reason, description and up to
 * three photos. The owner gets an email, sees the request in the
 * «خدمات پس از فروش» box on the order screen, and answers with a status
 * and a message; the customer follows it on the same order page.
 *
 * Windows (from the delivery date = the order's «تکمیل شده» date):
 *  - انصراف: 7 working days (Fridays skipped) — the legal minimum of
 *    ماده ۳۷ قانون تجارت الکترونیکی; it can't be shortened by the terms.
 *  - گارانتی: 30 days (setting).
 * An order that is with the courier but not yet marked delivered is open
 * for both, counted from today.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const STOCKSYSTEM_AFTER_SALE_META = '_stocksystem_after_sale';

/* -------------------------------------------------------------------------
 * Settings (on «پرداخت بانکی»)
 * ---------------------------------------------------------------------- */

function stocksystem_after_sale_admin_fields( $pages ) {
	if ( ! isset( $pages['payx'] ) ) {
		return $pages;
	}
	$pages['payx']['sections'][] = array(
		'title'  => __( 'مرجوعی و گارانتی (درخواست از حساب مشتری)', 'stocksystem' ),
		'help'   => __( 'مهلت‌ها از روز «تکمیل شده» (تحویل) حساب می‌شوند. مهلت انصراف طبق ماده ۳۷ قانون تجارت الکترونیکی حداقل ۷ روز کاری است و کمتر از آن قابل تنظیم نیست.', 'stocksystem' ),
		'fields' => array(
			'return_workdays' => array(
				'type'    => 'text',
				'label'   => __( 'مهلت انصراف از خرید (روز کاری)', 'stocksystem' ),
				'default' => '7',
			),
			'warranty_days'   => array(
				'type'    => 'text',
				'label'   => __( 'مهلت گارانتی (روز)', 'stocksystem' ),
				'default' => '30',
			),
		),
	);
	return $pages;
}
add_filter( 'stocksystem_admin_pages', 'stocksystem_after_sale_admin_fields', 32 );

function stocksystem_after_sale_types() {
	return array(
		'warranty' => __( 'ایراد فنی (گارانتی)', 'stocksystem' ),
		'return'   => __( 'انصراف از خرید', 'stocksystem' ),
	);
}

function stocksystem_after_sale_reasons() {
	return array(
		'power'    => __( 'روشن نمی‌شود یا خودبه‌خود خاموش می‌شود', 'stocksystem' ),
		'display'  => __( 'مشکل صفحه‌نمایش', 'stocksystem' ),
		'input'    => __( 'کیبورد یا تاچ‌پد', 'stocksystem' ),
		'battery'  => __( 'باتری یا شارژ', 'stocksystem' ),
		'storage'  => __( 'هارد، کندی یا ویندوز', 'stocksystem' ),
		'io'       => __( 'صدا، وب‌کم، وای‌فای یا پورت‌ها', 'stocksystem' ),
		'mismatch' => __( 'مغایرت با مشخصات اعلام‌شده', 'stocksystem' ),
		'other'    => __( 'سایر', 'stocksystem' ),
	);
}

/** Request statuses: key => [customer-facing label, open?]. */
function stocksystem_after_sale_statuses() {
	return array(
		'new'      => array( __( 'ثبت شد — در انتظار بررسی', 'stocksystem' ), true ),
		'contact'  => array( __( 'در حال بررسی — با شما تماس می‌گیریم', 'stocksystem' ), true ),
		'send'     => array( __( 'تأیید شد — دستگاه را طبق هماهنگی ارسال کنید', 'stocksystem' ), true ),
		'received' => array( __( 'دستگاه دریافت شد — در حال بررسی فنی', 'stocksystem' ), true ),
		'repaired' => array( __( 'تعمیر یا تعویض شد — در حال ارسال برای شما', 'stocksystem' ), false ),
		'refunded' => array( __( 'مرجوع شد — مبلغ بازپرداخت شد', 'stocksystem' ), false ),
		'rejected' => array( __( 'رد شد', 'stocksystem' ), false ),
		'closed'   => array( __( 'بسته شد', 'stocksystem' ), false ),
	);
}

function stocksystem_after_sale_requests( WC_Order $order ) {
	$list = $order->get_meta( STOCKSYSTEM_AFTER_SALE_META );
	return is_array( $list ) ? $list : array();
}

/** Index of the request still in progress, or -1. */
function stocksystem_after_sale_open_index( WC_Order $order ) {
	$statuses = stocksystem_after_sale_statuses();
	foreach ( array_reverse( stocksystem_after_sale_requests( $order ), true ) as $i => $req ) {
		if ( ! empty( $statuses[ $req['status'] ][1] ) ) {
			return $i;
		}
	}
	return -1;
}

/** Adds N working days (Friday is the weekend) to a timestamp, end of that day. */
function stocksystem_add_workdays( $from, $days ) {
	$tz   = wp_timezone();
	$date = ( new DateTimeImmutable( '@' . $from ) )->setTimezone( $tz );
	while ( $days > 0 ) {
		$date = $date->modify( '+1 day' );
		if ( '5' !== $date->format( 'w' ) ) {
			--$days;
		}
	}
	return $date->setTime( 23, 59, 59 )->getTimestamp();
}

/**
 * Deadlines for an order: ['return' => ts|0, 'warranty' => ts|0].
 * 0 = not eligible (not shipped yet / closed status).
 */
function stocksystem_after_sale_deadlines( WC_Order $order ) {
	if ( ! $order->has_status( array( 'completed', 'with-courier' ) ) ) {
		return array( 'return' => 0, 'warranty' => 0 );
	}

	$done  = $order->get_date_completed();
	$start = $done ? $done->getTimestamp() : time();
	$work  = max( 7, (int) stocksystem_to_latin_digits( (string) stocksystem_opt( 'payx', 'return_workdays' ) ) );
	$days  = max( 1, (int) stocksystem_to_latin_digits( (string) stocksystem_opt( 'payx', 'warranty_days' ) ) );
	$tz    = wp_timezone();

	return array(
		'return'   => stocksystem_add_workdays( $start, $work ),
		'warranty' => ( new DateTimeImmutable( '@' . ( $start + $days * DAY_IN_SECONDS ) ) )->setTimezone( $tz )->setTime( 23, 59, 59 )->getTimestamp(),
	);
}

/** Types the customer may file right now. */
function stocksystem_after_sale_available_types( WC_Order $order ) {
	$limits = stocksystem_after_sale_deadlines( $order );
	$now    = time();
	$types  = array();
	foreach ( stocksystem_after_sale_types() as $type => $label ) {
		if ( $limits[ $type ] && $now <= $limits[ $type ] ) {
			$types[ $type ] = $label;
		}
	}
	return $types;
}

/* -------------------------------------------------------------------------
 * Customer side: card on the order page
 * ---------------------------------------------------------------------- */

function stocksystem_render_after_sale_card( WC_Order $order ) {
	$requests = stocksystem_after_sale_requests( $order );
	$open     = stocksystem_after_sale_open_index( $order );
	$types    = stocksystem_after_sale_available_types( $order );
	$limits   = stocksystem_after_sale_deadlines( $order );
	$statuses = stocksystem_after_sale_statuses();
	$result   = isset( $_GET['after_sale'] ) ? sanitize_key( wp_unslash( $_GET['after_sale'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

	// Nothing to show before the order has shipped.
	if ( ! $requests && ! $limits['warranty'] ) {
		return;
	}
	?>
	<section class="account-order-detail__card after-sale" id="after-sale">
		<span class="account-order-detail__section-title"><?php esc_html_e( 'خدمات پس از فروش', 'stocksystem' ); ?></span>

		<?php if ( 'sent' === $result ) : ?>
			<p class="after-sale__notice is-ok"><?php esc_html_e( 'درخواستتان ثبت شد. بررسی می‌کنیم و نتیجه همین‌جا نمایش داده می‌شود؛ در صورت نیاز تماس می‌گیریم.', 'stocksystem' ); ?></p>
		<?php elseif ( '' !== $result && 'sent' !== $result ) : ?>
			<p class="after-sale__notice is-err"><?php echo esc_html( stocksystem_after_sale_error_text( $result ) ); ?></p>
		<?php endif; ?>

		<?php foreach ( array_reverse( $requests ) as $req ) : ?>
			<div class="after-sale__request">
				<div class="after-sale__request-head">
					<b><?php echo esc_html( stocksystem_after_sale_types()[ $req['type'] ] ?? '' ); ?></b>
					<span class="after-sale__status<?php echo empty( $statuses[ $req['status'] ][1] ) ? ' is-closed' : ''; ?>"><?php echo esc_html( $statuses[ $req['status'] ][0] ?? $req['status'] ); ?></span>
				</div>
				<p class="account-order-detail__muted">
					<?php echo esc_html( stocksystem_jdate( 'j F Y', (int) $req['created'] ) ); ?>
					· <?php echo esc_html( stocksystem_after_sale_reasons()[ $req['reason'] ] ?? '' ); ?>
				</p>
				<?php if ( '' !== $req['desc'] ) : ?>
					<p><?php echo esc_html( $req['desc'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $req['log'] ) ) : ?>
					<ol class="after-sale__log">
						<?php foreach ( $req['log'] as $entry ) : ?>
							<?php if ( '' === (string) $entry['msg'] ) : ?>
								<?php continue; ?>
							<?php endif; ?>
							<li><time><?php echo esc_html( stocksystem_jdate( 'j F · H:i', (int) $entry['time'] ) ); ?></time> <?php echo esc_html( $entry['msg'] ); ?></li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<?php if ( $open < 0 && $types ) : ?>
			<p class="account-order-detail__muted">
				<?php if ( ! $order->get_date_completed() ) : ?>
					<?php esc_html_e( 'مهلت گارانتی و انصراف از روز تحویل سفارش به شما حساب می‌شود.', 'stocksystem' ); ?>
				<?php elseif ( isset( $types['warranty'] ) ) : ?>
					<?php echo esc_html( sprintf( /* translators: %s: date */ __( 'گارانتی این سفارش تا %s', 'stocksystem' ), stocksystem_jdate( 'j F Y', $limits['warranty'] ) ) ); ?>
				<?php endif; ?>
				<?php if ( $order->get_date_completed() && isset( $types['return'] ) ) : ?>
					· <?php echo esc_html( sprintf( /* translators: %s: date */ __( 'مهلت انصراف تا %s', 'stocksystem' ), stocksystem_jdate( 'j F Y', $limits['return'] ) ) ); ?>
				<?php endif; ?>
			</p>
			<details class="after-sale__form-wrap" <?php echo '' !== $result && 'sent' !== $result ? 'open' : ''; ?>>
				<summary class="btn btn--outline"><?php esc_html_e( 'ثبت درخواست گارانتی یا مرجوعی', 'stocksystem' ); ?></summary>
				<form class="after-sale__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data"
					onsubmit="var w=this.querySelector('[name=type][value=warranty]'),d=this.querySelector('[name=desc]');if(w&&w.checked&&d.value.trim().length<10){alert(<?php echo esc_attr( wp_json_encode( __( 'برای گارانتی، مشکل را دست‌کم در یک جمله توضیح دهید.', 'stocksystem' ) ) ); ?>);d.focus();return false;}this.querySelector('[type=submit]').disabled=true;">
					<input type="hidden" name="action" value="stocksystem_after_sale">
					<input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>">
					<?php wp_nonce_field( 'stocksystem_after_sale_' . $order->get_id(), 'after_sale_nonce' ); ?>

					<fieldset>
						<legend><?php esc_html_e( 'نوع درخواست', 'stocksystem' ); ?></legend>
						<?php $first = true; ?>
						<?php foreach ( $types as $type => $label ) : ?>
							<label class="after-sale__choice">
								<input type="radio" name="type" value="<?php echo esc_attr( $type ); ?>" <?php checked( $first ); ?> required>
								<span>
									<b><?php echo esc_html( $label ); ?></b>
									<small><?php echo esc_html( 'warranty' === $type ? __( 'ایرادی که در برگهٔ تست ثبت نشده؛ پس از بررسی تعمیر، یا اگر تعمیر ممکن نبود تعویض یا بازپرداخت می‌شود.', 'stocksystem' ) : __( 'دستگاه باید سالم، بدون تغییر و با جعبه و همهٔ متعلقات برگردد؛ هزینهٔ ارسال برگشت با شماست مگر ایراد فنی تأیید شود.', 'stocksystem' ) ); ?></small>
								</span>
							</label>
							<?php $first = false; ?>
						<?php endforeach; ?>
					</fieldset>

					<p>
						<label for="after-sale-reason"><?php esc_html_e( 'دلیل', 'stocksystem' ); ?></label>
						<select id="after-sale-reason" name="reason" required>
							<option value=""><?php esc_html_e( 'انتخاب کنید', 'stocksystem' ); ?></option>
							<?php foreach ( stocksystem_after_sale_reasons() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<p>
						<label for="after-sale-desc"><?php esc_html_e( 'توضیح کامل مشکل', 'stocksystem' ); ?></label>
						<textarea id="after-sale-desc" name="desc" rows="4" maxlength="2000" placeholder="<?php esc_attr_e( 'مشکل از کی شروع شد، در چه حالتی پیش می‌آید و چه کاری انجام دادید…', 'stocksystem' ); ?>"></textarea>
					</p>
					<p>
						<label for="after-sale-files"><?php esc_html_e( 'عکس از مشکل (اختیاری، حداکثر ۳ عکس، هرکدام ۵ مگابایت)', 'stocksystem' ); ?></label>
						<input type="file" id="after-sale-files" name="files[]" accept="image/*" multiple
							onchange="var f=this.files,bad=f.length>3;for(var i=0;i<f.length;i++){if(f[i].size>5242880){bad=true;}}if(bad){alert(<?php echo esc_attr( wp_json_encode( __( 'حداکثر ۳ عکس، هرکدام تا ۵ مگابایت.', 'stocksystem' ) ) ); ?>);this.value='';}">
						<small class="account-order-detail__muted"><?php esc_html_e( 'اگر ویدیو دارید، بعد از ثبت درخواست در واتساپ یا تلگرام برایمان بفرستید.', 'stocksystem' ); ?></small>
					</p>
					<label class="after-sale__agree">
						<input type="checkbox" name="agree" value="1" required>
						<span><?php esc_html_e( 'تا هماهنگی فروشگاه دستگاه را ارسال نمی‌کنم و آن را بدون تغییر، همراه جعبه، برگهٔ تست و متعلقات نگه می‌دارم.', 'stocksystem' ); ?></span>
					</label>
					<button type="submit" class="btn btn--primary"><?php esc_html_e( 'ثبت درخواست', 'stocksystem' ); ?></button>
				</form>
			</details>
		<?php elseif ( $open < 0 && ! $requests ) : ?>
			<p class="account-order-detail__muted"><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'مهلت گارانتی این سفارش در %s به پایان رسیده است. برای تعمیر با پشتیبانی تماس بگیرید.', 'stocksystem' ), stocksystem_jdate( 'j F Y', $limits['warranty'] ) ) ); ?></p>
		<?php endif; ?>
	</section>
	<?php
}

function stocksystem_after_sale_error_text( $code ) {
	$texts = array(
		'closed'  => __( 'مهلت این نوع درخواست برای این سفارش تمام شده است.', 'stocksystem' ),
		'open'    => __( 'برای این سفارش یک درخواست در حال بررسی دارید.', 'stocksystem' ),
		'reason'  => __( 'دلیل درخواست را انتخاب کنید.', 'stocksystem' ),
		'desc'    => __( 'برای گارانتی، مشکل را دست‌کم در یک جمله توضیح دهید.', 'stocksystem' ),
		'agree'   => __( 'تیک تأیید پایین فرم را بزنید.', 'stocksystem' ),
		'file'    => __( 'یکی از عکس‌ها ذخیره نشد (فقط تصویر تا ۵ مگابایت). دوباره تلاش کنید.', 'stocksystem' ),
		'big'     => __( 'حجم عکس‌ها زیاد بود و فرم نرسید. عکس کوچک‌تر یا کمتری انتخاب کنید (هرکدام حداکثر ۵ مگابایت).', 'stocksystem' ),
	);
	return $texts[ $code ] ?? __( 'ثبت درخواست انجام نشد. دوباره تلاش کنید.', 'stocksystem' );
}

/** Normalises files[] into a list of single-file arrays. */
function stocksystem_after_sale_files_from_post() {
	if ( empty( $_FILES['files'] ) || ! is_array( $_FILES['files']['name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return array();
	}
	$out = array();
	foreach ( $_FILES['files']['name'] as $i => $name ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		if ( '' === (string) $name || UPLOAD_ERR_NO_FILE === (int) $_FILES['files']['error'][ $i ] ) { // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			continue;
		}
		$out[] = array(
			'name'     => $name,
			'type'     => $_FILES['files']['type'][ $i ], // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			'tmp_name' => $_FILES['files']['tmp_name'][ $i ], // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			'error'    => $_FILES['files']['error'][ $i ], // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
			'size'     => $_FILES['files']['size'][ $i ], // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		);
	}
	return array_slice( $out, 0, 3 );
}

function stocksystem_handle_after_sale_submit() {
	// Photos bigger than the server's post_max_size arrive as an empty POST.
	if ( empty( $_POST ) ) {
		$back = wp_get_referer();
		wp_safe_redirect( add_query_arg( 'after_sale', 'big', $back ? $back : wc_get_account_endpoint_url( 'orders' ) ) . '#after-sale' );
		exit;
	}

	$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
	$order    = $order_id ? wc_get_order( $order_id ) : null;

	if ( ! $order || ! is_user_logged_in() || (int) $order->get_customer_id() !== get_current_user_id()
		|| ! isset( $_POST['after_sale_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['after_sale_nonce'] ) ), 'stocksystem_after_sale_' . $order_id ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ), 403 );
	}

	$back = function ( $code ) use ( $order ) {
		wp_safe_redirect( add_query_arg( 'after_sale', $code, $order->get_view_order_url() ) . '#after-sale' );
		exit;
	};

	$type   = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
	$reason = isset( $_POST['reason'] ) ? sanitize_key( wp_unslash( $_POST['reason'] ) ) : '';
	$desc   = isset( $_POST['desc'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['desc'] ) ) ) : '';

	if ( stocksystem_after_sale_open_index( $order ) >= 0 ) {
		$back( 'open' );
	}
	if ( ! isset( stocksystem_after_sale_available_types( $order )[ $type ] ) ) {
		$back( 'closed' );
	}
	if ( ! isset( stocksystem_after_sale_reasons()[ $reason ] ) ) {
		$back( 'reason' );
	}
	if ( 'warranty' === $type && mb_strlen( $desc ) < 10 ) {
		$back( 'desc' );
	}
	if ( empty( $_POST['agree'] ) ) {
		$back( 'agree' );
	}

	$files = array();
	foreach ( stocksystem_after_sale_files_from_post() as $n => $file ) {
		$stored = stocksystem_store_receipt_file( $file, 'after-sale-' . $order->get_id() . '-' . $n );
		if ( is_wp_error( $stored ) ) {
			foreach ( $files as $done ) {
				$path = stocksystem_receipt_path( $done );
				if ( $path ) {
					wp_delete_file( $path );
				}
			}
			$back( 'file' );
		}
		$files[] = $stored;
	}

	$requests   = stocksystem_after_sale_requests( $order );
	$requests[] = array(
		'type'    => $type,
		'reason'  => $reason,
		'desc'    => mb_substr( $desc, 0, 2000 ),
		'files'   => $files,
		'status'  => 'new',
		'created' => time(),
		'log'     => array(),
	);
	$order->update_meta_data( STOCKSYSTEM_AFTER_SALE_META, $requests );
	$order->add_order_note(
		sprintf(
			/* translators: 1: type, 2: reason */
			__( 'مشتری درخواست «%1$s» ثبت کرد — %2$s', 'stocksystem' ),
			stocksystem_after_sale_types()[ $type ],
			stocksystem_after_sale_reasons()[ $reason ]
		)
	);
	$order->save();

	wp_mail(
		stocksystem_notify_email( 'after_sale' ),
		sprintf(
			/* translators: 1: type, 2: order number */
			__( 'درخواست %1$s — سفارش %2$s', 'stocksystem' ),
			stocksystem_after_sale_types()[ $type ],
			$order->get_order_number()
		),
		sprintf(
			/* translators: 1: customer, 2: phone, 3: reason, 4: description, 5: link */
			__( "مشتری: %1\$s\nموبایل: %2\$s\nدلیل: %3\$s\n\n%4\$s\n\nبررسی و پاسخ: %5\$s", 'stocksystem' ),
			trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
			$order->get_billing_phone(),
			stocksystem_after_sale_reasons()[ $reason ],
			$desc,
			$order->get_edit_order_url()
		)
	);

	$back( 'sent' );
}
add_action( 'admin_post_stocksystem_after_sale', 'stocksystem_handle_after_sale_submit' );

/** Session ran out while the form was open: back to the login page. */
function stocksystem_after_sale_logged_out() {
	wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
	exit;
}
add_action( 'admin_post_nopriv_stocksystem_after_sale', 'stocksystem_after_sale_logged_out' );

/* -------------------------------------------------------------------------
 * Staff side
 * ---------------------------------------------------------------------- */

function stocksystem_after_sale_meta_box() {
	$screens = array( 'shop_order' );
	if ( function_exists( 'wc_get_page_screen_id' ) ) {
		$screens[] = wc_get_page_screen_id( 'shop-order' );
	}
	foreach ( array_unique( $screens ) as $screen ) {
		add_meta_box( 'stocksystem-after-sale', __( 'خدمات پس از فروش (مرجوعی / گارانتی)', 'stocksystem' ), 'stocksystem_render_after_sale_box', $screen, 'normal', 'high' );
	}
}
add_action( 'add_meta_boxes', 'stocksystem_after_sale_meta_box', 31 );

function stocksystem_after_sale_file_url( WC_Order $order, $req_index, $file_index ) {
	return wp_nonce_url(
		admin_url( 'admin-post.php?action=stocksystem_after_sale_file&order=' . $order->get_id() . '&r=' . (int) $req_index . '&f=' . (int) $file_index ),
		'stocksystem_after_sale_file_' . $order->get_id()
	);
}

function stocksystem_render_after_sale_box( $post_or_order ) {
	$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
	if ( ! $order ) {
		return;
	}

	$requests = stocksystem_after_sale_requests( $order );
	$limits   = stocksystem_after_sale_deadlines( $order );
	$statuses = stocksystem_after_sale_statuses();

	if ( ! $requests ) {
		echo '<p class="description" style="margin:0">';
		if ( $limits['warranty'] ) {
			echo esc_html(
				sprintf(
					/* translators: 1: return deadline, 2: warranty deadline */
					__( 'درخواستی ثبت نشده. مهلت انصراف مشتری تا %1$s و گارانتی تا %2$s است.', 'stocksystem' ),
					stocksystem_jdate( 'j F Y', $limits['return'] ),
					stocksystem_jdate( 'j F Y', $limits['warranty'] )
				)
			);
		} else {
			esc_html_e( 'بعد از «تحویل به پیک/پست» یا «تکمیل شده»، مشتری می‌تواند از حسابش درخواست گارانتی یا انصراف ثبت کند.', 'stocksystem' );
		}
		echo '</p>';
		return;
	}

	wp_nonce_field( 'stocksystem_after_sale_admin', 'stocksystem_after_sale_admin_nonce' );

	foreach ( array_reverse( $requests, true ) as $i => $req ) {
		$is_open = ! empty( $statuses[ $req['status'] ][1] );
		?>
		<div style="border:1px solid <?php echo $is_open ? '#d63638' : '#dcdcde'; ?>;border-radius:6px;padding:10px 12px;margin-bottom:10px">
			<p style="margin:0 0 6px">
				<b><?php echo esc_html( stocksystem_after_sale_types()[ $req['type'] ] ?? '' ); ?></b>
				— <?php echo esc_html( stocksystem_after_sale_reasons()[ $req['reason'] ] ?? '' ); ?>
				<span class="description">· <?php echo esc_html( stocksystem_jdate( 'j F Y، H:i', (int) $req['created'] ) ); ?></span>
			</p>
			<?php if ( '' !== $req['desc'] ) : ?>
				<p style="margin:0 0 6px;white-space:pre-line"><?php echo esc_html( $req['desc'] ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $req['files'] ) ) : ?>
				<p style="margin:0 0 6px">
					<?php foreach ( $req['files'] as $f => $file ) : ?>
						<a class="button button-small" href="<?php echo esc_url( stocksystem_after_sale_file_url( $order, $i, $f ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( sprintf( /* translators: %d: number */ __( 'عکس %d', 'stocksystem' ), $f + 1 ) ); ?></a>
					<?php endforeach; ?>
				</p>
			<?php endif; ?>
			<?php if ( ! empty( $req['log'] ) ) : ?>
				<ul style="margin:0 0 6px;padding-inline-start:16px;list-style:disc">
					<?php foreach ( $req['log'] as $entry ) : ?>
						<li><span class="description"><?php echo esc_html( stocksystem_jdate( 'j F H:i', (int) $entry['time'] ) ); ?></span> — <?php echo esc_html( $statuses[ $entry['status'] ][0] ?? '' ); ?><?php echo '' !== (string) $entry['msg'] ? ' · ' . esc_html( $entry['msg'] ) : ''; ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<p style="margin:0;display:flex;gap:8px;flex-wrap:wrap;align-items:flex-start">
				<select name="ss_after_sale[<?php echo (int) $i; ?>][status]">
					<?php foreach ( $statuses as $key => $info ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $req['status'], $key ); ?>><?php echo esc_html( $info[0] ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="text" name="ss_after_sale[<?php echo (int) $i; ?>][msg]" style="flex:1;min-width:240px" placeholder="<?php esc_attr_e( 'پیام برای مشتری (در صفحهٔ سفارشش نمایش داده می‌شود)', 'stocksystem' ); ?>">
			</p>
			<p class="description" style="margin:4px 0 0"><?php esc_html_e( 'وضعیت یا پیام را عوض کن و سفارش را «به‌روزرسانی» کن.', 'stocksystem' ); ?></p>
		</div>
		<?php
	}
}

function stocksystem_save_after_sale_box( $order_id ) {
	if ( empty( $_POST['ss_after_sale'] ) || ! isset( $_POST['stocksystem_after_sale_admin_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['stocksystem_after_sale_admin_nonce'] ) ), 'stocksystem_after_sale_admin' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		return;
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}

	$requests = stocksystem_after_sale_requests( $order );
	$statuses = stocksystem_after_sale_statuses();
	$changed  = false;

	foreach ( (array) wp_unslash( $_POST['ss_after_sale'] ) as $i => $in ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised below.
		$i = (int) $i;
		if ( ! isset( $requests[ $i ] ) ) {
			continue;
		}
		$status = sanitize_key( $in['status'] ?? '' );
		$status = isset( $statuses[ $status ] ) ? $status : $requests[ $i ]['status'];
		$msg    = sanitize_text_field( $in['msg'] ?? '' );

		if ( $status === $requests[ $i ]['status'] && '' === $msg ) {
			continue;
		}

		$requests[ $i ]['status'] = $status;
		$requests[ $i ]['log'][]  = array( 'time' => time(), 'status' => $status, 'msg' => '' !== $msg ? $msg : $statuses[ $status ][0] );
		$changed                  = true;

		// Customer note: shows on their order page and emails them if they gave an email.
		$order->add_order_note(
			sprintf(
				/* translators: 1: type, 2: status, 3: message */
				__( 'درخواست %1$s: %2$s%3$s', 'stocksystem' ),
				stocksystem_after_sale_types()[ $requests[ $i ]['type'] ] ?? '',
				$statuses[ $status ][0],
				'' !== $msg ? ' — ' . $msg : ''
			),
			1
		);
	}

	if ( $changed ) {
		$order->update_meta_data( STOCKSYSTEM_AFTER_SALE_META, $requests );
		$order->save();
	}
}
add_action( 'woocommerce_process_shop_order_meta', 'stocksystem_save_after_sale_box', 61 );

function stocksystem_after_sale_file() {
	$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
	if ( ! current_user_can( 'edit_shop_orders' ) || ! check_admin_referer( 'stocksystem_after_sale_file_' . $order_id ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ), 403 );
	}
	$order    = wc_get_order( $order_id );
	$requests = $order ? stocksystem_after_sale_requests( $order ) : array();
	$r        = isset( $_GET['r'] ) ? absint( $_GET['r'] ) : 0;
	$f        = isset( $_GET['f'] ) ? absint( $_GET['f'] ) : 0;
	$path     = isset( $requests[ $r ]['files'][ $f ] ) ? stocksystem_receipt_path( $requests[ $r ]['files'][ $f ] ) : '';
	if ( ! $path ) {
		wp_die( esc_html__( 'فایل پیدا نشد.', 'stocksystem' ), 404 );
	}
	$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
	$mime = stocksystem_receipt_mimes()[ $ext ] ?? 'application/octet-stream';
	nocache_headers();
	header( 'Content-Type: ' . $mime );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}
add_action( 'admin_post_stocksystem_after_sale_file', 'stocksystem_after_sale_file' );

/* Orders list: a column flag for requests waiting on the store. */
function stocksystem_after_sale_column( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'order_status' === $key ) {
			$out['ss_after_sale'] = __( 'پس از فروش', 'stocksystem' );
		}
	}
	return $out;
}
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'stocksystem_after_sale_column', 30 );
add_filter( 'manage_edit-shop_order_columns', 'stocksystem_after_sale_column', 30 );

function stocksystem_after_sale_column_value( $column, $post_or_order ) {
	if ( 'ss_after_sale' !== $column ) {
		return;
	}
	$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order );
	if ( ! $order ) {
		return;
	}
	$open = stocksystem_after_sale_open_index( $order );
	if ( $open >= 0 ) {
		$req = stocksystem_after_sale_requests( $order )[ $open ];
		echo '<mark class="order-status status-on-hold"><span>' . esc_html( ( 'return' === $req['type'] ? __( 'انصراف', 'stocksystem' ) : __( 'گارانتی', 'stocksystem' ) ) . ' · ' . ( 'new' === $req['status'] ? __( 'جدید', 'stocksystem' ) : __( 'در جریان', 'stocksystem' ) ) ) . '</span></mark>';
	}
}
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'stocksystem_after_sale_column_value', 10, 2 );
add_action( 'manage_shop_order_posts_custom_column', 'stocksystem_after_sale_column_value', 10, 2 );
