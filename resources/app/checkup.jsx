/* What makes a finished website better: found by search engines, usable for everybody. Nothing here has to be done. */
import { useState, useEffect, useMemo } from '@wordpress/element';
import { __, _n, sprintf, api, sectionBySlug, toPlain } from './core.js';
import { Button, Dialog, Icon, Notice, Spinner, Text, toast } from './ui.jsx';
import { isShown } from './formfields.jsx';
import { weakColors } from './colors.js';
import { allFrames, placeOfPart } from './parts.jsx';

const MOST = { title: 60, text: 160 };

/* Walks through every field of every section, with header, footer and announcement. */
export const eachField = ( doc, fn ) => {
	const walk = ( fields, data, where, path = '' ) => Object.entries( fields || {} ).forEach( ( [ name, field ] ) => {
		if ( ! data || data[ name ] === undefined || ! isShown( field, data ) ) {
			return;
		}
		if ( field.type === 'items' ) {
			( data[ name ] || [] ).forEach( ( x, i ) => walk( field.fields, x, where, `${ path }${ name }.${ i }.` ) );
		} else {
			fn( { ...where, field, data, name, path: path + name, value: data[ name ] } );
		}
	} );
	const one = ( item, page ) => item && walk( sectionBySlug[ item.section ]?.fields, item.data, { item, page } );
	doc.pages.forEach( ( page ) => page.sections.forEach( ( item ) => one( item, page ) ) );
	allFrames( doc ).forEach( ( item ) => one( item, item.key ? placeOfPart( item ) : null ) );
	one( doc.announce, null );
};

/* Photos of the media library know their description; the ones of the plugin have one. */
const alts = {};
const useAlts = ( ids ) => {
	const [ , set ] = useState( 0 );
	useEffect( () => {
		const ask = ids.filter( ( id ) => ! alts[ id ] );
		if ( ! ask.length ) {
			return;
		}
		let on = true;
		ask.forEach( ( id ) => {
			alts[ id ] = { busy: true };
		} );
		for ( let i = 0; i < ask.length; i += 100 ) {
			const part = ask.slice( i, i + 100 );
			api( 'GET', '', undefined, { path: `/wp/v2/media?per_page=100&_fields=id,alt_text,source_url,media_details&include=${ part.join( ',' ) }` } ).then( ( list ) => {
				part.forEach( ( id ) => {
					const x = list.find( ( m ) => m.id === id );
					alts[ id ] = x ? { alt: x.alt_text, url: x.media_details?.sizes?.medium?.source_url || x.source_url } : { gone: true };
				} );
				on && set( ( n ) => n + 1 );
			} ).catch( () => part.forEach( ( id ) => delete alts[ id ] ) );
		}
		return () => {
			on = false;
		};
	}, [ ids.join() ] );
	return ids.filter( ( id ) => alts[ id ] && ! alts[ id ].busy && ! alts[ id ].gone && ! alts[ id ].alt.trim() );
};

/* A few sentences of the page itself, as long as search results show them. */
const describe = ( doc, page ) => {
	const facts = { ...doc.facts, name: doc.facts.name || doc.title };
	let text = '';
	page.sections.filter( ( s ) => ! s.sample ).forEach( ( s ) => {
		const own = toPlain( s.data.text || '' ).replace( /\{([a-z]+)\}/g, ( m, k ) => facts[ k ] || '' ).replace( /\s+/g, ' ' ).trim();
		if ( own.length > 20 && text.length < 80 ) {
			text = ( text + ' ' + own ).trim();
		}
	} );
	if ( text.length <= MOST.text - 5 ) {
		return text;
	}
	const cut = text.slice( 0, MOST.text - 5 );
	const end = Math.max( cut.lastIndexOf( '. ' ), cut.lastIndexOf( '? ' ), cut.lastIndexOf( '! ' ) );
	return end > 70 ? cut.slice( 0, end + 1 ) : cut.slice( 0, cut.lastIndexOf( ' ' ) ).replace( /[,;:–-]$/, '' ) + '…';
};

const names = ( list ) => list.map( ( p ) => p.title ).join( ', ' );

export const useTips = ( doc, { change, openPage, facts, look, photos } ) => {
	const found = useMemo( () => {
		const used = new Set();
		const linked = new Set();
		eachField( doc, ( { field, value, page } ) => {
			if ( field.type === 'photo' && typeof value === 'number' && value > 0 ) {
				used.add( value );
			}
			const to = field.type === 'url' && /^page:([^#]+)/.exec( value || '' );
			const target = to && doc.pages.find( ( p ) => p.id === to[ 1 ] || p.slug === to[ 1 ] );
			target && target !== page && linked.add( target.id );
		} );
		const titles = {};
		doc.pages.forEach( ( p ) => {
			const t = ( p.seo.title || p.title ).trim().toLowerCase();
			titles[ t ] = [ ...( titles[ t ] || [] ), p ];
		} );
		return {
			photos: [ ...used ].sort( ( a, b ) => a - b ),
			silent: doc.pages.filter( ( p ) => p.sections.length && ! p.seo.description.trim() ).map( ( p ) => ( { ...p, idea: describe( doc, p ) } ) ),
			long: doc.pages.filter( ( p ) => p.seo.title.length > MOST.title || p.seo.description.length > MOST.text ),
			same: Object.values( titles ).filter( ( l ) => l.length > 1 ),
			lost: doc.scope === 'site' ? doc.pages.filter( ( p ) => ! p.home && ! p.menu && ! linked.has( p.id ) ) : [],
			// The list above already asks for a phone number that stands somewhere.
			mute: ! /\{(phone|email)\}/.test( JSON.stringify( doc.pages ) ) && ! doc.facts.phone && ! doc.facts.email && ! doc.pages.some( ( p ) => p.sections.some( ( s ) => sectionBySlug[ s.section ]?.category === 'forms' || s.section === 'contact-form' ) ),
			weak: weakColors( doc.styles.colors ).length > 0,
		};
	}, [ doc ] );
	const bare = useAlts( found.photos );
	const ready = found.silent.filter( ( p ) => p.idea );
	const dumb = found.silent.filter( ( p ) => ! p.idea );
	return [
		found.mute && { key: 'mute', icon: 'phone', text: __( 'Nobody can reach you: give a phone number or an email, or add a form', 'blocklify-ai' ), run: facts },
		found.weak && { key: 'weak', icon: 'palette', text: __( 'Some words are hard to read in these colours', 'blocklify-ai' ), run: look },
		bare.length > 0 && { key: 'alt', icon: 'image', text: sprintf( /* translators: %d: number */ _n( 'Describe %d photo for people who cannot see it, and for search engines', 'Describe %d photos for people who cannot see them, and for search engines', bare.length, 'blocklify-ai' ), bare.length ), run: () => photos( bare ) },
		ready.length > 0 && { key: 'silent', icon: 'search', text: sprintf( /* translators: %s: titles of pages */ __( 'Search results have no description of: %s', 'blocklify-ai' ), names( ready ) ), run: () => openPage( ready[ 0 ].id ), fix: [ __( 'Take it from the page', 'blocklify-ai' ), () => {
			change( ( d ) => ready.forEach( ( p ) => {
				d.pages.find( ( x ) => x.id === p.id ).seo.description = p.idea;
			} ) );
			return sprintf( /* translators: %d: number */ _n( '%d description is written. Look at it under the settings of the page.', '%d descriptions are written. Look at them under the settings of the pages.', ready.length, 'blocklify-ai' ), ready.length );
		} ] },
		...dumb.map( ( p ) => ( { key: 'd' + p.id, icon: 'search', text: sprintf( /* translators: %s: title of a page */ __( 'Write what search results say about "%s"', 'blocklify-ai' ), p.title ), run: () => openPage( p.id ) } ) ),
		...found.long.map( ( p ) => ( { key: 'l' + p.id, icon: 'search', text: sprintf( /* translators: %s: title of a page */ __( 'Search results cut off the title or description of "%s"', 'blocklify-ai' ), p.title ), run: () => openPage( p.id ) } ) ),
		...found.same.map( ( l ) => ( { key: 't' + l[ 0 ].id, icon: 'files', text: sprintf( /* translators: %s: title */ __( 'More than one page is called "%s"', 'blocklify-ai' ), l[ 0 ].seo.title || l[ 0 ].title ), run: () => openPage( l[ 1 ].id ) } ) ),
		...found.lost.map( ( p ) => ( { key: 'u' + p.id, icon: 'link', text: sprintf( /* translators: %s: title of a page */ __( 'No menu and no button leads to "%s"', 'blocklify-ai' ), p.title ), run: () => openPage( p.id ), fix: [ __( 'Put it in the menu', 'blocklify-ai' ), () => {
			change( ( d ) => {
				d.pages.find( ( x ) => x.id === p.id ).menu = true;
			} );
			return __( 'It is in the menu now.', 'blocklify-ai' );
		} ] } ) ),
	].filter( Boolean );
};

export const Tips = ( { rows, undo } ) => <section className="bk-tips">
	<h3>{ __( 'Make it even better', 'blocklify-ai' ) }</h3>
	{ rows.length ? <ul className="bk-left">{ rows.map( ( r ) => <li key={ r.key }>
		<button type="button" onClick={ r.run }><Icon name={ r.icon } size={ 16 } /><span>{ r.text }</span><Icon name="chevron-right" size={ 15 } /></button>
		{ r.fix && <Button small icon="wand-sparkles" onClick={ () => toast( r.fix[ 1 ](), { action: { label: __( 'Undo', 'blocklify-ai' ), run: undo } } ) }>{ r.fix[ 0 ] }</Button> }
	</li> ) }</ul> : <p className="bk-tips__good"><Icon name="check" size={ 16 } />{ __( 'Search results, photos, links and colours are all in order.', 'blocklify-ai' ) }</p> }
</section>;

export const AltDialog = ( { ids, onClose, onDone } ) => {
	const [ texts, setTexts ] = useState( {} );
	const [ state, setState ] = useState( {} );
	const save = async () => {
		setState( { busy: true } );
		try {
			for ( const id of ids.filter( ( x ) => texts[ x ]?.trim() ) ) {
				await api( 'POST', '', { alt_text: texts[ id ].trim() }, { path: '/wp/v2/media/' + id } );
				alts[ id ] = { ...alts[ id ], alt: texts[ id ].trim() };
			}
			onDone();
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};
	return <Dialog title={ __( 'Describe your photos', 'blocklify-ai' ) } onClose={ onClose } footer={ <Button kind="primary" busy={ state.busy } disabled={ ! Object.values( texts ).some( ( t ) => t.trim() ) } onClick={ save }>{ __( 'Save', 'blocklify-ai' ) }</Button> }>
		<p>{ __( 'Say in a few words what can be seen, as you would on the phone. Screen readers read it aloud, and search engines find the photo by it.', 'blocklify-ai' ) }</p>
		{ ids.map( ( id ) => <div className="bk-alt" key={ id }>{ alts[ id ]?.url ? <img src={ alts[ id ].url } alt="" /> : <Spinner /> }<Text label={ __( 'What can be seen?', 'blocklify-ai' ) } value={ texts[ id ] || '' } maxLength={ 200 } onChange={ ( v ) => setTexts( { ...texts, [ id ]: v } ) } /></div> ) }
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
	</Dialog>;
};
