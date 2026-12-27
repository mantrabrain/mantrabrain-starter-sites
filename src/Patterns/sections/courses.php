<?php
/**
 * Sections for schools. They show the courses of Sikshya; lessons, quizzes and payments stay there.
 *
 * @package Blocklify
 */

use Blocklify\Design\Section;
use Blocklify\Partners\Courses;
use Blocklify\Partners\Partners;
use Blocklify\Blocks\Others;
use Blocklify\Patterns\Blocks;
use Blocklify\Patterns\Fields as F;
use Blocklify\Patterns\Library;

defined( 'ABSPATH' ) || exit;

$has      = static function () {
	return Partners::active( 'courses' );
};
$has_code = static function ( $code ) use ( $has ) {
	return static function () use ( $code, $has ) {
		return $has() && shortcode_exists( $code );
	};
};
$group    = array( 'type' => 'pick', 'from' => 'courses.group', 'default' => 0 );
$count    = array( 'type' => 'choice', 'choices' => array( '3', '4', '6', '8', '9', '12' ), 'default' => '6' );

/** Courses as cards. */
$grid = static function ( $d, $attrs = array() ) {
	$many = isset( $d['count'] ) ? (int) $d['count'] : 6;

	return Blocks::block( 'sikshya/course-grid', array_merge( array( 'perPage' => $many, 'columns' => $many % 4 ? 3 : 4 ), ! empty( $d['coursegroup'] ) ? array( 'categories' => array( $d['coursegroup'] ) ) : array(), $attrs ) );
};

$search = Blocks::block( 'sikshya/course-search', array( 'className' => 'bk-partner-search' ) );

return array(
	'courses-opening'     => array(
		'title'       => __( 'Search for courses on a photo', 'mantrabrain-starter-sites' ),
		'category'    => 'courses',
		'description' => __( 'A large photo with the title and a search field for your courses.', 'mantrabrain-starter-sites' ),
		'when'        => $has,
		'needs'       => array( 'courses' ),
		'tone'        => 'dark',
		'cover'       => true,
		'fields'      => array_merge( F::intro( '', 'What would you like to be able to do?', 'Lessons you take when you have time, with a teacher who answers.' ), array( 'photo' => F::photo( 'classroom' ) ) ),
		'render'      => static function ( $d, $t ) use ( $search ) {
			$words = $t->eyebrow( $d['eyebrow'], true ) . $t->title( $d['title'], 'xl', 1, true ) . $t->text( $d['text'], 'l', true ) . $search;

			if ( ! $d['photo'] ) {
				return $t->section( $words );
			}

			return Section::on_photo(
				$t,
				$d['photo'],
				$words,
				array(
					'overlay'   => $t->color['background'],
					'dim'       => in_array( $t->name, array( 'light', 'soft' ), true ) ? 80 : 60,
					'height'    => 'large' === $t->design['space'] ? 720 : ( 'small' === $t->design['space'] ? 440 : 580 ),
					'align'     => 'full',
					'width'     => '820px',
					'className' => 'bk-section',
					'padding'   => array( 'top' => $t->space(), 'bottom' => $t->space(), 'left' => '24px', 'right' => '24px' ),
				)
			);
		},
	),
	'courses-new'         => array(
		'title'       => __( 'Courses', 'mantrabrain-starter-sites' ),
		'category'    => 'courses',
		'description' => __( 'The newest courses, or those of one category.', 'mantrabrain-starter-sites' ),
		'when'        => $has,
		'needs'       => array( 'courses', 'filled' ),
		'fields'      => array_merge( F::intro( 'Courses', 'Start this week', '' ), array( 'coursegroup' => $group, 'count' => $count ), F::buttons( 'See all courses', '{courses}' ) ),
		'render'      => static function ( $d, $t ) use ( $grid ) {
			return $t->section( $t->intro( $d ) . $grid( $d ) . $t->buttons( $d, true, '32px' ) );
		},
	),
	'courses-free'        => array(
		'title'       => __( 'Free courses', 'mantrabrain-starter-sites' ),
		'category'    => 'courses',
		'description' => __( 'Courses that cost nothing, to get to know you.', 'mantrabrain-starter-sites' ),
		'when'        => $has,
		'needs'       => array( 'courses', 'filled' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'Free', 'Try a lesson first', '' ), array( 'count' => array( 'default' => '3' ) + $count ) ),
		'render'      => static function ( $d, $t ) use ( $grid ) {
			return $t->section( $t->intro( $d ) . $grid( $d, array( 'priceFilter' => 'free' ) ) );
		},
	),
	'courses-one'         => array(
		'title'       => __( 'One course beside your words', 'mantrabrain-starter-sites' ),
		'category'    => 'courses',
		'description' => __( 'Say why this course, and show its card next to it.', 'mantrabrain-starter-sites' ),
		'when'        => $has,
		'needs'       => array( 'courses' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'New', 'The course people ask for', 'Write here for whom it is and what they can do afterwards.' ), array( 'course' => array( 'type' => 'pick', 'from' => 'courses.items', 'default' => 0 ) ), F::buttons( 'See all courses', '{courses}' ) ),
		'render'      => static function ( $d, $t ) {
			$card = Blocks::block( 'sikshya/course-grid', array( 'perPage' => 1, 'columns' => 1, 'columnsTablet' => 1, 'includeIds' => array( $d['course'] ? $d['course'] : Courses::newest() ) ) + ( $d['course'] ? array() : array( 'className' => 'bk-newest' ) ) );

			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ) . $t->text( $d['text'], 'l' ) . $t->buttons( $d ), array( 'width' => '55%' ) ),
						array( $card, array( 'width' => '45%' ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
	'courses-groups'      => array(
		'title'       => __( 'Subjects', 'mantrabrain-starter-sites' ),
		'category'    => 'courses',
		'description' => __( 'The categories of your courses.', 'mantrabrain-starter-sites' ),
		'when'        => $has,
		'needs'       => array( 'courses' ),
		'fields'      => F::intro( 'Subjects', 'What do you want to learn?', '' ),
		'render'      => static function ( $d, $t ) {
			return $t->section( $t->intro( $d ) . Blocks::block( 'sikshya/course-categories', array( 'columns' => 4, 'limit' => 8 ) ) );
		},
	),
	'courses-search'      => array(
		'title'       => __( 'Search for courses', 'mantrabrain-starter-sites' ),
		'category'    => 'courses',
		'description' => __( 'A search field in a quiet section.', 'mantrabrain-starter-sites' ),
		'when'        => $has,
		'needs'       => array( 'courses' ),
		'tone'        => 'soft',
		'fields'      => F::intro( '', 'Find your course', '' ),
		'render'      => static function ( $d, $t ) use ( $search ) {
			return $t->section( $t->intro( $d, true ) . $search );
		},
	),
	'courses-join'        => array(
		'title'       => __( 'Join as a student or teacher', 'mantrabrain-starter-sites' ),
		'category'    => 'courses',
		'description' => __( 'Your words on one side, the form to open an account on the other.', 'mantrabrain-starter-sites' ),
		'when'        => $has,
		'needs'       => array( 'join' ),
		'fields'      => array_merge( F::intro( 'Join', 'Your place is free', 'Open an account, choose a course and begin today.' ), array( 'who' => array( 'type' => 'choice', 'choices' => array( 'student', 'instructor' ), 'default' => 'student' ) ) ),
		'render'      => static function ( $d, $t ) {
			$note = '';

			// The owner is signed in and would see no form.
			if ( Library::is_marked() ) {
				$note = $t->text( __( 'Visitors who are not signed in see the form here.', 'mantrabrain-starter-sites' ) );
			}

			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ) . $t->text( $d['text'], 'l' ), array( 'width' => '45%' ) ),
						array( Blocks::block( 'sikshya/registration', array( 'type' => $d['who'] ) ) . $note, array( 'width' => '55%' ) ),
					)
				)
			);
		},
	),
	'courses-levels'      => array(
		'title'       => __( 'Memberships', 'mantrabrain-starter-sites' ),
		'category'    => 'courses',
		'description' => __( 'The levels of Sikshya Pro with their prices and courses.', 'mantrabrain-starter-sites' ),
		'when'        => $has_code( 'sikshya_membership_levels' ),
		'fields'      => F::intro( 'Membership', 'All courses, one price', '' ),
		'render'      => static function ( $d, $t ) {
			$note = Library::is_marked() && '' === trim( Others::draw( array( 'part' => 'sikshya:levels' ) ) ) ? $t->text( __( 'Your membership levels stand here once you have made them in Sikshya Pro. Until then visitors do not see this section.', 'mantrabrain-starter-sites' ), 'm', true ) : '';

			return $t->section( $t->intro( $d, true ) . $note . Blocks::maybe( 'sikshya:levels' ) );
		},
	),
	'courses-leaderboard' => array(
		'title'       => __( 'Leaderboard', 'mantrabrain-starter-sites' ),
		'category'    => 'courses',
		'description' => __( 'The most eager students, from Sikshya Pro.', 'mantrabrain-starter-sites' ),
		'when'        => $has_code( 'sikshya_leaderboard' ),
		'tone'        => 'soft',
		'fields'      => F::intro( 'Students', 'Who is ahead this week', '' ),
		'render'      => static function ( $d, $t ) {
			$note = Library::is_marked() && '' === trim( Others::draw( array( 'part' => 'sikshya:leaderboard' ) ) ) ? $t->text( __( 'The list stands here once students have points. Until then visitors do not see this section.', 'mantrabrain-starter-sites' ) ) : '';

			return $t->section( $t->intro( $d ) . $note . Blocks::maybe( 'sikshya:leaderboard' ) );
		},
	),
);
