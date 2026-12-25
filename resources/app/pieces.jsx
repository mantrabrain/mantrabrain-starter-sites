/* Entries of a section: cards, rows, and the parts of a free layout. */
import { __, boot, sectionBySlug, clone } from './core.js';
import { Dialog, Icon } from './ui.jsx';

export const kindIcons = { title: 'heading', text: 'pilcrow', photo: 'image', button: 'mouse-pointer-click', list: 'list', number: 'hash', quote: 'quote', video: 'circle-play', line: 'minus', space: 'move-vertical', shortcode: 'code', form: 'inbox',
	person: 'user', mail: 'mail', tel: 'phone', short: 'text-cursor-input', longtext: 'pilcrow', select: 'chevrons-up-down', radio: 'circle-dot', checks: 'list-checks', date: 'calendar', clock: 'clock', amount: 'hash', consent: 'square-check', file: 'upload' };

const starts = {
	title: { text: 'A title' },
	text: { text: 'Write something here.' },
	photo: { photo: 'corner', shape: 'flat' },
	button: { button: 'Read more', button_url: 'page:contact' },
	list: { text: 'First point<br>Second point<br>Third point' },
	number: { text: '100', label: 'What the number means' },
	quote: { text: 'What somebody said about you.', label: 'Name, place' },
	person: { label: 'Your name', need: true },
	mail: { label: 'Your email', need: true },
	tel: { label: 'Your phone number' },
	short: { label: 'Your question' },
	longtext: { label: 'Your message' },
	select: { label: 'What is it about?', options: 'First answer<br>Second answer' },
	radio: { label: 'Which one?', options: 'First answer<br>Second answer' },
	checks: { label: 'What do you need?', options: 'First answer<br>Second answer' },
	date: { label: 'Which day?' },
	clock: { label: 'What time?' },
	amount: { label: 'How many?' },
	consent: { label: 'I agree that you use my details to answer me.', need: true },
	file: { label: 'Your file' },
};

/* A form begins with the questions of a contact form. */
const ownStart = ( fields ) => clone( { ...Object.fromEntries( Object.entries( fields ).filter( ( [ , f ] ) => f.for?.includes( 'form' ) ).map( ( [ k, f ] ) => [ k, f.default ?? '' ] ) ), button: boot.starts.contact.button } );

/* An empty entry of a list. */
export const blank = ( fields ) => Object.fromEntries( Object.entries( fields ).map( ( [ k, f ] ) => [ k, f.type === 'items' ? [] : f.default ?? '' ] ) );
export const newPiece = ( fields, kind ) => ( { ...blank( fields ), ...( kind === 'form' ? ownStart( fields ) : starts[ kind ] || {} ), kind } );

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

export const KindDialog = ( { field, onPick, onClose } ) => (
	<Dialog title={ field?.starts ? __( 'What do you want to ask?', 'blocklify-ai' ) : __( 'What should stand here?', 'blocklify-ai' ) } onClose={ onClose }>
		<div className="bk-parts">{ Object.entries( boot.kinds ).filter( ( [ id ] ) => ! field || field.fields.kind.choices.includes( id ) ).map( ( [ id, name ] ) => <button key={ id } type="button" onClick={ () => onPick( id ) }><Icon name={ kindIcons[ id ] } size={ 22 } />{ name }</button> ) }</div>
	</Dialog>
);
