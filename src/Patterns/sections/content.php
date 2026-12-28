<?php
/**
 * Sections that tell what the business is and does.
 *
 * @package Mantrio
 */

use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Fields as F;

defined( 'ABSPATH' ) || exit;

$services = array(
	array( 'First service', 'Say what the customer gets and how it helps them.', 'desk', 'Learn more', 'page:services' ),
	array( 'Second service', 'Keep it to one or two sentences, in simple words.', 'flatlay', 'Learn more', 'page:services' ),
	array( 'Third service', 'Mention what makes your way of doing it different.', 'succulent', 'Learn more', 'page:services' ),
);

$service_fields = array(
	'title'  => F::text(),
	'text'   => F::long(),
	'photo'  => F::photo(),
	'button' => F::text(),
	'url'    => F::url(),
);

$reasons = array(
	array( 'You talk to the person who does the work', 'No call centre and no handovers. Questions get an answer the same day.' ),
	array( 'Clear prices before we start', 'You get a written offer first, and it does not change on the way.' ),
	array( 'Made to last', 'We choose solutions that still work well in a few years.' ),
	array( 'Help afterwards', 'When something comes up later, you know whom to call.' ),
);

// The first letters of a name. "Dr" and "Prof" are no names.
$letters = static function ( $name ) {
	$plain = trim( preg_replace( '/\{\{.*?\}\}|[^\p{L}\p{M}\p{N}\s.-]+/u', '', wp_strip_all_tags( $name ) ) );
	$words = array_values(
		array_filter(
			preg_split( '/[\s.]+/u', $plain ),
			static function ( $word ) {
				return '' !== trim( $word, '-' ) && ! preg_match( '/^(?:dr|dra|prof|professor|doctor|doktor|mr|mrs|ms|miss|mx|sir|herr|frau|hr|fr|mme|mlle|sr|sra|srta|dott|dipl|ing|med|dent|vet|jur|phd|msc|bsc|mba|rn|md|dds|د|أ|م)$/iu', $word );
			}
		)
	);
	$words = 1 < count( $words ) ? array( $words[0], end( $words ) ) : $words;

	return implode(
		'',
		array_map(
			static function ( $word ) {
				return mb_strtoupper( mb_substr( ltrim( $word, '-' ), 0, 1 ) );
			},
			$words
		)
	);
};

// People on a website with rhythm: without photos a list with large names, else photos, and a quiet ground where one is missing.
$people = static function ( $items, $t ) use ( $letters ) {
	$photos = array_filter( array_column( $items, 'photo' ) );
	$boxes  = array();
	$rows   = '';
	// Two wide photos would be too high as squares.
	$ratio  = 4 < count( $items ) && count( $items ) % 3 ? '4/3' : '1/1';

	foreach ( $items as $item ) {
		if ( ! $photos ) {
			$rows .= Blocks::columns(
				array(
					array( $t->title( $item['name'], 'name', 3, false, '2px' ) . $t->text( $item['role'], 'm', false, '0', 'accent' ), array( 'width' => '46%' ) ),
					array( $t->text( $item['text'], 'l' ), array( 'width' => '54%' ) ),
				),
				array(
					'className' => 'mantrio-near',
					'style'     => array(
						'spacing' => array( 'padding' => array( 'top' => '26px', 'bottom' => '26px' ), 'margin' => array( 'top' => '0', 'bottom' => '0' ) ),
						'border'  => array( 'top' => array( 'color' => $t->color['line'], 'width' => '1px', 'style' => 'solid' ) ),
					),
				)
			);
			continue;
		}

		$mark  = $letters( $item['name'] );
		$photo = $item['photo'] ? Blocks::image( $item['photo'], $ratio, $t->radius() ) : Blocks::group(
			'' === $mark ? '' : Blocks::paragraph( $mark, array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => '0', 'bottom' => '0' ) ), 'color' => array( 'text' => $t->color['text'] ), 'typography' => array( 'fontSize' => 'clamp(40px,4.4vw,56px)', 'fontWeight' => '300', 'lineHeight' => '1' ) ) ) ),
			array(
				'className' => 'mantrio-tile' . ( '4/3' === $ratio ? ' is-flat' : '' ),
				'style'     => array( 'color' => array( 'background' => $t->color['card'] ), 'border' => array( 'radius' => $t->radius() ), 'dimensions' => array( 'minHeight' => '200px' ) ),
			)
		);

		$boxes[] = $photo . Blocks::group( $t->title( $item['name'], 's', 3, false, '2px' ) . $t->text( $item['role'], 's', false, '10px', 'accent' ) . $t->text( $item['text'], 's' ), array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '16px' ) ) ) ) );
	}

	return $photos ? Blocks::grid( $boxes, 4 === count( $boxes ) ? 4 : 3 ) : $rows;
};

return array(
	'about-split'       => array(
		'title'       => __( 'Story next to a photo', 'mantrabrain-starter-sites' ),
		'category'    => 'about',
		'description' => __( 'A photo on the left, your story on the right.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge(
			F::intro( 'About us', 'A small team that cares about the details', 'Write how it all began, what you believe in and how you work today. People like to know who they are dealing with.' ),
			array( 'text2' => F::long( 'A second paragraph can say where you work and who your customers are.' ) ),
			F::buttons( 'More about us', 'page:about' ),
			array( 'photo' => F::photo( 'corner' ) )
		),
		'render'      => static function ( $d, $t ) {
			return $t->section(
				Blocks::columns(
					array(
						array( Blocks::image( $d['photo'], '4/5', $t->radius() ), array( 'width' => '44%' ) ),
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ) . $t->text( $d['text'], 'l', false, '18px' ) . $t->text( $d['text2'] ) . $t->buttons( $d ), array( 'width' => '56%', 'style' => array( 'spacing' => array( 'padding' => array( 'left' => 'clamp(0px,6vw - 48px,48px)' ) ) ) ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
	'about-columns'     => array(
		'title'       => __( 'Title left, text right', 'mantrabrain-starter-sites' ),
		'category'    => 'about',
		'description' => __( 'A calm layout for a longer text.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge(
			F::intro( 'Our story', 'It began with one simple idea', 'Tell the story behind the business. When did it start, and why? What was hard, and what are you proud of?' ),
			array( 'text2' => F::long( 'Go on with what you do today, and what will stay the same tomorrow.' ) )
		),
		'render'      => static function ( $d, $t ) {
			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'] ), array( 'width' => '42%' ) ),
						array( $t->text( $d['text'], 'l', false, '18px' ) . $t->text( $d['text2'] ), array( 'width' => '58%' ) ),
					),
					array( 'className' => 'mantrio-near' )
				)
			);
		},
	),
	'about-photos'      => array(
		'title'       => __( 'Story with two photos', 'mantrabrain-starter-sites' ),
		'category'    => 'about',
		'description' => __( 'Your story above a pair of photos.', 'mantrabrain-starter-sites' ),
		'tone'        => 'soft',
		'fields'      => array_merge(
			F::intro( 'About us', 'Come in and look around', 'Describe the place, the mood and what people can expect when they visit.' ),
			array( 'photo' => F::photo( 'studio' ), 'photo2' => F::photo( 'pots' ) )
		),
		'render'      => static function ( $d, $t ) {
			return $t->section(
				$t->intro( $d, true ) . Blocks::columns(
					array(
						array( Blocks::image( $d['photo'], '16/10', $t->radius() ), array( 'width' => '62%' ) ),
						array( Blocks::image( $d['photo2'], '1/1', $t->radius() ), array( 'width' => '38%' ) ),
					)
				)
			);
		},
	),
	'services-cards'    => array(
		'title'       => __( 'Boxes', 'mantrabrain-starter-sites' ),
		'category'    => 'services',
		'description' => __( 'Each service in a box of its own.', 'mantrabrain-starter-sites' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'What we do', 'How we can help you', 'A short sentence that ties your services together.' ), array( 'items' => F::items( $service_fields, $services, 9 ) ) ),
		'render'      => static function ( $d, $t ) {
			$cards = array();
			foreach ( $d['items'] as $item ) {
				$cards[] = $t->card( $t->title( $item['title'], 'm', 3 ) . $t->text( $item['text'] ) . $t->link( $item['button'], $item['url'] ), '32px' );
			}

			return $t->section( $t->intro( $d ) . Blocks::grid( $cards, 4 === count( $cards ) ? 2 : 3 ) );
		},
	),
	'services-photos'   => array(
		'title'       => __( 'Photos with text', 'mantrabrain-starter-sites' ),
		'category'    => 'services',
		'description' => __( 'A photo for each service, with a few words under it.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( F::intro( 'What we do', 'Services made for you', '' ), array( 'items' => F::items( $service_fields, $services, 9 ) ) ),
		'render'      => static function ( $d, $t ) {
			$cards = array();
			foreach ( $d['items'] as $item ) {
				$cards[] = Blocks::image( $item['photo'], '4/3', $t->radius() ) . Blocks::group( $t->title( $item['title'], 'm', 3 ) . $t->text( $item['text'] ) . $t->link( $item['button'], $item['url'] ), array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '20px' ) ) ) ) );
			}

			return $t->section( $t->intro( $d ) . Blocks::grid( $cards, 4 === count( $cards ) ? 2 : 3 ) );
		},
	),
	'services-list'     => array(
		'title'       => __( 'Rows', 'mantrabrain-starter-sites' ),
		'category'    => 'services',
		'description' => __( 'One service in each row, good for many services.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( F::intro( 'Services', 'Everything we offer', '' ), array( 'items' => F::items( $service_fields, $services, 12 ) ) ),
		'render'      => static function ( $d, $t ) {
			$rows = '';
			foreach ( $d['items'] as $item ) {
				$rows .= Blocks::columns(
					array(
						array( $t->title( $item['title'], 'm', 3, false, '0' ), array( 'width' => '40%' ) ),
						array( $t->text( $item['text'] ) . $t->link( $item['button'], $item['url'] ), array( 'width' => '60%' ) ),
					),
					array(
						'className' => 'mantrio-near',
						'style'     => array(
							'spacing' => array( 'padding' => array( 'top' => '28px', 'bottom' => '28px' ), 'margin' => array( 'top' => '0', 'bottom' => '0' ) ),
							'border'  => array( 'top' => array( 'color' => $t->color['line'], 'width' => '1px', 'style' => 'solid' ) ),
						),
					)
				);
			}

			return $t->section( $t->intro( $d ) . $rows );
		},
	),
	'features-grid'     => array(
		'title'       => __( 'Reasons in columns', 'mantrabrain-starter-sites' ),
		'category'    => 'features',
		'description' => __( 'Short reasons, two or four next to each other.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge( F::intro( 'Why us', 'Reasons to choose {name}', '' ), array( 'items' => F::items( array( 'title' => F::text(), 'text' => F::long() ), $reasons, 8 ) ) ),
		'render'      => static function ( $d, $t ) {
			$boxes = array();
			foreach ( $d['items'] as $item ) {
				$boxes[] = Blocks::group(
					$t->title( $item['title'], 's', 3 ) . $t->text( $item['text'] ),
					array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '22px' ) ), 'border' => array( 'top' => array( 'color' => $t->color['accent'], 'width' => '2px', 'style' => 'solid' ) ) ) )
				);
			}

			return $t->section( $t->intro( $d ) . Blocks::grid( $boxes, 0 === count( $boxes ) % 3 ? 3 : ( count( $boxes ) < 4 ? max( 1, count( $boxes ) ) : 4 ) ) );
		},
	),
	'features-photo'    => array(
		'title'       => __( 'Reasons next to a photo', 'mantrabrain-starter-sites' ),
		'category'    => 'features',
		'description' => __( 'A photo on the right and your reasons on the left.', 'mantrabrain-starter-sites' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'Why us', 'What you can count on', '' ), array( 'items' => F::items( array( 'title' => F::text(), 'text' => F::long() ), array_slice( $reasons, 0, 3 ), 6 ), 'photo' => F::photo( 'pots' ) ) ),
		'render'      => static function ( $d, $t ) {
			$list = '';
			foreach ( $d['items'] as $item ) {
				$list .= Blocks::group(
					$t->title( $item['title'], 's', 3, false, '6px' ) . $t->text( $item['text'] ),
					array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '18px', 'bottom' => '18px' ), 'margin' => array( 'top' => '0', 'bottom' => '0' ) ), 'border' => array( 'top' => array( 'color' => $t->color['line'], 'width' => '1px', 'style' => 'solid' ) ) ) )
				);
			}

			return $t->section(
				Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'l', 2, false, '16px' ) . $t->text( $d['text'], 'l', false, '20px' ) . $list, array( 'width' => '54%' ) ),
						array( Blocks::image( $d['photo'], '4/5', $t->radius() ), array( 'width' => '46%' ) ),
					),
					array( 'vertical' => 'center' )
				)
			);
		},
	),
	'features-steps'    => array(
		'title'       => __( 'Steps', 'mantrabrain-starter-sites' ),
		'category'    => 'features',
		'description' => __( 'How it works, one step after the other.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge(
			F::intro( 'How it works', 'Three steps to get started', '' ),
			array(
				'items' => F::items(
					array( 'title' => F::text(), 'text' => F::long() ),
					array( array( 'We talk', 'You tell us what you need. It takes about twenty minutes and costs nothing.' ), array( 'You get an offer', 'We write down what we will do, by when, and what it costs.' ), array( 'We get to work', 'You see the progress on the way and can still change your mind on the details.' ) ),
					6
				),
			)
		),
		'render'      => static function ( $d, $t ) {
			$steps = array();
			foreach ( $d['items'] as $i => $item ) {
				$steps[] = ( isset( Blocks::$rules['steps'] ) ? $t->step( $i + 1 ) : $t->badge( (string) ( $i + 1 ) ) ) . $t->title( $item['title'], 'm', 3 ) . $t->text( $item['text'] );
			}

			return $t->section( $t->intro( $d ) . Blocks::grid( $steps, 4 === count( $steps ) ? 4 : 3 ) );
		},
	),
	'portfolio-grid'    => array(
		'title'       => __( 'Photos in a grid', 'mantrabrain-starter-sites' ),
		'category'    => 'portfolio',
		'description' => __( 'Your work as photos with a title.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge(
			F::intro( 'Our work', 'Selected projects', '' ),
			array(
				'items' => F::items(
					array( 'photo' => F::photo(), 'title' => F::text(), 'text' => F::text(), 'url' => F::url() ),
					array( array( 'house', 'House by the park', 'Interior', '' ), array( 'tower', 'North tower', 'Facade', '' ), array( 'studio', 'Shared studio', 'Workspace', '' ), array( 'corner', 'Sunny corner', 'Interior', '' ) ),
					12
				),
				'zoom'  => array( 'type' => 'toggle', 'default' => true, 'help' => __( 'Not for photos with a link.', 'mantrabrain-starter-sites' ) ),
			),
			F::buttons( '', '' )
		),
		'render'      => static function ( $d, $t ) {
			$boxes = array();
			foreach ( $d['items'] as $item ) {
				$title   = $item['url'] && $item['title'] ? '<a href="' . esc_url( $item['url'] ) . '">' . $item['title'] . '</a>' : $item['title'];
				$boxes[] = Blocks::image( $item['photo'], '4/3', $t->radius(), $d['zoom'] && ! $item['url'] ) . Blocks::group( $t->title( $title, 's', 3, false, '2px' ) . $t->text( $item['text'], 's' ), array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '14px' ) ) ) ) );
			}

			return $t->section( $t->intro( $d ) . Blocks::grid( $boxes, 0 === count( $boxes ) % 3 ? 3 : 2 ) . $t->buttons( $d, true, '48px' ) );
		},
	),
	'portfolio-feature' => array(
		'title'       => __( 'One project in detail', 'mantrabrain-starter-sites' ),
		'category'    => 'portfolio',
		'description' => __( 'A wide photo with a title, a text and a button.', 'mantrabrain-starter-sites' ),
		'tone'        => 'soft',
		'fields'      => array_merge( F::intro( 'In focus', 'A project we are proud of', 'What was the task, what did you do, and what is better now?' ), F::buttons( 'See the project', '' ), array( 'photo' => F::photo( 'house' ) ) ),
		'render'      => static function ( $d, $t ) {
			return $t->section(
				Blocks::image( $d['photo'], '16/9', $t->radius() ) . Blocks::columns(
					array(
						array( $t->eyebrow( $d['eyebrow'] ) . $t->title( $d['title'], 'l', 2, false, '0' ), array( 'width' => '50%' ) ),
						array( $t->text( $d['text'], 'l' ) . $t->buttons( $d, false, '22px' ), array( 'width' => '50%' ) ),
					),
					array( 'style' => array( 'spacing' => array( 'margin' => array( 'top' => 'clamp(24px,3vw,40px)' ) ) ) )
				)
			);
		},
	),
	'team-cards'        => array(
		'title'       => __( 'People in boxes', 'mantrabrain-starter-sites' ),
		'category'    => 'team',
		'description' => __( 'Name, role and a sentence for each person. Photos are optional.', 'mantrabrain-starter-sites' ),
		'fields'      => array_merge(
			F::intro( 'Team', 'The people behind {name}', '' ),
			array(
				'items' => F::items(
					array( 'photo' => F::photo(), 'name' => F::text(), 'role' => F::text(), 'text' => F::long() ),
					array( array( '', 'First name', 'Founder', 'Takes care of new projects and good coffee.' ), array( '', 'Second name', 'Design', 'Finds the simple answer to a hard question.' ), array( '', 'Third name', 'Customer care', 'Knows every customer by name.' ) ),
					12
				),
			)
		),
		'render'      => static function ( $d, $t ) use ( $people ) {
			if ( isset( Blocks::$rules['steps'] ) ) {
				return $t->section( $t->intro( $d ) . $people( $d['items'], $t ) );
			}

			$cards = array();
			foreach ( $d['items'] as $item ) {
				$plain   = trim( preg_replace( '/\{\{.*?\}\}|[^\p{L}\p{M}\p{N}\s]+/u', '', wp_strip_all_tags( $item['name'] ) ) );
				$letters = implode(
					'',
					array_map(
						static function ( $word ) {
							return mb_strtoupper( mb_substr( $word, 0, 1 ) );
						},
						array_slice( preg_split( '/\s+/', $plain ), 0, 2 )
					)
				);
				$top     = $item['photo'] ? Blocks::image( $item['photo'], '1/1', $t->radius() ) : ( $letters ? $t->badge( $letters, true ) : '' );
				$words   = $t->title( $item['name'], 's', 3, false, '2px' ) . $t->text( $item['role'], 's', false, '10px', 'accent' ) . $t->text( $item['text'], 's' );
				$cards[] = $item['photo'] ? $top . Blocks::group( $words, array( 'style' => array( 'spacing' => array( 'padding' => array( 'top' => '16px' ) ) ) ) ) : $t->card( $top . $words, '26px' );
			}

			return $t->section( $t->intro( $d ) . Blocks::grid( $cards, 4 === count( $cards ) ? 4 : 3 ) );
		},
	),
);
