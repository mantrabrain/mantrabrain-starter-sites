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

		$photos = self::field( __( 'More photos', 'blocklify-ai' ), 'gallery' );
		$price  = __( 'Price', 'blocklify-ai' );

		$all = array(
			'property' => array(
				'title'      => __( 'Properties', 'blocklify-ai' ),
				'text'       => __( 'Houses, flats and land, for sale or for rent', 'blocklify-ai' ),
				'icon'       => 'house',
				'one'        => __( 'Property', 'blocklify-ai' ),
				'many'       => __( 'Properties', 'blocklify-ai' ),
				'group'      => __( 'Type', 'blocklify-ai' ),
				'groups'     => array( __( 'House', 'blocklify-ai' ), __( 'Flat', 'blocklify-ai' ), __( 'Office', 'blocklify-ai' ), __( 'Land', 'blocklify-ai' ) ),
				'ask'        => __( 'Ask about this property', 'blocklify-ai' ),
				'fields'     => array(
					'offer'    => self::field( __( 'Offer', 'blocklify-ai' ), 'choice', 'cf', array( 'choices' => array( __( 'For sale', 'blocklify-ai' ), __( 'For rent', 'blocklify-ai' ) ) ) ),
					'price'    => self::field( $price, 'price', 'cf' ),
					'beds'     => self::field( __( 'Bedrooms', 'blocklify-ai' ), 'number', 'cf', array( 'unit' => __( 'bed', 'blocklify-ai' ) ) ),
					'baths'    => self::field( __( 'Bathrooms', 'blocklify-ai' ), 'number', 'c', array( 'unit' => __( 'bath', 'blocklify-ai' ) ) ),
					'area'     => self::field( __( 'Living space', 'blocklify-ai' ), 'number', 'cf', array( 'unit' => 'm²' ) ),
					'address'  => self::field( __( 'Address', 'blocklify-ai' ), 'place', 'c' ),
					'features' => self::field( __( 'Features', 'blocklify-ai' ), 'choices', 'f', array( 'choices' => array( __( 'Garden', 'blocklify-ai' ), __( 'Balcony', 'blocklify-ai' ), __( 'Parking', 'blocklify-ai' ), __( 'Lift', 'blocklify-ai' ), __( 'Furnished', 'blocklify-ai' ) ) ) ),
					'built'    => self::field( __( 'Built in', 'blocklify-ai' ), 'number' ),
					'free'     => self::field( __( 'Free from', 'blocklify-ai' ), 'date' ),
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
				'title'   => __( 'Jobs', 'blocklify-ai' ),
				'text'    => __( 'Open positions, with a date until when people can apply', 'blocklify-ai' ),
				'icon'    => 'briefcase',
				'one'     => __( 'Job', 'blocklify-ai' ),
				'many'    => __( 'Jobs', 'blocklify-ai' ),
				'group'   => __( 'Field', 'blocklify-ai' ),
				'groups'  => array( __( 'Office', 'blocklify-ai' ), __( 'Kitchen and service', 'blocklify-ai' ), __( 'Crafts', 'blocklify-ai' ), __( 'Teaching', 'blocklify-ai' ) ),
				'ask'     => __( 'Ask about this job', 'blocklify-ai' ),
				'photo'   => false,
				'over'    => 'until',
				'fields'  => array(
					'company' => self::field( __( 'Employer', 'blocklify-ai' ), 'text', 'c' ),
					'place'   => self::field( __( 'Place of work', 'blocklify-ai' ), 'place', 'cf' ),
					'work'    => self::field( __( 'Hours', 'blocklify-ai' ), 'choice', 'cf', array( 'choices' => array( __( 'Full time', 'blocklify-ai' ), __( 'Part time', 'blocklify-ai' ), __( 'For a limited time', 'blocklify-ai' ), __( 'Internship', 'blocklify-ai' ) ) ) ),
					'salary'  => self::field( __( 'Salary', 'blocklify-ai' ), 'price', 'cf', array( 'unit' => __( 'a year', 'blocklify-ai' ) ) ),
					'home'    => self::field( __( 'Can be done from home', 'blocklify-ai' ), 'yes', 'f' ),
					'until'   => self::field( __( 'Apply until', 'blocklify-ai' ), 'date', 'c' ),
					'apply'   => self::field( __( 'Apply here', 'blocklify-ai' ), 'link' ),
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
				'title'   => __( 'Places and businesses', 'blocklify-ai' ),
				'text'    => __( 'Restaurants, shops, doctors: a directory of a town or a field', 'blocklify-ai' ),
				'icon'    => 'map-pin',
				'one'     => __( 'Place', 'blocklify-ai' ),
				'many'    => __( 'Places', 'blocklify-ai' ),
				'group'   => __( 'Kind', 'blocklify-ai' ),
				'groups'  => array( __( 'Food and drink', 'blocklify-ai' ), __( 'Shops', 'blocklify-ai' ), __( 'Health', 'blocklify-ai' ), __( 'Culture', 'blocklify-ai' ) ),
				'ask'     => '',
				'fields'  => array(
					'level'    => self::field( __( 'Price level', 'blocklify-ai' ), 'choice', 'cf', array( 'choices' => array( '$', '$$', '$$$' ) ) ),
					'address'  => self::field( __( 'Address', 'blocklify-ai' ), 'place', 'c' ),
					'phone'    => self::field( __( 'Phone', 'blocklify-ai' ), 'phone', 'c' ),
					'email'    => self::field( __( 'Email', 'blocklify-ai' ), 'email' ),
					'website'  => self::field( __( 'Website', 'blocklify-ai' ), 'link' ),
					'hours'    => self::field( __( 'Opening hours', 'blocklify-ai' ), 'long' ),
					'features' => self::field( __( 'Good to know', 'blocklify-ai' ), 'choices', 'f', array( 'choices' => array( __( 'No steps', 'blocklify-ai' ), __( 'Parking', 'blocklify-ai' ), __( 'Tables outside', 'blocklify-ai' ), __( 'Dogs welcome', 'blocklify-ai' ), __( 'Takes cards', 'blocklify-ai' ) ) ) ),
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
				'title'   => __( 'Events', 'blocklify-ai' ),
				'text'    => __( 'Dates to come. Past ones leave the list by themselves', 'blocklify-ai' ),
				'icon'    => 'calendar-days',
				'one'     => __( 'Event', 'blocklify-ai' ),
				'many'    => __( 'Events', 'blocklify-ai' ),
				'group'   => __( 'Kind', 'blocklify-ai' ),
				'groups'  => array( __( 'Concert', 'blocklify-ai' ), __( 'Talk', 'blocklify-ai' ), __( 'Workshop', 'blocklify-ai' ), __( 'Tour', 'blocklify-ai' ) ),
				'ask'     => __( 'Ask about this event', 'blocklify-ai' ),
				'over'    => 'ends',
				'order'   => 'soonest',
				'fields'  => array(
					'date'    => self::field( __( 'Day', 'blocklify-ai' ), 'date', 'cf' ),
					'time'    => self::field( __( 'Time', 'blocklify-ai' ), 'text', 'c' ),
					'ends'    => self::field( __( 'Last day, when it takes longer', 'blocklify-ai' ), 'date' ),
					'place'   => self::field( __( 'Place', 'blocklify-ai' ), 'place', 'c' ),
					'price'   => self::field( $price, 'price', 'c' ),
					'tickets' => self::field( __( 'Tickets', 'blocklify-ai' ), 'link' ),
					'photos'  => $photos,
				),
				'samples' => array(
					array( 'Morning walk to the ridge', 'ridge', 3, array( 'date' => '+20 days', 'time' => '6:30', 'place' => 'Meeting point at the bus stop, Example Village', 'price' => 15 ) ),
					array( 'Evening of short talks', 'classroom', 1, array( 'date' => '+34 days', 'time' => '19:00', 'place' => 'Example School, Example Town' ) ),
					array( 'Pottery for beginners', 'bowls', 2, array( 'date' => '+48 days', 'time' => '10:00', 'place' => 'Example Workshop, Example Town', 'price' => 45 ) ),
				),
			),
			'car'      => array(
				'title'   => __( 'Cars', 'blocklify-ai' ),
				'text'    => __( 'Used and new vehicles', 'blocklify-ai' ),
				'icon'    => 'car',
				'one'     => __( 'Car', 'blocklify-ai' ),
				'many'    => __( 'Cars', 'blocklify-ai' ),
				'group'   => __( 'Shape', 'blocklify-ai' ),
				'groups'  => array( __( 'Small car', 'blocklify-ai' ), __( 'Family car', 'blocklify-ai' ), __( 'Off-road', 'blocklify-ai' ), __( 'Van', 'blocklify-ai' ) ),
				'ask'     => __( 'Ask about this car', 'blocklify-ai' ),
				'fields'  => array(
					'price'   => self::field( $price, 'price', 'cf' ),
					'make'    => self::field( __( 'Make', 'blocklify-ai' ), 'text', 'cf' ),
					'year'    => self::field( __( 'Year', 'blocklify-ai' ), 'number', 'cf' ),
					'distance' => self::field( __( 'Distance driven', 'blocklify-ai' ), 'number', 'cf', array( 'unit' => 'km' ) ),
					'fuel'    => self::field( __( 'Fuel', 'blocklify-ai' ), 'choice', 'cf', array( 'choices' => array( __( 'Petrol', 'blocklify-ai' ), __( 'Diesel', 'blocklify-ai' ), __( 'Hybrid', 'blocklify-ai' ), __( 'Electric', 'blocklify-ai' ) ) ) ),
					'gears'   => self::field( __( 'Gears', 'blocklify-ai' ), 'choice', 'f', array( 'choices' => array( __( 'Manual', 'blocklify-ai' ), __( 'Automatic', 'blocklify-ai' ) ) ) ),
					'photos'  => $photos,
				),
				'samples' => array(
					array( 'Small car, one owner', '', 0, array( 'price' => 8900, 'make' => 'Example', 'year' => 2018, 'distance' => 62000, 'fuel' => 0, 'gears' => 0 ) ),
					array( 'Family car with a tow bar', '', 1, array( 'price' => 15400, 'make' => 'Example', 'year' => 2020, 'distance' => 48000, 'fuel' => 2, 'gears' => 1 ) ),
					array( 'Electric van for the city', '', 3, array( 'price' => 27900, 'make' => 'Example', 'year' => 2023, 'distance' => 19000, 'fuel' => 3, 'gears' => 1 ) ),
				),
			),
			'course'   => array(
				'title'   => __( 'Courses', 'blocklify-ai' ),
				'text'    => __( 'Classes, trainings and workshops', 'blocklify-ai' ),
				'icon'    => 'graduation-cap',
				'one'     => __( 'Course', 'blocklify-ai' ),
				'many'    => __( 'Courses', 'blocklify-ai' ),
				'group'   => __( 'Subject', 'blocklify-ai' ),
				'groups'  => array( __( 'Languages', 'blocklify-ai' ), __( 'Crafts', 'blocklify-ai' ), __( 'Computers', 'blocklify-ai' ) ),
				'ask'     => __( 'Ask about this course', 'blocklify-ai' ),
				'fields'  => array(
					'level'  => self::field( __( 'For', 'blocklify-ai' ), 'choice', 'cf', array( 'choices' => array( __( 'Beginners', 'blocklify-ai' ), __( 'Some experience', 'blocklify-ai' ), __( 'Advanced', 'blocklify-ai' ) ) ) ),
					'price'  => self::field( $price, 'price', 'cf' ),
					'starts' => self::field( __( 'Starts', 'blocklify-ai' ), 'date', 'cf' ),
					'length' => self::field( __( 'How long', 'blocklify-ai' ), 'text', 'c' ),
					'online' => self::field( __( 'Online', 'blocklify-ai' ), 'yes', 'cf' ),
					'place'  => self::field( __( 'Place', 'blocklify-ai' ), 'place' ),
					'signup' => self::field( __( 'Sign up here', 'blocklify-ai' ), 'link' ),
				),
				'samples' => array(
					array( 'First steps in pottery', 'vases', 1, array( 'level' => 0, 'price' => 120, 'starts' => '+28 days', 'length' => '6 evenings', 'place' => 'Example Workshop, Example Town' ) ),
					array( 'A language in the lunch break', 'flatlay', 0, array( 'level' => 1, 'price' => 90, 'starts' => '+21 days', 'length' => '10 weeks', 'online' => 1 ) ),
					array( 'Tidy up your numbers', 'desk', 2, array( 'level' => 0, 'price' => 60, 'starts' => '+40 days', 'length' => 'One day', 'place' => 'Example School, Example Town' ) ),
				),
			),
			'recipe'   => array(
				'title'   => __( 'Recipes', 'blocklify-ai' ),
				'text'    => __( 'With time, ingredients and steps', 'blocklify-ai' ),
				'icon'    => 'cooking-pot',
				'one'     => __( 'Recipe', 'blocklify-ai' ),
				'many'    => __( 'Recipes', 'blocklify-ai' ),
				'group'   => __( 'Dish', 'blocklify-ai' ),
				'groups'  => array( __( 'Starter', 'blocklify-ai' ), __( 'Main course', 'blocklify-ai' ), __( 'Sweet', 'blocklify-ai' ), __( 'Bread', 'blocklify-ai' ) ),
				'ask'     => '',
				'fields'  => array(
					'minutes'     => self::field( __( 'Time', 'blocklify-ai' ), 'number', 'cf', array( 'unit' => __( 'minutes', 'blocklify-ai' ) ) ),
					'serves'      => self::field( __( 'For how many', 'blocklify-ai' ), 'number', 'c', array( 'unit' => __( 'people', 'blocklify-ai' ) ) ),
					'effort'      => self::field( __( 'Effort', 'blocklify-ai' ), 'choice', 'cf', array( 'choices' => array( __( 'Easy', 'blocklify-ai' ), __( 'Takes some practice', 'blocklify-ai' ), __( 'For a free day', 'blocklify-ai' ) ) ) ),
					'diet'        => self::field( __( 'Good for', 'blocklify-ai' ), 'choices', 'f', array( 'choices' => array( __( 'Vegetarian', 'blocklify-ai' ), __( 'Vegan', 'blocklify-ai' ), __( 'Without gluten', 'blocklify-ai' ) ) ) ),
					'ingredients' => self::field( __( 'Ingredients', 'blocklify-ai' ), 'long' ),
					'steps'       => self::field( __( 'Steps', 'blocklify-ai' ), 'long' ),
				),
				'samples' => array(
					array( 'Seeded buns', 'buns', 3, array( 'minutes' => 90, 'serves' => 6, 'effort' => 1, 'diet' => array( 0, 1 ), 'ingredients' => "500 g flour\n300 ml water\n1 bag of yeast\nSeeds for the top", 'steps' => "Mix everything and knead it well.\nLet the dough rest for an hour.\nForm buns and bake them until golden." ) ),
					array( 'Creamy curry', 'curry', 1, array( 'minutes' => 40, 'serves' => 4, 'effort' => 0, 'diet' => array( 0, 2 ), 'ingredients' => "400 g vegetables\n1 can of coconut milk\nCurry paste\nRice", 'steps' => "Fry the paste.\nAdd vegetables and coconut milk.\nLet it cook gently and serve it with rice." ) ),
					array( 'Fruit tart', 'fruit', 2, array( 'minutes' => 75, 'serves' => 8, 'effort' => 1, 'diet' => array( 0 ), 'ingredients' => "1 base of short pastry\n400 g berries\n300 ml cream", 'steps' => "Bake the base and let it cool.\nSpread the cream on it.\nPut the berries on top." ) ),
				),
			),
			'person'   => array(
				'title'   => __( 'People', 'blocklify-ai' ),
				'text'    => __( 'A team, members or speakers', 'blocklify-ai' ),
				'icon'    => 'users',
				'one'     => __( 'Person', 'blocklify-ai' ),
				'many'    => __( 'People', 'blocklify-ai' ),
				'group'   => __( 'Team', 'blocklify-ai' ),
				'groups'  => array(),
				'ask'     => '',
				'order'   => 'byname',
				'fields'  => array(
					'role'  => self::field( __( 'Role', 'blocklify-ai' ), 'text', 'c' ),
					'place' => self::field( __( 'Place', 'blocklify-ai' ), 'text', 'cf' ),
					'email' => self::field( __( 'Email', 'blocklify-ai' ), 'email', 'c' ),
					'phone' => self::field( __( 'Phone', 'blocklify-ai' ), 'phone', 'c' ),
					'link'  => self::field( __( 'Profile', 'blocklify-ai' ), 'link' ),
				),
				'samples' => array(
					array( 'Name of a person', '', 0, array( 'role' => 'What this person does', 'place' => 'Example Town' ) ),
					array( 'Name of another person', '', 0, array( 'role' => 'What this person does', 'place' => 'Example City' ) ),
					array( 'And one more', '', 0, array( 'role' => 'What this person does', 'place' => 'Example Town' ) ),
				),
			),
			'project'  => array(
				'title'   => __( 'Projects', 'blocklify-ai' ),
				'text'    => __( 'Your work, sorted by year, client and state', 'blocklify-ai' ),
				'icon'    => 'layers',
				'one'     => __( 'Project', 'blocklify-ai' ),
				'many'    => __( 'Projects', 'blocklify-ai' ),
				'group'   => __( 'Field', 'blocklify-ai' ),
				'groups'  => array(),
				'ask'     => __( 'Ask about this project', 'blocklify-ai' ),
				'fields'  => array(
					'state'   => self::field( __( 'State', 'blocklify-ai' ), 'choice', 'cf', array( 'choices' => array( __( 'Planned', 'blocklify-ai' ), __( 'In work', 'blocklify-ai' ), __( 'Finished', 'blocklify-ai' ) ) ) ),
					'client'  => self::field( __( 'Client', 'blocklify-ai' ), 'text', 'c' ),
					'year'    => self::field( __( 'Year', 'blocklify-ai' ), 'number', 'cf' ),
					'place'   => self::field( __( 'Place', 'blocklify-ai' ), 'place', 'c' ),
					'website' => self::field( __( 'Website', 'blocklify-ai' ), 'link' ),
					'photos'  => $photos,
				),
				'samples' => array(
					array( 'House by the park', 'house', 0, array( 'state' => 2, 'client' => 'Example family', 'year' => 2025, 'place' => 'Example Town', 'photos' => array( 'corner' ) ) ),
					array( 'North tower', 'tower', 0, array( 'state' => 1, 'client' => 'Example Company', 'year' => 2026, 'place' => 'Example City', 'photos' => array( 'skyline' ) ) ),
					array( 'Reading room', 'library', 0, array( 'state' => 2, 'client' => 'Example Library', 'year' => 2024, 'place' => 'Example Town' ) ),
				),
			),
			'entry'    => array(
				'title'   => __( 'Something else', 'blocklify-ai' ),
				'text'    => __( 'Begin with a name and a photo, and add your own fields', 'blocklify-ai' ),
				'icon'    => 'list-plus',
				'one'     => __( 'Entry', 'blocklify-ai' ),
				'many'    => __( 'Entries', 'blocklify-ai' ),
				'group'   => __( 'Category', 'blocklify-ai' ),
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
