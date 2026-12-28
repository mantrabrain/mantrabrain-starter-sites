/* The studio: the whole website in one place, edited on the real page. */
import { useState, useEffect, useRef, useCallback, useMemo, createContext, useContext } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, _n, sprintf, boot, api, update, store, useStore, go, ago, previewUrl, clone, kinOf, uid, sectionBySlug, studioSections, entryOf, toPlain, toHtml, useKey, useLatest, titleOf, knowFacts, factList } from './core.js';
import { Button, Empty, Icon, Notice, Spinner, Text, Select, Toggle, Choice, Range, Dialog, Confirm, PhotoPicker, usePhoto, pickMany, toast, dropToasts, cx, Menu, PointMenu, Badge } from './ui.jsx';
import { Looks, FactFields, FontFaces } from './create.jsx';
import { Canvas, Mirror } from './canvas.js';
import { JobDialog, startJob } from './job.jsx';
import { changeSign, OtherSigns, StillClosed } from './sign.jsx';
import { Assistant } from './assistant.jsx';
import { ShopPanel } from './shop.jsx';
import { saleNotes, PartnerPanel, PickField, partnerWords, partnerKinds, usePartners, partnerPlaces, emptyPartners } from './partners.jsx';
import { ArticlesRow, NewsBar, EntryBar, EntryField, EntryContext, TermField, useNews, hasNews } from './news.jsx';
import { ListsPanel, ListField, ListPick, LaunchLists, usesLists, firstList, isGone } from './lists.jsx';
import { IconField } from './icons.jsx';
import { KindDialog, kindIcons, newPiece, blank, listAt, withSpans, pointIn, putPoint, putPhoto } from './pieces.jsx';
import Arrange from './arrange.jsx';
import { isShown, isOwn, OwnField, Group, FormStarts, AnnounceDialog, AnnounceNote } from './formfields.jsx';
import { Screen, SectionDesign, PartDesign, LookMore, OwnColors, OwnFonts, Fold, FocusPoint, roles } from './design.jsx';
import { weakColors } from './colors.js';
import { MenuEditor, menuRows, isAuto } from './menu.jsx';
import { here, isFrame, partOf, framesHere, allFrames, seen, placeOfPart, PartBar, PartSelect, PartsDialog } from './parts.jsx';
import { KeepDialog, KeptList, renameAnchor, placeIn, linkTo, freshPage, placeOf, leadsNowhere, unpack } from './library.jsx';
import { Versions } from './history.jsx';
import { Palette, Shortcuts, chord } from './palette.jsx';
import { useShare, ShareDialog, Notes, Answer as ShareAnswer } from './share.jsx';
import { SaveFileDialog } from './carry.jsx';
import { useTips, Tips, AltDialog } from './checkup.jsx';
import { FindDialog } from './find.jsx';
import { saidFacts } from './hours.jsx';
import { BarPanel, barMisses, barWord, isLocalNumber } from './bar.jsx';
import { noticeWords, wordsOf } from './words.js';
import { follow, twinCopy, TwinBar, TwinList, TwinsDialog, hasTwins } from './twins.jsx';
import { whenWords } from './when.jsx';
import { makeActions, restored } from './actions.jsx';
import { NewPageDialog, pageSections } from './newpage.jsx';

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

const devices = [ [ 'desktop', __( 'Computer', 'mantrabrain-starter-sites' ), 'monitor' ], [ 'tablet', __( 'Tablet', 'mantrabrain-starter-sites' ), 'tablet' ], [ 'mobile', __( 'Phone', 'mantrabrain-starter-sites' ), 'smartphone' ] ];
const both = [ 'both', __( 'Computer and phone next to each other', 'mantrabrain-starter-sites' ), 'monitor-smartphone' ];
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
		return <div className="mantrio-create is-choice"><Notice kind="error">{ error }</Notice><div className="mantrio-row"><Button kind="primary" onClick={ () => setTurn( turn + 1 ) }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button><Button href="#/websites">{ __( 'My websites', 'mantrabrain-starter-sites' ) }</Button></div></div>;
	}
	if ( draft ) {
		return <div className="mantrio-create is-choice"><Dialog title={ __( 'You have changes that are not saved', 'mantrabrain-starter-sites' ) } locked onClose={ () => {} } footer={ <>
			<Button onClick={ () => {
				api( 'DELETE', `/sites/${ args[ 0 ] }/draft?win=${ draft.draft.win }` ).catch( () => {} );
				setDraft( null );
				setLoaded( { ...draft.site, open: args[ 1 ] } );
			} }>{ __( 'Throw them away', 'mantrabrain-starter-sites' ) }</Button>
			<Button kind="primary" onClick={ () => {
				setDraft( null );
				setLoaded( { ...draft.draft.site, rev: draft.site.rev, status: draft.site.status, launched: draft.site.launched, open: args[ 1 ], unsaved: true, win: draft.draft.win } );
			} }>{ __( 'Restore them', 'mantrabrain-starter-sites' ) }</Button>
		</> }><p>{ sprintf( /* translators: %s: for example "2 hours ago" */ __( 'You left the studio %s without saving.', 'mantrabrain-starter-sites' ), ago( draft.draft.time ) ) }</p>{ draft.draft.older && <p>{ __( 'The website was saved in another window since. When you save your changes, they take the place of what was saved there.', 'mantrabrain-starter-sites' ) }</p> }</Dialog></div>;
	}
	return loaded ? <Workshop key={ loaded.id } first={ loaded } /> : <div className="mantrio-create is-choice" aria-busy="true"><Spinner size={ 28 } /><p>{ __( 'Opening your website', 'mantrabrain-starter-sites' ) }</p></div>;
};

/* With what is not saved yet. */
const draftUrl = ( id, page, win ) => previewUrl( id, page ) + '&mantrio_draft=' + win;

const Workshop = ( { first } ) => {
	const { sign } = useStore();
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
	const [ side, setSideNow ] = useState( () => ( window.localStorage?.getItem( 'mantrio-panel' ) === 'closed' ? '' : 'pages' ) );
	const setSide = ( next ) => {
		setSideNow( next );
		try {
			window.localStorage.setItem( 'mantrio-panel', next ? 'open' : 'closed' );
		} catch ( e ) {} // eslint-disable-line no-empty
	};
	const [ tab, setTab ] = useState( 'content' );
	const [ ready, setReady ] = useState( false );
	// Each window keeps what is not saved for itself.
	const [ win ] = useState( () => first.win || Math.random().toString( 36 ).slice( 2, 12 ) );
	const [ frameUrl, setFrameUrl ] = useState( () => draftUrl( first.id, pageId, win ) );
	const [ stage, setStage ] = useState( { width: 1000, height: 700 } );
	const [ history, setHistory ] = useState( { past: 0, future: 0 } );

	// Next to each other only where there is room for two.
	const roomy = stage.width >= 700;
	const twin = screen === 'both' && roomy;
	const device = screen === 'both' ? 'desktop' : screen;

	const { lists } = useStore();
	const { share, act: shareAct, open: notes } = useShare( first.id );
	const [ knows, setKnows ] = useState( () => !! window.localStorage?.getItem( 'mantrio-knows' ) );
	const frame = useRef();
	const stageRef = useRef();
	const canvas = useRef( null );
	const twinFrame = useRef();
	const mirror = useRef( null );
	const retried = useRef( false );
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
	const refollow = useRef();

	const page = doc.pages.find( ( p ) => p.id === pageId ) || doc.pages[ 0 ];
	const facts = saidFacts( doc );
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
		const run = api( 'PUT', `/sites/${ first.id }/draft`, { site: now.current.doc, rev: rev.current, win } ).then( () => true, () => {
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
				const [ data ] = await Promise.all( [ api( 'PUT', '/sites/' + first.id, { site: now.current.doc, rev: rev.current, win } ), new Promise( ( r ) => setTimeout( r, 450 ) ) ] );
				rev.current = data.rev;
				// This window is older than the wish of the customer. The website itself is right already.
				data.withdrawn && toast( __( 'A customer has taken a review back. It is out of the website, but this window still shows it.', 'mantrabrain-starter-sites' ), { about: 'review', action: { label: __( 'Load again', 'mantrabrain-starter-sites' ), run: () => window.location.reload() } } );
				if ( ! dirty.current ) {
					setSaved( 'saved' );
					setFresh( Date.now() );
				}
				if ( lost.current ) {
					lost.current = false;
					toast( __( 'Your changes are saved again.', 'mantrabrain-starter-sites' ), { about: 'server' } );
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
						? __( 'You were signed out, so your changes could not be saved. Leave this page open, sign in again in another tab, come back and press Save.', 'mantrabrain-starter-sites' )
						: __( 'Your changes could not be saved. Leave this page open, check your connection and press Save again.', 'mantrabrain-starter-sites' ),
					{ kind: 'error', about: 'server', action: e.out && { label: __( 'Sign in', 'mantrabrain-starter-sites' ), run: () => window.open( boot.urls.admin ) } } );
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

	/* An app that works on this website: what it does appears here, as a step that can be undone. */
	const { agent } = useStore();
	useEffect( () => {
		if ( ! agent ) {
			return;
		}
		let next = 0;
		let gone = false;
		const look = async () => {
			let wait = 15000;
			// What is not saved here is never overwritten. Saving asks which one stays.
			const free = () => ! document.hidden && ! dirty.current && ! saving.current && ! now.current.dialog;
			try {
				const { rev: newest, last } = free() ? await api( 'GET', '/agent/pulse/' + first.id ) : {};
				if ( newest > rev.current ) {
					const { site } = await api( 'GET', '/sites/' + first.id );
					if ( ! gone && free() && site.rev > rev.current ) {
						refollow.current( site );
						toast( last && last.rev === site.rev && last.by ? `${ last.by }: ${ last.text }` : __( 'Somebody has changed this website. You see the new state.', 'mantrabrain-starter-sites' ), { about: 'agent' } );
					}
					wait = 4000;
				}
			} catch ( e ) {} // eslint-disable-line no-empty
			if ( ! gone ) {
				next = setTimeout( look, wait );
			}
		};
		next = setTimeout( look, 4000 );
		return () => {
			gone = true;
			clearTimeout( next );
		};
	}, [ agent ] );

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
			canvas.current?.slot( id )?.classList.add( 'is-busy' );
		} );
		try {
			const data = await api( 'POST', '/render', { site: seen( now.current.doc ), sections: ids, page: now.current.pageId } );
			ids.forEach( ( id ) => undrawn.current.delete( id ) );
			Object.keys( data.html ).forEach( ( id ) => run[ id ] !== drawing.current[ id ] && delete data.html[ id ] );
			canvas.current?.draw( data );
			mirror.current?.draw( data );
			mirror.current?.setFacts( saidFacts( now.current.doc ) );
			canvas.current?.setFacts( saidFacts( now.current.doc ) );
		} catch ( e ) {
			ids.forEach( ( id ) => undrawn.current.add( id ) );
			// One message is enough: that nothing could be saved says more.
			lost.current || toast( e.message, { kind: 'error', about: 'server', action: { label: __( 'Try again', 'mantrabrain-starter-sites' ), run: () => draw( ids ) } } );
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
			toast( sprintf( /* translators: %d: number */ __( 'A website in the studio can have up to %d pages.', 'mantrabrain-starter-sites' ), most.pages ), { kind: 'error' } );
			return;
		}
		if ( next.pages.some( ( p ) => p.sections.length > most.sections && p.sections.length > ( old.pages.find( ( x ) => x.id === p.id )?.sections.length || 0 ) ) ) {
			toast( sprintf( /* translators: %d: number */ __( 'A page can have up to %d sections.', 'mantrabrain-starter-sites' ), most.sections ), { kind: 'error' } );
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
		dropToasts( 'step' );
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

	const travel = ( from, to, said ) => {
		if ( ! from.current.length ) {
			return;
		}
		const old = now.current.doc;
		const then = from.current.pop();
		// What the launch wrote is a fact, not an opinion; undo leaves it alone.
		const next = { ...then, status: old.status, launched: old.launched, pages: then.pages.map( ( p ) => {
			const is = old.pages.find( ( x ) => x.id === p.id );
			return is ? { ...p, live: is.live, post_id: is.post_id } : p;
		} ) };
		to.current.push( old );
		mark.current = { key: '', time: 0 };
		dropToasts( 'step' );
		now.current.doc = next;
		setDoc( next );
		setHistory( { past: past.current.length, future: future.current.length } );
		if ( ! next.pages.some( ( p ) => p.id === now.current.pageId ) ) {
			openPage( next.pages[ 0 ].id );
		}
		later();
		const differs = ( a, b ) => JSON.stringify( a ) !== JSON.stringify( b );
		if ( said && ! Object.keys( next ).some( ( k ) => k !== 'pages' && differs( old[ k ], next[ k ] ) ) && ! differs( shown( old ), shown( next ) ) ) {
			// It happened on another page: nobody would see it from here.
			const other = next.pages.find( ( p ) => old.pages.some( ( x ) => x.id === p.id && differs( x.sections, p.sections ) ) );
			if ( other && other.id !== now.current.pageId ) {
				toast( sprintf( said, other.title ), { about: 'step' } );
				openPage( other.id );
				return;
			}
		}
		const before = Object.fromEntries( shown( old ).map( ( s ) => [ s.id, JSON.stringify( s ) ] ) );
		const restyled = JSON.stringify( old.styles ) !== JSON.stringify( next.styles );
		restyled && loadCss( next.styles );
		draw( [
			...shown( next ).filter( ( s ) => before[ s.id ] && ( restyled || before[ s.id ] !== JSON.stringify( s ) ) ).map( ( s ) => s.id ),
			...[ 'header', 'footer', 'announce' ].filter( ( id ) => JSON.stringify( findItem( old, id ).item ) !== JSON.stringify( findItem( next, id ).item ) ),
		] );
		old.frame !== next.frame && reloadFrame();
	};
	const undo = () => travel( past, future, /* translators: %s: title of a page */ __( 'Undone on "%s"', 'mantrabrain-starter-sites' ) );
	/* Back to an earlier state as a new step, so that this can be undone, too. */
	const travelTo = ( doc ) => {
		past.current = [ ...past.current.slice( -79 ), doc ];
		const old = now.current.doc;
		travel( past, future );
		past.current = [ ...past.current, old ];
		future.current = [];
		setHistory( { past: past.current.length, future: 0 } );
	};
	/* What an app has saved. It is on the server already, so there is nothing to save. */
	refollow.current = ( site ) => {
		travelTo( site );
		clearTimeout( timer.current );
		dirty.current = loose.current = false;
		rev.current = site.rev;
		setSaved( 'saved' );
	};
	const redo = () => travel( future, past, /* translators: %s: title of a page */ __( 'Done again on "%s"', 'mantrabrain-starter-sites' ) );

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
		if ( styles.css || styles.palette?.length || styles.photos || styles.rhythm ) {
			// A look knows nothing of own colours, own CSS, the photos and the rhythm.
			options = { ...options, css: '' };
		}
		if ( options.css ) {
			styleRun.current++;
			css.current = options.css;
			canvas.current?.setCss( options.css );
			mirror.current?.setCss( options.css );
		}
		if ( part.colors && canvas.current?.root ) {
			Object.entries( part.colors ).forEach( ( [ role, value ] ) => canvas.current.doc.documentElement.style.setProperty( '--mantrio-' + role, value ) );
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
		setFrameUrl( draftUrl( first.id, id, win ) + '&t=' + Date.now() );
	};

	const reloadFrame = async () => {
		setReady( false );
		await stash();
		setFrameUrl( draftUrl( first.id, now.current.pageId, win ) + '&t=' + Date.now() );
	};

	/* Another language can turn the whole page around and brings its own words and style sheets. */
	const speaks = page.language || doc.language || '';
	const spoken = useRef( [ page.id, speaks ] );
	useEffect( () => {
		const [ id, was ] = spoken.current;
		spoken.current = [ page.id, speaks ];
		id === page.id && was !== speaks && reloadFrame();
	}, [ page.id, speaks ] );

	/* Whoever opens a section with the keyboard goes on in its panel. */
	const intoPanel = ( e ) => e.detail === 0 && setTimeout( () => document.querySelector( '.mantrio-panel__head h2' )?.focus(), 80 );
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
		const item = { id: uid(), section: slug, data: data || { ...clone( section.example ), ...( slug === 'contact-hours' && now.current.doc.facts.opening ? { from: 'facts' } : {} ) }, design: own.design || { tone: section.tone, space: 'normal', width: 'normal', hide: [] }, sample: own.sample ?? ! data, ...( own.twin ? { twin: own.twin } : {} ) };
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

	/* What the example still says in a longer text, such as "Write how it all began". One new title does not make it the owner's. */
	const saysExample = ( { section, data } ) => {
		const { fields, example } = sectionBySlug[ section ] || {};
		return !! fields && Object.entries( fields ).some( ( [ name, field ] ) => field.type === 'long' && isShown( field, data ) && toPlain( data[ name ] ).trim().length > 30 && toPlain( data[ name ] ).trim() === toPlain( example[ name ] ).trim() );
	};

	const editSection = ( id, fn, options = {} ) => change( ( d ) => {
		const { item } = findItem( d, id );
		if ( ! item ) {
			return false;
		}
		fn( item );
		item.sample = options.sample ?? ( !! item.sample && saysExample( item ) );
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
		toast( id === 'announce' ? __( 'Announcement removed.', 'mantrabrain-starter-sites' ) : __( 'Section removed.', 'mantrabrain-starter-sites' ), { about: 'step', action: { label: __( 'Undo', 'mantrabrain-starter-sites' ), run: undo } } );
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
		if ( id === 'bar' ) {
			setSide( 'facts' );
			return;
		}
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
			toast( sprintf( /* translators: %d: number */ __( 'There is room for %d here, not more.', 'mantrabrain-starter-sites' ), field.max || 12 ) );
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
			toast( __( 'Removed.', 'mantrabrain-starter-sites' ), { about: 'step', action: { label: __( 'Undo', 'mantrabrain-starter-sites' ), run: undo } } );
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
			[ __( 'This photo', 'mantrabrain-starter-sites' ), photo ? [ { icon: 'image', label: __( 'Change photo', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'photo', id: photo.id, path: photo.path } ) } ] : [] ],
			[ __( 'This entry', 'mantrabrain-starter-sites' ), path ? [
				at > 0 && one( 'arrow-up', __( 'Move it one earlier', 'mantrabrain-starter-sites' ), 'back' ),
				at < last && one( 'arrow-down', __( 'Move it one later', 'mantrabrain-starter-sites' ), 'on' ),
				one( 'copy', __( 'Duplicate the entry', 'mantrabrain-starter-sites' ), 'copy' ),
				one( 'plus', __( 'Add after this', 'mantrabrain-starter-sites' ), 'add' ),
				one( 'trash-2', __( 'Remove the entry', 'mantrabrain-starter-sites' ), 'remove', { danger: true } ),
			].filter( Boolean ) : [] ],
			[ sectionBySlug[ item.section ]?.title || __( 'This section', 'mantrabrain-starter-sites' ), [
				{ icon: 'settings', label: __( 'Content and design', 'mantrabrain-starter-sites' ), run: () => setSide( 'section' ) },
				kinOf( item.section ).length > 1 && { icon: 'layout-grid', label: __( 'Another layout', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'layout', id } ) },
				boot.can.ai && { icon: 'sparkles', label: __( 'Change with AI', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'ai', id } ) },
				...actions.ofSection( id ).map( ( a ) => ( { ...a, keys: a.keys && chord( a.keys ).join( ' ' ) } ) ),
				part && id === 'announce' && { icon: 'trash-2', label: __( 'Remove', 'mantrabrain-starter-sites' ), danger: true, run: () => removeSection( id ) },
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
		assistant: () => document.querySelector( '.mantrio-assist input' )?.focus(),
	} );
	/* Who has written on the page once needs no hint any more. */
	const known = () => {
		try {
			window.localStorage.setItem( 'mantrio-knows', '1' );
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
			w.location = draftUrl( doc.id, now.current.pageId, win ) + '&mantrio_plain=1';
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
			! e.defaultPrevented && e.target.closest?.( '.mantrio-studio__panel' ) && document.querySelector( '.mantrio-panel__head h2' )?.focus();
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

	const handlers = useLatest( { pick, openPage, tool, entry, keys, clip: actions.clip, setDialog, editSection, setFacts, setSide, draw } );
	const attach = () => {
		canvas.current?.destroy();
		const h = handlers.current;
		const c = new Canvas( frame.current, {
			select: ( id, field ) => {
				// The contact bar is made of facts, so it is set where they are.
				if ( id === 'bar' ) {
					handlers.current.pick( '' );
					handlers.current.setSide( 'facts' );
					return;
				}
				handlers.current.pick( id, field );
			},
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
			canvas.current = null;
			// A server that was busy for a moment gets a second chance.
			if ( ! c.doc && ! retried.current ) {
				retried.current = true;
				setTimeout( () => setFrameUrl( draftUrl( first.id, now.current.pageId, win ) + '&t=' + Date.now() ), 700 );
				return;
			}
			setReady( c.doc ? 'broken' : 'closed' );
			return;
		}
		retried.current = false;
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
	const menuKey = JSON.stringify( [ doc.menu, doc.pages.map( ( p ) => [ p.id, p.title, p.menu, p.home ] ), isAuto( doc ) && doc.pages[ 0 ].sections.map( ( s ) => [ s.id, s.section, s.data.title, s.data.eyebrow, s.design.when, s.design.hide ] ) ] );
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
		reload: () => reloadFrame(),
	} );
	const drawAll = () => draw( [ ...shown().map( ( s ) => s.id ), ...( now.current.doc.frame === 'own' ? [ 'header', 'footer' ] : [] ), ...( now.current.doc.announce ? [ 'announce' ] : [] ) ] );
	/* What the server writes from the facts: the contact bar, and the hours wherever they stand. */
	const { phone, email, address, opening } = doc.facts;
	const factKeys = { bar: JSON.stringify( [ doc.bar, phone, email, address, doc.language, doc.pages.map( ( p ) => [ p.id, p.slug ] ) ] ), hours: JSON.stringify( opening || null ) };
	const factsShown = useRef( factKeys );
	useEffect( () => {
		if ( ready !== true ) {
			return;
		}
		const was = factsShown.current;
		const wait = ( was.bar !== factKeys.bar || was.hours !== factKeys.hours ) && setTimeout( () => {
			factsShown.current = factKeys;
			was.hours !== factKeys.hours && drawAll();
			was.bar !== factKeys.bar && draw( [ 'bar' ] );
		}, 350 );
		return () => clearTimeout( wait );
	}, [ factKeys.bar, factKeys.hours, ready ] );
	/* Sections whose hours were typed by hand, although the facts have them now. */
	const typedHours = opening ? doc.pages.flatMap( ( p ) => p.sections.filter( ( s ) => s.section === 'contact-hours' && s.data.from !== 'facts' ).map( ( s ) => s.id ) ) : [];
	const saveText = { saved: __( 'Saved', 'mantrabrain-starter-sites' ), saving: __( 'Saving', 'mantrabrain-starter-sites' ), waiting: __( 'Not saved yet', 'mantrabrain-starter-sites' ), failed: __( 'Not saved yet', 'mantrabrain-starter-sites' ) }[ saved ];

	const online = doc.pages.some( ( p ) => p.live?.status === 'publish' );
	const isLaunched = doc.status === 'live' && saved === 'saved' && doc.launched === rev.current;
	const standing = doc.status !== 'live' ? __( 'Only in the studio so far', 'mantrabrain-starter-sites' )
		: ! isLaunched ? __( 'Changes are not launched yet', 'mantrabrain-starter-sites' )
			: online ? sign.on ? __( 'Launched, but visitors see your sign', 'mantrabrain-starter-sites' ) : __( 'Online, nothing new to launch', 'mantrabrain-starter-sites' ) : __( 'On your site as drafts', 'mantrabrain-starter-sites' );

	return (
		<div className={ cx( 'mantrio-studio', ! side && 'is-wide' ) }>
			<FontFaces />
			<div className="mantrio-studio__top">
				<Button kind="ghost" icon="arrow-left" label={ __( 'Leave the studio', 'mantrabrain-starter-sites' ) } href="#/" onClick={ ( e ) => {
					if ( dirty.current ) {
						e.preventDefault();
						setDialog( { type: 'leave' } );
					}
				} } />
				<div className="mantrio-studio__name">
					<input className="mantrio-studio__title" type="text" value={ doc.title } aria-label={ __( 'Name of this website in the studio', 'mantrabrain-starter-sites' ) } onChange={ ( e ) => change( ( d ) => {
						d.title = e.target.value;
					}, { key: 'title' } ) } />
					<span className={ cx( 'mantrio-saved', 'is-' + saved, saved === 'saved' && ! ( isLaunched && online ) && ( doc.status === 'live' && ! isLaunched ? 'is-ahead' : 'is-private' ) ) } role="status">{ saved === 'failed' ? <Icon name="triangle-alert" size={ 12 } /> : <i /> }<span>{ saved === 'saved' ? <><span className="mantrio-hidden">{ saveText }. </span>{ standing }</> : saveText }</span></span>
				</div>
				<div className="mantrio-studio__mid">
					<Choice label={ __( 'Screen', 'mantrabrain-starter-sites' ) } hideLabel value={ screen === 'both' && ! roomy ? 'desktop' : screen } onChange={ setDevice } options={ roomy ? [ ...devices, both ] : devices } />
					<span className="mantrio-studio__width">{ device === 'desktop' ? sprintf( '%d%%', Math.round( scale * 100 ) ) : sprintf( '%d px', width ) }</span>
				</div>
				<div className="mantrio-studio__acts">
					<Button kind="ghost" icon="undo-2" label={ __( 'Undo', 'mantrabrain-starter-sites' ) } disabled={ ! history.past } onClick={ undo } />
					<Button kind="ghost" icon="redo-2" className="is-redo" label={ __( 'Redo', 'mantrabrain-starter-sites' ) } disabled={ ! history.future } onClick={ redo } />
					<i />
					<Todo count={ todo.length + notes.length } on={ side === 'todo' } onClick={ () => setSide( side === 'todo' ? '' : 'todo' ) } />
					{ sign.on && <Button kind="ghost" icon="eye-off" className="mantrio-share is-sign" label={ __( 'Visitors see your sign', 'mantrabrain-starter-sites' ) } onClick={ () => setDialog( { type: 'sign' } ) } /> }
					<Button kind="ghost" icon="share-2" className="mantrio-share" label={ __( 'Show it to others', 'mantrabrain-starter-sites' ) } onClick={ () => setDialog( { type: 'share' } ) } />
					<Button kind="ghost" icon="eye" onClick={ openPreview }>{ __( 'Preview', 'mantrabrain-starter-sites' ) }</Button>
					<Menu label={ __( 'More', 'mantrabrain-starter-sites' ) } items={ [
						{ icon: 'search', label: __( 'Search', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'palette' } ) },
						window.innerWidth <= 380 && history.future && { icon: 'redo-2', label: __( 'Redo', 'mantrabrain-starter-sites' ), run: redo },
						window.innerWidth < 782 && { icon: 'eye', label: __( 'Preview in a new tab', 'mantrabrain-starter-sites' ), run: openPreview },
						{ icon: 'replace', label: __( 'Find and replace', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'find' } ) },
						{ icon: 'share-2', label: __( 'Show it to others', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'share' } ) },
						sign.on && { icon: 'eye-off', label: __( 'Visitors see your sign', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'sign' } ) },
						{ icon: 'clock', label: __( 'Earlier versions', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'versions' } ) },
						{ icon: 'file-down', label: __( 'Save as a file', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'file' } ) },
						{ icon: 'keyboard', label: __( 'Show all keys', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'keys' } ) },
					] } />
					<Button key={ 'save' + ( saved === 'saved' ? fresh : '' ) } className={ cx( 'mantrio-save', 'is-' + saved, saved === 'saved' && fresh && 'is-fresh' ) } icon={ saved === 'saved' ? 'check' : 'save' } label={ saved === 'saved' ? __( 'Everything is saved', 'mantrabrain-starter-sites' ) : __( 'Save', 'mantrabrain-starter-sites' ) } busy={ saved === 'saving' } disabled={ saved === 'saved' } onClick={ () => save() }>{ { saved: __( 'Saved', 'mantrabrain-starter-sites' ), saving: __( 'Saving', 'mantrabrain-starter-sites' ) }[ saved ] || __( 'Save', 'mantrabrain-starter-sites' ) }</Button>
					<Button kind={ isLaunched && online ? undefined : 'primary' } onClick={ () => setDialog( { type: 'launch' } ) }>{ isLaunched && online ? __( 'Launch again', 'mantrabrain-starter-sites' ) : doc.status === 'live' ? <><span className="mantrio-long">{ __( 'Launch changes', 'mantrabrain-starter-sites' ) }</span><span className="mantrio-short">{ __( 'Launch', 'mantrabrain-starter-sites' ) }</span></> : __( 'Launch', 'mantrabrain-starter-sites' ) }</Button>
				</div>
			</div>

			<nav className="mantrio-rail" aria-label={ __( 'Studio', 'mantrabrain-starter-sites' ) }>
				<div role="tablist" aria-orientation="vertical">
					{ [ [ 'pages', 'file-text', __( 'Pages', 'mantrabrain-starter-sites' ) ], [ 'look', 'palette', __( 'Look', 'mantrabrain-starter-sites' ) ], [ 'facts', 'store', __( 'Business', 'mantrabrain-starter-sites' ) ], [ 'shop', 'shopping-bag', __( 'Shop', 'mantrabrain-starter-sites' ) ], ...partnerKinds().map( ( k ) => [ k, partnerWords[ k ].icon, partnerWords[ k ].title ] ), ...( lists.can_change || usesLists( doc, lists ) ? [ [ 'lists', 'list', __( 'Lists', 'mantrabrain-starter-sites' ) ] ] : [] ) ].map( ( [ id, icon, name ] ) => <button key={ id } type="button" role="tab" aria-selected={ ( { page: 'pages', section: 'pages' }[ side ] || side ) === id } title={ side === id ? __( 'Close the panel', 'mantrabrain-starter-sites' ) : undefined } onClick={ () => setSide( side === id ? '' : id ) }><Icon name={ icon } size={ 20 } />{ name }</button> ) }
				</div>
				<button type="button" className="mantrio-rail__add" onClick={ () => setDialog( { type: 'add', at: current && ! sectionBySlug[ current.section ]?.frame ? page.sections.indexOf( current ) + 1 : page.sections.length } ) }><Icon name="plus" size={ 20 } />{ __( 'Section', 'mantrabrain-starter-sites' ) }</button>
			</nav>

			{ side && <aside className="mantrio-studio__panel" aria-label={ __( 'Panel', 'mantrabrain-starter-sites' ) }>
				<div className="mantrio-panel__head">
					{ [ 'page', 'section' ].includes( side ) && <Button kind="ghost" small icon="arrow-left" label={ __( 'Back to the pages', 'mantrabrain-starter-sites' ) } onClick={ () => setSide( 'pages' ) } /> }
					<h2 tabIndex={ -1 }>{ side === 'section' ? ( current ? sectionBySlug[ current.section ]?.title : { header: __( 'Header', 'mantrabrain-starter-sites' ), footer: __( 'Footer', 'mantrabrain-starter-sites' ) }[ selected ] || __( 'Section', 'mantrabrain-starter-sites' ) ) : side === 'page' ? page.title : { pages: __( 'Pages', 'mantrabrain-starter-sites' ), look: __( 'Look', 'mantrabrain-starter-sites' ), facts: __( 'Business', 'mantrabrain-starter-sites' ), shop: __( 'Shop', 'mantrabrain-starter-sites' ), lists: __( 'Lists', 'mantrabrain-starter-sites' ), todo: __( 'To do', 'mantrabrain-starter-sites' ), trips: partnerWords.trips.title, courses: partnerWords.courses.title }[ side ] }</h2>
					{ side === 'section' && current && ! sectionBySlug[ current.section ]?.frame && <Menu label={ __( 'More for this section', 'mantrabrain-starter-sites' ) } items={ actions.ofSection( current.id ) } /> }
					<Button kind="ghost" small icon="x" label={ __( 'Close the panel', 'mantrabrain-starter-sites' ) } onClick={ () => setSide( '' ) } />
				</div>
				{ side === 'section' && ( current
					? <Screen.Provider value={ { device, setDevice, styles: doc.styles, design: current.design, data: current.data, setBoxes } }><ToFacts.Provider value={ () => setSide( 'facts' ) }><Inspector key={ current.key || current.id } item={ current } doc={ doc } tab={ tab } setTab={ setTab } focus={ focus } setFocus={ ( f ) => {
						setFocus( f );
						canvas.current?.setEntry( entryOf( current.section, f ) );
					} } edit={ editSection } rename={ ( id, name ) => change( ( d ) => renameAnchor( d, id, name ), { draw: [ id ] } ) } draw={ draw } setDialog={ setDialog } changeLayout={ changeLayout } change={ change } showPart={ showPart } peek={ ( id ) => canvas.current?.peek( id ) } /></ToFacts.Provider></Screen.Provider>
					: <div className="mantrio-studio__scroll">{ isFrame( selected ) && doc.frame === 'own' ? <PartBar doc={ doc } which={ selected } change={ change } setDialog={ setDialog } showPart={ showPart } /> : <p className="mantrio-muted">{ __( 'Click a section on the page.', 'mantrabrain-starter-sites' ) }</p> }</div> ) }
				{ side === 'page' && <PagePanel page={ page } doc={ doc } change={ change } setDialog={ setDialog } /> }
				{ [ 'pages', 'look', 'facts', 'shop', 'trips', 'courses', 'lists', 'todo' ].includes( side ) && <div className="mantrio-studio__scroll">
					{ side === 'pages' && ! knows && <p className="mantrio-tip"><Icon name="pencil" size={ 16 } />{ __( 'Click any text or photo on the page to change it.', 'mantrabrain-starter-sites' ) }</p> }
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
						<h3>{ __( 'Header and footer', 'mantrabrain-starter-sites' ) }</h3>
						<Choice label={ __( 'Header and footer', 'mantrabrain-starter-sites' ) } hideLabel value={ doc.frame } onChange={ ( v ) => {
							change( ( d ) => {
								d.frame = v;
							} );
							pick( '' );
							reloadFrame();
						} } options={ [ [ 'own', __( 'Of this website', 'mantrabrain-starter-sites' ) ], [ 'theme', __( 'Of the theme', 'mantrabrain-starter-sites' ) ] ] } />
						<p className="mantrio-muted">{ doc.frame === 'own' ? __( 'The pages do not need your theme and load nothing of it, so they look the same with every theme and open faster.', 'mantrabrain-starter-sites' ) : __( 'Your theme shows its header, menu and footer around the pages.', 'mantrabrain-starter-sites' ) }</p></> }
					{ side === 'facts' && <><p className="mantrio-muted">{ __( 'Write it once. It changes in every place on every page.', 'mantrabrain-starter-sites' ) }</p><FactFields facts={ doc.facts } onChange={ ( f ) => setFacts( f ) } />
						{ typedHours.length > 0 && <Notice action={ <Button small onClick={ () => change( ( d ) => d.pages.forEach( ( p ) => p.sections.forEach( ( s ) => {
							if ( typedHours.includes( s.id ) ) {
								s.data.from = 'facts';
								s.sample = false;
							}
						} ) ), { draw: typedHours.filter( ( id ) => shown().some( ( s ) => s.id === id ) ) } ) }>{ __( 'Show these there', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'The section "Opening hours" on your pages still shows hours that were typed there.', 'mantrabrain-starter-sites' ) }</Notice> }
						<LanguageSelect label={ __( 'Language of this website', 'mantrabrain-starter-sites' ) } standard={ sprintf( /* translators: %s: name of a language */ __( 'As WordPress (%s)', 'mantrabrain-starter-sites' ), boot.languages.wordpress ) } value={ doc.language } onChange={ ( v ) => change( ( d ) => {
							d.language = v;
						}, { key: 'language' } ) } help={ __( 'Choose it when the texts are not in the language of your WordPress. It also sets whether people read from the left or from the right.', 'mantrabrain-starter-sites' ) } />
						<BarPanel doc={ doc } change={ change } LinkField={ LinkField } device={ screen === 'both' ? 'mobile' : device } setDevice={ ( v ) => screen === 'both' && roomy || setDevice( v ) } /></> }
					{ side === 'shop' && <ShopPanel doc={ doc } change={ change } save={ save } add={ ( slug ) => addSection( slug, current && ! sectionBySlug[ current.section ]?.frame ? page.sections.indexOf( current ) + 1 : page.sections.length, clone( sectionBySlug[ slug ].example ) ) } redraw={ () => draw( page.sections.filter( ( s ) => sectionBySlug[ s.section ]?.category === 'shop' ).map( ( s ) => s.id ) ) } /> }
					{ partnerWords[ side ] && <PartnerPanel key={ side } kind={ side } doc={ doc } change={ change } add={ ( slug ) => addSection( slug, current && ! sectionBySlug[ current.section ]?.frame ? page.sections.indexOf( current ) + 1 : page.sections.length, clone( sectionBySlug[ slug ].example ) ) } /> }
					{ side === 'lists' && <ListsPanel doc={ doc } add={ ( slug, list ) => addSection( slug, current && ! sectionBySlug[ current.section ]?.frame ? page.sections.indexOf( current ) + 1 : page.sections.length, { ...clone( sectionBySlug[ slug ].example ), list } ) } redraw={ () => draw( shown().filter( ( s ) => sectionBySlug[ s.section ]?.category === 'lists' ).map( ( s ) => s.id ) ) } /> }
					{ side === 'todo' && <>
						<ShareAnswer share={ share } act={ shareAct } />
						<Notes doc={ doc } share={ share } act={ shareAct } show={ show } />
						{ ( notes.length > 0 || share?.notes.length > 0 ) && <h3>{ __( 'Before you launch', 'mantrabrain-starter-sites' ) }</h3> }
						<Left rows={ todo } />
						<Tips rows={ tips } undo={ undo } />
					</> }
				</div> }
			</aside> }

			<div className="mantrio-studio__stage" ref={ stageRef } data-device={ device } data-twin={ twin ? '' : undefined }>
				<div className="mantrio-studio__frame" style={ { width: width * scale, height: stage.height - 32 } }>
					<iframe key={ frameUrl } ref={ frame } src={ frameUrl } title={ sprintf( /* translators: %s: title of a page */ __( 'Page: %s', 'mantrabrain-starter-sites' ), page.title ) } style={ { width, height: ( stage.height - 32 ) / scale, transform: `scale(${ scale })` } } onLoad={ attach } />
				</div>
				{ twin && <div className="mantrio-studio__frame is-phone" style={ { width: widths.mobile * small, height: Math.min( stage.height - 32, 844 * small ) } }>
					<iframe key={ frameUrl } ref={ twinFrame } src={ frameUrl } title={ __( 'The same page on a phone', 'mantrabrain-starter-sites' ) } tabIndex="-1" style={ { width: widths.mobile, height: Math.min( ( stage.height - 32 ) / small, 844 ), transform: `scale(${ small })` } } onLoad={ attachMirror } />
				</div> }
				{ ready !== true && <div className="mantrio-studio__wait">{ ready === 'broken' || ready === 'closed'
					? <Notice kind="error" action={ <span className="mantrio-row">
						<Button small onClick={ () => {
							retried.current = false;
							reloadFrame();
						} }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button>
						<Button small kind="ghost" icon="external-link" href={ frameUrl } target="_blank" rel="noreferrer">{ __( 'Open in a new tab', 'mantrabrain-starter-sites' ) }</Button>
					</span> }>{ ready === 'closed'
							? __( 'Your browser could not show the page here. Your design is safe. If the page opens in a new tab, a security plugin or your server forbids showing it inside another page (X-Frame-Options). If it does not, the theme or a plugin stops with an error.', 'mantrabrain-starter-sites' )
							: __( 'The page could not be shown. Maybe the preview has expired, or the theme or another plugin stops it.', 'mantrabrain-starter-sites' ) }</Notice>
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
			{ dialog?.type === 'menu' && <Dialog title={ __( 'Menu', 'mantrabrain-starter-sites' ) } onClose={ () => setDialog( null ) }><MenuEditor doc={ doc } change={ change } peek={ () => {} } LinkField={ LinkField } PhotoField={ PhotoField } /></Dialog> }
			{ dialog?.type === 'parts' && <PartsDialog doc={ doc } change={ change } onClose={ () => setDialog( null ) } showPart={ showPart } /> }
			{ dialog?.type === 'announce' && <AnnounceDialog onClose={ () => setDialog( null ) } onPick={ ( slug ) => {
				setDialog( null );
				addAnnounce( slug );
			} } /> }
			{ dialog?.type === 'palette' && <Palette key={ dialog.id || 'all' } title={ dialog.id ? __( 'This section', 'mantrabrain-starter-sites' ) : undefined } rows={ dialog.id ? actions.ofSection( dialog.id ) : actions.everything() } onClose={ () => setDialog( null ) } /> }
			{ menu && <PointMenu key={ menu.x + '-' + menu.y } x={ menu.x } y={ menu.y } onClose={ () => setMenu( null ) } groups={ pointGroups( menu ) } /> }
			{ dialog?.type === 'share' && <ShareDialog id={ first.id } share={ share } act={ shareAct } save={ save } onClose={ () => setDialog( null ) } notes={ () => {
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
				toast( __( 'The descriptions are saved in the media library.', 'mantrabrain-starter-sites' ) );
			} } /> }
			{ dialog?.type === 'file' && <SaveFileDialog id={ first.id } title={ doc.title } save={ save } onClose={ () => setDialog( null ) } /> }
			{ dialog?.type === 'keys' && <Shortcuts onClose={ () => setDialog( null ) } /> }
			{ dialog?.type === 'keep' && findItem( doc, dialog.id ).item && <KeepDialog doc={ doc } item={ findItem( doc, dialog.id ).item } onClose={ () => setDialog( null ) } /> }
			{ dialog?.type === 'twins' && findItem( doc, dialog.id ).page && <TwinsDialog doc={ doc } { ...findItem( doc, dialog.id ) } change={ change } onClose={ () => setDialog( null ) } /> }
			{ dialog?.type === 'versions' && <Versions doc={ doc } pageId={ pageId } save={ save } onClose={ () => setDialog( null ) } restore={ ( old ) => {
				pick( '' );
				travelTo( restored( now.current.doc, old ) );
				toast( __( 'The earlier version is back.', 'mantrabrain-starter-sites' ), { about: 'step', action: { label: __( 'Undo', 'mantrabrain-starter-sites' ), run: undo } } );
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
				toast( __( 'The AI has changed the section.', 'mantrabrain-starter-sites' ), { about: 'step', action: { label: __( 'Undo', 'mantrabrain-starter-sites' ), run: undo } } );
			} } /> }
			{ dialog?.type === 'photo' && findItem( doc, dialog.id ).item && <PhotoPicker value={ getAt( findItem( doc, dialog.id ).item.data, dialog.path ) } onClose={ () => setDialog( null ) } onPick={ ( v ) => editSection( dialog.id, ( s ) => putPhoto( s, dialog.path, v ), { sample: findItem( now.current.doc, dialog.id ).item.sample, draw: [ dialog.id ] } ) } /> }
			{ dialog?.type === 'sign' && <Dialog title={ __( 'Opening soon', 'mantrabrain-starter-sites' ) } onClose={ () => setDialog( null ) }>{ sign.on ? <StillClosed /> : <Notice kind="success">{ __( 'Your website is open. Visitors see it now.', 'mantrabrain-starter-sites' ) }</Notice> }</Dialog> }
			{ dialog?.type === 'launch' && <Launch doc={ doc } save={ save } stash={ stash } win={ win } onClose={ () => setDialog( null ) } show={ ( p, id ) => {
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
				const next = { ...now.current.doc, status: site.status, launched: site.launched, pages: now.current.doc.pages.map( ( p ) => ( { ...p, live: fresh[ p.id ]?.live, post_id: fresh[ p.id ]?.post_id } ) ) };
				now.current.doc = next;
				setDoc( next );
			} } /> }
			{ dialog?.type === 'leave' && <Dialog title={ __( 'Save your changes?', 'mantrabrain-starter-sites' ) } onClose={ () => setDialog( null ) } footer={ <>
				<Button onClick={ async () => {
					clearTimeout( timer.current );
					await saving.current;
					dirty.current = loose.current = false;
					await api( 'DELETE', `/sites/${ first.id }/draft?win=${ win }` ).catch( () => {} );
					go( '' );
				} }>{ __( 'Leave without saving', 'mantrabrain-starter-sites' ) }</Button>
				<Button kind="primary" icon="save" busy={ saved === 'saving' } onClick={ async () => {
					await save() ? go( '' ) : setDialog( null );
				} }>{ __( 'Save and leave', 'mantrabrain-starter-sites' ) }</Button>
			</> }><p>{ __( 'Without saving, the website stays in the studio as it was when you last saved it. Visitors see no change until you launch.', 'mantrabrain-starter-sites' ) }</p></Dialog> }
			{ conflict && <Dialog title={ __( 'Changed in another window', 'mantrabrain-starter-sites' ) } locked onClose={ () => {} } footer={ <>
				<Button onClick={ async () => {
					dirty.current = loose.current = false;
					await api( 'DELETE', `/sites/${ first.id }/draft?win=${ win }` ).catch( () => {} );
					window.location.reload();
				} }>{ __( 'Take the other version', 'mantrabrain-starter-sites' ) }</Button>
				<Button kind="primary" onClick={ () => {
					setConflict( false );
					save( true );
				} }>{ __( 'Keep what I see here', 'mantrabrain-starter-sites' ) }</Button>
			</> }><p>{ __( 'Someone, maybe you in another tab, has saved this website in the meantime. Only one version can stay.', 'mantrabrain-starter-sites' ) }</p></Dialog> }
			<Assistant now={ now } change={ change } show={ show } setStyles={ setStyles } changeLayout={ changeLayout } travelTo={ travelTo } selected={ selected } page={ page } />
		</div>
	);
};

/* ---- Left: pages ---- */

const Pages = ( { doc, page, change, open, settings, selected, pick, move, add, setDialog, removeAnnounce } ) => {
	const [ remove, setRemove ] = useState( null );
	const [ fresh, setFresh ] = useState( false );
	const edit = ( id, fn ) => {
		change( ( d ) => fn( d.pages.find( ( p ) => p.id === id ), d ) );
	};
	const movePage = ( i, by ) => {
		change( ( d ) => {
			d.pages.splice( i + by, 0, ...d.pages.splice( i, 1 ) );
		} );
	};
	return <>
		<ul className="mantrio-pages">
			{ doc.pages.map( ( p, i ) => (
				<li key={ p.id } className={ p.id === page.id ? 'is-on' : '' }>
					<div className="mantrio-pages__row">
						<button type="button" onClick={ () => open( p.id ) } aria-current={ p.id === page.id ? 'page' : undefined }><Icon name={ p.home ? 'house' : 'file-text' } size={ 16 } /><span>{ p.title }</span>{ ! p.menu && <small>{ __( 'not in the menu', 'mantrabrain-starter-sites' ) }</small> }{ p.live?.changed && <small>{ __( 'changed in the editor', 'mantrabrain-starter-sites' ) }</small> }</button>
						<Menu label={ sprintf( __( 'More for %s', 'mantrabrain-starter-sites' ), p.title ) } items={ [
							{ icon: 'settings', label: __( 'Name, address, search engines', 'mantrabrain-starter-sites' ), run: () => settings( p.id ) },
							i > 0 && { icon: 'arrow-up', label: __( 'Move up', 'mantrabrain-starter-sites' ), run: () => movePage( i, -1 ) },
							i < doc.pages.length - 1 && { icon: 'arrow-down', label: __( 'Move down', 'mantrabrain-starter-sites' ), run: () => movePage( i, 1 ) },
							! p.home && doc.scope === 'site' && { icon: 'house', label: __( 'Make it the home page', 'mantrabrain-starter-sites' ), run: () => {
								edit( p.id, ( x, d ) => d.pages.forEach( ( y ) => {
									y.home = y === x;
								} ) );
							} },
							{ icon: 'menu', label: p.menu ? __( 'Take out of the menu', 'mantrabrain-starter-sites' ) : __( 'Put in the menu', 'mantrabrain-starter-sites' ), run: () => {
								edit( p.id, ( x ) => {
									x.menu = ! x.menu;
								} );
							} },
							{ icon: 'copy', label: __( 'Duplicate', 'mantrabrain-starter-sites' ), run: () => {
								const copy = { ...freshPage( p, uid() ), slug: '', home: false, post_id: 0, live: null, title: sprintf( __( '%s (copy)', 'mantrabrain-starter-sites' ), p.title ) };
								change( ( d ) => {
									d.pages.splice( i + 1, 0, copy );
								} );
								open( copy.id );
							} },
							p.live && { icon: 'external-link', label: __( 'See it live', 'mantrabrain-starter-sites' ), href: p.live.url, blank: true },
							p.live && { icon: 'pencil', label: __( 'Open in the block editor', 'mantrabrain-starter-sites' ), href: p.live.edit, blank: true },
							doc.pages.length > 1 && { icon: 'trash-2', label: __( 'Remove', 'mantrabrain-starter-sites' ), danger: true, run: () => setRemove( p ) },
						] } />
					</div>
					{ p.id === page.id && (
						<ol className="mantrio-outline">
							{ doc.frame === 'own' && <li className={ cx( 'is-frame', selected === 'header' && 'is-on' ) }><button type="button" onClick={ ( e ) => pick( 'header', e ) }><Icon name="panel-top" size={ 14 } /><span>{ __( 'Header', 'mantrabrain-starter-sites' ) }</span></button></li> }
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
									<button type="button" onClick={ ( e ) => pick( s.id, e ) }><Icon name="grip-vertical" size={ 14 } /><span>{ titleOf( s ) }</span>{ s.twin && <b title={ __( 'Stands on several pages', 'mantrabrain-starter-sites' ) }><Icon name="layers" size={ 13 } /></b> }{ s.design.when && <b title={ sprintf( /* translators: %s: for example: until May 3, 2027 */ __( 'Not always shown: %s', 'mantrabrain-starter-sites' ), whenWords( s.design.when ) ) }><Icon name="clock" size={ 13 } /></b> }{ s.sample && <i title={ __( 'Still has sample text', 'mantrabrain-starter-sites' ) } /> }</button>
								</li>
							) ) }
							<li><Button small kind="ghost" icon="plus" onClick={ add }>{ __( 'Add section', 'mantrabrain-starter-sites' ) }</Button></li>
							{ doc.frame === 'own' && <li className={ cx( 'is-frame', selected === 'footer' && 'is-on' ) }><button type="button" onClick={ ( e ) => pick( 'footer', e ) }><Icon name="panel-bottom" size={ 14 } /><span>{ __( 'Footer', 'mantrabrain-starter-sites' ) }</span></button></li> }
						</ol>
					) }
				</li>
			) ) }
		</ul>
		<Button icon="plus" onClick={ () => setFresh( true ) }>{ __( 'New page', 'mantrabrain-starter-sites' ) }</Button>
		{ fresh && <NewPageDialog onClose={ () => setFresh( false ) } onPick={ ( kind ) => {
			const id = uid();
			setFresh( false );
			change( ( d ) => {
				const name = kind.id !== 'title' ? kind.label : __( 'New page', 'mantrabrain-starter-sites' );
				let title = name;
				for ( let n = 2; d.pages.some( ( p ) => p.title === title ); n++ ) {
					title = name + ' ' + n;
				}
				d.pages.push( { id, title, slug: '', home: false, menu: true, seo: { title: '', description: '' }, sections: pageSections( kind, title, d ) } );
			} );
			open( id );
		} } /> }
		{ doc.scope === 'site' && <div className="mantrio-every">
			<h3>{ __( 'Menu', 'mantrabrain-starter-sites' ) }</h3>
			<p className="mantrio-muted">{ __( 'Put entries below others, add links, or open a wide area with columns and a photo.', 'mantrabrain-starter-sites' ) }</p>
			<Button small icon="menu" onClick={ () => ( doc.frame === 'own' ? pick( 'header' ) : setDialog( { type: 'menu' } ) ) }>{ __( 'Arrange the menu', 'mantrabrain-starter-sites' ) }</Button>
		</div> }
		<div className="mantrio-every">
			<h3>{ __( 'Announcement', 'mantrabrain-starter-sites' ) }</h3>
			{ doc.announce ? <div className={ cx( 'mantrio-pages__row', selected === 'announce' && 'is-on' ) }>
				<button type="button" onClick={ () => pick( 'announce' ) }><Icon name="megaphone" size={ 16 } /><span>{ titleOf( doc.announce ) || __( 'Announcement', 'mantrabrain-starter-sites' ) }</span><small>{ sectionBySlug[ doc.announce.section ]?.title }</small></button>
				<span><Button small kind="ghost" icon="trash-2" label={ __( 'Remove the announcement', 'mantrabrain-starter-sites' ) } onClick={ removeAnnounce } /></span>
			</div> : <>
				<p className="mantrio-muted">{ __( 'News, an offer or a sign-up, as a bar or a small window on your pages.', 'mantrabrain-starter-sites' ) }</p>
				<Button small icon="megaphone" onClick={ () => setDialog( { type: 'announce' } ) }>{ __( 'Add an announcement', 'mantrabrain-starter-sites' ) }</Button>
			</> }
		</div>
		{ remove && <Confirm title={ sprintf( __( 'Remove "%s"?', 'mantrabrain-starter-sites' ), remove.title ) } yes={ __( 'Remove', 'mantrabrain-starter-sites' ) } danger onClose={ () => setRemove( null ) } onYes={ async () => {
			change( ( d ) => {
				d.pages = d.pages.filter( ( p ) => p.id !== remove.id );
				if ( doc.scope === 'site' && ! d.pages.some( ( p ) => p.home ) ) {
					d.pages[ 0 ].home = true;
				}
			} );
			if ( remove.id === page.id ) {
				open( doc.pages.find( ( p ) => p.id !== remove.id ).id );
			}
		} }><p>{ remove.live ? __( 'It goes away in the studio. The page it has launched stays on your site until you delete it under Pages.', 'mantrabrain-starter-sites' ) : __( 'You can bring it back with Undo.', 'mantrabrain-starter-sites' ) }</p></Confirm> }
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
		{ boot.can.ai && ai.ready && <div className="mantrio-ask">
			<Text label={ __( 'Or describe the mood', 'mantrabrain-starter-sites' ) } value={ wish } onChange={ setWish } placeholder={ __( 'Calm, like a morning by the sea', 'mantrabrain-starter-sites' ) } />
			<Button small icon="sparkles" busy={ state.busy } disabled={ ! wish.trim() } onClick={ ask }>{ __( 'Suggest colours', 'mantrabrain-starter-sites' ) }</Button>
			{ state.error && <Notice kind="error">{ state.error }</Notice> }
		</div> }
		<h3>{ __( 'Fine tuning', 'mantrabrain-starter-sites' ) }</h3>
		<div className="mantrio-folds">
		<Fold title={ __( 'Colours', 'mantrabrain-starter-sites' ) } start><div className="mantrio-colors">{ roles.map( ( [ role, name ] ) => <label key={ role }><input type="color" value={ c[ role ] } onChange={ ( e ) => setStyles( { colors: { ...c, [ role ]: e.target.value } }, { key: 'color-' + role } ) } /><span>{ name }</span></label> ) }</div>
		{ weak.map( ( [ a, b ] ) => <Notice key={ a + b } kind="warning">{ sprintf( /* translators: 1, 2: names of colours */ __( '"%1$s" is hard to read on "%2$s".', 'mantrabrain-starter-sites' ), names[ a ], names[ b ] ) }</Notice> ) }
		<OwnColors styles={ s } setStyles={ setStyles } /></Fold>
		<Fold title={ __( 'Fonts', 'mantrabrain-starter-sites' ) }>
		<Select label={ __( 'Titles', 'mantrabrain-starter-sites' ) } value={ s.font_heading } onChange={ ( v ) => setStyles( { font_heading: v } ) } options={ fonts } />
		<Range label={ __( 'Weight of titles', 'mantrabrain-starter-sites' ) } min={ 400 } max={ 800 } step={ 100 } value={ s.heading_weight } onChange={ ( v ) => setStyles( { heading_weight: v }, { key: 'weight' } ) } />
		<Select label={ __( 'Text', 'mantrabrain-starter-sites' ) } value={ s.font_body } onChange={ ( v ) => setStyles( { font_body: v } ) } options={ fonts } />
		<OwnFonts styles={ s } setStyles={ setStyles } /></Fold>
		<Fold title={ __( 'Corners, space, width', 'mantrabrain-starter-sites' ) }>
		<Range label={ __( 'Corners of photos and boxes', 'mantrabrain-starter-sites' ) } min={ 0 } max={ 40 } unit="px" value={ s.radius } onChange={ ( v ) => setStyles( { radius: v }, { key: 'radius' } ) } />
		<Range label={ __( 'Corners of buttons', 'mantrabrain-starter-sites' ) } min={ 0 } max={ 30 } unit="px" value={ Math.min( 30, s.button_radius ) } onChange={ ( v ) => setStyles( { button_radius: v >= 30 ? 999 : v }, { key: 'button' } ) } />
		<Choice label={ __( 'Space between sections', 'mantrabrain-starter-sites' ) } value={ s.space } onChange={ ( v ) => setStyles( { space: v } ) } options={ [ [ 'compact', __( 'Little', 'mantrabrain-starter-sites' ) ], [ 'normal', __( 'Normal', 'mantrabrain-starter-sites' ) ], [ 'airy', __( 'Much', 'mantrabrain-starter-sites' ) ] ] } />
		<Toggle label={ __( 'Rhythm', 'mantrabrain-starter-sites' ) } help={ __( 'Large words get more room and a larger title, lists and prices less. Off, all sections are alike.', 'mantrabrain-starter-sites' ) } checked={ s.rhythm === 'steps' } onChange={ ( v ) => setStyles( { rhythm: v ? 'steps' : 'even' } ) } />
		<Toggle label={ __( 'Gentle movement', 'mantrabrain-starter-sites' ) } help={ __( 'Sections rise a little as people scroll. It needs no script and costs no speed.', 'mantrabrain-starter-sites' ) } checked={ !! s.motion } onChange={ ( v ) => setStyles( { motion: v } ) } />
		<Range label={ __( 'Width of the content', 'mantrabrain-starter-sites' ) } min={ 760 } max={ 1600 } step={ 20 } unit="px" value={ s.width } onChange={ ( v ) => setStyles( { width: v }, { key: 'width' } ) } /></Fold>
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
const isUnnamed = ( title ) => title.replace( / \d+$/, '' ) === __( 'New page', 'mantrabrain-starter-sites' );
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
		todo.facts.length && { key: 'facts', icon: 'info', text: sprintf( /* translators: %s: list such as "Phone, Email" */ __( 'Fill in: %s', 'mantrabrain-starter-sites' ), factList( todo.facts ) ), run: facts },
		...todo.samples.map( ( { page, item } ) => ( { key: 's' + item.id, icon: 'pencil', text: sprintf( /* translators: 1: title of a section, 2: title of a page */ __( 'Replace the sample in "%1$s" (%2$s)', 'mantrabrain-starter-sites' ), titleOf( item ), page.title ), run: () => show( page.id, item.id ) } ) ),
		...todo.nowhere.map( ( { page, item, text }, i ) => ( { key: 'n' + i, icon: 'link', text: sprintf( /* translators: %s: text of a button or an entry of the menu */ __( 'Say where "%s" leads', 'mantrabrain-starter-sites' ), text ), run: () => show( page.id, item.id ) } ) ),
		...todo.empty.map( ( page ) => ( { key: 'e' + page.id, icon: 'file-text', text: sprintf( /* translators: %s: title of a page */ __( 'Add a section to the empty page "%s"', 'mantrabrain-starter-sites' ), page.title ), run: () => show( page.id, '' ) } ) ),
		...todo.unnamed.map( ( page ) => ( { key: 'u' + page.id, icon: 'file-text', text: sprintf( /* translators: %s: title of a page, such as "New page" */ __( 'Give the page "%s" a name for the menu', 'mantrabrain-starter-sites' ), page.title ), run: async () => {
			await show( page.id, '' );
			open( 'page' );
		} } ) ),
		...todo.gone.map( ( { page, item } ) => ( { key: 'g' + item.id, icon: 'list', text: sprintf( /* translators: 1: title of a section, 2: title of a page */ __( 'The list of "%1$s" (%2$s) was removed. Choose another one.', 'mantrabrain-starter-sites' ), titleOf( item ), page.title ), run: () => show( page.id, item.id ) } ) ),
		...todo.mails.map( ( { page, item, text } ) => ( { key: 'm' + item.id, icon: 'mail', text: sprintf( /* translators: %s: what was written as an email address */ __( 'Check where the mail of a form goes: %s', 'mantrabrain-starter-sites' ), text ), run: () => show( page.id, item.id ) } ) ),
		...todo.off.map( ( [ name, all ] ) => ( { key: 'o' + name, icon: 'plug', text: offText( name, all.length ), run: () => ( boot.can.plugins ? window.open( boot.urls.plugins, '_blank' ) : show( all[ 0 ].page.id, all[ 0 ].item.id ) ) } ) ),
		...saleNotes( doc ).map( ( n ) => ( { key: n.key, icon: 'triangle-alert', text: n.text, run: () => window.open( n.url, '_blank' ) } ) ),
		sells && { key: 'shop', icon: 'shopping-bag', text: __( 'Put the first product in your shop', 'mantrabrain-starter-sites' ), run: openShop },
		...emptyPartners( doc ).map( ( k ) => ( { key: k, icon: partnerWords[ k ].icon, text: partnerWords[ k ].first, run: () => open( k ) } ) ),
		! news.total && news.add && hasNews( doc ) && { key: 'news', icon: 'newspaper', text: __( 'Write your first article', 'mantrabrain-starter-sites' ), run: () => window.open( news.add, '_blank' ) },
	].filter( Boolean );
};

const Left = ( { rows } ) => rows.length
	? <><p className="mantrio-muted">{ __( 'Nothing here stops you. These are the places that still need you.', 'mantrabrain-starter-sites' ) }</p><ul className="mantrio-left">{ rows.map( ( r ) => <li key={ r.key }><button type="button" onClick={ r.run }><Icon name={ r.icon } size={ 16 } /><span>{ r.text }</span><Icon name="chevron-right" size={ 15 } /></button></li> ) }</ul></>
	: <div className="mantrio-ready"><Icon name="check" size={ 22 } /><strong>{ __( 'Ready to launch', 'mantrabrain-starter-sites' ) }</strong><p className="mantrio-muted">{ __( 'No sample text, no empty page, and every button leads somewhere.', 'mantrabrain-starter-sites' ) }</p></div>;

const Todo = ( { count, on, onClick } ) => <button type="button" className={ cx( 'mantrio-todo', ! count && 'is-done' ) } aria-pressed={ on } onClick={ onClick }>{ count ? <b>{ count }</b> : <Icon name="check" size={ 15 } /> }<span>{ count ? __( 'to do', 'mantrabrain-starter-sites' ) : __( 'Ready', 'mantrabrain-starter-sites' ) }</span></button>;

/* Language of the website or of a page. A plugin for languages knows better which page is in which. */
const LanguageSelect = ( { label, standard, value, onChange, help } ) => {
	const { rows, by } = boot.languages;
	const known = rows.find( ( [ tag ] ) => tag === value );
	if ( by && ! value ) {
		return <p className="mantrio-muted">{ sprintf( /* translators: %s: name of a plugin, for example Polylang */ __( '%s decides about the languages of your pages.', 'mantrabrain-starter-sites' ), by ) }</p>;
	}
	return <Select label={ label } value={ value || '' } onChange={ onChange } options={ [ [ '', standard ], ...( value && ! known ? [ [ value, value ] ] : [] ), ...rows ] } help={ value && known && ! known[ 2 ] ? known[ 3 ] ? __( 'Mantrio brings its own words in this language. Those of WordPress and other plugins, such as a shop, need it once: choose it in Settings > General, then go back to your own.', 'mantrabrain-starter-sites' ) : __( 'Your WordPress has no words in this language yet, so small ones such as "Search" show in English. To add them, choose the language once in Settings > General, then go back to your own.', 'mantrabrain-starter-sites' ) : help } />;
};

const PagePanel = ( { page, doc, change, setDialog } ) => {
	const { ai } = useStore();
	const [ state, setState ] = useState( {} );
	const set = ( fn, key ) => change( ( d ) => fn( d.pages.find( ( p ) => p.id === page.id ) ), { key: page.id + key } );
	const title = page.seo.title || `${ page.title } – ${ doc.facts.name || doc.title }`;
	return <div className="mantrio-studio__scroll">
		<Text label={ __( 'Name in the menu', 'mantrabrain-starter-sites' ) } value={ page.title } onChange={ ( v ) => set( ( p ) => {
			p.title = v;
		}, 'title' ) } />
		<Text label={ __( 'Last part of the address', 'mantrabrain-starter-sites' ) } value={ page.slug } onChange={ ( v ) => set( ( p ) => {
			p.slug = v.toLowerCase().replace( /\s+/g, '-' );
		}, 'slug' ) } help={ page.home ? __( 'As the front page it stands at the main address of your site.', 'mantrabrain-starter-sites' ) : '' } />
		<LanguageSelect label={ __( 'Language of this page', 'mantrabrain-starter-sites' ) } standard={ __( 'As the website', 'mantrabrain-starter-sites' ) } value={ page.language } onChange={ ( v ) => set( ( p ) => {
			p.language = v;
		}, 'language' ) } help={ __( 'For a page you have translated.', 'mantrabrain-starter-sites' ) } />
		{ doc.frame === 'own' && <><h3>{ __( 'Header and footer', 'mantrabrain-starter-sites' ) }</h3>
			<PartSelect doc={ doc } spot={ { page: page.id } } which="header" label={ __( 'Header', 'mantrabrain-starter-sites' ) } change={ change } />
			<PartSelect doc={ doc } spot={ { page: page.id } } which="footer" label={ __( 'Footer', 'mantrabrain-starter-sites' ) } change={ change } />
			<Button small icon="layout-grid" onClick={ () => setDialog( { type: 'parts' } ) }>{ __( 'All pages at a glance', 'mantrabrain-starter-sites' ) }</Button></> }
		<h3>{ __( 'In search results', 'mantrabrain-starter-sites' ) }</h3>
		<div className="mantrio-serp"><small>{ boot.urls.home.replace( /^https?:\/\//, '' ) }{ page.home ? '' : page.slug }</small><strong>{ title }</strong><p>{ page.seo.description || __( 'Search engines choose a text from the page until you write one here.', 'mantrabrain-starter-sites' ) }</p></div>
		<Text label={ __( 'Title', 'mantrabrain-starter-sites' ) } value={ page.seo.title } onChange={ ( v ) => set( ( p ) => {
			p.seo.title = v;
		}, 'seot' ) } help={ sprintf( /* translators: 1: number of letters, 2: recommended most */ __( '%1$d letters; up to %2$d are shown.', 'mantrabrain-starter-sites' ), page.seo.title.length, 60 ) } />
		<Text long label={ __( 'Description', 'mantrabrain-starter-sites' ) } value={ page.seo.description } onChange={ ( v ) => set( ( p ) => {
			p.seo.description = v;
		}, 'seod' ) } help={ sprintf( /* translators: 1: number of letters, 2: recommended most */ __( '%1$d letters; up to %2$d are shown.', 'mantrabrain-starter-sites' ), page.seo.description.length, 155 ) } />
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
		} }>{ __( 'Write both with AI', 'mantrabrain-starter-sites' ) }</Button> }
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
		<Toggle label={ __( 'Keep it out of search results', 'mantrabrain-starter-sites' ) } help={ __( 'For pages such as a thank-you page. Everybody with the address can still open it.', 'mantrabrain-starter-sites' ) } checked={ !! page.seo.hide } onChange={ ( v ) => set( ( p ) => {
			p.seo.hide = v;
		}, 'seoh' ) } />
		<h3>{ __( 'When somebody shares the page', 'mantrabrain-starter-sites' ) }</h3>
		{ boot.seo_plugin ? <p className="mantrio-muted">{ __( 'Your SEO plugin looks after the picture and the text that networks show.', 'mantrabrain-starter-sites' ) }</p> : <>
			<ShareCard title={ page.seo.title || ( page.home ? doc.facts.name || doc.title : page.title ) } text={ page.seo.description } photo={ page.seo.image || firstPhoto( page ) } />
			<PhotoField label={ __( 'Picture', 'mantrabrain-starter-sites' ) } value={ page.seo.image || '' } onChange={ ( v ) => set( ( p ) => {
				p.seo.image = v;
			}, 'seoi' ) } />
			{ page.seo.image ? <Button small icon="rotate-ccw" onClick={ () => set( ( p ) => {
				p.seo.image = '';
			}, 'seoi' ) }>{ __( 'Take the first photo of the page', 'mantrabrain-starter-sites' ) }</Button> : <p className="mantrio-muted">{ __( 'Without a choice it is the first photo of the page.', 'mantrabrain-starter-sites' ) }</p> }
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
	return <div className="mantrio-sharecard">{ url ? <img src={ url } alt="" /> : <span><Icon name="image" size={ 24 } /></span> }<div><small>{ boot.urls.home.replace( /^https?:\/\//, '' ).replace( /\/$/, '' ) }</small><strong>{ title }</strong>{ text && <p>{ text }</p> }</div></div>;
};

/* ---- Right: section ---- */

const LinkField = ( { label, value, onChange, doc } ) => {
	const pages = doc.pages.map( ( p ) => [ 'page:' + p.id, p.title ] );
	const known = placeOf( doc, value );
	const place = placeIn( doc, value );
	const [ spot, setSpot ] = useState( '' );
	/* An example may lead to a page this website does not have yet. It works as soon as there is one with this name. */
	const missing = value.startsWith( 'page:' ) && ! place && ! pages.some( ( [ v ] ) => v === known || v === value );
	if ( missing ) {
		pages.push( [ value, sprintf( /* translators: %s: name of a page */ __( 'Page "%s", which is not there yet', 'mantrabrain-starter-sites' ), value.slice( 5 ).replace( /#.*/, '' ) ) ] );
	}
	const kind = pages.some( ( [ v ] ) => v === known ) ? known : pages.some( ( [ v ] ) => v === value ) || [ '', 'tel:{phone}', 'mailto:{email}', '{shop}', '#mantrio-announce', ...partnerPlaces().map( ( [ v ] ) => v ) ].includes( value ) ? value : 'url';
	const [ own, setOwn ] = useState( kind === 'url' && ! place );
	const there = doc.pages.some( ( p ) => p.sections.length );
	const on = place ? place.page : spot && ( doc.pages.find( ( p ) => p.id === spot ) || doc.pages[ 0 ] );
	return <>
		<Select label={ label } value={ on ? 'place' : own ? 'url' : kind } onChange={ ( v ) => {
			setOwn( v === 'url' );
			setSpot( v === 'place' ? ( doc.pages.find( ( p ) => p.sections.length > 1 ) || doc.pages[ 0 ] ).id : '' );
			onChange( [ 'url', 'place' ].includes( v ) ? '' : v );
		} } options={ [ [ '', __( 'Nowhere yet', 'mantrabrain-starter-sites' ) ], ...pages, ...( there || place ? [ [ 'place', __( 'A place on a page', 'mantrabrain-starter-sites' ) ] ] : [] ), [ 'tel:{phone}', __( 'Call the phone number', 'mantrabrain-starter-sites' ) ], [ 'mailto:{email}', __( 'Write an email', 'mantrabrain-starter-sites' ) ], [ '{shop}', __( 'Shop', 'mantrabrain-starter-sites' ) ], ...partnerPlaces(), ...( value === '#mantrio-announce' || ( doc.announce && doc.announce.section !== 'notice-bar' ) ? [ [ '#mantrio-announce', __( 'Open the announcement', 'mantrabrain-starter-sites' ) ] ] : [] ), [ 'url', __( 'Another address', 'mantrabrain-starter-sites' ) ] ] } />
		{ on && doc.pages.length > 1 && <Select label={ __( 'On which page?', 'mantrabrain-starter-sites' ) } value={ on.id } options={ doc.pages.map( ( p ) => [ p.id, p.title ] ) } onChange={ ( v ) => {
			setSpot( v );
			onChange( '' );
		} } /> }
		{ on && <Select label={ __( 'To which section?', 'mantrabrain-starter-sites' ) } value={ place?.item?.id || '' } options={ [ [ '', place && ! place.item ? __( 'This section is gone. Choose another one.', 'mantrabrain-starter-sites' ) : __( 'Choose a section', 'mantrabrain-starter-sites' ) ], ...on.sections.map( ( s ) => [ s.id, titleOf( s ) ] ) ] } onChange={ ( id ) => {
			setSpot( on.id );
			onChange( id ? linkTo( on, { id } ) : '' );
		} } /> }
		{ own && ! on && <Text type="url" label={ __( 'Address', 'mantrabrain-starter-sites' ) } value={ value } placeholder="https://" onChange={ onChange } /> }
	</>;
};

const PhotoField = ( { label, value, onChange, children } ) => {
	const [ open, setOpen ] = useState( false );
	const url = usePhoto( value );
	return (
		<div className="mantrio-field">
			<span className="mantrio-field__label">{ label }</span>
			<button type="button" className="mantrio-photo" onClick={ () => setOpen( true ) }>{ url ? <img src={ url } alt="" /> : <Icon name="image" size={ 22 } /> }<span>{ value ? __( 'Change photo', 'mantrabrain-starter-sites' ) : __( 'Add a photo', 'mantrabrain-starter-sites' ) }</span></button>
			{ open && <PhotoPicker value={ value } onClose={ () => setOpen( false ) } onPick={ onChange } /> }
			{ children }
		</div>
	);
};

/* A photo of a section or of an entry, and which part of it stays in view where it is cut. */
const CutPhoto = ( { here, value, cut, set, ...props } ) => {
	const item = useContext( ItemContext );
	const [ x, y ] = item && cut ? pointIn( item, here ) : [ 50, 50 ];
	return <PhotoField { ...props } value={ value } onChange={ ( v ) => set( here, v, 'photo' ) }>
		{ item && cut && value ? <Fold title={ __( 'How it is cut', 'mantrabrain-starter-sites' ) } name="cut" count={ x === 50 && y === 50 ? 0 : 1 }>
			<FocusPoint photo={ value } x={ x } y={ y } onChange={ ( a, b ) => set( here, [ a, b ], 'point' ) } />
			<p className="mantrio-muted">{ __( 'Each screen cuts a photo in another way. Click the most important spot, such as a face.', 'mantrabrain-starter-sites' ) }</p>
		</Fold> : null }
	</PhotoField>;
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
				setState( { error: __( 'You have changed the text in the meantime, so it stays as you wrote it.', 'mantrabrain-starter-sites' ) } );
				return;
			}
			onChange( toHtml( data.text ) );
			toast( __( 'The AI has changed the text.', 'mantrabrain-starter-sites' ), { action: { label: __( 'Undo', 'mantrabrain-starter-sites' ), run: () => onChange( value ) } } );
			setState( {} );
			setOpen( false );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};
	if ( ! boot.can.ai || ! ai.ready ) {
		return null;
	}
	return <div className="mantrio-aitext">
		<button type="button" aria-expanded={ open } onClick={ () => setOpen( ! open ) }><Icon name="sparkles" size={ 14 } />{ __( 'Improve', 'mantrabrain-starter-sites' ) }</button>
		{ open && <div>
			{ Object.entries( ai.actions ).map( ( [ id, name ] ) => <Button key={ id } small busy={ state.busy === id } disabled={ !! state.busy } onClick={ () => run( id ) }>{ name }</Button> ) }
			<form onSubmit={ ( e ) => {
				e.preventDefault();
				e.stopPropagation();
				wish.trim() && run( '' );
			} }><input type="text" value={ wish } onChange={ ( e ) => setWish( e.target.value ) } placeholder={ __( 'Or say it in your words', 'mantrabrain-starter-sites' ) } aria-label={ __( 'Or say it in your words', 'mantrabrain-starter-sites' ) } /><Button small type="submit" icon="arrow-right" label={ __( 'Go', 'mantrabrain-starter-sites' ) } busy={ state.busy === 'wish' } disabled={ ! wish.trim() || !! state.busy } /></form>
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
		return error ? <Notice kind="error" action={ <Button small onClick={ load }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button> }>{ error }</Notice> : <Spinner />;
	}
	const mine = data.patterns.find( ( p ) => p.id === value );
	return <>
		{ data.patterns.length > 0 && <Select label={ label } value={ value || '' } onChange={ ( v ) => onChange( Number( v ) || 0 ) } options={ [ [ '', __( 'Choose', 'mantrabrain-starter-sites' ) ], ...data.patterns.map( ( p ) => [ p.id, p.title ] ) ] } /> }
		<p className="mantrio-muted">{ __( 'Make it in the block editor with any block, such as a video, a map or the form of a plugin, and save it. Then choose it here. A change there shows everywhere it stands.', 'mantrabrain-starter-sites' ) }</p>
		<div className="mantrio-row">
			{ data.add && <Button small icon="plus" href={ data.add } target="_blank">{ __( 'Make a new one', 'mantrabrain-starter-sites' ) }</Button> }
			{ mine?.edit && <Button small icon="pencil" href={ mine.edit } target="_blank">{ __( 'Edit it', 'mantrabrain-starter-sites' ) }</Button> }
		</div>
	</>;
};

/* The standard comes first in the data, but sizes are read from small to large. */
const sizes = [ 'small', 'normal', 'large', 'huge' ];
const inOrder = ( list ) => ( list.includes( 'normal' ) && list.every( ( c ) => sizes.includes( c ) ) ? sizes.filter( ( c ) => list.includes( c ) ) : list );

/* The section whose fields are shown. */
const ItemContext = createContext( null );
const ToFacts = createContext( () => {} );
/* Opens one entry of a section in the panel. */
const ToEntry = createContext( () => {} );
const ArrangeField = ( props ) => <Arrange { ...props } open={ useContext( ToEntry ) } />;

/* A text that is one of the facts: shown as what it says, not as a code. */
const FactField = ( { label, name, value, here, onOwn } ) => {
	const open = useContext( ToFacts );
	return <div data-field={ here } className="mantrio-fieldbox">
		<span className="mantrio-field__label">{ label }</span>
		<div className="mantrio-fact">
			<Icon name="store" size={ 16 } />
			<span className={ value ? '' : 'is-empty' }>{ value || boot.fact_labels[ name ] }</span>
			<Button small label={ sprintf( /* translators: %s: name of a fact, for example Your email */ __( 'Change in the facts: %s', 'mantrabrain-starter-sites' ), boot.fact_labels[ name ] ) } icon="pencil" kind="ghost" onClick={ open } />
		</div>
		<button type="button" className="mantrio-linkish" onClick={ () => onOwn( toHtml( value || boot.fact_labels[ name ] ) ) }>{ __( 'Write something else only here', 'mantrabrain-starter-sites' ) }</button>
	</div>;
};

/* What a mark such as {name} in a sentence will show. */
const told = ( value, facts ) => [ ...new Set( String( value || '' ).match( /\{[a-z]+\}/g ) || [] ) ].filter( ( m ) => m.slice( 1, -1 ) in boot.fact_labels ).map( ( m ) => sprintf( /* translators: 1: a mark such as {name}, 2: what it stands for */ __( '%1$s shows "%2$s" and changes with it.', 'mantrabrain-starter-sites' ), m, facts[ m.slice( 1, -1 ) ] || boot.fact_labels[ m.slice( 1, -1 ) ] ) ).join( ' ' );

const Fields = ( { fields, data, path = '', set, doc, focus, group, siblings } ) => Object.entries( fields ).map( ( [ name, field ], n, all ) => {
	const here = path + name;
	const label = field.name || boot.labels[ name ] || name;
	const value = data[ name ];
	// The kind of a part was chosen when it was made, and decides which fields it has. Only questions can change it.
	if ( field.type === 'spot' || ! isShown( field, data ) || field.zone || ( field.type === 'kind' && ! field.change ) ) {
		return null;
	}
	if ( field.group && ! group ) {
		const mine = all.filter( ( [ , f ] ) => f.group === field.group && isShown( f, data ) );
		return mine[ 0 ][ 0 ] === name ? <Group key={ name } name={ field.group }><Fields fields={ Object.fromEntries( mine ) } data={ data } path={ path } set={ set } doc={ doc } focus={ focus } siblings={ siblings } group /></Group> : null;
	}
	if ( isOwn( field ) ) {
		return <OwnField key={ name } field={ field } label={ label } value={ value } data={ data } doc={ doc } list={ siblings } onChange={ ( v, kind ) => set( here, v, kind ) } onMany={ ( part ) => set( Object.fromEntries( Object.entries( part ).map( ( [ k, v ] ) => [ path + k, v ] ) ) ) } />;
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
		return <Choice key={ name } label={ label } value={ own ? '' : value } options={ field.choices.map( ( c ) => [ c, boot.labels[ c ] || c ] ) } onChange={ ( v ) => {
			const boxes = data.boxes.map( ( { look: { span, under, ...look } = {}, ...b } ) => ( { ...b, look } ) );
			// Four next to each other need four: what is missing is added empty.
			const most = Number( /^col(\d)$/.exec( v )?.[ 1 ] || 0 );
			while ( boxes.length < most ) {
				boxes.push( { pieces: [], look: {} } );
			}
			set( { columns: v, boxes } );
		} } help={ own ? __( 'The boxes have widths of their own now. Choose a number to make them the same again.', 'mantrabrain-starter-sites' ) : __( 'Pull the line between two boxes on the page to give them other widths.', 'mantrabrain-starter-sites' ) } />;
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
	if ( field.arrange ) {
		return <ArrangeField key={ name } label={ label } field={ field } list={ value || [] } path={ here } set={ set } />;
	}
	if ( field.type === 'items' ) {
		return <Items key={ name } label={ label } field={ field } list={ value || [] } path={ here } set={ set } doc={ doc } focus={ focus } starts={ field.starts && ( ( form ) => set( Object.fromEntries( Object.entries( form ).map( ( [ k, v ] ) => [ path + ( k === 'button' && fields.send ? 'send' : k ), v ] ) ) ) ) } />;
	}
	if ( field.type === 'photo' ) {
		// As it is, nothing is cut.
		return <CutPhoto key={ name } label={ label } value={ value } here={ here } cut={ !! fields[ name + '_at' ] && data.shape !== 'asitis' } set={ set } />;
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
		return <Choice key={ name } label={ label } value={ value } onChange={ ( v ) => set( here, v ) } options={ inOrder( field.choices.filter( ( c ) => c !== 'huge' || data.kind === 'title' || c === value ) ).map( ( c ) => [ c, field.names?.[ c ] || boot.labels[ c ] || c ] ) } />;
	}
	if ( field.type === 'shortcode' ) {
		const forms = boot.plugin_forms;
		const known = ! value || forms.some( ( f ) => f.value === value );
		return forms.length || value ? <Select key={ name } label={ label } value={ value || '' } onChange={ ( v ) => set( here, v ) } options={ [ [ '', __( 'None', 'mantrabrain-starter-sites' ) ], ...( known ? [] : [ [ value, value ] ] ), ...forms.map( ( f ) => [ f.value, f.label ] ) ] } /> : null;
	}
	const facts = saidFacts( doc );
	const fact = /^\{([a-z]+)\}$/.exec( value || '' );
	if ( fact && boot.fact_labels[ fact[ 1 ] ] ) {
		return <FactField key={ name } label={ label } name={ fact[ 1 ] } value={ facts[ fact[ 1 ] ] } here={ here } onOwn={ ( v ) => set( here, v ) } />;
	}
	return <div key={ name } data-field={ here } className="mantrio-fieldbox">
		<Text label={ label } long={ field.type === 'long' } rows={ 3 } value={ toPlain( value ) } onChange={ ( v ) => set( here, toHtml( v ), 'text' ) } help={ field.help || ( data.review ? '' : told( value, facts ) ) } />
		{ ! field.about && ! field.group && ! data.review && <Fill onPick={ ( v ) => set( here, v ) } /> }
		{ ! field.about && ! field.group && ! data.review && field.ai !== false && toPlain( value ).length > 3 && <AiText value={ value } doc={ doc } onChange={ ( v ) => set( here, v ) } /> }
	</div>;
} );

/* Values that fill themselves in: {phone} from the facts, {year} from the calendar. They go where the cursor stands. */
const fillIcons = { name: 'store', phone: 'phone', email: 'mail', address: 'map-pin', hours: 'clock', year: 'calendar', today: 'calendar-days', visitor: 'user' };
const Fill = ( { onPick } ) => {
	const ref = useRef();
	const put = ( token ) => {
		const box = ref.current.closest( '.mantrio-fieldbox' ).querySelector( 'input,textarea' );
		const at = box.selectionStart ?? box.value.length;
		const [ before, after ] = [ box.value.slice( 0, at ), box.value.slice( box.selectionEnd ?? at ) ];
		onPick( toHtml( before + ( before && ! /\s$/.test( before ) ? ' ' : '' ) + `{${ token }}` + after ) );
	};
	return <span className="mantrio-fill" ref={ ref }><Menu icon="variable" label={ __( 'Insert a value that fills itself in', 'mantrabrain-starter-sites' ) } items={ [ ...Object.entries( boot.fact_names ), [ 'year', __( 'This year', 'mantrabrain-starter-sites' ) ], [ 'today', __( 'Today', 'mantrabrain-starter-sites' ) ], [ 'visitor', __( 'Name of who is logged in', 'mantrabrain-starter-sites' ) ] ].map( ( [ id, text ] ) => ( { label: text, icon: fillIcons[ id ], run: () => put( id ) } ) ) } /></span>;
};

const ShopField = ( { label, what, value, onChange } ) => {
	const { shop } = useStore();
	const list = what === 'product' ? shop.products : shop.categories;
	return <Select label={ label } value={ value || 0 } onChange={ ( v ) => onChange( Number( v ) ) } options={ [ [ 0, what === 'product' ? __( 'The newest one', 'mantrabrain-starter-sites' ) : __( 'All categories', 'mantrabrain-starter-sites' ) ], ...( list || [] ).map( ( x ) => [ x.id, x.name ] ) ] } />;
};

const mediaWords = {
	video: [ __( 'Choose a video', 'mantrabrain-starter-sites' ), __( 'From YouTube or Vimeo. It plays on the launched page.', 'mantrabrain-starter-sites' ) ],
	audio: [ __( 'Choose a sound', 'mantrabrain-starter-sites' ), __( 'From Spotify or SoundCloud, or a file of your own.', 'mantrabrain-starter-sites' ) ],
	any: [ __( 'Choose a file', 'mantrabrain-starter-sites' ), __( 'Visitors do not see this part before it has a file.', 'mantrabrain-starter-sites' ) ],
};
const MediaField = ( { media, label, value, onChange } ) => <div className="mantrio-ask">
	<Text type="url" label={ label } value={ value || '' } placeholder="https://" onChange={ onChange } help={ mediaWords[ media ][ 1 ] } />
	{ boot.can.upload && <Button small icon="upload" onClick={ () => {
		const frame = window.wp.media( { title: mediaWords[ media ][ 0 ], library: media === 'any' ? {} : { type: media }, multiple: false } );
		frame.on( 'select', () => onChange( frame.state().get( 'selection' ).first().toJSON().url ) );
		frame.open();
	} }>{ __( 'Your own file', 'mantrabrain-starter-sites' ) }</Button> }
</div>;

/* What an entry is called in the list. */
const entryName = ( item, i, kind ) => {
	const own = toPlain( item.title || item.name || item.label || item.number || item.text || item.button || item.time || item.question || '' ).split( '\n' )[ 0 ];
	const first = ! own && item.pieces?.map( ( p ) => toPlain( p.text ) ).find( Boolean );
	return own || first || ( kind ? boot.kinds[ kind ] : sprintf( /* translators: %d: number */ item.left ? __( 'Row %d', 'mantrabrain-starter-sites' ) : item.parts ? __( 'Column %d', 'mantrabrain-starter-sites' ) : item.pieces ? __( 'Box %d', 'mantrabrain-starter-sites' ) : 'key' in item ? __( 'Field %d', 'mantrabrain-starter-sites' ) : __( 'Entry %d', 'mantrabrain-starter-sites' ), i + 1 ) );
};

const RowPhoto = ( { value } ) => {
	const url = usePhoto( value );
	return url ? <img className="mantrio-items__thumb" src={ url } alt="" /> : null;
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
		<fieldset className="mantrio-items">
			<legend>{ label }</legend>
			{ list.map( ( item, i ) => {
				const name = entryName( item, i, item.kind );
				return (
					<div key={ i } className={ open === i ? 'is-open' : '' }>
						<div className="mantrio-items__row" draggable onDragStart={ ( e ) => {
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
							<Menu label={ sprintf( __( 'More for %s', 'mantrabrain-starter-sites' ), name ) } items={ [
								i > 0 && { icon: 'arrow-up', label: __( 'Move up', 'mantrabrain-starter-sites' ), run: () => swap( i, -1 ) },
								i < list.length - 1 && { icon: 'arrow-down', label: __( 'Move down', 'mantrabrain-starter-sites' ), run: () => swap( i, 1 ) },
								list.length < max && { icon: 'copy', label: __( 'Duplicate', 'mantrabrain-starter-sites' ), run: () => put( [ ...list.slice( 0, i + 1 ), clone( item ), ...list.slice( i + 1 ) ] ) },
								{ icon: 'trash-2', label: __( 'Remove', 'mantrabrain-starter-sites' ), danger: true, run: () => {
									put( list.filter( ( x, n ) => n !== i ) );
									setOpen( -1 );
								} },
							] } />
						</div>
						{ open === i && <div className="mantrio-items__body"><Fields fields={ field.fields } data={ item } path={ path + '.' + i + '.' } set={ set } doc={ doc } focus={ focus } siblings={ list } /></div> }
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
			} ) }>{ __( 'Add photos', 'mantrabrain-starter-sites' ) }</Button> }
			{ list.length < max && <Button small icon="plus" onClick={ () => {
				if ( field.fields.kind ) {
					setKinds( true );
					return;
				}
				const base = clone( ( field.default || [] )[ list.length % Math.max( 1, ( field.default || [] ).length ) ] || blank( field.fields ) );
				put( [ ...list, base ] );
				setOpen( list.length );
			} }>{ field.starts ? __( 'Add a question', 'mantrabrain-starter-sites' ) : field.fields.kind ? __( 'Add something', 'mantrabrain-starter-sites' ) : field.fields.pieces ? __( 'Add a box', 'mantrabrain-starter-sites' ) : field.fields.key ? __( 'Add a field', 'mantrabrain-starter-sites' ) : __( 'Add an entry', 'mantrabrain-starter-sites' ) }</Button> }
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
		edit( item.id, ( s ) => ( kind === 'photo' ? putPhoto( s, path, value ) : kind === 'point' ? putPoint( s, path, ...value ) : typeof path === 'object' ? Object.entries( path ).forEach( ( [ p, v ] ) => setAt( s.data, p, v ) ) : setAt( s.data, path, value ) ), { key: kind && kind !== 'photo' ? item.id + path + ( kind === 'point' ? '-at' : '' ) : '', sample: [ 'live', 'look', 'point' ].includes( kind ) ? item.sample : undefined } );
		clearTimeout( timer.current );
		timer.current = setTimeout( () => draw( [ item.id ] ), { text: 350, live: 90, point: 90 }[ kind ] || 0 );
	};
	useEffect( () => {
		// Bring the field into view, but leave the cursor on the page.
		const el = focus && box.current?.querySelector( `[data-field="${ CSS.escape( focus ) }"]` );
		el && el.scrollIntoView( { block: 'nearest' } );
	}, [ focus ] );
	if ( ! section ) {
		return <div className="mantrio-studio__scroll"><Notice kind="warning">{ __( 'This section belongs to a plugin or theme that is not active now. It is kept, and shown again when that is back.', 'mantrabrain-starter-sites' ) }</Notice></div>;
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
			<nav className="mantrio-crumbs" aria-label={ __( 'Where you are', 'mantrabrain-starter-sites' ) }>
				<button type="button" onClick={ () => setFocus( '' ) }>{ __( 'Whole section', 'mantrabrain-starter-sites' ) }</button>
				{ steps.map( ( [ path, name ] ) => <button key={ path } type="button" onClick={ () => setFocus( path ) }>{ name }</button> ) }
				<span aria-current="true">{ mine.kind ? boot.kinds[ mine.kind ] : entryName( mine, Number( keys[ keys.length - 1 ] ) ) }</span>
			</nav>
			<div className="mantrio-studio__scroll" ref={ box } key={ entry }>
				{ Object.values( field.fields ).every( ( f ) => f.for && ! f.for.includes( mine.kind ) || f.type === 'kind' ) && <p className="mantrio-muted">{ __( 'There is nothing to set here.', 'mantrabrain-starter-sites' ) }</p> }
				<ItemContext.Provider value={ item }><EntryContext value={ item.data.type || 'post' }><Fields fields={ field.fields } data={ mine } path={ entry + '.' } set={ set } doc={ doc } focus={ focus } siblings={ getAt( item.data, entry.split( '.' ).slice( 0, -1 ).join( '.' ) ) } /></EntryContext></ItemContext.Provider>
			</div>
		</>;
	}
	return <>
		{ kin.length > 1 && <div className={ section.category === 'top' ? 'mantrio-strip is-heads' : 'mantrio-strip' } role="group" aria-label={ __( 'Layout', 'mantrabrain-starter-sites' ) }>
			{ kin.map( ( k ) => <button key={ k.slug } type="button" aria-pressed={ k === section } title={ k.title } aria-label={ k.title } ref={ k === section ? ( el ) => el && el.parentNode.scrollTo( { left: el.offsetLeft - ( el.parentNode.clientWidth - el.offsetWidth ) / 2 } ) : null } onClick={ () => k !== section && changeLayout( item.id, k.slug ) }><Thumb section={ k } /></button> ) }
			{ kin.length > 3 && <button type="button" className="is-all" onClick={ () => setDialog( { type: 'layout', id: item.id } ) }>{ sprintf( /* translators: %d: number of layouts */ __( 'All %d', 'mantrabrain-starter-sites' ), kin.length ) }</button> }
		</div> }
		<div className="mantrio-tabs" role="tablist">
			<button type="button" role="tab" aria-selected={ tab === 'content' } onClick={ () => toTab( 'content' ) }>{ __( 'Content', 'mantrabrain-starter-sites' ) }</button>
			<button type="button" role="tab" aria-selected={ tab === 'design' } onClick={ () => toTab( 'design' ) }>{ __( 'Design', 'mantrabrain-starter-sites' ) }</button>
		</div>
		<div className="mantrio-studio__scroll" ref={ box }>
			<TwinBar doc={ doc } item={ item } change={ change } setDialog={ setDialog } />
			{ isFrame( section.frame ) && tab === 'content' && <PartBar doc={ doc } which={ section.frame } change={ change } setDialog={ setDialog } showPart={ showPart } /> }
			{ item.sample && <Notice action={ <Button small onClick={ () => edit( item.id, () => {}, { sample: false } ) }>{ __( 'Keep it as it is', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'This is a sample. Put in your own words and numbers.', 'mantrabrain-starter-sites' ) }</Notice> }
			{ section.frame === 'announce' && tab === 'content' && <AnnounceNote doc={ doc } item={ item } /> }
			{ section.frame === 'footer' && ! section.fields.cols && tab === 'content' && <p className="mantrio-muted">{ __( 'It shows the first level of the menu. What belongs in the menu is set in the header.', 'mantrabrain-starter-sites' ) }</p> }
			{ section.frame === 'header' && tab === 'content' && <MenuEditor doc={ doc } change={ change } peek={ peek } LinkField={ LinkField } PhotoField={ PhotoField } /> }
			{ tab === 'content' && section.category === 'blog' && <NewsBar /> }
			{ tab === 'content' && section.category === 'posts' && <EntryBar type={ item.data.type } /> }
			{ tab === 'content' ? <ToEntry.Provider value={ setFocus }><ItemContext.Provider value={ item }><EntryContext value={ item.data.type || 'post' }><Fields fields={ section.fields } data={ item.data } set={ set } doc={ doc } focus={ focus } /></EntryContext></ItemContext.Provider></ToEntry.Provider> : <>
				<SectionDesign item={ item } doc={ doc } edit={ edit } draw={ draw } rename={ rename } />
				<p className="mantrio-muted">{ __( 'Colours and fonts are set once for the whole website, under Look.', 'mantrabrain-starter-sites' ) }</p>
			</> }
			{ applyFilters( 'mantrio.section', [] ).map( ( More, i ) => <More key={ i } site={ doc.id } item={ item } tab={ tab } /> ) }
		</div>
	</>;
};

/* ---- Dialogs ---- */

const Thumb = ( { section } ) => section.thumb ? <img src={ section.thumb } alt="" loading="lazy" /> : <span className="mantrio-thumb"><Icon name="layout-template" size={ 24 } /></span>;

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
	const notice = words.length > 0 && fits( __( 'Announcement', 'mantrabrain-starter-sites' ), noticeWords ) > 0;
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
		<Dialog title={ __( 'What should visitors see next?', 'mantrabrain-starter-sites' ) } onClose={ onClose } wide className="is-add">
			{ boot.can.ai && ai.ready && <form className="mantrio-wish" onSubmit={ ask }>
				<Icon name="sparkles" /><input type="text" value={ wish } onChange={ ( e ) => setWish( e.target.value ) } placeholder={ __( 'Describe it: "three reasons why our bread keeps longer"', 'mantrabrain-starter-sites' ) } aria-label={ __( 'Describe the section for the AI', 'mantrabrain-starter-sites' ) } />
				<Button kind="primary" type="submit" busy={ state.busy } disabled={ ! wish.trim() }>{ __( 'Write it', 'mantrabrain-starter-sites' ) }</Button>
			</form> }
			{ state.error && <Notice kind="error">{ state.error }</Notice> }
			<div className="mantrio-add">
				<div className="mantrio-add__side"><input type="search" value={ find } onChange={ ( e ) => {
					setFind( e.target.value );
					top.current?.scrollTo( 0, 0 );
				} } placeholder={ __( 'Search sections', 'mantrabrain-starter-sites' ) } aria-label={ __( 'Search sections', 'mantrabrain-starter-sites' ) } />
				<nav aria-label={ __( 'Purpose', 'mantrabrain-starter-sites' ) }>{ cats.map( ( c ) => <button key={ c.slug } type="button" aria-pressed={ ! words.length && cat === c.slug } onClick={ () => choose( c.slug ) }><strong>{ c.title }</strong><span>{ c.text }</span></button> ) }<button type="button" className="is-kept" aria-pressed={ ! words.length && cat === 'kept' } onClick={ () => choose( 'kept' ) }><strong>{ __( 'Kept for later', 'mantrabrain-starter-sites' ) }</strong><span>{ __( 'Sections you have put aside', 'mantrabrain-starter-sites' ) }</span></button>{ hasTwins( doc ) && <button type="button" aria-pressed={ ! words.length && cat === 'twins' } onClick={ () => choose( 'twins' ) }><strong>{ __( 'On several pages', 'mantrabrain-starter-sites' ) }</strong><span>{ __( 'Change it once, and all pages follow', 'mantrabrain-starter-sites' ) }</span></button> }</nav></div>
				<div className="mantrio-add__main" ref={ top }>
				{ ! words.length && cat === 'twins' ? <TwinList doc={ doc } page={ page } Thumb={ Thumb } onAdd={ ( s ) => {
					const { section, data, ...own } = twinCopy( s );
					onAdd( section, data, own );
				} } /> : ! words.length && cat === 'kept' ? <KeptList Thumb={ Thumb } onAdd={ ( s ) => {
					const { data, design, sample } = unpack( doc, page, s );
					onAdd( s.section, data, { design, sample } );
				} } /> : ! found.length && ! notice ? <Empty icon="search" title={ __( 'Nothing has this name', 'mantrabrain-starter-sites' ) } action={ <Button icon="layout-grid" onClick={ () => choose( 'free' ) }>{ __( 'Put it together yourself', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'Try a simpler word, or choose a purpose on the left.', 'mantrabrain-starter-sites' ) }</Empty> : <div className="mantrio-add__list">
						{ ! words.length && cat === 'lists' && <ListPick value={ list } onChange={ setList } /> }
						{ found.map( ( s ) => <button key={ s.key } type="button" onClick={ s.run }><Thumb section={ s } /><strong>{ s.title }</strong><span>{ s.description }</span></button> ) }
						{ notice && <button type="button" onClick={ onAnnounce }><span className="mantrio-thumb"><Icon name="megaphone" size={ 24 } /></span><strong>{ __( 'Announcement', 'mantrabrain-starter-sites' ) }</strong><span>{ __( 'A bar, a card in the corner or a window. It stands on every page you choose.', 'mantrabrain-starter-sites' ) }</span></button> }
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
		<Dialog title={ __( 'Another layout', 'mantrabrain-starter-sites' ) } onClose={ onClose } wide className="is-add">
			<p>{ __( 'Your texts and photos move to the new layout.', 'mantrabrain-starter-sites' ) }</p>
			<div className={ own.category === 'top' ? 'mantrio-add__list is-heads' : 'mantrio-add__list' }>{ list.map( ( s ) => <button key={ s.slug } type="button" aria-pressed={ s === own } onClick={ () => ( s === own ? onClose() : onPick( s.slug ) ) }><Thumb section={ s } /><strong>{ s.title }</strong><span>{ s.description }</span></button> ) }</div>
			{ list.length < 2 && <Notice>{ __( 'There is only one layout for this so far.', 'mantrabrain-starter-sites' ) }</Notice> }
		</Dialog>
	);
};

const AiDialog = ( { doc, id, onClose, onDone } ) => {
	const { ai } = useStore();
	const [ wish, setWish ] = useState( '' );
	const [ state, setState ] = useState( {} );
	const ideas = [ __( 'Shorter and easier to read', 'mantrabrain-starter-sites' ), __( 'More professional', 'mantrabrain-starter-sites' ), __( 'A stronger headline', 'mantrabrain-starter-sites' ), __( 'Talk more about what the customer gets', 'mantrabrain-starter-sites' ) ];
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
		<Dialog title={ __( 'Change this section with AI', 'mantrabrain-starter-sites' ) } onClose={ onClose } locked={ state.busy } footer={ ai.ready && <Button kind="primary" icon="sparkles" busy={ state.busy } disabled={ ! wish.trim() } onClick={ () => run( wish ) }>{ __( 'Change it', 'mantrabrain-starter-sites' ) }</Button> }>
			{ ai.ready ? <>
				<Text long label={ __( 'What should be different?', 'mantrabrain-starter-sites' ) } value={ wish } onChange={ setWish } maxLength={ 1000 } />
				<div className="mantrio-row">{ ideas.map( ( t ) => <Button key={ t } small disabled={ state.busy } onClick={ () => setWish( t ) }>{ t }</Button> ) }</div>
				<p className="mantrio-muted">{ __( 'Your own photos stay. Look afterwards where the buttons lead. You can undo it.', 'mantrabrain-starter-sites' ) }</p>
			</> : <Notice action={ boot.can.manage && <Button small href="#/settings/ai">{ __( 'Set up a provider', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'No AI provider is set up yet, so there is nothing here that could write.', 'mantrabrain-starter-sites' ) }</Notice> }
			{ state.error && <Notice kind="error">{ state.error }</Notice> }
		</Dialog>
	);
};

const offText = ( name, count ) => ( name
	? sprintf( /* translators: 1: number, 2: name of a plugin */ _n( '%1$d section needs %2$s, which is switched off. Visitors do not see it.', '%1$d sections need %2$s, which is switched off. Visitors do not see them.', count, 'mantrabrain-starter-sites' ), count, name )
	: sprintf( /* translators: %d: number */ _n( '%d section belongs to a plugin that is switched off. Visitors do not see it.', '%d sections belong to a plugin that is switched off. Visitors do not see them.', count, 'mantrabrain-starter-sites' ), count ) );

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
				if ( ( f in boot.fact_labels || ( f === 'shop' && ! shop.plugin ) ) && ! doc.facts[ f ] && ! ( f === 'name' && doc.title ) && ! ( f === 'hours' && doc.facts.opening ) ) {
					facts[ f ] = true;
				}
			} );
			if ( name === 'mailto' && toPlain( value ).replace( /\{[a-z]+\}/g, 'a@b.cd' ).split( /[\s,;<>]+/ ).some( ( x ) => x && ! /^[^@\s]+@[^@\s]+\.[^@\s.]+$/.test( x ) ) ) {
				mails.push( { page, item, text: toPlain( value ) } );
			}
			if ( field.type === 'url' ) {
				const button = data[ name.replace( '_url', '' ) ] || ( name === 'url' && data.button );
				const target = leadsNowhere( doc, value, page );
				const none = value === '#mantrio-announce' && ( ! doc.announce || doc.announce.section === 'notice-bar' );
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
		// These sections say how to reach the business, so without an answer there is only their title.
		const ways = { 'contact-details': [ 'phone', 'email', 'address' ], 'contact-photo': [ 'phone', 'email', 'address' ], 'contact-hours': [ 'hours' ] }[ item.section ] || [];
		ways.length && ! ways.some( ( f ) => doc.facts[ f ] || ( f === 'hours' && doc.facts.opening ) ) && ! ( item.section === 'contact-hours' && item.data.from !== 'facts' ) && ways.forEach( ( f ) => {
			facts[ f ] = true;
		} );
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
		const page = { id: '', title: __( 'Announcement', 'mantrabrain-starter-sites' ) };
		walk( sectionBySlug[ doc.announce.section ].fields, doc.announce.data, doc.announce, page );
		doc.announce.sample && samples.push( { page, item: doc.announce } );
	}
	barMisses( doc ).forEach( ( f ) => {
		facts[ f ] = true;
	} );
	( doc.bar?.on ? doc.bar.buttons : [] ).filter( ( b ) => isLocalNumber( doc, b ) || ( b.kind === 'link' && ( ! b.url || leadsNowhere( doc, b.url ) ) ) ).forEach( ( b ) => nowhere.push( { page: { id: '', title: __( 'Contact bar on phones', 'mantrabrain-starter-sites' ) }, item: { id: 'bar' }, text: barWord( b ) } ) );
	// What leads nowhere and has nothing below it is not shown in the menu.
	const rows = doc.scope === 'site' && doc.frame === 'own' && doc.header ? menuRows( doc ) : [];
	rows.forEach( ( row, i ) => {
		if ( ( row.kind === 'title' || ( row.kind === 'link' && ( ! row.url || leadsNowhere( doc, row.url ) ) ) ) && ! ( rows[ i + 1 ]?.level > row.level ) ) {
			nowhere.push( { page: { id: '', title: __( 'Menu', 'mantrabrain-starter-sites' ) }, item: doc.header, text: row.label || __( 'Without a name', 'mantrabrain-starter-sites' ) } );
		}
	} );
	return { facts: Object.keys( facts ), samples, nowhere, mails, gone, off: Object.entries( off ), empty: doc.pages.filter( ( p ) => ! p.sections.length ), unnamed: doc.pages.filter( ( p ) => isUnnamed( p.title ) ) };
};

/* A long list shows its first rows. */
const Some = ( { rows } ) => <>
	<ul>{ rows.slice( 0, 4 ) }</ul>
	{ rows.length > 4 && <details className="mantrio-more"><summary>{ sprintf( /* translators: %d: number */ __( '%d more', 'mantrabrain-starter-sites' ), rows.length - 4 ) }</summary><ul>{ rows.slice( 4 ) }</ul></details> }
</>;

const Launch = ( { doc, save, stash, win, onClose, show, facts, onLaunched } ) => {
	const { job, news, sign } = useStore();
	const [ closed, setClosed ] = useState( sign.on );
	const own = doc.scope === 'site' && doc.frame === 'own';
	const [ plan, setPlan ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ started, setStarted ] = useState( '' );
	const [ o, setO ] = useState( { publish: boot.page_status === 'publish', front: doc.scope === 'site' && doc.status !== 'live', menu: doc.scope === 'site' && doc.status !== 'live' && doc.source !== 'move', identity: doc.scope === 'site' && doc.status !== 'live' && !! doc.facts.name, whole_site: doc.status === 'live' ? doc.styles.whole_site : own, replace: true, overwrite: [] } );
	const todo = useMemo( () => check( doc ), [ doc ] );
	const load = async () => {
		setError( '' );
		if ( ! await stash() ) {
			setError( __( 'Your last changes are not saved yet. Check your connection and try again.', 'mantrabrain-starter-sites' ) );
			return;
		}
		try {
			setPlan( await api( 'GET', `/sites/${ doc.id }/plan?win=${ win }` ) );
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
		if ( running && job.status === 'done' ) {
			onLaunched().catch( () => {} ).then( () => {
				// The sign comes down when everything stands, never before.
				if ( o.publish && ! closed && sign.on && boot.can.manage ) {
					changeSign( { on: false } ).catch( ( e ) => toast( e.message, { kind: 'error' } ) );
				}
			} );
		}
	}, [ running && job.status ] );

	const start = async () => {
		let raised = false;
		setBusy( true );
		setError( '' );
		try {
			if ( ! await save() ) {
				throw new Error( __( 'Your last changes are not saved yet. Check your connection and try again.', 'mantrabrain-starter-sites' ) );
			}
			// The sign goes up first, so nobody sees a half made website.
			if ( o.publish && plan.can_publish && closed && ! sign.on && boot.can.manage ) {
				await changeSign( { on: true } );
				raised = true;
			}
			await startJob( api( 'POST', `/sites/${ doc.id }/launch`, { ...o, front: o.front && o.publish, menu: o.menu && o.publish, replace: o.replace && o.publish } ) );
			setStarted( store.job.id );
		} catch ( e ) {
			setError( e.message );
			// Nothing was launched, so the site stays as open as it was.
			raised && changeSign( { on: false } ).catch( () => {} );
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
	// A page that was changed by hand keeps its address, too, unless it is replaced.
	const moved = ( p ) => p.moves && ( p.action !== 'changed' || o.overwrite.includes( p.id ) );
	const choices = () => <>
		<Toggle label={ __( 'Make the pages public', 'mantrabrain-starter-sites' ) } help={ plan.can_publish ? ( old > 0 && ! o.publish ? __( 'These drafts will be pages of their own: later they stand beside the old pages and do not take their place. To look at everything first, use the preview or the link for guests.', 'mantrabrain-starter-sites' ) : __( 'Off makes drafts that only you can see.', 'mantrabrain-starter-sites' ) ) : __( 'Your account may only make drafts.', 'mantrabrain-starter-sites' ) } checked={ o.publish && plan.can_publish } disabled={ ! plan.can_publish } onChange={ toggle( 'publish' ) } />
		{ old > 0 && <Toggle label={ __( 'Put the new pages in place of the old ones', 'mantrabrain-starter-sites' ) } help={ __( 'Their addresses stay, so links and search results lead to the new pages. Undo brings the old pages back. Off makes new pages beside them.', 'mantrabrain-starter-sites' ) } checked={ instead } disabled={ ! o.publish } onChange={ toggle( 'replace' ) } /> }
		{ beside.length > 0 && o.publish && plan.can_publish && <Notice>{ sprintf( /* translators: %s: titles of pages */ __( 'The old page stays public beside the new one: %s. When the new one is right, make the old one a draft in the list of pages.', 'mantrabrain-starter-sites' ), beside.map( ( p ) => p.title ).join( ', ' ) ) }</Notice> }
		{ doc.scope === 'site' && plan.can_front && ! ( plan.front_same && ( instead || ! old ) ) && <Toggle label={ __( 'Make the home page the front page', 'mantrabrain-starter-sites' ) } help={ sprintf( /* translators: %s: title of the present front page */ __( 'Now it is: %s', 'mantrabrain-starter-sites' ), plan.front_now ) } checked={ o.front && o.publish } disabled={ ! o.publish } onChange={ toggle( 'front' ) } /> }
		{ doc.scope === 'site' && doc.frame !== 'own' && plan.can_menu && ( plan.menu_spot || plan.block_theme ) && <Toggle label={ __( 'Make the menu', 'mantrabrain-starter-sites' ) } help={ plan.block_theme ? ( plan.menu_fixed ? __( 'Your theme shows a certain menu; you may have to choose the new one in the site editor.', 'mantrabrain-starter-sites' ) : __( 'It appears in the header of your theme.', 'mantrabrain-starter-sites' ) ) : sprintf( /* translators: %s: name of a place for menus */ __( 'It takes the place "%s". Your present menu is kept.', 'mantrabrain-starter-sites' ), plan.menu_spot ) } checked={ o.menu && o.publish } disabled={ ! o.publish } onChange={ toggle( 'menu' ) } /> }
		{ plan.can_front && doc.facts.name && ! plan.named && <Toggle label={ sprintf( /* translators: %s: name of the business */ __( 'Name the site "%s"', 'mantrabrain-starter-sites' ), doc.facts.name ) } help={ __( 'Changes the site title and the tagline of WordPress.', 'mantrabrain-starter-sites' ) } checked={ o.identity } onChange={ toggle( 'identity' ) } /> }
		{ plan.can_menu && <Toggle label={ own ? __( 'Use this design on the whole site', 'mantrabrain-starter-sites' ) : __( 'Use the fonts on the whole site', 'mantrabrain-starter-sites' ) } help={ own ? __( 'Posts, search, shop and your other pages get this header, footer, colours and fonts, too.', 'mantrabrain-starter-sites' ) : plan.block_theme ? __( 'Also gives all other pages, the header and the footer these colours and fonts.', 'mantrabrain-starter-sites' ) : __( 'Also gives your theme the fonts you have chosen. Its colours stay as they are.', 'mantrabrain-starter-sites' ) } checked={ o.whole_site } onChange={ toggle( 'whole_site' ) } /> }
		{ ! news.total && news.add && hasNews( doc ) && <Toggle label={ __( 'Add three sample articles as drafts', 'mantrabrain-starter-sites' ) } help={ __( 'They show how an article is built. Visitors do not see them, and undoing the launch removes them.', 'mantrabrain-starter-sites' ) } checked={ !! o.samples } onChange={ toggle( 'samples' ) } /> }
	</>;
	const sale = saleNotes( doc );
	const wait = waiting( doc );
	const issues = todo.facts.length + todo.samples.length + todo.nowhere.length + todo.empty.length + todo.unnamed.length + todo.mails.length + todo.gone.length + todo.off.length + sale.length + wait.length;
	const where = ( { page, item }, i, text ) => <li key={ i }><button type="button" onClick={ () => show( page.id, item.id ) }>{ page.title }: { text || titleOf( item ) }</button></li>;
	return (
		<Dialog title={ doc.status === 'live' ? __( 'Launch your changes', 'mantrabrain-starter-sites' ) : __( 'Ready to launch?', 'mantrabrain-starter-sites' ) } onClose={ onClose } wide footer={ <>
			<Button onClick={ onClose }>{ __( 'Not yet', 'mantrabrain-starter-sites' ) }</Button>
			<Button kind="primary" icon="rocket" busy={ busy } disabled={ ! plan } onClick={ start }>{ o.publish ? __( 'Launch now', 'mantrabrain-starter-sites' ) : __( 'Make drafts', 'mantrabrain-starter-sites' ) }</Button>
		</> }>
			{ error && <Notice kind="error" action={ ! plan && <Button small onClick={ load }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button> }>{ error }</Notice> }
			<div className="mantrio-launch">
				<section>
					<h3>{ __( 'A last look', 'mantrabrain-starter-sites' ) }</h3>
					{ ! issues && <Notice kind="success">{ __( 'Nothing is missing.', 'mantrabrain-starter-sites' ) }</Notice> }
					{ todo.facts.length > 0 && <div className="mantrio-issue"><Icon name="info" /><div><strong>{ __( 'Facts you have not filled in', 'mantrabrain-starter-sites' ) }</strong><p>{ sprintf( /* translators: %s: list such as "phone number, email" */ __( 'Missing: %s. Lines with them are left out.', 'mantrabrain-starter-sites' ), factList( todo.facts ) ) }</p><Button small onClick={ facts }>{ __( 'Fill in', 'mantrabrain-starter-sites' ) }</Button></div></div> }
					{ todo.samples.length > 0 && <div className="mantrio-issue"><Icon name="triangle-alert" /><div><strong>{ __( 'Still sample text', 'mantrabrain-starter-sites' ) }</strong><Some rows={ todo.samples.map( ( x, i ) => where( x, i ) ) } /></div></div> }
					{ todo.nowhere.length > 0 && <div className="mantrio-issue"><Icon name="link" /><div><strong>{ __( 'Buttons and links that lead nowhere', 'mantrabrain-starter-sites' ) }</strong><Some rows={ todo.nowhere.map( ( x, i ) => where( x, i, x.text ) ) } /></div></div> }
					{ todo.empty.length > 0 && <div className="mantrio-issue"><Icon name="file-text" /><div><strong>{ __( 'Empty pages', 'mantrabrain-starter-sites' ) }</strong><p>{ todo.empty.map( ( p ) => p.title ).join( ', ' ) }</p></div></div> }
					{ todo.unnamed.length > 0 && <div className="mantrio-issue"><Icon name="file-text" /><div><strong>{ __( 'Pages without a name', 'mantrabrain-starter-sites' ) }</strong><p>{ __( 'Visitors read this name in the menu. You can change it under "Name, address, search engines" of the page.', 'mantrabrain-starter-sites' ) }</p><Some rows={ todo.unnamed.map( ( p ) => <li key={ p.id }><button type="button" onClick={ () => show( p.id, '' ) }>{ p.title }</button></li> ) } /></div></div> }
					{ sale.map( ( n ) => <div key={ n.key } className="mantrio-issue"><Icon name="triangle-alert" /><div><strong>{ n.title }</strong><p>{ n.text }</p><Button small href={ n.url } target="_blank">{ __( 'Settings', 'mantrabrain-starter-sites' ) }</Button></div></div> ) }
					{ todo.off.map( ( [ name, all ] ) => <div key={ name } className="mantrio-issue"><Icon name="plug" /><div><strong>{ __( 'A plugin is switched off', 'mantrabrain-starter-sites' ) }</strong><p>{ offText( name, all.length ) }</p></div></div> ) }
					{ todo.gone.length > 0 && <div className="mantrio-issue"><Icon name="list" /><div><strong>{ __( 'Their list was removed', 'mantrabrain-starter-sites' ) }</strong><Some rows={ todo.gone.map( ( x, i ) => where( x, i ) ) } /></div></div> }
					{ todo.mails.length > 0 && <div className="mantrio-issue"><Icon name="mail" /><div><strong>{ __( 'Not an email address', 'mantrabrain-starter-sites' ) }</strong><Some rows={ todo.mails.map( ( x, i ) => where( x, i, x.text ) ) } /></div></div> }
					{ wait.length > 0 && <div className="mantrio-issue"><Icon name="clock" /><div><strong>{ __( 'They wait for a first entry', 'mantrabrain-starter-sites' ) }</strong><p>{ __( 'Visitors do not see these sections yet. Each one appears by itself when there is something in it.', 'mantrabrain-starter-sites' ) }</p><Some rows={ wait.map( ( x, i ) => where( x, i ) ) } /></div></div> }
					<h3>{ __( 'What is made', 'mantrabrain-starter-sites' ) }</h3>
					{ ! plan && ! error && <Spinner /> }
					{ plan && <>
						<ul className="mantrio-planned">{ plan.pages.map( ( p ) => (
							<li key={ p.id }><span>{ p.title }{ moved( p ) && <small>{ sprintf( /* translators: %s: address of a page such as /about-us */ __( 'New address: %s', 'mantrabrain-starter-sites' ), '\u2068' + p.moves.address + '\u2069' ) }{ p.moves.leads && '. ' + __( 'The old address leads here.', 'mantrabrain-starter-sites' ) }</small> }</span>{ p.action === 'replace' && instead ? <Badge kind="info">{ __( 'In place of the old page', 'mantrabrain-starter-sites' ) }</Badge> : p.action === 'new' || p.action === 'replace' ? <Badge kind="good">{ __( 'New', 'mantrabrain-starter-sites' ) }</Badge> : p.action === 'update' ? <Badge>{ __( 'Update', 'mantrabrain-starter-sites' ) }</Badge> : <label><input type="checkbox" checked={ o.overwrite.includes( p.id ) } onChange={ ( e ) => setO( { ...o, overwrite: e.target.checked ? [ ...o.overwrite, p.id ] : o.overwrite.filter( ( x ) => x !== p.id ) } ) } />{ __( 'Changed in the block editor. Replace it?', 'mantrabrain-starter-sites' ) }</label> }</li>
						) ) }</ul>
						<LaunchLists rows={ plan.lists } />
					</> }
				</section>
				<section className="mantrio-launch__how">
					<h3>{ __( 'How it goes live', 'mantrabrain-starter-sites' ) }</h3>
					{ plan && <>
						{ doc.status === 'live' ? <details className="mantrio-more" open={ doc.scope === 'site' && plan.can_front && ! plan.front_same }><summary>{ __( 'More choices', 'mantrabrain-starter-sites' ) }</summary>{ choices() }</details> : choices() }
						{ boot.can.manage && plan.can_publish && <Toggle label={ __( 'Show an "Opening soon" sign first', 'mantrabrain-starter-sites' ) } help={ closed ? __( 'Only you and your team see the website. You open it when you are ready.', 'mantrabrain-starter-sites' ) : sign.on ? __( 'The sign comes down after the launch, and visitors see the website.', 'mantrabrain-starter-sites' ) : __( 'Visitors see a sign in the look of your website until you open it.', 'mantrabrain-starter-sites' ) } checked={ closed && o.publish } disabled={ ! o.publish } onChange={ setClosed } /> }
						<OtherSigns />
						{ hasMail( doc ) && ( mail || plan.mail ) && <div className="mantrio-mailto"><p className="mantrio-muted"><Icon name="mail" size={ 15 } /> { sprintf( /* translators: %s: email address */ __( 'Messages from your forms go to %s.', 'mantrabrain-starter-sites' ), mail || plan.mail ) }</p>
							{ plan.can_front && /^[^@\s]+@[^@\s]+\.[^@\s.]+$/.test( doc.facts.email || '' ) && doc.facts.email !== ( mail || plan.mail ) && <Button small onClick={ async () => {
								try {
									const data = await api( 'POST', '/settings', { form_email: doc.facts.email } );
									update( { settings: data.settings } );
									setMail( doc.facts.email );
								} catch ( e ) {
									setError( e.message );
								}
							} }>{ sprintf( /* translators: %s: email address */ __( 'Send them to %s', 'mantrabrain-starter-sites' ), doc.facts.email ) }</Button> }</div> }
						<p className="mantrio-muted"><Icon name="shield-check" size={ 15 } /> { __( 'How your site is set up now is saved first. You can undo the launch under History.', 'mantrabrain-starter-sites' ) }</p>
					</> }
				</section>
			</div>
		</Dialog>
	);
};
