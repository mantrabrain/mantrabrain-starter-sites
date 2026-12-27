/* Data, requests and small helpers that every screen uses. */
import { useState, useEffect, useCallback, useRef } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import apiFetchModule from '@wordpress/api-fetch';

const apiFetch = apiFetchModule.default || apiFetchModule;

export const boot = window.blocklifyAi || {};

/* A tiny store: the parts of the start data that change while the app is open. */
const listeners = new Set();
export const store = {
	sites: boot.sites || [],
	history: boot.history || [],
	job: boot.job || null,
	ai: boot.ai || {},
	forms: boot.forms || { news: [], guard: {} },
	shop: boot.shop || { plugin: '' },
	partners: boot.partners || {},
	news: boot.news || { total: 0, topics: [], top: [] },
	lists: boot.lists || { lists: [], kinds: [] },
	settings: boot.settings || {},
	theme: boot.admin_theme || 'light',
	unread: boot.messages?.unread || 0,
};
export const update = ( part ) => {
	Object.assign( store, part );
	listeners.forEach( ( fn ) => fn( {} ) );
};
export const useStore = () => {
	const [ , set ] = useState( {} );
	useEffect( () => {
		listeners.add( set );
		return () => listeners.delete( set );
	}, [] );
	return store;
};

/* Requests. Errors always come back with a sentence for people. */
export const api = async ( method, path, data, options = {} ) => {
	try {
		return await apiFetch( { path: '/blocklify-ai/v1' + path, method, data, ...options } );
	} catch ( error ) {
		if ( error && error.name === 'AbortError' ) {
			throw error;
		}
		const code = error && error.code;
		const lost = ! error || code === 'fetch_error' || code === 'offline_error' || error instanceof TypeError;
		// Without a session WordPress knows nobody (401), or only the old key (403).
		const out = code === 'rest_cookie_invalid_nonce' || error?.data?.status === 401;
		const text = lost
			? __( 'The site did not answer. Check your connection and try again.', 'blocklify-ai' )
			: code === 'invalid_json'
				? __( 'The server stopped in the middle of the answer. Try again; if it happens again, the error log of the server says why.', 'blocklify-ai' )
				: out
					? __( 'You were signed out. Sign in again in another tab; this page can stay open.', 'blocklify-ai' )
					: error.message || __( 'Something went wrong. Try again.', 'blocklify-ai' );
		const nice = new Error( text );
		nice.code = code;
		nice.lost = lost || code === 'invalid_json';
		nice.out = out;
		nice.data = ( error && error.data ) || {};
		throw nice;
	}
};

export const refresh = async () => {
	const data = await api( 'GET', '/boot' );
	update( { sites: data.sites, history: data.history, job: data.job, ai: data.ai, settings: data.settings, lists: data.lists } );
};

/* Address of a screen: #/websites, #/studio/abc. */
export const go = ( route ) => {
	window.location.hash = '#/' + route;
};
export const useRoute = () => {
	// Without any address the menu entry says which screen it is. "#/" is Home.
	const read = () => ( window.location.hash ? window.location.hash.replace( /^#\/?/, '' ) : boot.route || '' );
	const [ route, set ] = useState( read );
	useEffect( () => {
		const on = () => {
			set( read() );
			window.scrollTo( 0, 0 );
		};
		window.addEventListener( 'hashchange', on );
		return () => window.removeEventListener( 'hashchange', on );
	}, [] );
	return route.split( '/' );
};

/* Address of the preview of a website inside the active theme. */
export const previewUrl = ( id, page = '' ) => {
	const url = new URL( boot.urls.preview );
	url.searchParams.set( 'blocklify_preview', id );
	url.searchParams.set( 'bk_page', page );
	url.searchParams.set( 'bk_nonce', boot.nonce );
	return url.toString();
};

export const useLatest = ( value ) => {
	const ref = useRef( value );
	ref.current = value;
	return ref;
};

export const useKey = ( test, fn ) => {
	const latest = useLatest( fn );
	useEffect( () => {
		const on = ( e ) => test( e ) && latest.current( e );
		document.addEventListener( 'keydown', on );
		return () => document.removeEventListener( 'keydown', on );
	}, [] );
};

export const useAsync = ( fn ) => {
	const [ state, set ] = useState( { busy: false, error: '' } );
	const alive = useRef( true );
	useEffect( () => {
		alive.current = true;
		return () => {
			alive.current = false;
		};
	}, [] );
	const run = useCallback( async ( ...args ) => {
		set( { busy: true, error: '' } );
		try {
			const result = await fn( ...args );
			alive.current && set( { busy: false, error: '' } );
			return result;
		} catch ( e ) {
			alive.current && set( { busy: false, error: e.message } );
			return undefined;
		}
	}, [ fn ] );
	return [ run, state, ( error ) => set( { busy: false, error } ) ];
};

export const uid = () => Math.random().toString( 36 ).slice( 2, 10 ).padEnd( 8, '0' );
export const clone = ( value ) => JSON.parse( JSON.stringify( value ) );
export const sectionBySlug = Object.fromEntries( ( boot.sections || [] ).map( ( s ) => [ s.slug, s ] ) );
export const photoByName = Object.fromEntries( ( boot.photos || [] ).map( ( p ) => [ p.name, p ] ) );
export const studioSections = ( boot.sections || [] ).filter( ( s ) => ! s.site_editor && ! s.frame );

/* Sections with the same purpose: the layouts a section can change to. */
export const kinOf = ( slug ) => ( boot.sections || [] ).filter( ( s ) => ! s.site_editor && s.category === sectionBySlug[ slug ]?.category );

/* The entry a field belongs to: items.2.points.0 is a line of the entry items.2. */
export const entryOf = ( slug, path ) => {
	const keys = path.split( '.' );
	let fields = sectionBySlug[ slug ]?.fields;
	let entry = '';
	for ( let i = 0; i < keys.length - 1 && fields?.[ keys[ i ] ]?.type === 'items'; i += 2 ) {
		entry = keys.slice( 0, i + 2 ).join( '.' );
		fields = fields[ keys[ i ] ].fields;
	}
	return entry;
};

/* Texts are stored as simple HTML; forms show plain lines. */
export const toPlain = ( html ) => {
	const box = document.createElement( 'template' );
	box.innerHTML = String( html || '' ).replace( /<br\s*\/?>/g, '\n' );
	return box.content.textContent;
};

/* Facts in the middle of a sentence: "Fill in: phone number, address". */
export const factNames = {
	name: __( 'name', 'blocklify-ai' ),
	tagline: __( 'what you do', 'blocklify-ai' ),
	phone: __( 'phone number', 'blocklify-ai' ),
	email: __( 'email', 'blocklify-ai' ),
	address: __( 'address', 'blocklify-ai' ),
	hours: __( 'opening hours', 'blocklify-ai' ),
	shop: __( 'address of the shop page', 'blocklify-ai' ),
};
export const factList = ( facts ) => facts.map( ( f ) => factNames[ f ] || f ).join( ', ' );

/* The facts of the website that is open, for titles such as "The people behind {name}". */
let known = {};
export const knowFacts = ( facts ) => {
	known = facts;
};

/* What a section is called in lists: by its title, or by the first title in its boxes. */
export const titleOf = ( item ) => {
	const pieces = ( item.data.boxes || [] ).flatMap( ( b ) => b.pieces || [] );
	const words = item.data.title || pieces.find( ( p ) => p.kind === 'title' && p.text )?.text || pieces.find( ( p ) => p.text )?.text || '';
	const line = toPlain( words ).replace( /\{([a-z]+)\}/g, ( m, f ) => known[ f ] || ( factNames[ f ] ? '…' : m ) ).trim().split( '\n' )[ 0 ];
	return ( line.length > 60 ? line.slice( 0, 58 ).trim() + ' …' : line ) || sectionBySlug[ item.section ]?.title || item.section;
};
export const toHtml = ( text ) => String( text || '' ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /\r?\n/g, '<br>' );

export const ago = ( time ) => {
	const s = Math.max( 0, Date.now() / 1000 - time );
	if ( s < 60 ) {
		return __( 'just now', 'blocklify-ai' );
	}
	const format = new Intl.RelativeTimeFormat( document.documentElement.lang || 'en', { numeric: 'auto' } );
	const [ value, unit ] = s < 3600 ? [ s / 60, 'minute' ] : s < 86400 ? [ s / 3600, 'hour' ] : s < 2592000 ? [ s / 86400, 'day' ] : s < 31536000 ? [ s / 2592000, 'month' ] : [ s / 31536000, 'year' ];
	return format.format( -Math.round( value ), unit );
};

export const typeNames = {
	business: __( 'Business', 'blocklify-ai' ),
	store: __( 'Shop', 'blocklify-ai' ),
	restaurant: __( 'Food', 'blocklify-ai' ),
	wellness: __( 'Wellness', 'blocklify-ai' ),
	portfolio: __( 'Portfolio', 'blocklify-ai' ),
	trades: __( 'Trades', 'blocklify-ai' ),
	education: __( 'Education', 'blocklify-ai' ),
	travel: __( 'Travel', 'blocklify-ai' ),
	health: __( 'Health', 'blocklify-ai' ),
	event: __( 'Events', 'blocklify-ai' ),
	community: __( 'Community', 'blocklify-ai' ),
	magazine: __( 'News and magazine', 'blocklify-ai' ),
	listing: __( 'Listings', 'blocklify-ai' ),
	landing: __( 'Landing page', 'blocklify-ai' ),
	blog: __( 'Blog', 'blocklify-ai' ),
};

export { __, _n, sprintf };
