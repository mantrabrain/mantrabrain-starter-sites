# How it is built

The folder and the main file keep the name `mantrabrain-starter-sites`, because the plugin on WordPress.org has this name
and existing sites get their update by it. So does the text domain, because translations on
WordPress.org need the name of the folder. Everything else is called `blocklify_ai_`, `Blocklify\` and `blocklify-ai`.

## Parts

| Folder | What it does |
| --- | --- |
| `src/Core` | Start, settings, who may do what, history, update from older versions, safe reading of addresses |
| `src/Rest` | REST API `blocklify-ai/v1`, the only way the screens talk to the server |
| `src/Admin` | The app in the admin, and the panel in the block editor |
| `src/Themes` | Known themes and all starter sites |
| `src/Import` | Import of a pack, products for Ambikly, the job, the copy of the setup, undo |
| `src/Builder` | Websites of the studio, versions, kept sections, preview, launch, header and footer, announcements, photos, kits, the link for guests with its notes |
| `src/Move` | Reads pages of other builders into sections (`Builders`, `Html`, `Mover`), and puts the new pages in their place at the launch, with the way back (`Takeover`) |
| `src/Patterns` | Sections: fields, drawing, library |
| `src/Design` | Colours, fonts, corners, own fonts, design of single sections and parts |
| `src/Blocks` | The group in the block editor: ready arrangements, countdown, map, share, contents, dynamic data, parts of other plugins |
| `src/Forms` | Forms with their questions, files, messages |
| `src/News` | Sections with posts, article pages, what search engines read about them |
| `src/Lists` | Lists with their fields, entries, import and export, the list block, entry pages, the index for filters |
| `src/Shop` | WooCommerce and Ambikly |
| `src/Partners` | Trips of Yatra and courses of Sikshya: what is there, for the fields and the links, and installing them. The sections are in `src/Patterns/sections/trips.php` and `courses.php`, the look in `assets/partners.css` |
| `src/Ai` | Providers, keys, limits, writer |
| `resources/app` | Source of the screens. `npm install` and `npm run build` make `assets/app.js` and `assets/editor.js` |

`Blocklify\Core\Plugin::boot()` starts the modules. Each has a static function `hooks()`. The filter `blocklify_ai_modules`
can take one away or add one.

## Header, footer and menu

`header` and `footer` of a website are the standard. `parts` holds versions with a key and a name. A page (`header`, `footer`) and
an area (`areas`) name a key, `none`, or nothing for the standard. Pages of the website do not follow the areas. `Builder\Parts`
decides, `resources/app/parts.jsx` does the same in the studio.

`menu` is a flat list of rows with a level from 0 to 2. Pages that are not in it are put at the end, so that an old website
without rows has the menu it always had. `Builder\Menu` makes the tree, `assets/frame.css` opens it with popovers, without a script.

## Pages in a cache

A cache plugin forgets a page when that page is saved. Header, look, announcement, facts and entries of lists are on many pages
that nobody saved. `Core\Cache` listens to these options and to entries, and clears the cache plugin once at the end of the
request. Hosts can join with the action `blocklify_ai_clear_cache`.

## What is stored

| Option | Content | Loaded on every page |
| --- | --- | --- |
| `blocklify_ai_settings` | Settings | no |
| `blocklify_ai_keys` | Keys, encrypted | no |
| `blocklify_ai_sites`, `blocklify_ai_site_<id>` | List of the websites in the studio, and each of them | no |
| `blocklify_ai_styles` | Look of the launched website | yes |
| `blocklify_ai_frame` | Header, footer and announcement of launched websites | yes |
| `blocklify_ai_fonts` | Own fonts; the files are in `uploads/blocklify-fonts` | yes, once there is one |
| `blocklify_ai_lists` | Lists and their fields | yes, once there is one |
| `blocklify_ai_lists_index` | State of the index | yes, once there is a list |
| `blocklify_ai_lists_gone` | Names of removed lists, so that the studio can say what is missing | no |
| `blocklify_ai_facts` | Phone, address and other facts of the launched website, for dynamic data | yes, once there is one |
| `blocklify_ai_shown_fields` | Fields of entries that pages may show to visitors | yes, once there is one |
| `blocklify_ai_versions_<id>` | Earlier versions of a website, packed | no |
| `blocklify_ai_saved` | Kept sections | no |
| `blocklify_ai_share_<id>` | Link of a draft for guests, its last day, and the notes (200 at most) | no |
| `blocklify_ai_form_<id>` | Forms visitors can send, so that nobody can send another one | no |
| `blocklify_ai_files_key` | Key for the files people send | no |
| `blocklify_ai_usage` | Requests to the AI this month | no |
| `blocklify_ai_history` | Imports and launches | no |
| `blocklify_ai_job` | The work that is going on | no |
| `blocklify_ai_backup`, `blocklify_ai_backup_before_<id>` | Setup before each import, for the undo | no |
| `blocklify_ai_before_<id>` | Pages as they were before a launch changed them | no |
| `blocklify_ai_made_<id>` | Products and attributes an import made | no |

On a site that has launched nothing, visitors cause no query and get no file of the plugin.

Messages are posts of the type `blocklify_message`, which is not public. Their files are encrypted in a folder of the
uploads whose name cannot be guessed. Entries of a list are posts of the type `bk_<list>`, with their values in post meta.
The tables `blocklify_ai_entries` and `blocklify_ai_values` only make filters fast; they hold nothing that is not in the
posts, and are built again when they are missing.

## Job

An import, a launch and an undo are lists of steps (`Blocklify\Import\Job`). One request works for some seconds, keeps
where it is, and the browser asks for the next. When the browser is closed, the cron of WordPress goes on. A lock makes
sure that only one request works at a time. A step that stops the server three times is left out with a note. Nothing on
the site changes before all files are fetched and checked.

Everything made in a job is marked with its id. The undo removes what is marked and not changed since, and puts the setup
back from the copy. Several imports can be undone in any order.

The copy is sealed at the end of a job: it forgets what the job has not touched, and notes how the rest looks (`state()`).
What is different at the undo was changed by the owner and stays. `Job::outlook()` tells all this beforehand, for the dialog.
Options are compared as texts, because a number is still a number until the request ends.

## Sections that wait

A section that would be empty (no products, trips, entries) has a class `bk-needs-<word>`. `Blocklify\Design\Needs` asks at every
visit whether there is something, so the section appears by itself. Without the plugin the class does nothing.

## Launch

`Blocklify\Builder\Composer` makes pages of native blocks from the document of the studio. It knows the hash of what it
wrote, so a page that was changed in the block editor afterwards is never overwritten unasked. Without the plugin the pages
stay as they are. The theme then draws header, footer, title and fonts, a form is a link to the email address, a list is a
link, and entries of lists have no page. `Blocklify\Lists\Lists::code()` writes a small plugin that keeps the entries and
their pages. Lists of posts are blocks of WordPress and go on working.

WordPress before 6.8 does not know everything newer blocks have. `Blocklify\Patterns\Older` writes them in the older form
there, so that the block editor finds every block valid.

## Rights

`Blocklify\Core\Access` has four questions: `import` (change the whole site), `manage` (settings and keys), `build`
(pages) and `ai`. Every route of the REST API names one of them in `Blocklify\Rest\Api::register()`. The front page, the
menu and the design of the whole site need the rights of WordPress for them, too.

## Link for guests

`Blocklify\Builder\Share` shows a draft to everybody who has its link: `/?blocklify_share=<id>.<key>`. The key has 40
random characters, is compared in constant time, and ends on its day, with "Make a new link" and with "Switch the link off".
The page is drawn like a launched one, without marks of the studio, and tells search engines and caches to leave it alone.

`POST /note` is the only route without a login apart from the forms. It needs the key, takes plain text only, 20 notes in ten
minutes from one address (kept as a hash for that time), and mails the maker once an hour at most. Guests can read the notes
of the draft and add some. They cannot change anything.

## Checks

```
wp eval-file tests/smoke.php
```

draws every section, makes and undoes a launch of every kit, calls every route as every role, and compares the site before
and after. It works on a site where the plugin is active and cleans up after itself; use a test site all the same.

Make the template for translations from the built scripts, so that the texts of the screens are found under the name of the
file that WordPress loads:

```
npm run build && npm run pot
```

## Removing the plugin

`uninstall.php` deletes settings, keys and temporary data. With the setting "Remove all data with the plugin" it also
deletes the websites of the studio with their versions, the history, own fonts, and the messages of forms with their files.
Pages, posts, images, menus and the entries of lists always stay.
