/* Which colours can be read on which: the same rules as src/Design/Palette.php, so that the panel warns before anything is drawn. */

const channel = ( hex, i ) => parseInt( hex.slice( i, i + 2 ), 16 );
const light = ( hex ) => {
	const c = [ 1, 3, 5 ].map( ( i ) => channel( hex, i ) / 255 ).map( ( v ) => ( v <= 0.04045 ? v / 12.92 : ( ( v + 0.055 ) / 1.055 ) ** 2.4 ) );
	return 0.2126 * c[ 0 ] + 0.7152 * c[ 1 ] + 0.0722 * c[ 2 ];
};
export const contrast = ( a, b ) => {
	const [ x, y ] = [ light( a ), light( b ) ].sort( ( p, q ) => q - p );
	return ( x + 0.05 ) / ( y + 0.05 );
};
/* The pairs of a look that are hard to read. */
export const weakColors = ( c ) => [ [ 'text', 'base' ], [ 'text', 'soft' ], [ 'ink', 'base' ], [ 'on-primary', 'primary' ] ].filter( ( [ a, b ] ) => /^#[0-9a-f]{6}$/i.test( c[ a ] ) && /^#[0-9a-f]{6}$/i.test( c[ b ] ) && contrast( c[ a ], c[ b ] ) < ( a === 'text' ? 4.5 : 3 ) );
const mix = ( over, alpha, under ) => '#' + [ 1, 3, 5 ].map( ( i ) => Math.round( channel( over, i ) * alpha + channel( under, i ) * ( 1 - alpha ) ).toString( 16 ).padStart( 2, '0' ) ).join( '' );
const six = ( hex ) => ( hex && hex.length === 4 ? '#' + [ ...hex.slice( 1 ) ].map( ( x ) => x + x ).join( '' ) : hex || '' );

/* Plain value of a colour that is named by its role, by its place in the own colours, or by itself. */
export const hexOf = ( ref, styles ) => six( styles.colors[ ref ] || ( styles.palette || [] ).find( ( c ) => c.id === ref )?.color || ( /^#/.test( ref || '' ) ? ref : '' ) );

export const veilOf = ( design ) => design.bg?.veil ?? ( [ 'light', 'soft' ].includes( design.tone ) ? 80 : 60 );

/* What a text of a section may stand on. */
export const groundsOf = ( design, styles, veil = veilOf( design ) ) => {
	const tone = hexOf( { light: 'base', soft: 'soft', dark: 'dark', brand: 'primary' }[ design.tone ], styles );
	const bg = design.bg;
	if ( bg?.kind === 'color' ) {
		return [ hexOf( bg.color, styles ) || tone ];
	}
	if ( bg?.kind === 'gradient' && hexOf( bg.from, styles ) && hexOf( bg.to, styles ) ) {
		const [ a, b ] = [ hexOf( bg.from, styles ), hexOf( bg.to, styles ) ];
		return [ a, mix( a, 0.5, b ), b ];
	}
	if ( bg?.kind === 'photo' ) {
		return [ mix( tone, veil / 100, '#ffffff' ), mix( tone, veil / 100, '#000000' ) ];
	}
	return [ tone ];
};

const lowest = ( color, grounds ) => Math.min( ...grounds.map( ( g ) => contrast( color, g ) ) );

/* How well the best colour for texts can be read there. The page takes that colour by itself. */
export const readable = ( grounds, styles ) => Math.max( ...[ hexOf( 'ink', styles ), '#ffffff', '#000000' ].map( ( c ) => lowest( c, grounds ) ) );
export const readableAs = ( ref, grounds, styles ) => ( hexOf( ref, styles ) ? lowest( hexOf( ref, styles ), grounds ) : 21 );
