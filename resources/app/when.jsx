/* When a section is shown. See Design/When.php, which decides it for every visit. */
import { __, sprintf, boot } from './core.js';
import { Choice, Field, Notice, Text } from './ui.jsx';

const dayName = ( n, style ) => new Intl.DateTimeFormat( document.documentElement.lang || undefined, { weekday: style, timeZone: 'UTC' } ).format( new Date( Date.UTC( 2024, 0, n ) ) );
const dayOf = ( v ) => new Intl.DateTimeFormat( document.documentElement.lang || undefined, { dateStyle: 'medium', timeZone: 'UTC' } ).format( new Date( v + 'T00:00:00Z' ) );

const roleName = ( slug ) => boot.all_roles.find( ( r ) => r.slug === slug )?.name || slug;

/* The rule in words, for the list of sections. */
export const whenWords = ( when ) => ( when ? [
	when.from && sprintf( /* translators: %s: date */ __( 'from %s', 'mantrabrain-starter-sites' ), dayOf( when.from ) ),
	when.until && sprintf( /* translators: %s: date */ __( 'until %s', 'mantrabrain-starter-sites' ), dayOf( when.until ) ),
	when.days && when.days.map( ( n ) => dayName( n, 'short' ) ).join( ', ' ),
	when.who === 'in' && ( when.roles ? sprintf( /* translators: %s: names of roles */ __( 'only for: %s', 'mantrabrain-starter-sites' ), when.roles.map( roleName ).join( ', ' ) ) : __( 'only for people who are logged in', 'mantrabrain-starter-sites' ) ),
	when.who === 'out' && __( 'only for people who are not logged in', 'mantrabrain-starter-sites' ),
	when.link && sprintf( /* translators: %s: such as ?for=newsletter */ __( 'only with %s in the link', 'mantrabrain-starter-sites' ), '?for=' + when.link ),
].filter( Boolean ).join( '; ' ) : '' );

export const WhenFields = ( { value, onChange } ) => {
	const when = value || {};
	const set = ( part ) => {
		const next = Object.fromEntries( Object.entries( { ...when, ...part } ).filter( ( [ , v ] ) => v && ( ! Array.isArray( v ) || v.length ) ) );
		onChange( Object.keys( next ).length ? next : undefined );
	};
	const roles = when.roles || [];
	const days = when.days || [ 1, 2, 3, 4, 5, 6, 7 ];
	const date = ( name, label ) => <Field label={ label }>{ ( a ) => <input type="date" { ...a } value={ when[ name ] || '' } onChange={ ( e ) => set( { [ name ]: e.target.value } ) } /> }</Field>;
	return <>
		<div className="mantrio-pair">{ date( 'from', __( 'From', 'mantrabrain-starter-sites' ) ) }{ date( 'until', __( 'Until, that day included', 'mantrabrain-starter-sites' ) ) }</div>
		{ when.from && when.until && when.from > when.until && <Notice kind="warning">{ __( 'The end is before the start, so nobody ever sees it.', 'mantrabrain-starter-sites' ) }</Notice> }
		<fieldset className="mantrio-days"><legend>{ __( 'On these days', 'mantrabrain-starter-sites' ) }</legend>
			{ [ 1, 2, 3, 4, 5, 6, 7 ].map( ( n ) => <label key={ n } title={ dayName( n, 'long' ) }><input type="checkbox" aria-label={ dayName( n, 'long' ) } checked={ days.includes( n ) } disabled={ days.length === 1 && days[ 0 ] === n } onChange={ () => set( { days: days.includes( n ) ? days.filter( ( x ) => x !== n ) : days.length === 6 ? [] : [ ...days, n ].sort() } ) } /><span>{ dayName( n, 'short' ) }</span></label> ) }
		</fieldset>
		<Choice label={ __( 'Who sees it', 'mantrabrain-starter-sites' ) } value={ when.who || '' } onChange={ ( v ) => set( { who: v, roles: [] } ) } options={ [ [ '', __( 'Everybody', 'mantrabrain-starter-sites' ) ], [ 'in', __( 'Logged in', 'mantrabrain-starter-sites' ) ], [ 'out', __( 'Guests', 'mantrabrain-starter-sites' ) ] ] } />
		{ when.who === 'in' && <fieldset className="mantrio-roles"><legend>{ __( 'Only these roles', 'mantrabrain-starter-sites' ) }</legend><p className="mantrio-field__help">{ __( 'None chosen: everybody who is logged in.', 'mantrabrain-starter-sites' ) }</p><div>
			{ boot.all_roles.map( ( r ) => <label key={ r.slug }><input type="checkbox" checked={ roles.includes( r.slug ) } onChange={ () => set( { roles: roles.includes( r.slug ) ? roles.filter( ( x ) => x !== r.slug ) : [ ...roles, r.slug ] } ) } />{ r.name }</label> ) }</div></fieldset> }
		<Text label={ __( 'Only for visitors of a certain link', 'mantrabrain-starter-sites' ) } placeholder="newsletter" value={ when.link || '' } onChange={ ( v ) => set( { link: v.toLowerCase().replace( /\s+/g, '-' ).replace( /[^a-z0-9_-]/g, '' ).slice( 0, 40 ) } ) } help={ when.link ? sprintf( /* translators: %s: end of an address, such as ?for=newsletter */ __( 'Put %s at the end of the link in your mail or advert. Others do not see the section.', 'mantrabrain-starter-sites' ), '?for=' + when.link ) : __( 'One word, for an offer that only the readers of your newsletter see. Empty: everybody.', 'mantrabrain-starter-sites' ) } />
		<p className="mantrio-muted">{ __( 'The studio always shows the section. It follows the clock of your site. Do not put secrets here: the search of your site may still find the text.', 'mantrabrain-starter-sites' ) }</p>
	</>;
};
