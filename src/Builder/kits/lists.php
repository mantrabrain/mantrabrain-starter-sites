<?php
/**
 * Websites around a list: homes, a directory of places, jobs.
 *
 * Until the launch the lists in them are samples; the launch makes the lists and says so before.
 *
 * @package Blocklify
 */

defined( 'ABSPATH' ) || exit;

$around = static function ( $top, $button, $url, $bottom, $tone, $top_tone = '' ) {
	return array(
		'header' => array( 'section' => $top, 'data' => array( 'button' => $button, 'button_url' => $url ), 'fill' => true, 'design' => $top_tone ? array( 'tone' => $top_tone ) : array() ),
		'footer' => array( 'section' => $bottom, 'data' => array(), 'fill' => true, 'design' => array( 'tone' => $tone ) ),
	);
};

return array(
	'homes'  => $kit(
		__( 'Real estate', 'mantrabrain-starter-sites' ),
		'listing',
		__( 'Houses, flats and offices with photos, prices and filters, and a page with a contact form for each.', 'mantrabrain-starter-sites' ),
		'clear',
		'homes',
		array(
			$page(
				'home',
				'Home',
				array(
					$with( array( 'align' => 'left', 'bg' => array( 'kind' => 'photo', 'x' => 60, 'y' => 40, 'veil' => 60 ) ), $s( 'hero-cover', array( 'eyebrow' => '', 'title' => 'Find a place that feels like yours', 'text' => 'Houses, flats and offices, shown the way they are. Look around, and come and see what you like.', 'button' => 'See all homes', 'button_url' => 'page:homes', 'button2' => 'Sell with us', 'button2_url' => 'page:sell', 'photo' => 'tower' ) ) ),
					$s( 'list-find', array( 'eyebrow' => '', 'title' => 'What are you looking for?', 'text' => '', 'list' => 'property' ) ),
					$s( 'list-cards', array( 'eyebrow' => '', 'title' => 'New on the market', 'text' => '', 'list' => 'property', 'count' => '3', 'button' => 'See all homes' ) ),
					$s( 'features-steps', array( 'eyebrow' => '', 'title' => 'From the first visit to the key', 'text' => '', 'items' => $items( $reason, array( array( 'Look around', 'Filter by place, price and size. Every home has its own page with all the facts.' ), array( 'Come and see', 'Write to us from the page of the home, and we find a time that suits you.' ), array( 'Decide in peace', 'You get the papers early and can ask everything before you sign.' ) ) ) ), 'soft' ),
					$s( 'cta-banner', array( 'eyebrow' => '', 'title' => 'Do you want to sell or let?', 'text' => 'Tell us about your home. We come by, have a look, and say honestly what we think.', 'button' => 'Write to us', 'button_url' => 'page:contact' ) ),
				),
				'Houses, flats and offices for sale and for rent.'
			),
			$page(
				'homes',
				'Homes',
				array( $s( 'list-search', array( 'eyebrow' => '', 'title' => 'Homes for sale and for rent', 'text' => '', 'list' => 'property', 'layout' => 'cards', 'count' => '12' ) ) ),
				'All homes, with filters for price, size and type.'
			),
			$page(
				'sell',
				'Sell',
				array(
					$s( 'hero-plain', array( 'eyebrow' => '', 'title' => 'Sell your home without the headache', 'text' => 'You know your home, we know the way to its next owner.' ) ),
					$s( 'about-split', array( 'eyebrow' => '', 'title' => 'What we do for you', 'text' => 'We take the photos, collect the papers, write the listing and answer the calls. You decide who may come and see your home, and when.', 'text2' => '', 'button' => 'Tell us about your home', 'button_url' => 'page:contact', 'photo' => 'corner' ) ),
					$s( 'faq-list', array(), '', true ),
				),
				'How we help you sell or let your home.'
			),
			$page(
				'contact',
				'Contact',
				array(
					$s( 'contact-form', array( 'eyebrow' => '', 'title' => 'Talk to us', 'text' => 'About a home you have seen here, or about your own.' ) ),
				),
				'How to reach us.',
				false
			),
		),
		$around( 'top-contact', 'Contact', 'page:contact', 'bottom-columns', 'dark' )
	),
	'places' => $kit(
		__( 'Town and business directory', 'mantrabrain-starter-sites' ),
		'listing',
		__( 'Restaurants, shops, practices: a guide people can search, with a page for each place.', 'mantrabrain-starter-sites' ),
		'garden',
		'places',
		array(
			$page(
				'home',
				'Home',
				array(
					$s( 'hero-cover', array( 'eyebrow' => '', 'title' => 'Good places, close by', 'text' => 'Where to eat, shop and get help in our town. All in one guide.', 'button' => 'See all places', 'button_url' => 'page:places', 'button2' => 'Add your business', 'button2_url' => 'page:join', 'photo' => 'skyline' ) ),
					$s( 'list-find', array( 'eyebrow' => '', 'title' => 'What do you need today?', 'text' => '', 'list' => 'place' ) ),
					$s( 'list-featured', array( 'eyebrow' => '', 'title' => 'Have you been here yet?', 'text' => '', 'list' => 'place', 'star' => false, 'count' => '4', 'button' => 'See all places' ), 'light' ),
					$s( 'cta-banner', array( 'eyebrow' => '', 'title' => 'Do you run a business here?', 'text' => 'Then people should find you here, too.', 'button' => 'Add your business', 'button_url' => 'page:join' ) ),
				),
				'A guide to restaurants, shops and services in our town.'
			),
			$page(
				'places',
				'Places',
				array( $s( 'list-search', array( 'eyebrow' => '', 'title' => 'All places', 'text' => '', 'list' => 'place', 'layout' => 'cards', 'count' => '12', 'order' => 'byname' ) ) ),
				'All places in one list, with search and filters.'
			),
			$page(
				'join',
				'Add your business',
				array(
					$s( 'hero-plain', array( 'eyebrow' => '', 'title' => 'Add your business', 'text' => 'Send us the facts and a photo, and we add your place to the guide.' ) ),
					$s( 'features-steps', array( 'eyebrow' => '', 'title' => 'How it works', 'text' => '', 'items' => $items( $reason, array( array( 'Write to us', 'Name, address, phone and opening hours are enough to begin.' ), array( 'We have a look', 'We check the facts and ask when something is missing.' ), array( 'You are in the guide', 'Your place gets its own page, and you tell us when something changes.' ) ) ) ) ),
					$form( 'New place', array( 'eyebrow' => '', 'title' => 'Tell us about your place', 'text' => '', 'button' => 'Send it' ), array( array( 'short', 'Name of the place' ), array( 'short', 'Address', false ), array( 'longtext', 'What is there, and when is it open?' ), array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ) ), 'soft' ),
				),
				'How your business gets into the guide.',
				false
			),
		),
		$around( 'top-bar', 'Add your business', 'page:join', 'bottom-columns', 'soft' )
	),
	'jobs'   => $kit(
		__( 'Job board', 'mantrabrain-starter-sites' ),
		'listing',
		__( 'Open positions of a region, a field or one company. Old ones leave the list by themselves.', 'mantrabrain-starter-sites' ),
		'coast',
		'jobs',
		array(
			$page(
				'home',
				'Home',
				array(
					$s( 'hero-split', array( 'eyebrow' => '', 'title' => 'Work you like to get up for', 'text' => 'Open jobs from employers around here. Every one says what you do, where, and until when you can apply.', 'button' => 'See all jobs', 'button_url' => 'page:jobs', 'button2' => '', 'button2_url' => '', 'photo' => 'studio' ), 'brand' ),
					$s( 'list-find', array( 'eyebrow' => '', 'title' => 'What would you like to do?', 'text' => '', 'list' => 'job' ), 'soft' ),
					$s( 'list-rows', array( 'eyebrow' => '', 'title' => 'New jobs', 'text' => '', 'list' => 'job', 'count' => '6', 'button' => 'See all jobs' ) ),
					$s( 'cta-banner', array( 'eyebrow' => '', 'title' => 'Are you looking for people?', 'text' => 'Tell us about the job, and we put it in the list.', 'button' => 'For employers', 'button_url' => 'page:employers' ), 'soft' ),
				),
				'Open jobs from employers around here.'
			),
			$page(
				'jobs',
				'Jobs',
				array( $s( 'list-filter', array( 'eyebrow' => '', 'title' => 'All open jobs', 'text' => '', 'list' => 'job', 'layout' => 'rows', 'count' => '12' ) ) ),
				'All open jobs, with search and filters.'
			),
			$page(
				'employers',
				'For employers',
				array(
					$s( 'about-split', array( 'eyebrow' => '', 'title' => 'Find people from around here', 'text' => 'A good job ad says what someone does all day, not how dynamic the team is. We help you write it, and take it down when the date is over.', 'text2' => '', 'button' => '', 'button_url' => '', 'photo' => 'lounge' ) ),
					$form( 'New job', array( 'eyebrow' => '', 'title' => 'Send us your job', 'text' => 'We read it and put it on the list.', 'button' => 'Send it' ), array( array( 'short', 'What is the work?', true, true ), array( 'short', 'Where is it?', true, true ), array( 'longtext', 'What should people know and be able to do?' ), array( 'person', 'Your name', true, true ), array( 'mail', 'Email', true, true ) ), 'soft' ),
				),
				'How your open position gets into the list.',
				false
			),
		),
		$around( 'top-bar', 'For employers', 'page:employers', 'bottom-simple', 'dark' )
	),
);
