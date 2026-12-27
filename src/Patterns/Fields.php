<?php
/**
 * Short ways to write the fields of a section.
 *
 * @package Blocklify
 */

namespace Blocklify\Patterns;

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
	 * Names of the parts of a free layout.
	 *
	 * @return string[]
	 */
	public static function kinds() {
		return array(
			'title'     => __( 'Title', 'blocklify-ai' ),
			'text'      => __( 'Text', 'blocklify-ai' ),
			'photo'     => __( 'Photo', 'blocklify-ai' ),
			'button'    => __( 'Button', 'blocklify-ai' ),
			'list'      => __( 'List', 'blocklify-ai' ),
			'number'    => __( 'Large number', 'blocklify-ai' ),
			'quote'     => __( 'Quote', 'blocklify-ai' ),
			'video'     => __( 'Video', 'blocklify-ai' ),
			'sound'     => __( 'Sound', 'blocklify-ai' ),
			'download'  => __( 'File to download', 'blocklify-ai' ),
			'compare'   => __( 'Before and after', 'blocklify-ai' ),
			'icon'      => __( 'Icon', 'blocklify-ai' ),
			'answer'    => __( 'Question that opens', 'blocklify-ai' ),
			'gallery'   => __( 'Gallery', 'blocklify-ai' ),
			'note'      => __( 'Note', 'blocklify-ai' ),
			'stars'     => __( 'Stars', 'blocklify-ai' ),
			'bar'       => __( 'Bar with a share', 'blocklify-ai' ),
			'table'     => __( 'Table', 'blocklify-ai' ),
			'social'    => __( 'Networks', 'blocklify-ai' ),
			'countdown' => __( 'Countdown', 'blocklify-ai' ),
			'map'       => __( 'Map', 'blocklify-ai' ),
			'share'     => __( 'Share this page', 'blocklify-ai' ),
			'way'       => __( 'Way to this page', 'blocklify-ai' ),
			'window'    => __( 'Window with words', 'blocklify-ai' ),
			'formwindow' => __( 'Window with a form', 'blocklify-ai' ),
			'line'      => __( 'Line', 'blocklify-ai' ),
			'space'     => __( 'Space', 'blocklify-ai' ),
			'form'      => __( 'Form', 'blocklify-ai' ),
			'shortcode' => __( 'Form of another plugin', 'blocklify-ai' ),
		);
	}

	/**
	 * Names of the fields, for the forms.
	 *
	 * @return string[]
	 */
	public static function labels() {
		return array(
			'icon'        => __( 'Icon', 'blocklify-ai' ),
			'iconlook'    => __( 'Look', 'blocklify-ai' ),
			'plain'       => __( 'Plain', 'blocklify-ai' ),
			'disc'        => __( 'On a coloured ground', 'blocklify-ai' ),
			'stars'       => __( 'Stars', 'blocklify-ai' ),
			'percent'     => __( 'Share, such as 60%', 'blocklify-ai' ),
			'photos'      => __( 'Photos', 'blocklify-ai' ),
			'across'      => __( 'Next to each other', 'blocklify-ai' ),
			'cells'       => __( 'Rows', 'blocklify-ai' ),
			'heads'       => __( 'The first row is the heading', 'blocklify-ai' ),
			'networks'    => __( 'Networks such as Instagram', 'blocklify-ai' ),
			'question'    => __( 'Question', 'blocklify-ai' ),
			'opener'      => __( 'Button that opens the window', 'blocklify-ai' ),
			'eyebrow'     => __( 'Small line above the title', 'blocklify-ai' ),
			'title'       => __( 'Title', 'blocklify-ai' ),
			'text'        => __( 'Text', 'blocklify-ai' ),
			'text2'       => __( 'More text', 'blocklify-ai' ),
			'button'      => __( 'Button', 'blocklify-ai' ),
			'button_url'  => __( 'Button goes to', 'blocklify-ai' ),
			'button2'     => __( 'Second button', 'blocklify-ai' ),
			'button2_url' => __( 'Second button goes to', 'blocklify-ai' ),
			'photo'       => __( 'Photo', 'blocklify-ai' ),
			'face'        => __( 'Photo of the person', 'blocklify-ai' ),
			'photo2'      => __( 'Second photo', 'blocklify-ai' ),
			'photo3'      => __( 'Third photo', 'blocklify-ai' ),
			'items'       => __( 'Entries', 'blocklify-ai' ),
			'name'        => __( 'Name', 'blocklify-ai' ),
			'role'        => __( 'Role or place', 'blocklify-ai' ),
			'price'       => __( 'Price', 'blocklify-ai' ),
			'period'      => __( 'Next to the price', 'blocklify-ai' ),
			'number'      => __( 'Number', 'blocklify-ai' ),
			'label'       => __( 'Label', 'blocklify-ai' ),
			'url'         => __( 'Goes to', 'blocklify-ai' ),
			'form'        => __( 'Form of another plugin', 'blocklify-ai' ),
			'thanks'      => __( 'Thanks after sending', 'blocklify-ai' ),
			'fields'      => __( 'What the form asks', 'blocklify-ai' ),
			'options'     => __( 'Answers to choose from, one in each line', 'blocklify-ai' ),
			'hint'        => __( 'Hint', 'blocklify-ai' ),
			'need'        => __( 'Has to be answered', 'blocklify-ai' ),
			'half'        => __( 'Half as wide', 'blocklify-ai' ),
			'sending'     => __( 'After somebody has sent it', 'blocklify-ai' ),
			'formname'    => __( 'Name of this form', 'blocklify-ai' ),
			'mailto'      => __( 'Send the mail to', 'blocklify-ai' ),
			'subject'     => __( 'Subject of the mail', 'blocklify-ai' ),
			'goto'        => __( 'Then people see', 'blocklify-ai' ),
			'copy'        => __( 'Send a copy to the sender', 'blocklify-ai' ),
			'news'        => __( 'Add the sender to your newsletter', 'blocklify-ai' ),
			'zoom'        => __( 'A click shows the photo large', 'blocklify-ai' ),
			'showing'     => __( 'When and where', 'blocklify-ai' ),
			'when'        => __( 'It opens', 'blocklify-ai' ),
			'seconds'     => __( 'Seconds to wait', 'blocklify-ai' ),
			'pages'       => __( 'On these pages', 'blocklify-ai' ),
			'from'        => __( 'From', 'blocklify-ai' ),
			'until'       => __( 'Until, with this day', 'blocklify-ai' ),
			'days'        => __( 'Whoever closes it sees it again after', 'blocklify-ai' ),
			'close'       => __( 'Visitors can close it', 'blocklify-ai' ),
			'day'         => __( 'Day', 'blocklify-ai' ),
			'first'       => __( 'Name of the first column', 'blocklify-ai' ),
			'second'      => __( 'Name of the second column', 'blocklify-ai' ),
			'third'       => __( 'Name of the third column', 'blocklify-ai' ),
			'one'         => __( 'First column', 'blocklify-ai' ),
			'two'         => __( 'Second column', 'blocklify-ai' ),
			'three'       => __( 'Third column', 'blocklify-ai' ),
			'wait'        => __( 'After some seconds', 'blocklify-ai' ),
			'read'        => __( 'When half of the page is read', 'blocklify-ai' ),
			'leave'       => __( 'When the mouse leaves the page', 'blocklify-ai' ),
			'click'       => __( 'Only when a button opens it', 'blocklify-ai' ),
			'send'        => __( 'Button of the form', 'blocklify-ai' ),
			'withform'    => __( 'Show a form in it', 'blocklify-ai' ),
			'pattern'     => __( 'What stands here', 'blocklify-ai' ),
			'logo'        => __( 'Logo', 'blocklify-ai' ),
			'logosize'    => __( 'Size of name and logo', 'blocklify-ai' ),
			'links'       => __( 'More links', 'blocklify-ai' ),
			'note'        => __( 'News in a line above', 'blocklify-ai' ),
			'note_url'    => __( 'The news lead to', 'blocklify-ai' ),
			'over'        => __( 'Lies over the first section', 'blocklify-ai' ),
			'sticky'      => __( 'Stays in view while people scroll', 'blocklify-ai' ),
			'search'      => __( 'Search', 'blocklify-ai' ),
			'cart'        => __( 'Cart, when there is a shop', 'blocklify-ai' ),
			'account'     => __( 'Account, where visitors sign in', 'blocklify-ai' ),
			'destination' => __( 'Destination', 'blocklify-ai' ),
			'activity'    => __( 'Activity', 'blocklify-ai' ),
			'tripgroup'   => __( 'Category', 'blocklify-ai' ),
			'featured'    => __( 'Only featured trips', 'blocklify-ai' ),
			'trip'        => __( 'Trip', 'blocklify-ai' ),
			'gallery'     => __( 'Photos', 'blocklify-ai' ),
			'questions'   => __( 'Questions and answers', 'blocklify-ai' ),
			'reviews'     => __( 'Reviews', 'blocklify-ai' ),
			'coursegroup' => __( 'Category', 'blocklify-ai' ),
			'course'      => __( 'Course', 'blocklify-ai' ),
			'who'         => __( 'Who joins here', 'blocklify-ai' ),
			'student'     => __( 'Student', 'blocklify-ai' ),
			'instructor'  => __( 'Teacher', 'blocklify-ai' ),
			'ends'        => __( 'Last day of the sale', 'blocklify-ai' ),
			'socials'     => __( 'Networks such as Instagram', 'blocklify-ai' ),
			'line'        => __( 'After the © and the year', 'blocklify-ai' ),
			'normal'      => __( 'Normal', 'blocklify-ai' ),
			'small'       => __( 'Small', 'blocklify-ai' ),
			'large'       => __( 'Large', 'blocklify-ai' ),
			'huge'        => __( 'Very large', 'blocklify-ai' ),
			'boxes'       => __( 'Boxes', 'blocklify-ai' ),
			'pieces'      => __( 'In this box', 'blocklify-ai' ),
			'columns'     => __( 'Next to each other', 'blocklify-ai' ),
			'col1'        => '1',
			'col2'        => '2',
			'col3'        => '3',
			'col4'        => '4',
			'wideleft'    => '⅔ ⅓',
			'wideright'   => '⅓ ⅔',
			'swipe'       => __( 'Slider', 'blocklify-ai' ),
			'swipeone'    => __( 'Slider, one at a time', 'blocklify-ai' ),
			'align'       => __( 'Text stands', 'blocklify-ai' ),
			'left'        => __( 'Left', 'blocklify-ai' ),
			'center'      => __( 'In the middle', 'blocklify-ai' ),
			'boxed'       => __( 'Boxes with a border', 'blocklify-ai' ),
			'middle'      => __( 'Short boxes stand in the middle', 'blocklify-ai' ),
			'shape'       => __( 'Shape', 'blocklify-ai' ),
			'wide'        => __( 'Wide', 'blocklify-ai' ),
			'flat'        => __( 'Landscape', 'blocklify-ai' ),
			'square'      => __( 'Square', 'blocklify-ai' ),
			'tall'        => __( 'Tall', 'blocklify-ai' ),
			'asitis'      => __( 'As it is', 'blocklify-ai' ),
			'size'        => __( 'Size', 'blocklify-ai' ),
			'video'       => __( 'Address of the video', 'blocklify-ai' ),
			'sound'       => __( 'Address of the sound', 'blocklify-ai' ),
			'file'        => __( 'Address of the file', 'blocklify-ai' ),
			'buttonlook'  => __( 'Look', 'blocklify-ai' ),
			'strong'      => __( 'Strong', 'blocklify-ai' ),
			'quiet'       => __( 'Quiet', 'blocklify-ai' ),
			'full'        => __( 'As wide as the box', 'blocklify-ai' ),
			'about'       => __( 'Kind and size', 'blocklify-ai' ),
			'onfirst'     => __( 'Written on the first photo', 'blocklify-ai' ),
			'onsecond'    => __( 'Written on the second photo', 'blocklify-ai' ),
			'photoside'   => __( 'Photo stands', 'blocklify-ai' ),
			'right'       => __( 'Right', 'blocklify-ai' ),
			'time'        => __( 'Time or date', 'blocklify-ai' ),
			'product'     => __( 'Product', 'blocklify-ai' ),
			'category'    => __( 'Category', 'blocklify-ai' ),
			'count'       => __( 'How many', 'blocklify-ai' ),
			'list'        => __( 'List', 'blocklify-ai' ),
			'layout'      => __( 'Layout', 'blocklify-ai' ),
			'cards'       => __( 'Cards', 'blocklify-ai' ),
			'rows'        => __( 'Rows', 'blocklify-ai' ),
			'table'       => __( 'Table', 'blocklify-ai' ),
			'group'       => __( 'Only from', 'blocklify-ai' ),
			'order'       => __( 'Order', 'blocklify-ai' ),
			'show'        => __( 'What stands on an entry', 'blocklify-ai' ),
			'star'        => __( 'Only entries with a star', 'blocklify-ai' ),
			'points'      => __( 'Included, one in each line', 'blocklify-ai' ),
			'phone'       => __( 'Phone', 'blocklify-ai' ),
			'email'       => __( 'Email', 'blocklify-ai' ),
			'address'     => __( 'Address', 'blocklify-ai' ),
			'hours'       => __( 'Opening hours', 'blocklify-ai' ),
			'topic'       => __( 'Category', 'blocklify-ai' ),
			'topics'      => __( 'Categories', 'blocklify-ai' ),
			'more'        => __( 'Link to all of them', 'blocklify-ai' ),
			'showtopic'   => __( 'Show the category', 'blocklify-ai' ),
			'showdate'    => __( 'Show the date', 'blocklify-ai' ),
			'showauthor'  => __( 'Show the author', 'blocklify-ai' ),
			'showexcerpt' => __( 'Show a few sentences', 'blocklify-ai' ),
			'fresh'       => __( 'Leave out stories that stand further up', 'blocklify-ai' ),
			'nopages'     => __( 'None', 'blocklify-ai' ),
			'numbers'     => __( 'Page numbers', 'blocklify-ai' ),
			'older'       => __( 'A link', 'blocklify-ai' ),
			'menutopics'  => __( 'Categories in the menu', 'blocklify-ai' ),
			'showtoday'   => __( 'Date of today', 'blocklify-ai' ),
			'type'        => __( 'What to list', 'blocklify-ai' ),
			'sort'        => __( 'Order', 'blocklify-ai' ),
			'new'         => __( 'Newest first', 'blocklify-ai' ),
			'old'         => __( 'Oldest first', 'blocklify-ai' ),
			'abc'         => __( 'By name', 'blocklify-ai' ),
			'byhand'      => __( 'As you have put them in order', 'blocklify-ai' ),
			'chance'      => __( 'By chance, new on every visit', 'blocklify-ai' ),
			'showphoto'   => __( 'Show the photo', 'blocklify-ai' ),
			'values'      => __( 'Fields of the entry', 'blocklify-ai' ),
			'key'         => __( 'Field', 'blocklify-ai' ),
			'before'      => __( 'Before it, such as "Price:"', 'blocklify-ai' ),
			'after'       => __( 'After it, such as "per person"', 'blocklify-ai' ),
			'clocktime'   => __( 'Time', 'blocklify-ai' ),
			'finished'    => __( 'What stands there when the time is over', 'blocklify-ai' ),
			'place'       => __( 'Address', 'blocklify-ai' ),
			'slogan'      => __( 'Below the date', 'blocklify-ai' ),
		);
	}
}
