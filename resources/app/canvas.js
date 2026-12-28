/* Editing inside the preview: the real page in the active theme, with a thin layer of tools in a shadow root. */
import { __, sprintf, boot, toHtml, kinOf, entryOf } from './core.js';
import icons from './icons.js';
import { spansOf } from './pieces.jsx';

const svg = ( name, size = 16 ) => `<svg width="${ size }" height="${ size }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ icons[ name ] }</svg>`;

const pageCss = `
/* room for the assistant below the last section */
#mantrio-canvas{padding-bottom:calc(84px*var(--mantrio-k,1))}
.mantrio-slot{position:relative}
.mantrio-slot[data-mantrio-off]{opacity:.35}
.mantrio-window.is-shown:not([data-mantrio-open])>.mantrio-window__in{display:none}
.mantrio-slot.is-busy{opacity:.55;transition:opacity .2s}
[data-mantrio-field]{cursor:text;border-radius:3px}
[data-mantrio-field]:hover{outline:2px solid rgba(31,163,119,.55);outline-offset:3px}
[data-mantrio-field]:focus{outline:2px solid #1fa377;outline-offset:3px}
[data-mantrio-missing],[data-mantrio-nowhere]{opacity:.72;border-bottom:1.5px dashed currentColor}
[data-mantrio-fact=phone]{white-space:nowrap}
.mantrio-slot a{cursor:default}
.mantrio-slot .mantrio-whole .wp-block-button__link::after{content:none!important}
.mantrio-slot .wp-block-column:empty{min-height:130px;border-radius:12px;box-shadow:inset 0 0 0 1.5px color-mix(in srgb,currentColor 25%,transparent)}
img[src*="#mantrio:"]{cursor:pointer}
.mantrio-form :is(input,select,textarea){pointer-events:none}
.mantrio-form :is(label,button){cursor:default}
/* card and window of the announcement: open while they are chosen */
.mantrio-slot[data-mantrio-section=announce]{position:static;opacity:1}
.mantrio-slot[data-mantrio-pick] .mantrio-announce:is(.is-card,.is-window){display:block;z-index:2147470000}
.mantrio-slot[data-mantrio-pick] .mantrio-announce.is-window{box-shadow:0 0 0 100vmax rgba(10,16,24,.55)}
.mantrio-blank{display:grid;place-items:center;min-height:62vh;padding:40px;text-align:center;font:16px/1.5 system-ui,sans-serif;color:#4a5751}
`;
const toolCss = `
:host{all:initial}
*{box-sizing:border-box}
:host,button,div{font:500 13px/1.2 "Mantrio Inter",system-ui,sans-serif}
button{all:unset;font:500 13px/1.2 "Mantrio Inter",system-ui,sans-serif;box-sizing:border-box;cursor:pointer;display:inline-flex;align-items:center;gap:6px;height:32px;padding:0 9px;border-radius:7px;color:inherit}
button:focus-visible{outline:2px solid #7fd6b1;outline-offset:1px}
button[disabled]{opacity:.35;cursor:default}
.frame{border-radius:1px;position:absolute;pointer-events:none;border:calc(2px*var(--k,1)) solid #0f7a55;z-index:2147480000}
.frame.hover{border-width:calc(1px*var(--k,1));opacity:.55}
.bar{transform:translateX(-100%) scale(var(--k,1));transform-origin:100% 0;position:absolute;z-index:2147480002;display:flex;gap:1px;padding:4px;border-radius:10px;background:#12211c;color:#fff;box-shadow:0 6px 24px rgba(10,20,16,.28)}
.bar button:hover:not([disabled]){background:rgba(255,255,255,.14)}
.bar.is-short :is([data-tool=before],[data-tool=layout],[data-tool=next],i){display:none}
.bar .name{padding:0 4px;white-space:nowrap;font-variant-numeric:tabular-nums}
.bar i{width:1px;margin:4px 5px;background:rgba(255,255,255,.22)}
.add{position:absolute;z-index:2147480001;height:30px;white-space:nowrap;transform:translate(-50%,-50%) scale(var(--k,1));background:#0f7a55;color:#fff;box-shadow:0 3px 12px rgba(10,20,16,.25);border-radius:99px;padding:0 13px 0 9px}
.add:hover{background:#0b6245}
.photo{white-space:nowrap;transform:scale(var(--k,1));transform-origin:0 100%;position:absolute;z-index:2147480002;background:#fff;color:#12211c;box-shadow:0 3px 12px rgba(10,20,16,.25)}
.photo:hover{background:#eaf3ee}
.frame.entry{border:calc(1.5px*var(--k,1)) dashed #0f7a55}
.entrybar{position:absolute;z-index:2147480003;display:flex;padding:2px;border-radius:9px;background:#fff;color:#12211c;box-shadow:0 0 0 1px rgba(18,33,28,.12),0 4px 16px rgba(10,20,16,.2);transform:translateY(-100%) scale(var(--k,1));transform-origin:0 100%}
.entrybar button{height:28px;padding:0 7px}
.entrybar button:hover:not([disabled]){background:#eaf3ee}
.entrybar .grip{cursor:grab;touch-action:none}
.plus{position:absolute;z-index:2147480001;width:30px;height:30px;padding:0;justify-content:center;border-radius:50%;background:#fff;color:#0f7a55;box-shadow:0 0 0 1.5px #0f7a55,0 3px 10px rgba(10,20,16,.18);transform:translate(-50%,-50%) scale(var(--k,1))}
.plus:hover{background:#0f7a55;color:#fff}
.pull{all:unset;position:absolute;z-index:2147480001;width:18px;cursor:col-resize;touch-action:none;transform:translateX(-50%)}
.pull::before{content:"";position:absolute;inset-block:0;left:50%;width:calc(2px*var(--k,1));translate:-50% 0;border-radius:9px;background:#0f7a55;opacity:0;transition:opacity .15s}
.pull::after{content:"";position:absolute;top:50%;left:50%;width:calc(7px*var(--k,1));height:calc(34px*var(--k,1));translate:-50% -50%;border-radius:9px;background:#0f7a55;box-shadow:0 0 0 calc(2px*var(--k,1)) #fff,0 2px 8px rgba(10,20,16,.35)}
.pull:is(:hover,:focus-visible,.is-on)::before{opacity:1}.pull:is(:hover,.is-on)::after{background:#0b6245}.pull:focus-visible::after{box-shadow:0 0 0 calc(2px*var(--k,1)) #fff,0 0 0 calc(5px*var(--k,1)) #1fa377}
.pull b{position:absolute;top:50%;left:50%;translate:-50% calc(-50% - 40px*var(--k,1));scale:var(--k,1);padding:6px 10px;border-radius:7px;background:#12211c;color:#fff;font:600 13px/1.2 "Mantrio Inter",system-ui,sans-serif;white-space:nowrap}
.drop{position:absolute;z-index:2147480004;background:#0f7a55;border-radius:4px;pointer-events:none}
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
		if ( n.dataset.mantrioFact ) {
			const name = n.dataset.mantrioFact;
			const text = n.innerText.replace( /\u00a0/g, ' ' ).trim();
			if ( ! text && ! n.hasAttribute( 'data-mantrio-missing' ) ) {
				return '';
			}
			if ( text !== boot.fact_labels[ name ] && text !== String( facts[ name ] || '' ).trim() ) {
				onFact( name, text );
			}
			return '{' + name + '}';
		}
		if ( n.dataset.mantrioAuto ) {
			return '{' + n.dataset.mantrioAuto + '}';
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

/* The same page on a phone, next to the one that is edited. It only follows. */
export class Mirror {
	constructor( frame, on ) {
		this.doc = frame.contentDocument;
		this.win = frame.contentWindow;
		// The browser gives no document when it was not allowed to show the page, or when the server gave no answer.
		this.root = this.doc?.getElementById( 'mantrio-canvas' ) || null;
		if ( ! this.root ) {
			return;
		}
		const style = this.doc.createElement( 'style' );
		style.textContent = '.mantrio-slot[data-mantrio-off],.mantrio-window.is-shown>.mantrio-window__in{display:none}.mantrio-slot{cursor:pointer}[data-mantrio-missing],[data-mantrio-nowhere]{opacity:.72}html{scrollbar-width:none}';
		this.live = this.doc.createElement( 'style' );
		this.doc.head.append( style, this.live );
		this.doc.addEventListener( 'click', ( e ) => {
			const slot = e.target.closest( '.mantrio-slot' );
			if ( ! e.target.closest( 'summary' ) && ! e.target.closest( '.mantrio-head button' ) ) {
				e.preventDefault();
				e.stopPropagation();
			}
			slot && on.select( slot.dataset.mantrioSection );
		}, true );
		this.doc.addEventListener( 'submit', ( e ) => e.preventDefault(), true );
	}
	all() {
		return [ ...this.doc.querySelectorAll( '#mantrio-canvas>.mantrio-slot,body>.mantrio-slot' ) ];
	}
	slot( id ) {
		return this.all().find( ( s ) => s.dataset.mantrioSection === id );
	}
	sync( sections, frames ) {
		const known = Object.fromEntries( [ ...this.root.querySelectorAll( ':scope>.mantrio-slot' ) ].map( ( s ) => [ s.dataset.mantrioSection, s ] ) );
		sections.forEach( ( item, i ) => {
			let slot = known[ item.id ];
			if ( ! slot ) {
				slot = this.doc.createElement( 'div' );
				slot.className = 'mantrio-slot';
				slot.dataset.mantrioSection = item.id;
			}
			delete known[ item.id ];
			const there = this.root.querySelectorAll( ':scope>.mantrio-slot' )[ i ];
			there !== slot && this.root.insertBefore( slot, there || null );
			slot.toggleAttribute( 'data-mantrio-off', ( item.design.hide || [] ).includes( 'mobile' ) );
		} );
		Object.values( known ).forEach( ( s ) => s.remove() );
		frames.forEach( ( item ) => this.slot( item.id )?.toggleAttribute( 'data-mantrio-off', ( item.design.hide || [] ).includes( 'mobile' ) ) );
	}
	draw( { html, css } ) {
		if ( css ) {
			this.live.textContent += css;
		}
		Object.entries( html ).forEach( ( [ id, code ] ) => {
			const slot = this.slot( id );
			if ( slot ) {
				const box = this.doc.createElement( 'template' );
				box.innerHTML = code;
				const fresh = box.content.firstElementChild;
				fresh.toggleAttribute( 'data-mantrio-off', slot.hasAttribute( 'data-mantrio-off' ) );
				slot.replaceWith( fresh );
			}
		} );
	}
	/* Words appear while they are written. */
	write( id, path, html ) {
		const field = this.slot( id )?.querySelector( `[data-mantrio-field="${ path }"]` );
		field && ( field.innerHTML = html );
	}
	show( id ) {
		const slot = this.slot( id );
		slot && this.win.scrollTo( { top: slot.getBoundingClientRect().top + this.win.scrollY - 60, behavior: 'instant' } );
	}
	/* The same place of the same section stands at the top. */
	follow( id, part ) {
		const r = this.slot( id )?.getBoundingClientRect();
		r && this.win.scrollTo( { top: r.top + this.win.scrollY + r.height * part, behavior: 'instant' } );
	}
}
Mirror.prototype.setCss = function( css ) {
	Canvas.prototype.setCss.call( this, css );
};
Mirror.prototype.setFacts = function( facts ) {
	Canvas.prototype.setFacts.call( this, facts );
};

export class Canvas {
	/* on: select, field, fact, photo, page, add, tool, focus, keys */
	constructor( frame, on ) {
		this.doc = frame.contentDocument;
		this.win = frame.contentWindow;
		// The browser gives no document when it was not allowed to show the page, or when the server gave no answer.
		this.root = this.doc?.getElementById( 'mantrio-canvas' ) || null;
		this.on = on;
		this.facts = {};
		this.selected = '';
		this.entry = '';
		this.open = false;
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
		this.tools.innerHTML = `<style>${ toolCss }</style><div class="frame hover" hidden></div><div class="frame on" hidden></div><div class="frame entry" hidden></div><div class="adds"></div><div class="pluses"></div><div class="pulls"></div><div class="drop" hidden></div>
			<div class="bar" role="toolbar" aria-label="${ __( 'Section', 'mantrabrain-starter-sites' ) }" hidden></div><div class="entrybar" role="toolbar" aria-label="${ __( 'Entry', 'mantrabrain-starter-sites' ) }" hidden></div><button class="photo" type="button" hidden>${ svg( 'image' ) }${ __( 'Change photo', 'mantrabrain-starter-sites' ) }</button>`;
		this.el = Object.fromEntries( [ '.hover', '.on', '.entry', '.adds', '.pluses', '.pulls', '.drop', '.bar', '.entrybar', '.photo' ].map( ( s ) => [ s.slice( 1 ), this.tools.querySelector( s ) ] ) );
		this.host = host;

		const d = this.doc;
		d.addEventListener( 'click', this.click, true );
		d.addEventListener( 'submit', ( e ) => e.preventDefault(), true );
		d.addEventListener( 'mousedown', ( e ) => {
			// Before the button moves the cursor: was this text being written already?
			this.writing = e.target.closest?.( '[data-mantrio-field]' ) === this.doc.activeElement && !! this.doc.activeElement;
		}, true );
		d.addEventListener( 'contextmenu', this.menu, true );
		d.addEventListener( 'mousemove', this.hover, { passive: true } );
		d.addEventListener( 'input', this.input, true );
		d.addEventListener( 'focusin', this.focusin );
		d.addEventListener( 'focusout', this.focusout );
		d.addEventListener( 'paste', this.paste, true );
		d.addEventListener( 'keydown', this.keydown, true );
		this.el.entrybar.onpointerdown = this.grab;
		this.el.entrybar.onclick = ( e ) => {
			const b = e.target.closest( 'button' );
			if ( ! b || b.disabled || ! b.dataset.do ) {
				return;
			}
			this.doc.activeElement?.blur?.();
			if ( b.dataset.do === 'out' ) {
				this.entry = this.entry.split( '.' ).slice( 0, -2 ).join( '.' );
				this.place();
				this.on.entry( this.selected, this.entry, 'focus' );
				return;
			}
			this.on.entry( this.selected, this.entry, b.dataset.do );
		};
		this.el.photo.onclick = () => this.photo && this.on.photo( this.photo.id, this.photo.path );
		this.size = new this.win.ResizeObserver( () => this.place() );
		this.size.observe( this.root );
		this.win.addEventListener( 'resize', () => this.selected === 'announce' && this.place() );
		this.win.addEventListener( 'scroll', () => {
			this.follow();
			const top = this.slots().find( ( s ) => s.getBoundingClientRect().bottom > 1 );
			const r = top?.getBoundingClientRect();
			r && this.on.scroll( top.dataset.mantrioSection, Math.max( 0, -r.top ) / r.height, r.top > 1 );
		}, { passive: true } );
		this.win.addEventListener( 'scroll', () => ( [ 'header', 'announce' ].includes( this.selected ) || this.over?.dataset.mantrioSection === 'header' ) && this.win.requestAnimationFrame( () => this.place() ), { passive: true } );
		this.prepare( this.doc );
	}

	/* The page is shown smaller than it is; the tools keep their size. */
	setScale( scale ) {
		this.doc?.documentElement.style.setProperty( '--mantrio-k', 1 / scale );
		this.host?.style.setProperty( '--k', Math.min( 2, 1 / scale ) );
	}

	/* Photos and fonts arrive late and move everything below them. */
	watch() {
		this.size.disconnect();
		this.size.observe( this.root );
		[ ...this.slots(), ...this.frames() ].forEach( ( s ) => this.size.observe( s ) );
		// It hangs in the window, not in the page.
		const notice = this.doc.querySelector( '.mantrio-slot .mantrio-announce' );
		notice && this.size.observe( notice );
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
		return [ ...this.root.querySelectorAll( ':scope > .mantrio-slot' ) ];
	}
	/* Header and footer, when the website brings its own. */
	frames() {
		return [ ...this.doc.querySelectorAll( 'body > .mantrio-slot' ) ];
	}
	slot( id ) {
		return [ ...this.slots(), ...this.frames() ].find( ( s ) => s.dataset.mantrioSection === id );
	}

	prepare( root ) {
		root.querySelectorAll( '[data-mantrio-field]' ).forEach( ( el ) => {
			el.setAttribute( 'contenteditable', 'true' );
			el.setAttribute( 'role', 'textbox' );
			// Screen readers say what this is before they read it.
			el.setAttribute( 'aria-label', el.closest( 'h1,h2,h3,h4' ) ? __( 'Title', 'mantrabrain-starter-sites' ) : el.closest( '.wp-block-button,button' ) ? __( 'Button', 'mantrabrain-starter-sites' ) : __( 'Text', 'mantrabrain-starter-sites' ) );
			el.spellcheck = true;
		} );
	}

	/* Show the sections of a page. Gives back the ids that still have to be drawn by the server. */
	sync( sections, device, frames = [] ) {
		if ( ! this.root ) {
			return [];
		}
		const known = Object.fromEntries( this.slots().map( ( s ) => [ s.dataset.mantrioSection, s ] ) );
		const missing = [];
		this.root.querySelector( '.mantrio-blank' )?.remove();
		sections.forEach( ( item, i ) => {
			let slot = known[ item.id ];
			if ( ! slot ) {
				slot = this.doc.createElement( 'div' );
				slot.className = 'mantrio-slot is-busy';
				slot.dataset.mantrioSection = item.id;
				slot.style.minHeight = '240px';
				missing.push( item.id );
			}
			delete known[ item.id ];
			if ( this.slots()[ i ] !== slot ) {
				this.root.insertBefore( slot, this.slots()[ i ] || null );
			}
			slot.toggleAttribute( 'data-mantrio-off', ( item.design.hide || [] ).includes( device ) );
		} );
		Object.values( known ).forEach( ( s ) => s.remove() );
		if ( ! sections.length ) {
			const blank = this.doc.createElement( 'div' );
			blank.className = 'mantrio-blank';
			blank.textContent = __( 'This page is still empty. Add the first section.', 'mantrabrain-starter-sites' );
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
			if ( ! slot || ( slot.contains( this.doc.activeElement ) && ! this.doc.activeElement.matches( 'button' ) ) ) {
				return;
			}
			const box = this.doc.createElement( 'template' );
			box.innerHTML = code;
			const fresh = box.content.firstElementChild;
			fresh.toggleAttribute( 'data-mantrio-off', slot.hasAttribute( 'data-mantrio-off' ) );
			this.prepare( fresh );
			// A menu that is open stays open.
			const opened = [ ...slot.querySelectorAll( ':popover-open' ) ].map( ( x ) => x.id );
			slot.replaceWith( fresh );
			opened.forEach( ( x ) => x && fresh.querySelector( '#' + CSS.escape( x ) )?.showPopover() );
		} );
		this.peek( this.peeked );
		this.photo = null;
		this.el.photo.hidden = true;
		this.watch();
		this.place();
	}

	/* Show what opens below an entry of the menu while it is edited. */
	peek( id ) {
		this.peeked = id;
		this.slot( 'header' )?.querySelectorAll( '.mantrio-has' ).forEach( ( li ) => li.classList.toggle( 'is-peek', !! id && li.dataset.mantrioItem === id ) );
	}

	setCss( css ) {
		let style = this.doc.getElementById( 'mantrio-look' );
		if ( ! style ) {
			style = this.doc.createElement( 'style' );
			style.id = 'mantrio-look';
			this.doc.head.append( style );
		}
		style.textContent = css;
	}

	setFacts( facts ) {
		this.facts = facts;
		if ( ! this.root ) {
			return;
		}
		const busy = this.doc.activeElement?.closest( '[data-mantrio-field]' );
		this.doc.querySelectorAll( '[data-mantrio-fact]' ).forEach( ( el ) => {
			const name = el.dataset.mantrioFact;
			const text = facts[ name ] || boot.fact_labels[ name ] || '';
			if ( ! busy?.contains( el ) && el.innerText !== text ) {
				el.innerHTML = toHtml( text );
			}
			el.toggleAttribute( 'data-mantrio-missing', ! facts[ name ] );
		} );
	}

	select( id, scroll ) {
		if ( id !== this.selected ) {
			this.entry = '';
		}
		this.selected = id;
		this.place();
		const slot = id && this.slot( id );
		if ( slot && scroll && ! ( id === 'announce' && slot.querySelector( '.is-card,.is-window' ) ) ) {
			const r = slot.getBoundingClientRect();
			if ( r.top < 60 || r.top > this.win.innerHeight * 0.7 ) {
				this.win.scrollTo( { top: r.top + this.win.scrollY - 90, behavior: this.win.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
			}
		}
	}

	rect( el ) {
		el = ( [ 'announce', 'bar' ].includes( el.dataset.mantrioSection ) && el.querySelector( '.mantrio-announce,.mantrio-reach' ) ) || el;
		const r = el.getBoundingClientRect();
		const h = this.host.getBoundingClientRect();
		return { top: r.top - h.top, left: r.left - h.left, width: r.width, height: r.height };
	}
	put( box, r ) {
		box.hidden = ! r;
		r && Object.assign( box.style, { top: r.top + 'px', left: r.left + 'px', width: r.width + 'px', height: r.height + 'px' } );
	}

	/* In a long section the tools stay in sight, below a header that sticks. */
	follow() {
		if ( this.stay && ! this.el.bar.hidden ) {
			const head = this.slot( 'header' )?.getBoundingClientRect();
			const edge = head && head.top <= 1 ? Math.max( 0, head.bottom ) : 0;
			this.el.bar.style.top = Math.min( this.stay.end, Math.max( this.stay.top, edge - this.host.getBoundingClientRect().top + 12 ) ) + 'px';
		}
	}

	place() {
		if ( ! this.root || ! this.items ) {
			return;
		}
		const at = this.items.findIndex( ( s ) => s.id === this.selected );
		const part = at < 0 && this.frameItems.find( ( s ) => s.id === this.selected );
		const slot = ( at > -1 || part ) && this.slot( this.selected );
		this.frames().forEach( ( s ) => s.toggleAttribute( 'data-mantrio-pick', s === slot ) );
		// What opens in a window is shown while somebody works on it. Else the section is as high as visitors see it.
		const mine = slot && this.entry && this.entryEl( slot, this.entry );
		this.root.querySelectorAll?.( '.mantrio-window.is-shown' ).forEach( ( w ) => w.toggleAttribute( 'data-mantrio-open', !! mine && ( w.contains( mine ) || ( mine.contains( w ) && /pieces\.\d+$/.test( this.entry ) ) ) ) );
		const over = this.over && this.over.isConnected && this.over !== slot && this.over;
		this.put( this.el.on, slot && this.rect( slot ) );
		this.put( this.el.hover, over && this.rect( over ) );

		const { bar } = this.el;
		bar.hidden = ! slot;
		if ( slot ) {
			const settings = ! this.open && [ 'settings', 'settings', __( 'Content and design', 'mantrabrain-starter-sites' ) ];
			const tools = part ? [ settings, boot.can.ai && [ 'ai', 'sparkles', __( 'Change with AI', 'mantrabrain-starter-sites' ) ], part.id === 'announce' && [ 'remove', 'trash-2', __( 'Remove', 'mantrabrain-starter-sites' ) ] ].filter( Boolean ) : [
				settings,
				[ 'up', 'arrow-up', __( 'Move up', 'mantrabrain-starter-sites' ), at === 0 ],
				[ 'down', 'arrow-down', __( 'Move down', 'mantrabrain-starter-sites' ), at === this.items.length - 1 ],
				boot.can.ai && [ 'ai', 'sparkles', __( 'Change with AI', 'mantrabrain-starter-sites' ) ],
				[ 'copy', 'copy', __( 'Duplicate', 'mantrabrain-starter-sites' ) ],
				[ 'remove', 'trash-2', __( 'Remove', 'mantrabrain-starter-sites' ) ],
				[ 'more', 'ellipsis', __( 'More for this section', 'mantrabrain-starter-sites' ) ],
			].filter( Boolean );
			const kin = this.layouts( ( part || this.items[ at ] ).section );
			const flip = kin.count > 1 ? `<button type="button" data-tool="before" title="${ __( 'Layout before', 'mantrabrain-starter-sites' ) }" aria-label="${ __( 'Layout before', 'mantrabrain-starter-sites' ) }">${ svg( 'chevron-left' ) }</button><button type="button" class="name" data-tool="layout" title="${ __( 'All layouts', 'mantrabrain-starter-sites' ) }">${ __( 'Layout', 'mantrabrain-starter-sites' ) } ${ kin.at + 1 }/${ kin.count }</button><button type="button" data-tool="next" title="${ __( 'Next layout', 'mantrabrain-starter-sites' ) }" aria-label="${ __( 'Next layout', 'mantrabrain-starter-sites' ) }">${ svg( 'chevron-right' ) }</button><i></i>` : '';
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
			// Above a card or a window, below the header and a bar.
			const above = part?.id === 'announce' && part.section !== 'notice-bar';
			bar.style.top = r.top + ( above ? -50 : part?.id === 'announce' || this.selected === 'header' ? r.height + 8 : 12 ) + 'px';
			bar.style.left = r.left + r.width - 14 + 'px';
			this.stay = part ? null : { top: r.top + 12, end: Math.max( r.top + 12, r.top + r.height - 60 ) };
			this.follow();
			// No room on a phone: the layouts are in the panel, too.
			bar.classList.remove( 'is-short' );
			bar.classList.toggle( 'is-short', bar.getBoundingClientRect().width > r.width - 20 );
		}

		this.placeEntry( slot );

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
			b.innerHTML = svg( 'plus' ) + __( 'Add section', 'mantrabrain-starter-sites' );
			b.style.top = top + 'px';
			b.style.left = r.left + r.width / 2 + 'px';
			b.onclick = () => this.on.add( i );
			this.el.adds.append( b );
		} );
	}

	/* ---- Entries: a card, a row, or a part of a free layout ---- */

	sectionOf( id ) {
		return [ ...( this.items || [] ), ...( this.frameItems || [] ) ].find( ( s ) => s.id === id );
	}

	/* The element of an entry: where the server put a note, or what holds all of its fields and nothing else. */
	entryEl( slot, path ) {
		const notes = this.doc.createTreeWalker( slot, 128 );
		while ( notes.nextNode() ) {
			const note = notes.currentNode;
			if ( note.data === 'mantrio:' + path ) {
				if ( path.split( '.' ).length === 2 ) {
					const holder = note.parentElement;
					// Older themes put one more element into a group.
					return holder.matches( '.wp-block-cover__inner-container,.wp-block-group__inner-container' ) ? holder.parentElement : holder;
				}
				let next = note.nextSibling;
				while ( next && next.nodeType !== 1 && next.nodeType !== 8 ) {
					next = next.nextSibling;
				}
				return next && next.nodeType === 1 ? next : null;
			}
		}
		const fields = [ ...slot.querySelectorAll( '[data-mantrio-field],img[src*="#mantrio:"]' ) ].map( ( el ) => [ el, el.dataset.mantrioField || decodeURIComponent( ( el.src || '' ).split( '#mantrio:' )[ 1 ] || '' ) ] );
		const mine = fields.filter( ( [ , p ] ) => p.startsWith( path + '.' ) ).map( ( [ el ] ) => el );
		if ( ! mine.length ) {
			return null;
		}
		const others = fields.filter( ( [ , p ] ) => ! p.startsWith( path + '.' ) ).map( ( [ el ] ) => el );
		let el = mine[ 0 ];
		while ( el.parentElement && el.parentElement !== slot && ( ! mine.every( ( m ) => el.contains( m ) ) || ! others.some( ( o ) => el.parentElement.contains( o ) ) ) ) {
			el = el.parentElement;
			if ( el.classList.contains( 'wp-block-column' ) && mine.every( ( m ) => el.contains( m ) ) ) {
				break;
			}
		}
		return el;
	}

	/* The entry under a click. */
	entryAt( slot, target, path ) {
		const item = this.sectionOf( slot.dataset.mantrioSection );
		if ( ! item ) {
			return '';
		}
		const entry = path && entryOf( item.section, path );
		if ( entry || path ) {
			return entry;
		}
		let found = '';
		const notes = this.doc.createTreeWalker( slot, 128 );
		while ( notes.nextNode() ) {
			const p = notes.currentNode.data.startsWith( 'mantrio:' ) ? notes.currentNode.data.slice( 'mantrio:'.length ) : '';
			if ( p && p.length > found.length && this.entryEl( slot, p )?.contains( target ) ) {
				found = p;
			}
		}
		return found;
	}

	list( path ) {
		const keys = path.split( '.' ).slice( 0, -1 );
		const list = keys.reduce( ( v, k ) => v?.[ k ], this.sectionOf( this.selected )?.data );
		return Array.isArray( list ) ? list : [];
	}

	placeEntry( slot ) {
		const { entry, entrybar, pluses } = this.el;
		const at = Number( this.entry.split( '.' ).pop() );
		const count = this.entry && slot ? this.list( this.entry ).length : 0;
		const el = count > at && this.entryEl( slot, this.entry );
		const r = el && this.rect( el );
		this.put( entry, r );
		entrybar.hidden = ! r;
		if ( r ) {
			const parent = this.entry.split( '.' ).slice( 0, -1 ).join( '.' );
			const next = this.entryEl( slot, parent + '.' + ( at + ( at + 1 < count ? 1 : -1 ) ) );
			const beside = next && Math.abs( this.rect( next ).top - r.top ) < Math.min( r.height, 40 ) && Math.abs( this.rect( next ).left - r.left ) > 20;
			const inBox = parent.includes( '.' );
			this.beside = beside;
			entrybar.innerHTML = [
				[ '', 'grip-vertical', __( 'Drag to move', 'mantrabrain-starter-sites' ), count < 2 && ! inBox, 'grip' ],
				[ 'back', beside ? 'arrow-left' : 'arrow-up', beside ? __( 'Move left', 'mantrabrain-starter-sites' ) : __( 'Move up', 'mantrabrain-starter-sites' ), at === 0 ],
				[ 'on', beside ? 'arrow-right' : 'arrow-down', beside ? __( 'Move right', 'mantrabrain-starter-sites' ) : __( 'Move down', 'mantrabrain-starter-sites' ), at === count - 1 ],
				[ 'copy', 'copy', __( 'Duplicate', 'mantrabrain-starter-sites' ) ],
				[ 'add', 'plus', __( 'Add after this', 'mantrabrain-starter-sites' ) ],
				inBox && [ 'out', 'layers', __( 'Choose the whole box', 'mantrabrain-starter-sites' ) ],
				[ 'remove', 'trash-2', __( 'Remove', 'mantrabrain-starter-sites' ) ],
			].filter( Boolean ).map( ( [ id, icon, name, off, cls ] ) => `<button type="button" data-do="${ id }" class="${ cls || '' }" title="${ name }" aria-label="${ name }" ${ off ? 'disabled' : '' }>${ svg( icon, 15 ) }</button>` ).join( '' );
			entrybar.style.top = Math.max( r.top - 6, 40 ) + 'px';
			entrybar.style.left = Math.max( r.left, 4 ) + 'px';
		}

		pluses.innerHTML = '';
		const boxes = slot && this.sectionOf( this.selected )?.data.boxes;
		( Array.isArray( boxes ) ? boxes : [] ).forEach( ( box, i ) => {
			const b = this.entryEl( slot, 'boxes.' + i );
			if ( ! b ) {
				return;
			}
			const q = this.rect( b );
			const last = box.pieces.length && this.entryEl( slot, `boxes.${ i }.pieces.${ box.pieces.length - 1 }` );
			const end = last ? this.rect( last ) : null;
			const plus = this.doc.createElement( 'button' );
			plus.type = 'button';
			plus.className = 'plus';
			plus.innerHTML = svg( 'plus' );
			plus.title = __( 'Add something to this box', 'mantrabrain-starter-sites' );
			plus.setAttribute( 'aria-label', plus.title );
			plus.style.left = q.left + q.width / 2 + 'px';
			plus.style.top = ( end ? end.top + end.height + 24 : q.top + q.height / 2 ) + 'px';
			plus.onclick = () => this.on.entry( this.selected, `boxes.${ i }.pieces.${ box.pieces.length - 1 }`, 'add' );
			pluses.append( plus );
		} );
		this.placePulls( slot, boxes );
	}

	/* The line between two boxes of a free layout: pull it, or move it with the arrow keys, to make one wider and the other
	   narrower. A row has twelve parts. */
	placePulls( slot, boxes ) {
		const { pulls } = this.el;
		if ( pulls.querySelector( '.is-on' ) ) {
			return;
		}
		const was = this.tools.activeElement?.dataset?.pull;
		pulls.innerHTML = '';
		if ( ! Array.isArray( boxes ) || boxes.length < 2 || this.win.innerWidth < 782 ) {
			return;
		}
		const spans = spansOf( this.sectionOf( this.selected ).data );
		const columns = boxes.map( ( b, i ) => spans[ i ] && this.entryEl( slot, 'boxes.' + i )?.closest( '.wp-block-column' ) );
		boxes.forEach( ( box, i ) => {
			const next = boxes.findIndex( ( b, n ) => n > i && spans[ n ] );
			const [ left, right ] = [ columns[ i ], columns[ next ] ];
			if ( ! left || ! right || left.parentElement !== right.parentElement ) {
				return;
			}
			const [ a, b ] = [ this.rect( left ), this.rect( right ) ];
			const row = this.rect( left.parentElement );
			// In Arabic, Hebrew and others the first box stands on the right.
			const back = 'rtl' === this.win.getComputedStyle( left.parentElement ).direction;
			const both = spans[ i ] + spans[ next ];
			const pull = this.doc.createElement( 'button' );
			pull.type = 'button';
			pull.className = 'pull';
			pull.dataset.pull = i;
			pull.title = __( 'Pull to change the widths', 'mantrabrain-starter-sites' );
			pull.setAttribute( 'aria-label', sprintf( /* translators: 1, 2: numbers of twelfths */ __( 'Widths %1$d to %2$d. Change them with the arrow keys.', 'mantrabrain-starter-sites' ), spans[ i ], spans[ next ] ) );
			Object.assign( pull.style, { left: ( back ? b.left + b.width + a.left : a.left + a.width + b.left ) / 2 + 'px', top: a.top + 'px', height: Math.max( a.height, b.height ) + 'px' } );
			const done = ( v ) => v !== spans[ i ] && this.on.entry( this.selected, 'boxes.' + i, 'share', { [ i ]: v, [ next ]: both - v } );
			const keep = ( v ) => Math.max( 2, Math.min( both - 2, v ) );
			pull.onkeydown = ( e ) => {
				const by = { ArrowLeft: -1, ArrowRight: 1 }[ e.key ];
				if ( by ) {
					e.preventDefault();
					e.stopPropagation();
					done( keep( spans[ i ] + ( back ? -by : by ) ) );
				}
			};
			pull.onpointerdown = ( e ) => {
				e.preventDefault();
				pull.setPointerCapture( e.pointerId );
				pull.classList.add( 'is-on' );
				const sign = this.doc.createElement( 'b' );
				pull.append( sign );
				const gap = back ? a.left - b.left - b.width : b.left - a.left - a.width;
				const host = this.host.getBoundingClientRect().left;
				let v = spans[ i ];
				const show = () => {
					const wide = ( n ) => ( row.width + gap ) * n / 12 - gap;
					left.style.setProperty( 'flex', `0 0 ${ wide( v ) }px`, 'important' );
					right.style.setProperty( 'flex', `0 0 ${ wide( both - v ) }px`, 'important' );
					pull.style.left = ( back ? a.left + a.width - wide( v ) - gap / 2 : a.left + wide( v ) + gap / 2 ) + 'px';
					sign.textContent = `${ v } : ${ both - v }`;
				};
				show();
				pull.onpointermove = ( m ) => {
					const x = m.clientX - host;
					v = keep( Math.round( ( ( back ? a.left + a.width - x : x - a.left ) + gap / 2 ) / ( row.width + gap ) * 12 ) );
					show();
				};
				pull.onpointerup = pull.onpointercancel = ( u ) => {
					pull.onpointermove = pull.onpointerup = pull.onpointercancel = null;
					pull.classList.remove( 'is-on' );
					sign.remove();
					if ( u.type === 'pointerup' && v !== spans[ i ] ) {
						done( v );
						return;
					}
					[ left, right ].forEach( ( c ) => c.style.removeProperty( 'flex' ) );
					// The share as it was saved stands in the same attribute.
					[ [ left, spans[ i ] ], [ right, spans[ next ] ] ].forEach( ( [ c, n ] ) => c.style.setProperty( 'flex-basis', n / 0.12 + '%' ) );
					this.place();
				};
			};
			pulls.append( pull );
			was === String( i ) && pull.focus( { preventScroll: true } );
		} );
	}

	/* Drag an entry to another place in its list, or a part to another box. */
	grab = ( e ) => {
		const grip = e.target.closest( '.grip' );
		const slot = this.slot( this.selected );
		if ( ! grip || grip.disabled || ! slot ) {
			return;
		}
		e.preventDefault();
		grip.setPointerCapture( e.pointerId );
		const from = this.entry;
		const parts = from.split( '.' );
		const item = this.sectionOf( this.selected );
		const places = [];
		const collect = ( list, base, beside ) => {
			list.forEach( ( x, i ) => {
				const el = this.entryEl( slot, `${ base }.${ i }` );
				el && places.push( { path: base, at: i, r: el.getBoundingClientRect(), beside } );
			} );
			const holder = ! list.length && this.entryEl( slot, base.split( '.' ).slice( 0, -1 ).join( '.' ) );
			holder && places.push( { path: base, at: 0, r: holder.getBoundingClientRect(), empty: true } );
		};
		if ( parts.length === 4 ) {
			item.data[ parts[ 0 ] ].forEach( ( box, i ) => collect( box[ parts[ 2 ] ], `${ parts[ 0 ] }.${ i }.${ parts[ 2 ] }`, false ) );
		} else {
			collect( this.list( from ), parts.slice( 0, -1 ).join( '.' ), this.beside );
		}
		let target = null;
		let last = null;
		let frame = 0;
		// The places were measured before the page began to scroll.
		const view = this.doc.defaultView;
		const start = view.scrollY;
		const back = 'rtl' === view.getComputedStyle( slot ).direction;
		const scroll = () => {
			const y = last.clientY;
			const by = y < 90 ? y - 90 : y > view.innerHeight - 70 ? y - view.innerHeight + 70 : 0;
			frame = by ? view.requestAnimationFrame( scroll ) : 0;
			if ( by ) {
				view.scrollBy( { top: Math.max( -16, Math.min( 16, by / 4 ) ), behavior: 'instant' } );
				aim( last );
			}
		};
		const move = ( m ) => {
			last = m;
			aim( m );
			frame = frame || view.requestAnimationFrame( scroll );
		};
		const aim = ( e ) => {
			let best = Infinity;
			const m = { clientX: e.clientX, clientY: e.clientY + view.scrollY - start };
			places.forEach( ( p ) => {
				const dx = Math.max( p.r.left - m.clientX, 0, m.clientX - p.r.right );
				const dy = Math.max( p.r.top - m.clientY, 0, m.clientY - p.r.bottom );
				const far = dx * 2 + dy;
				if ( far < best ) {
					best = far;
					const after = ! p.empty && ( p.beside ? m.clientX > p.r.left + p.r.width / 2 !== back : m.clientY > p.r.top + p.r.height / 2 );
					target = { ...p, to: p.at + ( after ? 1 : 0 ), after };
				}
			} );
			if ( target ) {
				const h = this.host.getBoundingClientRect();
				const q = target.r;
				const t = { left: q.left, right: q.right, width: q.width, height: q.height, top: q.top + start - view.scrollY, bottom: q.bottom + start - view.scrollY };
				this.el.drop.hidden = false;
				Object.assign( this.el.drop.style, target.beside
					? { left: ( target.after !== back ? t.right + 6 : t.left - 10 ) - h.left + 'px', top: t.top - h.top + 'px', width: '4px', height: t.height + 'px' }
					: { left: t.left - h.left + 'px', top: ( target.empty ? t.top + t.height / 2 : target.after ? t.bottom + 3 : t.top - 7 ) - h.top + 'px', width: t.width + 'px', height: '4px' } );
			}
		};
		const end = ( u ) => {
			grip.removeEventListener( 'pointermove', move );
			view.cancelAnimationFrame( frame );
			this.el.drop.hidden = true;
			if ( u.type === 'pointerup' && target ) {
				this.on.entry( this.selected, from, 'to', { path: target.path, at: target.to } );
			}
		};
		grip.addEventListener( 'pointermove', move );
		grip.addEventListener( 'pointerup', end, { once: true } );
		grip.addEventListener( 'pointercancel', end, { once: true } );
	};

	setEntry( path ) {
		this.entry = path;
		this.place();
	}
	setOpen( open ) {
		if ( this.root && this.open !== open ) {
			this.open = open;
			this.place();
		}
	}

	/* Photo under the pointer, also when it lies behind the words. */
	photoAt( target ) {
		const slot = target.closest && target.closest( '.mantrio-slot' );
		if ( ! slot ) {
			return null;
		}
		let img = target.closest( 'figure,.wp-block-cover' )?.querySelector( 'img[src*="#mantrio:"]' );
		if ( target.tagName === 'IMG' && target.src.includes( '#mantrio:' ) ) {
			img = target;
		}
		return img ? { img, id: slot.dataset.mantrioSection, path: decodeURIComponent( img.src.split( '#mantrio:' )[ 1 ] ) } : null;
	}

	hover = ( e ) => {
		if ( e.target === this.host ) {
			return;
		}
		const over = e.target.closest ? e.target.closest( '.mantrio-slot' ) : null;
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
		const slot = e.target.closest( '.mantrio-slot' );
		// A label would put the cursor into its field, away from the words.
		const opener = slot?.dataset.mantrioSection === 'header' && e.target.closest( '.mantrio-nav,.mantrio-burger' ) && e.target.closest( 'button[popovertarget]' );
		if ( ( link || e.target.closest( 'label,button' ) ) && ! opener ) {
			e.preventDefault();
		}
		if ( opener ) {
			// The menu of the phone and what is below an entry can be opened here, too.
			this.on.select( 'header' );
			return;
		}
		const page = link && link.getAttribute( 'href' ).split( '#mantrio-page:' )[ 1 ];
		if ( page && slot && link.dataset.mantrioNav ) {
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
		const field = e.target.closest( '[data-mantrio-field]' );
		const under = ! field && e.target.tagName === 'IMG' ? this.photoAt( e.target ) : null;
		const entry = this.entryAt( slot, e.target, field ? field.dataset.mantrioField : under?.path || '' );
		this.selected = slot.dataset.mantrioSection;
		this.entry = entry;
		this.on.select( slot.dataset.mantrioSection, field ? field.dataset.mantrioField : under?.path || ( entry && entry + '.' ) );
		this.place();
		if ( ! field && e.target.closest( 'summary' ) ) {
			return;
		}
		if ( ! field && e.target.tagName === 'IMG' && ! e.target.closest( '.wp-block-cover' ) ) {
			const photo = this.photoAt( e.target );
			photo && this.on.photo( photo.id, photo.path );
		}
	};

	/* The right mouse button. In a text that is being written the browser keeps its own menu, for the spelling. */
	menu = ( e ) => {
		const slot = e.target.closest?.( '.mantrio-slot' );
		if ( e.shiftKey || ( this.writing && e.target.closest( '[data-mantrio-field]' ) ) || ( ! slot && e.target !== this.host ) ) {
			return;
		}
		e.preventDefault();
		if ( slot ) {
			this.doc.activeElement?.blur?.();
			const field = e.target.closest( '[data-mantrio-field]' );
			const under = field ? null : this.photoAt( e.target );
			this.selected = slot.dataset.mantrioSection;
			this.entry = this.entryAt( slot, e.target, field ? field.dataset.mantrioField : under?.path || '' );
			this.on.select( this.selected, this.entry && this.entry + '.' );
			this.place();
			this.on.menu( { x: e.clientX, y: e.clientY, id: this.selected, entry: this.entry, photo: under, last: this.entry ? this.list( this.entry ).length - 1 : 0 } );
		} else if ( this.selected ) {
			this.on.menu( { x: e.clientX, y: e.clientY, id: this.selected, entry: '' } );
		}
	};

	focusin = ( e ) => {
		const field = e.target.closest( '[data-mantrio-field]' );
		if ( field ) {
			this.before = field.innerHTML;
			if ( field.querySelector( '[data-mantrio-missing]' ) || field.hasAttribute( 'data-mantrio-missing' ) ) {
				// What stands there is only a hint, so typing replaces it.
				const range = this.doc.createRange();
				range.selectNodeContents( field.querySelector( '[data-mantrio-missing]' ) || field );
				const s = this.win.getSelection();
				setTimeout( () => {
					s.removeAllRanges();
					s.addRange( range );
				} );
			}
		}
	};

	input = ( e ) => {
		const field = e.target.closest && e.target.closest( '[data-mantrio-field]' );
		if ( ! field ) {
			return;
		}
		e.stopPropagation();
		const slot = field.closest( '.mantrio-slot' );
		// The browser may take the fact element away with its text; then the text itself is the fact.
		const only = field.dataset.mantrioOnly || ( field.dataset.mantrioOnly = ( this.source( slot.dataset.mantrioSection, field.dataset.mantrioField ).match( /^\{([a-z]+)\}$/ ) || [ '', '-' ] )[ 1 ] );
		if ( only !== '-' ) {
			const text = field.innerText.replace( /\u00a0/g, ' ' ).trim();
			this.on.fact( only, text );
			this.place();
			return;
		}
		const value = read( field, this.facts, this.on.fact );
		this.on.field( slot.dataset.mantrioSection, field.dataset.mantrioField, value, field.innerHTML );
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
		const field = e.target.closest( '[data-mantrio-field]' );
		if ( field && this.before !== field.innerHTML ) {
			const id = field.closest( '.mantrio-slot' ).dataset.mantrioSection;
			setTimeout( () => this.on.blur( id ) );
		}
	};

	paste = ( e ) => {
		if ( e.target.closest( '[data-mantrio-field]' ) ) {
			e.preventDefault();
			this.doc.execCommand( 'insertText', false, ( e.clipboardData.getData( 'text/plain' ) || '' ).trim() );
		}
	};

	keydown = ( e ) => {
		const field = e.target.closest && e.target.closest( '[data-mantrio-field]' );
		if ( field && e.key === 'Escape' ) {
			const id = field.closest( '.mantrio-slot' ).dataset.mantrioSection;
			e.stopPropagation();
			field.blur();
			if ( this.selected !== id ) {
				// Reached with the Tab key: now the keys for the section work, too.
				this.selected = id;
				this.on.select( id, field.dataset.mantrioField );
				this.place();
			}
			return;
		}
		if ( field && e.key === 'Enter' ) {
			e.preventDefault();
			if ( /^(H[1-6]|A|SUMMARY|BUTTON|LABEL|LEGEND)$/.test( field.parentElement.tagName ) && ! e.shiftKey ) {
				field.blur();
			} else {
				this.doc.execCommand( 'insertLineBreak' );
			}
			return;
		}
		if ( field && e.key === ' ' && field.closest( 'summary,button' ) ) {
			// A space would open or close the question, or press the button.
			e.preventDefault();
			this.doc.execCommand( 'insertText', false, ' ' );
			return;
		}
		this.on.keys( e, !! field );
	};
}
