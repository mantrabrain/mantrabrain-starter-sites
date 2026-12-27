/* Design of a section, of a part, and of the whole website: a few choices first, exact values folded below them.
   A document only keeps what was changed; the dot shows it, and the arrow next to it goes back to the standard. */
import { useState, useId, createContext, useContext, useRef, useEffect } from '@wordpress/element';
import { __, _n, sprintf, boot, api, sectionBySlug } from './core.js';
import { Button, Icon, Notice, Text, Toggle, Choice, Dialog, Confirm, PhotoPicker, usePhoto, toast } from './ui.jsx';
import { spansOf, withSpans } from './pieces.jsx';
import { WhenFields } from './when.jsx';
import { hexOf, veilOf, groundsOf, readable, readableAs } from './colors.js';

/* Which screen is changed right now, and what the fields need to know of the website. */
export const Screen = createContext( { device: 'desktop', setDevice: () => {}, styles: {}, design: {} } );
const short = { tablet: 't', mobile: 'm' };

/* Without the names whose value is undefined or empty. */
const lean = ( value ) => Object.fromEntries( Object.entries( value ).filter( ( [ , v ] ) => v !== undefined && ! ( v && typeof v === 'object' && ! Array.isArray( v ) && ! Object.keys( v ).length ) ) );

/* ---- Fields that know their standard ---- */

const Back = ( { label, onClick } ) => <button type="button" className="bk-back" title={ __( 'Back to the standard', 'blocklify-ai' ) } aria-label={ sprintf( /* translators: %s: name of a setting */ __( 'Back to the standard: %s', 'blocklify-ai' ), label ) } onClick={ onClick }><Icon name="rotate-ccw" size={ 13 } /></button>;

/* One setting with its name, the dot, and the way back. */
const Setting = ( { label, own, onBack, id, help, children, group } ) => (
	<div className="bk-setting" role={ group ? 'group' : undefined } aria-label={ group ? label : undefined }>
		<div className="bk-setting__top">{ group ? <span>{ label }</span> : <label htmlFor={ id }>{ label }</label> }{ own && <><i className="bk-dot" /><Back label={ label } onClick={ onBack } /></> }</div>
		{ children }
		{ help && <p className="bk-field__help">{ help }</p> }
	</div>
);

/* A number: slide it, or write it. */
export const Amount = ( { label, value, standard, onChange, min, max, step = 1, unit = 'px', help, own = value !== undefined } ) => {
	const id = useId();
	const [ text, setText ] = useState( null );
	const shown = value ?? standard;
	const put = ( v ) => onChange( Math.max( min, Math.min( max, v ) ) );
	return <Setting label={ label } id={ id } own={ own } onBack={ () => onChange( undefined ) } help={ help }>
		<div className="bk-amount">
			<input type="range" aria-label={ label } tabIndex="-1" min={ min } max={ max } step={ step } value={ shown } onChange={ ( e ) => put( Number( e.target.value ) ) } />
			<span><input id={ id } type="number" min={ min } max={ max } step={ step } value={ text ?? shown } onChange={ ( e ) => {
				setText( e.target.value );
				const v = Number( e.target.value );
				e.target.value !== '' && v >= min && v <= max && onChange( v );
			} } onBlur={ () => {
				text !== null && text !== '' && put( Number( text ) );
				setText( null );
			} } /><small>{ unit }</small></span>
		</div>
	</Setting>;
};

/* One of many. The first choice is the standard. */
export const Pick = ( { label, value, onChange, options, help } ) => {
	const id = useId();
	return <Setting label={ label } id={ id } own={ value !== undefined } onBack={ () => onChange( undefined ) } help={ help }>
		<select id={ id } value={ value ?? '' } onChange={ ( e ) => onChange( e.target.value === '' ? undefined : e.target.value ) }>
			{ options.map( ( [ v, name ] ) => <option key={ v } value={ v }>{ name }</option> ) }
		</select>
	</Setting>;
};

/* Settings that most people never need. What was opened stays open while the studio is open. */
const opened = {};
export const Fold = ( { title, count = 0, name, start = false, children } ) => {
	const [ open, setOpen ] = useState( opened[ name || title ] ?? start );
	return <details className="bk-fold" open={ open } onToggle={ ( e ) => {
		opened[ name || title ] = e.currentTarget.open;
		setOpen( e.currentTarget.open );
	} }>
		<summary><Icon name="chevron-right" size={ 15 } /><span>{ title }</span>{ count > 0 && <em><i className="bk-dot" />{ sprintf( /* translators: %d: number of settings */ _n( '%d changed', '%d changed', count, 'blocklify-ai' ), count ) }</em> }</summary>
		{ open && <div>{ children }</div> }
	</details>;
};

export const roles = [ [ 'primary', __( 'Buttons', 'blocklify-ai' ) ], [ 'on-primary', __( 'Text on buttons', 'blocklify-ai' ) ], [ 'ink', __( 'Titles', 'blocklify-ai' ) ], [ 'text', __( 'Text', 'blocklify-ai' ) ], [ 'base', __( 'Background', 'blocklify-ai' ) ], [ 'soft', __( 'Soft background', 'blocklify-ai' ) ], [ 'line', __( 'Lines', 'blocklify-ai' ) ], [ 'dark', __( 'Dark background', 'blocklify-ai' ) ] ];

/* The colours of the website first: they change with the look. Any other colour stays as it is. */
const ColorPick = ( { label, value, onChange, onBack, first } ) => {
	const { styles } = useContext( Screen );
	const any = /^#/.test( value || '' );
	const list = [ ...( first || [] ), ...roles.filter( ( [ id ] ) => id !== 'on-primary' ).map( ( [ id, name ] ) => [ id, name, hexOf( id, styles ) ] ), ...( styles.palette || [] ).map( ( c ) => [ c.id, c.name || c.color, c.color ] ) ]
		// Titles and the dark background often have the same colour.
		.filter( ( [ id, , color ], i, rows ) => id === value || ! rows.some( ( r, n ) => r[ 2 ] === color && ( r[ 0 ] === value || n < i ) ) );
	return <Setting group label={ label } own={ !! onBack && !! value } onBack={ onBack }>
		<div className="bk-swatches">
			{ list.map( ( [ id, name, color ] ) => <button key={ id } type="button" title={ name } aria-label={ name } aria-pressed={ value === id } style={ { background: color } } onClick={ () => onChange( id ) } /> ) }
			<label className={ any ? 'is-on' : '' } title={ __( 'Another colour', 'blocklify-ai' ) } style={ any ? { background: value } : undefined }>{ ! any && <Icon name="plus" size={ 15 } /> }<input type="color" aria-label={ sprintf( /* translators: %s: name of a setting */ __( 'Another colour: %s', 'blocklify-ai' ), label ) } value={ hexOf( value, styles ) || '#888888' } onChange={ ( e ) => onChange( e.target.value, true ) } /></label>
		</div>
	</Setting>;
};

/* The place of a photo that stays in view when it is cut: click it, or move it with the arrow keys. */
const FocusPoint = ( { photo, x, y, onChange } ) => {
	const url = usePhoto( photo );
	const box = useRef();
	const at = ( e ) => {
		const r = box.current.getBoundingClientRect();
		const cut = ( v ) => Math.round( Math.max( 0, Math.min( 1, v ) ) * 100 );
		onChange( cut( ( e.clientX - r.left ) / r.width ), cut( ( e.clientY - r.top ) / r.height ) );
	};
	return url ? <Setting group label={ __( 'What should stay in view', 'blocklify-ai' ) } own={ x !== 50 || y !== 50 } onBack={ () => onChange( 50, 50 ) }>
		<button type="button" className="bk-focus" ref={ box } aria-label={ sprintf( /* translators: 1, 2: numbers from 0 to 100 */ __( 'Point in the photo: %1$d%% from the left, %2$d%% from the top. Move it with the arrow keys.', 'blocklify-ai' ), x, y ) } onPointerDown={ ( e ) => {
			e.currentTarget.setPointerCapture( e.pointerId );
			at( e );
		} } onPointerMove={ ( e ) => e.buttons === 1 && at( e ) } onKeyDown={ ( e ) => {
			const by = { ArrowLeft: [ -5, 0 ], ArrowRight: [ 5, 0 ], ArrowUp: [ 0, -5 ], ArrowDown: [ 0, 5 ] }[ e.key ];
			if ( by && ! e.altKey ) {
				e.preventDefault();
				onChange( Math.max( 0, Math.min( 100, x + by[ 0 ] ) ), Math.max( 0, Math.min( 100, y + by[ 1 ] ) ) );
			}
		} }><img src={ url } alt="" draggable="false" /><i style={ { left: x + '%', top: y + '%' } } /></button>
	</Setting> : null;
};

/* ---- Section ---- */

const Tones = ( { value, onChange, label } ) => {
	const { styles } = useContext( Screen );
	const c = styles.colors;
	return <fieldset className="bk-tones"><legend>{ label }</legend>
		<div>{ [ [ 'light', __( 'Light', 'blocklify-ai' ), c.base, c.ink ], [ 'soft', __( 'Soft', 'blocklify-ai' ), c.soft, c.ink ], [ 'dark', __( 'Dark', 'blocklify-ai' ), c.dark, '#fff' ], [ 'brand', __( 'Accent', 'blocklify-ai' ), c.primary, c[ 'on-primary' ] ] ].map( ( [ id, name, ground, ink ] ) => (
			<label key={ id }><input type="radio" name="bk-tone" checked={ value === id } onChange={ () => onChange( id ) } /><b style={ { background: ground, color: ink } }>Aa</b><span>{ name }</span></label>
		) ) }</div>
	</fieldset>;
};

const Background = ( { design: d, set, traits, content } ) => {
	const { styles } = useContext( Screen );
	const [ photo, setPhoto ] = useState( false );
	// A section that stands on a photo of its content always has one.
	const bg = traits.photo && d.bg?.kind !== 'photo' ? { kind: 'photo', photo: '', x: 50, y: 50 } : d.bg;
	const url = usePhoto( bg?.photo );
	const kind = bg?.kind || 'plain';
	const starts = { plain: undefined, color: { kind: 'color', color: 'soft' }, gradient: { kind: 'gradient', from: 'dark', to: 'primary', angle: 135 }, photo: { kind: 'photo', photo: '', x: 50, y: 50 } };
	const put = ( part, key ) => set( { bg: lean( { ...bg, ...part } ) }, key );
	const here = { ...d, bg };
	const low = bg && readable( groundsOf( here, styles ), styles ) < 4.5;
	const enough = low && kind === 'photo' && [ 10, 20, 30, 40, 50, 60, 70, 80, 90 ].find( ( v ) => readable( groundsOf( here, styles, v ), styles ) >= 4.5 );
	return <>
		{ ! traits.photo && <Choice label={ __( 'Background', 'blocklify-ai' ) } value={ kind } onChange={ ( v ) => {
			set( { bg: starts[ v ] } );
			v === 'photo' && setPhoto( true );
		} } options={ [ [ 'plain', __( 'Plain', 'blocklify-ai' ) ], [ 'color', __( 'Colour', 'blocklify-ai' ) ], [ 'gradient', __( 'Gradient', 'blocklify-ai' ) ], [ 'photo', __( 'Photo', 'blocklify-ai' ) ] ] } /> }
		{ [ 'plain', 'photo' ].includes( kind ) && <Tones label={ kind === 'photo' ? __( 'Colour over the photo', 'blocklify-ai' ) : __( 'Tone', 'blocklify-ai' ) } value={ d.tone } onChange={ ( v ) => set( { tone: v } ) } /> }
		{ kind === 'color' && <ColorPick label={ __( 'Colour', 'blocklify-ai' ) } value={ bg.color } onChange={ ( v, live ) => put( { color: v }, live && 'bg' ) } /> }
		{ kind === 'gradient' && <>
			<ColorPick label={ __( 'From', 'blocklify-ai' ) } value={ bg.from } onChange={ ( v, live ) => put( { from: v }, live && 'from' ) } />
			<ColorPick label={ __( 'To', 'blocklify-ai' ) } value={ bg.to } onChange={ ( v, live ) => put( { to: v }, live && 'to' ) } />
			<Choice label={ __( 'Direction', 'blocklify-ai' ) } value={ bg.angle } onChange={ ( v ) => put( { angle: v } ) } options={ [ [ 90, __( 'To the right', 'blocklify-ai' ), 'arrow-right' ], [ 135, __( 'Down to the right', 'blocklify-ai' ), 'arrow-down-right' ], [ 180, __( 'Down', 'blocklify-ai' ), 'arrow-down' ], [ 45, __( 'Up to the right', 'blocklify-ai' ), 'arrow-up-right' ] ] } />
		</> }
		{ kind === 'photo' && <>
			{ ! traits.photo && <div className="bk-field"><span className="bk-field__label">{ __( 'Photo', 'blocklify-ai' ) }</span><button type="button" className="bk-photo" onClick={ () => setPhoto( true ) }>{ url ? <img src={ url } alt="" /> : <Icon name="image" size={ 22 } /> }<span>{ bg.photo ? __( 'Change photo', 'blocklify-ai' ) : __( 'Add a photo', 'blocklify-ai' ) }</span></button></div> }
			<Amount label={ __( 'Strength of the colour', 'blocklify-ai' ) } value={ bg.veil } standard={ veilOf( { ...d, bg: null } ) } min={ 0 } max={ 90 } step={ 10 } unit="%" onChange={ ( v ) => put( { veil: v === undefined ? undefined : Math.round( v / 10 ) * 10 }, 'veil' ) } />
			<FocusPoint photo={ traits.photo ? content : bg.photo } x={ bg.x } y={ bg.y } onChange={ ( x, y ) => put( { x, y }, 'focus' ) } />
		</> }
		{ low && <Notice kind="warning" action={ enough ? <Button small onClick={ () => put( { veil: enough } ) }>{ __( 'Fix it', 'blocklify-ai' ) }</Button> : null }>{ kind === 'photo' ? __( 'Where the photo is light or dark, texts may be hard to read. Make the colour over it stronger.', 'blocklify-ai' ) : __( 'No text colour can be read well on all of this. Choose two colours that are closer to each other.', 'blocklify-ai' ) }</Notice> }
		{ photo && <PhotoPicker value={ bg?.photo } onClose={ () => setPhoto( false ) } onPick={ ( v ) => set( { bg: { kind: 'photo', x: 50, y: 50, ...( bg?.kind === 'photo' ? bg : {} ), photo: v } } ) } /> }
	</>;
};

const spaces = { small: 64, normal: 104, large: 152 };
const site = { compact: 72, normal: 104, airy: 136 };
const pageWidths = { narrow: 760, wide: 1360 };

/* A clear sign of which screen is changed, and the way back. */
const ScreenSign = ( { children } ) => {
	const { device, setDevice } = useContext( Screen );
	return device === 'desktop' ? null : <div className="bk-screen" role="status">
		<Icon name={ device === 'tablet' ? 'tablet' : 'smartphone' } size={ 18 } />
		<div><strong>{ device === 'tablet' ? __( 'Only on tablets', 'blocklify-ai' ) : __( 'Only on phones', 'blocklify-ai' ) }</strong><p>{ children }</p></div>
		<Button small onClick={ () => setDevice( 'desktop' ) }>{ __( 'All screens', 'blocklify-ai' ) }</Button>
	</div>;
};
const OtherScreens = ( { t, m } ) => {
	const { setDevice } = useContext( Screen );
	return <div className="bk-others"><p>{ __( 'Something should be different on a small screen? Look at it there, and change it there.', 'blocklify-ai' ) }</p><div className="bk-row">
		<Button small icon="tablet" onClick={ () => setDevice( 'tablet' ) }>{ __( 'Tablet', 'blocklify-ai' ) }{ t && <i className="bk-dot" /> }</Button>
		<Button small icon="smartphone" onClick={ () => setDevice( 'mobile' ) }>{ __( 'Phone', 'blocklify-ai' ) }{ m && <i className="bk-dot" /> }</Button>
	</div></div>;
};

const slug = ( text ) => text.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase().replace( /[^a-z0-9]+/g, '-' ).replace( /^-/, '' ).slice( 0, 60 );

const AnchorField = ( { value, taken, onChange } ) => {
	const [ text, setText ] = useState( value || '' );
	useEffect( () => setText( value || '' ), [ value ] );
	const clean = text.replace( /-$/, '' );
	const twice = clean && taken.includes( clean );
	return <Text label={ __( 'Name for links', 'blocklify-ai' ) } value={ text } placeholder="prices" onChange={ ( v ) => setText( slug( v ) ) } onBlur={ () => ! twice && clean !== ( value || '' ) && onChange( clean ) } onKeyDown={ ( e ) => e.key === 'Enter' && e.target.blur() } error={ twice ? __( 'Another section of this page has this name.', 'blocklify-ai' ) : '' } help={ clean ? sprintf( /* translators: %s: name such as #prices */ __( 'Buttons can lead straight here: choose %s where you set a link.', 'blocklify-ai' ), '#' + clean ) : __( 'Then buttons can lead straight to this section.', 'blocklify-ai' ) } />;
};

const edges = [ [ '', __( 'Straight', 'blocklify-ai' ) ], [ 'wave', __( 'Wave', 'blocklify-ai' ) ], [ 'curve', __( 'Rounded out', 'blocklify-ai' ) ], [ 'hollow', __( 'Rounded in', 'blocklify-ai' ) ], [ 'slant', __( 'Rising', 'blocklify-ai' ) ], [ 'slope', __( 'Falling', 'blocklify-ai' ) ], [ 'peak', __( 'Peak', 'blocklify-ai' ) ] ];
/* The lower edge is the mirror of the upper one, so what rises above falls below. */
const lower = edges.map( ( [ id, name ] ) => [ id, id === 'slant' ? __( 'Falling', 'blocklify-ai' ) : id === 'slope' ? __( 'Rising', 'blocklify-ai' ) : name ] );
const count = ( d, names ) => names.filter( ( n ) => d[ n ] !== undefined ).length;

/* The Design tab of a section. */
export const SectionDesign = ( { item, doc, edit, draw, rename } ) => {
	const { device, setDevice } = useContext( Screen );
	const section = sectionBySlug[ item.section ];
	const traits = section.traits || {};
	const d = item.design;
	const styles = doc.styles;
	const page = doc.pages.find( ( p ) => p.sections.some( ( s ) => s.id === item.id ) );
	const timer = useRef( 0 );
	const set = ( part, key ) => {
		edit( item.id, ( s ) => {
			s.design = lean( { ...s.design, ...part } );
		}, { sample: item.sample, key: key ? item.id + 'design-' + key : '' } );
		if ( part.hide ) {
			return;
		}
		clearTimeout( timer.current );
		timer.current = setTimeout( () => draw( [ item.id ] ), key ? 90 : 0 );
	};
	const own = short[ device ];
	const small = d[ own ] || {};
	const setSmall = ( part, key ) => set( { [ own ]: lean( { ...small, ...part } ) }, key );
	const base = d.space === 'normal' ? site[ styles.space ] : spaces[ d.space ];
	const cols = d.cols || traits.grid || 0;
	const onScreen = ( value, on ) => Math.round( Math.max( value <= 24 ? value : value * 0.55, value / 1280 * on ) );
	const devices = [ [ 'desktop', __( 'Computer', 'blocklify-ai' ) ], [ 'tablet', __( 'Tablet', 'blocklify-ai' ) ], [ 'mobile', __( 'Phone', 'blocklify-ai' ) ] ];
	const show = ( only ) => <fieldset className="bk-roles"><legend>{ __( 'Show on', 'blocklify-ai' ) }</legend>
		{ boot.visibility ? devices.filter( ( [ id ] ) => ! only || id === only ).map( ( [ id, name ] ) => <label key={ id }><input type="checkbox" checked={ ! d.hide.includes( id ) } onChange={ ( e ) => set( { hide: e.target.checked ? d.hide.filter( ( x ) => x !== id ) : [ ...d.hide, id ] } ) } />{ name }</label> ) : <p className="bk-muted">{ __( 'Showing a section only on some screens needs WordPress 7.0 or newer.', 'blocklify-ai' ) }</p> }
	</fieldset>;
	const width = <Choice label={ __( 'Width', 'blocklify-ai' ) } value={ d.max ? '' : d.width } onChange={ ( v ) => set( { width: v, max: undefined } ) } options={ [ [ 'narrow', __( 'Narrow', 'blocklify-ai' ) ], [ 'normal', __( 'Normal', 'blocklify-ai' ) ], [ 'wide', __( 'Wide', 'blocklify-ai' ) ] ] } />;

	if ( section.frame ) {
		return <><Tones label={ __( 'Background', 'blocklify-ai' ) } value={ d.tone } onChange={ ( v ) => set( { tone: v } ) } />{ section.frame !== 'announce' && width }</>;
	}
	if ( own ) {
		const wide = device === 'tablet' ? 820 : 390;
		return <>
			<ScreenSign>{ __( 'What you change here does not touch the other screens.', 'blocklify-ai' ) }</ScreenSign>
			{ show( device ) }
			{ [ [ 'top', __( 'Space above', 'blocklify-ai' ) ], [ 'bottom', __( 'Space below', 'blocklify-ai' ) ] ].map( ( [ name, label ] ) => <Amount key={ name } label={ label } value={ small[ name ] } standard={ onScreen( d[ name ] ?? base, wide ) } min={ 0 } max={ 240 } onChange={ ( v ) => setSmall( { [ name ]: v }, name ) } /> ) }
			{ traits.grid > 0 && <Pick label={ __( 'Boxes next to each other', 'blocklify-ai' ) } value={ small.cols && String( small.cols ) } onChange={ ( v ) => setSmall( { cols: v && Number( v ) } ) } options={ [ [ '', __( 'As many as fit', 'blocklify-ai' ) ], ...[ 1, 2, 3, 4 ].slice( 0, device === 'mobile' ? 2 : 4 ).map( ( n ) => [ String( n ), n ] ) ] } /> }
			{ device === 'mobile' && traits.split > 0 && <Toggle label={ __( 'Second side first', 'blocklify-ai' ) } help={ __( 'On a phone the two sides stand below each other. This turns their order round.', 'blocklify-ai' ) } checked={ !! small.flip } onChange={ ( v ) => setSmall( { flip: v || undefined } ) } /> }
			<p className="bk-muted">{ __( 'Background, width and all the rest are the same on every screen.', 'blocklify-ai' ) }</p>
		</>;
	}

	const height = d.height && ( { '50vh': '50vh', '75vh': '75vh', '100vh': '100vh' }[ d.height ] || 'own' );
	return <>
		<Background design={ d } set={ set } traits={ traits } content={ item.data.photo } />
		<Choice label={ __( 'Space above and below', 'blocklify-ai' ) } value={ d.top !== undefined || d.bottom !== undefined ? '' : d.space } onChange={ ( v ) => set( { space: v, top: undefined, bottom: undefined } ) } options={ [ [ 'small', __( 'Little', 'blocklify-ai' ) ], [ 'normal', __( 'Normal', 'blocklify-ai' ) ], [ 'large', __( 'Much', 'blocklify-ai' ) ] ] } />
		{ width }
		{ show() }
		<h3>{ __( 'Fine tuning', 'blocklify-ai' ) }</h3>
		<div className="bk-folds">
			<Fold title={ __( 'Space and size', 'blocklify-ai' ) } count={ count( d, [ 'top', 'bottom', 'max', 'height', 'inset', 'corners' ] ) }>
				<Amount label={ __( 'Space above', 'blocklify-ai' ) } value={ d.top } standard={ base } min={ 0 } max={ 400 } onChange={ ( v ) => set( { top: v }, 'top' ) } />
				<Amount label={ __( 'Space below', 'blocklify-ai' ) } value={ d.bottom } standard={ base } min={ 0 } max={ 400 } onChange={ ( v ) => set( { bottom: v }, 'bottom' ) } />
				<Amount label={ __( 'Width of the content', 'blocklify-ai' ) } value={ d.max } standard={ pageWidths[ d.width ] || styles.width } min={ 480 } max={ 2400 } step={ 10 } onChange={ ( v ) => set( { max: v }, 'max' ) } />
				<Pick label={ __( 'Height', 'blocklify-ai' ) } value={ height } onChange={ ( v ) => set( v ? { height: v === 'own' ? '600px' : v } : { height: undefined, at: undefined } ) } options={ [ [ '', __( 'As high as its content', 'blocklify-ai' ) ], [ '50vh', __( 'At least half the screen', 'blocklify-ai' ) ], [ '75vh', __( 'At least three quarters', 'blocklify-ai' ) ], [ '100vh', __( 'At least the whole screen', 'blocklify-ai' ) ], [ 'own', __( 'Another height', 'blocklify-ai' ) ] ] } />
				{ height === 'own' && <Amount label={ __( 'At least', 'blocklify-ai' ) } value={ parseInt( d.height, 10 ) } own={ false } min={ 100 } max={ 1600 } step={ 10 } onChange={ ( v ) => set( { height: ( v || 600 ) + 'px' }, 'height' ) } /> }
				{ d.height && <Choice label={ __( 'Where the content stands', 'blocklify-ai' ) } value={ d.at || 'middle' } onChange={ ( v ) => set( { at: v === 'middle' ? undefined : v } ) } options={ [ [ 'top', __( 'Top', 'blocklify-ai' ) ], [ 'middle', __( 'Middle', 'blocklify-ai' ) ], [ 'bottom', __( 'Bottom', 'blocklify-ai' ) ] ] } /> }
				<Toggle label={ __( 'Not up to the edge of the page', 'blocklify-ai' ) } checked={ !! d.inset } onChange={ ( v ) => set( v ? { inset: true, corners: d.corners ?? 24, edge_top: undefined, edge_bottom: undefined, edge: undefined } : { inset: undefined, corners: undefined } ) } />
				{ d.inset && <Amount label={ __( 'Round corners', 'blocklify-ai' ) } value={ d.corners ?? 0 } own={ false } min={ 0 } max={ 120 } onChange={ ( v ) => set( { corners: v || undefined }, 'corners' ) } /> }
			</Fold>
			<Fold title={ __( 'Text and arrangement', 'blocklify-ai' ) } count={ count( d, [ 'align', 'titles', 'cols', 'split', 'swap' ] ) }>
				<Pick label={ __( 'Texts stand', 'blocklify-ai' ) } value={ d.align } onChange={ ( v ) => set( { align: v } ) } options={ [ [ '', __( 'As this layout has it', 'blocklify-ai' ) ], [ 'left', __( 'Left', 'blocklify-ai' ) ], [ 'center', __( 'In the middle', 'blocklify-ai' ) ] ] } />
				<Amount label={ __( 'Size of titles', 'blocklify-ai' ) } value={ d.titles } standard={ 100 } min={ 60 } max={ 170 } step={ 5 } unit="%" onChange={ ( v ) => set( { titles: v }, 'titles' ) } />
				{ traits.grid > 0 && <Amount label={ __( 'Boxes next to each other', 'blocklify-ai' ) } value={ d.cols } standard={ cols } min={ 1 } max={ 6 } unit="" onChange={ ( v ) => set( { cols: v }, 'cols' ) } /> }
				{ traits.split > 0 && <>
					<Amount label={ __( 'Share of the left side', 'blocklify-ai' ) } value={ d.split } standard={ traits.split } min={ 25 } max={ 75 } unit="%" onChange={ ( v ) => set( { split: v }, 'split' ) } />
					<Toggle label={ __( 'Swap the two sides', 'blocklify-ai' ) } checked={ !! d.swap } onChange={ ( v ) => set( { swap: v || undefined } ) } />
				</> }
			</Fold>
			{ ! d.inset && <Fold title={ __( 'Shape of the edges', 'blocklify-ai' ) } count={ count( d, [ 'edge_top', 'edge_bottom', 'edge' ] ) }>
				<Pick label={ __( 'Upper edge', 'blocklify-ai' ) } value={ d.edge_top } onChange={ ( v ) => set( { edge_top: v } ) } options={ edges } />
				<Pick label={ __( 'Lower edge', 'blocklify-ai' ) } value={ d.edge_bottom } onChange={ ( v ) => set( { edge_bottom: v } ) } options={ lower } />
				{ ( d.edge_top || d.edge_bottom ) && <Amount label={ __( 'Height of the shape', 'blocklify-ai' ) } value={ d.edge } standard={ 64 } min={ 16 } max={ 200 } onChange={ ( v ) => set( { edge: v }, 'edge' ) } /> }
				<p className="bk-muted">{ __( 'The shape reaches into the section next to it. It is best seen between two different backgrounds.', 'blocklify-ai' ) }</p>
			</Fold> }
			<Fold title={ __( 'Movement', 'blocklify-ai' ) } count={ count( d, [ 'move', 'hover' ] ) }>
				<Pick label={ __( 'Cards and photos under the pointer', 'blocklify-ai' ) } value={ d.hover } onChange={ ( v ) => set( { hover: v } ) } options={ [ [ '', __( 'Stand still', 'blocklify-ai' ) ], [ 'lift', __( 'Cards rise', 'blocklify-ai' ) ], [ 'glow', __( 'Cards glow', 'blocklify-ai' ) ], [ 'zoom', __( 'Photos grow', 'blocklify-ai' ) ] ] } />
				<Pick label={ __( 'As people scroll to it', 'blocklify-ai' ) } value={ d.move } onChange={ ( v ) => set( { move: v } ) } options={ [ [ '', styles.motion ? __( 'As in the look: rise a little', 'blocklify-ai' ) : __( 'As in the look: stand still', 'blocklify-ai' ) ], [ 'none', __( 'Stand still', 'blocklify-ai' ) ], [ 'rise', __( 'Rise', 'blocklify-ai' ) ], [ 'fade', __( 'Fade in', 'blocklify-ai' ) ], [ 'left', __( 'Come from the left', 'blocklify-ai' ) ], [ 'right', __( 'Come from the right', 'blocklify-ai' ) ], [ 'zoom', __( 'Grow', 'blocklify-ai' ) ] ] } help={ __( 'It needs no script. People who have switched off movement on their device see none.', 'blocklify-ai' ) } />
			</Fold>
			<Fold title={ __( 'When it is shown', 'blocklify-ai' ) } count={ count( d.when || {}, [ 'from', 'until', 'days', 'who' ] ) }>
				<WhenFields value={ d.when } onChange={ ( v ) => edit( item.id, ( s ) => {
					s.design = lean( { ...s.design, when: v } );
				}, { sample: item.sample } ) } />
			</Fold>
			<Fold title={ __( 'Links and class', 'blocklify-ai' ) } count={ count( d, [ 'anchor', 'cls' ] ) }>
				<AnchorField value={ d.anchor } taken={ page ? page.sections.filter( ( s ) => s.id !== item.id ).map( ( s ) => s.design.anchor ).filter( Boolean ) : [] } onChange={ ( v ) => rename( item.id, v ) } />
				<Text label={ __( 'CSS class', 'blocklify-ai' ) } value={ d.cls || '' } spellCheck="false" onChange={ ( v ) => set( { cls: v || undefined }, 'cls' ) } help={ __( 'For your own CSS. Several with a space between them.', 'blocklify-ai' ) } />
			</Fold>
		</div>
		<OtherScreens t={ !! d.t } m={ !! d.m } />
	</>;
};

/* What a section keeps of its content only. */
export const plainDesign = ( slugOf ) => ( { tone: sectionBySlug[ slugOf ]?.tone || 'light', space: 'normal', width: 'normal', hide: [] } );

/* ---- A part of the free layout, or one of its boxes ---- */

/* Place, ground and edge of a box. */
const BoxDesign = ( { look, set, own, at, data, onBoxes } ) => {
	const { styles: { radius } } = useContext( Screen );
	const [ photo, setPhoto ] = useState( false );
	const url = usePhoto( look.photo );
	const span = data?.boxes ? spansOf( data )[ at ] : 0;
	const is = data?.boxed || look.ground || look.photo || look.line || look.shade;
	if ( own ) {
		return own === 'm' ? <Toggle label={ __( 'Two next to each other on a phone', 'blocklify-ai' ) } help={ __( 'This box takes half of the width there. Switch it on for its neighbour, too.', 'blocklify-ai' ) } checked={ !! look.half } onChange={ ( v ) => set( { half: v || undefined }, false, true ) } /> : <p className="bk-muted">{ __( 'On a tablet a box looks as on a computer.', 'blocklify-ai' ) }</p>;
	}
	return <>
		{ span > 0 && <Amount label={ __( 'Width, in twelfths of the row', 'blocklify-ai' ) } value={ look.span } standard={ span } min={ 2 } max={ 12 } unit="" onChange={ ( v ) => ( v === undefined ? set( { span: undefined } ) : onBoxes( withSpans( data, { [ at ]: v } ) ) ) } /> }
		{ at > 0 && <Toggle label={ __( 'Below the box before it', 'blocklify-ai' ) } help={ __( 'The two share one place in the row, for example beside a tall photo.', 'blocklify-ai' ) } checked={ !! look.under } onChange={ ( v ) => {
			const boxes = withSpans( data );
			boxes[ at ] = { ...boxes[ at ], look: lean( { ...boxes[ at ].look, under: v || undefined, span: v ? undefined : span || 4 } ) };
			onBoxes( boxes );
		} } /> }
		<div className="bk-field"><span className="bk-field__label">{ __( 'Photo behind it', 'blocklify-ai' ) }</span><button type="button" className="bk-photo" onClick={ () => setPhoto( true ) }>{ url ? <img src={ url } alt="" /> : <Icon name="image" size={ 22 } /> }<span>{ look.photo ? __( 'Change photo', 'blocklify-ai' ) : __( 'Add a photo', 'blocklify-ai' ) }</span></button>
			{ look.photo && <button type="button" className="bk-linkish" onClick={ () => set( { photo: undefined, veil: undefined, x: undefined, y: undefined } ) }>{ __( 'Without a photo', 'blocklify-ai' ) }</button> }</div>
		{ look.photo && <>
			<Amount label={ __( 'Strength of the colour', 'blocklify-ai' ) } value={ look.veil } standard={ veilOf( { tone: [ 'light', 'soft' ].includes( look.ground ) ? look.ground : 'dark' } ) } min={ 0 } max={ 90 } step={ 10 } unit="%" onChange={ ( v ) => set( { veil: v }, true ) } />
			<FocusPoint photo={ look.photo } x={ look.x ?? 50 } y={ look.y ?? 50 } onChange={ ( x, y ) => set( { x, y }, true ) } />
		</> }
		{ ! look.photo && <Pick label={ __( 'Line around it', 'blocklify-ai' ) } value={ look.line } onChange={ ( v ) => set( { line: v } ) } options={ [ [ '', __( 'As in the look', 'blocklify-ai' ) ], [ 'none', __( 'None', 'blocklify-ai' ) ], [ 'thin', __( 'Thin', 'blocklify-ai' ) ], [ 'thick', __( 'Thick, in the accent colour', 'blocklify-ai' ) ] ] } /> }
		<Pick label={ __( 'Shadow', 'blocklify-ai' ) } value={ look.shade } onChange={ ( v ) => set( { shade: v } ) } options={ [ [ '', __( 'As in the look', 'blocklify-ai' ) ], [ 'none', __( 'None', 'blocklify-ai' ) ], [ 'soft', __( 'Soft', 'blocklify-ai' ) ], [ 'strong', __( 'Strong', 'blocklify-ai' ) ] ] } />
		{ is && <>
			<Amount label={ __( 'Space inside', 'blocklify-ai' ) } value={ look.pad } standard={ 34 } min={ 0 } max={ 120 } onChange={ ( v ) => set( { pad: v }, true ) } />
			<Amount label={ __( 'Round corners', 'blocklify-ai' ) } value={ look.round } standard={ radius } min={ 0 } max={ 120 } onChange={ ( v ) => set( { round: v }, true ) } />
			<Amount label={ __( 'At least so high', 'blocklify-ai' ) } value={ look.high } standard={ look.photo ? 280 : 0 } min={ 60 } max={ 1000 } step={ 10 } onChange={ ( v ) => set( { high: v }, true ) } />
			<Choice label={ __( 'Where the content stands', 'blocklify-ai' ) } value={ look.at || ( look.photo ? 'middle' : 'top' ) } onChange={ ( v ) => set( { at: v } ) } options={ [ [ 'top', __( 'Top', 'blocklify-ai' ) ], [ 'middle', __( 'Middle', 'blocklify-ai' ) ], [ 'bottom', __( 'Bottom', 'blocklify-ai' ) ] ] } />
			<Toggle label={ __( 'The whole box is a link', 'blocklify-ai' ) } help={ __( 'It leads where its first button leads.', 'blocklify-ai' ) } checked={ !! look.whole } onChange={ ( v ) => set( { whole: v || undefined } ) } />
		</> }
		{ photo && <PhotoPicker value={ look.photo } onClose={ () => setPhoto( false ) } onPick={ ( v ) => set( { photo: v, ground: look.ground || 'dark' } ) } /> }
	</>;
};

/* What a look with a name decides, as in Design/Part.php. The rest is the place of one box. */
const namedKeys = [ 'ground', 'line', 'shade', 'pad', 'round' ];

const NamedLook = ( { styles, named, look, setBoxes, onChange } ) => {
	const list = styles.boxes || [];
	const free = Object.fromEntries( Object.entries( look ).filter( ( [ k ] ) => ! namedKeys.includes( k ) && k !== 'as' ) );
	const name = () => {
		let n = 1;
		while ( list.some( ( b ) => b.id === 'b' + n ) ) {
			n++;
		}
		const id = 'b' + n;
		setBoxes( [ ...list, { id, name: sprintf( /* translators: %d: number */ __( 'Box look %d', 'blocklify-ai' ), n ), look: Object.fromEntries( Object.entries( look ).filter( ( [ k ] ) => namedKeys.includes( k ) ) ) } ] );
		onChange( { ...free, as: id } );
	};
	return <div className="bk-setting">
		<Pick label={ __( 'Look of the box', 'blocklify-ai' ) } value={ named?.id } onChange={ ( v ) => onChange( v ? { ...free, as: v } : { ...free, ...( named ? named.look : {} ) } ) } options={ [ [ '', __( 'Its own', 'blocklify-ai' ) ], ...list.map( ( b ) => [ b.id, b.name ] ) ] } />
		{ named ? <>
			<Text label={ __( 'Name of this look', 'blocklify-ai' ) } value={ named.name } maxLength={ 40 } onChange={ ( v ) => setBoxes( list.map( ( b ) => ( b === named ? { ...b, name: v } : b ) ), 'boxn' + named.id ) } />
			<p className="bk-muted">{ __( 'Background, line, shadow, space inside and corners change in every box with this look.', 'blocklify-ai' ) }</p>
		</> : list.length < 20 && <Button small icon="bookmark" onClick={ name }>{ __( 'Give this look a name', 'blocklify-ai' ) }</Button> }
	</div>;
};

export const PartDesign = ( { value, kind, box, path, onChange, onBoxes } ) => {
	const { device, styles, design, data, setBoxes } = useContext( Screen );
	const mineLook = value && ! Array.isArray( value ) ? value : {};
	// A box can go by a look with a name. Then its colours and edges are changed there, for all of them.
	const named = box && ( styles.boxes || [] ).find( ( b ) => b.id === mineLook.as );
	const look = named ? { ...Object.fromEntries( Object.entries( mineLook ).filter( ( [ k ] ) => ! namedKeys.includes( k ) ) ), ...named.look } : mineLook;
	const own = short[ device ];
	const small = own ? look[ own ] || {} : look;
	const put = ( part, live ) => {
		const all = Object.entries( part );
		const there = named ? all.filter( ( [ k ] ) => namedKeys.includes( k ) ) : [];
		there.length && setBoxes( styles.boxes.map( ( b ) => ( b === named ? { ...b, look: lean( { ...b.look, ...Object.fromEntries( there ) } ) } : b ) ), 'box' + named.id );
		const here = named ? all.filter( ( [ k ] ) => ! namedKeys.includes( k ) ) : all;
		( here.length || ! there.length ) && onChange( lean( { ...mineLook, ...Object.fromEntries( here ) } ), live );
	};
	const set = ( part, live ) => ( own ? onChange( lean( { ...mineLook, [ own ]: lean( { ...small, ...part } ) } ), live ) : put( part, live ) );
	const words = [ 'title', 'text', 'list', 'number', 'quote' ].includes( kind );
	const wide = [ 'photo', 'video' ].includes( kind );
	const icon = kind === 'icon';
	const at = Number( path.split( '.' )[ 1 ] );
	// What has a design of its own; the others can still stand beside the part before them.
	const plain = ! box && ! words && ! wide && ! icon && kind !== 'button';
	const can = ! box && ! own && Number( path.split( '.' )[ 3 ] ) > 0 && ! [ 'line', 'space', 'answer', 'form' ].includes( kind );
	if ( plain && ! can ) {
		return null;
	}
	const sizes = { icon: data?.boxes?.[ at ]?.pieces?.[ Number( path.split( '.' )[ 3 ] ) ]?.iconlook === 'disc' ? 56 : 40, title: 28, text: 17, list: 17, number: 58, quote: 20 };
	// Colours somebody has chosen for a part do not follow the background, so say when they stop fitting.
	const mine = data?.boxes?.[ at ];
	const grounds = ! mine || ! design.tone ? null : mine.look?.photo ? groundsOf( { tone: [ 'light', 'soft', 'brand' ].includes( mine.look.ground ) ? mine.look.ground : 'dark', bg: { kind: 'photo', veil: mine.look.veil } }, styles ) : mine.look?.ground ? [ hexOf( mine.look.ground, styles ) || '#ffffff' ] : groundsOf( design, styles );
	const weak = ( p ) => p.look?.color && p.kind !== 'icon' && sizes[ p.kind ] && readableAs( p.look.color, grounds, styles ) < ( ( p.look.size || sizes[ p.kind ] ) >= 24 ? 3 : 4.5 );
	const hard = grounds && ( box ? mine.pieces.some( weak ) : weak( { kind, look } ) );
	const sides = [ [ '', box ? __( 'As in the section', 'blocklify-ai' ) : __( 'As in the box', 'blocklify-ai' ) ], [ 'left', __( 'Left', 'blocklify-ai' ) ], [ 'center', __( 'In the middle', 'blocklify-ai' ) ], [ 'right', __( 'Right', 'blocklify-ai' ) ] ];
	return <Fold title={ box ? __( 'Design of the box', 'blocklify-ai' ) : __( 'Design', 'blocklify-ai' ) } name={ box ? 'box' : 'part' } count={ Object.keys( look ).length }>
		{ own && ! box && <ScreenSign>{ __( 'What you change here does not touch the other screens.', 'blocklify-ai' ) }</ScreenSign> }
		{ box && ! own && <NamedLook styles={ styles } named={ named } look={ mineLook } setBoxes={ setBoxes } onChange={ ( v ) => onChange( lean( v ) ) } /> }
		{ box && <ColorPick label={ __( 'Background', 'blocklify-ai' ) } value={ look.ground } onBack={ () => set( { ground: undefined } ) } onChange={ ( v, live ) => set( { ground: v }, live ) } /> }
		{ box && <BoxDesign look={ look } set={ ( part, live, always ) => ( always ? onChange( lean( { ...mineLook, ...part } ) ) : set( part, live ) ) } own={ own } at={ at } data={ data } onBoxes={ onBoxes } /> }
		{ can && <Toggle label={ __( 'Beside the part before it', 'blocklify-ai' ) } checked={ !! look.beside } onChange={ ( v ) => set( { beside: v || undefined } ) } /> }
		{ ( words && kind !== 'answer' || icon ) && <Amount label={ __( 'Exact size', 'blocklify-ai' ) } value={ small.size } standard={ ( own && look.size ) || sizes[ kind ] } min={ 11 } max={ 200 } onChange={ ( v ) => set( { size: v }, true ) } /> }
		{ wide && <Amount label={ __( 'Width', 'blocklify-ai' ) } value={ small.width } standard={ ( own && look.width ) || 100 } min={ 10 } max={ 100 } unit="%" onChange={ ( v ) => set( { width: v }, true ) } /> }
		{ ! plain && ! icon && kind !== 'answer' && kind !== 'list' && ( ! wide || look.width || small.width ) && ( ! box || ! own ) && <Pick label={ __( 'Stands', 'blocklify-ai' ) } value={ small.align } onChange={ ( v ) => set( { align: v } ) } options={ sides } /> }
		{ ( words && kind !== 'answer' || icon ) && ! own && <ColorPick label={ __( 'Colour', 'blocklify-ai' ) } value={ look.color } onBack={ () => set( { color: undefined } ) } onChange={ ( v, live ) => set( { color: v }, live ) } /> }
		{ box && at > 0 && own !== 't' && ! data?.columns?.startsWith( 'swipe' ) && <Toggle label={ __( 'First of its row on phones', 'blocklify-ai' ) } help={ __( 'For example a photo that should stand above its text there.', 'blocklify-ai' ) } checked={ !! look.first } onChange={ ( v ) => put( { first: v || undefined } ) } /> }
		{ ! plain && <fieldset className="bk-roles"><legend>{ __( 'Show on', 'blocklify-ai' ) }</legend>
			{ [ [ 'desktop', __( 'Computer', 'blocklify-ai' ) ], [ 'tablet', __( 'Tablet', 'blocklify-ai' ) ], [ 'mobile', __( 'Phone', 'blocklify-ai' ) ] ].map( ( [ id, name ] ) => <label key={ id }><input type="checkbox" checked={ ! look.hide?.includes( id ) } onChange={ ( e ) => {
				const hide = ( look.hide || [] ).filter( ( x ) => x !== id ).concat( e.target.checked ? [] : [ id ] );
				put( { hide: hide.length ? hide : undefined } );
			} } />{ name }</label> ) }
		</fieldset> }
		{ hard && <Notice kind="warning">{ box ? __( 'A text in this box has a colour of its own that is hard to read here.', 'blocklify-ai' ) : __( 'This colour is hard to read on this background.', 'blocklify-ai' ) }</Notice> }
		{ ! box && ! own && ! plain && kind !== 'button' && kind !== 'answer' && <Amount label={ __( 'Space below', 'blocklify-ai' ) } value={ look.below } standard={ wide ? 20 : 18 } min={ 0 } max={ 160 } onChange={ ( v ) => set( { below: v }, true ) } /> }
		{ ! own && ! box && <OtherScreens t={ !! look.t } m={ !! look.m } /> }
	</Fold>;
};

/* ---- The whole website ---- */

const standard = { title_scale: 100, title_line: 100, title_case: 'normal', title_space: 'normal', text_scale: 100, text_line: 1.65, button_style: 'solid', button_size: 'normal', card_style: 'line', link_style: 'line', gap: 'normal' };
const changed = ( s, names ) => names.filter( ( n ) => ( s[ n ] ?? standard[ n ] ) !== standard[ n ] ).length;
const plain = ( s, name ) => ( ( s[ name ] ?? standard[ name ] ) === standard[ name ] ? undefined : s[ name ] );

export const OwnColors = ( { styles: s, setStyles } ) => {
	const list = s.palette || [];
	const put = ( next, key ) => setStyles( { palette: next }, { key } );
	return <Fold title={ __( 'More colours of your own', 'blocklify-ai' ) } count={ 0 } name="palette">
		{ ! list.length && <p className="bk-muted">{ __( 'A colour with a name, to use for backgrounds and texts. Change it here, and it changes everywhere.', 'blocklify-ai' ) }</p> }
		{ list.map( ( c, i ) => <div key={ c.id } className="bk-owncolor">
			<input type="color" value={ c.color } aria-label={ c.name || sprintf( /* translators: %d: number */ __( 'Colour %d', 'blocklify-ai' ), i + 1 ) } onChange={ ( e ) => put( list.map( ( x ) => ( x === c ? { ...x, color: e.target.value } : x ) ), 'pal' + c.id ) } />
			<input type="text" value={ c.name } maxLength={ 40 } aria-label={ __( 'Name of the colour', 'blocklify-ai' ) } onChange={ ( e ) => put( list.map( ( x ) => ( x === c ? { ...x, name: e.target.value } : x ) ), 'paln' + c.id ) } />
			<Button small kind="ghost" icon="trash-2" label={ sprintf( /* translators: %s: name */ __( 'Remove %s', 'blocklify-ai' ), c.name ) } onClick={ () => put( list.filter( ( x ) => x !== c ) ) } />
		</div> ) }
		{ list.length < 12 && <Button small icon="plus" onClick={ () => {
			let n = 1;
			while ( list.some( ( c ) => c.id === 'c' + n ) ) {
				n++;
			}
			put( [ ...list, { id: 'c' + n, name: sprintf( /* translators: %d: number */ __( 'Colour %d', 'blocklify-ai' ), n ), color: '#e8b04a' } ] );
		} }>{ __( 'Add a colour', 'blocklify-ai' ) }</Button> }
	</Fold>;
};

const weights = [ [ 'all', __( 'All weights', 'blocklify-ai' ) ], [ '400', __( 'Normal (400)', 'blocklify-ai' ) ], [ '500', '500' ], [ '600', '600' ], [ '700', __( 'Bold (700)', 'blocklify-ai' ) ], [ '800', '800' ], [ '300', __( 'Light (300)', 'blocklify-ai' ) ] ];

const FontDialog = ( { onClose, onDone } ) => {
	const [ name, setName ] = useState( '' );
	const [ files, setFiles ] = useState( [] );
	const [ state, setState ] = useState( {} );
	const [ remove, setRemove ] = useState( null );
	const input = useRef();
	const own = boot.fonts.filter( ( f ) => f.own );
	const take = ( list ) => {
		const rows = [ ...list ].map( ( file ) => {
			const w = /(variable|\bvf\b|wght)/i.test( file.name ) ? 'all' : ( /(thin|100)/i.test( file.name ) && '300' ) || ( /(extrabold|800|black|900)/i.test( file.name ) && '800' ) || ( /(semibold|demi|600)/i.test( file.name ) && '600' ) || ( /(bold|700)/i.test( file.name ) && '700' ) || ( /(medium|500)/i.test( file.name ) && '500' ) || ( /(light|300)/i.test( file.name ) && '300' ) || ( /(regular|book|400)/i.test( file.name ) && '400' ) || 'all';
			return { file, weight: w };
		} );
		setFiles( rows );
		setState( {} );
		! name && rows[ 0 ] && setName( rows[ 0 ].file.name.replace( /\.\w+$/, '' ).split( /[-_[]/ )[ 0 ].replace( /([a-z])([A-Z])/g, '$1 $2' ) );
	};
	const send = async () => {
		setState( { busy: true } );
		let id = '';
		try {
			for ( const row of files ) {
				// A broken file shows here, before it is on the server.
				try {
					await new window.FontFace( 'bk-test', await row.file.arrayBuffer() ).load();
				} catch ( e ) {
					throw new Error( sprintf( /* translators: %s: name of a file */ __( 'The browser cannot read "%s" as a font.', 'blocklify-ai' ), row.file.name ) );
				}
				const body = new window.FormData();
				body.append( 'file', row.file );
				body.append( 'name', name );
				body.append( 'weight', row.weight );
				const data = await api( 'POST', '/fonts', undefined, { body } );
				boot.fonts = data.fonts;
				id = data.id;
			}
			onDone( id );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};
	return <Dialog title={ __( 'Your own font', 'blocklify-ai' ) } onClose={ onClose } locked={ state.busy } footer={ <Button kind="primary" icon="upload" busy={ state.busy } disabled={ ! files.length || ! name.trim() } onClick={ send }>{ __( 'Add the font', 'blocklify-ai' ) }</Button> }>
		<p>{ __( 'Choose the WOFF2 files of the font. They are kept on your own site, so no visitor is sent to another company for them. Use only fonts whose licence allows it.', 'blocklify-ai' ) }</p>
		<input ref={ input } type="file" accept=".woff2,font/woff2" multiple hidden onChange={ ( e ) => take( e.target.files ) } />
		<Button icon="upload" onClick={ () => input.current.click() }>{ files.length ? __( 'Choose other files', 'blocklify-ai' ) : __( 'Choose files', 'blocklify-ai' ) }</Button>
		{ files.length > 0 && <>
			<Text label={ __( 'Name of the font', 'blocklify-ai' ) } value={ name } maxLength={ 60 } onChange={ setName } />
			<ul className="bk-fontfiles">{ files.map( ( row, i ) => <li key={ row.file.name }><span>{ row.file.name }</span><select aria-label={ sprintf( /* translators: %s: name of a file */ __( 'Weight of %s', 'blocklify-ai' ), row.file.name ) } value={ row.weight } onChange={ ( e ) => setFiles( files.map( ( x, n ) => ( n === i ? { ...x, weight: e.target.value } : x ) ) ) }>{ weights.map( ( [ v, text ] ) => <option key={ v } value={ v }>{ text }</option> ) }</select></li> ) }</ul>
		</> }
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
		{ own.length > 0 && <><h3>{ __( 'Already here', 'blocklify-ai' ) }</h3><ul className="bk-fontfiles">{ own.map( ( f ) => <li key={ f.id }><span style={ { fontFamily: f.stack } }>{ f.title }</span><Button small kind="ghost" icon="trash-2" label={ sprintf( /* translators: %s: name */ __( 'Remove %s', 'blocklify-ai' ), f.title ) } onClick={ () => setRemove( f ) } /></li> ) }</ul></> }
		{ remove && <Confirm danger title={ sprintf( /* translators: %s: name */ __( 'Remove "%s"?', 'blocklify-ai' ), remove.title ) } yes={ __( 'Remove', 'blocklify-ai' ) } onClose={ () => setRemove( null ) } onYes={ async () => {
			boot.fonts = ( await api( 'DELETE', '/fonts/' + remove.id ) ).fonts;
			onDone( '', remove.id );
		} }><p>{ __( 'Websites that use it, also launched ones, then show the font of the theme. Undo does not bring the file back.', 'blocklify-ai' ) }</p></Confirm> }
	</Dialog>;
};

export const OwnFonts = ( { styles, setStyles } ) => {
	const [ open, setOpen ] = useState( false );
	return boot.can.fonts ? <>
		<Button small icon="upload" onClick={ () => setOpen( true ) }>{ __( 'Your own font', 'blocklify-ai' ) }</Button>
		{ open && <FontDialog onClose={ () => setOpen( false ) } onDone={ ( id, gone ) => {
			if ( id ) {
				setOpen( false );
				setStyles( { font_heading: id } );
				toast( __( 'The font is here, and the titles use it now.', 'blocklify-ai' ) );
			} else if ( [ styles.font_heading, styles.font_body ].includes( gone ) ) {
				setStyles( { font_heading: styles.font_heading === gone ? 'theme' : styles.font_heading, font_body: styles.font_body === gone ? 'theme' : styles.font_body } );
			}
		} } /> }
	</> : null;
};

export const LookMore = ( { styles: s, setStyles } ) => {
	const num = ( name ) => ( { value: plain( s, name ), standard: standard[ name ], onChange: ( v ) => setStyles( { [ name ]: v ?? standard[ name ] }, { key: name } ) } );
	const pick = ( name ) => ( { value: plain( s, name ), onChange: ( v ) => setStyles( { [ name ]: v ?? standard[ name ] } ) } );
	return <>
			<Fold title={ __( 'Titles and texts', 'blocklify-ai' ) } count={ changed( s, [ 'title_scale', 'title_line', 'title_case', 'title_space', 'text_scale', 'text_line' ] ) }>
				<Amount label={ __( 'Size of titles', 'blocklify-ai' ) } { ...num( 'title_scale' ) } min={ 70 } max={ 160 } step={ 2 } unit="%" />
				<Amount label={ __( 'Line height of titles', 'blocklify-ai' ) } { ...num( 'title_line' ) } min={ 75 } max={ 140 } unit="%" />
				<Pick label={ __( 'Letters of titles', 'blocklify-ai' ) } { ...pick( 'title_case' ) } options={ [ [ '', __( 'As written', 'blocklify-ai' ) ], [ 'upper', __( 'All capitals', 'blocklify-ai' ) ] ] } />
				<Pick label={ __( 'Space between the letters', 'blocklify-ai' ) } { ...pick( 'title_space' ) } options={ [ [ '', __( 'Normal', 'blocklify-ai' ) ], [ 'tight', __( 'Tight', 'blocklify-ai' ) ], [ 'wide', __( 'Wide', 'blocklify-ai' ) ] ] } />
				<Amount label={ __( 'Size of texts', 'blocklify-ai' ) } { ...num( 'text_scale' ) } min={ 85 } max={ 135 } unit="%" />
				<Amount label={ __( 'Line height of texts', 'blocklify-ai' ) } { ...num( 'text_line' ) } min={ 1.2 } max={ 2.2 } step={ 0.05 } unit="" />
			</Fold>
			<Fold title={ __( 'Buttons, boxes, links', 'blocklify-ai' ) } count={ changed( s, [ 'button_style', 'button_size', 'card_style', 'gap', 'link_style' ] ) }>
				<Pick label={ __( 'Buttons', 'blocklify-ai' ) } { ...pick( 'button_style' ) } options={ [ [ '', __( 'Filled', 'blocklify-ai' ) ], [ 'outline', __( 'Only a border', 'blocklify-ai' ) ], [ 'underline', __( 'Only underlined', 'blocklify-ai' ) ] ] } />
				<Pick label={ __( 'Size of buttons', 'blocklify-ai' ) } { ...pick( 'button_size' ) } options={ [ [ '', __( 'Normal', 'blocklify-ai' ) ], [ 'small', __( 'Small', 'blocklify-ai' ) ], [ 'large', __( 'Large', 'blocklify-ai' ) ] ] } />
				<Pick label={ __( 'Boxes', 'blocklify-ai' ) } { ...pick( 'card_style' ) } options={ [ [ '', __( 'With a thin line', 'blocklify-ai' ) ], [ 'shadow', __( 'With a soft shadow', 'blocklify-ai' ) ], [ 'flat', __( 'Only a colour', 'blocklify-ai' ) ] ] } />
				<Pick label={ __( 'Space between boxes', 'blocklify-ai' ) } { ...pick( 'gap' ) } options={ [ [ '', __( 'Normal', 'blocklify-ai' ) ], [ 'small', __( 'Little', 'blocklify-ai' ) ], [ 'large', __( 'Much', 'blocklify-ai' ) ] ] } />
				<Pick label={ __( 'Links in texts', 'blocklify-ai' ) } { ...pick( 'link_style' ) } options={ [ [ '', __( 'Underlined', 'blocklify-ai' ) ], [ 'plain', __( 'Underlined only under the pointer', 'blocklify-ai' ) ], [ 'marker', __( 'Marked like with a pen', 'blocklify-ai' ) ] ] } help={ s.link_style === 'plain' ? __( 'People who do not see colours well may miss these links.', 'blocklify-ai' ) : '' } />
			</Fold>
			{ boot.can.css && <Fold title={ __( 'For professionals', 'blocklify-ai' ) } count={ s.css ? 1 : 0 }>
				<CssField value={ s.css || '' } onChange={ ( v ) => setStyles( { css: v }, { key: 'css' } ) } />
			</Fold> }
	</>;
};

/* Braces are the usual slip, and one missing brace takes all the rules after it away. */
const cssSlip = ( css ) => {
	const code = css.replace( /\/\*[\s\S]*?\*\//g, '' ).replace( /"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'/g, '' );
	const by = ( code.match( /\{/g ) || [] ).length - ( code.match( /\}/g ) || [] ).length;
	return by > 0 ? __( 'A closing brace } is missing.', 'blocklify-ai' ) : by < 0 ? __( 'There is one closing brace } too many.', 'blocklify-ai' ) : '';
};
const CssField = ( { value, onChange } ) => {
	const [ text, setText ] = useState( value );
	const timer = useRef( 0 );
	useEffect( () => {
		document.activeElement?.dataset?.css || setText( value );
	}, [ value ] );
	return <div className="bk-css">
		<Text long rows={ 9 } label={ __( 'Your own CSS for this website', 'blocklify-ai' ) } value={ text } data-css="1" spellCheck="false" wrap="off" placeholder={ '.bk-section h2 { color: var(--bk-primary); }' } error={ cssSlip( text ) } onChange={ ( v ) => {
			setText( v );
			clearTimeout( timer.current );
			timer.current = setTimeout( () => ! cssSlip( v ) && onChange( v ), 500 );
		} } />
		<p className="bk-muted">{ __( 'Every section has the class .bk-section, and you can give each one a class of its own. What is set in the studio stands on the element itself, so a rule against it needs !important. The colours are variables:', 'blocklify-ai' ) } <code>--bk-primary</code> <code>--bk-ink</code> <code>--bk-text</code> <code>--bk-base</code> <code>--bk-soft</code> <code>--bk-dark</code></p>
	</div>;
};

