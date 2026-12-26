/* Keeps the countdown right, also when the page comes from a cache. Without it the numbers of the last visit stand. */
( function () {
	var boxes = document.querySelectorAll( '.bk-count[data-until]' );
	var turn = function () {
		var more = false;
		boxes.forEach( function ( box ) {
			var left = Math.floor( ( new Date( box.dataset.until ) - Date.now() ) / 60000 );
			var time = box.querySelector( '.bk-count__time' );
			var done = box.querySelector( '.bk-count__done' );
			if ( ! time ) {
				return;
			}
			if ( left < 0 ) {
				time.hidden = true;
				time.style.display = 'none';
				box.querySelectorAll( '.bk-count__label' ).forEach( function ( el ) {
					el.hidden = true;
				} );
				if ( done ) {
					done.hidden = false;
				}
				return;
			}
			more = true;
			[ Math.floor( left / 1440 ), Math.floor( left / 60 ) % 24, left % 60 ].forEach( function ( n, i ) {
				var el = time.querySelectorAll( 'b' )[ i ];
				if ( el && el.textContent !== String( n ) ) {
					el.textContent = n;
				}
			} );
		} );
		if ( more ) {
			setTimeout( turn, 60000 - ( Date.now() % 60000 ) + 200 );
		}
	};
	turn();
}() );
