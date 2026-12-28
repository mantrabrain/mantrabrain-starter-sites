/* Settings. Each part is saved on its own button, and tells what is wrong next to the field. */
import { useState, useEffect } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf, boot, api, update, useStore, go } from './core.js';
import { SignSettings } from './sign.jsx';
import { Button, Notice, Text, Select, Toggle, Choice, Field, Badge, toast, Confirm, Icon, Card } from './ui.jsx';
import { OpeningField } from './hours.jsx';

/* Add-ons put their settings here, too: [ id, name, icon, '', Component ]. The component gets the id. */
const tabs = applyFilters( 'mantrio.settings', [
	[ 'general', __( 'General', 'mantrabrain-starter-sites' ), 'sliders-horizontal', __( 'How the studio looks and what a launch does.', 'mantrabrain-starter-sites' ) ],
	[ 'business', __( 'Your business', 'mantrabrain-starter-sites' ), 'store', __( 'New websites in the studio start with this, and so do phone, address and hours as dynamic data in blocks. A website you launch brings its own.', 'mantrabrain-starter-sites' ) ],
	[ 'sign', __( 'Opening soon', 'mantrabrain-starter-sites' ), 'eye-off', '', SignSettings ],
	[ 'forms', __( 'Forms', 'mantrabrain-starter-sites' ), 'mail', __( 'Where messages go, your newsletter, and protection against spam.', 'mantrabrain-starter-sites' ) ],
	[ 'ai', __( 'AI', 'mantrabrain-starter-sites' ), 'sparkles', __( 'You bring your own AI service and pay it directly. Mantrio adds no cost and sends nothing until you press an AI button.', 'mantrabrain-starter-sites' ) ],
	[ 'theme', __( 'Theme and editor', 'mantrabrain-starter-sites' ), 'palette', boot.theme.known ? sprintf( /* translators: %s: name of a theme */ __( 'Your theme %s is known to Mantrio. Its demos are under Starter sites.', 'mantrabrain-starter-sites' ), boot.theme.name ) : sprintf( /* translators: %s: name of a theme */ __( 'Your theme %s has no demos of its own here. The studio and all designs for every theme work with it.', 'mantrabrain-starter-sites' ), boot.theme.name ) ],
	[ 'import', __( 'Import', 'mantrabrain-starter-sites' ), 'download', __( 'How the demo of a theme comes to your site.', 'mantrabrain-starter-sites' ) ],
	[ 'people', __( 'Permissions', 'mantrabrain-starter-sites' ), 'users', __( 'Imports, undo and these settings always need an administrator.', 'mantrabrain-starter-sites' ) ],
	[ 'advanced', __( 'History and advanced', 'mantrabrain-starter-sites' ), 'settings', __( 'What is kept, and help for finding a fault.', 'mantrabrain-starter-sites' ) ],
] );

/* What is not saved yet waits here while another screen is open. */
let left = null;
const tabOf = ( name ) => ( /^(form|news|turnstile)_/.test( name ) ? 'forms' : /^fact_/.test( name ) ? 'business' : /^ai_/.test( name ) ? 'ai' : name === 'history_limit' ? 'advanced' : 'import' );

export const Settings = ( { args } ) => {
	const tab = tabs.some( ( t ) => t[ 0 ] === args[ 0 ] ) ? args[ 0 ] : 'general';
	const [ , name, , about, Own ] = tabs.find( ( t ) => t[ 0 ] === tab );
	const { settings } = useStore();
	const [ draft, setDraft ] = useState( left || settings );
	const [ errors, setErrors ] = useState( {} );
	const [ error, setError ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const changed = JSON.stringify( draft ) !== JSON.stringify( settings );
	const set = ( name ) => ( value ) => setDraft( ( d ) => ( { ...d, [ name ]: value } ) );
	const save = async ( values = draft ) => {
		setBusy( true );
		setErrors( {} );
		setError( '' );
		try {
			const data = await api( 'POST', '/settings', values );
			update( { ...data, theme: data.settings.admin_theme } );
			setDraft( data.settings );
			boot.page_status = data.settings.page_status;
			boot.import = { ...boot.import, identity: data.settings.import_identity };
			toast( __( 'Saved.', 'mantrabrain-starter-sites' ) );
		} catch ( e ) {
			const wrong = Object.keys( e.data.fields || {} );
			setErrors( e.data.fields || {} );
			setError( e.message );
			wrong.length && ! wrong.some( ( n ) => tabOf( n ) === tab ) && go( 'settings/' + tabOf( wrong[ 0 ] ) );
		}
		setBusy( false );
	};
	useEffect( () => {
		left = changed ? draft : null;
	}, [ changed, draft ] );
	useEffect( () => {
		const on = ( e ) => changed && e.preventDefault();
		window.addEventListener( 'beforeunload', on );
		return () => window.removeEventListener( 'beforeunload', on );
	}, [ changed ] );

	const number = ( name, label, help ) => <Text key={ name } type="number" label={ label } help={ help } error={ errors[ name ] } value={ draft[ name ] } onChange={ set( name ) } />;
	const toggle = ( name, label, help ) => <Toggle key={ name } label={ label } help={ help } checked={ draft[ name ] } onChange={ set( name ) } />;
	const roles = ( name, label, help ) => (
		<fieldset className="mantrio-roles"><legend>{ label }</legend><p>{ help }</p><div>
			{ boot.roles.map( ( r ) => (
				<label key={ r.slug }><input type="checkbox" disabled={ r.slug === 'administrator' } checked={ draft[ name ].includes( r.slug ) } onChange={ ( e ) => set( name )( e.target.checked ? [ ...draft[ name ], r.slug ] : draft[ name ].filter( ( x ) => x !== r.slug ) ) } />{ r.name }</label>
			) ) }</div>
		</fieldset>
	);

	return (
		<div className="mantrio-page">
			<div className="mantrio-page__head"><h1>{ __( 'Settings', 'mantrabrain-starter-sites' ) }</h1></div>
			<div className="mantrio-settings">
				<nav aria-label={ __( 'Settings', 'mantrabrain-starter-sites' ) }>{ tabs.map( ( [ id, title, icon ] ) => <a key={ id } href={ '#/settings/' + id } aria-current={ tab === id ? 'page' : undefined }><Icon name={ icon } size={ 17 } />{ title }</a> ) }</nav>
				{ Own ? <Own tab={ tab } /> : <form onSubmit={ ( e ) => {
					e.preventDefault();
					save();
				} }><Card title={ name } help={ about } className="is-rows">
					{ error && <Notice kind="error">{ error }</Notice> }
					{ tab === 'general' && <>
						<Choice label={ __( 'Look of Mantrio, for everybody who works in it', 'mantrabrain-starter-sites' ) } value={ draft.admin_theme } onChange={ ( v ) => {
							set( 'admin_theme' )( v );
							update( { theme: v } );
						} } options={ [ [ 'light', __( 'Light', 'mantrabrain-starter-sites' ) ], [ 'dark', __( 'Dark', 'mantrabrain-starter-sites' ) ], [ 'auto', __( 'Like my device', 'mantrabrain-starter-sites' ) ] ] } />
						<Choice label={ __( 'When I launch, pages are first', 'mantrabrain-starter-sites' ) } value={ draft.page_status } onChange={ set( 'page_status' ) } options={ [ [ 'draft', __( 'Drafts', 'mantrabrain-starter-sites' ) ], [ 'publish', __( 'Public at once', 'mantrabrain-starter-sites' ) ] ] } />
						{ toggle( 'canvas_default', __( 'Use the whole width of the page', 'mantrabrain-starter-sites' ), __( 'New pages get the page template "Mantrio: whole width", without the title and the sidebar of the theme.', 'mantrabrain-starter-sites' ) ) }
					</> }
					{ tab === 'forms' && <>
						<Text type="email" label={ __( 'Send messages from forms to', 'mantrabrain-starter-sites' ) } help={ __( 'Empty means the address of the administrator. Every message is also kept under Messages.', 'mantrabrain-starter-sites' ) } error={ errors.form_email } value={ draft.form_email } onChange={ set( 'form_email' ) } />
						{ number( 'form_days', __( 'Days to keep messages', 'mantrabrain-starter-sites' ), __( '0 keeps them until you delete them. Privacy laws ask you to keep personal data only as long as you need it.', 'mantrabrain-starter-sites' ) ) }
						<MailTest />
						<FormSettings draft={ draft } set={ set } toggle={ toggle } errors={ errors } />
					</> }
					{ tab === 'business' && <>
						<Text label={ __( 'Phone', 'mantrabrain-starter-sites' ) } value={ draft.fact_phone } onChange={ set( 'fact_phone' ) } />
						<Text type="email" label={ __( 'Email', 'mantrabrain-starter-sites' ) } help={ __( 'Visitors see it.', 'mantrabrain-starter-sites' ) } error={ errors.fact_email } value={ draft.fact_email } onChange={ set( 'fact_email' ) } />
						<Text long rows={ 3 } label={ __( 'Address', 'mantrabrain-starter-sites' ) } value={ draft.fact_address } onChange={ set( 'fact_address' ) } />
						<OpeningField text={ draft.fact_hours } opening={ draft.fact_opening } onText={ set( 'fact_hours' ) } onOpening={ set( 'fact_opening' ) } />
					</> }
					{ tab === 'ai' && <AiSettings draft={ draft } set={ set } errors={ errors } save={ save } saved={ settings } /> }
					{ tab === 'theme' && <>
						{ toggle( 'show_other_themes', __( 'Show demos of other themes', 'mantrabrain-starter-sites' ), __( 'You can look at them, and install the theme when you like it.', 'mantrabrain-starter-sites' ) ) }
						{ toggle( 'native_patterns', __( 'Offer the sections in the block editor', 'mantrabrain-starter-sites' ), __( 'They appear among the patterns, in groups that begin with "Mantrio".', 'mantrabrain-starter-sites' ) ) }
						{ toggle( 'ai_editor', __( 'Show the Mantrio panel in the block editor', 'mantrabrain-starter-sites' ), __( 'Sections and AI help for the block you have selected.', 'mantrabrain-starter-sites' ) ) }
					</> }
					{ tab === 'import' && <>
						{ toggle( 'import_identity', __( 'Take the name and logo of the demo', 'mantrabrain-starter-sites' ), __( 'Off keeps them when your site has a logo of its own. Without one, the header would stay empty, so the demo brings its own. You choose again at every import.', 'mantrabrain-starter-sites' ) ) }
						{ number( 'import_timeout', __( 'Seconds to wait for the demo server', 'mantrabrain-starter-sites' ), __( 'Raise this when files often fail to load.', 'mantrabrain-starter-sites' ) ) }
						{ number( 'batch_seconds', __( 'Seconds of work in one step', 'mantrabrain-starter-sites' ), __( 'Lower it when your server stops during imports. Higher is faster.', 'mantrabrain-starter-sites' ) ) }
						{ toggle( 'background', __( 'Go on when the page is closed', 'mantrabrain-starter-sites' ), __( 'Uses the scheduled tasks of WordPress.', 'mantrabrain-starter-sites' ) ) }
						{ number( 'cache_hours', __( 'Hours to remember the list of demos', 'mantrabrain-starter-sites' ) ) }
					</> }
					{ tab === 'people' && <>
						{ roles( 'roles_build', __( 'Who may use the studio?', 'mantrabrain-starter-sites' ), __( 'Only roles that may edit pages are listed.', 'mantrabrain-starter-sites' ) ) }
						{ roles( 'roles_ai', __( 'Who may use the AI?', 'mantrabrain-starter-sites' ), __( 'Every request can cost money at your provider.', 'mantrabrain-starter-sites' ) ) }
					</> }
					{ tab === 'advanced' && <>
						{ number( 'history_limit', __( 'Entries to keep in the history', 'mantrabrain-starter-sites' ), __( 'Older ones can no longer be undone.', 'mantrabrain-starter-sites' ) ) }
						{ toggle( 'debug_log', __( 'Write errors to the PHP log', 'mantrabrain-starter-sites' ), __( 'Helps support to find a fault. It never contains keys.', 'mantrabrain-starter-sites' ) ) }
						{ toggle( 'remove_data', __( 'Remove all data with the plugin', 'mantrabrain-starter-sites' ), __( 'When you delete the plugin, its settings and AI keys always go. With this on, everything in the studio goes too: its websites and versions, the header and footer, your own fonts, the history and the messages of forms. The pages of your site and the entries of lists always stay.', 'mantrabrain-starter-sites' ) ) }
						<p className="mantrio-muted">{ sprintf( /* translators: 1: version of the plugin, 2: version of WordPress */ __( 'Mantrio %1$s, WordPress %2$s', 'mantrabrain-starter-sites' ), boot.version, boot.wp ) }</p>
					</> }
					<div className="mantrio-savebar"><span role="status">{ changed && __( 'Not saved yet', 'mantrabrain-starter-sites' ) }</span>{ changed && <Button kind="ghost" onClick={ () => {
						setDraft( settings );
						setErrors( {} );
						update( { theme: settings.admin_theme } );
					} }>{ __( 'Discard', 'mantrabrain-starter-sites' ) }</Button> }<Button kind="primary" type="submit" busy={ busy } disabled={ ! changed }>{ __( 'Save', 'mantrabrain-starter-sites' ) }</Button></div>
				</Card></form> }
			</div>
		</div>
	);
};

/* A key goes to the server on its own button and is never shown again. */
const KeyField = ( { service, name, label, help, hint, fixed, onSaved, button } ) => {
	const [ key, setKey ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ remove, setRemove ] = useState( false );
	const send = async ( value ) => {
		setBusy( true );
		setError( '' );
		try {
			update( await api( 'POST', '/forms/key', { service, key: value } ) );
			setKey( '' );
			onSaved?.( value );
		} catch ( e ) {
			setError( e.message );
		}
		setBusy( false );
	};
	if ( fixed ) {
		return <p><Badge kind="good">{ __( 'Key set in wp-config.php', 'mantrabrain-starter-sites' ) }</Badge></p>;
	}
	return <>
		<Field label={ label } help={ hint ? __( 'A key is stored, encrypted. Type a new one to replace it.', 'mantrabrain-starter-sites' ) : help } error={ error }>
			{ ( a ) => <div className="mantrio-key">
				<input type="password" autoComplete="new-password" { ...a } value={ key } placeholder={ hint } onChange={ ( e ) => setKey( e.target.value ) } onKeyDown={ ( e ) => {
					if ( e.key === 'Enter' ) {
						e.preventDefault();
						key && send( key );
					}
				} } />
				{ hint && <Button icon="trash-2" label={ __( 'Remove the key', 'mantrabrain-starter-sites' ) } onClick={ () => setRemove( true ) } /> }
			</div> }
		</Field>
		{ key && <p><Button icon="check" busy={ busy } onClick={ () => send( key ) }>{ button }</Button></p> }
		{ remove && <Confirm title={ sprintf( /* translators: %s: name of a service */ __( 'Remove the key of %s?', 'mantrabrain-starter-sites' ), name ) } yes={ __( 'Remove', 'mantrabrain-starter-sites' ) } danger onClose={ () => setRemove( false ) } onYes={ () => send( '' ) }><p>{ __( 'The service stops working here until you enter a key again.', 'mantrabrain-starter-sites' ) }</p></Confirm> }
	</>;
};

const HookSettings = ( { value, onChange, error } ) => {
	const [ state, setState ] = useState( {} );
	const test = async () => {
		setState( { busy: true } );
		try {
			await api( 'POST', '/forms/test', { url: value } );
			setState( { good: true } );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};
	return <>
		<Text type="url" label={ __( 'Send messages to another service', 'mantrabrain-starter-sites' ) } help={ __( 'The address of a webhook, for example of Zapier, Make or n8n. Each new message goes there with its answers, but without files. Spam does not.', 'mantrabrain-starter-sites' ) } placeholder="https://" error={ error } value={ value } onBlur={ () => /^[^\s:/]+\.[^\s:/]+(\/|$)/.test( value.trim() ) && onChange( 'https://' + value.trim() ) } onChange={ ( v ) => {
			onChange( v );
			setState( {} );
		} } />
		{ value && <p><Button icon="refresh-cw" busy={ state.busy } onClick={ test }>{ __( 'Send a test message', 'mantrabrain-starter-sites' ) }</Button></p> }
		{ state.good && <Notice kind="success">{ __( 'It has arrived.', 'mantrabrain-starter-sites' ) }</Notice> }
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
	</>;
};

/* Whether mail leaves the site at all: the question behind most messages that seem lost. */
const MailTest = () => {
	const [ state, setState ] = useState( {} );
	return <>
		<p><Button icon="mail" busy={ state.busy } onClick={ async () => {
			setState( { busy: true } );
			try {
				setState( { to: ( await api( 'POST', '/forms/mail' ) ).to } );
			} catch ( e ) {
				setState( { error: e.message } );
			}
		} }>{ __( 'Send a test mail', 'mantrabrain-starter-sites' ) }</Button></p>
		{ state.to && <Notice kind="success">{ sprintf( /* translators: %s: email address */ __( 'The server has sent a mail to %s. Look whether it is there, also in the spam folder. If not, a mail plugin (SMTP) helps.', 'mantrabrain-starter-sites' ), state.to ) }</Notice> }
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
	</>;
};

const FormSettings = ( { draft, set, toggle, errors } ) => {
	const { forms } = useStore();
	const [ lists, setLists ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const service = forms.news.find( ( s ) => s.id === draft.news_service );
	const ready = service && ( service.local ? service.here : service.key );
	const load = async () => {
		setBusy( true );
		setError( '' );
		try {
			setLists( ( await api( 'GET', '/forms/lists?service=' + service.id ) ).lists );
		} catch ( e ) {
			setLists( null );
			setError( e.message );
		}
		setBusy( false );
	};
	useEffect( () => {
		setLists( null );
		setError( '' );
		ready && load();
	}, [ draft.news_service, service?.key ] );

	return <>
		<Select label={ __( 'Newsletter', 'mantrabrain-starter-sites' ) } help={ __( 'Then switch on "Add the sender to your newsletter" in the form. Only the email address and the name go there.', 'mantrabrain-starter-sites' ) } value={ draft.news_service } onChange={ ( v ) => {
			set( 'news_service' )( v );
			set( 'news_list' )( '' );
		} } options={ [ [ '', __( 'None', 'mantrabrain-starter-sites' ) ], ...forms.news.map( ( s ) => [ s.id, s.name ] ) ] } />
		{ service && service.local && ! service.here && <Notice kind="warning">{ __( 'The plugin MailPoet is not active on this site.', 'mantrabrain-starter-sites' ) }</Notice> }
		{ service && ! service.local && <>
			{ ! service.key && ! service.fixed && <Notice kind="warning">{ sprintf( /* translators: %s: name of a service */ __( 'Nothing goes to %s before its key is saved here.', 'mantrabrain-starter-sites' ), service.name ) }</Notice> }
			<KeyField key={ service.id } service={ service.id } name={ service.name } hint={ service.key } fixed={ service.fixed } label={ sprintf( /* translators: %s: name of a service */ __( 'Key of %s', 'mantrabrain-starter-sites' ), service.name ) } help={ __( 'It is stored encrypted on your server and never shown again.', 'mantrabrain-starter-sites' ) } button={ __( 'Save the key and load the lists', 'mantrabrain-starter-sites' ) } />
			{ ! service.key && <p><a href={ service.key_url } target="_blank" rel="noreferrer">{ __( 'Where do I get a key?', 'mantrabrain-starter-sites' ) }</a></p> }
		</> }
		{ error && <Notice kind="error" action={ <Button small onClick={ load }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button> }>{ error }</Notice> }
		{ busy && ! lists && <p className="mantrio-muted" role="status">{ __( 'Loading the lists…', 'mantrabrain-starter-sites' ) }</p> }
		{ lists && ( lists.length || service.id === 'mailerlite'
			? <Select label={ service.id === 'mailerlite' ? __( 'Group', 'mantrabrain-starter-sites' ) : __( 'List', 'mantrabrain-starter-sites' ) } value={ draft.news_list } onChange={ set( 'news_list' ) } options={ [ [ '', service.id === 'mailerlite' ? __( 'No group', 'mantrabrain-starter-sites' ) : __( 'Choose a list', 'mantrabrain-starter-sites' ) ], ...lists.map( ( l ) => [ l.id, l.name ] ) ] } />
			: <Notice kind="warning">{ sprintf( /* translators: %s: name of a service */ __( 'There is no list yet. Make one in %s first.', 'mantrabrain-starter-sites' ), service.name ) }</Notice> ) }
		{ service && service.id === 'brevo' && <p className="mantrio-muted">{ __( 'Brevo adds the address at once. If your law asks for a mail to confirm, set that up in Brevo as an automation for this list.', 'mantrabrain-starter-sites' ) }</p> }
		<HookSettings value={ draft.form_hook } onChange={ set( 'form_hook' ) } error={ errors.form_hook } />
		<p className="mantrio-muted">{ __( 'Forms already keep most spam out with a hidden field, limits and your list of blocked words, without any service. When that is not enough:', 'mantrabrain-starter-sites' ) }</p>
		{ toggle( 'form_akismet', __( 'Ask Akismet about each message', 'mantrabrain-starter-sites' ), forms.guard.akismet ? __( 'The message, the name, the email and the network address of the sender go to Akismet. Say so in your privacy policy.', 'mantrabrain-starter-sites' ) : __( 'Works once the plugin Akismet is active and has its key.', 'mantrabrain-starter-sites' ) ) }
		<Text label={ __( 'Cloudflare Turnstile: site key', 'mantrabrain-starter-sites' ) } help={ __( 'A small box that tells people from programs, without puzzles. Free at Cloudflare. It works when both keys are here.', 'mantrabrain-starter-sites' ) } value={ draft.turnstile_key } onChange={ set( 'turnstile_key' ) } />
		{ !! draft.turnstile_key !== !! ( forms.guard.turnstile || forms.guard.fixed ) && <Notice kind="warning">{ __( 'The box does not show in your forms yet: one of the two keys is missing.', 'mantrabrain-starter-sites' ) }</Notice> }
		{ ( draft.turnstile_key || forms.guard.turnstile ) && <KeyField service="turnstile" name="Turnstile" hint={ forms.guard.turnstile } fixed={ forms.guard.fixed } label={ __( 'Cloudflare Turnstile: secret key', 'mantrabrain-starter-sites' ) } help={ __( 'It is stored encrypted on your server and never shown again.', 'mantrabrain-starter-sites' ) } button={ __( 'Save the secret key', 'mantrabrain-starter-sites' ) } /> }
	</>;
};

const AiSettings = ( { draft, set, errors, save } ) => {
	const { ai } = useStore();
	const [ key, setKey ] = useState( '' );
	const [ state, setState ] = useState( {} );
	const [ models, setModels ] = useState( null );
	const [ remove, setRemove ] = useState( false );
	const provider = ai.providers.find( ( p ) => p.id === draft.ai_provider );
	const usage = ai.usage;

	useEffect( () => {
		setModels( null );
		setState( {} );
		setKey( '' );
	}, [ draft.ai_provider ] );

	const test = async () => {
		setState( { busy: true } );
		try {
			// The address has to be stored before the server can use it.
			if ( provider.needs_url ) {
				await save( { ai_provider: draft.ai_provider, ai_base_url: draft.ai_base_url } );
			}
			if ( key ) {
				update( await api( 'POST', '/keys', { provider: provider.id, key } ) );
				setKey( '' );
			}
			const data = await api( 'GET', '/ai/models?provider=' + provider.id );
			setModels( data.models );
			setState( { good: true } );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};

	return <>
		<Select label={ __( 'Provider', 'mantrabrain-starter-sites' ) } value={ draft.ai_provider } onChange={ set( 'ai_provider' ) } options={ [ [ '', __( 'None', 'mantrabrain-starter-sites' ) ], ...ai.providers.map( ( p ) => [ p.id, p.label ] ) ] } />
		{ provider && <>
			{ provider.help && <p className="mantrio-muted">{ provider.help }</p> }
			{ provider.id === 'wordpress' && <p><Button small href={ provider.key_url }>{ __( 'Open the connectors', 'mantrabrain-starter-sites' ) }</Button></p> }
			{ provider.needs_url && <Text label={ __( 'Address', 'mantrabrain-starter-sites' ) } type="url" placeholder="https://example.com/v1" value={ draft.ai_base_url } onChange={ set( 'ai_base_url' ) } error={ errors.ai_base_url } /> }
			{ provider.id !== 'wordpress' && ( provider.key_fixed
				? <p><Badge kind="good">{ __( 'Key set in wp-config.php', 'mantrabrain-starter-sites' ) }</Badge></p>
				: <Field label={ __( 'Key', 'mantrabrain-starter-sites' ) } help={ provider.key ? __( 'A key is stored, encrypted. Type a new one to replace it.', 'mantrabrain-starter-sites' ) : __( 'It is stored encrypted on your server and never shown again.', 'mantrabrain-starter-sites' ) }>
					{ ( a ) => <div className="mantrio-key">
						<input type="password" autoComplete="new-password" { ...a } value={ key } placeholder={ provider.key } onChange={ ( e ) => setKey( e.target.value ) } onKeyDown={ ( e ) => {
							if ( e.key === 'Enter' ) {
								e.preventDefault();
								test();
							}
						} } />
						{ provider.key && <Button icon="trash-2" label={ __( 'Remove the key', 'mantrabrain-starter-sites' ) } onClick={ () => setRemove( true ) } /> }
					</div> }
				</Field> ) }
			<p className="mantrio-row">
				<Button icon="refresh-cw" busy={ state.busy } onClick={ test } disabled={ provider.needs_key && ! provider.key && ! key }>{ key ? __( 'Save the key and test it', 'mantrabrain-starter-sites' ) : __( 'Test the connection', 'mantrabrain-starter-sites' ) }</Button>
				{ provider.key_url && provider.id !== 'wordpress' && ! provider.key && <a href={ provider.key_url } target="_blank" rel="noreferrer">{ __( 'Where do I get a key?', 'mantrabrain-starter-sites' ) }</a> }
			</p>
			{ state.error && <Notice kind="error">{ state.error }</Notice> }
			{ state.good && <Notice kind="success">{ __( 'It works.', 'mantrabrain-starter-sites' ) } { draft.ai_provider !== ( boot.settings || {} ).ai_provider && __( 'Do not forget to save below.', 'mantrabrain-starter-sites' ) }</Notice> }
			{ provider.id !== 'wordpress' && ( models && models.length
				? <Select label={ __( 'Model', 'mantrabrain-starter-sites' ) } help={ __( 'Larger models write better and cost more.', 'mantrabrain-starter-sites' ) } value={ draft.ai_model[ provider.id ] || provider.model } onChange={ ( v ) => set( 'ai_model' )( { ...draft.ai_model, [ provider.id ]: v } ) } options={ [ ...( models.some( ( m ) => m.id === ( draft.ai_model[ provider.id ] || provider.model ) ) ? [] : [ [ draft.ai_model[ provider.id ] || provider.model, draft.ai_model[ provider.id ] || provider.model || __( 'Choose a model', 'mantrabrain-starter-sites' ) ] ] ), ...models.map( ( m ) => [ m.id, m.name ] ) ] } />
				: <Text label={ __( 'Model', 'mantrabrain-starter-sites' ) } help={ __( 'Test the connection to choose from a list.', 'mantrabrain-starter-sites' ) } value={ draft.ai_model[ provider.id ] ?? provider.model } onChange={ ( v ) => set( 'ai_model' )( { ...draft.ai_model, [ provider.id ]: v } ) } /> ) }
		</> }
		<Text label={ __( 'Language of the texts', 'mantrabrain-starter-sites' ) } help={ __( 'For example: German, or Nepali. Leave it empty to follow the language you write in.', 'mantrabrain-starter-sites' ) } value={ draft.ai_language } onChange={ set( 'ai_language' ) } />
		<Text type="number" label={ __( 'Most requests in a month', 'mantrabrain-starter-sites' ) } help={ sprintf( /* translators: 1: requests, 2: tokens read, 3: tokens written */ __( 'For all users together; 0 means no limit. This month: %1$s requests, %2$s tokens read, %3$s tokens written.', 'mantrabrain-starter-sites' ), usage.requests.toLocaleString(), usage.in.toLocaleString(), usage.out.toLocaleString() ) } error={ errors.ai_monthly_limit } value={ draft.ai_monthly_limit } onChange={ set( 'ai_monthly_limit' ) } />
		{ remove && <Confirm title={ __( 'Remove the key?', 'mantrabrain-starter-sites' ) } yes={ __( 'Remove', 'mantrabrain-starter-sites' ) } danger onClose={ () => setRemove( false ) } onYes={ async () => {
			update( await api( 'POST', '/keys', { provider: provider.id, key: '' } ) );
			setModels( null );
			setState( {} );
		} }><p>{ __( 'The AI stops working here until you enter a key again.', 'mantrabrain-starter-sites' ) }</p></Confirm> }
	</>;
};

export { go };
