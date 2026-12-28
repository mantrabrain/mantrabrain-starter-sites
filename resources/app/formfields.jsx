/* Fields for forms and announcements: which ones are shown, and the kinds of fields only they have. */
import { useState } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf, boot, sectionBySlug, clone } from './core.js';
import { Dialog, Field, Icon, Select, Notice, Button, Text, cx } from './ui.jsx';

const pickKinds = [ 'select', 'radio', 'checks' ];
const meets = ( rule, data ) => ( Array.isArray( rule ) ? data[ rule[ 0 ] ] === rule[ 1 ] : !! data[ rule ] );

/* Whether a field belongs to what is set now. */
export const isShown = ( field, data ) => ! field.hidden && ! ( field.for && ! field.for.includes( data.kind ) ) && ! ( field.if && ! meets( field.if, data ) ) && ! ( field.unless && meets( field.unless, data ) );

/* Settings that people need now and then stand together behind one line. */
export const Group = ( { name, children } ) => {
	const [ open, setOpen ] = useState( name === 'showing' );
	return <div className={ cx( 'mantrio-group', open && 'is-open' ) }>
		<button type="button" aria-expanded={ open } onClick={ () => setOpen( ! open ) }><Icon name={ open ? 'chevron-down' : 'chevron-right' } size={ 16 } />{ boot.labels[ name ] || name }</button>
		{ open && <div>{ children }</div> }
	</div>;
};

/* A field an add-on draws itself: "ui" says which one. */
const ownField = ( field ) => ( field.ui ? applyFilters( 'mantrio.field', null, field.ui ) : null );

/* A field of a kind only forms and announcements have; null for every other one. */
export const OwnField = ( { field, label, value, doc, data, onChange, onMany, list } ) => {
	const Own = ownField( field );
	if ( Own ) {
		return <Own field={ field } label={ label } value={ value } doc={ doc } data={ data } list={ list } onChange={ onChange } onMany={ onMany } />;
	}
	if ( field.type === 'kind' ) {
		return <>
			<Select label={ __( 'Kind of answer', 'mantrabrain-starter-sites' ) } value={ value } options={ field.choices.filter( ( k ) => boot.kinds[ k ] || k === value ).map( ( k ) => [ k, boot.kinds[ k ] || k ] ) } onChange={ ( kind ) => onMany( { kind, ...( pickKinds.includes( kind ) && ! data.options ? { options: __( 'First answer<br>Second answer', 'mantrabrain-starter-sites' ) } : {} ) } ) } />
			{ value === 'consent' && boot.messages && <p className="mantrio-muted">{ boot.messages.policy ? __( 'A link to your privacy page stands below it.', 'mantrabrain-starter-sites' ) : __( 'Choose your privacy page in WordPress under Settings, Privacy. Then a link to it stands below.', 'mantrabrain-starter-sites' ) }</p> }
			{ value === 'publish' && <p className="mantrio-muted">{ __( 'Only a review with this box ticked can be shown on the website. Better do not require it, so that people are free to choose.', 'mantrabrain-starter-sites' ) }</p> }
			{ value === 'file' && <p className="mantrio-muted">{ __( 'PDF, photos, Word, OpenDocument and text. Files are kept locked, only you can open them under Messages, and they are deleted with the message.', 'mantrabrain-starter-sites' ) }</p> }
		</>;
	}
	if ( field.type === 'amount' ) {
		return <Field label={ field.unit ? `${ label } (${ field.unit })` : label } help={ field.help }>{ ( a ) => <input type="number" { ...a } min={ field.min } max={ field.max } defaultValue={ value } onChange={ ( e ) => e.target.value !== '' && e.target.checkValidity() && onChange( Number( e.target.value ), 'text' ) } onBlur={ ( e ) => {
			// What does not fit goes back to what is stored.
			if ( e.target.value === '' || ! e.target.checkValidity() ) {
				e.target.value = value;
			}
		} } /> }</Field>;
	}
	if ( field.type === 'day' ) {
		return <Field label={ label } help={ field.help }>{ ( a ) => <input type="date" { ...a } value={ value || '' } onChange={ ( e ) => onChange( e.target.value, 'text' ) } /> }</Field>;
	}
	if ( field.type === 'review' ) {
		return value ? <p className="mantrio-muted">{ __( 'A customer has sent this review with your form. You may shorten it, but do not change what it says.', 'mantrabrain-starter-sites' ) }</p> : null;
	}
	if ( field.type === 'address' && field.plain ) {
		return <Text type="url" label={ label } value={ value || '' } placeholder="https://" help={ field.help } onChange={ ( v ) => onChange( v, 'text' ) } />;
	}
	if ( field.type === 'pages' ) {
		const list = value || [];
		return <fieldset className="mantrio-roles"><legend>{ label }</legend>
			<label><input type="checkbox" checked={ ! list.length } onChange={ ( e ) => onChange( e.target.checked ? [] : [ doc.pages[ 0 ].id ] ) } />{ __( 'Everywhere', 'mantrabrain-starter-sites' ) }</label>
			{ list.length > 0 && doc.pages.map( ( p ) => <label key={ p.id } className="is-inner"><input type="checkbox" checked={ list.includes( p.id ) } onChange={ ( e ) => onChange( e.target.checked ? [ ...list, p.id ] : list.filter( ( x ) => x !== p.id ) ) } />{ p.title }</label> ) }
		</fieldset>;
	}
	if ( field.only === 'pages' ) {
		const now = doc.pages.find( ( p ) => [ 'page:' + p.id, 'page:' + p.slug ].includes( value ) );
		return <Select label={ label } value={ now ? 'page:' + now.id : '' } onChange={ onChange } options={ [ [ '', __( 'The text of thanks', 'mantrabrain-starter-sites' ) ], ...doc.pages.map( ( p ) => [ 'page:' + p.id, sprintf( /* translators: %s: title of a page */ __( 'Page: %s', 'mantrabrain-starter-sites' ), p.title ) ] ) ] } />;
	}
	if ( field.type === 'choice' && field.list ) {
		return <Select label={ label } value={ value } onChange={ onChange } options={ field.choices.map( ( c ) => [ c, field.names?.[ c ] || boot.labels[ c ] || c ] ) } />;
	}
	return null;
};
export const isOwn = ( field ) => !! ownField( field ) || [ 'kind', 'amount', 'day', 'pages', 'review' ].includes( field.type ) || !! field.plain || field.only === 'pages' || ( field.type === 'choice' && !! field.list );

/* Ready forms. onPick gets everything a form consists of. */
export const FormStarts = ( { onPick } ) => {
	const [ open, setOpen ] = useState( false );
	return <>
		<Button small kind="ghost" icon="list-checks" onClick={ () => setOpen( true ) }>{ __( 'Use a ready form', 'mantrabrain-starter-sites' ) }</Button>
		{ open && <Dialog title={ __( 'What is the form for?', 'mantrabrain-starter-sites' ) } onClose={ () => setOpen( false ) }>
			<div className="mantrio-readies">{ Object.entries( boot.starts ).map( ( [ id, s ] ) => <button key={ id } type="button" onClick={ () => {
				setOpen( false );
				onPick( { fields: clone( s.fields ), button: s.button, thanks: s.thanks, formname: s.title } );
			} }><strong>{ s.title }</strong><span>{ s.text }</span></button> ) }</div>
			<p className="mantrio-muted">{ __( 'It takes the place of the questions you have here. Undo brings them back.', 'mantrabrain-starter-sites' ) }</p>
		</Dialog> }
	</>;
};

/* Announcement: which of the three. */
export const AnnounceDialog = ( { onPick, onClose } ) => (
	<Dialog title={ __( 'How should the announcement look?', 'mantrabrain-starter-sites' ) } onClose={ onClose } wide className="is-announce">
		<div className="mantrio-add__list">{ boot.sections.filter( ( s ) => s.frame === 'announce' ).map( ( s ) => <button key={ s.slug } type="button" onClick={ () => onPick( s.slug ) }>{ s.thumb && <img src={ s.thumb } alt="" loading="lazy" /> }<strong>{ s.title }</strong><span>{ s.description }</span></button> ) }</div>
		<p className="mantrio-muted">{ __( 'It shows on the pages you choose, for as long as you want. Nothing covers the page at the moment people arrive, because search engines and readers do not like that.', 'mantrabrain-starter-sites' ) }</p>
	</Dialog>
);

/* What the panel says about an announcement: when visitors see it. */
export const AnnounceNote = ( { doc, item } ) => {
	const { from, until, when } = item.data;
	const now = new Date();
	const today = `${ now.getFullYear() }-${ String( now.getMonth() + 1 ).padStart( 2, '0' ) }-${ String( now.getDate() ).padStart( 2, '0' ) }`;
	const uses = when === 'click' && ! JSON.stringify( [ doc.pages, doc.header, doc.footer, doc.parts ] ).includes( '#mantrio-announce' );
	return <>
		{ until && until < today && <Notice kind="warning">{ __( 'The last day is over. Visitors do not see it any more.', 'mantrabrain-starter-sites' ) }</Notice> }
		{ from && until && until < from && <Notice kind="warning">{ __( 'The last day is before the first one.', 'mantrabrain-starter-sites' ) }</Notice> }
		{ uses && <Notice>{ __( 'No button opens it yet. Choose "Open the announcement" as the link of a button.', 'mantrabrain-starter-sites' ) }</Notice> }
		<p className="mantrio-muted">{ sectionBySlug[ item.section ]?.slug === 'notice-bar' ? __( 'It goes live with the next launch. Once somebody closes it, it stays away for the time you set.', 'mantrabrain-starter-sites' ) : __( 'It goes live with the next launch. Here you see it at once; visitors see it at the moment you choose below.', 'mantrabrain-starter-sites' ) }</p>
	</>;
};
