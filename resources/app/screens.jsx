/* Home, my websites, history, help. */
import { useState, useEffect } from '@wordpress/element';
import { __, _n, sprintf, boot, api, update, useStore, go, previewUrl, ago, typeNames } from './core.js';
import { Button, Icon, Badge, Empty, Confirm, Menu, Mini, Notice, Spinner, toast, Card } from './ui.jsx';
import { undoRecord } from './job.jsx';

const SiteCard = ( { site, large } ) => {
	const [ ask, setAsk ] = useState( false );
	const copy = async () => {
		try {
			update( await api( 'POST', `/sites/${ site.id }/copy` ) );
			toast( __( 'Copy made.', 'blocklify-ai' ) );
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
		}
	};
	return (
		<article className={ 'bk-site' + ( large ? ' is-large' : '' ) }>
			<a className="bk-site__view" href={ '#/studio/' + site.id } aria-label={ sprintf( __( 'Open %s in the studio', 'blocklify-ai' ), site.title ) }>
				<Mini src={ previewUrl( site.id ) } title={ site.title } />
			</a>
			<div className="bk-site__text">
				<div>
					<h3><a href={ '#/studio/' + site.id }>{ site.title }</a><Badge kind={ site.public ? 'good' : 'plain' }>{ site.public ? __( 'Launched', 'blocklify-ai' ) : site.live ? __( 'Launched as drafts', 'blocklify-ai' ) : __( 'Not launched', 'blocklify-ai' ) }</Badge></h3>
					<p>{ sprintf( /* translators: 1: number of pages, 2: for example "2 hours ago" */ __( '%1$d pages, changed %2$s', 'blocklify-ai' ), site.pages, ago( site.updated ) ) }</p>
				</div>
				{ large && <Button kind="primary" href={ '#/studio/' + site.id }>{ __( 'Open in the studio', 'blocklify-ai' ) }</Button> }
				<Menu label={ sprintf( __( 'More for %s', 'blocklify-ai' ), site.title ) } items={ [
					! large && { icon: 'pencil', label: __( 'Open in the studio', 'blocklify-ai' ), href: '#/studio/' + site.id },
					{ icon: 'eye', label: __( 'Preview in a new tab', 'blocklify-ai' ), href: previewUrl( site.id ), blank: true },
					{ icon: 'copy', label: __( 'Make a copy', 'blocklify-ai' ), run: copy },
					{ icon: 'trash-2', label: __( 'Delete', 'blocklify-ai' ), danger: true, run: () => setAsk( true ) },
				] } />
			</div>
			{ ask && (
				<Confirm title={ sprintf( __( 'Delete "%s"?', 'blocklify-ai' ), site.title ) } yes={ __( 'Delete', 'blocklify-ai' ) } danger onClose={ () => setAsk( false ) } onYes={ async () => {
					update( await api( 'DELETE', '/sites/' + site.id ) );
					toast( __( 'Deleted.', 'blocklify-ai' ) );
				} }>
					<p>{ site.live ? __( 'It goes away here in the studio. The pages it has launched stay on your site.', 'blocklify-ai' ) : __( 'It was not launched, so nothing of it is left afterwards.', 'blocklify-ai' ) }</p>
				</Confirm>
			) }
		</article>
	);
};

export const Ways = () => {
	const { ai } = useStore();
	const ways = [
		[ 'layout-template', __( 'Start with a design', 'blocklify-ai' ), __( 'Choose your kind of business, write your name, and see your site at once.', 'blocklify-ai' ), '#/new/design' ],
		boot.can.ai && [ 'sparkles', __( 'Let the AI write it', 'blocklify-ai' ), ai.ready ? __( 'Describe your business. You get a plan first, and change what you like.', 'blocklify-ai' ) : __( 'Describe your business and get pages with your own texts. Needs an AI provider.', 'blocklify-ai' ), '#/new/ai' ],
		[ 'file-input', __( 'Bring your own pages', 'blocklify-ai' ), boot.builders.length ? sprintf( /* translators: %s: names of page builders */ __( 'You have pages made with %s. Take them into the studio and keep their addresses.', 'blocklify-ai' ), boot.builders.join( ', ' ) ) : __( 'Take pages from Elementor, Divi, Bricks, Beaver Builder or the block editor into the studio, and keep their addresses.', 'blocklify-ai' ), '#/new/pages' ],
		boot.can.import && boot.theme.known && [ 'layout-grid', __( 'Import a theme demo', 'blocklify-ai' ), sprintf( /* translators: %s: name of a theme */ __( 'Get the whole demo of %s, with all its content and settings.', 'blocklify-ai' ), boot.theme.name ), '#/sites' ],
	].filter( Boolean );
	return (
		<ul className="bk-ways">
			{ ways.map( ( [ icon, title, text, href ] ) => (
				<li key={ href }><a href={ href }>
					<i><Icon name={ icon } size={ 20 } /></i>
					<strong>{ title }</strong>
					<span>{ text }</span>
				</a></li>
			) ) }
		</ul>
	);
};

/* A few designs of the plugin itself, to begin with at once. Nothing is asked from another server for them. */
const FirstDesigns = () => {
	const { partners } = useStore();
	const names = { ...typeNames, tours: __( 'Trips with booking', 'blocklify-ai' ), academy: __( 'Online courses', 'blocklify-ai' ) };
	// What this website already sells comes first.
	const ids = [ partners.trips?.active && 'tours', partners.courses?.active && 'academy', 'business', 'restaurant', 'store', 'portfolio' ].filter( Boolean ).slice( 0, 4 );
	return <Card className="is-bare" title={ __( 'Or take a design and make it yours', 'blocklify-ai' ) } action={ <Button iconEnd="arrow-right" href="#/sites">{ __( 'All starter sites', 'blocklify-ai' ) }</Button> }>
		<div className="bk-grid">{ ids.map( ( id ) => (
			<a key={ id } className="bk-card" href={ '#/new/design/' + encodeURIComponent( 'any:' + id ) }>
				<span className="bk-shot"><img src={ `${ boot.urls.assets }kits/${ id }.webp` } alt="" loading="lazy" /></span>
				<strong>{ names[ id ] }</strong>
			</a>
		) ) }</div>
	</Card>;
};

/* Why this and not another builder: things people can check themselves. */
const Why = () => (
	<Card className="is-bare" title={ __( 'What is different here', 'blocklify-ai' ) }>
		<ul className="bk-why">{ [
			[ 'file-input', __( 'You can move in, and out', 'blocklify-ai' ), __( 'Pages from Elementor, Divi, Bricks or Beaver Builder come along with one click. Their addresses stay, and you can undo it.', 'blocklify-ai' ) ],
			[ 'layers', __( 'It stays yours', 'blocklify-ai' ), __( 'Your pages are normal WordPress blocks. They stay, texts, photos and all, even without this plugin.', 'blocklify-ai' ) ],
			[ 'rocket', __( 'Light for visitors', 'blocklify-ai' ), __( 'Sections, forms and lists load no script of this plugin, so pages open fast on a phone, too.', 'blocklify-ai' ) ],
			[ 'check', __( 'All of it is free', 'blocklify-ai' ), __( 'Header and footer, forms, lists, announcements and own fonts. There is no paid version with the rest.', 'blocklify-ai' ) ],
			[ 'shopping-bag', __( 'It sells with you', 'blocklify-ai' ), __( 'Products from Ambikly, trips from Yatra and courses from Sikshya stand in your design, with their real prices.', 'blocklify-ai' ) ],
		].map( ( [ icon, title, text ] ) => <li key={ icon }><Icon name={ icon } size={ 20 } /><strong>{ title }</strong><span>{ text }</span></li> ) }</ul>
	</Card>
);

export const Home = () => {
	const { sites, history, ai, unread } = useStore();
	const [ last, ...others ] = sites;
	return (
		<div className="bk-page">
			<div className="bk-page__head">
				<div>
					<h1>{ last ? __( 'Go on where you stopped', 'blocklify-ai' ) : __( 'Let’s make your website', 'blocklify-ai' ) }</h1>
					<p>{ last ? __( 'Nothing on your live site changes until you press Launch.', 'blocklify-ai' ) : __( 'Three short steps, then you write directly on the page. Your live site stays as it is until you press Launch.', 'blocklify-ai' ) }</p>
				</div>
				{ last && <Button icon="plus" href="#/new">{ __( 'New website', 'blocklify-ai' ) }</Button> }
			</div>

			{ boot.renamed && <Notice>{ boot.renamed + ' ' + __( 'New is the studio, where you build whole websites with any theme. The demos of your theme are under Starter sites.', 'blocklify-ai' ) }</Notice> }
			{ last ? ( <>
				<div className="bk-home">
					<SiteCard site={ last } large />
					<aside>
						<Card title={ __( 'Your site', 'blocklify-ai' ) }><dl className="bk-facts">
							<div><dt>{ __( 'Theme', 'blocklify-ai' ) }</dt><dd>{ boot.theme.name }</dd></div>
							<div><dt>{ __( 'AI', 'blocklify-ai' ) }</dt><dd>{ ai.ready ? sprintf( /* translators: %d: number */ __( 'Ready, %d requests this month', 'blocklify-ai' ), ai.usage.requests ) : boot.can.manage ? <a href="#/settings/ai">{ __( 'Set up a provider', 'blocklify-ai' ) }</a> : __( 'Not set up', 'blocklify-ai' ) }</dd></div>
							{ unread > 0 && <div><dt>{ __( 'Messages', 'blocklify-ai' ) }</dt><dd><a href="#/messages">{ sprintf( /* translators: %d: number */ __( '%d not read yet', 'blocklify-ai' ), unread ) }</a></dd></div> }
							{ history[ 0 ] && <div><dt>{ __( 'Last change', 'blocklify-ai' ) }</dt><dd><a href="#/history" className="bk-under">{ history[ 0 ].title }</a>, { ago( history[ 0 ].started ) }</dd></div> }
						</dl></Card>
						{ others.length > 0 && <Card title={ __( 'Other websites', 'blocklify-ai' ) } action={ others.length > 4 && <a href="#/websites">{ __( 'All', 'blocklify-ai' ) }</a> }>
							<ul className="bk-list">
								{ others.slice( 0, 4 ).map( ( s ) => <li key={ s.id }><a href={ '#/studio/' + s.id }><i style={ { background: s.colors[ 0 ] } } />{ s.title }</a><span>{ ago( s.updated ) }</span></li> ) }
							</ul>
						</Card> }
					</aside>
				</div>
				<Card className="is-bare" title={ __( 'Start another one', 'blocklify-ai' ) }><Ways /></Card>
			</> ) : <><Ways /><FirstDesigns /><Why /></> }
		</div>
	);
};

export const Websites = () => {
	const { sites } = useStore();
	return (
		<div className="bk-page">
			<div className="bk-page__head">
				<div><h1>{ __( 'My websites', 'blocklify-ai' ) }</h1><p>{ __( 'Everything you work on in the studio. You can keep several versions and launch the one you like.', 'blocklify-ai' ) }</p></div>
				<Button kind="primary" icon="plus" href="#/new">{ __( 'New website', 'blocklify-ai' ) }</Button>
			</div>
			{ sites.length ? <div className="bk-sites">{ sites.map( ( s ) => <SiteCard key={ s.id } site={ s } /> ) }<a className="bk-sites__new" href="#/new"><Icon name="plus" size={ 22 } />{ __( 'New website', 'blocklify-ai' ) }</a></div> : (
				<Empty icon="globe" title={ __( 'No website yet', 'blocklify-ai' ) } action={ <Button kind="primary" href="#/new">{ __( 'Make the first one', 'blocklify-ai' ) }</Button> }>
					{ __( 'It takes three steps: the kind of business, your name, and a look.', 'blocklify-ai' ) }
				</Empty>
			) }
		</div>
	);
};

const states = {
	running: [ 'info', __( 'Running', 'blocklify-ai' ) ],
	done: [ 'good', __( 'Done', 'blocklify-ai' ) ],
	failed: [ 'bad', __( 'Stopped with an error', 'blocklify-ai' ) ],
	cancelled: [ 'plain', __( 'Stopped by you', 'blocklify-ai' ) ],
	undone: [ 'plain', __( 'Undone', 'blocklify-ai' ) ],
	replaced: [ 'plain', __( 'Replaced', 'blocklify-ai' ) ],
};
const kinds = { import: __( 'Theme demo', 'blocklify-ai' ), kit: __( 'Launch', 'blocklify-ai' ), ai: __( 'Launch, written with AI', 'blocklify-ai' ) };
export const countNames = {
	page: __( 'Pages', 'blocklify-ai' ),
	post: __( 'Posts', 'blocklify-ai' ),
	trip: __( 'Trips', 'blocklify-ai' ),
	product: __( 'Products', 'blocklify-ai' ),
	attachment: __( 'Photos', 'blocklify-ai' ),
	nav_menu_item: __( 'Menu entries', 'blocklify-ai' ),
	widgets: __( 'Widgets', 'blocklify-ai' ),
	updated: __( 'Updated pages', 'blocklify-ai' ),
	back: __( 'Pages as they were before', 'blocklify-ai' ),
	removed: __( 'Removed', 'blocklify-ai' ),
	kept: __( 'Kept, because you changed them', 'blocklify-ai' ),
	terms: __( 'Categories and tags', 'blocklify-ai' ),
	term: __( 'Categories and tags', 'blocklify-ai' ),
	menus: __( 'Menus', 'blocklify-ai' ),
	existing: __( 'Already there', 'blocklify-ai' ),
	failed: __( 'Images that could not be loaded', 'blocklify-ai' ),
};
export const Counts = ( { counts } ) => {
	const list = Object.entries( counts || {} ).filter( ( [ , n ] ) => n > 0 );
	// What was made comes first, what was not made last.
	const last = ( [ k ] ) => [ 'existing', 'failed' ].indexOf( k );
	list.sort( ( a, b ) => last( a ) - last( b ) );
	return list.length ? <ul className="bk-counts">{ list.map( ( [ k, n ] ) => <li key={ k } className={ k === 'failed' ? 'is-bad' : undefined }><strong>{ n }</strong> { countNames[ k ] || k }</li> ) }</ul> : null;
};

/* A few lines stand open. A long list is folded, so that it does not bury the pages. */
const LogLines = ( { log } ) => {
	const lines = log.map( ( [ type, text ], i ) => <p key={ i } className={ 'bk-log__line is-' + type }>{ text }</p> );
	return lines.length > 3 ? <details className="bk-more"><summary>{ sprintf( /* translators: %d: number */ __( 'Good to know (%d)', 'blocklify-ai' ), lines.length ) }</summary><div className="bk-log__lines">{ lines }</div></details> : lines;
};

export const History = () => {
	const { history } = useStore();
	const [ open, setOpen ] = useState( '' );
	const [ ask, setAsk ] = useState( null );
	const forget = async ( id ) => {
		update( await api( 'DELETE', '/history', { id } ) );
	};
	return (
		<div className="bk-page">
			<div className="bk-page__head">
				<div><h1>{ __( 'History', 'blocklify-ai' ) }</h1><p>{ __( 'Every import and every launch, with what it made. You can undo them. What you changed yourself afterwards stays.', 'blocklify-ai' ) }</p></div>
				{ history.length > 0 && boot.can.import && <Button onClick={ () => setAsk( { all: true } ) }>{ __( 'Clear the list', 'blocklify-ai' ) }</Button> }
			</div>
			{ ! history.length && <Empty icon="history" title={ __( 'Nothing has happened yet', 'blocklify-ai' ) }>{ __( 'When you import a demo or launch a website, you see it here and can undo it.', 'blocklify-ai' ) }</Empty> }
			{ history.length > 0 && <ul className="bk-log">
				{ history.map( ( item ) => {
					const [ kind, state ] = states[ item.status ] || states.done;
					const is = open === item.id;
					return (
						<li key={ item.id }>
							<div className="bk-log__row">
								<button type="button" aria-expanded={ is } onClick={ () => setOpen( is ? '' : item.id ) }>
									<Icon name={ is ? 'chevron-down' : 'chevron-right' } />
									<span><strong>{ item.title }</strong><small>{ item.old ? __( 'Imported with an earlier version of this plugin', 'blocklify-ai' ) : <>{ kinds[ item.type ] || item.type }, { ago( item.started ) }{ item.user && ', ' + item.user }{ item.counts && item.counts.updated > 0 && ', ' + sprintf( _n( '%d page updated', '%d pages updated', item.counts.updated, 'blocklify-ai' ), item.counts.updated ) }</> }</small></span>
								</button>
								<Badge kind={ kind }>{ state }</Badge>
								{ item.undo && item.status !== 'running' && <Button small icon="undo-2" onClick={ () => setAsk( item ) }>{ __( 'Undo', 'blocklify-ai' ) }</Button> }
							</div>
							{ is && (
								<div className="bk-log__more">
									<Counts counts={ item.counts } />
									{ item.pages.length > 0 && <ul className="bk-list">{ item.pages.map( ( p ) => <li key={ p.edit }><a href={ p.url } target="_blank" rel="noreferrer">{ p.title }</a><a href={ p.edit }>{ __( 'Edit', 'blocklify-ai' ) }</a></li> ) }</ul> }
									<LogLines log={ item.log } />
									{ ! item.log.length && ! item.pages.length && ! Object.keys( item.counts ).length && <p>{ __( 'There is nothing more to tell about this entry.', 'blocklify-ai' ) }</p> }
									{ boot.can.import && <Button small kind="ghost" icon="trash-2" onClick={ () => item.undo ? setAsk( { drop: item } ) : forget( item.id ).catch( ( e ) => toast( e.message, { kind: 'error' } ) ) }>{ __( 'Remove from the list', 'blocklify-ai' ) }</Button> }
								</div>
							) }
						</li>
					);
				} ) }
			</ul> }
			{ ask && ( ask.drop ? (
				<Confirm title={ sprintf( /* translators: %s: name of an import or a launch */ __( 'Remove "%s" from the list?', 'blocklify-ai' ), ask.drop.title ) } yes={ __( 'Remove', 'blocklify-ai' ) } danger onClose={ () => setAsk( null ) } onYes={ () => forget( ask.drop.id ) }>
					<p>{ __( 'Its content stays on your site, but you cannot undo it any more.', 'blocklify-ai' ) }</p>
				</Confirm>
			) : ask.all ? (
				<Confirm title={ __( 'Clear the list?', 'blocklify-ai' ) } yes={ __( 'Clear', 'blocklify-ai' ) } danger onClose={ () => setAsk( null ) } onYes={ () => forget( '' ) }>
					<p>{ __( 'All content stays on your site. But you cannot undo these imports and launches here any more.', 'blocklify-ai' ) }</p>
				</Confirm>
			) : <UndoDialog item={ ask } onClose={ () => setAsk( null ) } /> ) }
		</div>
	);
};

const titles = ( list ) => list.slice( 0, 4 ).map( ( t ) => `“${ t || __( '(no title)', 'blocklify-ai' ) }”` ).join( ', ' ) + ( list.length > 4 ? ' ' + sprintf( /* translators: %d: number */ __( 'and %d more', 'blocklify-ai' ), list.length - 4 ) : '' );
/* What an undo removes, and what it leaves alone, in words. */
export const goneOf = ( look ) => Object.entries( look.gone ).filter( ( [ , n ] ) => n ).map( ( [ k, n ] ) => `${ countNames[ k ] || look.names[ k ] || __( 'Other content', 'blocklify-ai' ) }: ${ n }` );
export const stayOf = ( look ) => [ ...( look.stay.length ? [ titles( look.stay ) ] : [] ), ...look.own ];

/* Says what goes and what stays before anything happens. */
export const UndoDialog = ( { item, onClose } ) => {
	const [ look, setLook ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const isLaunch = [ 'kit', 'ai' ].includes( item.type );
	useEffect( () => {
		api( 'GET', '/undo?record=' + encodeURIComponent( item.id ) ).then( setLook, ( e ) => setError( e.message ) );
	}, [ item.id ] );
	const activate = async () => {
		setBusy( true );
		setError( '' );
		try {
			await api( 'POST', '/theme', { slug: look.theme.slug } );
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
		<Confirm title={ sprintf( isLaunch ? /* translators: %s: name of a website */ __( 'Undo the launch of "%s"?', 'blocklify-ai' ) : __( 'Undo "%s"?', 'blocklify-ai' ), item.title ) } yes={ __( 'Undo', 'blocklify-ai' ) } danger disabled={ ! look || !! look.theme } onClose={ onClose } onYes={ () => undoRecord( item.id ) }>
			{ ! look && ! error && <p><Spinner /> { __( 'Looking at what would change', 'blocklify-ai' ) }</p> }
			{ error && <Notice kind="error">{ error }</Notice> }
			{ look && look.theme && <Notice kind="warning" action={ boot.can.import && <Button small busy={ busy } onClick={ activate }>{ sprintf( /* translators: %s: name of a theme */ __( 'Activate %s', 'blocklify-ai' ), look.theme.name ) }</Button> }>{ sprintf( /* translators: %s: name of a theme */ __( 'The earlier setup belongs to the theme %s. Activate it first. You can change back to the present theme afterwards.', 'blocklify-ai' ), look.theme.name ) }</Notice> }
			{ look && <ul className="bk-will">
				{ gone.length > 0 && <li><Icon name="trash-2" /><span><strong>{ __( 'Is removed:', 'blocklify-ai' ) }</strong> { gone.join( ', ' ) }</span></li> }
				{ look.back.length > 0 && <li><Icon name="undo-2" /><span><strong>{ __( 'Goes back to what it was:', 'blocklify-ai' ) }</strong> { titles( look.back ) }</span></li> }
				{ look.setup && <li><Icon name="undo-2" /><span><strong>{ __( 'Goes back to what it was:', 'blocklify-ai' ) }</strong> { __( 'menus, front page and design', 'blocklify-ai' ) }</span></li> }
				{ look.later > 0 && <li><Icon name="history" /><span>{ sprintf( _n( '%d page stays, because a later launch has changed it. Undo that one to go back further.', '%d pages stay, because a later launch has changed them. Undo that one to go back further.', look.later, 'blocklify-ai' ), look.later ) }</span></li> }
				{ stay.length > 0 && <li><Icon name="shield-check" /><span><strong>{ __( 'Stays, because you changed it:', 'blocklify-ai' ) }</strong> { stay.join( ', ' ) }</span></li> }
				{ isLaunch && <li><Icon name="shield-check" />{ __( 'Your work in the studio stays. You can launch it again.', 'blocklify-ai' ) }</li> }
			</ul> }
		</Confirm>
	);
};

export const Help = () => {
	const topics = [
		[ __( 'How do I change a text?', 'blocklify-ai' ), __( 'Open the website in the studio and click the text. Write, then click somewhere else. Press Save when you are done.', 'blocklify-ai' ) ],
		[ __( 'What are the facts?', 'blocklify-ai' ), __( 'Name, phone, email, address and opening hours. You write them once. When you change one, it changes in every place on every page.', 'blocklify-ai' ) ],
		[ __( 'Can visitors see what I am doing?', 'blocklify-ai' ), __( 'No. Visitors see it only after you press Launch and choose to publish.', 'blocklify-ai' ) ],
		[ __( 'What happens when I launch?', 'blocklify-ai' ), __( 'The studio saves how your site is set up now, then makes the pages, the menu and the front page. Under History you can undo it.', 'blocklify-ai' ) ],
		[ __( 'What exactly does Undo do?', 'blocklify-ai' ), __( 'It shows you a list first: what goes, what becomes as it was before, and what stays. Pages, widgets, menus and settings you changed yourself after the launch stay. You can undo launches in any order.', 'blocklify-ai' ) ],
		[ __( 'Can I bring pages I made with another builder?', 'blocklify-ai' ), __( 'Yes. Choose "Bring your own pages" under New website. The studio reads pages of Elementor, Beaver Builder, Divi, Bricks, WPBakery and the block editor and makes a draft of them. At the launch they can take the place of the old pages, at the same addresses. An undo brings the old ones back.', 'blocklify-ai' ) ],
		[ __( 'Can I still use the block editor?', 'blocklify-ai' ), __( 'Yes. Every page is made of normal WordPress blocks. If you change a page there, the studio notices and does not overwrite it without asking.', 'blocklify-ai' ) ],
		[ __( 'What if I remove this plugin?', 'blocklify-ai' ), __( 'Your pages stay, with their texts, photos, colours and layout. What the plugin draws at the moment of the visit goes: the header and footer of the studio, its menu, forms, live lists, icons and the announcement. The header, footer and page titles of your theme appear again. Launch without the header and footer of the studio if you plan to leave.', 'blocklify-ai' ) ],
		[ __( 'What does the AI know about me?', 'blocklify-ai' ), __( 'Only what you write for it and the texts of the website you work on. They go to the provider chosen in the settings, and only when you press an AI button.', 'blocklify-ai' ) ],
	];
	const keys = [ [ 'Ctrl / ⌘ + Z', __( 'Undo', 'blocklify-ai' ) ], [ 'Ctrl / ⌘ + Shift + Z', __( 'Redo', 'blocklify-ai' ) ], [ 'Esc', __( 'Leave a text, then the section', 'blocklify-ai' ) ], [ 'Alt + ↑ / ↓', __( 'Move the section', 'blocklify-ai' ) ], [ 'Ctrl / ⌘ + K', __( 'Search pages, sections, settings', 'blocklify-ai' ) ], [ '?', __( 'All keys, in the studio', 'blocklify-ai' ) ] ];
	return (
		<div className="bk-page">
			<div className="bk-page__head">
				<div><h1>{ __( 'Help', 'blocklify-ai' ) }</h1><p>{ __( 'Short answers to what people ask first.', 'blocklify-ai' ) }</p></div>
				<Button href={ boot.urls.help } icon="circle-help" target="_blank" rel="noreferrer">{ __( 'Ask in the support forum', 'blocklify-ai' ) }</Button>
			</div>
			<Card title={ __( 'Questions', 'blocklify-ai' ) }><dl className="bk-help">{ topics.map( ( [ q, a ] ) => <div key={ q }><dt>{ q }</dt><dd>{ a }</dd></div> ) }</dl></Card>
			<Card title={ __( 'Keys in the studio', 'blocklify-ai' ) }><dl className="bk-keytable">{ keys.map( ( [ k, t ] ) => <div key={ k }><dt><kbd>{ k }</kbd></dt><dd>{ t }</dd></div> ) }</dl></Card>
		</div>
	);
};

export { typeNames, go };
