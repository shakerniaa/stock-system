<?php
/**
 * Bridge to the «سئوی خودکار» plugin (seo-autopilot/). The plugin knows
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
