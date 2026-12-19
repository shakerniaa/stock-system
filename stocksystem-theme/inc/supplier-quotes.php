<?php
/**
 * Supplier price quotes: a running history — not just the latest number —
 * of what each supplier has offered for each product, so "who is cheapest
 * right now" is a query instead of something the owner has to remember.
 * Lives in its own table (an append-only log across every supplier and
 * product over time isn't a fit for postmeta).
 *
 * Surfaced in two places, both reading the same helper: the product edit
 * screen ("تامین‌کنندگان" tab, next to the add-ons/test-report tabs) and
 * the order edit screen (per line item — the moment the owner actually
 * needs to decide who to buy from).
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Table
 * ---------------------------------------------------------------------- */

function stocksystem_supplier_quotes_table() {
	global $wpdb;
	return $wpdb->prefix . 'stocksystem_supplier_quotes';
}

function stocksystem_create_supplier_quotes_table() {
	global $wpdb;

	$table_name      = stocksystem_supplier_quotes_table();
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table_name} (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		product_id BIGINT UNSIGNED NOT NULL,
		supplier_id BIGINT UNSIGNED NOT NULL,
		price BIGINT UNSIGNED NOT NULL,
		source VARCHAR(20) NOT NULL DEFAULT 'manual',
		note TEXT NULL,
		created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
		quoted_at DATETIME NOT NULL,
		PRIMARY KEY  (id),
		KEY product_id (product_id),
		KEY supplier_id (supplier_id)
	) {$charset_collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
}
add_action( 'after_switch_theme', 'stocksystem_create_supplier_quotes_table' );

// A theme zip uploaded over the active theme never fires after_switch_theme,
// so make sure the table exists on any admin request (dbDelta is idempotent).
function stocksystem_ensure_supplier_quotes_table() {
	if ( get_option( 'stocksystem_quotes_db_version' ) !== '1' ) {
		stocksystem_create_supplier_quotes_table();
		update_option( 'stocksystem_quotes_db_version', '1', false );
	}
}
add_action( 'admin_init', 'stocksystem_ensure_supplier_quotes_table' );

/* -------------------------------------------------------------------------
 * Read / write
 * ---------------------------------------------------------------------- */

function stocksystem_record_supplier_quote( $product_id, $supplier_id, $price, $source = 'manual', $note = '' ) {
	global $wpdb;

	return $wpdb->insert(
		stocksystem_supplier_quotes_table(),
		array(
			'product_id'  => absint( $product_id ),
			'supplier_id' => absint( $supplier_id ),
			'price'       => absint( $price ),
			'source'      => sanitize_key( $source ),
			'note'        => sanitize_text_field( $note ),
			'created_by'  => get_current_user_id(),
			'quoted_at'   => current_time( 'mysql' ),
		),
		array( '%d', '%d', '%d', '%s', '%s', '%d', '%s' )
	);
}

/**
 * One row per supplier for this product — each supplier's most recent
 * quote — sorted cheapest first. This is the "who do I buy from right
 * now" answer.
 */
function stocksystem_get_latest_quote_per_supplier( $product_id ) {
	global $wpdb;
	$table = stocksystem_supplier_quotes_table();

	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT q.*
			FROM {$table} q
			INNER JOIN (
				SELECT supplier_id, MAX(quoted_at) AS max_quoted_at
				FROM {$table}
				WHERE product_id = %d
				GROUP BY supplier_id
			) latest ON latest.supplier_id = q.supplier_id AND latest.max_quoted_at = q.quoted_at
			WHERE q.product_id = %d
			ORDER BY q.price ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is our own constant name.
			$product_id,
			$product_id
		)
	);

	return $rows ? $rows : array();
}

/** Full price history for a product, newest first (all suppliers). */
function stocksystem_get_supplier_quotes_for_product( $product_id ) {
	global $wpdb;
	$table = stocksystem_supplier_quotes_table();

	$rows = $wpdb->get_results(
		$wpdb->prepare( "SELECT * FROM {$table} WHERE product_id = %d ORDER BY quoted_at DESC", $product_id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is our own constant name.
	);

	return $rows ? $rows : array();
}


/* -------------------------------------------------------------------------
 * Which supplier to buy from: cheapest, unless a priority supplier is
 * within its tolerance of the cheapest price
 * ---------------------------------------------------------------------- */

/** The product a quote belongs to — a variation's quotes live on its parent. */
function stocksystem_quote_product_id( $product ) {
	return $product->get_parent_id() ? (int) $product->get_parent_id() : (int) $product->get_id();
}

/**
 * Pick the supplier to buy this product from.
 *
 * Each supplier may carry a "priority tolerance" (percent, 0 = none). A
 * priority supplier wins when its latest price is within that percent of the
 * cheapest latest price on offer; the cheapest of the qualifying ones wins.
 * Otherwise the cheapest supplier wins and `$result['note']` explains that a
 * priority supplier was too expensive.
 *
 * @return array|null { quote, cheapest, preferred (bool), note }
 */
function stocksystem_choose_supplier_quote( $product_id ) {
	$quotes = stocksystem_get_latest_quote_per_supplier( $product_id ); // cheapest first
	if ( ! $quotes ) {
		return null;
	}

	$cheapest = $quotes[0];
	$chosen   = $cheapest;
	$note     = '';
	$prefd    = false;
	$too_dear = array();

	foreach ( $quotes as $quote ) {
		$percent = (float) get_post_meta( $quote->supplier_id, '_priority_percent', true );
		if ( $percent <= 0 ) {
			continue;
		}
		if ( (float) $quote->price <= (float) $cheapest->price * ( 1 + $percent / 100 ) ) {
			$chosen = $quote; // quotes are price-sorted, so the first qualifying is the cheapest one.
			$prefd  = (int) $quote->supplier_id !== (int) $cheapest->supplier_id;
			$too_dear = array();
			break;
		}
		$too_dear[] = get_the_title( $quote->supplier_id );
	}

	if ( $too_dear ) {
		/* translators: %s: supplier names */
		$note = sprintf( __( 'قیمت %s از حد مجاز اولویت گران‌تر است؛ ارزان‌ترین انتخاب شد.', 'stocksystem' ), implode( '، ', $too_dear ) );
	} elseif ( $prefd ) {
		$note = __( 'تامین‌کنندهٔ اولویت‌دار، با اختلاف قیمت مجاز نسبت به ارزان‌ترین.', 'stocksystem' );
	}

	return array(
		'quote'     => $chosen,
		'cheapest'  => $cheapest,
		'preferred' => $prefd,
		'note'      => $note,
	);
}

/** Find (or create) a supplier by exact title; returns its post ID. */
function stocksystem_find_or_create_supplier( $title ) {
	$title = trim( (string) $title );
	if ( '' === $title ) {
		return 0;
	}
	$found = get_posts(
		array(
			'post_type'      => 'stocksystem_supplier',
			'post_status'    => 'any',
			'title'          => $title,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( $found ) {
		return (int) $found[0];
	}
	$id = wp_insert_post( array( 'post_type' => 'stocksystem_supplier', 'post_status' => 'publish', 'post_title' => $title ) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_active', '1' );
		return (int) $id;
	}
	return 0;
}

/** Record a quote only when it differs from that supplier's latest one. */
function stocksystem_record_supplier_quote_if_changed( $product_id, $supplier_id, $price, $source, $note = '' ) {
	foreach ( stocksystem_get_latest_quote_per_supplier( $product_id ) as $quote ) {
		if ( (int) $quote->supplier_id === (int) $supplier_id && (int) $quote->price === (int) $price ) {
			return false;
		}
	}
	return stocksystem_record_supplier_quote( $product_id, $supplier_id, $price, $source, $note );
}

/* -------------------------------------------------------------------------
 * Snapshot on the order line: who we planned to buy from, at what price
 * ---------------------------------------------------------------------- */

function stocksystem_snapshot_order_item_supplier( $item, $cart_item_key, $values, $order ) {
	$product = $item->get_product();
	if ( ! $product ) {
		return;
	}
	$choice = stocksystem_choose_supplier_quote( stocksystem_quote_product_id( $product ) );
	if ( ! $choice ) {
		return;
	}
	$item->add_meta_data( '_ss_supplier_id', (int) $choice['quote']->supplier_id, true );
	$item->add_meta_data( '_ss_supplier_name', get_the_title( $choice['quote']->supplier_id ), true );
	$item->add_meta_data( '_ss_supplier_price', (int) $choice['quote']->price, true );
	$item->add_meta_data( '_ss_supplier_quoted_at', $choice['quote']->quoted_at, true );
}
add_action( 'woocommerce_checkout_create_order_line_item', 'stocksystem_snapshot_order_item_supplier', 20, 4 );

/* -------------------------------------------------------------------------
 * Product list column: "خرید از"
 * ---------------------------------------------------------------------- */

function stocksystem_supplier_column( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'price' === $key ) {
			$out['ss_supplier'] = __( 'خرید از', 'stocksystem' );
		}
	}
	return $out;
}
add_filter( 'manage_edit-product_columns', 'stocksystem_supplier_column', 20 );

function stocksystem_supplier_column_value( $column, $post_id ) {
	if ( 'ss_supplier' !== $column ) {
		return;
	}
	$choice = stocksystem_choose_supplier_quote( $post_id );
	$also   = (string) get_post_meta( $post_id, '_ss_also_at', true );
	if ( ! $choice && '' === $also ) {
		echo '<span style="color:#999">—</span>';
		return;
	}
	if ( $choice ) {
		$q = $choice['quote'];
		printf(
			'<strong>%s</strong><br><span style="color:#666">%s — %s</span>',
			esc_html( get_the_title( $q->supplier_id ) ),
			esc_html( number_format_i18n( $q->price ) ),
			esc_html( mysql2date( 'Y/m/d', $q->quoted_at ) )
		);
	}
	if ( '' !== $also ) {
		printf( '<br><span style="color:#2271b1">%s %s</span>', esc_html__( 'استعلام هم بگیرید از:', 'stocksystem' ), esc_html( $also ) );
	}
}
add_action( 'manage_product_posts_custom_column', 'stocksystem_supplier_column_value', 10, 2 );

/* -------------------------------------------------------------------------
 * Product edit screen: "تامین‌کنندگان" tab
 * ---------------------------------------------------------------------- */

function stocksystem_supplier_quotes_product_tab( $tabs ) {
	$tabs['stocksystem_suppliers'] = array(
		'label'    => __( 'تامین‌کنندگان', 'stocksystem' ),
		'target'   => 'stocksystem_suppliers_data',
		'class'    => array( 'show_if_simple', 'show_if_variable' ),
		'priority' => 27,
	);
	return $tabs;
}
add_filter( 'woocommerce_product_data_tabs', 'stocksystem_supplier_quotes_product_tab' );

function stocksystem_supplier_quotes_product_panel() {
	global $post;
	$quotes    = stocksystem_get_latest_quote_per_supplier( $post->ID );
	$suppliers = stocksystem_active_suppliers();
	?>
	<div id="stocksystem_suppliers_data" class="panel woocommerce_options_panel">
		<div class="options_group" style="padding:12px">
			<?php if ( $quotes ) : ?>
				<table class="widefat striped" style="margin-bottom:12px">
					<thead>
						<tr>
							<th><?php esc_html_e( 'تامین‌کننده', 'stocksystem' ); ?></th>
							<th><?php esc_html_e( 'آخرین قیمت', 'stocksystem' ); ?></th>
							<th><?php esc_html_e( 'قیمت پیشنهادی فروش', 'stocksystem' ); ?></th>
							<th><?php esc_html_e( 'تاریخ', 'stocksystem' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $quotes as $quote ) : ?>
							<?php $suggested = stocksystem_suggested_price( $quote->supplier_id, $quote->price, $post->ID ); ?>
							<tr>
								<td><?php echo esc_html( get_the_title( $quote->supplier_id ) ); ?></td>
								<td><?php echo esc_html( number_format( $quote->price ) . ' ' . __( 'تومان', 'stocksystem' ) ); ?></td>
								<td><?php echo null === $suggested ? '—' : esc_html( number_format( $suggested ) . ' ' . __( 'تومان', 'stocksystem' ) ); ?></td>
								<td><?php echo esc_html( mysql2date( 'Y/m/d', $quote->quoted_at ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p><?php esc_html_e( 'هنوز قیمتی از هیچ تامین‌کننده‌ای برای این کالا ثبت نشده.', 'stocksystem' ); ?></p>
			<?php endif; ?>

			<p class="form-field">
				<label><?php esc_html_e( 'جاهای دیگر که این کالا را دارند (بدون قیمت)', 'stocksystem' ); ?></label>
				<input type="text" class="widefat" name="stocksystem_also_at" value="<?php echo esc_attr( (string) get_post_meta( $post->ID, '_ss_also_at', true ) ); ?>" placeholder="<?php esc_attr_e( 'مثلاً: کانال کامپیوتر کارا جنوب', 'stocksystem' ); ?>">
			</p>

			<?php if ( $suppliers ) : ?>
				<p style="font-weight:600"><?php esc_html_e( 'ثبت قیمت جدید', 'stocksystem' ); ?></p>
				<p class="form-field">
					<label><?php esc_html_e( 'تامین‌کننده', 'stocksystem' ); ?></label>
					<select name="stocksystem_new_quote[supplier_id]">
						<option value=""><?php esc_html_e( '— انتخاب کنید —', 'stocksystem' ); ?></option>
						<?php foreach ( $suppliers as $id => $title ) : ?>
							<option value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p class="form-field">
					<label><?php esc_html_e( 'قیمت (تومان)', 'stocksystem' ); ?></label>
					<input type="number" name="stocksystem_new_quote[price]" min="0" step="1000">
				</p>
				<p class="form-field">
					<label><?php esc_html_e( 'یادداشت', 'stocksystem' ); ?></label>
					<input type="text" class="widefat" name="stocksystem_new_quote[note]">
				</p>
				<p class="description"><?php esc_html_e( 'با ذخیرهٔ محصول، این قیمت هم ثبت می‌شود.', 'stocksystem' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( 'اول از «استوک سیستم ← تامین‌کنندگان» یک تامین‌کننده بسازید.', 'stocksystem' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
add_action( 'woocommerce_product_data_panels', 'stocksystem_supplier_quotes_product_panel' );

function stocksystem_save_also_at( $post_id ) {
	if ( isset( $_POST['stocksystem_also_at'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		update_post_meta( $post_id, '_ss_also_at', sanitize_text_field( wp_unslash( $_POST['stocksystem_also_at'] ) ) ); // phpcs:ignore
	}
}
add_action( 'woocommerce_process_product_meta', 'stocksystem_save_also_at' );

function stocksystem_save_new_supplier_quote( $post_id ) {
	if ( empty( $_POST['stocksystem_new_quote'] ) || ! is_array( $_POST['stocksystem_new_quote'] ) ) {
		return;
	}

	$raw = wp_unslash( $_POST['stocksystem_new_quote'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

	if ( empty( $raw['supplier_id'] ) || ! isset( $raw['price'] ) || '' === $raw['price'] ) {
		return;
	}

	stocksystem_record_supplier_quote(
		$post_id,
		absint( $raw['supplier_id'] ),
		absint( $raw['price'] ),
		'manual',
		isset( $raw['note'] ) ? sanitize_text_field( $raw['note'] ) : ''
	);
}
add_action( 'woocommerce_process_product_meta', 'stocksystem_save_new_supplier_quote' );

/* -------------------------------------------------------------------------
 * Order edit screen: cheapest supplier per line item
 * ---------------------------------------------------------------------- */

function stocksystem_supplier_quotes_add_order_meta_box() {
	// No wc_get_page_screen_id() in this WC version (verified against the
	// local install, WC 11.1.0) — Automattic\WooCommerce\Utilities\OrderUtil
	// is the real, documented HPOS-aware helper for this.
	add_meta_box(
		'stocksystem_order_suppliers',
		__( 'تامین‌کننده برای خرید', 'stocksystem' ),
		'stocksystem_supplier_quotes_order_box',
		\Automattic\WooCommerce\Utilities\OrderUtil::get_order_admin_screen(),
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'stocksystem_supplier_quotes_add_order_meta_box' );

/**
 * WordPress passes the $post object on the legacy post-based orders
 * screen, but WooCommerce passes the $order object directly on the HPOS
 * ("High-Performance Order Storage") screen — handle both.
 */
function stocksystem_supplier_quotes_order_box( $post_or_order ) {
	$order = ( $post_or_order instanceof WP_Post ) ? wc_get_order( $post_or_order->ID ) : $post_or_order;
	if ( ! $order ) {
		return;
	}

	foreach ( $order->get_items() as $item ) {
		$product = $item->get_product();
		if ( ! $product ) {
			continue;
		}

		$pid    = stocksystem_quote_product_id( $product );
		$quotes = stocksystem_get_latest_quote_per_supplier( $pid );
		$choice = stocksystem_choose_supplier_quote( $pid );
		$snap   = $item->get_meta( '_ss_supplier_name' );
		?>
		<p style="font-weight:600; margin-bottom:4px"><?php echo esc_html( $product->get_name() ); ?></p>
		<?php if ( $snap ) : ?>
			<p style="margin:0 0 6px; color:#1d2327">
				<?php
				printf(
					/* translators: 1: supplier, 2: price, 3: date */
					esc_html__( 'هنگام ثبت سفارش: خرید از %1$s — %2$s تومان (قیمت %3$s)', 'stocksystem' ),
					'<strong>' . esc_html( $snap ) . '</strong>',
					esc_html( number_format_i18n( (int) $item->get_meta( '_ss_supplier_price' ) ) ),
					esc_html( mysql2date( 'Y/m/d', $item->get_meta( '_ss_supplier_quoted_at' ) ) )
				);
				?>
			</p>
		<?php endif; ?>
		<?php if ( $choice && $choice['note'] ) : ?>
			<p style="margin:0 0 6px; color:#996800"><?php echo esc_html( $choice['note'] ); ?></p>
		<?php endif; ?>
		<?php if ( $quotes ) : ?>
			<table class="widefat striped" style="margin-bottom:16px">
				<thead>
					<tr>
						<th><?php esc_html_e( 'تامین‌کننده', 'stocksystem' ); ?></th>
						<th><?php esc_html_e( 'آخرین قیمت', 'stocksystem' ); ?></th>
						<th><?php esc_html_e( 'تاریخ', 'stocksystem' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $quotes as $i => $quote ) : ?>
						<?php $is_pick = $choice && (int) $choice['quote']->id === (int) $quote->id; ?>
						<tr<?php echo $is_pick ? ' style="font-weight:600"' : ''; ?>>
							<td><?php echo esc_html( get_the_title( $quote->supplier_id ) . ( $is_pick ? ' — ' . __( 'پیشنهاد خرید', 'stocksystem' ) : ( 0 === $i ? ' — ' . __( 'ارزان‌ترین', 'stocksystem' ) : '' ) ) ); ?></td>
							<td><?php echo esc_html( number_format( $quote->price ) . ' ' . __( 'تومان', 'stocksystem' ) ); ?></td>
							<td><?php echo esc_html( mysql2date( 'Y/m/d', $quote->quoted_at ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p style="margin-bottom:16px; color:#666"><?php esc_html_e( 'قیمتی از هیچ تامین‌کننده‌ای ثبت نشده.', 'stocksystem' ); ?></p>
		<?php endif; ?>
		<?php
	}
}

/** Give the "خرید از" column a sane width — WooCommerce squeezes unknown columns to a few pixels. */
function stocksystem_supplier_column_css() {
	$screen = get_current_screen();
	if ( $screen && 'edit-product' === $screen->id ) {
		echo '<style>.wp-list-table th.column-ss_supplier,.wp-list-table td.column-ss_supplier{width:170px;min-width:150px;white-space:normal;word-break:normal;overflow-wrap:normal}.wp-list-table td.column-ss_supplier strong{display:block}</style>';
	}
}
add_action( 'admin_head', 'stocksystem_supplier_column_css' );
