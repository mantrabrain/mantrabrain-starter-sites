/* What can be done in the studio, in one list: for the menu of a section, for the search and for the keys. */
import { __, sprintf, boot, store, clone, sectionBySlug, studioSections, toPlain } from './core.js';
import { toast } from './ui.jsx';
import { plainDesign } from './design.jsx';
import { partnerWords, partnerKinds } from './partners.jsx';
import { copyText, readText, toClipboard, fromClipboard, remember, unpack } from './library.jsx';

let design = null;
/* What is no matter of taste stays with its section. */
const own = ( { anchor, when } ) => ( { ...( anchor ? { anchor } : {} ), ...( when ? { when } : {} ) } );

/* w: what the studio offers: now, change, find, pick, addAt, undo, … */
export const makeActions = ( w ) => {
	const find = ( id ) => w.find( w.now.current.doc, id );
	const paste = ( items, id = w.now.current.selected ) => {
		const known = ( items || [] ).filter( ( s ) => sectionBySlug[ s.section ] && ! sectionBySlug[ s.section ].frame );
		if ( ! known.length ) {
			toast( items?.length ? __( 'This section needs a plugin that is not active here.', 'mantrabrain-starter-sites' ) : __( 'There is no copied section. Copy one first, here or in another website.', 'mantrabrain-starter-sites' ) );
			return;
		}
		let last = '';
		w.change( ( d ) => {
			const page = d.pages.find( ( p ) => p.id === w.now.current.pageId );
			const at = page.sections.findIndex( ( s ) => s.id === id );
			known.forEach( ( s, i ) => {
				const item = unpack( d, page, s );
				last = item.id;
				page.sections.splice( at < 0 ? page.sections.length : at + 1 + i, 0, item );
			} );
		} );
		w.show( '', last );
		toast( known.some( ( s ) => s.lost ) ? __( 'Pasted. Photos of the other site did not come along; choose your own.', 'mantrabrain-starter-sites' ) : __( 'Pasted.', 'mantrabrain-starter-sites' ), { about: 'step', action: { label: __( 'Undo', 'mantrabrain-starter-sites' ), run: w.undo } } );
	};
	const isPart = ( id ) => id && ! [ 'header', 'footer' ].includes( id ) && !! find( id ).item;
	const copy = ( id, event ) => {
		const text = copyText( w.now.current.doc, [ find( id ).item ] );
		if ( event ) {
			event.clipboardData.setData( 'text/plain', text );
			event.preventDefault();
			remember( text );
		} else {
			toClipboard( text );
		}
	};
	const does = {
		copy: ( id, e ) => {
			copy( id, e );
			toast( __( 'Copied. Paste it on any page, also of another website.', 'mantrabrain-starter-sites' ) );
		},
		cut: ( id, e ) => {
			copy( id, e );
			w.remove( id );
		},
		paste: async ( id ) => paste( await fromClipboard(), id ),
		copyDesign: ( id ) => {
			design = clone( find( id ).item.design );
			[ 'anchor', 'when' ].forEach( ( k ) => delete design[ k ] );
			toast( __( 'Design copied. Choose another section and paste it there.', 'mantrabrain-starter-sites' ) );
		},
		pasteDesign: ( id ) => {
			if ( ! design ) {
				toast( __( 'Copy the design of a section first.', 'mantrabrain-starter-sites' ) );
				return;
			}
			const { item } = find( id );
			w.edit( id, ( s ) => {
				s.design = { ...clone( design ), ...own( s.design ) };
			}, { sample: item.sample, draw: [ id ] } );
		},
		plain: ( id ) => {
			const { item } = find( id );
			w.edit( id, ( s ) => {
				s.design = { ...plainDesign( s.section ), hide: s.design.hide, ...own( s.design ) };
			}, { sample: item.sample, draw: [ id ] } );
			toast( __( 'Back to the standard design.', 'mantrabrain-starter-sites' ), { about: 'step', action: { label: __( 'Undo', 'mantrabrain-starter-sites' ), run: w.undo } } );
		},
	};
	const ofSection = ( id ) => {
		if ( ! isPart( id ) ) {
			return [];
		}
		const { item, page, at } = find( id );
		const row = ( icon, label, run, more ) => ( { group: __( 'This section', 'mantrabrain-starter-sites' ), icon, label, run, ...more } );
		return [
			row( 'clipboard-copy', __( 'Copy', 'mantrabrain-starter-sites' ), () => does.copy( id ), { keys: [ 'mod', 'C' ] } ),
			row( 'scissors', __( 'Cut', 'mantrabrain-starter-sites' ), () => does.cut( id ), { keys: [ 'mod', 'X' ] } ),
			row( 'clipboard-paste', __( 'Paste below', 'mantrabrain-starter-sites' ), () => does.paste( id ), { keys: [ 'mod', 'V' ] } ),
			row( 'copy', __( 'Duplicate', 'mantrabrain-starter-sites' ), () => w.duplicate( id ), { keys: [ 'mod', 'D' ] } ),
			row( 'layers', item.twin ? __( 'Pages and differences', 'mantrabrain-starter-sites' ) : __( 'Use on several pages', 'mantrabrain-starter-sites' ), () => w.dialog( { type: 'twins', id } ), { more: 'component global synced reuse shared' } ),
			row( 'bookmark', __( 'Keep for later', 'mantrabrain-starter-sites' ), () => w.dialog( { type: 'keep', id } ), { more: 'save library template' } ),
			row( 'paintbrush', __( 'Copy the design', 'mantrabrain-starter-sites' ), () => does.copyDesign( id ), { keys: [ 'mod', 'alt', 'C' ] } ),
			design && row( 'palette', __( 'Paste the design', 'mantrabrain-starter-sites' ), () => does.pasteDesign( id ), { keys: [ 'mod', 'alt', 'V' ] } ),
			Object.keys( item.design ).length > 4 && row( 'rotate-ccw', __( 'Back to the standard design', 'mantrabrain-starter-sites' ), () => does.plain( id ), { more: 'reset' } ),
			at > 0 && row( 'arrow-up', __( 'Move up', 'mantrabrain-starter-sites' ), () => w.move( id, -1 ), { keys: [ 'alt', 'up' ] } ),
			at < page.sections.length - 1 && row( 'arrow-down', __( 'Move down', 'mantrabrain-starter-sites' ), () => w.move( id, 1 ), { keys: [ 'alt', 'down' ] } ),
			row( 'trash-2', __( 'Remove', 'mantrabrain-starter-sites' ), () => w.remove( id ), { danger: true, more: 'delete' } ),
		].filter( Boolean );
	};
	const everything = () => {
		const { doc, pageId, selected } = w.now.current;
		const { lists } = store;
		const go = __( 'Go to', 'mantrabrain-starter-sites' );
		const act = __( 'Do', 'mantrabrain-starter-sites' );
		const set = __( 'Settings', 'mantrabrain-starter-sites' );
		const panel = ( side, icon, label, more ) => ( { group: set, icon, label, more, run: () => w.side( side ) } );
		return [
			...ofSection( selected ),
			...doc.pages.map( ( p ) => ( { group: go, icon: p.home ? 'house' : 'file-text', label: p.title, note: p.id === pageId ? __( 'open now', 'mantrabrain-starter-sites' ) : '', run: () => w.open( p.id ) } ) ),
			...doc.pages.flatMap( ( p ) => p.sections.map( ( s ) => ( { group: p.title, icon: 'layout-template', quiet: true, label: toPlain( s.data.title || '' ).replace( /\n/g, ' ' ) || sectionBySlug[ s.section ]?.title || s.section, more: `${ sectionBySlug[ s.section ]?.title } ${ s.design.anchor || '' }`, run: () => w.goto( p.id, s.id ) } ) ) ),
			{ group: act, icon: 'plus', label: __( 'Add a section', 'mantrabrain-starter-sites' ), more: 'new', run: () => w.add() },
			{ group: act, icon: 'clipboard-paste', label: __( 'Paste a section', 'mantrabrain-starter-sites' ), run: () => does.paste( selected ) },
			boot.can.ai && { group: act, icon: 'sparkles', label: __( 'Tell the assistant what should change', 'mantrabrain-starter-sites' ), more: 'AI', keys: [ 'mod', 'J' ], run: w.assistant },
			{ group: act, icon: 'undo-2', label: __( 'Undo', 'mantrabrain-starter-sites' ), keys: [ 'mod', 'Z' ], run: w.undo },
			{ group: act, icon: 'redo-2', label: __( 'Redo', 'mantrabrain-starter-sites' ), keys: [ 'mod', 'shift', 'Z' ], run: w.redo },
			{ group: act, icon: 'clock', label: __( 'Earlier versions', 'mantrabrain-starter-sites' ), more: 'history restore backup', run: () => w.dialog( { type: 'versions' } ) },
			{ group: act, icon: 'eye', label: __( 'Preview in a new tab', 'mantrabrain-starter-sites' ), run: w.preview },
			{ group: act, icon: 'share-2', label: __( 'Show it to others with a link', 'mantrabrain-starter-sites' ), more: 'share client customer feedback notes comments', run: () => w.dialog( { type: 'share' } ) },
			{ group: act, icon: 'replace', label: __( 'Find and replace', 'mantrabrain-starter-sites' ), more: 'search words text change all pages', run: () => w.dialog( { type: 'find' } ) },
			{ group: act, icon: 'monitor-smartphone', label: __( 'Computer and phone next to each other', 'mantrabrain-starter-sites' ), more: 'mobile responsive split', quiet: true, run: () => w.device( 'both' ) },
			{ group: act, icon: 'rocket', label: __( 'Launch', 'mantrabrain-starter-sites' ), more: 'publish', run: () => w.dialog( { type: 'launch' } ) },
			{ group: act, icon: 'monitor', label: __( 'See it as on a computer', 'mantrabrain-starter-sites' ), more: 'desktop', quiet: true, run: () => w.device( 'desktop' ) },
			{ group: act, icon: 'tablet', label: __( 'See it as on a tablet', 'mantrabrain-starter-sites' ), more: 'responsive', quiet: true, run: () => w.device( 'tablet' ) },
			{ group: act, icon: 'smartphone', label: __( 'See it as on a phone', 'mantrabrain-starter-sites' ), more: 'mobile responsive', quiet: true, run: () => w.device( 'mobile' ) },
			{ group: act, icon: 'keyboard', label: __( 'Show all keys', 'mantrabrain-starter-sites' ), more: 'shortcuts help', keys: [ '?' ], run: () => w.dialog( { type: 'keys' } ) },
			panel( 'pages', 'file-text', __( 'Pages and menu', 'mantrabrain-starter-sites' ), 'order navigation' ),
			panel( 'page', 'search', __( 'Address and search engines', 'mantrabrain-starter-sites' ), 'seo slug title description' ),
			panel( 'look', 'palette', __( 'Colours, fonts, buttons', 'mantrabrain-starter-sites' ), 'look style typography css custom width corners shadow' ),
			panel( 'facts', 'store', __( 'Phone, address, opening hours', 'mantrabrain-starter-sites' ), 'facts email name contact' ),
			panel( 'shop', 'shopping-bag', __( 'Shop', 'mantrabrain-starter-sites' ), 'products prices' ),
			...partnerKinds().map( ( k ) => panel( k, partnerWords[ k ].icon, partnerWords[ k ].title, partnerWords[ k ].more ) ),
			lists.can_change && panel( 'lists', 'list', __( 'Lists', 'mantrabrain-starter-sites' ), 'homes jobs places events entries directory' ),
			panel( 'todo', 'check', __( 'Before you launch', 'mantrabrain-starter-sites' ), 'to do sample missing seo check audit accessibility alt notes' ),
			doc.frame === 'own' && { group: set, icon: 'panel-top', label: __( 'Header', 'mantrabrain-starter-sites' ), more: 'menu logo', run: () => w.goto( '', 'header' ) },
			doc.frame === 'own' && { group: set, icon: 'panel-bottom', label: __( 'Footer', 'mantrabrain-starter-sites' ), run: () => w.goto( '', 'footer' ) },
			...studioSections.map( ( s ) => ( { group: __( 'Add', 'mantrabrain-starter-sites' ), icon: 'plus', quiet: true, label: sprintf( /* translators: %s: name of a kind of section */ __( 'Add: %s', 'mantrabrain-starter-sites' ), s.title ), more: `${ s.description } ${ s.category }`, run: () => w.addKind( s.slug ) } ) ),
			...boot.looks.map( ( l ) => ( { group: __( 'Look', 'mantrabrain-starter-sites' ), icon: 'palette', quiet: true, label: sprintf( /* translators: %s: name of a look */ __( 'Look: %s', 'mantrabrain-starter-sites' ), l.title ), run: () => w.look( l ) } ) ),
		].filter( Boolean );
	};

	/* Copy, cut and paste as the browser announces them, so that it also works between two websites. */
	const clip = ( e ) => {
		const doc = e.target.ownerDocument || document;
		const el = doc.activeElement;
		const writing = el && ( /INPUT|TEXTAREA|SELECT/.test( el.tagName ) || el.isContentEditable );
		const { selected } = w.now.current;
		if ( writing || document.querySelector( 'dialog[open], .media-modal' ) || ( e.type !== 'paste' && ( ! isPart( selected ) || String( doc.getSelection() ) ) ) ) {
			return;
		}
		if ( e.type === 'paste' ) {
			const items = readText( e.clipboardData.getData( 'text/plain' ) );
			if ( items ) {
				e.preventDefault();
				paste( items );
			}
			return;
		}
		does[ e.type ]( selected, e );
	};

	/* The keys that belong to these actions. True when one was meant. */
	const key = ( e, inField ) => {
		const mod = e.metaKey || e.ctrlKey;
		const code = e.code;
		const { selected } = w.now.current;
		if ( mod && code === 'KeyK' && ! e.shiftKey && ! e.altKey ) {
			w.dialog( { type: 'palette' } );
		} else if ( inField ) {
			return false;
		} else if ( e.key === '?' && ! mod ) {
			w.dialog( { type: 'keys' } );
		} else if ( ! isPart( selected ) ) {
			return false;
		} else if ( mod && e.altKey && code === 'KeyC' ) {
			does.copyDesign( selected );
		} else if ( mod && e.altKey && code === 'KeyV' ) {
			does.pasteDesign( selected );
		} else if ( mod && code === 'KeyD' && ! e.shiftKey ) {
			w.duplicate( selected );
		} else if ( ! mod && ! e.altKey && [ 'Delete', 'Backspace' ].includes( e.key ) ) {
			w.remove( selected );
		} else {
			return false;
		}
		e.preventDefault();
		return true;
	};
	return { ofSection, everything, clip, key };
};

/* An earlier version takes the place of the present one. What the launch knows of the pages is a fact and stays. */
export const restored = ( now, old ) => {
	const known = Object.fromEntries( now.pages.map( ( p ) => [ p.id, p ] ) );
	return { ...old, id: now.id, rev: now.rev, status: now.status, pages: old.pages.map( ( p ) => ( { ...p, live: known[ p.id ]?.live, post_id: known[ p.id ]?.post_id ?? p.post_id } ) ) };
};
