/* Find words on all pages, and put others in their place. */
import { useState, useMemo } from '@wordpress/element';
import { __, _n, sprintf, toHtml, toPlain, sectionBySlug, boot } from './core.js';
import { Button, Dialog, Notice, Text, Toggle } from './ui.jsx';
import { eachField } from './checkup.jsx';

const words = [ 'text', 'long' ];
const quote = ( t ) => t.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );

/* Tags, and facts such as {phone}, are no words. */
const pattern = ( find, { exact, whole } ) => new RegExp( whole ? `(?<![\\p{L}\\p{M}\\p{N}])${ quote( find ) }(?![\\p{L}\\p{M}\\p{N}])` : quote( find ), exact ? 'gu' : 'giu' );
const swap = ( value, find, put, how, html = true ) => {
	const what = pattern( html ? toHtml( find ) : find, how );
	let count = 0;
	const next = value.split( html ? /(<[^>]+>|\{[a-z_]+\})/ : /(\{[a-z_]+\})/ ).map( ( part, i ) => ( i % 2 ? part : part.replace( what, ( was ) => {
		count++;
		// "Home" becomes "House", also when "house" was typed.
		const own = ! how.exact && /^\p{Lu}/u.test( was ) && ! /^\p{Lu}/u.test( find ) ? put.charAt( 0 ).toUpperCase() + put.slice( 1 ) : put;
		return html ? toHtml( own ) : own;
	} ) ) ).join( '' );
	return { next, count };
};

/* Every place with a text. set() writes into the document that was walked through. */
const spots = ( doc ) => {
	const list = [];
	eachField( doc, ( { field, value, data, name, item, page } ) => words.includes( field.type ) && typeof value === 'string' && value && list.push( {
		key: item.id + name, page, item, value, html: true,
		where: page ? page.title : { header: __( 'Header', 'mantrabrain-starter-sites' ), footer: __( 'Footer', 'mantrabrain-starter-sites' ) }[ item.id ] || __( 'Announcement', 'mantrabrain-starter-sites' ),
		label: sectionBySlug[ item.section ]?.title,
		set: ( v ) => {
			data[ name ] = v;
			item.sample = false;
		},
	} ) );
	Object.entries( doc.facts ).forEach( ( [ name, value ] ) => typeof value === 'string' && value && ! ( name === 'hours' && doc.facts.opening ) && boot.fact_labels[ name ] && list.push( { key: 'f' + name, value, where: __( 'Facts', 'mantrabrain-starter-sites' ), label: boot.fact_labels[ name ], set: ( v ) => {
		doc.facts[ name ] = v;
	} } ) );
	doc.pages.forEach( ( page ) => {
		list.push( { key: 't' + page.id, page, value: page.title, where: page.title, label: __( 'Name in the menu', 'mantrabrain-starter-sites' ), set: ( v ) => {
			page.title = v;
		} } );
		[ [ 'title', __( 'Title in search results', 'mantrabrain-starter-sites' ) ], [ 'description', __( 'Description in search results', 'mantrabrain-starter-sites' ) ] ].forEach( ( [ k, label ] ) => page.seo[ k ] && list.push( { key: k + page.id, page, value: page.seo[ k ], where: page.title, label, set: ( v ) => {
			page.seo[ k ] = v;
		} } ) );
	} );
	return list;
};

/* The place in its sentence, with the words marked. */
const Around = ( { text, find, how } ) => {
	const at = text.search( pattern( find, how ) );
	if ( at < 0 ) {
		return text.slice( 0, 90 );
	}
	const from = Math.max( 0, at - 36 );
	return <>{ from > 0 && '…' }{ text.slice( from, at ) }<mark>{ text.slice( at, at + find.length ) }</mark>{ text.slice( at + find.length, at + find.length + 60 ) }</>;
};

export const FindDialog = ( { doc, onClose, change, show } ) => {
	const [ find, setFind ] = useState( '' );
	const [ put, setPut ] = useState( '' );
	const [ exact, setExact ] = useState( false );
	const [ whole, setWhole ] = useState( false );
	const how = { exact, whole };
	const [ done, setDone ] = useState( 0 );
	const hits = useMemo( () => ( find.trim() ? spots( doc ).map( ( s ) => ( { ...s, count: swap( s.value, find, '', how, s.html ).count } ) ).filter( ( s ) => s.count ) : [] ), [ doc, find, exact, whole ] );
	const total = hits.reduce( ( n, x ) => n + x.count, 0 );
	const run = () => {
		change( ( d ) => spots( d ).forEach( ( s ) => {
			const { next, count } = swap( s.value, find, put, how, s.html );
			count && s.set( next );
		} ), hits );
		setDone( total );
	};
	return <Dialog title={ __( 'Find and replace', 'mantrabrain-starter-sites' ) } onClose={ onClose } className="is-find" footer={ <Button kind="primary" icon="replace" disabled={ ! total || find === put } onClick={ run }>{ total ? sprintf( /* translators: %d: number */ _n( 'Replace %d place', 'Replace all %d places', total, 'mantrabrain-starter-sites' ), total ) : __( 'Replace', 'mantrabrain-starter-sites' ) }</Button> }>
		<div className="mantrio-two">
			<Text label={ __( 'Find on all pages', 'mantrabrain-starter-sites' ) } value={ find } autoFocus onChange={ ( v ) => {
				setFind( v );
				setDone( 0 );
			} } />
			<Text label={ __( 'Put in its place', 'mantrabrain-starter-sites' ) } value={ put } onChange={ setPut } />
		</div>
		<Toggle label={ __( 'Only whole words', 'mantrabrain-starter-sites' ) } checked={ whole } onChange={ setWhole } />
		<Toggle label={ __( 'Only with the same capital letters', 'mantrabrain-starter-sites' ) } checked={ exact } onChange={ setExact } />
		{ done > 0 && <Notice kind="success">{ sprintf( /* translators: %d: number */ _n( '%d place is changed. Undo in the studio brings it back.', '%d places are changed. Undo in the studio brings them back.', done, 'mantrabrain-starter-sites' ), done ) }</Notice> }
		{ find.trim() && ! hits.length && ! done && <p className="mantrio-muted">{ __( 'These words stand nowhere on this website.', 'mantrabrain-starter-sites' ) }</p> }
		{ hits.length > 0 && <ul className="mantrio-hits" aria-label={ __( 'Where it stands', 'mantrabrain-starter-sites' ) }>{ hits.slice( 0, 100 ).map( ( hit, i ) => <li key={ hit.key + i }><button type="button" onClick={ () => show( hit ) }><small>{ hit.where } › { hit.label }</small><span><Around text={ ( hit.html ? toPlain( hit.value ) : hit.value ).replace( /\s+/g, ' ' ) } find={ find } how={ how } /></span></button></li> ) }</ul> }
	</Dialog>;
};
