# How it is built

The folder and the main file keep the name `mantrabrain-starter-sites`, because the plugin on WordPress.org has this name
and existing sites get their update by it. So does the text domain, because translations on
WordPress.org need the name of the folder. Everything else is called `mantrio_`, `Mantrio\` and `mantrio`.

## Parts

| Folder | What it does |
| --- | --- |
| `src/Core` | Start, settings, who may do what, history, update from older versions, safe reading of addresses |
| `src/Rest` | REST API `mantrio/v1`, the only way the screens talk to the server |
| `src/Admin` | The app in the admin, and the panel in the block editor |
| `src/Themes` | Known themes and all starter sites |
| `src/Import` | Import of a pack, products for Ambikly, the job, the copy of the setup, undo |
| `src/Builder` | Websites of the studio, versions, kept sections, preview, launch, header and footer, announcements, photos, kits, the link for guests with its notes |
| `src/Move` | Reads pages of other builders into sections (`Builders`, `Html`, `Mover`), and puts the new pages in their place at the launch, with the way back (`Takeover`) |
| `src/Patterns` | Sections: fields, drawing, library |
| `src/Design` | Colours, fonts, corners, own fonts, design of single sections and parts |
| `src/Blocks` | The group in the block editor: ready arrangements, countdown, map, video after a click, share, contents, dynamic data, parts of other plugins |
| `src/Forms` | Forms with their questions, files, messages |
| `src/News` | Sections with posts, article pages, what search engines read about them |
| `src/Carry` | A website as a file: `Save`, `Open`, and what both need: `Zip`, `Walk` (all photos and choices of a document), `Room` (the folder for files on their way) |
| `src/Lists` | Lists with their fields, entries, import and export, the list block, entry pages, the index for filters |
| `src/Shop` | WooCommerce and Ambikly |
| `src/Partners` | Trips of Yatra and courses of Sikshya: what is there, for the fields and the links, and installing them. The sections are in `src/Patterns/sections/trips.php` and `courses.php`, the look in `assets/partners.css` |
| `src/Ai` | Providers, keys, limits, writer |
| `src/Agent` | Apps such as Claude or ChatGPT that work in the studio, see [connect-ai.md](connect-ai.md) |
| `resources/app` | Source of the screens. `npm install` and `npm run build` make `assets/app.js` and `assets/editor.js` |

`Mantrio\Core\Plugin::boot()` starts the modules. Each has a static function `hooks()`. The filter `mantrio_modules`
can take one away or add one.

## Header, footer and menu

`header` and `footer` of a website are the standard. `parts` holds versions with a key and a name. A page (`header`, `footer`) and
an area (`areas`) name a key, `none`, or nothing for the standard. Pages of the website do not follow the areas. `Builder\Parts`
decides, `resources/app/parts.jsx` does the same in the studio.

`menu` is a flat list of rows with a level from 0 to 2. Pages that are not in it are put at the end, so that an old website
without rows has the menu it always had. `Builder\Menu` makes the tree, `assets/frame.css` opens it with popovers, without a script.

## Links to a place on a page

`section:ID` in a link field, in the menu or in the bar of phones leads to a section. `Builder\Places::settle()` sets these links right at
every saving: they are stored as `section:ID@PAGE#NAME`, so header, announcement and launch draw them without looking for the
section. The name is `design.anchor`, which the section prints as its id. A section without one gets it from its title, or from its
kind when the title has no Latin letters, and keeps it when the title changes. The link to a section that is gone leads to its page.

A website with `auto_menu` (all made since 2.1), one page and no rows in `menu` gets its menu from its sections. `Menu::picks()`
chooses them, `Menu::arranged()` puts them in place of the page, and nothing of it is stored until somebody arranges the menu.
A small script closes the menu of the phone after a tap; it is printed only where the header leads to such a place.

## Pages in a cache

A cache plugin forgets a page when that page is saved. Header, look, announcement, facts and entries of lists are on many pages
that nobody saved. `Core\Cache` listens to these options and to entries, and clears the cache plugin once at the end of the
request. Hosts can join with the action `mantrio_clear_cache`.

## What is stored

| Option | Content | Loaded on every page |
| --- | --- | --- |
| `mantrio_settings` | Settings | no |
| `mantrio_keys` | Keys, encrypted | no |
| `mantrio_sites`, `mantrio_site_<id>` | List of the websites in the studio, and each of them | no |
| `mantrio_styles` | Look of the launched website | yes |
| `mantrio_frame` | Header, footer, announcement and contact bar of launched websites | yes |
| `mantrio_fonts` | Own fonts; the files are in `uploads/mantrio-fonts` | yes, once there is one |
| `mantrio_lists` | Lists and their fields | yes, once there is one |
| `mantrio_lists_index` | State of the index | yes, once there is a list |
| `mantrio_lists_gone` | Names of removed lists, so that the studio can say what is missing | no |
| `mantrio_facts` | Phone, address and other facts of the launched website, for dynamic data | yes, once there is one |
| `mantrio_shown_fields` | Fields of entries that pages may show to visitors | yes, once there is one |
| `mantrio_sign` | The sign "Opening soon": on or off, its sentence, what it shows, the secret of the link past it | yes, once it was used |
| `mantrio_versions_<id>` | Earlier versions of a website, packed | no |
| `mantrio_saved` | Kept sections | no |
| `mantrio_share_<id>` | Link of a draft for guests, its last day, and the notes (200 at most) | no |
| `mantrio_form_<id>` | Forms visitors can send, so that nobody can send another one | no |
| `mantrio_files_key` | Key for the files people send | no |
| `mantrio_usage` | Requests to the AI this month | no |
| `mantrio_agent` | Whether apps may connect | yes, once it was used |
| `mantrio_agent_keys` | Connected apps, with the hash of their keys and never the keys | no |
| `mantrio_agent_log_<id>` | What apps have changed in a website, for taking it back | no |
| `mantrio_agent_log_diary` | What apps have done beside the websites, such as an article or a photo | no |
| `mantrio_reviews_gone` | Keys of reviews that still stand on a website although their message is deleted. No names, no words | no |
| `mantrio_reviews_out` | Keys of reviews that were taken back, with hashes of words and name, so that no older copy brings them back | no |
| `mantrio_agent_asks` | Proposals that wait for the yes of the owner, for 30 days | no |
| `mantrio_look_*` | Pages an app wants to see, and their pictures, for ten minutes | no |
| `mantrio_history` | Imports and launches | no |
| `mantrio_job` | The work that is going on | no |
| `mantrio_backup`, `mantrio_backup_before_<id>` | Setup before each import, for the undo | no |
| `mantrio_before_<id>` | Pages as they were before a launch changed them | no |
| `mantrio_made_<id>` | Products and attributes an import made | no |

On a site that has launched nothing, visitors cause no query and get no file of the plugin.

Messages are posts of the type `mantrio-message`, which is not public. Their files are encrypted in a folder of the
uploads whose name cannot be guessed. Entries of a list are posts of the type `mantrio_<list>`, with their values in post meta.
The tables `mantrio_entries` and `mantrio_values` only make filters fast; they hold nothing that is not in the
posts, and are built again when they are missing.

A review in a message (`Forms\Reviews`, `Patterns\Review`) goes into the draft of a website only when a person presses
"Show on the website", only when the customer has ticked the box for it (question `publish`), and word by word. The entry has
the key of its message in the field `review`, and its box on the page the class `mantrio-review-KEY`; so the review is found in
drafts and on launched pages. AI and apps can move such an entry or take it out, but `Review::keep()` puts its words back. A new
design for reviews takes its fields from `F::quote()` and `F::google()` and draws with `Review::stars()`, `date()`, `mark()` and
`google()`; then it is offered in Messages by itself. There is no star markup for search engines on purpose.
What was taken back is dropped by `Reviews::clean()` whenever a website is saved and once more at the launch, also a copy without
a key that has the same words and name.

## Job

An import, a launch and an undo are lists of steps (`Mantrio\Import\Job`). One request works for some seconds, keeps
where it is, and the browser asks for the next. When the browser is closed, the cron of WordPress goes on. A lock makes
sure that only one request works at a time. A step that stops the server three times is left out with a note. Nothing on
the site changes before all files are fetched and checked.

Everything made in a job is marked with its id. The undo removes what is marked and not changed since, and puts the setup
back from the copy. Several imports can be undone in any order.

The copy is sealed at the end of a job: it forgets what the job has not touched, and notes how the rest looks (`state()`).
What is different at the undo was changed by the owner and stays. `Job::outlook()` tells all this beforehand, for the dialog.
Options are compared as texts, because a number is still a number until the request ends.

## Sections that wait

A section that would be empty (no products, trips, entries) has a class `mantrio-needs-<word>`. `Mantrio\Design\Needs` asks at every
visit whether there is something, so the section appears by itself. Without the plugin the class does nothing.

## Launch

`Mantrio\Builder\Composer` makes pages of native blocks from the document of the studio. It knows the hash of what it
wrote, so a page that was changed in the block editor afterwards is never overwritten unasked. Without the plugin the pages
stay as they are. The theme then draws header, footer, title and fonts, a form is a link to the email address, a list is a
link, and entries of lists have no page. `Mantrio\Lists\Lists::code()` writes a small plugin that keeps the entries and
their pages. Lists of posts are blocks of WordPress and go on working.

WordPress before 6.8 does not know everything newer blocks have. `Mantrio\Patterns\Older` writes them in the older form
there, so that the block editor finds every block valid.

## Old addresses

When a launch or its undo gives a public page another address, `Mantrio\Builder\Addresses` renames all pages at once, so that
two can swap their names, and keeps the old address of each page and of the pages below it as `_mantrio_old_path` in the meta of
the page: a path without the address of the site. Only when WordPress has found nothing (404) it looks there and answers with a
301 to where the page is now. So a real page always wins, a private one is left alone, other visits cost nothing, and there are
no chains. The answer is not for caches: browsers keep a 301 for good, and after an undo two of them would lead round in a circle.
`wp_old_slug_redirect()` of WordPress does this for posts only.

## The sign "Opening soon"

`Mantrio\Builder\Sign` answers at the start of `template_redirect` with a small page of its own: 503, `Retry-After`, `noindex`, not
for caches. What answers before that hook is not touched: the admin, the login, REST, cron, `admin-ajax.php`, `wc-api`, files, and
the addresses of the AI connection. These pass: people with `edit_posts`, a draft with its link for guests, `robots.txt`, the icon,
the privacy policy, and a browser with the cookie of the secret link (`?mantrio_open=<key>`). Requests with POST, receipts and
`wc-ajax` go through the hook first, so that whoever they are for can answer. Below `/.well-known/` the answer to an unknown address
stays 404, because programs try several of them. `POST /sign` needs `manage` and a person: no password for programs, and no tool of
the AI connection. `Sign::others()` knows some plugins that show a sign, too. WooCommerce draws its own later, so there are never two.

## Opening hours and the contact bar

`Mantrio\Builder\Hours`: the facts of a website may have `opening`: `days` (`mon` to `sun`, each a list of up to two times, empty
for closed, `00:00` to `00:00` for the whole day, an end before the start is on the next day) and `special` (`from`, `until`, `hours`,
`note`). Without it `hours` is the text it always was; with it that text is kept for the way back. `{hours}`, the section
`contact-hours` with `from: facts`, and the structured data come from it, in the language of the page and the time format of
WordPress. A special day carries the class `mantrio-until-YYYYMMDD` and leaves by itself. `Meta` writes a `LocalBusiness` only when
name, address and `opening` are there and no SEO plugin is. Nothing says "open now": a page out of a cache would lie.

`Mantrio\Builder\Bar`: the document may have `bar`: `on` and up to three `buttons` (`call`, `whatsapp`, `route`, `email`, `link`). A
launch copies it with its facts into `mantrio_frame` under `bars`, so the undo takes it back, and it also shows with the header of
the theme. Links and CSS (`assets/bar.css`, up to 600 px), no script. A button whose fact is missing is not shown, nor is WhatsApp
whose number does not begin with `+` or `00` and the code of the country. Not on cart and checkout. In the studio the bar is the part `bar` of `POST /render`.

## Small words visitors read

A website or a page may have a language of its own (`Mantrio\Builder\Language`). `Mantrio\Builder\Spoken` then puts lists behind the
translations WordPress has: `languages/visitors/<language>.l10n.php` with the words of this plugin that visitors see, and
`wordpress-<language>.l10n.php` with days, months, numbers and comments, the latter only when the language is not installed. The
first translation that knows a word wins, so one from WordPress.org always comes before a list, word by word. There are lists for
Arabic, Dutch, French, German, Italian, Portuguese (`pt`, and `pt-BR` with what differs) and Spanish. Add-ons bring theirs with
the filter `mantrio_visitor_words`. A website without a language of its own never loads them and stays as it was.

**The words of this plugin in these lists were not written by native speakers, and none has checked them.** They use the polite or a
neutral form. Whoever knows one of the languages is welcome to correct them. Most of the words in `wordpress-*.l10n.php` come from
the official translations of WordPress; some were changed to the polite form, and the names of months to small letters.

A new word that visitors see has to go into all lists; the test `spoken` in `tests/smoke.php` finds those that sections and forms show.

`date_format` and `time_format` follow the language of the page when nobody has chosen them: when they are those of a new WordPress
(`F j, Y`, `g:i a`) or the usual ones of the language of the site. Any other format stays. `en-GB`, `en-AU` and others write the day first.

`Language::missing()` says which languages nobody has words for: in `check_website`, after `create_website`, `update_facts` and
`update_page`, and in the check-up of the studio. `POST /language` installs one from WordPress.org, only after a click of an administrator.

## A website as a file

"Save as a file" (card of a website, More in the studio) makes one ZIP, "Open a file" (My websites, and below the ways to start) makes a new website from it. Nothing that is here is changed, and nothing goes live.

| In the ZIP | What |
|---|---|
| `mantrio.json` | `mantrio: "website"`, `format`, `made_with` (version of the plugin), `home` and `mark` of the site, `site` (the document), `photos` (number in the document => file, name, title, alt, caption, text), `fonts`, `lists`, `names` of the sections |
| `photos/<number>.<ending>` | The photos the document shows |
| `fonts/<n>.woff2` | Own fonts, only when somebody says that their licence allows it |

**`format`** goes up only when an older plugin would read the file wrongly; it then refuses it and asks for an update. A new field of the document needs nothing: it goes through `Sites::clean()`, and a photo in it has to be known to `Walk`. A field only this site needs belongs in `Save::HERE_SITE` or `HERE_PAGE`.

**Not in the file:** messages, keys, links for guests and their notes, users, history, what somebody wrote for the AI, the receivers of forms (`mailto`), entries of lists. The window for saving says what of this matters for the website at hand.

**Numbers.** The ids of photos are replaced by those of the new site. Products, categories, blocks and forms of other plugins have other ids there, so they are emptied, and the person reads on which pages to choose again. `mark` is a hash with a secret of the site: when it is this very site, they stay. `pro_` fields stay either way.

**The file is a stranger's** (`Open`, `Zip`):

* Rights `build` and `upload_files`, only over REST with its nonce. The rooms `uploads/mantrio/site-<32 random signs>` belong to one user, refuse visitors, and are cleared after a day (`mantrio_carry_tidy`).
* Limits for the file, all of it unpacked, one photo, the description, the number of entries (`mantrio_file_limits`). An archive that lies about a size gets no byte more than it said. `ZipArchive`, else the PclZip of WordPress.
* Only names from the description are unpacked, into a file whose name we choose. So no path in the archive matters.
* A photo has to be one by its content, and its type allowed in this media library. SVG only if the site allows it, and only one that just draws.
* The document goes through `Sites::clean()` like one of the studio, `Styles::clean_css()` included. Its CSS comes along only for people who may write CSS, and is off at first when it could load something from elsewhere.
* Nothing is loaded from other servers, and nothing is unserialized.

**Slow servers.** The browser sends the file in pieces (`Open::piece()`, half as large after a failure) and asks for one step of about six seconds after the other. `state.json` says how far it is, so a lost answer costs nothing. A photo that stops the server twice is left out. Whoever cancels gets rid of the photos that came in, too. A photo that came with a file before (`_mantrio_url` = `file/<md5>`), or has the same name and content, is used again.

## Rights

`Mantrio\Core\Access` has four questions: `import` (change the whole site), `manage` (settings and keys), `build`
(pages) and `ai`. Every route of the REST API names one of them in `Mantrio\Rest\Api::register()`. The front page, the
menu and the design of the whole site need the rights of WordPress for them, too.

## Link for guests

`Mantrio\Builder\Share` shows a draft to everybody who has its link: `/?mantrio_share=<id>.<key>`. The key has 40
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

`uninstall.php` deletes settings, keys, the sign, old addresses of pages and temporary data. With the setting "Remove all data with the plugin" it also
deletes the websites of the studio with their versions, the history, own fonts, and the messages of forms with their files.
Pages, posts, images, menus and the entries of lists always stay.
