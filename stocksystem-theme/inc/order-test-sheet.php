<?php
/**
 * «برگهٔ تست» per order.
 *
 * After an order is confirmed the device is tested; the results are entered
 * in the «برگهٔ تست دستگاه» box on the order screen (serial, grade, battery
 * and storage health, a checklist with a note per item, overall result,
 * an optional link to the test video). Then:
 *
 *  - the customer sees the results on their order page and the tracking
 *    page, with a link to the printable sheet;
 *  - the sheet is printed (A5) and goes in the box;
 *  - it is the reference for warranty claims later: a fault that was
 *    recorded on the sheet is not a warranty fault.
 *
 * The first save adds a customer-visible order note and, if the order is
 * still «در حال انجام», moves it to «تست فنی و بسته‌بندی».
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const STOCKSYSTEM_TEST_META = '_stocksystem_test_sheet';

/** Checklist rows: key => label. */
function stocksystem_test_checks() {
	return apply_filters(
		'stocksystem_test_checks',
		array(
			'cpu'      => __( 'پردازنده و رم (تست فشار)', 'stocksystem' ),
			'storage'  => __( 'هارد / SSD', 'stocksystem' ),
			'display'  => __( 'نمایشگر (خط، پیکسل سوخته، لکه)', 'stocksystem' ),
			'keyboard' => __( 'کیبورد', 'stocksystem' ),
			'touchpad' => __( 'تاچ‌پد / ماوس', 'stocksystem' ),
			'ports'    => __( 'پورت‌ها (USB، تصویر، شارژ)', 'stocksystem' ),
			'wireless' => __( 'وای‌فای و بلوتوث', 'stocksystem' ),
			'camera'   => __( 'وب‌کم و میکروفون', 'stocksystem' ),
			'audio'    => __( 'اسپیکر و جک صدا', 'stocksystem' ),
			'battery'  => __( 'باتری و شارژر', 'stocksystem' ),
			'body'     => __( 'بدنه و لولاها', 'stocksystem' ),
			'os'       => __( 'ویندوز و درایورها', 'stocksystem' ),
		)
	);
}

/** Check states: key => [label, symbol]. '' = not tested. */
function stocksystem_test_states() {
	return array(
		'ok'    => array( __( 'سالم', 'stocksystem' ), '✓' ),
		'issue' => array( __( 'ایراد / توضیح', 'stocksystem' ), '!' ),
		'na'    => array( __( 'ندارد', 'stocksystem' ), '—' ),
	);
}

/** Saved sheet, or null when nothing has been entered. */
function stocksystem_test_sheet( WC_Order $order ) {
	$sheet = $order->get_meta( STOCKSYSTEM_TEST_META );
	if ( ! is_array( $sheet ) || empty( $sheet['date'] ) ) {
		return null;
	}
	return wp_parse_args(
		$sheet,
		array(
			'serial'  => '',
			'grade'   => '',
			'battery' => '',
			'disk'    => '',
			'checks'  => array(),
			'result'  => 'pass',
			'notes'   => '',
			'video'   => '',
			'tester'  => '',
			'date'    => 0,
		)
	);
}

/** Public link to the printable sheet (order key = proof of access). */
function stocksystem_test_sheet_url( WC_Order $order ) {
	return add_query_arg(
		array(
			'ss_test_sheet' => $order->get_id(),
			'key'           => $order->get_order_key(),
		),
		home_url( '/' )
	);
}

/* -------------------------------------------------------------------------
 * Order screen box
 * ---------------------------------------------------------------------- */

function stocksystem_test_meta_box() {
	$screens = array( 'shop_order' );
	if ( function_exists( 'wc_get_page_screen_id' ) ) {
		$screens[] = wc_get_page_screen_id( 'shop-order' );
	}
	foreach ( array_unique( $screens ) as $screen ) {
		add_meta_box( 'stocksystem-test-sheet', __( 'برگهٔ تست دستگاه', 'stocksystem' ), 'stocksystem_render_test_box', $screen, 'normal', 'default' );
	}
}
add_action( 'add_meta_boxes', 'stocksystem_test_meta_box', 30 );

function stocksystem_render_test_box( $post_or_order ) {
	$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
	if ( ! $order ) {
		return;
	}

	$saved = stocksystem_test_sheet( $order );
	$s     = $saved ? $saved : array(
		'serial'  => '',
		'grade'   => '',
		'battery' => '',
		'disk'    => '',
		'checks'  => array(),
		'result'  => 'pass',
		'notes'   => '',
		'video'   => '',
		'tester'  => wp_get_current_user()->display_name,
	);

	wp_nonce_field( 'stocksystem_test_sheet', 'stocksystem_test_nonce' );
	?>
	<style>
		.ss-test { display: grid; gap: 12px; }
		.ss-test__row { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
		.ss-test__row label { display: block; font-weight: 600; margin-bottom: 3px; }
		.ss-test__row input, .ss-test__row select { width: 100%; }
		.ss-test table { width: 100%; border-collapse: collapse; }
		.ss-test td, .ss-test th { padding: 5px 6px; border-bottom: 1px solid #f0f0f1; text-align: right; vertical-align: middle; }
		.ss-test td:nth-child(2) { white-space: nowrap; }
		.ss-test td:nth-child(2) label { margin-left: 10px; }
		.ss-test td input[type=text] { width: 100%; }
		.ss-test__bar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
		@media (max-width: 900px) { .ss-test__row { grid-template-columns: 1fr 1fr; } }
	</style>
	<div class="ss-test">
		<?php if ( $saved ) : ?>
			<div class="ss-test__bar">
				<span>
					<?php echo esc_html( sprintf( /* translators: %s: date */ __( 'ثبت‌شده در %s', 'stocksystem' ), stocksystem_jdate( 'j F Y، H:i', (int) $saved['date'] ) ) ); ?>
					— <?php esc_html_e( 'مشتری نتیجه را در صفحهٔ سفارش و پیگیری می‌بیند.', 'stocksystem' ); ?>
				</span>
				<a class="button" href="<?php echo esc_url( stocksystem_test_sheet_url( $order ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( '🖨 چاپ برگهٔ تست', 'stocksystem' ); ?></a>
			</div>
		<?php else : ?>
			<p class="description" style="margin:0"><?php esc_html_e( 'بعد از تست دستگاه پر کن و سفارش را «به‌روزرسانی» کن. مشتری نتیجه را می‌بیند و برگه را برای داخل جعبه چاپ می‌کنی. ایرادی که این‌جا ثبت شود، بعداً جزو گارانتی حساب نمی‌شود.', 'stocksystem' ); ?></p>
		<?php endif; ?>

		<div class="ss-test__row">
			<p style="margin:0"><label for="ss-test-serial"><?php esc_html_e( 'سریال دستگاه', 'stocksystem' ); ?></label><input type="text" id="ss-test-serial" name="ss_test[serial]" dir="ltr" value="<?php echo esc_attr( $s['serial'] ); ?>"></p>
			<p style="margin:0"><label for="ss-test-grade"><?php esc_html_e( 'گرید ظاهری', 'stocksystem' ); ?></label>
				<select id="ss-test-grade" name="ss_test[grade]">
					<?php foreach ( array( '' => '—', 'A+' => 'A+', 'A' => 'A', 'B' => 'B', 'C' => 'C' ) as $k => $v ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['grade'], $k ); ?>><?php echo esc_html( $v ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p style="margin:0"><label for="ss-test-battery"><?php esc_html_e( 'سلامت باتری (٪)', 'stocksystem' ); ?></label><input type="text" id="ss-test-battery" name="ss_test[battery]" inputmode="numeric" dir="ltr" value="<?php echo esc_attr( $s['battery'] ); ?>"></p>
			<p style="margin:0"><label for="ss-test-disk"><?php esc_html_e( 'سلامت هارد (٪)', 'stocksystem' ); ?></label><input type="text" id="ss-test-disk" name="ss_test[disk]" inputmode="numeric" dir="ltr" value="<?php echo esc_attr( $s['disk'] ); ?>"></p>
		</div>

		<table>
			<tbody>
				<?php foreach ( stocksystem_test_checks() as $key => $label ) : ?>
					<?php $c = isset( $s['checks'][ $key ] ) ? $s['checks'][ $key ] : array( 's' => '', 'n' => '' ); ?>
					<tr>
						<td style="width:30%"><?php echo esc_html( $label ); ?></td>
						<td>
							<?php foreach ( stocksystem_test_states() as $state => $info ) : ?>
								<label><input type="radio" name="ss_test[checks][<?php echo esc_attr( $key ); ?>][s]" value="<?php echo esc_attr( $state ); ?>" <?php checked( $c['s'], $state ); ?>> <?php echo esc_html( $info[0] ); ?></label>
							<?php endforeach; ?>
						</td>
						<td style="width:38%"><input type="text" name="ss_test[checks][<?php echo esc_attr( $key ); ?>][n]" value="<?php echo esc_attr( $c['n'] ); ?>" placeholder="<?php esc_attr_e( 'توضیح (اختیاری)', 'stocksystem' ); ?>"></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p style="margin:0"><button type="button" class="button" onclick="document.querySelectorAll('#stocksystem-test-sheet input[type=radio][value=ok]').forEach(function(r){var n=r.name,any=document.querySelector('#stocksystem-test-sheet input[type=radio][name=&quot;'+n+'&quot;]:checked');if(!any){r.checked=true;}});"><?php esc_html_e( 'بقیه را «سالم» بزن', 'stocksystem' ); ?></button></p>

		<div class="ss-test__row">
			<p style="margin:0"><label for="ss-test-result"><?php esc_html_e( 'نتیجهٔ کلی', 'stocksystem' ); ?></label>
				<select id="ss-test-result" name="ss_test[result]">
					<option value="pass" <?php selected( $s['result'], 'pass' ); ?>><?php esc_html_e( 'تأیید — آمادهٔ ارسال', 'stocksystem' ); ?></option>
					<option value="note" <?php selected( $s['result'], 'note' ); ?>><?php esc_html_e( 'تأیید با توضیح', 'stocksystem' ); ?></option>
				</select>
			</p>
			<p style="margin:0"><label for="ss-test-tester"><?php esc_html_e( 'تست‌کننده', 'stocksystem' ); ?></label><input type="text" id="ss-test-tester" name="ss_test[tester]" value="<?php echo esc_attr( $s['tester'] ); ?>"></p>
			<p style="margin:0;grid-column:span 2"><label for="ss-test-video"><?php esc_html_e( 'لینک ویدیوی تست (اختیاری)', 'stocksystem' ); ?></label><input type="url" id="ss-test-video" name="ss_test[video]" dir="ltr" value="<?php echo esc_attr( $s['video'] ); ?>"></p>
		</div>
		<p style="margin:0"><label for="ss-test-notes" style="font-weight:600"><?php esc_html_e( 'توضیحات (روی برگه و برای مشتری)', 'stocksystem' ); ?></label>
			<textarea id="ss-test-notes" name="ss_test[notes]" rows="2" style="width:100%"><?php echo esc_textarea( $s['notes'] ); ?></textarea></p>
	</div>
	<?php
}

function stocksystem_save_test_box( $order_id ) {
	if ( ! isset( $_POST['stocksystem_test_nonce'], $_POST['ss_test'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['stocksystem_test_nonce'] ) ), 'stocksystem_test_sheet' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_shop_orders' ) ) {
		return;
	}

	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}

	$in     = wp_unslash( $_POST['ss_test'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitised field by field below.
	$checks = array();
	$any    = false;
	foreach ( array_keys( stocksystem_test_checks() ) as $key ) {
		$state = isset( $in['checks'][ $key ]['s'] ) ? sanitize_key( $in['checks'][ $key ]['s'] ) : '';
		$state = isset( stocksystem_test_states()[ $state ] ) ? $state : '';
		$note  = isset( $in['checks'][ $key ]['n'] ) ? sanitize_text_field( $in['checks'][ $key ]['n'] ) : '';
		$checks[ $key ] = array( 's' => $state, 'n' => $note );
		$any = $any || '' !== $state;
	}

	$pct = function ( $value ) {
		$value = preg_replace( '/\D/', '', stocksystem_to_latin_digits( (string) $value ) );
		return '' === $value ? '' : (string) min( 100, (int) $value );
	};

	$sheet = array(
		'serial'  => sanitize_text_field( $in['serial'] ?? '' ),
		'grade'   => in_array( $in['grade'] ?? '', array( 'A+', 'A', 'B', 'C' ), true ) ? $in['grade'] : '',
		'battery' => $pct( $in['battery'] ?? '' ),
		'disk'    => $pct( $in['disk'] ?? '' ),
		'checks'  => $checks,
		'result'  => 'note' === ( $in['result'] ?? '' ) ? 'note' : 'pass',
		'notes'   => sanitize_textarea_field( $in['notes'] ?? '' ),
		'video'   => esc_url_raw( trim( (string) ( $in['video'] ?? '' ) ) ),
		'tester'  => sanitize_text_field( $in['tester'] ?? '' ),
	);

	$previous = stocksystem_test_sheet( $order );

	// Nothing ticked and nothing written: the box was left untouched.
	if ( ! $previous && ! $any && '' === $sheet['serial'] && '' === $sheet['notes'] ) {
		return;
	}

	$sheet['date'] = $previous ? (int) $previous['date'] : time();
	$order->update_meta_data( STOCKSYSTEM_TEST_META, $sheet );

	if ( ! $previous ) {
		$order->add_order_note( __( 'تست فنی دستگاه انجام و نتیجه در «برگهٔ تست» سفارش ثبت شد. این برگه همراه دستگاه ارسال می‌شود.', 'stocksystem' ), 1 );
		if ( $order->has_status( 'processing' ) ) {
			$order->set_status( 'qc-packing' );
		}
	}

	$order->save();
}
add_action( 'woocommerce_process_shop_order_meta', 'stocksystem_save_test_box', 60 );

/* -------------------------------------------------------------------------
 * Customer side: summary card (order page + tracking)
 * ---------------------------------------------------------------------- */

function stocksystem_render_test_card( WC_Order $order ) {
	$s = stocksystem_test_sheet( $order );
	if ( ! $s ) {
		return;
	}

	$states = stocksystem_test_states();
	$facts  = array_filter(
		array(
			__( 'گرید', 'stocksystem' )       => $s['grade'],
			__( 'سلامت باتری', 'stocksystem' ) => '' !== $s['battery'] ? stocksystem_to_persian_digits( $s['battery'] ) . '٪' : '',
			__( 'سلامت هارد', 'stocksystem' )  => '' !== $s['disk'] ? stocksystem_to_persian_digits( $s['disk'] ) . '٪' : '',
		)
	);
	?>
	<section class="account-order-detail__card test-card">
		<div class="test-card__head">
			<span class="account-order-detail__section-title"><?php esc_html_e( 'نتیجهٔ تست فنی دستگاه', 'stocksystem' ); ?></span>
			<span class="test-card__badge"><?php echo esc_html( 'note' === $s['result'] ? __( 'تأیید با توضیح', 'stocksystem' ) : __( 'تأیید شد', 'stocksystem' ) ); ?></span>
		</div>
		<p class="account-order-detail__muted">
			<?php echo esc_html( sprintf( /* translators: %s: date */ __( 'تست‌شده در %s', 'stocksystem' ), stocksystem_jdate( 'j F Y', (int) $s['date'] ) ) ); ?>
			<?php if ( '' !== $s['serial'] ) : ?>
				· <?php esc_html_e( 'سریال', 'stocksystem' ); ?> <span class="ltr"><?php echo esc_html( $s['serial'] ); ?></span>
			<?php endif; ?>
		</p>
		<?php if ( $facts ) : ?>
			<div class="test-card__facts">
				<?php foreach ( $facts as $label => $value ) : ?>
					<span><small><?php echo esc_html( $label ); ?></small><b><?php echo esc_html( $value ); ?></b></span>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<ul class="test-card__checks">
			<?php foreach ( stocksystem_test_checks() as $key => $label ) : ?>
				<?php
				$c = $s['checks'][ $key ] ?? array( 's' => '', 'n' => '' );
				if ( '' === $c['s'] || 'na' === $c['s'] ) {
					continue;
				}
				?>
				<li class="is-<?php echo esc_attr( $c['s'] ); ?>">
					<span aria-hidden="true"><?php echo esc_html( $states[ $c['s'] ][1] ); ?></span>
					<?php echo esc_html( $label ); ?>
					<?php if ( '' !== $c['n'] ) : ?>
						<small>— <?php echo esc_html( $c['n'] ); ?></small>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ( '' !== $s['notes'] ) : ?>
			<p><?php echo esc_html( $s['notes'] ); ?></p>
		<?php endif; ?>
		<p class="account-order-detail__muted"><?php echo esc_html( stocksystem_display_policy_short() ); ?></p>
		<div class="test-card__actions">
			<a class="btn btn--outline" href="<?php echo esc_url( stocksystem_test_sheet_url( $order ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'مشاهده و چاپ برگهٔ تست', 'stocksystem' ); ?></a>
			<?php if ( '' !== $s['video'] ) : ?>
				<a class="btn btn--outline" href="<?php echo esc_url( $s['video'] ); ?>" target="_blank" rel="noopener nofollow"><?php esc_html_e( 'ویدیوی تست', 'stocksystem' ); ?></a>
			<?php endif; ?>
		</div>
	</section>
	<?php
}

/* -------------------------------------------------------------------------
 * The printable sheet
 * ---------------------------------------------------------------------- */

function stocksystem_maybe_print_test_sheet() {
	if ( empty( $_GET['ss_test_sheet'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}

	$order = wc_get_order( absint( $_GET['ss_test_sheet'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$ok    = $order && ( current_user_can( 'edit_shop_orders' ) || ( '' !== $key && hash_equals( $order->get_order_key(), $key ) ) );
	$s     = $ok ? stocksystem_test_sheet( $order ) : null;

	if ( ! $s ) {
		wp_die( esc_html__( 'برگهٔ تستی برای این سفارش پیدا نشد.', 'stocksystem' ), '', array( 'response' => 404 ) );
	}

	$states   = stocksystem_test_states();
	$custom   = function_exists( 'stocksystem_opt_image' ) ? stocksystem_opt_image( 'look', 'logo', 'full' ) : '';
	$logo     = $custom ? $custom : STOCKSYSTEM_URI . '/assets/images/logo-lockup-mono.webp';
	$warranty = (string) stocksystem_business( 'warranty_text' );
	$items    = array_map(
		function ( $item ) {
			return $item->get_name();
		},
		array_values( $order->get_items() )
	);

	nocache_headers();
	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?php echo esc_html( sprintf( /* translators: %s: order number */ __( 'برگهٔ تست سفارش %s', 'stocksystem' ), stocksystem_to_persian_digits( $order->get_order_number() ) ) ); ?></title>
<link rel="stylesheet" href="<?php echo esc_url( STOCKSYSTEM_URI . '/assets/css/fonts.css' ); ?>">
<style>
@page { size: A5 portrait; margin: 0; }
* { box-sizing: border-box; }
html, body { margin: 0; background: #e9eceb; color: #0b1f1e; font-family: 'Peyda', Tahoma, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.toolbar { position: sticky; top: 0; display: flex; gap: 8px; justify-content: center; padding: 12px; background: #04211f; }
.toolbar button { font: inherit; font-weight: 700; padding: 8px 16px; border-radius: 8px; border: 0; background: #0ebaaf; color: #fff; cursor: pointer; }
.sheet { width: 148mm; min-height: 210mm; margin: 16px auto; padding: 8mm 9mm; background: #fff; display: flex; flex-direction: column; gap: 3.2mm; box-shadow: 0 2px 12px rgba(0,0,0,.15); }
.head { display: flex; justify-content: space-between; align-items: center; padding-bottom: 3mm; border-bottom: .6mm solid #0b1f1e; }
.head img { height: 8.5mm; width: auto; }
.head .t { text-align: left; }
.head .t b { display: block; font-size: 13pt; font-weight: 800; }
.head .t span { font-size: 8.5pt; color: #4d6260; }
.meta { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5mm 5mm; font-size: 9pt; }
.meta div { display: flex; justify-content: space-between; gap: 2mm; border-bottom: .25mm dotted #b8c7c5; padding-bottom: 1mm; }
.meta span { color: #4d6260; }
.meta b { font-weight: 800; text-align: left; }
.device { font-size: 10pt; font-weight: 800; line-height: 1.6; }
table { width: 100%; border-collapse: collapse; font-size: 9pt; }
th { text-align: right; font-size: 8pt; color: #4d6260; font-weight: 700; padding: 1.2mm 1.5mm; border-bottom: .4mm solid #0b1f1e; }
td { padding: 1.5mm; border-bottom: .25mm solid #dfe6e5; vertical-align: top; }
td.s { width: 15mm; text-align: center; font-weight: 800; }
td.s i { display: inline-grid; place-items: center; width: 5mm; height: 5mm; border-radius: 50%; border: .35mm solid #0b1f1e; font-style: normal; font-size: 8pt; }
tr.is-issue td.s i { background: #0b1f1e; color: #fff; }
td small { color: #4d6260; }
.result { display: flex; align-items: center; justify-content: space-between; gap: 4mm; border: .5mm solid #0b1f1e; border-radius: 3mm; padding: 3mm 4mm; }
.result b { font-size: 12pt; font-weight: 800; }
.result span { font-size: 8.5pt; color: #4d6260; }
.notes { font-size: 9pt; line-height: 1.8; background: #f1f6f5; border-radius: 2.5mm; padding: 2.5mm 3.5mm; }
.sign { margin-top: auto; display: grid; grid-template-columns: 1fr 1fr; gap: 6mm; font-size: 8.5pt; color: #4d6260; }
.sign div { border-top: .3mm solid #0b1f1e; padding-top: 1.5mm; }
.foot { font-size: 8pt; line-height: 1.7; color: #4d6260; border-top: .3mm dashed #9aaead; padding-top: 2mm; }
@media print { html, body { background: #fff; } .toolbar { display: none; } .sheet { margin: 0; box-shadow: none; height: 210mm; overflow: hidden; } }
@media screen and (max-width: 600px) { .sheet { width: auto; margin: 10px; } }
</style>
</head>
<body>
<div class="toolbar"><button type="button" onclick="window.print()"><?php esc_html_e( '🖨 چاپ برگهٔ تست', 'stocksystem' ); ?></button></div>
<section class="sheet">
	<div class="head">
		<img src="<?php echo esc_url( $logo ); ?>" alt="">
		<div class="t">
			<b><?php esc_html_e( 'برگهٔ تست فنی دستگاه', 'stocksystem' ); ?></b>
			<span><?php echo esc_html( sprintf( /* translators: %s: order number */ __( 'سفارش %s', 'stocksystem' ), stocksystem_to_persian_digits( $order->get_order_number() ) ) ); ?></span>
		</div>
	</div>

	<div class="device"><?php echo esc_html( implode( '، ', $items ) ); ?></div>

	<div class="meta">
		<div><span><?php esc_html_e( 'تاریخ تست', 'stocksystem' ); ?></span><b><?php echo esc_html( stocksystem_jdate( 'j F Y', (int) $s['date'] ) ); ?></b></div>
		<div><span><?php esc_html_e( 'سریال', 'stocksystem' ); ?></span><b dir="ltr"><?php echo esc_html( '' !== $s['serial'] ? $s['serial'] : '—' ); ?></b></div>
		<div><span><?php esc_html_e( 'گرید ظاهری', 'stocksystem' ); ?></span><b><?php echo esc_html( '' !== $s['grade'] ? $s['grade'] : '—' ); ?></b></div>
		<div><span><?php esc_html_e( 'خریدار', 'stocksystem' ); ?></span><b><?php echo esc_html( trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ); ?></b></div>
		<div><span><?php esc_html_e( 'سلامت باتری', 'stocksystem' ); ?></span><b><?php echo esc_html( '' !== $s['battery'] ? stocksystem_to_persian_digits( $s['battery'] ) . '٪' : '—' ); ?></b></div>
		<div><span><?php esc_html_e( 'سلامت هارد', 'stocksystem' ); ?></span><b><?php echo esc_html( '' !== $s['disk'] ? stocksystem_to_persian_digits( $s['disk'] ) . '٪' : '—' ); ?></b></div>
	</div>

	<table>
		<thead><tr><th><?php esc_html_e( 'بخش', 'stocksystem' ); ?></th><th style="text-align:center"><?php esc_html_e( 'نتیجه', 'stocksystem' ); ?></th><th><?php esc_html_e( 'توضیح', 'stocksystem' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( stocksystem_test_checks() as $key => $label ) : ?>
				<?php
				$c = $s['checks'][ $key ] ?? array( 's' => '', 'n' => '' );
				if ( '' === $c['s'] ) {
					continue;
				}
				?>
				<tr class="is-<?php echo esc_attr( $c['s'] ); ?>">
					<td><?php echo esc_html( $label ); ?></td>
					<td class="s"><i><?php echo esc_html( $states[ $c['s'] ][1] ); ?></i></td>
					<td><small><?php echo esc_html( '' !== $c['n'] ? $c['n'] : ( 'na' === $c['s'] ? __( 'ندارد', 'stocksystem' ) : '' ) ); ?></small></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<div class="result">
		<b><?php echo esc_html( 'note' === $s['result'] ? __( 'نتیجه: تأیید با توضیح', 'stocksystem' ) : __( 'نتیجه: تأیید — سالم و آمادهٔ ارسال', 'stocksystem' ) ); ?></b>
		<span><?php echo esc_html( '' !== $s['tester'] ? sprintf( /* translators: %s: name */ __( 'تست‌کننده: %s', 'stocksystem' ), $s['tester'] ) : '' ); ?></span>
	</div>

	<?php if ( '' !== $s['notes'] ) : ?>
		<div class="notes"><?php echo esc_html( $s['notes'] ); ?></div>
	<?php endif; ?>

	<div class="sign">
		<div><?php esc_html_e( 'امضای تست‌کننده', 'stocksystem' ); ?></div>
		<div><?php esc_html_e( 'مهر فروشگاه', 'stocksystem' ); ?></div>
	</div>

	<div class="foot">
		<?php echo esc_html( stocksystem_display_policy_short() ); ?><br>
		<?php
		echo esc_html(
			sprintf(
				/* translators: %s: warranty text */
				__( 'این برگه را تا پایان دورهٔ گارانتی نگه دارید (%s از تاریخ تحویل). ایرادهای ثبت‌شده در این برگه مشمول گارانتی نیستند. درخواست گارانتی: حساب کاربری ← سفارش‌ها ← همین سفارش.', 'stocksystem' ),
				$warranty
			)
		);
		?>
	</div>
</section>
</body>
</html>
	<?php
	exit;
}
add_action( 'template_redirect', 'stocksystem_maybe_print_test_sheet', 0 );
