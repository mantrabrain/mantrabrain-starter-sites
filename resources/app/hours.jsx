/* Opening hours, day by day. They stand in the facts as "opening". Without it the hours are the text they always were. */
import { useState, useEffect } from '@wordpress/element';
import { __, sprintf, boot, clone, toPlain } from './core.js';
import { Button, Icon, Menu, Select, Text, cx } from './ui.jsx';

const order = [ 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ];
const { days: names, first, half, most } = boot.week;
/* The week begins with the day WordPress begins it with. */
const week = order.map( ( _, i ) => order[ ( order.indexOf( first ) + i ) % 7 ] );
const wholeDay = [ [ '00:00', '00:00' ] ];
const isWhole = ( times ) => times.some( ( [ a, b ] ) => a === b );
const same = ( a, b ) => JSON.stringify( a ) === JSON.stringify( b );

const clock = ( time ) => {
	if ( ! half ) {
		return time;
	}
	const [ h, m ] = time.split( ':' );
	return `${ h % 12 || 12 }:${ m } ${ half[ h < 12 ? 0 : 1 ] }`;
};
const say = ( times ) => ( ! times.length ? __( 'Closed', 'mantrabrain-starter-sites' ) : isWhole( times ) ? __( 'Open 24 hours', 'mantrabrain-starter-sites' ) : times.map( ( [ a, b ] ) => clock( a ) + '–' + clock( b ) ).join( ', ' ) );

/* The short text for {hours}, as the server writes it. */
export const hoursText = ( { days } ) => {
	const groups = [];
	week.forEach( ( d ) => {
		const last = groups[ groups.length - 1 ];
		last && same( days[ last[ 0 ] ], days[ d ] ) ? last.push( d ) : groups.push( [ d ] );
	} );
	return groups.filter( ( [ d ] ) => days[ d ].length ).map( ( g ) => {
		const short = g.map( ( d ) => names[ d ][ 1 ] );
		return ( g.length === 7 ? __( 'Every day', 'mantrabrain-starter-sites' ) : g.length > 2 ? short[ 0 ] + '–' + short[ g.length - 1 ] : short.join( ', ' ) ) + ' ' + say( days[ g[ 0 ] ] );
	} ).join( ' · ' ) || __( 'Closed', 'mantrabrain-starter-sites' );
};

/* The facts of a website as they are read on its pages. */
export const saidFacts = ( doc ) => ( { ...doc.facts, name: doc.facts.name || doc.title, ...( doc.facts.opening ? { hours: hoursText( doc.facts.opening ) } : {} ) } );

/* While somebody types, a browser gives nothing back. Only a whole time counts. */
const Time = ( { value, onChange, label } ) => {
	const [ now, setNow ] = useState( value );
	useEffect( () => setNow( value ), [ value ] );
	return <input type="time" aria-label={ label } value={ now } onChange={ ( e ) => {
		setNow( e.target.value );
		e.target.value && onChange( e.target.value );
	} } onBlur={ () => setNow( value ) } />;
};

/* One or two times, with a word about what may not be meant. */
const Times = ( { times, onChange, name } ) => {
	const set = ( i, j ) => ( v ) => {
		const next = clone( times );
		next[ i ][ j ] = v;
		onChange( next );
	};
	const end = ( [ a, b ] ) => ( b > a ? b : Number( b.slice( 0, 2 ) ) + 24 + b.slice( 2 ) );
	const [ one, two ] = [ ...times ].sort( ( a, b ) => a[ 0 ].localeCompare( b[ 0 ] ) );
	const late = times.find( ( [ a, b ] ) => b < a && b !== '00:00' );
	const hint = isWhole( times ) ? __( 'Both times are the same: open 24 hours.', 'mantrabrain-starter-sites' )
		: two && two[ 0 ] <= end( one ) ? __( 'These two times run into each other and count as one.', 'mantrabrain-starter-sites' )
			: late ? sprintf( /* translators: %s: time, such as 02:00 */ __( 'Until %s on the next day.', 'mantrabrain-starter-sites' ), clock( late[ 1 ] ) ) : '';
	return <>
		{ times.map( ( [ from, to ], i ) => <span className="mantrio-times" key={ i }>
			<Time label={ sprintf( /* translators: %s: day */ __( '%s, open from', 'mantrabrain-starter-sites' ), name ) } value={ from } onChange={ set( i, 0 ) } />
			<i aria-hidden="true">–</i>
			<Time label={ sprintf( /* translators: %s: day */ __( '%s, open until', 'mantrabrain-starter-sites' ), name ) } value={ to } onChange={ set( i, 1 ) } />
		</span> ) }
		{ hint && <small>{ hint }</small> }
	</>;
};

const second = ( times ) => [ ...times, times[ 0 ][ 1 ] < '18:00' && times[ 0 ][ 1 ] > times[ 0 ][ 0 ] ? [ '18:00', '22:00' ] : [ '08:00', '10:00' ] ];

const Day = ( { day, opening, onChange } ) => {
	const { days } = opening;
	const times = days[ day ];
	const [ name ] = names[ day ];
	const at = week.indexOf( day );
	const put = ( list, value ) => onChange( { ...opening, days: { ...days, ...Object.fromEntries( list.map( ( d ) => [ d, clone( value ) ] ) ) } } );
	const whole = same( times, wholeDay );
	// Up to the last working day, for those who work on the same hours all week.
	const work = order.slice( order.indexOf( day ) + 1, 5 );
	const next = week[ at + 1 ];
	const usual = () => [ ...week.slice( 0, at ).reverse(), ...week.slice( at + 1 ) ].map( ( d ) => days[ d ] ).find( ( t ) => t.length ) || [ [ '09:00', '17:00' ] ];
	return (
		<li className={ cx( 'mantrio-day', ! times.length && 'is-closed' ) }>
			<label><input type="checkbox" checked={ times.length > 0 } onChange={ ( e ) => put( [ day ], e.target.checked ? usual() : [] ) } />{ name }</label>
			<div>{ ! times.length ? <em>{ __( 'Closed', 'mantrabrain-starter-sites' ) }</em> : whole ? <em>{ __( 'Open 24 hours', 'mantrabrain-starter-sites' ) }</em> : <Times times={ times } name={ name } onChange={ ( v ) => put( [ day ], v ) } /> }</div>
			<Menu label={ sprintf( /* translators: %s: day */ __( 'More for %s', 'mantrabrain-starter-sites' ), name ) } items={ [
				work.length > 1 && { icon: 'copy', label: sprintf( /* translators: 1: first day, 2: last day */ __( 'Same from %1$s to %2$s', 'mantrabrain-starter-sites' ), names[ work[ 0 ] ][ 0 ], names.fri[ 0 ] ), run: () => put( work, times ) },
				next && { icon: 'arrow-down', label: sprintf( /* translators: %s: day */ __( 'Same on %s', 'mantrabrain-starter-sites' ), names[ next ][ 0 ] ), run: () => put( [ next ], times ) },
				{ icon: 'calendar-days', label: __( 'Same on every day', 'mantrabrain-starter-sites' ), run: () => put( order, times ) },
				times.length === 1 && ! whole && { icon: 'plus', label: __( 'Add a second time', 'mantrabrain-starter-sites' ), run: () => put( [ day ], second( times ) ) },
				times.length === 2 && { icon: 'minus', label: __( 'Only one time', 'mantrabrain-starter-sites' ), run: () => put( [ day ], [ times[ 0 ] ] ) },
				! whole ? { icon: 'clock', label: __( 'Open 24 hours', 'mantrabrain-starter-sites' ), run: () => put( [ day ], wholeDay ) } : { icon: 'clock', label: __( 'With times', 'mantrabrain-starter-sites' ), run: () => put( [ day ], [ [ '09:00', '17:00' ] ] ) },
			] } />
		</li>
	);
};

const Special = ( { row, onChange, remove } ) => {
	const set = ( more ) => onChange( { ...row, ...more } );
	const kind = ! row.hours.length ? 'closed' : same( row.hours, wholeDay ) ? 'whole' : 'open';
	const name = row.note || __( 'Special day', 'mantrabrain-starter-sites' );
	const today = new Date().toLocaleDateString( 'sv' );
	const over = ( row.until || row.from ) && ( row.until || row.from ) < today;
	return (
		<li className="mantrio-special">
			<div className="mantrio-special__head"><strong>{ name }</strong>{ over && <small>{ __( 'Over, not shown any more', 'mantrabrain-starter-sites' ) }</small> }<Button small kind="ghost" icon="trash-2" label={ sprintf( /* translators: %s: name of the day */ __( 'Remove "%s"', 'mantrabrain-starter-sites' ), name ) } onClick={ remove } /></div>
			<Text label={ __( 'What for', 'mantrabrain-starter-sites' ) } value={ row.note } maxLength={ 80 } placeholder={ __( 'Christmas', 'mantrabrain-starter-sites' ) } onChange={ ( v ) => set( { note: v } ) } />
			<div className="mantrio-special__days">
				<Text type="date" label={ __( 'Day', 'mantrabrain-starter-sites' ) } error={ row.from ? '' : __( 'Choose a day.', 'mantrabrain-starter-sites' ) } value={ row.from } onChange={ ( v ) => set( { from: v } ) } />
				<Text type="date" label={ __( 'Until (optional)', 'mantrabrain-starter-sites' ) } error={ row.until && row.until < row.from ? __( 'This is before the first day.', 'mantrabrain-starter-sites' ) : '' } min={ row.from } value={ row.until } onChange={ ( v ) => set( { until: v } ) } />
			</div>
			<Select label={ __( 'Hours', 'mantrabrain-starter-sites' ) } value={ kind } onChange={ ( v ) => set( { hours: { closed: [], open: [ [ '10:00', '14:00' ] ], whole: wholeDay }[ v ] } ) } options={ [ [ 'closed', __( 'Closed', 'mantrabrain-starter-sites' ) ], [ 'open', __( 'Other hours', 'mantrabrain-starter-sites' ) ], [ 'whole', __( 'Open 24 hours', 'mantrabrain-starter-sites' ) ] ] } />
			{ kind === 'open' && <div className="mantrio-special__times"><Times times={ row.hours } name={ name } onChange={ ( v ) => set( { hours: v } ) } />
				<Button small kind="ghost" icon={ row.hours.length < 2 ? 'plus' : 'minus' } onClick={ () => set( { hours: row.hours.length < 2 ? second( row.hours ) : [ row.hours[ 0 ] ] } ) }>{ row.hours.length < 2 ? __( 'Add a second time', 'mantrabrain-starter-sites' ) : __( 'Only one time', 'mantrabrain-starter-sites' ) }</Button></div> }
		</li>
	);
};

/* The text it was, or the days. Going back to the text brings back what was written there. */
export const OpeningField = ( { text, opening, onText, onOpening, placeholder } ) => {
	const label = __( 'Opening hours', 'mantrabrain-starter-sites' );
	if ( ! opening ) {
		const work = [ [ '09:00', '17:00' ] ];
		return <div className="mantrio-hours">
			<Text long rows={ 2 } label={ label } value={ text || '' } placeholder={ placeholder } onChange={ onText } />
			<Button small icon="calendar-days" onClick={ () => onOpening( { days: Object.fromEntries( order.map( ( d, i ) => [ d, i < 5 ? clone( work ) : [] ] ) ), special: [] } ) }>{ __( 'Set them day by day', 'mantrabrain-starter-sites' ) }</Button>
			<p className="mantrio-field__help">{ __( 'With holidays, a table on your pages, and hours that Google can read.', 'mantrabrain-starter-sites' ) }</p>
		</div>;
	}
	const { special } = opening;
	const setSpecial = ( list ) => onOpening( { ...opening, special: list } );
	return (
		<fieldset className={ cx( 'mantrio-hours', half && 'is-long' ) }>
			<legend>{ label }</legend>
			{ text && <p className="mantrio-field__help">{ sprintf( /* translators: %s: opening hours as they were written */ __( 'Written before: %s', 'mantrabrain-starter-sites' ), toPlain( text ).replace( /\n+/g, ', ' ) ) }</p> }
			<ul>{ week.map( ( d ) => <Day key={ d } day={ d } opening={ opening } onChange={ onOpening } /> ) }</ul>
			<p className="mantrio-hours__short"><Icon name="clock" size={ 15 } /><span>{ hoursText( opening ) }</span></p>
			<h4>{ __( 'Holidays and special days', 'mantrabrain-starter-sites' ) }</h4>
			{ special.length > 0 && <ul>{ special.map( ( row, i ) => <Special key={ i } row={ row } onChange={ ( v ) => setSpecial( special.map( ( x, j ) => ( j === i ? v : x ) ) ) } remove={ () => setSpecial( special.filter( ( _, j ) => j !== i ) ) } /> ) }</ul> }
			<div className="mantrio-hours__acts">
				{ special.length < most && <Button small icon="plus" onClick={ () => setSpecial( [ ...special, { from: '', until: '', hours: [], note: '' } ] ) }>{ __( 'Add a special day', 'mantrabrain-starter-sites' ) }</Button> }
				<Button small kind="ghost" onClick={ () => onOpening( null ) }>{ __( 'Write them as text instead', 'mantrabrain-starter-sites' ) }</Button>
			</div>
		</fieldset>
	);
};
