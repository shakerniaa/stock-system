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
			'report_enabled'     => 1,  // The weekly report.
			'report_day'         => 6,  // PHP 'w': 6 = Saturday (the Iranian week starts).
			'report_hour'        => 9,  // Site time.
			'report_email'       => '', // Empty: the site's admin email.
			'report_sms'         => 0,
			'report_sms_body'    => '', // Melipayamak pattern code (bodyId).
			'report_sms_phones'  => '', // Empty: the site's admin numbers (filter seoap_sms_phones).
			'related_articles'   => 1,
			'auto_update'        => 1,  // Install new versions from the hub by themselves. // Show the articles that link to a category, brand or product on its page.
			'batch_seconds'      => 20,
			'recheck_hours'      => 24,
			'slow_seconds'       => 3,
			'thin_words'         => array(
				'post'    => 300,
				'page'    => 150,
				'product' => 150,
			),
			// Phase 2: language model.
			'ai_enabled'         => 1,
			'ai_provider'        => 'avalai', // avalai | openai | anthropic | custom | none
			'ai_key'             => '',
			'ai_base_url'        => '',
			'ai_model'           => 'claude-haiku-5-5',  // Titles and descriptions: short, many.
			'ai_model_body'      => 'claude-sonnet-5-5', // Body text: fewer, needs more care.
			'ai_budget'          => 3,    // Dollars per calendar month; calls stop when it's spent.
			'ai_daily'           => 20,   // Most AI writes per day (Google's scaled-content policy).
			'ai_body_mode'       => 'empty', // review | empty (auto only for products with no text of their own) | auto
			'blog_overdue'       => 'now', // An imported article whose planned date has passed: now (publish) | draft
			'ai_brief'           => '',   // One or two sentences about the site; the tagline when empty.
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
		foreach ( array( 'auto_meta', 'auto_alt', 'compat_breadcrumb', 'related_articles', 'auto_update', 'ai_enabled' ) as $flag ) {
			$clean[ $flag ] = empty( $input[ $flag ] ) ? 0 : 1;
		}
		foreach ( array( 'batch_seconds', 'recheck_hours', 'slow_seconds' ) as $num ) {
			$clean[ $num ] = max( 1, (int) ( $input[ $num ] ?? $defaults[ $num ] ) );
		}
		$clean['ai_provider']   = in_array( $input['ai_provider'] ?? '', array( 'avalai', 'openai', 'anthropic', 'custom', 'none' ), true ) ? $input['ai_provider'] : $defaults['ai_provider'];
		$clean['ai_body_mode']  = in_array( $input['ai_body_mode'] ?? '', array( 'review', 'empty', 'auto' ), true ) ? $input['ai_body_mode'] : $defaults['ai_body_mode'];
		$clean['blog_overdue']  = in_array( $input['blog_overdue'] ?? '', array( 'now', 'draft' ), true ) ? $input['blog_overdue'] : $defaults['blog_overdue'];
		$clean['ai_key']        = trim( sanitize_text_field( $input['ai_key'] ?? '' ) );
		if ( '' === $clean['ai_key'] && empty( $input['ai_key_clear'] ) ) {
			$clean['ai_key'] = (string) self::get( 'ai_key' ); // The field is shown empty; empty means "keep".
		}
		$clean['ai_base_url']   = esc_url_raw( $input['ai_base_url'] ?? '' );
		$clean['ai_model']      = sanitize_text_field( $input['ai_model'] ?? $defaults['ai_model'] );
		$clean['ai_model_body'] = sanitize_text_field( $input['ai_model_body'] ?? $defaults['ai_model_body'] );
		$clean['ai_brief']      = sanitize_textarea_field( $input['ai_brief'] ?? '' );
		$clean['ai_budget']     = max( 0, (float) ( $input['ai_budget'] ?? $defaults['ai_budget'] ) );
		$clean['ai_daily']      = max( 0, (int) ( $input['ai_daily'] ?? $defaults['ai_daily'] ) );
		delete_option( 'seoap_ai_blocked' ); // New settings deserve a fresh try.
		delete_option( 'seoap_ai_gap' );
		delete_option( 'seoap_ai_body_fallback' );
		foreach ( $defaults['thin_words'] as $type => $words ) {
			$clean['thin_words'][ $type ] = max( 0, (int) ( $input['thin_words'][ $type ] ?? $words ) );
		}
		foreach ( $defaults as $key => $value ) {
			if ( 0 === strpos( $key, 'tpl_' ) ) {
				$clean[ $key ] = sanitize_text_field( wp_unslash( $input[ $key ] ?? $value ) );
			}
		}
		update_option( 'seoap_settings', array_merge( self::report_fields( self::all() ), $clean ), false );
	}

	/** The report's own fields (saved from the «گزارش» tab; the main settings form keeps them). */
	public static function report_fields( $input ) {
		return array(
			'report_enabled'    => empty( $input['report_enabled'] ) ? 0 : 1,
			'report_day'        => min( 6, max( 0, (int) ( $input['report_day'] ?? 6 ) ) ),
			'report_hour'       => min( 23, max( 0, (int) ( $input['report_hour'] ?? 9 ) ) ),
			'report_email'      => implode( ',', array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) ( $input['report_email'] ?? '' ) ) ) ) ) ),
			'report_sms'        => empty( $input['report_sms'] ) ? 0 : 1,
			'report_sms_body'   => preg_replace( '/\D/', '', (string) ( $input['report_sms_body'] ?? '' ) ),
			'report_sms_phones' => sanitize_text_field( (string) ( $input['report_sms_phones'] ?? '' ) ),
		);
	}

	public static function save_report( $input ) {
		update_option( 'seoap_settings', array_merge( self::all(), self::report_fields( $input ) ), false );
	}
}
