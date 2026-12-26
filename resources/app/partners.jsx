/* Trips of Yatra and courses of Sikshya in the studio. The plugins keep their content; here it is shown and found. */
import { useState, useEffect, useRef } from '@wordpress/element';
import { __, sprintf, api, update, store, useStore, sectionBySlug } from './core.js';
import { Button, Icon, Notice, Select, Toggle } from './ui.jsx';

export const partnerWords = {
	trips: {
		icon: 'plane',
		title: __( 'Trips', 'blocklify-ai' ),
		more: 'yatra tours travel booking destinations',
		first: __( 'Add your first trip', 'blocklify-ai' ),
		empty: __( 'There are no trips yet', 'blocklify-ai' ),
		text: __( 'Add one with its days, dates and price. The page shows it when you come back to this tab.', 'blocklify-ai' ),
		inMenu: __( 'All trips in the menu', 'blocklify-ai' ),
		newest: __( 'The newest trip', 'blocklify-ai' ),
		count: /* translators: %d: number of trips */ __( 'Trips (%d)', 'blocklify-ai' ),
		page: __( 'All trips', 'blocklify-ai' ),
		offer: __( 'Trips with dates and booking', 'blocklify-ai' ),
		about: /* translators: %s: name of a plugin */ __( 'Trips, dates, prices and bookings come from %s, a free plugin from WordPress.org.', 'blocklify-ai' ),
		ways: [ 'trips-opening', 'trips-new', 'trips-deals', 'trips-destinations', 'trips-activities', 'trips-groups', 'trips-search', 'trips-one' ],
	},
	courses: {
		icon: 'graduation-cap',
		title: __( 'Courses', 'blocklify-ai' ),
		more: 'sikshya lms lessons quizzes students',
		first: __( 'Add your first course', 'blocklify-ai' ),
		empty: __( 'There are no courses yet', 'blocklify-ai' ),
		text: __( 'Add one with its lessons and price. The page shows it when you come back to this tab.', 'blocklify-ai' ),
		inMenu: __( 'All courses in the menu', 'blocklify-ai' ),
		newest: __( 'The newest course', 'blocklify-ai' ),
		count: /* translators: %d: number of courses */ __( 'Courses (%d)', 'blocklify-ai' ),
		page: __( 'All courses', 'blocklify-ai' ),
		offer: __( 'Courses with lessons and quizzes', 'blocklify-ai' ),
		about: /* translators: %s: name of a plugin */ __( 'Courses, lessons, quizzes and payments come from %s, a free plugin from WordPress.org.', 'blocklify-ai' ),
		ways: [ 'courses-opening', 'courses-new', 'courses-free', 'courses-groups', 'courses-one', 'courses-search', 'courses-join', 'courses-levels', 'courses-leaderboard' ],
	},
};
const all = Object.keys( partnerWords );
export const partnerKinds = () => all.filter( ( k ) => store.partners[ k ]?.active );

const isPartner = ( kind ) => ( item ) => sectionBySlug[ item.section ]?.category === kind;
export const emptyPartners = ( doc ) => partnerKinds().filter( ( k ) => ! store.partners[ k ].total && doc.pages.some( ( p ) => p.sections.some( isPartner( k ) ) ) );

/* Where a button may lead, beside pages and shop. */
export const partnerPlaces = () => [
	...partnerKinds().map( ( k ) => [ `{${ k }}`, partnerWords[ k ].page ] ),
	...( partnerKinds().length || store.shop.plugin ? [ [ '{account}', __( 'Account of the visitor', 'blocklify-ai' ) ] ] : [] ),
];

/* Can people buy here? What only the settings of another plugin can put right. */
export const saleNotes = ( doc ) => {
	const { shop, partners } = store;
	const has = ( kind ) => doc.pages.some( ( p ) => p.sections.some( isPartner( kind ) ) );
	const sells = shop.plugin && ( has( 'shop' ) || JSON.stringify( [ doc.pages, doc.header, doc.footer, doc.menu ] ).includes( '{shop}' ) );
	return [
		sells && shop.closed && { key: 'closed', kind: 'shop', url: shop.closed, title: __( 'Your shop is not open yet', 'blocklify-ai' ), text: __( 'WooCommerce shows visitors "coming soon" in place of your shop. Only you see the products. Set it to "Live" before you launch.', 'blocklify-ai' ) },
		...partnerKinds().filter( ( k ) => partners[ k ].clash?.length && ( sells || has( k ) ) ).map( ( k ) => ( { key: 'clash' + k, kind: k, url: partners[ k ].settings, title: __( 'Two carts at one address', 'blocklify-ai' ), text: sprintf( /* translators: 1: name of a plugin, 2: list of addresses such as /cart/ */ __( '%1$s and your shop use the same address: %2$s. Only one of them can open there. Give %1$s another one.', 'blocklify-ai' ), partners[ k ].name, partners[ k ].clash.join( ', ' ) ) } ) ),
		partners.courses?.closed && doc.pages.some( ( p ) => p.sections.some( ( x ) => x.section === 'courses-join' ) ) && { key: 'join', kind: 'courses', url: partners.courses.closed, title: __( 'Nobody can join yet', 'blocklify-ai' ), text: __( 'Nobody can open an account yet. Allow it with "Anyone can register" in the settings of WordPress.', 'blocklify-ai' ) },
	].filter( Boolean );
};

/* Back from the other tab: a new trip or course stands on the page at once. */
export const usePartners = ( page, draw, side ) => {
	const latest = useRef();
	latest.current = { page, draw, side };
	useEffect( () => {
		const look = async () => {
			const now = latest.current;
			const used = partnerKinds().filter( ( k ) => now.side === k || now.page.sections.some( isPartner( k ) ) );
			if ( ! used.length ) {
				return;
			}
			try {
				const { partners } = await api( 'GET', '/partners' );
				if ( JSON.stringify( partners ) !== JSON.stringify( store.partners ) ) {
					update( { partners } );
					latest.current.draw( latest.current.page.sections.filter( ( s ) => used.some( ( k ) => isPartner( k )( s ) ) ).map( ( s ) => s.id ) );
				}
			} catch ( e ) {} // eslint-disable-line no-empty
		};
		window.addEventListener( 'focus', look );
		return () => window.removeEventListener( 'focus', look );
	}, [] );
};

export const PickField = ( { label, from, value, onChange } ) => {
	const { partners } = useStore();
	const [ kind, part ] = from.split( '.' );
	const data = partners[ kind ] || {};
	const list = ( part === 'items' ? data.items : data.choices?.[ part ] ) || [];
	const known = ! value || list.some( ( x ) => x.id === value );
	return <Select label={ label } value={ value || 0 } onChange={ ( v ) => onChange( Number( v ) ) } options={ [
		[ 0, part === 'items' ? partnerWords[ kind ].newest : __( 'All', 'blocklify-ai' ) ],
		...( known ? [] : [ [ value, sprintf( /* translators: %d: number of something that is not in the list */ __( 'Number %d', 'blocklify-ai' ), value ) ] ] ),
		...list.map( ( x ) => [ x.id, x.name ] ),
	] } />;
};

export const PartnerPanel = ( { kind, doc, change, add } ) => {
	const { partners } = useStore();
	const data = partners[ kind ];
	const words = partnerWords[ kind ];
	if ( ! data?.active ) {
		return null;
	}
	const [ create, ...links ] = data.links;
	const menu = doc.header?.data?.links;
	const url = `{${ kind }}`;
	return <>
		{ saleNotes( doc ).filter( ( n ) => n.kind === kind ).map( ( n ) => <Notice key={ n.key } kind="warning" action={ <Button small href={ n.url } target="_blank">{ __( 'Settings', 'blocklify-ai' ) }</Button> }>{ n.text }</Notice> ) }
		{ data.total
			? <Button icon="plus" href={ create.url } target="_blank">{ create.title }</Button>
			: <div className="bk-soon"><Icon name={ words.icon } /><div><strong>{ words.empty }</strong><p>{ words.text }</p><Button small kind="primary" icon="plus" href={ create.url } target="_blank">{ words.first }</Button></div></div> }
		{ data.total > 0 && <h3>{ sprintf( words.count, data.total ) }</h3> }
		{ data.total > 0 && <ul className="bk-products">{ data.items.slice( 0, 12 ).map( ( x ) => <li key={ x.id }>{ x.image ? <img src={ x.image } alt="" loading="lazy" /> : <i><Icon name={ words.icon } size={ 18 } /></i> }<span>{ x.name }<small>{ x.price }</small></span><Button kind="ghost" small icon="pencil" label={ sprintf( /* translators: %s: name of a trip or a course */ __( 'Edit %s', 'blocklify-ai' ), x.name ) } href={ x.edit } target="_blank" /></li> ) }</ul> }
		<div className="bk-row">{ links.map( ( l ) => <Button key={ l.url } small icon="external-link" href={ l.url } target="_blank">{ l.title }</Button> ) }</div>
		<h3>{ __( 'Show it on this page', 'blocklify-ai' ) }</h3>
		<div className="bk-show">{ words.ways.filter( ( s ) => sectionBySlug[ s ] ).map( ( s ) => <button key={ s } type="button" onClick={ () => add( s ) }><Icon name="plus" size={ 15 } />{ sectionBySlug[ s ].title }</button> ) }</div>
		{ doc.frame === 'own' && menu && <Toggle label={ words.inMenu } checked={ menu.some( ( l ) => l.url === url ) } onChange={ ( on ) => change( ( d ) => {
			d.header.data.links = on ? [ ...d.header.data.links, { label: words.title, url } ] : d.header.data.links.filter( ( l ) => l.url !== url );
		}, { draw: [ 'header' ] } ) } /> }
	</>;
};

/* Under the shop: what else this website can sell. */
export const MoreToSell = ( { save } ) => {
	const { partners } = useStore();
	const [ state, setState ] = useState( {} );
	const rest = all.filter( ( k ) => partners[ k ] && ! partners[ k ].active && partners[ k ].can_install );
	if ( ! rest.length ) {
		return null;
	}
	return <>
		<h3>{ __( 'More to offer', 'blocklify-ai' ) }</h3>
		{ state.error && <Notice kind="error">{ state.error }</Notice> }
		{ rest.map( ( k ) => <div className="bk-soon" key={ k }><Icon name={ partnerWords[ k ].icon } /><div>
			<strong>{ partnerWords[ k ].offer }</strong>
			<p>{ sprintf( partnerWords[ k ].about, partners[ k ].name ) }</p>
			<Button small busy={ state.busy === k } disabled={ !! state.busy } onClick={ async () => {
				setState( { busy: k } );
				try {
					await save();
					await api( 'POST', `/partners/${ k }/install` );
					window.location.reload();
				} catch ( e ) {
					setState( { error: e.message } );
				}
			} }>{ sprintf( /* translators: %s: name of a plugin */ __( 'Add %s', 'blocklify-ai' ), partners[ k ].name ) }</Button>
		</div></div> ) }
	</>;
};

/* A design made for a plugin that is not here yet. */
const needs = { tours: 'trips', academy: 'courses' };
export const needOf = ( kit ) => {
	const slug = kit.split( ':' ).pop();
	if ( [ 'shop', 'store' ].includes( slug ) ) {
		return store.shop.plugin ? null : { name: 'Ambikly', can_install: store.shop.can_install, path: '/shop/install', about: /* translators: %s: name of a plugin */ __( 'Products, cart, checkout and orders come from %s, a free plugin from WordPress.org.', 'blocklify-ai' ) };
	}
	const partner = store.partners[ needs[ slug ] ];
	return ! partner || partner.active ? null : { ...partner, path: `/partners/${ needs[ slug ] }/install`, about: partnerWords[ needs[ slug ] ].about };
};
export const KitNeeds = ( { kit, on, set } ) => {
	const need = needOf( kit );
	if ( ! need ) {
		return null;
	}
	return <div className="bk-soon"><Icon name="plug" /><div>
		<p>{ sprintf( need.about, need.name ) }</p>
		{ need.can_install
			? <Toggle label={ sprintf( /* translators: %s: name of a plugin */ __( 'Install %s now', 'blocklify-ai' ), need.name ) } checked={ on } onChange={ set } />
			: <p className="bk-muted">{ sprintf( /* translators: %s: name of a plugin */ __( 'Ask the administrator of this site to install %s. The website works without it as well.', 'blocklify-ai' ), need.name ) }</p> }
	</div></div>;
};
