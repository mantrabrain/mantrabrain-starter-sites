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
		[ 0, __( 'All categories', 'blocklify-ai' ) ],
		...( auto ? [ [ value, name ? sprintf( /* translators: %s: name of a category */ __( 'Chosen for you: %s', 'blocklify-ai' ), name ) : __( 'Chosen for you', 'blocklify-ai' ) ] ] : [] ),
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
		return <Select label={ label } value={ value } onChange={ onChange } options={ [ ...( now ? [] : [ [ value, sprintf( /* translators: %s: name of a kind of entries that a plugin had added */ __( '%s (not active here)', 'blocklify-ai' ), value ) ] ] ), ...news.types.map( ( t ) => [ t.id, `${ t.name } (${ t.count })` ] ) ] } />;
	}
	if ( type === 'entrygroup' ) {
		return now?.groups.length ? <Select label={ label } value={ value || '' } onChange={ onChange } options={ [ [ '', __( 'All', 'blocklify-ai' ) ], ...now.groups.map( ( g ) => [ g.id, `${ g.of }: ${ g.name }` ] ) ] } /> : null;
	}
	const known = now?.fields || [];
	const own = [ ...( now?.id === 'product' && store.shop.plugin === 'woocommerce' ? [ [ 'entry:price', __( 'Price', 'blocklify-ai' ) ], [ 'entry:stock', __( 'In stock or not', 'blocklify-ai' ) ], [ 'entry:sku', __( 'Product number (SKU)', 'blocklify-ai' ) ] ] : [] ), [ 'entry:date', __( 'Date', 'blocklify-ai' ) ], [ 'entry:changed', __( 'Last changed', 'blocklify-ai' ) ], [ 'entry:author', __( 'Author', 'blocklify-ai' ) ], [ 'entry:groups', __( 'Categories', 'blocklify-ai' ) ], [ 'entry:reading', __( 'Minutes to read', 'blocklify-ai' ) ] ];
	return <>
		<Select label={ label } value={ value || '' } onChange={ onChange } options={ [ [ '', __( 'Choose one', 'blocklify-ai' ) ], ...own, ...( value && ! own.some( ( [ v ] ) => v === value ) && ! known.some( ( f ) => f.key === value ) ? [ [ value, value ] ] : [] ), ...known.map( ( f ) => [ f.key, f.sample ? `${ f.key }: ${ f.sample }` : f.key ] ) ] } />
	</>;
};
export const EntryContext = Entry.Provider;
export const EntryBar = ( { type } ) => {
	const { news } = useStore();
	const now = typeOf( news, type );
	return <div className="bk-newsbar">
		<p className="bk-muted">{ now ? sprintf( /* translators: 1: number, 2: for example Products */ __( 'New entries appear by themselves. There are %1$d now: %2$s.', 'blocklify-ai' ), now.count, now.name ) : __( 'The plugin or theme these entries belong to is not active.', 'blocklify-ai' ) }</p>
		{ now?.add && <Button small icon="plus" href={ now.add } target="_blank">{ __( 'Add an entry', 'blocklify-ai' ) }</Button> }
	</div>;
};

export const NewsBar = () => {
	const { news } = useStore();
	return <div className="bk-newsbar">
		<p className="bk-muted">{ news.total
			? sprintf( /* translators: %d: number of articles */ __( 'It shows your articles by itself. You have published %d.', 'blocklify-ai' ), news.total )
			: __( 'It shows your articles by itself. You have not published one yet.', 'blocklify-ai' ) }</p>
		{ news.add && <div className="bk-row">
			<Button small kind={ news.total ? undefined : 'primary' } icon="pencil" href={ news.add } target="_blank">{ news.total ? __( 'Write an article', 'blocklify-ai' ) : __( 'Write the first article', 'blocklify-ai' ) }</Button>
			{ news.total > 0 && <Button small icon="external-link" href={ news.all } target="_blank">{ __( 'All articles', 'blocklify-ai' ) }</Button> }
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
		place.current = frame.current?.contentWindow?.scrollY || 0;
		save().then( ( ok ) => {
			if ( ! off ) {
				setFailed( ! ok );
				setUrl( previewUrl( doc.id, '' ) + '&bk_draft=1&bk_view=' + view + '&t=' + Date.now() );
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
		<Dialog title={ __( 'Articles', 'blocklify-ai' ) } wide className="is-articles" onClose={ onClose } footer={ <Button kind="primary" onClick={ onClose }>{ __( 'Done', 'blocklify-ai' ) }</Button> }>
			<div className="bk-articles">
				<div className="bk-articles__set">
					<p className="bk-muted">{ __( 'This is how every article looks once the design is on the whole site. Colours and fonts are those of your website.', 'blocklify-ai' ) }</p>
					<Choice label={ __( 'Width of the text', 'blocklify-ai' ) } value={ now.width } onChange={ ( v ) => set( { width: v } ) } options={ [ [ 'narrow', __( 'Narrow', 'blocklify-ai' ) ], [ 'normal', __( 'Normal', 'blocklify-ai' ) ], [ 'wide', __( 'Wide', 'blocklify-ai' ) ] ] } />
					<Toggle label={ __( 'Author', 'blocklify-ai' ) } help={ __( 'Name and picture, and a few words when the profile of the author has them.', 'blocklify-ai' ) } checked={ now.author } onChange={ ( v ) => set( { author: v } ) } />
					<Toggle label={ __( 'Links to share', 'blocklify-ai' ) } help={ __( 'Plain links without tracking.', 'blocklify-ai' ) } checked={ now.share } onChange={ ( v ) => set( { share: v } ) } />
					<Toggle label={ __( 'More to read', 'blocklify-ai' ) } help={ __( 'Three articles of the same category.', 'blocklify-ai' ) } checked={ now.related } onChange={ ( v ) => set( { related: v } ) } />
					<Toggle label={ __( 'Comments', 'blocklify-ai' ) } help={ __( 'Where comments are open for an article.', 'blocklify-ai' ) } checked={ now.comments } onChange={ ( v ) => set( { comments: v } ) } />
				</div>
				{ news.total ? <div className="bk-articles__view">
					<div className="bk-row">
						<Choice label={ __( 'What to look at', 'blocklify-ai' ) } hideLabel value={ view } onChange={ setView } options={ [ [ 'post', __( 'An article', 'blocklify-ai' ) ], [ 'archive', __( 'A category', 'blocklify-ai' ) ] ] } />
						<Choice label={ __( 'Screen', 'blocklify-ai' ) } hideLabel value={ device } onChange={ setDevice } options={ [ [ 'desktop', __( 'Computer', 'blocklify-ai' ) ], [ 'mobile', __( 'Phone', 'blocklify-ai' ) ] ] } />
					</div>
					{ failed && <Notice kind="error">{ __( 'Your last changes are not saved yet, so the picture may be old. Check your connection.', 'blocklify-ai' ) }</Notice> }
					<div className="bk-articles__stage" ref={ stage } aria-busy={ busy }>
						{ url && <iframe ref={ frame } src={ url } title={ view === 'post' ? __( 'An article', 'blocklify-ai' ) : __( 'A category', 'blocklify-ai' ) } style={ { width, height: box.height / scale || 600, transform: `scale(${ scale })`, marginInlineStart: Math.max( 0, ( box.width - width * scale ) / 2 ) } } onLoad={ () => {
							const w = frame.current?.contentWindow;
							w?.document.addEventListener( 'click', ( e ) => e.target.closest( 'a, button, input' ) && e.preventDefault(), true );
							w?.document.addEventListener( 'submit', ( e ) => e.preventDefault(), true );
							w?.scrollTo( { top: place.current, behavior: 'instant' } );
							setBusy( false );
						} } /> }
						{ busy && <span><Spinner size={ 26 } /></span> }
					</div>
				</div> : <div className="bk-articles__none"><Icon name="newspaper" size={ 28 } /><p>{ __( 'You have not published an article yet. As soon as there is one, you see it here in your design.', 'blocklify-ai' ) }</p>{ news.add && <Button kind="primary" icon="pencil" href={ news.add } target="_blank">{ __( 'Write the first article', 'blocklify-ai' ) }</Button> }</div> }
			</div>
		</Dialog>
	);
};

export const ArticlesRow = ( props ) => {
	const [ open, setOpen ] = useState( false );
	if ( boot.theme.block ) {
		return <>
			<h3>{ __( 'Articles', 'blocklify-ai' ) }</h3>
			<p className="bk-muted">{ __( 'Your theme shows single articles and categories. They get your header, footer, colours and fonts; the rest you change in the site editor of WordPress.', 'blocklify-ai' ) }</p>
		</>;
	}
	return <>
		<h3>{ __( 'Articles', 'blocklify-ai' ) }</h3>
		<p className="bk-muted">{ __( 'What stands around your articles: author, links to share, more to read, comments.', 'blocklify-ai' ) }</p>
		<Button icon="newspaper" onClick={ () => setOpen( true ) }>{ __( 'See and set up', 'blocklify-ai' ) }</Button>
		{ open && <ArticlesDialog { ...props } onClose={ () => setOpen( false ) } /> }
	</>;
};
