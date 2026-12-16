/**
 * «لپ‌تاپ مناسب هر رشته»: the budget buttons refresh every section's picks
 * (GET stocksystem/v1/majors?budget=…) and keep ?budget= in the address so
 * the link can be shared. See inc/student-laptops.php.
 */
( function () {
	var box = document.querySelector( '[data-majors-budget]' );
	var cfg = window.stocksystemMajors;
	if ( ! box || ! cfg || ! window.fetch ) {
		return;
	}
	var buttons = box.querySelectorAll( 'button[data-budget]' );
	var page = document.querySelector( '.majors' );
	var seq = 0;

	function select( budget ) {
		Array.prototype.forEach.call( buttons, function ( b ) {
			b.setAttribute( 'aria-pressed', b.getAttribute( 'data-budget' ) === budget ? 'true' : 'false' );
		} );
	}

	Array.prototype.forEach.call( buttons, function ( button ) {
		button.addEventListener( 'click', function () {
			var budget = button.getAttribute( 'data-budget' );
			var mine = ++seq;
			select( budget );
			page.classList.add( 'is-loading' );

			var url = new URL( window.location.href );
			if ( '0' === budget ) {
				url.searchParams.delete( 'budget' );
			} else {
				url.searchParams.set( 'budget', budget );
			}
			window.history.replaceState( null, '', url.toString() );

			fetch( cfg.api + ( cfg.api.indexOf( '?' ) > -1 ? '&' : '?' ) + 'budget=' + encodeURIComponent( budget ) )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( data ) {
					if ( mine !== seq || ! data || ! data.sections ) {
						return;
					}
					Object.keys( data.sections ).forEach( function ( key ) {
						var el = document.querySelector( '[data-majors-picks="' + key + '"]' );
						if ( el ) {
							el.innerHTML = data.sections[ key ];
						}
					} );
				} )
				.catch( function () {} )
				.then( function () {
					if ( mine === seq ) {
						page.classList.remove( 'is-loading' );
					}
				} );
		} );
	} );
}() );
