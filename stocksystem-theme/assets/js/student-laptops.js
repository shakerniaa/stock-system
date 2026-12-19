/**
 * «لپ‌تاپ دانشجویی»: on a major's page the budget buttons refresh the picks
 * (GET stocksystem/v1/majors?major=…&budget=…) and keep ?budget= in the
 * address, so the link can be shared; «فرستادن برای هم‌کلاسی‌ها» shares it.
 * Also: sections fade in as they scroll into view, new prices count up, and
 * the step dots move to «پیشنهاد». See inc/student-laptops.php.
 */
( function () {
	var cfg = window.stocksystemMajors;
	var root = document.querySelector( '[data-majors-root]' );
	if ( ! cfg || ! root ) {
		return;
	}

	// Tag Clarity sessions with the major, so recordings can be filtered by it.
	// (Clarity's loader is printed after this file, so wait for the page load.)
	window.addEventListener( 'load', function () {
		if ( 'function' === typeof window.clarity ) {
			window.clarity( 'set', 'major', cfg.major || 'hub' );
		}
	} );

	var still = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	var each = function ( list, fn ) {
		Array.prototype.forEach.call( list, fn );
	};

	// --- Scroll reveal ---------------------------------------------------
	if ( ! still && 'IntersectionObserver' in window ) {
		var blocks = root.querySelectorAll( '[data-reveal]' );
		each( blocks, function ( block ) {
			each( block.querySelectorAll( '.majors__need li, .majors__apps > div, .majors__tiers li' ), function ( el, n ) {
				el.style.setProperty( '--n', Math.min( n, 8 ) );
			} );
		} );
		var io = new IntersectionObserver(
			function ( entries ) {
				entries.forEach( function ( e ) {
					if ( e.isIntersecting ) {
						e.target.classList.add( 'is-in' );
						io.unobserve( e.target );
					}
				} );
			},
			{ rootMargin: '0px 0px -8% 0px', threshold: 0.08 }
		);
		each( blocks, function ( b ) {
			io.observe( b );
		} );
		root.classList.add( 'has-reveal' );
	}

	// --- Persian money count-up -----------------------------------------
	var FA = '۰۱۲۳۴۵۶۷۸۹';
	var toNum = function ( text ) {
		var digits = String( text ).replace( /[۰-۹]/g, function ( d ) {
			return FA.indexOf( d );
		} ).replace( /[^0-9]/g, '' );
		return digits ? parseInt( digits, 10 ) : 0;
	};
	var toFa = function ( n ) {
		return String( n ).replace( /\B(?=(\d{3})+(?!\d))/g, ',' ).replace( /\d/g, function ( d ) {
			return FA[ d ];
		} );
	};
	var countUp = function ( el, from ) {
		var text = el.textContent;
		var to = toNum( text );
		var m = text.match( /[۰-۹][۰-۹,]*/ );
		if ( still || ! to || ! m || from === to ) {
			return;
		}
		var start = null;
		var dur = 650;
		var step = function ( t ) {
			if ( null === start ) {
				start = t;
			}
			var k = Math.min( 1, ( t - start ) / dur );
			var eased = 1 - Math.pow( 1 - k, 3 );
			// Round to the nearest 100,000 while moving so it reads like a price.
			var v = k < 1 ? Math.round( ( from + ( to - from ) * eased ) / 100000 ) * 100000 : to;
			el.textContent = text.replace( m[ 0 ], toFa( v ) );
			if ( k < 1 ) {
				window.requestAnimationFrame( step );
			}
		};
		window.requestAnimationFrame( step );
	};

	// --- Budget buttons --------------------------------------------------
	var box = root.querySelector( '[data-majors-budget]' );
	var picks = root.querySelector( '[data-majors-picks]' );
	var seq = 0;

	var setStep = function () {
		var items = root.querySelectorAll( '[data-majors-steps] li' );
		if ( 3 !== items.length || items[ 2 ].classList.contains( 'is-current' ) ) {
			return;
		}
		items[ 1 ].classList.remove( 'is-current' );
		items[ 1 ].classList.add( 'is-done' );
		items[ 1 ].removeAttribute( 'aria-current' );
		items[ 1 ].querySelector( '.majors-steps__dot' ).textContent = '✓';
		items[ 2 ].classList.add( 'is-current' );
		items[ 2 ].setAttribute( 'aria-current', 'step' );
	};

	if ( box && picks && cfg.major && window.fetch ) {
		var buttons = box.querySelectorAll( 'button[data-budget]' );
		each( buttons, function ( button ) {
			button.addEventListener( 'click', function () {
				if ( 'true' === button.getAttribute( 'aria-pressed' ) && ! picks.classList.contains( 'is-loading' ) ) {
					picks.scrollIntoView( { behavior: still ? 'auto' : 'smooth', block: 'start' } );
					return;
				}
				var budget = button.getAttribute( 'data-budget' );
				var mine = ++seq;
				each( buttons, function ( b ) {
					b.setAttribute( 'aria-pressed', b === button ? 'true' : 'false' );
				} );
				picks.classList.add( 'is-loading' );
				setStep();

				var before = Array.prototype.map.call( picks.querySelectorAll( '[data-majors-price]' ), function ( el ) {
					return toNum( el.textContent );
				} );

				var url = new URL( window.location.href );
				url.searchParams.set( 'budget', budget );
				window.history.replaceState( null, '', url.toString() );

				// On a phone the picks are below the buttons: bring them up now,
				// so the shimmer is what you see while they load.
				if ( window.matchMedia( '(max-width: 767px)' ).matches ) {
					picks.scrollIntoView( { behavior: still ? 'auto' : 'smooth', block: 'start' } );
				}

				var api = cfg.api + ( cfg.api.indexOf( '?' ) > -1 ? '&' : '?' ) + 'major=' + encodeURIComponent( cfg.major ) + '&budget=' + encodeURIComponent( budget );
				fetch( api )
					.then( function ( r ) {
						return r.json();
					} )
					.then( function ( data ) {
						if ( mine !== seq || ! data || 'string' !== typeof data.html ) {
							return;
						}
						picks.classList.remove( 'is-fresh' );
						picks.innerHTML = data.html;
						void picks.offsetWidth; // Restart the entry animation.
						picks.classList.add( 'is-fresh' );
						each( picks.querySelectorAll( '[data-majors-price]' ), function ( el, i ) {
							var to = toNum( el.textContent );
							countUp( el, before[ i ] || Math.round( to * 0.85 ) );
						} );
					} )
					.catch( function () {} )
					.then( function () {
						if ( mine === seq ) {
							picks.classList.remove( 'is-loading' );
						}
					} );
			} );
		} );
	}

	// --- Share -----------------------------------------------------------
	var share = root.querySelector( '[data-majors-share]' );
	if ( share ) {
		var label = share.querySelector( '[data-majors-share-text]' ) || share;
		var original = label.textContent;
		var done = function () {
			label.textContent = cfg.copied;
			share.classList.add( 'is-done' );
			window.setTimeout( function () {
				label.textContent = original;
				share.classList.remove( 'is-done' );
			}, 2200 );
		};
		share.addEventListener( 'click', function () {
			var url = new URL( window.location.href );
			url.hash = '';
			[ 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content' ].forEach( function ( p ) {
				url.searchParams.delete( p );
			} );
			url.searchParams.set( 'utm_source', 'share' );
			var link = url.toString();
			if ( navigator.share ) {
				navigator.share( { title: share.getAttribute( 'data-title' ), url: link } ).catch( function () {} );
			} else if ( navigator.clipboard ) {
				navigator.clipboard.writeText( link ).then( done );
			} else {
				window.prompt( '', link );
			}
		} );
	}
}() );
