# Starter sites and themes

Any theme or plugin can offer starter sites and tell Mantrio how to behave with a theme. There are two kinds of
starter sites:

| Kind | Made of | What people do with it |
| --- | --- | --- |
| Pack | Files: a WordPress export, and optionally widgets, customizer settings and products | Import it, undo it |
| Kit | Sections of Mantrio, written down as an array | Open it in the studio, change it, launch it |

Call the functions below on `init` or earlier, for example from `functions.php`. They exist only while Mantrio is
active, so check first.

## A pack in your theme

```php
add_action( 'after_setup_theme', function () {
	if ( ! function_exists( 'mantrio_register_starter_site' ) ) {
		return;
	}

	mantrio_register_starter_site( 'my-theme-bakery', array(
		'title'       => 'Bakery',
		'description' => 'Bread, cakes and a page for orders.',
		'theme'       => 'my-theme',
		'type'        => 'restaurant',
		'content'     => get_template_directory() . '/demo/content.xml',
		'widgets'     => get_template_directory() . '/demo/widgets.wie',
		'customizer'  => get_template_directory() . '/demo/customizer.dat',
		'screenshot'  => get_template_directory_uri() . '/demo/screenshot.png',
		'front_page'  => 'Home',
		'posts_page'  => 'News',
		'menus'       => array( 'primary' => 'Main menu' ),
		'plugins'     => array(
			'contact-form-7' => array( 'name' => 'Contact Form 7', 'slug' => 'contact-form-7/wp-contact-form-7.php' ),
		),
	) );
} );
```

Only `title` and `content` are required.

| Key | Meaning |
| --- | --- |
| `title`, `description` | What people read |
| `theme` | Folder of the theme it was made for. Without it the site is offered for every theme |
| `type` | Kind of website, for the filter of the list: `business`, `store`, `magazine`, `education`, `travel`, `restaurant` and so on |
| `categories`, `builder` | Lists of names for the filter |
| `content` | WordPress export (Tools, Export) |
| `widgets` | JSON as written by the plugin Widget Importer & Exporter |
| `customizer` | File as written by the plugin Customizer Export/Import |
| `ambikly` | Products for Ambikly, see below |
| `screenshot`, `preview_url` | Addresses that start with http or https |
| `front_page`, `posts_page` | Titles of the pages that become the front page and the page with the posts |
| `menus` | Place of a menu in the theme => name of the menu in the export |
| `plugins` | Folder of a plugin => `name` and `slug` (its main file). They are offered before the import, from WordPress.org |
| `pro`, `buy_url` | `true` when the site belongs to a paid version, and where to get it |
| `notice` | A sentence shown before the import |

`content`, `widgets`, `customizer` and `ambikly` are addresses, or files inside the folder of the active theme, its child
theme or a plugin. Files elsewhere are refused. A file may have up to 50 MB.

A customizer file changes only settings of its theme, `woocommerce_*` and `gutentor*` options. Allow more with the filter
`mantrio_import_options`, which gets a list of beginnings of option names:

```php
add_filter( 'mantrio_import_options', function ( $starts ) {
	$starts[] = 'my_plugin_';
	return $starts;
} );
```

## Products for Ambikly

`ambikly` names a JSON file. The products go through the REST API of Ambikly itself, so its own checks count, and the undo
removes them again. A product or a category whose address (`slug`) is in the shop already is used as it is. Products with
variants are left out with a note.

```json
{
	"url": "https://demo.example.com/",
	"categories": [
		{ "name": "Bread", "slug": "bread", "description": "", "image": "https://demo.example.com/bread.jpg" },
		{ "name": "Rolls", "slug": "rolls", "parent": "bread" }
	],
	"products": [
		{
			"name": "Rye bread", "slug": "rye-bread", "sku": "RYE", "price": 4.5, "sale_price": 4,
			"description": "<p>Sample text.</p>", "short_description": "Dark and soft.",
			"image": "https://demo.example.com/rye.jpg", "gallery": [], "category": "bread",
			"manage_stock": true, "stock_quantity": 20
		}
	],
	"pages": { "shop": "Shop", "cart": "Cart", "checkout": "Checkout", "account": "My account" }
}
```

`url` is the address of the demo, so that links to it lead to the new site. `pages` names pages of the export, by title or
address.

## A kit

A kit has `pages` instead of `content`, and fits every theme:

```php
mantrio_register_starter_site( 'my-theme-studio', array(
	'title'  => 'Photo studio',
	'type'   => 'portfolio',
	'styles' => array( 'font_heading' => 'fraunces', 'radius' => 4 ),
	'pages'  => array(
		array(
			'id'       => 'home',
			'title'    => 'Home',
			'home'     => true,
			'menu'     => true,
			'sections' => array(
				array( 'section' => 'hero-split', 'data' => array( 'title' => 'Portraits in daylight' ) ),
				array( 'section' => 'testimonials-cards', 'design' => array( 'tone' => 'soft' ), 'sample' => true ),
			),
		),
	),
) );
```

Fields that are not named get the example of the section. `sample` marks invented texts, prices and reviews: the studio
asks for real ones before the launch. The names of all sections and their fields are in `src/Patterns/sections`; see
[patterns.md](patterns.md).

## Tell more about a theme

```php
mantrio_register_theme( 'my-theme', array(
	'name'           => 'My Theme',
	'homepage'       => 'https://example.com/my-theme/',
	'type'           => 'business',
	'title_actions'  => array( 'my_theme_before_content' => 'my_theme_page_title' ),
	'title_selector' => '.my-theme-page-header',
	'companions'     => array( 'my-theme-addons' ),
) );
```

| Key | Meaning |
| --- | --- |
| `name`, `homepage`, `type` | Shown in the list of starter sites |
| `title_actions` | Action => function with which the theme prints a title or breadcrumbs above the content. It is left out on launched pages in full width, because they have a title of their own |
| `title_selector` | CSS selector of that title, for themes that print it without an action. It is hidden on those pages |
| `companions` | Folders of plugins that belong to the theme. When a website brings its own header and footer, what they print into the page is left out like that of the theme |
| `folder` | Folder of the theme on the demo server, when there is one (see below) |
| `needs` | Name of a starter site => plugins, for sites on the demo server whose own file does not name them |
| `parent` | Folder of the free theme, for a paid one that shares its starter sites |
| `on_org` | `false` for a theme that is not on WordPress.org: its sites are then only shown where the theme is installed |

## Packs on a server

The sites of the MantraBrain themes are not in the plugin but on a server. For a theme with a `folder`, the plugin reads
`<server>/<folder>/<folder>-v2.json`, or without it `<server>/<folder>/<folder>.json`. Each site in `demos` has its files
in `<server>/<folder>/<name>/data/`: `content.xml`, `widgets.wie`, `customizer.dat`, and `ambikly.json` when
`plugins_list` contains `ambikly`.

```json
{
	"name": "My Theme",
	"homepage": "https://example.com/my-theme/",
	"demos": {
		"my-theme-bakery": {
			"title": "Bakery",
			"description": "Bread, cakes and a page for orders.",
			"preview": "https://demo.example.com/bakery/",
			"category": [ "all", "food" ],
			"pagebuilder": [ "default" ],
			"isPro": false,
			"core_options": { "blogname": "Bakery", "page_on_front": "Home", "page_for_posts": "News" },
			"customizer_data_update": { "nav_menu_locations": { "primary": "Main menu" } },
			"plugins_list": { "ambikly": { "name": "Ambikly", "slug": "ambikly/ambikly.php" } }
		}
	}
}
```

Use another server with `mantrabrain_starter_sites_api_uri`:

```php
add_filter( 'mantrabrain_starter_sites_api_uri', function () {
	return 'https://demo.example.com/packs/';
} );
```

## Hooks

Filters:

| Name | Gets |
| --- | --- |
| `mantrio_starter_sites` | All starter sites, id => site |
| `mantrio_themes` | All known themes, folder => data |
| `mantrio_import_options` | Beginnings of the option names a customizer file may set |
| `mantrio_menu_location` | Place of the main menu, found by its name |
| `mantrio_leave_theme` | `true`, name of the action, function: whether something the theme prints is left out on pages with their own header and footer |
| `mantrio_area` | Kind of the page that is shown, which decides about its header and footer: `posts`, `archives`, `shop`, `checkout`, `trips`, `courses`, `entries`, `pages` or `lost` |
| `mantrio_wide_page` | Whether a page (cart, checkout) gets the full width, and the post |
| `mantrio_visitor_words` | Lists of words visitors read (text domain => files `.l10n.php`) for a page with a language of its own, and that language, such as `es`. For add-ons that show words of their own |
| `mantrio_page_language` | Language of a page of Mantrio, such as `ar` or `pt-BR`, and the id of the page. Empty means that of WordPress |
| `mantrio_form_limit` | Messages one browser may send in ten minutes |
| `mantrio_form_file_size` | Largest size of a file in a form, in bytes |
| `mantrio_form_is_spam` | Whether a message is spam, the values, the answers |
| `mantrio_share_links` | Links to share an article, and its id |
| `mantrio_has_seo_plugin` | Whether another plugin writes the data for search engines |
| `mantrio_structured_data` | Data of an article for search engines |
| `mantrio_sign_pass` | Whether a visitor sees the website although the sign "Opening soon" is on |
| `mantrio_way` | Steps of the breadcrumbs, from the front page to the page that is shown |
| `mantrio_agent_tools` | Tools of the apps that build in the studio, name => tool |
| `mantrio_agent_instructions` | What such an app is told at the beginning |
| `mantrio_agent_origins` | Hosts whose web pages may talk to the tools |
| `mantrio_list_kinds` | Ready-made kinds of lists |
| `mantrio_list_schema` | Data of an entry for search engines, the post, the list |

Actions: `mantrio_loaded`, `mantrio_imported` after an import, with the site and the id of the entry in the
history, `mantrio_form_received` after a message, with its id and the values, and `mantrio_agent_changed` after an app has
changed a website (see [connect-ai.md](connect-ai.md)).

### For add-ons

A form can need something Mantrio itself does not do, such as a payment. Its block then has the attribute `needs`, and
Mantrio keeps the form closed until an add-on says that it can. So a form never pretends to work after its add-on was
switched off. Values of an add-on in a section start with `pro_`. Mantrio keeps them, also while the add-on is off.

| Filter | Gets |
| --- | --- |
| `mantrio_access` | Whether somebody may do something in Mantrio, and what: it can take rights away, never give them |
| `mantrio_form_ready` | `false`, what the form needs, the form: whether it can work now |
| `mantrio_form_fields` | Fields of a section with a form, in the studio |
| `mantrio_question_kinds` | Kinds of questions |
| `mantrio_question_fields` | Fields of one question, in the studio |
| `mantrio_question_saved` | A question on its way from the section to the block, and the row of the section |
| `mantrio_question_clean` | A question on its way out of the block, and what stood there |
| `mantrio_form_attributes` | Attributes of the block, the values of the section |
| `mantrio_form_definition` | The form as the server knows it, the attributes of the block |
| `mantrio_form_starts` | Ready forms |
| `mantrio_form_question` | HTML of one question, the question, its place with value and error, the form |
| `mantrio_form_html` | HTML of the whole form, the form, its id, what was sent |
| `mantrio_form_asks` | Whether a question is asked, the question, the form, the answers |
| `mantrio_form_answer` | An answer and its error, the question, the form, the other answers |
| `mantrio_form_refuse` | A sentence that stops the message, the form, the answers, the post |
| `mantrio_form_next` | Address the browser goes to after a message, its id, the form, the answers, the place |
| `mantrio_message_answers` | Answers as they are kept, the form, the values |
| `mantrio_message_mail` | Text of the mail about a message, its id, the form |
| `mantrio_message_row` | A message for the screen. `notes` are shown as badges |
| `mantrio_message_shows` | More choices for "Show" above the messages: `array( value, name )` |
| `mantrio_message_query` | Query for the messages, the choice in "Show" |
| `mantrio_share_site` | `null`, the link: a website for a link of the add-on. Check the secret in it yourself |
| `mantrio_share_asks` | Questions for somebody who answers "Looks good" |
| `mantrio_share_answer` | The answer, the website, what they filled in. A `WP_Error` refuses it |
| `mantrio_share_look` | `name`, `logo`, `color` and `on` for the bar on a shared draft |
| `mantrio_app_data` | Data for the screens |

In the browser, with `wp.hooks.addFilter`, before the script `mantrio-app`: `mantrio.tabs`, `mantrio.screens`,
`mantrio.settings` (a part of the settings), `mantrio.message` (below a message), `mantrio.share` (in "Show it to others"), `mantrio.section` (below the fields of a
section) and `mantrio.field` (a field whose `ui` is a name of your own).

## Names of version 1

Everything a theme or an add-on for MantraBrain Starter Sites 1.x could use still works:

- the function `mb_starter_sites()` and the screen `themes.php?page=starter-sites`
- the filters `mantrabrain_starter_sites_supported_themes`, `mantrabrain_starter_sites_demo_directory_mapping`,
  `mantrabrain_starter_sites_api_uri`, `mantrabrain_starter_sites_demo_plugins`,
  `mantrabrain_starter_sites_pro_demo_import`, `mantrabrain_show_demo_importer_page`,
  `mantrabrain_customizer_demo_import_settings` and `mantrabrain_widget_demo_import_settings`
- the actions `mantrabrain_starter_sites_loaded`, `mantrabrain_ajax_before_demo_import`,
  `mantrabrain_ajax_before_dummy_xml_import`, `mantrabrain_ajax_dummy_xml_imported`, `mantrabrain_ajax_demo_imported`,
  `mantrabrain_widget_importer_before_widgets_import` and `mantrabrain_widget_importer_after_widgets_import`

An import now runs in several short requests. The actions still fire once each and in the old order, but not all in the
same request.
