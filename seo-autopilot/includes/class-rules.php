<?php
/**
 * The rule book. Rule metadata (title, severity, which pages it applies
 * to, how it gets fixed) lives in rules.json, versioned apart from the
 * code; a new version makes every page be checked again. The checks
 * themselves are the methods below, named check_<rule id>.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Rules {

	private static $book = null;

	public static function book() {
		if ( null === self::$book ) {
			$json       = json_decode( (string) file_get_contents( SEOAP_DIR . 'rules.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			self::$book = array( 'version' => (int) ( $json['version'] ?? 0 ), 'rules' => array() );
			foreach ( (array) ( $json['rules'] ?? array() ) as $rule ) {
				self::$book['rules'][ $rule['id'] ] = $rule + array( 'scope' => 'page', 'indexable_only' => false );
			}
		}
		return self::$book;
	}

	public static function version() {
		return self::book()['version'];
	}

	public static function all() {
		return self::book()['rules'];
	}

	public static function get( $id ) {
		return self::book()['rules'][ $id ] ?? null;
	}

	/** Does the rule apply to this kind of page ("post:product", "term:product_tag", "home", "site")? */
	public static function applies( $rule, $subtype ) {
		foreach ( (array) $rule['applies'] as $pattern ) {
			if ( $pattern === $subtype || ( '*' === substr( $pattern, -1 ) && 0 === strpos( $subtype, substr( $pattern, 0, -1 ) ) ) ) {
				return true;
			}
		}
		return false;
	}

	public static function fix_label( $fix ) {
		$labels = array(
			'auto'   => 'خودکار',
			'review' => 'با تأیید شما',
			'manual' => 'دستی',
			'ai'     => 'فاز ۲ (هوش مصنوعی)',
		);
		return $labels[ $fix ] ?? $fix;
	}

	public static function severity_label( $severity ) {
		$labels = array( 'error' => 'خطا', 'warning' => 'هشدار', 'notice' => 'پیشنهاد' );
		return $labels[ $severity ] ?? $severity;
	}

	/**
	 * Runs one page-scope rule. Returns [status, detail] where status is
	 * pass|fail|na.
	 */
	public static function check( $rule, $page, $data ) {
		$method = 'check_' . $rule['id'];
		if ( ! method_exists( __CLASS__, $method ) ) {
			return array( 'na', '' );
		}
		return self::$method( $rule, $page, $data );
	}

	public static function is_indexable( $page, $data ) {
		return 200 === (int) $page['status_code'] && false === strpos( (string) ( $data['robots'] ?? '' ), 'noindex' );
	}

	/* ---- checks ----------------------------------------------------------- */

	private static function check_http_ok( $rule, $page, $data ) {
		$code = (int) $page['status_code'];
		if ( 200 === $code ) {
			return array( 'pass', '' );
		}
		if ( 0 === $code ) {
			return array( 'fail', 'صفحه باز نشد: ' . ( $data['fetch_error'] ?? '' ) );
		}
		if ( $code >= 300 && $code < 400 ) {
			// Intentional redirects (empty cart → cart, a switched-off page)
			// are fine; one listed in the sitemap is caught by sitemap_listed.
			return array( 'pass', 'ریدایرکت به ' . rawurldecode( (string) ( $data['location'] ?? '' ) ) );
		}
		return array( 'fail', 'کد پاسخ ' . $code );
	}

	private static function check_home_indexable( $rule, $page, $data ) {
		return false === strpos( (string) $data['robots'], 'noindex' ) ? array( 'pass', '' ) : array( 'fail', 'meta robots: ' . $data['robots'] );
	}

	private static function check_title_present( $rule, $page, $data ) {
		return '' !== $data['title'] ? array( 'pass', '' ) : array( 'fail', 'تگ title خالی است' );
	}

	private static function check_title_length( $rule, $page, $data ) {
		$len = mb_strlen( $data['title'] );
		if ( 0 === $len ) {
			return array( 'na', '' );
		}
		if ( $len < $rule['min'] ) {
			return array( 'fail', sprintf( 'کوتاه (%d نویسه): %s', $len, $data['title'] ) );
		}
		if ( $len > $rule['max'] ) {
			return array( 'fail', sprintf( 'بلند (%d نویسه): %s', $len, $data['title'] ) );
		}
		return array( 'pass', '' );
	}

	public static function generic_title( $title ) {
		$t = SEOAP_Parser::normalize( $title );
		return (bool) preg_match( '/(^|\s)(archives?|بایگانی|بایگانی ها|hello world|سلام دنیا|untitled|بدون عنوان)(\s|$)/u', $t )
			|| (bool) preg_match( '/^(home|خانه|صفحه اصلی)\b/u', $t );
	}

	private static function check_title_generic( $rule, $page, $data ) {
		return self::generic_title( $data['title'] ) ? array( 'fail', $data['title'] ) : array( 'pass', '' );
	}

	private static function check_home_title_brand( $rule, $page, $data ) {
		$site = SEOAP_Parser::normalize( get_bloginfo( 'name' ) );
		return ( '' === $site || false !== mb_strpos( SEOAP_Parser::normalize( $data['title'] ), $site ) ) ? array( 'pass', '' ) : array( 'fail', $data['title'] );
	}

	private static function check_desc_present( $rule, $page, $data ) {
		return '' !== $data['desc'] ? array( 'pass', '' ) : array( 'fail', 'meta description ندارد' );
	}

	private static function check_desc_length( $rule, $page, $data ) {
		$len = mb_strlen( $data['desc'] );
		if ( 0 === $len ) {
			return array( 'na', '' );
		}
		if ( $len < $rule['min'] || $len > $rule['max'] ) {
			return array( 'fail', sprintf( '%d نویسه: %s', $len, $data['desc'] ) );
		}
		return array( 'pass', '' );
	}

	private static function check_single_head_tags( $rule, $page, $data ) {
		$extra = array();
		if ( $data['titles'] > 1 ) {
			$extra[] = $data['titles'] . ' تگ title';
		}
		if ( $data['descs'] > 1 ) {
			$extra[] = $data['descs'] . ' meta description';
		}
		if ( count( $data['canonicals'] ) > 1 ) {
			$extra[] = count( $data['canonicals'] ) . ' canonical';
		}
		return $extra ? array( 'fail', implode( '، ', $extra ) ) : array( 'pass', '' );
	}

	public static function same_url( $a, $b ) {
		$norm = function ( $url ) {
			$p = wp_parse_url( (string) $url );
			return strtolower( ( $p['host'] ?? '' ) ) . untrailingslashit( strtolower( rawurldecode( $p['path'] ?? '/' ) ) );
		};
		return $norm( $a ) === $norm( $b );
	}

	private static function check_canonical_self( $rule, $page, $data ) {
		if ( empty( $data['canonicals'] ) ) {
			return array( 'fail', 'canonical ندارد' );
		}
		$canonical = $data['canonicals'][0];
		return self::same_url( $canonical, $page['url'] ) ? array( 'pass', '' ) : array( 'fail', 'به ' . rawurldecode( $canonical ) );
	}

	private static function check_h1_single( $rule, $page, $data ) {
		$n = count( $data['h1'] );
		if ( 1 === $n ) {
			return array( 'pass', '' );
		}
		return array( 'fail', 0 === $n ? 'H1 ندارد' : $n . ' تیتر H1: ' . implode( ' | ', array_slice( $data['h1'], 0, 3 ) ) );
	}

	private static function check_og_complete( $rule, $page, $data ) {
		$missing = array();
		foreach ( array( 'og:title', 'og:description', 'og:image' ) as $prop ) {
			if ( empty( $data['og'][ $prop ] ) ) {
				$missing[] = $prop;
			}
		}
		return $missing ? array( 'fail', 'ندارد: ' . implode( '، ', $missing ) ) : array( 'pass', '' );
	}

	private static function check_lang_attr( $rule, $page, $data ) {
		return '' !== $data['lang'] ? array( 'pass', '' ) : array( 'fail', 'تگ html ویژگی lang ندارد' );
	}

	/** Main-content images with no alt text; decorative ones (role=presentation) are fine. */
	public static function images_without_alt( $data ) {
		$out = array();
		foreach ( (array) $data['images'] as $img ) {
			if ( $img['main'] && ( null === $img['alt'] || '' === $img['alt'] ) && 'presentation' !== $img['role'] ) {
				$out[] = $img['src'];
			}
		}
		return array_values( array_unique( $out ) );
	}

	private static function check_img_alt( $rule, $page, $data ) {
		$missing = self::images_without_alt( $data );
		return $missing ? array( 'fail', count( $missing ) . ' تصویر: ' . implode( '، ', array_map( 'wp_basename', array_slice( $missing, 0, 3 ) ) ) ) : array( 'pass', '' );
	}

	private static function check_img_dims( $rule, $page, $data ) {
		$missing = array();
		foreach ( (array) $data['images'] as $img ) {
			if ( $img['main'] && ! $img['dims'] && ! preg_match( '/\.svg$/i', $img['src'] ) ) {
				$missing[] = wp_basename( $img['src'] );
			}
		}
		$missing = array_unique( $missing );
		return $missing ? array( 'fail', count( $missing ) . ' تصویر: ' . implode( '، ', array_slice( $missing, 0, 3 ) ) ) : array( 'pass', '' );
	}

	private static function check_schema_valid( $rule, $page, $data ) {
		return $data['schema_bad'] ? array( 'fail', $data['schema_bad'] . ' بلوک JSON-LD قابل خواندن نیست' ) : array( 'pass', '' );
	}

	private static function check_schema_duplicate( $rule, $page, $data ) {
		$dups = array();
		foreach ( (array) $data['schema_types'] as $type => $n ) {
			if ( $n > 1 && in_array( $type, $rule['unique_types'], true ) ) {
				$dups[] = $type . ' ×' . $n;
			}
		}
		return $dups ? array( 'fail', implode( '، ', $dups ) ) : array( 'pass', '' );
	}

	private static function check_schema_product( $rule, $page, $data ) {
		if ( empty( $data['schema_types']['Product'] ) ) {
			return array( 'fail', 'Schema از نوع Product ندارد' );
		}
		if ( empty( $data['schema_product_offer'] ) ) {
			// Products sold on request legitimately have no price.
			$product = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $page['obj_id'] ) : null;
			if ( $product && '' === $product->get_price() ) {
				return array( 'pass', 'بدون قیمت (استعلامی)' );
			}
			return array( 'fail', 'Product قیمت یا واحد پول ندارد' );
		}
		return array( 'pass', '' );
	}

	private static function check_schema_breadcrumb( $rule, $page, $data ) {
		return empty( $data['schema_types']['BreadcrumbList'] ) ? array( 'fail', 'BreadcrumbList ندارد' ) : array( 'pass', '' );
	}

	private static function check_thin_content( $rule, $page, $data ) {
		$type   = substr( $page['subtype'], 5 );
		$limits = (array) SEOAP_Settings::get( 'thin_words' );
		$min    = (int) ( $limits[ $type ] ?? $limits['post'] ?? 300 );
		if ( $min <= 0 ) {
			return array( 'na', '' );
		}
		return $data['words'] < $min ? array( 'fail', sprintf( '%d کلمه (کمینه %d)', $data['words'], $min ) ) : array( 'pass', '' );
	}

	/** Default text WordPress, themes and page builders ship with. */
	public static function boilerplate_phrases() {
		return apply_filters(
			'seoap_boilerplate_phrases',
			array( 'متن پیشنهادی:', 'Suggested text:', 'این یک برگهٔ نمونه است', 'این یک برگه نمونه است', 'This is an example page', 'به وردپرس خوش آمدید', 'Welcome to WordPress', 'Lorem ipsum', 'لورم ایپسوم' )
		);
	}

	private static function check_boilerplate_text( $rule, $page, $data ) {
		$text = SEOAP_Parser::normalize( $data['text_sample'] ?? '' );
		foreach ( self::boilerplate_phrases() as $phrase ) {
			if ( false !== mb_strpos( $text, SEOAP_Parser::normalize( $phrase ) ) ) {
				return array( 'fail', '«' . $phrase . '»' );
			}
		}
		return array( 'pass', '' );
	}

	private static function check_slow_response( $rule, $page, $data ) {
		$limit = (float) SEOAP_Settings::get( 'slow_seconds' );
		$sec   = (float) ( $data['seconds'] ?? 0 );
		return $sec > $limit ? array( 'fail', $sec . ' ثانیه' ) : array( 'pass', '' );
	}
}
