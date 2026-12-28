/* Entries of a section: cards, rows, and the parts of a free layout. */
import { __, boot, sectionBySlug, clone } from './core.js';
import { Dialog, Icon } from './ui.jsx';

export const kindIcons = { title: 'heading', text: 'pilcrow', photo: 'image', button: 'mouse-pointer-click', list: 'list', number: 'hash', quote: 'quote', video: 'circle-play', sound: 'music', download: 'file-down', compare: 'square-split-horizontal', line: 'minus', space: 'move-vertical', shortcode: 'plug', form: 'inbox', icon: 'star', countdown: 'hourglass', map: 'map-pin', share: 'share-2', way: 'chevrons-right', window: 'app-window-mac', formwindow: 'app-window-mac', answer: 'circle-help', gallery: 'images', note: 'info', stars: 'sparkles', bar: 'chart-bar', table: 'table', social: 'share-2',
	logo: 'store', nav: 'menu', links: 'link', search: 'search', cart: 'shopping-bag', account: 'user', phone: 'phone', email: 'mail', address: 'map-pin', hours: 'clock', language: 'languages', today: 'calendar-days',
	person: 'user', mail: 'mail', tel: 'phone', short: 'text-cursor-input', longtext: 'pilcrow', select: 'chevrons-up-down', radio: 'circle-dot', checks: 'list-checks', date: 'calendar', coming: 'calendar-days', clock: 'clock', amount: 'hash', consent: 'square-check', rating: 'sparkles', publish: 'square-check', file: 'upload', step: 'list-plus', slot: 'calendar', total: 'credit-card' };

const starts = {
	title: { text: 'A title' },
	text: { text: 'Write something here.' },
	photo: { photo: 'corner', shape: 'flat' },
	button: { button: 'Read more', button_url: 'page:contact' },
	list: { text: 'First point<br>Second point<br>Third point' },
	number: { text: '100', label: 'What the number means' },
	quote: { text: 'What somebody said about you.', label: 'Name, place' },
	download: { label: 'Name of the file', about: 'PDF' },
	compare: { photo: 'corner', photo2: 'lounge', onfirst: 'Before', onsecond: 'After', shape: 'flat' },
	icon: { icon: 'star', iconlook: 'disc' },
	gallery: { photos: [ { photo: 'corner' }, { photo: 'lounge' }, { photo: 'pots' } ], across: 'col3', shape: 'square' },
	note: { icon: 'lightbulb', label: 'Good to know', text: 'What people should know before they decide.' },
	stars: { stars: '5', label: 'Your real rating, and where it stands' },
	bar: { label: 'What this share means', percent: '60%' },
	table: { cells: 'What | When | Price<br>First | Monday | 20<br>Second | Tuesday | 30', heads: true },
	social: { networks: [ { url: 'https://instagram.com/' }, { url: 'https://facebook.com/' } ] },
	countdown: { label: 'Until we open', day: new Date( Date.now() + 30 * 864e5 ).toISOString().slice( 0, 10 ) },
	map: { place: '{address}' },
	share: { label: 'Tell others' },
	window: { opener: 'More about it', label: 'What stands in the window', text: 'Write here what only some people want to know.' },
	formwindow: { opener: 'Write to us', label: 'What can we do for you?', text: '' },
	answer: { question: 'A question people ask', text: 'The answer in two or three sentences.' },
	phone: { text: '{phone}', sign: true },
	email: { text: '{email}', sign: true },
	address: { text: '{address}', sign: true },
	hours: { text: '{hours}', sign: true },
	links: { links: [ { label: 'Privacy', url: '' } ] },
	person: { label: 'Your name', need: true },
	mail: { label: 'Your email', need: true },
	tel: { label: 'Your phone number' },
	short: { label: 'Your question' },
	longtext: { label: 'Your message' },
	select: { label: 'What is it about?', options: 'First answer<br>Second answer' },
	radio: { label: 'Which one?', options: 'First answer<br>Second answer' },
	checks: { label: 'What do you need?', options: 'First answer<br>Second answer' },
	date: { label: 'Which day?' },
	coming: { label: 'Which day suits you?' },
	clock: { label: 'What time?' },
	amount: { label: 'How many?' },
	consent: { label: 'I agree that you use my details to answer me.', need: true },
	rating: { label: 'How many stars do you give us?', need: true },
	publish: { label: 'You may show my words, my stars, my name and the date on your website. I can take this back at any time.' },
	file: { label: 'Your file' },
};

/* A form begins with the questions of a contact form. */
const ownStart = ( fields ) => clone( { ...Object.fromEntries( Object.entries( fields ).filter( ( [ , f ] ) => f.for?.includes( 'form' ) ).map( ( [ k, f ] ) => [ k, f.default ?? '' ] ) ), button: Object.values( boot.starts ).find( ( s ) => s.title === fields.formname?.default )?.button || boot.starts.contact.button } );

/* Width of each box of a free layout in twelfths, as the server counts them: 0 for one that stands below another. */
export const spansOf = ( data ) => {
	if ( data.columns?.startsWith( 'swipe' ) ) {
		return data.boxes.map( () => 0 );
	}
	const widths = { col1: [ 12 ], col2: [ 6 ], col3: [ 4 ], col4: [ 3 ], wideleft: [ 8, 4 ], wideright: [ 4, 8 ] }[ data.columns ] || [ 6 ];
	let turn = 0;
	return data.boxes.map( ( b, i ) => {
		if ( b.look?.under && i ) {
			return 0;
		}
		const standard = widths[ turn % widths.length ];
		turn++;
		return b.look?.span || standard;
	} );
};
/* The same boxes with their widths written down, so that one can change without the others. */
export const withSpans = ( data, change = {} ) => {
	const spans = spansOf( data );
	return data.boxes.map( ( b, i ) => ( spans[ i ] ? { ...b, look: { ...( Array.isArray( b.look ) ? {} : b.look ), span: change[ i ] || spans[ i ] } } : b ) );
};

/* ---- What stays in view of a photo ----
   "30 20 corner" beside the photo: percent from the left and from the top, and the photo it was chosen for. The server
   reads it in the same way (Library::clean_point), so a point never counts for another photo. */
export const pointOf = ( data, name ) => {
	const [ x, y, photo ] = String( data?.[ name + '_at' ] || '' ).split( ' ' );
	return photo && photo === String( data[ name ] ) ? [ Number( x ), Number( y ) ] : null;
};

/* A section that stands on its photo kept the point in its design before. */
const standsOn = ( item, path ) => path === 'photo' && sectionBySlug[ item.section ]?.traits?.photo && item.design.bg?.kind === 'photo';
export const pointIn = ( item, path ) => {
	const keys = path.split( '.' );
	const name = keys.pop();
	return pointOf( keys.reduce( ( v, k ) => v?.[ k ], item.data ), name ) || ( standsOn( item, path ) ? [ item.design.bg.x ?? 50, item.design.bg.y ?? 50 ] : [ 50, 50 ] );
};

/* Both change the section they are given: another photo begins in the middle again. */
export const putPoint = ( item, path, x = 50, y = 50 ) => {
	const keys = path.split( '.' );
	const name = keys.pop();
	const box = keys.reduce( ( v, k ) => v[ k ], item.data );
	const [ a, b ] = [ x, y ].map( ( v ) => Math.round( v / 5 ) * 5 );
	if ( ( a === 50 && b === 50 ) || ! box[ name ] ) {
		delete box[ name + '_at' ];
	} else {
		box[ name + '_at' ] = `${ a } ${ b } ${ box[ name ] }`;
	}
	if ( standsOn( item, path ) ) {
		item.design.bg = { ...item.design.bg, x: 50, y: 50 };
	}
};
export const putPhoto = ( item, path, photo ) => {
	const keys = path.split( '.' );
	const name = keys.pop();
	const box = keys.reduce( ( v, k ) => v[ k ], item.data );
	if ( box[ name ] !== photo ) {
		box[ name ] = photo;
		putPoint( item, path );
	}
};

/* An empty entry of a list. */
export const blank = ( fields ) => Object.fromEntries( Object.entries( fields ).filter( ( [ , f ] ) => ! [ 'spot', 'review' ].includes( f.type ) ).map( ( [ k, f ] ) => [ k, f.type === 'items' ? [] : f.default ?? '' ] ) );
export const newPiece = ( fields, kind ) => ( { ...blank( fields ), ...( [ 'form', 'formwindow' ].includes( kind ) ? ownStart( fields ) : {} ), ...( starts[ kind ] || {} ), kind } );

/* The fields that stand behind a path such as boxes.0.pieces: null when it is no list. */
export const listAt = ( slug, path ) => {
	const keys = path.split( '.' );
	let fields = sectionBySlug[ slug ]?.fields;
	for ( let i = 0; ; i += 2 ) {
		const f = fields?.[ keys[ i ] ];
		if ( ! f || f.type !== 'items' ) {
			return null;
		}
		if ( i === keys.length - 1 ) {
			return f;
		}
		fields = f.fields;
	}
};

export const KindDialog = ( { field, without = [], onPick, onClose } ) => (
	<Dialog title={ field?.starts ? __( 'What do you want to ask?', 'mantrabrain-starter-sites' ) : __( 'What should stand here?', 'mantrabrain-starter-sites' ) } onClose={ onClose }>
		<div className="mantrio-parts">{ ( field?.zone ? field.fields.kind.choices.map( ( id ) => [ id, boot.kinds[ id ] ] ) : Object.entries( boot.kinds ) ).filter( ( [ id ] ) => ! without.includes( id ) && ( ! field || field.fields.kind.choices.includes( id ) ) && ( id !== 'shortcode' || boot.plugin_forms.length > 0 ) ).map( ( [ id, name ] ) => <button key={ id } type="button" onClick={ () => onPick( id ) }><Icon name={ kindIcons[ id ] || 'circle-help' } size={ 22 } />{ name }</button> ) }</div>
	</Dialog>
);

