<?php
/**
 * «برگهٔ تشکر» — the sheet that goes inside the box, next to the device.
 *
 * Not an invoice: a warm, printed thank-you with what's in the box, the
 * store's promises (return window, warranty, support), and a share
 * invitation — post an unboxing photo/video and tag the store, then the
 * personal gift code printed on the card (STOCK<order id>) is switched on.
 *
 * The code is created as a *draft* coupon the first time the card is
 * printed, so it does nothing until the owner presses «فعال کن» in the
 * «کد هدیهٔ اشتراک‌گذاری» box on the order screen (after the customer
 * sends the post). Activating publishes it with an expiry date.
 *
 * Printed from the order screen (next to the shipping label), the orders
 * list, or in bulk («چاپ برگهٔ تشکر»).
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const STOCKSYSTEM_THANKS_COUPON_META = '_stocksystem_thanks_coupon';

/* -------------------------------------------------------------------------
 * Settings (on «پرداخت بانکی», after the shipping-label section)
 * ---------------------------------------------------------------------- */

function stocksystem_thanks_admin_fields( $pages ) {
	if ( ! isset( $pages['payx'] ) ) {
		return $pages;
	}

	$pages['payx']['sections'][] = array(
		'title'  => __( 'برگهٔ تشکر داخل بسته', 'stocksystem' ),
		'help'   => __( 'برگه‌ای که کنار دستگاه داخل جعبه می‌گذاری: تشکر، اقلام سفارش، تعهدها و دعوت به انتشار آنباکسینگ با یک کد هدیه. کد هر سفارش (مثل STOCK1069) تا وقتی از صفحهٔ سفارش «فعال» نکنی کار نمی‌کند.', 'stocksystem' ),
		'fields' => array(
			'thanks_headline' => array(
				'type'    => 'text',
				'label'   => __( 'تیتر', 'stocksystem' ),
				'default' => __( 'به خانوادهٔ استوک سیستم خوش آمدید', 'stocksystem' ),
				'wide'    => true,
			),
			'thanks_message'  => array(
				'type'    => 'textarea',
				'label'   => __( 'متن تشکر', 'stocksystem' ),
				'rows'    => 3,
				'default' => __( 'این دستگاه پیش از ارسال قطعه‌به‌قطعه تست شده، تمیز شده و با حوصله بسته‌بندی شده تا سالم و آماده به دستتان برسد. از اعتمادتان صمیمانه ممنونیم و امیدواریم سال‌ها همراه کار و روزهای خوبتان باشد.', 'stocksystem' ),
				'wide'    => true,
			),
			'thanks_share'    => array(
				'type'    => 'checkbox',
				'label'   => __( 'بخش «یک عکس، یک هدیه» (دعوت به انتشار + کد تخفیف) چاپ شود', 'stocksystem' ),
				'default' => 1,
			),
			'thanks_amount'   => array(
				'type'    => 'text',
				'label'   => __( 'مبلغ کد هدیه (به واحد پول فروشگاه)', 'stocksystem' ),
				'default' => '500000',
			),
			'thanks_days'     => array(
				'type'    => 'text',
				'label'   => __( 'اعتبار کد پس از فعال‌سازی (روز)', 'stocksystem' ),
				'default' => '60',
			),
		),
	);

	return $pages;
}
add_filter( 'stocksystem_admin_pages', 'stocksystem_thanks_admin_fields', 31 );

function stocksystem_thanks_amount() {
	return max( 0, (int) preg_replace( '/\D/', '', stocksystem_to_latin_digits( (string) stocksystem_opt( 'payx', 'thanks_amount' ) ) ) );
}

function stocksystem_thanks_share_on() {
	return (bool) stocksystem_opt( 'payx', 'thanks_share' ) && stocksystem_thanks_amount() > 0;
}

/** Instagram handle from the footer social link, e.g. «stock_system.ir». */
function stocksystem_thanks_instagram() {
	$url = function_exists( 'stocksystem_nav_settings' ) ? (string) ( stocksystem_nav_settings()['footer']['instagram'] ?? '' ) : '';
	if ( preg_match( '#instagram\.com/([A-Za-z0-9_.]+)#', $url, $m ) ) {
		return $m[1];
	}
	return '';
}

/* -------------------------------------------------------------------------
 * The gift code
 * ---------------------------------------------------------------------- */

function stocksystem_thanks_code( WC_Order $order ) {
	return 'STOCK' . $order->get_id();
}

/** The order's gift coupon (any status), created as a draft when asked. */
function stocksystem_thanks_coupon( WC_Order $order, $create = false ) {
	$id = (int) $order->get_meta( STOCKSYSTEM_THANKS_COUPON_META );
	if ( $id && 'shop_coupon' === get_post_type( $id ) ) {
		return new WC_Coupon( $id );
	}
	if ( ! $create || ! stocksystem_thanks_share_on() ) {
		return null;
	}

	$coupon = new WC_Coupon();
	$coupon->set_code( stocksystem_thanks_code( $order ) );
	$coupon->set_discount_type( 'fixed_cart' );
	$coupon->set_amount( stocksystem_thanks_amount() );
	$coupon->set_individual_use( true );
	$coupon->set_usage_limit( 1 );
	$coupon->set_description(
		sprintf(
			/* translators: %s: order number */
			__( 'هدیهٔ اشتراک‌گذاری آنباکسینگ — سفارش %s', 'stocksystem' ),
			$order->get_order_number()
		)
	);
	$id = $coupon->save();

	// Inactive until the customer has shared their post.
	wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );

	$order->update_meta_data( STOCKSYSTEM_THANKS_COUPON_META, $id );
	$order->save();

	return new WC_Coupon( $id );
}

function stocksystem_thanks_coupon_active( WC_Coupon $coupon ) {
	return 'publish' === get_post_status( $coupon->get_id() );
}

function stocksystem_thanks_meta_box() {
	$screens = array( 'shop_order' );
	if ( function_exists( 'wc_get_page_screen_id' ) ) {
		$screens[] = wc_get_page_screen_id( 'shop-order' );
	}
	foreach ( array_unique( $screens ) as $screen ) {
		add_meta_box( 'stocksystem-thanks', __( 'کد هدیهٔ اشتراک‌گذاری', 'stocksystem' ), 'stocksystem_render_thanks_box', $screen, 'side', 'default' );
	}
}
add_action( 'add_meta_boxes', 'stocksystem_thanks_meta_box', 25 );

function stocksystem_render_thanks_box( $post_or_order ) {
	$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
	if ( ! $order ) {
		return;
	}

	printf(
		'<p><a class="button" style="width:100%%;text-align:center" href="%s" target="_blank" rel="noopener">%s</a></p>',
		esc_url( stocksystem_thanks_url( $order->get_id() ) ),
		esc_html__( '💌 چاپ برگهٔ تشکر داخل بسته', 'stocksystem' )
	);

	if ( ! stocksystem_thanks_share_on() ) {
		return;
	}

	$coupon = stocksystem_thanks_coupon( $order );
	$code   = $coupon ? $coupon->get_code() : stocksystem_thanks_code( $order );
	$active = $coupon && stocksystem_thanks_coupon_active( $coupon );
	$used   = $coupon && $coupon->get_usage_count() > 0;

	echo '<p>' . esc_html__( 'کد:', 'stocksystem' ) . ' <code style="font-size:14px">' . esc_html( strtoupper( $code ) ) . '</code><br>';
	if ( $used ) {
		echo '<span style="color:#2271b1">' . esc_html__( 'استفاده شده ✓', 'stocksystem' ) . '</span>';
	} elseif ( $active ) {
		$expires = $coupon->get_date_expires();
		echo '<span style="color:#008a20">' . esc_html__( 'فعال', 'stocksystem' ) . '</span>';
		if ( $expires ) {
			echo ' <span class="description">— ' . esc_html( sprintf( /* translators: %s: date */ __( 'تا %s', 'stocksystem' ), stocksystem_jdate( 'j F Y', $expires->getTimestamp() ) ) ) . '</span>';
		}
	} else {
		echo '<span class="description">' . esc_html__( 'غیرفعال — وقتی مشتری پست/استوری را فرستاد فعالش کن.', 'stocksystem' ) . '</span>';
	}
	echo '</p>';

	if ( $used ) {
		return;
	}

	$url = wp_nonce_url(
		admin_url( 'admin-post.php?action=stocksystem_thanks_toggle&order=' . $order->get_id() . '&on=' . ( $active ? 0 : 1 ) ),
		'stocksystem_thanks_toggle_' . $order->get_id()
	);
	printf(
		'<p><a class="button %s" href="%s">%s</a></p>',
		$active ? '' : 'button-primary',
		esc_url( $url ),
		esc_html( $active ? __( 'غیرفعال کن', 'stocksystem' ) : __( 'فعال کن', 'stocksystem' ) )
	);
	if ( ! $active ) {
		echo '<p class="description">' . esc_html__( 'بعد از فعال‌سازی، کد را در دایرکت برای مشتری بفرست تا در خرید بعدی (یا برای یک دوست) استفاده کند.', 'stocksystem' ) . '</p>';
	}
}

function stocksystem_handle_thanks_toggle() {
	$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
	if ( ! current_user_can( 'edit_shop_orders' ) || ! check_admin_referer( 'stocksystem_thanks_toggle_' . $order_id ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ), 403 );
	}

	$order = wc_get_order( $order_id );
	$on    = ! empty( $_GET['on'] );
	if ( $order ) {
		$coupon = stocksystem_thanks_coupon( $order, true );
		if ( $coupon ) {
			if ( $on ) {
				$days = max( 1, (int) stocksystem_to_latin_digits( (string) stocksystem_opt( 'payx', 'thanks_days' ) ) );
				$coupon->set_date_expires( time() + $days * DAY_IN_SECONDS );
				$coupon->save();
			}
			wp_update_post( array( 'ID' => $coupon->get_id(), 'post_status' => $on ? 'publish' : 'draft' ) );
			$order->add_order_note(
				sprintf(
					/* translators: %s: coupon code */
					$on ? __( 'کد هدیهٔ اشتراک‌گذاری %s فعال شد.', 'stocksystem' ) : __( 'کد هدیهٔ اشتراک‌گذاری %s غیرفعال شد.', 'stocksystem' ),
					strtoupper( $coupon->get_code() )
				)
			);
		}
	}

	wp_safe_redirect( $order ? $order->get_edit_order_url() : admin_url() );
	exit;
}
add_action( 'admin_post_stocksystem_thanks_toggle', 'stocksystem_handle_thanks_toggle' );

/* -------------------------------------------------------------------------
 * Entry points (orders list icon + bulk action)
 * ---------------------------------------------------------------------- */

function stocksystem_thanks_url( $order_ids ) {
	return wp_nonce_url(
		add_query_arg(
			array(
				'action' => 'stocksystem_print_thanks',
				'ids'    => implode( ',', array_map( 'absint', (array) $order_ids ) ),
			),
			admin_url( 'admin-post.php' )
		),
		'stocksystem_print_thanks'
	);
}

function stocksystem_thanks_bulk_action( $actions ) {
	$actions['ss_print_thanks'] = __( 'چاپ برگهٔ تشکر داخل بسته', 'stocksystem' );
	return $actions;
}
add_filter( 'bulk_actions-woocommerce_page_wc-orders', 'stocksystem_thanks_bulk_action' );
add_filter( 'bulk_actions-edit-shop_order', 'stocksystem_thanks_bulk_action' );

function stocksystem_thanks_handle_bulk( $redirect, $action, $ids ) {
	if ( 'ss_print_thanks' !== $action || empty( $ids ) ) {
		return $redirect;
	}
	return stocksystem_thanks_url( $ids );
}
add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', 'stocksystem_thanks_handle_bulk', 10, 3 );
add_filter( 'handle_bulk_actions-edit-shop_order', 'stocksystem_thanks_handle_bulk', 10, 3 );

/* -------------------------------------------------------------------------
 * The print page
 * ---------------------------------------------------------------------- */

/** Small line icons (stroke = currentColor). */
function stocksystem_thanks_icon( $name ) {
	$paths = array(
		'return'  => '<path d="M9 3h6v3H9z"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>',
		'shield'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
		'phone'   => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
		'camera'  => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
		'gift'    => '<path d="M20 12v10H4V12"/><path d="M2 7h20v5H2z"/><path d="M12 22V7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>',
		'heart'   => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
	);
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $paths[ $name ] ?? '' ) . '</svg>';
}

function stocksystem_print_thanks() {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ) );
	}
	check_admin_referer( 'stocksystem_print_thanks' );

	$ids    = array_filter( array_map( 'absint', explode( ',', isset( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : '' ) ) );
	$orders = array_filter( array_map( 'wc_get_order', array_slice( $ids, 0, 200 ) ) );
	if ( ! $orders ) {
		wp_die( esc_html__( 'سفارشی برای چاپ پیدا نشد.', 'stocksystem' ) );
	}

	$share     = stocksystem_thanks_share_on();
	$instagram = stocksystem_thanks_instagram();
	$phone     = (string) stocksystem_business( 'phone' );
	$warranty  = (string) stocksystem_business( 'warranty_text' );
	$headline  = (string) stocksystem_opt( 'payx', 'thanks_headline' );
	$message   = (string) stocksystem_opt( 'payx', 'thanks_message' );
	$site      = wp_parse_url( home_url(), PHP_URL_HOST );
	$logo      = STOCKSYSTEM_URI . '/assets/images/logo-lockup-light.webp';
	$custom    = function_exists( 'stocksystem_opt_image' ) ? stocksystem_opt_image( 'look', 'logo', 'full' ) : '';
	// Written out by hand: wc_price() on the live site puts the symbol before
	// the number with «.» separators, which reads back-to-front in a sentence.
	$money     = function ( $amount, $order ) {
		$symbol = html_entity_decode( get_woocommerce_currency_symbol( $order->get_currency() ), ENT_QUOTES, 'UTF-8' );
		return stocksystem_to_persian_digits( number_format( (float) $amount, 0, '.', '٬' ) ) . ' ' . $symbol;
	};
	$order_ids = array_map(
		function ( $o ) {
			return $o->get_id();
		},
		$orders
	);

	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php esc_html_e( 'برگهٔ تشکر', 'stocksystem' ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( STOCKSYSTEM_URI . '/assets/css/fonts.css' ); ?>">
<style>
@page { size: A5 portrait; margin: 0; }
:root { --teal: #0ebaaf; --teal-d: #078c84; --ink: #062b29; --mute: #557270; --soft: #e9f8f6; --line: #cfe9e6; }
* { box-sizing: border-box; }
html, body { margin: 0; background: #e9eceb; color: var(--ink); font-family: 'Peyda', Tahoma, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.toolbar { position: sticky; top: 0; z-index: 2; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: center; padding: 12px 16px; background: #04211f; color: #fff; font-size: 14px; }
.toolbar a, .toolbar button { font: inherit; padding: 8px 14px; border-radius: 8px; border: 1px solid #5fd9d0; color: #fff; background: transparent; text-decoration: none; cursor: pointer; }
.toolbar button { background: var(--teal); border-color: var(--teal); font-weight: 700; }
.sheet { position: relative; overflow: hidden; width: 148mm; height: 210mm; margin: 16px auto; padding: 8mm 10mm 7mm; background: #fff; display: flex; flex-direction: column; gap: 3.4mm; page-break-after: always; break-after: page; box-shadow: 0 2px 12px rgba(0,0,0,.15); }
.sheet:last-child { page-break-after: auto; break-after: auto; }
/* Soft brand shapes in the corners. */
.sheet::before { content: ""; position: absolute; inset-inline-end: -38mm; top: -42mm; width: 92mm; height: 92mm; border-radius: 50%; background: radial-gradient(circle at 30% 70%, rgba(14,186,175,.22), rgba(14,186,175,.06) 60%, transparent 61%); }
.sheet::after { content: ""; position: absolute; inset-inline-start: -30mm; bottom: -34mm; width: 70mm; height: 70mm; border-radius: 50%; border: 6mm solid rgba(14,186,175,.08); }
.sheet > * { position: relative; z-index: 1; }
.top { display: flex; align-items: center; justify-content: space-between; }
.top img { height: 9mm; width: auto; }
.top .no { font-size: 8.5pt; color: var(--mute); text-align: left; line-height: 1.5; }
.top .no b { display: block; color: var(--ink); font-size: 11pt; direction: ltr; }
.hello { margin-top: .5mm; }
.hello .to { color: var(--teal-d); font-weight: 700; font-size: 11.5pt; display: flex; align-items: center; gap: 1.5mm; }
.hello .to svg { width: 4.5mm; height: 4.5mm; color: var(--teal); }
.hello h1 { margin: .5mm 0 1.5mm; font-size: 18pt; line-height: 1.35; font-weight: 800; letter-spacing: -.2px; }
.hello h1 span { background: linear-gradient(transparent 62%, rgba(14,186,175,.28) 62%); }
.hello p { margin: 0; font-size: 9.2pt; line-height: 1.85; color: #24423f; }
.box { background: var(--soft); border-radius: 4mm; padding: 4mm 5mm; }
.box h2 { margin: 0 0 2mm; font-size: 9pt; font-weight: 800; color: var(--teal-d); letter-spacing: .2px; }
.items { list-style: none; margin: 0; padding: 0; }
.items li { display: flex; align-items: baseline; gap: 2mm; font-size: 9.8pt; font-weight: 700; line-height: 1.7; }
.items li::after { content: ""; order: 2; flex: 1; border-bottom: .35mm dotted #9cc9c4; transform: translateY(-1mm); }
.items .name { order: 1; max-width: 88%; }
.items .qty { order: 3; font-weight: 500; color: var(--mute); font-size: 9pt; white-space: nowrap; }
.sum { display: flex; flex-wrap: wrap; gap: 1.5mm 5mm; margin-top: 2.5mm; padding-top: 2.5mm; border-top: .3mm solid var(--line); font-size: 8.8pt; color: var(--mute); }
.sum b { color: var(--ink); font-weight: 800; }
.gift-line { margin-top: 1.5mm; font-size: 8.8pt; color: var(--teal-d); font-weight: 700; }
.promises { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2.5mm; }
.promise { border: .35mm solid var(--line); border-radius: 3.5mm; padding: 2.2mm 2mm; text-align: center; font-size: 8.4pt; line-height: 1.55; }
.promise svg { width: 6mm; height: 6mm; color: var(--teal); display: block; margin: 0 auto 1mm; }
.promise b { display: block; font-size: 9.2pt; font-weight: 800; }
.share { border: .5mm dashed var(--teal); border-radius: 4.5mm; padding: 3.5mm 4.5mm 3.5mm; display: grid; grid-template-columns: 1fr 38mm; gap: 4mm; align-items: center; }
.share h2 { margin: 0 0 1.5mm; font-size: 13pt; font-weight: 800; display: flex; align-items: center; gap: 2mm; }
.share h2 svg { width: 6mm; height: 6mm; color: var(--teal); }
.share ol { margin: 0; padding: 0; list-style: none; counter-reset: s; }
.share li { counter-increment: s; position: relative; padding-inline-start: 6.5mm; font-size: 8.6pt; line-height: 1.65; margin-bottom: .6mm; }
.share li::before { content: counter(s, persian); position: absolute; inset-inline-start: 0; top: .6mm; width: 4.6mm; height: 4.6mm; border-radius: 50%; background: var(--teal); color: #fff; font-size: 7.5pt; font-weight: 800; display: grid; place-items: center; line-height: 1; }
.share .at { direction: ltr; unicode-bidi: isolate; font-weight: 800; color: var(--teal-d); }
.ticket { background: var(--ink); color: #fff; border-radius: 3.5mm; padding: 3.5mm 2.5mm; text-align: center; position: relative; }
.ticket::before, .ticket::after { content: ""; position: absolute; top: 50%; width: 4mm; height: 4mm; margin-top: -2mm; border-radius: 50%; background: #fff; }
.ticket::before { left: -2mm; } .ticket::after { right: -2mm; }
.ticket small { display: block; font-size: 7.4pt; opacity: .8; }
.ticket code { display: block; margin: 1.2mm 0; font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 13pt; font-weight: 800; letter-spacing: 1px; color: #7fe6de; direction: ltr; }
.ticket b { display: block; font-size: 9.6pt; font-weight: 800; }
.ticket span { display: block; font-size: 7.2pt; opacity: .75; margin-top: .6mm; }
.tag { font-size: 8.6pt; color: var(--mute); margin-top: 1.2mm; }
.tag b { color: var(--teal-d); }
.sign { margin-top: auto; display: flex; align-items: flex-end; justify-content: space-between; gap: 4mm; }
.sign .by { font-size: 9pt; color: var(--mute); line-height: 1.6; }
.sign .by b { display: block; font-size: 12.5pt; color: var(--ink); font-weight: 800; }
.sign .web { font-size: 8.6pt; color: var(--mute); text-align: left; direction: ltr; line-height: 1.6; }
.sign .web b { color: var(--teal-d); font-size: 10pt; }
@media print {
	html, body { background: #fff; }
	.toolbar { display: none; }
	.sheet { margin: 0; box-shadow: none; }
}
@media screen and (max-width: 600px) { .sheet { width: auto; height: auto; min-height: 210mm; margin: 12px; } }
</style>
</head>
<body>
<div class="toolbar">
	<span><?php echo esc_html( sprintf( /* translators: %s: count */ __( '%s برگهٔ تشکر (A5)', 'stocksystem' ), stocksystem_to_persian_digits( count( $orders ) ) ) ); ?></span>
	<?php if ( function_exists( 'stocksystem_label_url' ) ) : ?>
		<a href="<?php echo esc_url( stocksystem_label_url( $order_ids ) ); ?>"><?php esc_html_e( 'برچسب ارسال همین سفارش‌ها', 'stocksystem' ); ?></a>
	<?php endif; ?>
	<?php if ( 1 === count( $orders ) && function_exists( 'stocksystem_test_sheet' ) && stocksystem_test_sheet( reset( $orders ) ) ) : ?>
		<a href="<?php echo esc_url( stocksystem_test_sheet_url( reset( $orders ) ) ); ?>"><?php esc_html_e( '📋 برگهٔ تست', 'stocksystem' ); ?></a>
	<?php endif; ?>
	<button type="button" onclick="window.print()"><?php esc_html_e( '🖨 چاپ', 'stocksystem' ); ?></button>
</div>

<?php foreach ( $orders as $order ) : ?>
	<?php
	$first    = trim( (string) $order->get_billing_first_name() );
	$name     = '' !== $first ? $first : trim( (string) $order->get_shipping_first_name() );
	$created  = $order->get_date_created();
	$discount = function_exists( 'stocksystem_discount_amount' ) ? stocksystem_discount_amount( $order ) : 0;
	$coupon   = $share ? stocksystem_thanks_coupon( $order, true ) : null;
	?>
	<section class="sheet">
		<div class="top">
			<img src="<?php echo esc_url( $custom ? $custom : $logo ); ?>" alt="">
			<div class="no">
				<?php esc_html_e( 'سفارش', 'stocksystem' ); ?>
				<b><?php echo esc_html( stocksystem_to_persian_digits( $order->get_order_number() ) ); ?></b>
				<?php if ( $created ) : ?>
					<?php echo esc_html( stocksystem_jdate( 'j F Y', $created->getTimestamp() ) ); ?>
				<?php endif; ?>
			</div>
		</div>

		<div class="hello">
			<div class="to">
				<?php echo stocksystem_thanks_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php echo esc_html( '' !== $name ? sprintf( /* translators: %s: first name */ __( '%s عزیز، سلام!', 'stocksystem' ), $name ) : __( 'سلام دوست عزیز!', 'stocksystem' ) ); ?>
			</div>
			<h1><span><?php echo esc_html( $headline ); ?></span></h1>
			<p><?php echo esc_html( $message ); ?></p>
		</div>

		<div class="box">
			<h2><?php esc_html_e( 'داخل این جعبه', 'stocksystem' ); ?></h2>
			<ul class="items">
				<?php foreach ( $order->get_items() as $item ) : ?>
					<li>
						<span class="name"><?php echo esc_html( $item->get_name() ); ?></span>
						<span class="qty"><?php echo esc_html( sprintf( /* translators: %s: quantity */ __( '%s عدد', 'stocksystem' ), stocksystem_to_persian_digits( $item->get_quantity() ) ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
			<div class="sum">
				<span><?php esc_html_e( 'مبلغ سفارش:', 'stocksystem' ); ?> <b><?php echo esc_html( $money( $order->get_total(), $order ) ); ?></b></span>
				<?php if ( $order->get_payment_method_title() ) : ?>
					<span><?php esc_html_e( 'پرداخت:', 'stocksystem' ); ?> <b><?php echo esc_html( $order->get_payment_method_title() ); ?></b></span>
				<?php endif; ?>
			</div>
			<?php if ( $discount > 0 ) : ?>
				<div class="gift-line"><?php echo esc_html( sprintf( /* translators: %s: amount */ __( '♥ %s تخفیف، هدیهٔ کوچک ما به شما بود.', 'stocksystem' ), $money( $discount, $order ) ) ); ?></div>
			<?php endif; ?>
		</div>

		<div class="promises">
			<div class="promise">
				<?php echo stocksystem_thanks_icon( 'return' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<b><?php esc_html_e( 'برگهٔ تست ضمیمه است', 'stocksystem' ); ?></b>
				<?php esc_html_e( 'نتیجهٔ تست در صفحهٔ سفارشتان هم هست', 'stocksystem' ); ?>
			</div>
			<div class="promise">
				<?php echo stocksystem_thanks_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<b><?php echo esc_html( $warranty ); ?></b>
				<?php esc_html_e( 'درخواست از حساب کاربری ← سفارش‌ها', 'stocksystem' ); ?>
			</div>
			<div class="promise">
				<?php echo stocksystem_thanks_icon( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<b><?php esc_html_e( 'هر سؤالی داشتید', 'stocksystem' ); ?></b>
				<span dir="ltr"><?php echo esc_html( function_exists( 'stocksystem_label_phone' ) ? stocksystem_label_phone( $phone ) : $phone ); ?></span>
			</div>
		</div>

		<?php if ( $share && $coupon ) : ?>
			<div class="share">
				<div>
					<h2><?php echo stocksystem_thanks_icon( 'camera' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'یک عکس، یک هدیه!', 'stocksystem' ); ?></h2>
					<ol>
						<li><?php esc_html_e( 'از باز کردن جعبه یا اولین روشن کردن دستگاه، عکس یا یک ویدیوی کوتاه بگیرید.', 'stocksystem' ); ?></li>
						<li>
							<?php if ( '' !== $instagram ) : ?>
								<?php esc_html_e( 'در استوری یا پست اینستاگرام منتشر کنید و', 'stocksystem' ); ?> <span class="at">@<?php echo esc_html( $instagram ); ?></span> <?php esc_html_e( 'را تگ کنید.', 'stocksystem' ); ?>
							<?php else : ?>
								<?php esc_html_e( 'در استوری یا پست اینستاگرام منتشر کنید و صفحهٔ ما را تگ کنید.', 'stocksystem' ); ?>
							<?php endif; ?>
						</li>
						<li><?php esc_html_e( 'لینک یا اسکرین‌شاتش را برایمان بفرستید تا کد کنار، برایتان فعال شود.', 'stocksystem' ); ?></li>
					</ol>
					<div class="tag"><?php esc_html_e( 'هشتگ ما:', 'stocksystem' ); ?> <b>#استوک_سیستم</b></div>
				</div>
				<div class="ticket">
					<small><?php esc_html_e( 'کد هدیهٔ شما', 'stocksystem' ); ?></small>
					<code><?php echo esc_html( strtoupper( $coupon->get_code() ) ); ?></code>
					<b><?php echo esc_html( sprintf( /* translators: %s: amount */ __( '%s تخفیف', 'stocksystem' ), $money( $coupon->get_amount(), $order ) ) ); ?></b>
					<span><?php esc_html_e( 'برای خرید بعدی شما یا هدیه به یک دوست', 'stocksystem' ); ?></span>
				</div>
			</div>
		<?php endif; ?>

		<div class="sign">
			<div class="by">
				<?php esc_html_e( 'با مهر،', 'stocksystem' ); ?>
				<b><?php esc_html_e( 'تیم استوک سیستم', 'stocksystem' ); ?></b>
			</div>
			<div class="web">
				<b><?php echo esc_html( $site ); ?></b><br>
				<?php if ( '' !== $instagram ) : ?>
					instagram: @<?php echo esc_html( $instagram ); ?>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endforeach; ?>
</body>
</html>
	<?php
	exit;
}
add_action( 'admin_post_stocksystem_print_thanks', 'stocksystem_print_thanks' );
