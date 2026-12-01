<?php
/**
 * Payment receipts (فیش واریزی) for bank-transfer orders.
 *
 * Two ways in, one storage:
 *  1. At the payment step. WooCommerce submits checkout by AJAX with
 *     $form.serialize(), which drops file inputs, so the receipt is
 *     uploaded on its own the moment it's picked, parked against the
 *     WC session, and attached to the order when the order is created.
 *  2. Afterwards, from the order-received / view-order page, for a
 *     customer who placed the order first and paid later.
 *
 * Receipts carry names, card digits and amounts, so they are NOT put in
 * the media library (whose URLs are public and guessable). They go in a
 * private folder under uploads with a deny-all .htaccess, and staff see
 * them through an admin-only endpoint.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STOCKSYSTEM_RECEIPT_META', '_stocksystem_receipt_file' );
define( 'STOCKSYSTEM_RECEIPT_TIME_META', '_stocksystem_receipt_uploaded' );
define( 'STOCKSYSTEM_RECEIPT_MAX_BYTES', 5 * MB_IN_BYTES );
define( 'STOCKSYSTEM_RECEIPT_SESSION_KEY', 'stocksystem_pending_receipt' );

/** Allowed receipt types: extension => mime. */
function stocksystem_receipt_mimes() {
	return array(
		'jpg'  => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'png'  => 'image/png',
		'webp' => 'image/webp',
		'heic' => 'image/heic',
		'pdf'  => 'application/pdf',
	);
}

/**
 * The private receipts folder, created (with its guards) on first use.
 * Returns '' when it can't be created, which callers treat as an
 * upload failure rather than falling back to a public location.
 */
function stocksystem_receipt_dir() {
	$uploads = wp_upload_dir( null, false );

	if ( ! empty( $uploads['error'] ) ) {
		return '';
	}

	$dir = trailingslashit( $uploads['basedir'] ) . 'stocksystem-receipts';

	if ( ! is_dir( $dir ) && ! wp_mkdir_p( $dir ) ) {
		return '';
	}

	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		// Apache 2.2 and 2.4 syntax both, since shared hosts vary.
		file_put_contents( $dir . '/.htaccess', "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	if ( ! file_exists( $dir . '/index.php' ) ) {
		file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	return $dir;
}

/**
 * Validates and stores one uploaded file under $basename.{ext}.
 *
 * @return string|WP_Error stored filename (relative to the receipts dir)
 */
function stocksystem_store_receipt_file( $file, $basename ) {
	if ( empty( $file ) || ! isset( $file['error'] ) ) {
		return new WP_Error( 'no_file', __( 'فایلی انتخاب نشده است.', 'stocksystem' ) );
	}

	if ( UPLOAD_ERR_INI_SIZE === $file['error'] || UPLOAD_ERR_FORM_SIZE === $file['error'] ) {
		return new WP_Error( 'too_big', __( 'حجم فایل بیشتر از حد مجاز است (حداکثر ۵ مگابایت).', 'stocksystem' ) );
	}

	if ( UPLOAD_ERR_OK !== $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return new WP_Error( 'upload_error', __( 'آپلود فایل انجام نشد. دوباره تلاش کنید.', 'stocksystem' ) );
	}

	if ( $file['size'] > STOCKSYSTEM_RECEIPT_MAX_BYTES ) {
		return new WP_Error( 'too_big', __( 'حجم فایل بیشتر از حد مجاز است (حداکثر ۵ مگابایت).', 'stocksystem' ) );
	}

	// Trust the content, not the name the browser sent.
	$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], stocksystem_receipt_mimes() );
	$ext   = $check['ext'];

	if ( ! $ext ) {
		// HEIC isn't recognised by every PHP build; let it through on
		// its extension alone, it is never executed or rendered inline.
		$name_ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		if ( 'heic' === $name_ext ) {
			$ext = 'heic';
		}
	}

	if ( ! $ext || ! isset( stocksystem_receipt_mimes()[ $ext ] ) ) {
		return new WP_Error( 'bad_type', __( 'فقط تصویر (JPG، PNG، WEBP، HEIC) یا PDF قابل قبول است.', 'stocksystem' ) );
	}

	$dir = stocksystem_receipt_dir();

	if ( ! $dir ) {
		return new WP_Error( 'no_dir', __( 'ذخیرهٔ فایل ممکن نشد. لطفاً با پشتیبانی تماس بگیرید.', 'stocksystem' ) );
	}

	$filename = sanitize_file_name( $basename . '-' . wp_generate_password( 12, false ) . '.' . $ext );

	if ( ! move_uploaded_file( $file['tmp_name'], $dir . '/' . $filename ) ) {
		return new WP_Error( 'move_failed', __( 'ذخیرهٔ فایل ممکن نشد. دوباره تلاش کنید.', 'stocksystem' ) );
	}

	chmod( $dir . '/' . $filename, 0640 ); // phpcs:ignore WordPress.WP.AlternativeFunctions

	return $filename;
}

/** Absolute path for a stored receipt filename, or '' if missing. */
function stocksystem_receipt_path( $filename ) {
	$filename = basename( (string) $filename );
	$dir      = stocksystem_receipt_dir();

	if ( ! $filename || ! $dir || ! file_exists( $dir . '/' . $filename ) ) {
		return '';
	}

	return $dir . '/' . $filename;
}

/** Whether an order already has a receipt on file. */
function stocksystem_order_has_receipt( $order ) {
	return $order && '' !== (string) $order->get_meta( STOCKSYSTEM_RECEIPT_META );
}

/** Pending checkout uploads older than two days are never coming back. */
function stocksystem_prune_pending_receipts() {
	$dir = stocksystem_receipt_dir();

	if ( ! $dir ) {
		return;
	}

	foreach ( (array) glob( $dir . '/pending-*' ) as $path ) {
		if ( is_file( $path ) && filemtime( $path ) < time() - 2 * DAY_IN_SECONDS ) {
			wp_delete_file( $path );
		}
	}
}

/**
 * Records a receipt against an order: meta, note, staff email.
 * Status stays on-hold — a picture of a receipt isn't money in the
 * account; staff confirm it from the order screen.
 */
function stocksystem_attach_receipt_to_order( WC_Order $order, $filename, $source ) {
	$previous = (string) $order->get_meta( STOCKSYSTEM_RECEIPT_META );

	$order->update_meta_data( STOCKSYSTEM_RECEIPT_META, $filename );
	$order->update_meta_data( STOCKSYSTEM_RECEIPT_TIME_META, time() );
	$order->save();

	if ( $previous && $previous !== $filename ) {
		$old = stocksystem_receipt_path( $previous );
		if ( $old ) {
			wp_delete_file( $old );
		}
	}

	$order->add_order_note(
		'checkout' === $source
			? __( 'فیش واریزی همراه ثبت سفارش آپلود شد — در انتظار بررسی و تأیید واریز.', 'stocksystem' )
			: __( 'مشتری فیش واریزی را آپلود کرد — در انتظار بررسی و تأیید واریز.', 'stocksystem' )
	);

	wp_mail(
		stocksystem_notify_email( 'receipt' ),
		sprintf(
			/* translators: %s: order number */
			__( 'فیش واریزی سفارش #%s رسید', 'stocksystem' ),
			$order->get_order_number()
		),
		sprintf(
			/* translators: 1: order number, 2: customer name, 3: amount, 4: admin link */
			__( "فیش واریزی سفارش #%1\$s از %2\$s آپلود شد.\nمبلغ سفارش: %3\$s\n\nبرای بررسی و تأیید:\n%4\$s", 'stocksystem' ),
			$order->get_order_number(),
			$order->get_formatted_billing_full_name(),
			wp_strip_all_tags( wc_price( $order->get_total() ) ),
			$order->get_edit_order_url()
		)
	);

	do_action( 'stocksystem_receipt_uploaded', $order, $filename, $source );
}

/* -------------------------------------------------------------------------
 * 1. Upload at the payment step (before the order exists)
 * ---------------------------------------------------------------------- */

function stocksystem_ajax_checkout_receipt() {
	check_ajax_referer( 'stocksystem_receipt', 'nonce' );

	if ( ! WC()->session ) {
		wp_send_json_error( array( 'message' => __( 'نشست خرید پیدا نشد. صفحه را تازه کنید.', 'stocksystem' ) ) );
	}

	stocksystem_prune_pending_receipts();

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated in stocksystem_store_receipt_file().
	$stored = stocksystem_store_receipt_file( isset( $_FILES['receipt'] ) ? $_FILES['receipt'] : array(), 'pending' );

	if ( is_wp_error( $stored ) ) {
		wp_send_json_error( array( 'message' => $stored->get_error_message() ) );
	}

	// Replacing an earlier pick: drop the old file now.
	$old = WC()->session->get( STOCKSYSTEM_RECEIPT_SESSION_KEY );
	if ( $old && stocksystem_receipt_path( $old ) ) {
		wp_delete_file( stocksystem_receipt_path( $old ) );
	}

	WC()->session->set( STOCKSYSTEM_RECEIPT_SESSION_KEY, $stored );

	wp_send_json_success(
		array(
			'message' => __( 'فیش آپلود شد.', 'stocksystem' ),
		)
	);
}
add_action( 'wp_ajax_stocksystem_checkout_receipt', 'stocksystem_ajax_checkout_receipt' );
add_action( 'wp_ajax_nopriv_stocksystem_checkout_receipt', 'stocksystem_ajax_checkout_receipt' );

function stocksystem_ajax_checkout_receipt_remove() {
	check_ajax_referer( 'stocksystem_receipt', 'nonce' );

	if ( WC()->session ) {
		$old = WC()->session->get( STOCKSYSTEM_RECEIPT_SESSION_KEY );
		if ( $old && stocksystem_receipt_path( $old ) ) {
			wp_delete_file( stocksystem_receipt_path( $old ) );
		}
		WC()->session->set( STOCKSYSTEM_RECEIPT_SESSION_KEY, null );
	}

	wp_send_json_success();
}
add_action( 'wp_ajax_stocksystem_checkout_receipt_remove', 'stocksystem_ajax_checkout_receipt_remove' );
add_action( 'wp_ajax_nopriv_stocksystem_checkout_receipt_remove', 'stocksystem_ajax_checkout_receipt_remove' );

/** Whether a receipt is waiting in this session for the order. */
function stocksystem_session_has_receipt() {
	if ( ! WC()->session ) {
		return false;
	}

	$pending = WC()->session->get( STOCKSYSTEM_RECEIPT_SESSION_KEY );

	return $pending && stocksystem_receipt_path( $pending );
}

/** Upload box inside the bank-transfer payment fields. */
function stocksystem_checkout_receipt_field() {
	get_template_part(
		'template-parts/checkout/receipt-upload',
		null,
		array(
			'mode'     => 'checkout',
			'uploaded' => stocksystem_session_has_receipt(),
		)
	);
}

/** Moves the session's receipt onto the freshly created order. */
function stocksystem_claim_session_receipt( $order_id ) {
	$order = wc_get_order( $order_id );

	if ( ! $order || 'stocksystem_bank' !== $order->get_payment_method() || ! WC()->session ) {
		return;
	}

	$pending = WC()->session->get( STOCKSYSTEM_RECEIPT_SESSION_KEY );
	$path    = $pending ? stocksystem_receipt_path( $pending ) : '';

	if ( ! $path ) {
		return;
	}

	$final = preg_replace( '/^pending-/', 'order-' . $order->get_id() . '-', basename( $path ) );

	if ( ! rename( $path, dirname( $path ) . '/' . $final ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		$final = basename( $path );
	}

	WC()->session->set( STOCKSYSTEM_RECEIPT_SESSION_KEY, null );

	stocksystem_attach_receipt_to_order( $order, $final, 'checkout' );
}
// Before process_payment() runs (which happens right after this hook),
// so the gateway already sees the receipt.
add_action( 'woocommerce_checkout_order_processed', 'stocksystem_claim_session_receipt', 5 );

/* -------------------------------------------------------------------------
 * 2. Upload after the order (order-received / view-order)
 * ---------------------------------------------------------------------- */

/** Whether this order is a bank-transfer order still waiting on money. */
function stocksystem_order_awaits_transfer( $order ) {
	return $order
		&& 'stocksystem_bank' === $order->get_payment_method()
		&& $order->has_status( array( 'on-hold', 'pending' ) );
}

/** Bank details + receipt status/upload block for one order. */
function stocksystem_render_order_payment_box( $order ) {
	if ( ! stocksystem_order_awaits_transfer( $order ) ) {
		return;
	}

	get_template_part( 'template-parts/checkout/order-payment-box', null, array( 'order' => $order ) );
}

function stocksystem_handle_receipt_upload() {
	$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
	$key      = isset( $_POST['order_key'] ) ? sanitize_text_field( wp_unslash( $_POST['order_key'] ) ) : '';
	$order    = $order_id ? wc_get_order( $order_id ) : false;
	$back     = wp_get_referer() ? wp_get_referer() : home_url( '/' );

	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'stocksystem_receipt_' . $order_id ) ) {
		wp_safe_redirect( add_query_arg( 'receipt', 'expired', $back ) );
		exit;
	}

	// The order key is the same secret WooCommerce uses for the
	// order-received URL, so a guest who can see the page can upload.
	if ( ! $order || ! hash_equals( $order->get_order_key(), $key ) ) {
		wp_safe_redirect( add_query_arg( 'receipt', 'denied', $back ) );
		exit;
	}

	if ( ! stocksystem_order_awaits_transfer( $order ) ) {
		wp_safe_redirect( add_query_arg( 'receipt', 'closed', $back ) );
		exit;
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated in stocksystem_store_receipt_file().
	$stored = stocksystem_store_receipt_file( isset( $_FILES['receipt'] ) ? $_FILES['receipt'] : array(), 'order-' . $order->get_id() );

	if ( is_wp_error( $stored ) ) {
		wp_safe_redirect( add_query_arg( 'receipt', $stored->get_error_code(), $back ) );
		exit;
	}

	stocksystem_attach_receipt_to_order( $order, $stored, 'order-page' );

	wp_safe_redirect( add_query_arg( 'receipt', 'ok', remove_query_arg( 'receipt', $back ) ) . '#order-payment' );
	exit;
}
add_action( 'admin_post_stocksystem_upload_receipt', 'stocksystem_handle_receipt_upload' );
add_action( 'admin_post_nopriv_stocksystem_upload_receipt', 'stocksystem_handle_receipt_upload' );

/** Customer-facing text for the ?receipt= result codes. */
function stocksystem_receipt_result_message( $code ) {
	$messages = array(
		'ok'           => array( 'success', __( 'فیش واریزی دریافت شد. پس از بررسی، سفارش شما تأیید و آمادهٔ ارسال می‌شود.', 'stocksystem' ) ),
		'expired'      => array( 'error', __( 'زمان صفحه گذشته بود. صفحه را تازه کنید و دوباره فیش را بفرستید.', 'stocksystem' ) ),
		'denied'       => array( 'error', __( 'این سفارش پیدا نشد.', 'stocksystem' ) ),
		'closed'       => array( 'error', __( 'این سفارش دیگر منتظر واریز نیست.', 'stocksystem' ) ),
		'too_big'      => array( 'error', __( 'حجم فایل بیشتر از ۵ مگابایت است.', 'stocksystem' ) ),
		'bad_type'     => array( 'error', __( 'فقط تصویر یا PDF قابل قبول است.', 'stocksystem' ) ),
		'no_file'      => array( 'error', __( 'فایلی انتخاب نشده بود.', 'stocksystem' ) ),
	);

	return isset( $messages[ $code ] ) ? $messages[ $code ] : array( 'error', __( 'آپلود فیش انجام نشد. دوباره تلاش کنید.', 'stocksystem' ) );
}

// View-order page in «حساب من».
add_action( 'woocommerce_view_order', 'stocksystem_view_order_payment_box', 5 );
function stocksystem_view_order_payment_box( $order_id ) {
	stocksystem_render_order_payment_box( wc_get_order( $order_id ) );
}

/* -------------------------------------------------------------------------
 * Staff side
 * ---------------------------------------------------------------------- */

/** Streams a receipt to staff. Never linked publicly. */
function stocksystem_view_receipt() {
	$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;

	if ( ! current_user_can( 'edit_shop_orders' ) || ! check_admin_referer( 'stocksystem_view_receipt_' . $order_id ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ), 403 );
	}

	$order = wc_get_order( $order_id );
	$path  = $order ? stocksystem_receipt_path( $order->get_meta( STOCKSYSTEM_RECEIPT_META ) ) : '';

	if ( ! $path ) {
		wp_die( esc_html__( 'فیشی برای این سفارش پیدا نشد.', 'stocksystem' ), 404 );
	}

	$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
	$mime = isset( stocksystem_receipt_mimes()[ $ext ] ) ? stocksystem_receipt_mimes()[ $ext ] : 'application/octet-stream';

	nocache_headers();
	header( 'Content-Type: ' . $mime );
	header( 'Content-Length: ' . filesize( $path ) );
	header( 'Content-Disposition: inline; filename="receipt-' . $order->get_order_number() . '.' . $ext . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
}
add_action( 'admin_post_stocksystem_view_receipt', 'stocksystem_view_receipt' );

function stocksystem_receipt_view_url( $order ) {
	return wp_nonce_url(
		admin_url( 'admin-post.php?action=stocksystem_view_receipt&order=' . $order->get_id() ),
		'stocksystem_view_receipt_' . $order->get_id()
	);
}

/** Confirms a transfer: on-hold → processing, in one click. */
function stocksystem_confirm_transfer() {
	$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;

	if ( ! current_user_can( 'edit_shop_orders' ) || ! check_admin_referer( 'stocksystem_confirm_transfer_' . $order_id ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ), 403 );
	}

	$order = wc_get_order( $order_id );

	if ( $order && $order->has_status( array( 'on-hold', 'pending' ) ) ) {
		$order->payment_complete();
		$order->add_order_note( __( 'واریز بررسی و تأیید شد.', 'stocksystem' ) );
	}

	wp_safe_redirect( $order ? $order->get_edit_order_url() : admin_url() );
	exit;
}
add_action( 'admin_post_stocksystem_confirm_transfer', 'stocksystem_confirm_transfer' );

/** Receipt panel on the order edit screen (HPOS and legacy). */
function stocksystem_receipt_meta_box() {
	$screens = array( 'shop_order' );

	if ( function_exists( 'wc_get_page_screen_id' ) ) {
		$screens[] = wc_get_page_screen_id( 'shop-order' );
	}

	foreach ( array_unique( $screens ) as $screen ) {
		add_meta_box( 'stocksystem-receipt', __( 'فیش واریزی', 'stocksystem' ), 'stocksystem_render_receipt_meta_box', $screen, 'side', 'high' );
	}
}
add_action( 'add_meta_boxes', 'stocksystem_receipt_meta_box' );

function stocksystem_render_receipt_meta_box( $post_or_order ) {
	$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );

	if ( ! $order || 'stocksystem_bank' !== $order->get_payment_method() ) {
		echo '<p>' . esc_html__( 'این سفارش با واریز به حساب پرداخت نشده است.', 'stocksystem' ) . '</p>';
		return;
	}

	if ( ! stocksystem_order_has_receipt( $order ) ) {
		echo '<p>' . esc_html__( 'مشتری هنوز فیشی آپلود نکرده است.', 'stocksystem' ) . '</p>';
	} else {
		$time = (int) $order->get_meta( STOCKSYSTEM_RECEIPT_TIME_META );
		$url  = stocksystem_receipt_view_url( $order );
		$ext  = strtolower( pathinfo( (string) $order->get_meta( STOCKSYSTEM_RECEIPT_META ), PATHINFO_EXTENSION ) );

		if ( in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp' ), true ) ) {
			printf( '<a href="%1$s" target="_blank" rel="noopener"><img src="%1$s" alt="" style="width:100%%;height:auto;border:1px solid #dcdcde;border-radius:4px"></a>', esc_url( $url ) );
		}

		printf( '<p><a class="button" href="%s" target="_blank" rel="noopener">%s</a></p>', esc_url( $url ), esc_html__( 'باز کردن فیش', 'stocksystem' ) );

		if ( $time ) {
			echo '<p class="description">' . esc_html(
				sprintf(
					/* translators: %s: date */
					__( 'آپلود: %s', 'stocksystem' ),
					function_exists( 'stocksystem_jdate' ) ? stocksystem_jdate( 'j F Y، H:i', $time ) : wp_date( 'Y-m-d H:i', $time )
				)
			) . '</p>';
		}
	}

	if ( $order->has_status( array( 'on-hold', 'pending' ) ) ) {
		$confirm = wp_nonce_url(
			admin_url( 'admin-post.php?action=stocksystem_confirm_transfer&order=' . $order->get_id() ),
			'stocksystem_confirm_transfer_' . $order->get_id()
		);
		printf(
			'<p><a class="button button-primary" href="%s" onclick="return confirm(%s)">%s</a></p>',
			esc_url( $confirm ),
			esc_attr( wp_json_encode( __( 'مبلغ در حساب نشسته است؟ سفارش به «در حال انجام» می‌رود.', 'stocksystem' ) ) ),
			esc_html__( 'تأیید واریز', 'stocksystem' )
		);
	}
}

/** «فیش» column flag in the orders list, so pending checks stand out. */
function stocksystem_receipt_order_column( $columns ) {
	$new = array();

	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'order_status' === $key ) {
			$new['stocksystem_receipt'] = __( 'فیش', 'stocksystem' );
		}
	}

	return $new;
}
add_filter( 'manage_edit-shop_order_columns', 'stocksystem_receipt_order_column', 20 );
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'stocksystem_receipt_order_column', 20 );

function stocksystem_receipt_order_column_value( $column, $post_or_order ) {
	if ( 'stocksystem_receipt' !== $column ) {
		return;
	}

	$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order );

	if ( ! $order || 'stocksystem_bank' !== $order->get_payment_method() ) {
		echo '—';
		return;
	}

	if ( stocksystem_order_has_receipt( $order ) ) {
		echo $order->has_status( array( 'on-hold', 'pending' ) )
			? '<mark class="order-status status-on-hold"><span>' . esc_html__( 'منتظر تأیید', 'stocksystem' ) . '</span></mark>'
			: '<span>' . esc_html__( 'تأییدشده', 'stocksystem' ) . '</span>';
	} else {
		echo '<span style="color:#b32d2e">' . esc_html__( 'ندارد', 'stocksystem' ) . '</span>';
	}
}
add_action( 'manage_shop_order_posts_custom_column', 'stocksystem_receipt_order_column_value', 20, 2 );
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'stocksystem_receipt_order_column_value', 20, 2 );
