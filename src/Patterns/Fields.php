<?php
/**
 * Short ways to write the fields of a section.
 *
 * @package Mantrio
 */

namespace Mantrio\Patterns;

defined( 'ABSPATH' ) || exit;

/**
 * Fields class.
 */
final class Fields {

	/**
	 * Small line, title and text at the start of a section.
	 */
	public static function intro( $eyebrow, $title, $text = '' ) {
		return array(
			'eyebrow' => self::text( $eyebrow ),
			'title'   => self::text( $title ),
			'text'    => self::long( $text ),
		);
	}

	/**
	 * One button, or two.
	 */
	public static function buttons( $button, $url, $button2 = null, $url2 = '' ) {
		$fields = array(
			'button'     => self::text( $button ),
			'button_url' => self::url( $url ),
		);

		if ( null !== $button2 ) {
			$fields['button2']     = self::text( $button2 );
			$fields['button2_url'] = self::url( $url2 );
		}

		return $fields;
	}

	public static function text( $default = '' ) {
		return array( 'type' => 'text', 'default' => $default );
	}

	public static function long( $default = '' ) {
		return array( 'type' => 'long', 'default' => $default );
	}

	public static function url( $default = '' ) {
		return array( 'type' => 'url', 'default' => $default );
	}

	public static function photo( $default = '' ) {
		return array( 'type' => 'photo', 'default' => $default );
	}

	/**
	 * A photo that is never cut, such as a logo. People need not choose what stays in view.
	 */
	public static function whole( $default = '' ) {
		return array( 'type' => 'photo', 'default' => $default, 'whole' => true );
	}

	/**
	 * A list.
	 *
	 * @param array $fields
	 * @param array $rows   Examples, in the order of the fields.
	 * @param int   $max
	 */
	public static function items( $fields, $rows, $max = 12 ) {
		$default = array();

		foreach ( $rows as $row ) {
			$default[] = array_combine( array_keys( $fields ), array_pad( (array) $row, count( $fields ), '' ) );
		}

		return array( 'type' => 'items', 'fields' => $fields, 'default' => $default, 'max' => $max );
	}

	/**
	 * What a customer has said. "review" is the key of the message it came from, see Mantrio\Forms\Reviews; the stars and the
	 * day are for the owner, not for an AI.
	 *
	 * @return array[]
	 */
	public static function quote() {
		return array(
			'text'   => self::long() + array( 'most' => 30000 ),
			'name'   => self::text() + array( 'most' => 1200 ),
			'role'   => self::text(),
			'face'   => self::photo(),
			'stars'  => array( 'type' => 'choice', 'choices' => array( '', '5', '4', '3', '2', '1' ), 'default' => '', 'ai' => false, 'list' => true, 'names' => array( '' => __( 'None', 'mantrabrain-starter-sites' ), '5' => '★★★★★', '4' => '★★★★☆', '3' => '★★★☆☆', '2' => '★★☆☆☆', '1' => '★☆☆☆☆' ) ),
			'date'   => array( 'type' => 'day', 'default' => '', 'ai' => false, 'name' => __( 'Date', 'mantrabrain-starter-sites' ) ),
			'review' => array( 'type' => 'review', 'default' => '', 'ai' => false ),
		);
	}

	/**
	 * A button to the reviews on Google, below those of the section. Nothing is fetched from there.
	 *
	 * @return array[]
	 */
	public static function google() {
		return array(
			'google'     => array( 'type' => 'address', 'default' => '', 'ai' => false, 'plain' => true, 'name' => __( 'Link to your reviews on Google', 'mantrabrain-starter-sites' ), 'help' => __( 'Open your business on Google Maps, choose Share and copy the link. Empty: no button.', 'mantrabrain-starter-sites' ) ),
			'googleword' => self::text() + array( 'ai' => false, 'if' => 'google', 'name' => __( 'Words on this button', 'mantrabrain-starter-sites' ), 'help' => __( 'Empty: Read our reviews on Google.', 'mantrabrain-starter-sites' ) ),
		);
	}

	/**
	 * Names of the parts of a free layout.
	 *
	 * @return string[]
	 */
	public static function kinds() {
		return array(
			'logo'      => __( 'Name and logo', 'mantrabrain-starter-sites' ),
			'nav'       => __( 'Menu', 'mantrabrain-starter-sites' ),
			'links'     => __( 'Links of your own', 'mantrabrain-starter-sites' ),
			'search'    => __( 'Search', 'mantrabrain-starter-sites' ),
			'cart'      => __( 'Cart', 'mantrabrain-starter-sites' ),
			'account'   => __( 'Account', 'mantrabrain-starter-sites' ),
			'phone'     => __( 'Phone', 'mantrabrain-starter-sites' ),
			'email'     => __( 'Email', 'mantrabrain-starter-sites' ),
			'address'   => __( 'Address', 'mantrabrain-starter-sites' ),
			'hours'     => __( 'Opening hours', 'mantrabrain-starter-sites' ),
			'language'  => __( 'Languages', 'mantrabrain-starter-sites' ),
			'today'     => __( 'Date of today', 'mantrabrain-starter-sites' ),
			'title'     => __( 'Title', 'mantrabrain-starter-sites' ),
			'text'      => __( 'Text', 'mantrabrain-starter-sites' ),
			'photo'     => __( 'Photo', 'mantrabrain-starter-sites' ),
			'button'    => __( 'Button', 'mantrabrain-starter-sites' ),
			'list'      => __( 'List', 'mantrabrain-starter-sites' ),
			'number'    => __( 'Large number', 'mantrabrain-starter-sites' ),
			'quote'     => __( 'Quote', 'mantrabrain-starter-sites' ),
			'video'     => __( 'Video', 'mantrabrain-starter-sites' ),
			'sound'     => __( 'Sound', 'mantrabrain-starter-sites' ),
			'download'  => __( 'File to download', 'mantrabrain-starter-sites' ),
			'compare'   => __( 'Before and after', 'mantrabrain-starter-sites' ),
			'icon'      => __( 'Icon', 'mantrabrain-starter-sites' ),
			'answer'    => __( 'Question that opens', 'mantrabrain-starter-sites' ),
			'gallery'   => __( 'Gallery', 'mantrabrain-starter-sites' ),
			'note'      => __( 'Note', 'mantrabrain-starter-sites' ),
			'stars'     => __( 'Stars', 'mantrabrain-starter-sites' ),
			'bar'       => __( 'Bar with a share', 'mantrabrain-starter-sites' ),
			'table'     => __( 'Table', 'mantrabrain-starter-sites' ),
			'social'    => __( 'Networks', 'mantrabrain-starter-sites' ),
			'countdown' => __( 'Countdown', 'mantrabrain-starter-sites' ),
			'map'       => __( 'Map', 'mantrabrain-starter-sites' ),
			'share'     => __( 'Share this page', 'mantrabrain-starter-sites' ),
			'way'       => __( 'Way to this page', 'mantrabrain-starter-sites' ),
			'window'    => __( 'Window with words', 'mantrabrain-starter-sites' ),
			'formwindow' => __( 'Window with a form', 'mantrabrain-starter-sites' ),
			'line'      => __( 'Line', 'mantrabrain-starter-sites' ),
			'space'     => __( 'Space', 'mantrabrain-starter-sites' ),
			'form'      => __( 'Form', 'mantrabrain-starter-sites' ),
			'shortcode' => __( 'Form of another plugin', 'mantrabrain-starter-sites' ),
		);
	}

	/**
	 * Names of the fields, for the forms.
	 *
	 * @return string[]
	 */
	public static function labels() {
		return array(
			'icon'        => __( 'Icon', 'mantrabrain-starter-sites' ),
			'iconlook'    => __( 'Look', 'mantrabrain-starter-sites' ),
			'plain'       => __( 'Plain', 'mantrabrain-starter-sites' ),
			'disc'        => __( 'On a coloured ground', 'mantrabrain-starter-sites' ),
			'stars'       => __( 'Stars', 'mantrabrain-starter-sites' ),
			'percent'     => __( 'Share, such as 60%', 'mantrabrain-starter-sites' ),
			'photos'      => __( 'Photos', 'mantrabrain-starter-sites' ),
			'across'      => __( 'Next to each other', 'mantrabrain-starter-sites' ),
			'cells'       => __( 'Rows', 'mantrabrain-starter-sites' ),
			'heads'       => __( 'The first row is the heading', 'mantrabrain-starter-sites' ),
			'networks'    => __( 'Networks such as Instagram', 'mantrabrain-starter-sites' ),
			'question'    => __( 'Question', 'mantrabrain-starter-sites' ),
			'opener'      => __( 'Button that opens the window', 'mantrabrain-starter-sites' ),
			'eyebrow'     => __( 'Small line above the title', 'mantrabrain-starter-sites' ),
			'title'       => __( 'Title', 'mantrabrain-starter-sites' ),
			'text'        => __( 'Text', 'mantrabrain-starter-sites' ),
			'text2'       => __( 'More text', 'mantrabrain-starter-sites' ),
			'button'      => __( 'Button', 'mantrabrain-starter-sites' ),
			'button_url'  => __( 'Button goes to', 'mantrabrain-starter-sites' ),
			'button2'     => __( 'Second button', 'mantrabrain-starter-sites' ),
			'button2_url' => __( 'Second button goes to', 'mantrabrain-starter-sites' ),
			'photo'       => __( 'Photo', 'mantrabrain-starter-sites' ),
			'face'        => __( 'Photo of the person', 'mantrabrain-starter-sites' ),
			'photo2'      => __( 'Second photo', 'mantrabrain-starter-sites' ),
			'photo3'      => __( 'Third photo', 'mantrabrain-starter-sites' ),
			'items'       => __( 'Entries', 'mantrabrain-starter-sites' ),
			'name'        => __( 'Name', 'mantrabrain-starter-sites' ),
			'role'        => __( 'Role or place', 'mantrabrain-starter-sites' ),
			'price'       => __( 'Price', 'mantrabrain-starter-sites' ),
			'period'      => __( 'Next to the price', 'mantrabrain-starter-sites' ),
			'number'      => __( 'Number', 'mantrabrain-starter-sites' ),
			'label'       => __( 'Label', 'mantrabrain-starter-sites' ),
			'url'         => __( 'Goes to', 'mantrabrain-starter-sites' ),
			'form'        => __( 'Form of another plugin', 'mantrabrain-starter-sites' ),
			'thanks'      => __( 'Thanks after sending', 'mantrabrain-starter-sites' ),
			'fields'      => __( 'What the form asks', 'mantrabrain-starter-sites' ),
			'options'     => __( 'Answers to choose from, one in each line', 'mantrabrain-starter-sites' ),
			'hint'        => __( 'Hint', 'mantrabrain-starter-sites' ),
			'need'        => __( 'Has to be answered', 'mantrabrain-starter-sites' ),
			'half'        => __( 'Half as wide', 'mantrabrain-starter-sites' ),
			'sending'     => __( 'After somebody has sent it', 'mantrabrain-starter-sites' ),
			'formname'    => __( 'Name of this form', 'mantrabrain-starter-sites' ),
			'mailto'      => __( 'Send the mail to', 'mantrabrain-starter-sites' ),
			'subject'     => __( 'Subject of the mail', 'mantrabrain-starter-sites' ),
			'goto'        => __( 'Then people see', 'mantrabrain-starter-sites' ),
			'copy'        => __( 'Send a copy to the sender', 'mantrabrain-starter-sites' ),
			'news'        => __( 'Add the sender to your newsletter', 'mantrabrain-starter-sites' ),
			'zoom'        => __( 'A click shows the photo large', 'mantrabrain-starter-sites' ),
			'showing'     => __( 'When and where', 'mantrabrain-starter-sites' ),
			'when'        => __( 'It opens', 'mantrabrain-starter-sites' ),
			'seconds'     => __( 'Seconds to wait', 'mantrabrain-starter-sites' ),
			'pages'       => __( 'On these pages', 'mantrabrain-starter-sites' ),
			'from'        => __( 'From', 'mantrabrain-starter-sites' ),
			'until'       => __( 'Until, with this day', 'mantrabrain-starter-sites' ),
			'days'        => __( 'Whoever closes it sees it again after', 'mantrabrain-starter-sites' ),
			'close'       => __( 'Visitors can close it', 'mantrabrain-starter-sites' ),
			'day'         => __( 'Day', 'mantrabrain-starter-sites' ),
			'first'       => __( 'Name of the first column', 'mantrabrain-starter-sites' ),
			'second'      => __( 'Name of the second column', 'mantrabrain-starter-sites' ),
			'third'       => __( 'Name of the third column', 'mantrabrain-starter-sites' ),
			'one'         => __( 'First column', 'mantrabrain-starter-sites' ),
			'two'         => __( 'Second column', 'mantrabrain-starter-sites' ),
			'three'       => __( 'Third column', 'mantrabrain-starter-sites' ),
			'wait'        => __( 'After some seconds', 'mantrabrain-starter-sites' ),
			'read'        => __( 'When half of the page is read', 'mantrabrain-starter-sites' ),
			'leave'       => __( 'When the mouse leaves the page', 'mantrabrain-starter-sites' ),
			'click'       => __( 'Only when a button opens it', 'mantrabrain-starter-sites' ),
			'send'        => __( 'Button of the form', 'mantrabrain-starter-sites' ),
			'withform'    => __( 'Show a form in it', 'mantrabrain-starter-sites' ),
			'pattern'     => __( 'What stands here', 'mantrabrain-starter-sites' ),
			'logo'        => __( 'Logo', 'mantrabrain-starter-sites' ),
			'logosize'    => __( 'Size of name and logo', 'mantrabrain-starter-sites' ),
			'links'       => __( 'More links', 'mantrabrain-starter-sites' ),
			'note'        => __( 'News in a line above', 'mantrabrain-starter-sites' ),
			'note_url'    => __( 'The news lead to', 'mantrabrain-starter-sites' ),
			'over'        => __( 'Lies over the first section', 'mantrabrain-starter-sites' ),
			'sticky'      => __( 'Stays in view while people scroll', 'mantrabrain-starter-sites' ),
			'search'      => __( 'Search', 'mantrabrain-starter-sites' ),
			'cart'        => __( 'Cart, when there is a shop', 'mantrabrain-starter-sites' ),
			'account'     => __( 'Account, where visitors sign in', 'mantrabrain-starter-sites' ),
			'destination' => __( 'Destination', 'mantrabrain-starter-sites' ),
			'activity'    => __( 'Activity', 'mantrabrain-starter-sites' ),
			'tripgroup'   => __( 'Category', 'mantrabrain-starter-sites' ),
			'featured'    => __( 'Only featured trips', 'mantrabrain-starter-sites' ),
			'trip'        => __( 'Trip', 'mantrabrain-starter-sites' ),
			'gallery'     => __( 'Photos', 'mantrabrain-starter-sites' ),
			'questions'   => __( 'Questions and answers', 'mantrabrain-starter-sites' ),
			'reviews'     => __( 'Reviews', 'mantrabrain-starter-sites' ),
			'coursegroup' => __( 'Category', 'mantrabrain-starter-sites' ),
			'course'      => __( 'Course', 'mantrabrain-starter-sites' ),
			'who'         => __( 'Who joins here', 'mantrabrain-starter-sites' ),
			'student'     => __( 'Student', 'mantrabrain-starter-sites' ),
			'instructor'  => __( 'Teacher', 'mantrabrain-starter-sites' ),
			'ends'        => __( 'Last day of the sale', 'mantrabrain-starter-sites' ),
			'socials'     => __( 'Networks such as Instagram', 'mantrabrain-starter-sites' ),
			'line'        => __( 'After the © and the year', 'mantrabrain-starter-sites' ),
			'normal'      => __( 'Normal', 'mantrabrain-starter-sites' ),
			'small'       => __( 'Small', 'mantrabrain-starter-sites' ),
			'large'       => __( 'Large', 'mantrabrain-starter-sites' ),
			'huge'        => __( 'Very large', 'mantrabrain-starter-sites' ),
			'boxes'       => __( 'Boxes', 'mantrabrain-starter-sites' ),
			'pieces'      => __( 'In this box', 'mantrabrain-starter-sites' ),
			'columns'     => __( 'Next to each other', 'mantrabrain-starter-sites' ),
			'col1'        => '1',
			'col2'        => '2',
			'col3'        => '3',
			'col4'        => '4',
			'wideleft'    => '⅔ ⅓',
			'wideright'   => '⅓ ⅔',
			'swipe'       => __( 'Slider', 'mantrabrain-starter-sites' ),
			'swipeone'    => __( 'Slider, one at a time', 'mantrabrain-starter-sites' ),
			'align'       => __( 'Text stands', 'mantrabrain-starter-sites' ),
			'left'        => __( 'Left', 'mantrabrain-starter-sites' ),
			'center'      => __( 'In the middle', 'mantrabrain-starter-sites' ),
			'boxed'       => __( 'Boxes with a border', 'mantrabrain-starter-sites' ),
			'middle'      => __( 'Short boxes stand in the middle', 'mantrabrain-starter-sites' ),
			'shape'       => __( 'Shape', 'mantrabrain-starter-sites' ),
			'wide'        => __( 'Wide', 'mantrabrain-starter-sites' ),
			'flat'        => __( 'Landscape', 'mantrabrain-starter-sites' ),
			'square'      => __( 'Square', 'mantrabrain-starter-sites' ),
			'tall'        => __( 'Tall', 'mantrabrain-starter-sites' ),
			'asitis'      => __( 'As it is', 'mantrabrain-starter-sites' ),
			'size'        => __( 'Size', 'mantrabrain-starter-sites' ),
			'video'       => __( 'Address of the video', 'mantrabrain-starter-sites' ),
			'ondemand'    => __( 'Load it after a click', 'mantrabrain-starter-sites' ),
			'filmname'    => __( 'Title on the video', 'mantrabrain-starter-sites' ),
			'still'       => __( 'Preview photo', 'mantrabrain-starter-sites' ),
			'sound'       => __( 'Address of the sound', 'mantrabrain-starter-sites' ),
			'file'        => __( 'Address of the file', 'mantrabrain-starter-sites' ),
			'buttonlook'  => __( 'Look', 'mantrabrain-starter-sites' ),
			'strong'      => __( 'Strong', 'mantrabrain-starter-sites' ),
			'quiet'       => __( 'Quiet', 'mantrabrain-starter-sites' ),
			'full'        => __( 'As wide as the box', 'mantrabrain-starter-sites' ),
			'about'       => __( 'Kind and size', 'mantrabrain-starter-sites' ),
			'onfirst'     => __( 'Written on the first photo', 'mantrabrain-starter-sites' ),
			'onsecond'    => __( 'Written on the second photo', 'mantrabrain-starter-sites' ),
			'photoside'   => __( 'Photo stands', 'mantrabrain-starter-sites' ),
			'right'       => __( 'Right', 'mantrabrain-starter-sites' ),
			'time'        => __( 'Time or date', 'mantrabrain-starter-sites' ),
			'product'     => __( 'Product', 'mantrabrain-starter-sites' ),
			'category'    => __( 'Category', 'mantrabrain-starter-sites' ),
			'count'       => __( 'How many', 'mantrabrain-starter-sites' ),
			'list'        => __( 'List', 'mantrabrain-starter-sites' ),
			'layout'      => __( 'Layout', 'mantrabrain-starter-sites' ),
			'cards'       => __( 'Cards', 'mantrabrain-starter-sites' ),
			'rows'        => __( 'Rows', 'mantrabrain-starter-sites' ),
			'table'       => __( 'Table', 'mantrabrain-starter-sites' ),
			'group'       => __( 'Only from', 'mantrabrain-starter-sites' ),
			'order'       => __( 'Order', 'mantrabrain-starter-sites' ),
			'show'        => __( 'What stands on an entry', 'mantrabrain-starter-sites' ),
			'star'        => __( 'Only entries with a star', 'mantrabrain-starter-sites' ),
			'points'      => __( 'Included, one in each line', 'mantrabrain-starter-sites' ),
			'phone'       => __( 'Phone', 'mantrabrain-starter-sites' ),
			'email'       => __( 'Email', 'mantrabrain-starter-sites' ),
			'address'     => __( 'Address', 'mantrabrain-starter-sites' ),
			'hours'       => __( 'Opening hours', 'mantrabrain-starter-sites' ),
			'topic'       => __( 'Category', 'mantrabrain-starter-sites' ),
			'topics'      => __( 'Categories', 'mantrabrain-starter-sites' ),
			'more'        => __( 'Link to all of them', 'mantrabrain-starter-sites' ),
			'showtopic'   => __( 'Show the category', 'mantrabrain-starter-sites' ),
			'showdate'    => __( 'Show the date', 'mantrabrain-starter-sites' ),
			'showauthor'  => __( 'Show the author', 'mantrabrain-starter-sites' ),
			'showexcerpt' => __( 'Show a few sentences', 'mantrabrain-starter-sites' ),
			'fresh'       => __( 'Leave out stories that stand further up', 'mantrabrain-starter-sites' ),
			'nopages'     => __( 'None', 'mantrabrain-starter-sites' ),
			'numbers'     => __( 'Page numbers', 'mantrabrain-starter-sites' ),
			'older'       => __( 'A link', 'mantrabrain-starter-sites' ),
			'menutopics'  => __( 'Categories in the menu', 'mantrabrain-starter-sites' ),
			'showtoday'   => __( 'Date of today', 'mantrabrain-starter-sites' ),
			'type'        => __( 'What to list', 'mantrabrain-starter-sites' ),
			'sort'        => __( 'Order', 'mantrabrain-starter-sites' ),
			'new'         => __( 'Newest first', 'mantrabrain-starter-sites' ),
			'old'         => __( 'Oldest first', 'mantrabrain-starter-sites' ),
			'abc'         => __( 'By name', 'mantrabrain-starter-sites' ),
			'byhand'      => __( 'As you have put them in order', 'mantrabrain-starter-sites' ),
			'chance'      => __( 'By chance, new on every visit', 'mantrabrain-starter-sites' ),
			'showphoto'   => __( 'Show the photo', 'mantrabrain-starter-sites' ),
			'values'      => __( 'Fields of the entry', 'mantrabrain-starter-sites' ),
			'key'         => __( 'Field', 'mantrabrain-starter-sites' ),
			'before'      => __( 'Before it, such as "Price:"', 'mantrabrain-starter-sites' ),
			'after'       => __( 'After it, such as "per person"', 'mantrabrain-starter-sites' ),
			'clocktime'   => __( 'Time', 'mantrabrain-starter-sites' ),
			'finished'    => __( 'What stands there when the time is over', 'mantrabrain-starter-sites' ),
			'place'       => __( 'Address', 'mantrabrain-starter-sites' ),
			'slogan'      => __( 'Below the date', 'mantrabrain-starter-sites' ),
		);
	}
}
