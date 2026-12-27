<?php
/**
 * An event, a practice, a club, a guest house and a shop with many products.
 *
 * Read by kits.php, which holds the short forms used here.
 *
 * @package Blocklify
 */

defined( 'ABSPATH' ) || exit;

$around = static function ( $header, $button, $url, $footer, $tones, $fields = array() ) {
	return array(
		'header' => array( 'section' => $header, 'data' => array_merge( array( 'button' => $button, 'button_url' => $url ), $fields ), 'fill' => true, 'design' => $tones[0] ? array( 'tone' => $tones[0] ) : array() ),
		'footer' => array( 'section' => $footer, 'data' => array(), 'fill' => true, 'design' => array( 'tone' => $tones[1] ) ),
	);
};

$slot = array( 'time', 'title', 'text', 'button', 'url' );
$shop = \Blocklify\Shop\Shop::active();

return array(
	'event'      => $kit(
		__( 'Event or conference', 'mantrabrain-starter-sites' ),
		'event',
		__( 'Date, programme, speakers, tickets and how to get there.', 'mantrabrain-starter-sites' ),
		'poster',
		'event',
		array(
			$page(
				'home',
				'Home',
				array(
					$s( 'hero-facts', array( 'eyebrow' => 'Date and town', 'title' => 'One day, one topic', 'text' => 'Talks in the morning, workshops in the afternoon, and enough time in between.', 'button' => 'Get a ticket', 'button_url' => 'page:tickets', 'button2' => 'See the programme', 'button2_url' => 'page:programme', 'items' => $items( array( 'number', 'label' ), array( array( '9:00', 'doors open' ), array( '3', 'speakers' ), array( '4', 'workshops to choose from' ) ) ) ), 'brand', true ),
					$s( 'features-grid', array( 'eyebrow' => '', 'title' => 'What to expect', 'items' => $items( $reason, array( array( 'Short talks', 'Twenty minutes each, with time for questions.' ), array( 'Small workshops', 'You try it yourself instead of only watching.' ), array( 'Long breaks', 'The best talks happen next to the coffee.' ) ) ) ) ),
					$s( 'programme-list', array( 'eyebrow' => '', 'title' => 'The day at a glance', 'items' => $items( $slot, array( array( '9:00', 'Doors open', 'Coffee, tea and time to say hello.', '', '' ), array( '10:00', 'Opening talk', 'What the day is about and who is here.', '', '' ), array( '13:30', 'Workshops', 'Small groups. You choose on the day.', '', '' ), array( '17:00', 'Evening together', 'Something to eat, something to drink, and no more slides.', '', '' ) ) ) ), 'soft', true ),
					$s( 'team-cards', array( 'eyebrow' => '', 'title' => 'Who you will hear', 'text' => '', 'items' => $items( array( 'photo', 'name', 'role', 'text' ), array( array( '', 'First name', 'Opening talk', 'One sentence about this person and the topic.' ), array( '', 'Second name', 'Workshop', 'Say what people can do afterwards that they could not do before.' ), array( '', 'Third name', 'Closing talk', 'A question that everybody takes home.' ) ) ) ), '', true ),
					$with( array( 'swap' => true ), $s( 'about-split', array( 'eyebrow' => '', 'title' => 'Easy to get to', 'text' => 'Say here where it is, how far it is from the station, and what people find around it.', 'text2' => '', 'button' => 'How to find us', 'button_url' => 'page:venue', 'photo' => 'tower' ), 'soft', true ) ),
					$s( 'cta-banner', array( 'title' => 'Will you be there?', 'text' => 'The room is not endless. A ticket makes sure there is a chair for you.', 'button' => 'Get a ticket', 'button_url' => 'page:tickets' ) ),
				),
				'Talks, workshops and time to meet: programme, speakers and tickets.'
			),
			$page( 'programme', 'Programme', array( $s( 'hero-plain', array( 'title' => 'Programme', 'text' => 'Small changes are possible. This page always has the latest plan.' ) ), $s( 'programme-list', array( 'eyebrow' => '', 'title' => '' ), '', true ), $s( 'faq-split', array( 'button_url' => 'page:venue' ), 'soft', true ) ) ),
			$page( 'tickets', 'Tickets', array( $s( 'hero-plain', array( 'title' => 'Tickets', 'text' => 'Food and drinks are part of every ticket.' ) ), $s( 'pricing-cards', array( 'eyebrow' => '', 'title' => '', 'text' => '', 'items' => $items( array( 'title', 'price', 'period', 'text', 'points', 'button', 'url' ), array( array( 'Early', '$60', 'per person', 'For those who decide soon', "All talks\nOne workshop\nFood and drinks", 'Ask for a ticket', 'page:venue' ), array( 'Regular', '$80', 'per person', 'Until the day itself', "All talks\nOne workshop\nFood and drinks", 'Ask for a ticket', 'page:venue' ), array( 'Group', '$300', 'for five', 'Bring your team', "All talks\nTwo workshops\nA table together", 'Ask for a ticket', 'page:venue' ) ) ) ), '', true ) ) ),
			$page( 'venue', 'Venue and contact', array( $s( 'contact-photo', array( 'eyebrow' => '', 'title' => 'How to find us', 'text' => 'Write here which train or bus to take, where to park, and which door is open.', 'photo' => 'tower' ), '', true ), $s( 'contact-form', array( 'title' => 'Ask us anything' ) ) ) ),
		),
		$around( 'top-bar', 'Get a ticket', 'page:tickets', 'bottom-columns', array( '', 'dark' ) )
	),
	'practice'   => $kit(
		__( 'Practice and health', 'mantrabrain-starter-sites' ),
		'health',
		__( 'For doctors, dentists, therapists and vets: opening hours, services and how to get an appointment.', 'mantrabrain-starter-sites' ),
		'coast',
		'practice',
		array(
			$page(
				'home',
				'Home',
				array(
					$s( 'hero-split', array( 'eyebrow' => '{hours}', 'title' => 'We take time for you', 'text' => 'A practice where somebody listens first, explains in plain words and calls you back.', 'button' => 'Ask for an appointment', 'button_url' => 'page:contact', 'button2' => 'Call {phone}', 'button2_url' => 'tel:{phone}', 'photo' => 'corner' ) ),
					$s( 'services-cards', array( 'eyebrow' => '', 'title' => 'What we do here', 'text' => '', 'items' => $items( $service, array( array( 'Check-ups', 'Regular visits, so that small things stay small.', '', 'All services', 'page:services' ), array( 'Treatment', 'We explain what is possible, and you decide with us.', '', 'All services', 'page:services' ), array( 'Aftercare', 'How you are doing afterwards matters as much as the visit itself.', '', 'All services', 'page:services' ) ) ) ) ),
					$s( 'features-steps', array( 'eyebrow' => 'Your first visit', 'title' => 'What happens when you come', 'items' => $items( $reason, array( array( 'You call or write', 'Tell us briefly what it is about, so that we plan enough time.' ), array( 'We meet', 'Bring earlier letters and a list of what you take.' ), array( 'You know what comes next', 'You leave with a plan, also in writing if you like.' ) ) ) ) ),
					$s( 'team-cards', array( 'eyebrow' => '', 'title' => 'Who looks after you', 'text' => '', 'items' => $items( array( 'photo', 'name', 'role', 'text' ), array( array( '', 'First name', 'Practice owner', 'Say what this person is good at and when to find them here.' ), array( '', 'Second name', 'Treatment', 'One sentence is enough. Patients like to know who is coming in.' ), array( '', 'Third name', 'Front desk', 'Finds a time for you, also on a full day.' ) ) ) ), 'soft', true ),
					$s( 'contact-details', array( 'eyebrow' => '', 'title' => 'Hours and way here', 'text' => 'In an emergency, call the emergency number of your country at once.' ), 'brand' ),
				),
				'Services, opening hours and appointments.'
			),
			$page( 'services', 'Services', array( $s( 'hero-plain', array( 'title' => 'Services', 'text' => 'If you are not sure whether we are the right place, call us.' ) ), $s( 'services-list', array( 'eyebrow' => '', 'title' => '' ), '', true ), $s( 'faq-list', array( 'eyebrow' => '', 'title' => 'Questions before a visit', 'items' => $items( $reason, array( array( 'What should I bring?', 'Your insurance card, earlier letters and a list of the medicine you take.' ), array( 'What if I cannot come?', 'Tell us a day before, so that somebody else can have the time.' ), array( 'Can I come without an appointment?', 'Write here how you handle this.' ) ) ) ), 'soft', true ) ) ),
			$page( 'team', 'Team', array( $s( 'hero-plain', array( 'title' => 'Our team', 'text' => 'Faces and names, so that you know who you will meet.' ) ), $s( 'team-cards', array( 'eyebrow' => '', 'title' => '', 'text' => '' ), '', true ), $s( 'about-split', array( 'eyebrow' => 'The practice', 'title' => 'Quiet, bright and easy to reach', 'text' => 'Say here whether there is a lift, where to park, and how long people usually wait.', 'text2' => '', 'photo' => 'succulent', 'button' => '' ), 'soft', true ) ) ),
			$page( 'contact', 'Appointment', array( $form( 'Appointment', array( 'title' => 'Ask for an appointment', 'text' => 'We write or call to confirm the time. Please leave medical details for the call or the visit.', 'button' => 'Ask for an appointment', 'thanks' => 'Thank you. We will call or write to you to confirm the day and the time.' ), array( array( 'person', 'Your name', true, true ), array( 'tel', 'Phone', true, true ), array( 'mail', 'Email', false ), array( 'radio', 'Have you been here before?', true, false, 'Yes<br>No' ), array( 'coming', 'Which day suits you?', true, true ), array( 'radio', 'What time of day?', false, true, 'Morning<br>Afternoon' ) ) ), $s( 'contact-details', array( 'eyebrow' => '', 'title' => 'Other ways to reach us', 'text' => '' ), 'soft' ) ) ),
		),
		$around( 'top-contact', 'Appointment', 'page:contact', 'bottom-columns', array( '', 'soft' ) )
	),
	'club'       => $kit(
		__( 'Club, community or charity', 'mantrabrain-starter-sites' ),
		'community',
		__( 'What you stand for, dates, and an easy way to join or help.', 'mantrabrain-starter-sites' ),
		'garden',
		'club',
		array(
			$page(
				'home',
				'Home',
				array(
					$s( 'hero-photos', array( 'title' => 'Good things happen when people meet', 'text' => 'We are neighbours who do something together, every week and all year round. You are welcome, too.', 'button' => 'Join us', 'button_url' => 'page:join', 'button2' => 'Next dates', 'button2_url' => 'page:dates', 'photo' => 'hills', 'photo2' => 'library', 'photo3' => 'fruit' ) ),
					$s( 'about-split', array( 'eyebrow' => 'What we do', 'title' => 'Small steps, but every week', 'text' => 'Say here what you do, for whom, and what has changed because of it. Two honest sentences are better than a long mission statement.', 'text2' => '', 'button' => 'More about us', 'button_url' => 'page:about', 'photo' => 'pots' ), 'soft', true ),
					$s( 'programme-cards', array( 'eyebrow' => '', 'title' => 'Come along' ), '', true ),
					$s( 'services-list', array( 'eyebrow' => '', 'title' => 'Three ways to help', 'items' => $items( $service, array( array( 'Lend a hand', 'An hour a month already makes a difference.', '', 'Tell us when', 'page:join' ), array( 'Become a member', 'You support us all year and decide with us.', '', 'Join us', 'page:join' ), array( 'Give something', 'Money, tools or a room: ask us what is needed most right now.', '', 'Ask us', 'page:join' ) ) ) ), 'soft' ),
					$s( 'cta-banner', array( 'title' => 'Come and have a look first', 'text' => 'No form, no fee. Just say hello.', 'button' => 'Next dates', 'button_url' => 'page:dates' ) ),
				),
				'Who we are, when we meet, and how you can take part.'
			),
			$page( 'about', 'About us', array( $s( 'hero-plain', array( 'title' => 'About us', 'text' => 'How it began, and who is behind it.' ) ), $s( 'about-columns', array(), '', true ), $s( 'team-cards', array( 'eyebrow' => '', 'title' => 'People to talk to', 'text' => '' ), 'soft', true ) ) ),
			$page( 'dates', 'Dates', array( $s( 'hero-plain', array( 'title' => 'Dates', 'text' => 'Guests are welcome at all of them.' ) ), $s( 'programme-list', array( 'eyebrow' => '', 'title' => '', 'items' => $items( $slot, array( array( 'First Monday', 'Open evening', 'For everybody who wants to have a look first.', '', '' ), array( 'Every Thursday', 'Regular meeting', 'We plan, talk and get things done.', '', '' ), array( 'In spring', 'Day out', 'A whole day together, with something to eat.', '', '' ) ) ) ), '', true ) ) ),
			$page( 'join', 'Join us', array( $form( 'Join', array( 'title' => 'Join us', 'text' => 'Leave your name and a way to reach you. Somebody of us calls you back.', 'button' => 'I want to join', 'thanks' => 'Thank you. Somebody of us will call you soon.' ), array( array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ), array( 'tel', 'Phone', false ), array( 'longtext', 'What would you like to do with us?', false ) ) ), $s( 'faq-list', array( 'eyebrow' => '', 'title' => 'Good to know', 'items' => $items( $reason, array( array( 'What does it cost?', 'Write here what members pay, and what it is used for.' ), array( 'Do I have to know anything?', 'No. Somebody shows you everything.' ) ) ) ), 'soft', true ) ) ),
		),
		$around( 'top-bar', 'Join us', 'page:join', 'bottom-center', array( '', 'soft' ) )
	),
	'guesthouse' => $kit(
		__( 'Guest house and rooms', 'mantrabrain-starter-sites' ),
		'travel',
		__( 'Rooms with prices, what is around, and a way to ask for free dates.', 'mantrabrain-starter-sites' ),
		'kitchen',
		'guesthouse',
		array(
			$page(
				'home',
				'Home',
				array(
					$with( array( 'height' => '700px', 'bg' => array( 'kind' => 'photo', 'x' => 50, 'y' => 60, 'veil' => 40 ) ), $s( 'hero-cover', array( 'eyebrow' => '', 'title' => 'Wake up where it is quiet', 'text' => 'A few rooms, a long breakfast table and a view that makes you put the phone away.', 'button' => 'Ask for free dates', 'button_url' => 'page:contact', 'button2' => 'See the rooms', 'button2_url' => 'page:rooms', 'photo' => 'beach' ) ) ),
					$s( 'services-photos', array( 'eyebrow' => '', 'title' => 'Choose your corner', 'items' => $items( $service, array( array( 'The bright room', 'Morning sun and a table by the window.', 'corner', 'See all rooms', 'page:rooms' ), array( 'The garden room', 'A door of its own and plants all around.', 'pots', 'See all rooms', 'page:rooms' ), array( 'The large room', 'Space for four, with a long table to sit at.', 'house', 'See all rooms', 'page:rooms' ) ) ) ), '', true ),
					$s( 'about-photos', array( 'eyebrow' => '', 'title' => 'Breakfast until the last guest is awake', 'text' => 'Fresh buns, fruit and coffee. Tell us the evening before if there is something you do not eat.', 'photo' => 'buns', 'photo2' => 'fruit' ), 'soft' ),
					$s( 'features-photo', array( 'eyebrow' => '', 'title' => 'What to do here', 'items' => $items( $reason, array( array( 'Walk', 'Paths begin right behind the house.' ), array( 'Eat', 'We tell you where we go ourselves.' ), array( 'Do nothing', 'There are chairs for it.' ) ) ), 'photo' => 'hills' ), 'light' ),
					$s( 'cta-banner', array( 'title' => 'When would you like to come?', 'text' => 'Write us your dates. We answer ourselves.', 'button' => 'Ask for free dates', 'button_url' => 'page:contact' ) ),
				),
				'A small guest house: rooms, breakfast and what is around.'
			),
			$page( 'rooms', 'Rooms', array( $s( 'hero-plain', array( 'title' => 'Rooms and prices', 'text' => 'Breakfast, towels and internet are included.' ) ), $s( 'pricing-list', array( 'eyebrow' => '', 'title' => '', 'items' => $items( $price, array( array( 'The bright room', 'For two, with a table by the window', '$80' ), array( 'The garden room', 'For two, with a door of its own', '$95' ), array( 'The large room', 'For up to four', '$130' ) ) ) ), '', true ), $s( 'portfolio-wall', array( 'title' => 'A look inside' ), 'soft', true ) ) ),
			$page( 'contact', 'Free dates', array( $form( 'Stay', array( 'title' => 'Ask for free dates', 'text' => 'We look whether the room is free and write to you.', 'button' => 'Ask for these dates', 'thanks' => 'Thank you. We look whether the room is free and write to you.' ), array( array( 'coming', 'Day you arrive', true, true ), array( 'coming', 'Day you leave', true, true ), array( 'amount', 'How many people?', true, true ), array( 'tel', 'Phone', false, true ), array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ), array( 'longtext', 'Anything we should know?', false ) ) ), $s( 'contact-details', array( 'eyebrow' => '', 'title' => 'How to find us', 'text' => '' ), 'soft' ) ) ),
		),
		$around( 'top-center', 'Free dates', 'page:contact', 'bottom-columns', array( '', 'dark' ) )
	),
	'store'      => $kit(
		__( 'Shop with many products', 'mantrabrain-starter-sites' ),
		'store',
		__( 'Categories, new, popular and reduced products on the front page. For a shop people come back to.', 'mantrabrain-starter-sites' ),
		'clear',
		'store',
		array(
			$page(
				'home',
				'Home',
				array_merge(
					array( $s( 'hero-split', array( 'eyebrow' => 'New this week', 'title' => 'Good things for every day', 'text' => 'Chosen with care, sent within days, and easy to return.', 'button' => 'Go to the shop', 'button_url' => '{shop}', 'button2' => '', 'button2_url' => '', 'photo' => 'bowls' ) ) ),
					$shop ? array(
						$s( 'shop-categories', array( 'eyebrow' => '', 'title' => 'Find it by category' ) ),
						$s( 'shop-new', array( 'eyebrow' => '', 'title' => 'New in the shop' ), 'soft' ),
					) : array( $s( 'services-photos', array( 'eyebrow' => '', 'title' => 'What you find here', 'items' => $items( $service, array( array( 'Tableware', 'Bowls and plates for every day.', 'bowls', '', '' ), array( 'Vases', 'For one branch or a whole bunch.', 'vases', '', '' ), array( 'Plants', 'Easy ones, and a few for people with patience.', 'pots', '', '' ) ) ) ), '', true ) ),
					array( $s( 'cta-photo', array( 'title' => 'A present for somebody?', 'text' => 'We wrap it, add a card and send it for you.', 'button' => 'Write to us', 'button_url' => 'page:contact', 'photo' => 'vases' ) ) ),
					$shop ? array(
						$s( 'shop-sale', array( 'eyebrow' => '', 'title' => 'For a better price' ) ),
						$s( 'shop-popular', array( 'eyebrow' => '', 'title' => 'What others like' ), 'soft' ),
					) : array(),
					array( $s( 'features-grid', array( 'eyebrow' => '', 'title' => 'Good to know', 'items' => $items( $reason, array( array( 'Sent within days', 'You get a message when the parcel is on its way.' ), array( 'Easy to return', 'Write here how long people can send things back.' ), array( 'Real people', 'Questions are answered by somebody who knows the products.' ) ) ) ), '', true ) )
				),
				'New, popular and reduced products, and an easy way to find them.'
			),
			$page( 'help', 'Delivery and returns', array( $s( 'hero-plain', array( 'title' => 'Delivery and returns', 'text' => 'What it costs, how long it takes, and what to do if something does not fit.' ) ), $s( 'faq-list', array( 'eyebrow' => '', 'title' => '', 'items' => $items( $reason, array( array( 'How long does delivery take?', 'Write here how long a parcel takes, and to which countries you send.' ), array( 'What does it cost?', 'Write here what delivery costs, and from which amount it is free.' ), array( 'How can I send something back?', 'Write here how long people have, and who pays for the parcel.' ), array( 'How can I pay?', 'Write here which ways to pay you offer.' ) ) ) ), '', true ) ) ),
			$page( 'about', 'About us', array( $s( 'about-photos', array( 'eyebrow' => '', 'title' => 'Who chooses all this', 'photo' => 'studio', 'photo2' => 'vases' ), '', true ), $s( 'features-steps', array( 'eyebrow' => '', 'title' => 'From us to you', 'items' => $items( $reason, array( array( 'We choose', 'Only things we would keep ourselves.' ), array( 'We pack', 'In paper, not in plastic.' ), array( 'You unpack', 'And tell us if something is not right.' ) ) ) ), 'soft' ) ) ),
			$page( 'contact', 'Contact', array( $s( 'contact-details', array( 'eyebrow' => '', 'title' => 'Ask us', 'text' => 'Tell us your order number if it is about a parcel.' ) ), $form( 'Question', array( 'title' => 'Write to us' ), array( array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ), array( 'short', 'Order number, if you have one', false ), array( 'longtext', 'Your question' ) ), 'soft' ) ) ),
		),
		$around( 'top-bar', '', '', 'bottom-columns', array( '', 'dark' ), array( 'search' => true, 'links' => array( array( 'label' => 'Shop', 'url' => '{shop}' ) ) ) )
	),
);
