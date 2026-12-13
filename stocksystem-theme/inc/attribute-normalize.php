<?php
/**
 * One spelling per attribute value.
 *
 * Product imports wrote the same value several ways («۸ گیگابایت» and
 * «8GB», «نسل 5» and «نسل ۵», «Intel Core i5 - نسل 10» and «Intel Core i5
 * نسل ۱۰»), so the shop filters listed duplicates.
 *
 *  - stocksystem_attr_canonical_name() is the one rule for how a value is
 *    written. New terms go through it (pre_insert_term) and the bundle
 *    importer matches existing terms by it, so duplicates stop appearing.
 *  - «محصولات ← یکسان‌سازی ویژگی‌ها» shows what's off in the existing data
 *    and, on request, renames terms and merges duplicates into one term
 *    (products, variations and default selections are moved over; slugs
 *    of the kept term don't change, so links keep working).
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** «۱۲» from 12, keeping any non-digits. */
function stocksystem_attr_fa( $value ) {
	return stocksystem_to_persian_digits( (string) $value );
}

/**
 * How a value of $taxonomy should be written.
 */
function stocksystem_attr_canonical_name( $taxonomy, $name ) {
	$name = html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' );
	$name = trim( preg_replace( '/\s+/u', ' ', $name ) );
	if ( '' === $name ) {
		return $name;
	}
	$latin = stocksystem_to_latin_digits( $name );
	$tax   = (string) $taxonomy;

	switch ( $tax ) {
		case 'pa_ram':
			if ( preg_match( '/^(\d+)\s*(?:GB|G|گیگ|گیگابایت)$/iu', $latin, $m ) ) {
				return stocksystem_attr_fa( $m[1] ) . ' گیگابایت';
			}
			break;

		case 'pa_ram-upgrade':
			if ( preg_match( '/^تا\s*(\d+)\s*(?:GB|گیگابایت)$/iu', $latin, $m ) ) {
				return 'تا ' . stocksystem_attr_fa( $m[1] ) . ' گیگابایت';
			}
			break;

		case 'pa_cpu-gen':
			if ( preg_match( '/^(?:Ryzen\s*)?(\d{4})$/iu', $latin, $m ) ) {
				return 'Ryzen ' . $m[1];
			}
			break;

		case 'pa_cpu':
			// «Intel Core i5 - نسل 10» → «Intel Core i5 نسل ۱۰».
			$name = preg_replace( '/\s*[-–—]\s*(?=نسل)/u', ' ', $name );
			break;

		case 'pa_ram-form':
			$name = preg_replace( '/^SODIMM\b/i', 'SO-DIMM', $name );
			break;

		case 'pa_wireless':
			$name = preg_replace( '/\bWiFi\b/i', 'Wi-Fi', $name );
			$name = preg_replace( '/\bBlue[Tt]ooth\b|بلوتوث/u', 'Bluetooth', $name );
			// Version numbers next to Latin words stay Latin: «Bluetooth 4.2».
			$name = preg_replace_callback(
				'/(Bluetooth|Wi-Fi)\s*([۰-۹0-9]+(?:[٫.][۰-۹0-9]+)?)/u',
				function ( $m ) {
					return $m[1] . ' ' . str_replace( '٫', '.', stocksystem_to_latin_digits( $m[2] ) );
				},
				$name
			);
			return $name;
	}

	// «نسل 10» → «نسل ۱۰» wherever it appears.
	$name = preg_replace_callback(
		'/نسل\s*([0-9۰-۹]+)/u',
		function ( $m ) {
			return 'نسل ' . stocksystem_attr_fa( $m[1] );
		},
		$name
	);

	// A value with no Latin letters is Persian text: Persian digits and
	// the Persian decimal sign («۱٫۴ کیلوگرم», «۳۲ گیگابایت»).
	if ( ! preg_match( '/[A-Za-z]/', $name ) && preg_match( '/[\x{0600}-\x{06FF}]/u', $name ) ) {
		$name = preg_replace( '/(?<=[0-9۰-۹])[.٫](?=[0-9۰-۹])/u', '٫', $name );
		$name = stocksystem_attr_fa( $name );
	}

	return $name;
}

/** New attribute terms are written the canonical way. */
function stocksystem_attr_pre_insert_term( $term, $taxonomy ) {
	if ( is_string( $term ) && 0 === strpos( (string) $taxonomy, 'pa_' ) ) {
		return stocksystem_attr_canonical_name( $taxonomy, $term );
	}
	return $term;
}
add_filter( 'pre_insert_term', 'stocksystem_attr_pre_insert_term', 10, 2 );

/** Existing term whose canonical name matches $name, or null. */
function stocksystem_attr_find_equivalent( $taxonomy, $name ) {
	$wanted = stocksystem_attr_canonical_name( $taxonomy, $name );
	$terms  = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
		)
	);
	foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
		if ( stocksystem_attr_canonical_name( $taxonomy, $term->name ) === $wanted ) {
			return $term;
		}
	}
	return null;
}

/* -------------------------------------------------------------------------
 * Cleanup of existing data
 * ---------------------------------------------------------------------- */

/**
 * What would change: list of
 * [ taxonomy, label, keep (WP_Term), rename_to (string|''), merge (WP_Term[]) ].
 */
function stocksystem_attr_cleanup_plan() {
	$plan = array();
	foreach ( wc_get_attribute_taxonomies() as $attr ) {
		$taxonomy = wc_attribute_taxonomy_name( $attr->attribute_name );
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) ) {
			continue;
		}

		$groups = array();
		foreach ( $terms as $term ) {
			$groups[ stocksystem_attr_canonical_name( $taxonomy, $term->name ) ][] = $term;
		}

		foreach ( $groups as $canonical => $group ) {
			$canonical = (string) $canonical; // Numeric keys come back as int.
			// Keep the term already spelled right, else the most used one.
			usort(
				$group,
				function ( $a, $b ) use ( $canonical ) {
					$ra = html_entity_decode( $a->name, ENT_QUOTES, 'UTF-8' ) === $canonical ? 1 : 0;
					$rb = html_entity_decode( $b->name, ENT_QUOTES, 'UTF-8' ) === $canonical ? 1 : 0;
					return $rb <=> $ra ?: $b->count <=> $a->count;
				}
			);
			$keep   = array_shift( $group );
			$rename = html_entity_decode( $keep->name, ENT_QUOTES, 'UTF-8' ) !== $canonical ? (string) $canonical : '';
			if ( '' === $rename && ! $group ) {
				continue;
			}
			$plan[] = array(
				'taxonomy' => $taxonomy,
				'label'    => $attr->attribute_label,
				'keep'     => $keep,
				'rename'   => $rename,
				'merge'    => $group,
			);
		}
	}
	return $plan;
}

/** Moves everything from $from to $to, then deletes $from. Returns products touched. */
function stocksystem_attr_merge_term( WP_Term $from, WP_Term $to ) {
	global $wpdb;
	$taxonomy = $from->taxonomy;
	$touched  = array();

	$objects = get_objects_in_term( $from->term_id, $taxonomy );
	foreach ( is_wp_error( $objects ) ? array() : $objects as $object_id ) {
		wp_add_object_terms( (int) $object_id, array( (int) $to->term_id ), $taxonomy );
		wp_remove_object_terms( (int) $object_id, array( (int) $from->term_id ), $taxonomy );
		$touched[ (int) $object_id ] = true;
	}

	// Variations store the slug of the chosen value.
	$meta_key = 'attribute_' . $taxonomy;
	$rows     = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s", $meta_key, $from->slug ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	foreach ( $rows as $variation_id ) {
		update_post_meta( (int) $variation_id, $meta_key, $to->slug );
		$parent = (int) wp_get_post_parent_id( (int) $variation_id );
		if ( $parent ) {
			$touched[ $parent ] = true;
		}
	}

	// Past order lines keep the chosen value's slug; point them at the kept term.
	// (WooCommerce stores them URL-decoded: «۸-گیگابایت», not «%db%b8-…».)
	$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}woocommerce_order_itemmeta SET meta_value = %s WHERE meta_key = %s AND meta_value IN ( %s, %s )", rawurldecode( $to->slug ), $taxonomy, $from->slug, rawurldecode( $from->slug ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

	// Default selections of variable products.
	foreach ( array_keys( $touched ) as $product_id ) {
		$defaults = get_post_meta( $product_id, '_default_attributes', true );
		if ( is_array( $defaults ) && isset( $defaults[ $taxonomy ] ) && $defaults[ $taxonomy ] === $from->slug ) {
			$defaults[ $taxonomy ] = $to->slug;
			update_post_meta( $product_id, '_default_attributes', $defaults );
		}
	}

	wp_delete_term( $from->term_id, $taxonomy );
	return array_keys( $touched );
}

function stocksystem_attr_cleanup_apply() {
	$touched = array();
	$done    = 0;
	foreach ( stocksystem_attr_cleanup_plan() as $row ) {
		foreach ( $row['merge'] as $dupe ) {
			$touched = array_merge( $touched, stocksystem_attr_merge_term( $dupe, $row['keep'] ) );
			++$done;
		}
		if ( '' !== $row['rename'] ) {
			// Name only; the slug stays so filter links and URLs keep working.
			wp_update_term( $row['keep']->term_id, $row['taxonomy'], array( 'name' => $row['rename'] ) );
			++$done;
		}
	}

	// Re-save touched products so WooCommerce's lookup tables and caches follow.
	foreach ( array_unique( $touched ) as $product_id ) {
		$product = wc_get_product( $product_id );
		if ( $product ) {
			if ( $product->is_type( 'variable' ) ) {
				foreach ( $product->get_children() as $child_id ) {
					wc_delete_product_transients( $child_id );
				}
			}
			$product->save();
		}
	}
	return $done;
}

/* -------------------------------------------------------------------------
 * Admin page: Products → یکسان‌سازی ویژگی‌ها
 * ---------------------------------------------------------------------- */

function stocksystem_attr_cleanup_menu() {
	add_submenu_page(
		'edit.php?post_type=product',
		__( 'یکسان‌سازی ویژگی‌ها', 'stocksystem' ),
		__( 'یکسان‌سازی ویژگی‌ها', 'stocksystem' ),
		'manage_woocommerce',
		'stocksystem-attr-cleanup',
		'stocksystem_attr_cleanup_page'
	);
}
add_action( 'admin_menu', 'stocksystem_attr_cleanup_menu', 60 );

function stocksystem_attr_cleanup_page() {
	$plan = stocksystem_attr_cleanup_plan();
	$done = isset( $_GET['done'] ) ? absint( $_GET['done'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'یکسان‌سازی ویژگی‌ها', 'stocksystem' ); ?></h1>
		<p><?php esc_html_e( 'مقدارهایی که یک چیز را چند جور نوشته‌اند (مثل «8GB» و «۸ گیگابایت») یکی می‌شوند و عددهای متن فارسی فارسی می‌شوند. محصولات و تنوع‌ها خودکار به مقدار درست منتقل می‌شوند. از این به بعد مقدارهای جدید هم خودکار به همین شکل نوشته می‌شوند.', 'stocksystem' ); ?></p>
		<?php if ( null !== $done ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( sprintf( /* translators: %s: count */ __( '%s تغییر انجام شد.', 'stocksystem' ), stocksystem_to_persian_digits( $done ) ) ); ?></p></div>
		<?php endif; ?>

		<?php if ( ! $plan ) : ?>
			<p><b><?php esc_html_e( 'همه‌چیز یکدست است ✓', 'stocksystem' ); ?></b></p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:900px">
				<thead><tr>
					<th><?php esc_html_e( 'ویژگی', 'stocksystem' ); ?></th>
					<th><?php esc_html_e( 'می‌ماند', 'stocksystem' ); ?></th>
					<th><?php esc_html_e( 'تغییر', 'stocksystem' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $plan as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row['label'] ); ?></td>
						<td><?php echo esc_html( $row['rename'] ? $row['rename'] : $row['keep']->name ); ?></td>
						<td>
							<?php if ( $row['rename'] ) : ?>
								<?php echo esc_html( sprintf( /* translators: %s: old name */ __( 'نام «%s» اصلاح می‌شود', 'stocksystem' ), $row['keep']->name ) ); ?><br>
							<?php endif; ?>
							<?php foreach ( $row['merge'] as $dupe ) : ?>
								<?php echo esc_html( sprintf( /* translators: 1: name, 2: count */ __( '«%1$s» (%2$s محصول) ادغام می‌شود', 'stocksystem' ), $dupe->name, stocksystem_to_persian_digits( $dupe->count ) ) ); ?><br>
							<?php endforeach; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px">
				<input type="hidden" name="action" value="stocksystem_attr_cleanup">
				<?php wp_nonce_field( 'stocksystem_attr_cleanup' ); ?>
				<button class="button button-primary button-hero"><?php esc_html_e( 'اعمال همهٔ تغییرها', 'stocksystem' ); ?></button>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

function stocksystem_attr_cleanup_handle() {
	if ( ! current_user_can( 'manage_woocommerce' ) || ! check_admin_referer( 'stocksystem_attr_cleanup' ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ), 403 );
	}
	@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	$done = stocksystem_attr_cleanup_apply();
	wp_safe_redirect( admin_url( 'edit.php?post_type=product&page=stocksystem-attr-cleanup&done=' . $done ) );
	exit;
}
add_action( 'admin_post_stocksystem_attr_cleanup', 'stocksystem_attr_cleanup_handle' );
