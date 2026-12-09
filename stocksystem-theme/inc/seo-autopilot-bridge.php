<?php
/**
 * Bridge to the «سئوی خودکار» plugin (own repo: github.com/shakerniaa/seo-autopilot,
 * locally ~/Documents/GitProjects/seo-autopilot). The plugin knows
 * nothing about this theme; these filters tell it what is specific here:
 *  - the AI key already set in «استوک سیستم ← هوش مصنوعی» is reused;
 *  - the theme's own «سئو» box (_ss_seo_title/_ss_seo_desc) counts as
 *    text the owner wrote, so the plugin proposes instead of replacing;
 *  - what the AI must know about the shop, and claims it must never make.
 * Nothing here runs when the plugin isn't active (the filters just sit).
 *
 * @package StockSystem
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter(
	'seoap_ai_credentials',
	function () {
		$s = function_exists( 'stocksystem_ai_settings' ) ? stocksystem_ai_settings() : array();
		if ( empty( $s['api_key'] ) ) {
			return null;
		}
		return array(
			'provider' => in_array( $s['provider'], array( 'avalai', 'openai', 'anthropic' ), true ) ? $s['provider'] : 'avalai',
			'api_key'  => $s['api_key'],
		);
	}
);

add_filter(
	'seoap_own_value',
	function ( $value, $obj_type, $obj_id, $field ) {
		if ( '' !== (string) $value ) {
			return $value;
		}
		$key = '_ss_seo_' . $field; // title | desc — same names as the theme's box.
		return (string) ( 'term' === $obj_type ? get_term_meta( $obj_id, $key, true ) : get_post_meta( $obj_id, $key, true ) );
	},
	10,
	4
);

add_filter(
	'seoap_ai_brief',
	function ( $brief ) {
		return '' !== trim( (string) $brief ) ? $brief : 'فروشگاه آنلاین لپ‌تاپ، کامپیوتر، آل‌این‌وان و قطعات استوک (کارکرده و تست‌شده). کالاها نو نیستند.';
	}
);

add_filter(
	'seoap_ai_banned_patterns',
	function ( $patterns ) {
		$patterns['/(^|[\s،.])(آکبند|کاملاً نو|کاملا نو|نو و|دست اول|صفر کیلومتر)([\s،.]|$)/u'] = 'کالاها استوک هستند؛ «نو، آکبند، دست اول» ننویس';
		return $patterns;
	}
);

// The weekly SEO report's SMS: the admin numbers from «سرویس پیامک» and the
// theme's Melipayamak pattern sender.
add_filter(
	'seoap_sms_phones',
	function ( $phones ) {
		return $phones ? $phones : ( function_exists( 'stocksystem_sms_admin_phones' ) ? stocksystem_sms_admin_phones() : array() );
	}
);

add_filter(
	'seoap_sms_send',
	function ( $result, $phones, $args, $body_id ) {
		if ( null !== $result || ! function_exists( 'stocksystem_melipayamak_send_pattern' ) ) {
			return $result;
		}
		if ( ! stocksystem_sms_connected() ) {
			return new WP_Error( 'sms_off', 'سرویس پیامک سایت وصل نیست (صفحهٔ «سرویس پیامک»).' );
		}
		$errors = array();
		foreach ( (array) $phones as $phone ) {
			$sent = stocksystem_melipayamak_send_pattern( stocksystem_normalize_phone( $phone ), $args, $body_id );
			if ( is_wp_error( $sent ) ) {
				$errors[] = $phone . ': ' . $sent->get_error_message();
			}
		}
		return $errors ? new WP_Error( 'sms_failed', implode( ' · ', $errors ) ) : true;
	},
	10,
	4
);

// Without Yoast the theme prints the description (inc/seo-meta.php, which
// falls back to the plugin's written value), so the plugin must not print a
// second one — but it may still write values.
add_filter( 'seoap_print_description', '__return_false' );
add_filter( 'seoap_can_write_meta', '__return_true' );
