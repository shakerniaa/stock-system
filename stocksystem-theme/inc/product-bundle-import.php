<?php
/**
 * Product bundle import: one .zip (products.json + images/) creates or
 * updates a whole batch of finished products in a single upload —
 * attributes, RAM/storage variations priced through the theme's own
 * base + surcharge model (inc/variation-pricing.php), brand, grade,
 * category, tags, gallery, descriptions and the «سئو» box.
 *
 * Owner's request: hand over a price list, get products on the site
 * with as little of their own time as possible. The bundle is prepared
 * off-site (from the owner's Excel list) and uploaded here once.
 *
 * Re-uploading the same bundle is safe: products are matched by SKU (or
 * an explicit id), images by content hash, so nothing is duplicated —
 * an updated price list just re-prices.
 *
 * products.json:
 * {
 *   "products": [{
 *     "mode": "upsert" | "price" | "patch" | "attrs", // "price" = only re-price; "attrs" = only add spec attributes
 *     "match": { "id": 38 } | { "sku": "…" },
 *     "sku", "name", "slug", "status",
 *     "short_description", "description",  // HTML
 *     "category", "brand", "tags": [], "grade": "a",
 *     "attributes": [ { "slug": "ram", "values": ["۸ گیگابایت"], "variation": true }, … ],
 *     "base_price": 89000000,              // toman; base configuration
 *     "supplier": { "name": "…", "price": 70000000 },  // optional: recorded as a supplier quote
 *     "price_deltas": { "ram": { "۱۶ گیگابایت": 15000000 } },
 *     "default_attributes": { "ram": "۸ گیگابایت" },
 *     "images": [ { "file": "images/x-1.webp", "alt": "…" } ],
 *     "seo": { "title": "…", "desc": "…" }
 *   }]
 * }
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const STOCKSYSTEM_BUNDLE_IMAGE_HASH_META = '_ss_bundle_image_hash';

/* -------------------------------------------------------------------------
 * Admin page: استوک سیستم ← ایمپورت بستهٔ محصول
 * ---------------------------------------------------------------------- */

function stocksystem_bundle_import_menu() {
	add_submenu_page(
		'stocksystem',
		__( 'ایمپورت بستهٔ محصول', 'stocksystem' ),
		__( 'ایمپورت بستهٔ محصول', 'stocksystem' ),
		'manage_woocommerce',
		'stocksystem-bundle-import',
		'stocksystem_bundle_import_page'
	);
}
add_action( 'admin_menu', 'stocksystem_bundle_import_menu', 30 );

function stocksystem_bundle_import_page() {
	$report = get_transient( 'stocksystem_bundle_report_' . get_current_user_id() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'ایمپورت بستهٔ محصول', 'stocksystem' ); ?></h1>
		<p><?php esc_html_e( 'فایل zip آماده‌شده (اطلاعات محصولات + عکس‌ها) را بارگذاری کن. محصول‌هایی که با همین کد (SKU) روی سایت هستند به‌روز می‌شوند و بقیه ساخته می‌شوند؛ بارگذاری دوباره همان فایل چیزی را تکراری نمی‌کند.', 'stocksystem' ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="stocksystem_bundle_import">
			<?php wp_nonce_field( 'stocksystem_bundle_import' ); ?>
			<p><input type="file" name="bundle" accept=".zip" required></p>
			<?php submit_button( __( 'ایمپورت', 'stocksystem' ) ); ?>
		</form>

		<?php if ( is_array( $report ) ) : ?>
			<h2><?php esc_html_e( 'نتیجهٔ آخرین ایمپورت', 'stocksystem' ); ?></h2>
			<?php if ( ! empty( $report['error'] ) ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $report['error'] ); ?></p></div>
			<?php endif; ?>
			<?php if ( ! empty( $report['rows'] ) ) : ?>
				<table class="widefat striped" style="max-width:1100px">
					<thead><tr>
						<th><?php esc_html_e( 'محصول', 'stocksystem' ); ?></th>
						<th><?php esc_html_e( 'نتیجه', 'stocksystem' ); ?></th>
						<th><?php esc_html_e( 'قیمت پایه', 'stocksystem' ); ?></th>
						<th><?php esc_html_e( 'ترکیب‌ها', 'stocksystem' ); ?></th>
						<th><?php esc_html_e( 'توضیح', 'stocksystem' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $report['rows'] as $row ) : ?>
						<tr>
							<td>
								<?php if ( ! empty( $row['id'] ) ) : ?>
									<a href="<?php echo esc_url( get_edit_post_link( $row['id'] ) ); ?>"><?php echo esc_html( $row['name'] ); ?></a>
									· <a href="<?php echo esc_url( get_permalink( $row['id'] ) ); ?>" target="_blank"><?php esc_html_e( 'نمایش', 'stocksystem' ); ?></a>
								<?php else : ?>
									<?php echo esc_html( $row['name'] ); ?>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $row['result'] ); ?></td>
							<td><?php echo isset( $row['price'] ) ? esc_html( number_format( (int) $row['price'] ) ) : '—'; ?></td>
							<td><?php echo isset( $row['variations'] ) ? esc_html( $row['variations'] ) : '—'; ?></td>
							<td><?php echo esc_html( implode( ' · ', (array) ( $row['notes'] ?? array() ) ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}

function stocksystem_bundle_import_handle() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		wp_die( esc_html__( 'دسترسی ندارید.', 'stocksystem' ) );
	}
	check_admin_referer( 'stocksystem_bundle_import' );

	$file = isset( $_FILES['bundle'] ) ? $_FILES['bundle'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( ! $file || UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
		$report = array( 'error' => __( 'فایل بارگذاری نشد.', 'stocksystem' ) );
	} else {
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 600 ); // Image sideloads + variation saves for a few dozen products.
		}
		$report = stocksystem_bundle_import_zip( $file['tmp_name'] );
	}

	set_transient( 'stocksystem_bundle_report_' . get_current_user_id(), $report, DAY_IN_SECONDS );
	wp_safe_redirect( admin_url( 'admin.php?page=stocksystem-bundle-import' ) );
	exit;
}
add_action( 'admin_post_stocksystem_bundle_import', 'stocksystem_bundle_import_handle' );

/* -------------------------------------------------------------------------
 * Import
 * ---------------------------------------------------------------------- */

/**
 * Imports every product in one bundle zip. Returns a report:
 * [ 'rows' => [ [ name, id, result, price, variations, notes[] ] ], 'error' => '' ].
 */
function stocksystem_bundle_import_zip( $zip_path ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return array( 'error' => __( 'افزونهٔ zip روی هاست فعال نیست.', 'stocksystem' ) );
	}

	$zip = new ZipArchive();
	if ( true !== $zip->open( $zip_path ) ) {
		return array( 'error' => __( 'فایل zip خوانده نشد.', 'stocksystem' ) );
	}

	$json = $zip->getFromName( 'products.json' );
	$data = $json ? json_decode( $json, true ) : null;

	if ( ! is_array( $data ) || empty( $data['products'] ) || ! is_array( $data['products'] ) ) {
		$zip->close();
		return array( 'error' => __( 'فایل products.json در zip نیست یا خراب است.', 'stocksystem' ) );
	}

	wp_defer_term_counting( true );

	$rows = array();
	foreach ( $data['products'] as $item ) {
		$rows[] = stocksystem_bundle_import_product( (array) $item, $zip );
	}

	wp_defer_term_counting( false );
	$zip->close();

	if ( function_exists( 'wc_delete_product_transients' ) ) {
		wc_delete_product_transients();
	}

	return array( 'rows' => $rows );
}

function stocksystem_bundle_find_product( array $item ) {
	$match = isset( $item['match'] ) ? (array) $item['match'] : array();

	if ( ! empty( $match['id'] ) ) {
		$product = wc_get_product( (int) $match['id'] );
		return $product && 'product' === get_post_type( $product->get_id() ) ? $product : null;
	}

	$sku = ! empty( $match['sku'] ) ? $match['sku'] : ( $item['sku'] ?? '' );
	if ( '' !== $sku ) {
		$id = wc_get_product_id_by_sku( $sku );
		if ( $id ) {
			return wc_get_product( $id );
		}
	}

	return null;
}

function stocksystem_bundle_import_product( array $item, ZipArchive $zip ) {
	$name  = isset( $item['name'] ) ? sanitize_text_field( $item['name'] ) : '';
	$row   = array(
		'name'  => $name,
		'notes' => array(),
	);
	$mode  = isset( $item['mode'] ) ? $item['mode'] : 'upsert';
	$found = stocksystem_bundle_find_product( $item );

	if ( 'price' === $mode || 'patch' === $mode || 'attrs' === $mode ) {
		if ( ! $found ) {
			$row['result'] = __( 'پیدا نشد — تغییری داده نشد', 'stocksystem' );
			return $row;
		}
		$row['id']   = $found->get_id();
		$row['name'] = $found->get_name();

		if ( 'patch' === $mode ) {
			return stocksystem_bundle_patch_text( $found, $item, $row );
		}
		if ( 'attrs' === $mode ) {
			return stocksystem_bundle_merge_attributes( $found, $item, $row );
		}

		// Upgrade surcharges can change without the base price changing.
		if ( ! empty( $item['price_deltas'] ) && $found->is_type( 'variable' ) ) {
			$taxonomy_of = array();
			foreach ( array_keys( (array) $item['price_deltas'] ) as $slug ) {
				$taxonomy_of[ $slug ] = wc_attribute_taxonomy_name( $slug );
			}
			stocksystem_bundle_save_price_deltas( $found->get_id(), $item, $taxonomy_of );
			if ( empty( $item['base_price'] ) ) {
				$item['base_price'] = (int) get_post_meta( $found->get_id(), STOCKSYSTEM_BASE_PRICE_META, true );
			}
		}

		if ( isset( $item['also_at'] ) ) {
			update_post_meta( $found->get_id(), '_ss_also_at', sanitize_text_field( $item['also_at'] ) );
		}
		$row = stocksystem_bundle_apply_price( $found->get_id(), $item, $row, __( 'قیمت به‌روز شد', 'stocksystem' ) );

		// A new supplier quote can ride along with a price update.
		if ( ! empty( $item['supplier']['name'] ) && ! empty( $item['supplier']['price'] ) ) {
			$supplier_id = stocksystem_find_or_create_supplier( $item['supplier']['name'] );
			if ( $supplier_id ) {
				stocksystem_record_supplier_quote_if_changed( $found->get_id(), $supplier_id, (int) $item['supplier']['price'], 'bundle' );
			}
		}
		return $row;
	}

	if ( '' === $name ) {
		$row['result'] = __( 'نام ندارد — رد شد', 'stocksystem' );
		return $row;
	}

	$is_variable = false;
	foreach ( (array) ( $item['attributes'] ?? array() ) as $attribute ) {
		if ( ! empty( $attribute['variation'] ) && count( (array) ( $attribute['values'] ?? array() ) ) > 1 ) {
			$is_variable = true;
			break;
		}
	}

	if ( $found ) {
		$product = $found;
		if ( $is_variable !== $product->is_type( 'variable' ) ) {
			// Type changed (e.g. RAM upgrade offered now): switch the class.
			$classname = $is_variable ? 'WC_Product_Variable' : 'WC_Product_Simple';
			$product   = new $classname( $product->get_id() );
		}
		$result = __( 'به‌روز شد', 'stocksystem' );
	} else {
		$product = $is_variable ? new WC_Product_Variable() : new WC_Product_Simple();
		$result  = __( 'ساخته شد', 'stocksystem' );
	}

	$product->set_name( $name );
	if ( ! empty( $item['slug'] ) ) {
		$product->set_slug( sanitize_title( $item['slug'] ) );
	}
	$product->set_status( in_array( $item['status'] ?? 'publish', array( 'publish', 'draft', 'pending', 'private' ), true ) ? $item['status'] : 'publish' );
	$product->set_description( wp_kses_post( $item['description'] ?? '' ) );
	$product->set_short_description( wp_kses_post( $item['short_description'] ?? '' ) );
	$product->set_catalog_visibility( 'visible' );
	$product->set_stock_status( $item['stock_status'] ?? 'instock' );

	if ( ! empty( $item['sku'] ) && $product->get_sku( 'edit' ) !== $item['sku'] ) {
		try {
			$product->set_sku( wc_clean( $item['sku'] ) );
		} catch ( Exception $e ) {
			$row['notes'][] = __( 'کد SKU تکراری بود و ثبت نشد', 'stocksystem' );
		}
	}

	$category = ! empty( $item['category'] ) ? stocksystem_bundle_term_id( 'product_cat', $item['category'], false ) : 0;
	if ( $category ) {
		$product->set_category_ids( array( $category ) );
	}

	$tag_ids = array();
	foreach ( (array) ( $item['tags'] ?? array() ) as $tag ) {
		$tag_id = stocksystem_bundle_term_id( 'product_tag', $tag, true );
		if ( $tag_id ) {
			$tag_ids[] = $tag_id;
		}
	}
	if ( $tag_ids ) {
		$product->set_tag_ids( $tag_ids );
	}

	list( $attributes, $taxonomy_of, $attribute_notes ) = stocksystem_bundle_build_attributes( (array) ( $item['attributes'] ?? array() ) );
	$row['notes'] = array_merge( $row['notes'], $attribute_notes );
	$product->set_attributes( $attributes );

	if ( ! $is_variable && ! empty( $item['base_price'] ) ) {
		$product->set_regular_price( (string) (int) $item['base_price'] );
		$product->set_sale_price( '' );
	}

	$product_id = $product->save();
	if ( ! $product_id ) {
		$row['result'] = __( 'ذخیره نشد', 'stocksystem' );
		return $row;
	}
	$row['id'] = $product_id;

	if ( ! empty( $item['brand'] ) && taxonomy_exists( 'product_brand' ) ) {
		$brand_id = stocksystem_bundle_term_id( 'product_brand', $item['brand'], true );
		if ( $brand_id ) {
			wp_set_object_terms( $product_id, array( $brand_id ), 'product_brand' );
		}
	}

	if ( ! empty( $item['grade'] ) && taxonomy_exists( 'product_grading' ) ) {
		$grade = get_term_by( 'slug', strtolower( $item['grade'] ), 'product_grading' );
		if ( $grade ) {
			wp_set_object_terms( $product_id, array( (int) $grade->term_id ), 'product_grading' );
		}
	}

	if ( ! empty( $item['seo'] ) && is_array( $item['seo'] ) ) {
		stocksystem_bundle_save_seo( $product_id, $item['seo'] );
	}

	if ( array_key_exists( 'images', $item ) && is_array( $item['images'] ) ) {
		$product   = wc_get_product( $product_id );
		$previous  = array_filter( array_merge( array( (int) $product->get_image_id( 'edit' ) ), array_map( 'intval', $product->get_gallery_image_ids( 'edit' ) ) ) );
		$image_ids = array();
		foreach ( $item['images'] as $image ) {
			$attachment_id = stocksystem_bundle_import_image( $zip, (array) $image, $product_id );
			if ( $attachment_id ) {
				$image_ids[] = $attachment_id;
			} else {
				$row['notes'][] = sprintf( /* translators: %s: file */ __( 'عکس %s بارگذاری نشد', 'stocksystem' ), $image['file'] ?? '' );
			}
		}
		if ( $image_ids || empty( $item['images'] ) ) {
			$product->set_image_id( $image_ids ? $image_ids[0] : 0 );
			$product->set_gallery_image_ids( array_slice( $image_ids, 1 ) );
			$product->save();
			stocksystem_bundle_delete_replaced_images( array_diff( $previous, $image_ids ) );
		}
	}

	if ( $is_variable ) {
		stocksystem_bundle_save_price_deltas( $product_id, $item, $taxonomy_of );
		$row = stocksystem_bundle_apply_price( $product_id, $item, $row, $result );
		stocksystem_bundle_set_default_attributes( $product_id, $item, $taxonomy_of );
	} else {
		$row['result'] = $result;
		$row['price']  = (int) ( $item['base_price'] ?? 0 );
	}

	// Who sells it to us, and at what price: {"name": "…", "price": toman}.
	if ( ! empty( $item['supplier']['name'] ) && ! empty( $item['supplier']['price'] ) ) {
		$supplier_id = stocksystem_find_or_create_supplier( $item['supplier']['name'] );
		if ( $supplier_id ) {
			stocksystem_record_supplier_quote_if_changed( $product_id, $supplier_id, (int) $item['supplier']['price'], 'bundle' );
		}
	}

	if ( isset( $item['also_at'] ) ) {
		update_post_meta( $product_id, '_ss_also_at', sanitize_text_field( $item['also_at'] ) );
	}

	clean_post_cache( $product_id );
	return $row;
}

/**
 * The theme's «سئو» box, and Yoast's own fields when Yoast is active
 * (title, description, focus keyphrase, related keyphrases), so the
 * keyphrase analysis in the product editor works from day one.
 */
function stocksystem_bundle_save_seo( $product_id, array $seo ) {
	$title = isset( $seo['title'] ) ? sanitize_text_field( $seo['title'] ) : '';
	$desc  = isset( $seo['desc'] ) ? sanitize_text_field( $seo['desc'] ) : '';

	if ( '' !== $title ) {
		update_post_meta( $product_id, '_ss_seo_title', $title );
	}
	if ( '' !== $desc ) {
		update_post_meta( $product_id, '_ss_seo_desc', $desc );
	}

	if ( ! defined( 'WPSEO_VERSION' ) ) {
		return;
	}

	if ( '' !== $title ) {
		update_post_meta( $product_id, '_yoast_wpseo_title', $title );
	}
	if ( '' !== $desc ) {
		update_post_meta( $product_id, '_yoast_wpseo_metadesc', $desc );
	}
	if ( ! empty( $seo['focus'] ) ) {
		update_post_meta( $product_id, '_yoast_wpseo_focuskw', sanitize_text_field( $seo['focus'] ) );
	}
	if ( ! empty( $seo['related'] ) && is_array( $seo['related'] ) ) {
		$related = array();
		foreach ( $seo['related'] as $keyword ) {
			$related[] = array(
				'keyword' => sanitize_text_field( $keyword ),
				'score'   => 0,
			);
		}
		update_post_meta( $product_id, '_yoast_wpseo_focuskeywords', wp_json_encode( $related, JSON_UNESCAPED_UNICODE ) );
	}
	if ( ! empty( $seo['synonyms'] ) ) {
		update_post_meta( $product_id, '_yoast_wpseo_keywordsynonyms', wp_json_encode( array( sanitize_text_field( $seo['synonyms'] ) ), JSON_UNESCAPED_UNICODE ) );
	}
}

/**
 * Targeted text edits on an existing product's description, short
 * description and SEO fields: `replace` is a list of [find, replace]
 * pairs applied in order (plain text, not regex).
 */
function stocksystem_bundle_patch_text( WC_Product $product, array $item, array $row ) {
	$pairs   = array_filter( (array) ( $item['replace'] ?? array() ), 'is_array' );
	$changed = 0;

	$apply = function ( $text ) use ( $pairs, &$changed ) {
		foreach ( $pairs as $pair ) {
			if ( isset( $pair[0], $pair[1] ) && '' !== $pair[0] && false !== strpos( $text, $pair[0] ) ) {
				$text = str_replace( $pair[0], $pair[1], $text );
				++$changed;
			}
		}
		return $text;
	};

	// Optional: strip markup pasted from a chat / web page (wrapper <div>s
	// and <span>s, role / aria / class / data attributes) and keep the text.
	if ( ! empty( $item['clean_markup'] ) ) {
		$clean = function ( $html ) use ( &$changed ) {
			$before = $html;
			$html   = preg_replace( '#</?(?:div|span)\b[^>]*>#i', '', $html );
			$html   = preg_replace( '#\s(?:role|aria-[\w-]+|class|tabindex|data-[\w-]+|id|style|dir)="[^"]*"#i', '', $html );
			$html   = preg_replace( "#\n{3,}#", "\n\n", $html );
			if ( $html !== $before ) {
				++$changed;
			}
			return trim( $html );
		};
		$product->set_description( $clean( $product->get_description( 'edit' ) ) );
		$product->set_short_description( $clean( $product->get_short_description( 'edit' ) ) );
	}

	$product->set_description( $apply( $product->get_description( 'edit' ) ) );
	$product->set_short_description( $apply( $product->get_short_description( 'edit' ) ) );
	$product->save();

	foreach ( array( '_ss_seo_desc', '_yoast_wpseo_metadesc', '_ss_seo_title', '_yoast_wpseo_title' ) as $key ) {
		$value = (string) get_post_meta( $product->get_id(), $key, true );
		if ( '' !== $value ) {
			$new = $apply( $value );
			if ( $new !== $value ) {
				update_post_meta( $product->get_id(), $key, $new );
			}
		}
	}

	$row['result'] = $changed ? sprintf( /* translators: %d: count */ __( 'متن اصلاح شد (%d مورد)', 'stocksystem' ), $changed ) : __( 'موردی برای اصلاح پیدا نشد', 'stocksystem' );
	return $row;
}

/**
 * Sets the base price (and regenerates the priced variations for a
 * variable product, or the regular price for a simple one).
 */
function stocksystem_bundle_apply_price( $product_id, array $item, array $row, $result ) {
	$base = (int) ( $item['base_price'] ?? 0 );

	if ( $base <= 0 ) {
		$row['result'] = $result;
		$row['notes'][] = __( 'قیمت نداشت', 'stocksystem' );
		return $row;
	}

	$product = wc_get_product( $product_id );
	$row['price'] = $base;

	if ( $product->is_type( 'variable' ) ) {
		update_post_meta( $product_id, STOCKSYSTEM_BASE_PRICE_META, $base );
		$generated = stocksystem_generate_priced_variations( $product_id );
		if ( isset( $generated['error'] ) ) {
			$row['notes'][] = $generated['error'];
		} else {
			$row['variations'] = (int) $generated['created'] + (int) $generated['updated'];
		}
	} else {
		$product->set_regular_price( (string) $base );
		$product->set_sale_price( '' );
		$product->save();
	}

	$row['result'] = $result;
	return $row;
}

/**
 * Term id for a name in a taxonomy (decoded-entity comparison, so
 * "Intel Core i5 – نسل 10" matches a term stored as &#8211;), created
 * when missing if $create.
 */
function stocksystem_bundle_term_id( $taxonomy, $name, $create ) {
	$name = trim( (string) $name );
	if ( '' === $name || ! taxonomy_exists( $taxonomy ) ) {
		return 0;
	}

	if ( 0 === strpos( $taxonomy, 'pa_' ) && function_exists( 'stocksystem_attr_canonical_name' ) ) {
		// «8GB» finds the existing «۸ گیگابایت» instead of making a twin.
		$name = stocksystem_attr_canonical_name( $taxonomy, $name );
		$term = stocksystem_attr_find_equivalent( $taxonomy, $name );
	} else {
		$term = null;
	}
	if ( ! $term ) {
		$term = get_term_by( 'name', $name, $taxonomy );
	}
	if ( ! $term ) {
		$term = get_term_by( 'slug', sanitize_title( $name ), $taxonomy );
	}
	if ( ! $term ) {
		$wanted = html_entity_decode( $name, ENT_QUOTES, 'UTF-8' );
		$terms  = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);
		foreach ( is_wp_error( $terms ) ? array() : $terms as $candidate ) {
			if ( html_entity_decode( $candidate->name, ENT_QUOTES, 'UTF-8' ) === $wanted ) {
				$term = $candidate;
				break;
			}
		}
	}

	if ( $term ) {
		return (int) $term->term_id;
	}

	if ( ! $create ) {
		return 0;
	}

	$inserted = wp_insert_term( $name, $taxonomy );
	return is_wp_error( $inserted ) ? 0 : (int) $inserted['term_id'];
}

/**
 * WC_Product_Attribute objects for the product, in the bundle's order.
 *
 * @return array [ attributes[], slug => taxonomy, notes[] ]
 */
function stocksystem_bundle_build_attributes( array $specs ) {
	$attributes  = array();
	$taxonomy_of = array();
	$notes       = array();
	$position    = 0;

	foreach ( $specs as $spec ) {
		$slug     = isset( $spec['slug'] ) ? (string) $spec['slug'] : '';
		$taxonomy = wc_attribute_taxonomy_name( $slug );

		if ( '' === $slug || ! taxonomy_exists( $taxonomy ) ) {
			$notes[] = sprintf( /* translators: %s: attribute slug */ __( 'ویژگی %s روی سایت نیست', 'stocksystem' ), $slug );
			continue;
		}

		$term_ids = array();
		foreach ( (array) ( $spec['values'] ?? array() ) as $value ) {
			$term_id = stocksystem_bundle_term_id( $taxonomy, $value, true );
			if ( $term_id ) {
				$term_ids[] = $term_id;
			}
		}
		if ( ! $term_ids ) {
			continue;
		}

		$attribute = new WC_Product_Attribute();
		$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
		$attribute->set_name( $taxonomy );
		$attribute->set_options( $term_ids );
		$attribute->set_position( $position++ );
		$attribute->set_visible( true );
		$attribute->set_variation( ! empty( $spec['variation'] ) && count( $term_ids ) > 1 );

		$attributes[]         = $attribute;
		$taxonomy_of[ $slug ] = $taxonomy;
	}

	return array( $attributes, $taxonomy_of, $notes );
}

/** Per-product surcharges, translated from attribute slug + term name to taxonomy + term slug. */
function stocksystem_bundle_save_price_deltas( $product_id, array $item, array $taxonomy_of ) {
	if ( empty( $item['price_deltas'] ) || ! is_array( $item['price_deltas'] ) ) {
		return;
	}

	$deltas = stocksystem_get_product_price_deltas( $product_id );

	foreach ( $item['price_deltas'] as $slug => $values ) {
		if ( empty( $taxonomy_of[ $slug ] ) ) {
			continue;
		}
		$taxonomy = $taxonomy_of[ $slug ];
		foreach ( (array) $values as $name => $amount ) {
			$term_id = stocksystem_bundle_term_id( $taxonomy, $name, false );
			$term    = $term_id ? get_term( $term_id, $taxonomy ) : null;
			if ( $term && ! is_wp_error( $term ) ) {
				$deltas[ $taxonomy ][ $term->slug ] = (int) $amount;
			}
		}
	}

	update_post_meta( $product_id, STOCKSYSTEM_PRICE_DELTAS_META, wp_json_encode( $deltas, JSON_UNESCAPED_UNICODE ) );
}

/** Pre-selects the base configuration on the product page. */
function stocksystem_bundle_set_default_attributes( $product_id, array $item, array $taxonomy_of ) {
	if ( empty( $item['default_attributes'] ) ) {
		return;
	}

	$product = wc_get_product( $product_id );
	if ( ! $product instanceof WC_Product_Variable ) {
		return;
	}

	$keys = array();
	foreach ( stocksystem_variation_axes( $product ) as $storage_key => $axis ) {
		$keys[ $axis['taxonomy'] ] = $storage_key;
	}

	$defaults = array();
	foreach ( (array) $item['default_attributes'] as $slug => $name ) {
		$taxonomy = $taxonomy_of[ $slug ] ?? '';
		if ( ! $taxonomy || ! isset( $keys[ $taxonomy ] ) ) {
			continue;
		}
		$term_id = stocksystem_bundle_term_id( $taxonomy, $name, false );
		$term    = $term_id ? get_term( $term_id, $taxonomy ) : null;
		if ( $term && ! is_wp_error( $term ) ) {
			$defaults[ $keys[ $taxonomy ] ] = $term->slug;
		}
	}

	$product->set_default_attributes( $defaults );
	$product->save();
}

/**
 * Deletes images this importer itself added earlier (they carry the
 * content-hash meta) once a product no longer uses them and no other
 * product does either. Photos added by hand are never touched.
 */
function stocksystem_bundle_delete_replaced_images( array $attachment_ids ) {
	global $wpdb;

	foreach ( array_unique( array_map( 'intval', $attachment_ids ) ) as $attachment_id ) {
		if ( ! $attachment_id || ! get_post_meta( $attachment_id, STOCKSYSTEM_BUNDLE_IMAGE_HASH_META, true ) ) {
			continue;
		}

		$in_use = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE ( meta_key = '_thumbnail_id' AND meta_value = %d ) OR ( meta_key = '_product_image_gallery' AND CONCAT( ',', meta_value, ',' ) LIKE %s )",
				$attachment_id,
				'%,' . $attachment_id . ',%'
			)
		);

		if ( 0 === $in_use ) {
			wp_delete_attachment( $attachment_id, true );
		}
	}
}

/**
 * One image from the zip into the media library; an identical file
 * already imported (same content hash) is reused instead of duplicated.
 */
function stocksystem_bundle_import_image( ZipArchive $zip, array $image, $product_id ) {
	$file = isset( $image['file'] ) ? ltrim( (string) $image['file'], '/' ) : '';
	if ( '' === $file || false !== strpos( $file, '..' ) ) {
		return 0;
	}

	$bytes = $zip->getFromName( $file );
	if ( false === $bytes || '' === $bytes ) {
		return 0;
	}

	$hash     = md5( $bytes );
	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => STOCKSYSTEM_BUNDLE_IMAGE_HASH_META, // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $hash, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	if ( $existing ) {
		$attachment_id = (int) $existing[0];
	} else {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$tmp = wp_tempnam( basename( $file ) );
		file_put_contents( $tmp, $bytes ); // phpcs:ignore WordPress.WP.AlternativeFunctions

		$attachment_id = media_handle_sideload(
			array(
				'name'     => sanitize_file_name( basename( $file ) ),
				'tmp_name' => $tmp,
			),
			$product_id
		);

		if ( is_wp_error( $attachment_id ) ) {
			if ( file_exists( $tmp ) ) {
				wp_delete_file( $tmp );
			}
			return 0;
		}
		update_post_meta( $attachment_id, STOCKSYSTEM_BUNDLE_IMAGE_HASH_META, $hash );
	}

	if ( ! empty( $image['alt'] ) ) {
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $image['alt'] ) );
		wp_update_post(
			array(
				'ID'         => $attachment_id,
				'post_title' => sanitize_text_field( $image['alt'] ),
			)
		);
	}

	return (int) $attachment_id;
}

/**
 * mode "attrs": adds spec attributes (CPU, generation, GPU, usage…) to an
 * existing product without touching its price, text, images or variations.
 * An attribute the product already has is kept as it is — so RAM/storage
 * variation attributes stay intact — unless the item sets "replace": true
 * (never for a variation attribute).
 */
function stocksystem_bundle_merge_attributes( WC_Product $product, array $item, array $row ) {
	list( $new ) = stocksystem_bundle_build_attributes( (array) ( $item['attributes'] ?? array() ) );
	$current     = $product->get_attributes();
	$replace     = ! empty( $item['replace'] );
	$added       = array();
	$position    = count( $current );

	foreach ( $new as $attribute ) {
		$key = sanitize_title( $attribute->get_name() );
		if ( isset( $current[ $key ] ) ) {
			if ( ! $replace || $current[ $key ]->get_variation() ) {
				continue;
			}
			$attribute->set_position( $current[ $key ]->get_position() );
		} else {
			$attribute->set_position( $position++ );
		}
		$attribute->set_variation( false );
		$current[ $key ] = $attribute;
		$added[]         = wc_attribute_label( $attribute->get_name() );
	}

	if ( $added ) {
		$product->set_attributes( $current );
		$product->save();
		$row['result'] = sprintf( /* translators: %s: attribute labels */ __( 'ویژگی‌ها افزوده شد: %s', 'stocksystem' ), implode( '، ', $added ) );
	} else {
		$row['result'] = __( 'ویژگی تازه‌ای نبود', 'stocksystem' );
	}
	return $row;
}

