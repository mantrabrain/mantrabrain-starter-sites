/* Connect your AI: an app such as Claude or ChatGPT works in the studio. */
import { useState, useEffect } from '@wordpress/element';
import { __, _n, sprintf, api, ago, update, useStore } from './core.js';
import { Button, Card, Notice, Icon, Text, Select, Toggle, Choice, Confirm, Spinner, Badge, toast } from './ui.jsx';

export const copyText = async ( text ) => {
	let done = false;
	try {
		await window.navigator.clipboard.writeText( text );
		done = true;
	} catch ( e ) {
		// Sites without https have no clipboard for scripts.
		const field = document.createElement( 'textarea' );
		field.value = text;
		document.body.append( field );
		field.select();
		done = document.execCommand( 'copy' );
		field.remove();
	}
	toast( done ? __( 'Copied.', 'mantrabrain-starter-sites' ) : __( 'Mark the text and copy it with the keys.', 'mantrabrain-starter-sites' ), { about: 'copy' } );
};

export const Copy = ( { text, label, long } ) => <div className={ long ? 'mantrio-copy is-long' : 'mantrio-copy' }>
	{ long ? <pre dir="ltr" tabIndex={ 0 } aria-label={ label }>{ text }</pre> : <input type="text" dir="ltr" readOnly value={ text } aria-label={ label } onFocus={ ( e ) => e.target.select() } /> }
	<Button icon="copy" onClick={ () => copyText( text ) }>{ __( 'Copy', 'mantrabrain-starter-sites' ) }</Button>
</div>;

const apps = [
	[ 'claude', 'Claude' ],
	[ 'chatgpt', 'ChatGPT' ],
	[ 'code', 'Claude Code' ],
	[ 'cursor', 'Cursor' ],
	[ 'other', __( 'Another app', 'mantrabrain-starter-sites' ) ],
];

const rights = [
	[ 'write', __( 'Prepare drafts', 'mantrabrain-starter-sites' ) ],
	[ 'read', __( 'Only read', 'mantrabrain-starter-sites' ) ],
];

/* A new key. It is shown this once; the steps below take it in. */
const NewKey = ( { app, act, fresh } ) => {
	const [ name, setName ] = useState( app );
	const [ may, setMay ] = useState( 'write' );
	const [ busy, setBusy ] = useState( false );
	return fresh
		? <Notice kind="success">{ __( 'Your key is in the text below. Copy it now: for safety it is not shown again.', 'mantrabrain-starter-sites' ) }</Notice>
		: <form className="mantrio-agent__key" onSubmit={ async ( e ) => {
			e.preventDefault();
			setBusy( true );
			await act( { do: 'key', name: name.trim() || app, reads: 'read' === may } );
			setBusy( false );
		} }>
			<Text label={ __( 'Name of the key', 'mantrabrain-starter-sites' ) } maxLength={ 60 } value={ name } onChange={ setName } />
			<Select label={ __( 'What may it do?', 'mantrabrain-starter-sites' ) } value={ may } onChange={ setMay } options={ rights } />
			<Button kind="primary" type="submit" busy={ busy }>{ __( 'Make a key', 'mantrabrain-starter-sites' ) }</Button>
		</form>;
};

const Steps = ( { app, data, act, fresh } ) => {
	const address = <Copy text={ data.url } label={ __( 'Address', 'mantrabrain-starter-sites' ) } />;
	const signIn = __( 'A page of this site opens. Sign in if it asks you to, and press Allow.', 'mantrabrain-starter-sites' );
	const key = <NewKey key={ app } app={ apps.find( ( a ) => a[ 0 ] === app )[ 1 ] } act={ act } fresh={ fresh } />;
	const secret = fresh || __( 'YOUR-KEY', 'mantrabrain-starter-sites' );
	const steps = {
		claude: [
			[ __( 'Open Claude with this button. The name and the address are filled in already. Press Add, then Connect.', 'mantrabrain-starter-sites' ), <Button kind="primary" iconEnd="external-link" href={ `https://claude.ai/customize/connectors?modal=add-custom-connector&connectorName=Mantrio&connectorUrl=${ encodeURIComponent( data.url ) }` } target="_blank" rel="noopener">{ __( 'Add to Claude', 'mantrabrain-starter-sites' ) }</Button> ],
			[ signIn ],
			[ __( 'If the window stays empty, do it by hand: in Claude, go to Customize, then Connectors, choose Add custom connector, and paste this address.', 'mantrabrain-starter-sites' ), address ],
		],
		chatgpt: [
			[ __( 'Copy this address.', 'mantrabrain-starter-sites' ), address ],
			[ __( 'Open chatgpt.com, go to Plugins, press the plus sign and choose Add custom MCP server. If it is not there, switch on Developer mode in the settings first.', 'mantrabrain-starter-sites' ) ],
			[ __( 'Call it Mantrio, paste the address, and take OAuth to sign in.', 'mantrabrain-starter-sites' ) ],
			[ signIn ],
			[ __( 'Your plan decides what is possible. With some plans, ChatGPT may only read through such a connection and cannot build.', 'mantrabrain-starter-sites' ) ],
		],
		code: [
			[ __( 'Make a key for this computer.', 'mantrabrain-starter-sites' ), key ],
			[ __( 'Paste this into your terminal.', 'mantrabrain-starter-sites' ), <Copy long text={ `claude mcp add --transport http mantrio "${ data.url }" --header "Authorization: Bearer ${ secret }"` } label={ __( 'Command', 'mantrabrain-starter-sites' ) } /> ],
			[ __( 'Start Claude Code and tell it what you want.', 'mantrabrain-starter-sites' ) ],
		],
		cursor: [
			[ __( 'Make a key for this computer.', 'mantrabrain-starter-sites' ), key ],
			[ __( 'Put this into the file .cursor/mcp.json in your home folder, and start Cursor again.', 'mantrabrain-starter-sites' ), <Copy long text={ JSON.stringify( { mcpServers: { mantrio: { url: data.url, headers: { Authorization: 'Bearer ' + secret } } } }, null, 2 ) } label={ __( 'Settings for Cursor', 'mantrabrain-starter-sites' ) } /> ],
		],
		other: [
			[ __( 'The app has to support MCP servers over HTTP. Give it this address.', 'mantrabrain-starter-sites' ), address ],
			[ __( 'If it can sign in with OAuth, that is all. If it asks for a key, make one here.', 'mantrabrain-starter-sites' ), key ],
			fresh && [ __( 'Send it in this header.', 'mantrabrain-starter-sites' ), <Copy long text={ 'Authorization: Bearer ' + secret } label={ __( 'Header', 'mantrabrain-starter-sites' ) } /> ],
		],
	}[ app ].filter( Boolean );
	return <ol className="mantrio-agent__steps">{ steps.map( ( [ text, more ], i ) => <li key={ i }><p>{ text }</p>{ more }</li> ) }</ol>;
};

const wishes = [
	__( 'Build a new website for my business in Mantrio. First ask me what you need to know.', 'mantrabrain-starter-sites' ),
	__( 'Look at my website in Mantrio and tell me the five things that cost me the most customers.', 'mantrabrain-starter-sites' ),
	__( 'Work through the notes my customer left on the draft in Mantrio.', 'mantrabrain-starter-sites' ),
	__( 'Look at each page of my website in Mantrio on a phone and on a computer, and repair what looks wrong.', 'mantrabrain-starter-sites' ),
	__( 'Describe the photos in my media library that have no description yet.', 'mantrabrain-starter-sites' ),
	__( 'Our phone number has changed. Find the old one on the whole site and suggest the new one.', 'mantrabrain-starter-sites' ),
];

/* For the support of the host, so in English and without anything secret. */
const report = ( list, url ) => [
	`Site: ${ url }`,
	'AI apps cannot reach this address of my WordPress site. It has to be open for POST and GET requests from outside, with the header "Authorization" passed on to PHP. The addresses below /.well-known/ have to reach WordPress, too.',
	...list.filter( ( l ) => l.ok !== null ).map( ( l ) => `${ l.ok ? 'OK' : 'NOT OK' }: ${ l.text }${ l.step ? ' ' + l.step : '' }` ),
].join( '\n' );

const Test = ( { act, url } ) => {
	const [ busy, setBusy ] = useState( false );
	const [ list, setList ] = useState( null );
	return <Card title={ __( 'Does the connection work?', 'mantrabrain-starter-sites' ) } help={ __( 'The site looks whether an app can reach it, and what stands in the way.', 'mantrabrain-starter-sites' ) } action={ <Button icon="refresh-cw" busy={ busy } onClick={ async () => {
		setBusy( true );
		setList( ( await act( { do: 'test' } ) )?.test || list );
		setBusy( false );
	} }>{ __( 'Check it', 'mantrabrain-starter-sites' ) }</Button> }>
		<div role="status">{ list && <><ul className="mantrio-agent__test">{ list.map( ( { ok, text, step } ) => <li key={ text } className={ ok ? 'is-good' : ok === false ? 'is-bad' : '' }><Icon name={ ok ? 'check' : ok === false ? 'x' : 'info' } /><div><span>{ text }</span>{ step && <small>{ step }</small> }</div></li> ) }</ul>
			{ list.some( ( l ) => l.ok === false ) && <div className="mantrio-agent__report"><Button icon="copy" onClick={ () => copyText( report( list, url ) ) }>{ __( 'Copy the result for my host', 'mantrabrain-starter-sites' ) }</Button></div> }</> }</div>
	</Card>;
};

/* What waits for the yes of the owner, because it would change what visitors see or what all apps are told. */
const Waiting = ( { asks, act } ) => {
	const [ busy, setBusy ] = useState( '' );
	const count = asks.reduce( ( sum, g ) => sum + g.items.length, 0 );
	const decide = async ( mark, ids, yes ) => {
		setBusy( mark );
		// Saving hundreds of prices takes longer than one request may last, so they go in parts.
		const size = Object.fromEntries( asks.flatMap( ( g ) => g.items.map( ( i ) => [ i.id, i.size || 0 ] ) ) );
		const parts = [ [] ];
		let sum = 0;
		ids.forEach( ( id ) => {
			sum += yes ? size[ id ] || 0 : 0;
			if ( sum > 40 && parts[ parts.length - 1 ].length ) {
				parts.push( [] );
				sum = size[ id ];
			}
			parts[ parts.length - 1 ].push( id );
		} );
		const bad = new Set();
		for ( const part of parts ) {
			const next = await act( { do: yes ? 'yes' : 'no', ids: part } );
			if ( ! next ) {
				setBusy( '' );
				return;
			}
			next.decided.failed.forEach( ( text ) => bad.add( text ) );
		}
		setBusy( '' );
		const failed = [ ...bad ];
		failed.length
			? toast( failed.join( ' ' ), { kind: 'error' } )
			: toast( yes ? __( 'Done.', 'mantrabrain-starter-sites' ) : __( 'Turned down. Nothing was changed.', 'mantrabrain-starter-sites' ) );
	};
	const titles = {
		article: ( g ) => sprintf( /* translators: %s: title of an article or a page */ __( 'Change "%s"', 'mantrabrain-starter-sites' ), g.title ),
		seo: ( g ) => sprintf( /* translators: %d: number of pages */ _n( 'Better title and description for search engines on %d page', 'Better titles and descriptions for search engines on %d pages', g.items.length, 'mantrabrain-starter-sites' ), g.items.length ),
		many: ( g ) => sprintf( /* translators: %d: number of pages and articles */ _n( 'Change words in %d page or article', 'Change words in %d pages and articles', g.items.length, 'mantrabrain-starter-sites' ), g.items.length ),
		alt: ( g ) => sprintf( /* translators: %d: number of photos */ _n( 'Describe %d photo for search engines and blind visitors', 'Describe %d photos for search engines and blind visitors', g.items.length, 'mantrabrain-starter-sites' ), g.items.length ),
		shop: ( g ) => g.items.length > 1 ? sprintf( /* translators: %d: number of products */ _n( 'Change %d product in your shop', 'Change %d products in your shop', g.items.length, 'mantrabrain-starter-sites' ), g.items.length ) : sprintf( /* translators: %s: name of a product */ __( 'Change "%s" in your shop', 'mantrabrain-starter-sites' ), g.title ),
		note: ( g ) => g.title ? sprintf( /* translators: %s: name of a website */ __( 'Remember this for %s', 'mantrabrain-starter-sites' ), g.title ) : __( 'Remember this for all websites', 'mantrabrain-starter-sites' ),
	};
	return <Card title={ __( 'Waiting for your yes', 'mantrabrain-starter-sites' ) } help={ __( 'An app proposes this. Nothing of it happens until you say yes.', 'mantrabrain-starter-sites' ) } action={ <Badge>{ count }</Badge> } className="mantrio-agent__asks">
		{ asks.map( ( g ) => {
			const fit = g.items.filter( ( i ) => ! i.old ).map( ( i ) => i.id );
			const every = g.items.map( ( i ) => i.id );
			const many = g.items.length > 1;
			const odd = g.items.filter( ( i ) => i.marks?.length ).length;
			const name = titles[ many && g.kind === 'article' ? 'many' : g.kind ]( g );
			return <section key={ g.group } aria-label={ name }>
				<header>
					<div><h3>{ name }</h3><small>{ g.link && ! many && <><a className="mantrio-under" href={ g.link } target="_blank" rel="noopener">{ __( 'See it on the site', 'mantrabrain-starter-sites' ) }</a>{ ', ' }</> }{ [ g.by, ago( g.time ) ].filter( Boolean ).join( ', ' ) }</small></div>
					<Button small disabled={ !! busy } busy={ busy === g.group + 'no' } onClick={ () => decide( g.group + 'no', every, false ) }>{ many ? __( 'No to all', 'mantrabrain-starter-sites' ) : __( 'No', 'mantrabrain-starter-sites' ) }</Button>
					{ fit.length > 0 && <Button small kind="primary" icon="check" disabled={ !! busy } busy={ busy === g.group } onClick={ () => decide( g.group, fit, true ) }>{ many ? __( 'Yes to all', 'mantrabrain-starter-sites' ) : __( 'Yes, do it', 'mantrabrain-starter-sites' ) }</Button> }
				</header>
				{ many && odd > 0 && <Notice kind="warning">{ sprintf( /* translators: %d: number of products */ _n( '%d product gets a price that is unusually far from the one of today. It is marked below.', '%d products get a price that is unusually far from the one of today. They are marked below.', odd, 'mantrabrain-starter-sites' ), odd ) }</Notice> }
				<ul>{ g.items.map( ( i ) => <li key={ i.id }>
					{ i.photo && <img src={ i.photo } alt="" width="64" height="64" loading="lazy" /> }
					<div>
						{ i.old && <Notice kind="warning">{ __( 'This was changed on your site in the meantime, so the proposal does not fit any more. Ask the app for a new one.', 'mantrabrain-starter-sites' ) }</Notice> }
						{ g.kind === 'shop' ? <>{ many && <strong dir="auto">{ i.label }</strong> }<Prices rows={ i.rows } head={ i === g.items[ 0 ] } />{ i.marks.map( ( m ) => <Notice key={ m } kind="warning">{ m }</Notice> ) }</> : [ 'article', 'seo' ].includes( g.kind ) ? <>{ i.label && ( many || g.kind === 'seo' ) && <strong dir="auto">{ i.label }</strong> }<Changed open={ g.items.length < 4 } rows={ i.rows } more={ i.more } /></> : <><p dir="auto">{ i.rows[ 0 ].after }</p>{ i.label && <small dir="auto">{ i.label }</small> }</> }
					</div>
					{ many && <span>
						<Button small kind="ghost" icon="x" label={ sprintf( /* translators: %s: name of a photo */ __( 'No to %s', 'mantrabrain-starter-sites' ), i.label ) } disabled={ !! busy } onClick={ () => decide( i.id + 'no', [ i.id ], false ) } />
						<Button small kind="ghost" icon="check" label={ sprintf( /* translators: %s: name of a photo */ __( 'Yes to %s', 'mantrabrain-starter-sites' ), i.label ) } disabled={ !! busy } onClick={ () => decide( i.id, [ i.id ], true ) } />
					</span> }
				</li> ) }</ul>
			</section>;
		} ) }
	</Card>;
};

/* What the owner tells the apps: notes for all websites or for one, and pages they may not change. */
const Rules = ( { rules, act } ) => {
	const [ id, setId ] = useState( '' );
	const [ texts, setTexts ] = useState( {} );
	const [ busy, setBusy ] = useState( false );
	const site = rules.sites.find( ( s ) => s.id === id );
	const stored = site ? site.notes : rules.notes;
	const text = texts[ site ? id : '' ] ?? stored;
	const lock = ( page, on ) => act( { do: 'lock', site: id, pages: site.pages.filter( ( p ) => p.id === page ? on : p.locked ).map( ( p ) => p.id ) } );

	return <Card title={ __( 'Your rules for AI', 'mantrabrain-starter-sites' ) } help={ __( 'Every app reads your notes before it works. No app can change them.', 'mantrabrain-starter-sites' ) } className="mantrio-agent__rules">
		{ rules.sites.length > 0 && <Select label={ __( 'For which website?', 'mantrabrain-starter-sites' ) } value={ site ? id : '' } onChange={ setId } options={ [ [ '', __( 'All websites', 'mantrabrain-starter-sites' ) ], ...rules.sites.map( ( s ) => [ s.id, s.title ] ) ] } /> }
		<form onSubmit={ async ( e ) => {
			e.preventDefault();
			setBusy( true );
			const done = await act( { do: 'notes', site: site ? id : '', text } );
			setBusy( false );
			if ( done ) {
				setTexts( ( all ) => ( { ...all, [ site ? id : '' ]: undefined } ) );
				toast( __( 'Saved.', 'mantrabrain-starter-sites' ) );
			}
		} }>
			<Text long rows={ 6 } maxLength={ rules.most } label={ __( 'Notes', 'mantrabrain-starter-sites' ) } help={ __( 'How you speak to your customers, what an app must never write, facts it should know. Whatever stands here goes to the company behind the app.', 'mantrabrain-starter-sites' ) } value={ text } onChange={ ( v ) => setTexts( ( all ) => ( { ...all, [ site ? id : '' ]: v } ) ) } />
			<Button type="submit" busy={ busy } disabled={ text === stored }>{ __( 'Save the notes', 'mantrabrain-starter-sites' ) }</Button>
		</form>
		{ site && <fieldset>
			<legend>{ __( 'Pages no app may change', 'mantrabrain-starter-sites' ) }</legend>
			<p>{ __( 'The sections, the title and the place in the menu stay as they are. Colours, facts and the header belong to the whole website and can still change.', 'mantrabrain-starter-sites' ) }</p>
			{ site.pages.map( ( p ) => <Toggle key={ p.id } label={ p.title } checked={ p.locked } onChange={ ( on ) => lock( p.id, on ) } /> ) }
		</fieldset> }
	</Card>;
};

/* Prices and stock of a product, short enough to read hundreds of them. */
const Prices = ( { rows, head } ) => <table className="mantrio-agent__prices">
	<colgroup><col /><col /><col /></colgroup>
	<thead className={ head ? undefined : 'screen-reader-text' }><tr><td /><th scope="col">{ __( 'Now', 'mantrabrain-starter-sites' ) }</th><th scope="col">{ __( 'After your yes', 'mantrabrain-starter-sites' ) }</th></tr></thead>
	<tbody>{ rows.map( ( r ) => <tr key={ r.label }><th scope="row"><bdi>{ r.label }</bdi></th><td>{ r.before || __( 'None', 'mantrabrain-starter-sites' ) }</td><td><strong>{ r.after || __( 'None', 'mantrabrain-starter-sites' ) }</strong></td></tr> ) }</tbody>
</table>;

/* What stood there, and what stands there now. */
const Changed = ( { rows, more, open } ) => <details className="mantrio-agent__diff" open={ open }>
	<summary>{ __( 'Before and after', 'mantrabrain-starter-sites' ) }</summary>
	<dl>{ rows.map( ( r, i ) => <div key={ i }>
		<dt>{ r.label }</dt>
		<dd><small>{ __( 'Before', 'mantrabrain-starter-sites' ) }</small>{ r.before ? <p dir="auto">{ r.before }</p> : <p className="mantrio-muted">{ __( 'Nothing', 'mantrabrain-starter-sites' ) }</p> }</dd>
		<dd><small>{ __( 'After', 'mantrabrain-starter-sites' ) }</small>{ r.after ? <p dir="auto">{ r.after }</p> : <p className="mantrio-muted">{ __( 'Nothing', 'mantrabrain-starter-sites' ) }</p> }</dd>
	</div> ) }</dl>
	{ more > 0 && <p>{ sprintf( /* translators: %d: number */ _n( 'And %d more place.', 'And %d more places.', more, 'mantrabrain-starter-sites' ), more ) }</p> }
</details>;

const waits = ( data ) => data.asks.reduce( ( sum, g ) => sum + g.items.length, 0 );

export const Agent = () => {
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ app, setApp ] = useState( 'claude' );
	const [ fresh, setFresh ] = useState( '' );
	const [ ask, setAsk ] = useState( null );
	const [ busy, setBusy ] = useState( '' );
	const [ all, setAll ] = useState( false );

	const load = () => api( 'GET', '/agent' ).then( ( d ) => {
		setData( d );
		setError( '' );
		update( { agent: d.on, asks: waits( d ) } );
	} ).catch( ( e ) => setError( e.message ) );
	useEffect( () => {
		load();
		// An app may have been connected in the meantime.
		window.addEventListener( 'focus', load );
		return () => window.removeEventListener( 'focus', load );
	}, [] );

	const act = async ( what ) => {
		try {
			const next = await api( 'POST', '/agent', what );
			setData( next );
			next.key && setFresh( next.key );
			update( { agent: next.on, asks: waits( next ) } );
			return next;
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
			return null;
		}
	};
	const flip = async ( on ) => {
		setBusy( 'on' );
		await act( { do: on ? 'on' : 'off' } );
		setBusy( '' );
	};

	const { shop } = useStore();
	const log = data ? data.log : [];
	const local = data && ! data.https && [ 'claude', 'chatgpt' ].includes( app );

	return <div className="mantrio-page">
		<div className="mantrio-page__head">
			<div><h1>{ __( 'Connect your AI', 'mantrabrain-starter-sites' ) }</h1><p>{ __( 'Tell Claude, ChatGPT or another app what you want, and it builds in the studio of this site. It uses the plan you have there. Mantrio takes no money and counts nothing.', 'mantrabrain-starter-sites' ) }</p></div>
			{ data?.on && <Button onClick={ () => setAsk( { off: true } ) }>{ __( 'Switch off', 'mantrabrain-starter-sites' ) }</Button> }
		</div>
		{ error && <Notice kind="error" action={ <Button small onClick={ load }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button> }>{ error }</Notice> }
		{ ! data && ! error && <Spinner /> }

		{ data && ! data.on && <Card title={ __( 'You stay in charge', 'mantrabrain-starter-sites' ) } className="mantrio-agent__intro">
			<ul>
				<li><Icon name="eye-off" /><span>{ __( 'Websites are built in the studio, where visitors see nothing of it. Only you can launch, and only you can delete a website.', 'mantrabrain-starter-sites' ) }</span></li>
				<li><Icon name="check" /><span>{ __( 'What is live already, such as a published article, a price in your shop or the description of a photo, changes only after your yes on this screen.', 'mantrabrain-starter-sites' ) }</span></li>
				<li><Icon name="undo-2" /><span>{ __( 'Each change is listed here, and changes to a website can be taken back one by one.', 'mantrabrain-starter-sites' ) }</span></li>
				<li><Icon name="lock" /><span>{ __( 'Apps do not read the messages of your visitors, only how many are new. They see no users, no settings and no customers. Of your shop they see sums only, never who has bought. In a shop with few orders the sums of two periods can show what one order was worth.', 'mantrabrain-starter-sites' ) }</span></li>
				<li><Icon name="globe" /><span>{ __( 'What an app reads here, such as your texts and your phone number, goes to the company behind it.', 'mantrabrain-starter-sites' ) }</span></li>
			</ul>
			<Button kind="primary" busy={ busy === 'on' } onClick={ () => flip( true ) }>{ __( 'Switch it on', 'mantrabrain-starter-sites' ) }</Button>
		</Card> }

		{ data?.on && <>
			{ data.asks.length > 0 && <Waiting asks={ data.asks } act={ act } /> }

			<Card title={ __( 'Connect an app', 'mantrabrain-starter-sites' ) } className="mantrio-agent__app">
				<Choice label={ __( 'Which app?', 'mantrabrain-starter-sites' ) } hideLabel value={ app } onChange={ ( v ) => {
					setApp( v );
					setFresh( '' );
				} } options={ apps } />
				{ local && <Notice kind="warning">{ __( 'This app works from the internet and needs a public site with https. This one has none. Claude Code and Cursor also work with a site on your computer.', 'mantrabrain-starter-sites' ) }</Notice> }
				<Steps app={ app } data={ data } act={ act } fresh={ fresh } />
			</Card>

			<Card title={ __( 'Then say, for example', 'mantrabrain-starter-sites' ) }>
				<ul className="mantrio-list">{ [ ...wishes, ...( 'woocommerce' === shop?.plugin ? [ __( 'Take 10 % off everything in one category of my shop, from Friday until Sunday.', 'mantrabrain-starter-sites' ) ] : [] ) ].map( ( w ) => <li key={ w }><q>{ w }</q><Button small icon="copy" kind="ghost" label={ __( 'Copy', 'mantrabrain-starter-sites' ) } onClick={ () => copyText( w ) } /></li> ) }</ul>
				<Notice>{ __( 'Leave Mantrio open in a tab while the app works. Then it can see your pages as visitors would, on a phone and on a computer, and repair what looks wrong.', 'mantrabrain-starter-sites' ) }</Notice>
			</Card>

			<Card title={ __( 'Connected', 'mantrabrain-starter-sites' ) } className="mantrio-agent__keys">
				{ data.keys.length ? <ul className="mantrio-list">{ data.keys.map( ( k ) => <li key={ k.id }>
					<div><strong>{ k.name }</strong><small>{ [ sprintf( /* translators: %s: name of a user */ __( 'Works in the name of %s', 'mantrabrain-starter-sites' ), k.user ), k.used ? sprintf( /* translators: %s: for example "2 hours ago" */ __( 'last used %s', 'mantrabrain-starter-sites' ), ago( k.used ) ) : __( 'not used yet', 'mantrabrain-starter-sites' ) ].join( ', ' ) }</small></div>
					<select aria-label={ sprintf( /* translators: %s: name of an app */ __( 'What %s may do', 'mantrabrain-starter-sites' ), k.name ) } value={ k.reads ? 'read' : 'write' } onChange={ async ( e ) => {
						const done = await act( { do: 'reads', id: k.id, reads: 'read' === e.target.value } );
						done && toast( __( 'Saved. It counts from now on.', 'mantrabrain-starter-sites' ) );
					} }>{ rights.map( ( [ v, name ] ) => <option key={ v } value={ v }>{ name }</option> ) }</select>
					<Button small onClick={ () => setAsk( { key: k } ) }>{ __( 'Disconnect', 'mantrabrain-starter-sites' ) }</Button>
				</li> ) }</ul> : <p className="mantrio-muted">{ __( 'No app yet. It appears here as soon as you have allowed it.', 'mantrabrain-starter-sites' ) }</p> }
			</Card>

			<Rules rules={ data.rules } act={ act } />

			<Test act={ act } url={ data.url } />
		</> }

		{ log.length > 0 && <Card className="mantrio-agent__log" title={ __( 'What apps have changed', 'mantrabrain-starter-sites' ) } help={ __( 'Taking back one change leaves the others as they are. Prices of the shop go back, too. What belongs to WordPress, such as an article, has its own history there.', 'mantrabrain-starter-sites' ) }>
			<ul className="mantrio-list">{ ( all ? log : log.slice( 0, 10 ) ).map( ( c ) => <li key={ c.site + c.id } className={ c.undone ? 'is-done' : undefined }>
				<div><strong>{ c.text }</strong><small>{ c.site ? <><a href={ '#/studio/' + c.site } className="mantrio-under">{ c.title }</a>{ ', ' }</> : c.url && <><a href={ c.url } className="mantrio-under">{ __( 'Open', 'mantrabrain-starter-sites' ) }</a>{ ', ' }</> }{ [ c.by, ago( c.time ) ].filter( Boolean ).join( ', ' ) }</small>
					{ c.diff?.length > 0 && <Changed rows={ c.diff } more={ c.more } /> }</div>
				{ ! c.site && ! c.shop ? null : c.undone ? <span>{ __( 'Taken back', 'mantrabrain-starter-sites' ) }</span> : <Button small icon="undo-2" busy={ busy === c.id } onClick={ async () => {
					setBusy( c.id );
					let done;
					do {
						done = await act( { do: 'undo', site: c.site, id: c.id } );
					} while ( done?.left > 0 );
					setBusy( '' );
					done && toast( done.kept ? __( 'Taken back, except for what was changed again later.', 'mantrabrain-starter-sites' ) : __( 'Taken back.', 'mantrabrain-starter-sites' ) );
				} }>{ __( 'Take back', 'mantrabrain-starter-sites' ) }</Button> }
			</li> ) }</ul>
			{ ! all && log.length > 10 && <Button onClick={ () => setAll( true ) }>{ sprintf( /* translators: %d: number */ _n( 'Show %d more', 'Show %d more', log.length - 10, 'mantrabrain-starter-sites' ), log.length - 10 ) }</Button> }
		</Card> }

		{ ask?.off && <Confirm title={ __( 'Switch the connection off?', 'mantrabrain-starter-sites' ) } yes={ __( 'Switch off', 'mantrabrain-starter-sites' ) } onClose={ () => setAsk( null ) } onYes={ async () => {
			await flip( false );
			setAsk( null );
		} }><p>{ __( 'No app gets in any more. Your websites stay as they are, and the apps can go on when you switch it on again.', 'mantrabrain-starter-sites' ) }</p></Confirm> }
		{ ask?.key && <Confirm title={ sprintf( /* translators: %s: name of an app */ __( 'Disconnect %s?', 'mantrabrain-starter-sites' ), ask.key.name ) } yes={ __( 'Disconnect', 'mantrabrain-starter-sites' ) } danger onClose={ () => setAsk( null ) } onYes={ async () => {
			await act( { do: 'remove', id: ask.key.id } );
			setAsk( null );
		} }><p>{ __( 'The app cannot get in any more. What it has made stays. To use it again, connect it anew.', 'mantrabrain-starter-sites' ) }</p></Confirm> }
	</div>;
};
