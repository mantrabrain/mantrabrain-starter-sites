/* Go anywhere and do anything by typing a word of it. And the list of all keys. */
import { useState, useRef, useEffect, useId } from '@wordpress/element';
import { __ } from './core.js';
import { Dialog, Icon } from './ui.jsx';

export const isMac = /Mac|iPhone|iPad/.test( window.navigator.platform || '' );
export const chord = ( keys ) => keys.map( ( k ) => ( { mod: isMac ? '⌘' : 'Ctrl', alt: isMac ? '⌥' : 'Alt', shift: isMac ? '⇧' : 'Shift', up: '↑', down: '↓' }[ k ] || k ) );

const Keys = ( { keys } ) => <span className="mantrio-keys">{ chord( keys ).map( ( k ) => <kbd key={ k }>{ k }</kbd> ) }</span>;

const plain = ( text ) => text.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
/* Every word has to be there; what begins with it comes first. */
const rank = ( row, words ) => {
	const label = plain( row.label );
	const all = plain( `${ row.label } ${ row.group } ${ row.more || '' }` );
	return words.every( ( w ) => all.includes( w ) ) ? words.reduce( ( n, w ) => n + ( label.startsWith( w ) ? 4 : label.includes( ' ' + w ) ? 3 : label.includes( w ) ? 2 : 0 ), 0 ) + 1 : 0;
};

/* rows: group, icon, label, more (other words for it), keys, note, run. */
export const Palette = ( { rows, onClose, title = __( 'Search', 'mantrabrain-starter-sites' ) } ) => {
	const [ find, setFind ] = useState( '' );
	const [ at, setAt ] = useState( 0 );
	const list = useRef();
	const id = useId();
	const input = useRef();
	useEffect( () => input.current.focus(), [] );
	const words = plain( find ).split( /\s+/ ).filter( Boolean );
	const hits = words.length ? rows.map( ( row ) => [ rank( row, words ), row ] ).filter( ( [ n ] ) => n ).sort( ( a, b ) => b[ 0 ] - a[ 0 ] ).slice( 0, 40 ).map( ( [ , row ] ) => row ) : rows.filter( ( r ) => ! r.quiet );
	useEffect( () => {
		list.current?.querySelector( '[aria-selected=true]' )?.scrollIntoView( { block: 'nearest' } );
	}, [ at, find ] );
	const run = ( row ) => {
		onClose();
		// After the dialog has given the focus back.
		setTimeout( row.run );
	};
	let group = '';
	return <Dialog title={ title } onClose={ onClose } className="is-palette">
		<div className="mantrio-palette">
			<div className="mantrio-palette__find"><Icon name="search" /><input ref={ input } type="text" role="combobox" aria-expanded="true" aria-controls={ id } aria-activedescendant={ hits[ at ] ? id + at : undefined } aria-label={ __( 'A page, a section, a setting or something to do', 'mantrabrain-starter-sites' ) } placeholder={ __( 'A page, a section, a setting or something to do', 'mantrabrain-starter-sites' ) } value={ find } onChange={ ( e ) => {
				setFind( e.target.value );
				setAt( 0 );
			} } onKeyDown={ ( e ) => {
				const by = { ArrowDown: 1, ArrowUp: -1 }[ e.key ];
				if ( by && hits.length ) {
					e.preventDefault();
					setAt( ( at + by + hits.length ) % hits.length );
				} else if ( e.key === 'Enter' && hits[ at ] ) {
					e.preventDefault();
					run( hits[ at ] );
				}
			} } /></div>
			<div className="mantrio-palette__list" id={ id } ref={ list } role="listbox" aria-label={ title }>
				{ hits.map( ( row, i ) => {
					const head = ! words.length && row.group !== group && row.group;
					group = row.group;
					return <div key={ row.group + row.label + i } role="presentation">
						{ head && <h3 role="presentation">{ head }</h3> }
						<div role="option" id={ id + i } aria-selected={ i === at } className={ row.danger ? 'is-danger' : '' } onMouseMove={ () => i !== at && setAt( i ) } onClick={ () => run( row ) }><Icon name={ row.icon } size={ 16 } /><span>{ row.label }</span>{ row.note && <small>{ row.note }</small> }{ words.length > 0 && <small>{ row.group }</small> }{ row.keys && <Keys keys={ row.keys } /> }</div>
					</div>;
				} ) }
				{ ! hits.length && <p>{ __( 'Nothing has this name. Try another word.', 'mantrabrain-starter-sites' ) }</p> }
			</div>
		</div>
	</Dialog>;
};

const all = [
	[ __( 'Everywhere', 'mantrabrain-starter-sites' ), [
		[ [ 'mod', 'K' ], __( 'Search pages, sections, settings', 'mantrabrain-starter-sites' ) ],
		[ [ 'mod', 'J' ], __( 'Tell the assistant what should change', 'mantrabrain-starter-sites' ) ],
		[ [ 'mod', 'Z' ], __( 'Undo', 'mantrabrain-starter-sites' ) ],
		[ [ 'mod', 'shift', 'Z' ], __( 'Redo', 'mantrabrain-starter-sites' ) ],
		[ [ 'mod', 'S' ], __( 'Save', 'mantrabrain-starter-sites' ) ],
		[ [ '?' ], __( 'This list', 'mantrabrain-starter-sites' ) ],
	] ],
	[ __( 'With a section chosen', 'mantrabrain-starter-sites' ), [
		[ [ 'mod', 'C' ], __( 'Copy it, also for another website', 'mantrabrain-starter-sites' ) ],
		[ [ 'mod', 'X' ], __( 'Cut it out', 'mantrabrain-starter-sites' ) ],
		[ [ 'mod', 'V' ], __( 'Paste below it', 'mantrabrain-starter-sites' ) ],
		[ [ 'mod', 'D' ], __( 'Duplicate it', 'mantrabrain-starter-sites' ) ],
		[ [ 'mod', 'alt', 'C' ], __( 'Copy only its design', 'mantrabrain-starter-sites' ) ],
		[ [ 'mod', 'alt', 'V' ], __( 'Give it the copied design', 'mantrabrain-starter-sites' ) ],
		[ [ 'alt', 'up' ], __( 'Move it up', 'mantrabrain-starter-sites' ) ],
		[ [ 'alt', 'down' ], __( 'Move it down', 'mantrabrain-starter-sites' ) ],
		[ [ 'Delete' ], __( 'Remove it', 'mantrabrain-starter-sites' ) ],
		[ [ 'Esc' ], __( 'Leave a text, then the section', 'mantrabrain-starter-sites' ) ],
	] ],
];

export const Shortcuts = ( { onClose } ) => <Dialog title={ __( 'Keys', 'mantrabrain-starter-sites' ) } onClose={ onClose } wide className="is-keys">
	<div className="mantrio-keylist">{ all.map( ( [ title, rows ] ) => <section key={ title }><h3>{ title }</h3><dl>{ rows.map( ( [ keys, text ] ) => <div key={ text }><dt>{ text }</dt><dd><Keys keys={ keys } /></dd></div> ) }</dl></section> ) }</div>
</Dialog>;
