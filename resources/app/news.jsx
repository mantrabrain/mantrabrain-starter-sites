/* Posts in the studio: which category a section shows, a quick way to write, and how an article looks. */
import { useState, useEffect, useRef, createContext, useContext } from '@wordpress/element';
import { __, sprintf, boot, api, update, store, useStore, previewUrl, sectionBySlug } from './core.js';
import { Button, Icon, Notice, Select, Toggle, Choice, Dialog, Spinner } from './ui.jsx';

const isNews = ( item ) => [ 'blog', 'posts' ].includes( sectionBySlug[ item.section ]?.category );
export const hasNews = ( doc ) => doc.pages.some( ( p ) => p.sections.some( ( s ) => sectionBySlug[ s.section ]?.category === 'blog' ) );

/* Back from writing in the other tab: the sections show it at once. */
export const useNews = ( page, draw ) => {
	const latest = useRef();
	latest.current = { page, draw };
	useEffect( () => {
		const look = async () => {
			if ( ! latest.current.page.sections.some( isNews ) ) {
				return;
			}
			try {
				const { news } = await api( 'GET', '/news' );
				if ( JSON.stringify( news ) !== JSON.stringify( store.news ) ) {
					update( { news } );
					latest.current.draw( latest.current.page.sections.filter( isNews ).map( ( s ) => s.id ) );
				}
			} catch ( e ) {} // eslint-disable-line no-empty
		};
		window.addEventListener( 'focus', look );
		return () => window.removeEventListener( 'focus', look );
	}, [] );
};

export const TermField = ( { label, value, onChange } ) => {
	const { news } = useStore();
	const auto = /^top:(\d)$/.exec( value || '' );
	const name = auto && news.topics.find( ( t ) => t.id === news.top[ auto[ 1 ] - 1 ] )?.name;
	const options = [
		[ 0, __( 'All categories', 'mantrabrain-starter-sites' ) ],
		...( auto ? [ [ value, name ? sprintf( /* translators: %s: name of a category */ __( 'Chosen for you: %s', 'mantrabrain-starter-sites' ), name ) : __( 'Chosen for you', 'mantrabrain-starter-sites' ) ] ] : [] ),
		...news.topics.map( ( t ) => [ t.id, t.name ] ),
	];
	return <Select label={ label } value={ value || 0 } onChange={ ( v ) => onChange( /^top:/.test( v ) ? v : Number( v ) ) } options={ options } />;
};

/* Entries of any kind: what to list, which group of it, and which of its fields. */
const typeOf = ( news, id ) => ( news.types || [] ).find( ( t ) => t.id === id );
const Entry = createContext( 'post' );
export const EntryField = ( { type, label, value, data, onChange } ) => {
	const { news } = useStore();
	const above = useContext( Entry );
	const now = typeOf( news, data.type || above );
	if ( type === 'entrytype' ) {
		return <Select label={ label } value={ value } onChange={ onChange } options={ [ ...( now ? [] : [ [ value, sprintf( /* translators: %s: name of a kind of entries that a plugin had added */ __( '%s (not active here)', 'mantrabrain-starter-sites' ), value ) ] ] ), ...news.types.map( ( t ) => [ t.id, `${ t.name } (${ t.count })` ] ) ] } />;
	}
	if ( type === 'entrygroup' ) {
		return now?.groups.length ? <Select label={ label } value={ value || '' } onChange={ onChange } options={ [ [ '', __( 'All', 'mantrabrain-starter-sites' ) ], ...now.groups.map( ( g ) => [ g.id, `${ g.of }: ${ g.name }` ] ) ] } /> : null;
	}
	const known = now?.fields || [];
	const own = [ ...( now?.id === 'product' && store.shop.plugin === 'woocommerce' ? [ [ 'entry:price', __( 'Price', 'mantrabrain-starter-sites' ) ], [ 'entry:stock', __( 'In stock or not', 'mantrabrain-starter-sites' ) ], [ 'entry:sku', __( 'Product number (SKU)', 'mantrabrain-starter-sites' ) ] ] : [] ), [ 'entry:date', __( 'Date', 'mantrabrain-starter-sites' ) ], [ 'entry:changed', __( 'Last changed', 'mantrabrain-starter-sites' ) ], [ 'entry:author', __( 'Author', 'mantrabrain-starter-sites' ) ], [ 'entry:groups', __( 'Categories', 'mantrabrain-starter-sites' ) ], [ 'entry:reading', __( 'Minutes to read', 'mantrabrain-starter-sites' ) ] ];
	return <>
		<Select label={ label } value={ value || '' } onChange={ onChange } options={ [ [ '', __( 'Choose one', 'mantrabrain-starter-sites' ) ], ...own, ...( value && ! own.some( ( [ v ] ) => v === value ) && ! known.some( ( f ) => f.key === value ) ? [ [ value, value ] ] : [] ), ...known.map( ( f ) => [ f.key, f.sample ? `${ f.key }: ${ f.sample }` : f.key ] ) ] } />
	</>;
};
export const EntryContext = Entry.Provider;
export const EntryBar = ( { type } ) => {
	const { news } = useStore();
	const now = typeOf( news, type );
	return <div className="mantrio-newsbar">
		<p className="mantrio-muted">{ now ? sprintf( /* translators: 1: number, 2: for example Products */ __( 'New entries appear by themselves. There are %1$d now: %2$s.', 'mantrabrain-starter-sites' ), now.count, now.name ) : __( 'The plugin or theme these entries belong to is not active.', 'mantrabrain-starter-sites' ) }</p>
		{ now?.add && <Button small icon="plus" href={ now.add } target="_blank">{ __( 'Add an entry', 'mantrabrain-starter-sites' ) }</Button> }
	</div>;
};

export const NewsBar = () => {
	const { news } = useStore();
	return <div className="mantrio-newsbar">
		<p className="mantrio-muted">{ news.total
			? sprintf( /* translators: %d: number of articles */ __( 'It shows your articles by itself. You have published %d.', 'mantrabrain-starter-sites' ), news.total )
			: __( 'It shows your articles by itself. You have not published one yet.', 'mantrabrain-starter-sites' ) }</p>
		{ news.add && <div className="mantrio-row">
			<Button small kind={ news.total ? undefined : 'primary' } icon="pencil" href={ news.add } target="_blank">{ news.total ? __( 'Write an article', 'mantrabrain-starter-sites' ) : __( 'Write the first article', 'mantrabrain-starter-sites' ) }</Button>
			{ news.total > 0 && <Button small icon="external-link" href={ news.all } target="_blank">{ __( 'All articles', 'mantrabrain-starter-sites' ) }</Button> }
		</div> }
	</div>;
};

const defaults = { width: 'normal', author: true, share: true, related: true, comments: true };

const ArticlesDialog = ( { doc, change, save, onClose } ) => {
	const { news } = useStore();
	const now = { ...defaults, ...doc.articles };
	const [ view, setView ] = useState( 'post' );
	const [ device, setDevice ] = useState( 'desktop' );
	const [ url, setUrl ] = useState( '' );
	const [ busy, setBusy ] = useState( true );
	const [ box, setBox ] = useState( { width: 0, height: 0 } );
	const [ failed, setFailed ] = useState( false );
	const stage = useRef();
	const frame = useRef();
	const place = useRef( 0 );
	const key = JSON.stringify( now ) + view;
	const set = ( part ) => change( ( d ) => {
		d.articles = { ...now, ...part };
	} );

	useEffect( () => {
		let off = false;
		if ( ! news.total ) {
			return undefined;
		}
		setBusy( true );
		place.current = frame.current?.contentDocument?.defaultView.scrollY || 0;
		save().then( ( ok ) => {
			if ( ! off ) {
				setFailed( ! ok );
				setUrl( previewUrl( doc.id, '' ) + '&mantrio_draft=1&mantrio_view=' + view + '&t=' + Date.now() );
			}
		} );
		return () => {
			off = true;
		};
	}, [ key, news.total ] );
	useEffect( () => {
		if ( ! stage.current ) {
			return undefined;
		}
		const size = new ResizeObserver( () => stage.current && setBox( { width: stage.current.clientWidth, height: stage.current.clientHeight } ) );
		size.observe( stage.current );
		return () => size.disconnect();
	}, [ news.total ] );

	const width = device === 'desktop' ? 1280 : 390;
	const scale = Math.min( 1, box.width / width );
	return (
		<Dialog title={ __( 'Articles', 'mantrabrain-starter-sites' ) } wide className="is-articles" onClose={ onClose } footer={ <Button kind="primary" onClick={ onClose }>{ __( 'Done', 'mantrabrain-starter-sites' ) }</Button> }>
			<div className="mantrio-articles">
				<div className="mantrio-articles__set">
					<p className="mantrio-muted">{ __( 'This is how every article looks once the design is on the whole site. Colours and fonts are those of your website.', 'mantrabrain-starter-sites' ) }</p>
					<Choice label={ __( 'Width of the text', 'mantrabrain-starter-sites' ) } value={ now.width } onChange={ ( v ) => set( { width: v } ) } options={ [ [ 'narrow', __( 'Narrow', 'mantrabrain-starter-sites' ) ], [ 'normal', __( 'Normal', 'mantrabrain-starter-sites' ) ], [ 'wide', __( 'Wide', 'mantrabrain-starter-sites' ) ] ] } />
					<Toggle label={ __( 'Author', 'mantrabrain-starter-sites' ) } help={ __( 'Name and picture, and a few words when the profile of the author has them.', 'mantrabrain-starter-sites' ) } checked={ now.author } onChange={ ( v ) => set( { author: v } ) } />
					<Toggle label={ __( 'Links to share', 'mantrabrain-starter-sites' ) } help={ __( 'Plain links without tracking.', 'mantrabrain-starter-sites' ) } checked={ now.share } onChange={ ( v ) => set( { share: v } ) } />
					<Toggle label={ __( 'More to read', 'mantrabrain-starter-sites' ) } help={ __( 'Three articles of the same category.', 'mantrabrain-starter-sites' ) } checked={ now.related } onChange={ ( v ) => set( { related: v } ) } />
					<Toggle label={ __( 'Comments', 'mantrabrain-starter-sites' ) } help={ __( 'Where comments are open for an article.', 'mantrabrain-starter-sites' ) } checked={ now.comments } onChange={ ( v ) => set( { comments: v } ) } />
				</div>
				{ news.total ? <div className="mantrio-articles__view">
					<div className="mantrio-row">
						<Choice label={ __( 'What to look at', 'mantrabrain-starter-sites' ) } hideLabel value={ view } onChange={ setView } options={ [ [ 'post', __( 'An article', 'mantrabrain-starter-sites' ) ], [ 'archive', __( 'A category', 'mantrabrain-starter-sites' ) ] ] } />
						<Choice label={ __( 'Screen', 'mantrabrain-starter-sites' ) } hideLabel value={ device } onChange={ setDevice } options={ [ [ 'desktop', __( 'Computer', 'mantrabrain-starter-sites' ) ], [ 'mobile', __( 'Phone', 'mantrabrain-starter-sites' ) ] ] } />
					</div>
					{ failed && <Notice kind="error">{ __( 'Your last changes are not saved yet, so the picture may be old. Check your connection.', 'mantrabrain-starter-sites' ) }</Notice> }
					<div className="mantrio-articles__stage" ref={ stage } aria-busy={ busy }>
						{ url && <iframe ref={ frame } src={ url } title={ view === 'post' ? __( 'An article', 'mantrabrain-starter-sites' ) : __( 'A category', 'mantrabrain-starter-sites' ) } style={ { width, height: box.height / scale || 600, transform: `scale(${ scale })`, marginInlineStart: Math.max( 0, ( box.width - width * scale ) / 2 ) } } onLoad={ () => {
							const w = frame.current?.contentDocument?.defaultView;
							w?.document.addEventListener( 'click', ( e ) => e.target.closest( 'a, button, input' ) && e.preventDefault(), true );
							w?.document.addEventListener( 'submit', ( e ) => e.preventDefault(), true );
							w?.scrollTo( { top: place.current, behavior: 'instant' } );
							setBusy( false );
						} } /> }
						{ busy && <span><Spinner size={ 26 } /></span> }
					</div>
				</div> : <div className="mantrio-articles__none"><Icon name="newspaper" size={ 28 } /><p>{ __( 'You have not published an article yet. As soon as there is one, you see it here in your design.', 'mantrabrain-starter-sites' ) }</p>{ news.add && <Button kind="primary" icon="pencil" href={ news.add } target="_blank">{ __( 'Write the first article', 'mantrabrain-starter-sites' ) }</Button> }</div> }
			</div>
		</Dialog>
	);
};

export const ArticlesRow = ( props ) => {
	const [ open, setOpen ] = useState( false );
	if ( boot.theme.block ) {
		return <>
			<h3>{ __( 'Articles', 'mantrabrain-starter-sites' ) }</h3>
			<p className="mantrio-muted">{ __( 'Your theme shows single articles and categories. They get your header, footer, colours and fonts; the rest you change in the site editor of WordPress.', 'mantrabrain-starter-sites' ) }</p>
		</>;
	}
	return <>
		<h3>{ __( 'Articles', 'mantrabrain-starter-sites' ) }</h3>
		<p className="mantrio-muted">{ __( 'What stands around your articles: author, links to share, more to read, comments.', 'mantrabrain-starter-sites' ) }</p>
		<Button icon="newspaper" onClick={ () => setOpen( true ) }>{ __( 'See and set up', 'mantrabrain-starter-sites' ) }</Button>
		{ open && <ArticlesDialog { ...props } onClose={ () => setOpen( false ) } /> }
	</>;
};
