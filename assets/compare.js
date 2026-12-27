/* Two photos on top of each other: the line between them follows the finger, the mouse and the arrow keys. */
document.querySelectorAll( '.mantrio-ba' ).forEach( ( box ) => {
	const line = document.createElement( 'input' );
	line.type = 'range';
	line.value = 50;
	line.dir = 'ltr'; // The first photo is on the left in every language.
	line.setAttribute( 'aria-label', [ ...box.querySelectorAll( 'p' ) ].map( ( p ) => p.textContent.trim() ).filter( Boolean ).join( ' / ' ) || '1 / 2' );
	line.addEventListener( 'input', () => box.style.setProperty( '--mantrio-at', line.value + '%' ) );
	box.append( line );
} );
