/* Starter sites: find one, look at it, choose what to take, import. */
import { useState, useEffect } from '@wordpress/element';
import { __, sprintf, boot, api, useStore, go, previewUrl, typeNames } from './core.js';
import { Button, Icon, Badge, Notice, Empty, Dialog, Toggle, Spinner, Mini, cx } from './ui.jsx';
import { startJob } from './job.jsx';
import { countNames } from './screens.jsx';

let cache = null;

export const useStarter = () => {
	const [ state, set ] = useState( { list: cache, error: '', busy: false } );
	const load = async ( again ) => {
		set( ( s ) => ( { ...s, busy: true } ) );
		try {
			const data = await api( 'GET', '/starter' + ( again ? '?refresh=1' : '' ) );
			cache = data.sites;
			set( { list: cache, error: data.error, busy: false } );
		} catch ( e ) {
			set( { list: cache || [], error: e.message, busy: false } );
		}
	};
	useEffect( () => {
		! cache && load();
	}, [] );
	return [ state, load, ( site ) => {
		cache = cache.map( ( s ) => ( s.id === site.id ? site : s ) );
		set( ( s ) => ( { ...s, list: cache } ) );
	} ];
};

export const Shot = ( { site } ) => {
	const [ bad, setBad ] = useState( ! site.screenshot );
	if ( site.kind === 'kit' && bad ) {
		return <Mini src={ previewUrl( 'starter:' + site.id ) } title={ site.title } />;
	}
	return bad ? <span className="bk-shot__none"><Icon name="image" size={ 26 } /></span> : <img src={ site.screenshot } alt="" loading="lazy" onError={ () => setBad( true ) } />;
};

export const Starter = ( { args } ) => {
	const [ { list, error, busy }, load, change ] = useStarter();
	const [ find, setFind ] = useState( '' );
	const [ type, setType ] = useState( '' );
	const [ origin, setOrigin ] = useState( 'all' );
	const id = decodeURIComponent( args.join( '/' ) );
	const open = list && id && list.find( ( s ) => s.id === id );

	const types = [ ...new Set( ( list || [] ).map( ( s ) => s.type ) ) ];
	const words = find.toLowerCase().split( /\s+/ ).filter( Boolean );
	const shown = ( list || [] ).filter( ( s ) =>
		( ! type || s.type === type )
		&& ( origin === 'all' || ( origin === 'theme' && s.kind === 'pack' && s.fits_theme ) || ( origin === 'any' && s.kind === 'kit' ) || ( origin === 'free' && ! s.pro ) )
		&& words.every( ( w ) => [ s.title, s.description, s.theme_name, typeNames[ s.type ], ...( s.categories || [] ) ].join( ' ' ).toLowerCase().includes( w ) )
	);

	return (
		<main className="bk-page">
			<header className="bk-page__head">
				<div><h1>{ __( 'Starter sites', 'blocklify-ai' ) }</h1><p>{ boot.theme.known ? sprintf( /* translators: %s: name of a theme */ __( 'Whole websites to start from. The ones for %s come first.', 'blocklify-ai' ), boot.theme.name ) : __( 'Whole websites to start from. The designs for every theme work with yours.', 'blocklify-ai' ) }</p></div>
				<Button icon="refresh-cw" busy={ busy && !! list } onClick={ () => load( true ) }>{ __( 'Look for new ones', 'blocklify-ai' ) }</Button>
			</header>

			<div className="bk-filter" role="search">
				<div className="bk-search"><Icon name="search" /><input type="search" value={ find } onChange={ ( e ) => setFind( e.target.value ) } placeholder={ __( 'Restaurant, shop, travel …', 'blocklify-ai' ) } aria-label={ __( 'Search starter sites', 'blocklify-ai' ) } /></div>
				<select value={ type } onChange={ ( e ) => setType( e.target.value ) } aria-label={ __( 'Kind of website', 'blocklify-ai' ) }>
					<option value="">{ __( 'All kinds', 'blocklify-ai' ) }</option>
					{ types.map( ( t ) => <option key={ t } value={ t }>{ typeNames[ t ] || t }</option> ) }
				</select>
				<select value={ origin } onChange={ ( e ) => setOrigin( e.target.value ) } aria-label={ __( 'Which sites', 'blocklify-ai' ) }>
					<option value="all">{ __( 'All sites', 'blocklify-ai' ) }</option>
					{ boot.theme.known && <option value="theme">{ __( 'Made for my theme', 'blocklify-ai' ) }</option> }
					<option value="any">{ __( 'For every theme', 'blocklify-ai' ) }</option>
					<option value="free">{ __( 'Free ones', 'blocklify-ai' ) }</option>
				</select>
			</div>

			{ error && <Notice kind="warning" action={ <Button small busy={ busy } onClick={ () => load( true ) }>{ __( 'Try again', 'blocklify-ai' ) }</Button> }>{ __( 'The demos of some themes could not be loaded. The designs below work without them.', 'blocklify-ai' ) }<details><summary>{ __( 'What the server answered', 'blocklify-ai' ) }</summary>{ error }</details></Notice> }

			{ ! list && <div className="bk-grid" aria-busy="true">{ [ 1, 2, 3, 4, 5, 6 ].map( ( i ) => <div key={ i } className="bk-card is-skeleton"><i /><b /><b /></div> ) }</div> }

			{ list && ! shown.length && (
				<Empty icon="search" title={ __( 'Nothing fits these filters', 'blocklify-ai' ) } action={ <Button onClick={ () => {
					setFind( '' );
					setType( '' );
					setOrigin( 'all' );
				} }>{ __( 'Show all sites', 'blocklify-ai' ) }</Button> }>{ __( 'Try another word, or begin with any design: every text and photo can be changed.', 'blocklify-ai' ) }</Empty>
			) }

			<div className="bk-grid">
				{ shown.map( ( s ) => (
					<a key={ s.id } className="bk-card" href={ '#/sites/' + encodeURIComponent( s.id ) }>
						<span className="bk-shot"><Shot site={ s } /></span>
						<strong>{ s.title }</strong>
						<span className="bk-card__meta">
							<span>{ s.kind === 'kit' ? s.description : s.theme_name }</span>
							{ s.pro && <Badge kind={ s.locked ? 'plain' : 'good' }>{ s.locked && <Icon name="lock" size={ 12 } /> }Pro</Badge> }
							{ s.imported && <Badge kind="good">{ __( 'In use', 'blocklify-ai' ) }</Badge> }
						</span>
					</a>
				) ) }
			</div>
			{ open && ( open.kind === 'kit' ? <KitDialog site={ open } /> : <PackDialog site={ open } onChange={ change } reload={ load } /> ) }
		</main>
	);
};

const close = () => go( 'sites' );

const KitDialog = ( { site } ) => (
	<Dialog
		title={ site.title }
		wide
		onClose={ close }
		footer={ <>
			<Button icon="eye" href={ previewUrl( 'starter:' + site.id ) } target="_blank" rel="noreferrer">{ __( 'Preview in my theme', 'blocklify-ai' ) }</Button>
			<Button kind="primary" iconEnd="arrow-right" href={ '#/new/design/' + encodeURIComponent( site.id ) }>{ __( 'Start with this one', 'blocklify-ai' ) }</Button>
		</> }
	>
		<div className="bk-detail">
			<div className="bk-detail__shot"><Shot site={ site } /></div>
			<div>
				<p>{ site.description }</p>
				<h3>{ __( 'Pages', 'blocklify-ai' ) }</h3>
				<ul className="bk-ticks">{ site.pages.map( ( p ) => <li key={ p }><Icon name="file-text" size={ 15 } />{ p }</li> ) }</ul>
				<p className="bk-muted">{ __( 'It opens in the studio with your name and your theme. Nothing on your live site changes yet.', 'blocklify-ai' ) }</p>
			</div>
		</div>
	</Dialog>
);

const parts = {
	pages: [ __( 'Pages', 'blocklify-ai' ) ],
	posts: [ __( 'Posts', 'blocklify-ai' ) ],
	other: [ __( 'Products and other content', 'blocklify-ai' ) ],
	media: [ __( 'Images', 'blocklify-ai' ) ],
	menus: [ __( 'Menus', 'blocklify-ai' ), __( 'The number counts their entries.', 'blocklify-ai' ) ],
	design: [ __( 'Design settings', 'blocklify-ai' ), __( 'Colours, layout and front page of the theme. Your present settings are saved first.', 'blocklify-ai' ) ],
	widgets: [ __( 'Widgets', 'blocklify-ai' ), __( 'Your present widgets are moved to the inactive ones.', 'blocklify-ai' ) ],
	identity: [ __( 'Name and logo of the demo', 'blocklify-ai' ), __( 'Leave this off to keep your own site title, tagline and logo.', 'blocklify-ai' ) ],
};

const PackDialog = ( { site, onChange, reload } ) => {
	const { job, history } = useStore();
	// Only what this version has imported can be taken away again.
	const earlier = ( history || [] ).some( ( i ) => i.type === 'import' && i.undo );
	const older = ( history || [] ).some( ( i ) => i.type === 'import' && ! i.undo && i.status === 'done' );
	const [ step, setStep ] = useState( 0 );
	const [ info, setInfo ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ chosen, setChosen ] = useState( { pages: true, posts: true, other: true, media: true, menus: true, design: true, widgets: true, identity: !! boot.import.identity } );
	const [ clean, setClean ] = useState( !! boot.import.clean );
	const [ working, setWorking ] = useState( '' );
	const usable = site.fits_theme && ! site.locked && boot.can.import;

	const inspect = async () => {
		setError( '' );
		setInfo( null );
		try {
			setInfo( await api( 'GET', '/starter/inspect?site=' + encodeURIComponent( site.id ) ) );
		} catch ( e ) {
			setError( e.message );
		}
	};
	useEffect( () => {
		usable && inspect();
	}, [ site.id, usable ] );

	const plugin = async ( slug ) => {
		setWorking( slug );
		setError( '' );
		try {
			const { plugins } = await api( 'POST', '/plugins', { site: site.id, slug } );
			onChange( { ...site, plugins } );
			setWorking( '' );
			return plugins;
		} catch ( e ) {
			setError( e.message );
			setWorking( '' );
			return null;
		}
	};
	const theme = async () => {
		setWorking( 'theme' );
		setError( '' );
		try {
			await api( 'POST', '/theme', { slug: site.theme } );
			window.location.reload();
		} catch ( e ) {
			setError( e.message );
			setWorking( '' );
		}
	};
	const missing = site.plugins.filter( ( p ) => p.status !== 'active' );
	const blocked = missing.filter( ( p ) => p.required );
	const start = async () => {
		setWorking( 'start' );
		setError( '' );
		try {
			await startJob( api( 'POST', '/import', { site: site.id, parts: chosen, clean: clean && earlier } ) );
			go( 'job' );
		} catch ( e ) {
			setError( e.message );
			setWorking( '' );
		}
	};
	const busy = job && [ 'running', 'failed' ].includes( job.status );
	const steps = [ __( 'Look', 'blocklify-ai' ), __( 'Choose', 'blocklify-ai' ), __( 'Plugins', 'blocklify-ai' ), __( 'Confirm', 'blocklify-ai' ) ];
	const count = ( name ) => info && info.counts[ name === 'pages' ? 'pages' : name ];

	let footer;
	if ( site.locked ) {
		footer = <>
			{ site.preview_url && <Button icon="external-link" href={ site.preview_url } target="_blank" rel="noreferrer">{ __( 'Live demo', 'blocklify-ai' ) }</Button> }
			{ site.buy_url && <Button kind="primary" href={ site.buy_url } target="_blank" rel="noreferrer">{ __( 'Get the Pro version', 'blocklify-ai' ) }</Button> }
		</>;
	} else if ( ! site.fits_theme ) {
		footer = <>
			{ site.preview_url && <Button icon="external-link" href={ site.preview_url } target="_blank" rel="noreferrer">{ __( 'Live demo', 'blocklify-ai' ) }</Button> }
			{ boot.can.import && <Button kind="primary" busy={ working === 'theme' } onClick={ theme }>{ site.theme_status === 'installed' ? sprintf( __( 'Activate %s', 'blocklify-ai' ), site.theme_name ) : sprintf( __( 'Install and activate %s', 'blocklify-ai' ), site.theme_name ) }</Button> }
		</>;
	} else {
		footer = <>
			{ step > 0 ? <Button icon="arrow-left" onClick={ () => setStep( step - 1 ) } disabled={ working === 'start' }>{ __( 'Back', 'blocklify-ai' ) }</Button> : site.preview_url && <Button icon="external-link" href={ site.preview_url } target="_blank" rel="noreferrer">{ __( 'Live demo', 'blocklify-ai' ) }</Button> }
			{ step < 3
				? <Button kind="primary" iconEnd="arrow-right" disabled={ ! usable || ! info || ( step === 2 && blocked.length > 0 ) || ( step === 1 && ! Object.values( chosen ).some( Boolean ) ) } onClick={ () => setStep( step + 1 ) }>{ step === 0 ? __( 'Import this site', 'blocklify-ai' ) : __( 'Next', 'blocklify-ai' ) }</Button>
				: <Button kind="primary" icon="download" busy={ working === 'start' } disabled={ busy || blocked.length > 0 } onClick={ start }>{ __( 'Start the import', 'blocklify-ai' ) }</Button> }
		</>;
	}

	return (
		<Dialog title={ site.title } wide onClose={ close } locked={ !! working } footer={ footer }>
			{ usable && <ol className="bk-stages">{ steps.map( ( s, i ) => <li key={ s } aria-current={ i === step ? 'step' : undefined } className={ i < step ? 'is-done' : '' }>{ s }</li> ) }</ol> }
			{ error && <Notice kind="error" action={ ! info && usable && <Button small onClick={ inspect }>{ __( 'Try again', 'blocklify-ai' ) }</Button> }>{ error }</Notice> }
			{ busy && <Notice kind="warning" action={ <Button small href="#/job">{ __( 'Show', 'blocklify-ai' ) }</Button> }>{ __( 'Another import or launch has not ended yet.', 'blocklify-ai' ) }</Notice> }

			{ step === 0 && (
				<div className="bk-detail">
					<div className="bk-detail__shot"><Shot site={ site } /></div>
					<div>
						<p>{ site.description || sprintf( /* translators: %s: name of a theme */ __( 'The demo of the theme %s with its pages, images, menus and settings.', 'blocklify-ai' ), site.theme_name ) }</p>
						{ site.notice && <Notice>{ site.notice }</Notice> }
						{ site.locked && <Notice icon="lock">{ __( 'This site belongs to the Pro version of the theme.', 'blocklify-ai' ) }</Notice> }
						{ ! site.fits_theme && ! site.locked && <Notice>{ sprintf( /* translators: 1: theme needed, 2: active theme */ __( 'It needs the theme %1$s. Your site now uses %2$s, and would change its look.', 'blocklify-ai' ), site.theme_name, boot.theme.name ) }</Notice> }
						{ ! site.locked && ! boot.can.import && <Notice icon="lock">{ __( 'Ask an administrator of this site to import a starter site. The designs for every theme are open to you in the studio.', 'blocklify-ai' ) }</Notice> }
						{ usable && ! info && ! error && <p><Spinner /> { __( 'Reading what is in it', 'blocklify-ai' ) }</p> }
						{ info && <>
							<h3>{ sprintf( /* translators: %d: number */ __( 'Pages (%d)', 'blocklify-ai' ), info.pages.length ) }</h3>
							<ul className="bk-ticks">{ info.pages.slice( 0, 14 ).map( ( p, i ) => <li key={ i }><Icon name="file-text" size={ 15 } />{ p }</li> ) }{ info.pages.length > 14 && <li>{ sprintf( __( 'and %d more', 'blocklify-ai' ), info.pages.length - 14 ) }</li> }</ul>
						</> }
						{ site.plugins.length > 0 && <><h3>{ __( 'Plugins it uses', 'blocklify-ai' ) }</h3><ul className="bk-ticks">{ site.plugins.map( ( p ) => <li key={ p.slug }><Icon name="plug" size={ 15 } />{ p.name }</li> ) }</ul></> }
					</div>
				</div>
			) }

			{ step === 1 && (
				<div className="bk-choose">
					<h3>{ __( 'What do you want to have?', 'blocklify-ai' ) }</h3>
					{ Object.entries( parts ).filter( ( [ k ] ) => ! [ 'pages', 'posts', 'other', 'media' ].includes( k ) || count( k ) ).map( ( [ k, [ label, help ] ] ) => (
						<Toggle key={ k } label={ count( k ) ? `${ label } (${ count( k ) })` : label } help={ help } checked={ chosen[ k ] } onChange={ ( v ) => setChosen( { ...chosen, [ k ]: v } ) } />
					) ) }
					{ ( earlier || older ) && <h3>{ __( 'And what is already here?', 'blocklify-ai' ) }</h3> }
					{ older && <Notice action={ <Button small href={ boot.urls.pages } target="_blank" rel="noreferrer">{ __( 'See the pages', 'blocklify-ai' ) }</Button> }>{ __( 'The demo you imported with an earlier version of this plugin stays. Delete its pages yourself if you do not need them.', 'blocklify-ai' ) }</Notice> }
					{ earlier && <Toggle label={ __( 'Remove demo content of earlier imports', 'blocklify-ai' ) } help={ __( 'Your own pages and posts are never removed, and neither is demo content you have changed.', 'blocklify-ai' ) } checked={ clean } onChange={ setClean } /> }
				</div>
			) }

			{ step === 2 && (
				<div className="bk-choose">
					<h3>{ __( 'Plugins this site needs', 'blocklify-ai' ) }</h3>
					{ ! site.plugins.length && <Notice kind="success">{ __( 'None. You can go on.', 'blocklify-ai' ) }</Notice> }
					<ul className="bk-plugins">
						{ site.plugins.map( ( p ) => (
							<li key={ p.slug }>
								<Icon name="plug" />
								<span><strong>{ p.name }</strong><small>{ p.required ? __( 'Needed for some of the content', 'blocklify-ai' ) : __( 'Recommended', 'blocklify-ai' ) }</small></span>
								{ p.status === 'active' ? <Badge kind="good">{ __( 'Active', 'blocklify-ai' ) }</Badge> : <Button small busy={ working === p.slug } disabled={ !! working } onClick={ () => plugin( p.slug ) }>{ p.status === 'installed' ? __( 'Activate', 'blocklify-ai' ) : __( 'Install', 'blocklify-ai' ) }</Button> }
							</li>
						) ) }
					</ul>
					{ missing.length > 1 && <Button busy={ !! working } onClick={ async () => {
						for ( const p of missing ) {
							if ( ! await plugin( p.slug ) ) {
								break;
							}
						}
					} }>{ __( 'Set up all of them', 'blocklify-ai' ) }</Button> }
					{ blocked.length > 0 && <p className="bk-muted">{ __( 'Without the needed plugins, their products, courses or forms could not be imported.', 'blocklify-ai' ) }</p> }
				</div>
			) }

			{ step === 3 && (
				<div className="bk-choose">
					<h3>{ __( 'This is going to happen', 'blocklify-ai' ) }</h3>
					<ul className="bk-will">
						<li><Icon name="shield-check" />{ __( 'Your present menus, widgets and design settings are saved, so that you can go back.', 'blocklify-ai' ) }</li>
						<li><Icon name="check" />{ sprintf( /* translators: %s: list, for example "Pages, Images, Menus" */ __( 'These are added: %s.', 'blocklify-ai' ), Object.keys( parts ).filter( ( k ) => chosen[ k ] ).map( ( k ) => parts[ k ][ 0 ] ).join( ', ' ) ) }</li>
						{ chosen.design && <li><Icon name="palette" />{ __( 'The front page and the design of your site change to those of the demo.', 'blocklify-ai' ) }</li> }
						{ clean && earlier && <li><Icon name="trash-2" />{ __( 'Demo content of earlier imports is removed.', 'blocklify-ai' ) }</li> }
						<li><Icon name="file-text" />{ __( 'Your own pages, posts and images stay as they are.', 'blocklify-ai' ) }</li>
					</ul>
					{ blocked.length > 0 && <Notice kind="warning" action={ <Button small onClick={ () => setStep( 2 ) }>{ __( 'Go back', 'blocklify-ai' ) }</Button> }>{ sprintf( __( 'Still needed: %s', 'blocklify-ai' ), blocked.map( ( p ) => p.name ).join( ', ' ) ) }</Notice> }
				</div>
			) }
		</Dialog>
	);
};

export { cx, countNames };
