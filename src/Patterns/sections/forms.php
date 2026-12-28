<?php
/**
 * Forms people put together themselves: bookings, quotes, sign-ups.
 *
 * @package Mantrio
 */

use Mantrio\Forms\Form;
use Mantrio\Forms\Questions;
use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Fields as F;
use Mantrio\Patterns\Library;

defined( 'ABSPATH' ) || exit;

$starts = Questions::starts();

/** Words of a ready form, for a preset. */
$preset = static function ( $slug, $data ) use ( $starts ) {
	$start = $starts[ $slug ];

	return array( $start['title'], $start['text'], $data + array( 'fields' => $start['fields'], 'button' => $start['button'], 'thanks' => $start['thanks'], 'formname' => $start['title'] ) );
};

$form = static function ( $d, $t, $more = array() ) {
	return Form::of_section( $d, $t->name, Library::plain( preg_replace( '/\{\{.*?\}\}/', '', $d['email'] ) ), $more );
};

$card = static function ( $d, $t ) use ( $form ) {
	return $t->card( $form( $d, $t ), 'clamp(20px,3vw,34px)', array( 'color' => array( 'text' => $t->color( 'heading' ) ) ) );
};

return array(
	'form-plain'  => array(
		'title'       => __( 'Form below a title', 'mantrabrain-starter-sites' ),
		'category'    => 'forms',
		'description' => __( 'Any form with its own questions: a quote, a review, an application. Answers arrive by mail and under Messages.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( F::intro( '', 'Tell us what you need', '' ), Questions::fields( 'quote' ) ),
		'presets'     => array(
			'quote'    => $preset( 'quote', array( 'title' => 'Ask for a quote', 'text' => 'Tell us what you have in mind. You get a price without any obligation.' ) ),
			'feedback' => $preset( 'feedback', array( 'title' => 'How was it?', 'text' => 'Your answer helps us to get better.' ) ),
			'job'      => $preset( 'job', array( 'title' => 'Work with us', 'text' => 'A few words are enough. We are curious about you.' ) ),
			'review'   => $preset( 'review', array( 'title' => 'How was it with us?', 'text' => 'A few honest words help others to decide.' ) ),
			'contact'  => $preset( 'contact', array( 'title' => 'Write to us', 'text' => '' ) ),
		),
		'render'      => static function ( $d, $t ) use ( $card ) {
			return $t->section( Blocks::group( $t->intro( $d, true ) . $card( $d, $t ), array( 'layout' => array( 'type' => 'constrained', 'contentSize' => '680px' ) ) ) );
		},
	),
	'form-beside' => array(
		'title'       => __( 'Form next to a text', 'mantrabrain-starter-sites' ),
		'category'    => 'forms',
		'description' => __( 'Appointments, bookings, sign-ups: what it is about on the left, with points that help to decide, and the form on the right.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( F::intro( '', 'Book an appointment', '' ), array( 'points' => F::long( 'Choose a day that suits you<br>We confirm by email or phone<br>Changing the day is no problem' ) ), Questions::fields( 'appointment' ) ),
		'presets'     => array(
			'appointment' => $preset( 'appointment', array( 'title' => 'Ask for an appointment', 'text' => 'Tell us what it is about and when you have time. It is fixed as soon as we have confirmed it.' ) ),
		),
		'render'      => static function ( $d, $t ) use ( $card ) {
			$points = Blocks::items(
				Library::lines( $d['points'] ),
				array(
					'style' => array(
						'spacing'    => array( 'margin' => array( 'top' => '26px', 'bottom' => '0' ), 'padding' => array( 'left' => '20px' ) ),
						'color'      => array( 'text' => $t->color( 'text' ) ),
						'typography' => array( 'fontSize' => '17px', 'lineHeight' => '1.9' ),
					),
				)
			);

			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ) . $t->text( $d['text'], 'l' ) . $points, array( 'width' => '42%' ) ),
						array( $card( $d, $t ), array( 'width' => '58%' ) ),
					)
				)
			);
		},
	),
	'form-photo'  => array(
		'title'       => __( 'Form next to a photo', 'mantrabrain-starter-sites' ),
		'category'    => 'forms',
		'description' => __( 'For an event, a course or a visit: a photo that makes people look forward to it, and the form.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( F::intro( '', 'Come along', '' ), array( 'photo' => F::photo( 'lounge' ) ), Questions::fields( 'event' ) ),
		'presets'     => array(
			'event' => $preset( 'event', array( 'title' => 'Come along', 'text' => 'Tell us that you are coming, so that there is a chair for everybody.' ) ),
		),
		'render'      => static function ( $d, $t ) use ( $form ) {
			$words = $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ) . $t->text( $d['text'], 'l' );

			return $t->section(
				Blocks::columns(
					array(
						array( Blocks::image( $d['photo'], '3/4', $t->radius() ), array( 'width' => '44%' ) ),
						array( $words . Blocks::space( 24 ) . Blocks::group( $form( $d, $t ), array( 'style' => array( 'color' => array( 'text' => $t->color( 'heading' ) ) ) ) ), array( 'width' => '56%' ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
	'form-line'   => array(
		'title'       => __( 'Sign-up in one line', 'mantrabrain-starter-sites' ),
		'category'    => 'forms',
		'tone'        => 'soft',
		'description' => __( 'Newsletter: one field and the button next to it. Best with one or two questions.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( F::intro( '', 'News from us', '' ), Questions::fields( 'newsletter' ) ),
		'presets'     => array(
			'newsletter' => $preset( 'newsletter', array( 'title' => 'News from us, now and then', 'text' => 'What is new and what is coming, about once a month.' ) ),
		),
		'render'      => static function ( $d, $t ) use ( $form ) {
			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'm', 2 ) . $t->text( $d['text'] ), array( 'width' => '44%' ) ),
						array( Blocks::group( $form( $d, $t, array( 'inline' => true ) ), array( 'style' => array( 'color' => array( 'text' => $t->color( 'heading' ) ) ) ) ), array( 'width' => '56%' ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
);
