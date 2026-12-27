<?php
/**
 * Ready-made kinds of lists: homes, jobs, places and so on, each with the fields people expect and a few samples.
 *
 * A kind is only a start. Once a list is made, its names and fields belong to the owner and are changed in the studio.
 *
 * @package Blocklify
 */

namespace Blocklify\Lists;

defined( 'ABSPATH' ) || exit;

/**
 * Kinds class.
 */
final class Kinds {

	/**
	 * One field.
	 *
	 * @param string $label
	 * @param string $type  One of Values::types().
	 * @param string $where c: on the card, f: people can filter by it.
	 * @param array  $more  choices, unit.
	 * @return array
	 */
	private static function field( $label, $type, $where = '', $more = array() ) {
		return array_merge(
			array(
				'label'  => $label,
				'type'   => $type,
				'card'   => false !== strpos( $where, 'c' ),
				'filter' => false !== strpos( $where, 'f' ),
			),
			$more
		);
	}

	/**
	 * @return array[]
	 */
	public static function all() {
		static $all = null;

		if ( null !== $all ) {
			return $all;
		}

		$photos = self::field( __( 'More photos', 'mantrabrain-starter-sites' ), 'gallery' );
		$price  = __( 'Price', 'mantrabrain-starter-sites' );

		$all = array(
			'property' => array(
				'title'      => __( 'Properties', 'mantrabrain-starter-sites' ),
				'text'       => __( 'Houses, flats and land, for sale or for rent', 'mantrabrain-starter-sites' ),
				'icon'       => 'house',
				'one'        => __( 'Property', 'mantrabrain-starter-sites' ),
				'many'       => __( 'Properties', 'mantrabrain-starter-sites' ),
				'group'      => __( 'Type', 'mantrabrain-starter-sites' ),
				'groups'     => array( __( 'House', 'mantrabrain-starter-sites' ), __( 'Flat', 'mantrabrain-starter-sites' ), __( 'Office', 'mantrabrain-starter-sites' ), __( 'Land', 'mantrabrain-starter-sites' ) ),
				'ask'        => __( 'Ask about this property', 'mantrabrain-starter-sites' ),
				'fields'     => array(
					'offer'    => self::field( __( 'Offer', 'mantrabrain-starter-sites' ), 'choice', 'cf', array( 'choices' => array( __( 'For sale', 'mantrabrain-starter-sites' ), __( 'For rent', 'mantrabrain-starter-sites' ) ) ) ),
					'price'    => self::field( $price, 'price', 'cf' ),
					'beds'     => self::field( __( 'Bedrooms', 'mantrabrain-starter-sites' ), 'number', 'cf', array( 'unit' => __( 'bed', 'mantrabrain-starter-sites' ) ) ),
					'baths'    => self::field( __( 'Bathrooms', 'mantrabrain-starter-sites' ), 'number', 'c', array( 'unit' => __( 'bath', 'mantrabrain-starter-sites' ) ) ),
					'area'     => self::field( __( 'Living space', 'mantrabrain-starter-sites' ), 'number', 'cf', array( 'unit' => 'm²' ) ),
					'address'  => self::field( __( 'Address', 'mantrabrain-starter-sites' ), 'place', 'c' ),
					'features' => self::field( __( 'Features', 'mantrabrain-starter-sites' ), 'choices', 'f', array( 'choices' => array( __( 'Garden', 'mantrabrain-starter-sites' ), __( 'Balcony', 'mantrabrain-starter-sites' ), __( 'Parking', 'mantrabrain-starter-sites' ), __( 'Lift', 'mantrabrain-starter-sites' ), __( 'Furnished', 'mantrabrain-starter-sites' ) ) ) ),
					'built'    => self::field( __( 'Built in', 'mantrabrain-starter-sites' ), 'number' ),
					'free'     => self::field( __( 'Free from', 'mantrabrain-starter-sites' ), 'date' ),
					'photos'   => $photos,
				),
				'samples'    => array(
					array( 'Bright house with a dining hall', 'house', 0, array( 'offer' => 0, 'price' => 420000, 'beds' => 4, 'baths' => 3, 'area' => 210, 'address' => '12 Hill Road, Example Town', 'features' => array( 0, 2 ), 'built' => 2016, 'photos' => array( 'corner', 'pots', 'lounge' ) ) ),
					array( 'Sunny flat with a plant corner', 'corner', 1, array( 'offer' => 1, 'price' => 950, 'beds' => 2, 'baths' => 1, 'area' => 74, 'address' => '5 Market Street, Example Town', 'features' => array( 1, 4 ), 'built' => 1998, 'photos' => array( 'pots', 'succulent' ) ) ),
					array( 'Office floor with room for twenty', 'studio', 2, array( 'offer' => 1, 'price' => 2800, 'baths' => 2, 'area' => 320, 'address' => '1 Station Square, Example Town', 'features' => array( 2, 3 ), 'built' => 2009, 'photos' => array( 'lounge', 'desk' ) ) ),
					array( 'Flat high above the city', 'tower', 1, array( 'offer' => 0, 'price' => 310000, 'beds' => 3, 'baths' => 2, 'area' => 118, 'address' => '40 Tower Lane, Example Town', 'features' => array( 1, 2, 3 ), 'built' => 2021, 'photos' => array( 'skyline' ) ) ),
					array( 'Building land with a view of the hills', 'hills', 3, array( 'offer' => 0, 'price' => 96000, 'area' => 850, 'address' => 'Upper Meadow, Example Village' ) ),
					array( 'Small office with yellow chairs', 'lounge', 2, array( 'offer' => 1, 'price' => 640, 'baths' => 1, 'area' => 48, 'address' => '8 Mill Street, Example Town', 'features' => array( 2, 4 ), 'built' => 2004 ) ),
				),
			),
			'job'      => array(
				'title'   => __( 'Jobs', 'mantrabrain-starter-sites' ),
				'text'    => __( 'Open positions, with a date until when people can apply', 'mantrabrain-starter-sites' ),
				'icon'    => 'briefcase',
				'one'     => __( 'Job', 'mantrabrain-starter-sites' ),
				'many'    => __( 'Jobs', 'mantrabrain-starter-sites' ),
				'group'   => __( 'Field', 'mantrabrain-starter-sites' ),
				'groups'  => array( __( 'Office', 'mantrabrain-starter-sites' ), __( 'Kitchen and service', 'mantrabrain-starter-sites' ), __( 'Crafts', 'mantrabrain-starter-sites' ), __( 'Teaching', 'mantrabrain-starter-sites' ) ),
				'ask'     => __( 'Ask about this job', 'mantrabrain-starter-sites' ),
				'photo'   => false,
				'over'    => 'until',
				'fields'  => array(
					'company' => self::field( __( 'Employer', 'mantrabrain-starter-sites' ), 'text', 'c' ),
					'place'   => self::field( __( 'Place of work', 'mantrabrain-starter-sites' ), 'place', 'cf' ),
					'work'    => self::field( __( 'Hours', 'mantrabrain-starter-sites' ), 'choice', 'cf', array( 'choices' => array( __( 'Full time', 'mantrabrain-starter-sites' ), __( 'Part time', 'mantrabrain-starter-sites' ), __( 'For a limited time', 'mantrabrain-starter-sites' ), __( 'Internship', 'mantrabrain-starter-sites' ) ) ) ),
					'salary'  => self::field( __( 'Salary', 'mantrabrain-starter-sites' ), 'price', 'cf', array( 'unit' => __( 'a year', 'mantrabrain-starter-sites' ) ) ),
					'home'    => self::field( __( 'Can be done from home', 'mantrabrain-starter-sites' ), 'yes', 'f' ),
					'until'   => self::field( __( 'Apply until', 'mantrabrain-starter-sites' ), 'date', 'c' ),
					'apply'   => self::field( __( 'Apply here', 'mantrabrain-starter-sites' ), 'link' ),
				),
				'samples' => array(
					array( 'Baker for the early shift', '', 1, array( 'company' => 'Example Bakery', 'place' => 'Example Town', 'work' => 0, 'salary' => 34000, 'until' => '+45 days' ) ),
					array( 'Bookkeeper, three days a week', '', 0, array( 'company' => 'Example Office', 'place' => 'Example Town', 'work' => 1, 'salary' => 28000, 'home' => 1, 'until' => '+30 days' ) ),
					array( 'Carpenter for furniture and stairs', '', 2, array( 'company' => 'Example Workshop', 'place' => 'Example Village', 'work' => 0, 'salary' => 39000, 'until' => '+60 days' ) ),
					array( 'Teacher for evening classes', '', 3, array( 'company' => 'Example School', 'place' => 'Example Town', 'work' => 1, 'salary' => 21000, 'until' => '+25 days' ) ),
					array( 'Internship in the design team', '', 0, array( 'company' => 'Example Studio', 'place' => 'Example City', 'work' => 3, 'home' => 1, 'until' => '+50 days' ) ),
					array( 'Service for the summer season', '', 1, array( 'company' => 'Example Café', 'place' => 'Example Village', 'work' => 2, 'salary' => 26000, 'until' => '+75 days' ) ),
				),
			),
			'place'    => array(
				'title'   => __( 'Places and businesses', 'mantrabrain-starter-sites' ),
				'text'    => __( 'Restaurants, shops, doctors: a directory of a town or a field', 'mantrabrain-starter-sites' ),
				'icon'    => 'map-pin',
				'one'     => __( 'Place', 'mantrabrain-starter-sites' ),
				'many'    => __( 'Places', 'mantrabrain-starter-sites' ),
				'group'   => __( 'Kind', 'mantrabrain-starter-sites' ),
				'groups'  => array( __( 'Food and drink', 'mantrabrain-starter-sites' ), __( 'Shops', 'mantrabrain-starter-sites' ), __( 'Health', 'mantrabrain-starter-sites' ), __( 'Culture', 'mantrabrain-starter-sites' ) ),
				'ask'     => '',
				'fields'  => array(
					'level'    => self::field( __( 'Price level', 'mantrabrain-starter-sites' ), 'choice', 'cf', array( 'choices' => array( '$', '$$', '$$$' ) ) ),
					'address'  => self::field( __( 'Address', 'mantrabrain-starter-sites' ), 'place', 'c' ),
					'phone'    => self::field( __( 'Phone', 'mantrabrain-starter-sites' ), 'phone', 'c' ),
					'email'    => self::field( __( 'Email', 'mantrabrain-starter-sites' ), 'email' ),
					'website'  => self::field( __( 'Website', 'mantrabrain-starter-sites' ), 'link' ),
					'hours'    => self::field( __( 'Opening hours', 'mantrabrain-starter-sites' ), 'long' ),
					'features' => self::field( __( 'Good to know', 'mantrabrain-starter-sites' ), 'choices', 'f', array( 'choices' => array( __( 'No steps', 'mantrabrain-starter-sites' ), __( 'Parking', 'mantrabrain-starter-sites' ), __( 'Tables outside', 'mantrabrain-starter-sites' ), __( 'Dogs welcome', 'mantrabrain-starter-sites' ), __( 'Takes cards', 'mantrabrain-starter-sites' ) ) ) ),
					'photos'   => $photos,
				),
				'samples' => array(
					array( 'Example Kitchen', 'plate', 0, array( 'level' => 1, 'address' => '3 River Street, Example Town', 'phone' => '+1 555 0101', 'hours' => "Tuesday to Sunday, 12 to 22\nMonday closed", 'features' => array( 0, 2, 4 ), 'photos' => array( 'spicy', 'curry', 'table' ) ) ),
					array( 'Example Bakery', 'buns', 0, array( 'level' => 0, 'address' => '17 Church Lane, Example Town', 'phone' => '+1 555 0102', 'hours' => 'Monday to Saturday, 6 to 14', 'features' => array( 0, 4 ), 'photos' => array( 'fruit' ) ) ),
					array( 'Example Ceramics', 'vases', 1, array( 'level' => 2, 'address' => '9 Potter Row, Example Town', 'phone' => '+1 555 0103', 'hours' => 'Thursday to Saturday, 10 to 18', 'features' => array( 1, 4 ), 'photos' => array( 'bowls' ) ) ),
					array( 'Example Library', 'library', 3, array( 'level' => 0, 'address' => '2 School Square, Example Town', 'phone' => '+1 555 0104', 'hours' => 'Monday to Friday, 9 to 19', 'features' => array( 0, 1 ), 'photos' => array( 'classroom' ) ) ),
					array( 'Example Plant Shop', 'pots', 1, array( 'level' => 1, 'address' => '30 Garden Road, Example Village', 'phone' => '+1 555 0105', 'hours' => 'Every day, 9 to 18', 'features' => array( 1, 3, 4 ), 'photos' => array( 'succulent', 'corner' ) ) ),
					array( 'Example Practice', 'lounge', 2, array( 'level' => 1, 'address' => '1 Station Square, Example Town', 'phone' => '+1 555 0106', 'hours' => 'Monday to Friday, 8 to 17', 'features' => array( 0, 1 ) ) ),
				),
			),
			'event'    => array(
				'title'   => __( 'Events', 'mantrabrain-starter-sites' ),
				'text'    => __( 'Dates to come. Past ones leave the list by themselves', 'mantrabrain-starter-sites' ),
				'icon'    => 'calendar-days',
				'one'     => __( 'Event', 'mantrabrain-starter-sites' ),
				'many'    => __( 'Events', 'mantrabrain-starter-sites' ),
				'group'   => __( 'Kind', 'mantrabrain-starter-sites' ),
				'groups'  => array( __( 'Concert', 'mantrabrain-starter-sites' ), __( 'Talk', 'mantrabrain-starter-sites' ), __( 'Workshop', 'mantrabrain-starter-sites' ), __( 'Tour', 'mantrabrain-starter-sites' ) ),
				'ask'     => __( 'Ask about this event', 'mantrabrain-starter-sites' ),
				'over'    => 'ends',
				'order'   => 'soonest',
				'fields'  => array(
					'date'    => self::field( __( 'Day', 'mantrabrain-starter-sites' ), 'date', 'cf' ),
					'time'    => self::field( __( 'Time', 'mantrabrain-starter-sites' ), 'text', 'c' ),
					'ends'    => self::field( __( 'Last day, when it takes longer', 'mantrabrain-starter-sites' ), 'date' ),
					'place'   => self::field( __( 'Place', 'mantrabrain-starter-sites' ), 'place', 'c' ),
					'price'   => self::field( $price, 'price', 'c' ),
					'tickets' => self::field( __( 'Tickets', 'mantrabrain-starter-sites' ), 'link' ),
					'photos'  => $photos,
				),
				'samples' => array(
					array( 'Morning walk to the ridge', 'ridge', 3, array( 'date' => '+20 days', 'time' => '6:30', 'place' => 'Meeting point at the bus stop, Example Village', 'price' => 15 ) ),
					array( 'Evening of short talks', 'classroom', 1, array( 'date' => '+34 days', 'time' => '19:00', 'place' => 'Example School, Example Town' ) ),
					array( 'Pottery for beginners', 'bowls', 2, array( 'date' => '+48 days', 'time' => '10:00', 'place' => 'Example Workshop, Example Town', 'price' => 45 ) ),
				),
			),
			'car'      => array(
				'title'   => __( 'Cars', 'mantrabrain-starter-sites' ),
				'text'    => __( 'Used and new vehicles', 'mantrabrain-starter-sites' ),
				'icon'    => 'car',
				'one'     => __( 'Car', 'mantrabrain-starter-sites' ),
				'many'    => __( 'Cars', 'mantrabrain-starter-sites' ),
				'group'   => __( 'Shape', 'mantrabrain-starter-sites' ),
				'groups'  => array( __( 'Small car', 'mantrabrain-starter-sites' ), __( 'Family car', 'mantrabrain-starter-sites' ), __( 'Off-road', 'mantrabrain-starter-sites' ), __( 'Van', 'mantrabrain-starter-sites' ) ),
				'ask'     => __( 'Ask about this car', 'mantrabrain-starter-sites' ),
				'fields'  => array(
					'price'   => self::field( $price, 'price', 'cf' ),
					'make'    => self::field( __( 'Make', 'mantrabrain-starter-sites' ), 'text', 'cf' ),
					'year'    => self::field( __( 'Year', 'mantrabrain-starter-sites' ), 'number', 'cf' ),
					'distance' => self::field( __( 'Distance driven', 'mantrabrain-starter-sites' ), 'number', 'cf', array( 'unit' => 'km' ) ),
					'fuel'    => self::field( __( 'Fuel', 'mantrabrain-starter-sites' ), 'choice', 'cf', array( 'choices' => array( __( 'Petrol', 'mantrabrain-starter-sites' ), __( 'Diesel', 'mantrabrain-starter-sites' ), __( 'Hybrid', 'mantrabrain-starter-sites' ), __( 'Electric', 'mantrabrain-starter-sites' ) ) ) ),
					'gears'   => self::field( __( 'Gears', 'mantrabrain-starter-sites' ), 'choice', 'f', array( 'choices' => array( __( 'Manual', 'mantrabrain-starter-sites' ), __( 'Automatic', 'mantrabrain-starter-sites' ) ) ) ),
					'photos'  => $photos,
				),
				'samples' => array(
					array( 'Small car, one owner', '', 0, array( 'price' => 8900, 'make' => 'Example', 'year' => 2018, 'distance' => 62000, 'fuel' => 0, 'gears' => 0 ) ),
					array( 'Family car with a tow bar', '', 1, array( 'price' => 15400, 'make' => 'Example', 'year' => 2020, 'distance' => 48000, 'fuel' => 2, 'gears' => 1 ) ),
					array( 'Electric van for the city', '', 3, array( 'price' => 27900, 'make' => 'Example', 'year' => 2023, 'distance' => 19000, 'fuel' => 3, 'gears' => 1 ) ),
				),
			),
			'course'   => array(
				'title'   => __( 'Courses', 'mantrabrain-starter-sites' ),
				'text'    => __( 'Classes, trainings and workshops', 'mantrabrain-starter-sites' ),
				'icon'    => 'graduation-cap',
				'one'     => __( 'Course', 'mantrabrain-starter-sites' ),
				'many'    => __( 'Courses', 'mantrabrain-starter-sites' ),
				'group'   => __( 'Subject', 'mantrabrain-starter-sites' ),
				'groups'  => array( __( 'Languages', 'mantrabrain-starter-sites' ), __( 'Crafts', 'mantrabrain-starter-sites' ), __( 'Computers', 'mantrabrain-starter-sites' ) ),
				'ask'     => __( 'Ask about this course', 'mantrabrain-starter-sites' ),
				'fields'  => array(
					'level'  => self::field( __( 'For', 'mantrabrain-starter-sites' ), 'choice', 'cf', array( 'choices' => array( __( 'Beginners', 'mantrabrain-starter-sites' ), __( 'Some experience', 'mantrabrain-starter-sites' ), __( 'Advanced', 'mantrabrain-starter-sites' ) ) ) ),
					'price'  => self::field( $price, 'price', 'cf' ),
					'starts' => self::field( __( 'Starts', 'mantrabrain-starter-sites' ), 'date', 'cf' ),
					'length' => self::field( __( 'How long', 'mantrabrain-starter-sites' ), 'text', 'c' ),
					'online' => self::field( __( 'Online', 'mantrabrain-starter-sites' ), 'yes', 'cf' ),
					'place'  => self::field( __( 'Place', 'mantrabrain-starter-sites' ), 'place' ),
					'signup' => self::field( __( 'Sign up here', 'mantrabrain-starter-sites' ), 'link' ),
				),
				'samples' => array(
					array( 'First steps in pottery', 'vases', 1, array( 'level' => 0, 'price' => 120, 'starts' => '+28 days', 'length' => '6 evenings', 'place' => 'Example Workshop, Example Town' ) ),
					array( 'A language in the lunch break', 'flatlay', 0, array( 'level' => 1, 'price' => 90, 'starts' => '+21 days', 'length' => '10 weeks', 'online' => 1 ) ),
					array( 'Tidy up your numbers', 'desk', 2, array( 'level' => 0, 'price' => 60, 'starts' => '+40 days', 'length' => 'One day', 'place' => 'Example School, Example Town' ) ),
				),
			),
			'recipe'   => array(
				'title'   => __( 'Recipes', 'mantrabrain-starter-sites' ),
				'text'    => __( 'With time, ingredients and steps', 'mantrabrain-starter-sites' ),
				'icon'    => 'cooking-pot',
				'one'     => __( 'Recipe', 'mantrabrain-starter-sites' ),
				'many'    => __( 'Recipes', 'mantrabrain-starter-sites' ),
				'group'   => __( 'Dish', 'mantrabrain-starter-sites' ),
				'groups'  => array( __( 'Starter', 'mantrabrain-starter-sites' ), __( 'Main course', 'mantrabrain-starter-sites' ), __( 'Sweet', 'mantrabrain-starter-sites' ), __( 'Bread', 'mantrabrain-starter-sites' ) ),
				'ask'     => '',
				'fields'  => array(
					'minutes'     => self::field( __( 'Time', 'mantrabrain-starter-sites' ), 'number', 'cf', array( 'unit' => __( 'minutes', 'mantrabrain-starter-sites' ) ) ),
					'serves'      => self::field( __( 'For how many', 'mantrabrain-starter-sites' ), 'number', 'c', array( 'unit' => __( 'people', 'mantrabrain-starter-sites' ) ) ),
					'effort'      => self::field( __( 'Effort', 'mantrabrain-starter-sites' ), 'choice', 'cf', array( 'choices' => array( __( 'Easy', 'mantrabrain-starter-sites' ), __( 'Takes some practice', 'mantrabrain-starter-sites' ), __( 'For a free day', 'mantrabrain-starter-sites' ) ) ) ),
					'diet'        => self::field( __( 'Good for', 'mantrabrain-starter-sites' ), 'choices', 'f', array( 'choices' => array( __( 'Vegetarian', 'mantrabrain-starter-sites' ), __( 'Vegan', 'mantrabrain-starter-sites' ), __( 'Without gluten', 'mantrabrain-starter-sites' ) ) ) ),
					'ingredients' => self::field( __( 'Ingredients', 'mantrabrain-starter-sites' ), 'long' ),
					'steps'       => self::field( __( 'Steps', 'mantrabrain-starter-sites' ), 'long' ),
				),
				'samples' => array(
					array( 'Seeded buns', 'buns', 3, array( 'minutes' => 90, 'serves' => 6, 'effort' => 1, 'diet' => array( 0, 1 ), 'ingredients' => "500 g flour\n300 ml water\n1 bag of yeast\nSeeds for the top", 'steps' => "Mix everything and knead it well.\nLet the dough rest for an hour.\nForm buns and bake them until golden." ) ),
					array( 'Creamy curry', 'curry', 1, array( 'minutes' => 40, 'serves' => 4, 'effort' => 0, 'diet' => array( 0, 2 ), 'ingredients' => "400 g vegetables\n1 can of coconut milk\nCurry paste\nRice", 'steps' => "Fry the paste.\nAdd vegetables and coconut milk.\nLet it cook gently and serve it with rice." ) ),
					array( 'Fruit tart', 'fruit', 2, array( 'minutes' => 75, 'serves' => 8, 'effort' => 1, 'diet' => array( 0 ), 'ingredients' => "1 base of short pastry\n400 g berries\n300 ml cream", 'steps' => "Bake the base and let it cool.\nSpread the cream on it.\nPut the berries on top." ) ),
				),
			),
			'person'   => array(
				'title'   => __( 'People', 'mantrabrain-starter-sites' ),
				'text'    => __( 'A team, members or speakers', 'mantrabrain-starter-sites' ),
				'icon'    => 'users',
				'one'     => __( 'Person', 'mantrabrain-starter-sites' ),
				'many'    => __( 'People', 'mantrabrain-starter-sites' ),
				'group'   => __( 'Team', 'mantrabrain-starter-sites' ),
				'groups'  => array(),
				'ask'     => '',
				'order'   => 'byname',
				'fields'  => array(
					'role'  => self::field( __( 'Role', 'mantrabrain-starter-sites' ), 'text', 'c' ),
					'place' => self::field( __( 'Place', 'mantrabrain-starter-sites' ), 'text', 'cf' ),
					'email' => self::field( __( 'Email', 'mantrabrain-starter-sites' ), 'email', 'c' ),
					'phone' => self::field( __( 'Phone', 'mantrabrain-starter-sites' ), 'phone', 'c' ),
					'link'  => self::field( __( 'Profile', 'mantrabrain-starter-sites' ), 'link' ),
				),
				'samples' => array(
					array( 'Name of a person', '', 0, array( 'role' => 'What this person does', 'place' => 'Example Town' ) ),
					array( 'Name of another person', '', 0, array( 'role' => 'What this person does', 'place' => 'Example City' ) ),
					array( 'And one more', '', 0, array( 'role' => 'What this person does', 'place' => 'Example Town' ) ),
				),
			),
			'project'  => array(
				'title'   => __( 'Projects', 'mantrabrain-starter-sites' ),
				'text'    => __( 'Your work, sorted by year, client and state', 'mantrabrain-starter-sites' ),
				'icon'    => 'layers',
				'one'     => __( 'Project', 'mantrabrain-starter-sites' ),
				'many'    => __( 'Projects', 'mantrabrain-starter-sites' ),
				'group'   => __( 'Field', 'mantrabrain-starter-sites' ),
				'groups'  => array(),
				'ask'     => __( 'Ask about this project', 'mantrabrain-starter-sites' ),
				'fields'  => array(
					'state'   => self::field( __( 'State', 'mantrabrain-starter-sites' ), 'choice', 'cf', array( 'choices' => array( __( 'Planned', 'mantrabrain-starter-sites' ), __( 'In work', 'mantrabrain-starter-sites' ), __( 'Finished', 'mantrabrain-starter-sites' ) ) ) ),
					'client'  => self::field( __( 'Client', 'mantrabrain-starter-sites' ), 'text', 'c' ),
					'year'    => self::field( __( 'Year', 'mantrabrain-starter-sites' ), 'number', 'cf' ),
					'place'   => self::field( __( 'Place', 'mantrabrain-starter-sites' ), 'place', 'c' ),
					'website' => self::field( __( 'Website', 'mantrabrain-starter-sites' ), 'link' ),
					'photos'  => $photos,
				),
				'samples' => array(
					array( 'House by the park', 'house', 0, array( 'state' => 2, 'client' => 'Example family', 'year' => 2025, 'place' => 'Example Town', 'photos' => array( 'corner' ) ) ),
					array( 'North tower', 'tower', 0, array( 'state' => 1, 'client' => 'Example Company', 'year' => 2026, 'place' => 'Example City', 'photos' => array( 'skyline' ) ) ),
					array( 'Reading room', 'library', 0, array( 'state' => 2, 'client' => 'Example Library', 'year' => 2024, 'place' => 'Example Town' ) ),
				),
			),
			'entry'    => array(
				'title'   => __( 'Something else', 'mantrabrain-starter-sites' ),
				'text'    => __( 'Begin with a name and a photo, and add your own fields', 'mantrabrain-starter-sites' ),
				'icon'    => 'list-plus',
				'one'     => __( 'Entry', 'mantrabrain-starter-sites' ),
				'many'    => __( 'Entries', 'mantrabrain-starter-sites' ),
				'group'   => __( 'Category', 'mantrabrain-starter-sites' ),
				'groups'  => array(),
				'ask'     => '',
				'fields'  => array(),
				'samples' => array(),
			),
		);

		/**
		 * Filters the ready-made kinds of lists.
		 *
		 * @param array[] $all
		 */
		$all = (array) apply_filters( 'blocklify_ai_list_kinds', $all );

		return $all;
	}

	/**
	 * @param string $id
	 * @return array|null
	 */
	public static function get( $id ) {
		$all = self::all();

		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * A sample of a kind with real values in place of the short forms above.
	 *
	 * @param string $id
	 * @return array[] title, photo, group (name), text, values.
	 */
	public static function samples( $id ) {
		$kind = self::get( $id );
		$list = array();

		foreach ( $kind ? $kind['samples'] : array() as $row ) {
			list( $title, $photo, $group, $values ) = $row;

			foreach ( $values as $key => $value ) {
				$field = isset( $kind['fields'][ $key ] ) ? $kind['fields'][ $key ] : null;

				if ( ! $field ) {
					unset( $values[ $key ] );
				} elseif ( 'choice' === $field['type'] ) {
					$values[ $key ] = $field['choices'][ $value ];
				} elseif ( 'choices' === $field['type'] ) {
					$values[ $key ] = array_values( array_intersect_key( $field['choices'], array_flip( $value ) ) );
				} elseif ( 'date' === $field['type'] ) {
					$values[ $key ] = wp_date( 'Y-m-d', strtotime( $value ) );
				} else {
					$values[ $key ] = $value;
				}
			}

			$list[] = array(
				'title'  => $title,
				'photo'  => $photo,
				'group'  => isset( $kind['groups'][ $group ] ) ? $kind['groups'][ $group ] : '',
				'text'   => 'This is a sample. It shows how an entry looks. Write here what people should know, or remove the samples with one click in the studio.',
				'values' => $values,
			);
		}

		return $list;
	}
}
