/* The picker for icons: words to search for, topics, and those used last. The drawings are read when it opens. */
import { useState, useEffect, useMemo, useRef } from '@wordpress/element';
import { __, _n, sprintf, boot } from './core.js';
import { Button, Dialog, Icon, Spinner, Text } from './ui.jsx';

let wait;
const load = () => ( wait ||= fetch( `${ boot.urls.assets }icons.json?ver=${ boot.version }` ).then( ( r ) => {
	if ( ! r.ok ) {
		throw new Error( r.status );
	}
	return r.json();
} ).catch( ( e ) => {
	wait = null;
	throw e;
} ) );

const topics = [
	[ 'popular', __( 'Popular', 'mantrabrain-starter-sites' ) ],
	[ 'shop', __( 'Shop and money', 'mantrabrain-starter-sites' ) ],
	[ 'work', __( 'Work and contact', 'mantrabrain-starter-sites' ) ],
	[ 'food', __( 'Food', 'mantrabrain-starter-sites' ) ],
	[ 'travel', __( 'Travel', 'mantrabrain-starter-sites' ) ],
	[ 'home', __( 'House and tools', 'mantrabrain-starter-sites' ) ],
	[ 'health', __( 'Health and sport', 'mantrabrain-starter-sites' ) ],
	[ 'people', __( 'People', 'mantrabrain-starter-sites' ) ],
	[ 'nature', __( 'Nature', 'mantrabrain-starter-sites' ) ],
	[ 'learn', __( 'Learning and art', 'mantrabrain-starter-sites' ) ],
	[ 'tech', __( 'Technology', 'mantrabrain-starter-sites' ) ],
	[ 'signs', __( 'Arrows and signs', 'mantrabrain-starter-sites' ) ],
	[ 'all', __( 'All', 'mantrabrain-starter-sites' ) ],
];

const KEY = 'mantrio-icons';
const recent = () => {
	try {
		return JSON.parse( localStorage.getItem( KEY ) ) || [];
	} catch ( e ) {
		return [];
	}
};

export const title = ( name ) => name.replace( /-/g, ' ' );
const Drawn = ( { svg, size = 22 } ) => <svg width={ size } height={ size } viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" dangerouslySetInnerHTML={ { __html: svg } } />;

const useIcons = () => {
	const [ set, setSet ] = useState( null );
	const [ failed, setFailed ] = useState( false );
	const get = () => {
		setFailed( false );
		load().then( setSet, () => setFailed( true ) );
	};
	useEffect( get, [] );
	return [ set, failed, get ];
};

const IconDialog = ( { value, onPick, onClose } ) => {
	const [ set, failed, again ] = useIcons();
	const [ find, setFind ] = useState( '' );
	const [ topic, setTopic ] = useState( 'popular' );
	const [ most, setMost ] = useState( 160 );
	const grid = useRef();
	const last = useMemo( recent, [] );
	useEffect( () => document.querySelector( '.mantrio-iconpick input' )?.focus(), [] );
	const names = useMemo( () => {
		if ( ! set ) {
			return [];
		}
		const words = find.toLowerCase().split( /\s+/ ).filter( Boolean );
		const all = Object.keys( set.icons );
		if ( words.length ) {
			// Names that begin with the word come first, then other names, then the words that describe an icon.
			const rank = ( n ) => ( n.startsWith( words[ 0 ] ) ? 0 : words.every( ( w ) => n.includes( w ) ) ? 1 : 2 );
			return all.filter( ( n ) => words.every( ( w ) => n.includes( w ) || ( ' ' + set.icons[ n ][ 2 ] ).includes( ' ' + w ) ) ).sort( ( a, b ) => rank( a ) - rank( b ) || a.length - b.length );
		}
		return topic === 'popular' ? set.popular : topic === 'all' ? all : all.filter( ( n ) => set.icons[ n ][ 1 ] === topic );
	}, [ set, find, topic ] );
	const pick = ( name ) => {
		try {
			localStorage.setItem( KEY, JSON.stringify( [ name, ...last.filter( ( n ) => n !== name ) ].slice( 0, 12 ) ) );
		} catch ( e ) {} // eslint-disable-line no-empty
		onPick( name );
		onClose();
	};
	const keys = ( e ) => {
		const step = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: 'down', ArrowUp: 'up' }[ e.key ];
		if ( ! step || e.target.tagName !== 'BUTTON' ) {
			return;
		}
		const all = [ ...grid.current.querySelectorAll( 'button[data-icon]' ) ];
		const i = all.indexOf( e.target );
		const row = all.filter( ( b ) => b.offsetTop === all[ 0 ].offsetTop ).length;
		const side = getComputedStyle( grid.current ).direction === 'rtl' ? -1 : 1;
		e.preventDefault();
		all[ i + ( step === 'down' ? row : step === 'up' ? -row : step * side ) ]?.focus();
	};
	const one = ( name ) => set.icons[ name ] && <button key={ name } type="button" data-icon={ name } title={ title( name ) } aria-label={ title( name ) } aria-pressed={ name === value } onClick={ () => pick( name ) }><Drawn svg={ set.icons[ name ][ 0 ] } /></button>;
	return <Dialog title={ __( 'Choose an icon', 'mantrabrain-starter-sites' ) } wide className="mantrio-iconpick" onClose={ onClose }>
		<div className="mantrio-iconpick__top">
			<Text label={ __( 'Search', 'mantrabrain-starter-sites' ) } type="search" value={ find } placeholder={ __( 'For example: coffee, delivery, heart', 'mantrabrain-starter-sites' ) } onChange={ ( v ) => {
				setFind( v );
				setMost( 160 );
			} } onKeyDown={ ( e ) => {
				if ( e.key === 'Enter' && find && names[ 0 ] ) {
					// Otherwise the same key presses the button the focus goes back to.
					e.preventDefault();
					pick( names[ 0 ] );
				}
			} } />
			{ ! find && <div className="mantrio-iconpick__topics" role="group" aria-label={ __( 'Topic', 'mantrabrain-starter-sites' ) }>{ topics.map( ( [ id, name ] ) => <button key={ id } type="button" aria-pressed={ topic === id } onClick={ () => {
				setTopic( id );
				setMost( 160 );
			} }>{ name }</button> ) }</div> }
		</div>
		{ failed && <p>{ __( 'The icons could not be loaded.', 'mantrabrain-starter-sites' ) } <Button small onClick={ again }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button></p> }
		{ ! set && ! failed && <p className="mantrio-iconpick__wait"><Spinner /></p> }
		{ set && <>
			{ ! find && topic === 'popular' && last.length > 0 && <><h3>{ __( 'Used last', 'mantrabrain-starter-sites' ) }</h3><div className="mantrio-iconpick__grid is-last">{ last.map( one ) }</div><h3>{ __( 'Popular', 'mantrabrain-starter-sites' ) }</h3></> }
			{ find && <p className="mantrio-muted" role="status">{ names.length ? sprintf( /* translators: %d: number */ _n( '%d icon', '%d icons', names.length, 'mantrabrain-starter-sites' ), names.length ) : __( 'No icon has this word. The names are English: try another one, such as "truck" for delivery.', 'mantrabrain-starter-sites' ) }</p> }
			<div className="mantrio-iconpick__grid" ref={ grid } onKeyDown={ keys }>{ names.slice( 0, most ).map( one ) }</div>
			{ names.length > most && <p className="mantrio-iconpick__more"><Button onClick={ () => setMost( most + 320 ) }>{ sprintf( /* translators: %d: number */ __( 'Show %d more', 'mantrabrain-starter-sites' ), Math.min( 320, names.length - most ) ) }</Button></p> }
		</> }
	</Dialog>;
};

/* The icon of a part: what it is now, and the way to another one. */
export const IconField = ( { label, value, onChange } ) => {
	const [ open, setOpen ] = useState( false );
	const [ set ] = useIcons();
	return <fieldset className="mantrio-iconfield"><legend>{ label }</legend>
		<button type="button" onClick={ () => setOpen( true ) }><span>{ set?.icons[ value ] ? <Drawn svg={ set.icons[ value ][ 0 ] } size={ 24 } /> : <Icon name={ value } size={ 24 } /> }</span><strong>{ title( value || '' ) }</strong><em>{ __( 'Change', 'mantrabrain-starter-sites' ) }</em></button>
		{ open && <IconDialog value={ value } onPick={ onChange } onClose={ () => setOpen( false ) } /> }
	</fieldset>;
};
