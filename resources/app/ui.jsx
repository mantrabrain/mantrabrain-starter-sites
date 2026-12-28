/* Building blocks of the screens. */
import { useState, useEffect, useRef, useId, createPortal } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import icons from './icons.js';
import { useKey, boot, photoByName, api } from './core.js';

const cx = ( ...names ) => names.filter( Boolean ).join( ' ' );

export const Icon = ( { name, size = 18 } ) => (
	<svg className={ /^(arrow|chevron)-(left|right)$/.test( name ) ? 'mantrio-icon is-way' : 'mantrio-icon' } width={ size } height={ size } viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" dangerouslySetInnerHTML={ { __html: icons[ name ] || '' } } />
);

export const Spinner = ( { size = 18 } ) => <span className="mantrio-spin"><Icon name="loader-circle" size={ size } /></span>;

/* Eleven cubes that make an M. */
export const Logo = () => (
	<svg className="mantrio-logo" width="28" height="28" viewBox="0 0 28 28" aria-hidden="true">
		<rect width="28" height="28" rx="7" fill="#0f7a55" />
		<path fill="#fff" d="M7.47 5A0.42 0.42 0 0 1 7.89 5L14 8.53L20.11 5A0.42 0.42 0 0 1 20.53 5L23.27 6.58A0.42 0.42 0 0 1 23.43 6.73L17.16 10.35L14 8.53L10.84 10.35L4.57 6.73A0.42 0.42 0 0 1 4.73 6.58z" />
		<path fill="#d6ede3" d="M7.68 23.06A0.42 0.42 0 0 1 7.47 23L4.73 21.42A0.42 0.42 0 0 1 4.52 21.06L4.52 6.94A0.42 0.42 0 0 1 4.57 6.73L10.84 10.35L10.84 14L7.68 12.18zM20.32 23.06A0.42 0.42 0 0 1 20.11 23L17.37 21.42A0.42 0.42 0 0 1 17.16 21.06L17.16 14L20.32 12.18z" />
		<path fill="#7dc0a2" d="M7.68 12.18L10.84 14L10.84 21.06A0.42 0.42 0 0 1 10.63 21.42L7.89 23A0.42 0.42 0 0 1 7.68 23.06zM20.32 12.18L17.16 14L17.16 10.35L23.43 6.73A0.42 0.42 0 0 1 23.48 6.94L23.48 21.06A0.42 0.42 0 0 1 23.27 21.42L20.53 23A0.42 0.42 0 0 1 20.32 23.06z" />
		<path fill="#ffe6b0" d="M14 12.18L10.84 10.35L14 8.53L17.16 10.35z" />
		<path fill="#ffc34d" d="M10.84 10.35L14 12.18L14 15.76A0.42 0.42 0 0 1 13.79 15.7L10.84 14z" />
		<path fill="#e0981a" d="M17.16 10.35L17.16 14L14.21 15.7A0.42 0.42 0 0 1 14 15.76L14 12.18z" />
	</svg>
);

export const Button = ( { kind = 'plain', icon, busy, children, href, small, className, label, iconEnd, ...rest } ) => {
	const props = {
		className: cx( 'mantrio-btn', 'is-' + kind, small && 'is-small', ! children && 'is-icon', className ),
		...( label ? { 'aria-label': label, title: label } : {} ),
		...rest,
	};
	const inner = (
		<>
			{ busy ? <Spinner size={ small ? 15 : 17 } /> : icon && <Icon name={ icon } size={ small ? 15 : 17 } /> }
			{ children && <span>{ children }</span> }
			{ iconEnd && <Icon name={ iconEnd } size={ 16 } /> }
		</>
	);
	return href ? <a href={ href } { ...props }>{ inner }</a> : <button type="button" { ...props } disabled={ rest.disabled || busy }>{ inner }</button>;
};

export const Notice = ( { kind = 'info', children, action, onClose } ) => (
	<div className={ cx( 'mantrio-notice', 'is-' + kind ) } role={ kind === 'error' ? 'alert' : 'status' }>
		<Icon name={ kind === 'error' || kind === 'warning' ? 'triangle-alert' : kind === 'success' ? 'check' : 'info' } />
		<div className="mantrio-notice__text">{ children }</div>
		{ action }
		{ onClose && <Button small icon="x" kind="ghost" label={ __( 'Close', 'mantrabrain-starter-sites' ) } onClick={ onClose } /> }
	</div>
);

export const Empty = ( { icon, title, children, action } ) => (
	<div className="mantrio-empty">
		<i><Icon name={ icon } size={ 24 } /></i>
		<h2>{ title }</h2>
		<p>{ children }</p>
		{ action }
	</div>
);

/* A surface with a title: what belongs together stands on one. */
export const Card = ( { title, help, action, children, className } ) => (
	<section className={ cx( 'mantrio-panel', className ) }>
		{ title && <header><div><h2>{ title }</h2>{ help && <p>{ help }</p> }</div>{ action }</header> }
		{ children }
	</section>
);

export const Badge = ( { kind = 'plain', children } ) => <span className={ 'mantrio-badge is-' + kind }>{ children }</span>;

/* Form fields. */
export const Field = ( { label, help, error, children, inline } ) => {
	const id = useId();
	return (
		<div className={ cx( 'mantrio-field', inline && 'is-inline', error && 'has-error' ) }>
			<label htmlFor={ id }>{ label }</label>
			{ children( { id, 'aria-describedby': help || error ? id + 'h' : undefined, 'aria-invalid': error ? true : undefined } ) }
			{ ( error || help ) && <p id={ id + 'h' } className={ error ? 'mantrio-field__error' : 'mantrio-field__help' }>{ error || help }</p> }
		</div>
	);
};

export const Text = ( { label, help, error, value, onChange, long, rows = 3, ...rest } ) => (
	<Field label={ label } help={ help } error={ error }>
		{ ( a ) => long
			? <textarea { ...a } { ...rest } rows={ rows } value={ value } onChange={ ( e ) => onChange( e.target.value ) } />
			: <input type="text" { ...a } { ...rest } value={ value } onChange={ ( e ) => onChange( e.target.value ) } /> }
	</Field>
);

export const Select = ( { label, help, error, value, onChange, options, ...rest } ) => (
	<Field label={ label } help={ help } error={ error }>
		{ ( a ) => (
			<select { ...a } { ...rest } value={ value } onChange={ ( e ) => onChange( e.target.value ) }>
				{ options.map( ( [ v, name ] ) => <option key={ v } value={ v }>{ name }</option> ) }
			</select>
		) }
	</Field>
);

export const Toggle = ( { label, help, checked, onChange, disabled } ) => {
	const id = useId();
	return (
		<div className={ cx( 'mantrio-toggle', disabled && 'is-disabled' ) }>
			<input type="checkbox" role="switch" id={ id } checked={ !! checked } disabled={ disabled } onChange={ ( e ) => onChange( e.target.checked ) } aria-describedby={ help ? id + 'h' : undefined } />
			<div>
				<label htmlFor={ id }>{ label }</label>
				{ help && <p id={ id + 'h' }>{ help }</p> }
			</div>
		</div>
	);
};

/* One of a few: looks like a row of buttons, works like radio buttons. */
export const Choice = ( { label, value, onChange, options, hideLabel, help } ) => {
	const name = useId();
	return (
		<div className="mantrio-choice" role="radiogroup" aria-labelledby={ name + 'l' }>
			<span id={ name + 'l' } className={ hideLabel ? 'screen-reader-text' : 'mantrio-choice__label' }>{ label }</span>
			<div>
				{ options.map( ( [ v, text, icon ] ) => (
					<label key={ v } className={ value === v ? 'is-on' : '' } title={ icon ? text : undefined }>
						<input type="radio" name={ name } value={ v } checked={ value === v } onChange={ () => onChange( v ) } />
						{ icon ? <><Icon name={ icon } size={ 16 } /><span className="screen-reader-text">{ text }</span></> : text }
					</label>
				) ) }
			</div>
			{ help && <p className="mantrio-field__help">{ help }</p> }
		</div>
	);
};

export const Range = ( { label, value, onChange, min, max, step = 1, unit = '' } ) => (
	<Field label={ label }>
		{ ( a ) => (
			<div className="mantrio-range">
				<input type="range" { ...a } min={ min } max={ max } step={ step } value={ value } onChange={ ( e ) => onChange( Number( e.target.value ) ) } />
				<output>{ value }{ unit }</output>
			</div>
		) }
	</Field>
);

/* Dialog on the native element: focus, Escape and the backdrop come from the browser. */
export const Dialog = ( { title, onClose, children, footer, wide, className, locked } ) => {
	const ref = useRef();
	const id = useId();
	useEffect( () => {
		const back = document.activeElement;
		ref.current.showModal();
		// The browser takes the first button, which is Close. The title says more, and shows no ring.
		if ( document.activeElement?.closest( '.mantrio-dialog__box>header' ) ) {
			ref.current.querySelector( 'h2' ).focus();
		}
		return () => back && back.isConnected && back.focus && back.focus();
	}, [] );
	return createPortal(
		<dialog
			ref={ ref }
			className={ cx( 'mantrio-app mantrio-dialog', wide && 'is-wide', className ) }
			data-theme={ document.getElementById( 'mantrio' )?.dataset.theme }
			aria-labelledby={ id }
			onCancel={ ( e ) => {
				// React passes on what happens in a dialog that was opened from this one.
				if ( e.target !== ref.current ) {
					return;
				}
				e.preventDefault();
				! locked && onClose();
			} }
			onMouseDown={ ( e ) => e.target === ref.current && ! locked && onClose() }
		>
			<div className="mantrio-dialog__box">
				<header>
					<h2 id={ id } tabIndex="-1">{ title }</h2>
					{ ! locked && <Button kind="ghost" icon="x" label={ __( 'Close', 'mantrabrain-starter-sites' ) } onClick={ onClose } /> }
				</header>
				<div className="mantrio-dialog__body">{ children }</div>
				{ footer && <footer>{ footer }</footer> }
			</div>
		</dialog>,
		document.body
	);
};

export const Confirm = ( { title, children, yes, danger, disabled, onYes, onClose } ) => {
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	return (
		<Dialog
			title={ title }
			onClose={ onClose }
			className="is-confirm"
			footer={ <>
				<Button onClick={ onClose }>{ __( 'Cancel', 'mantrabrain-starter-sites' ) }</Button>
				<Button
					kind={ danger ? 'danger' : 'primary' }
					busy={ busy }
					disabled={ disabled }
					onClick={ async () => {
						setBusy( true );
						try {
							await onYes();
							onClose();
						} catch ( e ) {
							setError( e.message );
							setBusy( false );
						}
					} }
				>{ yes }</Button>
			</> }
		>
			{ children }
			{ error && <Notice kind="error">{ error }</Notice> }
		</Dialog>
	);
};

/* Short messages in the corner, with one action such as Undo. */
let push = () => {};
let drop = () => {};
/* An "Undo" that is offered belongs to the last step. After the next one it would take back something else. */
export const dropToasts = ( about ) => drop( about );
export const toast = ( text, options = {} ) => push( { text, id: Math.random(), ...options } );
export const Toasts = () => {
	const [ list, set ] = useState( [] );
	push = ( item ) => {
		// News on the same matter takes the place of the old one.
		set( ( l ) => [ ...l.filter( ( x ) => ! item.about || x.about !== item.about ).slice( -2 ), item ] );
		setTimeout( () => set( ( l ) => l.filter( ( x ) => x.id !== item.id ) ), item.action ? 9000 : 5000 );
	};
	drop = ( about ) => set( ( l ) => ( l.some( ( x ) => x.about === about ) ? l.filter( ( x ) => x.about !== about ) : l ) );
	return createPortal(
		<div className="mantrio-app mantrio-toasts" aria-live="polite" data-theme={ document.getElementById( 'mantrio' )?.dataset.theme }>
			{ list.map( ( item ) => (
				<div key={ item.id } className={ cx( 'mantrio-toast', item.kind && 'is-' + item.kind ) }>
					<span>{ item.text }</span>
					{ item.action && <button type="button" onClick={ () => {
						item.action.run();
						set( ( l ) => l.filter( ( x ) => x.id !== item.id ) );
					} }>{ item.action.label }</button> }
				</div>
			) ) }
		</div>,
		document.body
	);
};

/* Menu behind three dots. */
const menuKeys = ( e, box, close ) => {
	const all = [ ...box.querySelectorAll( '[role=menuitem]' ) ];
	const at = all.indexOf( document.activeElement );
	if ( e.key === 'Escape' && close ) {
		e.stopPropagation();
		e.preventDefault();
		close();
	} else if ( [ 'ArrowDown', 'ArrowUp', 'Home', 'End' ].includes( e.key ) ) {
		e.preventDefault();
		all[ { ArrowDown: ( at + 1 ) % all.length, ArrowUp: ( at + all.length - 1 ) % all.length, Home: 0, End: all.length - 1 }[ e.key ] ]?.focus();
	}
};
const MenuItem = ( { item, close } ) => {
	const props = { role: 'menuitem', className: item.danger ? 'is-danger' : '', onClick: () => {
		close();
		item.run && item.run();
	} };
	const inner = <><Icon name={ item.icon } size={ 16 } /><span>{ item.label }</span>{ item.keys && <kbd>{ item.keys }</kbd> }</>;
	return item.href ? <a { ...props } href={ item.href } target={ item.blank ? '_blank' : undefined } rel="noreferrer">{ inner }</a> : <button type="button" { ...props }>{ inner }</button>;
};

/* The menu of the right mouse button. groups: [ title, items ]. */
export const PointMenu = ( { x, y, groups, onClose } ) => {
	const ref = useRef();
	const [ at, setAt ] = useState( { left: x, top: y } );
	useEffect( () => {
		const back = document.activeElement;
		const { offsetWidth: w, offsetHeight: h } = ref.current;
		setAt( { left: Math.max( 8, Math.min( x, window.innerWidth - w - 8 ) ), top: Math.max( 8, Math.min( y, window.innerHeight - h - 8 ) ) } );
		ref.current.querySelector( '[role=menuitem]' )?.focus( { preventScroll: true } );
		const off = ( e ) => ( ! e.target.closest || ! ref.current?.contains( e.target ) ) && onClose();
		// A click into the page takes the focus out of this window.
		const away = () => setTimeout( () => document.activeElement?.tagName === 'IFRAME' && onClose() );
		document.addEventListener( 'pointerdown', off );
		window.addEventListener( 'blur', away );
		window.addEventListener( 'resize', onClose );
		return () => {
			document.removeEventListener( 'pointerdown', off );
			window.removeEventListener( 'blur', away );
			window.removeEventListener( 'resize', onClose );
			back?.isConnected && back.tagName !== 'IFRAME' && back.focus?.();
		};
	}, [] );
	return createPortal(
		<div className="mantrio-app mantrio-menu is-point" data-theme={ document.getElementById( 'mantrio' )?.dataset.theme } style={ at } ref={ ref } onKeyDown={ ( e ) => {
			e.key === 'Tab' && onClose();
			menuKeys( e, ref.current, onClose );
		} } onContextMenu={ ( e ) => e.preventDefault() }>
			<div role="menu">{ groups.filter( ( [ , items ] ) => items.length ).map( ( [ title, items ] ) => <div role="group" aria-label={ title } key={ title }><small aria-hidden="true">{ title }</small>{ items.map( ( item ) => <MenuItem key={ item.label } item={ item } close={ onClose } /> ) }</div> ) }</div>
		</div>,
		document.body
	);
};

export const Menu = ( { label, items, icon = 'ellipsis' } ) => {
	const [ open, setOpen ] = useState( false );
	const ref = useRef();
	useEffect( () => {
		if ( ! open ) {
			return;
		}
		const off = ( e ) => ! ref.current.contains( e.target ) && setOpen( false );
		// It opens to where there is room: in the window, and in the panel it scrolls with.
		const list = ref.current.querySelector( '[role=menu]' );
		const at = ref.current.getBoundingClientRect();
		let [ from, to ] = [ 0, window.innerHeight ];
		for ( let box = ref.current.parentElement; box; box = box.parentElement ) {
			if ( /auto|scroll|hidden/.test( getComputedStyle( box ).overflowY ) ) {
				const edge = box.getBoundingClientRect();
				from = Math.max( from, edge.top );
				to = Math.min( to, edge.bottom );
			}
		}
		const [ above, below ] = [ at.top - from - 10, to - at.bottom - 10 ];
		if ( list.offsetHeight > below ) {
			const up = above > below;
			up && Object.assign( list.style, { insetBlockStart: 'auto', insetBlockEnd: 'calc(100% + 4px)' } );
			Object.assign( list.style, { maxHeight: Math.max( 120, up ? above : below ) + 'px', overflowY: 'auto' } );
		}
		document.addEventListener( 'pointerdown', off );
		list.querySelector( '[role=menuitem]' )?.focus( { preventScroll: true } );
		return () => document.removeEventListener( 'pointerdown', off );
	}, [ open ] );
	const keys = ( e ) => menuKeys( e, ref.current, open && ( () => {
		setOpen( false );
		ref.current.querySelector( 'button' ).focus();
	} ) );
	// The entry that was pressed is gone. Without this, the next key would start at the top of the page.
	const back = () => setTimeout( () => document.activeElement === document.body && ref.current?.querySelector( 'button' )?.focus(), 60 );
	return (
		<div className="mantrio-menu" ref={ ref } onKeyDown={ keys }>
			<Button kind="ghost" icon={ icon } label={ label } aria-haspopup="menu" aria-expanded={ open } onClick={ () => setOpen( ! open ) } />
			{ open && (
				<div role="menu">
					{ items.filter( Boolean ).map( ( { keys: hidden, ...item } ) => <MenuItem key={ item.label } item={ item } close={ () => {
						setOpen( false );
						back();
					} } /> ) }
				</div>
			) }
		</div>
	);
};

/* A real page, small: the preview itself in a scaled frame, loaded when it comes into view. */
export const Mini = ( { src, title, width = 1280 } ) => {
	const ref = useRef();
	const [ seen, setSeen ] = useState( false );
	const [ scale, setScale ] = useState( 0.25 );
	const [ ready, setReady ] = useState( false );
	useEffect( () => {
		const size = new ResizeObserver( () => ref.current && setScale( ref.current.offsetWidth / width ) );
		size.observe( ref.current );
		const view = new IntersectionObserver( ( [ e ] ) => {
			if ( e.isIntersecting ) {
				setSeen( true );
				view.disconnect();
			}
		}, { rootMargin: '200px' } );
		view.observe( ref.current );
		return () => {
			size.disconnect();
			view.disconnect();
		};
	}, [] );
	return (
		<div className={ cx( 'mantrio-mini', ready && 'is-ready' ) } ref={ ref }>
			{ seen && <iframe src={ src } title={ title } tabIndex="-1" aria-hidden="true" loading="lazy" style={ { width, height: 100 / scale + '%', transform: `scale(${ scale })` } } onLoad={ () => setReady( true ) } /> }
		</div>
	);
};

/* Photos of the plugin and of the media library. */
export const photoCache = {};
export const usePhoto = ( value ) => {
	const [ , set ] = useState( 0 );
	const own = typeof value === 'number' && value > 0;
	useEffect( () => {
		if ( own && ! photoCache[ value ] && window.wp.media ) {
			const item = window.wp.media.attachment( value );
			item.fetch().then( () => {
				const s = item.get( 'sizes' ) || {};
				photoCache[ value ] = ( s.medium || s.full || {} ).url || item.get( 'url' );
				set( ( n ) => n + 1 );
			} );
		}
	}, [ value ] );
	return own ? photoCache[ value ] : photoByName[ value ]?.url;
};

/* Several photos of the media library in one go. */
export const pickMany = ( now, done ) => {
	const frame = window.wp.media( { title: __( 'Choose photos', 'mantrabrain-starter-sites' ), library: { type: 'image' }, multiple: 'add', button: { text: __( 'Use these photos', 'mantrabrain-starter-sites' ) } } );
	frame.on( 'open', () => frame.state().get( 'selection' ).add( now.map( ( id ) => {
		const one = window.wp.media.attachment( id );
		one.fetch();
		return one;
	} ) ) );
	frame.on( 'select', () => done( frame.state().get( 'selection' ).map( ( one ) => {
		const file = one.toJSON();
		photoCache[ file.id ] = ( file.sizes?.medium || file.sizes?.full || file ).url;
		return file.id;
	} ) ) );
	frame.open();
};

export const pickFromLibrary = ( onPick ) => {
	const frame = window.wp.media( { title: __( 'Choose a photo', 'mantrabrain-starter-sites' ), library: { type: 'image' }, multiple: false, button: { text: __( 'Use this photo', 'mantrabrain-starter-sites' ) } } );
	frame.on( 'select', () => {
		const item = frame.state().get( 'selection' ).first().toJSON();
		photoCache[ item.id ] = ( item.sizes?.medium || item.sizes?.full || item ).url;
		onPick( item.id );
	} );
	frame.open();
};

/* Free photos of the web. Nothing is sent before somebody searches; the chosen one is copied into the media library. */
const WebPhotos = ( { first, onPick, onClose } ) => {
	const [ words, setWords ] = useState( first );
	const [ found, setFound ] = useState( null );
	const [ state, setState ] = useState( { busy: '' } );
	const turn = useRef( 0 );
	const grid = useRef();
	const input = useRef();

	const search = async ( text, page = 1 ) => {
		if ( ! text.trim() ) {
			input.current?.focus();
			return;
		}
		const mine = ++turn.current;
		setState( { busy: page > 1 ? 'more' : 'search' } );
		try {
			const data = await api( 'GET', `/photos?words=${ encodeURIComponent( text.trim() ) }&page=${ page }` );
			if ( mine !== turn.current ) {
				return;
			}
			const had = page > 1 ? found.photos : [];
			const fresh = data.photos.filter( ( p ) => ! had.some( ( h ) => h.id === p.id ) );
			setFound( { ...data, words: text.trim(), page, photos: [ ...had, ...fresh ] } );
			setState( { busy: '' } );
			if ( page > 1 && fresh.length ) {
				setTimeout( () => grid.current?.querySelectorAll( 'button' )[ had.length ]?.focus() );
			}
		} catch ( e ) {
			if ( mine === turn.current ) {
				setState( { busy: '', error: e.message } );
			}
		}
	};
	const take = async ( photo ) => {
		const mine = ++turn.current;
		setState( { busy: photo.id } );
		try {
			const data = await api( 'POST', '/photos', { photo: photo.id } );
			// Closed in the meantime: the photo is in the library, but nobody waits for it here.
			if ( mine === turn.current ) {
				photoCache[ data.id ] = data.url;
				onPick( data.id );
				onClose();
			}
		} catch ( e ) {
			if ( mine === turn.current ) {
				setState( { busy: '', error: e.message } );
			}
		}
	};
	useEffect( () => {
		input.current?.focus();
		if ( first ) {
			search( first );
		}
		return () => {
			turn.current = -1;
		};
	}, [] );

	return (
		<>
			<form className="mantrio-pick__top" onSubmit={ ( e ) => {
				e.preventDefault();
				e.stopPropagation();
				search( words );
			} }>
				<input ref={ input } type="search" value={ words } maxLength="80" placeholder={ __( 'For example: bread, garden, office', 'mantrabrain-starter-sites' ) } aria-label={ __( 'Search free photos', 'mantrabrain-starter-sites' ) } onChange={ ( e ) => setWords( e.target.value ) } />
				<Button kind="primary" type="submit" icon="search" busy={ state.busy === 'search' }>{ __( 'Search', 'mantrabrain-starter-sites' ) }</Button>
			</form>
			<p className="mantrio-muted">{ __( 'Free photos of the WordPress Photo Directory, for any use. Your site sends the words there, and your browser loads the small pictures from there. English words find the most.', 'mantrabrain-starter-sites' ) }</p>
			{ state.error && <Notice kind="error">{ state.error }</Notice> }
			<p className="screen-reader-text" role="status">{ state.busy === 'search' ? __( 'Searching', 'mantrabrain-starter-sites' ) : found ? sprintf( /* translators: %d: number */ _n( '%d photo found', '%d photos found', found.total, 'mantrabrain-starter-sites' ), found.total ) : '' }</p>
			{ found && state.busy !== 'search' && ( found.photos.length ? <>
				<div className="mantrio-pick is-web" ref={ grid }>
					{ found.photos.map( ( p ) => (
						<figure key={ p.id }>
							<button type="button" disabled={ !! state.busy } aria-busy={ state.busy === p.id } onClick={ () => take( p ) }>
								<img src={ p.thumb } alt={ p.alt } loading="lazy" referrerPolicy="no-referrer" />
								{ state.busy === p.id && <Spinner size={ 26 } /> }
							</button>
							<figcaption><a href={ p.page } target="_blank" rel="noreferrer" title={ __( 'Look at it in the directory', 'mantrabrain-starter-sites' ) }>{ p.by || 'WordPress.org' }</a><span>CC0</span></figcaption>
						</figure>
					) ) }
				</div>
				<div className="mantrio-pick__foot">
					{ found.more && <Button busy={ state.busy === 'more' } disabled={ !! state.busy } onClick={ () => search( found.words, found.page + 1 ) }>{ __( 'More photos', 'mantrabrain-starter-sites' ) }</Button> }
					<p className="mantrio-muted">{ __( 'The photo you choose is copied into your media library. Do not show people in such a photo as your team or your customers.', 'mantrabrain-starter-sites' ) }</p>
				</div>
			</> : <p>{ sprintf( /* translators: %s: words of a search */ __( 'Nothing for "%s". Try one English word for a thing, such as "bread" instead of "bakery owner". Faces are not in this directory; for your team and your work, photos of your own are best.', 'mantrabrain-starter-sites' ), found.words ) }</p> ) }
		</>
	);
};

export const PhotoPicker = ( { value, onPick, onClose } ) => {
	const [ find, setFind ] = useState( '' );
	const [ web, setWeb ] = useState( false );
	const list = boot.photos.filter( ( p ) => ! find || ( p.name + ' ' + p.alt ).toLowerCase().includes( find.toLowerCase() ) );
	return (
		<Dialog title={ __( 'Change the photo', 'mantrabrain-starter-sites' ) } onClose={ onClose } wide>
			<div className="mantrio-pick__top">
				{ boot.can.upload && <Button kind="primary" icon="upload" onClick={ () => {
					onClose();
					pickFromLibrary( onPick );
				} }>{ __( 'Your own photo', 'mantrabrain-starter-sites' ) }</Button> }
				{ ! web && <input type="search" value={ find } placeholder={ __( 'Search these photos', 'mantrabrain-starter-sites' ) } aria-label={ __( 'Search these photos', 'mantrabrain-starter-sites' ) } onChange={ ( e ) => setFind( e.target.value ) } /> }
				<Button icon="x" onClick={ () => {
					onPick( '' );
					onClose();
				} }>{ __( 'No photo', 'mantrabrain-starter-sites' ) }</Button>
			</div>
			{ boot.can.upload && <Choice hideLabel label={ __( 'Which photos', 'mantrabrain-starter-sites' ) } value={ web } onChange={ setWeb } options={ [ [ false, __( 'Included photos', 'mantrabrain-starter-sites' ) ], [ true, __( 'More free photos', 'mantrabrain-starter-sites' ) ] ] } /> }
			{ web ? <WebPhotos first={ find.trim() } onPick={ onPick } onClose={ onClose } /> : <>
			<div className="mantrio-pick">
				{ list.map( ( p ) => (
					<button type="button" key={ p.name } className={ value === p.name ? 'is-on' : '' } aria-pressed={ value === p.name } onClick={ () => {
						onPick( p.name );
						onClose();
					} }>
						<img src={ p.url } alt={ p.alt } loading="lazy" />
					</button>
				) ) }
			</div>
			{ ! list.length && <p>{ __( 'No photo with this word. Your own photo is always better.', 'mantrabrain-starter-sites' ) }</p> }
			{ ! list.length && boot.can.upload && <p><Button icon="search" onClick={ () => setWeb( true ) }>{ sprintf( /* translators: %s: words of a search */ __( 'Search more free photos for "%s"', 'mantrabrain-starter-sites' ), find.trim() ) }</Button></p> }
			</> }
		</Dialog>
	);
};

export { cx, useKey };
