/* Brings pages from another builder, or from the block editor, into the studio. The pages on the site are only read. */
import { useState, useMemo, useEffect, useRef } from '@wordpress/element';
import { __, _n, sprintf, boot, api, go, refresh, previewUrl } from './core.js';
import { Button, Icon, Notice, Spinner, Badge, Choice, Text, Empty } from './ui.jsx';

/* The page as it is and as it will be, in the same frame, so that a difference shows at once. */
const Compare = ( { site, page } ) => {
	const box = useRef();
	const frame = useRef();
	const [ side, setSide ] = useState( 'new' );
	const [ scale, setScale ] = useState( 0.5 );
	const [ ready, setReady ] = useState( '' );
	const src = side === 'new' ? previewUrl( site, page.id ) : page.url;
	useEffect( () => {
		const size = new ResizeObserver( () => box.current && setScale( Math.min( 1, box.current.offsetWidth / 1280 ) ) );
		size.observe( box.current );
		return () => size.disconnect();
	}, [] );
	return (
		<div className="mantrio-compare">
			<Choice label={ __( 'Compare', 'mantrabrain-starter-sites' ) } hideLabel value={ side } onChange={ setSide } options={ [ [ 'new', __( 'In the studio', 'mantrabrain-starter-sites' ) ], [ 'old', __( 'On your site now', 'mantrabrain-starter-sites' ) ] ] } />
			<div className="mantrio-live" ref={ box } aria-busy={ ready !== src }>
				<iframe key={ src } ref={ frame } src={ src } title={ page.title } tabIndex="-1" style={ { transform: `scale(${ scale })`, height: 100 / scale + '%' } } onLoad={ () => {
					try {
						const doc = frame.current.contentDocument;
						doc.addEventListener( 'click', ( e ) => e.preventDefault(), true );
						// The bar of WordPress is not part of the page.
						const style = doc.createElement( 'style' );
						style.textContent = '#wpadminbar{display:none!important}html{margin-top:0!important}';
						doc.head.append( style );
					} catch ( e ) {} // A page at another address can only be looked at.
					setReady( src );
				} } />
				{ ready !== src && <span className="mantrio-live__wait"><Spinner size={ 26 } /></span> }
			</div>
		</div>
	);
};

const Report = ( { done } ) => {
	const [ at, setAt ] = useState( done.report[ 0 ].id );
	const lost = done.report.filter( ( p ) => p.left.length || ! p.sections ).length;
	const now = done.report.find( ( p ) => p.id === at );
	return (
		<div className="mantrio-create">
			<div className="mantrio-create__main">
				<header><Button kind="ghost" icon="x" label={ __( 'Close', 'mantrabrain-starter-sites' ) } href="#/websites" /></header>
				<div className="mantrio-create__body">
					<h1>{ sprintf( /* translators: %d: number */ _n( '%d page is in the studio', '%d pages are in the studio', done.report.length, 'mantrabrain-starter-sites' ), done.report.length ) }</h1>
					<p>{ __( 'Your site has not changed. Look through the pages, change what you like, and launch when it is right. Then the new pages can take the place of the old ones, with the same addresses.', 'mantrabrain-starter-sites' ) }</p>
					{ lost ? <Notice>{ sprintf( /* translators: %d: number */ _n( 'On %d page something could not come along. It is listed below, so you can add it again.', 'On %d pages something could not come along. It is listed below, so you can add it again.', lost, 'mantrabrain-starter-sites' ), lost ) }</Notice> : <Notice kind="success">{ __( 'All texts, photos and buttons came along.', 'mantrabrain-starter-sites' ) }</Notice> }
					{ done.fonts.length > 0 && <Notice>{ sprintf( /* translators: %s: names of fonts */ __( 'Your site uses the font %s, which does not come with Mantrio. You can upload it in the studio under Design.', 'mantrabrain-starter-sites' ), done.fonts.join( ', ' ) ) }</Notice> }
					<ul className="mantrio-moved">{ done.report.map( ( p ) => (
						<li key={ p.id } className={ p.id === at ? 'is-on' : '' }>
							<button type="button" aria-pressed={ p.id === at } onClick={ () => setAt( p.id ) }>
								<Icon name={ p.left.length || ! p.sections ? 'info' : 'check' } />
								<span><strong>{ p.title }</strong><small>{ p.sections ? sprintf( /* translators: %d: number */ _n( '%d section', '%d sections', p.sections, 'mantrabrain-starter-sites' ), p.sections ) : __( 'Nothing on it could be read', 'mantrabrain-starter-sites' ) }</small></span>
							</button>
							<a href={ p.url } target="_blank" rel="noreferrer">{ __( 'Old page', 'mantrabrain-starter-sites' ) }<Icon name="external-link" size={ 14 } /></a>
							{ p.left.length > 0 && <p>{ sprintf( /* translators: %s: list of things */ __( 'Not brought along: %s', 'mantrabrain-starter-sites' ), p.left.join( ', ' ) ) }</p> }
						</li>
					) ) }</ul>
				</div>
				<footer><Button kind="primary" iconEnd="arrow-right" onClick={ () => go( 'studio/' + done.site.id ) }>{ __( 'Open in the studio', 'mantrabrain-starter-sites' ) }</Button></footer>
			</div>
			<div className="mantrio-create__side"><Compare site={ done.site.id } page={ now } /></div>
		</div>
	);
};

export const FromPages = () => {
	const [ { data, error }, setList ] = useState( {} );
	const load = () => {
		setList( {} );
		api( 'GET', '/move' ).then( ( answer ) => setList( { data: answer } ), ( e ) => setList( { error: e.message } ) );
	};
	useEffect( load, [] );
	const [ picked, setPicked ] = useState( null );
	const [ frame, setFrame ] = useState( 'theme' );
	const [ words, setWords ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ failed, setFailed ] = useState( '' );
	const [ done, setDone ] = useState( null );
	const pages = data?.pages || [];
	// Pages of other builders are chosen at first; when there are none, all public ones.
	const first = useMemo( () => {
		const public_ = pages.filter( ( p ) => p.status === 'publish' );
		const others = public_.filter( ( p ) => p.other );
		return ( others.length ? others : public_ ).slice( 0, data?.most ).map( ( p ) => p.id );
	}, [ data ] );
	const chosen = picked || first;
	const shown = pages.filter( ( p ) => ! words.trim() || ( p.title + ' ' + p.builder ).toLowerCase().includes( words.trim().toLowerCase() ) );
	const home = pages.some( ( p ) => p.front && chosen.includes( p.id ) );
	const all = shown.length > 0 && shown.every( ( p ) => chosen.includes( p.id ) );
	const over = chosen.length > data?.most;

	if ( done ) {
		return <Report done={ done } />;
	}
	const start = async () => {
		setBusy( true );
		setFailed( '' );
		try {
			const answer = await api( 'POST', '/move', { pages: chosen, frame } );
			refresh().catch( () => {} );
			setDone( answer );
		} catch ( e ) {
			setFailed( e.message );
		}
		setBusy( false );
	};
	return (
		<div className="mantrio-create is-single">
			<div className="mantrio-create__main">
				<header><Button kind="ghost" icon="x" label={ __( 'Close', 'mantrabrain-starter-sites' ) } href="#/" /></header>
				<div className="mantrio-create__body">
					<h1>{ __( 'Bring your own pages', 'mantrabrain-starter-sites' ) }</h1>
					<p>{ __( 'Choose pages made with Elementor, Beaver Builder, Bricks, Divi, WPBakery or the block editor. Their texts, photos, buttons, columns and colors come into the studio as sections you can change. Your site stays as it is until you launch.', 'mantrabrain-starter-sites' ) }</p>
					{ ! data && ! error && <Spinner /> }
					{ error && <Notice kind="error" action={ <Button small onClick={ load }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button> }>{ error }</Notice> }
					{ data && ! pages.length && <Empty icon="file-text" title={ __( 'There are no pages to bring', 'mantrabrain-starter-sites' ) } action={ <Button kind="primary" href="#/new/design">{ __( 'Start with a design', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'Empty pages, the cart and the like, and pages that come from the studio already are not listed.', 'mantrabrain-starter-sites' ) }</Empty> }
					{ pages.length > 0 && <>
						{ pages.length > 8 && <Text type="search" label={ __( 'Find a page', 'mantrabrain-starter-sites' ) } value={ words } onChange={ setWords } /> }
						<div className="mantrio-movelist">
							<label className="mantrio-movelist__all"><input type="checkbox" checked={ all } onChange={ () => {
								const ids = shown.map( ( p ) => p.id );
								setPicked( all ? chosen.filter( ( id ) => ! ids.includes( id ) ) : [ ...new Set( [ ...chosen, ...ids ] ) ] );
							} } />{ __( 'All', 'mantrabrain-starter-sites' ) }<span>{ sprintf( /* translators: 1: number chosen, 2: number of all */ __( '%1$d of %2$d chosen', 'mantrabrain-starter-sites' ), chosen.length, pages.length ) }</span></label>
							<ul>{ shown.map( ( p ) => (
								<li key={ p.id }>
									<label>
										<input type="checkbox" checked={ chosen.includes( p.id ) } onChange={ ( e ) => setPicked( e.target.checked ? [ ...chosen, p.id ] : chosen.filter( ( id ) => id !== p.id ) ) } />
										<strong>{ p.title }</strong>
										{ p.front && <Badge kind="info">{ __( 'Front page', 'mantrabrain-starter-sites' ) }</Badge> }
										{ p.status !== 'publish' && <Badge>{ p.status === 'private' ? __( 'Private', 'mantrabrain-starter-sites' ) : __( 'Draft', 'mantrabrain-starter-sites' ) }</Badge> }
										{ p.locked && <Badge>{ __( 'With a password', 'mantrabrain-starter-sites' ) }</Badge> }
										<span>{ p.builder }</span>
									</label>
									<a href={ p.url } target="_blank" rel="noreferrer" aria-label={ sprintf( /* translators: %s: title of a page */ __( 'Open %s in a new tab', 'mantrabrain-starter-sites' ), p.title ) }><Icon name="external-link" size={ 16 } /></a>
								</li>
							) ) }</ul>
							{ ! shown.length && <p className="mantrio-muted">{ __( 'No page with these words.', 'mantrabrain-starter-sites' ) }</p> }
						</div>
						{ home && <Choice label={ __( 'Header and footer', 'mantrabrain-starter-sites' ) } value={ frame } onChange={ setFrame } options={ [ [ 'theme', __( 'Keep the ones of my theme', 'mantrabrain-starter-sites' ) ], [ 'own', __( 'New ones from the studio', 'mantrabrain-starter-sites' ) ] ] } help={ frame === 'own' ? __( 'You get a header with your menu and a footer, and design both in the studio.', 'mantrabrain-starter-sites' ) : __( 'Your pages stay between the header and footer you have now. You can change this in the studio at any time.', 'mantrabrain-starter-sites' ) } /> }
						{ over && <Notice kind="error">{ sprintf( /* translators: %d: number */ __( 'Up to %d pages can come along at once. Bring the others as a second website.', 'mantrabrain-starter-sites' ), data.most ) }</Notice> }
					</> }
					{ failed && <Notice kind="error">{ failed }</Notice> }
				</div>
				{ pages.length > 0 && <footer><Button kind="primary" busy={ busy } disabled={ ! chosen.length || over } onClick={ start }>{ sprintf( /* translators: %d: number */ _n( 'Bring %d page', 'Bring %d pages', chosen.length, 'mantrabrain-starter-sites' ), chosen.length ) }</Button></footer> }
			</div>
		</div>
	);
};
