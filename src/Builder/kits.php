<?php
/**
 * Whole websites made of the sections of the plugin. They fit every theme.
 *
 * The texts are a start, not claims: prices, names, reviews and figures are marked as samples, and the studio asks for
 * them before the launch.
 *
 * @package Blocklify
 */

defined( 'ABSPATH' ) || exit;

$s = static function ( $section, $data = array(), $tone = '', $sample = false ) {
	$item = array(
		'section' => $section,
		'data'    => $data,
		'design'  => $tone ? array( 'tone' => $tone ) : array(),
	);

	return $sample ? $item + array( 'sample' => true ) : $item;
};

// A section with more of the design than its colour.
$with = static function ( $design, $item ) {
	return array( 'design' => $design + $item['design'] ) + $item;
};

$page = static function ( $id, $title, $sections, $description = '', $menu = true ) {
	return array(
		'id'       => $id,
		'title'    => $title,
		'slug'     => $id,
		'home'     => 'home' === $id,
		'menu'     => $menu,
		'seo'      => array( 'title' => '', 'description' => $description ),
		'sections' => $sections,
	);
};

$look = static function ( $name ) {
	$looks = Blocklify\Design\Styles::looks();

	return isset( $looks[ $name ] ) ? $looks[ $name ]['styles'] : array();
};

$items = static function ( $keys, $rows ) {
	return array_map(
		static function ( $row ) use ( $keys ) {
			return array_combine( $keys, $row );
		},
		$rows
	);
};

// A form with the questions this kind of business asks. Each one: kind, question, needed, half as wide, answers.
$form = static function ( $name, $data, $questions, $tone = '' ) use ( $s ) {
	$fields = array();

	foreach ( $questions as $q ) {
		$fields[] = array( 'kind' => $q[0], 'label' => $q[1], 'options' => isset( $q[4] ) ? $q[4] : '', 'hint' => '', 'need' => ! isset( $q[2] ) || $q[2], 'half' => ! empty( $q[3] ) );
	}

	return $s( 'contact-form', $data + array( 'formname' => $name, 'fields' => $fields ), $tone );
};

$service = array( 'title', 'text', 'photo', 'button', 'url' );
$reason  = array( 'title', 'text' );
$work    = array( 'photo', 'title', 'text', 'url' );
$price   = array( 'title', 'text', 'price' );

// What {tagline} says while somebody looks at a starter. The website that is made of it asks for the real one.
$lines = array(
	'business'   => 'Advice for small companies',
	'restaurant' => 'Kitchen and wine bar',
	'wellness'   => 'Hair, skin and massage',
	'shop'       => 'Ceramics made by hand',
	'portfolio'  => 'Interior design',
	'trades'     => 'Repairs and renovation',
	'school'     => 'Courses for adults',
	'travel'     => 'Walks in small groups',
	'landing'    => 'For people with a plan',
	'homes'      => 'Homes in town and around it',
	'places'     => 'The guide to our town',
	'jobs'       => 'Jobs from around here',
	'event'      => 'A day for curious people',
	'practice'   => 'Your practice in the neighbourhood',
	'club'       => 'Neighbours, every Thursday',
	'guesthouse' => 'Rooms with a long breakfast',
	'store'      => 'Good things for every day',
	'news'       => 'Stories from here',
	'blog'       => 'Notes from the way',
	'tours'      => 'Tours with local guides',
	'academy'    => 'Lessons that fit your evening',
);

// Header and footer by kit: layout, button, more fields, tone, and fields of the footer.
$frames = array(
	'business'   => array( 'top-contact', 'Book a talk', array(), '', 'bottom-columns', 'dark' ),
	'restaurant' => array( 'top-split', 'Book a table', array(), '', 'bottom-columns', 'dark' ),
	'wellness'   => array( 'top-center', 'Book a visit', array(), 'soft', 'bottom-center', 'soft' ),
	'shop'       => array( 'top-bar', '', array( 'search' => true, 'links' => array( array( 'label' => 'Shop', 'url' => '{shop}' ) ) ), '', 'bottom-columns', 'soft' ),
	'portfolio'  => array( 'top-bar', '', array( 'logosize' => 'small' ), '', 'bottom-big', 'dark', array( 'title' => 'A project in mind?', 'button' => 'Write to me' ) ),
	'trades'     => array( 'top-contact', 'Ask for a quote', array(), 'dark', 'bottom-columns', 'dark' ),
	'school'     => array( 'top-bar', 'Visit us', array(), '', 'bottom-columns', 'dark' ),
	'travel'     => array( 'top-float', 'Plan a trip', array(), '', 'bottom-columns', 'dark' ),
	'landing'    => array( 'top-float', 'I want that', array( 'button_url' => 'page:home#ask' ), '', 'bottom-simple', 'light' ),
);

$kit = static function ( $title, $type, $description, $style, $photo, $pages, $more = array() ) use ( $look, $frames, $lines ) {
	if ( isset( $frames[ $photo ] ) ) {
		list( $header, $button, $fields, $tone, $footer, $end, $last ) = array_pad( $frames[ $photo ], 7, array() );

		$more += array(
			'header' => array( 'section' => $header, 'data' => $fields + array( 'button' => $button ), 'fill' => true, 'design' => $tone ? array( 'tone' => $tone ) : array() ),
			'footer' => array( 'section' => $footer, 'data' => $last, 'fill' => true, 'design' => array( 'tone' => $end ) ),
		);
	}

	return array_merge(
		array(
			'title'       => $title,
			'type'        => $type,
			'description' => $description,
			'screenshot'  => file_exists( BLOCKLIFY_AI_DIR . 'assets/kits/' . $photo . '.webp' ) ? plugins_url( 'assets/kits/' . $photo . '.webp', BLOCKLIFY_AI_FILE ) : '',
			'styles'      => $look( $style ),
			'pages'       => $pages,
			'look'        => $style,
			'line'        => isset( $lines[ $photo ] ) ? $lines[ $photo ] : '',
		),
		$more
	);
};

$kits = array(
	'business'   => $kit(
		__( 'Business and consulting', 'mantrabrain-starter-sites' ),
		'business',
		__( 'For advisers, agencies and offices that win customers with trust.', 'mantrabrain-starter-sites' ),
		'clear',
		'business',
		array(
			$page(
				'home',
				'Home',
				array(
					$s( 'hero-split', array( 'title' => 'Clear advice for decisions that matter', 'text' => 'We help small and mid-sized companies plan, decide and get things done, with one contact person from the first call to the last invoice.', 'button' => 'Book a first call', 'button_url' => 'page:contact', 'button2' => 'Our services', 'button2_url' => 'page:services', 'photo' => 'lounge' ) ),
					$s( 'services-cards', array( 'eyebrow' => '', 'title' => 'Where we can help', 'text' => '', 'items' => $items( $service, array( array( 'Strategy', 'Find out where you stand, where you want to go, and what to do first.', 'desk', 'More about strategy', 'page:services' ), array( 'Finance', 'Budgets and reports that you understand without a glossary.', 'flatlay', 'More about finance', 'page:services' ), array( 'Projects', 'We plan the work, keep an eye on dates and tell you early when something changes.', 'studio', 'More about projects', 'page:services' ) ) ) ) ),
					$s( 'about-split', array( 'eyebrow' => 'About {name}', 'title' => 'You work with people, not with a department', 'text' => 'We are a small office on purpose. Whoever advises you also does the work, knows your numbers and picks up the phone.', 'text2' => '', 'button' => 'Meet us', 'button_url' => 'page:about', 'photo' => 'desk' ) ),
					$s( 'features-steps', array( 'eyebrow' => '', 'title' => 'From first call to result' ), 'soft', true ),
					$s( 'cta-banner', array( 'title' => 'What is on your desk right now?', 'text' => 'Tell us in a free first call. After half an hour you know whether we are the right people for it.', 'button' => 'Get in touch', 'button_url' => 'page:contact' ) ),
				),
				'Advice for small and mid-sized companies: strategy, finance and projects from one contact person.'
			),
			$page(
				'services',
				'Services',
				array(
					$s( 'hero-plain', array( 'title' => 'Services', 'text' => 'Three fields, one team. Choose a single topic or let us look after the whole.' ) ),
					$s( 'services-list', array( 'eyebrow' => '', 'title' => '', 'items' => $items( $service, array( array( 'Strategy', 'Market, offer, prices: we look at your business from the outside and write down what we would do in your place.', '', '', '' ), array( 'Finance', 'Planning, reports and talks with your bank. You always know how much room you have.', '', '', '' ), array( 'Projects', 'From moving offices to new software: we lead the project until it runs.', '', '', '' ), array( 'Workshops', 'One day, one question, and a plan at the end that everybody has agreed on.', '', '', '' ) ) ) ) ),
					$s( 'faq-split', array( 'button_url' => 'page:contact' ), '', true ),
				),
				'What we do: strategy, finance, projects and workshops.'
			),
			$page(
				'about',
				'About',
				array(
					$s( 'hero-plain', array( 'title' => 'About us', 'text' => 'Who we are, and what you can expect when you work with us.' ) ),
					$s( 'about-columns', array( 'title' => 'We began with one client and a borrowed desk', 'text' => 'Today we are a small team, and we still work the same way: we listen first, we say what we think, and we stay until it works.', 'text2' => 'Most of our clients come because somebody told them about us. That is the best reason we know to do good work.', 'button' => '' ), '', true ),
					$s( 'team-cards', array(), '', true ),
					$s( 'cta-split', array( 'title' => 'Come by for a coffee', 'text' => 'The best way to find out if we fit is to meet.', 'button' => 'Contact', 'button_url' => 'page:contact' ) ),
				)
			),
			$page( 'contact', 'Contact', array( $form( 'First talk', array( 'title' => 'Talk to us', 'text' => 'Tell us what it is about. We answer within one working day.' ), array( array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ), array( 'tel', 'Phone', false, true ), array( 'short', 'Company', false, true ), array( 'longtext', 'What is it about?' ) ) ) ) ),
		)
	),
	'restaurant' => $kit(
		__( 'Restaurant and café', 'mantrabrain-starter-sites' ),
		'restaurant',
		__( 'Menu, opening hours and the mood of your place.', 'mantrabrain-starter-sites' ),
		'kitchen',
		'restaurant',
		array(
			$page(
				'home',
				'Home',
				array(
					$s( 'hero-photos', array( 'title' => 'Good food, no fuss', 'text' => 'Fresh plates, honest portions and a table that is yours for the evening.', 'button' => 'See the menu', 'button_url' => 'page:menu', 'button2' => 'Reserve a table', 'button2_url' => 'page:contact', 'photo' => 'table', 'photo2' => 'plate', 'photo3' => 'buns' ), 'dark' ),
					$s( 'about-columns', array( 'eyebrow' => '', 'title' => 'We cook what is good today', 'text' => 'The menu is short and changes with what the market has. That way everything is fresh and nothing is ordinary.', 'text2' => 'If you come twice in a week, you will not eat the same thing. Unless you want to.' ) ),
					$s( 'services-photos', array( 'eyebrow' => '', 'title' => 'What guests come back for', 'items' => $items( $service, array( array( 'Lunch', 'Quick, warm and different every day.', 'spicy', '', '' ), array( 'Dinner', 'Plates to share, and a drink to go with them.', 'curry', '', '' ), array( 'Something sweet', 'Baked in the morning, gone by the evening.', 'fruit', '', '' ) ) ) ), 'soft' ),
					$s( 'pricing-list', array( 'eyebrow' => '', 'title' => 'From the menu', 'items' => $items( $price, array( array( 'Steamed buns', 'Two pieces, pickled vegetables', '$9' ), array( 'House curry', 'Coconut, lime, rice', '$16' ), array( 'Catch of the day', 'Ask us what it is', '$21' ), array( 'Fruit tart', 'Baked this morning', '$8' ) ) ) ), '', true ),
					$s( 'contact-photo', array( 'eyebrow' => '', 'title' => 'Find us here', 'text' => '', 'button' => 'Reserve by email', 'photo' => 'bowls' ), 'soft' ),
				),
				'Fresh plates, a short menu and a table for the evening.'
			),
			$page(
				'menu',
				'Menu',
				array(
					$s( 'hero-plain', array( 'title' => 'Menu', 'text' => 'Ask us about allergies and about today\'s special.' ) ),
					$s( 'pricing-list', array( 'eyebrow' => '', 'title' => 'Starters', 'items' => $items( $price, array( array( 'Soup of the day', 'With fresh bread', '$8' ), array( 'Steamed buns', 'Two pieces, pickled vegetables', '$9' ), array( 'Green salad', 'Herbs, seeds, lemon', '$7' ), array( 'Small plate', 'Three things to share', '$12' ) ) ) ), '', true ),
					$s( 'pricing-list', array( 'eyebrow' => '', 'title' => 'Mains', 'items' => $items( $price, array( array( 'House curry', 'Coconut, lime, rice', '$16' ), array( 'Oven vegetables', 'Lentils and yoghurt', '$14' ), array( 'Catch of the day', 'Ask us what it is', '$21' ), array( 'Noodles', 'Hot, with peanuts', '$15' ) ) ) ), 'soft', true ),
					$s( 'cta-banner', array( 'title' => 'Hungry?', 'text' => 'Call us or write, and we will keep a table for you.', 'button' => 'Reserve a table', 'button_url' => 'page:contact' ) ),
				),
				'Our menu: starters, mains and the special of the day.'
			),
			$page( 'about', 'About', array( $s( 'hero-plain', array( 'title' => 'Our story', 'text' => 'How a few friends and one stove became this place.' ) ), $s( 'about-split', array( 'eyebrow' => '', 'title' => 'It started with Sunday dinners', 'text' => 'We cooked for friends, then for friends of friends. When the living room became too small, we looked for a place with a bigger table.', 'text2' => 'We buy what the market has in the morning and write the menu afterwards. In the evening we are in the kitchen and between the tables ourselves.', 'photo' => 'spicy', 'button' => '' ), '', true ) ) ),
			$page( 'contact', 'Contact', array( $form( 'Table', array( 'title' => 'Reserve a table', 'text' => 'We write to you to confirm it. For groups of more than eight, please call us.', 'button' => 'Ask for a table', 'thanks' => 'Thank you. We look into the book and write to you to confirm the table.' ), array( array( 'coming', 'Day', true, true ), array( 'clock', 'Time', true, true ), array( 'amount', 'How many people?', true, true ), array( 'tel', 'Phone', false, true ), array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ), array( 'longtext', 'Is there something you do not eat, or something you need?', false ) ) ), $s( 'faq-list', array( 'items' => $items( $reason, array( array( 'Do I need a reservation?', 'On weekends it is a good idea. During the week there is usually a free table.' ), array( 'Do you have dishes without meat?', 'Yes, there are always several on the menu.' ), array( 'Can we come with children?', 'Of course. Tell us and we get a high chair ready.' ) ) ) ), 'soft' ) ) ),
		)
	),
	'wellness'   => $kit(
		__( 'Salon and wellness', 'mantrabrain-starter-sites' ),
		'wellness',
		__( 'Treatments, prices and an easy way to book.', 'mantrabrain-starter-sites' ),
		'garden',
		'wellness',
		array(
			$page(
				'home',
				'Home',
				array(
					$s( 'hero-split', array( 'title' => 'An hour that belongs to you', 'text' => 'Treatments in a quiet place, by people who take their time.', 'button' => 'Book a visit', 'button_url' => 'page:contact', 'button2' => 'Treatments and prices', 'button2_url' => 'page:prices', 'photo' => 'corner' ), 'soft' ),
					$s( 'services-photos', array( 'eyebrow' => '', 'title' => 'What would do you good?', 'items' => $items( $service, array( array( 'Hair', 'Cut, colour and care that suit you, not a magazine.', 'vases', 'Prices', 'page:prices' ), array( 'Skin', 'Gentle treatments with few, good ingredients.', 'pots', 'Prices', 'page:prices' ), array( 'Massage', 'For tired backs and busy heads.', 'beach', 'Prices', 'page:prices' ) ) ) ) ),
					$s( 'features-photo', array( 'eyebrow' => '', 'title' => 'So that you can switch off', 'items' => $items( $reason, array( array( 'Enough time', 'We never book two guests at once.' ), array( 'Clear prices', 'What is on the list is what you pay.' ), array( 'Easy to change', 'Something came up? Tell us the day before, and it costs nothing.' ) ) ), 'photo' => 'succulent' ) ),
					$s( 'cta-banner', array( 'title' => 'When may we expect you?', 'text' => 'Write us two or three times that suit you.', 'button' => 'Book a visit', 'button_url' => 'page:contact' ) ),
				),
				'Hair, skin and massage in a quiet place.'
			),
			$page( 'prices', 'Prices', array( $s( 'hero-plain', array( 'title' => 'Treatments and prices', 'text' => 'All prices include advice and a cup of tea.' ) ), $s( 'pricing-list', array( 'eyebrow' => '', 'title' => 'Hair', 'items' => $items( $price, array( array( 'Cut', '45 minutes', '$45' ), array( 'Cut and colour', '2 hours', '$110' ), array( 'Care', '30 minutes', '$30' ), array( 'Styling', 'For your special day', '$65' ) ) ) ), '', true ), $s( 'pricing-list', array( 'eyebrow' => '', 'title' => 'Skin and massage', 'items' => $items( $price, array( array( 'Facial', '60 minutes', '$70' ), array( 'Back massage', '30 minutes', '$40' ), array( 'Full massage', '60 minutes', '$75' ), array( 'Hands', '30 minutes', '$25' ) ) ) ), 'soft', true ) ) ),
			$page( 'about', 'About', array( $s( 'hero-plain', array( 'title' => 'About us', 'text' => 'A small salon with a lot of calm.' ) ), $s( 'about-split', array( 'eyebrow' => '', 'title' => 'We take our time, so that you can, too', 'text' => 'We wanted a place without a waiting room full of people and a clock on the wall. So we take fewer visits a day, and each one gets the time it needs.', 'text2' => 'We use few products and know what is in each of them. If something does not suit you, we tell you, and look for something that does.', 'photo' => 'corner', 'button' => '' ), '', true ), $s( 'team-cards', array(), 'soft', true ) ) ),
			$page( 'contact', 'Book', array( $form( 'Visit', array( 'eyebrow' => '', 'title' => 'Book a visit', 'text' => 'Say what you would like and when. We write to you to confirm the time.', 'button' => 'Ask for a visit', 'thanks' => 'Thank you. We will write to you to confirm the day and the time.' ), array( array( 'select', 'What would you like?', true, false, 'Hair<br>Skin<br>Massage<br>Something else' ), array( 'coming', 'Which day suits you?', true, true ), array( 'radio', 'What time of day?', false, true, 'Morning<br>Afternoon' ), array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ), array( 'tel', 'Phone', false ), array( 'longtext', 'Anything we should know?', false ) ) ) ) ),
		)
	),
	'shop'       => $kit(
		__( 'Shop with a story', 'mantrabrain-starter-sites' ),
		'store',
		__( 'For makers and small shops. With WooCommerce or Ambikly your products appear in it.', 'mantrabrain-starter-sites' ),
		'studio',
		'shop',
		array(
			$page(
				'home',
				'Home',
				array_merge(
					array( $s( 'hero-center', array( 'title' => 'Things you will still like in ten years', 'text' => 'Bowls, vases and small things for the home, made in small numbers.', 'button' => 'Go to the shop', 'button_url' => '{shop}', 'button2' => 'How we work', 'button2_url' => 'page:about', 'photo' => 'bowls' ) ) ),
					\Blocklify\Shop\Shop::active() ? array( $s( 'shop-new' ) ) : array(),
					array(
						$s( 'about-split', array( 'eyebrow' => 'Made by hand', 'title' => 'Each piece is a little different', 'text' => 'We work with clay, glaze and patience. Small marks of the hand are not a mistake; they are how you know it is real.', 'text2' => '', 'button' => 'Our story', 'button_url' => 'page:about', 'photo' => 'vases' ), 'soft' ),
						$s( 'features-grid', array( 'eyebrow' => '', 'title' => 'Good to know', 'items' => $items( $reason, array( array( 'Packed with care', 'In paper, not in plastic.' ), array( 'Sent within days', 'You get a message when the parcel is on its way.' ), array( 'Easy to return', 'Not what you expected? Send it back.' ) ) ) ), '', true ),
						$s( 'cta-split', array( 'title' => 'A present that is not a voucher', 'text' => 'We wrap it, add a card and send it for you.', 'button' => 'Write to us', 'button_url' => 'page:contact' ) ),
					)
				),
				'Bowls, vases and small things for the home, made in small numbers.'
			),
			$page( 'about', 'Our story', array( $s( 'hero-plain', array( 'title' => 'Our story', 'text' => 'Who makes these things, and why.' ) ), $s( 'about-photos', array( 'text' => 'The workshop is one bright room with two wheels, a kiln and shelves up to the ceiling. If you come by, you can watch, ask and hold a piece in your hands before you choose it.', 'photo' => 'studio', 'photo2' => 'pots' ), '', true ), $s( 'features-steps', array( 'eyebrow' => 'How a piece is made', 'title' => 'Three steps, six weeks', 'items' => $items( $reason, array( array( 'Shape', 'Every piece begins on the wheel.' ), array( 'Dry and fire', 'It rests, then goes into the kiln for the first time.' ), array( 'Glaze', 'Colour comes last, and the fire has the final word.' ) ) ) ), '', true ) ) ),
			$page( 'contact', 'Contact', array( $form( 'Question', array( 'title' => 'Ask us', 'text' => 'About a piece, an order or a parcel.' ), array( array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ), array( 'short', 'Order number, if you have one', false ), array( 'longtext', 'Your question' ) ) ), $s( 'faq-list', array( 'items' => $items( $reason, array( array( 'How long does delivery take?', 'Write here how long a parcel takes, and to which countries you send.' ), array( 'Can I return something?', 'Write here how returns work in your shop.' ), array( 'Do you make pieces to order?', 'Say whether you do, and how long it takes.' ) ) ) ), 'soft', true ) ) ),
		)
	),
	'portfolio'  => $kit(
		__( 'Portfolio', 'mantrabrain-starter-sites' ),
		'portfolio',
		__( 'For designers, architects and photographers: the work first, few words.', 'mantrabrain-starter-sites' ),
		'studio',
		'portfolio',
		array(
			$page(
				'home',
				'Work',
				array(
					$with( array( 'titles' => 125, 'bottom' => 24 ), $s( 'hero-plain', array( 'eyebrow' => '{tagline}', 'title' => 'Quiet spaces, clear lines', 'text' => 'Design for homes, studios and small public places.' ), 'light' ) ),
					$s( 'portfolio-grid', array( 'eyebrow' => '', 'title' => '' ), '', true ),
					$s( 'portfolio-feature', array( 'photo' => 'skyline', 'button' => 'Ask about this project', 'button_url' => 'page:contact' ), '', true ),
				)
			),
			$page( 'about', 'About', array( $s( 'about-split', array( 'eyebrow' => 'About', 'title' => 'I like it simple', 'text' => 'I plan rooms that are easy to live in: good light, few materials, and a place for everything. What is not needed, I leave out.', 'text2' => 'I work alone and with people I have known for years, on a few projects at a time. So you always talk to the person who draws.', 'photo' => 'studio', 'button' => '' ), '', true ), $s( 'services-list', array( 'eyebrow' => 'What I do', 'title' => '', 'items' => $items( $service, array( array( 'Design', 'From the first sketch to drawings a builder can work with.', '', '', '' ), array( 'Guidance on site', 'I come by, answer questions and see that it turns out as planned.', '', '', '' ), array( 'Advice', 'Two hours, your floor plan and a pencil.', '', '', '' ) ) ) ), 'soft' ) ) ),
			$page( 'contact', 'Contact', array( $form( 'Project', array( 'eyebrow' => '', 'title' => 'Tell me about your project', 'text' => 'A few lines are enough. I read everything myself.' ), array( array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ), array( 'longtext', 'What do you have in mind?' ), array( 'coming', 'When should it be ready?', false ) ) ) ) ),
		)
	),
	'trades'     => $kit(
		__( 'Trades and home services', 'mantrabrain-starter-sites' ),
		'trades',
		__( 'For builders, painters, electricians and cleaners. The phone number is never far.', 'mantrabrain-starter-sites' ),
		'sunny',
		'trades',
		array(
			$page(
				'home',
				'Home',
				array(
					$s( 'hero-split', array( 'title' => 'Done properly, and on the day we said', 'text' => 'Repairs, renovation and everything around the house, in your area.', 'button' => 'Call {phone}', 'button_url' => 'tel:{phone}', 'button2' => 'Ask for a price', 'button2_url' => 'page:contact', 'photo' => 'tools' ), 'brand' ),
					$s( 'services-cards', array( 'eyebrow' => '', 'title' => 'What we do', 'text' => '', 'items' => $items( $service, array( array( 'Repairs', 'Small jobs are welcome. We bring the tools and take the dust away.', '', '', '' ), array( 'Renovation', 'One room or the whole house, with a fixed plan and one contact person.', '', '', '' ), array( 'Maintenance', 'A regular visit, so that small things never become large ones.', '', '', '' ) ) ) ) ),
					$s( 'features-steps', array( 'eyebrow' => '', 'title' => 'Three steps, no surprises', 'items' => $items( $reason, array( array( 'You call', 'Tell us what it is about. A photo helps.' ), array( 'We come and look', 'You get a price in writing before anything begins.' ), array( 'We do it', 'And leave the place as clean as we found it.' ) ) ) ) ),
					$s( 'testimonials-cards', array(), '', true ),
					$s( 'cta-banner', array( 'title' => 'Something broken?', 'text' => '{hours}', 'button' => 'Call {phone}', 'button_url' => 'tel:{phone}' ), 'brand' ),
				),
				'Repairs, renovation and maintenance around the house.'
			),
			$page( 'services', 'Services', array( $s( 'hero-plain', array( 'title' => 'Services', 'text' => 'If it is not on the list, just ask.' ) ), $s( 'services-list', array( 'eyebrow' => '', 'title' => '' ), '', true ), $s( 'faq-split', array(), '', true ) ) ),
			$page( 'work', 'Our work', array( $s( 'hero-plain', array( 'title' => 'Our work', 'text' => 'A few houses we have been in.' ) ), $s( 'portfolio-grid', array( 'eyebrow' => '', 'title' => '' ), '', true ) ) ),
			$page( 'contact', 'Contact', array( $form( 'Price', array( 'eyebrow' => '', 'title' => 'Ask for a price', 'text' => 'Write what needs doing and where. We call you back.', 'button' => 'Ask for a price', 'thanks' => 'Thank you. We will look at it and call you.' ), array( array( 'person', 'Your name', true, true ), array( 'tel', 'Phone', true, true ), array( 'mail', 'Email', false ), array( 'longtext', 'What needs doing, and where?' ), array( 'select', 'When should it start?', false, false, 'As soon as possible<br>In the next three months<br>Later' ), array( 'file', 'A photo, if you have one', false ) ) ) ) ),
		)
	),
	'school'     => $kit(
		__( 'School and courses', 'mantrabrain-starter-sites' ),
		'education',
		__( 'Courses, how lessons work, and answers for parents and students.', 'mantrabrain-starter-sites' ),
		'coast',
		'school',
		array(
			$page(
				'home',
				'Home',
				array(
					$s( 'hero-split', array( 'title' => 'Learn it once, and learn it well', 'text' => 'Small groups, patient teachers and lessons that fit into a normal week.', 'button' => 'See the courses', 'button_url' => 'page:courses', 'button2' => 'Ask a question', 'button2_url' => 'page:contact', 'photo' => 'library' ), 'soft' ),
					$s( 'features-grid', array( 'eyebrow' => '', 'title' => 'How we teach', 'items' => $items( $reason, array( array( 'Small groups', 'Everybody gets a turn, in every lesson.' ), array( 'Time for questions', 'Nobody has to pretend to have understood.' ), array( 'Steady progress', 'Short exercises between the lessons keep it fresh.' ) ) ) ) ),
					$s( 'services-photos', array( 'eyebrow' => '', 'title' => 'Find your course', 'items' => $items( $service, array( array( 'For beginners', 'No knowledge needed. We begin at the very start.', 'classroom', 'More', 'page:courses' ), array( 'For those who go on', 'You know the basics and want to feel safe with them.', 'studio', 'More', 'page:courses' ), array( 'One to one', 'Your topic, your pace, your time.', 'desk', 'More', 'page:courses' ) ) ) ), 'soft' ),
					$s( 'cta-banner', array( 'title' => 'Not sure which course is right?', 'text' => 'Tell us what you know already, and we will say where to begin.', 'button' => 'Write to us', 'button_url' => 'page:contact' ) ),
				),
				'Courses in small groups, for beginners and for those who go on.'
			),
			$page( 'courses', 'Courses', array( $s( 'hero-plain', array( 'title' => 'Courses', 'text' => 'All courses begin with a free trial lesson.' ) ), $s( 'pricing-cards', array( 'eyebrow' => '', 'title' => '', 'text' => '', 'items' => $items( array( 'title', 'price', 'period', 'text', 'points', 'button', 'url' ), array( array( 'Beginners', '$120', 'a course', 'Eight evenings', "Up to 10 people\nBook included\nTrial lesson", 'Join', 'page:contact' ), array( 'Next steps', '$150', 'a course', 'Ten evenings', "Up to 8 people\nBook included\nCertificate", 'Join', 'page:contact' ), array( 'One to one', '$35', 'an hour', 'When it suits you', "Your own topic\nOn site or online\nBook single hours", 'Ask', 'page:contact' ) ) ) ), '', true ), $s( 'faq-list', array(), 'soft', true ) ) ),
			$page( 'about', 'About', array( $s( 'hero-plain', array( 'title' => 'About the school', 'text' => 'Who teaches here, and what we believe in.' ) ), $s( 'about-split', array( 'eyebrow' => '', 'title' => 'Everybody can learn it', 'text' => 'Some people need an example, others a drawing, and some have to try it three times. In a small group there is time for all of them.', 'text2' => 'Our teachers work in the field they teach. They know which parts are hard, because they found them hard themselves.', 'photo' => 'classroom', 'button' => '' ), '', true ), $s( 'team-cards', array(), 'soft', true ) ) ),
			$page( 'contact', 'Contact', array( $form( 'Course', array( 'title' => 'Ask us or sign up', 'text' => 'By phone, by email or in person before a lesson.' ), array( array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ), array( 'short', 'Which course is it about?', false ), array( 'longtext', 'Your question' ) ) ) ) ),
		)
	),
	'travel'     => $kit(
		__( 'Travel and tours', 'mantrabrain-starter-sites' ),
		'travel',
		__( 'Large photos, tours and an answer to every question before the trip.', 'mantrabrain-starter-sites' ),
		'night',
		'travel',
		array(
			$page(
				'home',
				'Home',
				array(
					$with( array( 'align' => 'left', 'titles' => 118, 'height' => '760px', 'bg' => array( 'kind' => 'photo', 'x' => 50, 'y' => 32, 'veil' => 40 ) ), $s( 'hero-cover', array( 'title' => 'Go where the road ends', 'text' => 'Guided walks and trips in small groups, planned by people who live here.', 'button' => 'See the tours', 'button_url' => 'page:tours', 'button2' => 'Ask us', 'button2_url' => 'page:contact', 'photo' => 'peak' ) ) ),
					$s( 'services-photos', array( 'eyebrow' => '', 'title' => 'Three ways to begin', 'items' => $items( $service, array( array( 'Mountain walk', 'Long views, slow steps and a night under the stars.', 'ridge', 'More', 'page:tours' ), array( 'Waterfalls', 'A day through the forest, with a cold bath at the end.', 'waterfall', 'More', 'page:tours' ), array( 'Along the coast', 'Beaches, fishing villages and salt on the skin.', 'beach', 'More', 'page:tours' ) ) ) ), '', true ),
					$s( 'features-photo', array( 'eyebrow' => '', 'title' => 'You walk, we take care of the rest', 'items' => $items( $reason, array( array( 'Small groups', 'You will know every name by the evening.' ), array( 'Local guides', 'They know the paths, the weather and the best tea.' ), array( 'Everything planned', 'Beds, meals and transport are arranged before you arrive.' ) ) ), 'photo' => 'hills' ) ),
					$s( 'cta-photo', array( 'title' => 'Tell us how you like to travel', 'text' => 'We send you two or three ideas that fit.', 'button' => 'Write to us', 'button_url' => 'page:contact', 'photo' => 'ridge' ) ),
				),
				'Guided walks and trips in small groups.'
			),
			$page( 'tours', 'Tours', array( $s( 'hero-plain', array( 'title' => 'Tours', 'text' => 'All tours can be booked for a group of your own.' ) ), $s( 'pricing-cards', array( 'eyebrow' => '', 'title' => '', 'text' => '', 'items' => $items( array( 'title', 'price', 'period', 'text', 'points', 'button', 'url' ), array( array( 'Waterfalls', '$90', 'per person', 'One day', "Guide\nLunch\nTransport", 'Ask for a date', 'page:contact' ), array( 'Mountain walk', '$480', 'per person', 'Five days', "Guide\nAll meals\nFour nights", 'Ask for a date', 'page:contact' ), array( 'Along the coast', '$350', 'per person', 'Three days', "Guide\nBreakfast\nTwo nights", 'Ask for a date', 'page:contact' ) ) ) ), '', true ), $s( 'faq-list', array( 'items' => $items( $reason, array( array( 'How fit do I have to be?', 'Say here how far you walk in a day and how steep it is.' ), array( 'What do I have to bring?', 'List the most important things.' ), array( 'What if the weather is bad?', 'Say here when you change the route or the date.' ) ) ) ), 'soft', true ) ) ),
			$page( 'about', 'About', array( $s( 'about-split', array( 'title' => 'We show you the paths we walk ourselves', 'text' => 'We grew up here. We know which path is quiet in the morning, where the view is best, and who makes the soup you will talk about at home.', 'text2' => 'We keep the groups small, pay our guides fairly and leave the places as we found them, so that we can come back.', 'photo' => 'hills', 'button' => '' ), '', true ), $s( 'team-cards', array( 'title' => 'Your guides' ), 'soft', true ) ) ),
			$page( 'contact', 'Contact', array( $form( 'Trip', array( 'title' => 'Plan your trip', 'text' => 'Tell us when, how many you are, and what you like.', 'button' => 'Send my wishes', 'thanks' => 'Thank you. We think about it and write to you with a plan.' ), array( array( 'coming', 'Day you leave', false, true ), array( 'amount', 'How many people?', true, true ), array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ), array( 'longtext', 'What would you like to see and do?' ) ) ) ) ),
		)
	),
	'landing'    => $kit(
		__( 'One page for one offer', 'mantrabrain-starter-sites' ),
		'landing',
		__( 'A single page for a campaign, a product or an event. Your other pages stay as they are.', 'mantrabrain-starter-sites' ),
		'cloud',
		'landing',
		array(
			$page(
				'home',
				'Offer',
				array(
					$with( array( 'bg' => array( 'kind' => 'gradient', 'from' => 'soft', 'to' => 'base', 'angle' => 180 ) ), $s( 'hero-split', array( 'title' => 'One clear promise, in one sentence', 'text' => 'Then say for whom it is and what is better afterwards.', 'button' => 'I want that', 'button_url' => 'page:home#ask', 'button2' => '', 'button2_url' => '', 'photo' => 'desk' ), '', true ) ),
					$s( 'features-grid', array( 'eyebrow' => '', 'title' => 'What you get', 'items' => $items( $reason, array( array( 'First benefit', 'Say what is easier, faster or nicer.' ), array( 'Second benefit', 'One sentence is enough.' ), array( 'Third benefit', 'Leave out what is only a feature.' ) ) ) ), '', true ),
					$s( 'testimonials-large', array(), '', true ),
					$s( 'faq-list', array(), '', true ),
					$with( array( 'anchor' => 'ask' ), array( 'section' => 'form-plain', 'sample' => true ) + $form( 'Offer', array( 'eyebrow' => '', 'title' => 'Ready?', 'text' => 'Say here what happens next, and how soon.', 'button' => 'I want that' ), array( array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ), array( 'longtext', 'What should we know?', false ) ), 'soft' ) ),
				)
			),
		),
		array( 'scope' => 'page' )
	),
);

// More of them, one file for each kind of website. They use the short forms above and return the same kind of list.
foreach ( glob( __DIR__ . '/kits/*.php' ) as $file ) {
	$kits += require $file;
}

return $kits;
