/**
 * «لپ‌تاپ دانشجویی»: on a major's page the budget buttons refresh the picks
 * (GET stocksystem/v1/majors?major=…&budget=…) and keep ?budget= in the
 * address, so the link can be shared; «فرستادن برای دوستان» shares it.
 * See inc/student-laptops.php.
 */
( function () {
	var cfg = window.stocksystemMajors;
	if ( ! cfg ) {
		return;
	}

	var box = document.querySelector( '[data-majors-budget]' );
	var picks = document.querySelector( '[data-majors-picks]' );
	var seq = 0;

	if ( box && picks && cfg.major && window.fetch ) {
		var buttons = box.querySelectorAll( 'button[data-budget]' );
		Array.prototype.forEach.call( buttons, function ( button ) {
			button.addEventListener( 'click', function () {
				var budget = button.getAttribute( 'data-budget' );
				var mine = ++seq;
				Array.prototype.forEach.call( buttons, function ( b ) {
					b.setAttribute( 'aria-pressed', b === button ? 'true' : 'false' );
				} );
				picks.classList.add( 'is-loading' );

				var url = new URL( window.location.href );
				url.searchParams.set( 'budget', budget );
				window.history.replaceState( null, '', url.toString() );

				var api = cfg.api + ( cfg.api.indexOf( '?' ) > -1 ? '&' : '?' ) + 'major=' + encodeURIComponent( cfg.major ) + '&budget=' + encodeURIComponent( budget );
				fetch( api )
					.then( function ( r ) {
						return r.json();
					} )
					.then( function ( data ) {
						if ( mine === seq && data && 'string' === typeof data.html ) {
							picks.innerHTML = data.html;
						}
					} )
					.catch( function () {} )
					.then( function () {
						if ( mine === seq ) {
							picks.classList.remove( 'is-loading' );
							// On a phone the picks are below the fold of the buttons.
							if ( window.matchMedia( '(max-width: 767px)' ).matches ) {
								picks.scrollIntoView( { behavior: 'smooth', block: 'start' } );
							}
						}
					} );
			} );
		} );
	}

	var share = document.querySelector( '[data-majors-share]' );
	if ( share ) {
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
				navigator.clipboard.writeText( link ).then( function () {
					share.textContent = cfg.copied;
				} );
			} else {
				window.prompt( '', link );
			}
		} );
	}
}() );
