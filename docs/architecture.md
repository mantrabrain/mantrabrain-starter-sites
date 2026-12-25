# How it is built

The folder and the main file keep the name `mantrabrain-starter-sites`, because the plugin on WordPress.org has this name
and existing sites get their update by it. Everything else is called `blocklify_ai_`, `Blocklify\` and `blocklify-ai`.

## Parts

| Folder | What it does |
| --- | --- |
| `src/Core` | Start, settings, who may do what, history, update from older versions, safe reading of addresses |
| `src/Rest` | REST API `blocklify-ai/v1`, the only way the screens talk to the server |
| `src/Admin` | The app in the admin, and the panel in the block editor |
| `src/Themes` | Known themes and all starter sites |
| `src/Import` | Import of a pack, products for Ambikly, the job, the copy of the setup, undo |
| `src/Builder` | Websites of the studio, preview, launch, header and footer, photos, kits |
| `src/Patterns` | Sections: fields, drawing, library |
| `src/Design` | Colours, fonts, corners |
| `src/Forms` | Contact form and its messages |
| `src/Shop` | WooCommerce and Ambikly |
| `src/Ai` | Providers, keys, limits, writer |
| `resources/app` | Source of the screens. `npm install` and `npm run build` make `assets/app.js` and `assets/editor.js` |

`Blocklify\Core\Plugin::boot()` starts the modules. Each has a static function `hooks()`. The filter `blocklify_ai_modules`
can take one away or add one.

## What is stored

| Option | Content | Loaded on every page |
| --- | --- | --- |
| `blocklify_ai_settings` | Settings | no |
| `blocklify_ai_keys` | Keys, encrypted | no |
| `blocklify_ai_sites`, `blocklify_ai_site_<id>` | List of the websites in the studio, and each of them | no |
| `blocklify_ai_styles` | Look of the launched website | yes |
| `blocklify_ai_frame` | Header and footer of launched websites | yes |
| `blocklify_ai_history` | Imports and launches | no |
| `blocklify_ai_job` | The work that is going on | no |
| `blocklify_ai_backup`, `blocklify_ai_backup_before_<id>` | Setup before each import, for the undo | no |
| `blocklify_ai_before_<id>` | Pages as they were before a launch changed them | no |
| `blocklify_ai_made_<id>` | Products and attributes an import made | no |

On a site that has launched nothing, visitors cause no query and get no file of the plugin.

## Job

An import, a launch and an undo are lists of steps (`Blocklify\Import\Job`). One request works for some seconds, keeps
where it is, and the browser asks for the next. When the browser is closed, the cron of WordPress goes on. A lock makes
sure that only one request works at a time. A step that stops the server three times is left out with a note. Nothing on
the site changes before all files are fetched and checked.

Everything made in a job is marked with its id. The undo removes what is marked and not changed since, and puts the setup
back from the copy. Several imports can be undone in any order.

## Launch

`Blocklify\Builder\Composer` makes pages of native blocks from the document of the studio. It knows the hash of what it
wrote, so a page that was changed in the block editor afterwards is never overwritten unasked. Without the plugin the pages
stay as they are; the look of the theme then applies to header, footer and fonts, and a form shows the email address.

## Rights

`Blocklify\Core\Access` has four questions: `import` (change the whole site), `manage` (settings and keys), `build`
(pages) and `ai`. Every route of the REST API names one of them in `Blocklify\Rest\Api::register()`. The front page, the
menu and the design of the whole site need the rights of WordPress for them, too.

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
deletes the websites of the studio, the history and the messages of forms. Pages, posts, images and menus always stay.
