<?php
/**
 * Fetches a page the way a visitor sees it and pulls out everything the
 * rules look at. Checking the rendered HTML (not the database) catches
 * problems no matter which plugin or theme part caused them, and is what
 * proves a fix actually reached the page.
 *
 * @package SEOAutopilot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SEOAP_Parser {

	/** Returns [status_code, html, seconds, redirect_location]. */
	public static function fetch( $url ) {
		$start    = microtime( true );
		$response = wp_remote_get(
			add_query_arg( 'seoap_check', wp_rand( 1000, 9999 ), $url ),
			array(
				'timeout'     => 25,
				'redirection' => 0,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
				'user-agent'  => 'SEO-Autopilot/' . SEOAP_VERSION . '; ' . home_url( '/' ),
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
			)
		);
		$seconds = round( microtime( true ) - $start, 2 );

		if ( is_wp_error( $response ) ) {
			return array( 0, '', $seconds, $response->get_error_message() );
		}

		return array(
			(int) wp_remote_retrieve_response_code( $response ),
			(string) wp_remote_retrieve_body( $response ),
			$seconds,
			(string) wp_remote_retrieve_header( $response, 'location' ),
		);
	}

	/** Every fact the rules need, as a plain array (stored as JSON). */
	public static function parse( $html ) {
		$data = array(
			'title'        => '',
			'titles'       => 0,
			'desc'         => '',
			'descs'        => 0,
			'robots'       => '',
			'canonicals'   => array(),
			'og'           => array(),
			'lang'         => '',
			'h1'           => array(),
			'words'        => 0,
			'text_sample'  => '',
			'images'       => array(),
			'schema_types' => array(),
			'schema_bad'   => 0,
			'schema_product_offer' => false,
			'lead'         => '',
			'links'        => array(),
		);

		if ( '' === trim( $html ) ) {
			return $data;
		}

		$doc = new DOMDocument();
		libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR );
		libxml_clear_errors();
		$xp = new DOMXPath( $doc );

		$html_el      = $doc->getElementsByTagName( 'html' )->item( 0 );
		$data['lang'] = $html_el ? (string) $html_el->getAttribute( 'lang' ) : '';

		$titles         = $xp->query( '//head/title' );
		$data['titles'] = $titles->length;
		$data['title']  = $titles->length ? self::clean( $titles->item( 0 )->textContent ) : '';

		$descs         = $xp->query( '//meta[@name="description"]' );
		$data['descs'] = $descs->length;
		$data['desc']  = $descs->length ? self::clean( $descs->item( 0 )->getAttribute( 'content' ) ) : '';

		foreach ( $xp->query( '//meta[@name="robots"]' ) as $meta ) {
			$data['robots'] .= strtolower( $meta->getAttribute( 'content' ) ) . ' ';
		}
		$data['robots'] = trim( $data['robots'] );

		foreach ( $xp->query( '//link[@rel="canonical"]' ) as $link ) {
			$data['canonicals'][] = $link->getAttribute( 'href' );
		}

		foreach ( $xp->query( '//meta[starts-with(@property,"og:")]' ) as $meta ) {
			$data['og'][ $meta->getAttribute( 'property' ) ] = self::clean( $meta->getAttribute( 'content' ) );
		}

		foreach ( $xp->query( '//body//h1' ) as $h1 ) {
			$data['h1'][] = self::clean( $h1->textContent );
		}

		// Structured data.
		$types = array();
		foreach ( $xp->query( '//script[@type="application/ld+json"]' ) as $script ) {
			$json = json_decode( trim( $script->textContent ), true );
			if ( ! is_array( $json ) ) {
				++$data['schema_bad'];
				continue;
			}
			$nodes = isset( $json['@graph'] ) ? (array) $json['@graph'] : ( isset( $json['@type'] ) ? array( $json ) : $json );
			foreach ( $nodes as $node ) {
				if ( ! is_array( $node ) || empty( $node['@type'] ) ) {
					continue;
				}
				foreach ( (array) $node['@type'] as $type ) {
					$types[ $type ] = ( $types[ $type ] ?? 0 ) + 1;
				}
				if ( in_array( 'Product', (array) $node['@type'], true ) && ! empty( $node['offers'] ) ) {
					$offer = isset( $node['offers']['@type'] ) ? $node['offers'] : ( $node['offers'][0] ?? array() );
					$data['schema_product_offer'] = ( isset( $offer['price'] ) || isset( $offer['lowPrice'] ) ) && ! empty( $offer['priceCurrency'] );
				}
			}
		}
		$data['schema_types'] = $types;

		// Main content: <main>, then the usual theme wrappers, then <body>.
		$main = null;
		foreach ( array( '//main', '//*[@role="main"]', '//*[@id="content"]', '//*[contains(concat(" ",normalize-space(@class)," ")," site-main ")]', '//body' ) as $query ) {
			$found = $xp->query( $query );
			if ( $found->length ) {
				$main = $found->item( 0 );
				break;
			}
		}

		// Images: main-content images vs template images (header, footer…).
		foreach ( $xp->query( '//body//img' ) as $img ) {
			$src = $img->getAttribute( 'src' );
			if ( '' === $src || 0 === strpos( $src, 'data:' ) ) {
				$src = $img->getAttribute( 'data-src' );
			}
			$w = $img->getAttribute( 'width' );
			$h = $img->getAttribute( 'height' );
			if ( '1' === $w || '1' === $h || false !== stripos( $img->getAttribute( 'style' ), 'display:none' ) ) {
				continue; // Tracking pixel.
			}
			$in_main = $main && self::contains( $main, $img ) && ! self::inside_chrome( $img, $main );
			$data['images'][] = array(
				'src'  => self::short_src( $src ),
				'alt'  => $img->hasAttribute( 'alt' ) ? self::clean( $img->getAttribute( 'alt' ) ) : null,
				'role' => $img->getAttribute( 'role' ),
				'dims' => ( '' !== $w && '' !== $h ),
				'main' => $in_main,
			);
		}

		// Links to this site's own pages from the main content (not menus,
		// header, footer or sidebars): the site pass counts who links to whom.
		if ( $main ) {
			$host  = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
			$links = array();
			foreach ( $xp->query( './/a[@href]', $main ) as $a ) {
				if ( self::inside_chrome( $a, $main ) || 'nofollow' === strtolower( $a->getAttribute( 'rel' ) ) ) {
					continue;
				}
				$href = trim( $a->getAttribute( 'href' ) );
				if ( '' === $href || '#' === $href[0] || preg_match( '~^(mailto|tel|javascript):~i', $href ) ) {
					continue;
				}
				$url = 0 === strpos( $href, '/' ) && 0 !== strpos( $href, '//' ) ? home_url( $href ) : $href;
				$h   = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
				$path = (string) wp_parse_url( $url, PHP_URL_PATH );
				if ( $h !== $host || preg_match( '~/(wp-admin|wp-content|wp-json|feed)(/|$)|\.(jpe?g|png|webp|gif|svg|pdf|zip)$~i', $path ) ) {
					continue;
				}
				$links[ SEOAP_Auditor::url_key( $url ) ] = true;
				if ( count( $links ) >= 400 ) {
					break;
				}
			}
			$data['links'] = array_keys( $links );
		}

		// Visible words of the main content, without menus, scripts and forms.
		if ( $main ) {
			$clone = $main->cloneNode( true );
			$cx    = new DOMXPath( $doc );
			foreach ( array( 'script', 'style', 'noscript', 'nav', 'header', 'footer', 'form', 'svg', 'template' ) as $tag ) {
				foreach ( iterator_to_array( $cx->query( './/' . $tag, $clone ) ) as $node ) {
					$node->parentNode->removeChild( $node );
				}
			}
			$lead = '';
			foreach ( $cx->query( './/p', $clone ) as $para ) {
				$t = self::clean( $para->textContent );
				if ( mb_strlen( $t ) >= 60 && ! self::inside_chrome( $para, $clone ) && ! self::hidden( $para, $clone ) ) {
					$lead = trim( $lead . ' ' . $t );
					if ( mb_strlen( $lead ) >= 320 ) {
						break;
					}
				}
			}
			$data['lead']        = mb_substr( $lead, 0, 400 );
			$text                = self::clean( $clone->textContent );
			$data['words']       = count( preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY ) );
			$data['text_sample'] = mb_substr( $text, 0, 4000 );
		}

		return $data;
	}

	private static function contains( DOMNode $parent, DOMNode $node ) {
		for ( $n = $node; $n; $n = $n->parentNode ) {
			if ( $n->isSameNode( $parent ) ) {
				return true;
			}
		}
		return false;
	}

	/** Inside a header/footer/nav/aside that sits within main. */
	private static function inside_chrome( DOMNode $node, DOMNode $main ) {
		for ( $n = $node->parentNode; $n && ! $n->isSameNode( $main ); $n = $n->parentNode ) {
			if ( in_array( strtolower( $n->nodeName ), array( 'header', 'footer', 'nav', 'aside' ), true ) ) {
				return true;
			}
		}
		return false;
	}

	/** Hidden until something happens (empty-search notes, closed panels…). */
	private static function hidden( DOMNode $node, DOMNode $stop ) {
		for ( $n = $node; $n && ! $n->isSameNode( $stop ); $n = $n->parentNode ) {
			if ( ! $n instanceof DOMElement ) {
				continue;
			}
			$style = strtolower( str_replace( ' ', '', $n->getAttribute( 'style' ) ) );
			if ( $n->hasAttribute( 'hidden' ) || 'true' === $n->getAttribute( 'aria-hidden' ) || false !== strpos( $style, 'display:none' )
				|| preg_match( '/(^|\s)(hidden|is-hidden|d-none|sr-only|screen-reader-text|empty|no-results?)(\s|$)/', $n->getAttribute( 'class' ) ) ) {
				return true;
			}
		}
		return false;
	}

	private static function short_src( $src ) {
		$path = (string) wp_parse_url( $src, PHP_URL_PATH );
		return '' !== $path ? urldecode( $path ) : $src;
	}

	public static function clean( $text ) {
		$text = html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
		return trim( preg_replace( '/\s+/u', ' ', $text ) );
	}

	/** For comparing names and texts: no ZWNJ, unified Arabic/Persian letters, lower case. */
	public static function normalize( $text ) {
		$text = str_replace( array( "\xE2\x80\x8C", 'ي', 'ك', 'ة' ), array( ' ', 'ی', 'ک', 'ه' ), (string) $text );
		return mb_strtolower( trim( preg_replace( '/\s+/u', ' ', $text ) ) );
	}
}
