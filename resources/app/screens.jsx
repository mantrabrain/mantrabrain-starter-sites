/* Home, my websites, history, help. */
import { useState, useEffect } from '@wordpress/element';
import { __, _n, sprintf, boot, api, update, useStore, go, previewUrl, ago, typeNames } from './core.js';
import { Button, Icon, Badge, Empty, Confirm, Menu, Mini, Notice, Spinner, toast, Card, Toggle } from './ui.jsx';
import { undoRecord } from './job.jsx';
import { OpenFile, SaveFileDialog } from './carry.jsx';

const SiteCard = ( { site, large } ) => {
	const [ ask, setAsk ] = useState( false );
	const [ file, setFile ] = useState( false );
	const copy = async () => {
		try {
			update( await api( 'POST', `/sites/${ site.id }/copy` ) );
			toast( __( 'Copy made.', 'mantrabrain-starter-sites' ) );
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
		}
	};
	return (
		<article className={ 'mantrio-site' + ( large ? ' is-large' : '' ) }>
			<a className="mantrio-site__view" href={ '#/studio/' + site.id } aria-label={ sprintf( __( 'Open %s in the studio', 'mantrabrain-starter-sites' ), site.title ) }>
				<Mini src={ previewUrl( site.id ) } title={ site.title } />
			</a>
			<div className="mantrio-site__text">
				<div>
					<h3><a href={ '#/studio/' + site.id }>{ site.title }</a><Badge kind={ site.public ? 'good' : 'plain' }>{ site.public ? __( 'Launched', 'mantrabrain-starter-sites' ) : site.live ? __( 'Launched as drafts', 'mantrabrain-starter-sites' ) : __( 'Not launched', 'mantrabrain-starter-sites' ) }</Badge></h3>
					<p>{ sprintf( /* translators: 1: number of pages, 2: for example "2 hours ago" */ _n( '%1$d page, changed %2$s', '%1$d pages, changed %2$s', site.pages, 'mantrabrain-starter-sites' ), site.pages, ago( site.updated ) ) }</p>
				</div>
				{ large && <Button kind="primary" href={ '#/studio/' + site.id }>{ __( 'Open in the studio', 'mantrabrain-starter-sites' ) }</Button> }
				<Menu label={ sprintf( __( 'More for %s', 'mantrabrain-starter-sites' ), site.title ) } items={ [
					! large && { icon: 'pencil', label: __( 'Open in the studio', 'mantrabrain-starter-sites' ), href: '#/studio/' + site.id },
					{ icon: 'eye', label: __( 'Preview in a new tab', 'mantrabrain-starter-sites' ), href: previewUrl( site.id ), blank: true },
					{ icon: 'copy', label: __( 'Make a copy', 'mantrabrain-starter-sites' ), run: copy },
					{ icon: 'file-down', label: __( 'Save as a file', 'mantrabrain-starter-sites' ), run: () => setFile( true ) },
					{ icon: 'trash-2', label: __( 'Delete', 'mantrabrain-starter-sites' ), danger: true, run: () => setAsk( true ) },
				] } />
			</div>
			{ file && <SaveFileDialog id={ site.id } title={ site.title } onClose={ () => setFile( false ) } /> }
			{ ask && (
				<Confirm title={ sprintf( __( 'Delete "%s"?', 'mantrabrain-starter-sites' ), site.title ) } yes={ __( 'Delete', 'mantrabrain-starter-sites' ) } danger onClose={ () => setAsk( false ) } onYes={ async () => {
					update( await api( 'DELETE', '/sites/' + site.id ) );
					toast( __( 'Deleted.', 'mantrabrain-starter-sites' ) );
				} }>
					<p>{ site.live ? __( 'It goes away here in the studio. The pages it has launched stay on your site.', 'mantrabrain-starter-sites' ) : __( 'It was not launched, so nothing of it is left afterwards.', 'mantrabrain-starter-sites' ) }</p>
				</Confirm>
			) }
		</article>
	);
};

export const Ways = () => {
	const { ai } = useStore();
	const ways = [
		[ 'layout-template', __( 'Start with a design', 'mantrabrain-starter-sites' ), __( 'Choose your kind of business, write your name, and see your site at once.', 'mantrabrain-starter-sites' ), '#/new/design' ],
		boot.can.ai && [ 'sparkles', __( 'Let the AI write it', 'mantrabrain-starter-sites' ), ai.ready ? __( 'Describe your business. You get a plan first, and change what you like.', 'mantrabrain-starter-sites' ) : __( 'Describe your business and get pages with your own texts. Needs an AI provider.', 'mantrabrain-starter-sites' ), '#/new/ai' ],
		[ 'file-input', __( 'Bring your own pages', 'mantrabrain-starter-sites' ), boot.builders.length ? sprintf( /* translators: %s: names of page builders */ __( 'You have pages made with %s. Take them into the studio and keep their addresses.', 'mantrabrain-starter-sites' ), boot.builders.join( ', ' ) ) : __( 'Take pages from Elementor, Divi, Bricks, Beaver Builder or the block editor into the studio, and keep their addresses.', 'mantrabrain-starter-sites' ), '#/new/pages' ],
		boot.can.import && boot.theme.known && [ 'layout-grid', __( 'Import a theme demo', 'mantrabrain-starter-sites' ), sprintf( /* translators: %s: name of a theme */ __( 'Get the whole demo of %s, with all its content and settings.', 'mantrabrain-starter-sites' ), boot.theme.name ), '#/sites' ],
	].filter( Boolean );
	return <>
		<ul className="mantrio-ways">
			{ ways.map( ( [ icon, title, text, href ] ) => (
				<li key={ href }><a href={ href }>
					<i><Icon name={ icon } size={ 20 } /></i>
					<strong>{ title }</strong>
					<span>{ text }</span>
				</a></li>
			) ) }
		</ul>
		<OpenFile strip />
	</>;
};

/* A few designs of the plugin itself, to begin with at once. Nothing is asked from another server for them. */
const FirstDesigns = () => {
	const { partners } = useStore();
	const names = { ...typeNames, tours: __( 'Trips with booking', 'mantrabrain-starter-sites' ), academy: __( 'Online courses', 'mantrabrain-starter-sites' ) };
	// What this website already sells comes first.
	const ids = [ partners.trips?.active && 'tours', partners.courses?.active && 'academy', 'business', 'restaurant', 'store', 'portfolio' ].filter( Boolean ).slice( 0, 4 );
	return <Card className="is-bare" title={ __( 'Or take a design and make it yours', 'mantrabrain-starter-sites' ) } action={ <Button iconEnd="arrow-right" href="#/sites">{ __( 'All starter sites', 'mantrabrain-starter-sites' ) }</Button> }>
		<div className="mantrio-grid">{ ids.map( ( id ) => (
			<a key={ id } className="mantrio-card" href={ '#/new/design/' + encodeURIComponent( 'any:' + id ) }>
				<span className="mantrio-shot"><img src={ `${ boot.urls.assets }kits/${ id }.webp` } alt="" loading="lazy" /></span>
				<strong>{ names[ id ] }</strong>
			</a>
		) ) }</div>
	</Card>;
};

/* Why this and not another builder: things people can check themselves. */
const Why = () => (
	<Card className="is-bare" title={ __( 'What is different here', 'mantrabrain-starter-sites' ) }>
		<ul className="mantrio-why">{ [
			[ 'file-input', __( 'You can move in, and out', 'mantrabrain-starter-sites' ), __( 'Pages from Elementor, Divi, Bricks or Beaver Builder come along with one click. Their addresses stay, and you can undo it.', 'mantrabrain-starter-sites' ) ],
			[ 'layers', __( 'It stays yours', 'mantrabrain-starter-sites' ), __( 'Your pages are normal WordPress blocks. Without this plugin, their texts, photos, columns and colours stay; under Help you see what goes.', 'mantrabrain-starter-sites' ) ],
			[ 'rocket', __( 'Light for visitors', 'mantrabrain-starter-sites' ), __( 'Sections, forms and lists load no script of this plugin, so pages open fast on a phone, too.', 'mantrabrain-starter-sites' ) ],
			[ 'check', __( 'All of it is free', 'mantrabrain-starter-sites' ), __( 'Header and footer, forms, lists, announcements and own fonts. Nothing in this plugin is locked. Only some themes have a paid version.', 'mantrabrain-starter-sites' ) ],
			[ 'shopping-bag', __( 'It sells with you', 'mantrabrain-starter-sites' ), __( 'Products from Ambikly, trips from Yatra and courses from Sikshya stand in your design, with their real prices.', 'mantrabrain-starter-sites' ) ],
		].map( ( [ icon, title, text ] ) => <li key={ icon }><Icon name={ icon } size={ 20 } /><strong>{ title }</strong><span>{ text }</span></li> ) }</ul>
	</Card>
);

export const Home = () => {
	const { sites, history, ai, unread, agent, asks } = useStore();
	const [ last, ...others ] = sites;
	const latest = history.find( ( i ) => i.status === 'done' );
	return (
		<div className="mantrio-page">
			<div className="mantrio-page__head">
				<div>
					<h1>{ last ? __( 'Go on where you stopped', 'mantrabrain-starter-sites' ) : __( 'Let’s make your website', 'mantrabrain-starter-sites' ) }</h1>
					<p>{ last ? __( 'Nothing on your live site changes until you press Launch.', 'mantrabrain-starter-sites' ) : __( 'Three short steps, then you write directly on the page. Your live site stays as it is until you press Launch.', 'mantrabrain-starter-sites' ) }</p>
				</div>
				{ last && <Button icon="plus" href="#/new">{ __( 'New website', 'mantrabrain-starter-sites' ) }</Button> }
			</div>

			{ boot.renamed && <Notice>{ boot.renamed + ' ' + __( 'New is the studio, where you build whole websites with any theme. The demos of your theme are under Starter sites.', 'mantrabrain-starter-sites' ) }</Notice> }
			{ last ? ( <>
				<div className="mantrio-home">
					<SiteCard site={ last } large />
					<aside>
						<Card title={ __( 'Your site', 'mantrabrain-starter-sites' ) }><dl className="mantrio-facts">
							<div><dt>{ __( 'Theme', 'mantrabrain-starter-sites' ) }</dt><dd>{ boot.theme.name }</dd></div>
							<div><dt>{ __( 'AI', 'mantrabrain-starter-sites' ) }</dt><dd>{ ai.ready ? sprintf( /* translators: %d: number */ __( 'Ready, %d requests this month', 'mantrabrain-starter-sites' ), ai.usage.requests ) : boot.can.manage ? <a href="#/settings/ai">{ __( 'Set up a provider', 'mantrabrain-starter-sites' ) }</a> : __( 'Not set up', 'mantrabrain-starter-sites' ) }</dd></div>
							{ boot.can.manage && <div><dt>{ __( 'Claude, ChatGPT', 'mantrabrain-starter-sites' ) }</dt><dd><a href="#/connect">{ asks > 0 ? sprintf( /* translators: %d: number */ _n( '%d proposal waits for your yes', '%d proposals wait for your yes', asks, 'mantrabrain-starter-sites' ), asks ) : agent ? __( 'May build here', 'mantrabrain-starter-sites' ) : __( 'Let them build here', 'mantrabrain-starter-sites' ) }</a></dd></div> }
							{ unread > 0 && <div><dt>{ __( 'Messages', 'mantrabrain-starter-sites' ) }</dt><dd><a href="#/messages">{ sprintf( /* translators: %d: number */ __( '%d not read yet', 'mantrabrain-starter-sites' ), unread ) }</a></dd></div> }
							{ latest && <div><dt>{ __( 'Last change', 'mantrabrain-starter-sites' ) }</dt><dd><a href="#/history" className="mantrio-under">{ latest.title }</a>, { ago( latest.started ) }</dd></div> }
						</dl></Card>
						{ others.length > 0 && <Card title={ __( 'Other websites', 'mantrabrain-starter-sites' ) } action={ others.length > 4 && <a href="#/websites">{ __( 'All', 'mantrabrain-starter-sites' ) }</a> }>
							<ul className="mantrio-list">
								{ others.slice( 0, 4 ).map( ( s ) => <li key={ s.id }><a href={ '#/studio/' + s.id }><i style={ { background: s.colors[ 0 ] } } />{ s.title }</a><span>{ ago( s.updated ) }</span></li> ) }
							</ul>
						</Card> }
					</aside>
				</div>
				<Card className="is-bare" title={ __( 'Start another one', 'mantrabrain-starter-sites' ) }><Ways /></Card>
			</> ) : <><Ways /><FirstDesigns /><Why /></> }
		</div>
	);
};

export const Websites = () => {
	const { sites } = useStore();
	return (
		<div className="mantrio-page">
			<div className="mantrio-page__head">
				<div><h1>{ __( 'My websites', 'mantrabrain-starter-sites' ) }</h1><p>{ __( 'Everything you work on in the studio. You can keep several versions and launch the one you like.', 'mantrabrain-starter-sites' ) }</p></div>
				<div className="mantrio-row"><OpenFile /><Button kind="primary" icon="plus" href="#/new">{ __( 'New website', 'mantrabrain-starter-sites' ) }</Button></div>
			</div>
			{ sites.length ? <div className="mantrio-sites">{ sites.map( ( s ) => <SiteCard key={ s.id } site={ s } /> ) }<a className="mantrio-sites__new" href="#/new"><Icon name="plus" size={ 22 } />{ __( 'New website', 'mantrabrain-starter-sites' ) }</a></div> : (
				<Empty icon="globe" title={ __( 'No website yet', 'mantrabrain-starter-sites' ) } action={ <Button kind="primary" href="#/new">{ __( 'Make the first one', 'mantrabrain-starter-sites' ) }</Button> }>
					{ __( 'It takes three steps: the kind of business, your name, and a look.', 'mantrabrain-starter-sites' ) }
				</Empty>
			) }
		</div>
	);
};

const states = {
	running: [ 'info', __( 'Running', 'mantrabrain-starter-sites' ) ],
	done: [ 'good', __( 'Done', 'mantrabrain-starter-sites' ) ],
	failed: [ 'bad', __( 'Stopped with an error', 'mantrabrain-starter-sites' ) ],
	cancelled: [ 'plain', __( 'Stopped by you', 'mantrabrain-starter-sites' ) ],
	undone: [ 'plain', __( 'Undone', 'mantrabrain-starter-sites' ) ],
	replaced: [ 'plain', __( 'Replaced', 'mantrabrain-starter-sites' ) ],
};
const kinds = { import: __( 'Theme demo', 'mantrabrain-starter-sites' ), kit: __( 'Launch', 'mantrabrain-starter-sites' ), ai: __( 'Launch, written with AI', 'mantrabrain-starter-sites' ) };
export const countNames = {
	page: __( 'Pages', 'mantrabrain-starter-sites' ),
	post: __( 'Posts', 'mantrabrain-starter-sites' ),
	trip: __( 'Trips', 'mantrabrain-starter-sites' ),
	product: __( 'Products', 'mantrabrain-starter-sites' ),
	attachment: __( 'Photos', 'mantrabrain-starter-sites' ),
	nav_menu_item: __( 'Menu entries', 'mantrabrain-starter-sites' ),
	widgets: __( 'Widgets', 'mantrabrain-starter-sites' ),
	updated: __( 'Updated pages', 'mantrabrain-starter-sites' ),
	back: __( 'Pages as they were before', 'mantrabrain-starter-sites' ),
	removed: __( 'Removed', 'mantrabrain-starter-sites' ),
	shared: __( 'Photos that stay, because they are still in use', 'mantrabrain-starter-sites' ),
	kept: __( 'Kept, because you changed them', 'mantrabrain-starter-sites' ),
	terms: __( 'Categories and tags', 'mantrabrain-starter-sites' ),
	term: __( 'Categories and tags', 'mantrabrain-starter-sites' ),
	menus: __( 'Menus', 'mantrabrain-starter-sites' ),
	wpcf7_contact_form: __( 'Forms', 'mantrabrain-starter-sites' ),
	other: __( 'Other content', 'mantrabrain-starter-sites' ),
	existing: __( 'Already there', 'mantrabrain-starter-sites' ),
	failed: __( 'Images that could not be loaded', 'mantrabrain-starter-sites' ),
};
export const Counts = ( { counts } ) => {
	const named = {};
	Object.entries( counts || {} ).forEach( ( [ k, n ] ) => {
		// The types of other plugins have names only for computers.
		const key = countNames[ k ] ? k : 'other';
		n > 0 && ( named[ key ] = ( named[ key ] || 0 ) + n );
	} );
	const list = Object.entries( named );
	// What was made comes first, what was not made last.
	const last = ( [ k ] ) => [ 'existing', 'failed' ].indexOf( k );
	list.sort( ( a, b ) => last( a ) - last( b ) );
	return list.length ? <ul className="mantrio-counts">{ list.map( ( [ k, n ] ) => <li key={ k } className={ k === 'failed' ? 'is-bad' : undefined }>{ countNames[ k ] } <strong>{ n }</strong></li> ) }</ul> : null;
};

/* A few lines stand open. A long list is folded, so that it does not bury the pages. */
const LogLines = ( { log } ) => {
	const lines = log.map( ( [ type, text ], i ) => <p key={ i } className={ 'mantrio-log__line is-' + type }>{ text }</p> );
	return lines.length > 3 ? <details className="mantrio-more"><summary>{ sprintf( /* translators: %d: number */ __( 'Good to know (%d)', 'mantrabrain-starter-sites' ), lines.length ) }</summary><div className="mantrio-log__lines">{ lines }</div></details> : lines;
};

export const History = () => {
	const { history } = useStore();
	const [ open, setOpen ] = useState( '' );
	const [ ask, setAsk ] = useState( null );
	const forget = async ( id ) => {
		update( await api( 'DELETE', '/history', { id } ) );
	};
	return (
		<div className="mantrio-page">
			<div className="mantrio-page__head">
				<div><h1>{ __( 'History', 'mantrabrain-starter-sites' ) }</h1><p>{ __( 'Every import and every launch, with what it made. You can undo them. What you changed yourself afterwards stays.', 'mantrabrain-starter-sites' ) }</p></div>
				{ history.length > 0 && boot.can.import && <Button onClick={ () => setAsk( { all: true } ) }>{ __( 'Clear the list', 'mantrabrain-starter-sites' ) }</Button> }
			</div>
			{ ! history.length && <Empty icon="history" title={ __( 'Nothing has happened yet', 'mantrabrain-starter-sites' ) }>{ __( 'When you import a demo or launch a website, you see it here and can undo it.', 'mantrabrain-starter-sites' ) }</Empty> }
			{ history.length > 0 && <ul className="mantrio-log">
				{ history.map( ( item ) => {
					const [ kind, state ] = states[ item.status ] || states.done;
					const is = open === item.id;
					return (
						<li key={ item.id }>
							<div className="mantrio-log__row">
								<button type="button" aria-expanded={ is } onClick={ () => setOpen( is ? '' : item.id ) }>
									<Icon name={ is ? 'chevron-down' : 'chevron-right' } />
									<span><strong>{ item.title }</strong><small>{ item.old ? __( 'Imported with an earlier version of this plugin', 'mantrabrain-starter-sites' ) : <>{ kinds[ item.type ] || item.type }, { ago( item.started ) }{ item.user && ', ' + item.user }{ item.counts && item.counts.updated > 0 && ', ' + sprintf( _n( '%d page updated', '%d pages updated', item.counts.updated, 'mantrabrain-starter-sites' ), item.counts.updated ) }</> }</small></span>
								</button>
								<Badge kind={ kind }>{ state }</Badge>
								{ item.undo && item.status !== 'running' && <Button small icon="undo-2" onClick={ () => setAsk( item ) }>{ __( 'Undo', 'mantrabrain-starter-sites' ) }</Button> }
							</div>
							{ is && (
								<div className="mantrio-log__more">
									<Counts counts={ item.counts } />
									{ item.pages.length > 0 && <ul className="mantrio-list">{ item.pages.map( ( p ) => <li key={ p.edit }><a href={ p.url } target="_blank" rel="noreferrer">{ p.title }</a><a href={ p.edit }>{ __( 'Edit', 'mantrabrain-starter-sites' ) }</a></li> ) }</ul> }
									<LogLines log={ item.log } />
									{ ! item.log.length && ! item.pages.length && ! Object.keys( item.counts ).length && <p>{ __( 'There is nothing more to tell about this entry.', 'mantrabrain-starter-sites' ) }</p> }
									{ boot.can.import && <Button small kind="ghost" icon="trash-2" onClick={ () => item.undo ? setAsk( { drop: item } ) : forget( item.id ).catch( ( e ) => toast( e.message, { kind: 'error' } ) ) }>{ __( 'Remove from the list', 'mantrabrain-starter-sites' ) }</Button> }
								</div>
							) }
						</li>
					);
				} ) }
			</ul> }
			{ ask && ( ask.drop ? (
				<Confirm title={ sprintf( /* translators: %s: name of an import or a launch */ __( 'Remove "%s" from the list?', 'mantrabrain-starter-sites' ), ask.drop.title ) } yes={ __( 'Remove', 'mantrabrain-starter-sites' ) } danger onClose={ () => setAsk( null ) } onYes={ () => forget( ask.drop.id ) }>
					<p>{ __( 'Its content stays on your site, but you cannot undo it any more.', 'mantrabrain-starter-sites' ) }</p>
				</Confirm>
			) : ask.all ? (
				<Confirm title={ __( 'Clear the list?', 'mantrabrain-starter-sites' ) } yes={ __( 'Clear', 'mantrabrain-starter-sites' ) } danger onClose={ () => setAsk( null ) } onYes={ () => forget( '' ) }>
					<p>{ __( 'All content stays on your site. But you cannot undo these imports and launches here any more.', 'mantrabrain-starter-sites' ) }</p>
				</Confirm>
			) : <UndoDialog item={ ask } onClose={ () => setAsk( null ) } /> ) }
		</div>
	);
};

const titles = ( list ) => list.slice( 0, 4 ).map( ( t ) => `“${ t || __( '(no title)', 'mantrabrain-starter-sites' ) }”` ).join( ', ' ) + ( list.length > 4 ? ' ' + sprintf( /* translators: %d: number */ __( 'and %d more', 'mantrabrain-starter-sites' ), list.length - 4 ) : '' );
/* What an undo removes, and what it leaves alone, in words. */
export const goneOf = ( look ) => Object.entries( look.gone ).filter( ( [ , n ] ) => n ).map( ( [ k, n ] ) => `${ countNames[ k ] || look.names[ k ] || __( 'Other content', 'mantrabrain-starter-sites' ) }: ${ n }` );
export const stayOf = ( look ) => [ ...( look.stay.length ? [ titles( look.stay ) ] : [] ), ...look.own ];

/* Says what goes and what stays before anything happens. */
export const UndoDialog = ( { item, onClose } ) => {
	const [ look, setLook ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ theme, setTheme ] = useState( true );
	const isLaunch = [ 'kit', 'ai' ].includes( item.type );
	useEffect( () => {
		api( 'GET', '/undo?record=' + encodeURIComponent( item.id ) ).then( setLook, ( e ) => setError( e.message ) );
	}, [ item.id ] );
	const activate = async () => {
		setBusy( true );
		setError( '' );
		try {
			await api( 'POST', '/theme', { slug: look.theme.slug, undo: true } );
			window.location.hash = '#/history';
			window.location.reload();
		} catch ( e ) {
			setError( e.message );
			setBusy( false );
		}
	};
	const gone = look ? goneOf( look ) : [];
	const stay = look ? stayOf( look ) : [];
	return (
		<Confirm title={ sprintf( isLaunch ? /* translators: %s: name of a website */ __( 'Undo the launch of "%s"?', 'mantrabrain-starter-sites' ) : __( 'Undo "%s"?', 'mantrabrain-starter-sites' ), item.title ) } yes={ __( 'Undo', 'mantrabrain-starter-sites' ) } danger disabled={ ! look || !! look.theme } onClose={ onClose } onYes={ () => undoRecord( item.id, !! look.before && theme ) }>
			{ ! look && ! error && <p><Spinner /> { __( 'Looking at what would change', 'mantrabrain-starter-sites' ) }</p> }
			{ error && <Notice kind="error">{ error }</Notice> }
			{ look && look.theme && <Notice kind="warning" action={ boot.can.import && <Button small busy={ busy } onClick={ activate }>{ sprintf( /* translators: %s: name of a theme */ __( 'Activate %s', 'mantrabrain-starter-sites' ), look.theme.name ) }</Button> }>{ sprintf( /* translators: %s: name of a theme */ __( 'The earlier setup belongs to the theme %s. Activate it first. You can change back to the present theme afterwards.', 'mantrabrain-starter-sites' ), look.theme.name ) }</Notice> }
			{ look && <ul className="mantrio-will">
				{ gone.length > 0 && <li><Icon name="trash-2" /><span><strong>{ __( 'Is removed:', 'mantrabrain-starter-sites' ) }</strong> { gone.join( ', ' ) }</span></li> }
				{ look.back.length > 0 && <li><Icon name="undo-2" /><span><strong>{ __( 'Goes back to what it was:', 'mantrabrain-starter-sites' ) }</strong> { titles( look.back ) }</span></li> }
				{ look.setup && <li><Icon name="undo-2" /><span><strong>{ __( 'Goes back to what it was:', 'mantrabrain-starter-sites' ) }</strong> { __( 'menus, front page and design', 'mantrabrain-starter-sites' ) }</span></li> }
				{ look.later > 0 && <li><Icon name="history" /><span>{ sprintf( _n( '%d page stays, because a later launch has changed it. Undo that one to go back further.', '%d pages stay, because a later launch has changed them. Undo that one to go back further.', look.later, 'mantrabrain-starter-sites' ), look.later ) }</span></li> }
				{ look.shared > 0 && <li><Icon name="image" /><span>{ sprintf( /* translators: %d: number */ _n( '%d photo stays, because something else on your site shows it.', '%d photos stay, because something else on your site shows them.', look.shared, 'mantrabrain-starter-sites' ), look.shared ) }</span></li> }
				{ stay.length > 0 && <li><Icon name="shield-check" /><span><strong>{ __( 'Stays, because you changed it:', 'mantrabrain-starter-sites' ) }</strong> { stay.join( ', ' ) }</span></li> }
				{ isLaunch && <li><Icon name="shield-check" />{ __( 'Your work in the studio stays. You can launch it again.', 'mantrabrain-starter-sites' ) }</li> }
			</ul> }
			{ look && look.before && <Toggle label={ sprintf( /* translators: %s: name of a theme */ __( 'Go back to the theme %s, too', 'mantrabrain-starter-sites' ), look.before.name ) } help={ __( 'Your site used it before you installed the theme of this demo.', 'mantrabrain-starter-sites' ) } checked={ theme } onChange={ setTheme } /> }
		</Confirm>
	);
};

export const Help = () => {
	const topics = [
		[ __( 'How do I change a text?', 'mantrabrain-starter-sites' ), __( 'Open the website in the studio and click the text. Write, then click somewhere else. Press Save when you are done.', 'mantrabrain-starter-sites' ) ],
		[ __( 'What are the facts?', 'mantrabrain-starter-sites' ), __( 'Name, phone, email, address and opening hours. You write them once. When you change one, it changes in every place on every page.', 'mantrabrain-starter-sites' ) ],
		[ __( 'Can visitors see what I am doing?', 'mantrabrain-starter-sites' ), __( 'No. Visitors see it only after you press Launch and choose to publish.', 'mantrabrain-starter-sites' ) ],
		[ __( 'What happens when I launch?', 'mantrabrain-starter-sites' ), __( 'The studio saves how your site is set up now, then makes the pages, the menu and the front page. Under History you can undo it.', 'mantrabrain-starter-sites' ) ],
		[ __( 'What exactly does Undo do?', 'mantrabrain-starter-sites' ), __( 'It shows you a list first: what goes, what becomes as it was before, and what stays. Pages, widgets, menus and settings you changed yourself after the launch stay. You can undo launches in any order.', 'mantrabrain-starter-sites' ) ],
		[ __( 'Can I bring pages I made with another builder?', 'mantrabrain-starter-sites' ), __( 'Yes. Choose "Bring your own pages" under New website. The studio reads pages of Elementor, Beaver Builder, Divi, Bricks, WPBakery and the block editor and makes a draft of them. At the launch they can take the place of the old pages, at the same addresses. An undo brings the old ones back.', 'mantrabrain-starter-sites' ) ],
		[ __( 'Can I still use the block editor?', 'mantrabrain-starter-sites' ), __( 'Yes. Every page is made of normal WordPress blocks. If you change a page there, the studio notices and does not overwrite it without asking.', 'mantrabrain-starter-sites' ) ],
		[ __( 'Can I take a website to another site?', 'mantrabrain-starter-sites' ), __( 'Yes. Under My websites, open the menu of the website and choose "Save as a file". On the other site, install Mantrio and choose "Open a file" there. It becomes a new website in the studio.', 'mantrabrain-starter-sites' ) ],
		[ __( 'What if I remove this plugin?', 'mantrabrain-starter-sites' ), __( 'Your pages stay, with their texts, photos, colours and layout. What the plugin draws at the moment of the visit goes: the header and footer of the studio, its menu, forms, live lists, icons and the announcement. The header, footer and page titles of your theme appear again. Launch without the header and footer of the studio if you plan to leave.', 'mantrabrain-starter-sites' ) ],
		[ __( 'What does the AI know about me?', 'mantrabrain-starter-sites' ), __( 'Only what you write for it and the texts of the website you work on. They go to the provider chosen in the settings, and only when you press an AI button.', 'mantrabrain-starter-sites' ) ],
	];
	const keys = [ [ 'Ctrl / ⌘ + Z', __( 'Undo', 'mantrabrain-starter-sites' ) ], [ 'Ctrl / ⌘ + Shift + Z', __( 'Redo', 'mantrabrain-starter-sites' ) ], [ 'Esc', __( 'Leave a text, then the section', 'mantrabrain-starter-sites' ) ], [ 'Alt + ↑ / ↓', __( 'Move the section', 'mantrabrain-starter-sites' ) ], [ 'Ctrl / ⌘ + K', __( 'Search pages, sections, settings', 'mantrabrain-starter-sites' ) ], [ '?', __( 'All keys, in the studio', 'mantrabrain-starter-sites' ) ] ];
	return (
		<div className="mantrio-page">
			<div className="mantrio-page__head">
				<div><h1>{ __( 'Help', 'mantrabrain-starter-sites' ) }</h1><p>{ __( 'Short answers to what people ask first.', 'mantrabrain-starter-sites' ) }</p></div>
				<Button href={ boot.urls.help } icon="circle-help" target="_blank" rel="noreferrer">{ __( 'Ask in the support forum', 'mantrabrain-starter-sites' ) }</Button>
			</div>
			<Card title={ __( 'Questions', 'mantrabrain-starter-sites' ) }><dl className="mantrio-help">{ topics.map( ( [ q, a ] ) => <div key={ q }><dt>{ q }</dt><dd>{ a }</dd></div> ) }</dl></Card>
			<Card title={ __( 'Keys in the studio', 'mantrabrain-starter-sites' ) }><dl className="mantrio-keytable">{ keys.map( ( [ k, t ] ) => <div key={ k }><dt><kbd>{ k }</kbd></dt><dd>{ t }</dd></div> ) }</dl></Card>
		</div>
	);
};

export { typeNames, go };
