/**
 * «مشاورهٔ خرید» chat: the buying guide (inc/shop-assistant.php) and live
 * support (inc/live-chat.php) in one window. Floating on every page, or
 * mounted full-width on /guide/ (#ss-guide-inline).
 */
( function () {
	'use strict';

	var cfg = window.stocksystemAssistant;
	if ( ! cfg || ! window.fetch ) {
		return;
	}

	var TOKEN_KEY = 'ss_chat_token';
	var AFTER_KEY = 'ss_chat_after';
	var store = {
		get: function ( k ) { try { return window.localStorage.getItem( k ); } catch ( e ) { return null; } },
		set: function ( k, v ) { try { window.localStorage.setItem( k, v ); } catch ( e ) {} },
		del: function ( k ) { try { window.localStorage.removeItem( k ); } catch ( e ) {} }
	};

	var root = document.querySelector( '[data-ss-assist]' );
	var inlineHost = document.getElementById( 'ss-guide-inline' );
	var panel = null;
	var log = null;
	var input = null;
	var statusEl = null;
	var hello = null;
	var started = false;
	var state = { device: '', usage: '', budget: null, brand: '' };
	var mode = 'guide'; // guide | phone | support
	var pendingText = '';
	var lastPicks = [];
	var pollTimer = null;
	var after = parseInt( store.get( AFTER_KEY ) || '0', 10 ) || 0;
	var SAVE_KEY = 'ss_chat_log_v1';
	var SAVE_TTL = 12 * 3600000; // a conversation is kept for 12 hours
	var step = '';               // which buttons are showing (rebuilt after reload)
	var stepArg = null;
	var historyShown = false;    // the expert conversation is already in the log
	var saveTimer = null;

	/* ---------- helpers ---------- */

	function fa( n ) {
		return String( n ).replace( /\d/g, function ( d ) { return '۰۱۲۳۴۵۶۷۸۹'[ d ]; } );
	}

	function esc( text ) {
		var div = document.createElement( 'div' );
		div.textContent = text == null ? '' : String( text );
		return div.innerHTML;
	}

	function api( path, options ) {
		options = options || {};
		var headers = { 'Content-Type': 'application/json' };
		var token = store.get( TOKEN_KEY );
		if ( token ) {
			headers[ 'X-SS-Chat' ] = token;
		}
		return fetch( cfg.api + path, {
			method: options.body ? 'POST' : 'GET',
			headers: headers,
			credentials: 'omit',
			body: options.body ? JSON.stringify( options.body ) : undefined
		} ).then( function ( r ) {
			return r.json().then( function ( data ) {
				if ( ! r.ok ) {
					var err = new Error( ( data && data.message ) || 'error' );
					err.status = r.status;
					throw err;
				}
				return data;
			} );
		} );
	}

	function money( amount ) {
		var m = amount / 1000000;
		return fa( m >= 10 ? Math.round( m ) : Math.round( m * 10 ) / 10 ).replace( '.', '٫' ) + ' میلیون';
	}

	function scrollDown() {
		window.requestAnimationFrame( function () {
			log.scrollTop = log.scrollHeight;
		} );
	}

	/* ---------- messages ---------- */

	function bubble( cls, html ) {
		var el = document.createElement( 'div' );
		el.className = 'ss-chat__msg ' + cls;
		if ( /--me|--shop/.test( cls ) ) {
			el.setAttribute( 'data-clarity-mask', 'true' ); // the customer's own words stay out of recordings
		}
		el.innerHTML = html;
		log.appendChild( el );
		scrollDown();
		save();
		return el;
	}

	/* ---------- keeping the conversation across reloads/pages ---------- */

	function save() {
		window.clearTimeout( saveTimer );
		saveTimer = window.setTimeout( saveNow, 120 );
	}

	function saveNow() {
		if ( ! log || ! hello ) {
			return;
		}
		var copy = log.cloneNode( true );
		Array.prototype.forEach.call( copy.querySelectorAll( '.ss-chat__chips, .ss-chat__typing' ), function ( el ) {
			el.remove();
		} );
		try {
			window.localStorage.setItem( SAVE_KEY, JSON.stringify( {
				at: Date.now(),
				html: copy.innerHTML,
				state: state,
				mode: mode,
				picks: lastPicks,
				step: step,
				arg: stepArg,
				history: historyShown,
				phone: cfg.phone || '',
				open: !! ( panel && ! panel.hidden && ! inlineHost ),
				pending: pendingText
			} ) );
		} catch ( e ) {}
	}

	function loadSaved() {
		var saved = null;
		try {
			saved = JSON.parse( window.localStorage.getItem( SAVE_KEY ) || 'null' );
		} catch ( e ) {}
		if ( ! saved || ! saved.html || Date.now() - saved.at > SAVE_TTL ) {
			return null;
		}
		return saved;
	}

	function forget() {
		store.del( SAVE_KEY );
	}

	function restore( saved ) {
		log.innerHTML = saved.html;
		state = saved.state || state;
		mode = saved.mode || 'guide';
		lastPicks = saved.picks || [];
		historyShown = !! saved.history;
		pendingText = saved.pending || '';
		if ( saved.phone && ! cfg.phone ) {
			cfg.phone = saved.phone;
		}
		setPlaceholder();
		if ( saved.step ) {
			showStep( saved.step, saved.arg );
		}
		scrollDown();
		if ( mode === 'support' ) {
			startPolling( true );
		}
	}


	function user( text ) {
		bubble( 'ss-chat__msg--me', esc( text ).replace( /\n/g, '<br>' ) );
	}

	/** Bot message after a short «typing…», then optional chips/cards. */
	function bot( html, extra ) {
		extra = extra || {};
		clearChips();
		var typing = bubble( 'ss-chat__msg--bot ss-chat__typing', '<span></span><span></span><span></span>' );
		return new Promise( function ( resolve ) {
			window.setTimeout( function () {
				typing.remove();
				if ( html ) {
					bubble( 'ss-chat__msg--bot', html );
				}
				if ( extra.cards && extra.cards.length ) {
					cards( extra.cards );
				}
				if ( extra.step ) {
					showStep( extra.step, extra.arg );
				} else {
					step = '';
					save();
				}
				resolve();
			}, extra.fast ? 250 : 450 + Math.min( 500, ( html || '' ).length * 4 ) );
		} );
	}

	function clearChips() {
		Array.prototype.forEach.call( log.querySelectorAll( '.ss-chat__chips' ), function ( el ) {
			el.remove();
		} );
	}

	function chips( list ) {
		var wrap = document.createElement( 'div' );
		wrap.className = 'ss-chat__chips';
		list.forEach( function ( chip ) {
			var el;
			if ( chip.href ) {
				el = document.createElement( 'a' );
				el.href = chip.href;
			} else {
				el = document.createElement( 'button' );
				el.type = 'button';
				el.addEventListener( 'click', function () {
					clearChips();
					if ( ! chip.silent ) {
						user( chip.label );
					}
					chip.run();
				} );
			}
			el.className = 'ss-chat__chip' + ( chip.primary ? ' ss-chat__chip--primary' : '' );
			el.textContent = chip.label;
			wrap.appendChild( el );
		} );
		log.appendChild( wrap );
		scrollDown();
	}

	/** Following a link out of the chat: don't reopen the window on the next page. */
	function leaving() {
		if ( panel && ! inlineHost ) {
			panel.hidden = true;
		}
		saveNow();
	}

	/** Shows a named set of buttons (so it can be rebuilt after a reload). */
	function showStep( name, arg ) {
		step = name;
		stepArg = arg === undefined ? null : arg;
		var list = stepChips( name, stepArg );
		if ( list.length ) {
			chips( list );
		}
		save();
	}

	function stepChips( name, arg ) {
		var support = hello && hello.support && hello.support.enabled;
		var list = [];
		switch ( name ) {
			case 'greet':
				list = ( hello.devices || [] ).map( function ( d ) {
					return { label: d.label, run: function () { setDevice( d.key ); } };
				} );
				if ( store.get( TOKEN_KEY ) ) {
					list.unshift( { label: '💬 ادامهٔ گفتگو با کارشناس', primary: true, run: startSupport } );
				} else if ( support ) {
					list.push( supportChip() );
				}
				return list;
			case 'usage':
				return ( hello.usages || [] ).filter( function ( u ) {
					return state.device === 'laptop' || u.key !== 'gaming';
				} ).map( function ( u ) {
					return { label: u.label, run: function () { state.usage = u.key; next(); } };
				} );
			case 'budget':
				var device = deviceInfo( state.device );
				return ( device ? device.budgets : [] ).map( function ( b ) {
					return { label: b.label, run: function () { state.budget = b.max; next(); } };
				} );
			case 'results':
				arg = arg || {};
				if ( arg.cheapest ) {
					list.push( { label: '💸 ارزان‌تر', run: function () { state.budget = Math.max( 1, arg.cheapest - 1 ); recommend(); } } );
				}
				if ( state.budget ) {
					list.push( { label: '🚀 قوی‌تر', run: function () { state.budget = Math.round( state.budget * 1.35 ); recommend(); } } );
				}
				if ( state.device !== 'tablet' ) {
					list.push( { label: state.brand ? '🏷️ همهٔ برندها' : '🏷️ برند خاص', run: chooseBrand } );
				}
				if ( arg.more && arg.all_url ) {
					list.push( { label: 'همهٔ گزینه‌ها (' + fa( arg.more ) + ')', href: arg.all_url } );
				}
				list.push( { label: '↺ از اول', run: restart } );
				if ( support ) {
					list.push( supportChip() );
				}
				return list;
			case 'brand':
				return [ [ 'hp', 'HP' ], [ 'dell', 'Dell' ], [ 'lenovo', 'Lenovo' ], [ 'microsoft', 'Surface' ], [ 'apple', 'Apple' ] ].map( function ( b ) {
					return { label: b[ 1 ], run: function () { state.brand = b[ 0 ]; recommend(); } };
				} );
			case 'support-offer':
				var asked = arg && arg.text ? arg.text : '';
				if ( support ) {
					list.push( { label: '💬 صحبت با کارشناس', primary: true, run: function () { startSupport( asked ); } } );
				}
				if ( cfg.tracking && /سفارش|پیگیری|رهگیری|ارسال|نرسید/.test( asked ) ) {
					list.push( { label: '📦 پیگیری سفارش', href: cfg.tracking } );
				}
				list.push( { label: 'نه، کمک برای انتخاب', run: next } );
				return list;
			case 'found':
				list = [ { label: 'همهٔ نتایج', href: arg && arg.all_url }, { label: 'کمک برای انتخاب', run: next } ];
				if ( support ) {
					list.push( supportChip() );
				}
				return list;
			case 'unknown':
				return [ { label: 'کمک برای انتخاب', run: next } ].concat( support ? [ supportChip() ] : [] );
			case 'failed':
				return [ { label: '↺ دوباره', run: restart } ];
		}
		return list;
	}

	function cards( list ) {
		var wrap = document.createElement( 'div' );
		wrap.className = 'ss-chat__cards';
		wrap.innerHTML = list.map( function ( p, i ) {
			return '<a class="ss-chat__card" href="' + esc( p.url ) + '">' +
				( i === 0 && p.why ? '<span class="ss-chat__best">پیشنهاد اول</span>' : '' ) +
				'<img src="' + esc( p.image ) + '" alt="" width="72" height="72" loading="lazy">' +
				'<span class="ss-chat__card-body">' +
				'<strong>' + esc( p.name ) + '</strong>' +
				( p.spec ? '<span class="ss-chat__spec">' + p.spec.split( ' · ' ).map( function ( part ) { return '<bdi>' + esc( part ) + '</bdi>'; } ).join( ' · ' ) + '</span>' : '' ) +
				( p.why ? '<span class="ss-chat__why">' + esc( p.why ) + '</span>' : '' ) +
				'<span class="ss-chat__price">' + esc( p.price ) + '</span>' +
				'</span></a>';
		} ).join( '' );
		log.appendChild( wrap );
		scrollDown();
		save();
	}

	/* ---------- guide flow ---------- */

	function deviceInfo( key ) {
		var found = null;
		( hello.devices || [] ).forEach( function ( d ) {
			if ( d.key === key ) {
				found = d;
			}
		} );
		return found;
	}

	function usageInfo( key ) {
		var found = null;
		( hello.usages || [] ).forEach( function ( u ) {
			if ( u.key === key ) {
				found = u;
			}
		} );
		return found;
	}

	function supportChip() {
		return { label: '💬 صحبت با کارشناس', run: startSupport };
	}

	function greet() {
		return bot( 'سلام 👋 من دستیار خرید استوک سیستم هستم.<br>بگید دنبال چه دستگاهی هستید تا از بین کالاهای <b>موجود</b>، بهترین گزینه را با قیمت دقیق پیشنهاد بدم. می‌تونید سؤالتون رو هم همین پایین بنویسید.', { step: 'greet' } );
	}

	function setDevice( key ) {
		state.device = key;
		next();
	}

	/** Asks for whatever is still missing, or shows picks. */
	function next() {
		if ( ! state.device ) {
			state.device = 'laptop';
		}
		if ( ! state.usage && state.device !== 'tablet' ) {
			return bot( 'برای چه کاری می‌خواهید؟', { step: 'usage' } );
		}
		if ( state.budget === null ) {
			return bot( 'بودجه‌تون حدوداً چقدره؟ <small>(یا عددش رو بنویسید؛ مثلاً «۹۵ میلیون»)</small>', { step: 'budget' } );
		}
		return recommend();
	}

	function summary() {
		var device = deviceInfo( state.device );
		var usage = usageInfo( state.usage );
		var parts = [];
		parts.push( device ? device.label : 'لپ‌تاپ' );
		if ( usage && state.device !== 'tablet' ) {
			parts.push( 'برای ' + usage.short );
		}
		parts.push( state.budget ? 'بودجه تا ' + money( state.budget ) : 'بدون محدودیت بودجه' );
		if ( state.brand ) {
			parts.push( 'برند ' + state.brand.toUpperCase() );
		}
		return parts.join( '، ' );
	}

	function recommend() {
		return api( 'guide/recommend', { body: state } ).then( function ( data ) {
			lastPicks = data.products || [];
			var text;
			if ( data.note ) {
				text = esc( data.note );
			} else if ( lastPicks.length ) {
				text = 'برای <b>' + esc( summary() ) + '</b>، این‌ها بهترین انتخاب‌های موجود ما هستند 👇';
			} else {
				text = 'برای این ترکیب کالای موجودی پیدا نکردم 😕 بودجه یا نوع کار را تغییر بدید، یا با کارشناس صحبت کنید تا موجودی بعدی را خبرتان کنیم.';
			}
			var arg = {
				cheapest: lastPicks.length > 1 ? Math.min.apply( null, lastPicks.map( function ( p ) { return p.amount; } ) ) : 0,
				more: data.more ? data.more + lastPicks.length : 0,
				all_url: data.all_url || ''
			};
			if ( ! lastPicks.length ) {
				return bot( text, { step: 'results', arg: arg } );
			}
			return bot( text, { cards: lastPicks } ).then( function () {
				return bot( 'روی هر کدام بزنید، با همین مشخصاتِ انتخاب‌شده باز می‌شود. سؤالی داشتید بپرسید 🙂', { fast: true, step: 'results', arg: arg } );
			} );
		} ).catch( failed );
	}

	function chooseBrand() {
		if ( state.brand ) {
			state.brand = '';
			return recommend();
		}
		return bot( 'کدام برند؟', { step: 'brand' } );
	}

	function restart() {
		state = { device: '', usage: '', budget: null, brand: '' };
		lastPicks = [];
		mode = 'guide';
		setPlaceholder();
		greet();
	}

	function failed() {
		bot( 'ارتباط برقرار نشد 😕 لطفاً دوباره امتحان کنید.', { step: 'failed' } );
	}

	/** Typed text in guide mode: let the server work out what it means. */
	function understand( text ) {
		return api( 'guide/understand', { body: { text: text } } ).then( function ( r ) {
			var knew = false;
			[ 'device', 'usage', 'brand' ].forEach( function ( k ) {
				if ( r[ k ] ) {
					state[ k ] = r[ k ];
					knew = true;
				}
			} );
			if ( r.budget ) {
				state.budget = r.budget;
				knew = true;
			}

			if ( r.support ) {
				return bot( 'این سؤال را بهتر است کارشناس ما جواب بدهد. همین‌جا وصلتان می‌کنم 👇', { step: 'support-offer', arg: { text: text } } );
			}
			if ( knew ) {
				return next();
			}
			if ( r.greeting ) {
				return greet();
			}
			if ( r.products && r.products.length ) {
				return bot( 'این‌ها را پیدا کردم:', { cards: r.products, step: 'found', arg: { all_url: r.all_url } } );
			}
			return bot( 'متوجه نشدم 🙂 مثلاً بنویسید «لپ‌تاپ برای اتوکد تا ۱۲۰ میلیون»، یا سؤالتان را از کارشناس بپرسید.', { step: 'unknown' } );
		} ).catch( failed );
	}

	/* ---------- live support ---------- */

	function productName() {
		var h = document.querySelector( '.single-product .buy-box__title, .single-product h1.product_title' );
		return h ? h.textContent.trim() : '';
	}

	function contextNote() {
		var note = 'صفحه: ' + document.title;
		if ( state.device || state.usage ) {
			note = 'دستیار: ' + summary() + '\n' + note;
		}
		if ( lastPicks.length ) {
			note += '\nپیشنهادهای دستیار: ' + lastPicks.map( function ( p ) { return p.name + ' (' + p.price + ')'; } ).join('، ');
		}
		return note;
	}

	function startSupport( firstText ) {
		pendingText = typeof firstText === 'string' ? firstText : '';
		if ( store.get( TOKEN_KEY ) ) {
			mode = 'support';
			setPlaceholder();
			if ( historyShown ) {
				save();
				return bot( 'پیامتان را بنویسید ✍️', { fast: true } ).then( function () {
					if ( pendingText ) {
						sendSupport( pendingText );
						pendingText = '';
					}
					startPolling( true );
				} );
			}
			return api( 'chat/poll?after=0&open=1' ).then( function ( data ) {
				( data.messages || [] ).forEach( function ( m ) {
					if ( m.from === 'c' ) {
						bubble( 'ss-chat__msg--me', esc( m.text ).replace( /\n/g, '<br>' ) );
					} else if ( m.from === 'a' ) {
						bubble( 'ss-chat__msg--shop', '<span class="ss-chat__who">کارشناس استوک سیستم</span>' + esc( m.text ).replace( /\n/g, '<br>' ) );
					}
					after = Math.max( after, m.id );
				} );
				store.set( AFTER_KEY, String( after ) );
				historyShown = true;
			} ).catch( function () {} ).then( function () {
				return bot( 'گفتگوی قبلی‌تان همین است؛ پیامتان را بنویسید ✍️', { fast: true } );
			} ).then( function () {
				if ( pendingText ) {
					sendSupport( pendingText );
					pendingText = '';
				}
				startPolling( true );
			} );
		}
		if ( cfg.phone ) {
			mode = 'support';
			setPlaceholder();
			return bot( esc( hello.support.text ) + '<br>' + ( productName() ? 'سؤالتان دربارهٔ «' + esc( productName() ) + '» را بنویسید ✍️' : 'پیامتان را بنویسید ✍️' ), { fast: true } ).then( function () {
				if ( pendingText ) {
					sendSupport( pendingText );
					pendingText = '';
				}
			} );
		}
		mode = 'phone';
		setPlaceholder();
		return bot( ( productName() ? 'دربارهٔ «' + esc( productName() ) + '» سؤال دارید؟ ' : '' ) + 'شمارهٔ موبایلتان را بنویسید تا اگر از سایت رفتید، جواب را با پیامک خبرتان کنیم 📱<br><small>' + esc( hello.support.text ) + '</small>' );
	}

	function setPhone( text ) {
		var digits = text.replace( /[۰-۹]/g, function ( d ) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf( d ); } )
			.replace( /[٠-٩]/g, function ( d ) { return '٠١٢٣٤٥٦٧٨٩'.indexOf( d ); } )
			.replace( /\D/g, '' ).replace( /^(98|0098)/, '0' );
		if ( digits.length === 10 && digits.charAt( 0 ) === '9' ) {
			digits = '0' + digits;
		}
		if ( ! /^09\d{9}$/.test( digits ) ) {
			return bot( 'شماره درست نیست؛ مثل ۰۹۱۲۳۴۵۶۷۸۹ بنویسید.', { fast: true } );
		}
		cfg.phone = digits;
		mode = 'support';
		setPlaceholder();
		if ( pendingText ) {
			var text2 = pendingText;
			pendingText = '';
			return sendSupport( text2 );
		}
		return bot( 'ممنون 🙏 حالا سؤالتان را بنویسید.', { fast: true } );
	}

	function sendSupport( text ) {
		var token = store.get( TOKEN_KEY );
		var request = token
			? api( 'chat/send', { body: { text: text, after: after } } )
			: api( 'chat/start', { body: { text: text, phone: cfg.phone, name: cfg.name || '', context: contextNote(), page: window.location.href, website: '' } } );
		return request.then( function ( data ) {
			if ( data.token ) {
				store.set( TOKEN_KEY, data.token );
				historyShown = true;
				bot( 'پیامتان رسید ✅ ' + esc( hello && hello.support ? hello.support.text : '' ) + '. همین پنجره را باز بگذارید؛ جواب همین‌جا می‌آید.', { fast: true } );
			}
			showShop( data.messages || [] );
			startPolling( true );
		} ).catch( function ( err ) {
			if ( err.status === 404 ) {
				store.del( TOKEN_KEY );
				store.del( AFTER_KEY );
				after = 0;
				historyShown = false;
				return sendSupport( text );
			}
			bot( esc( err.message || 'پیام ارسال نشد.' ), { fast: true } );
		} );
	}

	/** Messages from the shop since `after` (customer's own are already shown). */
	function showShop( messages ) {
		var fresh = 0;
		messages.forEach( function ( m ) {
			if ( m.id > after ) {
				after = m.id;
				if ( m.from === 'a' ) {
					bubble( 'ss-chat__msg--shop', '<span class="ss-chat__who">کارشناس استوک سیستم</span>' + esc( m.text ).replace( /\n/g, '<br>' ) );
					fresh++;
				}
			}
		} );
		store.set( AFTER_KEY, String( after ) );
		return fresh;
	}

	function startPolling( open ) {
		window.clearTimeout( pollTimer );
		if ( ! store.get( TOKEN_KEY ) ) {
			return;
		}
		var isOpen = open && panel && ! panel.hidden;
		pollTimer = window.setTimeout( function () {
			if ( document.hidden ) {
				return startPolling( isOpen );
			}
			api( 'chat/poll?after=' + after + ( isOpen ? '&open=1' : '' ) ).then( function ( data ) {
				if ( isOpen && log ) {
					showShop( data.messages || [] );
					if ( statusEl && data.online ) {
						statusEl.textContent = 'آنلاین';
						statusEl.classList.add( 'is-online' );
					}
				} else {
					var unseen = ( data.messages || [] ).filter( function ( m ) { return m.from === 'a'; } ).length;
					badge( unseen );
				}
				startPolling( panel && ! panel.hidden );
			} ).catch( function ( err ) {
				if ( err.status === 404 ) {
					store.del( TOKEN_KEY );
					store.del( AFTER_KEY );
					return;
				}
				startPolling( isOpen );
			} );
		}, isOpen ? 4000 : 25000 );
	}

	function badge( count ) {
		var el = root && root.querySelector( '[data-ss-badge]' );
		if ( ! el ) {
			return;
		}
		el.hidden = ! count;
		el.textContent = fa( count );
		if ( count ) {
			var teaser = root.querySelector( '[data-ss-teaser]' );
			if ( teaser ) {
				teaser.hidden = false;
				teaser.lastChild.textContent = ' کارشناس به پیامتان جواب داد 💬';
			}
		}
	}

	/* ---------- input ---------- */

	function setPlaceholder() {
		if ( ! input ) {
			return;
		}
		save();
		input.placeholder = mode === 'phone' ? 'شمارهٔ موبایل، مثلاً ۰۹۱۲۳۴۵۶۷۸۹' : ( mode === 'support' ? 'پیام به کارشناس…' : 'سؤال یا نیازتان را بنویسید…' );
		input.inputMode = mode === 'phone' ? 'tel' : 'text';
	}

	function onSubmit( e ) {
		e.preventDefault();
		var text = input.value.trim();
		if ( ! text ) {
			return;
		}
		input.value = '';
		clearChips();
		if ( mode === 'phone' ) {
			user( text );
			return setPhone( text );
		}
		user( text );
		if ( mode === 'support' ) {
			return sendSupport( text );
		}
		// While choosing a budget a bare number means millions.
		if ( state.usage && state.budget === null && /^[\d۰-۹٫.,]+$/.test( text ) ) {
			text += ' میلیون';
		}
		understand( text );
	}

	/* ---------- panel ---------- */

	function build( host ) {
		panel = document.createElement( 'div' );
		panel.className = 'ss-chat' + ( host ? ' ss-chat--inline' : '' );
		panel.setAttribute( 'role', 'dialog' );
		panel.setAttribute( 'aria-label', 'مشاورهٔ خرید' );
		panel.innerHTML =
			'<div class="ss-chat__head">' +
				'<span class="ss-chat__avatar" aria-hidden="true">س</span>' +
				'<span class="ss-chat__title"><b>مشاور خرید استوک سیستم</b><small data-ss-status>دستیار هوشمند · پاسخ فوری</small></span>' +
				( host ? '' : '<button type="button" class="ss-chat__close" data-ss-close aria-label="بستن">×</button>' ) +
			'</div>' +
			'<div class="ss-chat__log" aria-live="polite"></div>' +
			'<form class="ss-chat__form"><input type="text" autocomplete="off" maxlength="1000" aria-label="پیام">' +
			'<button type="submit" aria-label="ارسال"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 4 9 15"></path><path d="M20 4l-6.5 16-3-7-7-3z"></path></svg></button></form>';
		( host || document.body ).appendChild( panel );
		log = panel.querySelector( '.ss-chat__log' );
		input = panel.querySelector( 'input' );
		input.setAttribute( 'data-clarity-mask', 'true' );
		statusEl = panel.querySelector( '[data-ss-status]' );
		// Any link out of the chat (cards, «همهٔ گزینه‌ها», also restored ones).
		log.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( 'a[href]' ) ) {
				leaving();
			}
		} );
		panel.querySelector( 'form' ).addEventListener( 'submit', onSubmit );
		var close = panel.querySelector( '[data-ss-close]' );
		if ( close ) {
			close.addEventListener( 'click', closePanel );
		}
		panel.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && ! host ) {
				closePanel();
			}
		} );
		setPlaceholder();
	}

	function begin( intent ) {
		if ( started ) {
			if ( intent === 'support' && hello && mode === 'guide' ) {
				startSupport();
			}
			return;
		}
		started = true;
		var loading = bubble( 'ss-chat__msg--bot ss-chat__typing', '<span></span><span></span><span></span>' );
		api( 'guide/hello' ).then( function ( data ) {
			loading.remove();
			hello = data;
			if ( hello.support && hello.support.online ) {
				statusEl.textContent = 'آنلاین · کارشناس در دسترس است';
				statusEl.classList.add( 'is-online' );
			}
			// Deep links for Instagram: /guide/?usage=engineering&budget=120
			var params = new URLSearchParams( window.location.search );
			var saved = loadSaved();
			if ( saved && ! params.get( 'usage' ) ) {
				restore( saved );
				if ( intent === 'support' && mode === 'guide' && hello.support && hello.support.enabled ) {
					return startSupport();
				}
				return;
			}
			if ( params.get( 'usage' ) && usageInfo( params.get( 'usage' ) ) ) {
				state.device = params.get( 'device' ) && deviceInfo( params.get( 'device' ) ) ? params.get( 'device' ) : 'laptop';
				state.usage = params.get( 'usage' );
				var b = parseFloat( params.get( 'budget' ) || '' );
				if ( b ) {
					state.budget = b < 1000 ? b * 1000000 : b;
				}
				return next();
			}
			// «سؤال از کارشناس» on a product page: straight to a person.
			if ( intent === 'support' && hello.support && hello.support.enabled ) {
				return startSupport();
			}
			return greet();
		} ).catch( function () {
			loading.remove();
			started = false;
			bubble( 'ss-chat__msg--bot', 'ارتباط برقرار نشد؛ صفحه را دوباره باز کنید.' );
		} );
	}

	function openPanel( intent ) {
		if ( ! panel ) {
			build( null );
		}
		panel.hidden = false;
		document.documentElement.classList.add( 'ss-chat-open' );
		root.querySelector( '[data-ss-open]' ).setAttribute( 'aria-expanded', 'true' );
		var teaser = root.querySelector( '[data-ss-teaser]' );
		if ( teaser ) {
			teaser.hidden = true;
		}
		badge( 0 );
		store.set( 'ss_teaser_at', String( Date.now() ) );
		begin( intent );
		save();
		if ( mode === 'support' || store.get( TOKEN_KEY ) ) {
			startPolling( true );
		}
		if ( window.matchMedia( '(min-width: 600px)' ).matches ) {
			input.focus();
		}
	}

	function closePanel() {
		panel.hidden = true;
		document.documentElement.classList.remove( 'ss-chat-open' );
		root.querySelector( '[data-ss-open]' ).setAttribute( 'aria-expanded', 'false' );
		saveNow();
		startPolling( false );
	}

	/* ---------- boot ---------- */

	if ( inlineHost ) {
		build( inlineHost );
		begin();
		startPolling( true );
		return;
	}
	if ( ! root ) {
		return;
	}

	root.querySelector( '[data-ss-open]' ).addEventListener( 'click', function () {
		if ( panel && ! panel.hidden ) {
			closePanel();
		} else {
			openPanel();
		}
	} );
	Array.prototype.forEach.call( document.querySelectorAll( 'a[href$="#ss-assist"], [data-ss-assist-open]' ), function ( a ) {
		a.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			openPanel( a.getAttribute( 'data-ss-assist-open' ) || '' );
		} );
	} );

	var teaser = root.querySelector( '[data-ss-teaser]' );
	if ( teaser ) {
		teaser.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-ss-teaser-close]' ) ) {
				teaser.hidden = true;
				store.set( 'ss_teaser_at', String( Date.now() ) );
				return;
			}
			openPanel();
		} );
		var last = parseInt( store.get( 'ss_teaser_at' ) || '0', 10 );
		// Not over a phone's product page: the bubble covered the RAM/storage tiles.
		var busyPage = document.body.classList.contains( 'single-product' ) && window.matchMedia( '(max-width: 767px)' ).matches;
		if ( cfg.teaser && ! busyPage && Date.now() - last > 3 * 86400000 ) {
			window.setTimeout( function () {
				if ( ! panel || panel.hidden ) {
					teaser.hidden = false;
				}
			}, 15000 );
		}
	}

	// Reloaded (or moved to another page) with the chat open: reopen it as it was.
	var previous = loadSaved();
	if ( previous && previous.open ) {
		openPanel();
	} else if ( store.get( TOKEN_KEY ) ) {
		startPolling( false );
	}
}() );
