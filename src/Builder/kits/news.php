<?php
/**
 * News portals and blogs. Their pages are lists of posts, so they are never finished and never empty for long.
 *
 * Required inside kits.php, with its short forms.
 *
 * @package Blocklify
 */

defined( 'ABSPATH' ) || exit;

return array(
	'news' => $kit(
		__( 'News portal and magazine', 'mantrabrain-starter-sites' ),
		'magazine',
		__( 'A front page that fills itself: large story, categories, headlines and archives.', 'mantrabrain-starter-sites' ),
		'press',
		'news',
		array(
			$page(
				'home',
				'Home',
				array(
					$s( 'news-line' ),
					array( 'design' => array( 'space' => 'small' ) ) + $s( 'news-lead' ),
					array( 'design' => array( 'tone' => 'soft', 'space' => 'small' ) ) + $s( 'news-topic', array( 'title' => '', 'topic' => 'top:1' ) ),
					array( 'design' => array( 'space' => 'small' ) ) + $s( 'news-columns', array( 'topics' => array( array( 'topic' => 'top:2' ), array( 'topic' => 'top:3' ), array( 'topic' => 'top:4' ) ), 'count' => '4' ) ),
					array( 'design' => array( 'space' => 'small' ) ) + $s( 'news-list', array( 'title' => 'More stories', 'count' => '6' ) ),
				)
			),
			$page( 'latest', 'Latest', array( $s( 'news-grid', array( 'title' => 'Latest stories', 'count' => '12', 'pages' => 'numbers' ) ) ), 'All stories, the newest first.' ),
			$page(
				'about',
				'About us',
				array(
					$s( 'hero-plain', array( 'title' => 'Who writes here', 'text' => 'Say what you report on, for whom, and who pays for it. Readers trust a paper that tells them.' ), '', true ),
					$s( 'team-cards', array( 'title' => 'The newsroom' ), 'soft', true ),
				)
			),
			$page( 'contact', 'Contact', array( $s( 'contact-form', array( 'title' => 'Tell us what we should look into', 'text' => 'Do you know something others should know? Write to us. We read every message.' ) ) ) ),
		),
		array(
			'header' => array( 'section' => 'top-news', 'data' => array(), 'fill' => true ),
			'footer' => array( 'section' => 'bottom-columns', 'data' => array(), 'fill' => true, 'design' => array( 'tone' => 'dark' ) ),
		)
	),
	'blog' => $kit(
		__( 'Personal blog', 'mantrabrain-starter-sites' ),
		'blog',
		__( 'You, your stories below each other, and nothing in between.', 'mantrabrain-starter-sites' ),
		'paper',
		'blog',
		array(
			$page(
				'home',
				'Home',
				array(
					$s( 'hero-plain', array( 'eyebrow' => '', 'title' => 'I write about what I see on the way', 'text' => 'Say in two sentences who you are and what people find here. They decide quickly whether to stay.', 'button' => '', 'button2' => '' ), '', true ),
					array( 'design' => array( 'space' => 'small' ) ) + $s( 'news-journal', array( 'count' => '5', 'pages' => 'older' ) ),
				)
			),
			$page(
				'about',
				'About me',
				array(
					$s( 'about-split', array( 'eyebrow' => '', 'title' => 'Hello, I am {name}', 'text' => 'Tell where you live, what you do when you are not writing, and why you began.', 'text2' => '', 'button' => 'Write to me', 'button_url' => 'page:contact', 'photo' => 'corner' ), '', true ),
				)
			),
			$page( 'contact', 'Contact', array( $s( 'contact-form', array( 'title' => 'Write to me', 'text' => 'Questions, ideas, or just a hello.' ) ) ) ),
		),
		array(
			'header' => array( 'section' => 'top-center', 'data' => array( 'button' => '', 'search' => true ), 'fill' => true ),
			'footer' => array( 'section' => 'bottom-center', 'data' => array(), 'fill' => true, 'design' => array( 'tone' => 'soft' ) ),
		)
	),
);
