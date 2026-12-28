# Sections

A section is a part of a page: an opening, prices, reviews. It is data (fields) and a function that turns the data into
native blocks. Nothing of the plugin is needed to show a launched page, except for forms and lists: they have a block of their
own, with a plain link inside for the time without the plugin.

The sections of the plugin are in `src/Patterns/sections`, one file for each group. Each file returns name => section.

## Add a section

```php
use Mantrio\Patterns\Blocks;
use Mantrio\Patterns\Fields as F;

add_action( 'mantrio_loaded', function () {
	mantrio_register_section( 'my-steps', array(
		'title'       => 'Three steps',
		'category'    => 'features',
		'description' => 'How it works, in three boxes.',
		'fields'      => array_merge(
			F::intro( 'How it works', 'Three steps to your cake' ),
			array(
				'items' => F::items(
					array( 'title' => F::text(), 'text' => F::long() ),
					array( array( 'Order', 'Tell us what you like.' ), array( 'Taste', 'Try it first.' ), array( 'Eat', 'We bring it.' ) )
				),
			)
		),
		'render'      => function ( $data, $tone ) {
			$cards = array();
			foreach ( $data['items'] as $item ) {
				$cards[] = $tone->card( $tone->title( $item['title'], 's', 3 ) . $tone->text( $item['text'] ) );
			}

			return $tone->section( $tone->intro( $data ) . Blocks::grid( $cards, 3 ) );
		},
	) );
} );
```

It is then in the library of the studio, in the block editor and in what the AI may choose. The function
`mantrio_register_section` gives `false`, and a notice in the debug log, when something is missing.

| Key | Meaning |
| --- | --- |
| `title`, `description` | What people and the AI read |
| `category` | One of `Mantrio\Patterns\Library::categories()` |
| `fields` | What can be filled in |
| `render` | Gets the clean data, a `Mantrio\Patterns\Tone` and, for headers and footers, the menu and the name of the site |
| `tone` | Colours it starts with: `light`, `soft`, `dark` or `brand` |
| `when` | Function that says whether the section works here, for example only with a shop |
| `presets` | More starts of the same section: name => title, description, data |
| `rhythm` | Room (`small`, `normal`, `large`) and title (`statement`, `usual`, `quiet`) on websites with a rhythm, such as `array( 'small', 'quiet' )` |
| `by_hand` | `true` keeps it away from the AI and from the block editor |

## Fields

Made with `Mantrio\Patterns\Fields`: `text`, `long` (several lines, simple formatting), `url`, `photo`, and `items`, a
list of small groups. Numbers, days, choices, switches and the fields for posts and lists are arrays with a `type`; see
`src/Patterns/sections/news.php` and `lists.php`. `'ai' => false` keeps a field away from the AI. `intro` and `buttons` give the usual fields for the start and the buttons of a section. A label is
found by the name of the field in `Fields::labels()`.

Every `photo` gets a companion by itself: `<name>_at`, the point that stays in view when the photo is cut. It is kept as
"30 20 corner": percent from the left and from the top, and the photo it was chosen for, so it is void as soon as the photo
changes. In `render` it stands in the photo as `at`; `Blocks::image`, `face` and `cover` use it. For a photo that is never cut,
such as a logo, use `Fields::whole()`. A field that came later can say in `'old'` what older data mean without it.

`'type' => 'pick'` lets people choose one trip, course, or group of them by name; `from` says where they come from, such as `trips.items`. See
`src/Patterns/sections/trips.php`.

No shortcodes: use the block of the other plugin. Where it has none, add its part to `Mantrio\Blocks\Others`, and write
`Blocks::plugin( 'sikshya:levels' )`. A part that may print nothing goes through `Blocks::maybe()`. The whole section is hidden
from visitors then. Say so in the studio with a line of text while `Library::is_marked()`.

Values are cleaned when they are saved and again before they are drawn, so `render` may use them as they are. A `photo`
arrives as an array with `url`, `alt` and `id`; an address as a complete URL.

## Drawing

Use `Tone` for everything with a colour, a size or a space, so that the section follows the look of the website:
`section`, `intro`, `eyebrow`, `title`, `text`, `buttons`, `card`, `badge`, `link`, and `$tone->color['line']` for single
colours. Use `Blocks` for the rest: `group`, `row`, `columns`, `grid`, `heading`, `paragraph`, `items`, `image`, `cover`,
`details`, `tabs`, `video`, `space`, `line`, `plugin`, `products`, `maybe`, and:

- `mosaic`: boxes with their own widths in twelfths of a row. It writes a normal columns block with the widths in percent, and
  the classes `mantrio-mosaic-<gap>` and `mantrio-span-<n>` make the gaps even.
- `icon`: an icon of Lucide. `src/Design/icons.php` has those that are used most, `icons-more.php` the rest; it is only read when
  a page needs it. The picker reads `assets/icons.json`. All three come from `resources/build.mjs`: a name in `shown` there makes
  an icon popular. The block is an empty spacer with a class, so nothing is left over without the plugin.

A section can have other values on tablets (`t`, up to 1024 pixels) and phones (`m`, up to 600) in its design: `top`, `bottom`,
`cols`, `titles` (percent) and `align`. They become classes such as `mantrio-m-tx-center` and `mantrio-m-fs-30-432-54` (a title of
`clamp(30px,4.32vw,54px)`), and need nothing from `render`. What a part of the free layout has for itself counts first.

`$tone->box()` gives the look of one box of the free layout; `Mantrio\Design\Part` says which values a box and a part may have.

If you write blocks of your own, write exactly what the block editor saves, or it calls the block damaged. Two rules help:

- No `rgba()` in inline styles. WordPress removes it when somebody without the right `unfiltered_html` saves the page. Write
  `#ffffffc2` instead.
- CSS for a class goes to `Mantrio\Design\Classes`. It is printed only on pages that use the class.
- No class or script of the plugin that the section needs to be readable. `mantrio-slide` (a row to swipe), `mantrio-logo`, `mantrio-time`
  and `mantrio-compare` in `src/Patterns/sections/trust.php` are examples: without the plugin they are a normal grid or table.

`wp eval-file tests/smoke.php` checks both, and that every section has a picture for the library in
`assets/sections/<name>.webp`.

### Rhythm

Websites made since 2.1 have `rhythm: steps` in their styles: `Mantrio\Design\Rhythm` chooses the room and the size of the title
by the name or category of a section, neighbours on one ground share their room, and `Blocks::grid()` leaves no hole in the last
row. Older websites do not have the value and are drawn as before. What somebody sets for a section (room, size of titles,
number beside each other) counts first. `photos` in the styles (`natural`, `warm`, `cool`, `mono`) treats all photos alike, with
CSS alone; logos and products stay as they are. Facts go through `Mantrio\Patterns\Glue`, so a phone number or a time does not
break into two lines.

## Blocks in the block editor

`Mantrio\Blocks\Group::ready()` has the ready arrangements: name => title, what it is for, words to find it, blocks. The
filter `mantrio_ready_blocks` adds more. Each has exactly one block on the outside. Its icon is in `Group::ICONS`.

## Dynamic data

`Mantrio\Blocks\Data` has the values: `fact:phone`, `entry:title`, `site:year`, `visitor:name`, `field:<name>`. They are the source
`mantrio/data` for the block bindings of WordPress (`key`, `before`, `after`, `other`), or
`<span class="mantrio-data" data-mantrio-data="site:year">` inside a text. In the studio people write `{phone}` or `{year}`.
A custom field shows to visitors only when somebody who may build websites and edit the posts of others has saved a page with it.

## Change what is there

`mantrio_sections` filters all sections, `mantrio_looks` the looks (whole sets of colours, fonts and corners).
