/* Which header and which footer stand where: the standard one, a version with a name, or none. See Builder/Parts.php. */
import { useState } from '@wordpress/element';
import { __, _n, sprintf, boot, clone, uid } from './core.js';
import { Button, Dialog, Icon, Notice, Select, Text } from './ui.jsx';

const NONE = 'none';
export const isFrame = ( id ) => id === 'header' || id === 'footer';
const words = { header: __( 'Header', 'mantrabrain-starter-sites' ), footer: __( 'Footer', 'mantrabrain-starter-sites' ) };

/* What the studio shows now: the open page, and a version that is worked on without belonging to that page. */
export const here = { page: '', show: {} };

const version = ( doc, which, key ) => ( doc.parts || [] ).find( ( p ) => p.key === key && p.id === which );
const ofPage = ( doc ) => doc.pages.find( ( p ) => p.id === here.page );

/* Null where none stands. */
export const partOf = ( doc, which ) => {
	const shown = version( doc, which, here.show[ which ] );
	const key = ofPage( doc )?.[ which ];
	return shown || ( key === NONE ? null : version( doc, which, key ) || doc[ which ] );
};
export const framesHere = ( doc ) => ( doc.frame === 'own' ? [ partOf( doc, 'header' ), partOf( doc, 'footer' ) ].filter( Boolean ) : [] );
export const allFrames = ( doc ) => ( doc.frame === 'own' ? [ doc.header, doc.footer, ...( doc.parts || [] ) ].filter( Boolean ) : [] );

/* The website as the open page shows it, for the server that draws and the AI that writes. */
export const seen = ( doc ) => {
	const header = partOf( doc, 'header' );
	const footer = partOf( doc, 'footer' );
	return { ...doc, header: header || doc.header, footer: footer || doc.footer, parts: [], areas: {}, pages: doc.pages.map( ( p ) => ( p.id === here.page ? { ...p, header: header ? '' : NONE, footer: footer ? '' : NONE } : p ) ) };
};

/* Where the list of what is missing leads, see show() of the studio. */
export const placeOfPart = ( item ) => ( item.key ? { id: 'part:' + item.key, title: item.name } : { id: '', title: words[ item.id ] } );

const usesOf = ( doc, part ) => [
	...doc.pages.filter( ( p ) => p[ part.id ] === part.key ).map( ( p ) => p.title ),
	...Object.keys( boot.areas ).filter( ( a ) => doc.areas?.[ a ]?.[ part.id ] === part.key ).map( ( a ) => boot.areas[ a ] ),
];

/* A copy of what stands there now becomes a version of its own. */
const branch = ( d, which, name, from ) => {
	const { key: old, ...rest } = clone( from || d[ which ] );
	const key = uid();
	d.parts = [ ...( d.parts || [] ), { ...rest, id: which, key, name } ];
	return key;
};
const put = ( d, spot, which, value ) => {
	if ( spot.page ) {
		d.pages.find( ( p ) => p.id === spot.page )[ which ] = value;
	} else {
		d.areas = { ...d.areas, [ spot.area ]: { header: '', footer: '', ...d.areas?.[ spot.area ], [ which ]: value } };
	}
};
const removePart = ( d, key ) => {
	d.parts = d.parts.filter( ( p ) => p.key !== key );
	[ ...d.pages, ...Object.values( d.areas || {} ) ].forEach( ( x ) => [ 'header', 'footer' ].forEach( ( which ) => {
		if ( x[ which ] === key ) {
			x[ which ] = '';
		}
	} ) );
};

/* One choice: for a page or for an area. */
export const PartSelect = ( { doc, spot, which, label, change, onNew } ) => {
	const box = spot.page ? doc.pages.find( ( p ) => p.id === spot.page ) : doc.areas?.[ spot.area ];
	const name = spot.page ? box.title : boot.areas[ spot.area ];
	const mine = ( doc.parts || [] ).filter( ( p ) => p.id === which );
	return <Select label={ label } value={ box?.[ which ] || '' } onChange={ ( v ) => {
		const draw = { draw: [ which ] };
		delete here.show[ which ];
		if ( v !== '+' ) {
			change( ( d ) => put( d, spot, which, v ), draw );
			return;
		}
		let key;
		change( ( d ) => {
			key = branch( d, which, name, version( d, which, box?.[ which ] ) );
			put( d, spot, which, key );
		}, draw );
		onNew?.( key, which );
	} } options={ [ [ '', __( 'Standard', 'mantrabrain-starter-sites' ) ], ...mine.map( ( p ) => [ p.key, p.name ] ), [ '+', __( 'New version, from this one', 'mantrabrain-starter-sites' ) ], [ NONE, __( 'None', 'mantrabrain-starter-sites' ) ] ] } />;
};

/* At the top of the panel of a header or footer. */
export const PartBar = ( { doc, which, change, setDialog, showPart } ) => {
	const item = partOf( doc, which );
	const page = ofPage( doc );
	const trial = item?.key && here.show[ which ] === item.key && page?.[ which ] !== item.key;
	const uses = item?.key ? usesOf( doc, item ) : [];
	const others = doc.pages.filter( ( p ) => ! p[ which ] ).length;
	return <div className="mantrio-part">
		{ trial
			? <Notice action={ <Button small onClick={ () => showPart( '', which ) }>{ __( 'Done', 'mantrabrain-starter-sites' ) }</Button> }>{ sprintf( /* translators: 1: name of a version of the header, 2: title of a page */ __( 'You are changing "%1$s". The page "%2$s" keeps its own.', 'mantrabrain-starter-sites' ), item.name, page?.title ) }</Notice>
			: page && <PartSelect doc={ doc } spot={ { page: page.id } } which={ which } label={ sprintf( /* translators: %s: title of a page */ which === 'header' ? __( 'Header on "%s"', 'mantrabrain-starter-sites' ) : __( 'Footer on "%s"', 'mantrabrain-starter-sites' ), page.title ) } change={ change } /> }
		{ item?.key && <Text label={ __( 'Name of this version', 'mantrabrain-starter-sites' ) } value={ item.name } maxLength={ 60 } onChange={ ( v ) => change( ( d ) => {
			version( d, which, item.key ).name = v;
		}, { key: 'part' + item.key } ) } /> }
		<p className="mantrio-muted">{ ! item ? __( 'Nothing stands here on this page.', 'mantrabrain-starter-sites' ) : item.key
			? uses.length ? sprintf( /* translators: %s: titles of pages */ __( 'Used on: %s', 'mantrabrain-starter-sites' ), uses.join( ', ' ) ) : __( 'Not used anywhere yet.', 'mantrabrain-starter-sites' )
			: sprintf( /* translators: %d: number of pages */ _n( 'The standard. A change shows on %d page and wherever nothing else is chosen.', 'The standard. A change shows on %d pages and wherever nothing else is chosen.', others, 'mantrabrain-starter-sites' ), others ) }</p>
		<Button small icon="layout-grid" onClick={ () => setDialog( { type: 'parts' } ) }>{ __( 'All pages at a glance', 'mantrabrain-starter-sites' ) }</Button>
	</div>;
};

/* Every page and every area, with its header and footer. */
export const PartsDialog = ( { doc, change, onClose, showPart } ) => {
	const [ remove, setRemove ] = useState( '' );
	const row = ( key, spot, title, icon ) => <tr key={ key }>
		<th scope="row"><Icon name={ icon } size={ 15 } /><span>{ title }</span></th>
		{ [ 'header', 'footer' ].map( ( which ) => <td key={ which }><PartSelect doc={ doc } spot={ spot } which={ which } label={ `${ words[ which ] }: ${ title }` } change={ change } /></td> ) }
	</tr>;
	return <Dialog title={ __( 'Header and footer, page by page', 'mantrabrain-starter-sites' ) } onClose={ onClose } wide className="is-parts">
		<p className="mantrio-muted">{ __( 'The standard stands everywhere. Choose something else where a page needs it: a quiet header for the checkout, none at all for a landing page.', 'mantrabrain-starter-sites' ) }</p>
		<table className="mantrio-spots">
			<thead><tr><th scope="col">{ __( 'Pages', 'mantrabrain-starter-sites' ) }</th><th scope="col">{ words.header }</th><th scope="col">{ words.footer }</th></tr></thead>
			<tbody>{ doc.pages.map( ( p ) => row( p.id, { page: p.id }, p.title, p.home ? 'house' : 'file-text' ) ) }</tbody>
			{ doc.scope === 'site' && <><thead><tr><th scope="col" colSpan="3">{ __( 'The rest of the site', 'mantrabrain-starter-sites' ) }<small>{ __( 'Counts when you launch with "Use this design on the whole site".', 'mantrabrain-starter-sites' ) }</small></th></tr></thead>
				<tbody>{ Object.entries( boot.areas ).map( ( [ area, title ] ) => row( area, { area }, title, 'layers' ) ) }</tbody></> }
		</table>
		<h3>{ __( 'Versions', 'mantrabrain-starter-sites' ) }</h3>
		{ ! doc.parts?.length && <p className="mantrio-muted">{ __( 'There are none yet. Choose "New version, from this one" above.', 'mantrabrain-starter-sites' ) }</p> }
		<ul className="mantrio-named">{ ( doc.parts || [] ).map( ( p ) => {
			const uses = usesOf( doc, p );
			return <li key={ p.key }>
				<Icon name={ p.id === 'header' ? 'panel-top' : 'panel-bottom' } size={ 16 } />
				<div><strong>{ p.name }</strong><small>{ words[ p.id ] }. { uses.length ? sprintf( __( 'Used on: %s', 'mantrabrain-starter-sites' ), uses.join( ', ' ) ) : __( 'Not used anywhere yet.', 'mantrabrain-starter-sites' ) }</small></div>
				{ remove === p.key
					? <><Button small onClick={ () => setRemove( '' ) }>{ __( 'Keep it', 'mantrabrain-starter-sites' ) }</Button><Button small kind="danger" onClick={ () => {
						delete here.show[ p.id ];
						change( ( d ) => removePart( d, p.key ), { draw: [ p.id ] } );
					} }>{ __( 'Remove', 'mantrabrain-starter-sites' ) }</Button></>
					: <><Button small icon="pencil" onClick={ () => {
						onClose();
						showPart( p.key, p.id );
					} }>{ __( 'Change', 'mantrabrain-starter-sites' ) }</Button><Button small kind="ghost" icon="trash-2" label={ sprintf( /* translators: %s: name */ __( 'Remove %s', 'mantrabrain-starter-sites' ), p.name ) } onClick={ () => setRemove( p.key ) } /></> }
			</li>;
		} ) }</ul>
	</Dialog>;
};
