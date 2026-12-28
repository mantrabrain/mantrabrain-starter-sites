/* The menu of the website: its pages, links, headings and lists that fill themselves, in up to three levels. */
import { useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf, api, boot, uid, titleOf } from './core.js';
import { linkTo } from './library.jsx';
import { Button, Choice, Dialog, Icon, Menu, Select, Spinner, Text, Toggle, cx } from './ui.jsx';

const icons = { page: 'file-text', link: 'link', title: 'heading', fill: 'refresh-cw' };

/* The rows as the server reads them, see Menu::rows(): without pages that are gone, with new ones at the end. */
export const menuRows = ( doc ) => {
	const pages = doc.pages.filter( ( p ) => p.menu ).map( ( p ) => p.id );
	const known = new Set();
	const gone = [];
	const rows = [];
	( doc.menu || [] ).forEach( ( row ) => {
		while ( gone.length && row.level <= gone[ gone.length - 1 ] ) {
			gone.pop();
		}
		if ( row.kind === 'page' ) {
			known.add( row.page );
			if ( ! pages.includes( row.page ) ) {
				gone.push( row.level );
				return;
			}
		}
		rows.push( { ...row, level: row.level - gone.length } );
	} );
	pages.forEach( ( page ) => known.has( page ) || rows.push( { id: 'p' + page, kind: 'page', level: 0, label: '', page } ) );
	return rows;
};

/* A website with one page, whose menu leads to its sections by itself. See Menu::is_auto(). */
export const isAuto = ( doc ) => !! doc.auto_menu && doc.scope === 'site' && doc.pages.length === 1 && !! doc.pages[ 0 ].menu && ! doc.menu?.length;

const AutoMenu = ( { doc, change } ) => {
	const [ rows, setRows ] = useState( null );
	useEffect( () => {
		let gone = false;
		const wait = setTimeout( () => api( 'POST', '/menu', { site: doc } ).then( ( d ) => gone || setRows( d.rows ) ).catch( () => gone || setRows( [] ) ), rows ? 600 : 0 );
		return () => {
			gone = true;
			clearTimeout( wait );
		};
	}, [ doc ] );
	/* From here on it is a menu like any other. The page itself is not in it; the name of the website leads there. */
	const take = ( menu ) => change( ( d ) => {
		d.menu = menu;
		if ( menu.length ) {
			d.pages[ 0 ].menu = false;
		}
		delete d.auto_menu;
	} );
	return <fieldset className="mantrio-items mantrio-menurows is-auto">
		<legend>{ __( 'Menu', 'mantrabrain-starter-sites' ) }</legend>
		<Toggle label={ __( 'The menu makes itself', 'mantrabrain-starter-sites' ) } help={ __( 'Your website has one page, so the menu leads to its sections. It follows when you change them.', 'mantrabrain-starter-sites' ) } checked onChange={ () => take( [] ) } />
		{ ! rows && <Spinner /> }
		{ rows && ! rows.length && <p className="mantrio-muted">{ __( 'It appears as soon as the page has two sections or more below the first one.', 'mantrabrain-starter-sites' ) }</p> }
		{ rows?.length > 0 && <>
			<ul className="mantrio-automenu">{ rows.map( ( r ) => <li key={ r.id }><Icon name="link" size={ 15 } />{ r.label }</li> ) }</ul>
			<Button small icon="pencil" onClick={ () => take( rows ) }>{ __( 'Arrange it myself', 'mantrabrain-starter-sites' ) }</Button>
		</> }
	</fieldset>;
};

/* What stood below an entry that goes moves up in its place. */
export const withoutRow = ( rows, is ) => {
	const gone = [];
	return rows.flatMap( ( row ) => {
		while ( gone.length && row.level <= gone[ gone.length - 1 ] ) {
			gone.pop();
		}
		const level = row.level - gone.length;
		if ( is( row ) ) {
			gone.push( row.level );
			return [];
		}
		return [ { ...row, level } ];
	} );
};

/* A row and everything below it. */
const branch = ( rows, i ) => {
	let end = i + 1;
	while ( end < rows.length && rows[ end ].level > rows[ i ].level ) {
		end++;
	}
	return end;
};
const depth = ( rows, i ) => Math.max( ...rows.slice( i, branch( rows, i ) ).map( ( r ) => r.level ) ) - rows[ i ].level;
/* The entry of the header a row belongs to. */
const topOf = ( rows, i ) => {
	while ( i > 0 && rows[ i ].level ) {
		i--;
	}
	return rows[ i ];
};

const nameOf = ( doc, row ) => row.label || ( row.kind === 'page' ? doc.pages.find( ( p ) => p.id === row.page )?.title : row.kind === 'fill' ? boot.menu_fills.find( ( f ) => f.id === row.from )?.name || __( 'A list that fills itself', 'mantrabrain-starter-sites' ) : __( 'Without a name', 'mantrabrain-starter-sites' ) );

export const MenuEditor = ( props ) => ( isAuto( props.doc ) ? <AutoMenu { ...props } /> : <Rows { ...props } /> );

const Rows = ( { doc, change, peek, LinkField, PhotoField } ) => {
	const [ open, setOpen ] = useState( '' );
	const [ drag, setDrag ] = useState( '' );
	const [ over, setOver ] = useState( null );
	const [ adding, setAdding ] = useState( null );
	const [ placing, setPlacing ] = useState( false );
	const close = () => {
		setAdding( null );
		setPlacing( false );
	};
	const rows = menuRows( doc );
	useEffect( () => () => peek( '' ), [] );
	const box = useRef( null );
	useEffect( () => {
		open && box.current?.querySelector( '.is-open' )?.scrollIntoView( { block: 'nearest' } );
	}, [ open ] );
	const put = ( next, key, more ) => change( ( d ) => {
		d.menu = next;
		more && more( d );
	}, key ? { key: 'menu' + key } : {} );
	const set = ( i, part, key ) => put( rows.map( ( r, n ) => ( n === i ? { ...r, ...part } : r ) ), key );
	const show = ( id, i ) => {
		setOpen( id );
		peek( id && i !== undefined ? topOf( rows, i ).id : '' );
	};
	/* Take a row with everything below it to another place. */
	const move = ( from, to, level ) => {
		const end = branch( rows, from );
		if ( to > from && to < end ) {
			return;
		}
		const part = rows.slice( from, end );
		const by = Math.min( level, 2 - depth( rows, from ) ) - rows[ from ].level;
		const rest = [ ...rows.slice( 0, from ), ...rows.slice( end ) ];
		const at = to > from ? to - part.length : to;
		const most = at ? rest[ at - 1 ].level + 1 : 0;
		const shift = Math.min( by, most - rows[ from ].level );
		put( [ ...rest.slice( 0, at ), ...part.map( ( r ) => ( { ...r, level: Math.max( 0, r.level + shift ) } ) ), ...rest.slice( at ) ] );
	};
	const before = ( i ) => {
		let n = i - 1;
		while ( n >= 0 && rows[ n ].level > rows[ i ].level ) {
			n--;
		}
		return n >= 0 && rows[ n ].level === rows[ i ].level ? n : -1;
	};
	const add = ( list, more ) => {
		const { at, level } = adding.at === undefined ? { at: rows.length, level: 0 } : adding;
		const fresh = list.map( ( r ) => ( { id: uid(), label: '', ...r, level: Math.min( 2, r.level + level ) } ) );
		const next = [ ...rows.slice( 0, at ), ...fresh, ...rows.slice( at ) ];
		put( next, '', more );
		close();
		setOpen( fresh[ 0 ].id );
		peek( topOf( next, at ).id );
	};
	const where = ( e, i ) => {
		const box = e.currentTarget.getBoundingClientRect();
		const from = rows.findIndex( ( r ) => r.id === drag );
		if ( from < 0 || ( i >= from && i < branch( rows, from ) ) ) {
			return null;
		}
		const part = ( e.clientY - box.top ) / box.height;
		// The middle of a row means: below this entry.
		return part < .3 ? { i, how: 'before', to: i, level: rows[ i ].level } : part < .7 && rows[ i ].level < 2 ? { i, how: 'in', to: i + 1, level: rows[ i ].level + 1 } : { i, how: 'after', to: branch( rows, i ), level: rows[ i ].level };
	};
	const free = doc.pages.filter( ( p ) => ! p.menu );
	return <fieldset className="mantrio-items mantrio-menurows" ref={ box }>
		<legend>{ __( 'Menu', 'mantrabrain-starter-sites' ) }</legend>
		{ rows.map( ( row, i ) => {
			const name = nameOf( doc, row );
			const end = branch( rows, i );
			const has = end > i + 1;
			const twin = before( i );
			const next = end < rows.length && rows[ end ].level === row.level ? end : -1;
			return <div key={ row.id } className={ cx( open === row.id && 'is-open', drag === row.id && 'is-dragged' ) } style={ { '--level': row.level } } data-over={ over?.i === i ? over.how : undefined }>
				<div className="mantrio-items__row" draggable onDragStart={ ( e ) => {
					e.dataTransfer.setData( 'text/plain', row.id );
					e.dataTransfer.effectAllowed = 'move';
					setDrag( row.id );
				} } onDragEnd={ () => {
					setDrag( '' );
					setOver( null );
				} } onDragOver={ ( e ) => {
					const spot = where( e, i );
					spot && e.preventDefault();
					( spot?.i !== over?.i || spot?.how !== over?.how ) && setOver( spot );
				} } onDrop={ ( e ) => {
					e.preventDefault();
					const spot = where( e, i );
					spot && move( rows.findIndex( ( r ) => r.id === drag ), spot.to, spot.level );
					setDrag( '' );
					setOver( null );
				} }>
					<button type="button" aria-expanded={ open === row.id } onClick={ () => ( open === row.id ? show( '' ) : show( row.id, i ) ) }><Icon name={ icons[ row.kind ] } size={ 15 } /><span>{ name }</span>{ has && row.level === 0 && <small>{ row.wide ? __( 'wide', 'mantrabrain-starter-sites' ) : __( 'list', 'mantrabrain-starter-sites' ) }</small> }</button>
					<Menu label={ sprintf( __( 'More for %s', 'mantrabrain-starter-sites' ), name ) } items={ [
						twin >= 0 && { icon: 'arrow-up', label: __( 'Move up', 'mantrabrain-starter-sites' ), run: () => move( i, twin, row.level ) },
						next >= 0 && { icon: 'arrow-down', label: __( 'Move down', 'mantrabrain-starter-sites' ), run: () => move( i, branch( rows, next ), row.level ) },
						twin >= 0 && row.level + depth( rows, i ) < 2 && { icon: 'arrow-right', label: sprintf( /* translators: %s: name of an entry of the menu */ __( 'Put it below "%s"', 'mantrabrain-starter-sites' ), nameOf( doc, rows[ twin ] ) ), run: () => move( i, i, row.level + 1 ) },
						row.level > 0 && { icon: 'arrow-left', label: __( 'One level up', 'mantrabrain-starter-sites' ), run: () => {
							// It stands behind the entry it was below.
							let up = i - 1;
							while ( rows[ up ].level >= row.level ) {
								up--;
							}
							move( i, branch( rows, up ), row.level - 1 );
						} },
						row.level < 2 && row.kind !== 'fill' && { icon: 'plus', label: __( 'Add something below it', 'mantrabrain-starter-sites' ), run: () => setAdding( { at: end, level: row.level + 1 } ) },
						has && { icon: 'trash-2', label: __( 'Remove with everything below it', 'mantrabrain-starter-sites' ), danger: true, run: () => {
							const gone = rows.slice( i, end ).map( ( r ) => r.page ).filter( Boolean );
							put( rows.filter( ( r, n ) => n < i || n >= end ), '', ( d ) => d.pages.forEach( ( p ) => {
								p.menu = p.menu && ! gone.includes( p.id );
							} ) );
							show( '' );
						} },
						{ icon: has ? 'arrow-up' : 'trash-2', label: has ? __( 'Remove only this entry', 'mantrabrain-starter-sites' ) : row.kind === 'page' ? __( 'Take out of the menu', 'mantrabrain-starter-sites' ) : __( 'Remove', 'mantrabrain-starter-sites' ), danger: true, run: () => {
							// What stood below it moves up.
							put( rows.filter( ( r, n ) => n !== i ).map( ( r, n ) => ( n >= i && n < end - 1 ? { ...r, level: r.level - 1 } : r ) ), '', row.kind === 'page' ? ( d ) => {
								d.pages.find( ( p ) => p.id === row.page ).menu = false;
							} : null );
							show( '' );
						} },
					] } />
				</div>
				{ open === row.id && <div className="mantrio-items__body">
					{ row.kind !== 'fill' && <Text label={ row.kind === 'page' ? __( 'Name in the menu, when it should differ from the page', 'mantrabrain-starter-sites' ) : __( 'Name', 'mantrabrain-starter-sites' ) } value={ row.label } placeholder={ row.kind === 'page' ? doc.pages.find( ( p ) => p.id === row.page )?.title : '' } onChange={ ( v ) => set( i, { label: v }, row.id + 'l' ) } /> }
					{ row.kind === 'link' && <LinkField label={ __( 'Leads to', 'mantrabrain-starter-sites' ) } value={ row.url || '' } doc={ doc } onChange={ ( v ) => set( i, { url: v }, row.id + 'u' ) } /> }
					{ row.kind === 'fill' && <Select label={ __( 'What stands here', 'mantrabrain-starter-sites' ) } value={ row.from } onChange={ ( v ) => set( i, { from: v } ) } options={ boot.menu_fills.map( ( f ) => [ f.id, f.name ] ) } /> }
					{ row.kind === 'fill' && <p className="mantrio-muted">{ __( 'New categories appear here by themselves.', 'mantrabrain-starter-sites' ) }</p> }
					{ row.kind === 'title' && ! has && <p className="mantrio-muted">{ __( 'A heading leads nowhere itself. Put something below it.', 'mantrabrain-starter-sites' ) }</p> }
					{ row.level > 0 && row.kind !== 'fill' && <Text label={ __( 'A few words below it', 'mantrabrain-starter-sites' ) } value={ row.note || '' } onChange={ ( v ) => set( i, { note: v }, row.id + 'n' ) } /> }
					{ row.level === 0 && has && <>
						<Choice label={ __( 'It opens as', 'mantrabrain-starter-sites' ) } value={ row.wide ? 'wide' : 'list' } onChange={ ( v ) => set( i, { wide: v === 'wide' } ) } options={ [ [ 'list', __( 'List', 'mantrabrain-starter-sites' ) ], [ 'wide', __( 'Wide area', 'mantrabrain-starter-sites' ) ] ] } help={ row.wide ? __( 'What stands two levels below makes columns: a heading with its links.', 'mantrabrain-starter-sites' ) : '' } />
						{ row.wide && <PhotoField label={ __( 'Photo at the side', 'mantrabrain-starter-sites' ) } value={ row.photo || '' } onChange={ ( v ) => set( i, { photo: v } ) } /> }
						{ row.wide && row.photo ? <Text label={ __( 'Words below the photo', 'mantrabrain-starter-sites' ) } value={ row.promo || '' } onChange={ ( v ) => set( i, { promo: v }, row.id + 'p' ) } /> : null }
						{ row.wide && row.photo ? <Button small icon="trash-2" onClick={ () => set( i, { photo: '', promo: '' } ) }>{ __( 'Remove the photo', 'mantrabrain-starter-sites' ) }</Button> : null }
					</> }
					{ row.level < 2 && row.kind !== 'fill' && <Button small icon="plus" onClick={ () => setAdding( { at: end, level: row.level + 1 } ) }>{ __( 'Add something below it', 'mantrabrain-starter-sites' ) }</Button> }
				</div> }
			</div>;
		} ) }
		<Button small icon="plus" onClick={ () => setAdding( {} ) }>{ __( 'Add to the menu', 'mantrabrain-starter-sites' ) }</Button>
		<p className="mantrio-muted">{ __( 'Drag an entry onto another one, and it opens below it. On phones the menu becomes a list by itself.', 'mantrabrain-starter-sites' ) }</p>
		{ doc.scope === 'site' && doc.pages.length === 1 && ( ! rows.length || ( rows.length === 1 && rows[ 0 ].kind === 'page' && ! doc.menu?.length ) ) && doc.pages[ 0 ].sections.length > 2 && <Button small icon="wand-sparkles" onClick={ () => change( ( d ) => {
			d.menu = [];
			d.auto_menu = true;
			d.pages[ 0 ].menu = true;
		} ) }>{ __( 'Make a menu from the sections', 'mantrabrain-starter-sites' ) }</Button> }
		{ adding && placing && <Dialog title={ __( 'To which place should it lead?', 'mantrabrain-starter-sites' ) } onClose={ close }>
			{ doc.pages.filter( ( p ) => p.sections.length ).map( ( p ) => <div key={ p.id }>
				<h3>{ p.title }</h3>
				<ul className="mantrio-left">{ p.sections.map( ( s ) => <li key={ s.id }><button type="button" onClick={ () => add( [ { kind: 'link', level: 0, label: titleOf( s ).slice( 0, 80 ), url: linkTo( p, s ) } ] ) }><Icon name="map-pin" size={ 16 } /><span>{ titleOf( s ) }</span></button></li> ) }</ul>
			</div> ) }
		</Dialog> }
		{ adding && ! placing && <Dialog title={ __( 'What should stand in the menu?', 'mantrabrain-starter-sites' ) } onClose={ close }>
			<div className="mantrio-parts">
				<button type="button" onClick={ () => add( [ { kind: 'link', level: 0, label: __( 'New link', 'mantrabrain-starter-sites' ), url: '' } ] ) }><Icon name="link" size={ 22 } />{ __( 'Link', 'mantrabrain-starter-sites' ) }</button>
				{ doc.pages.some( ( p ) => p.sections.length ) && <button type="button" onClick={ () => setPlacing( true ) }><Icon name="map-pin" size={ 22 } />{ __( 'A place on a page', 'mantrabrain-starter-sites' ) }</button> }
				<button type="button" onClick={ () => add( [ { kind: 'title', level: 0, label: __( 'New heading', 'mantrabrain-starter-sites' ) } ] ) }><Icon name="heading" size={ 22 } />{ __( 'Heading', 'mantrabrain-starter-sites' ) }</button>
				{ ! adding.level && <button type="button" onClick={ () => add( [
					{ kind: 'title', level: 0, label: __( 'Discover', 'mantrabrain-starter-sites' ), wide: true, photo: 'lounge', promo: __( 'What you want people to see first', 'mantrabrain-starter-sites' ) },
					...[ __( 'First column', 'mantrabrain-starter-sites' ), __( 'Second column', 'mantrabrain-starter-sites' ) ].flatMap( ( label ) => [ { kind: 'title', level: 1, label }, ...[ 1, 2, 3 ].map( ( n ) => ( { kind: 'link', level: 2, label: sprintf( /* translators: %d: number */ __( 'Link %d', 'mantrabrain-starter-sites' ), n ), url: '' } ) ) ] ),
				] ) }><Icon name="layout-grid" size={ 22 } />{ __( 'Wide menu with columns', 'mantrabrain-starter-sites' ) }</button> }
				{ boot.menu_fills.map( ( f ) => <button key={ f.id } type="button" onClick={ () => add( [ { kind: 'fill', level: 0, from: f.id } ] ) }><Icon name="refresh-cw" size={ 22 } />{ f.name }</button> ) }
				{ free.map( ( p ) => <button key={ p.id } type="button" onClick={ () => add( [ { kind: 'page', level: 0, page: p.id } ], ( d ) => {
					d.pages.find( ( x ) => x.id === p.id ).menu = true;
				} ) }><Icon name="file-text" size={ 22 } />{ p.title }</button> ) }
			</div>
		</Dialog> }
	</fieldset>;
};
