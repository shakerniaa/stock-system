<?php
/**
 * Footer trust badges — اینماد، ساماندهی، ترب، ایمالز and whatever else
 * gets added later, as uploaded images rather than pasted HTML.
 *
 * The existing «نمادها و مجوزها (کد HTML)» box in «منو و فوتر» stays,
 * because some authorities (اینماد in particular) hand out a <script>
 * widget that has to be pasted verbatim. This page is the easier path
 * for the common case: upload a logo, give it a link, done.
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Badge rows that have an image, in their configured order. */
function stocksystem_footer_badges() {
	$cfg   = stocksystem_opt( 'footerx' );
	$items = isset( $cfg['badges'] ) && is_array( $cfg['badges'] ) ? $cfg['badges'] : array();

	$badges = array();

	foreach ( $items as $item ) {
		$id = (int) $item['image'];
		if ( ! $id || ! wp_attachment_is_image( $id ) ) {
			continue;
		}
		$badges[] = array(
			'image' => $id,
			'title' => (string) $item['title'],
			'url'   => (string) $item['url'],
		);
	}

	return $badges;
}

/**
 * The badge code the owner pastes (e-Namad, Samandehi) ships its <img>
 * with alt='' — an image without a name on every page of the site. Give
 * each one a name; nothing else in the pasted code is touched.
 */
function stocksystem_badge_html_alt( $html ) {
	return preg_replace_callback(
		'/<img\b[^>]*>/i',
		function ( $m ) {
			$tag  = $m[0];
			$name = false !== stripos( $tag, 'enamad' ) ? 'نماد اعتماد الکترونیکی' : ( false !== stripos( $tag, 'samandehi' ) ? 'نشان ساماندهی' : 'نشان اعتماد' );
			if ( preg_match( '/\salt\s*=\s*([\'"])\s*\1/i', $tag ) ) {
				return preg_replace( '/\salt\s*=\s*([\'"])\s*\1/i', ' alt="' . esc_attr( $name ) . '"', $tag, 1 );
			}
			if ( ! preg_match( '/\salt\s*=/i', $tag ) ) {
				return preg_replace( '/^<img\b/i', '<img alt="' . esc_attr( $name ) . '"', $tag, 1 );
			}
			return $tag;
		},
		(string) $html
	);
}

function stocksystem_footer_admin_page( $pages ) {
	$pages['footerx'] = array(
		'group'    => 'محتوای صفحه‌ها',
		'title'    => __( 'نمادها و لوگوهای فوتر', 'stocksystem' ),
		'menu'     => __( 'نمادهای فوتر', 'stocksystem' ),
		'intro'    => __( 'لوگوی اینماد، ساماندهی، ترب، ایمالز یا هر نماد دیگری را اینجا آپلود کن. هرکدام می‌تواند لینک داشته باشد. اگر نمادی به‌جای تصویر یک کد اسکریپت می‌دهد (مثل کد رسمی اینماد)، آن را در «منو و فوتر ← نمادها و مجوزها (کد HTML)» بگذار.', 'stocksystem' ),
		'view'     => '/',
		'sections' => array(
			array(
				'title'  => __( 'نمادها', 'stocksystem' ),
				'fields' => array(
					'badges' => array(
						'type'      => 'repeater',
						'label'     => __( 'نمادها و لوگوها', 'stocksystem' ),
						'max'       => 12,
						'add_label' => __( '+ نماد تازه', 'stocksystem' ),
						'fields'    => array(
							'image' => array( 'type' => 'image', 'label' => __( 'تصویر نماد', 'stocksystem' ) ),
							'title' => array( 'type' => 'text', 'label' => __( 'نام (برای توضیح تصویر)', 'stocksystem' ), 'allow_empty' => true ),
							'url'   => array( 'type' => 'url', 'label' => __( 'لینک (اختیاری)', 'stocksystem' ), 'allow_empty' => true ),
						),
						'default'   => array(),
					),
				),
			),
		),
	);

	return $pages;
}
add_filter( 'stocksystem_admin_pages', 'stocksystem_footer_admin_page' );
