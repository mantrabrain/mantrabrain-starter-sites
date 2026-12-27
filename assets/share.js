/* The bar on a website that is shown with a link: its pages, and notes for the people who make it. */
( () => {
	const data = window.mantrioShare;
	if ( ! data || window.top !== window ) {
		return;
	}
	const { words } = data;
	const host = document.createElement( 'div' );
	host.style.cssText = 'all:initial;position:fixed;z-index:2147483000;inset:auto 0 0 0;height:0';
	const root = host.attachShadow( { mode: 'open' } );
	const make = ( tag, props = {}, ...inside ) => {
		const el = document.createElement( tag );
		Object.entries( props ).forEach( ( [ k, v ] ) => ( k in el ? ( el[ k ] = v ) : el.setAttribute( k, v ) ) );
		el.append( ...inside );
		return el;
	};
	const cross = () => {
		const box = make( 'span', { className: 'sign' } );
		box.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';
		return box;
	};
	const css = `
		*{box-sizing:border-box}[hidden]{display:none!important}
		.bar,.box,button,input,select,textarea{font:500 14px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#12211c}
		.bar{position:fixed;inset-inline:0;bottom:max(16px,env(safe-area-inset-bottom));margin:auto;width:fit-content;max-width:calc(100vw - 24px);display:flex;align-items:center;gap:6px;padding:6px;border-radius:14px;background:#12211c;color:#fff;box-shadow:0 12px 40px -8px rgba(10,20,16,.5)}
		.bar b{flex:none;padding:4px 9px;margin-inline:4px 2px;border-radius:99px;background:#f6dfa8;color:#5a3d00;font-size:12px;font-weight:600}
		select{appearance:none;min-width:0;max-width:220px;height:40px;padding:0 32px 0 12px;border:0;border-radius:9px;color:#fff;text-overflow:ellipsis;cursor:pointer;background:rgba(255,255,255,.12) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' fill='none' stroke='white' stroke-width='2' viewBox='0 0 24 24'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 10px center}
		option{color:#12211c;background:#fff}
		button{height:40px;padding:0 16px;border:0;border-radius:9px;background:#fff;white-space:nowrap;cursor:pointer}
		button:hover{background:#eaf3ee}
		.box{position:fixed;inset-inline-end:16px;bottom:84px;width:min(360px,calc(100vw - 32px));max-height:calc(100dvh - 110px);overflow:auto;padding:20px;border-radius:16px;background:#fff;box-shadow:0 0 0 1px rgba(18,33,28,.1),0 24px 64px -16px rgba(10,20,16,.45)}
		.top{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px}
		h2{margin:0;font-size:18px;font-weight:600}h3{margin:20px 0 4px;padding-top:16px;border-top:1px solid #e2e8e4;font-size:14px;font-weight:600}
		.x{width:36px;height:36px;padding:0;background:none;font-size:20px}
		p{margin:0;color:#52605a;font-size:14px;font-weight:400}
		.about{display:flex;align-items:center;gap:8px;margin:14px 0;padding:9px 12px;border-radius:9px;background:#eaf3ee;color:#0b5a3e}
		.sign{display:grid;place-items:center}.about>span{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.about button{height:28px;width:28px;padding:0;background:none}
		label{display:block;margin-top:12px}
		input,textarea{display:block;width:100%;margin-top:5px;padding:10px 12px;border:1px solid #8b9791;border-radius:9px;background:#fff;font-weight:400;font-size:16px}
		textarea{min-height:96px;resize:vertical}
		.send{width:100%;height:44px;margin-top:14px;background:#0f7a55;color:#fff}.send:hover{background:#0b6245}.send:disabled{opacity:.6;cursor:default}
		.state{margin-top:12px;padding:10px 12px;border-radius:9px;background:#eaf3ee;color:#0b5a3e}.state.bad{background:#fdeceb;color:#9c1f17}
		ul{margin:0;padding:0;list-style:none}li{padding:10px 0;border-bottom:1px solid #eef1ef;font-weight:400;overflow-wrap:anywhere;white-space:pre-line}li strong{display:block;font-weight:600}
		.small{margin-top:10px;font-size:13px}
		:focus-visible{outline:2px solid #7fd6b1;outline-offset:2px}.box :focus-visible{outline-color:#0f7a55}
		.mark{position:fixed;pointer-events:none;border:2px solid #0f7a55;border-radius:3px;background:rgba(15,122,85,.06)}
		@media (max-width:480px){.bar b{display:none}.box{inset-inline:12px;width:auto;bottom:80px;max-height:64dvh}select{max-width:44vw}}
		@media print{:host{display:none}}`;

	/* Every section has a note in front of it with its id. */
	const parts = [];
	const walk = document.createTreeWalker( document.body, NodeFilter.SHOW_COMMENT );
	while ( walk.nextNode() ) {
		const id = walk.currentNode.data.startsWith( 'mantrio-part:' ) && walk.currentNode.data.slice( 'mantrio-part:'.length );
		const el = walk.currentNode.nextElementSibling;
		id && id !== 'announce' && el && parts.push( { id, el } );
	}

	const mark = make( 'div', { className: 'mark', hidden: true } );
	const about = make( 'span' );
	const whole = make( 'button', { type: 'button', title: words.whole, ariaLabel: words.whole, onclick: () => choose( null ) }, cross() );
	const name = make( 'input', { type: 'text', maxLength: 60, autocomplete: 'name' } );
	const text = make( 'textarea', { maxLength: 1500, required: true } );
	const send = make( 'button', { type: 'submit', className: 'send' }, words.send );
	const state = make( 'p', { className: 'state', hidden: true, role: 'status' } );
	const list = make( 'ul' );
	const notes = make( 'div', {}, make( 'h3', {}, words.notes ), list );
	const form = make( 'form', {}, make( 'div', { className: 'about' }, about, whole ), make( 'label', {}, words.text, text ), make( 'label', {}, words.name, name ), send, state );
	const box = make( 'section', { className: 'box', hidden: true, ariaLabel: words.title },
		make( 'div', { className: 'top' }, make( 'h2', {}, words.title ), make( 'button', { type: 'button', className: 'x', ariaLabel: words.close, onclick: () => open( false ) }, cross() ) ),
		make( 'p', {}, words.hint ), form, notes, make( 'p', { className: 'small' }, words.seen ) );
	const pages = make( 'select', { ariaLabel: words.pages, onchange: () => {
		window.location.href = data.pages.find( ( p ) => p.id === pages.value ).url;
	} }, ...data.pages.map( ( p ) => make( 'option', { value: p.id, selected: p.id === data.here }, p.title ) ) );
	const write = make( 'button', { type: 'button', ariaExpanded: 'false', onclick: () => open( box.hidden ) }, words.write );
	const bar = make( 'div', { className: 'bar', role: 'region', ariaLabel: data.name }, make( 'b', {}, words.bar ), pages, write );
	root.append( make( 'style', {}, css ), mark, box, bar );

	let part = null;
	const place = ( p ) => {
		mark.hidden = ! p || box.hidden;
		if ( ! mark.hidden ) {
			const r = p.el.getBoundingClientRect();
			Object.assign( mark.style, { left: r.left + 'px', top: r.top + 'px', width: r.width + 'px', height: r.height + 'px' } );
		}
	};
	const called = ( p ) => ( p.el.querySelector( 'h1,h2,h3' )?.textContent || '' ).trim().slice( 0, 60 ) || words.part0;
	const choose = ( p ) => {
		part = p;
		about.textContent = p ? words.part.replace( '%s', called( p ) ) : words.whole;
		whole.hidden = ! p;
		place( p );
	};
	const show = () => {
		const mine = data.notes.filter( ( n ) => n.page === data.here );
		notes.hidden = ! mine.length;
		list.replaceChildren( ...mine.map( ( n ) => make( 'li', {}, make( 'strong', {}, n.name || '–' ), n.text ) ) );
		write.textContent = words.write + ( mine.length ? ` (${ mine.length })` : '' );
	};
	/* The section in the middle of the window is most likely the one that is meant. */
	const inView = () => parts.find( ( p ) => {
		const r = p.el.getBoundingClientRect();
		return p.id !== 'header' && r.height && r.top <= window.innerHeight / 2 && r.bottom > window.innerHeight / 2;
	} ) || null;
	const open = ( on ) => {
		on && ! text.value && choose( inView() );
		box.hidden = ! on;
		write.ariaExpanded = String( on );
		place( part );
		on ? text.focus() : write.focus();
	};
	const keep = ( key, value ) => {
		try {
			return value === undefined ? window.localStorage.getItem( key ) || '' : window.localStorage.setItem( key, value );
		} catch ( e ) {
			return '';
		}
	};
	const at = ( e ) => parts.find( ( p ) => p.el.contains( e.target ) );

	name.value = keep( 'mantrio-note-name' );
	choose( null );
	show();

	document.addEventListener( 'mousemove', ( e ) => ! box.hidden && e.target !== host && place( at( e ) || part ), { passive: true } );
	window.addEventListener( 'scroll', () => place( part ), { passive: true } );
	window.addEventListener( 'resize', () => place( part ) );
	document.addEventListener( 'click', ( e ) => {
		const p = ! box.hidden && e.target !== host && at( e );
		if ( p ) {
			e.preventDefault();
			e.stopPropagation();
			choose( p );
			text.focus();
		}
	}, true );
	root.addEventListener( 'keydown', ( e ) => {
		e.stopPropagation();
		e.key === 'Escape' && ! box.hidden && open( false );
	} );
	// Nothing is taken in from a draft.
	document.addEventListener( 'submit', ( e ) => {
		if ( e.target.closest( '.mantrio-section,.mantrio-announce' ) && e.target.method === 'post' ) {
			e.preventDefault();
			e.stopImmediatePropagation();
			window.alert( words.form ); // eslint-disable-line no-alert
		}
	}, true );

	form.addEventListener( 'submit', async ( e ) => {
		e.preventDefault();
		send.disabled = true;
		state.hidden = true;
		let bad = '';
		try {
			const answer = await fetch( data.rest, { method: 'POST', credentials: 'omit', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( { link: data.link, page: data.here, section: part ? part.id : '', name: name.value, text: text.value } ) } );
			const got = await answer.json();
			if ( ! answer.ok ) {
				bad = got.message || words.failed;
			} else {
				data.notes.push( got.note );
				keep( 'mantrio-note-name', name.value );
				text.value = '';
				choose( null );
				show();
			}
		} catch ( x ) {
			bad = words.failed;
		}
		state.textContent = bad || words.thanks;
		state.className = bad ? 'state bad' : 'state';
		state.hidden = false;
		send.disabled = false;
	} );

	document.body.append( host );
	document.documentElement.style.scrollPaddingBottom = '90px';
	document.body.style.paddingBottom = '84px';
} )();
