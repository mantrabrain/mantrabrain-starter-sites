/* Draws a page of the studio out of sight, measures it, and makes a small picture. An app has asked for it, see src/Agent/Look.php.
   The tab is mostly in the background then, where browsers draw nothing by themselves. So nothing here waits for a frame. */
import { domToCanvas } from 'modern-screenshot';

const SIZES = { phone: { width: 390, height: 844 }, computer: { width: 1280, height: 800 } };
/* Height of a picture, and how much of a page one shows. */
const TALL = 1500;
const LARGE = 48000;

const pause = ( ms ) => new Promise( ( done ) => setTimeout( done, ms ) );
const within = ( promise, ms ) => Promise.race( [ promise, pause( ms ) ] );
const short = ( text ) => text.replace( /\s+/g, ' ' ).trim().slice( 0, 80 );

const open = async ( url, { width, height } ) => {
	const frame = document.createElement( 'iframe' );
	frame.setAttribute( 'aria-hidden', 'true' );
	frame.tabIndex = -1;
	frame.inert = true;
	frame.title = 'Mantrio';
	frame.style.cssText = `position:fixed;top:0;left:-9999px;width:${ width }px;height:${ height }px;border:0;opacity:0;pointer-events:none;max-width:none`;
	const loaded = new Promise( ( done, fail ) => {
		frame.onload = done;
		frame.onerror = fail;
	} );
	frame.src = url;
	document.body.append( frame );
	await within( loaded, 20000 );
	const doc = frame.contentDocument;
	if ( ! doc || ! doc.body || ! doc.querySelector( '#mantrio-canvas, .mantrio-canvas, .mantrio-section' ) ) {
		frame.remove();
		throw new Error( 'The draft did not open.' );
	}
	const calm = doc.createElement( 'style' );
	calm.textContent = '*,*::before,*::after{animation:none!important;transition:none!important;scroll-behavior:auto!important}html{scrollbar-width:none!important}';
	doc.head.append( calm );
	const images = [ ...doc.images ];
	images.forEach( ( img ) => {
		img.loading = 'eager';
	} );
	await within( Promise.all( [ doc.fonts?.ready, ...images.map( ( img ) => img.complete || new Promise( ( done ) => {
		img.onload = img.onerror = done;
	} ) ) ] ), 8000 );
	return { frame, doc };
};

/* Which section an element belongs to. A note stands before each one. */
const sections = ( doc ) => {
	const list = [];
	const walk = doc.createTreeWalker( doc.body, NodeFilter.SHOW_COMMENT );
	while ( walk.nextNode() ) {
		const id = walk.currentNode.data.match( /^mantrio-part:(.+)$/ )?.[ 1 ];
		const nodes = [];
		for ( let n = id && walk.currentNode.nextSibling; n && ! ( n.nodeType === 8 && /^mantrio-part:/.test( n.data ) ); n = n.nextSibling ) {
			n.nodeType === 1 && n.tagName !== 'STYLE' && n.tagName !== 'SCRIPT' && nodes.push( n );
		}
		id && list.push( { id, nodes } );
	}
	// After the header comes the whole page, which is no part of it.
	return list.map( ( part ) => ( { ...part, nodes: part.nodes.filter( ( n ) => ! list.some( ( o ) => o !== part && o.nodes.some( ( x ) => x !== n && n.contains( x ) ) ) ) } ) );
};

const rgb = ( text ) => {
	const m = text.match( /rgba?\(([\d.]+)[, ]+([\d.]+)[, ]+([\d.]+)(?:[,/ ]+([\d.]+))?/ );
	return m && [ +m[ 1 ], +m[ 2 ], +m[ 3 ], m[ 4 ] === undefined ? 1 : +m[ 4 ] ];
};
const light = ( c ) => c.slice( 0, 3 ).map( ( v ) => ( v /= 255 ) <= 0.04045 ? v / 12.92 : ( ( v + 0.055 ) / 1.055 ) ** 2.4 ).reduce( ( sum, v, i ) => sum + v * [ 0.2126, 0.7152, 0.0722 ][ i ], 0 );

/* The colour an element stands on or has itself. Nothing when it is a photo or runs from one colour into another. */
const coat = ( doc, el ) => {
	const box = el.getBoundingClientRect();
	const wide = [ el, ...el.querySelectorAll( '*' ) ].slice( 0, 12 ).filter( ( n ) => {
		const r = n.getBoundingClientRect();
		return r.width > box.width - 2 && r.height > box.height - 2;
	} ).reverse();
	for ( let n = el.parentElement; n; n = n.parentElement ) {
		wide.push( n );
	}
	for ( const n of wide ) {
		const s = doc.defaultView.getComputedStyle( n );
		const bg = rgb( s.backgroundColor );
		if ( s.backgroundImage !== 'none' || n.matches( '.wp-block-cover' ) ) {
			return null;
		}
		if ( bg && bg[ 3 ] === 1 ) {
			return bg;
		}
	}
	return [ 255, 255, 255, 1 ];
};

const measure = ( doc, width, only ) => {
	const win = doc.defaultView;
	const parts = sections( doc );
	const found = [];
	const phone = width < 600;
	const where = ( el ) => parts.find( ( p ) => p.nodes.some( ( n ) => n.contains( el ) ) )?.id || '';
	const say = ( kind, el, more, text ) => {
		const row = { kind, section: typeof el === 'string' ? el : where( el ), text: text ?? short( el.innerText || el.getAttribute?.( 'aria-label' ) || '' ), more };
		// One fault that comes back in each entry of a list is said twice at most.
		if ( ( ! only || row.section === only ) && found.filter( ( f ) => f.kind === kind && f.section === row.section ).length < 2 ) {
			found.push( row );
		}
	};
	const style = ( el ) => win.getComputedStyle( el );
	const shown = ( el ) => {
		const r = el.getBoundingClientRect();
		return r.width > 1 && r.height > 1 && ( el.checkVisibility ? el.checkVisibility( { opacityProperty: true, visibilityProperty: true } ) : style( el ).visibility !== 'hidden' );
	};
	const up = ( el, test ) => {
		for ( let n = el; n && n !== doc.documentElement; n = n.parentElement ) {
			if ( test( n ) ) {
				return n;
			}
		}
		return null;
	};
	const hides = ( el ) => up( el, ( n ) => n !== el && /hidden|auto|scroll|clip/.test( style( n ).overflowX ) );
	const all = [ ...doc.body.querySelectorAll( '*' ) ].filter( ( el ) => ! el.closest( 'script,style,noscript,svg,template,.screen-reader-text,.mantrio-skip,[hidden]' ) && shown( el ) );

	parts.forEach( ( p ) => {
		const height = p.nodes.reduce( ( sum, n ) => sum + n.getBoundingClientRect().height, 0 );
		p.nodes.length && height < 8 && ! [ 'announce', 'header' ].includes( p.id ) && ! p.nodes.every( ( n ) => style( n ).display === 'none' ) && say( 'empty', p.id, 0, '' );
	} );

	const out = all.filter( ( el ) => {
		const r = el.getBoundingClientRect();
		return ( r.right > width + 2 || r.left < -2 ) && style( el ).position !== 'fixed' && ! hides( el );
	} );
	out.filter( ( el ) => ! out.some( ( o ) => o !== el && el.contains( o ) ) ).forEach( ( el ) => {
		const r = el.getBoundingClientRect();
		say( 'wide', el, Math.round( Math.max( r.right - width, -r.left ) ) );
	} );

	all.filter( ( el ) => el.tagName === 'IMG' && el.getAttribute( 'src' ) && el.complete && ! el.naturalWidth ).forEach( ( img ) => say( 'broken', img, img.src.split( '/' ).pop(), img.alt ) );

	// Elements with words of their own.
	const texts = all.filter( ( el ) => [ ...el.childNodes ].some( ( n ) => n.nodeType === 3 && n.data.trim() ) );
	texts.forEach( ( el ) => {
		const s = style( el );
		const size = parseFloat( s.fontSize );
		size < ( phone ? 12 : 11 ) && say( 'small', el, Math.round( size ) );
		const box = up( el, ( n ) => /hidden|clip/.test( style( n ).overflowX + style( n ).overflowY ) );
		if ( box && box.contains( el ) && ! /auto|scroll/.test( style( box ).overflowX ) && box !== doc.body && ! box.matches( '.mantrio-section' ) ) {
			const a = el.getBoundingClientRect();
			const b = box.getBoundingClientRect();
			( a.right > b.right + 3 || a.left < b.left - 3 || a.bottom > b.bottom + 4 ) && a.left < b.right && a.top < b.bottom && say( 'cut', el, 0 );
		}
		if ( /^H[12]$/.test( el.tagName ) && phone ) {
			const lines = Math.round( el.getBoundingClientRect().height / ( parseFloat( s.lineHeight ) || size * 1.2 ) );
			lines > 5 && say( 'lines', el, lines );
		}
		// Contrast, only where the ground is one colour for certain.
		const color = rgb( s.color );
		let ground = null;
		for ( let n = el; n && ! ground; n = n.parentElement ) {
			const ns = style( n );
			const bg = rgb( ns.backgroundColor );
			if ( ns.backgroundImage !== 'none' || n.matches( '.wp-block-cover,.has-background-image' ) || ( bg && bg[ 3 ] > 0 && bg[ 3 ] < 1 ) || ( n !== el && ns.position === 'absolute' && ! ( bg && bg[ 3 ] === 1 ) ) ) {
				break;
			}
			ground = bg && bg[ 3 ] === 1 ? bg : n === doc.documentElement ? [ 255, 255, 255, 1 ] : null;
		}
		if ( color && color[ 3 ] === 1 && ground && ! el.closest( '[disabled],[aria-hidden="true"]' ) ) {
			const [ a, b ] = [ light( color ), light( ground ) ].sort( ( x, y ) => y - x );
			const ratio = ( a + 0.05 ) / ( b + 0.05 );
			const large = size >= 24 || ( size >= 18.6 && +s.fontWeight >= 700 );
			ratio < ( large ? 3 : 4.5 ) - 0.05 && say( 'contrast', el, ratio.toFixed( 1 ) );
		}
	} );

	// Texts on top of each other, line by line. What is fixed to the screen lies above the page on purpose, and is one layer.
	const layer = ( el ) => up( el, ( n ) => /fixed|sticky/.test( style( n ).position ) || n.matches( 'dialog,[popover]' ) );
	const lines = ( node ) => {
		const range = doc.createRange();
		range.selectNodeContents( node );
		return [ ...range.getClientRects() ].filter( ( r ) => r.width > 1 && r.height > 1 ).slice( 0, 12 );
	};
	const boxes = texts.slice( 0, 500 ).map( ( el ) => ( { el, on: layer( el ), rows: [ ...el.childNodes ].filter( ( n ) => n.nodeType === 3 && n.data.trim() ).flatMap( lines ) } ) );
	boxes.forEach( ( a, i ) => {
		for ( let j = i + 1; j < Math.min( boxes.length, i + 80 ); j++ ) {
			const b = boxes[ j ];
			if ( a.on !== b.on || a.el.contains( b.el ) || b.el.contains( a.el ) ) {
				continue;
			}
			const hit = a.rows.some( ( x ) => b.rows.some( ( y ) => {
				const w = Math.min( x.right, y.right ) - Math.max( x.left, y.left );
				const h = Math.min( x.bottom, y.bottom ) - Math.max( x.top, y.top );
				// Lines have air above and below, so a little is no fault.
				return w > 4 && h > 0.4 * Math.min( x.height, y.height );
			} ) );
			hit && say( 'over', b.el, short( a.el.innerText || '' ).slice( 0, 40 ) );
		}
	} );

	// Words that run together, and numbers and times that break in the middle.
	texts.forEach( ( el ) => {
		const glued = ( el.innerText || '' ).match( /\d\s?(?:am|pm|h|Uhr)?[A-ZÄÖÜÉ][a-zäöüéè]\S*/ );
		glued && /\d\s?(?:am|pm)[A-Z]|\d{2}[A-Z][a-z]/.test( glued[ 0 ] ) && say( 'glued', el, short( glued[ 0 ] ).slice( 0, 30 ) );
		[ ...el.childNodes ].filter( ( n ) => n.nodeType === 3 ).forEach( ( n ) => {
			for ( const m of n.data.matchAll( /\+?\(?\d[\d ()./\u00a0-]{6,18}\d|\d{1,2}(?:[:.]\d\d)? ?(?:am|pm|h)\b|[\w.+-]{2,}@?[\w-]+\.[\w.-]{2,}/g ) ) {
				// Of an address only one that is a link to write to. Behind its "@" it may break: there a new piece of text begins.
				if ( ! /\d/.test( m[ 0 ][ 0 ] ) && ! el.closest( 'a[href^="mailto:"]' ) ) {
					continue;
				}
				const range = doc.createRange();
				range.setStart( n, m.index );
				range.setEnd( n, m.index + m[ 0 ].length );
				const rows = [ ...range.getClientRects() ].filter( ( r ) => r.width > 1 );
				rows.length > 1 && rows[ rows.length - 1 ].top > rows[ 0 ].top + 4 && say( 'split', el, short( m[ 0 ] ) );
			}
		} );
	} );

	// Cards in rows, and the last row is not full. Rows in the middle or that grow are laid out on purpose.
	! phone && all.filter( ( el ) => /grid|flex/.test( style( el ).display ) && el.children.length > 3 ).forEach( ( el ) => {
		const rows = [];
		[ ...el.children ].filter( shown ).map( ( c ) => c.getBoundingClientRect() ).forEach( ( r ) => {
			const row = rows.find( ( x ) => Math.abs( x[ 0 ].top - r.top ) < 8 );
			row ? row.push( r ) : rows.push( [ r ] );
		} );
		const last = rows[ rows.length - 1 ];
		const box = el.getBoundingClientRect();
		const sum = last ? last.reduce( ( s, r ) => s + r.width, 0 ) : 0;
		const ends = last ? [ Math.min( ...last.map( ( r ) => r.left ) ) - box.left, box.right - Math.max( ...last.map( ( r ) => r.right ) ) ] : [ 0, 0 ];
		rows.length > 1 && rows[ 0 ].length > 2 && last.length < rows[ 0 ].length && last[ 0 ].height > 90 && sum < box.width * 0.8 && Math.abs( ends[ 0 ] - ends[ 1 ] ) > 60
			&& say( 'hole', el, `${ rows.flat().length } entries, ${ last.length } in the last row of ${ rows[ 0 ].length }`, '' );
	} );

	// Rows made of columns: the ones at the end of the last row have nothing in them.
	! phone && all.filter( ( el ) => el.matches( '.wp-block-columns + .wp-block-columns' ) && ! el.nextElementSibling?.matches( '.wp-block-columns' ) ).forEach( ( el ) => {
		const free = [ ...el.children ].filter( ( c ) => ! texts.some( ( x ) => c.contains( x ) ) && ! c.querySelector( 'img,video,svg,iframe,input' ) ).length;
		free && el.children.length > 2 && say( 'hole', el, `${ el.children.length - free } in the last row of ${ el.children.length }`, '' );
	} );

	// Two dark or coloured parts, one below the other, look like one.
	const page = rgb( style( doc.body ).backgroundColor );
	const blocks = parts.filter( ( p ) => p.id !== 'header' && p.id !== 'announce' ).flatMap( ( p ) => p.nodes.filter( ( n ) => shown( n ) && n.getBoundingClientRect().height > 40 ).slice( 0, 1 ).map( ( n ) => ( { p, r: n.getBoundingClientRect(), c: coat( doc, n ) } ) ) );
	blocks.forEach( ( b, i ) => {
		const a = blocks[ i - 1 ];
		const near = ( x, y ) => x && y && [ 0, 1, 2 ].every( ( n ) => Math.abs( x[ n ] - y[ n ] ) < 10 );
		a && a.c && near( a.c, b.c ) && ! near( a.c, page && page[ 3 ] ? page : [ 255, 255, 255 ] ) && Math.abs( b.r.top - a.r.bottom ) < 4 && say( 'merge', b.p.id, a.p.id, '' );
	} );

	// A small one is fine as long as no other one is near: a finger needs about 24 pixels.
	const taps = phone ? all.filter( ( el ) => el.matches( 'a[href],button,input:not([type=hidden]),select,summary' ) ).map( ( el ) => {
		const r = el.getBoundingClientRect();
		return { el, own: el.matches( 'input[type=checkbox],input[type=radio]' ) ? el.closest( 'label' )?.getBoundingClientRect() || r : r };
	} ) : [];
	taps.forEach( ( { el, own } ) => {
		const x = own.left + own.width / 2;
		const y = own.top + own.height / 2;
		const near = taps.some( ( o ) => o.el !== el && ! o.el.contains( el ) && ! el.contains( o.el ) && Math.hypot( Math.max( o.own.left - x, 0, x - o.own.right ), Math.max( o.own.top - y, 0, y - o.own.bottom ) ) < 12 );
		const inText = style( el ).display === 'inline' && short( el.parentElement.innerText || '' ).length > short( el.innerText || '' ).length + 2;
		! inText && ( ( ( own.width < 24 || own.height < 24 ) && near ) || own.width < 14 || own.height < 14 ) && say( 'tap', el, `${ Math.round( own.width ) }×${ Math.round( own.height ) }` );
	} );

	// A place in which nothing stands: mostly a photo that was never chosen.
	parts.forEach( ( p ) => p.nodes.forEach( ( n ) => {
		const r = n.getBoundingClientRect();
		const marks = [ ...n.querySelectorAll( '*' ) ].filter( ( el ) => shown( el ) && ( el.matches( 'img,video,svg,iframe,input,textarea,button,canvas,hr' ) || texts.includes( el ) || style( el ).backgroundImage !== 'none' ) ).map( ( el ) => el.getBoundingClientRect() ).sort( ( x, y ) => x.top - y.top );
		let bottom = r.top;
		let gap = 0;
		marks.forEach( ( m ) => {
			gap = Math.max( gap, m.top - bottom );
			bottom = Math.max( bottom, m.bottom );
		} );
		gap = Math.max( gap, r.bottom - bottom );
		gap > 320 && n.getBoundingClientRect().height && say( 'blank', p.id, Math.round( gap ), '' );
	} ) );

	return found.slice( 0, 24 );
};

/* Strips of a long picture side by side, so that much of a page is seen at once. */
const strips = ( canvas, scale, columns, part ) => {
	const { width } = canvas;
	const gap = 16;
	const from = ( part - 1 ) * columns * TALL;
	const count = Math.max( 1, Math.min( columns, Math.ceil( ( canvas.height - from ) / TALL ) ) );
	const sheet = document.createElement( 'canvas' );
	sheet.width = count * width + ( count - 1 ) * gap;
	sheet.height = Math.min( TALL, Math.max( 1, canvas.height - from ) );
	const pen = sheet.getContext( '2d' );
	pen.fillStyle = '#7a7a7a';
	pen.fillRect( 0, 0, sheet.width, sheet.height );
	for ( let i = 0; i < count; i++ ) {
		const y = from + i * TALL;
		const high = Math.min( TALL, canvas.height - y );
		high > 0 && pen.drawImage( canvas, 0, y, width, high, i * ( width + gap ), 0, width, high );
	}
	return { sheet, count };
};

const jpeg = ( canvas ) => {
	let from = canvas;
	for ( let round = 0; round < 3; round++ ) {
		for ( const quality of [ 0.72, 0.55, 0.4 ] ) {
			const data = from.toDataURL( 'image/jpeg', quality ).split( ',' )[ 1 ] || '';
			if ( data.length * 0.75 <= LARGE ) {
				return data;
			}
		}
		const less = document.createElement( 'canvas' );
		less.width = Math.round( from.width * 0.8 );
		less.height = Math.round( from.height * 0.8 );
		less.getContext( '2d' ).drawImage( from, 0, 0, less.width, less.height );
		from = less;
	}
	return from.toDataURL( 'image/jpeg', 0.35 ).split( ',' )[ 1 ] || '';
};

const draw = async ( doc, width, el, scale ) => {
	const target = el || doc.body;
	const height = Math.min( el ? el.getBoundingClientRect().height : Math.max( doc.documentElement.scrollHeight, doc.body.scrollHeight ), 14000 );
	return domToCanvas( target, {
		width, height, scale,
		style: { margin: '0' },
		backgroundColor: `rgb(${ ( coat( doc, target ) || coat( doc, doc.body ) || [ 255, 255, 255 ] ).slice( 0, 3 ).join() })`,
		timeout: 6000,
		// The copy has fixed heights. A column that may wrap would do so for a part of a pixel, and lie over its neighbour.
		onCloneEachNode: ( node ) => {
			if ( node.style && /column/.test( node.style.flexDirection ) ) {
				node.style.flexWrap = 'nowrap';
			}
		},
		// A picture of another website that cannot be read is left out, and does not stop the others.
		fetch: { requestInit: { cache: 'force-cache' }, placeholderImage: 'data:image/gif;base64,R0lGODlhAQABAIAAAMzMzAAAACH5BAAAAAAALAAAAAABAAEAAAICRAEAOw==' },
	} );
};

export const look = async ( { url, section, part = 1 } ) => {
	const screens = {};
	let parts = 1;
	for ( const name of Object.keys( SIZES ) ) {
		const size = SIZES[ name ];
		const { frame, doc } = await open( url, size );
		try {
			const el = section ? sections( doc ).find( ( p ) => p.id === section )?.nodes[ 0 ] : null;
			const out = { width: size.width, height: Math.round( ( el || doc.documentElement ).getBoundingClientRect().height ), columns: 1, found: measure( doc, size.width, section ), picture: '' };
			try {
				// Words can be read at this size on a phone; of a computer the whole page is worth more, or one section in full.
				const scale = name === 'phone' ? 1 : el ? 0.78 : 0.5;
				const columns = el ? 1 : name === 'phone' ? 3 : 2;
				const canvas = await draw( doc, size.width, el, scale );
				const { sheet, count } = strips( canvas, scale, columns, part );
				parts = Math.max( parts, Math.ceil( canvas.height / ( columns * TALL ) ) );
				out.columns = count;
				out.picture = jpeg( sheet );
			} catch ( e ) {
				out.failed = String( e.message || e );
			}
			screens[ name ] = out;
		} finally {
			frame.remove();
		}
	}
	return { screens, parts };
};

window.mantrioLook = look;
