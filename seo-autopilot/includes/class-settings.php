<?php
/**
 * Owner settings with safe defaults. Every automatic fix can be turned off.
 *
 * Template placeholders: {name} {site} {count} {examples} {parent} {tax}
 * Text in [square brackets] is shown only when the term has more items
 * than the examples listed (so a one-item tag doesn't say "1 model, e.g.").
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Settings {

	public static function defaults() {
		return array(
			'auto_meta'          => 1, // Write missing / duplicate titles and descriptions from templates.
			'auto_alt'           => 1, // Fill empty image alt text from the item the image belongs to.
			'compat_breadcrumb'  => 1, // Drop WooCommerce's second BreadcrumbList when the SEO plugin prints one.
			'batch_seconds'      => 20,
			'recheck_hours'      => 24,
			'slow_seconds'       => 3,
			'thin_words'         => array(
				'post'    => 300,
				'page'    => 150,
				'product' => 150,
			),
			'tpl_shop_term_title'  => '{name} | قیمت و خرید – {site}',
			'tpl_shop_term_desc'   => '{name} در {site}: [{count} مدل، از جمله ]{examples}؛ با قیمت به‌روز و مشخصات فنی کامل.',
			'tpl_blog_term_title'  => '{name} – مقاله‌ها و راهنماها | {site}',
			'tpl_blog_term_desc'   => 'مقاله‌ها و راهنماهای {name} در {site}: {examples}.',
			'tpl_other_term_title' => '{name} | {site}',
			'tpl_other_term_desc'  => '{name} در {site}: {examples}.',
		);
	}

	public static function all() {
		$saved = get_option( 'seoap_settings', array() );
		return array_replace_recursive( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	public static function get( $key ) {
		$all = self::all();
		return $all[ $key ] ?? null;
	}

	public static function save( $input ) {
		$defaults = self::defaults();
		$clean    = array();
		foreach ( array( 'auto_meta', 'auto_alt', 'compat_breadcrumb' ) as $flag ) {
			$clean[ $flag ] = empty( $input[ $flag ] ) ? 0 : 1;
		}
		foreach ( array( 'batch_seconds', 'recheck_hours', 'slow_seconds' ) as $num ) {
			$clean[ $num ] = max( 1, (int) ( $input[ $num ] ?? $defaults[ $num ] ) );
		}
		foreach ( $defaults['thin_words'] as $type => $words ) {
			$clean['thin_words'][ $type ] = max( 0, (int) ( $input['thin_words'][ $type ] ?? $words ) );
		}
		foreach ( $defaults as $key => $value ) {
			if ( 0 === strpos( $key, 'tpl_' ) ) {
				$clean[ $key ] = sanitize_text_field( wp_unslash( $input[ $key ] ?? $value ) );
			}
		}
		update_option( 'seoap_settings', $clean, false );
	}
}
