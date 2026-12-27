/* Starter sites: find one, look at it, choose what to take, import. */
import { useState, useEffect, useRef } from '@wordpress/element';
import { __, sprintf, boot, api, useStore, go, previewUrl, typeNames, ago } from './core.js';
import { Button, Icon, Notice, Badge, Empty, Dialog, Toggle, Choice, Spinner, Mini, cx } from './ui.jsx';
import { startJob, JobView } from './job.jsx';
import { countNames, goneOf, stayOf } from './screens.jsx';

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
	return bad ? <span className="mantrio-shot__none"><Icon name="image" size={ 26 } /></span> : <img src={ site.screenshot } alt="" loading="lazy" onError={ () => setBad( true ) } />;
};

export const Starter = ( { args } ) => {
	const [ { list, error, busy }, load, change ] = useStarter();
	const [ find, setFind ] = useState( '' );
	const [ type, setType ] = useState( '' );
	const [ origin, setOrigin ] = useState( 'all' );
	const id = decodeURIComponent( args.join( '/' ) );
	const open = list && id && list.find( ( s ) => s.id === id );

	useEffect( () => {
		// A link to a site that is not in the list any more.
		id && list && ! open && close();
	}, [ id, list ] );
	if ( id && ! open ) {
		return <div className="mantrio-studio is-look"><div className="mantrio-studio__wait"><Spinner size={ 26 } /></div></div>;
	}
	if ( open ) {
		return open.kind === 'kit' ? <KitLook key={ open.id } site={ open } /> : <PackLook key={ open.id } site={ open } onChange={ change } />;
	}

	const all = list || [];
	const types = [ ...new Set( all.map( ( s ) => s.type ) ) ];
	const words = find.toLowerCase().split( /\s+/ ).filter( Boolean );
	const fits = all.filter( ( s ) =>
		( ! type || s.type === type )
		&& words.every( ( w ) => [ s.title, s.description, s.theme_name, typeNames[ s.type ], ...( s.categories || [] ) ].join( ' ' ).toLowerCase().includes( w ) )
	);
	const groups = [
		[ 'theme', sprintf( /* translators: %s: name of the active theme */ __( 'Demos of %s', 'mantrabrain-starter-sites' ), boot.theme.name ), __( 'The demo websites of your theme. Imported with their pages, posts, images and settings.', 'mantrabrain-starter-sites' ), ( s ) => s.kind === 'pack' && s.fits_theme ],
		[ 'any', __( 'Designs for every theme', 'mantrabrain-starter-sites' ), __( 'They bring their own look. You change them in the studio before anything goes live.', 'mantrabrain-starter-sites' ), ( s ) => s.kind === 'kit' ],
		[ 'other', __( 'Demos of other themes', 'mantrabrain-starter-sites' ), __( 'They need another theme, which you can install with one click.', 'mantrabrain-starter-sites' ), ( s ) => s.kind === 'pack' && ! s.fits_theme ],
	].map( ( [ key, title, text, is ] ) => ( { key, title, text, total: all.filter( is ).length, items: fits.filter( is ).sort( ( a, b ) => a.locked - b.locked ) } ) ).filter( ( g ) => g.total );
	const shown = groups.filter( ( g ) => g.items.length && ( origin === 'all' || origin === g.key ) );
	const names = { theme: boot.theme.name, any: __( 'Every theme', 'mantrabrain-starter-sites' ), other: __( 'Other themes', 'mantrabrain-starter-sites' ) };

	return (
		<div className="mantrio-page">
			<div className="mantrio-page__head">
				<div><h1>{ __( 'Starter sites', 'mantrabrain-starter-sites' ) }</h1><p>{ __( 'Whole websites to start from. Open one to see it live, then take it with one click.', 'mantrabrain-starter-sites' ) }</p></div>
				<Button icon="refresh-cw" busy={ busy && !! list } onClick={ () => load( true ) }>{ __( 'Check for new demos', 'mantrabrain-starter-sites' ) }</Button>
			</div>

			<div className="mantrio-filter" role="search">
				{ groups.length > 1 && <Choice label={ __( 'Which sites', 'mantrabrain-starter-sites' ) } hideLabel value={ origin } onChange={ setOrigin } options={ [ [ 'all', sprintf( /* translators: %d: number */ __( 'All (%d)', 'mantrabrain-starter-sites' ), all.length ) ], ...groups.map( ( g ) => [ g.key, `${ names[ g.key ] } (${ g.total })` ] ) ] } /> }
				<select value={ type } onChange={ ( e ) => setType( e.target.value ) } aria-label={ __( 'Kind of website', 'mantrabrain-starter-sites' ) }>
					<option value="">{ __( 'All kinds', 'mantrabrain-starter-sites' ) }</option>
					{ types.map( ( t ) => <option key={ t } value={ t }>{ typeNames[ t ] || t }</option> ) }
				</select>
				<div className="mantrio-search"><Icon name="search" /><input type="search" value={ find } onChange={ ( e ) => setFind( e.target.value ) } placeholder={ __( 'Restaurant, shop, travel …', 'mantrabrain-starter-sites' ) } aria-label={ __( 'Search starter sites', 'mantrabrain-starter-sites' ) } /></div>
			</div>

			{ error && <Notice kind="warning" action={ <Button small busy={ busy } onClick={ () => load( true ) }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'The demos of some themes could not be loaded. The designs below work without them.', 'mantrabrain-starter-sites' ) }<details><summary>{ __( 'What the server answered', 'mantrabrain-starter-sites' ) }</summary>{ error }</details></Notice> }

			{ ! list && <div className="mantrio-grid" aria-busy="true">{ [ 1, 2, 3, 4, 5, 6 ].map( ( i ) => <div key={ i } className="mantrio-card is-skeleton"><i /><b /><b /></div> ) }</div> }

			{ list && ! shown.length && (
				<Empty icon="search" title={ __( 'Nothing fits these filters', 'mantrabrain-starter-sites' ) } action={ <Button onClick={ () => {
					setFind( '' );
					setType( '' );
					setOrigin( 'all' );
				} }>{ __( 'Show all sites', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'Try another word, or begin with any design: every text and photo can be changed.', 'mantrabrain-starter-sites' ) }</Empty>
			) }

			{ shown.map( ( g ) => (
				<section key={ g.key } className="mantrio-shelf" aria-labelledby={ 'mantrio-sites-' + g.key }>
					<header><h2 id={ 'mantrio-sites-' + g.key }>{ g.title }</h2><p>{ g.text }</p></header>
					<div className="mantrio-grid">
						{ g.items.map( ( s ) => (
							<a key={ s.id } className="mantrio-card" href={ '#/sites/' + encodeURIComponent( s.id ) }>
								<span className="mantrio-shot"><Shot site={ s } /><em aria-hidden="true"><Icon name="eye" size={ 15 } />{ __( 'See it live', 'mantrabrain-starter-sites' ) }</em></span>
								<span className="mantrio-card__text">
									<strong>{ s.title }</strong>
									{ s.imported && <Badge kind="good">{ __( 'In use', 'mantrabrain-starter-sites' ) }</Badge> }
									{ s.pro && <Badge kind={ s.locked ? 'plain' : 'good' }>{ s.locked && <Icon name="lock" size={ 12 } /> }Pro</Badge> }
									<span>{ s.kind === 'kit' ? s.description : [ g.key === 'other' && s.theme_name, s.plugins.length ? sprintf( /* translators: %s: names of plugins */ __( 'With %s', 'mantrabrain-starter-sites' ), s.plugins.map( ( p ) => p.name ).join( ', ' ) ) : __( 'Needs no plugin', 'mantrabrain-starter-sites' ) ].filter( Boolean ).join( ' · ' ) }</span>
								</span>
							</a>
						) ) }
					</div>
				</section>
			) ) }
		</div>
	);
};

const close = () => go( 'sites' );

/* The frame of both: the site in use on one side, what to do with it on the other. */
const screens = { desktop: 1280, tablet: 820, mobile: 390 };
const devices = [ [ 'desktop', __( 'Computer', 'mantrabrain-starter-sites' ), 'monitor' ], [ 'tablet', __( 'Tablet', 'mantrabrain-starter-sites' ), 'tablet' ], [ 'mobile', __( 'Phone', 'mantrabrain-starter-sites' ), 'smartphone' ] ];

const Look = ( { site, src, own, locked, switcher, note, footer, children } ) => {
	const stage = useRef();
	const title = useRef();
	const [ size, setSize ] = useState( { width: 0, height: 0 } );
	const [ device, setDevice ] = useState( 'desktop' );
	const [ state, setState ] = useState( 'wait' );
	useEffect( () => {
		const watch = new ResizeObserver( () => stage.current && setSize( { width: stage.current.clientWidth, height: stage.current.clientHeight } ) );
		watch.observe( stage.current );
		title.current.focus();
		return () => watch.disconnect();
	}, [] );
	useEffect( () => {
		setState( 'wait' );
		const slow = setTimeout( () => setState( ( s ) => ( s === 'wait' ? 'slow' : s ) ), 12000 );
		return () => clearTimeout( slow );
	}, [ src ] );
	const room = size.width - 32;
	const width = device === 'desktop' ? Math.max( screens.desktop, room ) : screens[ device ];
	const scale = Math.min( 1, room / width );
	const tall = size.height - 32;
	const loaded = ( e ) => {
		setState( 'ready' );
		if ( own ) {
			// Visitors do not see the bar of WordPress.
			try {
				const { document: d } = e.target.contentWindow;
				d.head.append( Object.assign( d.createElement( 'style' ), { textContent: 'html{margin-top:0!important}#wpadminbar{display:none!important}' } ) );
			} catch ( x ) {} // eslint-disable-line no-empty
		}
	};
	return (
		<div className="mantrio-studio is-look">
			<div className="mantrio-studio__top">
				<Button kind="ghost" icon="arrow-left" label={ __( 'Back to the starter sites', 'mantrabrain-starter-sites' ) } disabled={ locked } href={ locked ? undefined : '#/sites' } />
				<div className="mantrio-studio__name"><strong>{ site.title }</strong>{ ( site.kind === 'kit' || site.theme_name !== site.title ) && <span>{ site.kind === 'kit' ? __( 'For every theme', 'mantrabrain-starter-sites' ) : site.theme_name }</span> }</div>
				<div className="mantrio-studio__mid">
					{ src && <Choice label={ __( 'Screen', 'mantrabrain-starter-sites' ) } hideLabel value={ device } onChange={ setDevice } options={ devices } /> }
				</div>
				<div className="mantrio-studio__acts">
					{ switcher }
					{ src && <Button kind="ghost" icon="external-link" href={ src } target="_blank" rel="noreferrer">{ __( 'Open in a new tab', 'mantrabrain-starter-sites' ) }</Button> }
				</div>
			</div>
			<aside className="mantrio-studio__panel" aria-label={ __( 'Import', 'mantrabrain-starter-sites' ) }>
				<div className="mantrio-studio__scroll">
					<h1 ref={ title } tabIndex="-1">{ site.title }</h1>
					{ children }
				</div>
				{ footer && <footer className="mantrio-look__foot">{ footer }{ note && <p>{ note }</p> }</footer> }
			</aside>
			<div className="mantrio-studio__stage" ref={ stage } data-device={ device }>
				{ src ? size.width > 0 && <div className="mantrio-studio__frame" style={ { width: width * scale, height: tall } }>
					<iframe key={ src } src={ src } title={ own ? __( 'Your site', 'mantrabrain-starter-sites' ) : sprintf( /* translators: %s: name of a demo */ __( 'Live demo: %s', 'mantrabrain-starter-sites' ), site.title ) } sandbox="allow-scripts allow-same-origin" referrerPolicy="no-referrer" style={ { width, height: tall / scale, transform: `scale(${ scale })` } } onLoad={ loaded } />
				</div> : <div className="mantrio-look__shot"><Shot site={ site } /></div> }
				{ src && state !== 'ready' && <div className="mantrio-studio__wait" role="status">{ state === 'slow'
					? <Notice action={ <Button small href={ src } target="_blank" rel="noreferrer">{ __( 'Open in a new tab', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'The live demo takes long to answer. You can import it all the same.', 'mantrabrain-starter-sites' ) }</Notice>
					: <><Spinner size={ 26 } /><span className="screen-reader-text">{ __( 'The page is loading', 'mantrabrain-starter-sites' ) }</span></> }</div> }
			</div>
		</div>
	);
};

const KitLook = ( { site } ) => (
	<Look site={ site } src={ previewUrl( 'starter:' + site.id ) } own note={ __( 'It opens in the studio with your name and your theme. Nothing on your live site changes yet.', 'mantrabrain-starter-sites' ) } footer={ <Button kind="primary" iconEnd="arrow-right" href={ '#/new/design/' + encodeURIComponent( site.id ) }>{ __( 'Start with this one', 'mantrabrain-starter-sites' ) }</Button> }>
		<p>{ site.description }</p>
		<h2>{ __( 'Pages', 'mantrabrain-starter-sites' ) }</h2>
		<ul className="mantrio-ticks">{ site.pages.map( ( p ) => <li key={ p }><Icon name="file-text" size={ 15 } />{ p }</li> ) }</ul>
	</Look>
);

const parts = {
	pages: [ __( 'Pages', 'mantrabrain-starter-sites' ) ],
	posts: [ __( 'Posts', 'mantrabrain-starter-sites' ) ],
	other: [ __( 'Products and other content', 'mantrabrain-starter-sites' ) ],
	media: [ __( 'Images', 'mantrabrain-starter-sites' ) ],
	menus: [ __( 'Menus', 'mantrabrain-starter-sites' ), __( 'The number counts their entries.', 'mantrabrain-starter-sites' ) ],
	design: [ __( 'Design settings', 'mantrabrain-starter-sites' ), __( 'Colours, layout and front page of the theme. Your present settings are saved first.', 'mantrabrain-starter-sites' ) ],
	widgets: [ __( 'Widgets', 'mantrabrain-starter-sites' ), __( 'Your present widgets are moved to the inactive ones.', 'mantrabrain-starter-sites' ) ],
	identity: [ __( 'Name and logo of the demo', 'mantrabrain-starter-sites' ), __( 'Leave this off to keep your own site title, tagline and logo.', 'mantrabrain-starter-sites' ) ],
	language: [ __( 'Language of the demo', 'mantrabrain-starter-sites' ), __( 'Also sets the reading direction. Your dashboard keeps its language.', 'mantrabrain-starter-sites' ) ],
};

/* Removing the demo of an earlier import cannot be undone, so nobody gets there without a clear yes. */
const EarlierDialog = ( { items, onClose, onPick } ) => {
	const [ looks, setLooks ] = useState( null );
	const [ error, setError ] = useState( '' );
	useEffect( () => {
		Promise.all( items.map( ( i ) => api( 'GET', '/undo?record=' + encodeURIComponent( i.id ) ) ) ).then( setLooks, ( e ) => setError( e.message ) );
	}, [] );
	const stay = looks ? looks.flatMap( ( l ) => stayOf( { ...l, own: [] } ) ) : [];
	return (
		<Dialog title={ __( 'Remove the earlier demo?', 'mantrabrain-starter-sites' ) } onClose={ onClose } className="is-confirm is-choice" footer={ <>
			<Button onClick={ onClose }>{ __( 'Cancel', 'mantrabrain-starter-sites' ) }</Button>
			<Button onClick={ () => onPick( false ) }>{ __( 'No, keep it and import', 'mantrabrain-starter-sites' ) }</Button>
			<Button kind="danger" icon="trash-2" disabled={ ! looks } onClick={ () => onPick( true ) }>{ __( 'Yes, remove it and import', 'mantrabrain-starter-sites' ) }</Button>
		</> }>
			<p>{ __( 'Your site still has demo content from an earlier import.', 'mantrabrain-starter-sites' ) }</p>
			{ ! looks && ! error && <p><Spinner /> { __( 'Looking at what would change', 'mantrabrain-starter-sites' ) }</p> }
			{ error && <Notice kind="error">{ error }</Notice> }
			{ looks && <ul className="mantrio-will">
				{ items.map( ( item, i ) => <li key={ item.id }><Icon name="trash-2" /><span><strong>{ sprintf( /* translators: 1: name of a demo, 2: time, such as "2 hours ago" */ __( '"%1$s", imported %2$s', 'mantrabrain-starter-sites' ), item.title, ago( item.started ) ) }</strong>{ goneOf( looks[ i ] ).join( ', ' ) || __( 'Nothing is left to remove.', 'mantrabrain-starter-sites' ) }</span></li> ) }
				<li><Icon name="shield-check" /><span><strong>{ __( 'What is yours stays', 'mantrabrain-starter-sites' ) }</strong>{ __( 'Your own pages, posts and photos, and demo content you have changed.', 'mantrabrain-starter-sites' ) }{ stay.length > 0 && ' ' + sprintf( /* translators: %s: titles of pages */ __( 'Here: %s', 'mantrabrain-starter-sites' ), stay.join( ', ' ) ) }</span></li>
			</ul> }
			<Notice kind="warning">{ __( 'If you remove it, you cannot bring it back. If you keep it, the old and the new demo stand next to each other.', 'mantrabrain-starter-sites' ) }</Notice>
		</Dialog>
	);
};

const PackLook = ( { site, onChange } ) => {
	const { job, history } = useStore();
	// Only what this version has imported can be taken away again.
	const earlier = ( history || [] ).filter( ( i ) => i.type === 'import' && i.undo );
	const older = ( history || [] ).some( ( i ) => i.type === 'import' && ! i.undo && i.status === 'done' );
	// Its own import is followed here. Another one has its own screen.
	const source = job && ( history || [] ).find( ( i ) => i.id === job.record );
	const [ started, setStarted ] = useState( !! job && job.type === 'import' && job.status === 'running' && source?.source === site.id );
	const [ shows, setShows ] = useState( 'demo' );
	const [ info, setInfo ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ chosen, setChosen ] = useState( { pages: true, posts: true, other: true, media: true, menus: true, design: true, widgets: true, identity: !! boot.import.identity || ! boot.import.has_logo, language: !! site.language } );
	const [ ask, setAsk ] = useState( false );
	const [ working, setWorking ] = useState( '' );
	const [ without, setWithout ] = useState( [] );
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
	const missing = site.plugins.filter( ( p ) => p.status !== 'active' && ( p.required || ! without.includes( p.slug ) ) );
	const start = async ( clean ) => {
		setAsk( false );
		setError( '' );
		try {
			// First the plugins, one after the other, so that their products, courses and forms have a place.
			for ( const p of missing ) {
				setWorking( p.slug );
				const { plugins } = await api( 'POST', '/plugins', { site: site.id, slug: p.slug } );
				onChange( { ...site, plugins } );
			}
			setWorking( 'start' );
			await startJob( api( 'POST', '/import', { site: site.id, parts: chosen, clean } ) );
			setStarted( true );
			setWorking( '' );
		} catch ( e ) {
			setError( e.message );
			setWorking( '' );
		}
	};
	const busy = job && [ 'running', 'failed' ].includes( job.status );
	const count = ( name ) => info && info.counts[ name ];
	const done = started && job?.type === 'import' && job.status === 'done';
	useEffect( () => {
		done && setShows( 'own' );
	}, [ done ] );

	let footer = null;
	let note = '';
	if ( started ) {
		footer = null;
	} else if ( site.locked ) {
		footer = site.buy_url && <Button kind="primary" iconEnd="external-link" href={ site.buy_url } target="_blank" rel="noreferrer">{ __( 'Get the Pro version', 'mantrabrain-starter-sites' ) }</Button>;
	} else if ( ! boot.can.import ) {
		footer = null;
	} else if ( ! site.fits_theme ) {
		footer = <Button kind="primary" busy={ working === 'theme' } onClick={ theme }>{ site.theme_status === 'installed' ? sprintf( __( 'Activate %s', 'mantrabrain-starter-sites' ), site.theme_name ) : sprintf( __( 'Install and activate %s', 'mantrabrain-starter-sites' ), site.theme_name ) }</Button>;
		note = __( 'Then you come back here and import the demo.', 'mantrabrain-starter-sites' );
	} else {
		footer = <Button kind="primary" icon="download" busy={ !! working } disabled={ busy || ! info || ! Object.values( chosen ).some( Boolean ) } onClick={ () => ( earlier.length ? setAsk( true ) : start( false ) ) }>{ missing.length ? __( 'Set up the plugins and import', 'mantrabrain-starter-sites' ) : __( 'Import this site', 'mantrabrain-starter-sites' ) }</Button>;
		note = __( 'One click takes everything back later.', 'mantrabrain-starter-sites' );
	}

	const own = done && shows === 'own';
	const shown = Object.entries( parts ).filter( ( [ k ] ) => ( ! [ 'pages', 'posts', 'other', 'media' ].includes( k ) || count( k ) ) && ( k !== 'language' || site.language ) );
	return (
		<Look
			site={ site }
			src={ own ? boot.urls.home : site.preview_url }
			own={ own }
			locked={ !! working }
			footer={ footer }
			note={ note }
			switcher={ done && site.preview_url && <Choice label={ __( 'Compare', 'mantrabrain-starter-sites' ) } hideLabel value={ shows } onChange={ setShows } options={ [ [ 'demo', __( 'Demo', 'mantrabrain-starter-sites' ) ], [ 'own', __( 'Your site', 'mantrabrain-starter-sites' ) ] ] } /> }
		>
			{ started && job ? <JobView job={ job } /> : <>
				<p>{ site.description || sprintf( /* translators: %s: name of a theme */ __( 'The demo of the theme %s with its pages, images, menus and settings.', 'mantrabrain-starter-sites' ), site.theme_name ) }</p>
				{ error && <Notice kind="error" action={ ! info && usable && <Button small onClick={ inspect }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button> }>{ error }</Notice> }
				{ busy && <Notice kind="warning" action={ <Button small href="#/job">{ __( 'Show', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'Another import or launch has not ended yet.', 'mantrabrain-starter-sites' ) }</Notice> }
				{ site.notice && <Notice>{ site.notice }</Notice> }
				{ site.locked && <Notice icon="lock">{ __( 'This site belongs to the Pro version of the theme.', 'mantrabrain-starter-sites' ) }</Notice> }
				{ ! site.fits_theme && ! site.locked && <Notice>{ sprintf( /* translators: 1: theme needed, 2: active theme */ __( 'It needs the theme %1$s. Your site now uses %2$s, and would change its look.', 'mantrabrain-starter-sites' ), site.theme_name, boot.theme.name ) }</Notice> }
				{ ! site.locked && ! boot.can.import && <Notice icon="lock">{ __( 'Ask an administrator of this site to import a starter site. The designs for every theme are open to you in the studio.', 'mantrabrain-starter-sites' ) }</Notice> }
				{ usable && ! info && ! error && <p><Spinner /> { __( 'Reading what is in it', 'mantrabrain-starter-sites' ) }</p> }

				{ usable && <>
					<h2>{ __( 'What happens', 'mantrabrain-starter-sites' ) }</h2>
					<ul className="mantrio-will">
						{ chosen.design && <li><Icon name="palette" /><span><strong>{ __( 'Your site will look like the demo', 'mantrabrain-starter-sites' ) }</strong>{ __( 'It gets the front page and the design of the demo.', 'mantrabrain-starter-sites' ) }</span></li> }
						<li><Icon name="shield-check" /><span><strong>{ __( 'Nothing of yours is lost', 'mantrabrain-starter-sites' ) }</strong>{ __( 'Your pages, posts and images stay. Menus, widgets and settings are saved first.', 'mantrabrain-starter-sites' ) }</span></li>
						{ chosen.identity && <li><Icon name="pencil" /><span><strong>{ __( 'The name and logo of the demo come along', 'mantrabrain-starter-sites' ) }</strong>{ __( 'So the header is as in the demo until you put your own there. Turn it off below to keep yours.', 'mantrabrain-starter-sites' ) }</span></li> }
						{ chosen.language && site.language && <li><Icon name="globe" /><span><strong>{ sprintf( /* translators: %s: name of a language */ __( 'Your website changes to %s', 'mantrabrain-starter-sites' ), site.language ) }</strong>{ __( 'The demo is written in it. Your dashboard keeps its language, and undo brings yours back.', 'mantrabrain-starter-sites' ) }</span></li> }
						{ chosen.design && boot.import.is_covered && <li><Icon name="layout-template" /><span><strong>{ __( 'The theme gets header and footer back', 'mantrabrain-starter-sites' ) }</strong>{ __( 'Now the website you made in the studio puts its own around your posts and archives. That would hide the design of the demo. Its pages stay as they are.', 'mantrabrain-starter-sites' ) }</span></li> }
						{ earlier.length > 0 && <li><Icon name="history" /><span><strong>{ __( 'There is demo content from an earlier import', 'mantrabrain-starter-sites' ) }</strong>{ __( 'Before the import starts, you are asked whether it goes or stays.', 'mantrabrain-starter-sites' ) }</span></li> }
					</ul>
				</> }

				{ site.plugins.length > 0 && <>
					<h2>{ __( 'Plugins', 'mantrabrain-starter-sites' ) }</h2>
					<ul className="mantrio-plugins">{ site.plugins.map( ( p ) => <li key={ p.slug }>
						<Icon name="plug" />
						<span><strong>{ p.name }</strong><small>{ p.required ? __( 'Needed for some of the content', 'mantrabrain-starter-sites' ) : __( 'Recommended', 'mantrabrain-starter-sites' ) }</small></span>
						{ p.status === 'active' ? <Badge kind="good">{ __( 'Active', 'mantrabrain-starter-sites' ) }</Badge>
							: working === p.slug ? <span className="mantrio-plugins__now" role="status"><Spinner size={ 16 } />{ p.status === 'installed' ? __( 'Is being activated', 'mantrabrain-starter-sites' ) : __( 'Is being installed', 'mantrabrain-starter-sites' ) }</span>
								: ! usable ? null
									: p.required ? <Badge>{ p.status === 'installed' ? __( 'Will be activated', 'mantrabrain-starter-sites' ) : __( 'Will be installed', 'mantrabrain-starter-sites' ) }</Badge>
										: <Toggle label={ __( 'Install it, too', 'mantrabrain-starter-sites' ) } checked={ ! without.includes( p.slug ) } disabled={ !! working } onChange={ ( v ) => setWithout( v ? without.filter( ( x ) => x !== p.slug ) : [ ...without, p.slug ] ) } /> }
					</li> ) }</ul>
				</> }

				{ info && <>
					<h2>{ __( 'What you take', 'mantrabrain-starter-sites' ) }</h2>
					<div className="mantrio-look__parts">{ shown.map( ( [ k, [ label, help ] ] ) => (
						<Toggle key={ k } label={ count( k ) ? `${ label } (${ count( k ) })` : label } help={ help } checked={ chosen[ k ] } disabled={ !! working } onChange={ ( v ) => setChosen( { ...chosen, [ k ]: v } ) } />
					) ) }</div>
					{ info.pages.length > 0 && <details className="mantrio-more">
						<summary>{ sprintf( /* translators: %d: number */ __( 'Pages (%d)', 'mantrabrain-starter-sites' ), info.pages.length ) }</summary>
						<ul className="mantrio-ticks">{ info.pages.map( ( p, i ) => <li key={ i }><Icon name="file-text" size={ 15 } />{ p }</li> ) }</ul>
					</details> }
				</> }

				{ usable && older && <Notice action={ <Button small href={ boot.urls.pages } target="_blank" rel="noreferrer">{ __( 'See the pages', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'The demo you imported with an earlier version of this plugin stays. Delete its pages yourself if you do not need them.', 'mantrabrain-starter-sites' ) }</Notice> }
			</> }
			{ ask && <EarlierDialog items={ earlier } onClose={ () => setAsk( false ) } onPick={ start } /> }
		</Look>
	);
};

export { cx, countNames };
