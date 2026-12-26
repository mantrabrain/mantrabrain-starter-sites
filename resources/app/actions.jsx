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
			toast( items?.length ? __( 'This section needs a plugin that is not active here.', 'blocklify-ai' ) : __( 'There is no copied section. Copy one first, here or in another website.', 'blocklify-ai' ) );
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
		toast( known.some( ( s ) => s.lost ) ? __( 'Pasted. Photos of the other site did not come along; choose your own.', 'blocklify-ai' ) : __( 'Pasted.', 'blocklify-ai' ), { action: { label: __( 'Undo', 'blocklify-ai' ), run: w.undo } } );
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
			toast( __( 'Copied. Paste it on any page, also of another website.', 'blocklify-ai' ) );
		},
		cut: ( id, e ) => {
			copy( id, e );
			w.remove( id );
		},
		paste: async ( id ) => paste( await fromClipboard(), id ),
		copyDesign: ( id ) => {
			design = clone( find( id ).item.design );
			[ 'anchor', 'when' ].forEach( ( k ) => delete design[ k ] );
			toast( __( 'Design copied. Choose another section and paste it there.', 'blocklify-ai' ) );
		},
		pasteDesign: ( id ) => {
			if ( ! design ) {
				toast( __( 'Copy the design of a section first.', 'blocklify-ai' ) );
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
			toast( __( 'Back to the standard design.', 'blocklify-ai' ), { action: { label: __( 'Undo', 'blocklify-ai' ), run: w.undo } } );
		},
	};
	const ofSection = ( id ) => {
		if ( ! isPart( id ) ) {
			return [];
		}
		const { item, page, at } = find( id );
		const row = ( icon, label, run, more ) => ( { group: __( 'This section', 'blocklify-ai' ), icon, label, run, ...more } );
		return [
			row( 'clipboard-copy', __( 'Copy', 'blocklify-ai' ), () => does.copy( id ), { keys: [ 'mod', 'C' ] } ),
			row( 'scissors', __( 'Cut', 'blocklify-ai' ), () => does.cut( id ), { keys: [ 'mod', 'X' ] } ),
			row( 'clipboard-paste', __( 'Paste below', 'blocklify-ai' ), () => does.paste( id ), { keys: [ 'mod', 'V' ] } ),
			row( 'copy', __( 'Duplicate', 'blocklify-ai' ), () => w.duplicate( id ), { keys: [ 'mod', 'D' ] } ),
			row( 'layers', item.twin ? __( 'Pages and differences', 'blocklify-ai' ) : __( 'Use on several pages', 'blocklify-ai' ), () => w.dialog( { type: 'twins', id } ), { more: 'component global synced reuse shared' } ),
			row( 'bookmark', __( 'Keep for later', 'blocklify-ai' ), () => w.dialog( { type: 'keep', id } ), { more: 'save library template' } ),
			row( 'paintbrush', __( 'Copy the design', 'blocklify-ai' ), () => does.copyDesign( id ), { keys: [ 'mod', 'alt', 'C' ] } ),
			design && row( 'palette', __( 'Paste the design', 'blocklify-ai' ), () => does.pasteDesign( id ), { keys: [ 'mod', 'alt', 'V' ] } ),
			Object.keys( item.design ).length > 4 && row( 'rotate-ccw', __( 'Back to the standard design', 'blocklify-ai' ), () => does.plain( id ), { more: 'reset' } ),
			at > 0 && row( 'arrow-up', __( 'Move up', 'blocklify-ai' ), () => w.move( id, -1 ), { keys: [ 'alt', 'up' ] } ),
			at < page.sections.length - 1 && row( 'arrow-down', __( 'Move down', 'blocklify-ai' ), () => w.move( id, 1 ), { keys: [ 'alt', 'down' ] } ),
			row( 'trash-2', __( 'Remove', 'blocklify-ai' ), () => w.remove( id ), { danger: true, more: 'delete' } ),
		].filter( Boolean );
	};
	const everything = () => {
		const { doc, pageId, selected } = w.now.current;
		const { lists } = store;
		const go = __( 'Go to', 'blocklify-ai' );
		const act = __( 'Do', 'blocklify-ai' );
		const set = __( 'Settings', 'blocklify-ai' );
		const panel = ( side, icon, label, more ) => ( { group: set, icon, label, more, run: () => w.side( side ) } );
		return [
			...ofSection( selected ),
			...doc.pages.map( ( p ) => ( { group: go, icon: p.home ? 'house' : 'file-text', label: p.title, note: p.id === pageId ? __( 'open now', 'blocklify-ai' ) : '', run: () => w.open( p.id ) } ) ),
			...doc.pages.flatMap( ( p ) => p.sections.map( ( s ) => ( { group: p.title, icon: 'layout-template', quiet: true, label: toPlain( s.data.title || '' ).replace( /\n/g, ' ' ) || sectionBySlug[ s.section ]?.title || s.section, more: `${ sectionBySlug[ s.section ]?.title } ${ s.design.anchor || '' }`, run: () => w.goto( p.id, s.id ) } ) ) ),
			{ group: act, icon: 'plus', label: __( 'Add a section', 'blocklify-ai' ), more: 'new', run: () => w.add() },
			{ group: act, icon: 'clipboard-paste', label: __( 'Paste a section', 'blocklify-ai' ), run: () => does.paste( selected ) },
			boot.can.ai && { group: act, icon: 'sparkles', label: __( 'Tell the assistant what should change', 'blocklify-ai' ), more: 'AI', keys: [ 'mod', 'J' ], run: w.assistant },
			{ group: act, icon: 'undo-2', label: __( 'Undo', 'blocklify-ai' ), keys: [ 'mod', 'Z' ], run: w.undo },
			{ group: act, icon: 'redo-2', label: __( 'Redo', 'blocklify-ai' ), keys: [ 'mod', 'shift', 'Z' ], run: w.redo },
			{ group: act, icon: 'clock', label: __( 'Earlier versions', 'blocklify-ai' ), more: 'history restore backup', run: () => w.dialog( { type: 'versions' } ) },
			{ group: act, icon: 'eye', label: __( 'Preview in a new tab', 'blocklify-ai' ), run: w.preview },
			{ group: act, icon: 'share-2', label: __( 'Show it to others with a link', 'blocklify-ai' ), more: 'share client customer feedback notes comments', run: () => w.dialog( { type: 'share' } ) },
			{ group: act, icon: 'replace', label: __( 'Find and replace', 'blocklify-ai' ), more: 'search words text change all pages', run: () => w.dialog( { type: 'find' } ) },
			{ group: act, icon: 'monitor-smartphone', label: __( 'Computer and phone next to each other', 'blocklify-ai' ), more: 'mobile responsive split', quiet: true, run: () => w.device( 'both' ) },
			{ group: act, icon: 'rocket', label: __( 'Launch', 'blocklify-ai' ), more: 'publish', run: () => w.dialog( { type: 'launch' } ) },
			{ group: act, icon: 'monitor', label: __( 'See it as on a computer', 'blocklify-ai' ), more: 'desktop', quiet: true, run: () => w.device( 'desktop' ) },
			{ group: act, icon: 'tablet', label: __( 'See it as on a tablet', 'blocklify-ai' ), more: 'responsive', quiet: true, run: () => w.device( 'tablet' ) },
			{ group: act, icon: 'smartphone', label: __( 'See it as on a phone', 'blocklify-ai' ), more: 'mobile responsive', quiet: true, run: () => w.device( 'mobile' ) },
			{ group: act, icon: 'keyboard', label: __( 'Show all keys', 'blocklify-ai' ), more: 'shortcuts help', keys: [ '?' ], run: () => w.dialog( { type: 'keys' } ) },
			panel( 'pages', 'file-text', __( 'Pages and menu', 'blocklify-ai' ), 'order navigation' ),
			panel( 'page', 'search', __( 'Address and search engines', 'blocklify-ai' ), 'seo slug title description' ),
			panel( 'look', 'palette', __( 'Colours, fonts, buttons', 'blocklify-ai' ), 'look style typography css custom width corners shadow' ),
			panel( 'facts', 'store', __( 'Phone, address, opening hours', 'blocklify-ai' ), 'facts email name contact' ),
			panel( 'shop', 'shopping-bag', __( 'Shop', 'blocklify-ai' ), 'products prices' ),
			...partnerKinds().map( ( k ) => panel( k, partnerWords[ k ].icon, partnerWords[ k ].title, partnerWords[ k ].more ) ),
			lists.can_change && panel( 'lists', 'list', __( 'Lists', 'blocklify-ai' ), 'homes jobs places events entries directory' ),
			panel( 'todo', 'check', __( 'Before you launch', 'blocklify-ai' ), 'to do sample missing seo check audit accessibility alt notes' ),
			doc.frame === 'own' && { group: set, icon: 'panel-top', label: __( 'Header', 'blocklify-ai' ), more: 'menu logo', run: () => w.goto( '', 'header' ) },
			doc.frame === 'own' && { group: set, icon: 'panel-bottom', label: __( 'Footer', 'blocklify-ai' ), run: () => w.goto( '', 'footer' ) },
			...studioSections.map( ( s ) => ( { group: __( 'Add', 'blocklify-ai' ), icon: 'plus', quiet: true, label: sprintf( /* translators: %s: name of a kind of section */ __( 'Add: %s', 'blocklify-ai' ), s.title ), more: `${ s.description } ${ s.category }`, run: () => w.addKind( s.slug ) } ) ),
			...boot.looks.map( ( l ) => ( { group: __( 'Look', 'blocklify-ai' ), icon: 'palette', quiet: true, label: sprintf( /* translators: %s: name of a look */ __( 'Look: %s', 'blocklify-ai' ), l.title ), run: () => w.look( l ) } ) ),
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
