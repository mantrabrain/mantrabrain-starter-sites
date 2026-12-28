/* The shop in the studio: products, what a shop needs, and the sections that show it. */
import { useState } from '@wordpress/element';
import { __, sprintf, boot, api, uid, update, useStore, sectionBySlug } from './core.js';
import { Button, Icon, Notice, Text, Select, Toggle, toast, PhotoPicker, usePhoto } from './ui.jsx';
import { menuRows, withoutRow, isAuto } from './menu.jsx';
import { MoreToSell, saleNotes } from './partners.jsx';

const NewProduct = ( { shop, onDone, onClose } ) => {
	const empty = { name: '', price: '', text: '', photo: '', category: '' };
	const [ p, setP ] = useState( empty );
	const [ state, setState ] = useState( {} );
	const [ pick, setPick ] = useState( false );
	const url = usePhoto( p.photo );
	const set = ( k ) => ( v ) => setP( ( old ) => ( { ...old, [ k ]: v } ) );
	const add = async ( e ) => {
		e.preventDefault();
		setState( { busy: true } );
		try {
			const data = await api( 'POST', '/shop/products', p );
			update( { shop: data.shop } );
			toast( sprintf( /* translators: %s: name of a product */ __( '%s is in your shop.', 'mantrabrain-starter-sites' ), p.name ) );
			setP( { ...empty, category: p.category } );
			setState( {} );
			onDone();
		} catch ( x ) {
			setState( { error: x.message } );
		}
	};
	return <form className="mantrio-newproduct" onSubmit={ add }>
		<button type="button" className="mantrio-photo" onClick={ () => setPick( true ) }>{ url ? <img src={ url } alt="" /> : <Icon name="image" size={ 22 } /> }<span>{ p.photo ? __( 'Change photo', 'mantrabrain-starter-sites' ) : __( 'Add a photo', 'mantrabrain-starter-sites' ) }</span></button>
		<Text label={ __( 'Name', 'mantrabrain-starter-sites' ) } value={ p.name } onChange={ set( 'name' ) } maxLength={ 200 } />
		<Text label={ shop.currency ? sprintf( /* translators: %s: currency, for example USD */ __( 'Price in %s', 'mantrabrain-starter-sites' ), shop.currency ) : __( 'Price', 'mantrabrain-starter-sites' ) } value={ p.price } onChange={ set( 'price' ) } inputMode="decimal" placeholder="24.50" />
		<Text long rows={ 2 } label={ __( 'In one or two sentences', 'mantrabrain-starter-sites' ) } value={ p.text } onChange={ set( 'text' ) } maxLength={ 1000 } />
		{ shop.categories.length > 0 && <Select label={ __( 'Category', 'mantrabrain-starter-sites' ) } value={ p.category } onChange={ set( 'category' ) } options={ [ [ '', __( 'None', 'mantrabrain-starter-sites' ) ], ...shop.categories.map( ( c ) => [ c.id, c.name ] ) ] } /> }
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
		<div className="mantrio-row">
			<Button kind="primary" type="submit" busy={ state.busy } disabled={ ! p.name.trim() || ! p.price.trim() }>{ __( 'Put it in the shop', 'mantrabrain-starter-sites' ) }</Button>
			<Button kind="ghost" onClick={ onClose }>{ __( 'Close', 'mantrabrain-starter-sites' ) }</Button>
		</div>
		{ pick && <PhotoPicker value={ p.photo } onClose={ () => setPick( false ) } onPick={ set( 'photo' ) } /> }
	</form>;
};

export const ShopPanel = ( { doc, change, save, add, redraw } ) => {
	const { shop } = useStore();
	const [ open, setOpen ] = useState( false );
	const [ state, setState ] = useState( {} );

	if ( ! shop.plugin ) {
		return <>
			<p>{ __( 'Sell on this website: products, a cart, a checkout and orders.', 'mantrabrain-starter-sites' ) }</p>
			<p className="mantrio-muted">{ __( 'The shop itself is Ambikly, a free plugin from WordPress.org. It takes over the colours and corners of your website. If you prefer WooCommerce, install that instead; the studio works with both.', 'mantrabrain-starter-sites' ) }</p>
			{ state.error && <Notice kind="error">{ state.error }</Notice> }
			{ shop.can_install ? <Button kind="primary" icon="shopping-bag" busy={ state.busy } onClick={ async () => {
				setState( { busy: true } );
				try {
					await save();
					await api( 'POST', '/shop/install' );
					// The shop brings its own sections, so the studio starts again.
					window.location.reload();
				} catch ( e ) {
					setState( { error: e.message } );
				}
			} }>{ __( 'Open a shop with Ambikly', 'mantrabrain-starter-sites' ) }</Button> : <Notice>{ __( 'Ask the administrator of this site to install a shop plugin.', 'mantrabrain-starter-sites' ) }</Notice> }
			<MoreToSell save={ save } />
		</>;
	}

	const links = doc.header?.data?.links;
	const rows = menuRows( doc );
	const inMenu = !! links?.some( ( l ) => l.url === '{shop}' ) || rows.some( ( r ) => r.url === '{shop}' );
	const missing = shop.pages.filter( ( p ) => ! p.url );
	const ways = [ 'shop-new', 'shop-popular', 'shop-sale', 'shop-row', 'shop-product', 'shop-categories' ].filter( ( s ) => sectionBySlug[ s ] );
	return <>
		{ saleNotes( doc ).map( ( n ) => <Notice key={ n.key } kind="warning" action={ <Button small href={ n.url } target="_blank">{ __( 'Settings', 'mantrabrain-starter-sites' ) }</Button> }>{ n.text }</Notice> ) }
		{ missing.length > 0 && <Notice kind="warning" action={ <Button small href={ shop.links.settings } target="_blank">{ __( 'Settings', 'mantrabrain-starter-sites' ) }</Button> }>{ sprintf( /* translators: %s: names of pages */ __( 'Your shop still needs these pages: %s.', 'mantrabrain-starter-sites' ), missing.map( ( p ) => p.title ).join( ', ' ) ) }</Notice> }
		{ shop.can_add && ( open ? <NewProduct shop={ shop } onDone={ redraw } onClose={ () => setOpen( false ) } /> : shop.total
			? <Button icon="plus" onClick={ () => setOpen( true ) }>{ __( 'New product', 'mantrabrain-starter-sites' ) }</Button>
			: <div className="mantrio-soon"><Icon name="package" /><div><strong>{ __( 'Your shop is empty', 'mantrabrain-starter-sites' ) }</strong><p>{ __( 'A name and a price are enough to begin. The page shows it at once.', 'mantrabrain-starter-sites' ) }</p><Button small kind="primary" icon="plus" onClick={ () => setOpen( true ) }>{ __( 'Add the first product', 'mantrabrain-starter-sites' ) }</Button></div></div> ) }
		{ shop.total > 0 && <h3>{ sprintf( /* translators: %d: number of products */ __( 'Products (%d)', 'mantrabrain-starter-sites' ), shop.total ) }</h3> }
		{ shop.total > 0 && <ul className="mantrio-products">{ shop.products.slice( 0, 12 ).map( ( p ) => <li key={ p.id }>{ p.image ? <img src={ p.image } alt="" loading="lazy" /> : <i><Icon name="package" size={ 18 } /></i> }<span>{ p.name }<small>{ p.price }</small></span><Button kind="ghost" small icon="pencil" label={ sprintf( /* translators: %s: name of a product */ __( 'Edit %s', 'mantrabrain-starter-sites' ), p.name ) } href={ p.edit } target="_blank" /></li> ) }</ul> }
		<div className="mantrio-row">
			<Button small icon="external-link" href={ shop.links.products } target="_blank">{ __( 'All products', 'mantrabrain-starter-sites' ) }</Button>
			<Button small icon="external-link" href={ shop.links.orders } target="_blank">{ __( 'Orders', 'mantrabrain-starter-sites' ) }</Button>
			<Button small icon="external-link" href={ shop.links.settings } target="_blank">{ __( 'Payment', 'mantrabrain-starter-sites' ) }</Button>
		</div>
		<h3>{ __( 'Show it on this page', 'mantrabrain-starter-sites' ) }</h3>
		<div className="mantrio-show">{ ways.map( ( s ) => <button key={ s } type="button" onClick={ () => add( s ) }><Icon name="plus" size={ 15 } />{ sectionBySlug[ s ].title }</button> ) }</div>
		{ doc.frame === 'own' && links && <Toggle label={ __( 'Shop in the menu', 'mantrabrain-starter-sites' ) } checked={ inMenu } onChange={ ( on ) => change( ( d ) => {
			// A menu that makes itself goes on doing so, and the shop stands beside it.
			if ( on && isAuto( d ) ) {
				d.header.data.links = [ ...d.header.data.links, { label: __( 'Shop', 'mantrabrain-starter-sites' ), url: '{shop}' } ];
				return;
			}
			// An entry of the menu stands in every header, and can be moved like the others.
			if ( on ) {
				d.menu = [ ...rows, { id: uid(), kind: 'link', level: 0, label: __( 'Shop', 'mantrabrain-starter-sites' ), url: '{shop}' } ];
				return;
			}
			d.header.data.links = d.header.data.links.filter( ( l ) => l.url !== '{shop}' );
			d.menu = isAuto( d ) ? d.menu : withoutRow( rows, ( r ) => r.url === '{shop}' );
		}, { draw: [ 'header' ] } ) } /> }
		<MoreToSell save={ save } />
	</>;
};
