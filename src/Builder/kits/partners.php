<?php
/**
 * A tour operator with booking and an academy with lessons. They show the trips of Yatra and the courses of Sikshya.
 *
 * Without the plugin they are complete websites as well; the places for trips and courses then hold sections with words
 * and photos. Read by kits.php, which holds the short forms used here.
 *
 * @package Blocklify
 */

defined( 'ABSPATH' ) || exit;

$around = static function ( $header, $button, $url, $links, $tone ) {
	return array(
		'header' => array( 'section' => $header, 'data' => array( 'button' => $button, 'button_url' => $url, 'links' => $links, 'account' => true ), 'fill' => true, 'design' => array() ),
		'footer' => array( 'section' => 'bottom-columns', 'data' => array(), 'fill' => true, 'design' => array( 'tone' => $tone ) ),
	);
};

$trips   = \Blocklify\Partners\Partners::active( 'trips' );
$courses = \Blocklify\Partners\Partners::active( 'courses' );

// A search on a large photo needs something to find. Until then the website opens with words, so that visitors never meet a page without a beginning.
$found_trips   = $trips && \Blocklify\Design\Needs::is_met( 'trips' );
$found_courses = $courses && \Blocklify\Design\Needs::is_met( 'courses' );

$tours   = array( $s( 'services-photos', array( 'eyebrow' => '', 'title' => 'Where we go', 'items' => $items( $service, array( array( 'High paths', 'Five days on foot, with a warm bed every night.', 'ridge', 'Ask for dates', 'page:contact' ), array( 'Waterfalls', 'One long day, one good lunch, home before dark.', 'waterfall', 'Ask for dates', 'page:contact' ), array( 'Hill villages', 'Slow travel with people who live there.', 'hills', 'Ask for dates', 'page:contact' ) ) ) ), '', true ) );
$lessons = array( $s( 'services-photos', array( 'eyebrow' => '', 'title' => 'What you can learn', 'items' => $items( $service, array( array( 'For beginners', 'We begin at the very start.', 'classroom', 'Ask a question', 'page:contact' ), array( 'For your work', 'Short lessons you can use on Monday.', 'desk', 'Ask a question', 'page:contact' ), array( 'For fun', 'Because you always wanted to.', 'studio', 'Ask a question', 'page:contact' ) ) ) ), '', true ) );

return array(
	'tours'   => $kit(
		__( 'Tour operator with booking', 'mantrabrain-starter-sites' ),
		'travel',
		__( 'Search, destinations, trips with dates and prices, and booking on your own website.', 'mantrabrain-starter-sites' ),
		'coast',
		'tours',
		array(
			$page(
				'home',
				'Home',
				array_merge(
					array( $found_trips ? $s( 'trips-opening' ) : $s( 'hero-cover', array( 'eyebrow' => '', 'title' => 'Where would you like to wake up?', 'text' => 'Small groups, local guides, and a plan that leaves room for the weather.', 'button' => 'See our tours', 'button_url' => 'page:tours', 'button2' => '', 'button2_url' => '', 'photo' => 'ridge' ) ) ),
					$trips ? array( $s( 'trips-new', array( 'eyebrow' => '', 'title' => 'Our next departures' ) ), $s( 'trips-destinations', array( 'eyebrow' => '', 'count' => '3' ), 'soft' ) ) : $tours,
					array( $s( 'features-photo', array( 'eyebrow' => '', 'title' => 'You travel, we take care of the rest', 'photo' => 'hills', 'items' => $items( $reason, array( array( 'Small groups', 'You will know every name by the evening.' ), array( 'Local guides', 'They know the paths, the weather and the best soup.' ), array( 'One price', 'Beds, meals and transport are in it. What is not is written next to it.' ) ) ) ), 'light' ) ),
					$trips ? array( $s( 'trips-activities', array( 'eyebrow' => '', 'count' => '4' ) ) ) : array(),
					array(
						$s( 'testimonials-cards', array(), $trips ? 'light' : 'soft', true ),
						$s( 'cta-photo', array( 'title' => 'Not sure where to go?', 'text' => 'Tell us how many days you have and what you like. We answer with two or three ideas.', 'button' => 'Write to us', 'button_url' => 'page:contact', 'photo' => 'waterfall' ) ),
					)
				),
				'Guided tours in small groups, with dates and prices you can book online.'
			),
			$page(
				'tours',
				$trips ? 'Offers' : 'Tours',
				$trips ? array( $s( 'hero-plain', array( 'title' => 'Offers', 'text' => 'Trips that cost less for a while, and the ways to travel with us.' ) ), $s( 'trips-deals', array( 'eyebrow' => '', 'title' => 'Go now, pay less', 'count' => '6' ), 'light' ), $s( 'trips-groups', array( 'eyebrow' => '' ), 'soft' ) ) : array_merge( array( $s( 'hero-plain', array( 'title' => 'Tours', 'text' => 'Every tour can also be booked for a group of your own.' ) ) ), $tours )
			),
			$page( 'about', 'About us', array( $s( 'about-split', array( 'eyebrow' => '', 'title' => 'We started because we could not sit still', 'photo' => 'hills', 'button' => '' ), '', true ), $s( 'team-cards', array( 'eyebrow' => '', 'title' => 'Your guides' ), 'soft', true ) ) ),
			$page( 'good-to-know', 'Good to know', array( $s( 'hero-plain', array( 'title' => 'Good to know', 'text' => 'What people ask us before they pack.' ) ), $s( 'faq-list', array( 'eyebrow' => '', 'title' => '', 'items' => $items( $reason, array( array( 'What do I have to bring?', 'Write here what belongs in the bag, and what you lend.' ), array( 'What happens in bad weather?', 'Write here who decides, and what the other plan is.' ), array( 'Can I cancel?', 'Write here until when it is free, and what it costs later.' ), array( 'Do I need insurance?', 'Write here which one you ask for.' ) ) ) ), '', true ) ) ),
			$page( 'contact', 'Contact', array( $s( 'contact-details', array( 'eyebrow' => '', 'title' => 'Plan a trip with us', 'text' => 'By phone, by email, or with the form below.' ) ), $form( 'Trip', array( 'title' => 'Tell us what you have in mind' ), array( array( 'coming', 'Day you leave', false, true ), array( 'amount', 'How many people?', false, true ), array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ), array( 'longtext', 'What would you like to see and do?' ) ), 'soft' ) ) ),
		),
		array( 'plugins' => array( 'yatra' => array( 'name' => 'Yatra', 'slug' => 'yatra/yatra.php', 'required' => false, 'partner' => 'trips' ) ) )
			+ $around( 'top-bar', $trips ? 'Find a trip' : 'Plan a trip', $trips ? '{trips}' : 'page:contact', $trips ? array( array( 'label' => 'All trips', 'url' => '{trips}' ) ) : array(), 'dark' )
	),
	'academy' => $kit(
		__( 'Online academy', 'mantrabrain-starter-sites' ),
		'education',
		__( 'Courses with lessons, quizzes and certificates that people take on your own website.', 'mantrabrain-starter-sites' ),
		'plum',
		'academy',
		array(
			$page(
				'home',
				'Home',
				array_merge(
					array( $found_courses ? $s( 'courses-opening' ) : $s( 'hero-split', array( 'eyebrow' => '', 'title' => 'What would you like to be able to do?', 'text' => 'Lessons you take when you have time, with a teacher who answers.', 'button' => 'See the courses', 'button_url' => $courses ? '{courses}' : 'page:subjects', 'button2' => '', 'button2_url' => '', 'photo' => 'classroom' ) ) ),
					$courses ? array( $s( 'courses-new', array( 'eyebrow' => '', 'title' => 'Start this week' ) ), $s( 'courses-groups', array( 'eyebrow' => '' ), 'soft' ) ) : $lessons,
					array( $s( 'features-steps', array( 'eyebrow' => '', 'title' => 'How it works', 'items' => $items( $reason, array( array( 'Choose a course', 'Read what is in it, and look at the first lesson.' ), array( 'Learn in small steps', 'Each lesson is short. Stop when you like, and go on where you were.' ), array( 'Show what you can do', 'Answer the questions at the end, and keep the certificate.' ) ) ) ) ) ),
					$courses ? array( $s( 'courses-free' ) ) : array(),
					array(
						$s( 'testimonials-cards', array(), 'light', true ),
						$s( 'cta-banner', array( 'title' => 'One lesson is enough to know', 'text' => 'Begin with a free one. You need only an email address.', 'button' => $courses ? 'See all courses' : 'Write to us', 'button_url' => $courses ? '{courses}' : 'page:contact' ) ),
					)
				),
				'Online courses in short lessons, with a teacher who answers.'
			),
			$page(
				$courses ? 'join' : 'subjects',
				$courses ? 'Join' : 'Courses',
				$courses ? array( $s( 'hero-plain', array( 'title' => 'Join', 'text' => 'Open an account, choose a course, and begin when you have time.' ) ), $s( 'courses-join' ), $s( 'faq-list', array( 'eyebrow' => '', 'title' => 'Before you begin' ), 'soft', true ) ) : array_merge( array( $s( 'hero-plain', array( 'title' => 'Courses', 'text' => 'Every course begins with a lesson that costs nothing.' ) ) ), $lessons )
			),
			$page( 'teachers', 'Teachers', array( $s( 'team-cards', array( 'eyebrow' => '', 'title' => 'Who teaches here' ), '', true ), $s( 'about-split', array( 'eyebrow' => '', 'title' => 'We teach what we do every day', 'photo' => 'desk', 'button' => '' ), 'soft', true ) ) ),
			$page( 'contact', 'Contact', array( $s( 'contact-details', array( 'eyebrow' => '', 'title' => 'Ask us', 'text' => 'About a course, a payment or a certificate.' ) ), $s( 'contact-form', array( 'title' => 'Write to us' ), 'soft' ) ) ),
		),
		array( 'plugins' => array( 'sikshya' => array( 'name' => 'Sikshya', 'slug' => 'sikshya/sikshya.php', 'required' => false, 'partner' => 'courses' ) ) )
			+ $around( 'top-bar', $courses ? 'All courses' : 'Ask a question', $courses ? '{courses}' : 'page:contact', array(), 'dark' )
	),
);
