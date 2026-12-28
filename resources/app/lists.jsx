/* Lists in the studio: homes, jobs, places. Make one, write its entries, choose its fields, and show it on a page. */
import { useState, useEffect, useRef } from '@wordpress/element';
import { __, _n, sprintf, boot, api, update, store, useStore, sectionBySlug, clone } from './core.js';
import { Button, Icon, Notice, Spinner, Text, Select, Toggle, Field, Dialog, Confirm, PhotoPicker, usePhoto, pickMany, photoCache, toast, cx, Menu, Badge } from './ui.jsx';

const put = ( list ) => update( { lists: { ...store.lists, lists: store.lists.lists.some( ( l ) => l.id === list.id ) ? store.lists.lists.map( ( l ) => ( l.id === list.id ? list : l ) ) : [ ...store.lists.lists, list ] } } );
const isList = ( slug ) => sectionBySlug[ slug ]?.category === 'lists';

/* The owner took it away, and no other list may stand in its place. */
export const isGone = ( lists, id ) => !! id && !! lists.gone?.[ id ] && ! lists.lists.some( ( l ) => l.id === id );

/* Lists the pages name that are not made yet. */
const planned = ( doc, lists ) => {
	const names = new Set( doc.pages.flatMap( ( p ) => p.sections ).filter( ( s ) => isList( s.section ) ).map( ( s ) => s.data.list ) );
	return lists.kinds.filter( ( k ) => names.has( k.id ) && ! isGone( lists, k.id ) && ! lists.lists.some( ( l ) => l.id === k.id ) );
};
export const usesLists = ( doc, lists ) => lists.lists.length > 0 || planned( doc, lists ).length > 0;

/* What a section can show: lists that are there, and ready-made kinds. */
const choices = ( lists ) => [
	...lists.lists.map( ( l ) => [ l.id, l.many ] ),
	...( lists.can_change ? lists.kinds.filter( ( k ) => k.fields.length && ! isGone( lists, k.id ) && ! lists.lists.some( ( l ) => l.id === k.id ) ).map( ( k ) => [ k.id, sprintf( /* translators: %s: name of a list, for example Properties */ __( '%s (new)', 'mantrabrain-starter-sites' ), k.many ) ] ) : [] ),
];
export const firstList = ( lists, doc ) => planned( doc, lists )[ 0 ]?.id || lists.lists[ 0 ]?.id || lists.kinds.find( ( k ) => ! isGone( lists, k.id ) )?.id || 'property';

export const ListPick = ( { value, onChange } ) => {
	const { lists } = useStore();
	const isNew = ! lists.lists.some( ( l ) => l.id === value );
	return <div className="mantrio-listpick">
		<Select label={ __( 'Which list?', 'mantrabrain-starter-sites' ) } value={ value } onChange={ onChange } options={ choices( lists ) } />
		{ isNew && <p className="mantrio-muted">{ __( 'You see samples until you write your own entries. The list itself is made when you start it under Lists, or with the launch.', 'mantrabrain-starter-sites' ) }</p> }
	</div>;
};

/* Fields of a section that shows a list. */
export const ListField = ( { type, label, data, value, onChange } ) => {
	const { lists } = useStore();
	const list = lists.lists.find( ( l ) => l.id === data.list ) || lists.kinds.find( ( k ) => k.id === data.list ) || lists.lists[ 0 ] || lists.kinds[ 0 ];
	const gone = isGone( lists, data.list );
	if ( type === 'list' ) {
		return <Select label={ label } error={ gone ? sprintf( /* translators: %s: name of a list */ __( 'The list "%s" was removed. Choose another one, or remove this section.', 'mantrabrain-starter-sites' ), lists.gone[ data.list ] ) : '' } value={ value || list.id } onChange={ onChange } options={ [ ...( gone ? [ [ data.list, '–' ] ] : [] ), ...choices( lists ) ] } />;
	}
	if ( gone ) {
		return null;
	}
	if ( type === 'listcat' ) {
		return list.groups?.length ? <Select label={ sprintf( /* translators: %s: name of the categories of a list, for example Type */ __( 'Only from: %s', 'mantrabrain-starter-sites' ), list.group ) } value={ value || 0 } onChange={ ( v ) => onChange( Number( v ) ) } options={ [ [ 0, __( 'All', 'mantrabrain-starter-sites' ) ], ...list.groups.map( ( g ) => [ g.id, g.name ] ) ] } /> : null;
	}
	if ( type === 'listorder' ) {
		return <Select label={ label } value={ value || '' } onChange={ onChange } options={ [ [ '', __( 'As set for the list', 'mantrabrain-starter-sites' ) ], ...Object.entries( list.orders ) ] } />;
	}
	const able = list.fields.filter( ( f ) => boot.lists.types.find( ( t ) => t.id === f.type )?.card );
	const now = ( value || [] ).filter( ( k ) => able.some( ( f ) => f.key === k ) );
	const on = now.length ? now : able.filter( ( f ) => f.card ).map( ( f ) => f.key );
	const rows = [ ...on.map( ( k ) => able.find( ( f ) => f.key === k ) ), ...able.filter( ( f ) => ! on.includes( f.key ) ) ];
	const move = ( i, by ) => {
		const next = [ ...on ];
		next.splice( i + by, 0, ...next.splice( i, 1 ) );
		onChange( next );
	};
	return able.length ? <fieldset className="mantrio-listfields"><legend>{ label }</legend>{ rows.map( ( f, i ) => <div key={ f.key }>
		<label><input type="checkbox" checked={ on.includes( f.key ) } disabled={ on.length === 1 && on[ 0 ] === f.key } onChange={ ( e ) => onChange( e.target.checked ? [ ...on, f.key ] : on.filter( ( k ) => k !== f.key ) ) } />{ f.label }</label>
		{ i < on.length && <span>
			<Button kind="ghost" small icon="arrow-up" disabled={ ! i } label={ sprintf( /* translators: %s: name of a field */ __( 'Move up: %s', 'mantrabrain-starter-sites' ), f.label ) } onClick={ () => move( i, -1 ) } />
			<Button kind="ghost" small icon="arrow-down" disabled={ i === on.length - 1 } label={ sprintf( /* translators: %s: name of a field */ __( 'Move down: %s', 'mantrabrain-starter-sites' ), f.label ) } onClick={ () => move( i, 1 ) } />
		</span> }
	</div> ) }</fieldset> : null;
};

/* What the launch does with lists. */
export const LaunchLists = ( { rows } ) => rows?.length ? <>
	<h4 className="mantrio-planned__title">{ __( 'Lists', 'mantrabrain-starter-sites' ) }</h4>
	<ul className="mantrio-planned">{ rows.map( ( r ) => <li key={ r.id }><span>{ r.title }{ r.samples > 0 && <small>{ sprintf( /* translators: %d: number */ __( 'with %d samples, marked as such', 'mantrabrain-starter-sites' ), r.samples ) }</small> }</span>{ r.action === 'new' ? <Badge kind="good">{ __( 'New', 'mantrabrain-starter-sites' ) }</Badge> : r.action === 'show' ? <Badge kind="good">{ __( 'Becomes public', 'mantrabrain-starter-sites' ) }</Badge> : r.action === 'live' ? <Badge>{ __( 'Stays', 'mantrabrain-starter-sites' ) }</Badge> : <Badge kind="warning">{ __( 'Needs an administrator', 'mantrabrain-starter-sites' ) }</Badge> }</li> ) }</ul>
</> : null;

/* ---- Making one ---- */

const make = async ( kind, names, samples, step ) => {
	const list = await api( 'POST', '/lists', { kind, ...names } );
	put( list );
	await fillSamples( list, samples, step );
	return list;
};
const fillSamples = async ( list, samples, step ) => {
	for ( let left = samples ? 99 : 0; left > 0; ) {
		const done = await api( 'POST', `/lists/${ list.id }/samples` );
		if ( done.left >= left ) {
			break;
		}
		left = done.left;
		put( done.list );
		step && step( left );
	}
};

const Kinds = ( { onClose, onMade } ) => {
	const { lists } = useStore();
	const [ samples, setSamples ] = useState( true );
	const [ state, setState ] = useState( {} );
	const [ own, setOwn ] = useState( null );
	const start = async ( kind, names = {} ) => {
		setState( { busy: kind } );
		try {
			onMade( await make( kind, names, samples ) );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};
	if ( own ) {
		return <Dialog title={ __( 'Your own kind of list', 'mantrabrain-starter-sites' ) } onClose={ onClose } footer={ <>
			<Button onClick={ () => setOwn( null ) }>{ __( 'Back', 'mantrabrain-starter-sites' ) }</Button>
			<Button kind="primary" busy={ !! state.busy } disabled={ ! own.one.trim() || ! own.many.trim() } onClick={ () => start( 'entry', own ) }>{ __( 'Make this list', 'mantrabrain-starter-sites' ) }</Button>
		</> }>
			<p>{ __( 'What are its entries called? The fields come next.', 'mantrabrain-starter-sites' ) }</p>
			<Text label={ __( 'One of them', 'mantrabrain-starter-sites' ) } value={ own.one } onChange={ ( v ) => setOwn( { ...own, one: v } ) } placeholder={ __( 'Boat', 'mantrabrain-starter-sites' ) } maxLength={ 60 } />
			<Text label={ __( 'All of them', 'mantrabrain-starter-sites' ) } value={ own.many } onChange={ ( v ) => setOwn( { ...own, many: v } ) } placeholder={ __( 'Boats', 'mantrabrain-starter-sites' ) } maxLength={ 60 } />
			{ state.error && <Notice kind="error">{ state.error }</Notice> }
		</Dialog>;
	}
	return <Dialog title={ __( 'What do you want to list?', 'mantrabrain-starter-sites' ) } onClose={ onClose } wide locked={ !! state.busy }>
		<p>{ __( 'Each kind comes with the fields people expect. You can change all of them later. Visitors see nothing before you launch a page with it.', 'mantrabrain-starter-sites' ) }</p>
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
		<div className="mantrio-listkinds">{ lists.kinds.map( ( k ) => <button key={ k.id } type="button" disabled={ !! state.busy } onClick={ () => ( k.fields.length ? start( k.id ) : setOwn( { one: '', many: '' } ) ) }>
			{ state.busy === k.id ? <Spinner size={ 22 } /> : <Icon name={ k.icon } size={ 22 } /> }<strong>{ k.title }{ k.fields.length > 0 && lists.lists.some( ( l ) => l.kind === k.id ) && <Badge>{ __( 'You have one', 'mantrabrain-starter-sites' ) }</Badge> }</strong><span>{ state.busy === k.id ? __( 'One moment', 'mantrabrain-starter-sites' ) : k.text }</span>
		</button> ) }</div>
		<Toggle label={ __( 'Begin with a few samples', 'mantrabrain-starter-sites' ) } help={ __( 'They show how it looks, are marked as samples, and go away with one click.', 'mantrabrain-starter-sites' ) } checked={ samples } onChange={ setSamples } disabled={ !! state.busy } />
	</Dialog>;
};

/* ---- An entry ---- */

const PhotoButton = ( { value, onChange, label, large } ) => {
	const [ pick, setPick ] = useState( false );
	const url = usePhoto( value );
	return <>
		<button type="button" className={ cx( 'mantrio-entryphoto', large && 'is-large' ) } onClick={ () => setPick( true ) }>{ url ? <img src={ url } alt="" /> : <Icon name="image" size={ large ? 28 : 20 } /> }<span>{ label ? label + ': ' : '' }{ value ? __( 'Change photo', 'mantrabrain-starter-sites' ) : __( 'Add a photo', 'mantrabrain-starter-sites' ) }</span></button>
		{ pick && <PhotoPicker value={ value } onClose={ () => setPick( false ) } onPick={ onChange } /> }
	</>;
};

const Gallery = ( { label, value, onChange } ) => <fieldset className="mantrio-listgallery"><legend>{ label }</legend>
	<div>{ value.map( ( id, i ) => <span key={ id }><img src={ photoCache[ id ] } alt="" /><button type="button" aria-label={ sprintf( /* translators: %d: number of a photo */ __( 'Remove photo %d', 'mantrabrain-starter-sites' ), i + 1 ) } onClick={ () => onChange( value.filter( ( x ) => x !== id ) ) }><Icon name="x" size={ 13 } /></button></span> ) }
		{ boot.can.upload && <button type="button" className="is-add" onClick={ () => pickMany( value, onChange ) }><Icon name="plus" size={ 18 } />{ __( 'Photos', 'mantrabrain-starter-sites' ) }</button> }</div>
</fieldset>;

const inputs = { date: { type: 'date' }, link: { type: 'url', placeholder: 'https://' }, email: { type: 'email' }, phone: { type: 'tel' }, number: { inputMode: 'decimal' }, price: { inputMode: 'decimal' } };

const EntryValue = ( { field, value, list, onChange, error } ) => {
	const sign = boot.lists.currencies.find( ( c ) => c.id === list.currency )?.sign || list.currency;
	const hint = field.type === 'price' ? [ sign, field.unit ].filter( Boolean ).join( ' ' ) : field.unit;
	const label = hint && ! field.label.toLowerCase().includes( hint.toLowerCase() ) ? `${ field.label } (${ hint })` : field.label;
	switch ( field.type ) {
		case 'long':
			return <Text long rows={ 4 } label={ label } value={ value || '' } onChange={ onChange } />;
		case 'yes':
			return <Toggle label={ label } checked={ !! value } onChange={ ( v ) => onChange( v ? '1' : '' ) } />;
		case 'choice':
			return <Select label={ label } value={ value || '' } onChange={ onChange } options={ [ [ '', '–' ], ...field.choices.map( ( c ) => [ c, c ] ) ] } />;
		case 'choices':
			return <fieldset className="mantrio-listchecks"><legend>{ label }</legend>{ field.choices.map( ( c ) => <label key={ c }><input type="checkbox" checked={ ( value || [] ).includes( c ) } onChange={ ( e ) => onChange( field.choices.filter( ( x ) => ( x === c ? e.target.checked : ( value || [] ).includes( x ) ) ) ) } />{ c }</label> ) }</fieldset>;
		case 'photo':
			return <PhotoButton label={ label } value={ value ? Number( value ) : '' } onChange={ ( v ) => onChange( typeof v === 'number' ? String( v ) : v ) } />;
		case 'gallery':
			return <Gallery label={ label } value={ value || [] } onChange={ onChange } />;
		default:
			return <Text label={ label } error={ error } value={ value || '' } onChange={ onChange } { ...( inputs[ field.type ] || {} ) } />;
	}
};

const blankEntry = ( list, group = '' ) => ( { id: 0, title: '', photo: '', group, text: '', is_rich: false, star: false, visible: true, values: Object.fromEntries( list.fields.map( ( f ) => [ f.key, [ 'choices', 'gallery' ].includes( f.type ) ? [] : '' ] ) ) } );

const EntryDialog = ( { list, id, onClose, onSaved, onRemove } ) => {
	const [ e, setE ] = useState( id ? null : blankEntry( list ) );
	const [ state, setState ] = useState( {} );
	const [ fresh, setFresh ] = useState( null );
	const [ round, setRound ] = useState( 0 );
	const start = useRef( id ? '' : JSON.stringify( blankEntry( list ) ) );
	const [ leave, setLeave ] = useState( false );
	const form = useRef();
	useEffect( () => {
		id && api( 'GET', `/lists/${ list.id }/entries/${ id }` ).then( ( data ) => {
			Object.assign( photoCache, data.images );
			start.current = JSON.stringify( data );
			setE( data );
		} ).catch( ( x ) => setState( { error: x.message, gone: true } ) );
	}, [] );
	useEffect( () => {
		! id && form.current?.querySelector( 'input[type=text]' )?.focus();
	}, [ round ] );
	const set = ( key ) => ( v ) => setE( ( old ) => ( { ...old, [ key ]: v } ) );
	const close = () => ( e && ! state.gone && JSON.stringify( e ) !== start.current ? setLeave( true ) : onClose() );
	const save = async ( more ) => {
		setState( { busy: more ? 'more' : 'save' } );
		try {
			const { images, url, edit, sample, is_rich: rich, ...input } = e;
			if ( rich ) {
				delete input.text;
			}
			if ( fresh !== null ) {
				input.group = fresh;
			}
			const done = await api( 'POST', `/lists/${ list.id }/entries`, input );
			put( done.list );
			onSaved( done.row );
			if ( more ) {
				// The next one often belongs to the same category.
				const group = done.list.groups.find( ( g ) => g.name === fresh )?.id || e.group;
				const next = blankEntry( list, group );
				start.current = JSON.stringify( next );
				setE( next );
				setFresh( null );
				setState( {} );
				setRound( round + 1 );
				toast( sprintf( /* translators: %s: name of an entry */ __( '%s is in the list.', 'mantrabrain-starter-sites' ), done.row.title ) );
			} else {
				onClose();
			}
		} catch ( x ) {
			setState( { error: x.message, fields: x.data?.fields } );
			x.data?.fields && window.setTimeout( () => form.current?.querySelector( '[aria-invalid=true]' )?.focus(), 50 );
		}
	};
	return <Dialog title={ id ? list.one : sprintf( /* translators: %s: what one entry of a list is called, for example Property */ __( 'New: %s', 'mantrabrain-starter-sites' ), list.one ) } onClose={ close } wide className="is-entry" footer={ e && <>
		{ id > 0 && <Button kind="ghost" icon="trash-2" className="is-start" onClick={ () => {
			onRemove( id );
			onClose();
		} }>{ __( 'Remove', 'mantrabrain-starter-sites' ) }</Button> }
		{ ! id && <Button busy={ state.busy === 'more' } disabled={ ! e.title.trim() || !! state.busy } onClick={ () => save( true ) }>{ __( 'Save and add another', 'mantrabrain-starter-sites' ) }</Button> }
		<Button kind="primary" busy={ state.busy === 'save' } disabled={ ! e.title.trim() || !! state.busy } onClick={ () => save( false ) }>{ __( 'Save', 'mantrabrain-starter-sites' ) }</Button>
	</> }>
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
		{ ! e && ! state.error && <Spinner size={ 24 } /> }
		{ e && <form key={ round } ref={ form } className={ cx( 'mantrio-entryform', ! list.photo && 'is-plain' ) } onSubmit={ ( x ) => {
			x.preventDefault();
			e.title.trim() && ! state.busy && save( false );
		} }>
			{ list.photo && <PhotoButton large value={ e.photo } onChange={ set( 'photo' ) } /> }
			<div className="mantrio-entryform__main">
				<Text label={ __( 'Name', 'mantrabrain-starter-sites' ) } value={ e.title } onChange={ set( 'title' ) } maxLength={ 200 } required />
				{ fresh === null
					? <div className="mantrio-newgroup">{ list.groups.length > 0 && <Select label={ list.group } value={ e.group || 0 } onChange={ ( v ) => set( 'group' )( Number( v ) ) } options={ [ [ 0, '–' ], ...list.groups.map( ( g ) => [ g.id, g.name ] ) ] } /> }<Button small icon="plus" onClick={ () => setFresh( '' ) }>{ list.groups.length ? __( 'New', 'mantrabrain-starter-sites' ) : list.group }</Button></div>
					: <div className="mantrio-newgroup"><Text label={ sprintf( /* translators: %s: name of the categories of a list, for example Type */ __( 'New: %s', 'mantrabrain-starter-sites' ), list.group ) } value={ fresh } onChange={ setFresh } maxLength={ 100 } /><Button small icon="x" label={ __( 'Cancel', 'mantrabrain-starter-sites' ) } onClick={ () => setFresh( null ) } /></div> }
			</div>
			<div className="mantrio-entryform__fields">{ list.fields.map( ( f ) => <div key={ f.key } className={ [ 'long', 'gallery', 'choices', 'place' ].includes( f.type ) ? 'is-wide' : '' }><EntryValue field={ f } list={ list } error={ state.fields?.[ f.key ] } value={ e.values[ f.key ] } onChange={ ( v ) => setE( ( old ) => ( { ...old, values: { ...old.values, [ f.key ]: v } } ) ) } /></div> ) }</div>
			{ e.is_rich
				? <Notice action={ <Button small href={ e.edit } target="_blank">{ __( 'Open it', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'The description was made in the block editor, with more than text. Change it there.', 'mantrabrain-starter-sites' ) }</Notice>
				: <Text long rows={ 6 } label={ __( 'Description', 'mantrabrain-starter-sites' ) } value={ e.text } onChange={ set( 'text' ) } help={ __( 'An empty line begins a new paragraph.', 'mantrabrain-starter-sites' ) } /> }
			<div className="mantrio-entryform__last">
				<Toggle label={ __( 'Recommend it', 'mantrabrain-starter-sites' ) } help={ __( 'It gets a star and stands in "Entries you recommend".', 'mantrabrain-starter-sites' ) } checked={ e.star } onChange={ set( 'star' ) } />
				<Toggle label={ __( 'Show it', 'mantrabrain-starter-sites' ) } help={ list.live ? __( 'Off hides it from visitors.', 'mantrabrain-starter-sites' ) : __( 'Visitors see it after the launch.', 'mantrabrain-starter-sites' ) } checked={ e.visible } onChange={ set( 'visible' ) } />
			</div>
			{ id > 0 && <p className="mantrio-row">{ e.url && <Button small icon="external-link" href={ e.url } target="_blank">{ __( 'See it live', 'mantrabrain-starter-sites' ) }</Button> }<Button small icon="external-link" href={ e.edit } target="_blank">{ __( 'Open in the block editor', 'mantrabrain-starter-sites' ) }</Button></p> }
			<button type="submit" hidden />
		</form> }
		{ leave && <Confirm title={ __( 'Close without saving?', 'mantrabrain-starter-sites' ) } yes={ __( 'Close', 'mantrabrain-starter-sites' ) } danger onClose={ () => setLeave( false ) } onYes={ async () => onClose() }><p>{ __( 'What you have written here is lost.', 'mantrabrain-starter-sites' ) }</p></Confirm> }
	</Dialog>;
};

/* ---- Names and fields ---- */

const FieldRow = ( { field, i, count, put: change, move, remove } ) => {
	const [ open, setOpen ] = useState( ! field.key && ! field.label );
	const type = boot.lists.types.find( ( t ) => t.id === field.type );
	const more = [ 'choice', 'choices' ].includes( field.type ) ? 'choices' : [ 'number', 'price' ].includes( field.type ) ? 'unit' : '';
	const name = field.label || __( 'New field', 'mantrabrain-starter-sites' );
	return <li className={ open ? 'is-open' : '' }>
		<div className="mantrio-items__row">
			<button type="button" aria-expanded={ open } onClick={ () => setOpen( ! open ) }><Icon name={ open ? 'chevron-down' : 'chevron-right' } size={ 15 } /><span>{ name }</span><small>{ type?.label }{ field.card ? ' · ' + __( 'on cards', 'mantrabrain-starter-sites' ) : '' }{ field.filter ? ' · ' + __( 'filter', 'mantrabrain-starter-sites' ) : '' }</small></button>
			<Menu label={ sprintf( /* translators: %s: name */ __( 'More for %s', 'mantrabrain-starter-sites' ), name ) } items={ [
				i > 0 && { icon: 'arrow-up', label: __( 'Move up', 'mantrabrain-starter-sites' ), run: () => move( -1 ) },
				i < count - 1 && { icon: 'arrow-down', label: __( 'Move down', 'mantrabrain-starter-sites' ), run: () => move( 1 ) },
				{ icon: 'trash-2', label: __( 'Remove', 'mantrabrain-starter-sites' ), danger: true, run: remove },
			] } />
		</div>
		{ open && <div className="mantrio-items__body">
			<Text label={ __( 'Name', 'mantrabrain-starter-sites' ) } value={ field.label } onChange={ ( v ) => change( { label: v } ) } maxLength={ 60 } />
			{ field.key ? <p className="mantrio-muted">{ sprintf( /* translators: %s: type of a field, for example Number */ __( 'Holds: %s. For another type, add a new field.', 'mantrabrain-starter-sites' ), type?.label ) }</p> : <Select label={ __( 'What it holds', 'mantrabrain-starter-sites' ) } value={ field.type } onChange={ ( v ) => change( { type: v } ) } options={ boot.lists.types.map( ( t ) => [ t.id, t.label ] ) } /> }
			{ more === 'choices' && <Text long rows={ 4 } label={ __( 'Choices, one in each line', 'mantrabrain-starter-sites' ) } value={ Array.isArray( field.choices ) ? field.choices.join( '\n' ) : field.choices || '' } onChange={ ( v ) => change( { choices: v } ) } /> }
			{ more === 'unit' && <Text label={ __( 'After the number', 'mantrabrain-starter-sites' ) } value={ field.unit || '' } onChange={ ( v ) => change( { unit: v } ) } placeholder={ field.type === 'price' ? __( 'a month', 'mantrabrain-starter-sites' ) : 'km' } maxLength={ 20 } /> }
			{ type?.card && <Toggle label={ __( 'Stands on cards and rows', 'mantrabrain-starter-sites' ) } checked={ field.card } onChange={ ( v ) => change( { card: v } ) } /> }
			{ type?.filter && <Toggle label={ __( 'People can filter by it', 'mantrabrain-starter-sites' ) } checked={ field.filter } onChange={ ( v ) => change( { filter: v } ) } /> }
		</div> }
	</li>;
};

const SettingsDialog = ( { list, onClose, onSaved } ) => {
	const [ l, setL ] = useState( () => ( { ...clone( list ), fields: list.fields.map( ( f ) => ( { ...f, id: f.key } ) ) } ) );
	const [ state, setState ] = useState( {} );
	const [ gone, setGone ] = useState( false );
	const [ leave, setLeave ] = useState( false );
	const start = useRef( '' );
	start.current = start.current || JSON.stringify( l );
	const close = () => ( JSON.stringify( l ) !== start.current ? setLeave( true ) : onClose() );
	const set = ( key ) => ( v ) => setL( ( old ) => ( { ...old, [ key ]: v } ) );
	const fields = ( fn ) => setL( ( old ) => ( { ...old, fields: fn( [ ...old.fields ] ) } ) );
	const lost = list.fields.filter( ( f ) => ! l.fields.some( ( x ) => x.key === f.key ) );
	const dates = l.fields.filter( ( f ) => f.type === 'date' && f.key );
	const save = async () => {
		setState( { busy: true } );
		try {
			const next = await api( 'PUT', '/lists/' + list.id, { one: l.one, many: l.many, group: l.group, slug: l.slug, ask: l.ask, order: l.order, over: l.over, photo: l.photo, currency: l.currency, country: l.country, live: l.live, fields: l.fields.filter( ( f ) => f.label.trim() ) } );
			put( next );
			onSaved( next );
			onClose();
		} catch ( e ) {
			setState( { error: e.message } );
			setGone( false );
		}
	};
	return <Dialog title={ sprintf( /* translators: %s: name of a list */ __( '%s: names and fields', 'mantrabrain-starter-sites' ), list.many ) } onClose={ close } wide footer={ <>
		<Button onClick={ close }>{ __( 'Cancel', 'mantrabrain-starter-sites' ) }</Button>
		<Button kind="primary" busy={ state.busy } disabled={ ! l.one.trim() || ! l.many.trim() } onClick={ () => ( lost.length ? setGone( true ) : save() ) }>{ __( 'Save', 'mantrabrain-starter-sites' ) }</Button>
	</> }>
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
		<div className="mantrio-listset">
			<section>
				<h3>{ __( 'Fields', 'mantrabrain-starter-sites' ) }</h3>
				<p className="mantrio-muted">{ __( 'Every entry has a name, a category and a description. Add what else it needs.', 'mantrabrain-starter-sites' ) }</p>
				<ul className="mantrio-items">{ l.fields.map( ( f, i ) => <FieldRow key={ f.id } field={ f } i={ i } count={ l.fields.length } put={ ( part ) => fields( ( all ) => all.map( ( x ) => ( x.id === f.id ? { ...x, ...part } : x ) ) ) } move={ ( by ) => fields( ( all ) => {
					all.splice( i + by, 0, ...all.splice( i, 1 ) );
					return all;
				} ) } remove={ () => fields( ( all ) => all.filter( ( x ) => x.id !== f.id ) ) } /> ) }</ul>
				{ l.fields.length < 40 && <Button small icon="plus" onClick={ () => fields( ( all ) => [ ...all, { id: Math.random(), key: '', label: '', type: 'text', card: false, filter: false } ] ) }>{ __( 'Add a field', 'mantrabrain-starter-sites' ) }</Button> }
			</section>
			<section>
				<h3>{ __( 'Names', 'mantrabrain-starter-sites' ) }</h3>
				<Text label={ __( 'All of them', 'mantrabrain-starter-sites' ) } value={ l.many } onChange={ set( 'many' ) } maxLength={ 60 } />
				<Text label={ __( 'One of them', 'mantrabrain-starter-sites' ) } value={ l.one } onChange={ set( 'one' ) } maxLength={ 60 } />
				<Text label={ __( 'The categories are called', 'mantrabrain-starter-sites' ) } value={ l.group } onChange={ set( 'group' ) } maxLength={ 60 } />
				<Text label={ __( 'Address', 'mantrabrain-starter-sites' ) } value={ l.slug } onChange={ set( 'slug' ) } help={ boot.urls.home.replace( /^https?:\/\//, '' ) + l.slug + '/…' + ( list.live && l.slug !== list.slug ? ' ' + __( 'Links to the old address stop working.', 'mantrabrain-starter-sites' ) : '' ) } maxLength={ 60 } />
				<h3>{ __( 'On the page of an entry', 'mantrabrain-starter-sites' ) }</h3>
				<Text label={ __( 'Title of the contact form', 'mantrabrain-starter-sites' ) } value={ l.ask } onChange={ set( 'ask' ) } maxLength={ 80 } help={ __( 'Leave it empty for no form. The message already says which entry it is about.', 'mantrabrain-starter-sites' ) } />
				<h3>{ __( 'More', 'mantrabrain-starter-sites' ) }</h3>
				<Select label={ __( 'Order', 'mantrabrain-starter-sites' ) } value={ l.order } onChange={ set( 'order' ) } options={ [ [ 'newest', __( 'Newest first', 'mantrabrain-starter-sites' ) ], [ 'byname', __( 'By name', 'mantrabrain-starter-sites' ) ], ...( dates.length ? [ [ 'soonest', sprintf( /* translators: %s: name of a date */ __( '%s: soonest first', 'mantrabrain-starter-sites' ), dates[ 0 ].label ) ] ] : [] ) ] } />
				{ dates.length > 0 && <Select label={ __( 'Entries leave the list after', 'mantrabrain-starter-sites' ) } value={ l.over } onChange={ set( 'over' ) } options={ [ [ '', __( 'Never', 'mantrabrain-starter-sites' ) ], ...dates.map( ( f ) => [ f.key, f.label ] ) ] } /> }
				{ l.fields.some( ( f ) => f.type === 'price' ) && <Select label={ __( 'Currency', 'mantrabrain-starter-sites' ) } value={ l.currency } onChange={ set( 'currency' ) } options={ [ ...( boot.lists.currencies.some( ( c ) => c.id === l.currency ) ? [] : [ [ l.currency, l.currency ] ] ), ...boot.lists.currencies.map( ( c ) => [ c.id, c.id === c.sign ? c.id : `${ c.id } (${ c.sign })` ] ) ] } /> }
				{ list.kind === 'job' && <Text label={ __( 'Country, two letters', 'mantrabrain-starter-sites' ) } value={ l.country } onChange={ ( v ) => set( 'country' )( v.toUpperCase().replace( /[^A-Z]/g, '' ) ) } maxLength={ 2 } placeholder="US" help={ __( 'Job search of Google only takes jobs that say the country.', 'mantrabrain-starter-sites' ) } /> }
				<Toggle label={ __( 'Entries have photos', 'mantrabrain-starter-sites' ) } checked={ l.photo } onChange={ set( 'photo' ) } />
				<Toggle label={ __( 'Visitors can see it', 'mantrabrain-starter-sites' ) } help={ __( 'The launch of a page with this list switches it on.', 'mantrabrain-starter-sites' ) } checked={ l.live } onChange={ set( 'live' ) } />
			</section>
		</div>
		{ gone && <Confirm title={ sprintf( /* translators: %s: names of fields */ __( 'Take away: %s?', 'mantrabrain-starter-sites' ), lost.map( ( f ) => f.label ).join( ', ' ) ) } yes={ __( 'Take away', 'mantrabrain-starter-sites' ) } danger onClose={ () => setGone( false ) } onYes={ save }><p>{ __( 'The entries do not show it any more. What was written there stays stored and comes back with a field of the same name.', 'mantrabrain-starter-sites' ) }</p></Confirm> }
		{ leave && <Confirm title={ __( 'Close without saving?', 'mantrabrain-starter-sites' ) } yes={ __( 'Close', 'mantrabrain-starter-sites' ) } danger onClose={ () => setLeave( false ) } onYes={ async () => onClose() }><p>{ __( 'Your changes to the names and fields are lost.', 'mantrabrain-starter-sites' ) }</p></Confirm> }
	</Dialog>;
};

/* ---- A file with many entries ---- */

/* Rows of a file as spreadsheets write it. */
export const parseCsv = ( text ) => {
	const first = text.replace( /^\uFEFF/, '' );
	const head = first.split( /\r?\n/, 1 )[ 0 ];
	const sign = [ ',', ';', '\t' ].map( ( s ) => [ head.split( s ).length, s ] ).sort( ( a, b ) => b[ 0 ] - a[ 0 ] )[ 0 ][ 1 ];
	const rows = [];
	let row = [];
	let cell = '';
	let quoted = false;
	for ( let i = 0; i < first.length; i++ ) {
		const c = first[ i ];
		if ( quoted ) {
			if ( c === '"' && first[ i + 1 ] === '"' ) {
				cell += '"';
				i++;
			} else if ( c === '"' ) {
				quoted = false;
			} else {
				cell += c;
			}
		} else if ( c === '"' && cell === '' ) {
			quoted = true;
		} else if ( c === sign ) {
			row.push( cell );
			cell = '';
		} else if ( c === '\n' || c === '\r' ) {
			if ( c === '\r' && first[ i + 1 ] === '\n' ) {
				i++;
			}
			row.push( cell );
			rows.push( row );
			row = [];
			cell = '';
		} else {
			cell += c;
		}
	}
	if ( cell !== '' || row.length ) {
		row.push( cell );
		rows.push( row );
	}
	const full = rows.filter( ( r ) => r.some( ( c ) => c.trim() !== '' ) );
	// A quotation mark that is never closed swallows all lines after it.
	full.open = quoted;
	return full;
};
const readFile = async ( file ) => {
	const data = await file.arrayBuffer();
	try {
		return new TextDecoder( 'utf-8', { fatal: true } ).decode( data );
	} catch ( e ) {
		return new TextDecoder( 'windows-1252' ).decode( data );
	}
};
const plain = ( text ) => text.toLowerCase().normalize( 'NFD' ).replace( /[^a-z0-9]+/g, '' );
const alike = { title: [ 'name', 'title', 'headline' ], group: [ 'category', 'categories', 'type', 'kind' ], text: [ 'description', 'text', 'content', 'details', 'about' ], photo: [ 'photo', 'image', 'picture', 'imageurl', 'photourl' ] };

const ImportDialog = ( { list, onClose, onDone } ) => {
	const [ rows, setRows ] = useState( null );
	const [ match, setMatch ] = useState( {} );
	const [ photos, setPhotos ] = useState( true );
	const [ state, setState ] = useState( {} );
	const [ done, setDone ] = useState( null );
	const stop = useRef( false );
	const batch = useRef( '' );
	const targets = [ [ 'title', __( 'Name', 'mantrabrain-starter-sites' ) ], [ 'group', list.group ], [ 'text', __( 'Description', 'mantrabrain-starter-sites' ) ], ...( list.photo ? [ [ 'photo', __( 'Photo, as an address', 'mantrabrain-starter-sites' ) ] ] : [] ), ...list.fields.filter( ( f ) => ! [ 'photo', 'gallery' ].includes( f.type ) ).map( ( f ) => [ 'f:' + f.key, f.label ] ) ];
	const open = async ( file ) => {
		if ( ! file ) {
			return;
		}
		if ( file.size > 20 * 1024 * 1024 || /\.(xlsx?|ods|numbers)$/i.test( file.name ) ) {
			setState( { error: /\.(xlsx?|ods|numbers)$/i.test( file.name ) ? __( 'This is a file of a spreadsheet program. Open it there and save it as CSV, then choose that file.', 'mantrabrain-starter-sites' ) : __( 'This file is too large. Split it into parts of up to 20 MB.', 'mantrabrain-starter-sites' ) } );
			return;
		}
		const all = parseCsv( await readFile( file ) );
		if ( all.open ) {
			setState( { error: sprintf( /* translators: %d: number of a line */ __( 'A quotation mark in line %d of the table is never closed, so the lines after it cannot be told apart. Close it in the file and choose it again.', 'mantrabrain-starter-sites' ), all.length ) } );
			return;
		}
		if ( all.length < 2 ) {
			setState( { error: __( 'There is nothing in this file. The first line has the names of the columns, and every line after it is one entry.', 'mantrabrain-starter-sites' ) } );
			return;
		}
		const names = all[ 0 ].map( plain );
		const found = {};
		// Exact names first, so that "Type" of a field is not taken by the category.
		targets.forEach( ( [ key, label ] ) => {
			const at = names.indexOf( plain( label ) );
			at >= 0 && ! Object.values( found ).includes( at ) && ( found[ key ] = at );
		} );
		targets.forEach( ( [ key ] ) => {
			const at = key in found ? -1 : names.findIndex( ( n, i ) => ( n === plain( key.replace( 'f:', '' ) ) || ( alike[ key ] || [] ).includes( n ) ) && ! Object.values( found ).includes( i ) );
			at >= 0 && ( found[ key ] = at );
		} );
		setState( {} );
		setMatch( found );
		setRows( all );
	};
	const idAt = rows ? rows[ 0 ].findIndex( ( c ) => c.trim() === 'ID' ) : -1;
	const unused = rows ? rows[ 0 ].filter( ( name, i ) => name.trim() && i !== idAt && ! Object.values( match ).includes( i ) ) : [];
	const cell = ( row, key ) => ( match[ key ] === undefined ? '' : row[ match[ key ] ] || '' );
	const start = async () => {
		const body = rows.slice( 1 ).map( ( row, i ) => ( {
			line: i + 2,
			...( idAt >= 0 ? { id: Number( row[ idAt ] ) || 0 } : {} ),
			...Object.fromEntries( [ 'title', 'group', 'text', 'photo' ].filter( ( k ) => match[ k ] !== undefined ).map( ( k ) => [ k, cell( row, k ) ] ) ),
			values: Object.fromEntries( list.fields.filter( ( f ) => match[ 'f:' + f.key ] !== undefined ).map( ( f ) => [ f.key, cell( row, 'f:' + f.key ) ] ) ),
		} ) );
		const size = photos && match.photo !== undefined ? 3 : 25;
		const sum = { added: 0, changed: 0, notes: [], stopped: false };
		batch.current = Math.random().toString( 36 ).slice( 2, 12 ).padEnd( 10, '0' );
		stop.current = false;
		setState( { at: 0, of: body.length } );
		for ( let i = 0; i < body.length; i += size ) {
			if ( stop.current ) {
				sum.stopped = true;
				break;
			}
			try {
				const part = await api( 'POST', `/lists/${ list.id }/import`, { rows: body.slice( i, i + size ), batch: batch.current, photos } );
				sum.added += part.added;
				sum.changed += part.changed;
				sum.date = sum.date || part.date;
				sum.notes.push( ...part.notes );
				put( part.list );
			} catch ( e ) {
				sum.notes.push( sprintf( /* translators: 1, 2: numbers of lines, 3: reason */ __( 'It stopped at the lines %1$d to %2$d: %3$s', 'mantrabrain-starter-sites' ), i + 2, Math.min( i + size, body.length ) + 1, e.message ) );
				sum.stopped = true;
				break;
			}
			setState( { at: Math.min( i + size, body.length ), of: body.length } );
		}
		setState( {} );
		setDone( sum );
		onDone();
	};
	const undo = async () => {
		setState( { undoing: true } );
		try {
			for ( let left = 1; left; ) {
				const r = await api( 'DELETE', `/lists/${ list.id }/import/${ batch.current }` );
				put( r.list );
				left = r.left;
			}
			toast( __( 'The imported entries are gone again.', 'mantrabrain-starter-sites' ) );
			onDone();
			onClose();
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};
	const running = state.of !== undefined;
	return <Dialog title={ sprintf( /* translators: %s: name of a list */ __( '%s from a file', 'mantrabrain-starter-sites' ), list.many ) } onClose={ onClose } wide={ !! rows } locked={ running || state.undoing } footer={ done
		? <>{ done.added > 0 && <Button busy={ state.undoing } onClick={ undo }>{ __( 'Take it back', 'mantrabrain-starter-sites' ) }</Button> }<Button kind="primary" onClick={ onClose }>{ __( 'Done', 'mantrabrain-starter-sites' ) }</Button></>
		: running ? <Button onClick={ () => {
			stop.current = true;
		} }>{ __( 'Stop', 'mantrabrain-starter-sites' ) }</Button>
			: rows && <><Button onClick={ () => setRows( null ) }>{ __( 'Another file', 'mantrabrain-starter-sites' ) }</Button><Button kind="primary" disabled={ match.title === undefined && idAt < 0 } onClick={ start }>{ sprintf( /* translators: %d: number of entries */ _n( 'Bring in %d entry', 'Bring in %d entries', rows.length - 1, 'mantrabrain-starter-sites' ), rows.length - 1 ) }</Button></> }>
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
		{ ! rows && <>
			<p>{ __( 'Save your table as CSV: every spreadsheet program can do it. The first line has the names of the columns.', 'mantrabrain-starter-sites' ) }</p>
			<label className="mantrio-dropfile" onDragOver={ ( e ) => e.preventDefault() } onDrop={ ( e ) => {
				e.preventDefault();
				open( e.dataTransfer.files[ 0 ] );
			} }><Icon name="upload" size={ 24 } /><strong>{ __( 'Choose a CSV file', 'mantrabrain-starter-sites' ) }</strong><span>{ __( 'or drop it here', 'mantrabrain-starter-sites' ) }</span><input type="file" accept=".csv,.tsv,.txt,text/csv" onChange={ ( e ) => open( e.target.files[ 0 ] ) } /></label>
			<p className="mantrio-muted">{ __( 'To begin with the right columns, export this list and fill in the file. An exported file that you bring back changes the entries it came from.', 'mantrabrain-starter-sites' ) }</p>
		</> }
		{ rows && ! running && ! done && <>
			<p>{ __( 'Which column goes where? What is left out here is not taken in.', 'mantrabrain-starter-sites' ) }</p>
			{ idAt >= 0 && <Notice>{ __( 'The file has the numbers of entries (ID). Lines with a number of this list change that entry; the others become new ones.', 'mantrabrain-starter-sites' ) }</Notice> }
			{ match.title === undefined && idAt < 0 && <Notice kind="warning">{ __( 'Say which column has the name of an entry.', 'mantrabrain-starter-sites' ) }</Notice> }
			<div className="mantrio-match"><table>
				<thead><tr><th scope="col">{ __( 'In your list', 'mantrabrain-starter-sites' ) }</th><th scope="col">{ __( 'Column of the file', 'mantrabrain-starter-sites' ) }</th><th scope="col">{ __( 'First lines', 'mantrabrain-starter-sites' ) }</th></tr></thead>
				<tbody>{ targets.map( ( [ key, label ] ) => <tr key={ key }><th scope="row">{ label }</th><td><select aria-label={ sprintf( /* translators: %s: name of a field */ __( 'Column for %s', 'mantrabrain-starter-sites' ), label ) } value={ match[ key ] ?? '' } onChange={ ( e ) => {
					const next = { ...match };
					if ( e.target.value === '' ) {
						delete next[ key ];
					} else {
						next[ key ] = Number( e.target.value );
					}
					setMatch( next );
				} }><option value="">{ __( 'Leave out', 'mantrabrain-starter-sites' ) }</option>{ rows[ 0 ].map( ( name, i ) => <option key={ i } value={ i }>{ name || sprintf( /* translators: %d: number */ __( 'Column %d', 'mantrabrain-starter-sites' ), i + 1 ) }</option> ) }</select></td><td>{ rows.slice( 1, 4 ).map( ( r ) => cell( r, key ) ).filter( Boolean ).map( ( v, i ) => <span key={ i }>{ v.slice( 0, 60 ) }</span> ) }</td></tr> ) }</tbody>
			</table></div>
			{ unused.length > 0 && <p className="mantrio-muted">{ sprintf( /* translators: %s: names of columns */ __( 'Not taken in: %s', 'mantrabrain-starter-sites' ), unused.join( ', ' ) ) }</p> }
			{ match.photo !== undefined && <Toggle label={ __( 'Fetch the photos', 'mantrabrain-starter-sites' ) } help={ __( 'They are copied from their addresses to your media library. Take only photos you may use.', 'mantrabrain-starter-sites' ) } checked={ photos } onChange={ setPhotos } /> }
		</> }
		{ running && <div className="mantrio-importing"><progress value={ state.at } max={ state.of } aria-label={ __( 'Progress', 'mantrabrain-starter-sites' ) } /><p role="status">{ sprintf( /* translators: 1, 2: numbers */ __( '%1$d of %2$d', 'mantrabrain-starter-sites' ), state.at, state.of ) }</p></div> }
		{ done && <>
			<Notice kind={ done.stopped ? 'warning' : 'success' }>{ sprintf( /* translators: %d: number */ _n( '%d new entry', '%d new entries', done.added, 'mantrabrain-starter-sites' ), done.added ) + ( done.changed ? ', ' + sprintf( /* translators: %d: number */ __( '%d changed', 'mantrabrain-starter-sites' ), done.changed ) : '' ) + '.' }</Notice>
			{ done.date && <Notice>{ done.date }</Notice> }
			{ done.notes.length > 0 && <><h3>{ __( 'What did not fit', 'mantrabrain-starter-sites' ) }</h3><ul className="mantrio-importnotes">{ done.notes.slice( 0, 100 ).map( ( n, i ) => <li key={ i }>{ n }</li> ) }{ done.notes.length > 100 && <li>{ sprintf( /* translators: %d: number */ __( 'and %d more', 'mantrabrain-starter-sites' ), done.notes.length - 100 ) }</li> }</ul></> }
			{ done.changed > 0 && <p className="mantrio-muted">{ __( '"Take it back" removes the new entries. Changed ones have their earlier versions in the block editor.', 'mantrabrain-starter-sites' ) }</p> }
		</> }
	</Dialog>;
};

const CodeDialog = ( { list, onClose } ) => {
	const [ code, setCode ] = useState( '' );
	const [ error, setError ] = useState( '' );
	useEffect( () => {
		api( 'GET', `/lists/${ list.id }/code` ).then( ( d ) => setCode( d.code ) ).catch( ( e ) => setError( e.message ) );
	}, [] );
	return <Dialog title={ __( 'Your entries without this plugin', 'mantrabrain-starter-sites' ) } onClose={ onClose } wide footer={ <Button kind="primary" icon="copy" disabled={ ! code } onClick={ async () => {
		try {
			await window.navigator.clipboard.writeText( code );
		} catch ( e ) {
			// Without https the browser only copies what is selected.
			document.getElementById( 'mantrio-listcode' ).select();
			document.execCommand( 'copy' );
		}
		toast( __( 'Copied.', 'mantrabrain-starter-sites' ) );
	} }>{ __( 'Copy', 'mantrabrain-starter-sites' ) }</Button> }>
		<p>{ sprintf( /* translators: %s: name of a file */ __( 'The entries are ordinary content of your WordPress and stay when Mantrio goes. Only their pages would be gone. Save this as a file named %s in the folder wp-content/mu-plugins, and they stay, too, with a table of their facts.', 'mantrabrain-starter-sites' ), list.slug + '.php' ) }</p>
		{ error && <Notice kind="error">{ error }</Notice> }
		<textarea id="mantrio-listcode" className="mantrio-code" readOnly rows={ 16 } value={ code } aria-label={ __( 'Code', 'mantrabrain-starter-sites' ) } />
	</Dialog>;
};

/* ---- The panel ---- */

const OneList = ( { list, doc, add, redraw, onGone, isNew } ) => {
	const { lists } = useStore();
	const [ data, setData ] = useState( null );
	const [ find, setFind ] = useState( '' );
	const [ error, setError ] = useState( '' );
	const [ dialog, setDialog ] = useState( isNew ? { type: 'settings' } : null );
	const [ busy, setBusy ] = useState( '' );
	const run = useRef( 0 );
	const load = async ( page = 1 ) => {
		const now = ++run.current;
		try {
			const next = await api( 'GET', `/lists/${ list.id }/entries?page=${ page }&find=${ encodeURIComponent( find ) }` );
			if ( now === run.current ) {
				setData( ( old ) => ( { ...next, page, rows: page > 1 ? [ ...old.rows, ...next.rows ] : next.rows } ) );
				setError( '' );
			}
		} catch ( e ) {
			now === run.current && setError( e.message );
		}
	};
	useEffect( () => {
		const wait = setTimeout( load, find ? 300 : 0 );
		return () => clearTimeout( wait );
	}, [ find, list.id, list.total ] );
	const fresh = () => {
		load();
		redraw();
	};
	const work = ( name, fn ) => async () => {
		setBusy( name );
		try {
			await fn();
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
		}
		setBusy( '' );
	};
	const remove = async ( id ) => {
		const row = data?.rows.find( ( r ) => r.id === id );
		try {
			const done = await api( 'DELETE', `/lists/${ list.id }/entries/${ id }` );
			put( done.list );
			fresh();
			toast( sprintf( /* translators: %s: name of an entry */ __( '%s is removed.', 'mantrabrain-starter-sites' ), row?.title || list.one ), done.can_restore ? { action: { label: __( 'Undo', 'mantrabrain-starter-sites' ), run: async () => {
				put( await api( 'POST', `/lists/${ list.id }/entries/${ id }/restore` ) );
				fresh();
			} } } : {} );
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
		}
	};
	const can = lists.can_change;
	const ways = [ [ 'list-search', 'layout-grid' ], [ 'list-filter', 'list' ], [ 'list-cards', 'layout-grid' ], [ 'list-featured', 'star' ], [ 'list-rows', 'menu' ], [ 'list-table', 'list' ], [ 'list-find', 'search' ] ].filter( ( [ s ] ) => sectionBySlug[ s ] );
	return <>
		<div className="mantrio-listhead">
			<Button kind="primary" icon="plus" onClick={ () => setDialog( { type: 'entry', id: 0 } ) }>{ sprintf( /* translators: %s: what one entry of a list is called, for example Property */ __( 'New: %s', 'mantrabrain-starter-sites' ), list.one ) }</Button>
			<Menu label={ sprintf( /* translators: %s: name */ __( 'More for %s', 'mantrabrain-starter-sites' ), list.many ) } items={ [
				can && { icon: 'settings', label: __( 'Names and fields', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'settings' } ) },
				{ icon: 'upload', label: __( 'Bring in a file (CSV)', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'import' } ) },
				list.total > 0 && { icon: 'download', label: __( 'Save as a file (CSV)', 'mantrabrain-starter-sites' ), href: list.export },
				{ icon: 'external-link', label: __( 'All entries in WordPress', 'mantrabrain-starter-sites' ), href: list.table, blank: true },
				{ icon: 'external-link', label: __( 'Categories', 'mantrabrain-starter-sites' ), href: list.terms, blank: true },
				list.url && { icon: 'eye', label: __( 'See it live', 'mantrabrain-starter-sites' ), href: list.url, blank: true },
				can && { icon: 'code', label: __( 'Without this plugin', 'mantrabrain-starter-sites' ), run: () => setDialog( { type: 'code' } ) },
				can && { icon: 'trash-2', label: __( 'Remove this list', 'mantrabrain-starter-sites' ), danger: true, run: () => setDialog( { type: 'remove' } ) },
			] } />
		</div>
		{ list.samples > 0 && <div className="mantrio-soon"><Icon name="info" size={ 18 } /><div><p>{ sprintf( /* translators: %d: number of samples */ __( '%d samples show how it looks. A sample you change becomes yours.', 'mantrabrain-starter-sites' ), list.samples ) }</p><div className="mantrio-row"><Button small busy={ busy === 'samples' } onClick={ work( 'samples', async () => {
			put( await api( 'DELETE', `/lists/${ list.id }/samples` ) );
			fresh();
		} ) }>{ __( 'Remove samples', 'mantrabrain-starter-sites' ) }</Button></div></div></div> }
		{ error && <Notice kind="error" action={ <Button small onClick={ () => load() }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button> }>{ error }</Notice> }
		{ ( list.total > 8 || find ) && <input className="mantrio-listsearch" type="search" value={ find } onChange={ ( e ) => setFind( e.target.value ) } placeholder={ sprintf( /* translators: %d: number of entries */ __( 'Search in %d entries', 'mantrabrain-starter-sites' ), list.total ) } aria-label={ __( 'Search entries', 'mantrabrain-starter-sites' ) } /> }
		{ ! data && ! error && <Spinner /> }
		{ data && data.rows.length > 0 && <ul className="mantrio-entrylist">{ data.rows.map( ( r ) => <li key={ r.id }><button type="button" onClick={ () => setDialog( { type: 'entry', id: r.id } ) }>
			{ list.photo && ( r.image ? <img src={ r.image } alt="" loading="lazy" /> : <i><Icon name="image" size={ 17 } /></i> ) }
			<span><b>{ r.title }{ r.star && <Icon name="star" size={ 13 } /> }</b><small>{ [ r.sample && __( 'Sample', 'mantrabrain-starter-sites' ), r.status !== 'publish' && __( 'Hidden', 'mantrabrain-starter-sites' ), r.facts ].filter( Boolean ).join( ' · ' ) }</small></span>
		</button></li> ) }</ul> }
		{ data && ! data.rows.length && <p className="mantrio-muted">{ find ? __( 'No entry with these words.', 'mantrabrain-starter-sites' ) : __( 'No entries yet. Write the first one, or bring in a file with many.', 'mantrabrain-starter-sites' ) }</p> }
		{ data && data.rows.length < data.total && <Button small busy={ busy === 'more' } onClick={ work( 'more', () => load( data.page + 1 ) ) }>{ __( 'Show more', 'mantrabrain-starter-sites' ) }</Button> }
		<h3>{ __( 'Show it on this page', 'mantrabrain-starter-sites' ) }</h3>
		{ ! list.live && <p className="mantrio-muted">{ __( 'Visitors see this list after you launch a page with it.', 'mantrabrain-starter-sites' ) }</p> }
		<div className="mantrio-show">{ ways.map( ( [ s, icon ] ) => <button key={ s } type="button" onClick={ () => add( s, list.id ) }><Icon name={ icon } size={ 15 } />{ sectionBySlug[ s ].title }</button> ) }</div>

		{ dialog?.type === 'entry' && <EntryDialog list={ list } id={ dialog.id } onClose={ () => setDialog( null ) } onSaved={ fresh } onRemove={ remove } /> }
		{ dialog?.type === 'settings' && <SettingsDialog list={ list } onClose={ () => setDialog( null ) } onSaved={ fresh } /> }
		{ dialog?.type === 'import' && <ImportDialog list={ list } onClose={ () => setDialog( null ) } onDone={ fresh } /> }
		{ dialog?.type === 'code' && <CodeDialog list={ list } onClose={ () => setDialog( null ) } /> }
		{ dialog?.type === 'remove' && <RemoveDialog list={ list } doc={ doc } onClose={ () => setDialog( null ) } onGone={ onGone } /> }
	</>;
};

const RemoveDialog = ( { list, doc, onClose, onGone } ) => {
	const used = doc.pages.filter( ( p ) => p.sections.some( ( s ) => isList( s.section ) && ( s.data.list === list.id || ( ! s.data.list && store.lists.lists[ 0 ].id === list.id ) ) ) ).map( ( p ) => p.title );
	const [ entries, setEntries ] = useState( list.total === list.samples );
	return <Confirm title={ sprintf( /* translators: %s: name of a list */ __( 'Remove the list "%s"?', 'mantrabrain-starter-sites' ), list.many ) } yes={ __( 'Remove', 'mantrabrain-starter-sites' ) } danger onClose={ onClose } onYes={ async () => {
		let answer;
		do {
			answer = await api( 'DELETE', `/lists/${ list.id }${ entries ? '?entries=1' : '' }` );
		} while ( answer.left > 0 );
		update( { lists: answer } );
		onGone();
	} }>
		<p>{ __( 'The page of each entry goes, and visitors do not see the sections with this list any more.', 'mantrabrain-starter-sites' ) }{ used.length > 0 && ' ' + sprintf( /* translators: %s: titles of pages */ __( 'On this website it stands on: %s.', 'mantrabrain-starter-sites' ), used.join( ', ' ) ) }</p>
		{ list.total > 0 && <Toggle label={ sprintf( /* translators: %d: number of entries */ _n( 'Also delete its %d entry for good', 'Also delete its %d entries for good', list.total, 'mantrabrain-starter-sites' ), list.total ) } help={ __( 'Off keeps them stored. They come back when you make the same kind of list again.', 'mantrabrain-starter-sites' ) } checked={ entries } onChange={ setEntries } /> }
	</Confirm>;
};

export const ListsPanel = ( { doc, add, redraw } ) => {
	const { lists } = useStore();
	const [ open, setOpen ] = useState( '' );
	const [ fresh, setFresh ] = useState( '' );
	const [ choose, setChoose ] = useState( false );
	const [ busy, setBusy ] = useState( '' );
	const soon = lists.can_change ? planned( doc, lists ) : [];
	const all = lists.lists;
	const list = all.find( ( l ) => l.id === open ) || ( all.length === 1 && ! soon.length ? all[ 0 ] : null );
	const many = all.length + soon.length > 1;
	const begin = async ( kind, samples ) => {
		setBusy( kind.id );
		try {
			await make( kind.id, {}, samples );
			setOpen( kind.id );
			redraw();
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
		}
		setBusy( '' );
	};
	return <>
		{ ! list && ! all.length && ! soon.length && <p className="mantrio-muted">{ __( 'Many entries of one kind: homes, jobs, places. People can search and filter them, and each one has its own page.', 'mantrabrain-starter-sites' ) }</p> }
		{ many && <ul className="mantrio-listtabs">{ all.map( ( l ) => <li key={ l.id }><button type="button" aria-expanded={ list?.id === l.id } onClick={ () => setOpen( list?.id === l.id ? '' : l.id ) }><Icon name={ l.icon } size={ 17 } /><span>{ l.many }</span><small>{ l.total }</small></button></li> ) }</ul> }
		{ ! list && soon.map( ( k ) => <div key={ k.id } className="mantrio-soon"><Icon name={ k.icon } size={ 20 } /><div><strong>{ k.many }</strong><p>{ __( 'Your pages show samples so far. Start the list to write your own entries, or leave it to the launch.', 'mantrabrain-starter-sites' ) }</p>
			<div className="mantrio-row"><Button small kind="primary" busy={ busy === k.id } disabled={ !! busy } onClick={ () => begin( k, true ) }>{ __( 'Start this list', 'mantrabrain-starter-sites' ) }</Button><Button small kind="ghost" disabled={ !! busy } onClick={ () => begin( k, false ) }>{ __( 'Without samples', 'mantrabrain-starter-sites' ) }</Button></div></div></div> ) }
		{ list && <OneList key={ list.id } list={ list } doc={ doc } add={ add } redraw={ redraw } isNew={ fresh === list.id } onGone={ () => {
			setOpen( '' );
			redraw();
		} } /> }
		{ lists.can_change && <div className={ list ? 'mantrio-listmore' : '' }><Button small={ !! list } kind={ all.length || soon.length ? 'plain' : 'primary' } icon="plus" onClick={ () => setChoose( true ) }>{ __( 'New list', 'mantrabrain-starter-sites' ) }</Button></div> }
		{ choose && lists.can_change && <Kinds onClose={ () => setChoose( false ) } onMade={ ( l ) => {
			setChoose( false );
			setFresh( l.kind === 'entry' ? l.id : '' );
			setOpen( l.id );
			redraw();
		} } /> }
	</>;
};
