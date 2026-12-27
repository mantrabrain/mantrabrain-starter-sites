/* The studio: the whole website in one place, edited on the real page. */
import { useState, useEffect, useRef, useCallback, useMemo, createContext, useContext } from '@wordpress/element';
import { __, _n, sprintf, boot, api, update, store, useStore, go, ago, previewUrl, clone, kinOf, uid, sectionBySlug, studioSections, entryOf, toPlain, toHtml, useKey, useLatest, titleOf, knowFacts, factList } from './core.js';
import { Button, Empty, Icon, Notice, Spinner, Text, Select, Toggle, Choice, Range, Dialog, Confirm, PhotoPicker, usePhoto, pickMany, toast, cx, Menu, PointMenu, Badge } from './ui.jsx';
import { Looks, FactFields, FontFaces } from './create.jsx';
import { Canvas, Mirror } from './canvas.js';
import { JobDialog, startJob } from './job.jsx';
import { Assistant } from './assistant.jsx';
import { ShopPanel } from './shop.jsx';
import { saleNotes, PartnerPanel, PickField, partnerWords, partnerKinds, usePartners, partnerPlaces, emptyPartners } from './partners.jsx';
import { ArticlesRow, NewsBar, EntryBar, EntryField, EntryContext, TermField, useNews, hasNews } from './news.jsx';
import { ListsPanel, ListField, ListPick, LaunchLists, usesLists, firstList, isGone } from './lists.jsx';
import { IconField } from './icons.jsx';
import { KindDialog, kindIcons, newPiece, blank, listAt, withSpans } from './pieces.jsx';
import { isShown, isOwn, OwnField, Group, FormStarts, AnnounceDialog, AnnounceNote } from './formfields.jsx';
import { Screen, SectionDesign, PartDesign, LookMore, OwnColors, OwnFonts, Fold, roles } from './design.jsx';
import { weakColors } from './colors.js';
import { MenuEditor, menuRows } from './menu.jsx';
import { here, isFrame, partOf, framesHere, allFrames, seen, placeOfPart, PartBar, PartSelect, PartsDialog } from './parts.jsx';
import { KeepDialog, KeptList, renameAnchor, places, placeOf, leadsNowhere, unpack } from './library.jsx';
import { Versions } from './history.jsx';
import { Palette, Shortcuts, chord } from './palette.jsx';
import { useShare, ShareDialog, Notes } from './share.jsx';
import { useTips, Tips, AltDialog } from './checkup.jsx';
import { FindDialog } from './find.jsx';
import { noticeWords, wordsOf } from './words.js';
import { follow, twinCopy, TwinBar, TwinList, TwinsDialog, hasTwins } from './twins.jsx';
import { whenWords } from './when.jsx';
import { makeActions, restored } from './actions.jsx';

const getAt = ( data, path ) => path.split( '.' ).reduce( ( v, k ) => ( v === undefined || v === null ? undefined : v[ k ] ), data );
const setAt = ( data, path, value ) => {
	const keys = path.split( '.' );
	const last = keys.pop();
	const box = keys.reduce( ( v, k ) => v[ k ], data );
	if ( typeof box === 'string' ) {
		return;
	}
	box[ last ] = value;
};

/* A long field with a line for each point: items.0.points.2 is the third line. */
const setField = ( data, path, value ) => {
	const parent = path.split( '.' ).slice( 0, -1 ).join( '.' );
	const box = parent ? getAt( data, parent ) : null;
	if ( typeof box === 'string' ) {
		const lines = box.split( /<br>|\n/ );
		lines[ Number( path.split( '.' ).pop() ) ] = value;
		setAt( data, parent, lines.join( '<br>' ) );
	} else {
		setAt( data, path, value );
	}
};

const findItem = ( doc, id ) => {
	if ( id === 'announce' ) {
		return { item: doc.announce };
	}
	if ( isFrame( id ) ) {
		return { item: partOf( doc, id ) || undefined };
	}
	for ( const page of doc.pages ) {
		const item = page.sections.find( ( s ) => s.id === id );
		if ( item ) {
			return { page, item, at: page.sections.indexOf( item ) };
		}
	}
	return {};
};

const devices = [ [ 'desktop', __( 'Computer', 'blocklify-ai' ), 'monitor' ], [ 'tablet', __( 'Tablet', 'blocklify-ai' ), 'tablet' ], [ 'mobile', __( 'Phone', 'blocklify-ai' ), 'smartphone' ] ];
const both = [ 'both', __( 'Computer and phone next to each other', 'blocklify-ai' ), 'monitor-smartphone' ];
const widths = { desktop: 1320, tablet: 820, mobile: 390 };

export const Studio = ( { args } ) => {
	const [ loaded, setLoaded ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ turn, setTurn ] = useState( 0 );
	const [ draft, setDraft ] = useState( null );
	useEffect( () => {
		setLoaded( null );
		setDraft( null );
		setError( '' );
		api( 'GET', '/sites/' + args[ 0 ] ).then( ( d ) => {
			d.draft ? setDraft( d ) : setLoaded( { ...d.site, open: args[ 1 ] } );
		} ).catch( ( e ) => setError( e.message ) );
	}, [ args[ 0 ], turn ] );
	if ( error ) {
		return <div className="bk-create is-choice"><Notice kind="error">{ error }</Notice><div className="bk-row"><Button kind="primary" onClick={ () => setTurn( turn + 1 ) }>{ __( 'Try again', 'blocklify-ai' ) }</Button><Button href="#/websites">{ __( 'My websites', 'blocklify-ai' ) }</Button></div></div>;
	}
	if ( draft ) {
		return <div className="bk-create is-choice"><Dialog title={ __( 'You have changes that are not saved', 'blocklify-ai' ) } locked onClose={ () => {} } footer={ <>
			<Button onClick={ () => {
				api( 'DELETE', `/sites/${ args[ 0 ] }/draft` ).catch( () => {} );
				setDraft( null );
				setLoaded( { ...draft.site, open: args[ 1 ] } );
			} }>{ __( 'Throw them away', 'blocklify-ai' ) }</Button>
			<Button kind="primary" onClick={ () => {
				setDraft( null );
				setLoaded( { ...draft.draft.site, rev: draft.site.rev, status: draft.site.status, open: args[ 1 ], unsaved: true } );
			} }>{ __( 'Go on with them', 'blocklify-ai' ) }</Button>
		</> }><p>{ sprintf( /* translators: %s: for example "2 hours ago" */ __( 'You left the studio %s without saving.', 'blocklify-ai' ), ago( draft.draft.time ) ) }</p>{ draft.draft.older && <p>{ __( 'The website was saved in another window since. When you save your changes, they take the place of what was saved there.', 'blocklify-ai' ) }</p> }</Dialog></div>;
	}
	return loaded ? <Workshop key={ loaded.id } first={ loaded } /> : <div className="bk-create is-choice" aria-busy="true"><Spinner size={ 28 } /><p>{ __( 'Opening your website', 'blocklify-ai' ) }</p></div>;
};

/* With what is not saved yet. */
const draftUrl = ( id, page ) => previewUrl( id, page ) + '&bk_draft=1';

const Workshop = ( { first } ) => {
	const [ doc, setDoc ] = useState( () => {
		const { open, unsaved, ...site } = first;
		// A shop that was opened since the last visit has an address now.
		return site.facts.shop || ! boot.facts.shop ? site : { ...site, facts: { ...site.facts, shop: boot.facts.shop } };
	} );
	const [ pageId, setPageId ] = useState( ( first.pages.find( ( p ) => p.id === first.open ) || first.pages.find( ( p ) => p.home ) || first.pages[ 0 ] ).id );
	const [ selected, setSelected ] = useState( '' );
	const [ focus, setFocus ] = useState( '' );
	const [ screen, setDevice ] = useState( window.innerWidth < 600 ? 'mobile' : 'desktop' );
	const [ menu, setMenu ] = useState( null );
	const [ saved, setSaved ] = useState( first.unsaved ? 'waiting' : 'saved' );
	const [ fresh, setFresh ] = useState( 0 );
	const lost = useRef( false );
	const [ conflict, setConflict ] = useState( false );
	const [ dialog, setDialog ] = useState( null );
	// The one panel: pages, page, section, look, facts, todo, or nothing at all.
	const [ side, setSideNow ] = useState( () => ( window.localStorage?.getItem( 'bk-panel' ) === 'closed' ? '' : 'pages' ) );
	const setSide = ( next ) => {
		setSideNow( next );
		try {
			window.localStorage.setItem( 'bk-panel', next ? 'open' : 'closed' );
		} catch ( e ) {} // eslint-disable-line no-empty
	};
	const [ tab, setTab ] = useState( 'content' );
	const [ ready, setReady ] = useState( false );
	const [ frameUrl, setFrameUrl ] = useState( () => draftUrl( first.id, pageId ) );
	const [ stage, setStage ] = useState( { width: 1000, height: 700 } );
	const [ history, setHistory ] = useState( { past: 0, future: 0 } );

	// Next to each other only where there is room for two.
	const roomy = stage.width >= 700;
	const twin = screen === 'both' && roomy;
	const device = screen === 'both' ? 'desktop' : screen;

	const { lists } = useStore();
	const { share, act: shareAct, open: notes } = useShare( first.id );
	const [ knows, setKnows ] = useState( () => !! window.localStorage?.getItem( 'bk-knows' ) );
	const frame = useRef();
	const stageRef = useRef();
	const canvas = useRef( null );
	const twinFrame = useRef();
	const mirror = useRef( null );
	const now = useLatest( { doc, pageId, selected, device, dialog } );
	here.page = pageId;
	useEffect( () => () => {
		here.show = {};
	}, [] );
	const past = useRef( [] );
	const future = useRef( [] );
	const mark = useRef( { key: '', time: 0 } );
	const rev = useRef( first.rev );
	const saving = useRef( null );
	const timer = useRef( 0 );
	const dirty = useRef( !! first.unsaved );
	// Changed since the server last heard of it.
	const loose = useRef( false );
	const drawing = useRef( {} );
	const undrawn = useRef( new Set() );
	const unnamed = useRef( {} );
	const again = useRef();
	const followers = useRef( 0 );
	const css = useRef( '' );
	const styleRun = useRef( 0 );

	const page = doc.pages.find( ( p ) => p.id === pageId ) || doc.pages[ 0 ];
	const facts = { ...doc.facts, name: doc.facts.name || doc.title };
	knowFacts( facts );

	/* ---- Saving ---- */

	/* Only the button saves. What is not saved is kept beside the website: for the preview, and for a window that closes. */
	const stash = useCallback( async () => {
		clearTimeout( timer.current );
		while ( saving.current ) {
			await saving.current;
		}
		if ( ! loose.current ) {
			return true;
		}
		loose.current = false;
		const run = api( 'PUT', `/sites/${ first.id }/draft`, { site: now.current.doc, rev: rev.current } ).then( () => true, () => {
			loose.current = true;
			timer.current = setTimeout( stash, 8000 );
			return false;
		} );
		saving.current = run;
		const ok = await run;
		saving.current = null;
		return ok;
	}, [] );

	const save = useCallback( async ( force ) => {
		clearTimeout( timer.current );
		// Whoever waits here may find the next one saving already.
		while ( saving.current ) {
			await saving.current;
		}
		if ( ! dirty.current && ! force ) {
			return true;
		}
		dirty.current = false;
		const were = loose.current;
		loose.current = false;
		setSaved( 'saving' );
		const run = ( async () => {
			try {
				// Quick servers answer before anybody has seen that something happens.
				const [ data ] = await Promise.all( [ api( 'PUT', '/sites/' + first.id, { site: now.current.doc, rev: rev.current } ), new Promise( ( r ) => setTimeout( r, 450 ) ) ] );
				rev.current = data.rev;
				if ( ! dirty.current ) {
					setSaved( 'saved' );
					setFresh( Date.now() );
				}
				if ( lost.current ) {
					lost.current = false;
					toast( __( 'Your changes are saved again.', 'blocklify-ai' ), { about: 'server' } );
					again.current( [ ...undrawn.current ].filter( ( id ) => canvas.current?.slot( id ) ) );
				}
				return true;
			} catch ( e ) {
				dirty.current = true;
				loose.current = loose.current || were;
				setSaved( 'failed' );
				// Small screens have no room for the word next to the name.
				if ( e.code !== 'conflict' && ! lost.current ) {
					lost.current = true;
					toast( e.out
						? __( 'You were signed out, so your changes could not be saved. Leave this page open, sign in again in another tab, come back and press Save.', 'blocklify-ai' )
						: __( 'Your changes could not be saved. Leave this page open, check your connection and press Save again.', 'blocklify-ai' ),
					{ kind: 'error', about: 'server', action: e.out && { label: __( 'Sign in', 'blocklify-ai' ), run: () => window.open( boot.urls.admin ) } } );
				}
				if ( e.code === 'conflict' ) {
					rev.current = e.data.rev;
					setConflict( true );
				} else {
					timer.current = setTimeout( stash, 8000 );
				}
				return false;
			}
		} )();
		saving.current = run;
		const ok = await run;
		saving.current = null;
		return ok;
	}, [] );

	const later = () => {
		dirty.current = true;
		loose.current = true;
		setSaved( 'waiting' );
		clearTimeout( timer.current );
		timer.current = setTimeout( stash, 1500 );
	};

	useEffect( () => {
		const stay = ( e ) => dirty.current && e.preventDefault();
		window.addEventListener( 'beforeunload', stay );
		return () => {
			window.removeEventListener( 'beforeunload', stay );
			// Back in the browser: what is not saved waits for the next visit.
			stash().then( () => api( 'GET', '/boot' ) ).then( ( d ) => update( { sites: d.sites } ) ).catch( () => {} );
		};
	}, [] );

	/* ---- Changes ---- */

	/* Draw sections again. Only the newest answer for a section counts. */
	const draw = useCallback( async ( ids ) => {
		if ( ! ids.length || ! canvas.current ) {
			return;
		}
		const run = {};
		ids.forEach( ( id ) => {
			run[ id ] = drawing.current[ id ] = ( drawing.current[ id ] || 0 ) + 1;
			canvas.current.slot( id )?.classList.add( 'is-busy' );
		} );
		try {
			const data = await api( 'POST', '/render', { site: seen( now.current.doc ), sections: ids, page: now.current.pageId } );
			ids.forEach( ( id ) => undrawn.current.delete( id ) );
			Object.keys( data.html ).forEach( ( id ) => run[ id ] !== drawing.current[ id ] && delete data.html[ id ] );
			canvas.current?.draw( data );
			mirror.current?.draw( data );
			mirror.current?.setFacts( { ...now.current.doc.facts, name: now.current.doc.facts.name || now.current.doc.title } );
			canvas.current?.setFacts( { ...now.current.doc.facts, name: now.current.doc.facts.name || now.current.doc.title } );
		} catch ( e ) {
			ids.forEach( ( id ) => undrawn.current.add( id ) );
			// One message is enough: that nothing could be saved says more.
			lost.current || toast( e.message, { kind: 'error', about: 'server', action: { label: __( 'Try again', 'blocklify-ai' ), run: () => draw( ids ) } } );
		}
		ids.forEach( ( id ) => canvas.current?.slot( id )?.classList.remove( 'is-busy' ) );
	}, [] );

	again.current = draw;

	const shown = ( d = now.current.doc ) => ( d.pages.find( ( p ) => p.id === now.current.pageId ) || d.pages[ 0 ] ).sections;

	/* Every change goes through here: undo, saving and the page follow by themselves. */
	const change = useCallback( ( fn, options = {} ) => {
		const old = now.current.doc;
		const next = clone( old );
		if ( fn( next ) === false ) {
			return;
		}
		// What is too much is told now, and not lost at the next saving.
		const most = boot.most;
		if ( next.pages.length > most.pages && next.pages.length > old.pages.length ) {
			toast( sprintf( /* translators: %d: number */ __( 'A website in the studio can have up to %d pages.', 'blocklify-ai' ), most.pages ), { kind: 'error' } );
			return;
		}
		if ( next.pages.some( ( p ) => p.sections.length > most.sections && p.sections.length > ( old.pages.find( ( x ) => x.id === p.id )?.sections.length || 0 ) ) ) {
			toast( sprintf( /* translators: %d: number */ __( 'A page can have up to %d sections.', 'blocklify-ai' ), most.sections ), { kind: 'error' } );
			return;
		}
		// A new page is called what its title says, until it gets a name of its own. Its address waits for the name.
		next.pages.forEach( ( p ) => {
			const was = old.pages.find( ( x ) => x.id === p.id );
			if ( ! was || p.live || p.post_id ) {
				return;
			}
			const words = ( x ) => toPlain( x.sections[ 0 ]?.data.title || '' ).replace( /\s+/g, ' ' ).trim();
			const line = words( p );
			const before = unnamed.current[ p.id ];
			const isFirst = isUnnamed( was.title ) && words( was ) === was.title;
			if ( p.title === was.title && options.key && ( isFirst || ( before && before.key === options.key ) ) && p.sections[ 0 ]?.id === was.sections[ 0 ]?.id && line !== words( was ) ) {
				const name = isFirst ? was.title : before.name;
				unnamed.current[ p.id ] = { key: options.key, name };
				// A whole sentence is no name for a menu.
				p.title = line && line.length <= 30 ? line : name;
			} else if ( before && before.key !== options.key ) {
				delete unnamed.current[ p.id ];
			}
			if ( p.title !== was.title && p.slug && p.slug === was.slug && sameAddress( p.slug, was.title ) ) {
				p.slug = '';
			}
		} );
		const others = follow( old, next, now.current.selected );
		const time = Date.now();
		if ( ! options.key || options.key !== mark.current.key || ( ! options.join && time - mark.current.time > 2500 ) ) {
			past.current = [ ...past.current.slice( -79 ), old ];
		}
		mark.current = { key: options.key || '', time };
		future.current = [];
		now.current.doc = next;
		setDoc( next );
		setHistory( { past: past.current.length, future: 0 } );
		later();
		options.draw && draw( options.draw );
		if ( others.length ) {
			const here = shown( next ).map( ( s ) => s.id );
			clearTimeout( followers.current );
			followers.current = setTimeout( () => draw( others.filter( ( id ) => here.includes( id ) ) ), 400 );
		}
	}, [] );

	const travel = ( from, to ) => {
		if ( ! from.current.length ) {
			return;
		}
		const old = now.current.doc;
		const next = from.current.pop();
		// What the launch wrote is a fact, not an opinion; undo leaves it alone.
		to.current.push( old );
		mark.current = { key: '', time: 0 };
		now.current.doc = next;
		setDoc( next );
		setHistory( { past: past.current.length, future: future.current.length } );
		if ( ! next.pages.some( ( p ) => p.id === now.current.pageId ) ) {
			openPage( next.pages[ 0 ].id );
		}
		later();
		const before = Object.fromEntries( shown( old ).map( ( s ) => [ s.id, JSON.stringify( s ) ] ) );
		const restyled = JSON.stringify( old.styles ) !== JSON.stringify( next.styles );
		restyled && loadCss( next.styles );
		draw( [
			...shown( next ).filter( ( s ) => before[ s.id ] && ( restyled || before[ s.id ] !== JSON.stringify( s ) ) ).map( ( s ) => s.id ),
			...[ 'header', 'footer', 'announce' ].filter( ( id ) => JSON.stringify( findItem( old, id ).item ) !== JSON.stringify( findItem( next, id ).item ) ),
		] );
		old.frame !== next.frame && reloadFrame();
	};
	const undo = () => travel( past, future );
	/* Back to an earlier state as a new step, so that this can be undone, too. */
	const travelTo = ( doc ) => {
		past.current = [ ...past.current.slice( -79 ), doc ];
		const old = now.current.doc;
		travel( past, future );
		past.current = [ ...past.current, old ];
		future.current = [];
		setHistory( { past: past.current.length, future: 0 } );
	};
	const redo = () => travel( future, past );

	/* ---- Styles ---- */

	const loadCss = async ( styles ) => {
		const run = ++styleRun.current;
		try {
			const data = await api( 'POST', '/styles', { styles } );
			if ( run === styleRun.current ) {
				css.current = data.css;
				canvas.current?.setCss( data.css );
				mirror.current?.setCss( data.css );
			}
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
		}
	};
	const styleTimer = useRef( 0 );
	const setStyles = ( part, options = {} ) => {
		change( ( d ) => {
			d.styles = { ...d.styles, ...part };
		}, { key: options.key, join: options.join } );
		const styles = now.current.doc.styles;
		if ( styles.css || styles.palette?.length ) {
			// A look knows nothing of own colours and own CSS.
			options = { ...options, css: '' };
		}
		if ( options.css ) {
			styleRun.current++;
			css.current = options.css;
			canvas.current?.setCss( options.css );
			mirror.current?.setCss( options.css );
		}
		if ( part.colors && canvas.current?.root ) {
			Object.entries( part.colors ).forEach( ( [ role, value ] ) => canvas.current.doc.documentElement.style.setProperty( '--bk-' + role, value ) );
		}
		clearTimeout( styleTimer.current );
		styleTimer.current = setTimeout( async () => {
			if ( ! options.css ) {
				await loadCss( styles );
			}
			canvas.current?.root && canvas.current.doc.documentElement.removeAttribute( 'style' );
			draw( shown().map( ( s ) => s.id ) );
		}, options.css ? 0 : 450 );
	};

	/* Looks of boxes with a name: every section on the page may have one. */
	const setBoxes = ( boxes, key ) => {
		change( ( d ) => {
			d.styles = { ...d.styles, boxes };
		}, { key } );
		clearTimeout( styleTimer.current );
		styleTimer.current = setTimeout( () => draw( shown().filter( ( s ) => JSON.stringify( s.data ).includes( '"as":"b' ) ).map( ( s ) => s.id ) ), 200 );
	};

	/* ---- Pages and sections ---- */

	const openPage = async ( id ) => {
		if ( id === now.current.pageId && ready ) {
			return;
		}
		setReady( false );
		setSelected( '' );
		here.show = {};
		setPageId( id );
		await stash();
		setFrameUrl( draftUrl( first.id, id ) + '&t=' + Date.now() );
	};

	const reloadFrame = async () => {
		setReady( false );
		await stash();
		setFrameUrl( draftUrl( first.id, now.current.pageId ) + '&t=' + Date.now() );
	};

	/* Whoever opens a section with the keyboard goes on in its panel. */
	const intoPanel = ( e ) => e.detail === 0 && setTimeout( () => document.querySelector( '.bk-panel__head h2' )?.focus(), 80 );
	const pick = ( id, field = '' ) => {
		setSelected( id );
		setFocus( field );
		if ( id && id !== now.current.selected ) {
			setTab( 'content' );
		}
		// The panel follows what is clicked, but never opens by itself.
		setSideNow( ( old ) => ( ! old ? old : id ? 'section' : old === 'section' ? 'pages' : old ) );
	};

	const addSection = ( slug, at, data, own = {} ) => {
		const section = sectionBySlug[ slug ];
		const item = { id: uid(), section: slug, data: data || clone( section.example ), design: own.design || { tone: section.tone, space: 'normal', width: 'normal', hide: [] }, sample: own.sample ?? ! data, ...( own.twin ? { twin: own.twin } : {} ) };
		change( ( d ) => {
			const sells = d.pages.some( ( p ) => p.sections.some( ( s ) => sectionBySlug[ s.section ]?.category === 'shop' ) );
			if ( section.category === 'shop' && ! sells && d.header?.data?.cart === false ) {
				d.header.data.cart = true;
			}
			d.pages.find( ( p ) => p.id === now.current.pageId ).sections.splice( at, 0, item );
		} );
		pick( item.id );
		setTimeout( () => canvas.current?.select( item.id, true ), 60 );
		return item.id;
	};

	const editSection = ( id, fn, options = {} ) => change( ( d ) => {
		const { item } = findItem( d, id );
		if ( ! item ) {
			return false;
		}
		fn( item );
		item.sample = options.sample ?? false;
	}, options );

	const moveSection = ( id, by ) => change( ( d ) => {
		const { page: p, at } = findItem( d, id );
		const to = at + by;
		if ( ! p || to < 0 || to >= p.sections.length ) {
			return false;
		}
		p.sections.splice( to, 0, ...p.sections.splice( at, 1 ) );
		setTimeout( () => canvas.current?.select( id, true ), 30 );
	} );

	const addAnnounce = ( slug ) => {
		const section = sectionBySlug[ slug ];
		change( ( d ) => {
			d.announce = { id: 'announce', section: slug, data: clone( section.example ), design: { tone: section.tone, space: 'normal', width: 'normal', hide: [] }, sample: true };
		}, { draw: [ 'announce' ] } );
		pick( 'announce' );
		setSide( 'section' );
	};

	const removeSection = ( id ) => {
		change( ( d ) => {
			const { page: p, at } = findItem( d, id );
			if ( id === 'announce' ) {
				d.announce = null;
			} else {
				p.sections.splice( at, 1 );
			}
		}, id === 'announce' ? { draw: [ id ] } : {} );
		pick( '' );
		toast( id === 'announce' ? __( 'Announcement removed.', 'blocklify-ai' ) : __( 'Section removed.', 'blocklify-ai' ), { action: { label: __( 'Undo', 'blocklify-ai' ), run: undo } } );
	};

	const copySection = ( id ) => {
		const { item, at } = findItem( now.current.doc, id );
		const copy = { ...clone( item ), id: uid() };
		delete copy.design.anchor;
		delete copy.twin;
		delete copy.own;
		change( ( d ) => {
			findItem( d, id ).page.sections.splice( at + 1, 0, copy );
		} );
		pick( copy.id );
	};

	/* What a layout had no room for is remembered, so that trying layouts never costs a text or a photo. */
	const spare = useRef( {} );
	const flipping = useRef( false );
	const changeLayout = async ( id, slug, options = {} ) => {
		const { item } = findItem( now.current.doc, id );
		if ( ! item || flipping.current ) {
			return;
		}
		flipping.current = true;
		// Each version of the header remembers its own.
		const kept = item.key || id;
		const mine = spare.current[ kept ] = spare.current[ kept ] || {};
		mine[ item.section ] = clone( item.data );
		try {
			const { data } = await api( 'POST', '/convert', { from: item.section, to: slug, data: item.data } );
			const old = mine[ slug ] || {};
			Object.keys( old ).forEach( ( k ) => {
				const has = Array.isArray( data[ k ] ) ? data[ k ].length : data[ k ];
				if ( ! has && ! ( k in ( sectionBySlug[ item.section ]?.fields || {} ) ) ) {
					data[ k ] = old[ k ];
				}
			} );
			editSection( id, ( s ) => {
				s.section = slug;
				s.data = data;
			}, { ...options, sample: item.sample, draw: [ id ] } );
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
		}
		flipping.current = false;
	};
	const flip = ( id, by ) => {
		const { item } = findItem( now.current.doc, id );
		const kin = kinOf( item.section );
		const next = kin[ ( kin.findIndex( ( s ) => s.slug === item.section ) + by + kin.length ) % kin.length ];
		next && next.slug !== item.section && changeLayout( id, next.slug );
	};

	const setFacts = ( next, key ) => {
		change( ( d ) => {
			d.facts = next;
		}, { key: key || 'facts' } );
	};

	/* Go to a section, also on another page. */
	const waiting = useRef( '' );
	const showPart = ( key, which ) => {
		here.show = { ...here.show, [ which ]: key };
		setSelected( '' );
		draw( [ which ] );
		setTimeout( () => {
			pick( which );
			canvas.current?.select( which, true );
			setSide( 'section' );
		}, 0 );
	};
	const show = async ( p, id ) => {
		if ( p?.startsWith( 'part:' ) ) {
			showPart( p.slice( 5 ), id );
			return;
		}
		if ( p && p !== now.current.pageId ) {
			waiting.current = id;
			await openPage( p );
			return;
		}
		pick( id );
		canvas.current?.select( id, true );
	};
	useEffect( () => {
		if ( ready === true && waiting.current ) {
			const id = waiting.current;
			waiting.current = '';
			pick( id );
			setTimeout( () => canvas.current?.select( id, true ), 60 );
		}
	}, [ ready ] );

	/* An entry of a section: moved, copied, removed, or a new one after it. */
	const entry = ( id, path, what, more ) => {
		const { item } = findItem( now.current.doc, id );
		const cut = path.lastIndexOf( '.' );
		const base = path.slice( 0, cut );
		const at = Number( path.slice( cut + 1 ) );
		const field = item && listAt( item.section, base );
		const list = field && getAt( item.data, base );
		if ( ! list ) {
			return;
		}
		if ( [ 'add', 'copy' ].includes( what ) && list.length >= ( field.max || 12 ) ) {
			toast( sprintf( /* translators: %d: number */ __( 'There is room for %d here, not more.', 'blocklify-ai' ), field.max || 12 ) );
			return;
		}
		if ( what === 'add' && field.fields.kind && ! more ) {
			setDialog( { type: 'kind', id, path } );
			return;
		}
		let next = path;
		const put = ( fn ) => editSection( id, fn, { sample: item.sample, draw: [ id ] } );
		if ( what === 'focus' ) {
			setFocus( path + '.' );
			return;
		}
		if ( what === 'share' ) {
			put( ( s ) => {
				s.data.boxes = withSpans( s.data, more );
			} );
			return;
		}
		if ( what === 'remove' ) {
			next = '';
			put( ( s ) => getAt( s.data, base ).splice( at, 1 ) );
			toast( __( 'Removed.', 'blocklify-ai' ), { action: { label: __( 'Undo', 'blocklify-ai' ), run: undo } } );
		} else if ( what === 'copy' || what === 'add' ) {
			const fresh = what === 'copy' ? clone( list[ at ] ) : field.fields.kind ? newPiece( field.fields, more.kind ) : clone( ( field.default || [] )[ list.length % Math.max( 1, ( field.default || [] ).length ) ] || blank( field.fields ) );
			next = `${ base }.${ at + 1 }`;
			put( ( s ) => getAt( s.data, base ).splice( at + 1, 0, fresh ) );
		} else {
			const to = what === 'to' ? more : { path: base, at: at + ( what === 'back' ? -1 : 2 ) };
			const same = to.path === base;
			if ( same && ( to.at === at || to.at === at + 1 ) ) {
				return;
			}
			if ( ! same && getAt( item.data, to.path ).length >= ( field.max || 12 ) ) {
				return;
			}
			put( ( s ) => {
				const [ moved ] = getAt( s.data, base ).splice( at, 1 );
				getAt( s.data, to.path ).splice( same && to.at > at ? to.at - 1 : to.at, 0, moved );
			} );
			next = `${ to.path }.${ same && to.at > at ? to.at - 1 : to.at }`;
		}
		canvas.current?.setEntry( next );
		setFocus( next && next + '.' );
	};

	/* What the right mouse button offers for the place it was pressed on. */
	const pointGroups = ( { id, entry: path, photo, last } ) => {
		const part = [ 'header', 'footer', 'announce' ].includes( id );
		const { item } = findItem( doc, id );
		if ( ! item ) {
			return [];
		}
		const at = Number( path.split( '.' ).pop() );
		const one = ( icon, label, what, more ) => ( { icon, label, run: () => entry( id, path, what ), ...more } );
		return [
			[ __( 'This photo', 'blocklify-ai' ), photo ? [ { icon: 'image', label: __( 'Change photo', 'blocklify-ai' ), run: () => setDialog( { type: 'photo', id: photo.id, path: photo.path } ) } ] : [] ],
			[ __( 'This entry', 'blocklify-ai' ), path ? [
				at > 0 && one( 'arrow-up', __( 'Move it one earlier', 'blocklify-ai' ), 'back' ),
				at < last && one( 'arrow-down', __( 'Move it one later', 'blocklify-ai' ), 'on' ),
				one( 'copy', __( 'Duplicate the entry', 'blocklify-ai' ), 'copy' ),
				one( 'plus', __( 'Add after this', 'blocklify-ai' ), 'add' ),
				one( 'trash-2', __( 'Remove the entry', 'blocklify-ai' ), 'remove', { danger: true } ),
			].filter( Boolean ) : [] ],
			[ sectionBySlug[ item.section ]?.title || __( 'This section', 'blocklify-ai' ), [
				{ icon: 'settings', label: __( 'Content and design', 'blocklify-ai' ), run: () => setSide( 'section' ) },
				kinOf( item.section ).length > 1 && { icon: 'layout-grid', label: __( 'Another layout', 'blocklify-ai' ), run: () => setDialog( { type: 'layout', id } ) },
				boot.can.ai && { icon: 'sparkles', label: __( 'Change with AI', 'blocklify-ai' ), run: () => setDialog( { type: 'ai', id } ) },
				...actions.ofSection( id ).map( ( a ) => ( { ...a, keys: a.keys && chord( a.keys ).join( ' ' ) } ) ),
				part && id === 'announce' && { icon: 'trash-2', label: __( 'Remove', 'blocklify-ai' ), danger: true, run: () => removeSection( id ) },
			].filter( Boolean ) ],
		];
	};

	const tool = ( name, id ) => ( {
		up: () => moveSection( id, -1 ),
		down: () => moveSection( id, 1 ),
		copy: () => copySection( id ),
		remove: () => removeSection( id ),
		before: () => flip( id, -1 ),
		next: () => flip( id, 1 ),
		layout: () => setDialog( { type: 'layout', id } ),
		ai: () => setDialog( { type: 'ai', id } ),
		more: () => setDialog( { type: 'palette', id } ),
		settings: () => setSide( 'section' ),
	} )[ name ]();

	/* ---- The page ---- */

	const actions = makeActions( {
		now, change, find: findItem, undo, redo, show, edit: editSection, remove: removeSection, duplicate: copySection, move: moveSection, dialog: setDialog, side: setSide, device: setDevice, open: openPage,
		goto: async ( p, id ) => {
			await show( p, id );
			setSide( 'section' );
		},
		add: () => setDialog( { type: 'add', at: addAt() } ),
		addKind: ( slug ) => {
			const preset = sectionBySlug[ slug ].presets[ 0 ];
			addSection( slug, addAt(), preset && clone( preset.data ), preset ? { design: preset.design, sample: true } : {} );
		},
		look: ( l ) => setStyles( lookOf( l, now.current.doc.styles ), { css: l.css } ),
		preview: () => openPreview(),
		assistant: () => document.querySelector( '.bk-assist input' )?.focus(),
	} );
	/* Who has written on the page once needs no hint any more. */
	const known = () => {
		try {
			window.localStorage.setItem( 'bk-knows', '1' );
		} catch ( e ) {} // eslint-disable-line no-empty
		setKnows( true );
	};
	const addAt = () => {
		const { sections } = now.current.doc.pages.find( ( p ) => p.id === now.current.pageId );
		return sections.findIndex( ( s ) => s.id === now.current.selected ) + 1 || sections.length;
	};
	const openPreview = async () => {
		const w = window.open( '', '_blank' );
		await stash();
		if ( w ) {
			// Like the finished page: links lead to the other pages.
			w.location = draftUrl( doc.id, now.current.pageId ) + '&bk_plain=1';
		}
	};

	const keys = ( e, inField ) => {
		const mod = e.metaKey || e.ctrlKey;
		if ( actions.key( e, inField ) ) {
			return;
		}
		if ( mod && e.key.toLowerCase() === 'z' ) {
			e.preventDefault();
			canvas.current?.doc.activeElement?.blur?.();
			e.shiftKey ? redo() : undo();
		} else if ( mod && e.key.toLowerCase() === 'y' ) {
			e.preventDefault();
			redo();
		} else if ( mod && e.key.toLowerCase() === 's' ) {
			e.preventDefault();
			save();
		} else if ( e.altKey && [ 'ArrowUp', 'ArrowDown' ].includes( e.key ) && ! mod && now.current.selected && ! inField ) {
			e.preventDefault();
			moveSection( now.current.selected, e.key === 'ArrowUp' ? -1 : 1 );
		} else if ( e.key === 'Escape' && inField ) {
			// Out of the field; the next keys are for the section again.
			! e.defaultPrevented && e.target.closest?.( '.bk-studio__panel' ) && document.querySelector( '.bk-panel__head h2' )?.focus();
		} else if ( e.key === 'Escape' ) {
			pick( '' );
		}
	};
	useKey( ( e ) => ! document.querySelector( 'dialog[open], .media-modal' ), ( e ) => keys( e, /INPUT|TEXTAREA|SELECT/.test( e.target.tagName ) ) );
	useEffect( () => {
		// WordPress opens a search of its own with the same keys.
		const first = ( e ) => {
			if ( ( e.metaKey || e.ctrlKey ) && ! e.altKey && ! e.shiftKey && e.code === 'KeyK' ) {
				e.preventDefault();
				e.stopImmediatePropagation();
				! document.querySelector( 'dialog[open], .media-modal' ) && handlers.current.setDialog( { type: 'palette' } );
			}
		};
		window.addEventListener( 'keydown', first, true );
		return () => window.removeEventListener( 'keydown', first, true );
	}, [] );
	useEffect( () => {
		const clip = ( e ) => handlers.current.clip( e );
		const names = [ 'copy', 'cut', 'paste' ];
		names.forEach( ( n ) => document.addEventListener( n, clip ) );
		return () => names.forEach( ( n ) => document.removeEventListener( n, clip ) );
	}, [] );

	const handlers = useLatest( { pick, openPage, tool, entry, keys, clip: actions.clip, setDialog, editSection, setFacts, draw } );
	const attach = () => {
		canvas.current?.destroy();
		const h = handlers.current;
		const c = new Canvas( frame.current, {
			select: ( id, field ) => handlers.current.pick( id, field ),
			page: ( id ) => handlers.current.openPage( id ),
			tool: ( name, id ) => handlers.current.tool( name, id ),
			keys: ( e, inField ) => handlers.current.keys( e, inField ),
			entry: ( ...a ) => handlers.current.entry( ...a ),
			add: ( at ) => h.setDialog( { type: 'add', at } ),
			photo: ( id, path ) => h.setDialog( { type: 'photo', id, path } ),
			menu: ( m ) => {
				// The page is shown smaller than it is, and somewhere in this window.
				const r = frame.current.getBoundingClientRect();
				const k = r.width / frame.current.offsetWidth;
				setMenu( { ...m, x: r.left + m.x * k, y: r.top + m.y * k } );
			},
			scroll: ( id, part, before ) => mirror.current && ( before ? mirror.current.win.scrollTo( { top: 0, behavior: 'instant' } ) : mirror.current.follow( id, part ) ),
			field: ( id, path, value, html ) => mirror.current?.write( id, path, html ) || known() || handlers.current.editSection( id, ( s ) => setField( s.data, path, value ), { key: id + path } ),
			fact: ( name, value ) => now.current.doc.facts[ name ] !== value && handlers.current.setFacts( { ...now.current.doc.facts, [ name ]: value }, 'fact-' + name ),
			blur: ( id ) => handlers.current.draw( [ id ] ),
		} );
		canvas.current = c;
		if ( ! c.root ) {
			setReady( 'broken' );
			return;
		}
		[ 'copy', 'cut', 'paste' ].forEach( ( n ) => c.doc.addEventListener( n, ( e ) => handlers.current.clip( e ) ) );
		css.current && c.setCss( css.current );
		setReady( true );
	};

	useEffect( () => {
		if ( ready === true && canvas.current ) {
			const missing = canvas.current.sync( page.sections, device, [ ...framesHere( doc ), doc.announce ].filter( Boolean ) );
			canvas.current.setFacts( facts );
			syncMirror();
			draw( missing );
		}
	}, [ doc, pageId, device, ready ] );

	const syncMirror = () => {
		const m = mirror.current;
		if ( m?.root ) {
			m.sync( shown(), [ ...framesHere( now.current.doc ), now.current.doc.announce ].filter( Boolean ) );
			m.setFacts( facts );
		}
	};
	const attachMirror = () => {
		const m = new Mirror( twinFrame.current, { select: ( id ) => {
			handlers.current.pick( id );
			canvas.current?.select( id, true );
		} } );
		mirror.current = m.root ? m : null;
		css.current && mirror.current?.setCss( css.current );
		syncMirror();
	};
	useEffect( () => {
		if ( ! twin ) {
			mirror.current = null;
		}
	}, [ twin, frameUrl ] );
	useEffect( () => {
		selected && setTimeout( () => mirror.current?.show( selected ), 30 );
	}, [ selected ] );

	/* The menu follows the pages at once. */
	const menuKey = JSON.stringify( [ doc.menu, doc.pages.map( ( p ) => [ p.id, p.title, p.menu, p.home ] ) ] );
	const menuShown = useRef( menuKey );
	useEffect( () => {
		if ( menuShown.current === menuKey || ready !== true ) {
			return;
		}
		menuShown.current = menuKey;
		const wait = setTimeout( () => ( now.current.doc.frame === 'own' ? draw( [ 'header', 'footer' ] ) : reloadFrame() ), 350 );
		return () => clearTimeout( wait );
	}, [ menuKey, ready ] );

	useEffect( () => {
		if ( ready === true ) {
			canvas.current.select( selected, false );
		}
	}, [ selected, ready, doc ] );

	useEffect( () => {
		const size = new ResizeObserver( () => stageRef.current && setStage( { width: stageRef.current.clientWidth, height: stageRef.current.clientHeight } ) );
		size.observe( stageRef.current );
		return () => size.disconnect();
	}, [] );

	useEffect( () => {
		ready === true && canvas.current.setOpen( side === 'section' );
	}, [ side, ready ] );

	const small = twin ? Math.min( 0.8, stage.width * 0.28 / widths.mobile, ( stage.height - 32 ) / 640 ) : 0;
	const room = stage.width - 32 - ( twin ? widths.mobile * small + 24 : 0 );
	const width = device === 'desktop' ? Math.max( widths.desktop, room ) : widths[ device ];
	const scale = Math.min( 1, room / width );
	useEffect( () => {
		ready === true && canvas.current.setScale( scale );
	}, [ scale, ready ] );
	useEffect( () => {
		// On another screen the same section stands somewhere else.
		const wait = ready === true && selected && setTimeout( () => canvas.current?.select( now.current.selected, true ), 250 );
		return () => clearTimeout( wait );
	}, [ device ] );
	const current = selected ? findItem( doc, selected ).item : null;
	useNews( page, draw );
	usePartners( page, draw, side );
	const todo = useTodo( doc, ( p, id ) => {
		show( p, id );
		setSide( id ? 'section' : 'pages' );
	}, () => setSide( 'facts' ), () => setSide( 'shop' ), setSide );
	const tips = useTips( doc, {
		change,
		openPage: async ( id ) => {
			await openPage( id );
			setSide( 'page' );
		},
		facts: () => setSide( 'facts' ),
		look: () => setSide( 'look' ),
		photos: ( ids ) => setDialog( { type: 'alt', ids } ),
	} );
	const drawAll = () => draw( [ ...shown().map( ( s ) => s.id ), ...( now.current.doc.frame === 'own' ? [ 'header', 'footer' ] : [] ), ...( now.current.doc.announce ? [ 'announce' ] : [] ) ] );
	const saveText = { saved: __( 'Saved', 'blocklify-ai' ), saving: __( 'Saving', 'blocklify-ai' ), waiting: __( 'Not saved yet', 'blocklify-ai' ), failed: __( 'Not saved yet', 'blocklify-ai' ) }[ saved ];

	return (
		<div className={ cx( 'bk-studio', ! side && 'is-wide' ) }>
			<FontFaces />
			<div className="bk-studio__top">
				<Button kind="ghost" icon="arrow-left" label={ __( 'Leave the studio', 'blocklify-ai' ) } href="#/" onClick={ ( e ) => {
					if ( dirty.current ) {
						e.preventDefault();
						setDialog( { type: 'leave' } );
					}
				} } />
				<div className="bk-studio__name">
					<input className="bk-studio__title" type="text" value={ doc.title } aria-label={ __( 'Name of this website in the studio', 'blocklify-ai' ) } onChange={ ( e ) => change( ( d ) => {
						d.title = e.target.value;
					}, { key: 'title' } ) } />
					<span className={ 'bk-saved is-' + saved } role="status">{ saved === 'failed' ? <Icon name="triangle-alert" size={ 12 } /> : <i /> }{ doc.status === 'live' ? sprintf( /* translators: %s: Saved, or Saving */ __( 'Live. %s', 'blocklify-ai' ), saveText ) : saveText }</span>
				</div>
				<div className="bk-studio__mid">
					<Choice label={ __( 'Screen', 'blocklify-ai' ) } hideLabel value={ screen === 'both' && ! roomy ? 'desktop' : screen } onChange={ setDevice } options={ roomy ? [ ...devices, both ] : devices } />
					<span className="bk-studio__width">{ device === 'desktop' ? sprintf( '%d%%', Math.round( scale * 100 ) ) : sprintf( '%d px', width ) }</span>
				</div>
				<div className="bk-studio__acts">
					<Button kind="ghost" icon="undo-2" label={ __( 'Undo', 'blocklify-ai' ) } disabled={ ! history.past } onClick={ undo } />
					<Button kind="ghost" icon="redo-2" className="is-redo" label={ __( 'Redo', 'blocklify-ai' ) } disabled={ ! history.future } onClick={ redo } />
					<i />
					<Todo count={ todo.length + notes.length } on={ side === 'todo' } onClick={ () => setSide( side === 'todo' ? '' : 'todo' ) } />
					<Button kind="ghost" icon="share-2" className="bk-share" label={ __( 'Show it to others', 'blocklify-ai' ) } onClick={ () => setDialog( { type: 'share' } ) } />
					<Button kind="ghost" icon="eye" onClick={ openPreview }>{ __( 'Preview', 'blocklify-ai' ) }</Button>
					<Menu label={ __( 'More', 'blocklify-ai' ) } items={ [
						{ icon: 'search', label: __( 'Search', 'blocklify-ai' ), run: () => setDialog( { type: 'palette' } ) },
						window.innerWidth <= 380 && history.future && { icon: 'redo-2', label: __( 'Redo', 'blocklify-ai' ), run: redo },
						window.innerWidth < 782 && { icon: 'eye', label: __( 'Preview in a new tab', 'blocklify-ai' ), run: openPreview },
						{ icon: 'replace', label: __( 'Find and replace', 'blocklify-ai' ), run: () => setDialog( { type: 'find' } ) },
						{ icon: 'share-2', label: __( 'Show it to others', 'blocklify-ai' ), run: () => setDialog( { type: 'share' } ) },
						{ icon: 'clock', label: __( 'Earlier versions', 'blocklify-ai' ), run: () => setDialog( { type: 'versions' } ) },
						{ icon: 'keyboard', label: __( 'Show all keys', 'blocklify-ai' ), run: () => setDialog( { type: 'keys' } ) },
					] } />
					<Button key={ 'save' + ( saved === 'saved' ? fresh : '' ) } className={ cx( 'bk-save', 'is-' + saved, saved === 'saved' && fresh && 'is-fresh' ) } icon={ saved === 'saved' ? 'check' : 'save' } label={ saved === 'saved' ? __( 'Everything is saved', 'blocklify-ai' ) : __( 'Save', 'blocklify-ai' ) } busy={ saved === 'saving' } disabled={ saved === 'saved' } onClick={ () => save() }>{ { saved: __( 'Saved', 'blocklify-ai' ), saving: __( 'Saving', 'blocklify-ai' ) }[ saved ] || __( 'Save', 'blocklify-ai' ) }</Button>
					<Button kind="primary" onClick={ () => setDialog( { type: 'launch' } ) }>{ doc.status === 'live' ? <><span className="bk-long">{ __( 'Launch changes', 'blocklify-ai' ) }</span><span className="bk-short">{ __( 'Launch', 'blocklify-ai' ) }</span></> : __( 'Launch', 'blocklify-ai' ) }</Button>
				</div>
			</div>

			<nav className="bk-rail" aria-label={ __( 'Studio', 'blocklify-ai' ) }>
				<div role="tablist" aria-orientation="vertical">
					{ [ [ 'pages', 'file-text', __( 'Pages', 'blocklify-ai' ) ], [ 'look', 'palette', __( 'Look', 'blocklify-ai' ) ], [ 'facts', 'store', __( 'Facts', 'blocklify-ai' ) ], [ 'shop', 'shopping-bag', __( 'Shop', 'blocklify-ai' ) ], ...partnerKinds().map( ( k ) => [ k, partnerWords[ k ].icon, partnerWords[ k ].title ] ), ...( lists.can_change || usesLists( doc, lists ) ? [ [ 'lists', 'list', __( 'Lists', 'blocklify-ai' ) ] ] : [] ) ].map( ( [ id, icon, name ] ) => <button key={ id } type="button" role="tab" aria-selected={ ( { page: 'pages', section: 'pages' }[ side ] || side ) === id } title={ side === id ? __( 'Close the panel', 'blocklify-ai' ) : undefined } onClick={ () => setSide( side === id ? '' : id ) }><Icon name={ icon } size={ 20 } />{ name }</button> ) }
				</div>
				<button type="button" className="bk-rail__add" onClick={ () => setDialog( { type: 'add', at: current && ! sectionBySlug[ current.section ]?.frame ? page.sections.indexOf( current ) + 1 : page.sections.length } ) }><Icon name="plus" size={ 20 } />{ __( 'Section', 'blocklify-ai' ) }</button>
			</nav>

			{ side && <aside className="bk-studio__panel" aria-label={ __( 'Panel', 'blocklify-ai' ) }>
				<div className="bk-panel__head">
					{ [ 'page', 'section' ].includes( side ) && <Button kind="ghost" small icon="arrow-left" label={ __( 'Back to the pages', 'blocklify-ai' ) } onClick={ () => setSide( 'pages' ) } /> }
					<h2 tabIndex={ -1 }>{ side === 'section' ? ( current ? sectionBySlug[ current.section ]?.title : { header: __( 'Header', 'blocklify-ai' ), footer: __( 'Footer', 'blocklify-ai' ) }[ selected ] || __( 'Section', 'blocklify-ai' ) ) : side === 'page' ? page.title : { pages: __( 'Pages', 'blocklify-ai' ), look: __( 'Look', 'blocklify-ai' ), facts: __( 'Facts', 'blocklify-ai' ), shop: __( 'Shop', 'blocklify-ai' ), lists: __( 'Lists', 'blocklify-ai' ), todo: __( 'To do', 'blocklify-ai' ), trips: partnerWords.trips.title, courses: partnerWords.courses.title }[ side ] }</h2>
					{ side === 'section' && current && ! sectionBySlug[ current.section ]?.frame && <Menu label={ __( 'More for this section', 'blocklify-ai' ) } items={ actions.ofSection( current.id ) } /> }
					<Button kind="ghost" small icon="x" label={ __( 'Close the panel', 'blocklify-ai' ) } onClick={ () => setSide( '' ) } />
				</div>
				{ side === 'section' && ( current
					? <Screen.Provider value={ { device, setDevice, styles: doc.styles, design: current.design, data: current.data, setBoxes } }><ToFacts.Provider value={ () => setSide( 'facts' ) }><Inspector key={ current.key || current.id } item={ current } doc={ doc } tab={ tab } setTab={ setTab } focus={ focus } setFocus={ ( f ) => {
						setFocus( f );
						canvas.current?.setEntry( entryOf( current.section, f ) );
					} } edit={ editSection } rename={ ( id, name ) => change( ( d ) => renameAnchor( d, id, name ), { draw: [ id ] } ) } draw={ draw } setDialog={ setDialog } changeLayout={ changeLayout } change={ change } showPart={ showPart } peek={ ( id ) => canvas.current?.peek( id ) } /></ToFacts.Provider></Screen.Provider>
					: <div className="bk-studio__scroll">{ isFrame( selected ) && doc.frame === 'own' ? <PartBar doc={ doc } which={ selected } change={ change } setDialog={ setDialog } showPart={ showPart } /> : <p className="bk-muted">{ __( 'Click a section on the page.', 'blocklify-ai' ) }</p> }</div> ) }
				{ side === 'page' && <PagePanel page={ page } doc={ doc } change={ change } setDialog={ setDialog } /> }
				{ [ 'pages', 'look', 'facts', 'shop', 'trips', 'courses', 'lists', 'todo' ].includes( side ) && <div className="bk-studio__scroll">
					{ side === 'pages' && ! knows && <p className="bk-tip"><Icon name="pencil" size={ 16 } />{ __( 'Click any text or photo on the page to change it.', 'blocklify-ai' ) }</p> }
						{ side === 'pages' && <Pages doc={ doc } page={ page } change={ change } open={ openPage } settings={ async ( id ) => {
						await openPage( id );
						setSide( 'page' );
					} } selected={ selected } pick={ ( id, e ) => {
						pick( id );
						e && intoPanel( e );
						canvas.current?.select( id, true );
					} } move={ moveSection } add={ () => setDialog( { type: 'add', at: page.sections.length } ) } setDialog={ setDialog } removeAnnounce={ () => removeSection( 'announce' ) } /> }
					{ side === 'look' && <><LookPanel doc={ doc } setStyles={ setStyles } />
						{ doc.frame === 'own' && doc.scope === 'site' && <ArticlesRow doc={ doc } change={ change } save={ stash } /> }
						<h3>{ __( 'Header and footer', 'blocklify-ai' ) }</h3>
						<Choice label={ __( 'Header and footer', 'blocklify-ai' ) } hideLabel value={ doc.frame } onChange={ ( v ) => {
							change( ( d ) => {
								d.frame = v;
							} );
							pick( '' );
							reloadFrame();
						} } options={ [ [ 'own', __( 'Of this website', 'blocklify-ai' ) ], [ 'theme', __( 'Of the theme', 'blocklify-ai' ) ] ] } />
						<p className="bk-muted">{ doc.frame === 'own' ? __( 'The pages do not need your theme and load nothing of it, so they look the same with every theme and open faster.', 'blocklify-ai' ) : __( 'Your theme shows its header, menu and footer around the pages.', 'blocklify-ai' ) }</p></> }
					{ side === 'facts' && <><p className="bk-muted">{ __( 'Write it once. It changes in every place on every page.', 'blocklify-ai' ) }</p><FactFields facts={ doc.facts } onChange={ ( f ) => setFacts( f ) } /></> }
					{ side === 'shop' && <ShopPanel doc={ doc } change={ change } save={ save } add={ ( slug ) => addSection( slug, current && ! sectionBySlug[ current.section ]?.frame ? page.sections.indexOf( current ) + 1 : page.sections.length, clone( sectionBySlug[ slug ].example ) ) } redraw={ () => draw( page.sections.filter( ( s ) => sectionBySlug[ s.section ]?.category === 'shop' ).map( ( s ) => s.id ) ) } /> }
					{ partnerWords[ side ] && <PartnerPanel key={ side } kind={ side } doc={ doc } change={ change } add={ ( slug ) => addSection( slug, current && ! sectionBySlug[ current.section ]?.frame ? page.sections.indexOf( current ) + 1 : page.sections.length, clone( sectionBySlug[ slug ].example ) ) } /> }
					{ side === 'lists' && <ListsPanel doc={ doc } add={ ( slug, list ) => addSection( slug, current && ! sectionBySlug[ current.section ]?.frame ? page.sections.indexOf( current ) + 1 : page.sections.length, { ...clone( sectionBySlug[ slug ].example ), list } ) } redraw={ () => draw( shown().filter( ( s ) => sectionBySlug[ s.section ]?.category === 'lists' ).map( ( s ) => s.id ) ) } /> }
					{ side === 'todo' && <>
						<Notes doc={ doc } share={ share } act={ shareAct } show={ show } />
						{ ( notes.length > 0 || share?.notes.length > 0 ) && <h3>{ __( 'Before you launch', 'blocklify-ai' ) }</h3> }
						<Left rows={ todo } />
						<Tips rows={ tips } undo={ undo } />
					</> }
				</div> }
			</aside> }

			<div className="bk-studio__stage" ref={ stageRef } data-device={ device } data-twin={ twin ? '' : undefined }>
				<div className="bk-studio__frame" style={ { width: width * scale, height: stage.height - 32 } }>
					<iframe key={ frameUrl } ref={ frame } src={ frameUrl } title={ sprintf( /* translators: %s: title of a page */ __( 'Page: %s', 'blocklify-ai' ), page.title ) } style={ { width, height: ( stage.height - 32 ) / scale, transform: `scale(${ scale })` } } onLoad={ attach } />
				</div>
				{ twin && <div className="bk-studio__frame is-phone" style={ { width: widths.mobile * small, height: Math.min( stage.height - 32, 844 * small ) } }>
					<iframe key={ frameUrl } ref={ twinFrame } src={ frameUrl } title={ __( 'The same page on a phone', 'blocklify-ai' ) } tabIndex="-1" style={ { width: widths.mobile, height: Math.min( ( stage.height - 32 ) / small, 844 ), transform: `scale(${ small })` } } onLoad={ attachMirror } />
				</div> }
				{ ready !== true && <div className="bk-studio__wait">{ ready === 'broken'
					? <Notice kind="error" action={ <Button small onClick={ () => window.location.reload() }>{ __( 'Reload', 'blocklify-ai' ) }</Button> }>{ __( 'The page could not be shown. Maybe the preview has expired, or the theme or another plugin stops it.', 'blocklify-ai' ) }</Notice>
					: <Spinner size={ 26 } /> }</div> }
			</div>

			{ dialog?.type === 'add' && <AddDialog doc={ doc } page={ page } onClose={ () => setDialog( null ) } onAnnounce={ () => {
				if ( doc.announce ) {
					setDialog( null );
					pick( 'announce' );
					setSide( 'section' );
				} else {
					setDialog( { type: 'announce' } );
				}
			} } onAdd={ ( slug, data, own ) => {
				setDialog( null );
				addSection( slug, dialog.at, data, own );
			} } /> }
			{ dialog?.type === 'menu' && <Dialog title={ __( 'Menu', 'blocklify-ai' ) } onClose={ () => setDialog( null ) }><MenuEditor doc={ doc } change={ change } peek={ () => {} } LinkField={ LinkField } PhotoField={ PhotoField } /></Dialog> }
			{ dialog?.type === 'parts' && <PartsDialog doc={ doc } change={ change } onClose={ () => setDialog( null ) } showPart={ showPart } /> }
			{ dialog?.type === 'announce' && <AnnounceDialog onClose={ () => setDialog( null ) } onPick={ ( slug ) => {
				setDialog( null );
				addAnnounce( slug );
			} } /> }
			{ dialog?.type === 'palette' && <Palette key={ dialog.id || 'all' } title={ dialog.id ? __( 'This section', 'blocklify-ai' ) : undefined } rows={ dialog.id ? actions.ofSection( dialog.id ) : actions.everything() } onClose={ () => setDialog( null ) } /> }
			{ menu && <PointMenu key={ menu.x + '-' + menu.y } x={ menu.x } y={ menu.y } onClose={ () => setMenu( null ) } groups={ pointGroups( menu ) } /> }
			{ dialog?.type === 'share' && <ShareDialog share={ share } act={ shareAct } save={ save } onClose={ () => setDialog( null ) } notes={ () => {
				setDialog( null );
				setSide( 'todo' );
			} } /> }
			{ dialog?.type === 'find' && <FindDialog doc={ doc } onClose={ () => setDialog( null ) } change={ ( fn ) => {
				change( fn );
				drawAll();
			} } show={ async ( { page: p, item, key } ) => {
				setDialog( null );
				if ( item ) {
					await show( p?.id, item.id );
					setSide( 'section' );
				} else if ( p ) {
					await openPage( p.id );
					setSide( 'page' );
				} else {
					setSide( key ? 'facts' : side );
				}
			} } /> }
			{ dialog?.type === 'alt' && <AltDialog ids={ dialog.ids } onClose={ () => setDialog( null ) } onDone={ () => {
				setDialog( null );
				drawAll();
				toast( __( 'The descriptions are saved in the media library.', 'blocklify-ai' ) );
			} } /> }
			{ dialog?.type === 'keys' && <Shortcuts onClose={ () => setDialog( null ) } /> }
			{ dialog?.type === 'keep' && findItem( doc, dialog.id ).item && <KeepDialog doc={ doc } item={ findItem( doc, dialog.id ).item } onClose={ () => setDialog( null ) } /> }
			{ dialog?.type === 'twins' && findItem( doc, dialog.id ).page && <TwinsDialog doc={ doc } { ...findItem( doc, dialog.id ) } change={ change } onClose={ () => setDialog( null ) } /> }
			{ dialog?.type === 'versions' && <Versions doc={ doc } pageId={ pageId } save={ save } onClose={ () => setDialog( null ) } restore={ ( old ) => {
				pick( '' );
				travelTo( restored( now.current.doc, old ) );
				toast( __( 'The earlier version is back.', 'blocklify-ai' ), { action: { label: __( 'Undo', 'blocklify-ai' ), run: undo } } );
			} } /> }
			{ dialog?.type === 'kind' && <KindDialog field={ listAt( findItem( doc, dialog.id ).item?.section, dialog.path.slice( 0, dialog.path.lastIndexOf( '.' ) ) ) } onClose={ () => setDialog( null ) } onPick={ ( kind ) => {
				setDialog( null );
				entry( dialog.id, dialog.path, 'add', { kind } );
			} } /> }
			{ dialog?.type === 'layout' && <LayoutDialog item={ findItem( doc, dialog.id ).item } onClose={ () => setDialog( null ) } onPick={ ( slug ) => {
				setDialog( null );
				changeLayout( dialog.id, slug );
			} } /> }
			{ dialog?.type === 'ai' && <AiDialog doc={ doc } id={ dialog.id } onClose={ () => setDialog( null ) } onDone={ ( section ) => {
				setDialog( null );
				editSection( dialog.id, ( s ) => {
					s.data = section.data;
				}, { sample: section.sample, draw: [ dialog.id ] } );
				toast( __( 'The AI has changed the section.', 'blocklify-ai' ), { action: { label: __( 'Undo', 'blocklify-ai' ), run: undo } } );
			} } /> }
			{ dialog?.type === 'photo' && findItem( doc, dialog.id ).item && <PhotoPicker value={ getAt( findItem( doc, dialog.id ).item.data, dialog.path ) } onClose={ () => setDialog( null ) } onPick={ ( v ) => editSection( dialog.id, ( s ) => setAt( s.data, dialog.path, v ), { sample: findItem( now.current.doc, dialog.id ).item.sample, draw: [ dialog.id ] } ) } /> }
			{ dialog?.type === 'launch' && <Launch doc={ doc } save={ save } onClose={ () => setDialog( null ) } show={ ( p, id ) => {
				setDialog( null );
				show( p, id );
			} } facts={ () => {
				setDialog( null );
				setSide( 'facts' );
			} } onLaunched={ async () => {
				const { site } = await api( 'GET', '/sites/' + doc.id );
				rev.current = site.rev;
				const fresh = Object.fromEntries( site.pages.map( ( p ) => [ p.id, p ] ) );
				api( 'GET', '/lists' ).then( ( l ) => update( { lists: l } ) ).catch( () => {} );
				const next = { ...now.current.doc, status: site.status, pages: now.current.doc.pages.map( ( p ) => ( { ...p, live: fresh[ p.id ]?.live, post_id: fresh[ p.id ]?.post_id } ) ) };
				now.current.doc = next;
				setDoc( next );
			} } /> }
			{ dialog?.type === 'leave' && <Dialog title={ __( 'Save your changes?', 'blocklify-ai' ) } onClose={ () => setDialog( null ) } footer={ <>
				<Button onClick={ async () => {
					clearTimeout( timer.current );
					await saving.current;
					dirty.current = loose.current = false;
					await api( 'DELETE', `/sites/${ first.id }/draft` ).catch( () => {} );
					go( '' );
				} }>{ __( 'Leave without saving', 'blocklify-ai' ) }</Button>
				<Button kind="primary" icon="save" busy={ saved === 'saving' } onClick={ async () => {
					await save() ? go( '' ) : setDialog( null );
				} }>{ __( 'Save and leave', 'blocklify-ai' ) }</Button>
			</> }><p>{ __( 'Without saving, the website stays in the studio as it was when you last saved it. Visitors see no change until you launch.', 'blocklify-ai' ) }</p></Dialog> }
			{ conflict && <Dialog title={ __( 'Changed in another window', 'blocklify-ai' ) } locked onClose={ () => {} } footer={ <>
				<Button onClick={ async () => {
					dirty.current = loose.current = false;
					await api( 'DELETE', `/sites/${ first.id }/draft` ).catch( () => {} );
					window.location.reload();
				} }>{ __( 'Take the other version', 'blocklify-ai' ) }</Button>
				<Button kind="primary" onClick={ () => {
					setConflict( false );
					save( true );
				} }>{ __( 'Keep what I see here', 'blocklify-ai' ) }</Button>
			</> }><p>{ __( 'Someone, maybe you in another tab, has saved this website in the meantime. Only one version can stay.', 'blocklify-ai' ) }</p></Dialog> }
			<Assistant now={ now } change={ change } show={ show } setStyles={ setStyles } changeLayout={ changeLayout } travelTo={ travelTo } selected={ selected } page={ page } />
		</div>
	);
};

/* ---- Left: pages ---- */

const Pages = ( { doc, page, change, open, settings, selected, pick, move, add, setDialog, removeAnnounce } ) => {
	const [ remove, setRemove ] = useState( null );
	const edit = ( id, fn ) => {
		change( ( d ) => fn( d.pages.find( ( p ) => p.id === id ), d ) );
	};
	const movePage = ( i, by ) => {
		change( ( d ) => {
			d.pages.splice( i + by, 0, ...d.pages.splice( i, 1 ) );
		} );
	};
	return <>
		<ul className="bk-pages">
			{ doc.pages.map( ( p, i ) => (
				<li key={ p.id } className={ p.id === page.id ? 'is-on' : '' }>
					<div className="bk-pages__row">
						<button type="button" onClick={ () => open( p.id ) } aria-current={ p.id === page.id ? 'page' : undefined }><Icon name={ p.home ? 'house' : 'file-text' } size={ 16 } /><span>{ p.title }</span>{ ! p.menu && <small>{ __( 'not in the menu', 'blocklify-ai' ) }</small> }{ p.live?.changed && <small>{ __( 'changed in the editor', 'blocklify-ai' ) }</small> }</button>
						<Menu label={ sprintf( __( 'More for %s', 'blocklify-ai' ), p.title ) } items={ [
							{ icon: 'settings', label: __( 'Name, address, search engines', 'blocklify-ai' ), run: () => settings( p.id ) },
							i > 0 && { icon: 'arrow-up', label: __( 'Move up', 'blocklify-ai' ), run: () => movePage( i, -1 ) },
							i < doc.pages.length - 1 && { icon: 'arrow-down', label: __( 'Move down', 'blocklify-ai' ), run: () => movePage( i, 1 ) },
							! p.home && doc.scope === 'site' && { icon: 'house', label: __( 'Make it the home page', 'blocklify-ai' ), run: () => {
								edit( p.id, ( x, d ) => d.pages.forEach( ( y ) => {
									y.home = y === x;
								} ) );
							} },
							{ icon: 'menu', label: p.menu ? __( 'Take out of the menu', 'blocklify-ai' ) : __( 'Put in the menu', 'blocklify-ai' ), run: () => {
								edit( p.id, ( x ) => {
									x.menu = ! x.menu;
								} );
							} },
							{ icon: 'copy', label: __( 'Duplicate', 'blocklify-ai' ), run: () => {
								const copy = { ...clone( p ), id: uid(), slug: '', home: false, post_id: 0, live: null, title: sprintf( __( '%s (copy)', 'blocklify-ai' ), p.title ) };
								copy.sections.forEach( ( s ) => {
									s.id = uid();
								} );
								change( ( d ) => {
									d.pages.splice( i + 1, 0, copy );
								} );
								open( copy.id );
							} },
							p.live && { icon: 'external-link', label: __( 'See it live', 'blocklify-ai' ), href: p.live.url, blank: true },
							p.live && { icon: 'pencil', label: __( 'Open in the block editor', 'blocklify-ai' ), href: p.live.edit, blank: true },
							doc.pages.length > 1 && { icon: 'trash-2', label: __( 'Remove', 'blocklify-ai' ), danger: true, run: () => setRemove( p ) },
						] } />
					</div>
					{ p.id === page.id && (
						<ol className="bk-outline">
							{ doc.frame === 'own' && <li className={ cx( 'is-frame', selected === 'header' && 'is-on' ) }><button type="button" onClick={ ( e ) => pick( 'header', e ) }><Icon name="panel-top" size={ 14 } /><span>{ __( 'Header', 'blocklify-ai' ) }</span></button></li> }
							{ p.sections.map( ( s, n ) => (
								<li key={ s.id } className={ selected === s.id ? 'is-on' : '' } draggable onDragStart={ ( e ) => e.dataTransfer.setData( 'text/plain', n ) } onDragOver={ ( e ) => {
									e.preventDefault();
									e.currentTarget.dataset.over = '1';
								} } onDragLeave={ ( e ) => delete e.currentTarget.dataset.over } onDrop={ ( e ) => {
									e.preventDefault();
									delete e.currentTarget.dataset.over;
									const from = Number( e.dataTransfer.getData( 'text/plain' ) );
									p.sections[ from ] && from !== n && move( p.sections[ from ].id, n - from );
								} }>
									<button type="button" onClick={ ( e ) => pick( s.id, e ) }><Icon name="grip-vertical" size={ 14 } /><span>{ titleOf( s ) }</span>{ s.twin && <b title={ __( 'Stands on several pages', 'blocklify-ai' ) }><Icon name="layers" size={ 13 } /></b> }{ s.design.when && <b title={ sprintf( /* translators: %s: for example: until May 3, 2027 */ __( 'Not always shown: %s', 'blocklify-ai' ), whenWords( s.design.when ) ) }><Icon name="clock" size={ 13 } /></b> }{ s.sample && <i title={ __( 'Still has sample text', 'blocklify-ai' ) } /> }</button>
								</li>
							) ) }
							<li><Button small kind="ghost" icon="plus" onClick={ add }>{ __( 'Add section', 'blocklify-ai' ) }</Button></li>
							{ doc.frame === 'own' && <li className={ cx( 'is-frame', selected === 'footer' && 'is-on' ) }><button type="button" onClick={ ( e ) => pick( 'footer', e ) }><Icon name="panel-bottom" size={ 14 } /><span>{ __( 'Footer', 'blocklify-ai' ) }</span></button></li> }
						</ol>
					) }
				</li>
			) ) }
		</ul>
		<Button icon="plus" onClick={ () => {
			const id = uid();
			const hero = sectionBySlug[ 'hero-plain' ];
			change( ( d ) => {
				const name = __( 'New page', 'blocklify-ai' );
				let title = name;
				for ( let n = 2; d.pages.some( ( p ) => p.title === title ); n++ ) {
					title = name + ' ' + n;
				}
				d.pages.push( { id, title, slug: '', home: false, menu: true, seo: { title: '', description: '' }, sections: [ { id: uid(), section: 'hero-plain', data: { ...clone( hero.example ), title }, design: { tone: hero.tone, space: 'normal', width: 'normal', hide: [] }, sample: true } ] } );
			} );
			open( id );
		} }>{ __( 'New page', 'blocklify-ai' ) }</Button>
		{ doc.scope === 'site' && <div className="bk-every">
			<h3>{ __( 'Menu', 'blocklify-ai' ) }</h3>
			<p className="bk-muted">{ __( 'Put entries below others, add links, or open a wide area with columns and a photo.', 'blocklify-ai' ) }</p>
			<Button small icon="menu" onClick={ () => ( doc.frame === 'own' ? pick( 'header' ) : setDialog( { type: 'menu' } ) ) }>{ __( 'Arrange the menu', 'blocklify-ai' ) }</Button>
		</div> }
		<div className="bk-every">
			<h3>{ __( 'Announcement', 'blocklify-ai' ) }</h3>
			{ doc.announce ? <div className={ cx( 'bk-pages__row', selected === 'announce' && 'is-on' ) }>
				<button type="button" onClick={ () => pick( 'announce' ) }><Icon name="megaphone" size={ 16 } /><span>{ titleOf( doc.announce ) || __( 'Announcement', 'blocklify-ai' ) }</span><small>{ sectionBySlug[ doc.announce.section ]?.title }</small></button>
				<span><Button small kind="ghost" icon="trash-2" label={ __( 'Remove the announcement', 'blocklify-ai' ) } onClick={ removeAnnounce } /></span>
			</div> : <>
				<p className="bk-muted">{ __( 'News, an offer or a sign-up, as a bar or a small window on your pages.', 'blocklify-ai' ) }</p>
				<Button small icon="megaphone" onClick={ () => setDialog( { type: 'announce' } ) }>{ __( 'Add an announcement', 'blocklify-ai' ) }</Button>
			</> }
		</div>
		{ remove && <Confirm title={ sprintf( __( 'Remove "%s"?', 'blocklify-ai' ), remove.title ) } yes={ __( 'Remove', 'blocklify-ai' ) } danger onClose={ () => setRemove( null ) } onYes={ async () => {
			change( ( d ) => {
				d.pages = d.pages.filter( ( p ) => p.id !== remove.id );
				if ( doc.scope === 'site' && ! d.pages.some( ( p ) => p.home ) ) {
					d.pages[ 0 ].home = true;
				}
			} );
			if ( remove.id === page.id ) {
				open( doc.pages.find( ( p ) => p.id !== remove.id ).id );
			}
		} }><p>{ remove.live ? __( 'It goes away in the studio. The page it has launched stays on your site until you delete it under Pages.', 'blocklify-ai' ) : __( 'You can bring it back with Undo.', 'blocklify-ai' ) }</p></Confirm> }
	</>;
};

/* ---- Left: look ---- */

/* Everything of a look, and what is not a matter of taste stays. */
const lookOf = ( l, s ) => ( { ...l.styles, space: s.space, width: s.width, motion: s.motion, whole_site: s.whole_site } );

const LookPanel = ( { doc, setStyles } ) => {
	const { ai } = useStore();
	const s = doc.styles;
	const c = s.colors;
	const [ wish, setWish ] = useState( '' );
	const [ state, setState ] = useState( {} );
	const look = boot.looks.find( ( l ) => JSON.stringify( l.styles.colors ) === JSON.stringify( c ) && l.styles.font_heading === s.font_heading );
	const weak = weakColors( c );
	const names = Object.fromEntries( roles );
	const fonts = boot.fonts.map( ( f ) => [ f.id, f.title ] );
	const ask = async () => {
		setState( { busy: true } );
		try {
			const data = await api( 'POST', '/ai/styles', { site: doc, wish } );
			setStyles( data.styles.styles, { css: data.styles.css } );
			update( { ai: { ...store.ai, usage: data.usage } } );
			setState( {} );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};
	return <>
		<Looks value={ look?.id } onPick={ ( l ) => setStyles( lookOf( l, s ), { css: l.css } ) } />
		{ boot.can.ai && ai.ready && <div className="bk-ask">
			<Text label={ __( 'Or describe the mood', 'blocklify-ai' ) } value={ wish } onChange={ setWish } placeholder={ __( 'Calm, like a morning by the sea', 'blocklify-ai' ) } />
			<Button small icon="sparkles" busy={ state.busy } disabled={ ! wish.trim() } onClick={ ask }>{ __( 'Suggest colours', 'blocklify-ai' ) }</Button>
			{ state.error && <Notice kind="error">{ state.error }</Notice> }
		</div> }
		<h3>{ __( 'Fine tuning', 'blocklify-ai' ) }</h3>
		<div className="bk-folds">
		<Fold title={ __( 'Colours', 'blocklify-ai' ) } start><div className="bk-colors">{ roles.map( ( [ role, name ] ) => <label key={ role }><input type="color" value={ c[ role ] } onChange={ ( e ) => setStyles( { colors: { ...c, [ role ]: e.target.value } }, { key: 'color-' + role } ) } /><span>{ name }</span></label> ) }</div>
		{ weak.map( ( [ a, b ] ) => <Notice key={ a + b } kind="warning">{ sprintf( /* translators: 1, 2: names of colours */ __( '"%1$s" is hard to read on "%2$s".', 'blocklify-ai' ), names[ a ], names[ b ] ) }</Notice> ) }
		<OwnColors styles={ s } setStyles={ setStyles } /></Fold>
		<Fold title={ __( 'Fonts', 'blocklify-ai' ) }>
		<Select label={ __( 'Titles', 'blocklify-ai' ) } value={ s.font_heading } onChange={ ( v ) => setStyles( { font_heading: v } ) } options={ fonts } />
		<Range label={ __( 'Weight of titles', 'blocklify-ai' ) } min={ 400 } max={ 800 } step={ 100 } value={ s.heading_weight } onChange={ ( v ) => setStyles( { heading_weight: v }, { key: 'weight' } ) } />
		<Select label={ __( 'Text', 'blocklify-ai' ) } value={ s.font_body } onChange={ ( v ) => setStyles( { font_body: v } ) } options={ fonts } />
		<OwnFonts styles={ s } setStyles={ setStyles } /></Fold>
		<Fold title={ __( 'Corners, space, width', 'blocklify-ai' ) }>
		<Range label={ __( 'Corners of photos and boxes', 'blocklify-ai' ) } min={ 0 } max={ 40 } unit="px" value={ s.radius } onChange={ ( v ) => setStyles( { radius: v }, { key: 'radius' } ) } />
		<Range label={ __( 'Corners of buttons', 'blocklify-ai' ) } min={ 0 } max={ 30 } unit="px" value={ Math.min( 30, s.button_radius ) } onChange={ ( v ) => setStyles( { button_radius: v >= 30 ? 999 : v }, { key: 'button' } ) } />
		<Choice label={ __( 'Space between sections', 'blocklify-ai' ) } value={ s.space } onChange={ ( v ) => setStyles( { space: v } ) } options={ [ [ 'compact', __( 'Little', 'blocklify-ai' ) ], [ 'normal', __( 'Normal', 'blocklify-ai' ) ], [ 'airy', __( 'Much', 'blocklify-ai' ) ] ] } />
		<Toggle label={ __( 'Gentle movement', 'blocklify-ai' ) } help={ __( 'Sections rise a little as people scroll. It needs no script and costs no speed.', 'blocklify-ai' ) } checked={ !! s.motion } onChange={ ( v ) => setStyles( { motion: v } ) } />
		<Range label={ __( 'Width of the content', 'blocklify-ai' ) } min={ 760 } max={ 1600 } step={ 20 } unit="px" value={ s.width } onChange={ ( v ) => setStyles( { width: v }, { key: 'width' } ) } /></Fold>
		<LookMore styles={ s } setStyles={ setStyles } />
		</div>
	</>;
};

/* ---- Right: page ---- */

/* The way to a finished website: what is left, one click from the place where it is done. */
/* Whether a form sends its mail to the address in the settings. */
const hasMail = ( doc ) => {
	const look = ( fields, data ) => Object.entries( fields ).some( ( [ name, field ] ) => name === 'mailto' ? isShown( field, data ) && ! data[ name ] : field.type === 'items' && ( data[ name ] || [] ).some( ( x ) => look( field.fields, x ) ) );
	return [ ...doc.pages.flatMap( ( p ) => p.sections ), ...allFrames( doc ), ...( doc.announce ? [ doc.announce ] : [] ) ].some( ( x ) => sectionBySlug[ x.section ] && look( sectionBySlug[ x.section ].fields, x.data ) );
};

/* Pages nobody has named yet, and addresses that were only made from the name. */
const isUnnamed = ( title ) => title.replace( / \d+$/, '' ) === __( 'New page', 'blocklify-ai' );
const sameAddress = ( slug, title ) => {
	const plain = ( t ) => t.normalize( 'NFD' ).toLowerCase().replace( /[^\p{L}\p{N}]+/gu, '-' ).replace( /^-|-$/g, '' ).replace( /-\d+$/, '' );
	try {
		return plain( decodeURIComponent( slug ) ) === plain( title );
	} catch ( e ) {
		return false;
	}
};

const useTodo = ( doc, show, facts, openShop, open ) => {
	const { shop, news } = useStore();
	const sells = shop.plugin && ! shop.total && doc.pages.some( ( p ) => p.sections.some( ( s ) => sectionBySlug[ s.section ]?.category === 'shop' ) );
	const todo = useMemo( () => check( doc ), [ doc ] );
	return [
		todo.facts.length && { key: 'facts', icon: 'info', text: sprintf( /* translators: %s: list such as "Phone, Email" */ __( 'Fill in: %s', 'blocklify-ai' ), factList( todo.facts ) ), run: facts },
		...todo.samples.map( ( { page, item } ) => ( { key: 's' + item.id, icon: 'pencil', text: sprintf( /* translators: 1: title of a section, 2: title of a page */ __( 'Replace the sample in "%1$s" (%2$s)', 'blocklify-ai' ), titleOf( item ), page.title ), run: () => show( page.id, item.id ) } ) ),
		...todo.nowhere.map( ( { page, item, text }, i ) => ( { key: 'n' + i, icon: 'link', text: sprintf( /* translators: %s: text of a button or an entry of the menu */ __( 'Say where "%s" leads', 'blocklify-ai' ), text ), run: () => show( page.id, item.id ) } ) ),
		...todo.empty.map( ( page ) => ( { key: 'e' + page.id, icon: 'file-text', text: sprintf( /* translators: %s: title of a page */ __( 'Add a section to the empty page "%s"', 'blocklify-ai' ), page.title ), run: () => show( page.id, '' ) } ) ),
		...todo.unnamed.map( ( page ) => ( { key: 'u' + page.id, icon: 'file-text', text: sprintf( /* translators: %s: title of a page, such as "New page" */ __( 'Give the page "%s" a name for the menu', 'blocklify-ai' ), page.title ), run: async () => {
			await show( page.id, '' );
			open( 'page' );
		} } ) ),
		...todo.gone.map( ( { page, item } ) => ( { key: 'g' + item.id, icon: 'list', text: sprintf( /* translators: 1: title of a section, 2: title of a page */ __( 'The list of "%1$s" (%2$s) was removed. Choose another one.', 'blocklify-ai' ), titleOf( item ), page.title ), run: () => show( page.id, item.id ) } ) ),
		...todo.mails.map( ( { page, item, text } ) => ( { key: 'm' + item.id, icon: 'mail', text: sprintf( /* translators: %s: what was written as an email address */ __( 'Check where the mail of a form goes: %s', 'blocklify-ai' ), text ), run: () => show( page.id, item.id ) } ) ),
		...todo.off.map( ( [ name, all ] ) => ( { key: 'o' + name, icon: 'plug', text: offText( name, all.length ), run: () => ( boot.can.plugins ? window.open( boot.urls.plugins, '_blank' ) : show( all[ 0 ].page.id, all[ 0 ].item.id ) ) } ) ),
		...saleNotes( doc ).map( ( n ) => ( { key: n.key, icon: 'triangle-alert', text: n.text, run: () => window.open( n.url, '_blank' ) } ) ),
		sells && { key: 'shop', icon: 'shopping-bag', text: __( 'Put the first product in your shop', 'blocklify-ai' ), run: openShop },
		...emptyPartners( doc ).map( ( k ) => ( { key: k, icon: partnerWords[ k ].icon, text: partnerWords[ k ].first, run: () => open( k ) } ) ),
		! news.total && news.add && hasNews( doc ) && { key: 'news', icon: 'newspaper', text: __( 'Write your first article', 'blocklify-ai' ), run: () => window.open( news.add, '_blank' ) },
	].filter( Boolean );
};

const Left = ( { rows } ) => rows.length
	? <><p className="bk-muted">{ __( 'Nothing here stops you. These are the places that still need you.', 'blocklify-ai' ) }</p><ul className="bk-left">{ rows.map( ( r ) => <li key={ r.key }><button type="button" onClick={ r.run }><Icon name={ r.icon } size={ 16 } /><span>{ r.text }</span><Icon name="chevron-right" size={ 15 } /></button></li> ) }</ul></>
	: <div className="bk-ready"><Icon name="check" size={ 22 } /><strong>{ __( 'Ready to launch', 'blocklify-ai' ) }</strong><p className="bk-muted">{ __( 'No sample text, no empty page, and every button leads somewhere.', 'blocklify-ai' ) }</p></div>;

const Todo = ( { count, on, onClick } ) => <button type="button" className={ cx( 'bk-todo', ! count && 'is-done' ) } aria-pressed={ on } onClick={ onClick }>{ count ? <b>{ count }</b> : <Icon name="check" size={ 15 } /> }<span>{ count ? __( 'to do', 'blocklify-ai' ) : __( 'Ready', 'blocklify-ai' ) }</span></button>;

const PagePanel = ( { page, doc, change, setDialog } ) => {
	const { ai } = useStore();
	const [ state, setState ] = useState( {} );
	const set = ( fn, key ) => change( ( d ) => fn( d.pages.find( ( p ) => p.id === page.id ) ), { key: page.id + key } );
	const title = page.seo.title || `${ page.title } – ${ doc.facts.name || doc.title }`;
	return <div className="bk-studio__scroll">
		<Text label={ __( 'Name in the menu', 'blocklify-ai' ) } value={ page.title } onChange={ ( v ) => set( ( p ) => {
			p.title = v;
		}, 'title' ) } />
		<Text label={ __( 'Last part of the address', 'blocklify-ai' ) } value={ page.slug } onChange={ ( v ) => set( ( p ) => {
			p.slug = v.toLowerCase().replace( /\s+/g, '-' );
		}, 'slug' ) } help={ page.home ? __( 'As the front page it stands at the main address of your site.', 'blocklify-ai' ) : '' } />
		{ doc.frame === 'own' && <><h3>{ __( 'Header and footer', 'blocklify-ai' ) }</h3>
			<PartSelect doc={ doc } spot={ { page: page.id } } which="header" label={ __( 'Header', 'blocklify-ai' ) } change={ change } />
			<PartSelect doc={ doc } spot={ { page: page.id } } which="footer" label={ __( 'Footer', 'blocklify-ai' ) } change={ change } />
			<Button small icon="layout-grid" onClick={ () => setDialog( { type: 'parts' } ) }>{ __( 'All pages at a glance', 'blocklify-ai' ) }</Button></> }
		<h3>{ __( 'In search results', 'blocklify-ai' ) }</h3>
		<div className="bk-serp"><small>{ boot.urls.home.replace( /^https?:\/\//, '' ) }{ page.home ? '' : page.slug }</small><strong>{ title }</strong><p>{ page.seo.description || __( 'Search engines choose a text from the page until you write one here.', 'blocklify-ai' ) }</p></div>
		<Text label={ __( 'Title', 'blocklify-ai' ) } value={ page.seo.title } onChange={ ( v ) => set( ( p ) => {
			p.seo.title = v;
		}, 'seot' ) } help={ sprintf( /* translators: 1: number of letters, 2: recommended most */ __( '%1$d letters; up to %2$d are shown.', 'blocklify-ai' ), page.seo.title.length, 60 ) } />
		<Text long label={ __( 'Description', 'blocklify-ai' ) } value={ page.seo.description } onChange={ ( v ) => set( ( p ) => {
			p.seo.description = v;
		}, 'seod' ) } help={ sprintf( /* translators: 1: number of letters, 2: recommended most */ __( '%1$d letters; up to %2$d are shown.', 'blocklify-ai' ), page.seo.description.length, 155 ) } />
		{ boot.can.ai && ai.ready && <Button small icon="sparkles" busy={ state.busy } onClick={ async () => {
			setState( { busy: true } );
			try {
				const data = await api( 'POST', '/ai/seo', { site: doc, page: page.id } );
				set( ( p ) => {
					p.seo = { ...p.seo, ...data.seo };
				}, 'seoai' );
				update( { ai: { ...store.ai, usage: data.usage } } );
				setState( {} );
			} catch ( e ) {
				setState( { error: e.message } );
			}
		} }>{ __( 'Write both with AI', 'blocklify-ai' ) }</Button> }
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
		<Toggle label={ __( 'Keep it out of search results', 'blocklify-ai' ) } help={ __( 'For pages such as a thank-you page. Everybody with the address can still open it.', 'blocklify-ai' ) } checked={ !! page.seo.hide } onChange={ ( v ) => set( ( p ) => {
			p.seo.hide = v;
		}, 'seoh' ) } />
		<h3>{ __( 'When somebody shares the page', 'blocklify-ai' ) }</h3>
		{ boot.seo_plugin ? <p className="bk-muted">{ __( 'Your SEO plugin looks after the picture and the text that networks show.', 'blocklify-ai' ) }</p> : <>
			<ShareCard title={ page.seo.title || ( page.home ? doc.facts.name || doc.title : page.title ) } text={ page.seo.description } photo={ page.seo.image || firstPhoto( page ) } />
			<PhotoField label={ __( 'Picture', 'blocklify-ai' ) } value={ page.seo.image || '' } onChange={ ( v ) => set( ( p ) => {
				p.seo.image = v;
			}, 'seoi' ) } />
			{ page.seo.image ? <Button small icon="rotate-ccw" onClick={ () => set( ( p ) => {
				p.seo.image = '';
			}, 'seoi' ) }>{ __( 'Take the first photo of the page', 'blocklify-ai' ) }</Button> : <p className="bk-muted">{ __( 'Without a choice it is the first photo of the page.', 'blocklify-ai' ) }</p> }
		</> }
	</div>;
};

/* The first photo that stands in the page. */
const firstPhoto = ( page ) => {
	const look = ( fields, data ) => {
		for ( const [ name, field ] of Object.entries( fields || {} ) ) {
			const value = data?.[ name ];
			const found = field.type === 'photo' ? value : field.type === 'items' ? ( value || [] ).map( ( x ) => look( field.fields, x ) ).find( Boolean ) : '';
			if ( found && isShown( field, data ) ) {
				return found;
			}
		}
		return '';
	};
	return page.sections.map( ( s ) => look( sectionBySlug[ s.section ]?.fields, s.data ) ).find( Boolean ) || '';
};

/* Like the cards of networks and messengers. */
const ShareCard = ( { title, text, photo } ) => {
	const url = usePhoto( photo );
	return <div className="bk-sharecard">{ url ? <img src={ url } alt="" /> : <span><Icon name="image" size={ 24 } /></span> }<div><small>{ boot.urls.home.replace( /^https?:\/\//, '' ).replace( /\/$/, '' ) }</small><strong>{ title }</strong>{ text && <p>{ text }</p> }</div></div>;
};

/* ---- Right: section ---- */

const LinkField = ( { label, value, onChange, doc } ) => {
	const pages = places( doc );
	const known = placeOf( doc, value );
	/* An example may lead to a page this website does not have yet. It works as soon as there is one with this name. */
	const missing = value.startsWith( 'page:' ) && ! pages.some( ( [ v ] ) => v === known || v === value );
	if ( missing ) {
		pages.push( [ value, sprintf( /* translators: %s: name of a page */ __( 'Page "%s", which is not there yet', 'blocklify-ai' ), value.slice( 5 ).replace( /#.*/, '' ) ) ] );
	}
	const kind = pages.some( ( [ v ] ) => v === known ) ? known : pages.some( ( [ v ] ) => v === value ) || [ '', 'tel:{phone}', 'mailto:{email}', '{shop}', '#bk-announce', ...partnerPlaces().map( ( [ v ] ) => v ) ].includes( value ) ? value : 'url';
	const [ own, setOwn ] = useState( kind === 'url' );
	return <>
		<Select label={ label } value={ own ? 'url' : kind } onChange={ ( v ) => {
			setOwn( v === 'url' );
			onChange( v === 'url' ? '' : v );
		} } options={ [ [ '', __( 'Nowhere yet', 'blocklify-ai' ) ], ...pages, [ 'tel:{phone}', __( 'Call the phone number', 'blocklify-ai' ) ], [ 'mailto:{email}', __( 'Write an email', 'blocklify-ai' ) ], [ '{shop}', __( 'Shop', 'blocklify-ai' ) ], ...partnerPlaces(), ...( value === '#bk-announce' || ( doc.announce && doc.announce.section !== 'notice-bar' ) ? [ [ '#bk-announce', __( 'Open the announcement', 'blocklify-ai' ) ] ] : [] ), [ 'url', __( 'Another address', 'blocklify-ai' ) ] ] } />
		{ own && <Text type="url" label={ __( 'Address', 'blocklify-ai' ) } value={ value } placeholder="https://" onChange={ onChange } /> }
	</>;
};

const PhotoField = ( { label, value, onChange } ) => {
	const [ open, setOpen ] = useState( false );
	const url = usePhoto( value );
	return (
		<div className="bk-field">
			<span className="bk-field__label">{ label }</span>
			<button type="button" className="bk-photo" onClick={ () => setOpen( true ) }>{ url ? <img src={ url } alt="" /> : <Icon name="image" size={ 22 } /> }<span>{ value ? __( 'Change photo', 'blocklify-ai' ) : __( 'Add a photo', 'blocklify-ai' ) }</span></button>
			{ open && <PhotoPicker value={ value } onClose={ () => setOpen( false ) } onPick={ onChange } /> }
		</div>
	);
};

const AiText = ( { value, onChange, doc } ) => {
	const { ai } = useStore();
	const [ open, setOpen ] = useState( false );
	const [ wish, setWish ] = useState( '' );
	const [ state, setState ] = useState( {} );
	const latest = useLatest( value );
	const run = async ( action ) => {
		setState( { busy: action || 'wish' } );
		try {
			const data = await api( 'POST', '/ai/text', { text: value, action, wish, about: [ doc.facts.name || doc.title, doc.facts.tagline, doc.brief ].filter( Boolean ).join( '\n' ) } );
			update( { ai: { ...store.ai, usage: data.usage } } );
			if ( latest.current !== value ) {
				setState( { error: __( 'You have changed the text in the meantime, so it stays as you wrote it.', 'blocklify-ai' ) } );
				return;
			}
			onChange( toHtml( data.text ) );
			toast( __( 'The AI has changed the text.', 'blocklify-ai' ), { action: { label: __( 'Undo', 'blocklify-ai' ), run: () => onChange( value ) } } );
			setState( {} );
			setOpen( false );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};
	if ( ! boot.can.ai || ! ai.ready ) {
		return null;
	}
	return <div className="bk-aitext">
		<button type="button" aria-expanded={ open } onClick={ () => setOpen( ! open ) }><Icon name="sparkles" size={ 14 } />{ __( 'Improve', 'blocklify-ai' ) }</button>
		{ open && <div>
			{ Object.entries( ai.actions ).map( ( [ id, name ] ) => <Button key={ id } small busy={ state.busy === id } disabled={ !! state.busy } onClick={ () => run( id ) }>{ name }</Button> ) }
			<form onSubmit={ ( e ) => {
				e.preventDefault();
				e.stopPropagation();
				wish.trim() && run( '' );
			} }><input type="text" value={ wish } onChange={ ( e ) => setWish( e.target.value ) } placeholder={ __( 'Or say it in your words', 'blocklify-ai' ) } aria-label={ __( 'Or say it in your words', 'blocklify-ai' ) } /><Button small type="submit" icon="arrow-right" label={ __( 'Go', 'blocklify-ai' ) } busy={ state.busy === 'wish' } disabled={ ! wish.trim() || !! state.busy } /></form>
			{ state.error && <Notice kind="error">{ state.error }</Notice> }
		</div> }
	</div>;
};

/* Blocks made in the block editor. */
const PatternField = ( { label, value, onChange } ) => {
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( '' );
	const load = () => api( 'GET', '/patterns' ).then( ( d ) => {
		setData( d );
		setError( '' );
	} ).catch( ( e ) => setError( e.message ) );
	useEffect( () => {
		load();
		// Back from the block editor in the other tab: the new one is there.
		window.addEventListener( 'focus', load );
		return () => window.removeEventListener( 'focus', load );
	}, [] );
	if ( error || ! data ) {
		return error ? <Notice kind="error" action={ <Button small onClick={ load }>{ __( 'Try again', 'blocklify-ai' ) }</Button> }>{ error }</Notice> : <Spinner />;
	}
	const mine = data.patterns.find( ( p ) => p.id === value );
	return <>
		{ data.patterns.length > 0 && <Select label={ label } value={ value || '' } onChange={ ( v ) => onChange( Number( v ) || 0 ) } options={ [ [ '', __( 'Choose', 'blocklify-ai' ) ], ...data.patterns.map( ( p ) => [ p.id, p.title ] ) ] } /> }
		<p className="bk-muted">{ __( 'Make it in the block editor with any block, such as a video, a map or the form of a plugin, and save it. Then choose it here. A change there shows everywhere it stands.', 'blocklify-ai' ) }</p>
		<div className="bk-row">
			{ data.add && <Button small icon="plus" href={ data.add } target="_blank">{ __( 'Make a new one', 'blocklify-ai' ) }</Button> }
			{ mine?.edit && <Button small icon="pencil" href={ mine.edit } target="_blank">{ __( 'Edit it', 'blocklify-ai' ) }</Button> }
		</div>
	</>;
};

/* The standard comes first in the data, but sizes are read from small to large. */
const sizes = [ 'small', 'normal', 'large', 'huge' ];
const inOrder = ( list ) => ( list.includes( 'normal' ) && list.every( ( c ) => sizes.includes( c ) ) ? sizes.filter( ( c ) => list.includes( c ) ) : list );

const ToFacts = createContext( () => {} );

/* A text that is one of the facts: shown as what it says, not as a code. */
const FactField = ( { label, name, value, here, onOwn } ) => {
	const open = useContext( ToFacts );
	return <div data-field={ here } className="bk-fieldbox">
		<span className="bk-field__label">{ label }</span>
		<div className="bk-fact">
			<Icon name="store" size={ 16 } />
			<span className={ value ? '' : 'is-empty' }>{ value || boot.fact_labels[ name ] }</span>
			<Button small label={ sprintf( /* translators: %s: name of a fact, for example Your email */ __( 'Change in the facts: %s', 'blocklify-ai' ), boot.fact_labels[ name ] ) } icon="pencil" kind="ghost" onClick={ open } />
		</div>
		<button type="button" className="bk-linkish" onClick={ () => onOwn( toHtml( value || boot.fact_labels[ name ] ) ) }>{ __( 'Write something else only here', 'blocklify-ai' ) }</button>
	</div>;
};

const Fields = ( { fields, data, path = '', set, doc, focus, group } ) => Object.entries( fields ).map( ( [ name, field ], n, all ) => {
	const here = path + name;
	const label = field.name || boot.labels[ name ] || name;
	const value = data[ name ];
	// The kind of a part was chosen when it was made, and decides which fields it has. Only questions can change it.
	if ( ! isShown( field, data ) || ( field.type === 'kind' && ! field.change ) ) {
		return null;
	}
	if ( field.group && ! group ) {
		const mine = all.filter( ( [ , f ] ) => f.group === field.group && isShown( f, data ) );
		return mine[ 0 ][ 0 ] === name ? <Group key={ name } name={ field.group }><Fields fields={ Object.fromEntries( mine ) } data={ data } path={ path } set={ set } doc={ doc } focus={ focus } group /></Group> : null;
	}
	if ( isOwn( field ) ) {
		return <OwnField key={ name } field={ field } label={ label } value={ value } data={ data } doc={ doc } onChange={ ( v, kind ) => set( here, v, kind ) } onMany={ ( part ) => set( Object.fromEntries( Object.entries( part ).map( ( [ k, v ] ) => [ path + k, v ] ) ) ) } />;
	}
	if ( field.type === 'look' ) {
		return <PartDesign key={ here } path={ here } value={ value } kind={ data.kind } box={ field.box } onBoxes={ ( v ) => set( { boxes: v } ) } onChange={ ( v, live ) => set( here, v, live ? 'live' : 'look' ) } />;
	}
	if ( field.type === 'icon' ) {
		return <IconField key={ name } label={ label } value={ value } onChange={ ( v ) => set( here, v ) } />;
	}
	if ( name === 'columns' && data.boxes ) {
		// Boxes with a width of their own go back to the same width when another number is chosen.
		const own = data.boxes.some( ( b ) => b.look?.span || b.look?.under );
		return <Choice key={ name } label={ label } value={ own ? '' : value } options={ field.choices.map( ( c ) => [ c, boot.labels[ c ] || c ] ) } onChange={ ( v ) => set( { columns: v, boxes: data.boxes.map( ( { look: { span, under, ...look } = {}, ...b } ) => ( { ...b, look } ) ) } ) } help={ own ? __( 'The boxes have widths of their own now. Choose a number to make them the same again.', 'blocklify-ai' ) : __( 'Pull the line between two boxes on the page to give them other widths.', 'blocklify-ai' ) } />;
	}
	if ( field.type === 'category' || field.type === 'product' ) {
		return <ShopField key={ name } label={ label } what={ field.type } value={ value } onChange={ ( v ) => set( here, v ) } />;
	}
	if ( field.type === 'pick' ) {
		return <PickField key={ name } label={ label } from={ field.from } value={ value } onChange={ ( v ) => set( here, v ) } />;
	}
	if ( field.type.startsWith( 'entry' ) ) {
		return <EntryField key={ name } type={ field.type } label={ label } value={ value } data={ data } onChange={ ( v ) => ( field.type === 'entrytype' ? set( { [ here ]: v, [ path + 'group' ]: '', [ path + 'values' ]: [] } ) : set( here, v ) ) } />;
	}
	if ( field.type === 'term' ) {
		return <TermField key={ name } label={ label } value={ value } onChange={ ( v ) => set( here, v ) } />;
	}
	if ( field.type.startsWith( 'list' ) ) {
		return <ListField key={ name } type={ field.type } label={ label } data={ data } value={ value } onChange={ ( v ) => {
			// The categories of one list mean nothing in another.
			field.type === 'list' && data.group && set( path + 'group', 0 );
			set( here, v );
		} } />;
	}
	if ( field.type === 'address' ) {
		return <MediaField key={ name } media={ field.media || 'video' } label={ label } value={ value } onChange={ ( v ) => set( here, v, 'text' ) } />;
	}
	if ( field.type === 'items' ) {
		return <Items key={ name } label={ label } field={ field } list={ value || [] } path={ here } set={ set } doc={ doc } focus={ focus } starts={ field.starts && ( ( form ) => set( Object.fromEntries( Object.entries( form ).map( ( [ k, v ] ) => [ path + ( k === 'button' && fields.send ? 'send' : k ), v ] ) ) ) ) } />;
	}
	if ( field.type === 'photo' ) {
		return <PhotoField key={ name } label={ label } value={ value } onChange={ ( v ) => set( here, v ) } />;
	}
	if ( field.type === 'url' ) {
		return <LinkField key={ name } label={ label } value={ value || '' } doc={ doc } onChange={ ( v ) => set( here, v, 'url' ) } />;
	}
	if ( field.type === 'toggle' ) {
		return <Toggle key={ name } label={ label } help={ field.help } checked={ !! value } onChange={ ( v ) => set( here, v ) } />;
	}
	if ( field.type === 'pattern' ) {
		return <PatternField key={ name } label={ label } value={ value } onChange={ ( v ) => set( here, v ) } />;
	}
	if ( field.type === 'choice' ) {
		return <Choice key={ name } label={ label } value={ value } onChange={ ( v ) => set( here, v ) } options={ inOrder( field.choices.filter( ( c ) => c !== 'huge' || data.kind === 'title' || c === value ) ).map( ( c ) => [ c, boot.labels[ c ] || c ] ) } />;
	}
	if ( field.type === 'shortcode' ) {
		const forms = boot.plugin_forms;
		const known = ! value || forms.some( ( f ) => f.value === value );
		return forms.length || value ? <Select key={ name } label={ label } value={ value || '' } onChange={ ( v ) => set( here, v ) } options={ [ [ '', __( 'None', 'blocklify-ai' ) ], ...( known ? [] : [ [ value, value ] ] ), ...forms.map( ( f ) => [ f.value, f.label ] ) ] } /> : null;
	}
	const fact = /^\{([a-z]+)\}$/.exec( value || '' );
	if ( fact && boot.fact_labels[ fact[ 1 ] ] ) {
		return <FactField key={ name } label={ label } name={ fact[ 1 ] } value={ doc.facts[ fact[ 1 ] ] } here={ here } onOwn={ ( v ) => set( here, v ) } />;
	}
	return <div key={ name } data-field={ here } className="bk-fieldbox">
		<Text label={ label } long={ field.type === 'long' } rows={ 3 } value={ toPlain( value ) } onChange={ ( v ) => set( here, toHtml( v ), 'text' ) } help={ field.help || '' } />
		{ ! field.about && ! field.group && <Fill onPick={ ( v ) => set( here, v ) } /> }
		{ ! field.about && ! field.group && toPlain( value ).length > 3 && <AiText value={ value } doc={ doc } onChange={ ( v ) => set( here, v ) } /> }
	</div>;
} );

/* Values that fill themselves in: {phone} from the facts, {year} from the calendar. They go where the cursor stands. */
const fillIcons = { name: 'store', phone: 'phone', email: 'mail', address: 'map-pin', hours: 'clock', year: 'calendar', today: 'calendar-days', visitor: 'user' };
const Fill = ( { onPick } ) => {
	const ref = useRef();
	const put = ( token ) => {
		const box = ref.current.closest( '.bk-fieldbox' ).querySelector( 'input,textarea' );
		const at = box.selectionStart ?? box.value.length;
		const [ before, after ] = [ box.value.slice( 0, at ), box.value.slice( box.selectionEnd ?? at ) ];
		onPick( toHtml( before + ( before && ! /\s$/.test( before ) ? ' ' : '' ) + `{${ token }}` + after ) );
	};
	return <span className="bk-fill" ref={ ref }><Menu icon="variable" label={ __( 'Insert a value that fills itself in', 'blocklify-ai' ) } items={ [ ...Object.entries( boot.fact_names ), [ 'year', __( 'This year', 'blocklify-ai' ) ], [ 'today', __( 'Today', 'blocklify-ai' ) ], [ 'visitor', __( 'Name of who is logged in', 'blocklify-ai' ) ] ].map( ( [ id, text ] ) => ( { label: text, icon: fillIcons[ id ], run: () => put( id ) } ) ) } /></span>;
};

const ShopField = ( { label, what, value, onChange } ) => {
	const { shop } = useStore();
	const list = what === 'product' ? shop.products : shop.categories;
	return <Select label={ label } value={ value || 0 } onChange={ ( v ) => onChange( Number( v ) ) } options={ [ [ 0, what === 'product' ? __( 'The newest one', 'blocklify-ai' ) : __( 'All categories', 'blocklify-ai' ) ], ...( list || [] ).map( ( x ) => [ x.id, x.name ] ) ] } />;
};

const mediaWords = {
	video: [ __( 'Choose a video', 'blocklify-ai' ), __( 'From YouTube or Vimeo. It plays on the launched page.', 'blocklify-ai' ) ],
	audio: [ __( 'Choose a sound', 'blocklify-ai' ), __( 'From Spotify or SoundCloud, or a file of your own.', 'blocklify-ai' ) ],
	any: [ __( 'Choose a file', 'blocklify-ai' ), __( 'Visitors do not see this part before it has a file.', 'blocklify-ai' ) ],
};
const MediaField = ( { media, label, value, onChange } ) => <div className="bk-ask">
	<Text type="url" label={ label } value={ value || '' } placeholder="https://" onChange={ onChange } help={ mediaWords[ media ][ 1 ] } />
	{ boot.can.upload && <Button small icon="upload" onClick={ () => {
		const frame = window.wp.media( { title: mediaWords[ media ][ 0 ], library: media === 'any' ? {} : { type: media }, multiple: false } );
		frame.on( 'select', () => onChange( frame.state().get( 'selection' ).first().toJSON().url ) );
		frame.open();
	} }>{ __( 'Your own file', 'blocklify-ai' ) }</Button> }
</div>;

/* What an entry is called in the list. */
const entryName = ( item, i, kind ) => {
	const own = toPlain( item.title || item.name || item.label || item.number || item.text || item.button || item.time || item.question || '' ).split( '\n' )[ 0 ];
	const first = ! own && item.pieces?.map( ( p ) => toPlain( p.text ) ).find( Boolean );
	return own || first || ( kind ? boot.kinds[ kind ] : sprintf( /* translators: %d: number */ item.pieces ? __( 'Box %d', 'blocklify-ai' ) : 'key' in item ? __( 'Field %d', 'blocklify-ai' ) : __( 'Entry %d', 'blocklify-ai' ), i + 1 ) );
};

const RowPhoto = ( { value } ) => {
	const url = usePhoto( value );
	return url ? <img className="bk-items__thumb" src={ url } alt="" /> : null;
};

const Items = ( { label, field, list, path, set, doc, focus, starts } ) => {
	const [ open, setOpen ] = useState( -1 );
	const [ kinds, setKinds ] = useState( false );
	const max = field.max || 12;
	useEffect( () => {
		const m = focus && focus.startsWith( path + '.' ) && Number( focus.slice( path.length + 1 ).split( '.' )[ 0 ] );
		m !== false && m >= 0 && setOpen( m );
	}, [ focus ] );
	const put = ( next ) => set( path, next );
	// Work, people, logos, galleries: the entry begins with its photo.
	const byPhoto = Object.keys( field.fields )[ 0 ] === 'photo' && field.fields.photo.type === 'photo';
	const swap = ( i, by ) => {
		const next = [ ...list ];
		next.splice( i + by, 0, ...next.splice( i, 1 ) );
		put( next );
		setOpen( open === i ? i + by : open );
	};
	return (
		<fieldset className="bk-items">
			<legend>{ label }</legend>
			{ list.map( ( item, i ) => {
				const name = entryName( item, i, item.kind );
				return (
					<div key={ i } className={ open === i ? 'is-open' : '' }>
						<div className="bk-items__row" draggable onDragStart={ ( e ) => {
							e.stopPropagation();
							e.dataTransfer.setData( 'text/plain', path + '|' + i );
						} } onDragOver={ ( e ) => {
							e.preventDefault();
							e.currentTarget.dataset.over = '1';
						} } onDragLeave={ ( e ) => delete e.currentTarget.dataset.over } onDrop={ ( e ) => {
							e.preventDefault();
							delete e.currentTarget.dataset.over;
							const [ from, at ] = e.dataTransfer.getData( 'text/plain' ).split( '|' );
							from === path && Number( at ) !== i && swap( Number( at ), i - Number( at ) );
						} }>
							<button type="button" aria-expanded={ open === i } onClick={ () => setOpen( open === i ? -1 : i ) }><Icon name={ item.kind ? kindIcons[ item.kind ] : open === i ? 'chevron-down' : 'chevron-right' } size={ 15 } />{ byPhoto && <RowPhoto value={ item.photo } /> }<span>{ name }</span></button>
							<Menu label={ sprintf( __( 'More for %s', 'blocklify-ai' ), name ) } items={ [
								i > 0 && { icon: 'arrow-up', label: __( 'Move up', 'blocklify-ai' ), run: () => swap( i, -1 ) },
								i < list.length - 1 && { icon: 'arrow-down', label: __( 'Move down', 'blocklify-ai' ), run: () => swap( i, 1 ) },
								list.length < max && { icon: 'copy', label: __( 'Duplicate', 'blocklify-ai' ), run: () => put( [ ...list.slice( 0, i + 1 ), clone( item ), ...list.slice( i + 1 ) ] ) },
								{ icon: 'trash-2', label: __( 'Remove', 'blocklify-ai' ), danger: true, run: () => {
									put( list.filter( ( x, n ) => n !== i ) );
									setOpen( -1 );
								} },
							] } />
						</div>
						{ open === i && <div className="bk-items__body"><Fields fields={ field.fields } data={ item } path={ path + '.' + i + '.' } set={ set } doc={ doc } focus={ focus } /></div> }
					</div>
				);
			} ) }
			{ kinds && <KindDialog field={ field } onClose={ () => setKinds( false ) } onPick={ ( kind ) => {
				setKinds( false );
				// The box to agree stays at the end of a form.
				const last = list.length && list[ list.length - 1 ].kind === 'consent' && kind !== 'consent' ? list.length - 1 : list.length;
				put( [ ...list.slice( 0, last ), newPiece( field.fields, kind ), ...list.slice( last ) ] );
				setOpen( last );
			} } /> }
			{ byPhoto && boot.can.upload && list.length < max && <Button small icon="image" onClick={ () => pickMany( [], ( ids ) => {
				put( [ ...list, ...ids.map( ( photo ) => ( { ...blank( field.fields ), photo } ) ) ].slice( 0, max ) );
				setOpen( -1 );
			} ) }>{ __( 'Add photos', 'blocklify-ai' ) }</Button> }
			{ list.length < max && <Button small icon="plus" onClick={ () => {
				if ( field.fields.kind ) {
					setKinds( true );
					return;
				}
				const base = clone( ( field.default || [] )[ list.length % Math.max( 1, ( field.default || [] ).length ) ] || blank( field.fields ) );
				put( [ ...list, base ] );
				setOpen( list.length );
			} }>{ field.starts ? __( 'Add a question', 'blocklify-ai' ) : field.fields.kind ? __( 'Add something', 'blocklify-ai' ) : field.fields.pieces ? __( 'Add a box', 'blocklify-ai' ) : field.fields.key ? __( 'Add a field', 'blocklify-ai' ) : __( 'Add an entry', 'blocklify-ai' ) }</Button> }
			{ starts && <FormStarts onPick={ starts } /> }
		</fieldset>
	);
};

const Inspector = ( { item, doc, tab, setTab, focus, setFocus, edit, rename, draw, setDialog, changeLayout, change, showPart, peek } ) => {
	const section = sectionBySlug[ item.section ];
	const kin = kinOf( item.section );
	const timer = useRef( 0 );
	const box = useRef();
	/* The other tab begins at its top. */
	const toTab = ( name ) => {
		setTab( name );
		box.current?.scrollTo( 0, 0 );
	};
	const set = ( path, value, kind ) => {
		// Several at once are one step for undo.
		edit( item.id, ( s ) => ( typeof path === 'object' ? Object.entries( path ).forEach( ( [ p, v ] ) => setAt( s.data, p, v ) ) : setAt( s.data, path, value ) ), { key: kind ? item.id + path : '', sample: [ 'live', 'look' ].includes( kind ) ? item.sample : undefined } );
		clearTimeout( timer.current );
		timer.current = setTimeout( () => draw( [ item.id ] ), { text: 350, live: 90 }[ kind ] || 0 );
	};
	useEffect( () => {
		// Bring the field into view, but leave the cursor on the page.
		const el = focus && box.current?.querySelector( `[data-field="${ CSS.escape( focus ) }"]` );
		el && el.scrollIntoView( { block: 'nearest' } );
	}, [ focus ] );
	if ( ! section ) {
		return <div className="bk-studio__scroll"><Notice kind="warning">{ __( 'This section belongs to a plugin or theme that is not active now. It is kept, and shown again when that is back.', 'blocklify-ai' ) }</Notice></div>;
	}
	// One card, row or part was clicked: only its own fields.
	const entry = focus ? entryOf( item.section, focus ) : '';
	const mine = entry && getAt( item.data, entry );
	const field = mine && listAt( item.section, entry.split( '.' ).slice( 0, -1 ).join( '.' ) );
	if ( field && tab === 'content' ) {
		const keys = entry.split( '.' );
		const steps = [];
		for ( let i = 2; i < keys.length; i += 2 ) {
			const path = keys.slice( 0, i ).join( '.' );
			steps.push( [ path + '.', entryName( getAt( item.data, path ), Number( keys[ i - 1 ] ) ) ] );
		}
		return <>
			<nav className="bk-crumbs" aria-label={ __( 'Where you are', 'blocklify-ai' ) }>
				<button type="button" onClick={ () => setFocus( '' ) }>{ __( 'Whole section', 'blocklify-ai' ) }</button>
				{ steps.map( ( [ path, name ] ) => <button key={ path } type="button" onClick={ () => setFocus( path ) }>{ name }</button> ) }
				<span aria-current="true">{ mine.kind ? boot.kinds[ mine.kind ] : entryName( mine, Number( keys[ keys.length - 1 ] ) ) }</span>
			</nav>
			<div className="bk-studio__scroll" ref={ box } key={ entry }>
				{ Object.values( field.fields ).every( ( f ) => f.for && ! f.for.includes( mine.kind ) || f.type === 'kind' ) && <p className="bk-muted">{ __( 'There is nothing to set here.', 'blocklify-ai' ) }</p> }
				<EntryContext value={ item.data.type || 'post' }><Fields fields={ field.fields } data={ mine } path={ entry + '.' } set={ set } doc={ doc } focus={ focus } /></EntryContext>
			</div>
		</>;
	}
	return <>
		{ kin.length > 1 && <div className={ section.category === 'top' ? 'bk-strip is-heads' : 'bk-strip' } role="group" aria-label={ __( 'Layout', 'blocklify-ai' ) }>
			{ kin.map( ( k ) => <button key={ k.slug } type="button" aria-pressed={ k === section } title={ k.title } aria-label={ k.title } ref={ k === section ? ( el ) => el && el.parentNode.scrollTo( { left: el.offsetLeft - ( el.parentNode.clientWidth - el.offsetWidth ) / 2 } ) : null } onClick={ () => k !== section && changeLayout( item.id, k.slug ) }><Thumb section={ k } /></button> ) }
			{ kin.length > 3 && <button type="button" className="is-all" onClick={ () => setDialog( { type: 'layout', id: item.id } ) }>{ sprintf( /* translators: %d: number of layouts */ __( 'All %d', 'blocklify-ai' ), kin.length ) }</button> }
		</div> }
		<div className="bk-tabs" role="tablist">
			<button type="button" role="tab" aria-selected={ tab === 'content' } onClick={ () => toTab( 'content' ) }>{ __( 'Content', 'blocklify-ai' ) }</button>
			<button type="button" role="tab" aria-selected={ tab === 'design' } onClick={ () => toTab( 'design' ) }>{ __( 'Design', 'blocklify-ai' ) }</button>
		</div>
		<div className="bk-studio__scroll" ref={ box }>
			<TwinBar doc={ doc } item={ item } change={ change } setDialog={ setDialog } />
			{ isFrame( section.frame ) && tab === 'content' && <PartBar doc={ doc } which={ section.frame } change={ change } setDialog={ setDialog } showPart={ showPart } /> }
			{ item.sample && <Notice action={ <Button small onClick={ () => edit( item.id, () => {} ) }>{ __( 'Keep it as it is', 'blocklify-ai' ) }</Button> }>{ __( 'This is a sample. Put in your own words and numbers.', 'blocklify-ai' ) }</Notice> }
			{ section.frame === 'announce' && tab === 'content' && <AnnounceNote doc={ doc } item={ item } /> }
			{ section.frame === 'footer' && tab === 'content' && <p className="bk-muted">{ __( 'It shows the first level of the menu. What belongs in the menu is set in the header.', 'blocklify-ai' ) }</p> }
			{ section.frame === 'header' && tab === 'content' && <MenuEditor doc={ doc } change={ change } peek={ peek } LinkField={ LinkField } PhotoField={ PhotoField } /> }
			{ tab === 'content' && section.category === 'blog' && <NewsBar /> }
			{ tab === 'content' && section.category === 'posts' && <EntryBar type={ item.data.type } /> }
			{ tab === 'content' ? <EntryContext value={ item.data.type || 'post' }><Fields fields={ section.fields } data={ item.data } set={ set } doc={ doc } focus={ focus } /></EntryContext> : <>
				<SectionDesign item={ item } doc={ doc } edit={ edit } draw={ draw } rename={ rename } />
				<p className="bk-muted">{ __( 'Colours and fonts are set once for the whole website, under Look.', 'blocklify-ai' ) }</p>
			</> }
		</div>
	</>;
};

/* ---- Dialogs ---- */

const Thumb = ( { section } ) => section.thumb ? <img src={ section.thumb } alt="" loading="lazy" /> : <span className="bk-thumb"><Icon name="layout-template" size={ 24 } /></span>;

const AddDialog = ( { doc, page, onClose, onAdd, onAnnounce } ) => {
	const { ai } = useStore();
	const have = page.sections.map( ( s ) => sectionBySlug[ s.section ]?.category );
	const cats = boot.categories.filter( ( c ) => studioSections.some( ( s ) => s.category === c.slug ) );
	const [ cat, setCat ] = useState( () => ( page.sections.length ? cats.find( ( c ) => ! have.includes( c.slug ) ) || cats[ 0 ] : cats[ 0 ] ).slug );
	const [ wish, setWish ] = useState( '' );
	const [ state, setState ] = useState( {} );
	const [ list, setList ] = useState( () => firstList( store.lists, doc ) );
	const [ find, setFind ] = useState( '' );
	const top = useRef();
	const choose = ( slug ) => {
		setCat( slug );
		setFind( '' );
		top.current?.scrollTo( 0, 0 );
	};
	const words = find.trim().toLowerCase().split( /\s+/ ).filter( Boolean );
	// How well something fits: 0 is not at all. A word may begin one of the others; "reviews" also finds "review".
	const stem = ( w ) => ( w.length > 4 ? w.replace( /(?:es|s)$/, '' ) : w );
	const fits = ( ...texts ) => {
		const points = words.map( ( w ) => {
			const at = texts.findIndex( ( t ) => ( ' ' + ( t || '' ).toLowerCase() ).split( /[\s,.;:()"/-]+/ ).some( ( x ) => x.startsWith( stem( w ) ) ) );
			return at < 0 ? 0 : texts.length - at;
		} );
		return points.every( Boolean ) ? points.reduce( ( a, b ) => a + b, 0 ) : 0;
	};
	const cards = ( s ) => ( s.presets.length ? s.presets.map( ( p ) => ( { ...p, key: s.slug + p.slug, start: p.slug, run: () => onAdd( s.slug, clone( p.data ), { design: p.design, sample: p.slug !== 'blank' } ) } ) ) : [ { ...s, key: s.slug, run: () => ( s.category === 'lists' ? onAdd( s.slug, { ...clone( s.example ), list }, { sample: true } ) : onAdd( s.slug ) ) } ] );
	const found = words.length ? studioSections.flatMap( ( s ) => {
		const c = cats.find( ( x ) => x.slug === s.category );
		return cards( s ).map( ( x ) => {
			const [ start, section, group ] = wordsOf( s, x.start );
			return { ...x, points: fits( x.title, start, section, s.title, x.description, c?.title, s.description, group, c?.text ) };
		} ).filter( ( x ) => x.points );
	} ).sort( ( a, b ) => b.points - a.points ) : studioSections.filter( ( s ) => s.category === cat ).flatMap( cards );
	// Not a part of the page, but people look for it here.
	const notice = words.length > 0 && fits( __( 'Announcement', 'blocklify-ai' ), noticeWords ) > 0;
	const ask = async ( e ) => {
		e.preventDefault();
		setState( { busy: true } );
		try {
			const data = await api( 'POST', '/ai/section', { site: doc, wish } );
			update( { ai: { ...store.ai, usage: data.usage } } );
			onAdd( data.section.section, data.section.data );
		} catch ( x ) {
			setState( { error: x.message } );
		}
	};
	return (
		<Dialog title={ __( 'What should visitors see next?', 'blocklify-ai' ) } onClose={ onClose } wide className="is-add">
			{ boot.can.ai && ai.ready && <form className="bk-wish" onSubmit={ ask }>
				<Icon name="sparkles" /><input type="text" value={ wish } onChange={ ( e ) => setWish( e.target.value ) } placeholder={ __( 'Describe it: "three reasons why our bread keeps longer"', 'blocklify-ai' ) } aria-label={ __( 'Describe the section for the AI', 'blocklify-ai' ) } />
				<Button kind="primary" type="submit" busy={ state.busy } disabled={ ! wish.trim() }>{ __( 'Write it', 'blocklify-ai' ) }</Button>
			</form> }
			{ state.error && <Notice kind="error">{ state.error }</Notice> }
			<div className="bk-add">
				<div className="bk-add__side"><input type="search" value={ find } onChange={ ( e ) => {
					setFind( e.target.value );
					top.current?.scrollTo( 0, 0 );
				} } placeholder={ __( 'Search sections', 'blocklify-ai' ) } aria-label={ __( 'Search sections', 'blocklify-ai' ) } />
				<nav aria-label={ __( 'Purpose', 'blocklify-ai' ) }>{ cats.map( ( c ) => <button key={ c.slug } type="button" aria-pressed={ ! words.length && cat === c.slug } onClick={ () => choose( c.slug ) }><strong>{ c.title }</strong><span>{ c.text }</span></button> ) }<button type="button" className="is-kept" aria-pressed={ ! words.length && cat === 'kept' } onClick={ () => choose( 'kept' ) }><strong>{ __( 'Kept for later', 'blocklify-ai' ) }</strong><span>{ __( 'Sections you have put aside', 'blocklify-ai' ) }</span></button>{ hasTwins( doc ) && <button type="button" aria-pressed={ ! words.length && cat === 'twins' } onClick={ () => choose( 'twins' ) }><strong>{ __( 'On several pages', 'blocklify-ai' ) }</strong><span>{ __( 'Change it once, and all pages follow', 'blocklify-ai' ) }</span></button> }</nav></div>
				<div className="bk-add__main" ref={ top }>
				{ ! words.length && cat === 'twins' ? <TwinList doc={ doc } page={ page } Thumb={ Thumb } onAdd={ ( s ) => {
					const { section, data, ...own } = twinCopy( s );
					onAdd( section, data, own );
				} } /> : ! words.length && cat === 'kept' ? <KeptList Thumb={ Thumb } onAdd={ ( s ) => {
					const { data, design, sample } = unpack( doc, page, s );
					onAdd( s.section, data, { design, sample } );
				} } /> : ! found.length && ! notice ? <Empty icon="search" title={ __( 'Nothing has this name', 'blocklify-ai' ) } action={ <Button icon="layout-grid" onClick={ () => choose( 'free' ) }>{ __( 'Put it together yourself', 'blocklify-ai' ) }</Button> }>{ __( 'Try a simpler word, or choose a purpose on the left.', 'blocklify-ai' ) }</Empty> : <div className="bk-add__list">
						{ ! words.length && cat === 'lists' && <ListPick value={ list } onChange={ setList } /> }
						{ found.map( ( s ) => <button key={ s.key } type="button" onClick={ s.run }><Thumb section={ s } /><strong>{ s.title }</strong><span>{ s.description }</span></button> ) }
						{ notice && <button type="button" onClick={ onAnnounce }><span className="bk-thumb"><Icon name="megaphone" size={ 24 } /></span><strong>{ __( 'Announcement', 'blocklify-ai' ) }</strong><span>{ __( 'A bar, a card in the corner or a window. It stands on every page you choose.', 'blocklify-ai' ) }</span></button> }
					</div> }
				</div>
			</div>
		</Dialog>
	);
};

const LayoutDialog = ( { item, onClose, onPick } ) => {
	const own = sectionBySlug[ item.section ];
	const list = kinOf( item.section );
	return (
		<Dialog title={ __( 'Another layout', 'blocklify-ai' ) } onClose={ onClose } wide className="is-add">
			<p>{ __( 'Your texts and photos move to the new layout.', 'blocklify-ai' ) }</p>
			<div className={ own.category === 'top' ? 'bk-add__list is-heads' : 'bk-add__list' }>{ list.map( ( s ) => <button key={ s.slug } type="button" aria-pressed={ s === own } onClick={ () => ( s === own ? onClose() : onPick( s.slug ) ) }><Thumb section={ s } /><strong>{ s.title }</strong><span>{ s.description }</span></button> ) }</div>
			{ list.length < 2 && <Notice>{ __( 'There is only one layout for this so far.', 'blocklify-ai' ) }</Notice> }
		</Dialog>
	);
};

const AiDialog = ( { doc, id, onClose, onDone } ) => {
	const { ai } = useStore();
	const [ wish, setWish ] = useState( '' );
	const [ state, setState ] = useState( {} );
	const ideas = [ __( 'Shorter and easier to read', 'blocklify-ai' ), __( 'More professional', 'blocklify-ai' ), __( 'A stronger headline', 'blocklify-ai' ), __( 'Talk more about what the customer gets', 'blocklify-ai' ) ];
	const run = async ( text ) => {
		setState( { busy: true } );
		try {
			const data = await api( 'POST', '/ai/section', { site: seen( doc ), section: id, wish: text } );
			update( { ai: { ...store.ai, usage: data.usage } } );
			onDone( data.section );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};
	return (
		<Dialog title={ __( 'Change this section with AI', 'blocklify-ai' ) } onClose={ onClose } locked={ state.busy } footer={ ai.ready && <Button kind="primary" icon="sparkles" busy={ state.busy } disabled={ ! wish.trim() } onClick={ () => run( wish ) }>{ __( 'Change it', 'blocklify-ai' ) }</Button> }>
			{ ai.ready ? <>
				<Text long label={ __( 'What should be different?', 'blocklify-ai' ) } value={ wish } onChange={ setWish } maxLength={ 1000 } />
				<div className="bk-row">{ ideas.map( ( t ) => <Button key={ t } small disabled={ state.busy } onClick={ () => setWish( t ) }>{ t }</Button> ) }</div>
				<p className="bk-muted">{ __( 'Your own photos stay. Look afterwards where the buttons lead. You can undo it.', 'blocklify-ai' ) }</p>
			</> : <Notice action={ boot.can.manage && <Button small href="#/settings/ai">{ __( 'Set up a provider', 'blocklify-ai' ) }</Button> }>{ __( 'No AI provider is set up yet, so there is nothing here that could write.', 'blocklify-ai' ) }</Notice> }
			{ state.error && <Notice kind="error">{ state.error }</Notice> }
		</Dialog>
	);
};

const offText = ( name, count ) => ( name
	? sprintf( /* translators: 1: number, 2: name of a plugin */ _n( '%1$d section needs %2$s, which is switched off. Visitors do not see it.', '%1$d sections need %2$s, which is switched off. Visitors do not see them.', count, 'blocklify-ai' ), count, name )
	: sprintf( /* translators: %d: number */ _n( '%d section belongs to a plugin that is switched off. Visitors do not see it.', '%d sections belong to a plugin that is switched off. Visitors do not see them.', count, 'blocklify-ai' ), count ) );

/* Sections that wait for a first product, trip, course or article. */
const waiting = ( doc ) => {
	const { shop, news } = store;
	const kinds = [ ...emptyPartners( doc ), ...( shop.plugin && ! shop.total ? [ 'shop' ] : [] ), ...( ! news.total ? [ 'news' ] : [] ) ];
	return doc.pages.flatMap( ( page ) => page.sections.filter( ( s ) => kinds.includes( sectionBySlug[ s.section ]?.category ) ).map( ( item ) => ( { page, item } ) ) );
};

/* What a visitor would trip over. */
const check = ( doc ) => {
	const facts = {};
	const samples = [];
	const nowhere = [];
	const mails = [];
	const gone = [];
	const off = {};
	const { lists, shop } = store;
	const walk = ( fields, data, item, page ) => Object.entries( fields ).forEach( ( [ name, field ] ) => {
		const value = data[ name ];
		if ( ! isShown( field, data ) || field.only ) {
			return;
		}
		if ( field.type === 'items' ) {
			( value || [] ).forEach( ( x ) => walk( field.fields, x, item, page ) );
		} else if ( typeof value === 'string' ) {
			// Others than these fill themselves in: {year}, {trips}.
			( value.match( /\{([a-z]+)\}/g ) || [] ).forEach( ( m ) => {
				const f = m.slice( 1, -1 );
				if ( ( f in boot.fact_labels || ( f === 'shop' && ! shop.plugin ) ) && ! doc.facts[ f ] && ! ( f === 'name' && doc.title ) ) {
					facts[ f ] = true;
				}
			} );
			if ( name === 'mailto' && toPlain( value ).replace( /\{[a-z]+\}/g, 'a@b.cd' ).split( /[\s,;<>]+/ ).some( ( x ) => x && ! /^[^@\s]+@[^@\s]+\.[^@\s.]+$/.test( x ) ) ) {
				mails.push( { page, item, text: toPlain( value ) } );
			}
			if ( field.type === 'url' ) {
				const button = data[ name.replace( '_url', '' ) ] || ( name === 'url' && data.button );
				const target = leadsNowhere( doc, value );
				const none = value === '#bk-announce' && ( ! doc.announce || doc.announce.section === 'notice-bar' );
				if ( button && ( ! value || target || none ) ) {
					nowhere.push( { page, item, text: toPlain( button ) } );
				}
			}
		}
	} );
	doc.pages.forEach( ( page ) => page.sections.forEach( ( item ) => {
		const section = sectionBySlug[ item.section ];
		section && walk( section.fields, item.data, item, page );
		item.sample && samples.push( { page, item } );
		section?.category === 'lists' && isGone( lists, item.data.list ) && gone.push( { page, item } );
		if ( ! section ) {
			const kind = item.section.split( '-' )[ 0 ];
			const name = { trips: 'Yatra', courses: 'Sikshya', shop: shop.plugin === 'woocommerce' ? 'Ambikly' : shop.plugin ? 'WooCommerce' : 'Ambikly / WooCommerce' }[ kind ] || '';
			( off[ name ] = off[ name ] || [] ).push( { page, item } );
		}
	} ) );
	allFrames( doc ).forEach( ( item ) => {
		const section = sectionBySlug[ item.section ];
		section && walk( section.fields, item.data, item, placeOfPart( item ) );
	} );
	if ( doc.announce && sectionBySlug[ doc.announce.section ] ) {
		const page = { id: '', title: __( 'Announcement', 'blocklify-ai' ) };
		walk( sectionBySlug[ doc.announce.section ].fields, doc.announce.data, doc.announce, page );
		doc.announce.sample && samples.push( { page, item: doc.announce } );
	}
	// What leads nowhere and has nothing below it is not shown in the menu.
	const rows = doc.scope === 'site' && doc.frame === 'own' && doc.header ? menuRows( doc ) : [];
	rows.forEach( ( row, i ) => {
		if ( ( row.kind === 'title' || ( row.kind === 'link' && ( ! row.url || leadsNowhere( doc, row.url ) ) ) ) && ! ( rows[ i + 1 ]?.level > row.level ) ) {
			nowhere.push( { page: { id: '', title: __( 'Menu', 'blocklify-ai' ) }, item: doc.header, text: row.label || __( 'Without a name', 'blocklify-ai' ) } );
		}
	} );
	return { facts: Object.keys( facts ), samples, nowhere, mails, gone, off: Object.entries( off ), empty: doc.pages.filter( ( p ) => ! p.sections.length ), unnamed: doc.pages.filter( ( p ) => isUnnamed( p.title ) ) };
};

/* A long list shows its first rows. */
const Some = ( { rows } ) => <>
	<ul>{ rows.slice( 0, 4 ) }</ul>
	{ rows.length > 4 && <details className="bk-more"><summary>{ sprintf( /* translators: %d: number */ __( '%d more', 'blocklify-ai' ), rows.length - 4 ) }</summary><ul>{ rows.slice( 4 ) }</ul></details> }
</>;

const Launch = ( { doc, save, onClose, show, facts, onLaunched } ) => {
	const { job, news } = useStore();
	const own = doc.scope === 'site' && doc.frame === 'own';
	const [ plan, setPlan ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ started, setStarted ] = useState( '' );
	const [ o, setO ] = useState( { publish: boot.page_status === 'publish', front: doc.scope === 'site' && doc.status !== 'live', menu: doc.scope === 'site' && doc.status !== 'live' && doc.source !== 'move', identity: doc.scope === 'site' && doc.status !== 'live' && !! doc.facts.name, whole_site: doc.status === 'live' ? doc.styles.whole_site : own, replace: true, overwrite: [] } );
	const todo = useMemo( () => check( doc ), [ doc ] );
	const load = async () => {
		setError( '' );
		if ( ! await save() ) {
			setError( __( 'Your last changes are not saved yet. Check your connection and try again.', 'blocklify-ai' ) );
			return;
		}
		try {
			setPlan( await api( 'GET', `/sites/${ doc.id }/plan` ) );
		} catch ( e ) {
			setError( e.message );
		}
	};
	useEffect( () => {
		load();
	}, [] );
	const [ mail, setMail ] = useState( '' );
	const running = started && job && job.id === started;
	useEffect( () => {
		running && job.status === 'done' && onLaunched().catch( () => {} );
	}, [ running && job.status ] );

	const start = async () => {
		setBusy( true );
		setError( '' );
		try {
			if ( ! await save() ) {
				throw new Error( __( 'Your last changes are not saved yet. Check your connection and try again.', 'blocklify-ai' ) );
			}
			await startJob( api( 'POST', `/sites/${ doc.id }/launch`, { ...o, front: o.front && o.publish, menu: o.menu && o.publish, replace: o.replace && o.publish } ) );
			setStarted( store.job.id );
		} catch ( e ) {
			setError( e.message );
		}
		setBusy( false );
	};

	if ( running ) {
		return <JobDialog job={ job } live={ o.publish } onClose={ onClose } />;
	}
	const toggle = ( name ) => ( v ) => setO( { ...o, [ name ]: v } );
	const old = plan ? plan.pages.filter( ( p ) => p.action === 'replace' ).length : 0;
	const beside = plan ? plan.pages.filter( ( p ) => p.beside ) : [];
	const instead = o.replace && o.publish && plan?.can_publish;
	const choices = () => <>
		<Toggle label={ __( 'Make the pages public', 'blocklify-ai' ) } help={ plan.can_publish ? ( old > 0 && ! o.publish ? __( 'These drafts will be pages of their own: later they stand beside the old pages and do not take their place. To look at everything first, use the preview or the link for guests.', 'blocklify-ai' ) : __( 'Off makes drafts that only you can see.', 'blocklify-ai' ) ) : __( 'Your account may only make drafts.', 'blocklify-ai' ) } checked={ o.publish && plan.can_publish } disabled={ ! plan.can_publish } onChange={ toggle( 'publish' ) } />
		{ old > 0 && <Toggle label={ __( 'Put the new pages in place of the old ones', 'blocklify-ai' ) } help={ __( 'Their addresses stay, so links and search results lead to the new pages. Undo brings the old pages back. Off makes new pages beside them.', 'blocklify-ai' ) } checked={ instead } disabled={ ! o.publish } onChange={ toggle( 'replace' ) } /> }
		{ beside.length > 0 && o.publish && plan.can_publish && <Notice>{ sprintf( /* translators: %s: titles of pages */ __( 'The old page stays public beside the new one: %s. When the new one is right, make the old one a draft in the list of pages.', 'blocklify-ai' ), beside.map( ( p ) => p.title ).join( ', ' ) ) }</Notice> }
		{ doc.scope === 'site' && plan.can_front && ! ( plan.front_same && ( instead || ! old ) ) && <Toggle label={ __( 'Make the home page the front page', 'blocklify-ai' ) } help={ sprintf( /* translators: %s: title of the present front page */ __( 'Now it is: %s', 'blocklify-ai' ), plan.front_now ) } checked={ o.front && o.publish } disabled={ ! o.publish } onChange={ toggle( 'front' ) } /> }
		{ doc.scope === 'site' && doc.frame !== 'own' && plan.can_menu && ( plan.menu_spot || plan.block_theme ) && <Toggle label={ __( 'Make the menu', 'blocklify-ai' ) } help={ plan.block_theme ? ( plan.menu_fixed ? __( 'Your theme shows a certain menu; you may have to choose the new one in the site editor.', 'blocklify-ai' ) : __( 'It appears in the header of your theme.', 'blocklify-ai' ) ) : sprintf( /* translators: %s: name of a place for menus */ __( 'It takes the place "%s". Your present menu is kept.', 'blocklify-ai' ), plan.menu_spot ) } checked={ o.menu && o.publish } disabled={ ! o.publish } onChange={ toggle( 'menu' ) } /> }
		{ plan.can_front && doc.facts.name && ! plan.named && <Toggle label={ sprintf( /* translators: %s: name of the business */ __( 'Name the site "%s"', 'blocklify-ai' ), doc.facts.name ) } help={ __( 'Changes the site title and the tagline of WordPress.', 'blocklify-ai' ) } checked={ o.identity } onChange={ toggle( 'identity' ) } /> }
		{ plan.can_menu && <Toggle label={ own ? __( 'Use this design on the whole site', 'blocklify-ai' ) : __( 'Use the fonts on the whole site', 'blocklify-ai' ) } help={ own ? __( 'Posts, search, shop and your other pages get this header, footer, colours and fonts, too.', 'blocklify-ai' ) : plan.block_theme ? __( 'Also gives all other pages, the header and the footer these colours and fonts.', 'blocklify-ai' ) : __( 'Also gives your theme the fonts you have chosen. Its colours stay as they are.', 'blocklify-ai' ) } checked={ o.whole_site } onChange={ toggle( 'whole_site' ) } /> }
		{ ! news.total && news.add && hasNews( doc ) && <Toggle label={ __( 'Add three sample articles as drafts', 'blocklify-ai' ) } help={ __( 'They show how an article is built. Visitors do not see them, and undoing the launch removes them.', 'blocklify-ai' ) } checked={ !! o.samples } onChange={ toggle( 'samples' ) } /> }
	</>;
	const sale = saleNotes( doc );
	const wait = waiting( doc );
	const issues = todo.facts.length + todo.samples.length + todo.nowhere.length + todo.empty.length + todo.unnamed.length + todo.mails.length + todo.gone.length + todo.off.length + sale.length + wait.length;
	const where = ( { page, item }, i, text ) => <li key={ i }><button type="button" onClick={ () => show( page.id, item.id ) }>{ page.title }: { text || titleOf( item ) }</button></li>;
	return (
		<Dialog title={ doc.status === 'live' ? __( 'Launch your changes', 'blocklify-ai' ) : __( 'Ready to launch?', 'blocklify-ai' ) } onClose={ onClose } wide footer={ <>
			<Button onClick={ onClose }>{ __( 'Not yet', 'blocklify-ai' ) }</Button>
			<Button kind="primary" icon="rocket" busy={ busy } disabled={ ! plan } onClick={ start }>{ o.publish ? __( 'Launch now', 'blocklify-ai' ) : __( 'Make drafts', 'blocklify-ai' ) }</Button>
		</> }>
			{ error && <Notice kind="error" action={ ! plan && <Button small onClick={ load }>{ __( 'Try again', 'blocklify-ai' ) }</Button> }>{ error }</Notice> }
			<div className="bk-launch">
				<section>
					<h3>{ __( 'A last look', 'blocklify-ai' ) }</h3>
					{ ! issues && <Notice kind="success">{ __( 'Nothing is missing.', 'blocklify-ai' ) }</Notice> }
					{ todo.facts.length > 0 && <div className="bk-issue"><Icon name="info" /><div><strong>{ __( 'Facts you have not filled in', 'blocklify-ai' ) }</strong><p>{ sprintf( /* translators: %s: list such as "phone number, email" */ __( 'Missing: %s. Lines with them are left out.', 'blocklify-ai' ), factList( todo.facts ) ) }</p><Button small onClick={ facts }>{ __( 'Fill in', 'blocklify-ai' ) }</Button></div></div> }
					{ todo.samples.length > 0 && <div className="bk-issue"><Icon name="triangle-alert" /><div><strong>{ __( 'Still sample text', 'blocklify-ai' ) }</strong><Some rows={ todo.samples.map( ( x, i ) => where( x, i ) ) } /></div></div> }
					{ todo.nowhere.length > 0 && <div className="bk-issue"><Icon name="link" /><div><strong>{ __( 'Buttons and links that lead nowhere', 'blocklify-ai' ) }</strong><Some rows={ todo.nowhere.map( ( x, i ) => where( x, i, x.text ) ) } /></div></div> }
					{ todo.empty.length > 0 && <div className="bk-issue"><Icon name="file-text" /><div><strong>{ __( 'Empty pages', 'blocklify-ai' ) }</strong><p>{ todo.empty.map( ( p ) => p.title ).join( ', ' ) }</p></div></div> }
					{ todo.unnamed.length > 0 && <div className="bk-issue"><Icon name="file-text" /><div><strong>{ __( 'Pages without a name', 'blocklify-ai' ) }</strong><p>{ __( 'Visitors read this name in the menu. You can change it under "Name, address, search engines" of the page.', 'blocklify-ai' ) }</p><Some rows={ todo.unnamed.map( ( p ) => <li key={ p.id }><button type="button" onClick={ () => show( p.id, '' ) }>{ p.title }</button></li> ) } /></div></div> }
					{ sale.map( ( n ) => <div key={ n.key } className="bk-issue"><Icon name="triangle-alert" /><div><strong>{ n.title }</strong><p>{ n.text }</p><Button small href={ n.url } target="_blank">{ __( 'Settings', 'blocklify-ai' ) }</Button></div></div> ) }
					{ todo.off.map( ( [ name, all ] ) => <div key={ name } className="bk-issue"><Icon name="plug" /><div><strong>{ __( 'A plugin is switched off', 'blocklify-ai' ) }</strong><p>{ offText( name, all.length ) }</p></div></div> ) }
					{ todo.gone.length > 0 && <div className="bk-issue"><Icon name="list" /><div><strong>{ __( 'Their list was removed', 'blocklify-ai' ) }</strong><Some rows={ todo.gone.map( ( x, i ) => where( x, i ) ) } /></div></div> }
					{ todo.mails.length > 0 && <div className="bk-issue"><Icon name="mail" /><div><strong>{ __( 'Not an email address', 'blocklify-ai' ) }</strong><Some rows={ todo.mails.map( ( x, i ) => where( x, i, x.text ) ) } /></div></div> }
					{ wait.length > 0 && <div className="bk-issue"><Icon name="clock" /><div><strong>{ __( 'They wait for a first entry', 'blocklify-ai' ) }</strong><p>{ __( 'Visitors do not see these sections yet. Each one appears by itself when there is something in it.', 'blocklify-ai' ) }</p><Some rows={ wait.map( ( x, i ) => where( x, i ) ) } /></div></div> }
					<h3>{ __( 'What is made', 'blocklify-ai' ) }</h3>
					{ ! plan && ! error && <Spinner /> }
					{ plan && <>
						<ul className="bk-planned">{ plan.pages.map( ( p ) => (
							<li key={ p.id }><span>{ p.title }</span>{ p.action === 'replace' && instead ? <Badge kind="info">{ __( 'In place of the old page', 'blocklify-ai' ) }</Badge> : p.action === 'new' || p.action === 'replace' ? <Badge kind="good">{ __( 'New', 'blocklify-ai' ) }</Badge> : p.action === 'update' ? <Badge>{ __( 'Update', 'blocklify-ai' ) }</Badge> : <label><input type="checkbox" checked={ o.overwrite.includes( p.id ) } onChange={ ( e ) => setO( { ...o, overwrite: e.target.checked ? [ ...o.overwrite, p.id ] : o.overwrite.filter( ( x ) => x !== p.id ) } ) } />{ __( 'Changed in the block editor. Replace it?', 'blocklify-ai' ) }</label> }</li>
						) ) }</ul>
						<LaunchLists rows={ plan.lists } />
					</> }
				</section>
				<section className="bk-launch__how">
					<h3>{ __( 'How it goes live', 'blocklify-ai' ) }</h3>
					{ plan && <>
						{ doc.status === 'live' ? <details className="bk-more" open={ doc.scope === 'site' && plan.can_front && ! plan.front_same }><summary>{ __( 'More choices', 'blocklify-ai' ) }</summary>{ choices() }</details> : choices() }
						{ hasMail( doc ) && ( mail || plan.mail ) && <div className="bk-mailto"><p className="bk-muted"><Icon name="mail" size={ 15 } /> { sprintf( /* translators: %s: email address */ __( 'Messages from your forms go to %s.', 'blocklify-ai' ), mail || plan.mail ) }</p>
							{ plan.can_front && /^[^@\s]+@[^@\s]+\.[^@\s.]+$/.test( doc.facts.email || '' ) && doc.facts.email !== ( mail || plan.mail ) && <Button small onClick={ async () => {
								try {
									const data = await api( 'POST', '/settings', { form_email: doc.facts.email } );
									update( { settings: data.settings } );
									setMail( doc.facts.email );
								} catch ( e ) {
									setError( e.message );
								}
							} }>{ sprintf( /* translators: %s: email address */ __( 'Send them to %s', 'blocklify-ai' ), doc.facts.email ) }</Button> }</div> }
						<p className="bk-muted"><Icon name="shield-check" size={ 15 } /> { __( 'How your site is set up now is saved first. You can undo the launch under History.', 'blocklify-ai' ) }</p>
					</> }
				</section>
			</div>
		</Dialog>
	);
};
