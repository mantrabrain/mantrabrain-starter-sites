/* What makes a finished website better: found by search engines, usable for everybody. Nothing here has to be done. */
import { useState, useEffect, useMemo } from '@wordpress/element';
import { __, _n, sprintf, boot, api, sectionBySlug, toPlain } from './core.js';
import { Button, Dialog, Icon, Notice, Spinner, Text, toast } from './ui.jsx';
import { isShown } from './formfields.jsx';
import { weakColors } from './colors.js';
import { allFrames, placeOfPart } from './parts.jsx';
import { saidFacts } from './hours.jsx';
import { placeIn } from './library.jsx';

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
	const facts = saidFacts( doc );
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

/* Languages of the website and its pages in which visitors would read some words in English. */
const unheard = ( doc ) => {
	const { rows, by } = boot.languages;
	const tags = by ? [] : [ doc.language, ...doc.pages.map( ( p ) => p.language ) ].filter( Boolean );
	return [ ...new Set( tags ) ].map( ( tag ) => {
		const row = rows.find( ( r ) => r[ 0 ] === tag ) || rows.find( ( r ) => r[ 0 ] === tag.split( '-' )[ 0 ] ) || [ tag, tag, false, false ];
		return { tag, name: row[ 1 ], installed: row[ 2 ], heard: row[ 3 ] };
	} ).filter( ( x ) => ! x.heard );
};

export const useTips = ( doc, { change, openPage, facts, look, photos, reload } ) => {
	const [ , again ] = useState( 0 );

	const found = useMemo( () => {
		const used = new Set();
		const linked = new Set();
		eachField( doc, ( { field, value, page } ) => {
			if ( field.type === 'photo' && typeof value === 'number' && value > 0 ) {
				used.add( value );
			}
			const to = field.type === 'url' && /^page:([^#]+)/.exec( value || '' );
			const target = to ? doc.pages.find( ( p ) => p.id === to[ 1 ] || p.slug === to[ 1 ] ) : field.type === 'url' && placeIn( doc, value )?.page;
			target && target !== page && linked.add( target.id );
		} );
		/* Whoever hears only the links of a page cannot tell two with one name apart. */
		const alike = doc.pages.map( ( page ) => {
			const by = {};
			eachField( { ...doc, pages: [ page ], header: null, footer: null, parts: [], announce: null }, ( { field, value, data, name } ) => {
				const text = field.type === 'url' && value && toPlain( data[ name.replace( '_url', '' ) ] || ( name === 'url' && data.button ) || '' ).trim();
				if ( text ) {
					( by[ text ] = by[ text ] || new Set() ).add( value );
				}
			} );
			const found = Object.entries( by ).find( ( [ , to ] ) => to.size > 1 );
			return found && { page, text: found[ 0 ] };
		} ).filter( Boolean );
		const titles = {};
		doc.pages.forEach( ( p ) => {
			const t = ( p.seo.title || p.title ).trim().toLowerCase();
			titles[ t ] = [ ...( titles[ t ] || [] ), p ];
		} );
		return {
			photos: [ ...used ].sort( ( a, b ) => a - b ),
			silent: doc.pages.filter( ( p ) => p.sections.length && ! p.seo.description.trim() ).map( ( p ) => ( { ...p, idea: describe( doc, p ) } ) ),
			alike,
			long: doc.pages.filter( ( p ) => p.seo.title.length > MOST.title || p.seo.description.length > MOST.text ),
			same: Object.values( titles ).filter( ( l ) => l.length > 1 ),
			lost: doc.scope === 'site' ? doc.pages.filter( ( p ) => ! p.home && ! p.menu && ! linked.has( p.id ) ) : [],
			// The list above already asks for a phone number that stands somewhere.
			mute: ! /\{(phone|email)\}/.test( JSON.stringify( doc.pages ) ) && ! doc.facts.phone && ! doc.facts.email && ! doc.pages.some( ( p ) => p.sections.some( ( s ) => sectionBySlug[ s.section ]?.category === 'forms' || s.section === 'contact-form' ) ),
			asks: doc.pages.some( ( p ) => p.sections.some( ( s ) => sectionBySlug[ s.section ]?.category === 'forms' || s.section === 'contact-form' ) ),
			weak: weakColors( doc.styles.colors ).length > 0,
		};
	}, [ doc ] );
	const bare = useAlts( found.photos );
	const ready = found.silent.filter( ( p ) => p.idea );
	const dumb = found.silent.filter( ( p ) => ! p.idea );
	return [
		boot.unseen && { key: 'unseen', about: 'seo', icon: 'eye-off', text: __( 'WordPress asks search engines to stay away from this whole site. Change it under Settings, Reading.', 'mantrabrain-starter-sites' ), run: () => window.open( boot.urls.reading, '_blank' ) },
		doc.pages.some( ( p ) => p.home && p.seo.hide ) && { key: 'homehide', about: 'seo', icon: 'eye-off', text: __( 'The front page is kept out of search results. Then hardly anybody finds the website.', 'mantrabrain-starter-sites' ), run: () => openPage( doc.pages.find( ( p ) => p.home ).id ), fix: [ __( 'Show it again', 'mantrabrain-starter-sites' ), () => {
			change( ( d ) => {
				d.pages.find( ( p ) => p.home ).seo.hide = false;
			} );
			return __( 'Search engines may show the front page.', 'mantrabrain-starter-sites' );
		} ] },
		...unheard( doc ).map( ( { tag, name, installed } ) => ( { key: 'w' + tag, about: 'access', icon: 'languages', text: installed
			? sprintf( /* translators: %s: name of a language */ __( 'Mantrio does not speak %s yet. Visitors read some small words in English, such as "Closed" and "(optional)".', 'mantrabrain-starter-sites' ), name )
			: sprintf( /* translators: %s: name of a language */ __( 'Your WordPress does not have %s yet. Visitors read some small words in English, such as the names of the days. To change that, choose the language once in Settings > General and save, then go back to your own.', 'mantrabrain-starter-sites' ), name ), run: installed ? facts : () => window.open( boot.urls.admin + 'options-general.php', '_blank' ), act: ! installed && boot.languages.may && [ __( 'Install the language', 'mantrabrain-starter-sites' ), async () => {
			await api( 'POST', '/language', { language: tag } );
			const row = boot.languages.rows.find( ( r ) => r[ 0 ] === tag );
			if ( row ) {
				row[ 2 ] = true;
			} else {
				boot.languages.rows.push( [ tag, name, true, false ] );
			}
			again( ( n ) => n + 1 );
			reload();
			return __( 'The language is installed. The one of your WordPress stays as it is.', 'mantrabrain-starter-sites' );
		} ] } ) ),
		found.mute && { key: 'mute', about: 'access', icon: 'phone', text: __( 'Nobody can reach you: give a phone number or an email, or add a form', 'mantrabrain-starter-sites' ), run: facts },
		found.asks && ! boot.privacy && { key: 'privacy', about: 'access', icon: 'shield-check', text: __( 'Your form asks for personal data. Say in a privacy page what happens with it: Settings, Privacy.', 'mantrabrain-starter-sites' ), run: () => window.open( boot.urls.reading.replace( 'options-reading.php', 'options-privacy.php' ), '_blank' ) },
		found.weak && { key: 'weak', about: 'access', icon: 'palette', text: __( 'Some words are hard to read in these colours', 'mantrabrain-starter-sites' ), run: look },
		bare.length > 0 && { key: 'alt', about: 'access', icon: 'image', text: sprintf( /* translators: %d: number */ _n( 'Describe %d photo for people who cannot see it, and for search engines', 'Describe %d photos for people who cannot see them, and for search engines', bare.length, 'mantrabrain-starter-sites' ), bare.length ), run: () => photos( bare ) },
		...found.alike.map( ( { page, text } ) => ( { key: 'a' + page.id, about: 'access', icon: 'link', text: sprintf( /* translators: 1: text of links, 2: title of a page */ __( 'Several links are called "%1$s" on "%2$s" but lead to different places. Say where each one goes.', 'mantrabrain-starter-sites' ), text, page.title ), run: () => openPage( page.id ) } ) ),
		ready.length > 0 && { key: 'silent', about: 'seo', icon: 'search', text: sprintf( /* translators: %s: titles of pages */ __( 'Search results have no description of: %s', 'mantrabrain-starter-sites' ), names( ready ) ), run: () => openPage( ready[ 0 ].id ), fix: [ __( 'Take it from the page', 'mantrabrain-starter-sites' ), () => {
			change( ( d ) => ready.forEach( ( p ) => {
				d.pages.find( ( x ) => x.id === p.id ).seo.description = p.idea;
			} ) );
			return sprintf( /* translators: %d: number */ _n( '%d description is written. Look at it under the settings of the page.', '%d descriptions are written. Look at them under the settings of the pages.', ready.length, 'mantrabrain-starter-sites' ), ready.length );
		} ] },
		...dumb.map( ( p ) => ( { key: 'd' + p.id, about: 'seo', icon: 'search', text: sprintf( /* translators: %s: title of a page */ __( 'Write what search results say about "%s"', 'mantrabrain-starter-sites' ), p.title ), run: () => openPage( p.id ) } ) ),
		...found.long.map( ( p ) => ( { key: 'l' + p.id, about: 'seo', icon: 'search', text: sprintf( /* translators: %s: title of a page */ __( 'Search results cut off the title or description of "%s"', 'mantrabrain-starter-sites' ), p.title ), run: () => openPage( p.id ) } ) ),
		...found.same.map( ( l ) => ( { key: 't' + l[ 0 ].id, about: 'seo', icon: 'files', text: sprintf( /* translators: %s: title */ __( 'More than one page is called "%s"', 'mantrabrain-starter-sites' ), l[ 0 ].seo.title || l[ 0 ].title ), run: () => openPage( l[ 1 ].id ) } ) ),
		...found.lost.map( ( p ) => ( { key: 'u' + p.id, about: 'seo', icon: 'link', text: sprintf( /* translators: %s: title of a page */ __( 'No menu and no button leads to "%s"', 'mantrabrain-starter-sites' ), p.title ), run: () => openPage( p.id ), fix: [ __( 'Put it in the menu', 'mantrabrain-starter-sites' ), () => {
			change( ( d ) => {
				d.pages.find( ( x ) => x.id === p.id ).menu = true;
			} );
			return __( 'It is in the menu now.', 'mantrabrain-starter-sites' );
		} ] } ) ),
	].filter( Boolean );
};

/* Something that takes a moment and cannot be undone here. */
const Act = ( { act: [ label, run ] } ) => {
	const [ busy, setBusy ] = useState( false );
	return <Button small icon="download" busy={ busy } onClick={ async () => {
		setBusy( true );
		try {
			toast( await run() );
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
		}
		setBusy( false );
	} }>{ label }</Button>;
};

const Topic = ( { title, icon, rows, undo, done } ) => <section>
	<h4><Icon name={ icon } size={ 17 } /><span>{ title }</span>{ rows.length ? <b>{ rows.length }</b> : <Icon name="circle-check" size={ 17 } /> }</h4>
	{ rows.length > 0 && <ul className="mantrio-left">{ rows.map( ( r ) => <li key={ r.key }>
		<button type="button" onClick={ r.run }><Icon name={ r.icon } size={ 16 } /><span>{ r.text }</span><Icon name="chevron-right" size={ 15 } /></button>
		{ r.fix && <Button small icon="wand-sparkles" onClick={ () => toast( r.fix[ 1 ](), { about: 'step', action: { label: __( 'Undo', 'mantrabrain-starter-sites' ), run: undo } } ) }>{ r.fix[ 0 ] }</Button> }
		{ r.act && <Act act={ r.act } /> }
	</li> ) }</ul> }
	<details><summary>{ __( 'What Mantrio does by itself', 'mantrabrain-starter-sites' ) }</summary><ul>{ done.map( ( text ) => <li key={ text }><Icon name="check" size={ 15 } /><span>{ text }</span></li> ) }</ul></details>
</section>;

export const Tips = ( { rows, undo } ) => <div className="mantrio-tips">
	<h3>{ __( 'Make it even better', 'mantrabrain-starter-sites' ) }</h3>
	<Topic title={ __( 'Found by search engines', 'mantrabrain-starter-sites' ) } icon="search" rows={ rows.filter( ( r ) => r.about === 'seo' ) } undo={ undo } done={ boot.seo_plugin ? [
		__( 'Titles and descriptions go to your SEO plugin, which writes the rest', 'mantrabrain-starter-sites' ),
		__( 'One main heading on each page, and the others in order', 'mantrabrain-starter-sites' ),
		__( 'Small photos, own fonts and hardly any script, so that pages open fast', 'mantrabrain-starter-sites' ),
	] : [
		__( 'Title, description and picture for search results, networks and messengers', 'mantrabrain-starter-sites' ),
		__( 'Data about your business, each page and the way to it, for search engines', 'mantrabrain-starter-sites' ),
		__( 'One main heading on each page, and the others in order', 'mantrabrain-starter-sites' ),
		__( 'Pages you hide stay out of the sitemap of WordPress', 'mantrabrain-starter-sites' ),
		__( 'Small photos, own fonts and hardly any script, so that pages open fast', 'mantrabrain-starter-sites' ),
	] } />
	<Topic title={ __( 'Usable for everybody', 'mantrabrain-starter-sites' ) } icon="users" rows={ rows.filter( ( r ) => r.about === 'access' ) } undo={ undo } done={ [
		__( 'Everything works with the keyboard, with a visible frame around the place', 'mantrabrain-starter-sites' ),
		__( 'A link to skip the menu, and names for all parts of the page', 'mantrabrain-starter-sites' ),
		__( 'Forms say what is missing, next to the field and aloud', 'mantrabrain-starter-sites' ),
		__( 'No movement for people who have switched it off', 'mantrabrain-starter-sites' ),
		__( 'Icons and buttons stay visible with the high contrast of Windows', 'mantrabrain-starter-sites' ),
	] } />
</div>;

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
	return <Dialog title={ __( 'Describe your photos', 'mantrabrain-starter-sites' ) } onClose={ onClose } footer={ <Button kind="primary" busy={ state.busy } disabled={ ! Object.values( texts ).some( ( t ) => t.trim() ) } onClick={ save }>{ __( 'Save', 'mantrabrain-starter-sites' ) }</Button> }>
		<p>{ __( 'Say in a few words what can be seen, as you would on the phone. Screen readers read it aloud, and search engines find the photo by it.', 'mantrabrain-starter-sites' ) }</p>
		{ ids.map( ( id ) => <div className="mantrio-alt" key={ id }>{ alts[ id ]?.url ? <img src={ alts[ id ].url } alt="" /> : <Spinner /> }<Text label={ __( 'What can be seen?', 'mantrabrain-starter-sites' ) } value={ texts[ id ] || '' } maxLength={ 200 } onChange={ ( v ) => setTexts( { ...texts, [ id ]: v } ) } /></div> ) }
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
	</Dialog>;
};
