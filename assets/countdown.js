/* Keeps the countdown right, also when the page comes from a cache. Without it the numbers of the last visit stand. */
( function () {
	var boxes = document.querySelectorAll( '.mantrio-count[data-until]' );
	/* The browser knows "1 day" and "2 days" in every language. */
	var unit = function ( i, n ) {
		try {
			return new Intl.NumberFormat( document.documentElement.lang || undefined, { style: 'unit', unit: [ 'day', 'hour', 'minute', 'second' ][ i ], unitDisplay: 'long' } ).formatToParts( n ).filter( function ( part ) {
				return part.type === 'unit';
			} )[ 0 ].value;
		} catch ( e ) {
			return '';
		}
	};
	var turn = function () {
		var wait = 0;
		boxes.forEach( function ( box ) {
			var left = Math.floor( ( new Date( box.dataset.until ) - Date.now() ) / 1000 );
			var time = box.querySelector( '.mantrio-count__time' );
			var done = box.querySelector( '.mantrio-count__done' );
			if ( ! time ) {
				return;
			}
			if ( left <= 0 ) {
				time.hidden = true;
				time.style.display = 'none';
				box.querySelectorAll( '.mantrio-count__label' ).forEach( function ( el ) {
					el.hidden = true;
				} );
				if ( done ) {
					done.hidden = false;
				}
				return;
			}
			var spots = time.querySelectorAll( 'b' );
			[ Math.floor( left / 86400 ), Math.floor( left / 3600 ) % 24, Math.floor( left / 60 ) % 60, left % 60 ].forEach( function ( n, i ) {
				var el = spots[ i ];
				if ( el && el.textContent !== String( n ) ) {
					el.textContent = n;
					var word = unit( i, n );
					var small = el.parentNode.querySelector( 'small' );
					if ( word && small ) {
						small.textContent = word;
					}
				}
			} );
			/* Once a second only where seconds are shown, or in the last minute. */
			var next = spots.length > 3 || left < 60 ? 1000 - ( Date.now() % 1000 ) + 20 : ( left % 60 + 1 ) * 1000;
			wait = wait ? Math.min( wait, next ) : next;
		} );
		if ( wait ) {
			setTimeout( turn, wait );
		}
	};
	turn();
}() );
