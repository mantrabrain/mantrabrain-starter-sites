/* What people type when they look for a section: the names other builders use, and the thing they want to do. The names on
   the screen are found without this list. Not shown anywhere, so not translated. */
const byGroup = {
	hero: 'hero banner header slider slideshow welcome intro top landing jumbotron headline',
	about: 'about us story mission vision company who we are bio biography profile resume cv history',
	services: 'services features what we do offer treatments',
	features: 'features benefits advantages reasons why us usp',
	tabs: 'tabs tabbed toggle switch',
	portfolio: 'portfolio gallery projects work case study showcase images photos lightbox carousel',
	testimonials: 'testimonials testimonial reviews review rating feedback customers clients say social proof stars quote',
	logos: 'logos clients partners brands sponsors certificates certifications awards trust badges as seen in',
	pricing: 'pricing price table plans packages rates cost fees subscription tariff',
	team: 'team staff people members doctors teachers employees trainers experts committee board',
	programme: 'events event schedule agenda timetable calendar programme program concert conference dates workshop classes routine',
	blog: 'blog news posts articles magazine journal stories notices',
	posts: 'loop query dynamic custom post type grid cpt archive',
	shop: 'shop store products product ecommerce e-commerce buy cart sale woocommerce ambikly',
	trips: 'trips tours travel packages booking trek holiday safari yatra destination',
	courses: 'courses lessons classes lms learning academy school training sikshya student',
	lists: 'directory listing listings property properties real estate homes rent rooms hotel jobs careers vacancy vacancies cars vehicles places events recipes doctors people members filter search catalogue database',
	faq: 'faq questions accordion toggle help support answers',
	contact: 'contact us phone email address location find us reach office visit',
	forms: 'form contact form booking book appointment reservation reserve quote request enquiry inquiry registration register application apply sign up signup rsvp ticket survey subscribe newsletter table order feedback admission',
	cta: 'cta call to action banner button',
	free: 'custom columns grid container row flexbox blank empty layout widgets heading text image button icon divider spacer',
	more: 'html code embed custom blocks gutenberg pattern shortcode reusable widget login instagram feed iframe',
};
export const noticeWords = 'popup pop-up modal announcement notice bar cookie alert promo overlay banner';

const bySection = {
	'hero-facts': 'stats counter numbers', 'portfolio-slider': 'slider carousel slideshow swiper', 'testimonials-slider': 'slider carousel swiper',
	'shop-row': 'slider carousel', 'shop-countdown': 'countdown timer flash sale deal', 'shop-sale': 'discount deals offers', 'shop-offer': 'discount deal promo', 'shop-categories': 'collections departments',
	'trips-deals': 'discount sale offers', timeline: 'timeline history milestones roadmap years steps', 'timeline-row': 'timeline history milestones roadmap years steps',
	numbers: 'stats statistics counter counters numbers facts figures achievements', 'features-steps': 'steps process how it works workflow stages',
	'pricing-list': 'menu food restaurant cafe bar dishes drinks card salon price list', 'pricing-compare': 'comparison compare versus vs table features',
	'contact-hours': 'opening hours business hours time open closed schedule', 'contact-details': 'map location google maps hours', 'contact-photo': 'map location', 'services-list': 'menu list',
	'form-line': 'newsletter subscribe mailing list email signup mailchimp',
};
const byStart = {
	'form-plain quote': 'estimate price', 'form-plain review': 'testimonial testimonials rating stars feedback customer google', 'form-plain job': 'career vacancy cv resume upload', 'form-beside appointment': 'doctor clinic dentist salon calendar', 'form-photo event': 'wedding party rsvp guests',
	'free window': 'popup pop-up modal lightbox dialog overlay', 'free video': 'youtube vimeo film movie', 'free videos': 'youtube vimeo films playlist movies tutorials', 'free sound': 'podcast audio music radio song mp3 spotify soundcloud player sermon episodes',
	'free files': 'download downloads pdf file files brochure documents forms attachments resources prospectus syllabus notice', 'free compare': 'before after comparison slider renovation dental cleaning makeover',
	'free goal': 'donation donate donations charity fundraising fundraiser crowdfunding ngo nonprofit progress goal give campaign', 'free links': 'links linktree link in bio instagram tiktok profile social',
	'free countdown': 'countdown timer clock launch coming soon event wedding opening', 'free numbers': 'stats counter', 'free bars': 'progress bar skills percent chart', 'free table': 'table size chart rows', 'free gallery': 'gallery images photos', 'free tiles': 'image links categories', 'free icons': 'icon box',
	'free answers': 'faq accordion', 'free text': 'terms privacy policy legal long text letter', 'free cards': 'boxes cards',
};

/** The words of a section, and of one way to begin with it. */
export const wordsOf = ( section, start = '' ) => [ byStart[ section.slug + ' ' + start ], bySection[ section.slug ], byGroup[ section.category ] ];
