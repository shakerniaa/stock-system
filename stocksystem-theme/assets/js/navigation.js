/**
 * Header interactions: mega menu (hover + 200ms close delay), mini-cart
 * drawer (opens on toggle, auto-closes 4s after an add-to-cart), search
 * suggestions (activates from the 3rd character), mobile drawer.
 * Source: 11 Desktop States.dc.html, 10 Mobile Flows.dc.html.
 */
( function () {
	'use strict';

	// Close with motion.js's exit animation when it is loaded (plain .hidden otherwise).
	function setHidden( el, hidden ) {
		if ( window.stocksystemMotion ) {
			window.stocksystemMotion.setHidden( el, hidden );
		} else {
			el.hidden = hidden;
		}
	}

	function openPanel( panel, trigger ) {
		setHidden( panel, false );
		if ( trigger ) {
			trigger.setAttribute( 'aria-expanded', 'true' );
		}
	}

	function closePanel( panel, trigger ) {
		setHidden( panel, true );
		if ( trigger ) {
			trigger.setAttribute( 'aria-expanded', 'false' );
		}
	}

	/* ---- Mega menu ----
	   Opens ONLY from «همهٔ دسته‌ها» (hover, focus or click). Inside the
	   menu, hovering/focusing a category swaps in that category's brands,
	   price links and featured product (70ms intent delay so the panes
	   don't flicker while the pointer crosses the column). Leaving the nav
	   area, or moving onto the plain bar links, closes it after 200ms/80ms
	   and resets it to the global view. */
	function initMegaMenu() {
		var toggle = document.getElementById( 'mega-menu-toggle' );
		var menu = document.getElementById( 'mega-menu' );
		if ( ! toggle || ! menu ) {
			return;
		}

		var nav = toggle.closest( '.primary-nav' );
		var panes = menu.querySelectorAll( '[data-mega-pane]' );
		var categoryLinks = menu.querySelectorAll( '[data-mega-target]' );
		var barLinks = nav.querySelectorAll( '.primary-nav__links a' );
		var current = 'all';
		var closeTimer = null;
		var switchTimer = null;

		function paint() {
			panes.forEach( function ( pane ) {
				pane.hidden = pane.getAttribute( 'data-mega-pane' ) !== current;
			} );
			categoryLinks.forEach( function ( link ) {
				link.classList.toggle( 'is-active', link.getAttribute( 'data-mega-target' ) === current );
			} );
			toggle.classList.toggle( 'is-active', ! menu.hidden );
		}

		function cancelClose() {
			if ( closeTimer ) {
				window.clearTimeout( closeTimer );
				closeTimer = null;
			}
		}

		function open() {
			cancelClose();
			openPanel( menu, toggle );
			paint();
		}

		function close() {
			window.clearTimeout( switchTimer );
			closePanel( menu, toggle );
			current = 'all';
			paint();
		}

		function scheduleClose( delay ) {
			cancelClose();
			closeTimer = window.setTimeout( close, delay );
		}

		nav.addEventListener( 'mouseenter', cancelClose );
		nav.addEventListener( 'mouseleave', function () {
			scheduleClose( 200 );
		} );

		toggle.addEventListener( 'mouseenter', open );
		toggle.addEventListener( 'focus', open );
		toggle.addEventListener( 'click', function () {
			if ( menu.hidden ) {
				open();
			} else {
				close();
			}
		} );

		barLinks.forEach( function ( link ) {
			link.addEventListener( 'mouseenter', function () {
				scheduleClose( 80 );
			} );
			link.addEventListener( 'focus', function () {
				scheduleClose( 80 );
			} );
		} );

		categoryLinks.forEach( function ( link ) {
			var key = link.getAttribute( 'data-mega-target' );

			function show() {
				window.clearTimeout( switchTimer );
				switchTimer = window.setTimeout( function () {
					current = key;
					paint();
				}, 70 );
			}

			link.addEventListener( 'mouseenter', show );
			link.addEventListener( 'focus', show );
			link.addEventListener( 'mouseleave', function () {
				window.clearTimeout( switchTimer );
			} );
		} );

		nav.addEventListener( 'focusout', function ( event ) {
			if ( ! event.relatedTarget || ! nav.contains( event.relatedTarget ) ) {
				scheduleClose( 120 );
			}
		} );

		nav.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && ! menu.hidden ) {
				close();
				toggle.focus();
			}
		} );

		paint();
	}

	/* ---- Mini-cart: toggle open/close, auto-close 4s after cart update ---- */
	function initMiniCart() {
		var panel = document.getElementById( 'mini-cart' );
		if ( ! panel ) {
			return;
		}

		var toggles = document.querySelectorAll( '#mini-cart-toggle, #mini-cart-toggle-mobile' );
		var autoCloseTimer = null;

		function toggleFor( trigger ) {
			return function ( event ) {
				event.preventDefault();
				if ( panel.hidden ) {
					openPanel( panel, trigger );
				} else {
					closePanel( panel, trigger );
				}
			};
		}

		toggles.forEach( function ( trigger ) {
			trigger.addEventListener( 'click', toggleFor( trigger ) );
		} );

		document.addEventListener( 'click', function ( event ) {
			if ( panel.hidden ) {
				return;
			}
			var clickedInsidePanel = panel.contains( event.target );
			var clickedTrigger = event.target.closest( '#mini-cart-toggle, #mini-cart-toggle-mobile' );
			if ( ! clickedInsidePanel && ! clickedTrigger ) {
				closePanel( panel, document.getElementById( 'mini-cart-toggle' ) );
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && ! panel.hidden ) {
				closePanel( panel, document.getElementById( 'mini-cart-toggle' ) );
			}
		} );

		// Remove a line without leaving the page: WooCommerce's remove_from_cart
		// endpoint drops the item, then the cart-fragments refresh re-renders
		// #mini-cart-content and the header badges.
		panel.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '.mini-cart-panel__remove' );
			if ( ! button || button.disabled ) {
				return;
			}
			event.preventDefault();

			var row = button.closest( '.mini-cart-panel__row' );
			var endpoint = ( window.wc_add_to_cart_params && window.wc_add_to_cart_params.wc_ajax_url ) || '/?wc-ajax=%%endpoint%%';
			var name = button.getAttribute( 'data-product-name' );

			button.disabled = true;
			if ( row ) {
				row.classList.add( 'is-removing' );
			}

			fetch( endpoint.replace( '%%endpoint%%', 'remove_from_cart' ), {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: 'cart_item_key=' + encodeURIComponent( button.getAttribute( 'data-cart-item-key' ) )
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( data ) {
					if ( ! data || ! data.fragments ) {
						throw new Error( 'remove failed' );
					}
					if ( window.jQuery ) {
						window.jQuery( document.body ).trigger( 'wc_fragment_refresh' );
					}
					if ( window.stocksystemToast ) {
						window.stocksystemToast.show( name ? window.stocksystemT( 'cart_item_removed', '«%s» از سبد حذف شد' ).replace( '%s', name ) : window.stocksystemT( 'cart_removed', 'از سبد حذف شد' ), 'info' );
					}
					// Fragments swap in via cart-fragments; keep the drawer open and give it focus back.
					if ( autoCloseTimer ) {
						window.clearTimeout( autoCloseTimer );
					}
				} )
				.catch( function () {
					button.disabled = false;
					if ( row ) {
						row.classList.remove( 'is-removing' );
					}
					if ( window.stocksystemToast ) {
						window.stocksystemToast.show( window.stocksystemT( 'cart_remove_failed', 'حذف انجام نشد؛ دوباره تلاش کنید.' ), 'error' );
					}
				} );
		} );

		// WooCommerce fires this jQuery event on every successful add-to-cart.
		if ( window.jQuery ) {
			window.jQuery( document.body ).on( 'added_to_cart', function ( event, fragments, hash, $button ) {
				// The card button confirms briefly ("✓ به سبد اضافه شد"), then goes back to its label.
				var btn = $button && $button[ 0 ];
				if ( btn && ! btn.hasAttribute( 'data-label' ) ) {
					btn.setAttribute( 'data-label', btn.textContent.trim() );
					btn.textContent = window.stocksystemT( 'added_to_cart', 'به سبد اضافه شد' );
					window.setTimeout( function () {
						btn.textContent = btn.getAttribute( 'data-label' );
						btn.removeAttribute( 'data-label' );
						btn.classList.remove( 'added' );
					}, 2500 );
				}

				openPanel( panel, document.getElementById( 'mini-cart-toggle' ) );
				if ( autoCloseTimer ) {
					window.clearTimeout( autoCloseTimer );
				}
				autoCloseTimer = window.setTimeout( function () {
					closePanel( panel, document.getElementById( 'mini-cart-toggle' ) );
				}, 4000 );
			} );
		}
	}

	/* ---- Search suggestions (stocksystem/v1/search-suggest) ---- */
	function initSearchSuggestions() {
		var inputs = document.querySelectorAll( '#site-search-input, #site-search-input-mobile' );
		var cache = {};

		function t( key, fallback ) {
			return window.stocksystemT ? window.stocksystemT( key, fallback ) : fallback;
		}

		function esc( text ) {
			var div = document.createElement( 'div' );
			div.textContent = text == null ? '' : String( text );
			return div.innerHTML;
		}

		function render( panel, data, query ) {
			var html = '';
			if ( data.categories && data.categories.length ) {
				html += '<span class="search-suggestions__label">' + esc( t( 'search_categories', 'دسته‌ها' ) ) + '</span>';
				data.categories.forEach( function ( cat ) {
					html += '<a class="search-suggestions__item search-suggestions__item--cat" role="option" href="' + esc( cat.url ) + '">' +
						'<span class="search-suggestions__name">' + esc( cat.name ) + '</span>' +
						'<span class="search-suggestions__meta">' + esc( cat.count ) + ' ' + esc( t( 'search_items', 'کالا' ) ) + '</span></a>';
				} );
			}
			if ( data.products && data.products.length ) {
				html += '<span class="search-suggestions__label">' + esc( t( 'search_products', 'محصولات' ) ) + '</span>';
				data.products.forEach( function ( p ) {
					html += '<a class="search-suggestions__item search-suggestions__item--product" role="option" href="' + esc( p.url ) + '">' +
						'<img src="' + esc( p.image ) + '" alt="" width="44" height="44" loading="lazy">' +
						'<span class="search-suggestions__text"><span class="search-suggestions__name">' + esc( p.name ) + '</span>' +
						'<span class="search-suggestions__meta">' + ( p.stock ? esc( p.price ) : esc( t( 'search_out', 'ناموجود' ) ) ) + '</span></span></a>';
				} );
			}
			if ( ! html ) {
				html = '<p class="search-suggestions__empty">' + esc( t( 'search_none', 'محصولی پیدا نشد؛ کلمهٔ دیگری امتحان کنید یا تماس بگیرید.' ) ) + '</p>';
			} else if ( data.total > ( data.products || [] ).length ) {
				html += '<a class="search-suggestions__view-all" href="' + esc( data.url ) + '">' +
					esc( t( 'search_all', 'دیدن همهٔ نتایج' ) ) + ' (' + esc( String( data.total ).replace( /\d/g, function ( d ) { return '۰۱۲۳۴۵۶۷۸۹'[ d ]; } ) ) + ')</a>';
			}
			panel.innerHTML = html;
			panel.dataset.query = query;
		}

		inputs.forEach( function ( input ) {
			var panel = document.getElementById( input.getAttribute( 'aria-controls' ) );
			if ( ! panel || ! panel.dataset.endpoint || ! window.fetch ) {
				return;
			}

			var debounceTimer = null;
			var current = '';

			function show( visible ) {
				setHidden( panel, ! visible );
				input.setAttribute( 'aria-expanded', visible ? 'true' : 'false' );
			}

			function items() {
				return Array.prototype.slice.call( panel.querySelectorAll( 'a' ) );
			}

			input.addEventListener( 'input', function () {
				window.clearTimeout( debounceTimer );
				var query = input.value.trim();
				current = query;

				if ( query.length < 2 ) {
					show( false );
					return;
				}

				debounceTimer = window.setTimeout( function () {
					if ( cache[ query ] ) {
						render( panel, cache[ query ], query );
						show( true );
						return;
					}
					var url = panel.dataset.endpoint + ( panel.dataset.endpoint.indexOf( '?' ) > -1 ? '&' : '?' ) + 'q=' + encodeURIComponent( query );
					fetch( url, { credentials: 'same-origin' } )
						.then( function ( r ) { return r.ok ? r.json() : null; } )
						.then( function ( data ) {
							if ( ! data ) {
								return;
							}
							cache[ query ] = data;
							if ( query === current ) {
								render( panel, data, query );
								show( true );
							}
						} )
						.catch( function () {} );
				}, 220 );
			} );

			// Arrow keys move through the list, Enter opens, Escape closes.
			input.addEventListener( 'keydown', function ( e ) {
				var list = items();
				if ( panel.hidden || ! list.length ) {
					return;
				}
				var index = list.findIndex( function ( a ) { return 'true' === a.getAttribute( 'aria-selected' ); } );
				if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
					e.preventDefault();
					if ( index > -1 ) {
						list[ index ].removeAttribute( 'aria-selected' );
					}
					index = 'ArrowDown' === e.key ? ( index + 1 ) % list.length : ( index <= 0 ? list.length - 1 : index - 1 );
					list[ index ].setAttribute( 'aria-selected', 'true' );
					list[ index ].scrollIntoView( { block: 'nearest' } );
				} else if ( 'Enter' === e.key && index > -1 ) {
					e.preventDefault();
					window.location.href = list[ index ].href;
				} else if ( 'Escape' === e.key ) {
					show( false );
				}
			} );

			input.addEventListener( 'focus', function () {
				if ( panel.innerHTML && panel.dataset.query === input.value.trim() && input.value.trim().length >= 2 ) {
					show( true );
				}
			} );

			// Delay so a tap on a suggestion lands before the panel hides.
			input.addEventListener( 'blur', function () {
				window.setTimeout( function () {
					show( false );
				}, 200 );
			} );
		} );
	}

	/* ---- Mobile drawer ---- */
	function initMobileDrawer() {
		var drawer = document.getElementById( 'mobile-drawer' );
		var backdrop = document.getElementById( 'mobile-drawer-backdrop' );
		var openBtn = document.getElementById( 'mobile-drawer-toggle' );
		var closeBtn = document.getElementById( 'mobile-drawer-close' );
		if ( ! drawer || ! backdrop || ! openBtn ) {
			return;
		}

		function open() {
			setHidden( drawer, false );
			setHidden( backdrop, false );
			openBtn.setAttribute( 'aria-expanded', 'true' );
			document.body.style.overflow = 'hidden';
			if ( closeBtn ) {
				closeBtn.focus();
			}
		}

		function close() {
			setHidden( drawer, true );
			setHidden( backdrop, true );
			openBtn.setAttribute( 'aria-expanded', 'false' );
			document.body.style.overflow = '';
			openBtn.focus();
		}

		openBtn.addEventListener( 'click', open );
		backdrop.addEventListener( 'click', close );
		if ( closeBtn ) {
			closeBtn.addEventListener( 'click', close );
		}

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && ! drawer.hidden ) {
				close();
			}
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		initMegaMenu();
		initMiniCart();
		initSearchSuggestions();
		initMobileDrawer();
	} );
} )();
