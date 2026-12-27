/* Which kind of website? People say what they do, and the design that fits shows up beside it. */
import { useState } from '@wordpress/element';
import { __, store } from './core.js';
import { Button, Icon, Text, cx } from './ui.jsx';

/* Words people use for what they do. Translators may write any words that fit, with a space between them. */
const words = {
	business: __( 'business company consulting consultant adviser agency office lawyer attorney law notary accountant tax finance insurance bank coach marketing software it startup translator architect engineer corporate industry factory logistics', 'mantrabrain-starter-sites' ),
	restaurant: __( 'restaurant cafe café coffee bar pub bakery baker cake pizza food kitchen catering caterer bistro takeaway tea momo cook chef ice cream brewery', 'mantrabrain-starter-sites' ),
	wellness: __( 'salon hair hairdresser barber beauty spa massage nails cosmetics yoga pilates wellness meditation tattoo makeup fitness gym', 'mantrabrain-starter-sites' ),
	shop: __( 'shop maker craft handmade pottery ceramics jewellery jewelry candles soap art gifts studio small', 'mantrabrain-starter-sites' ),
	portfolio: __( 'portfolio photographer photography photos designer design artist architect illustrator freelancer freelance film video musician writer cv resume', 'mantrabrain-starter-sites' ),
	trades: __( 'trades builder building construction painter plumber plumbing electrician carpenter roofer roofing roof gutter tiler tiling plasterer locksmith welder flooring windows kitchens hvac pest pool cleaning cleaner garden gardener garage car repair repairs handyman heating moving renovation', 'mantrabrain-starter-sites' ),
	school: __( 'school course courses teacher teaching tutor tutoring training academy kindergarten nursery university college language music lessons driving education', 'mantrabrain-starter-sites' ),
	travel: __( 'travel tour tours trekking trek guide holiday agency adventure safari outdoor climbing diving trip', 'mantrabrain-starter-sites' ),
	landing: __( 'landing page campaign offer product app launch single one', 'mantrabrain-starter-sites' ),
	event: __( 'event conference festival wedding party concert congress meeting fair exhibition talk webinar', 'mantrabrain-starter-sites' ),
	practice: __( 'practice doctor dentist dental physician clinic health therapist therapy physiotherapy psychologist vet veterinary midwife nurse care medical hospital pharmacy', 'mantrabrain-starter-sites' ),
	club: __( 'club community charity ngo association nonprofit church temple parish sports team volunteer donation neighbours union politics', 'mantrabrain-starter-sites' ),
	guesthouse: __( 'guest house guesthouse hotel hostel homestay rooms room bed breakfast apartment holiday lodge resort camping cabin', 'mantrabrain-starter-sites' ),
	store: __( 'shop store ecommerce products selling sell fashion clothes clothing shoes electronics furniture grocery books toys sports supermarket boutique', 'mantrabrain-starter-sites' ),
	news: __( 'news newspaper magazine portal journal press media editorial articles', 'mantrabrain-starter-sites' ),
	blog: __( 'blog blogger diary personal writer writing stories recipes', 'mantrabrain-starter-sites' ),
	homes: __( 'homes home real estate property properties houses house flats apartments rent agent realtor broker land', 'mantrabrain-starter-sites' ),
	places: __( 'directory listing listings businesses places city guide map catalogue classifieds', 'mantrabrain-starter-sites' ),
	jobs: __( 'jobs job board careers career recruiting recruitment vacancies staffing', 'mantrabrain-starter-sites' ),
	tours: __( 'tour operator tours trips trekking trek safari cruise rafting climbing expedition booking adventure holiday packages travel agency', 'mantrabrain-starter-sites' ),
	academy: __( 'online academy courses course lms e-learning elearning learning lessons quizzes certificates membership coaching training tutorials', 'mantrabrain-starter-sites' ),
};

const icons = { business: 'briefcase-business', restaurant: 'utensils', wellness: 'flower-2', shop: 'shopping-bag', portfolio: 'image', trades: 'hammer', school: 'graduation-cap', travel: 'plane', landing: 'megaphone', event: 'calendar-days', practice: 'heart-pulse', club: 'users', guesthouse: 'bed-double', store: 'store', news: 'newspaper', blog: 'pencil', homes: 'house', places: 'map-pin', jobs: 'search', tours: 'map-pin', academy: 'circle-play' };
const slug = ( kit ) => kit.id.split( ':' ).pop();
const plain = ( s ) => s.toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );

/* Every kind of website can be one of these. Translators may write several words, with a space between them. */
const common = plain( __( 'company agency office business small my our the and', 'mantrabrain-starter-sites' ) ).split( ' ' );

/* How well a design fits what somebody typed. A whole word counts more than its beginning. */
export const fit = ( kit, text ) => {
	const known = plain( ( words[ slug( kit ) ] || '' ) + ' ' + kit.title + ' ' + ( kit.categories || [] ).join( ' ' ) ).split( /[^\p{L}\p{N}]+/u );
	// With trips or courses already on this website, the design that shows them comes first.
	const here = ( slug( kit ) === 'tours' && store.partners.trips?.active ) || ( slug( kit ) === 'academy' && store.partners.courses?.active ) ? 1 : 0;
	const sum = plain( text ).split( /[^\p{L}\p{N}]+/u ).filter( ( w ) => w.length > 1 ).reduce( ( n, w ) => {
		// "Roofing company" is about the roofs.
		if ( common.includes( w ) ) {
			return n + ( known.includes( w ) ? 1 : 0 );
		}
		if ( known.includes( w ) || known.includes( w.replace( /s$/, '' ) ) ) {
			return n + 4;
		}
		return n + ( w.length > 2 && known.some( ( k ) => k.startsWith( w ) || ( k.length > 4 && w.startsWith( k ) ) ) ? 2 : 0 );
	}, 0 );
	return sum ? sum + here : 0;
};

export const Kinds = ( { kits, loading, value, onPick, text, onText } ) => {
	const [ all, setAll ] = useState( false );
	const found = text.trim().length > 1 ? kits.map( ( k ) => [ fit( k, text ), k ] ).filter( ( [ n ] ) => n ).sort( ( a, b ) => b[ 0 ] - a[ 0 ] ).map( ( [ , k ] ) => k ) : [];
	const type = ( v ) => {
		onText( v );
		setAll( false );
		const best = v.trim().length > 1 && kits.map( ( k ) => [ fit( k, v ), k ] ).sort( ( a, b ) => b[ 0 ] - a[ 0 ] )[ 0 ];
		if ( best && best[ 0 ] ) {
			onPick( best[ 1 ].id );
		}
	};
	const shown = found.length && ! all ? found : kits;
	const chosen = kits.find( ( k ) => k.id === value );
	const nothing = text.trim().length > 2 && ! found.length;
	return <>
		<Text label={ __( 'What do you do?', 'mantrabrain-starter-sites' ) } value={ text } onChange={ type } placeholder={ __( 'Bakery, dentist, wedding photos', 'mantrabrain-starter-sites' ) } autoFocus maxLength={ 120 } />
		<p className="mantrio-kinds__say" role="status">{ nothing
			? __( 'No design has that name. Take the one that comes closest; the texts and photos are yours to change.', 'mantrabrain-starter-sites' )
			: chosen && <><b>{ chosen.title }.</b> { chosen.description }</> }</p>
		<div className="mantrio-kinds" role="radiogroup" aria-label={ __( 'Kind of website', 'mantrabrain-starter-sites' ) }>
			{ loading && [ 1, 2, 3, 4, 5, 6, 7, 8 ].map( ( i ) => <div key={ i } className="mantrio-kind is-skeleton" /> ) }
			{ shown.map( ( k ) => (
				<label key={ k.id } className={ cx( 'mantrio-kind', value === k.id && 'is-on' ) } title={ k.description }>
					<input type="radio" name="mantrio-kind" checked={ value === k.id } onChange={ () => onPick( k.id ) } />
					<Icon name={ icons[ slug( k ) ] || 'layout-template' } size={ 18 } /><strong>{ k.title }</strong>
				</label>
			) ) }
		</div>
		{ found.length > 0 && ! all && found.length < kits.length && <div><Button kind="ghost" small onClick={ () => setAll( true ) }>{ __( 'Show all designs', 'mantrabrain-starter-sites' ) }</Button></div> }
	</>;
};
