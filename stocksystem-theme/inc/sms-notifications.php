<?php
/**
 * Order and account SMS: welcome, order received, receipt received,
 * payment confirmed, packing, shipped (with carrier + tracking code),
 * delivered, cancelled — plus new-order / receipt alerts to the store.
 *
 * Every message is a Melipayamak pattern (inc/sms-gateway.php): the owner
 * registers each suggested text in the panel and pastes its «کد متن» into
 * «استوک سیستم ← سرویس پیامک». An empty id means that message is off.
 *
 * Sending runs in the background through WooCommerce's Action Scheduler,
 * so a slow SMS panel never delays checkout or an order save; the outcome
 * is written to the order notes.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STOCKSYSTEM_CARRIER_META', '_stocksystem_carrier' );
define( 'STOCKSYSTEM_TRACKING_META', '_stocksystem_tracking_code' );

/* -------------------------------------------------------------------------
 * The messages
 * ---------------------------------------------------------------------- */

/**
 * Every message: who gets it, its suggested pattern text (the variables
 * in order) and sample values for a test send.
 */
function stocksystem_sms_events() {
	// These mirror the texts approved in the Melipayamak panel. Their review
	// rules: no ads, the sentence ends with a verb, no text ends with a
	// variable, and every variable is named ("مشتری با نام {1}", not "از {1}",
	// or it comes back as «علت ارسال متغیر مشخص گردد»). Without a starred
	// e-Namad no link or site address is allowed in the text.
	$events = array(
		'welcome'           => array(
			'to'       => 'customer',
			'body'     => 604462,
			'label'    => __( 'خوش‌آمد بعد از ساخت حساب', 'stocksystem' ),
			'template' => __( 'سلام {0} عزیز 👋 به خانوادهٔ استوک سیستم خوش اومدی 🎉 از این به بعد سفارش‌هات رو توی حساب کاربریت دنبال می‌کنی.', 'stocksystem' ),
			'sample'   => array( 'علی' ),
		),
		'order_received'    => array(
			'to'       => 'customer',
			'body'     => 604463,
			'label'    => __( 'سفارش ثبت شد', 'stocksystem' ),
			'template' => __( 'سلام {0} عزیز 🌟 سفارش {1} به مبلغ {2} با موفقیت ثبت شد ✅ ممنون که استوک سیستم رو انتخاب کردی.', 'stocksystem' ),
			'sample'   => array( 'علی', '1234', '12,500,000 تومان' ),
		),
		'receipt_received'  => array(
			'to'       => 'customer',
			'body'     => 604464,
			'label'    => __( 'فیش واریزی دریافت شد', 'stocksystem' ),
			'template' => __( 'استوک سیستم 🧾 {0} عزیز، فیش واریزی سفارش {1} به دستمون رسید و بعد از بررسی، نتیجه رو برات پیامک می‌کنیم.', 'stocksystem' ),
			'sample'   => array( 'علی', '1234' ),
		),
		'payment_confirmed' => array(
			'to'       => 'customer',
			'body'     => 604465,
			'label'    => __( 'پرداخت تأیید شد', 'stocksystem' ),
			'template' => __( 'استوک سیستم 🎉 خبر خوب {0} عزیز! پرداخت سفارش {1} تأیید شد و آماده‌سازیش رو شروع کردیم.', 'stocksystem' ),
			'sample'   => array( 'علی', '1234' ),
		),
		'qc_packing'        => array(
			'to'       => 'customer',
			'body'     => 604467,
			'label'    => __( 'تست فنی و بسته‌بندی', 'stocksystem' ),
			'template' => __( 'استوک سیستم 🔍📦 {0} عزیز، سفارش {1} وارد مرحلهٔ تست فنی و بسته‌بندی شد و به‌زودی راهی میشه.', 'stocksystem' ),
			'sample'   => array( 'علی', '1234' ),
		),
		'with_courier'      => array(
			'to'       => 'customer',
			'body'     => 604468,
			'label'    => __( 'ارسال شد', 'stocksystem' ),
			'template' => __( 'استوک سیستم 🚚 {0} عزیز، سفارش {1} با {2} ارسال شد. کد رهگیری: {3} - هزینهٔ ارسال موقع تحویل پرداخت میشه.', 'stocksystem' ),
			'sample'   => array( 'علی', '1234', 'تیپاکس', 'توسط شرکت حمل پیامک می‌شود' ),
		),
		'completed'         => array(
			'to'       => 'customer',
			'body'     => 604469,
			'label'    => __( 'تحویل شد', 'stocksystem' ),
			'template' => __( 'استوک سیستم 🎁 {0} عزیز، سفارش {1} تحویل شد؛ امیدواریم حسابی ازش لذت ببری و هر سوالی داشتی کنارت هستیم.', 'stocksystem' ),
			'sample'   => array( 'علی', '1234' ),
		),
		'cancelled'         => array(
			'to'       => 'customer',
			'body'     => 604471,
			'label'    => __( 'سفارش لغو شد', 'stocksystem' ),
			'template' => __( 'استوک سیستم ❌ {0} عزیز، سفارش {1} لغو شد؛ اگه مبلغی واریز کرده بودی با ما تماس بگیر.', 'stocksystem' ),
			'sample'   => array( 'علی', '1234' ),
		),
		'admin_new_order'   => array(
			'to'       => 'admin',
			'body'     => 604472,
			'label'    => __( 'مدیر: سفارش جدید', 'stocksystem' ),
			'template' => __( '🛒 سفارش جدید {0} به مبلغ {1} توسط مشتری با نام {2} در استوک سیستم ثبت شد.', 'stocksystem' ),
			'sample'   => array( '1234', '12,500,000 تومان', 'علی رضایی' ),
		),
		'admin_receipt'     => array(
			'to'       => 'admin',
			'body'     => 604473,
			'label'    => __( 'مدیر: فیش واریزی رسید', 'stocksystem' ),
			'template' => __( '🧾 فیش واریزی سفارش {0} توسط مشتری با نام {1} آپلود شد و منتظر بررسی است.', 'stocksystem' ),
			'sample'   => array( '1234', 'علی رضایی' ),
		),
		'admin_cancelled'   => array(
			'to'       => 'admin',
			'body'     => 604474,
			'label'    => __( 'مدیر: سفارش لغو شد', 'stocksystem' ),
			'template' => __( '❌ سفارش {0} مربوط به مشتری با نام {1} در استوک سیستم لغو شد.', 'stocksystem' ),
			'sample'   => array( '1234', 'علی رضایی' ),
		),
		// Off until their patterns are registered and approved (empty code).
		'back_in_stock'     => array(
			'to'       => 'customer',
			'body'     => '',
			'label'    => __( 'موجود شد (خبرم کن)', 'stocksystem' ),
			'template' => __( 'استوک سیستم 🔔 مشتری گرامی، محصول {0} که منتظرش بودی دوباره موجود شد؛ موجودی کالای استوک محدوده، برای خرید به سایت استوک سیستم سر بزن.', 'stocksystem' ),
			'sample'   => array( 'HP EliteBook 840 G8' ),
		),
		'review_request'    => array(
			'to'       => 'customer',
			'body'     => '',
			'label'    => __( 'درخواست نظر بعد از خرید', 'stocksystem' ),
			'template' => __( 'استوک سیستم ⭐ {0} عزیز، امیدواریم از خرید سفارش {1} راضی باشی؛ اگه وقت کردی نظرت رو پایین صفحهٔ همون محصول در سایت استوک سیستم ثبت کن، به خریدارهای بعدی خیلی کمک می‌کنه.', 'stocksystem' ),
			'sample'   => array( 'علی', '1234' ),
		),
		'cart_reminder'     => array(
			'to'       => 'customer',
			'body'     => '',
			'label'    => __( 'یادآوری سبد خرید', 'stocksystem' ),
			'template' => __( 'استوک سیستم 🛒 {0} عزیز، محصول {1} هنوز توی سبد خریدت منتظرته؛ موجودی کالای استوک محدوده و اگه سوالی داشتی کنارت هستیم.', 'stocksystem' ),
			'sample'   => array( 'علی', 'Dell Latitude 5420' ),
		),
		'chat_reply'        => array(
			'to'       => 'customer',
			'body'     => '',
			'label'    => __( 'پاسخ کارشناس در چت', 'stocksystem' ),
			'template' => __( 'استوک سیستم 💬 {0} عزیز، کارشناس ما به پیامت در چت سایت پاسخ داد؛ برای دیدنش دوباره سایت استوک سیستم رو باز کن.', 'stocksystem' ),
			'sample'   => array( 'علی' ),
		),
		'admin_chat'        => array(
			'to'       => 'admin',
			'body'     => '',
			'label'    => __( 'مدیر: پیام چت', 'stocksystem' ),
			'template' => __( '💬 پیام جدید در چت آنلاین استوک سیستم از مشتری با نام {0} و شمارهٔ موبایل {1} رسید.', 'stocksystem' ),
			'sample'   => array( 'علی', '09121234567' ),
		),
	);

	return $events;
}

/**
 * One message to one phone, outside the order flow (chat, restock,
 * reminders). Returns true when the gateway accepted it.
 */
function stocksystem_sms_send_direct( $event, $phone, array $args ) {
	$phone = stocksystem_normalize_phone( (string) $phone );
	if ( ! stocksystem_sms_event_enabled( $event ) || ! stocksystem_is_valid_phone( $phone ) ) {
		return false;
	}
	$result = stocksystem_melipayamak_send_pattern( $phone, $args, stocksystem_sms_event_body_id( $event ) );
	stocksystem_sms_record( $phone, $result );
	return ! is_wp_error( $result );
}

/** Template id for a message, 0 when it is off. */
function stocksystem_sms_event_body_id( $event ) {
	return (int) stocksystem_opt( 'sms', $event . '_body' );
}

function stocksystem_sms_event_enabled( $event ) {
	return stocksystem_sms_connected() && stocksystem_sms_event_body_id( $event ) > 0;
}

/** Store phones for admin messages. */
function stocksystem_sms_admin_phones() {
	$raw    = (string) stocksystem_opt( 'sms', 'admin_phones' );
	$phones = array();

	foreach ( preg_split( '/[\s,،؛;]+/u', $raw ) as $phone ) {
		$phone = stocksystem_normalize_phone( $phone );
		if ( stocksystem_is_valid_phone( $phone ) ) {
			$phones[] = $phone;
		}
	}

	return array_values( array_unique( $phones ) );
}

/** Carriers offered on the order screen. */
function stocksystem_carriers() {
	return apply_filters(
		'stocksystem_carriers',
		array(
			'tipax'   => __( 'تیپاکس', 'stocksystem' ),
			'mahex'   => __( 'ماهکس', 'stocksystem' ),
			'decapost' => __( 'دکاپست', 'stocksystem' ),
			'post'    => __( 'پست', 'stocksystem' ),
			'freight' => __( 'باربری', 'stocksystem' ),
			'courier' => __( 'پیک', 'stocksystem' ),
		)
	);
}

/* -------------------------------------------------------------------------
 * Settings (appended to the «سرویس پیامک» page)
 * ---------------------------------------------------------------------- */

function stocksystem_sms_notification_fields( $pages ) {
	if ( ! isset( $pages['sms'] ) ) {
		return $pages;
	}

	$customer = array();
	$admin    = array(
		'admin_phones' => array(
			'type'        => 'text',
			'label'       => __( 'شمارهٔ موبایل مدیر', 'stocksystem' ),
			'help'        => __( 'پیامک‌های مدیر به این شماره می‌رود. برای چند نفر، شماره‌ها را با ویرگول جدا کن.', 'stocksystem' ),
			'placeholder' => '09123456789',
			'allow_empty' => true,
			'default'     => '',
			'wide'        => true,
		),
	);

	foreach ( stocksystem_sms_events() as $key => $event ) {
		$field = array(
			'type'        => 'number',
			'label'       => sprintf( /* translators: %s: message name */ __( 'کد متن «%s»', 'stocksystem' ), $event['label'] ),
			'help'        => sprintf( /* translators: %s: template */ __( 'متن الگو: %s', 'stocksystem' ), $event['template'] ),
			'placeholder' => __( 'خالی = ارسال نمی‌شود', 'stocksystem' ),
			'min'         => 0,
			// Ids of the texts registered in the shop's Melipayamak panel (2026-12-01).
			'default'     => isset( $event['body'] ) ? $event['body'] : '',
			'wide'        => true,
		);

		if ( 'admin' === $event['to'] ) {
			$admin[ $key . '_body' ] = $field;
		} else {
			$customer[ $key . '_body' ] = $field;
		}
	}

	$how = __( 'برای هر پیامک، متن زیرش را عیناً در پنل ملی‌پیامک («ابزار ویژه ← وبسرویس خدماتی(الگو) ← درج متن جدید») ثبت کن و بعد از تأیید، عدد «کد متن» را در خانه‌اش بگذار. {0}، {1}… جای اطلاعات سفارش است و ترتیبشان نباید عوض شود. خانهٔ خالی یعنی آن پیامک فرستاده نمی‌شود.', 'stocksystem' );

	$pages['sms']['sections'][] = array(
		'title'  => __( 'پیامک‌های مشتری', 'stocksystem' ),
		'help'   => $how,
		'fields' => $customer,
	);
	$pages['sms']['sections'][] = array(
		'title'  => __( 'پیامک‌های مدیر', 'stocksystem' ),
		'help'   => $how,
		'fields' => $admin,
	);

	return $pages;
}
add_filter( 'stocksystem_admin_pages', 'stocksystem_sms_notification_fields', 20 );

/* -------------------------------------------------------------------------
 * Queueing
 * ---------------------------------------------------------------------- */

/**
 * Queues one message for an order (or user, for 'welcome'). Each order
 * gets a given message at most once.
 */
function stocksystem_sms_queue( $event, $object_id ) {
	if ( ! stocksystem_sms_event_enabled( $event ) ) {
		return;
	}

	if ( 'welcome' !== $event ) {
		$order = wc_get_order( $object_id );
		if ( ! $order || $order->get_meta( '_stocksystem_sms_' . $event ) ) {
			return;
		}
		$order->update_meta_data( '_stocksystem_sms_' . $event, time() );
		$order->save_meta_data();
	}

	if ( function_exists( 'as_enqueue_async_action' ) ) {
		as_enqueue_async_action( 'stocksystem_sms_send_event', array( $event, (int) $object_id ), 'stocksystem-sms' );
		return;
	}

	stocksystem_sms_send_event( $event, $object_id );
}

/** Background worker: builds the variables now (fresh data) and sends. */
function stocksystem_sms_send_event( $event, $object_id ) {
	$events = stocksystem_sms_events();

	if ( ! isset( $events[ $event ] ) || ! stocksystem_sms_event_enabled( $event ) ) {
		return;
	}

	$order = null;

	if ( 'welcome' === $event ) {
		$user  = get_user_by( 'id', $object_id );
		$phone = $user ? stocksystem_normalize_phone( get_user_meta( $user->ID, 'billing_phone', true ) ?: $user->user_login ) : '';
		$name  = $user ? trim( (string) get_user_meta( $user->ID, 'first_name', true ) ) : '';
		$to    = stocksystem_is_valid_phone( $phone ) ? array( $phone ) : array();
		$args  = array( '' !== $name ? $name : __( 'مشتری', 'stocksystem' ) );
	} else {
		$order = wc_get_order( $object_id );
		if ( ! $order ) {
			return;
		}
		$args = stocksystem_sms_order_args( $event, $order );

		if ( 'admin' === $events[ $event ]['to'] ) {
			$to = stocksystem_sms_admin_phones();
		} else {
			$phone = stocksystem_normalize_phone( $order->get_billing_phone() );
			$to    = stocksystem_is_valid_phone( $phone ) ? array( $phone ) : array();
		}
	}

	foreach ( $to as $phone ) {
		$result = stocksystem_melipayamak_send_pattern( $phone, $args, stocksystem_sms_event_body_id( $event ) );

		if ( $order ) {
			$order->add_order_note(
				is_wp_error( $result )
					? sprintf(
						/* translators: 1: message, 2: phone, 3: error */
						__( 'پیامک «%1$s» به %2$s ارسال نشد: %3$s', 'stocksystem' ),
						$events[ $event ]['label'],
						$phone,
						$result->get_error_message()
					)
					: sprintf(
						/* translators: 1: message, 2: phone */
						__( 'پیامک «%1$s» به %2$s فرستاده شد.', 'stocksystem' ),
						$events[ $event ]['label'],
						$phone
					)
			);
		}

		stocksystem_sms_record( $phone, $result );
	}
}
add_action( 'stocksystem_sms_send_event', 'stocksystem_sms_send_event', 10, 2 );

/** Template variables for an order message, in template order. */
function stocksystem_sms_order_args( $event, WC_Order $order ) {
	$name   = trim( $order->get_billing_first_name() );
	$name   = '' !== $name ? $name : __( 'مشتری', 'stocksystem' );
	$full   = trim( $order->get_formatted_billing_full_name() );
	$full   = '' !== $full ? $full : $order->get_billing_phone();
	$number = $order->get_order_number();
	// Formatted here, not with wc_price(): on the live site Persian WooCommerce
	// groups digits with dots («۱۰۲.۰۰۰.۰۰۰»), which Melipayamak rejects as a
	// link (code -10) — the new-order SMS was never sent because of it.
	$total  = stocksystem_format_number( $order->get_total() ) . ' ' . __( 'تومان', 'stocksystem' );

	switch ( $event ) {
		case 'order_received':
			return array( $name, $number, $total );

		case 'with_courier':
			$carriers = stocksystem_carriers();
			$carrier  = (string) $order->get_meta( STOCKSYSTEM_CARRIER_META );
			$tracking = trim( (string) $order->get_meta( STOCKSYSTEM_TRACKING_META ) );
			return array(
				$name,
				$number,
				isset( $carriers[ $carrier ] ) ? $carriers[ $carrier ] : __( 'پست/باربری', 'stocksystem' ),
				// The carrier texts the code to the customer itself; the approved
				// pattern still has a slot for it, so it reads «کد رهگیری: توسط
				// شرکت حمل پیامک می‌شود» unless an old order has one on file.
				'' !== $tracking ? $tracking : __( 'توسط شرکت حمل پیامک می‌شود', 'stocksystem' ),
			);

		case 'admin_new_order':
			return array( $number, $total, $full );

		case 'admin_receipt':
		case 'admin_cancelled':
			return array( $number, $full );

		default:
			return array( $name, $number );
	}
}

/* -------------------------------------------------------------------------
 * Triggers
 * ---------------------------------------------------------------------- */

/** New account (OTP login or checkout). */
function stocksystem_sms_on_customer_created( $user_id ) {
	stocksystem_sms_queue( 'welcome', $user_id );
}
add_action( 'stocksystem_customer_created', 'stocksystem_sms_on_customer_created' );

/** Checkout finished — queued, so it runs after payment processing has set the status. */
function stocksystem_sms_on_checkout( $order_id ) {
	stocksystem_sms_queue( 'order_received', $order_id );
	stocksystem_sms_queue( 'admin_new_order', $order_id );
}
add_action( 'woocommerce_checkout_order_processed', 'stocksystem_sms_on_checkout', 50 );

/** A receipt uploaded after the order (one sent with checkout is covered by «سفارش ثبت شد»). */
function stocksystem_sms_on_receipt( $order, $filename, $source ) {
	if ( 'checkout' === $source ) {
		return;
	}
	// A second upload replaces the first; let it notify again.
	$order->delete_meta_data( '_stocksystem_sms_receipt_received' );
	$order->delete_meta_data( '_stocksystem_sms_admin_receipt' );
	$order->save_meta_data();

	stocksystem_sms_queue( 'receipt_received', $order->get_id() );
	stocksystem_sms_queue( 'admin_receipt', $order->get_id() );
}
add_action( 'stocksystem_receipt_uploaded', 'stocksystem_sms_on_receipt', 10, 3 );

function stocksystem_sms_on_status( $order_id, $from, $to, $order ) {
	switch ( $to ) {
		case 'processing':
			// Payment confirmed — not for cash-on-pickup orders, which start here.
			if ( in_array( $from, array( 'on-hold', 'pending', 'failed' ), true ) && 'cod' !== $order->get_payment_method() ) {
				stocksystem_sms_queue( 'payment_confirmed', $order_id );
			}
			break;

		case 'qc-packing':
			stocksystem_sms_queue( 'qc_packing', $order_id );
			break;

		case 'with-courier':
			stocksystem_sms_queue( 'with_courier', $order_id );
			break;

		case 'completed':
			stocksystem_sms_queue( 'completed', $order_id );
			break;

		case 'cancelled':
			// An abandoned, never-placed order (pending) isn't news to anyone.
			if ( 'pending' !== $from ) {
				stocksystem_sms_queue( 'cancelled', $order_id );
				stocksystem_sms_queue( 'admin_cancelled', $order_id );
			}
			break;
	}
}
add_action( 'woocommerce_order_status_changed', 'stocksystem_sms_on_status', 20, 4 );

/* -------------------------------------------------------------------------
 * Test sends with sample values
 * ---------------------------------------------------------------------- */

function stocksystem_sms_event_test_options( $options ) {
	foreach ( stocksystem_sms_events() as $key => $event ) {
		if ( stocksystem_sms_event_body_id( $key ) > 0 ) {
			$options[ $key ] = $event['label'];
		}
	}
	return $options;
}
add_filter( 'stocksystem_sms_test_options', 'stocksystem_sms_event_test_options' );

function stocksystem_sms_event_test_send( $result, $kind, $phone ) {
	$events = stocksystem_sms_events();

	if ( ! isset( $events[ $kind ] ) ) {
		return $result;
	}

	return stocksystem_melipayamak_send_pattern( $phone, $events[ $kind ]['sample'], stocksystem_sms_event_body_id( $kind ) );
}
add_filter( 'stocksystem_sms_test_send', 'stocksystem_sms_event_test_send', 10, 3 );

/* -------------------------------------------------------------------------
 * Carrier + tracking code on the order screen
 * ---------------------------------------------------------------------- */

function stocksystem_shipment_meta_box() {
	$screens = array( 'shop_order' );

	if ( function_exists( 'wc_get_page_screen_id' ) ) {
		$screens[] = wc_get_page_screen_id( 'shop-order' );
	}

	foreach ( array_unique( $screens ) as $screen ) {
		add_meta_box( 'stocksystem-shipment', __( 'ارسال مرسوله', 'stocksystem' ), 'stocksystem_render_shipment_meta_box', $screen, 'side', 'default' );
	}
}
add_action( 'add_meta_boxes', 'stocksystem_shipment_meta_box' );

function stocksystem_render_shipment_meta_box( $post_or_order ) {
	$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );

	if ( ! $order ) {
		return;
	}

	$carrier  = (string) $order->get_meta( STOCKSYSTEM_CARRIER_META );
	$tracking = (string) $order->get_meta( STOCKSYSTEM_TRACKING_META );

	wp_nonce_field( 'stocksystem_shipment', 'stocksystem_shipment_nonce' );
	?>
	<p>
		<label for="ss-carrier"><?php esc_html_e( 'شرکت حمل', 'stocksystem' ); ?></label><br>
		<select id="ss-carrier" name="stocksystem_carrier" style="width:100%">
			<option value=""><?php esc_html_e( '— انتخاب —', 'stocksystem' ); ?></option>
			<?php foreach ( stocksystem_carriers() as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $carrier, $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p class="description"><?php esc_html_e( 'شرکت حمل در پیامک «ارسال شد» می‌آید. کد رهگیری را معمولاً خود شرکت حمل برای مشتری پیامک می‌کند.', 'stocksystem' ); ?></p>
	<details <?php echo '' !== $tracking ? 'open' : ''; ?> style="margin:8px 0">
		<summary style="cursor:pointer"><?php esc_html_e( 'کد به مشتری نرسید؟ ارسال دستی کد رهگیری', 'stocksystem' ); ?></summary>
		<p style="margin:8px 0 6px">
			<label for="ss-tracking"><?php esc_html_e( 'کد رهگیری', 'stocksystem' ); ?></label><br>
			<input type="text" id="ss-tracking" name="stocksystem_tracking_code" value="<?php echo esc_attr( $tracking ); ?>" dir="ltr" style="width:100%">
		</p>
		<?php if ( stocksystem_sms_event_enabled( 'with_courier' ) ) : ?>
			<?php
			$send_url = wp_nonce_url( admin_url( 'admin-post.php?action=stocksystem_send_tracking&order=' . $order->get_id() ), 'stocksystem_send_tracking_' . $order->get_id() );
			$sent_at  = (int) $order->get_meta( '_stocksystem_tracking_sent' );
			?>
			<a class="button" style="width:100%;text-align:center" href="<?php echo esc_url( $send_url ); ?>"
				onclick="var t=document.getElementById('ss-tracking').value.trim(),c=document.getElementById('ss-carrier').value;if(!t){alert(<?php echo esc_attr( wp_json_encode( __( 'کد رهگیری را بنویس.', 'stocksystem' ) ) ); ?>);return false;}if(!confirm(<?php echo esc_attr( wp_json_encode( __( 'پیامک «ارسال شد» با این کد رهگیری برای مشتری فرستاده شود؟', 'stocksystem' ) ) ); ?>)){return false;}this.href+='&code='+encodeURIComponent(t)+'&carrier='+encodeURIComponent(c);"><?php esc_html_e( '📩 ارسال کد رهگیری با پیامک', 'stocksystem' ); ?></a>
			<?php if ( $sent_at ) : ?>
				<p class="description" style="margin:6px 0 0"><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'آخرین ارسال دستی: %s', 'stocksystem' ), stocksystem_jdate( 'j F، H:i', $sent_at ) ) ); ?></p>
			<?php endif; ?>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'پیامک «ارسال شد» در تنظیمات پیامک فعال نیست؛ کد فقط در صفحهٔ سفارش مشتری نمایش داده می‌شود.', 'stocksystem' ); ?></p>
		<?php endif; ?>
		<?php if ( isset( $_GET['ss_tracking'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<p style="margin:6px 0 0;color:<?php echo 'sent' === $_GET['ss_tracking'] ? '#008a20' : '#b32d2e'; // phpcs:ignore WordPress.Security.NonceVerification ?>"><?php echo esc_html( 'sent' === $_GET['ss_tracking'] ? __( 'پیامک در صف ارسال قرار گرفت ✓', 'stocksystem' ) : __( 'ارسال نشد؛ کد رهگیری خالی بود یا پیامک فعال نیست.', 'stocksystem' ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p>
		<?php endif; ?>
	</details>
	<?php
	do_action( 'stocksystem_shipment_box_after', $order );
}

/** Saved before WooCommerce applies the status change (priority 40), so the «ارسال شد» SMS sees it. */
function stocksystem_save_shipment_meta( $order_id ) {
	if ( ! isset( $_POST['stocksystem_shipment_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['stocksystem_shipment_nonce'] ) ), 'stocksystem_shipment' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		return;
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}

	$carrier  = isset( $_POST['stocksystem_carrier'] ) ? sanitize_key( wp_unslash( $_POST['stocksystem_carrier'] ) ) : '';
	$order->update_meta_data( STOCKSYSTEM_CARRIER_META, isset( stocksystem_carriers()[ $carrier ] ) ? $carrier : '' );
	if ( isset( $_POST['stocksystem_tracking_code'] ) ) {
		$order->update_meta_data( STOCKSYSTEM_TRACKING_META, sanitize_text_field( stocksystem_to_latin_digits( wp_unslash( $_POST['stocksystem_tracking_code'] ) ) ) );
	}
	$order->save_meta_data();
}
add_action( 'woocommerce_process_shop_order_meta', 'stocksystem_save_shipment_meta', 30 );

/**
 * Manual «send the tracking code» for when the carrier's own SMS never
 * arrived: saves the code (and carrier) and re-sends the «ارسال شد» SMS,
 * whose last variable is the tracking code. Status is left alone.
 */
function stocksystem_send_tracking_code() {
	$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
	if ( ! current_user_can( 'edit_shop_orders' ) || ! check_admin_referer( 'stocksystem_send_tracking_' . $order_id ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ), 403 );
	}
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		wp_die( esc_html__( 'سفارش پیدا نشد.', 'stocksystem' ) );
	}

	$code    = isset( $_GET['code'] ) ? trim( sanitize_text_field( stocksystem_to_latin_digits( wp_unslash( $_GET['code'] ) ) ) ) : '';
	$carrier = isset( $_GET['carrier'] ) ? sanitize_key( wp_unslash( $_GET['carrier'] ) ) : '';
	$result  = 'fail';

	if ( '' !== $code && stocksystem_sms_event_enabled( 'with_courier' ) ) {
		$order->update_meta_data( STOCKSYSTEM_TRACKING_META, $code );
		if ( isset( stocksystem_carriers()[ $carrier ] ) ) {
			$order->update_meta_data( STOCKSYSTEM_CARRIER_META, $carrier );
		}
		// Clear the once-per-order guard so the SMS goes again.
		$order->delete_meta_data( '_stocksystem_sms_with_courier' );
		$order->update_meta_data( '_stocksystem_tracking_sent', time() );
		$order->save();
		$order->add_order_note( sprintf( /* translators: %s: tracking code */ __( 'کد رهگیری %s به‌صورت دستی برای مشتری پیامک شد.', 'stocksystem' ), $code ) );
		stocksystem_sms_queue( 'with_courier', $order->get_id() );
		$result = 'sent';
	}

	wp_safe_redirect( add_query_arg( 'ss_tracking', $result, $order->get_edit_order_url() ) . '#stocksystem-shipment' );
	exit;
}
add_action( 'admin_post_stocksystem_send_tracking', 'stocksystem_send_tracking_code' );

/** Carrier + tracking code for the customer's order page, or ''. */
function stocksystem_order_shipment_line( WC_Order $order ) {
	$carriers = stocksystem_carriers();
	$carrier  = (string) $order->get_meta( STOCKSYSTEM_CARRIER_META );
	$tracking = trim( (string) $order->get_meta( STOCKSYSTEM_TRACKING_META ) );

	if ( '' === $tracking && ! isset( $carriers[ $carrier ] ) ) {
		return '';
	}

	return trim(
		( isset( $carriers[ $carrier ] ) ? sprintf( /* translators: %s: carrier */ __( 'ارسال با %s', 'stocksystem' ), $carriers[ $carrier ] ) : __( 'ارسال شد', 'stocksystem' ) )
		. ( '' !== $tracking ? ' — ' . sprintf( /* translators: %s: tracking code */ __( 'کد رهگیری: %s', 'stocksystem' ), $tracking ) : '' )
	);
}
