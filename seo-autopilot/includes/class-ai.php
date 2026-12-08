<?php
/**
 * The one place the plugin talks to a language model.
 *
 * - Provider is swappable: AvalAI, OpenAI, Anthropic, or any
 *   OpenAI-compatible endpoint. Without a key the plugin still audits and
 *   makes every non-AI fix.
 * - Every call is metered (tokens and dollars) and stops at the monthly
 *   budget. The meter is the seoap_ai table, so the dashboard shows the
 *   real cost, not an estimate.
 *
 * A site can hand over credentials it already has (the theme's own AI
 * settings, for example) with the `seoap_ai_credentials` filter.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_AI {

	/** Dollars per million tokens [input, output]. Unknown models cost as much as Sonnet (the safe side). */
	public static function prices() {
		return apply_filters(
			'seoap_ai_prices',
			array(
				'claude-haiku-5-5'  => array( 0.10, 0.50 ),
				'claude-sonnet-5-5' => array( 2.00, 10.00 ),
				'claude-opus-5-5'   => array( 4.00, 20.00 ),
				'gpt-4o-mini'       => array( 0.15, 0.60 ),
				'*'                 => array( 2.00, 10.00 ),
			)
		);
	}

	public static function credentials() {
		$s     = SEOAP_Settings::all();
		$creds = array(
			'provider' => $s['ai_provider'],
			'api_key'  => $s['ai_key'],
			'base_url' => $s['ai_base_url'],
		);
		if ( '' === $creds['api_key'] ) {
			$other = apply_filters( 'seoap_ai_credentials', null );
			if ( is_array( $other ) && ! empty( $other['api_key'] ) ) {
				$creds = array_merge( $creds, array_intersect_key( $other, $creds ) );
				$creds['shared'] = true;
			}
		}
		return $creds;
	}

	public static function available() {
		$c = self::credentials();
		return 'none' !== $c['provider'] && ( '' !== $c['api_key'] || has_filter( 'seoap_ai_response' ) );
	}

	public static function cost( $model, $in, $out ) {
		$prices = self::prices();
		$p      = $prices[ $model ] ?? $prices['*'];
		return ( $in * $p[0] + $out * $p[1] ) / 1000000;
	}

	public static function month_spend() {
		global $wpdb;
		$since = gmdate( 'Y-m-01 00:00:00' );
		return (float) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(cost),0) FROM ' . SEOAP_DB::table( 'ai' ) . ' WHERE created >= %s', $since ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	public static function budget_left() {
		return (float) SEOAP_Settings::get( 'ai_budget' ) - self::month_spend();
	}

	/**
	 * One request. Returns array( text, tokens_in, tokens_out, cost ) or WP_Error.
	 */
	public static function complete( $model, $system, $prompt, $max_tokens = 800 ) {
		$creds = self::credentials();

		// Rough pre-check so one call can't run past the budget.
		$estimate = self::cost( $model, (int) ( mb_strlen( $system . $prompt ) / 2.5 ), $max_tokens );
		if ( self::budget_left() < $estimate ) {
			update_option( 'seoap_ai_blocked', 'budget', false );
			return new WP_Error( 'seoap_budget', 'بودجهٔ ماهانهٔ هوش مصنوعی تمام شده.' );
		}

		// Tests (and sites with their own gateway) can answer here.
		$pre = apply_filters( 'seoap_ai_response', null, $model, $system, $prompt );
		if ( null !== $pre ) {
			return $pre;
		}
		if ( '' === $creds['api_key'] ) {
			return new WP_Error( 'seoap_no_key', 'کلید API هوش مصنوعی تنظیم نشده.' );
		}

		// Pace to the provider's per-minute limit (learned from its 429s).
		$wait = self::gap( $model ) - ( time() - (int) ( get_option( 'seoap_ai_last', array() )[ $model ] ?? 0 ) );
		if ( $wait > 0 ) {
			if ( $wait > 75 ) {
				return new WP_Error( 'seoap_pacing', 'نوبت درخواست بعدی هنوز نرسیده.' );
			}
			if ( function_exists( 'set_time_limit' ) ) {
				set_time_limit( $wait + 120 );
			}
			sleep( $wait );
		}
		$last           = (array) get_option( 'seoap_ai_last', array() );
		$last[ $model ] = time();
		update_option( 'seoap_ai_last', $last, false );

		if ( 'anthropic' === $creds['provider'] ) {
			$response = wp_remote_post(
				'https://api.anthropic.com/v1/messages',
				array(
					'timeout' => 60,
					'headers' => array(
						'x-api-key'         => $creds['api_key'],
						'anthropic-version' => '2023-06-01',
						'content-type'      => 'application/json',
					),
					'body'    => wp_json_encode(
						array(
							'model'      => $model,
							'max_tokens' => $max_tokens,
							'system'     => $system,
							'messages'   => array( array( 'role' => 'user', 'content' => $prompt ) ),
						)
					),
				)
			);
		} else {
			$bases = array(
				'avalai' => 'https://api.avalai.ir/v1',
				'openai' => 'https://api.openai.com/v1',
			);
			$base     = 'custom' === $creds['provider'] ? untrailingslashit( $creds['base_url'] ) : ( $bases[ $creds['provider'] ] ?? $bases['avalai'] );
			$response = wp_remote_post(
				$base . '/chat/completions',
				array(
					'timeout' => 60,
					'headers' => array(
						'authorization' => 'Bearer ' . $creds['api_key'],
						'content-type'  => 'application/json',
					),
					'body'    => wp_json_encode(
						array(
							'model'                 => $model,
							'max_completion_tokens' => $max_tokens,
							'messages'              => array(
								array( 'role' => 'system', 'content' => $system ),
								array( 'role' => 'user', 'content' => $prompt ),
							),
						)
					),
				)
			);
		}

		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 ) {
			$msg = is_array( $body ) && isset( $body['error']['message'] ) ? $body['error']['message'] : mb_substr( wp_remote_retrieve_body( $response ), 0, 300 );
			// Stop asking for a while instead of burning the rest of the turn.
			$why = in_array( $code, array( 401, 403 ), true ) ? 'key' : ( in_array( $code, array( 402, 429 ), true ) ? 'rate' : ( ( 404 === $code || false !== stripos( (string) $msg, 'model' ) ) && 400 <= $code && $code < 500 ? 'model' : '' ) );
			if ( 429 === $code ) {
				self::learn_gap( $model, true );
			}
			if ( $why ) {
				update_option( 'seoap_ai_blocked', $why, false );
				update_option( 'seoap_ai_blocked_at', time(), false );
			}
			return new WP_Error( 'seoap_http', sprintf( 'خطای API (%d): %s', $code, $msg ) );
		}
		delete_option( 'seoap_ai_blocked' );
		self::learn_gap( $model, false );

		$text = self::reply_text( $body );
		$in   = (int) ( $body['usage']['prompt_tokens'] ?? $body['usage']['input_tokens'] ?? 0 );
		$out  = (int) ( $body['usage']['completion_tokens'] ?? $body['usage']['output_tokens'] ?? 0 );
		if ( ! $in && ! $out ) { // Gateway didn't report usage: count conservatively.
			$in  = (int) ( mb_strlen( $system . $prompt ) / 2.5 );
			$out = (int) ( mb_strlen( $text ) / 2.5 );
		}
		if ( '' === trim( $text ) ) {
			$finish = (string) ( $body['choices'][0]['finish_reason'] ?? $body['stop_reason'] ?? '' );
			$raw    = mb_substr( preg_replace( '/\s+/', ' ', wp_remote_retrieve_body( $response ) ), 0, 400 );
			return new WP_Error( 'seoap_empty', 'پاسخ خالی از هوش مصنوعی' . ( '' !== $finish ? ' (' . $finish . ')' : '' ) . ': ' . $raw, array( 'in' => $in, 'out' => $out, 'cost' => self::cost( $model, $in, $out ), 'finish' => $finish ) );
		}
		return array( $text, $in, $out, self::cost( $model, $in, $out ) );
	}

	/**
	 * The reply text in any of the shapes gateways use: a plain string, an
	 * array of content parts (OpenAI style), or Anthropic's content blocks.
	 */
	public static function reply_text( $body ) {
		$parts = array();
		if ( isset( $body['choices'][0]['message'] ) ) {
			$msg = $body['choices'][0]['message'];
			$parts[] = $msg['content'] ?? '';
			if ( empty( $msg['content'] ) && ! empty( $msg['refusal'] ) ) {
				$parts[] = $msg['refusal'];
			}
		} elseif ( isset( $body['choices'][0]['text'] ) ) {
			$parts[] = $body['choices'][0]['text'];
		}
		if ( isset( $body['content'] ) ) {
			$parts[] = $body['content'];
		}
		$out = '';
		foreach ( $parts as $p ) {
			if ( is_string( $p ) ) {
				$out .= $p;
			} elseif ( is_array( $p ) ) {
				foreach ( $p as $block ) {
					if ( is_string( $block ) ) {
						$out .= $block;
					} elseif ( is_array( $block ) && isset( $block['text'] ) && 'thinking' !== ( $block['type'] ?? '' ) ) {
						$out .= is_array( $block['text'] ) ? (string) ( $block['text']['value'] ?? '' ) : (string) $block['text'];
					}
				}
			}
		}
		return $out;
	}

	/** Seconds to keep between two requests to a model (0 = no limit seen). */
	public static function gap( $model ) {
		$gaps = (array) get_option( 'seoap_ai_gap', array() );
		return (int) ( $gaps[ $model ]['gap'] ?? 0 );
	}

	/**
	 * A 429 doubles the spacing (at least 62 s: one request a minute, the
	 * lowest tier). Every 20 clean requests halve it again, so a raised
	 * account limit is picked up without anyone touching the settings.
	 */
	public static function learn_gap( $model, $limited ) {
		$gaps = (array) get_option( 'seoap_ai_gap', array() );
		$g    = $gaps[ $model ] ?? array( 'gap' => 0, 'ok' => 0 );
		if ( $limited ) {
			$g = array( 'gap' => min( 300, max( 62, $g['gap'] * 2 ) ), 'ok' => 0 );
		} elseif ( $g['gap'] > 0 && ++$g['ok'] >= 20 ) {
			$g = array( 'gap' => $g['gap'] >= 10 ? (int) ( $g['gap'] / 2 ) : 0, 'ok' => 0 );
		}
		$gaps[ $model ] = $g;
		update_option( 'seoap_ai_gap', $gaps, false );
	}

	/** Seconds to wait after each kind of refusal before trying again. */
	public static function backoff( $why ) {
		$waits = array( 'key' => 6 * HOUR_IN_SECONDS, 'model' => 6 * HOUR_IN_SECONDS, 'rate' => 2 * MINUTE_IN_SECONDS );
		return $waits[ $why ] ?? 0;
	}

	/**
	 * Free check: lists the models the key can use (no tokens spent).
	 * Returns array( ok, message, models[] ).
	 */
	public static function test() {
		$c = self::credentials();
		if ( '' === $c['api_key'] ) {
			return array( false, 'کلید API تنظیم نشده.', array() );
		}
		if ( 'anthropic' === $c['provider'] ) {
			$r = wp_remote_get( 'https://api.anthropic.com/v1/models?limit=100', array( 'timeout' => 20, 'headers' => array( 'x-api-key' => $c['api_key'], 'anthropic-version' => '2023-06-01' ) ) );
		} else {
			$bases = array( 'avalai' => 'https://api.avalai.ir/v1', 'openai' => 'https://api.openai.com/v1' );
			$base  = 'custom' === $c['provider'] ? untrailingslashit( $c['base_url'] ) : ( $bases[ $c['provider'] ] ?? $bases['avalai'] );
			$r     = wp_remote_get( $base . '/models', array( 'timeout' => 20, 'headers' => array( 'authorization' => 'Bearer ' . $c['api_key'] ) ) );
		}
		if ( is_wp_error( $r ) ) {
			return array( false, 'اتصال برقرار نشد: ' . $r->get_error_message(), array() );
		}
		$code = (int) wp_remote_retrieve_response_code( $r );
		$body = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( $code < 200 || $code >= 300 ) {
			$msg = is_array( $body ) && isset( $body['error']['message'] ) ? $body['error']['message'] : mb_substr( wp_remote_retrieve_body( $r ), 0, 200 );
			return array( false, sprintf( 'کلید پذیرفته نشد (%d): %s', $code, $msg ), array() );
		}
		$ids = array();
		foreach ( (array) ( $body['data'] ?? array() ) as $m ) {
			if ( ! empty( $m['id'] ) ) {
				$ids[] = (string) $m['id'];
			}
		}
		return array( true, 'کلید پذیرفته شد.', $ids );
	}

	/** Pulls the first JSON object out of a reply (models sometimes add a fence or a sentence). */
	public static function json( $text ) {
		$text = trim( preg_replace( '/^```(?:json)?\s*|\s*```$/m', '', trim( $text ) ) );
		$data = json_decode( $text, true );
		if ( ! is_array( $data ) && preg_match( '/\{.*\}/su', $text, $m ) ) {
			$data = json_decode( $m[0], true );
		}
		return is_array( $data ) ? $data : null;
	}
}
