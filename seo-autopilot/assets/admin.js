( function () {
	var button = document.getElementById( 'seoap-run' );
	var out = document.getElementById( 'seoap-progress' );
	if ( ! button ) {
		return;
	}
	var wrote = 0;
	function step( total ) {
		var body = new FormData();
		body.append( 'action', 'seoap_tick' );
		body.append( '_ajax_nonce', SEOAP.nonce );
		fetch( SEOAP.ajax, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( r ) {
				if ( ! r.success ) {
					throw new Error();
				}
				var d = r.data;
				if ( d.locked ) {
					out.textContent = 'یک بررسی دیگر در حال اجراست؛ چند لحظه بعد…';
					return setTimeout( function () { step( total ); }, 5000 );
				}
				total += d.checked;
				wrote += d.written || 0;
				out.textContent = total.toLocaleString( 'fa-IR' ) + ' صفحه بررسی شد، ' + d.remaining.toLocaleString( 'fa-IR' ) + ' صفحه مانده' + ( d.site_pass ? ' · مقایسهٔ کل سایت و اصلاح خودکار انجام شد' : '' ) + ( wrote ? ' · ' + wrote.toLocaleString( 'fa-IR' ) + ' صفحه با هوش مصنوعی نوشته شد' : '' );
				if ( d.remaining > 0 || d.site_pass || d.written ) {
					return step( total );
				}
				out.textContent += ' · تمام شد.';
				setTimeout( function () { location.reload(); }, 1200 );
			} )
			.catch( function () {
				out.textContent = 'خطا در اجرا؛ دوباره امتحان کنید.';
				button.disabled = false;
			} );
	}
	button.addEventListener( 'click', function () {
		button.disabled = true;
		out.textContent = 'در حال بررسی…';
		step( 0 );
	} );
} )();
