/* When a section is shown. See Design/When.php, which decides it for every visit. */
import { __, sprintf } from './core.js';
import { Choice, Field, Notice } from './ui.jsx';

const dayName = ( n, style ) => new Intl.DateTimeFormat( document.documentElement.lang || undefined, { weekday: style, timeZone: 'UTC' } ).format( new Date( Date.UTC( 2024, 0, n ) ) );
const dayOf = ( v ) => new Intl.DateTimeFormat( document.documentElement.lang || undefined, { dateStyle: 'medium', timeZone: 'UTC' } ).format( new Date( v + 'T00:00:00Z' ) );

/* The rule in words, for the list of sections. */
export const whenWords = ( when ) => ( when ? [
	when.from && sprintf( /* translators: %s: date */ __( 'from %s', 'blocklify-ai' ), dayOf( when.from ) ),
	when.until && sprintf( /* translators: %s: date */ __( 'until %s', 'blocklify-ai' ), dayOf( when.until ) ),
	when.days && when.days.map( ( n ) => dayName( n, 'short' ) ).join( ', ' ),
	when.who === 'in' && __( 'only for people who are logged in', 'blocklify-ai' ),
	when.who === 'out' && __( 'only for people who are not logged in', 'blocklify-ai' ),
].filter( Boolean ).join( '; ' ) : '' );

export const WhenFields = ( { value, onChange } ) => {
	const when = value || {};
	const set = ( part ) => {
		const next = Object.fromEntries( Object.entries( { ...when, ...part } ).filter( ( [ , v ] ) => v && ( ! Array.isArray( v ) || ( v.length && v.length < 7 ) ) ) );
		onChange( Object.keys( next ).length ? next : undefined );
	};
	const days = when.days || [ 1, 2, 3, 4, 5, 6, 7 ];
	const date = ( name, label ) => <Field label={ label }>{ ( a ) => <input type="date" { ...a } value={ when[ name ] || '' } onChange={ ( e ) => set( { [ name ]: e.target.value } ) } /> }</Field>;
	return <>
		<div className="bk-pair">{ date( 'from', __( 'From', 'blocklify-ai' ) ) }{ date( 'until', __( 'Until, that day included', 'blocklify-ai' ) ) }</div>
		{ when.from && when.until && when.from > when.until && <Notice kind="warning">{ __( 'The end is before the start, so nobody ever sees it.', 'blocklify-ai' ) }</Notice> }
		<fieldset className="bk-days"><legend>{ __( 'On these days', 'blocklify-ai' ) }</legend>
			{ [ 1, 2, 3, 4, 5, 6, 7 ].map( ( n ) => <label key={ n } title={ dayName( n, 'long' ) }><input type="checkbox" aria-label={ dayName( n, 'long' ) } checked={ days.includes( n ) } disabled={ days.length === 1 && days[ 0 ] === n } onChange={ () => set( { days: days.includes( n ) ? days.filter( ( x ) => x !== n ) : [ ...days, n ].sort() } ) } /><span>{ dayName( n, 'short' ) }</span></label> ) }
		</fieldset>
		<Choice label={ __( 'Who sees it', 'blocklify-ai' ) } value={ when.who || '' } onChange={ ( v ) => set( { who: v } ) } options={ [ [ '', __( 'Everybody', 'blocklify-ai' ) ], [ 'in', __( 'Logged in', 'blocklify-ai' ) ], [ 'out', __( 'Not logged in', 'blocklify-ai' ) ] ] } />
		<p className="bk-muted">{ __( 'The studio always shows the section. It follows the clock of your site. Do not put secrets here: the search of your site may still find the text.', 'blocklify-ai' ) }</p>
	</>;
};
