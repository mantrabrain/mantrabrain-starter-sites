/* The contact bar: up to three buttons at the bottom of phones. It is part of the website as "bar". */
import { __, sprintf, boot } from './core.js';
import { Button, Icon, Menu, Text, Toggle } from './ui.jsx';

const kinds = {
	call: { icon: 'phone', name: __( 'Call', 'mantrabrain-starter-sites' ), fact: 'phone', missing: __( 'Fill in your phone number above. Until then visitors do not see this button.', 'mantrabrain-starter-sites' ) },
	whatsapp: { icon: 'message-circle', name: 'WhatsApp' },
	route: { icon: 'map-pin', name: __( 'Directions to you', 'mantrabrain-starter-sites' ), fact: 'address', missing: __( 'Fill in your address above. Until then visitors do not see this button.', 'mantrabrain-starter-sites' ) },
	email: { icon: 'mail', name: __( 'Write an email', 'mantrabrain-starter-sites' ), fact: 'email', missing: __( 'Fill in your email above. Until then visitors do not see this button.', 'mantrabrain-starter-sites' ) },
	link: { icon: 'arrow-right', name: __( 'Page or link', 'mantrabrain-starter-sites' ) },
};
const most = 3;

const blank = ( kind ) => ( { kind, label: '', ...( kind === 'whatsapp' ? { number: '' } : kind === 'link' ? { url: '' } : {} ) } );

/* As the server reads it: with + or 00 and the code of the country. Without them the link could lead to somebody in another country. */
const isWorldwide = ( text ) => /^(\+|00)[1-9]\d{7,14}$/.test( text.replace( /\(0\)/g, '' ).replace( /[^\d+]/g, '' ) );

export const barWord = ( b ) => b.label || boot.bar_words[ b.kind ];

/* Facts without which a button of the bar is not shown. */
export const barMisses = ( doc ) => ( doc.bar?.on ? doc.bar.buttons : [] ).map( ( b ) => ( b.kind === 'whatsapp' ? ! b.number && ! doc.facts.phone && 'phone' : kinds[ b.kind ].fact && ! String( doc.facts[ kinds[ b.kind ].fact ] || '' ).trim() && kinds[ b.kind ].fact ) ).filter( Boolean );

/* WhatsApp has a number, but nobody knows of which country. */
export const isLocalNumber = ( doc, b ) => b.kind === 'whatsapp' && !! ( b.number || doc.facts.phone ) && ! isWorldwide( b.number || doc.facts.phone );

export const BarPanel = ( { doc, change, LinkField, device, setDevice } ) => {
	const bar = doc.bar || { on: false, buttons: [] };
	const set = ( next, key ) => change( ( d ) => {
		d.bar = { ...bar, ...next };
	}, key ? { key: 'bar-' + key } : {} );
	const setButton = ( i, more, key ) => set( { buttons: bar.buttons.map( ( b, j ) => ( j === i ? { ...b, ...more } : b ) ) }, key );
	const start = () => {
		const have = [ 'call', 'route', 'email' ].filter( ( k ) => String( doc.facts[ kinds[ k ].fact ] || '' ).trim() );
		return ( have.length ? have : [ 'call' ] ).map( blank );
	};
	const left = Object.keys( kinds ).filter( ( k ) => ! bar.buttons.some( ( b ) => b.kind === k ) );
	const swap = ( i ) => {
		const buttons = [ ...bar.buttons ];
		buttons.splice( i - 1, 0, ...buttons.splice( i, 1 ) );
		set( { buttons } );
	};
	const hint = ( b ) => {
		if ( b.kind === 'whatsapp' ) {
			const number = b.number || doc.facts.phone || '';
			return number && isWorldwide( number ) ? '' : __( 'Write the number with + and the code of your country, such as +49 170 1234567. Until then visitors do not see this button.', 'mantrabrain-starter-sites' );
		}
		if ( b.kind === 'link' ) {
			return b.url ? '' : __( 'Choose where it leads. Until then visitors do not see this button.', 'mantrabrain-starter-sites' );
		}
		return String( doc.facts[ kinds[ b.kind ].fact ] || '' ).trim() ? '' : kinds[ b.kind ].missing;
	};
	return (
		<div className="mantrio-every mantrio-barset">
			<h3>{ __( 'Contact bar on phones', 'mantrabrain-starter-sites' ) }</h3>
			<Toggle label={ __( 'Show it', 'mantrabrain-starter-sites' ) } help={ __( 'Up to three buttons that stay at the bottom of the screen, on every page.', 'mantrabrain-starter-sites' ) } checked={ bar.on } onChange={ ( on ) => {
				set( { on, buttons: bar.buttons.length ? bar.buttons : start() } );
				on && setDevice( 'mobile' );
			} } />
			{ bar.on && <>
				{ bar.buttons.length > 0 && <ul>{ bar.buttons.map( ( b, i ) => {
					const { icon, name } = kinds[ b.kind ];
					return <li key={ b.kind }>
						<div className="mantrio-special__head"><Icon name={ icon } size={ 16 } /><strong>{ name }</strong>
							{ i > 0 && <Button small kind="ghost" icon="arrow-up" label={ sprintf( /* translators: %s: name of a button */ __( 'Move "%s" up', 'mantrabrain-starter-sites' ), name ) } onClick={ () => swap( i ) } /> }
							<Button small kind="ghost" icon="trash-2" label={ sprintf( /* translators: %s: name of a button */ __( 'Remove "%s"', 'mantrabrain-starter-sites' ), name ) } onClick={ () => set( { buttons: bar.buttons.filter( ( x ) => x !== b ) } ) } /></div>
						{ hint( b ) && <p className="mantrio-barset__hint"><Icon name="info" size={ 15 } /><span>{ hint( b ) }</span></p> }
						{ b.kind === 'whatsapp' && <Text type="tel" label={ __( 'WhatsApp number', 'mantrabrain-starter-sites' ) } value={ b.number } placeholder={ doc.facts.phone || '+49 170 1234567' } help={ __( 'Empty means your phone number.', 'mantrabrain-starter-sites' ) } maxLength={ 40 } onChange={ ( v ) => setButton( i, { number: v }, 'number' ) } /> }
						{ b.kind === 'link' && <LinkField label={ __( 'Leads to', 'mantrabrain-starter-sites' ) } value={ b.url } doc={ doc } onChange={ ( v ) => setButton( i, { url: v }, 'url' ) } /> }
						<Text label={ __( 'Word on the button', 'mantrabrain-starter-sites' ) } value={ b.label } placeholder={ boot.bar_words[ b.kind ] } maxLength={ 24 } onChange={ ( v ) => setButton( i, { label: v }, 'label' + b.kind ) } />
					</li>;
				} ) }</ul> }
				<div className="mantrio-hours__acts">
					{ bar.buttons.length < most && <div className="mantrio-barset__add"><Menu label={ __( 'Add a button', 'mantrabrain-starter-sites' ) } icon="plus" items={ left.map( ( k ) => ( { icon: kinds[ k ].icon, label: kinds[ k ].name, run: () => set( { buttons: [ ...bar.buttons, blank( k ) ] } ) } ) ) } /><span aria-hidden="true">{ __( 'Add a button', 'mantrabrain-starter-sites' ) }</span></div> }
					{ device !== 'mobile' && <Button small kind="ghost" icon="smartphone" onClick={ () => setDevice( 'mobile' ) }>{ __( 'See it on a phone', 'mantrabrain-starter-sites' ) }</Button> }
				</div>
			</> }
		</div>
	);
};
