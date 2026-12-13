<?php
/**
 * Printable shipping label: one page per order with the recipient (large,
 * for the courier), the sender, the order number and a bold «پس‌کرایه»
 * band, sized for A5 / A6 (10×15 thermal) / A4 so it can be stuck on the
 * carton as is.
 *
 * Opened from the order screen («ارسال مرسوله» box), from the print icon in
 * the orders list, or for many orders at once with the bulk action
 * «چاپ برچسب ارسال». Product names are deliberately left off — the label
 * sits on the outside of the box and shouldn't advertise a laptop inside.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Settings (appended to «پرداخت بانکی», next to the shipping method)
 * ---------------------------------------------------------------------- */

function stocksystem_label_admin_fields( $pages ) {
	if ( ! isset( $pages['payx'] ) ) {
		return $pages;
	}

	$pages['payx']['sections'][] = array(
		'title'  => __( 'برچسب ارسال (چاپ روی بسته)', 'stocksystem' ),
		'help'   => __( 'اطلاعات فرستنده روی برچسبی که از صفحهٔ هر سفارش چاپ می‌کنی. خانه‌های خالی از «تنظیمات فروشگاه» (تلفن و نشانی) پر می‌شوند.', 'stocksystem' ),
		'fields' => array(
			'label_sender_name'     => array(
				'type'    => 'text',
				'label'   => __( 'نام فرستنده', 'stocksystem' ),
				'default' => __( 'فروشگاه استوک سیستم', 'stocksystem' ),
			),
			'label_sender_phone'    => array(
				'type'        => 'text',
				'label'       => __( 'تلفن فرستنده', 'stocksystem' ),
				'allow_empty' => true,
				'default'     => '',
			),
			'label_sender_address'  => array(
				'type'        => 'textarea',
				'label'       => __( 'نشانی فرستنده', 'stocksystem' ),
				'rows'        => 2,
				'allow_empty' => true,
				'default'     => '',
			),
			'label_sender_postcode' => array(
				'type'        => 'text',
				'label'       => __( 'کد پستی فرستنده', 'stocksystem' ),
				'allow_empty' => true,
				'default'     => '',
			),
			'label_note'            => array(
				'type'        => 'text',
				'label'       => __( 'نکتهٔ حمل (پایین برچسب)', 'stocksystem' ),
				'allow_empty' => true,
				'default'     => __( 'کالای الکترونیکی — شکستنی، با احتیاط حمل شود', 'stocksystem' ),
				'wide'        => true,
			),
			'label_size'            => array(
				'type'    => 'select',
				'label'   => __( 'اندازهٔ پیش‌فرض برچسب', 'stocksystem' ),
				'options' => stocksystem_label_sizes_labels(),
				'default' => 'a5',
			),
		),
	);

	return $pages;
}
add_filter( 'stocksystem_admin_pages', 'stocksystem_label_admin_fields', 30 );

/** Paper sizes: key => [label, @page size, width in mm]. */
function stocksystem_label_sizes() {
	return array(
		'a5' => array( __( 'A5 (نصف A4)', 'stocksystem' ), 'A5 portrait', 148 ),
		'a6' => array( __( 'A6 / برچسب ۱۰×۱۵ (پرینتر حرارتی)', 'stocksystem' ), '100mm 150mm', 100 ),
		'a4' => array( __( 'A4', 'stocksystem' ), 'A4 portrait', 210 ),
	);
}

function stocksystem_label_sizes_labels() {
	return wp_list_pluck( stocksystem_label_sizes(), 0 );
}

/* -------------------------------------------------------------------------
 * Entry points
 * ---------------------------------------------------------------------- */

/** URL of the print page for one or more orders. */
function stocksystem_label_url( $order_ids, $size = '' ) {
	return wp_nonce_url(
		add_query_arg(
			array_filter(
				array(
					'action' => 'stocksystem_print_labels',
					'ids'    => implode( ',', array_map( 'absint', (array) $order_ids ) ),
					'size'   => $size,
				)
			),
			admin_url( 'admin-post.php' )
		),
		'stocksystem_print_labels'
	);
}

/** Button in the «ارسال مرسوله» box. */
function stocksystem_label_button( $order ) {
	printf(
		'<p><a class="button button-primary" style="width:100%%;text-align:center" href="%s" target="_blank" rel="noopener">%s</a></p>',
		esc_url( stocksystem_label_url( $order->get_id() ) ),
		esc_html__( '🖨 چاپ برچسب ارسال', 'stocksystem' )
	);
}
add_action( 'stocksystem_shipment_box_after', 'stocksystem_label_button' );

/** Print icon in the orders list's «اقدامات» column. */
function stocksystem_label_list_action( $actions, $order ) {
	if ( $order->has_status( array( 'processing', 'qc-packing', 'with-courier', 'on-hold', 'completed' ) ) ) {
		$actions['ss_label'] = array(
			'url'    => stocksystem_label_url( $order->get_id() ),
			'name'   => __( 'چاپ برچسب ارسال', 'stocksystem' ),
			'action' => 'ss-label',
		);
	}
	return $actions;
}
add_filter( 'woocommerce_admin_order_actions', 'stocksystem_label_list_action', 10, 2 );

function stocksystem_label_list_action_css() {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'edit-shop_order', 'woocommerce_page_wc-orders' ), true ) ) {
		return;
	}
	echo '<style>.wc-action-button-ss-label::after{font-family:dashicons!important;content:"\f193"!important}</style>';
	// Open in a new tab, like the box button.
	echo "<script>document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('.wc-action-button-ss-label');if(a){a.target='_blank';}});</script>";
}
add_action( 'admin_head', 'stocksystem_label_list_action_css' );

/** Bulk action in the orders list (HPOS and legacy). */
function stocksystem_label_bulk_action( $actions ) {
	$actions['ss_print_labels'] = __( 'چاپ برچسب ارسال', 'stocksystem' );
	return $actions;
}
add_filter( 'bulk_actions-woocommerce_page_wc-orders', 'stocksystem_label_bulk_action' );
add_filter( 'bulk_actions-edit-shop_order', 'stocksystem_label_bulk_action' );

function stocksystem_label_handle_bulk( $redirect, $action, $ids ) {
	if ( 'ss_print_labels' !== $action || empty( $ids ) ) {
		return $redirect;
	}
	return stocksystem_label_url( $ids );
}
add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', 'stocksystem_label_handle_bulk', 10, 3 );
add_filter( 'handle_bulk_actions-edit-shop_order', 'stocksystem_label_handle_bulk', 10, 3 );

/* -------------------------------------------------------------------------
 * Data
 * ---------------------------------------------------------------------- */

/** Sender block, falling back to the store settings. */
function stocksystem_label_sender() {
	$phone   = trim( (string) stocksystem_opt( 'payx', 'label_sender_phone' ) );
	$address = trim( (string) stocksystem_opt( 'payx', 'label_sender_address' ) );

	return array(
		'name'     => trim( (string) stocksystem_opt( 'payx', 'label_sender_name' ) ),
		'phone'    => '' !== $phone ? $phone : (string) stocksystem_business( 'phone' ),
		'address'  => '' !== $address ? $address : (string) stocksystem_business( 'address' ),
		'postcode' => trim( stocksystem_to_latin_digits( (string) stocksystem_opt( 'payx', 'label_sender_postcode' ) ) ),
	);
}

/** Recipient: the shipping address when one was given, else billing. */
function stocksystem_label_recipient( WC_Order $order ) {
	$use  = $order->has_shipping_address() ? 'shipping' : 'billing';
	$get  = function ( $prop ) use ( $order, $use ) {
		$method = 'get_' . $use . '_' . $prop;
		return method_exists( $order, $method ) ? trim( (string) $order->$method() ) : '';
	};
	$country = $get( 'country' ) ? $get( 'country' ) : 'IR';
	$states  = WC()->countries->get_states( $country );
	$state   = $get( 'state' );
	$phone   = 'shipping' === $use && $order->get_shipping_phone() ? $order->get_shipping_phone() : $order->get_billing_phone();

	return array(
		'name'     => trim( $get( 'first_name' ) . ' ' . $get( 'last_name' ) ),
		'phone'    => stocksystem_normalize_phone( $phone ),
		'region'   => implode( ' — ', array_filter( array( is_array( $states ) && isset( $states[ $state ] ) ? $states[ $state ] : $state, $get( 'city' ) ) ) ),
		'address'  => implode( '، ', array_filter( array( $get( 'address_1' ), $get( 'address_2' ) ) ) ),
		'postcode' => preg_replace( '/\D/', '', stocksystem_to_latin_digits( $get( 'postcode' ) ) ),
	);
}

/** 09123456789 → «۰۹۱۲ ۳۴۵ ۶۷۸۹». */
function stocksystem_label_phone( $phone ) {
	$digits = preg_replace( '/\D/', '', stocksystem_to_latin_digits( (string) $phone ) );

	if ( 11 === strlen( $digits ) ) {
		$digits = substr( $digits, 0, 4 ) . ' ' . substr( $digits, 4, 3 ) . ' ' . substr( $digits, 7 );
	} else {
		$digits = trim( (string) $phone );
	}

	return stocksystem_to_persian_digits( $digits );
}

/* -------------------------------------------------------------------------
 * The print page
 * ---------------------------------------------------------------------- */

function stocksystem_print_labels() {
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ) );
	}
	check_admin_referer( 'stocksystem_print_labels' );

	$ids    = array_filter( array_map( 'absint', explode( ',', isset( $_GET['ids'] ) ? sanitize_text_field( wp_unslash( $_GET['ids'] ) ) : '' ) ) );
	$orders = array_filter( array_map( 'wc_get_order', array_slice( $ids, 0, 200 ) ) );

	if ( ! $orders ) {
		wp_die( esc_html__( 'سفارشی برای چاپ پیدا نشد.', 'stocksystem' ) );
	}

	$sizes = stocksystem_label_sizes();
	$size  = isset( $_GET['size'] ) ? sanitize_key( wp_unslash( $_GET['size'] ) ) : '';
	$size  = isset( $sizes[ $size ] ) ? $size : (string) stocksystem_opt( 'payx', 'label_size' );
	$size  = isset( $sizes[ $size ] ) ? $size : 'a5';

	$sender   = stocksystem_label_sender();
	$note     = trim( (string) stocksystem_opt( 'payx', 'label_note' ) );
	$carriers = function_exists( 'stocksystem_carriers' ) ? stocksystem_carriers() : array();
	// One-colour black lockup on a transparent background: labels go
	// through a black-and-white printer, where the teal mark came out pale
	// and the site's dark-background logo printed as a black slab.
	// An uploaded custom logo still wins.
	$custom   = function_exists( 'stocksystem_opt_image' ) ? stocksystem_opt_image( 'look', 'logo', 'full' ) : '';
	$logo     = $custom ? $custom : STOCKSYSTEM_URI . '/assets/images/logo-lockup-mono.webp';
	// Type scales with the paper (A5 is the design size), but never below 0.82 so
	// a 10×15 thermal label stays readable.
	$scale    = max( 0.82, $sizes[ $size ][2] / 148 );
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
<title><?php echo esc_html( sprintf( /* translators: %s: count */ __( 'برچسب ارسال (%s)', 'stocksystem' ), stocksystem_to_persian_digits( count( $orders ) ) ) ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( STOCKSYSTEM_URI . '/assets/css/fonts.css' ); ?>">
<style>
@page { size: <?php echo esc_html( $sizes[ $size ][1] ); ?>; margin: 0; }
:root { --u: <?php echo esc_html( round( $scale, 3 ) ); ?>; --ink: #000; --mute: #444; --line: #000; }
* { box-sizing: border-box; }
html, body { margin: 0; background: #e9eceb; color: var(--ink); font-family: 'Peyda', Tahoma, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.toolbar { position: sticky; top: 0; z-index: 2; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: center; padding: 12px 16px; background: #04211f; color: #fff; font-size: 14px; }
.toolbar a, .toolbar button { font: inherit; padding: 8px 14px; border-radius: 8px; border: 1px solid #5fd9d0; color: #fff; background: transparent; text-decoration: none; cursor: pointer; }
.toolbar a.is-on { background: #0ebaaf; border-color: #0ebaaf; }
.toolbar button { background: #0ebaaf; border-color: #0ebaaf; font-weight: 700; }
.sheet { width: <?php echo (int) $sizes[ $size ][2]; ?>mm; min-height: <?php echo 'a6' === $size ? '150mm' : ( 'a4' === $size ? '297mm' : '210mm' ); ?>; margin: 16px auto; padding: calc(8mm * var(--u)); background: #fff; display: flex; flex-direction: column; gap: calc(3.2mm * var(--u)); page-break-after: always; break-after: page; box-shadow: 0 2px 12px rgba(0,0,0,.15); }
.sheet:last-child { page-break-after: auto; break-after: auto; }
.head { display: flex; align-items: center; justify-content: space-between; gap: 4mm; padding-bottom: calc(3mm * var(--u)); border-bottom: calc(.8mm * var(--u)) solid var(--line); }
.head img { height: calc(10mm * var(--u)); width: auto; max-width: 60%; }
.order { text-align: left; }
.order b { display: block; font-size: calc(22pt * var(--u)); font-weight: 800; direction: ltr; letter-spacing: .5px; }
.order span { font-size: calc(9pt * var(--u)); color: var(--mute); }
.box { border: calc(.6mm * var(--u)) solid var(--line); border-radius: calc(3mm * var(--u)); padding: calc(4mm * var(--u)); position: relative; }
.tag { position: absolute; top: calc(-3.2mm * var(--u)); right: calc(5mm * var(--u)); background: #fff; padding: 0 calc(2mm * var(--u)); font-size: calc(10pt * var(--u)); font-weight: 800; }
.to .name { font-size: calc(20pt * var(--u)); font-weight: 800; line-height: 1.3; }
.to .phone { font-size: calc(17pt * var(--u)); font-weight: 700; direction: ltr; text-align: right; margin-top: calc(1mm * var(--u)); }
.to .region { font-size: calc(15pt * var(--u)); font-weight: 800; margin-top: calc(3mm * var(--u)); }
.to .addr { font-size: calc(13pt * var(--u)); font-weight: 500; line-height: 1.7; }
.post { white-space: nowrap; display: flex; align-items: center; gap: calc(2mm * var(--u)); margin-top: calc(3mm * var(--u)); font-size: calc(10pt * var(--u)); font-weight: 700; }
.digits { display: flex; direction: ltr; gap: calc(1mm * var(--u)); }
.digits i { font-style: normal; width: calc(7.5mm * var(--u)); height: calc(9mm * var(--u)); border: calc(.4mm * var(--u)) solid var(--line); border-radius: calc(1mm * var(--u)); display: grid; place-items: center; font-size: calc(14pt * var(--u)); font-weight: 800; }
.from { font-size: calc(10.5pt * var(--u)); line-height: 1.8; }
.from b { font-size: calc(12pt * var(--u)); }
.collect { background: #000; color: #fff; border-radius: calc(3mm * var(--u)); padding: calc(3.5mm * var(--u)) calc(4mm * var(--u)); text-align: center; }
.collect b { display: block; font-size: calc(19pt * var(--u)); font-weight: 800; }
.collect span { font-size: calc(10pt * var(--u)); }
.meta { display: flex; flex-wrap: wrap; gap: calc(2mm * var(--u)) calc(6mm * var(--u)); font-size: calc(10.5pt * var(--u)); }
.meta b { font-weight: 800; }
.note { margin-top: auto; border-top: calc(.4mm * var(--u)) dashed var(--line); padding-top: calc(2.5mm * var(--u)); font-size: calc(10.5pt * var(--u)); font-weight: 700; text-align: center; }
@media print {
	html, body { background: #fff; }
	.toolbar { display: none; }
	/* Exactly one page per label, even if a long address runs a little over. */
	.sheet { margin: 0; box-shadow: none; height: <?php echo 'a6' === $size ? '150mm' : ( 'a4' === $size ? '297mm' : '210mm' ); ?>; overflow: hidden; }
}
@media screen and (max-width: 600px) { .sheet { width: auto; margin: 12px; } }
</style>
</head>
<body>
<div class="toolbar">
	<span><?php echo esc_html( sprintf( /* translators: %s: count */ __( '%s برچسب', 'stocksystem' ), stocksystem_to_persian_digits( count( $orders ) ) ) ); ?></span>
	<?php foreach ( $sizes as $key => $info ) : ?>
		<a class="<?php echo $key === $size ? 'is-on' : ''; ?>" href="<?php echo esc_url( stocksystem_label_url( $order_ids, $key ) ); ?>"><?php echo esc_html( $info[0] ); ?></a>
	<?php endforeach; ?>
	<?php if ( function_exists( 'stocksystem_thanks_url' ) ) : ?>
		<a href="<?php echo esc_url( stocksystem_thanks_url( $order_ids ) ); ?>"><?php esc_html_e( '💌 برگهٔ تشکر داخل بسته', 'stocksystem' ); ?></a>
	<?php endif; ?>
	<?php if ( 1 === count( $orders ) && function_exists( 'stocksystem_test_sheet' ) && stocksystem_test_sheet( reset( $orders ) ) ) : ?>
		<a href="<?php echo esc_url( stocksystem_test_sheet_url( reset( $orders ) ) ); ?>"><?php esc_html_e( '📋 برگهٔ تست', 'stocksystem' ); ?></a>
	<?php endif; ?>
	<button type="button" onclick="window.print()"><?php esc_html_e( '🖨 چاپ', 'stocksystem' ); ?></button>
</div>

<?php foreach ( $orders as $order ) : ?>
	<?php
	$to       = stocksystem_label_recipient( $order );
	$carrier  = (string) $order->get_meta( '_stocksystem_carrier' );
	$tracking = trim( (string) $order->get_meta( '_stocksystem_tracking_code' ) );
	$pickup   = function_exists( 'stocksystem_order_is_pickup' ) && stocksystem_order_is_pickup( $order );
	$count    = array_sum( array_map( function ( $item ) { return (int) $item->get_quantity(); }, $order->get_items() ) );
	$created  = $order->get_date_created();
	?>
	<section class="sheet">
		<div class="head">
			<img src="<?php echo esc_url( $logo ); ?>" alt="">
			<div class="order">
				<span><?php esc_html_e( 'شمارهٔ سفارش', 'stocksystem' ); ?></span>
				<b><?php echo esc_html( stocksystem_to_persian_digits( $order->get_order_number() ) ); ?></b>
				<?php if ( $created ) : ?>
					<span><?php echo esc_html( stocksystem_jdate( 'j F Y', $created->getTimestamp() ) ); ?></span>
				<?php endif; ?>
			</div>
		</div>

		<div class="box to">
			<span class="tag"><?php esc_html_e( 'گیرنده', 'stocksystem' ); ?></span>
			<div class="name"><?php echo esc_html( $to['name'] ); ?></div>
			<?php if ( $to['phone'] ) : ?>
				<div class="phone"><?php echo esc_html( stocksystem_label_phone( $to['phone'] ) ); ?></div>
			<?php endif; ?>
			<?php if ( $to['region'] ) : ?>
				<div class="region"><?php echo esc_html( $to['region'] ); ?></div>
			<?php endif; ?>
			<div class="addr"><?php echo esc_html( $to['address'] ); ?></div>
			<?php if ( $to['postcode'] ) : ?>
				<div class="post">
					<span><?php esc_html_e( 'کد پستی', 'stocksystem' ); ?></span>
					<span class="digits">
						<?php foreach ( str_split( $to['postcode'] ) as $digit ) : ?>
							<i><?php echo esc_html( stocksystem_to_persian_digits( $digit ) ); ?></i>
						<?php endforeach; ?>
					</span>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( ! $pickup ) : ?>
			<div class="collect">
				<b><?php esc_html_e( 'پس‌کرایه', 'stocksystem' ); ?></b>
				<span><?php esc_html_e( 'هزینهٔ ارسال هنگام تحویل از گیرنده دریافت شود', 'stocksystem' ); ?></span>
			</div>
		<?php endif; ?>

		<div class="box from">
			<span class="tag"><?php esc_html_e( 'فرستنده', 'stocksystem' ); ?></span>
			<b><?php echo esc_html( $sender['name'] ); ?></b>
			<?php if ( $sender['phone'] ) : ?>
				· <span dir="ltr"><?php echo esc_html( stocksystem_label_phone( $sender['phone'] ) ); ?></span>
			<?php endif; ?>
			<br><?php echo esc_html( $sender['address'] ); ?>
			<?php if ( $sender['postcode'] ) : ?>
				<br><?php esc_html_e( 'کد پستی:', 'stocksystem' ); ?> <?php echo esc_html( stocksystem_to_persian_digits( $sender['postcode'] ) ); ?>
			<?php endif; ?>
		</div>

		<div class="meta">
			<span><?php esc_html_e( 'تعداد اقلام:', 'stocksystem' ); ?> <b><?php echo esc_html( stocksystem_to_persian_digits( $count ) ); ?></b></span>
			<?php if ( isset( $carriers[ $carrier ] ) ) : ?>
				<span><?php esc_html_e( 'شرکت حمل:', 'stocksystem' ); ?> <b><?php echo esc_html( $carriers[ $carrier ] ); ?></b></span>
			<?php endif; ?>
			<?php if ( '' !== $tracking ) : ?>
				<span><?php esc_html_e( 'کد رهگیری:', 'stocksystem' ); ?> <b dir="ltr"><?php echo esc_html( $tracking ); ?></b></span>
			<?php endif; ?>
		</div>

		<?php if ( '' !== $note ) : ?>
			<div class="note">⚠ <?php echo esc_html( $note ); ?></div>
		<?php endif; ?>
	</section>
<?php endforeach; ?>
</body>
</html>
	<?php
	exit;
}
add_action( 'admin_post_stocksystem_print_labels', 'stocksystem_print_labels' );
