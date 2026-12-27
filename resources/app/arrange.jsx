/* Where the parts of a header or a footer stand: rows with three places, or columns. Pull a part, or use its menu. */
import { useState } from '@wordpress/element';
import { __, sprintf, boot, clone, toPlain } from './core.js';
import { Button, Icon, Menu, cx } from './ui.jsx';
import { KindDialog, kindIcons, newPiece, blank } from './pieces.jsx';

const nameOf = ( part ) => toPlain( ( ! /^\{/.test( part.text || '' ) && part.text ) || part.button || part.links?.map( ( l ) => l.label ).filter( Boolean ).join( ', ' ) || '' ).split( '\n' )[ 0 ] || boot.kinds[ part.kind ];

const Arrange = ( { label, field, list, path, set, open } ) => {
	const [ add, setAdd ] = useState( null );
	const [ over, setOver ] = useState( '' );
	const rows = field.arrange === 'rows';
	const zones = Object.entries( field.fields ).filter( ( [ , f ] ) => f.zone );
	const max = field.max || 12;
	const change = ( fn ) => {
		const next = clone( list );
		fn( next );
		set( path, next );
	};
	const titleOf = ( i ) => sprintf( rows ? /* translators: %d: number */ __( 'Row %d', 'mantrabrain-starter-sites' ) : /* translators: %d: number */ __( 'Column %d', 'mantrabrain-starter-sites' ), i + 1 );
	const move = ( from, to ) => change( ( next ) => {
		const [ part ] = next[ from[ 0 ] ][ from[ 1 ] ].splice( from[ 2 ], 1 );
		const at = from[ 0 ] === to[ 0 ] && from[ 1 ] === to[ 1 ] && from[ 2 ] < to[ 2 ] ? to[ 2 ] - 1 : to[ 2 ];
		next[ to[ 0 ] ][ to[ 1 ] ].splice( at, 0, part );
	} );
	const swap = ( i, by ) => change( ( next ) => next.splice( i + by, 0, ...next.splice( i, 1 ) ) );
	const drop = ( to ) => ( {
		onDragOver: ( e ) => {
			e.preventDefault();
			e.stopPropagation();
			setOver( to.join( '.' ) );
		},
		onDragLeave: () => setOver( '' ),
		onDrop: ( e ) => {
			e.preventDefault();
			e.stopPropagation();
			setOver( '' );
			const [ kind, i, zone, n ] = e.dataTransfer.getData( 'text/plain' ).split( '|' );
			if ( kind === 'mantrio-part-' + path && list[ i ]?.[ zone ]?.[ n ] && ( list[ to[ 0 ] ][ to[ 1 ] ].length < 8 || i + zone === to[ 0 ] + to[ 1 ] ) ) {
				move( [ Number( i ), zone, Number( n ) ], to );
			}
		},
	} );
	const have = list.flatMap( ( row ) => zones.flatMap( ( [ z ] ) => row[ z ].map( ( p ) => p.kind ) ) );
	return <fieldset className="mantrio-arrange">
		<legend>{ label }</legend>
		<p className="mantrio-muted">{ __( 'Click a part to change it. Pull it to another place, or choose the place in its menu.', 'mantrabrain-starter-sites' ) }</p>
		{ list.map( ( row, i ) => <div key={ i } className="mantrio-arrange__row">
			<div className="mantrio-arrange__head">
				<button type="button" onClick={ () => open( path + '.' + i + '.' ) }><strong>{ titleOf( i ) }</strong><span>{ rows ? field.fields.ground.names[ row.ground ] : field.fields.span.names[ row.span ] }</span><Icon name="sliders-horizontal" size={ 15 } /></button>
				<Menu label={ sprintf( /* translators: %s: name of an entry */ __( 'More for %s', 'mantrabrain-starter-sites' ), titleOf( i ) ) } items={ [
					{ icon: 'sliders-horizontal', label: __( 'Look and width', 'mantrabrain-starter-sites' ), run: () => open( path + '.' + i + '.' ) },
					i > 0 && { icon: 'arrow-up', label: __( 'Move up', 'mantrabrain-starter-sites' ), run: () => swap( i, -1 ) },
					i < list.length - 1 && { icon: 'arrow-down', label: __( 'Move down', 'mantrabrain-starter-sites' ), run: () => swap( i, 1 ) },
					{ icon: 'trash-2', label: __( 'Remove', 'mantrabrain-starter-sites' ), danger: true, run: () => change( ( next ) => next.splice( i, 1 ) ) },
				] } />
			</div>
			<div className={ cx( 'mantrio-arrange__zones', ! rows && 'is-one' ) }>{ zones.map( ( [ zone, f ] ) => <div key={ zone } className={ cx( 'mantrio-arrange__zone', over === [ i, zone, row[ zone ].length ].join( '.' ) && 'is-over' ) } role="group" aria-label={ rows ? titleOf( i ) + ', ' + f.name : titleOf( i ) } { ...drop( [ i, zone, row[ zone ].length ] ) }>
				{ rows && <span className="mantrio-arrange__name">{ f.name }</span> }
				{ row[ zone ].map( ( part, n ) => {
					const name = nameOf( part );
					return <div key={ n } className={ cx( 'mantrio-arrange__part', over === [ i, zone, n ].join( '.' ) && 'is-over' ) } draggable onDragStart={ ( e ) => {
						e.stopPropagation();
						e.dataTransfer.setData( 'text/plain', [ 'mantrio-part-' + path, i, zone, n ].join( '|' ) );
					} } { ...drop( [ i, zone, n ] ) }>
						<button type="button" title={ name } onClick={ () => open( `${ path }.${ i }.${ zone }.${ n }.` ) }><Icon name={ kindIcons[ part.kind ] } size={ 15 } /><span>{ name }</span></button>
						<Menu label={ sprintf( /* translators: %s: name of an entry */ __( 'More for %s', 'mantrabrain-starter-sites' ), name ) } items={ [
							n > 0 && { icon: 'arrow-up', label: __( 'Earlier', 'mantrabrain-starter-sites' ), run: () => move( [ i, zone, n ], [ i, zone, n - 1 ] ) },
							n < row[ zone ].length - 1 && { icon: 'arrow-down', label: __( 'Later', 'mantrabrain-starter-sites' ), run: () => move( [ i, zone, n ], [ i, zone, n + 2 ] ) },
							...list.flatMap( ( other, r ) => zones.map( ( [ z, zf ] ) => ( r !== i || z !== zone ) && other[ z ].length < 8 && { icon: 'arrow-right', label: rows ? sprintf( /* translators: 1: Row 2, 2: Left */ __( 'To %1$s, %2$s', 'mantrabrain-starter-sites' ), titleOf( r ), zf.name ) : sprintf( /* translators: %s: Column 2 */ __( 'To %s', 'mantrabrain-starter-sites' ), titleOf( r ) ), run: () => move( [ i, zone, n ], [ r, z, other[ z ].length ] ) } ) ),
							{ icon: 'trash-2', label: __( 'Remove', 'mantrabrain-starter-sites' ), danger: true, run: () => change( ( next ) => next[ i ][ zone ].splice( n, 1 ) ) },
						] } />
					</div>;
				} ) }
				{ row[ zone ].length < 8 && <button type="button" className="mantrio-arrange__add" aria-label={ rows ? sprintf( /* translators: %s: Row 1, Left */ __( 'Add something: %s', 'mantrabrain-starter-sites' ), titleOf( i ) + ', ' + f.name ) : sprintf( /* translators: %s: Column 1 */ __( 'Add something: %s', 'mantrabrain-starter-sites' ), titleOf( i ) ) } onClick={ () => setAdd( [ i, zone ] ) }><Icon name="plus" size={ 16 } /></button> }
			</div> ) }</div>
		</div> ) }
		{ list.length < max && <Button small icon="plus" onClick={ () => change( ( next ) => next.push( blank( field.fields ) ) ) }>{ rows ? __( 'Add a row', 'mantrabrain-starter-sites' ) : __( 'Add a column', 'mantrabrain-starter-sites' ) }</Button> }
		{ add && <KindDialog field={ field.fields[ add[ 1 ] ] } without={ field.fields[ add[ 1 ] ].once.filter( ( k ) => have.includes( k ) ) } onClose={ () => setAdd( null ) } onPick={ ( kind ) => {
			const [ i, zone ] = add;
			const n = list[ i ][ zone ].length;
			setAdd( null );
			change( ( next ) => next[ i ][ zone ].push( newPiece( field.fields[ zone ].fields, kind ) ) );
			open( `${ path }.${ i }.${ zone }.${ n }.` );
		} } /> }
	</fieldset>;
};

export default Arrange;
