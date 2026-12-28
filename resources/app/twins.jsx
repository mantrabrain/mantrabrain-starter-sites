/* One section on several pages: the copies have the same "twin" and stay the same, except for the fields in "own". */
import { useState } from '@wordpress/element';
import { __, _n, sprintf, boot, clone, uid, sectionBySlug, toPlain, titleOf } from './core.js';
import { Button, Choice, Dialog, Icon, Notice } from './ui.jsx';

const same = ( a, b ) => JSON.stringify( a ) === JSON.stringify( b );
const all = ( doc ) => doc.pages.flatMap( ( page ) => page.sections.filter( ( s ) => s.twin ).map( ( item ) => ( { page, item } ) ) );
export const twinsOf = ( doc, item ) => ( item?.twin ? all( doc ).filter( ( t ) => t.item.twin === item.twin ) : [] );
// Whoever has a photo of its own also has its own point that stays in view.
const ownOf = ( { own = [] } ) => own.flatMap( ( k ) => ( own.includes( k + '_at' ) ? [ k ] : [ k, k + '_at' ] ) );
const shared = ( s ) => Object.fromEntries( Object.entries( s.data ).filter( ( [ k ] ) => ! ownOf( s ).includes( k ) ) );
const design = ( { design: { anchor, ...rest } } ) => rest; // eslint-disable-line no-unused-vars -- The place has a name of its own on every page.
const face = ( s ) => ( s ? [ s.section, shared( s ), design( s ), s.sample, s.own ] : null );

/* After every change: what was changed in one copy goes to the others. Returns the ids of those that follow. */
export const follow = ( old, next, first = '' ) => {
	const now = all( next );
	if ( ! now.length ) {
		return [];
	}
	const before = Object.fromEntries( all( old ).map( ( { item } ) => [ item.id, item ] ) );
	const groups = {};
	now.forEach( ( t ) => ( groups[ t.item.twin ] = groups[ t.item.twin ] || [] ).push( t.item ) );
	const drawn = [];
	Object.values( groups ).forEach( ( items ) => {
		if ( items.length < 2 ) {
			// The last one is a normal section again.
			delete items[ 0 ].twin;
			delete items[ 0 ].own;
			return;
		}
		const changed = items.filter( ( s ) => before[ s.id ]?.twin === s.twin && ! same( face( before[ s.id ] ), face( s ) ) );
		const from = changed.find( ( s ) => s.id === first ) || changed[ 0 ];
		from && items.filter( ( s ) => s !== from ).forEach( ( s ) => {
			const known = sectionBySlug[ from.section ]?.fields || {};
			// What only the changed page has for itself stays there, too.
			const own = [ ...ownOf( s ), ...ownOf( from ) ].filter( ( k ) => k in known );
			const keep = Object.fromEntries( own.filter( ( k ) => k in s.data ).map( ( k ) => [ k, s.data[ k ] ] ) );
			const was = face( s );
			s.section = from.section;
			s.data = { ...clone( from.data ), ...keep };
			own.forEach( ( k ) => known[ k ].type === 'spot' && ! ( k in keep ) && delete s.data[ k ] );
			s.design = { ...clone( design( from ) ), ...( s.design.anchor ? { anchor: s.design.anchor } : {} ) };
			s.sample = from.sample;
			! same( was, face( s ) ) && drawn.push( s.id );
		} );
	} );
	return drawn;
};

export const nameOf = ( item ) => titleOf( item );

/* A copy for another place that goes on following. */
export const twinCopy = ( item ) => {
	const copy = { ...clone( item ), id: uid() };
	delete copy.own;
	delete copy.design.anchor;
	return copy;
};

/* In the dialog for new sections: one of each. */
export const TwinList = ( { doc, page, Thumb, onAdd } ) => {
	const list = Object.values( Object.fromEntries( all( doc ).map( ( t ) => [ t.item.twin, t.item ] ) ) );
	return <div className="mantrio-add__list">{ list.map( ( s ) => {
		const uses = twinsOf( doc, s );
		return <button key={ s.twin } type="button" disabled={ ! sectionBySlug[ s.section ] } onClick={ () => onAdd( s ) }><Thumb section={ sectionBySlug[ s.section ] || {} } /><strong>{ nameOf( s ) }</strong><span>{ uses.some( ( t ) => t.page.id === page.id ) ? __( 'Stands on this page already', 'mantrabrain-starter-sites' ) : uses.map( ( t ) => t.page.title ).join( ', ' ) }</span></button>;
	} ) }</div>;
};
export const hasTwins = ( doc ) => doc.pages.some( ( p ) => p.sections.some( ( s ) => s.twin ) );

/* At the top of the panel. */
export const TwinBar = ( { doc, item, change, setDialog } ) => {
	if ( ! item.twin ) {
		return null;
	}
	const count = new Set( twinsOf( doc, item ).map( ( t ) => t.page.id ) ).size;
	return <div className="mantrio-part">
		<p><Icon name="layers" size={ 15 } /> { sprintf( /* translators: %d: number of pages */ _n( 'This section stands several times on %d page. A change here changes all of them.', 'This section stands on %d pages. A change here changes all of them.', count, 'mantrabrain-starter-sites' ), count ) }</p>
		<div className="mantrio-row">
			<Button small icon="settings" onClick={ () => setDialog( { type: 'twins', id: item.id } ) }>{ __( 'Pages and differences', 'mantrabrain-starter-sites' ) }</Button>
			<Button small kind="ghost" icon="scissors" onClick={ () => change( ( d ) => d.pages.forEach( ( p ) => p.sections.forEach( ( s ) => {
				if ( s.id === item.id ) {
					delete s.twin;
					delete s.own;
				}
			} ) ) ) }>{ __( 'Only this page from now on', 'mantrabrain-starter-sites' ) }</Button>
		</div>
	</div>;
};

export const TwinsDialog = ( { doc, item, page, change, onClose } ) => {
	const there = twinsOf( doc, item ).map( ( t ) => t.page.id );
	const [ pages, setPages ] = useState( there );
	const [ own, setOwn ] = useState( item.own || [] );
	const at = page.sections.findIndex( ( s ) => s.id === item.id );
	const [ place, setPlace ] = useState( at === 0 ? 'top' : 'end' );
	const more = pages.filter( ( id ) => ! there.includes( id ) );
	const less = there.filter( ( id ) => ! pages.includes( id ) );
	const flip = ( list, set, value ) => set( list.includes( value ) ? list.filter( ( x ) => x !== value ) : [ ...list, value ] );
	const fields = Object.entries( sectionBySlug[ item.section ]?.fields || {} ).filter( ( [ , f ] ) => ! [ 'kind', 'spot' ].includes( f.type ) );
	const save = () => {
		change( ( d ) => {
			const mine = d.pages.flatMap( ( p ) => p.sections ).find( ( s ) => s.id === item.id );
			mine.twin = mine.twin || uid();
			mine.own = own.filter( ( k ) => sectionBySlug[ item.section ]?.fields?.[ k ]?.type !== 'spot' );
			! own.length && delete mine.own;
			d.pages.forEach( ( p ) => {
				if ( more.includes( p.id ) ) {
					p.sections.splice( place === 'top' ? 0 : p.sections.length, 0, twinCopy( mine ) );
				} else if ( less.includes( p.id ) ) {
					p.sections = p.sections.filter( ( s ) => s.twin !== mine.twin );
				}
			} );
		} );
		onClose();
	};
	const linked = item.twin || more.length > 0;
	return <Dialog title={ sprintf( /* translators: %s: title of a section */ __( 'Use "%s" on several pages', 'mantrabrain-starter-sites' ), nameOf( item ) ) } onClose={ onClose } footer={ <><Button onClick={ onClose }>{ __( 'Cancel', 'mantrabrain-starter-sites' ) }</Button><Button kind="primary" icon="check" disabled={ ! more.length && ! less.length && same( own, item.own || [] ) } onClick={ save }>{ __( 'Done', 'mantrabrain-starter-sites' ) }</Button></> }>
		<p>{ __( 'You write it once. Whatever you change later, in the text or in the design, changes on all of these pages.', 'mantrabrain-starter-sites' ) }</p>
		<fieldset className="mantrio-roles mantrio-checks"><legend>{ __( 'Pages', 'mantrabrain-starter-sites' ) }</legend>
			{ doc.pages.map( ( p ) => <label key={ p.id }><input type="checkbox" checked={ p.id === page.id || pages.includes( p.id ) } disabled={ p.id === page.id } onChange={ () => flip( pages, setPages, p.id ) } />{ p.title }{ p.id === page.id && <small>{ __( 'open now', 'mantrabrain-starter-sites' ) }</small> }</label> ) }
		</fieldset>
		{ more.length > 0 && <Choice label={ __( 'Where it stands on the new pages', 'mantrabrain-starter-sites' ) } value={ place } onChange={ setPlace } options={ [ [ 'top', __( 'At the top', 'mantrabrain-starter-sites' ) ], [ 'end', __( 'At the end', 'mantrabrain-starter-sites' ) ] ] } /> }
		{ less.length > 0 && <Notice kind="warning">{ sprintf( /* translators: %s: titles of pages */ __( 'It is taken off these pages: %s', 'mantrabrain-starter-sites' ), doc.pages.filter( ( p ) => less.includes( p.id ) ).map( ( p ) => p.title ).join( ', ' ) ) }</Notice> }
		{ linked && <fieldset className="mantrio-roles mantrio-checks"><legend>{ sprintf( /* translators: %s: title of a page */ __( 'What "%s" has for itself', 'mantrabrain-starter-sites' ), page.title ) }</legend>
			<p className="mantrio-muted">{ __( 'For example another title. The rest goes on following.', 'mantrabrain-starter-sites' ) }</p>
			{ fields.map( ( [ name, f ] ) => <label key={ name }><input type="checkbox" checked={ own.includes( name ) } onChange={ () => flip( own, setOwn, name ) } />{ f.name || boot.labels[ name ] || name }</label> ) }
		</fieldset> }
	</Dialog>;
};
