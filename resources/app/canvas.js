/* Editing inside the preview: the real page in the active theme, with a thin layer of tools in a shadow root. */
import { __, boot, toHtml, kinOf } from './core.js';
import icons from './icons.js';

const svg = ( name, size = 16 ) => `<svg width="${ size }" height="${ size }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ icons[ name ] }</svg>`;

const pageCss = `
/* room for the assistant below the last section */
#bk-canvas{padding-bottom:calc(84px*var(--bk-k,1))}
.bk-slot{position:relative}
.bk-slot[data-bk-off]{opacity:.35}
.bk-slot.is-busy{opacity:.55;transition:opacity .2s}
[data-bk-field]{cursor:text;border-radius:3px;outline:0 solid transparent;transition:box-shadow .12s}
[data-bk-field]:hover{box-shadow:0 0 0 2px rgba(15,122,85,.45)}
[data-bk-field]:focus{box-shadow:0 0 0 2px #0f7a55;outline:none}
[data-bk-missing]{opacity:.55;border-bottom:1.5px dashed currentColor}
.bk-slot a{cursor:default}
img[src*="#bk:"]{cursor:pointer}
.bk-blank{display:grid;place-items:center;min-height:62vh;padding:40px;text-align:center;font:16px/1.5 system-ui,sans-serif;color:#4a5751}
`;
const toolCss = `
:host{all:initial}
*{box-sizing:border-box;font:500 13px/1.2 "BK Inter",system-ui,sans-serif}
button{all:unset;box-sizing:border-box;cursor:pointer;display:inline-flex;align-items:center;gap:6px;height:32px;padding:0 9px;border-radius:7px;color:inherit}
button:focus-visible{outline:2px solid #7fd6b1;outline-offset:1px}
button[disabled]{opacity:.35;cursor:default}
.frame{border-radius:1px;position:absolute;pointer-events:none;border:calc(2px*var(--k,1)) solid #0f7a55;z-index:2147480000}
.frame.hover{border-width:calc(1px*var(--k,1));opacity:.55}
.bar{transform:translateX(-100%) scale(var(--k,1));transform-origin:100% 0;position:absolute;z-index:2147480002;display:flex;gap:1px;padding:4px;border-radius:10px;background:#12211c;color:#fff;box-shadow:0 6px 24px rgba(10,20,16,.28)}
.bar button:hover:not([disabled]){background:rgba(255,255,255,.14)}
.bar .name{padding:0 4px;white-space:nowrap;font-variant-numeric:tabular-nums}
.bar i{width:1px;margin:4px 5px;background:rgba(255,255,255,.22)}
.add{position:absolute;z-index:2147480001;height:30px;white-space:nowrap;transform:translate(-50%,-50%) scale(var(--k,1));background:#0f7a55;color:#fff;box-shadow:0 3px 12px rgba(10,20,16,.25);border-radius:99px;padding:0 13px 0 9px}
.add:hover{background:#0b6245}
.photo{white-space:nowrap;transform:scale(var(--k,1));transform-origin:0 100%;position:absolute;z-index:2147480002;background:#fff;color:#12211c;box-shadow:0 3px 12px rgba(10,20,16,.25)}
.photo:hover{background:#eaf3ee}
[hidden]{display:none!important}
`;

/* Text of a field as it is stored: simple HTML, with {name} where a fact stands. */
const read = ( el, facts, onFact ) => {
	const walk = ( node ) => [ ...node.childNodes ].map( ( n ) => {
		if ( n.nodeType === 3 ) {
			return toHtml( n.data.replace( /\u00a0/g, ' ' ) );
		}
		if ( n.nodeType !== 1 ) {
			return '';
		}
		if ( n.dataset.bkFact ) {
			const name = n.dataset.bkFact;
			const text = n.innerText.replace( /\u00a0/g, ' ' ).trim();
			if ( ! text && ! n.hasAttribute( 'data-bk-missing' ) ) {
				return '';
			}
			if ( text !== boot.fact_labels[ name ] && text !== String( facts[ name ] || '' ).trim() ) {
				onFact( name, text );
			}
			return '{' + name + '}';
		}
		if ( n.tagName === 'BR' ) {
			return '<br>';
		}
		const inner = walk( n );
		if ( [ 'STRONG', 'B' ].includes( n.tagName ) ) {
			return `<strong>${ inner }</strong>`;
		}
		if ( [ 'EM', 'I' ].includes( n.tagName ) ) {
			return `<em>${ inner }</em>`;
		}
		return [ 'DIV', 'P' ].includes( n.tagName ) ? '<br>' + inner : inner;
	} ).join( '' );
	return walk( el ).replace( /(<br>)+$/, '' );
};

export class Canvas {
	/* on: select, field, fact, photo, page, add, tool, focus, keys */
	constructor( frame, on ) {
		this.doc = frame.contentDocument;
		this.win = frame.contentWindow;
		this.root = this.doc.getElementById( 'bk-canvas' );
		this.on = on;
		this.facts = {};
		this.selected = '';
		if ( ! this.root ) {
			return;
		}
		const style = this.doc.createElement( 'style' );
		style.textContent = pageCss;
		this.doc.head.append( style );
		this.live = this.doc.createElement( 'style' );
		this.doc.head.append( this.live );

		const host = this.doc.createElement( 'div' );
		host.style.cssText = 'position:absolute;top:0;left:0;width:0;height:0;z-index:2147480000';
		this.doc.body.append( host );
		this.tools = host.attachShadow( { mode: 'open' } );
		this.tools.innerHTML = `<style>${ toolCss }</style><div class="frame hover" hidden></div><div class="frame on" hidden></div><div class="adds"></div>
			<div class="bar" role="toolbar" aria-label="${ __( 'Section', 'blocklify-ai' ) }" hidden></div><button class="photo" type="button" hidden>${ svg( 'image' ) }${ __( 'Change photo', 'blocklify-ai' ) }</button>`;
		this.el = Object.fromEntries( [ '.hover', '.on', '.adds', '.bar', '.photo' ].map( ( s ) => [ s.slice( 1 ), this.tools.querySelector( s ) ] ) );
		this.host = host;

		const d = this.doc;
		d.addEventListener( 'click', this.click, true );
		d.addEventListener( 'submit', ( e ) => e.preventDefault(), true );
		d.addEventListener( 'mousemove', this.hover, { passive: true } );
		d.addEventListener( 'input', this.input, true );
		d.addEventListener( 'focusin', this.focusin );
		d.addEventListener( 'focusout', this.focusout );
		d.addEventListener( 'paste', this.paste, true );
		d.addEventListener( 'keydown', this.keydown, true );
		this.el.photo.onclick = () => this.photo && this.on.photo( this.photo.id, this.photo.path );
		this.size = new this.win.ResizeObserver( () => this.place() );
		this.size.observe( this.root );
		this.win.addEventListener( 'scroll', () => ( this.selected === 'header' || this.over?.dataset.bkSection === 'header' ) && this.win.requestAnimationFrame( () => this.place() ), { passive: true } );
		this.prepare( this.doc );
	}

	/* The page is shown smaller than it is; the tools keep their size. */
	setScale( scale ) {
		this.doc?.documentElement.style.setProperty( '--bk-k', 1 / scale );
		this.host?.style.setProperty( '--k', Math.min( 2, 1 / scale ) );
	}

	/* Photos and fonts arrive late and move everything below them. */
	watch() {
		this.size.disconnect();
		this.size.observe( this.root );
		[ ...this.slots(), ...this.frames() ].forEach( ( s ) => this.size.observe( s ) );
	}

	destroy() {
		this.size && this.size.disconnect();
	}

	/* Where a section stands among the layouts for the same purpose. */
	layouts( slug ) {
		const kin = kinOf( slug );
		return { at: kin.findIndex( ( s ) => s.slug === slug ), count: kin.length };
	}

	slots() {
		return [ ...this.root.querySelectorAll( ':scope > .bk-slot' ) ];
	}
	/* Header and footer, when the website brings its own. */
	frames() {
		return [ ...this.doc.querySelectorAll( 'body > .bk-slot' ) ];
	}
	slot( id ) {
		return [ ...this.slots(), ...this.frames() ].find( ( s ) => s.dataset.bkSection === id );
	}

	prepare( root ) {
		root.querySelectorAll( '[data-bk-field]' ).forEach( ( el ) => {
			el.setAttribute( 'contenteditable', 'true' );
			el.setAttribute( 'role', 'textbox' );
			el.spellcheck = true;
		} );
	}

	/* Show the sections of a page. Gives back the ids that still have to be drawn by the server. */
	sync( sections, device, frames = [] ) {
		if ( ! this.root ) {
			return [];
		}
		const known = Object.fromEntries( this.slots().map( ( s ) => [ s.dataset.bkSection, s ] ) );
		const missing = [];
		this.root.querySelector( '.bk-blank' )?.remove();
		sections.forEach( ( item, i ) => {
			let slot = known[ item.id ];
			if ( ! slot ) {
				slot = this.doc.createElement( 'div' );
				slot.className = 'bk-slot is-busy';
				slot.dataset.bkSection = item.id;
				slot.style.minHeight = '240px';
				missing.push( item.id );
			}
			delete known[ item.id ];
			if ( this.slots()[ i ] !== slot ) {
				this.root.insertBefore( slot, this.slots()[ i ] || null );
			}
			slot.toggleAttribute( 'data-bk-off', ( item.design.hide || [] ).includes( device ) );
		} );
		Object.values( known ).forEach( ( s ) => s.remove() );
		if ( ! sections.length ) {
			const blank = this.doc.createElement( 'div' );
			blank.className = 'bk-blank';
			blank.textContent = __( 'This page is still empty. Add the first section.', 'blocklify-ai' );
			this.root.append( blank );
		}
		this.items = sections;
		this.frameItems = frames;
		this.watch();
		this.place();
		return missing;
	}

	/* Put in what the server drew, except where someone is writing right now. */
	draw( { html, css } ) {
		if ( css ) {
			this.live.textContent += css;
		}
		Object.entries( html ).forEach( ( [ id, code ] ) => {
			const slot = this.slot( id );
			if ( ! slot || slot.contains( this.doc.activeElement ) ) {
				return;
			}
			const box = this.doc.createElement( 'template' );
			box.innerHTML = code;
			const fresh = box.content.firstElementChild;
			fresh.toggleAttribute( 'data-bk-off', slot.hasAttribute( 'data-bk-off' ) );
			this.prepare( fresh );
			slot.replaceWith( fresh );
		} );
		this.photo = null;
		this.el.photo.hidden = true;
		this.watch();
		this.place();
	}

	setCss( css ) {
		let style = this.doc.getElementById( 'bk-look' );
		if ( ! style ) {
			style = this.doc.createElement( 'style' );
			style.id = 'bk-look';
			this.doc.head.append( style );
		}
		style.textContent = css;
	}

	setFacts( facts ) {
		this.facts = facts;
		if ( ! this.root ) {
			return;
		}
		const busy = this.doc.activeElement?.closest( '[data-bk-field]' );
		this.doc.querySelectorAll( '[data-bk-fact]' ).forEach( ( el ) => {
			const name = el.dataset.bkFact;
			const text = facts[ name ] || boot.fact_labels[ name ] || '';
			if ( ! busy?.contains( el ) && el.innerText !== text ) {
				el.innerHTML = toHtml( text );
			}
			el.toggleAttribute( 'data-bk-missing', ! facts[ name ] );
		} );
	}

	select( id, scroll ) {
		this.selected = id;
		this.place();
		const slot = id && this.slot( id );
		if ( slot && scroll ) {
			const r = slot.getBoundingClientRect();
			if ( r.top < 60 || r.top > this.win.innerHeight * 0.7 ) {
				this.win.scrollTo( { top: r.top + this.win.scrollY - 90, behavior: this.win.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
			}
		}
	}

	rect( el ) {
		const r = el.getBoundingClientRect();
		const h = this.host.getBoundingClientRect();
		return { top: r.top - h.top, left: r.left - h.left, width: r.width, height: r.height };
	}
	put( box, r ) {
		box.hidden = ! r;
		r && Object.assign( box.style, { top: r.top + 'px', left: r.left + 'px', width: r.width + 'px', height: r.height + 'px' } );
	}

	place() {
		if ( ! this.root || ! this.items ) {
			return;
		}
		const at = this.items.findIndex( ( s ) => s.id === this.selected );
		const part = at < 0 && this.frameItems.find( ( s ) => s.id === this.selected );
		const slot = ( at > -1 || part ) && this.slot( this.selected );
		const over = this.over && this.over.isConnected && this.over !== slot && this.over;
		this.put( this.el.on, slot && this.rect( slot ) );
		this.put( this.el.hover, over && this.rect( over ) );

		const { bar } = this.el;
		bar.hidden = ! slot;
		if ( slot ) {
			const tools = part ? [ [ 'settings', 'settings', __( 'Content and design', 'blocklify-ai' ) ], boot.can.ai && [ 'ai', 'sparkles', __( 'Change with AI', 'blocklify-ai' ) ] ].filter( Boolean ) : [
				[ 'settings', 'settings', __( 'Content and design', 'blocklify-ai' ) ],
				[ 'up', 'arrow-up', __( 'Move up', 'blocklify-ai' ), at === 0 ],
				[ 'down', 'arrow-down', __( 'Move down', 'blocklify-ai' ), at === this.items.length - 1 ],
				boot.can.ai && [ 'ai', 'sparkles', __( 'Change with AI', 'blocklify-ai' ) ],
				[ 'copy', 'copy', __( 'Duplicate', 'blocklify-ai' ) ],
				[ 'remove', 'trash-2', __( 'Remove', 'blocklify-ai' ) ],
			].filter( Boolean );
			const kin = this.layouts( ( part || this.items[ at ] ).section );
			const flip = kin.count > 1 ? `<button type="button" data-tool="before" title="${ __( 'Layout before', 'blocklify-ai' ) }" aria-label="${ __( 'Layout before', 'blocklify-ai' ) }">${ svg( 'chevron-left' ) }</button><button type="button" class="name" data-tool="layout" title="${ __( 'All layouts', 'blocklify-ai' ) }">${ __( 'Layout', 'blocklify-ai' ) } ${ kin.at + 1 }/${ kin.count }</button><button type="button" data-tool="next" title="${ __( 'Next layout', 'blocklify-ai' ) }" aria-label="${ __( 'Next layout', 'blocklify-ai' ) }">${ svg( 'chevron-right' ) }</button><i></i>` : '';
			bar.innerHTML = flip + tools.map( ( [ id, icon, name, off ] ) => `<button type="button" data-tool="${ id }" title="${ name }" aria-label="${ name }" ${ off ? 'disabled' : '' }>${ svg( icon ) }</button>` ).join( '' );
			bar.onclick = ( e ) => {
				const b = e.target.closest( 'button' );
				if ( b && ! b.disabled ) {
					// A text that is being written would not be drawn again.
					this.doc.activeElement?.blur?.();
					this.on.tool( b.dataset.tool, this.selected );
				}
			};
			const r = this.rect( slot );
			bar.style.top = r.top + ( this.selected === 'header' ? r.height + 8 : 12 ) + 'px';
			bar.style.left = r.left + r.width - 14 + 'px';
		}

		const lines = [];
		this.slots().forEach( ( s, i ) => {
			const r = this.rect( s );
			const near = s === slot || s === over;
			if ( i === 0 && near ) {
				lines.push( [ 0, Math.max( r.top, 16 ), r ] );
			}
			if ( near || this.slots()[ i + 1 ] === slot || this.slots()[ i + 1 ] === over ) {
				lines.push( [ i + 1, r.top + r.height, r ] );
			}
		} );
		if ( ! this.items.length ) {
			const r = this.rect( this.root );
			lines.push( [ 0, r.top + r.height * 0.62, r ] );
		}
		this.el.adds.innerHTML = '';
		lines.forEach( ( [ i, top, r ] ) => {
			const b = this.doc.createElement( 'button' );
			b.className = 'add';
			b.type = 'button';
			b.innerHTML = svg( 'plus' ) + __( 'Add section', 'blocklify-ai' );
			b.style.top = top + 'px';
			b.style.left = r.left + r.width / 2 + 'px';
			b.onclick = () => this.on.add( i );
			this.el.adds.append( b );
		} );
	}

	/* Photo under the pointer, also when it lies behind the words. */
	photoAt( target ) {
		const slot = target.closest && target.closest( '.bk-slot' );
		if ( ! slot ) {
			return null;
		}
		let img = target.closest( 'figure,.wp-block-cover' )?.querySelector( 'img[src*="#bk:"]' );
		if ( target.tagName === 'IMG' && target.src.includes( '#bk:' ) ) {
			img = target;
		}
		return img ? { img, id: slot.dataset.bkSection, path: decodeURIComponent( img.src.split( '#bk:' )[ 1 ] ) } : null;
	}

	hover = ( e ) => {
		if ( e.target === this.host ) {
			return;
		}
		const over = e.target.closest ? e.target.closest( '.bk-slot' ) : null;
		const photo = this.photoAt( e.target );
		if ( photo && ( ! this.photo || this.photo.img !== photo.img ) ) {
			const r = this.rect( photo.img );
			this.el.photo.hidden = false;
			this.el.photo.style.top = r.top + r.height - 44 + 'px';
			this.el.photo.style.left = r.left + 12 + 'px';
		} else if ( ! photo ) {
			this.el.photo.hidden = true;
		}
		this.photo = photo;
		if ( over !== this.over ) {
			this.over = over;
			this.place();
		}
	};

	click = ( e ) => {
		if ( e.target === this.host ) {
			return;
		}
		const link = e.target.closest( 'a[href]' );
		const slot = e.target.closest( '.bk-slot' );
		if ( link ) {
			e.preventDefault();
		}
		const page = link && link.getAttribute( 'href' ).split( '#bk-page:' )[ 1 ];
		if ( page && slot && link.dataset.bkNav ) {
			this.on.page( page );
			return;
		}
		if ( ! slot ) {
			e.stopPropagation();
			if ( page ) {
				this.on.page( page );
			} else {
				this.on.select( '' );
			}
			return;
		}
		const field = e.target.closest( '[data-bk-field]' );
		this.on.select( slot.dataset.bkSection, field ? field.dataset.bkField : '' );
		if ( ! field && e.target.closest( 'summary' ) ) {
			return;
		}
		if ( ! field && e.target.tagName === 'IMG' && ! e.target.closest( '.wp-block-cover' ) ) {
			const photo = this.photoAt( e.target );
			photo && this.on.photo( photo.id, photo.path );
		}
	};

	focusin = ( e ) => {
		const field = e.target.closest( '[data-bk-field]' );
		if ( field ) {
			this.before = field.innerHTML;
			if ( field.querySelector( '[data-bk-missing]' ) || field.hasAttribute( 'data-bk-missing' ) ) {
				// What stands there is only a hint, so typing replaces it.
				const range = this.doc.createRange();
				range.selectNodeContents( field.querySelector( '[data-bk-missing]' ) || field );
				const s = this.win.getSelection();
				setTimeout( () => {
					s.removeAllRanges();
					s.addRange( range );
				} );
			}
		}
	};

	input = ( e ) => {
		const field = e.target.closest && e.target.closest( '[data-bk-field]' );
		if ( ! field ) {
			return;
		}
		e.stopPropagation();
		const slot = field.closest( '.bk-slot' );
		// The browser may take the fact element away with its text; then the text itself is the fact.
		const only = field.dataset.bkOnly || ( field.dataset.bkOnly = ( this.source( slot.dataset.bkSection, field.dataset.bkField ).match( /^\{([a-z]+)\}$/ ) || [ '', '-' ] )[ 1 ] );
		if ( only !== '-' ) {
			const text = field.innerText.replace( /\u00a0/g, ' ' ).trim();
			this.on.fact( only, text );
			this.place();
			return;
		}
		const value = read( field, this.facts, this.on.fact );
		this.on.field( slot.dataset.bkSection, field.dataset.bkField, value );
		this.place();
	};

	source( id, path ) {
		let value = [ ...this.items, ...this.frameItems ].find( ( s ) => s.id === id )?.data;
		path.split( '.' ).forEach( ( key ) => {
			value = value === undefined || value === null ? '' : value[ key ];
		} );
		return typeof value === 'string' ? value : '';
	}

	focusout = ( e ) => {
		const field = e.target.closest( '[data-bk-field]' );
		if ( field && this.before !== field.innerHTML ) {
			const id = field.closest( '.bk-slot' ).dataset.bkSection;
			setTimeout( () => this.on.blur( id ) );
		}
	};

	paste = ( e ) => {
		if ( e.target.closest( '[data-bk-field]' ) ) {
			e.preventDefault();
			this.doc.execCommand( 'insertText', false, ( e.clipboardData.getData( 'text/plain' ) || '' ).trim() );
		}
	};

	keydown = ( e ) => {
		const field = e.target.closest && e.target.closest( '[data-bk-field]' );
		if ( field && e.key === 'Escape' ) {
			e.stopPropagation();
			field.blur();
			return;
		}
		if ( field && e.key === 'Enter' ) {
			e.preventDefault();
			if ( /H[1-6]|A|SUMMARY/.test( field.parentElement.tagName ) && ! e.shiftKey ) {
				field.blur();
			} else {
				this.doc.execCommand( 'insertLineBreak' );
			}
			return;
		}
		if ( field && e.key === ' ' && field.closest( 'summary' ) ) {
			// A space would open or close the question.
			e.preventDefault();
			this.doc.execCommand( 'insertText', false, ' ' );
			return;
		}
		this.on.keys( e, !! field );
	};
}
