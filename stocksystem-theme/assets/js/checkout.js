/**
 * Checkout: two visual steps on one form (اطلاعات و ارسال → پرداخت).
 *
 * WooCommerce's own AJAX (update_checkout, payment switching) is bound to
 * the whole form regardless of which step is visible, so the steps are
 * only a matter of what's shown. This file adds what makes the flow
 * forgiving:
 *
 *  - every field explains itself the moment it's left wrong, with the
 *    message under the field (not in a list at the top of the page);
 *  - «ادامه» won't leave a step that has a problem — it jumps to the
 *    first one instead of letting the customer find out at «ثبت سفارش»;
 *  - province → city is a real dependent dropdown, with a typed-in
 *    escape hatch for places not on our list;
 *  - the phone is verified by SMS code in place;
 *  - the bank-transfer receipt is uploaded on its own the moment it's
 *    picked (WooCommerce's AJAX checkout can't carry files).
 *
 * The server repeats every check (inc/checkout-fields.php,
 * inc/checkout-otp.php), so none of this is trusted, only helpful.
 */
( function ( $ ) {
	'use strict';

	// Read lazily: never trust the localize block to exist at parse time.
	function conf() {
		return window.stocksystemCheckout || {};
	}

	function t( key, fallback ) {
		var i18n = conf().i18n || {};
		return i18n[ key ] || fallback || '';
	}

	function fmt( str, value ) {
		return String( str ).replace( '%s', value );
	}

	function toast( message, type ) {
		if ( window.stocksystemToast ) {
			window.stocksystemToast.show( message, type || 'error' );
		}
	}

	var PERSIAN = '۰۱۲۳۴۵۶۷۸۹';
	var ARABIC = '٠١٢٣٤٥٦٧٨٩';

	function latinDigits( value ) {
		return String( value == null ? '' : value ).replace( /[۰-۹٠-٩]/g, function ( d ) {
			var i = PERSIAN.indexOf( d );
			return String( i > -1 ? i : ARABIC.indexOf( d ) );
		} );
	}

	function persianDigits( value ) {
		return String( value ).replace( /\d/g, function ( d ) {
			return PERSIAN[ d ];
		} );
	}

	function normalizePhone( value ) {
		var digits = latinDigits( value ).replace( /\D/g, '' );
		if ( 0 === digits.indexOf( '0098' ) ) {
			digits = '0' + digits.slice( 4 );
		} else if ( 0 === digits.indexOf( '98' ) && 12 === digits.length ) {
			digits = '0' + digits.slice( 2 );
		} else if ( 0 === digits.indexOf( '9' ) && 10 === digits.length ) {
			digits = '0' + digits;
		}
		return digits;
	}

	function post( data ) {
		var body = data instanceof FormData ? data : new URLSearchParams( data );
		return fetch( conf().ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} );
	}

	/* ------------------------------------------------------------------
	 * Field validation
	 * ---------------------------------------------------------------- */

	var form = null;

	function fieldOf( row ) {
		return row.querySelector( 'input:not([type="hidden"]):not([type="file"]):not([data-pv-code]), select, textarea' );
	}

	function labelOf( row ) {
		var label = row.querySelector( 'label' );
		if ( ! label ) {
			return '';
		}
		// «کد پستی (۱۰ رقم)» → «کد پستی», «نشانی: خیابان، …» → «نشانی».
		return label.textContent
			.replace( /\*/g, '' )
			.replace( /\([^)]*\)/g, '' )
			.split( ':' )[ 0 ]
			.replace( /\s+/g, ' ' )
			.trim();
	}

	function isShown( el ) {
		return !! ( el.offsetWidth || el.offsetHeight || el.getClientRects().length );
	}

	/**
	 * Whether a row counts right now. Not "is it visible" — on the payment
	 * step the whole info step is hidden, yet its fields still count.
	 */
	function isRelevant( row ) {
		if ( row.hidden || 'none' === row.style.display ) {
			return false;
		}

		if ( row.closest( '.shipping_address' ) ) {
			var toggle = document.getElementById( 'ship-to-different-address-checkbox' );
			if ( ! toggle || ! toggle.checked ) {
				return false;
			}
		}

		var field = fieldOf( row );
		return !! field && ! field.disabled;
	}

	function isRequired( row ) {
		return row.classList.contains( 'validate-required' ) || row.classList.contains( 'ss-city-other' );
	}

	/** The problem with a row's current value, or ''. */
	function problemOf( row ) {
		var field = fieldOf( row );
		var value = String( field.value || '' ).trim();
		var name = labelOf( row );

		if ( '' === value ) {
			if ( ! isRequired( row ) ) {
				return '';
			}
			return 'SELECT' === field.tagName ? fmt( t( 'selectNamed', '«%s» را انتخاب کنید.' ), name ) : fmt( t( 'requiredNamed', '«%s» را پر کنید.' ), name );
		}

		if ( row.classList.contains( 'ss-postcode' ) ) {
			var digits = latinDigits( value ).replace( /\D/g, '' );
			if ( 10 !== digits.length ) {
				return fmt( t( 'postcodeCount', 'کد پستی باید ۱۰ رقم باشد؛ %s رقم وارد شده.' ), persianDigits( digits.length ) );
			}
		}

		if ( 'billing_phone' === field.id && ! /^09\d{9}$/.test( normalizePhone( value ) ) ) {
			return t( 'phone', 'شمارهٔ موبایل باید ۱۱ رقم و با ۰۹ شروع شود.' );
		}

		if ( 'billing_email' === field.id && ! /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test( value ) ) {
			return t( 'email', 'ایمیل درست نیست؛ اگر ایمیل ندارید خالی بگذارید.' );
		}

		return '';
	}

	function setError( row, message ) {
		var field = fieldOf( row );
		var old = row.querySelector( '.checkout-inline-error-message' );

		if ( old ) {
			old.remove();
		}

		if ( ! message ) {
			row.classList.remove( 'woocommerce-invalid', 'woocommerce-invalid-required-field' );
			if ( field ) {
				field.removeAttribute( 'aria-invalid' );
				field.removeAttribute( 'aria-describedby' );
			}
			return;
		}

		var id = ( field && field.id ? field.id : 'field' ) + '_description';
		var p = document.createElement( 'p' );
		p.className = 'checkout-inline-error-message';
		p.id = id;
		p.textContent = message;

		// Under the input (and under the verify widget for the phone,
		// so the message sits next to the thing that fixes it).
		row.appendChild( p );
		row.classList.add( 'woocommerce-invalid' );
		row.classList.remove( 'woocommerce-validated' );

		if ( field ) {
			field.setAttribute( 'aria-invalid', 'true' );
			field.setAttribute( 'aria-describedby', id );
		}
	}

	function validateRow( row ) {
		if ( ! isRelevant( row ) ) {
			setError( row, '' );
			return true;
		}

		var message = problemOf( row );

		// A well-formed phone that hasn't been verified is still a
		// blocker, but only report it when asked to leave the step —
		// not while the customer is on their way to the verify button.
		setError( row, message );
		return ! message;
	}

	/**
	 * Checks every relevant row inside `scope`. Returns the first bad
	 * field (focused + scrolled to) or null.
	 */
	function validateScope( scope ) {
		var first = null;
		var bad = 0;

		scope.querySelectorAll( '.form-row' ).forEach( function ( row ) {
			if ( ! fieldOf( row ) ) {
				return;
			}
			if ( ! validateRow( row ) ) {
				bad++;
				if ( ! first ) {
					first = row;
				}
			}
		} );

		// Phone shape is fine but not yet verified.
		var phoneRow = scope.querySelector( '#billing_phone_field' );
		if ( phoneRow && isRelevant( phoneRow ) && ! phoneRow.classList.contains( 'woocommerce-invalid' ) && ! phoneVerified() ) {
			setError( phoneRow, t( 'phoneUnverified', 'شمارهٔ موبایل را با کد پیامکی تأیید کنید.' ) );
			bad++;
			if ( ! first ) {
				first = phoneRow;
			}
			var widget = phoneRow.querySelector( '[data-phone-verify]' );
			if ( widget ) {
				widget.classList.remove( 'is-nudged' );
				void widget.offsetWidth; // restart the nudge animation
				widget.classList.add( 'is-nudged' );
			}
		}

		if ( first ) {
			var target = fieldOf( first );
			first.scrollIntoView( { behavior: 'smooth', block: 'center' } );
			if ( target ) {
				setTimeout( function () {
					target.focus( { preventScroll: true } );
				}, 350 );
			}
			toast( bad > 1 ? t( 'fixFields', 'چند مورد کامل نشده؛ موارد قرمز را بررسی کنید.' ) : first.querySelector( '.checkout-inline-error-message' ).textContent );
		}

		return first;
	}

	function initFieldValidation() {
		// Leaving a field: say what's wrong with it, right there.
		form.addEventListener( 'focusout', function ( e ) {
			var row = e.target.closest && e.target.closest( '.form-row' );
			if ( ! row || ! fieldOf( row ) || e.target !== fieldOf( row ) ) {
				return;
			}
			// An untouched empty field isn't an error yet when the
			// customer is just tabbing past it on the way in.
			if ( '' === String( e.target.value ).trim() && ! row.classList.contains( 'woocommerce-invalid' ) && ! e.target.dataset.touched ) {
				return;
			}
			validateRow( row );
		} );

		form.addEventListener( 'input', function ( e ) {
			e.target.dataset.touched = '1';
			var row = e.target.closest && e.target.closest( '.form-row' );
			// Clear as soon as it's fixed, don't nag while typing.
			if ( row && row.classList.contains( 'woocommerce-invalid' ) && ! problemOf( row ) ) {
				setError( row, '' );
			}
		} );

		form.addEventListener( 'change', function ( e ) {
			var row = e.target.closest && e.target.closest( '.form-row' );
			if ( row && 'SELECT' === e.target.tagName && fieldOf( row ) === e.target ) {
				validateRow( row );
			}
		} );

		// Digits only, Latin, capped — for postcode and phone.
		form.addEventListener( 'input', function ( e ) {
			var el = e.target;
			var max = 0;
			if ( el.closest( '.ss-postcode' ) ) {
				max = 10;
			} else if ( 'billing_phone' === el.id ) {
				max = 11;
			} else {
				return;
			}
			var clean = latinDigits( el.value ).replace( /\D/g, '' ).slice( 0, max );
			if ( clean !== el.value ) {
				el.value = clean;
			}
		} );
	}

	/* ------------------------------------------------------------------
	 * Province → city
	 * ---------------------------------------------------------------- */

	function initCitySelects() {
		var cities = conf().cities || {};

		[ 'billing', 'shipping' ].forEach( function ( group ) {
			var state = document.getElementById( group + '_state' );
			var city = document.getElementById( group + '_city' );
			var otherRow = document.getElementById( group + '_city_other_field' );
			var other = document.getElementById( group + '_city_other' );

			if ( ! state || ! city || 'SELECT' !== city.tagName ) {
				return;
			}

			function syncOther() {
				var show = '__other__' === city.value;
				if ( otherRow ) {
					otherRow.hidden = ! show;
					if ( ! show ) {
						setError( otherRow, '' );
					}
				}
				if ( show && other ) {
					other.focus();
				}
			}

			function fill( keepValue ) {
				var list = cities[ state.value ] || [];
				var previous = keepValue ? city.value : '';

				city.innerHTML = '';

				var first = document.createElement( 'option' );
				first.value = '';
				first.textContent = state.value ? t( 'pickCity', 'شهر را انتخاب کنید' ) : t( 'pickProvince', 'ابتدا استان را انتخاب کنید' );
				city.appendChild( first );

				list.forEach( function ( name ) {
					var opt = document.createElement( 'option' );
					opt.value = name;
					opt.textContent = name;
					city.appendChild( opt );
				} );

				if ( state.value ) {
					var otherOpt = document.createElement( 'option' );
					otherOpt.value = '__other__';
					otherOpt.textContent = t( 'otherCity', 'شهر من در فهرست نیست…' );
					city.appendChild( otherOpt );
				}

				city.disabled = ! state.value;

				if ( previous && ( list.indexOf( previous ) > -1 || '__other__' === previous ) ) {
					city.value = previous;
				} else if ( previous && state.value && other ) {
					// A saved city that isn't on our list: keep it as typed.
					city.value = '__other__';
					other.value = previous;
				} else if ( 1 === list.length ) {
					city.value = list[ 0 ];
				}

				syncOther();
			}

			fill( true );

			state.addEventListener( 'change', function () {
				fill( false );
				setError( city.closest( '.form-row' ), '' );
				// Province is chosen; the city is the obvious next thing.
				if ( state.value ) {
					city.focus();
				}
			} );

			city.addEventListener( 'change', syncOther );
		} );
	}

	/* ------------------------------------------------------------------
	 * Phone verification
	 * ---------------------------------------------------------------- */

	var pv = null;

	function phoneVerified() {
		if ( ! pv ) {
			return true; // No widget (e.g. not rendered): let the server decide.
		}
		var input = document.getElementById( 'billing_phone' );
		return 'verified' === pv.dataset.state && input && normalizePhone( input.value ) === pv.dataset.verifiedPhone;
	}

	function initPhoneVerify() {
		pv = document.querySelector( '[data-phone-verify]' );
		var input = document.getElementById( 'billing_phone' );

		if ( ! pv || ! input ) {
			pv = null;
			return;
		}

		var row = input.closest( '.form-row' );
		var sendBtn = pv.querySelector( '[data-pv-send]' );
		var checkBtn = pv.querySelector( '[data-pv-check]' );
		var resendBtn = pv.querySelector( '[data-pv-resend]' );
		var codeInput = pv.querySelector( '[data-pv-code]' );
		var sentLabel = pv.querySelector( '[data-pv-sent-label]' );
		var msg = pv.querySelector( '[data-pv-msg]' );
		var timer = null;
		var busy = false;

		function setState( state ) {
			pv.dataset.state = state;
			input.readOnly = 'verified' === state || 'sent' === state;
			if ( 'verified' === state ) {
				setError( row, '' );
				row.classList.add( 'woocommerce-validated' );
			}
		}

		function say( text, tone ) {
			msg.textContent = text || '';
			msg.className = 'phone-verify__msg' + ( tone ? ' is-' + tone : '' );
		}

		function countdown( seconds ) {
			clearInterval( timer );
			var left = Math.max( 0, parseInt( seconds, 10 ) || 0 );
			resendBtn.disabled = left > 0;

			function tick() {
				if ( left <= 0 ) {
					clearInterval( timer );
					resendBtn.disabled = false;
					resendBtn.textContent = t( 'resend', 'ارسال دوباره' );
					return;
				}
				resendBtn.textContent = fmt( t( 'resendIn', 'ارسال دوباره (%s)' ), persianDigits( left ) );
				left--;
			}

			tick();
			timer = setInterval( tick, 1000 );
		}

		function send() {
			var phone = normalizePhone( input.value );

			if ( ! /^09\d{9}$/.test( phone ) ) {
				setError( row, t( 'phone', 'شمارهٔ موبایل باید ۱۱ رقم و با ۰۹ شروع شود.' ) );
				input.focus();
				return;
			}

			if ( busy ) {
				return;
			}
			busy = true;
			setError( row, '' );
			say( t( 'sending', 'در حال ارسال…' ) );
			sendBtn.disabled = true;

			post( { action: 'stocksystem_request_otp', nonce: conf().otpNonce, phone: phone } )
				.then( function ( res ) {
					var data = res.data || {};

					if ( res.success || 'throttled' === data.code ) {
						input.value = phone;
						setState( 'sent' );
						sentLabel.textContent = fmt( t( 'codeSentTo', 'کد به %s پیامک شد.' ), persianDigits( phone ) );
						say( res.success ? '' : data.message, res.success ? '' : 'info' );
						countdown( res.success ? data.resend_in || conf().resendIn : data.retry_after );
						codeInput.value = '';
						codeInput.focus();
						if ( data.debug_code ) {
							// WP_DEBUG only — the server never sends this in production.
							toast( 'کد آزمایشی: ' + persianDigits( data.debug_code ), 'info' );
						}
						return;
					}

					setError( row, data.message || t( 'network' ) );
					say( '' );
				} )
				.catch( function () {
					say( t( 'network', 'ارتباط برقرار نشد.' ), 'error' );
				} )
				.then( function () {
					busy = false;
					sendBtn.disabled = false;
				} );
		}

		function check() {
			var code = latinDigits( codeInput.value ).replace( /\D/g, '' );

			if ( 4 !== code.length ) {
				say( t( 'code4', 'کد ۴ رقمی را کامل وارد کنید.' ), 'error' );
				codeInput.focus();
				return;
			}

			if ( busy ) {
				return;
			}
			busy = true;
			checkBtn.disabled = true;
			say( t( 'checking', 'در حال بررسی…' ) );

			post( {
				action: 'stocksystem_checkout_verify_phone',
				nonce: conf().otpNonce,
				phone: normalizePhone( input.value ),
				code: code,
			} )
				.then( function ( res ) {
					var data = res.data || {};
					if ( res.success ) {
						pv.dataset.verifiedPhone = data.phone;
						clearInterval( timer );
						setState( 'verified' );
						say( '' );
						return;
					}
					say( data.message || t( 'network' ), 'error' );
					if ( 'expired' === data.code || 'too_many' === data.code ) {
						resendBtn.disabled = false;
						resendBtn.textContent = t( 'resend', 'ارسال دوباره' );
						clearInterval( timer );
					}
					codeInput.select();
				} )
				.catch( function () {
					say( t( 'network', 'ارتباط برقرار نشد.' ), 'error' );
				} )
				.then( function () {
					busy = false;
					checkBtn.disabled = false;
				} );
		}

		function edit() {
			clearInterval( timer );
			setState( 'idle' );
			say( '' );
			input.focus();
			input.select();
		}

		sendBtn.addEventListener( 'click', send );
		resendBtn.addEventListener( 'click', send );
		checkBtn.addEventListener( 'click', check );
		pv.querySelectorAll( '[data-pv-change]' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', edit );
		} );

		codeInput.addEventListener( 'input', function () {
			var clean = latinDigits( codeInput.value ).replace( /\D/g, '' ).slice( 0, 4 );
			if ( clean !== codeInput.value ) {
				codeInput.value = clean;
			}
			if ( 4 === clean.length ) {
				check(); // Pasted or auto-filled from the SMS: no extra tap.
			}
		} );

		// Enter in either box does the obvious thing instead of
		// submitting the whole checkout.
		codeInput.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault();
				check();
			}
		} );
		input.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key && 'idle' === pv.dataset.state ) {
				e.preventDefault();
				send();
			}
		} );

		// Typing a different number un-verifies; typing back the
		// verified one re-verifies without another SMS.
		input.addEventListener( 'input', function () {
			if ( 'idle' !== pv.dataset.state && 'verified' !== pv.dataset.state ) {
				return;
			}
			var same = pv.dataset.verifiedPhone && normalizePhone( input.value ) === pv.dataset.verifiedPhone;
			setState( same ? 'verified' : 'idle' );
		} );

		setState( pv.dataset.state || 'idle' );
	}

	/* ------------------------------------------------------------------
	 * Bank transfer: copy buttons + receipt upload
	 * ---------------------------------------------------------------- */

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		return new Promise( function ( resolve ) {
			var area = document.createElement( 'textarea' );
			area.value = text;
			area.setAttribute( 'readonly', '' );
			area.style.position = 'fixed';
			area.style.opacity = '0';
			document.body.appendChild( area );
			area.select();
			try {
				document.execCommand( 'copy' );
			} catch ( err ) {}
			area.remove();
			resolve();
		} );
	}

	function initCopyButtons() {
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest && e.target.closest( '[data-copy]' );
			if ( ! btn ) {
				return;
			}
			e.preventDefault();
			copyText( btn.getAttribute( 'data-copy' ) ).then( function () {
				var label = btn.querySelector( 'span' );
				var before = label ? label.textContent : '';
				btn.classList.add( 'is-copied' );
				if ( label ) {
					label.textContent = t( 'copied', 'کپی شد' );
				}
				setTimeout( function () {
					btn.classList.remove( 'is-copied' );
					if ( label ) {
						label.textContent = before;
					}
				}, 1600 );
			} );
		} );
	}

	function receiptProblem( file ) {
		if ( file.size > ( conf().maxReceipt || 5242880 ) ) {
			return t( 'receiptTooBig', 'حجم فایل بیشتر از ۵ مگابایت است.' );
		}
		if ( ! /\.(jpe?g|png|webp|heic|pdf)$/i.test( file.name ) && ! /^image\//.test( file.type ) && 'application/pdf' !== file.type ) {
			return t( 'receiptType', 'فقط تصویر یا PDF قابل قبول است.' );
		}
		return '';
	}

	function initReceiptUpload() {
		// Delegated: the payment box is re-rendered by every
		// update_checkout, and its uploaded state comes back from the
		// server session each time.
		document.addEventListener( 'change', function ( e ) {
			var input = e.target;

			if ( input.matches && input.matches( '[data-receipt-order-input]' ) ) {
				var file0 = input.files && input.files[ 0 ];
				var labelEl = input.closest( 'form' ).querySelector( '[data-receipt-order-label]' );
				var problem0 = file0 ? receiptProblem( file0 ) : '';
				if ( problem0 ) {
					toast( problem0 );
					input.value = '';
					return;
				}
				if ( file0 && labelEl ) {
					labelEl.textContent = file0.name;
					input.closest( '.receipt-upload' ).classList.add( 'has-file' );
				}
				return;
			}

			if ( ! input.matches || ! input.matches( '[data-receipt-input]' ) ) {
				return;
			}

			var box = input.closest( '[data-receipt-upload]' );
			var label = box.querySelector( '[data-receipt-label]' );
			var hint = box.querySelector( '[data-receipt-hint]' );
			var file = input.files && input.files[ 0 ];

			if ( ! file ) {
				return;
			}

			var problem = receiptProblem( file );
			if ( problem ) {
				toast( problem );
				input.value = '';
				return;
			}

			var data = new FormData();
			data.append( 'action', 'stocksystem_checkout_receipt' );
			data.append( 'nonce', conf().receiptNonce );
			data.append( 'receipt', file );

			box.classList.add( 'is-busy' );
			box.classList.remove( 'is-uploaded' );
			label.textContent = label.getAttribute( 'data-busy' );

			post( data )
				.then( function ( res ) {
					if ( res.success ) {
						box.classList.add( 'is-uploaded' );
						label.textContent = label.getAttribute( 'data-done' );
						hint.textContent = file.name;
						return;
					}
					label.textContent = label.getAttribute( 'data-idle' );
					toast( ( res.data && res.data.message ) || t( 'receiptFailed' ) );
				} )
				.catch( function () {
					label.textContent = label.getAttribute( 'data-idle' );
					toast( t( 'receiptFailed', 'آپلود فیش انجام نشد.' ) );
				} )
				.then( function () {
					box.classList.remove( 'is-busy' );
					input.value = '';
				} );
		} );

		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest && e.target.closest( '[data-receipt-remove]' );
			if ( ! btn ) {
				return;
			}
			var box = btn.closest( '[data-receipt-upload]' );
			var label = box.querySelector( '[data-receipt-label]' );
			post( { action: 'stocksystem_checkout_receipt_remove', nonce: conf().receiptNonce } ).then( function () {
				box.classList.remove( 'is-uploaded' );
				label.textContent = label.getAttribute( 'data-idle' );
			} );
		} );
	}

	/* ------------------------------------------------------------------
	 * Steps
	 * ---------------------------------------------------------------- */

	function initSteps() {
		var stepInfo = document.getElementById( 'checkout-step-info' );
		var stepPayment = document.getElementById( 'checkout-step-payment' );
		var continueBtn = document.getElementById( 'checkout-continue-to-payment' );
		var backBtn = document.getElementById( 'checkout-back-to-info' );
		var stepper = document.querySelector( '.checkout-stepper' );

		if ( ! stepInfo || ! stepPayment || ! continueBtn ) {
			return;
		}

		function setStepperStage( stage ) {
			if ( ! stepper ) {
				return;
			}
			stepper.querySelectorAll( '.checkout-stepper__stage' ).forEach( function ( el, index ) {
				var number = index + 1;
				el.classList.remove( 'is-current', 'is-done' );
				if ( number < stage ) {
					el.classList.add( 'is-done' );
				} else if ( number === stage ) {
					el.classList.add( 'is-current' );
				}
			} );
		}

		var bar = document.querySelector( '[data-checkout-bar]' );
		var barCta = bar && bar.querySelector( '[data-checkout-bar-cta]' );
		var barTotal = bar && bar.querySelector( '[data-checkout-bar-total]' );

		function syncBar() {
			if ( ! bar ) {
				return;
			}
			var onPayment = ! stepPayment.hidden;
			barCta.textContent = onPayment ? barCta.getAttribute( 'data-label-pay' ) : barCta.getAttribute( 'data-label-continue' );
			var reviewTotal = onPayment && document.querySelector( '#order_review .checkout-summary__total-amount' );
			if ( reviewTotal && reviewTotal.innerHTML.trim() ) {
				barTotal.innerHTML = reviewTotal.innerHTML;
			}
		}

		function showInfo( scroll ) {
			stepPayment.hidden = true;
			stepInfo.hidden = false;
			setStepperStage( 2 );
			syncBar();
			if ( scroll ) {
				stepInfo.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			}
		}

		function showPayment() {
			stepInfo.hidden = true;
			stepPayment.hidden = false;
			setStepperStage( 3 );
			syncBar();
			stepPayment.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			if ( $ ) {
				$( document.body ).trigger( 'update_checkout' );
			}
		}

		continueBtn.addEventListener( 'click', function () {
			if ( validateScope( stepInfo ) ) {
				return;
			}
			showPayment();
		} );

		if ( backBtn ) {
			backBtn.addEventListener( 'click', function () {
				showInfo( true );
			} );
		}

		if ( bar ) {
			barCta.addEventListener( 'click', function () {
				var placeOrder = document.getElementById( 'place_order' );
				if ( ! stepPayment.hidden && placeOrder ) {
					placeOrder.click();
				} else {
					continueBtn.click();
				}
			} );
		}

		if ( ! $ ) {
			return;
		}

		$( document.body ).on( 'updated_checkout', syncBar );

		// Last line of defence before WooCommerce posts the order: if
		// anything in step one went stale (e.g. the phone was edited
		// back on step one and never re-verified), go back there and
		// point at it rather than letting the server bounce the order.
		$( 'form.checkout' ).on( 'checkout_place_order', function () {
			if ( stepInfo.hidden ) {
				stepInfo.hidden = false; // so focus/scroll can reach the field
				var bad = validateScope( stepInfo );
				if ( bad ) {
					showInfo( false );
					return false;
				}
				stepInfo.hidden = true;
			}
			return true;
		} );

		// Server-side errors carry the field id; if it's a step-one
		// field, take the customer to it instead of leaving them on the
		// payment step reading a list.
		$( document.body ).on( 'checkout_error', function () {
			var ids = [];
			document.querySelectorAll( '.woocommerce-NoticeGroup-checkout li[data-id]' ).forEach( function ( li ) {
				ids.push( li.getAttribute( 'data-id' ) );
			} );

			var target = null;
			ids.some( function ( id ) {
				var el = document.getElementById( id );
				if ( el && stepInfo.contains( el ) ) {
					target = el;
					return true;
				}
				return false;
			} );

			if ( target ) {
				showInfo( false );
				var row = target.closest( '.form-row' );
				setTimeout( function () {
					( row || target ).scrollIntoView( { behavior: 'smooth', block: 'center' } );
					target.focus( { preventScroll: true } );
				}, 50 );
			}
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		initCopyButtons();
		initReceiptUpload();

		form = document.querySelector( 'form.woocommerce-checkout' );
		if ( ! form ) {
			return;
		}

		initFieldValidation();
		initCitySelects();
		initPhoneVerify();
		initSteps();
	} );
} )( window.jQuery );
