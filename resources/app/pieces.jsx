/* Entries of a section: cards, rows, and the parts of a free layout. */
import { __, boot, sectionBySlug } from './core.js';
import { Dialog, Icon } from './ui.jsx';

export const kindIcons = { title: 'heading', text: 'pilcrow', photo: 'image', button: 'mouse-pointer-click', list: 'list', number: 'hash', quote: 'quote', video: 'circle-play', line: 'minus', space: 'move-vertical', shortcode: 'code' };

const starts = {
	title: { text: 'A title' },
	text: { text: 'Write something here.' },
	photo: { photo: 'corner', shape: 'flat' },
	button: { button: 'Read more', button_url: 'page:contact' },
	list: { text: 'First point<br>Second point<br>Third point' },
	number: { text: '100', label: 'What the number means' },
	quote: { text: 'What somebody said about you.', label: 'Name, place' },
};

/* An empty entry of a list. */
export const blank = ( fields ) => Object.fromEntries( Object.entries( fields ).map( ( [ k, f ] ) => [ k, f.type === 'items' ? [] : f.default ?? '' ] ) );
export const newPiece = ( fields, kind ) => ( { ...blank( fields ), ...( starts[ kind ] || {} ), kind } );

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

export const KindDialog = ( { onPick, onClose } ) => (
	<Dialog title={ __( 'What should stand here?', 'blocklify-ai' ) } onClose={ onClose }>
		<div className="bk-parts">{ Object.entries( boot.kinds ).map( ( [ id, name ] ) => <button key={ id } type="button" onClick={ () => onPick( id ) }><Icon name={ kindIcons[ id ] } size={ 22 } />{ name }</button> ) }</div>
	</Dialog>
);
