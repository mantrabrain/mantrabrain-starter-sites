/* "Opening soon": the sign visitors see until the owner opens the website. */
import { useState } from '@wordpress/element';
import { __, sprintf, boot, api, update, store, useStore } from './core.js';
import { Button, Icon, Notice, Text, Toggle, Card, Field, toast } from './ui.jsx';

/* Change the sign. Errors go to whoever asks. */
export const changeSign = async ( data ) => {
	const got = await api( 'POST', '/sign', data );
	// The bar of WordPress was drawn with the page.
	const node = document.getElementById( 'wp-admin-bar-mantrio-sign' );
	if ( node ) {
		node.style.display = got.sign.on ? '' : 'none';
	}
	update( got );
};

const useChange = () => {
	const [ busy, setBusy ] = useState( '' );
	const run = async ( name, data, text ) => {
		setBusy( name );
		try {
			await changeSign( data );
			toast( text );
			setBusy( '' );
			return true;
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
			setBusy( '' );
			return false;
		}
	};
	return [ busy, run ];
};

const OpenButton = ( { kind = 'primary', small } ) => {
	const [ busy, run ] = useChange();
	return <Button kind={ kind } small={ small } icon="store" busy={ !! busy } onClick={ () => run( 'open', { on: false }, __( 'Your website is open. Visitors see it now.', 'mantrabrain-starter-sites' ) ) }>{ __( 'Open the website', 'mantrabrain-starter-sites' ) }</Button>;
};

/* Another plugin that hides the site as well. */
export const OtherSigns = () => {
	const { sign } = useStore();
	return sign.others.map( ( o ) => <Notice key={ o.name } kind="warning" action={ boot.can.manage && <Button small href={ o.url } target="_blank" rel="noreferrer">{ __( 'Settings', 'mantrabrain-starter-sites' ) }</Button> }>
		{ o.part
			? sprintf( /* translators: %s: name of a plugin */ __( '%s hides your shop from visitors with a sign of its own.', 'mantrabrain-starter-sites' ), o.name )
			: sprintf( /* translators: %s: name of a plugin */ __( '%s hides your site from visitors with a sign of its own. Switch that off there, too, when you open.', 'mantrabrain-starter-sites' ), o.name ) }
	</Notice> );
};

/* A line on all screens as long as the sign is up. */
export const SignBar = () => {
	const { sign } = useStore();
	const text = __( 'Visitors see your sign and not your website.', 'mantrabrain-starter-sites' );
	if ( ! sign.on ) {
		return null;
	}
	return boot.can.manage
		? <a className="mantrio-jobbar is-failed" href="#/settings/sign"><Icon name="eye-off" /><span>{ text }</span><strong>{ __( 'Change', 'mantrabrain-starter-sites' ) }</strong></a>
		: <div className="mantrio-jobbar is-failed"><Icon name="eye-off" /><span>{ text }</span></div>;
};

/* After a launch behind the sign. */
export const StillClosed = () => {
	const { sign } = useStore();
	return <>
		{ sign.on && <Notice kind="warning" action={ boot.can.manage && <OpenButton small /> }>{ boot.can.manage ? __( 'Visitors still see your sign. Look at everything in peace, then open.', 'mantrabrain-starter-sites' ) : __( 'Visitors still see the sign. An administrator can open the website.', 'mantrabrain-starter-sites' ) }</Notice> }
		<OtherSigns />
	</>;
};

/* The part "Opening soon" of the settings. */
export const SignSettings = () => {
	const { sign } = useStore();
	const [ draft, setDraft ] = useState( { text: sign.text, contact: sign.contact, form: sign.form } );
	const [ busy, run ] = useChange();
	// What the server made of it, for example without spaces around the sentence.
	const send = async ( name, data, text ) => await run( name, data, text ) && setDraft( { text: store.sign.text, contact: store.sign.contact, form: store.sign.form } );
	const changed = draft.text !== sign.text || draft.contact !== sign.contact || draft.form !== sign.form;
	const set = ( name ) => ( value ) => setDraft( ( d ) => ( { ...d, [ name ]: value } ) );
	const copy = async ( e ) => {
		const field = e.currentTarget.closest( '.mantrio-copy' ).querySelector( 'input' );
		let done = false;
		try {
			await window.navigator.clipboard.writeText( sign.pass );
			done = true;
		} catch ( x ) {
			// Sites without https have no clipboard for scripts.
			field.select();
			done = document.execCommand( 'copy' );
		}
		toast( done ? __( 'The link is copied.', 'mantrabrain-starter-sites' ) : __( 'Copy the marked link with the keys.', 'mantrabrain-starter-sites' ) );
	};
	return <form onSubmit={ ( e ) => {
		e.preventDefault();
		send( 'save', draft, __( 'Saved.', 'mantrabrain-starter-sites' ) );
	} }><Card className="is-rows" title={ __( 'Opening soon', 'mantrabrain-starter-sites' ) } help={ __( 'A sign in the look of your website, on every page, until you open. You and everybody who may write here see the website itself.', 'mantrabrain-starter-sites' ) }>
		<OtherSigns />
		<div className="mantrio-signstate">
			<div><strong>{ sign.on ? __( 'Visitors see the sign', 'mantrabrain-starter-sites' ) : __( 'Visitors see your website', 'mantrabrain-starter-sites' ) }</strong>
				<p>{ sign.on ? __( 'Search engines are asked to come back later. If they know your website already, open it within a few days, or it can drop out of their results.', 'mantrabrain-starter-sites' ) : __( 'It is a sign and no lock: who knows the exact address of a photo or a file can still open it.', 'mantrabrain-starter-sites' ) }</p></div>
			<div className="mantrio-row">
				{ sign.on ? <OpenButton /> : <Button kind="primary" icon="eye-off" busy={ busy === 'on' } onClick={ () => send( 'on', { ...draft, on: true }, __( 'The sign is up.', 'mantrabrain-starter-sites' ) ) }>{ __( 'Put up the sign', 'mantrabrain-starter-sites' ) }</Button> }
				<Button icon="eye" href={ sign.look } target="_blank" rel="noreferrer">{ __( 'See the sign', 'mantrabrain-starter-sites' ) }</Button>
			</div>
		</div>
		<Text label={ __( 'Your sentence', 'mantrabrain-starter-sites' ) } help={ __( 'For example when you open.', 'mantrabrain-starter-sites' ) } maxLength={ 160 } placeholder={ sign.usual } value={ draft.text } onChange={ set( 'text' ) } />
		<Toggle label={ __( 'Show phone, email and address', 'mantrabrain-starter-sites' ) } help={ __( 'What is not filled in is left out.', 'mantrabrain-starter-sites' ) } checked={ draft.contact } onChange={ set( 'contact' ) } />
		<Toggle label={ __( 'Ask for the email address', 'mantrabrain-starter-sites' ) } help={ __( 'Visitors can sign up to hear when you open. You find them under Messages, and in your newsletter if you have set one up under Forms.', 'mantrabrain-starter-sites' ) } checked={ draft.form } onChange={ set( 'form' ) } />
		{ sign.on && sign.pass && <Field label={ __( 'Link past the sign', 'mantrabrain-starter-sites' ) } help={ __( 'Whoever opens it sees the website for a month, without an account. A new link ends the old one.', 'mantrabrain-starter-sites' ) }>
			{ ( a ) => <div className="mantrio-key"><div className="mantrio-copy"><input type="text" readOnly dir="ltr" { ...a } value={ sign.pass } onFocus={ ( e ) => e.target.select() } /><Button icon="copy" label={ __( 'Copy', 'mantrabrain-starter-sites' ) } onClick={ copy } /><Button icon="refresh-cw" label={ __( 'Make a new link', 'mantrabrain-starter-sites' ) } busy={ busy === 'renew' } onClick={ () => run( 'renew', { renew: true }, __( 'There is a new link. The one before no longer works.', 'mantrabrain-starter-sites' ) ) } /></div></div> }
		</Field> }
		<div className="mantrio-savebar"><span role="status">{ changed && __( 'Not saved yet', 'mantrabrain-starter-sites' ) }</span><Button kind={ changed ? 'primary' : undefined } type="submit" busy={ busy === 'save' } disabled={ ! changed }>{ __( 'Save', 'mantrabrain-starter-sites' ) }</Button></div>
	</Card></form>;
};
