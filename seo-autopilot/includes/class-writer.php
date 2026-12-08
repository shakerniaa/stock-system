<?php
/**
 * Phase 2: writes what the template fixes can't — a fuller title, a real
 * description, more body text for thin pages — with a language model.
 *
 * Guardrails (every one is checked on the reply, not trusted to the prompt):
 *  - The model only gets facts the site already has; any number in the
 *    reply that isn't in those facts rejects the reply.
 *  - Length limits come from the rule book; a value that would duplicate
 *    another page is rejected.
 *  - Banned claims (superlatives, "new" for used goods…) reject the reply.
 *  - What the owner wrote is never overwritten: a better version goes to
 *    the review queue. Body text is added after the existing text, never
 *    in its place.
 *  - Daily cap on AI writes (Google's scaled-content policy) and a monthly
 *    dollar budget; each page/fact set is tried once.
 *  - A write only counts when the re-fetched page passes (the auditor
 *    checks it again because the page is marked dirty).
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Writer {

	const BODY_TYPES = array( 'product', 'post', 'page' );

	/**
	 * Works through pages that still fail until $deadline (unix time) or the
	 * call limit. Returns how many calls were made.
	 */
	public static function run( $deadline, $max_calls = 2 ) {
		if ( ! SEOAP_Settings::get( 'ai_enabled' ) || ! SEOAP_AI::available() ) {
			return 0;
		}
		$blocked = get_option( 'seoap_ai_blocked' );
		if ( $blocked && time() - (int) get_option( 'seoap_ai_blocked_at' ) < SEOAP_AI::backoff( $blocked ) ) {
			return 0; // A rejected key or a rate limit won't clear in five minutes.
		}
		if ( SEOAP_AI::budget_left() <= 0 ) {
			return 0;
		}

		$calls = 0;
		foreach ( self::jobs() as $job ) {
			if ( $calls && ( SEOAP_AI::gap( (string) SEOAP_Settings::get( 'ai_model' ) ) || SEOAP_AI::gap( (string) SEOAP_Settings::get( 'ai_model_body' ) ) ) ) {
				break; // A per-minute limit is in force: one request per turn.
			}
			if ( $calls >= $max_calls || time() >= $deadline || self::writes_today() >= (int) SEOAP_Settings::get( 'ai_daily' ) ) {
				break;
			}
			$calls += self::process( $job );
			if ( get_option( 'seoap_ai_blocked' ) ) {
				break; // Key rejected or budget spent: stop for this turn.
			}
		}
		return $calls;
	}

	/** AI writes (applied or proposed) since midnight, site time. */
	public static function writes_today() {
		global $wpdb;
		$since = get_gmt_from_date( wp_date( 'Y-m-d 00:00:00' ) );
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . SEOAP_DB::table( 'ai' ) . " WHERE created >= %s AND status IN ('applied','proposed')", $since ) ); // phpcs:ignore WordPress.DB.PreparedSQL
	}

	/* ---- what needs writing ---------------------------------------------- */

	/**
	 * One job per page and kind: 'meta' (title and/or description) or 'body'.
	 * Ordered: errors first, then shop pages, then the rest.
	 */
	public static function jobs() {
		$failing = array();
		foreach ( SEOAP_DB::failing() as $row ) {
			$failing[ (int) $row['page_id'] ][ $row['rule_id'] ] = $row;
		}

		$jobs = array();
		foreach ( $failing as $page_id => $rules ) {
			$page = SEOAP_DB::page( $page_id );
			if ( ! $page || ! in_array( $page['obj_type'], array( 'post', 'term' ), true ) || ! $page['indexable'] ) {
				continue; // The home page is the owner's call.
			}
			if ( isset( $rules['name_cannibal'] ) || SEOAP_DB::open_review( $page_id ) ) {
				continue; // Waiting on the owner: don't spend on it yet.
			}

			$fields = array();
			foreach ( array( 'title' => SEOAP_Fixer::TITLE_RULES, 'desc' => SEOAP_Fixer::DESC_RULES ) as $field => $list ) {
				if ( ! array_intersect_key( $rules, array_flip( $list ) ) ) {
					continue;
				}
				$mode = self::meta_mode( $page, $field );
				if ( $mode ) {
					$fields[ $field ] = $mode;
				}
			}
			if ( $fields && SEOAP_SEO_Plugin::can_write_meta() ) {
				$jobs[] = array( 'page' => $page, 'kind' => 'meta', 'fields' => $fields, 'rules' => array_keys( $rules ) );
			}

			if ( isset( $rules['thin_content'] ) && 'post' === $page['obj_type'] && in_array( substr( $page['subtype'], 5 ), self::BODY_TYPES, true ) && self::body_allowed( (int) $page['obj_id'] ) ) {
				$jobs[] = array( 'page' => $page, 'kind' => 'body', 'rules' => array( 'thin_content' ) );
			}
		}

		$rank = function ( $job ) {
			$shop = 'post:product' === $job['page']['subtype'] || ( 'term' === $job['page']['obj_type'] && 0 === strpos( $job['page']['subtype'], 'term:product' ) );
			return ( 'meta' === $job['kind'] ? 0 : 2 ) + ( $shop ? 0 : 1 );
		};
		usort(
			$jobs,
			function ( $a, $b ) use ( $rank ) {
				return $rank( $a ) <=> $rank( $b );
			}
		);
		return $jobs;
	}

	/**
	 * Pages where added prose doesn't belong: the blog index, legal pages,
	 * shop/cart/account pages, and pages a theme template or a form draws.
	 */
	public static function body_allowed( $post_id ) {
		$skip = array( (int) get_option( 'page_for_posts' ), (int) get_option( 'page_on_front' ), (int) get_option( 'wp_page_for_privacy_policy' ) );
		if ( function_exists( 'wc_get_page_id' ) ) {
			foreach ( array( 'shop', 'cart', 'checkout', 'myaccount', 'terms' ) as $wc ) {
				$skip[] = (int) wc_get_page_id( $wc );
			}
		}
		$content = (string) get_post_field( 'post_content', $post_id );
		$allowed = ! in_array( $post_id, $skip, true ) && ! SEOAP_Fixer::is_sample_page( $post_id );
		if ( $allowed && 'page' === get_post_type( $post_id ) ) {
			// A page drawn by a theme template, or built around a form/shortcode, isn't prose.
			$template = (string) get_post_meta( $post_id, '_wp_page_template', true );
			$allowed  = ( '' === $template || 'default' === $template )
				&& ! preg_match( '/\[[a-z_\-]+[\s\]]|<!-- wp:(shortcode|[a-z\-]+\/[a-z\-]*form)|<form/i', $content );
		}
		return (bool) apply_filters( 'seoap_ai_body_allowed', $allowed, $post_id );
	}

	/**
	 * 'auto' when the plugin may write the field, 'review' when the owner's
	 * own value would be replaced, '' when the field is off limits.
	 */
	private static function meta_mode( $page, $field ) {
		$key  = '_seoap_' . $field;
		$last = SEOAP_DB::last_change( $page['id'], $key );
		if ( $last && ( $last['reverted'] || 'auto' !== $last['source'] ) ) {
			return ''; // The owner undid it, or AI / the owner already had its turn.
		}
		if ( '' !== SEOAP_SEO_Plugin::own_value( $page['obj_type'], (int) $page['obj_id'], $field ) ) {
			return 'review';
		}
		return 'auto';
	}

	/* ---- one job --------------------------------------------------------- */

	/** Returns 1 when a model call was made, 0 when the job was skipped. */
	public static function process( $job ) {
		$page  = $job['page'];
		$facts = self::facts( $page );
		if ( ! $facts ) {
			return 0;
		}

		$wanted      = 'meta' === $job['kind'] ? array_keys( $job['fields'] ) : array( 'body' );
		$fingerprint = md5( $job['kind'] . implode( ',', $wanted ) . $facts['text'] . SEOAP_Rules::version() );
		if ( SEOAP_DB::ai_tried( (int) $page['id'], $job['kind'], $fingerprint ) ) {
			return 0;
		}

		$fast  = (string) SEOAP_Settings::get( 'ai_model' );
		$model = 'meta' === $job['kind'] ? $fast : (string) SEOAP_Settings::get( 'ai_model_body' );
		if ( $model !== $fast && time() - (int) get_option( 'seoap_ai_body_fallback' ) < DAY_IN_SECONDS ) {
			$model = $fast; // The account can't use the body model right now.
		}
		$system = self::system_prompt();
		$prompt = 'meta' === $job['kind'] ? self::meta_prompt( $page, $facts, $wanted ) : self::body_prompt( $page, $facts );
		$max    = 'meta' === $job['kind'] ? 1500 : 4000; // Room for models that think before answering; only used tokens are billed.

		$tokens_in = 0;
		$tokens_out = 0;
		$cost       = 0.0;
		$problems   = array();
		$result     = null;

		for ( $try = 0; $try < 2; $try++ ) {
			$ask   = $try ? $prompt . "\n\nپاسخ قبلی رد شد چون: " . implode( '؛ ', $problems ) . "\nدوباره بنویس و این ایرادها را نداشته باش." : $prompt;
			$reply = SEOAP_AI::complete( $model, $system, $ask, $max );
			if ( is_wp_error( $reply ) && $model !== $fast && in_array( get_option( 'seoap_ai_blocked' ), array( 'model', 'key' ), true ) ) {
				// Lower access tiers often allow only the small model: use it, and remember for a day.
				delete_option( 'seoap_ai_blocked' );
				update_option( 'seoap_ai_body_fallback', time(), false );
				$model = $fast;
				$reply = SEOAP_AI::complete( $model, $system, $ask, $max );
			}
			if ( is_wp_error( $reply ) && 'seoap_pacing' === $reply->get_error_code() ) {
				return 0; // Not this page's fault: try it on a later turn.
			}
			if ( is_wp_error( $reply ) && 'seoap_empty' === $reply->get_error_code() && 0 === $try && 'length' === ( $reply->get_error_data()['finish'] ?? '' ) ) {
				$extra       = (array) $reply->get_error_data();
				$tokens_in  += (int) $extra['in'];
				$tokens_out += (int) $extra['out'];
				$cost       += (float) $extra['cost'];
				$reply       = SEOAP_AI::complete( $model, $system, $ask, $max * 2 ); // Ran out of room thinking: once more with double.
			}
			if ( is_wp_error( $reply ) ) {
				$extra       = (array) $reply->get_error_data();
				$tokens_in  += (int) ( $extra['in'] ?? 0 );
				$tokens_out += (int) ( $extra['out'] ?? 0 );
				$cost       += (float) ( $extra['cost'] ?? 0 );
				SEOAP_DB::ai_record( array( 'page_id' => $page['id'], 'kind' => $job['kind'], 'model' => $model, 'fingerprint' => $fingerprint, 'tokens_in' => $tokens_in, 'tokens_out' => $tokens_out, 'cost' => $cost, 'status' => 'error', 'note' => $reply->get_error_message() ) );
				return 1;
			}
			$tokens_in  += $reply[1];
			$tokens_out += $reply[2];
			$cost       += $reply[3];

			$data     = SEOAP_AI::json( $reply[0] );
			$problems = array();
			$result   = $data ? self::validate( $job['kind'], $data, $wanted, $page, $facts, $problems ) : null;
			if ( ! $data ) {
				$problems[] = 'خروجی JSON معتبر نبود';
			}
			if ( $result && ! $problems ) {
				break;
			}
		}

		$record = array( 'page_id' => $page['id'], 'kind' => $job['kind'], 'model' => $model, 'fingerprint' => $fingerprint, 'tokens_in' => $tokens_in, 'tokens_out' => $tokens_out, 'cost' => $cost );
		if ( $problems || ! $result ) {
			SEOAP_DB::ai_record( $record + array( 'status' => 'rejected', 'note' => implode( '؛ ', $problems ) ) );
			return 1;
		}

		$status = 'meta' === $job['kind'] ? self::apply_meta( $job, $result ) : self::apply_body( $job, $result['body'], $facts );
		SEOAP_DB::ai_record( $record + array( 'status' => $status, 'note' => wp_json_encode( $result, JSON_UNESCAPED_UNICODE ) ) );
		return 1;
	}

	/* ---- facts ----------------------------------------------------------- */

	/**
	 * What the site itself knows about the page, as labelled lines. The
	 * model gets nothing else, and the number check compares against this.
	 */
	public static function facts( $page ) {
		$lines = array();
		$name  = '';
		$kind  = SEOAP_Inventory::kind_label( $page['subtype'] );
		$own   = '';

		if ( 'term' === $page['obj_type'] ) {
			$term = get_term( (int) $page['obj_id'] );
			if ( ! $term || is_wp_error( $term ) ) {
				return null;
			}
			$name    = $term->name;
			$lines[] = 'نام: ' . $name;
			if ( $term->parent ) {
				$parent = get_term( $term->parent );
				if ( $parent && ! is_wp_error( $parent ) ) {
					$lines[] = 'زیرمجموعهٔ: ' . $parent->name;
				}
			}
			$lines[] = 'تعداد موارد: ' . (int) $term->count;
			$children = get_terms( array( 'taxonomy' => $term->taxonomy, 'parent' => $term->term_id, 'hide_empty' => true, 'fields' => 'names' ) );
			if ( $children && ! is_wp_error( $children ) ) {
				$lines[] = 'زیرشاخه‌ها: ' . implode( '، ', array_slice( $children, 0, 12 ) );
			}
			$items = get_posts( array( 'post_type' => 'any', 'post_status' => 'publish', 'posts_per_page' => 12, 'fields' => 'ids', 'tax_query' => array( array( 'taxonomy' => $term->taxonomy, 'terms' => $term->term_id ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( $items ) {
				$lines[] = 'نمونه موارد: ' . implode( '، ', array_map( array( __CLASS__, 'plain_title' ), $items ) );
			}
			$own = SEOAP_Parser::clean( wp_strip_all_tags( (string) $term->description ) );
		} else {
			$post = get_post( (int) $page['obj_id'] );
			if ( ! $post ) {
				return null;
			}
			$name    = self::plain_title( $post->ID );
			$lines[] = 'نام: ' . $name;

			if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
				$product = wc_get_product( $post->ID );
				foreach ( array( 'product_cat' => 'دسته', 'product_brand' => 'برند' ) as $tax => $label ) {
					$names = taxonomy_exists( $tax ) ? wp_get_post_terms( $post->ID, $tax, array( 'fields' => 'names' ) ) : array();
					if ( $names && ! is_wp_error( $names ) ) {
						$lines[] = $label . ': ' . implode( '، ', $names );
					}
				}
				if ( $product ) {
					foreach ( $product->get_attributes() as $attr ) {
						$values = $attr->is_taxonomy() ? wc_get_product_terms( $post->ID, $attr->get_name(), array( 'fields' => 'names' ) ) : $attr->get_options();
						if ( $values ) {
							$lines[] = wc_attribute_label( $attr->get_name() ) . ': ' . implode( '، ', (array) $values );
						}
					}
					$lines[] = 'موجودی: ' . ( $product->is_in_stock() ? 'موجود' : 'ناموجود' );
				}
				$short = SEOAP_Parser::clean( wp_strip_all_tags( (string) $post->post_excerpt ) );
				if ( '' !== $short ) {
					$lines[] = 'توضیح کوتاه: ' . mb_substr( $short, 0, 600 );
				}
			} else {
				$terms = wp_get_post_terms( $post->ID, get_object_taxonomies( $post->post_type ), array( 'fields' => 'names' ) );
				if ( $terms && ! is_wp_error( $terms ) ) {
					$lines[] = 'موضوع‌ها: ' . implode( '، ', array_slice( $terms, 0, 8 ) );
				}
			}
			$own = SEOAP_Parser::clean( wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( (string) $post->post_content ) ) ) );
			if ( mb_strlen( $own ) < 40 && ! empty( $page['data']['lead'] ) ) {
				$own = (string) $page['data']['lead']; // Text the theme prints for this page.
			}
		}

		if ( '' !== $own ) {
			$lines[] = 'متن فعلی صفحه: ' . mb_substr( $own, 0, 2500 );
		}
		$extra = (array) apply_filters( 'seoap_ai_facts', array(), $page );
		$lines = array_merge( $lines, $extra );

		return array(
			'name'  => $name,
			'kind'  => $kind,
			'own'   => $own,
			'lines' => $lines,
			'text'  => implode( "\n", $lines ),
		);
	}

	public static function plain_title( $post_id ) {
		return SEOAP_Parser::clean( html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ) );
	}

	/* ---- prompts --------------------------------------------------------- */

	public static function site_brief() {
		$brief = (string) apply_filters( 'seoap_ai_brief', trim( (string) SEOAP_Settings::get( 'ai_brief' ) ) );
		return '' !== trim( $brief ) ? $brief : (string) get_bloginfo( 'description' );
	}

	/** Same for every call (so providers can cache it). */
	public static function system_prompt() {
		$t = SEOAP_Rules::get( 'title_length' );
		$d = SEOAP_Rules::get( 'desc_length' );
		$banned = implode( '، ', self::banned_phrases() );
		return 'تو ویراستار سئوی فارسی سایت «' . get_bloginfo( 'name' ) . '» هستی. ' . self::site_brief() . "\n"
			. "قواعد ثابت:\n"
			. "- فقط از اطلاعاتی که داده می‌شود استفاده کن. هیچ عدد، مشخصهٔ فنی، قیمت، مدت گارانتی، زمان ارسال یا ادعایی را که در اطلاعات نیست ننویس.\n"
			. "- قیمت را ننویس؛ قیمت‌ها عوض می‌شوند.\n"
			. '- این عبارت‌ها ممنوع‌اند: ' . $banned . "\n"
			. "- فارسی روان و طبیعی بنویس، با نیم‌فاصلهٔ درست. نام برند و مدل را همان‌طور که در اطلاعات آمده بنویس.\n"
			. "- برای انسان بنویس، نه برای موتور جستجو: کلمهٔ کلیدی را تکرار نکن و فهرست کلمه نساز.\n"
			. '- عنوان (title): بین ' . ( (int) $t['min'] + 8 ) . ' و ' . ( (int) $t['max'] - 5 ) . " نویسه؛ نام اصلی صفحه اول بیاید و قصد جستجو (مثلاً «قیمت و خرید» برای فروشگاه، «راهنما» برای مقاله) روشن باشد.\n"
			. '- توضیح (description): بین ' . ( (int) $d['min'] + 40 ) . ' و ' . min( 158, (int) $d['max'] ) . " نویسه؛ یک یا دو جملهٔ کامل که بگوید کاربر در این صفحه چه پیدا می‌کند.\n"
			. '- خروجی فقط یک شیء JSON باشد، بدون توضیح اضافه.';
	}

	private static function page_context( $page, $facts ) {
		return 'نوع صفحه: ' . $facts['kind'] . "\nنشانی: " . rawurldecode( $page['url'] ) . "\nاطلاعات صفحه:\n" . $facts['text'];
	}

	private static function meta_prompt( $page, $facts, $fields ) {
		$keys = array();
		if ( in_array( 'title', $fields, true ) ) {
			$keys[] = '"title": "…"';
		}
		if ( in_array( 'desc', $fields, true ) ) {
			$keys[] = '"description": "…"';
		}
		return self::page_context( $page, $facts )
			. "\n\nعنوان فعلی در نتیجهٔ گوگل: " . ( $page['data']['title'] ?? '' )
			. "\nتوضیح فعلی: " . ( $page['data']['desc'] ?? '' )
			. "\n\nبرای این صفحه بنویس و فقط این JSON را برگردان: {" . implode( ', ', $keys ) . '}';
	}

	public static function body_words_needed( $page ) {
		$type   = substr( $page['subtype'], 5 );
		$limits = (array) SEOAP_Settings::get( 'thin_words' );
		$min    = (int) ( $limits[ $type ] ?? $limits['post'] ?? 300 );
		return max( 120, $min - (int) ( $page['data']['words'] ?? 0 ) + 40 );
	}

	private static function body_prompt( $page, $facts ) {
		$need = self::body_words_needed( $page );
		$type = substr( $page['subtype'], 5 );
		$plan = 'product' === $type
			? 'بخش‌ها: معرفی کوتاه دستگاه، توضیح مشخصات داده‌شده به زبان ساده (هر مشخصه به چه کاری می‌آید)، برای چه کسانی و چه کارهایی مناسب است. از وضعیت ظاهری، نتیجهٔ تست یا گارانتی همین دستگاه چیزی ننویس؛ این‌ها را فقط فروشگاه می‌داند.'
			: 'بخش‌ها: پاسخ مستقیم به اینکه این صفحه دربارهٔ چیست، سپس جزئیات و نکته‌های کاربردی بر پایهٔ اطلاعات داده‌شده.';
		return self::page_context( $page, $facts )
			. "\n\nمتن تکمیلی این صفحه را بنویس؛ بعد از متن فعلی صفحه نمایش داده می‌شود، پس متن فعلی را تکرار نکن."
			. "\nدست‌کم {$need} و حداکثر " . ( $need * 2 ) . ' کلمه. ' . $plan
			. "\nHTML ساده: فقط p و h2 و h3 و ul و li و strong. بدون لینک و بدون h1. اگر اطلاعات کم است، کوتاه‌تر ولی دقیق بنویس."
			. "\nفقط این JSON را برگردان: {\"body\": \"…HTML…\"}";
	}

	/* ---- checks on the reply --------------------------------------------- */

	public static function banned_phrases() {
		return (array) apply_filters( 'seoap_ai_banned', array( 'بهترین قیمت', 'ارزان‌ترین', 'ارزانترین', 'بی‌نظیر', 'بی نظیر', 'تضمین بهترین', 'شمارهٔ یک', 'شماره یک', 'فوق‌العاده‌ترین', 'رتبهٔ اول' ) );
	}

	/** Every number written with digits, Persian or Latin, as Latin digits. */
	public static function numbers( $text ) {
		$text = strtr( (string) $text, array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) );
		$text = str_replace( array( '٫', '/' ), '.', $text );
		preg_match_all( '/\d+(?:\.\d+)?/', $text, $m );
		return array_unique( $m[0] );
	}

	/**
	 * Returns the cleaned result, or null; reasons go into $problems (they
	 * are sent back to the model once).
	 */
	public static function validate( $kind, $data, $wanted, $page, $facts, &$problems ) {
		$out     = array();
		$allowed = self::numbers( $facts['text'] . ' ' . self::site_brief() . ' ' . get_bloginfo( 'name' ) );
		$texts   = array();

		if ( 'meta' === $kind ) {
			$bounds = array( 'title' => SEOAP_Rules::get( 'title_length' ), 'desc' => SEOAP_Rules::get( 'desc_length' ) );
			foreach ( $wanted as $field ) {
				$value = SEOAP_Parser::clean( wp_strip_all_tags( (string) ( $data[ 'title' === $field ? 'title' : 'description' ] ?? '' ) ) );
				$len   = mb_strlen( $value );
				$label = 'title' === $field ? 'عنوان' : 'توضیح';
				if ( $len < (int) $bounds[ $field ]['min'] || $len > (int) $bounds[ $field ]['max'] ) {
					$problems[] = sprintf( '%s %d نویسه است؛ باید بین %d و %d باشد', $label, $len, $bounds[ $field ]['min'], $bounds[ $field ]['max'] );
				}
				if ( self::taken( $field, $value, (int) $page['id'] ) ) {
					$problems[] = $label . ' با صفحهٔ دیگری از سایت یکی است';
				}
				$out[ $field ] = $value;
				$texts[]       = $value;
			}
			if ( isset( $out['title'] ) && '' !== $facts['name'] && ! self::mentions( $out['title'], $facts['name'] ) ) {
				$problems[] = 'عنوان باید نام صفحه («' . $facts['name'] . '») را داشته باشد';
			}
		} else {
			$html = wp_kses( (string) ( $data['body'] ?? '' ), array( 'p' => array(), 'h2' => array(), 'h3' => array(), 'ul' => array(), 'ol' => array(), 'li' => array(), 'strong' => array(), 'em' => array(), 'br' => array() ) );
			$html = trim( $html );
			$text = SEOAP_Parser::clean( wp_strip_all_tags( str_replace( '><', '> <', $html ) ) );
			$words = count( preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) );
			$need  = self::body_words_needed( $page );
			if ( $words < $need * 0.8 ) {
				$problems[] = sprintf( 'متن %d کلمه است؛ دست‌کم %d کلمه لازم است', $words, $need );
			}
			if ( preg_match( '/<a\s|<h1|<script/i', (string) ( $data['body'] ?? '' ) ) ) {
				$problems[] = 'لینک یا h1 یا اسکریپت مجاز نیست';
			}
			$out['body'] = $html;
			$texts[]     = $text;
		}

		$all = implode( ' ', $texts );
		$bad = array_diff( self::numbers( $all ), $allowed );
		if ( $bad ) {
			$problems[] = 'این عددها در اطلاعات صفحه نیستند: ' . implode( '، ', $bad );
		}
		foreach ( self::banned_phrases() as $phrase ) {
			if ( false !== mb_stripos( $all, $phrase ) ) {
				$problems[] = 'عبارت ممنوع: «' . $phrase . '»';
			}
		}
		foreach ( (array) apply_filters( 'seoap_ai_banned_patterns', array() ) as $pattern => $why ) {
			if ( preg_match( $pattern, $all ) ) {
				$problems[] = $why;
			}
		}
		return $out;
	}

	/** The title names the page: all of a short name, or most words of a long one. */
	private static function mentions( $text, $name ) {
		$t = SEOAP_Parser::normalize( $text );
		$n = SEOAP_Parser::normalize( $name );
		if ( false !== mb_strpos( $t, $n ) ) {
			return true;
		}
		$words = array_filter( preg_split( '/[\s\-–|،,()]+/u', $n ), function ( $w ) {
			return mb_strlen( $w ) > 1;
		} );
		if ( ! $words ) {
			return true;
		}
		$hit = 0;
		foreach ( $words as $w ) {
			$hit += false !== mb_strpos( $t, $w ) ? 1 : 0;
		}
		return $hit / count( $words ) >= 0.6;
	}

	private static function taken( $field, $value, $page_id ) {
		$norm = SEOAP_Parser::normalize( $value );
		foreach ( SEOAP_DB::pages( "obj_type <> 'site'" ) as $p ) {
			if ( (int) $p['id'] !== $page_id && ! empty( $p['data'][ $field ] ) && SEOAP_Parser::normalize( $p['data'][ $field ] ) === $norm ) {
				return true;
			}
		}
		return false;
	}

	/* ---- applying -------------------------------------------------------- */

	private static function apply_meta( $job, $result ) {
		$page    = $job['page'];
		$applied = false;
		$review  = array();
		foreach ( $result as $field => $value ) {
			if ( 'review' === $job['fields'][ $field ] ) {
				$review[ $field ] = $value;
				continue;
			}
			self::write_meta( $page, $field, $value, 'ai', implode( ',', array_intersect( $job['rules'], 'title' === $field ? SEOAP_Fixer::TITLE_RULES : SEOAP_Fixer::DESC_RULES ) ) );
			$applied = true;
		}
		if ( $review ) {
			$labels  = array( 'title' => 'عنوان', 'desc' => 'توضیح' );
			$summary = array();
			foreach ( $review as $field => $value ) {
				$summary[] = $labels[ $field ] . ' فعلی (نوشتهٔ شما): «' . ( $page['data'][ $field ] ?? '' ) . '» ← پیشنهاد: «' . $value . '»';
			}
			SEOAP_DB::add_review( $page['id'], 'ai_meta', 'ai_meta', array( 'summary' => implode( "\n", $summary ), 'values' => $review ) );
		}
		if ( $applied ) {
			SEOAP_DB::update_page( $page['id'], array( 'dirty' => 1 ) );
		}
		return $applied ? 'applied' : 'proposed';
	}

	/**
	 * Writes our title/description for a page. When it upgrades an earlier
	 * template fix, the original value it stands in for is kept, so the
	 * page still recognises what it replaces.
	 */
	public static function write_meta( $page, $field, $value, $source, $rule_id ) {
		$type    = $page['obj_type'];
		$id      = (int) $page['obj_id'];
		$key     = '_seoap_' . $field;
		$current = (string) ( $page['data'][ $field ] ?? '' );
		$ours    = 'term' === $type ? get_term_meta( $id, $key, true ) : get_post_meta( $id, $key, true );
		$replaces = '' !== (string) $ours ? ( 'term' === $type ? get_term_meta( $id, $key . '_replaces', true ) : get_post_meta( $id, $key . '_replaces', true ) ) : $current;

		SEOAP_Fixer::set_meta( $type, $id, $key, $value );
		SEOAP_Fixer::set_meta( $type, $id, $key . '_replaces', (string) $replaces );
		SEOAP_DB::log_change(
			array(
				'page_id'   => $page['id'],
				'rule_id'   => $rule_id,
				'obj_type'  => $type,
				'obj_id'    => $id,
				'meta_key'  => $key,
				'old_value' => $current,
				'new_value' => $value,
				'source'    => $source,
			)
		);
		update_option( 'seoap_site_pass_needed', 1, false );
	}

	private static function apply_body( $job, $html, $facts ) {
		$page  = $job['page'];
		$empty = mb_strlen( $facts['own'] ) < 40 && '' === trim( wp_strip_all_tags( (string) get_post_field( 'post_content', (int) $page['obj_id'] ) ) );
		$auto  = 'auto' === SEOAP_Settings::get( 'ai_body_mode' ) || ( 'empty' === SEOAP_Settings::get( 'ai_body_mode' ) && $empty && 'post:product' === $page['subtype'] );
		if ( $auto ) {
			self::write_body( $page, $html, 'ai' );
			return 'applied';
		}
		$preview = mb_substr( SEOAP_Parser::clean( wp_strip_all_tags( str_replace( '><', '> <', $html ) ) ), 0, 220 );
		SEOAP_DB::add_review( $page['id'], 'thin_content', 'ai_body', array( 'summary' => 'افزودن متن تکمیلی (' . number_format_i18n( count( preg_split( '/\s+/u', wp_strip_all_tags( $html ), -1, PREG_SPLIT_NO_EMPTY ) ) ) . ' کلمه) بعد از متن فعلی: ' . $preview . '…', 'html' => $html ) );
		return 'proposed';
	}

	/** Adds the text after what the page already has; the old content is logged for undo. */
	public static function write_body( $page, $html, $source ) {
		$id  = (int) $page['obj_id'];
		$old = (string) get_post_field( 'post_content', $id );
		$new = trim( $old . "\n\n<!-- seoap -->\n" . $html . "\n<!-- /seoap -->" );
		$kses = false !== has_filter( 'content_save_pre', 'wp_filter_post_kses' );
		kses_remove_filters(); // Already filtered to a few tags above; keep the comment markers.
		wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $new ) ) );
		if ( $kses ) {
			kses_init_filters();
		}
		SEOAP_DB::log_change(
			array(
				'page_id'   => $page['id'],
				'rule_id'   => 'thin_content',
				'obj_type'  => 'post',
				'obj_id'    => $id,
				'meta_key'  => 'post_content',
				'old_value' => $old,
				'new_value' => $html,
				'source'    => $source,
			)
		);
		SEOAP_DB::update_page( $page['id'], array( 'dirty' => 1 ) );
	}
}
