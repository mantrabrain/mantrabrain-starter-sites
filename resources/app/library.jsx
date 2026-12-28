/* Sections on the move: copied and pasted, also to another website, and kept for later. */
import { useState, useEffect, useRef } from '@wordpress/element';
import { __, _n, sprintf, api, clone, uid, sectionBySlug, toPlain, ago, titleOf } from './core.js';
import { Button, Icon, Notice, Spinner, Text, Dialog, Confirm, Menu, toast } from './ui.jsx';
import { hexOf } from './colors.js';

const MARK = 'mantrio-section';
const STORE = 'mantrio-clip';

/* Every value of a section with its field. */
const each = ( fields, data, fn ) => Object.entries( fields || {} ).forEach( ( [ name, field ] ) => {
	if ( field.type === 'items' ) {
		( data[ name ] || [] ).forEach( ( x ) => each( field.fields, x, fn ) );
	} else if ( data[ name ] !== undefined ) {
		data[ name ] = fn( data[ name ], field );
	}
} );

/* A section that makes sense outside its website: links by the address of a page, own colours as plain ones. */
export const pack = ( doc, item ) => {
	const { section, data, design, sample } = clone( item );
	const plain = ( ref ) => ( /^c\d+$/.test( ref || '' ) ? hexOf( ref, doc.styles ) || undefined : ref );
	each( sectionBySlug[ section ]?.fields, data, ( value, field ) => {
		if ( field.type === 'url' && /^page:/.test( value ) ) {
			const [ id, place ] = value.slice( 5 ).split( '#' );
			const page = doc.pages.find( ( p ) => p.id === id );
			return page?.slug ? 'page:' + page.slug + ( place ? '#' + place : '' ) : value;
		}
		if ( field.type === 'look' && value?.as ) {
			// The other website does not know this name, so the box takes the look along.
			const { as, ...rest } = value;
			value = { ...rest, ...( ( doc.styles.boxes || [] ).find( ( b ) => b.id === as )?.look || {} ) };
		}
		if ( field.type === 'look' && value ) {
			return { ...value, ...( value.color ? { color: plain( value.color ) } : {} ), ...( value.ground ? { ground: plain( value.ground ) } : {} ) };
		}
		return value;
	} );
	if ( design.bg ) {
		[ 'color', 'from', 'to' ].forEach( ( k ) => design.bg[ k ] && ( design.bg[ k ] = plain( design.bg[ k ] ) ) );
	}
	return { section, data, design, sample, was: item.id };
};

/* What belongs to another WordPress site cannot come along: its media library, its products, its patterns. */
const strip = ( item ) => {
	each( sectionBySlug[ item.section ]?.fields, item.data, ( value, field ) => {
		if ( field.type === 'photo' && typeof value === 'number' ) {
			item.lost = true;
			return '';
		}
		return [ 'pattern', 'product', 'category' ].includes( field.type ) ? 0 : value;
	} );
	if ( typeof item.design?.bg?.photo === 'number' ) {
		item.lost = true;
		delete item.design.bg;
	}
	return item;
};

export const copyText = ( doc, items ) => JSON.stringify( { type: MARK, version: 1, from: window.location.origin + window.location.pathname, sections: items.map( ( item ) => pack( doc, item ) ) } );

/* Sections out of a text, or null when it is something else. */
export const readText = ( text ) => {
	try {
		const clip = JSON.parse( text );
		if ( clip?.type !== MARK || ! Array.isArray( clip.sections ) ) {
			return null;
		}
		const here = clip.from === window.location.origin + window.location.pathname;
		return clip.sections.filter( ( s ) => s && typeof s === 'object' && s.data && s.design ).map( ( s ) => ( here ? s : strip( s ) ) );
	} catch ( e ) {
		return null;
	}
};

export const remember = ( text ) => {
	try {
		window.localStorage.setItem( STORE, text );
	} catch ( e ) {} // eslint-disable-line no-empty
};
export const toClipboard = async ( text ) => {
	remember( text );
	try {
		await window.navigator.clipboard.writeText( text );
	} catch ( e ) {} // eslint-disable-line no-empty -- Without it, pasting still works in this browser.
};
/* The clipboard may hold a section of another site. Browsers may ask first, or refuse. */
export const fromClipboard = async () => {
	let text = '';
	try {
		text = await window.navigator.clipboard.readText();
	} catch ( e ) {} // eslint-disable-line no-empty
	return readText( text ) || readText( window.localStorage?.getItem( STORE ) || '' );
};

/* ---- Kept sections ---- */

let kept = null;
const nameOf = ( item ) => titleOf( item );

export const KeepDialog = ( { doc, item, onClose } ) => {
	const [ name, setName ] = useState( () => nameOf( item ) );
	const [ state, setState ] = useState( {} );
	const box = useRef();
	useEffect( () => box.current.querySelector( 'input' ).select(), [] );
	const save = async ( e ) => {
		e?.preventDefault();
		setState( { busy: true } );
		try {
			kept = ( await api( 'POST', '/saved', { sections: [ { ...pack( doc, item ), name } ] } ) ).saved;
			onClose();
			toast( __( 'Kept. You find it when you add a section.', 'mantrabrain-starter-sites' ) );
		} catch ( x ) {
			setState( { error: x.message } );
		}
	};
	return <Dialog title={ __( 'Keep this section for later', 'mantrabrain-starter-sites' ) } onClose={ onClose } footer={ <Button kind="primary" icon="bookmark" busy={ state.busy } onClick={ save }>{ __( 'Keep it', 'mantrabrain-starter-sites' ) }</Button> }>
		<form ref={ box } onSubmit={ save }><Text label={ __( 'Name', 'mantrabrain-starter-sites' ) } value={ name } maxLength={ 80 } onChange={ setName } help={ __( 'You can add it to every page and every website of this studio. The copy on this page stays as it is.', 'mantrabrain-starter-sites' ) } /></form>
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
	</Dialog>;
};

export const KeptList = ( { onAdd, Thumb } ) => {
	const [ list, setList ] = useState( kept );
	const [ error, setError ] = useState( '' );
	const [ rename, setRename ] = useState( null );
	const [ remove, setRemove ] = useState( null );
	const input = useRef();
	const put = ( data ) => {
		kept = data.saved;
		setList( kept );
	};
	useEffect( () => {
		api( 'GET', '/saved' ).then( put ).catch( ( e ) => setError( e.message ) );
	}, [] );
	const save = ( rows, name ) => {
		const text = JSON.stringify( { type: MARK, version: 1, from: window.location.origin + window.location.pathname, sections: rows.map( ( { id, time, ...row } ) => row ) }, null, '\t' ); // eslint-disable-line no-unused-vars
		const a = document.createElement( 'a' );
		a.href = URL.createObjectURL( new Blob( [ text ], { type: 'application/json' } ) );
		a.download = name;
		a.click();
		setTimeout( () => URL.revokeObjectURL( a.href ), 2000 );
	};
	const load = async ( file ) => {
		setError( '' );
		const rows = file.size < 5000000 && readText( await file.text() );
		if ( ! rows || ! rows.length ) {
			setError( __( 'This is not a file with kept sections.', 'mantrabrain-starter-sites' ) );
			return;
		}
		try {
			const data = await api( 'POST', '/saved', { sections: rows } );
			put( data );
			toast( sprintf( /* translators: %d: number of sections */ _n( '%d section is here now.', '%d sections are here now.', data.added, 'mantrabrain-starter-sites' ), data.added ) + ( data.unknown ? ' ' + sprintf( /* translators: %d: number of sections */ _n( '%d needs a plugin that is not active here.', '%d need a plugin that is not active here.', data.unknown, 'mantrabrain-starter-sites' ), data.unknown ) : '' ) + ( rows.some( ( r ) => r.lost ) ? ' ' + __( 'Photos of the other site did not come along.', 'mantrabrain-starter-sites' ) : '' ) );
		} catch ( e ) {
			setError( e.message );
		}
	};
	if ( ! list ) {
		return error ? <Notice kind="error">{ error }</Notice> : <Spinner />;
	}
	return <div className="mantrio-kept">
		<div className="mantrio-row">
			<input ref={ input } type="file" accept=".json,application/json" hidden onChange={ ( e ) => {
				e.target.files[ 0 ] && load( e.target.files[ 0 ] );
				e.target.value = '';
			} } />
			<Button small icon="upload" onClick={ () => input.current.click() }>{ __( 'Bring in a file', 'mantrabrain-starter-sites' ) }</Button>
			{ list.length > 0 && <Button small icon="download" onClick={ () => save( list, 'kept-sections.json' ) }>{ __( 'Save all as a file', 'mantrabrain-starter-sites' ) }</Button> }
		</div>
		{ error && <Notice kind="error">{ error }</Notice> }
		{ ! list.length && <div className="mantrio-empty"><Icon name="bookmark" size={ 26 } /><h2>{ __( 'Nothing kept yet', 'mantrabrain-starter-sites' ) }</h2><p>{ __( 'Choose "Keep for later" in the menu of a section. Then it is here, ready for every page and every website.', 'mantrabrain-starter-sites' ) }</p></div> }
		<div className="mantrio-add__list">{ list.map( ( s ) => <div key={ s.id } className="mantrio-kept__one">
			<button type="button" disabled={ ! sectionBySlug[ s.section ] } onClick={ () => onAdd( s ) }>{ sectionBySlug[ s.section ] && <Thumb section={ sectionBySlug[ s.section ] } /> }<strong>{ s.name }</strong><span>{ sectionBySlug[ s.section ] ? `${ sectionBySlug[ s.section ].title }, ${ ago( s.time ) }` : __( 'Needs a plugin that is not active here', 'mantrabrain-starter-sites' ) }</span></button>
			<Menu label={ sprintf( /* translators: %s: name */ __( 'More for %s', 'mantrabrain-starter-sites' ), s.name ) } items={ [
				{ icon: 'pencil', label: __( 'Rename', 'mantrabrain-starter-sites' ), run: () => setRename( { id: s.id, name: s.name } ) },
				{ icon: 'download', label: __( 'Save as a file', 'mantrabrain-starter-sites' ), run: () => save( [ s ], 'section.json' ) },
				{ icon: 'trash-2', label: __( 'Remove', 'mantrabrain-starter-sites' ), danger: true, run: () => setRemove( s ) },
			] } />
		</div> ) }</div>
		{ rename && <Confirm title={ __( 'Rename', 'mantrabrain-starter-sites' ) } yes={ __( 'Save', 'mantrabrain-starter-sites' ) } onClose={ () => setRename( null ) } onYes={ async () => put( await api( 'PUT', '/saved/' + rename.id, { name: rename.name } ) ) }><Text label={ __( 'Name', 'mantrabrain-starter-sites' ) } value={ rename.name } maxLength={ 80 } onChange={ ( name ) => setRename( { ...rename, name } ) } /></Confirm> }
		{ remove && <Confirm danger title={ sprintf( /* translators: %s: name */ __( 'Remove "%s"?', 'mantrabrain-starter-sites' ), remove.name ) } yes={ __( 'Remove', 'mantrabrain-starter-sites' ) } onClose={ () => setRemove( null ) } onYes={ async () => put( await api( 'DELETE', '/saved/' + remove.id ) ) }><p>{ __( 'Pages that already have it keep it.', 'mantrabrain-starter-sites' ) }</p></Confirm> }
	</div>;
};

/* ---- Names for links ---- */

/* A new name for a section, and every button that led to the old one follows. */
export const renameAnchor = ( doc, id, name ) => {
	const page = doc.pages.find( ( p ) => p.sections.some( ( s ) => s.id === id ) );
	const item = page?.sections.find( ( s ) => s.id === id );
	if ( ! item ) {
		return false;
	}
	const old = item.design.anchor;
	const all = [ ...doc.pages.flatMap( ( p ) => p.sections ), doc.header, doc.footer, ...( doc.parts || [] ) ].filter( Boolean );
	old && all.forEach( ( s ) => each( sectionBySlug[ s.section ]?.fields, s.data, ( value, field ) => ( field.type === 'url' && [ `page:${ page.id }#${ old }`, `page:${ page.slug }#${ old }` ].includes( value ) ? `page:${ page.id }${ name ? '#' + name : '' }` : value ) ) );
	delete item.design.anchor;
	if ( name ) {
		item.design.anchor = name;
	}
	return true;
};

/* Pages a link can lead to, and the places on them. */
export const places = ( doc ) => doc.pages.flatMap( ( p ) => [ [ 'page:' + p.id, p.title ], ...p.sections.filter( ( s ) => s.design.anchor ).map( ( s ) => [ `page:${ p.id }#${ s.design.anchor }`, `${ p.title } › ${ s.design.anchor }` ] ) ] );

/* "section:ID@PAGE#NAME", see src/Builder/Places.php. The server writes the name. */
const SECTION = /^section:([a-z0-9-]+)(?:@([a-z0-9-]+))?(?:#[a-z0-9-]+)?$/;
export const linkTo = ( page, item ) => `section:${ item.id }@${ page.id }`;
/* The place a link means: its page, and its section when that is still there. Null for other links. */
export const placeIn = ( doc, value ) => {
	const [ , id, on ] = SECTION.exec( value || '' ) || [];
	if ( id ) {
		const has = doc.pages.filter( ( p ) => p.sections.some( ( s ) => s.id === id ) );
		const page = has.find( ( p ) => p.id === on ) || has[ 0 ];
		return { page: page || doc.pages.find( ( p ) => p.id === on ), item: page?.sections.find( ( s ) => s.id === id ) };
	}
	const [ , key, name ] = /^page:([^#]+)#(.+)$/.exec( value || '' ) || [];
	const page = key && doc.pages.find( ( p ) => p.id === key || p.slug === key );
	return page ? { page, item: page.sections.find( ( s ) => s.design.anchor === name ) } : null;
};

/* A copy of a page: its sections get new ids, and the links among them lead to the copies. */
export const freshPage = ( page, id ) => {
	const copy = { ...clone( page ), id };
	const now = Object.fromEntries( copy.sections.map( ( s ) => [ s.id, uid() ] ) );
	copy.sections.forEach( ( s ) => {
		s.id = now[ s.id ];
		each( sectionBySlug[ s.section ]?.fields, s.data, ( value, field ) => {
			const [ , to, on ] = ( field.type === 'url' && SECTION.exec( value ) ) || [];
			return to && now[ to ] && ( ! on || on === page.id ) ? `section:${ now[ to ] }@${ id }` : value;
		} );
	} );
	return copy;
};
/* The value as it stands in that list, when the page is named by its address. */
export const placeOf = ( doc, value ) => {
	const [ , key, place ] = /^page:([^#]*)(#.*)?$/.exec( value || '' ) || [];
	const page = key && doc.pages.find( ( p ) => p.id === key || p.slug === key );
	return page ? `page:${ page.id }${ place || '' }` : value;
};
/* What an owner brings along may have names nobody here knows. */
const isOpen = ( page ) => page.sections.some( ( s ) => ! sectionBySlug[ s.section ] || Object.values( sectionBySlug[ s.section ].fields ).some( ( f ) => [ 'pattern', 'shortcode' ].includes( f.type ) ) );
/* page: the one it stands on. Without it the link stands on all of them. */
export const leadsNowhere = ( doc, value, page ) => {
	if ( value.startsWith( 'section:' ) ) {
		return ! placeIn( doc, value )?.item;
	}
	if ( /^#[^#\s]+$/.test( value ) && ! /^#(top$|mantrio-)/i.test( value ) ) {
		return ! ( page?.sections ? [ page ] : doc.pages ).some( ( p ) => isOpen( p ) || p.sections.some( ( s ) => s.design.anchor === value.slice( 1 ) ) );
	}
	return value.startsWith( 'page:' ) && ! places( doc ).some( ( [ v ] ) => v === placeOf( doc, value ) );
};

/* A section for this page: a new id, and no name another section has. */
export const unpack = ( doc, page, item ) => {
	const design = clone( item.design );
	page.sections.some( ( s ) => s.design.anchor && s.design.anchor === design.anchor ) && delete design.anchor;
	// What was cut out keeps its id, so that links to it go on working.
	const free = /^[a-z0-9-]{1,40}$/.test( item.was || '' ) && ! doc.pages.some( ( p ) => p.sections.some( ( s ) => s.id === item.was ) );
	return { id: free ? item.was : uid(), section: item.section, data: clone( item.data ), design: { hide: [], ...design }, sample: !! item.sample };
};
