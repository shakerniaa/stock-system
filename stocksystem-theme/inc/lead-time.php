<?php
/**
 * Preparation & shipping time per product («زمان ارسال»).
 *
 * Every product is one of:
 *   ready   «آماده ارسال»        — 1–2 working days
 *   delayed «ارسال با تأخیر»      — 7–10 working days
 *   agreed  «زمان ارسال توافقی»   — set with the customer after the order
 *
 * The customer only ever sees the approximate time (product page, cart,
 * checkout, order page, emails) — never where the device comes from.
 * Admin: a select on the product («حمل و نقل» tab), a column + quick/bulk
 * edit + filter in the products list, and on orders the slowest item
 * decides the order's send-by date, shown in the «مرحلهٔ بعد» box and the
 * orders list.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const STOCKSYSTEM_LEAD_META = '_stocksystem_lead';

/* -------------------------------------------------------------------------
 * States and texts
 * ---------------------------------------------------------------------- */

function stocksystem_lead_states() {
	return array(
		'ready'   => __( 'آماده ارسال', 'stocksystem' ),
		'delayed' => __( 'ارسال با تأخیر', 'stocksystem' ),
		'agreed'  => __( 'زمان ارسال توافقی', 'stocksystem' ),
	);
}

function stocksystem_lead_admin_fields( $pages ) {
	if ( ! isset( $pages['payx'] ) ) {
		return $pages;
	}
	$pages['payx']['sections'][] = array(
		'title'  => __( 'زمان آماده‌سازی و ارسال محصولات', 'stocksystem' ),
		'help'   => __( 'وضعیت هر محصول را در صفحهٔ محصول (زبانهٔ «حمل و نقل») یا از لیست محصولات (ویرایش سریع/گروهی) تعیین کن. این متن‌ها به مشتری نشان داده می‌شوند؛ «حداکثر روز کاری» برای محاسبهٔ مهلت ارسال در پنل سفارش است.', 'stocksystem' ),
		'fields' => array(
			'lead_default'      => array(
				'type'    => 'select',
				'label'   => __( 'وضعیت پیش‌فرض محصولات', 'stocksystem' ),
				'options' => stocksystem_lead_states(),
				'default' => 'delayed',
			),
			'lead_ready_text'   => array(
				'type'    => 'text',
				'label'   => __( 'متن «آماده ارسال»', 'stocksystem' ),
				'default' => 'آماده‌سازی و ارسال ۱ تا ۲ روز کاری',
			),
			'lead_ready_days'   => array(
				'type'    => 'text',
				'label'   => __( 'آماده ارسال — حداکثر روز کاری', 'stocksystem' ),
				'default' => '2',
			),
			'lead_delayed_text' => array(
				'type'    => 'text',
				'label'   => __( 'متن «ارسال با تأخیر»', 'stocksystem' ),
				'default' => 'آماده‌سازی و ارسال ۷ تا ۱۰ روز کاری',
			),
			'lead_delayed_days' => array(
				'type'    => 'text',
				'label'   => __( 'ارسال با تأخیر — حداکثر روز کاری', 'stocksystem' ),
				'default' => '10',
			),
			'lead_agreed_text'  => array(
				'type'    => 'text',
				'label'   => __( 'متن «زمان ارسال توافقی»', 'stocksystem' ),
				'default' => 'زمان ارسال پس از ثبت سفارش با شما هماهنگ می‌شود',
			),
		),
	);
	return $pages;
}
add_filter( 'stocksystem_admin_pages', 'stocksystem_lead_admin_fields', 34 );

function stocksystem_lead_text( $state ) {
	$defaults = array(
		'ready'   => 'آماده‌سازی و ارسال ۱ تا ۲ روز کاری',
		'delayed' => 'آماده‌سازی و ارسال ۷ تا ۱۰ روز کاری',
		'agreed'  => 'زمان ارسال پس از ثبت سفارش با شما هماهنگ می‌شود',
	);
	$state = isset( $defaults[ $state ] ) ? $state : 'ready';
	$text  = trim( (string) stocksystem_opt( 'payx', 'lead_' . $state . '_text' ) );
	return '' !== $text ? $text : $defaults[ $state ];
}

/** Max working days for a state (0 for «توافقی»). */
function stocksystem_lead_days( $state ) {
	if ( 'agreed' === $state ) {
		return 0;
	}
	$defaults = array( 'ready' => 2, 'delayed' => 10 );
	$state    = isset( $defaults[ $state ] ) ? $state : 'ready';
	$raw      = (int) stocksystem_to_latin_digits( (string) stocksystem_opt( 'payx', 'lead_' . $state . '_days' ) );
	return $raw > 0 ? $raw : $defaults[ $state ];
}

/** State of a product; variations follow their parent. */
function stocksystem_product_lead( $product ) {
	$product = $product instanceof WC_Product ? $product : wc_get_product( $product );
	if ( ! $product ) {
		return stocksystem_lead_default();
	}
	$id    = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	$state = (string) get_post_meta( $id, STOCKSYSTEM_LEAD_META, true );
	return isset( stocksystem_lead_states()[ $state ] ) ? $state : stocksystem_lead_default();
}

/** State of products nobody has set yet («ارسال با تأخیر» unless changed). */
function stocksystem_lead_default() {
	$state = (string) stocksystem_opt( 'payx', 'lead_default' );
	return isset( stocksystem_lead_states()[ $state ] ) ? $state : 'delayed';
}

/** Slowest of several states. */
function stocksystem_lead_worst( array $states ) {
	$rank  = array( 'ready' => 0, 'delayed' => 1, 'agreed' => 2 );
	$worst = 'ready';
	foreach ( $states as $state ) {
		if ( isset( $rank[ $state ] ) && $rank[ $state ] > $rank[ $worst ] ) {
			$worst = $state;
		}
	}
	return $worst;
}

/* -------------------------------------------------------------------------
 * Customer side
 * ---------------------------------------------------------------------- */

function stocksystem_render_lead_time( WC_Product $product ) {
	$state = stocksystem_product_lead( $product );
	printf(
		'<p class="buy-box__lead buy-box__lead--%1$s"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg><span>%2$s</span></p>',
		esc_attr( $state ),
		esc_html( stocksystem_lead_text( $state ) )
	);
}

/** Cart and checkout: one line per item. */
function stocksystem_lead_cart_item_data( $data, $cart_item ) {
	if ( ! empty( $cart_item['data'] ) && $cart_item['data'] instanceof WC_Product ) {
		$data[] = array(
			'key'     => __( 'زمان ارسال', 'stocksystem' ),
			'value'   => stocksystem_lead_text( stocksystem_product_lead( $cart_item['data'] ) ),
			'display' => '',
		);
	}
	return $data;
}
add_filter( 'woocommerce_get_item_data', 'stocksystem_lead_cart_item_data', 20, 2 );

/** Checkout summary (its own template doesn't list item data). */
function stocksystem_lead_checkout_summary() {
	if ( ! WC()->cart ) {
		return;
	}
	$states = array();
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( ! empty( $item['data'] ) ) {
			$states[] = stocksystem_product_lead( $item['data'] );
		}
	}
	if ( ! $states ) {
		return;
	}
	printf(
		'<p class="checkout-lead"><b>%s</b> %s</p>',
		esc_html__( 'زمان تقریبی ارسال:', 'stocksystem' ),
		esc_html( stocksystem_lead_text( stocksystem_lead_worst( $states ) ) )
	);
}
add_action( 'woocommerce_review_order_after_cart_contents', 'stocksystem_lead_checkout_summary' );

/** Kept on the order line (visible to the customer) and on the order. */
function stocksystem_lead_order_line_item( $item, $cart_item_key, $values ) {
	if ( ! empty( $values['data'] ) && $values['data'] instanceof WC_Product ) {
		$state = stocksystem_product_lead( $values['data'] );
		$item->add_meta_data( STOCKSYSTEM_LEAD_META, $state, true );
		$item->add_meta_data( __( 'زمان ارسال', 'stocksystem' ), stocksystem_lead_text( $state ), true );
	}
}
add_action( 'woocommerce_checkout_create_order_line_item', 'stocksystem_lead_order_line_item', 10, 3 );

function stocksystem_lead_order_created( $order ) {
	$states = array();
	foreach ( $order->get_items() as $item ) {
		$states[] = (string) $item->get_meta( STOCKSYSTEM_LEAD_META );
	}
	$order->update_meta_data( STOCKSYSTEM_LEAD_META, stocksystem_lead_worst( $states ) );
}
add_action( 'woocommerce_checkout_create_order', 'stocksystem_lead_order_created', 20 );

/** Google: handling time follows the product's state. */
function stocksystem_lead_schema( $policies ) {
	$product = is_singular( 'product' ) ? wc_get_product( get_queried_object_id() ) : null;
	if ( ! $product || empty( $policies['shippingDetails']['deliveryTime']['handlingTime'] ) ) {
		return $policies;
	}
	$state = stocksystem_product_lead( $product );
	if ( 'agreed' === $state ) {
		unset( $policies['shippingDetails']['deliveryTime']['handlingTime'] );
	} elseif ( 'delayed' === $state ) {
		$policies['shippingDetails']['deliveryTime']['handlingTime']['minValue'] = 7;
		$policies['shippingDetails']['deliveryTime']['handlingTime']['maxValue'] = stocksystem_lead_days( 'delayed' );
	} else {
		$policies['shippingDetails']['deliveryTime']['handlingTime']['maxValue'] = stocksystem_lead_days( 'ready' );
	}
	return $policies;
}
add_filter( 'stocksystem_schema_offer_policies', 'stocksystem_lead_schema' );

/* -------------------------------------------------------------------------
 * Order: send-by date
 * ---------------------------------------------------------------------- */

function stocksystem_order_lead( WC_Order $order ) {
	$state = (string) $order->get_meta( STOCKSYSTEM_LEAD_META );
	if ( ! isset( stocksystem_lead_states()[ $state ] ) ) {
		$states = array();
		foreach ( $order->get_items() as $item ) {
			$meta     = (string) $item->get_meta( STOCKSYSTEM_LEAD_META );
			$states[] = '' !== $meta ? $meta : stocksystem_product_lead( $item->get_product() );
		}
		$state = stocksystem_lead_worst( $states );
	}
	return $state;
}

/** Latest day to hand it to the carrier, from payment (or order) date; 0 if «توافقی». */
function stocksystem_order_send_by( WC_Order $order ) {
	$state = stocksystem_order_lead( $order );
	$days  = stocksystem_lead_days( $state );
	if ( ! $days ) {
		return 0;
	}
	$start = $order->get_date_paid() ? $order->get_date_paid() : $order->get_date_created();
	if ( ! $start || ! function_exists( 'stocksystem_add_workdays' ) ) {
		return 0;
	}
	return stocksystem_add_workdays( $start->getTimestamp(), $days );
}

/** One line for the «مرحلهٔ بعد» box and the orders list. */
function stocksystem_order_lead_summary( WC_Order $order, $short = false ) {
	$state  = stocksystem_order_lead( $order );
	$states = stocksystem_lead_states();
	$agreed = trim( (string) $order->get_meta( '_stocksystem_agreed_ship' ) );

	if ( 'agreed' === $state ) {
		return '' !== $agreed
			? sprintf( /* translators: %s: agreed date */ __( 'توافقی: %s', 'stocksystem' ), $agreed )
			: __( 'توافقی — با مشتری هماهنگ کن', 'stocksystem' );
	}
	$by = stocksystem_order_send_by( $order );
	if ( ! $by ) {
		return $states[ $state ];
	}
	return sprintf(
		/* translators: 1: state, 2: date */
		$short ? __( '%1$s · تا %2$s', 'stocksystem' ) : __( '%1$s — ارسال تا %2$s', 'stocksystem' ),
		$states[ $state ],
		stocksystem_to_persian_digits( stocksystem_jalali_format( 'l j F', $by ) )
	);
}

function stocksystem_order_lead_overdue( WC_Order $order ) {
	if ( ! $order->has_status( array( 'processing', 'qc-packing' ) ) ) {
		return false;
	}
	$by = stocksystem_order_send_by( $order );
	return $by && time() > $by;
}

/** Box content, called from the «مرحلهٔ بعد» box while preparing. */
function stocksystem_render_order_lead_box( WC_Order $order ) {
	$state = stocksystem_order_lead( $order );
	$color = stocksystem_order_lead_overdue( $order ) ? '#b32d2e' : ( 'ready' === $state ? '#0a6b64' : '#996800' );
	echo '<p style="margin:0 0 10px;padding:6px 8px;border-radius:4px;background:#f6f7f7;color:' . esc_attr( $color ) . '">⏱ ' . esc_html( stocksystem_order_lead_summary( $order ) );
	if ( stocksystem_order_lead_overdue( $order ) ) {
		echo ' — <b>' . esc_html__( 'از مهلت گذشته!', 'stocksystem' ) . '</b>';
	}
	echo '</p>';
	if ( 'agreed' === $state ) {
		printf(
			'<p style="margin:0 0 10px"><label for="ss-agreed-ship">%s</label><input type="text" id="ss-agreed-ship" name="stocksystem_agreed_ship" value="%s" placeholder="%s" style="width:100%%"></p>',
			esc_html__( 'زمان ارسال توافق‌شده (به مشتری نشان داده می‌شود)', 'stocksystem' ),
			esc_attr( (string) $order->get_meta( '_stocksystem_agreed_ship' ) ),
			esc_attr__( 'مثلاً: تا شنبه ۲۰ دی', 'stocksystem' )
		);
	}
}

function stocksystem_save_agreed_ship( $order_id ) {
	if ( ! isset( $_POST['stocksystem_agreed_ship'] ) || ! current_user_can( 'edit_shop_orders' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$new = sanitize_text_field( wp_unslash( $_POST['stocksystem_agreed_ship'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$old = (string) $order->get_meta( '_stocksystem_agreed_ship' );
	if ( $new !== $old ) {
		$order->update_meta_data( '_stocksystem_agreed_ship', $new );
		$order->save_meta_data();
		if ( '' !== $new ) {
			$order->add_order_note( sprintf( /* translators: %s: agreed time */ __( 'زمان ارسال توافق‌شده: %s', 'stocksystem' ), $new ), 0, true );
		}
	}
}
add_action( 'woocommerce_process_shop_order_meta', 'stocksystem_save_agreed_ship', 35 );

/** Customer order page: the agreed time under the timeline. */
function stocksystem_lead_timeline_line( WC_Order $order ) {
	if ( ! $order->has_status( array( 'processing', 'qc-packing', 'on-hold', 'pending' ) ) ) {
		return;
	}
	$agreed = trim( (string) $order->get_meta( '_stocksystem_agreed_ship' ) );
	$state  = stocksystem_order_lead( $order );
	$text   = 'agreed' === $state && '' !== $agreed
		? sprintf( /* translators: %s: agreed time */ __( 'زمان ارسال: %s', 'stocksystem' ), $agreed )
		: stocksystem_lead_text( $state );
	echo '<p class="order-timeline__shipment">⏱ ' . esc_html( $text ) . '</p>';
}
add_action( 'stocksystem_order_timeline_after', 'stocksystem_lead_timeline_line', 5 );

/** Orders list column. */
function stocksystem_lead_order_column( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'order_status' === $key ) {
			$out['ss_lead'] = __( 'مهلت ارسال', 'stocksystem' );
		}
	}
	return $out;
}
add_filter( 'manage_woocommerce_page_wc-orders_columns', 'stocksystem_lead_order_column', 30 );
add_filter( 'manage_edit-shop_order_columns', 'stocksystem_lead_order_column', 30 );

function stocksystem_lead_order_column_value( $column, $order ) {
	if ( 'ss_lead' !== $column ) {
		return;
	}
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
	if ( ! $order || ! $order->has_status( array( 'pending', 'on-hold', 'processing', 'qc-packing' ) ) ) {
		echo '—';
		return;
	}
	$late = stocksystem_order_lead_overdue( $order );
	printf(
		'<span style="color:%s">%s</span>',
		esc_attr( $late ? '#b32d2e' : ( 'ready' === stocksystem_order_lead( $order ) ? '#0a6b64' : '#996800' ) ),
		esc_html( ( $late ? '⚠ ' : '' ) . stocksystem_order_lead_summary( $order, true ) )
	);
}
add_action( 'manage_woocommerce_page_wc-orders_custom_column', 'stocksystem_lead_order_column_value', 10, 2 );
add_action( 'manage_shop_order_posts_custom_column', 'stocksystem_lead_order_column_value', 10, 2 );

/* -------------------------------------------------------------------------
 * Products: field, list column, quick/bulk edit, filter
 * ---------------------------------------------------------------------- */

function stocksystem_lead_product_field() {
	global $product_object;
	$value = $product_object ? stocksystem_product_lead( $product_object ) : stocksystem_lead_default();
	echo '<div class="options_group">';
	woocommerce_wp_select(
		array(
			'id'          => 'stocksystem_lead',
			'label'       => __( 'زمان ارسال', 'stocksystem' ),
			'options'     => stocksystem_lead_states(),
			'value'       => $value,
			'desc_tip'    => true,
			'description' => __( 'به مشتری فقط زمان تقریبی نشان داده می‌شود (متن‌ها در «پرداخت بانکی»).', 'stocksystem' ),
		)
	);
	echo '</div>';
}
add_action( 'woocommerce_product_options_shipping', 'stocksystem_lead_product_field' );

function stocksystem_lead_save_value( $product_id, $raw ) {
	$state = sanitize_key( (string) $raw );
	if ( isset( stocksystem_lead_states()[ $state ] ) ) {
		update_post_meta( $product_id, STOCKSYSTEM_LEAD_META, $state );
	}
}

function stocksystem_lead_product_save( $product ) {
	if ( isset( $_POST['stocksystem_lead'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		stocksystem_lead_save_value( $product->get_id(), wp_unslash( $_POST['stocksystem_lead'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}
}
add_action( 'woocommerce_admin_process_product_object', 'stocksystem_lead_product_save' );

function stocksystem_lead_product_column( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'is_in_stock' === $key ) {
			$out['ss_lead'] = __( 'زمان ارسال', 'stocksystem' );
		}
	}
	if ( ! isset( $out['ss_lead'] ) ) {
		$out['ss_lead'] = __( 'زمان ارسال', 'stocksystem' );
	}
	return $out;
}
add_filter( 'manage_edit-product_columns', 'stocksystem_lead_product_column', 30 );

function stocksystem_lead_product_column_value( $column, $post_id ) {
	if ( 'ss_lead' !== $column ) {
		return;
	}
	$state  = stocksystem_product_lead( $post_id );
	$colors = array( 'ready' => '#0a6b64', 'delayed' => '#996800', 'agreed' => '#3858e9' );
	printf(
		'<span class="ss-lead" data-lead="%1$s" style="color:%2$s">%3$s</span>',
		esc_attr( $state ),
		esc_attr( $colors[ $state ] ),
		esc_html( stocksystem_lead_states()[ $state ] )
	);
}
add_action( 'manage_product_posts_custom_column', 'stocksystem_lead_product_column_value', 10, 2 );

function stocksystem_lead_edit_select( $with_no_change ) {
	?>
	<label class="alignleft">
		<span class="title"><?php esc_html_e( 'زمان ارسال', 'stocksystem' ); ?></span>
		<span class="input-text-wrap">
			<select class="ss-lead-select" name="stocksystem_lead">
				<?php if ( $with_no_change ) : ?>
					<option value=""><?php esc_html_e( '— بدون تغییر —', 'stocksystem' ); ?></option>
				<?php endif; ?>
				<?php foreach ( stocksystem_lead_states() as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</span>
	</label>
	<?php
}
add_action( 'woocommerce_product_quick_edit_end', function () { stocksystem_lead_edit_select( false ); } );
add_action( 'woocommerce_product_bulk_edit_end', function () { stocksystem_lead_edit_select( true ); } );

function stocksystem_lead_quick_bulk_save( $product ) {
	if ( ! empty( $_REQUEST['stocksystem_lead'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		stocksystem_lead_save_value( $product->get_id(), wp_unslash( $_REQUEST['stocksystem_lead'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}
}
add_action( 'woocommerce_product_quick_edit_save', 'stocksystem_lead_quick_bulk_save' );
add_action( 'woocommerce_product_bulk_edit_save', 'stocksystem_lead_quick_bulk_save' );

/** Quick edit opens with the product's current value. */
function stocksystem_lead_quick_edit_js() {
	$screen = get_current_screen();
	if ( ! $screen || 'edit-product' !== $screen->id ) {
		return;
	}
	?>
	<script>
	jQuery(function ($) {
		$('#the-list').on('click', '.editinline', function () {
			var id = $(this).closest('tr').attr('id').replace('post-', '');
			var lead = $('#post-' + id + ' .ss-lead').data('lead') || '<?php echo esc_js( stocksystem_lead_default() ); ?>';
			setTimeout(function () { $('#edit-' + id + ' .ss-lead-select').val(lead); }, 50);
		});
	});
	</script>
	<?php
}
add_action( 'admin_footer-edit.php', 'stocksystem_lead_quick_edit_js' );

/** Filter the products list by state. */
function stocksystem_lead_product_filter( $post_type ) {
	if ( 'product' !== $post_type ) {
		return;
	}
	$current = isset( $_GET['ss_lead'] ) ? sanitize_key( wp_unslash( $_GET['ss_lead'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	echo '<select name="ss_lead"><option value="">' . esc_html__( 'همهٔ زمان‌های ارسال', 'stocksystem' ) . '</option>';
	foreach ( stocksystem_lead_states() as $key => $label ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $current, $key, false ), esc_html( $label ) );
	}
	echo '</select>';
}
add_action( 'restrict_manage_posts', 'stocksystem_lead_product_filter', 30 );

function stocksystem_lead_product_filter_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'product' !== $query->get( 'post_type' ) || empty( $_GET['ss_lead'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$state = sanitize_key( wp_unslash( $_GET['ss_lead'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$meta  = (array) $query->get( 'meta_query' );
	if ( stocksystem_lead_default() === $state ) {
		$meta[] = array(
			'relation' => 'OR',
			array( 'key' => STOCKSYSTEM_LEAD_META, 'compare' => 'NOT EXISTS' ),
			array( 'key' => STOCKSYSTEM_LEAD_META, 'value' => $state ),
		);
	} else {
		$meta[] = array( 'key' => STOCKSYSTEM_LEAD_META, 'value' => $state );
	}
	$query->set( 'meta_query', $meta );
}
add_action( 'pre_get_posts', 'stocksystem_lead_product_filter_query' );
