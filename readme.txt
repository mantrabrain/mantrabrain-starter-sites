=== Blocklify AI: Website Builder and Starter Sites ===
Contributors: MantraBrain, gangadharkashyap
Tags: website builder, starter sites, demo import, ai, blocks
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Build a whole website from ready sections, with or without AI, or import a starter site. The pages are normal WordPress blocks.

== Description ==

Blocklify AI helps you get from an empty WordPress to a finished website. It was called MantraBrain Starter Sites before version 2.0. Everything in it is free.

= Three ways to start =

* **Choose a website.** Complete websites for a business, a restaurant, a shop, a school and more. They work with any theme.
* **Describe your business.** The AI plans the pages and writes the texts. You need a key of an AI provider for this.
* **Import a starter site.** For the MantraBrain themes, and for other themes that bring starter sites: pages, posts, products, menus, widgets and settings, as in the demo.

= The studio =

* Click a text and type. Move, copy and hide sections. Try colours and fonts and see the result at once.
* See the page as it looks on a computer, a tablet and a phone.
* Undo every step. Your work is saved while you go.
* Launch makes real pages of WordPress blocks. You can go on in the studio or in the block editor.
* Header and footer from the studio, or those of your theme.
* A contact form that works without scripts. The messages arrive by mail and in WordPress.

= Fast for visitors =

The launched pages load no script of this plugin. The fonts are on your own site, and nothing is fetched from other servers. A site that uses only the importer gets nothing at all.

= Nothing to be afraid of =

* Every import and every launch can be undone. The plugin keeps a copy of the setup before it starts.
* What you changed yourself is never overwritten or deleted without a question.
* Without the plugin your pages stay. They are normal blocks.

= With a shop =

Sections for products work with Ambikly and with WooCommerce. You can add your first products in the studio.

= The AI is optional =

Without a key, everything else works. The AI writes texts, suggests colours, makes sections and carries out wishes such as "make the opening shorter". It never publishes anything. You choose the provider and pay them directly. You can set a limit for each month.

= For developers =

Themes and plugins can add starter sites, sections and AI providers. The documentation and the source of the scripts are on [GitHub](https://github.com/mantrabrain/mantrabrain-starter-sites). The source of the scripts is also in the folder `resources` of this plugin; `npm install` and `npm run build` make the files in `assets`.

== Installation ==

1. Go to Plugins, Add New, and search for "Blocklify AI".
2. Install and activate it.
3. Open Blocklify AI in the menu on the left and choose how to start.

For the AI, open Settings, AI in the plugin and enter a key of Anthropic, OpenAI or Google, or the address of a service of your own.

== Frequently Asked Questions ==

= I used MantraBrain Starter Sites. What changes for me? =

This is the same plugin with a new name. Your website stays as it is. The starter sites are now in the menu Blocklify AI, and the old address in the menu Appearance leads there. An import with an earlier version is in the history, but cannot be undone, because earlier versions kept no copy.

= Do I need a certain theme? =

No. Websites from the studio work with every theme. Starter sites that are made for one theme say so.

= Do I need the AI? =

No. All websites and sections can be used and changed by hand.

= What does it cost? =

The plugin is free. If you use the AI, your provider charges you for it.

= What happens to my content when I import a starter site? =

Your pages, posts and products stay. If you chose to remove an earlier import first, only what that import made is removed, and not what you changed since. Settings of the theme, widgets and menus are replaced, and come back when you undo the import.

= Can I undo it? =

Yes. Open the history in the plugin and choose Undo. It works for the number of entries you set, 50 at first.

= The import stopped. What now? =

Open the plugin. It shows where it stopped, and you can continue or undo. If your server is slow, make the steps shorter in the settings.

= What happens when I delete the plugin? =

Your pages, posts, images and menus stay. Settings and AI keys are deleted. Websites in the studio, the history and the messages of the contact form are deleted only if you switch on "Remove all data with the plugin" in the settings.

= Where are the keys kept? =

In the database of your site, encrypted. They are never shown again, only the last four letters. You can also put them into wp-config.php.

= Does it work in a network of sites? =

Yes. Each site has its own websites, settings and keys.

== External services ==

The plugin talks to other servers only in these cases.

= Lists and files of starter sites =

When an administrator or an editor opens the list of starter sites, the plugin fetches the lists of the MantraBrain themes from GitHub (raw.githubusercontent.com). When you import one, its files come from there, and its images from the demo websites of MantraBrain (demo.mantrabrain.com). Your server's address and the address of your website (in the name WordPress gives itself) are sent with these requests, as with any request of WordPress. No other data is sent.

* GitHub: [terms](https://docs.github.com/en/site-policy/github-terms/github-terms-of-service), [privacy](https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement)
* MantraBrain: [website](https://mantrabrain.com/)

= AI providers =

Only when you enter a key, choose a provider and use the AI. Then your description of the website, the texts of the section or page you work on, names and facts you entered (such as phone and address) and your wish are sent to the provider you chose, together with your key. If you let the plugin read your present website, what it found there is sent as well.

* Anthropic (api.anthropic.com): [terms](https://www.anthropic.com/legal/commercial-terms), [privacy](https://www.anthropic.com/legal/privacy)
* OpenAI (api.openai.com): [terms](https://openai.com/policies/terms-of-use/), [privacy](https://openai.com/policies/privacy-policy/)
* Google (generativelanguage.googleapis.com): [terms](https://ai.google.dev/gemini-api/terms), [privacy](https://policies.google.com/privacy)
* A service of your own choice, at the address you enter in the settings.

= A website you already have =

If you enter the address of your present website, your server reads up to five of its pages to take over texts and facts. Nothing is sent there except the request for the page.

= Plugins and themes =

When you choose to install a plugin or a theme that a starter site needs, WordPress fetches it from WordPress.org: [privacy](https://wordpress.org/about/privacy/).

= Videos =

When you add the address of a video to a page, WordPress shows it with the player of that service, and the browser of your visitors connects to it.

== Credits ==

Photos, all CC0 from the WordPress Photo Directory:

* desk.webp: Laptop on a wooden desk in evening light, next to a tall plant by abhilashph, [source](https://wordpress.org/photos/photo/17467bbfa4/)
* lounge.webp: Bright office corner with a table and yellow chairs by Rashed Hossain, [source](https://wordpress.org/photos/photo/8806a27c64/)
* studio.webp: Open workspace with white tables, plants and yellow chairs by blorjo, [source](https://wordpress.org/photos/photo/9296aa8112/)
* tower.webp: Office tower against a blue sky, seen from below by Bigul Malayi, [source](https://wordpress.org/photos/photo/39568af891/)
* skyline.webp: City skyline from above by Joel Peralta, [source](https://wordpress.org/photos/photo/1866a70aeb/)
* flatlay.webp: Notebook, pen, e-reader and headphones on a yellow background by soycelycruz, [source](https://wordpress.org/photos/photo/20364711f1/)
* succulent.webp: Succulent in a white pot on an office desk by Rashed Hossain, [source](https://wordpress.org/photos/photo/9336abf90f/)
* corner.webp: Sunny room corner with house plants by Alina Kakshapati, [source](https://wordpress.org/photos/photo/2346a53b34/)
* pots.webp: House plants on a metal stand by venu01, [source](https://wordpress.org/photos/photo/1086b06bc8/)
* bowls.webp: Stacked ceramic plates and a bowl on a woven mat by Bigul Malayi, [source](https://wordpress.org/photos/photo/6316b18466/)
* vases.webp: Rows of white ribbed ceramic vases by Bigul Malayi, [source](https://wordpress.org/photos/photo/3396b0d7a7/)
* plate.webp: Main course served on a white plate by genesisoba, [source](https://wordpress.org/photos/photo/8246b0d49b/)
* spicy.webp: Glazed bites with herbs and shredded vegetables in a black dish by KafleG, [source](https://wordpress.org/photos/photo/4216559d96/)
* fruit.webp: Fruit tart with berries and edible flowers by KafleG, [source](https://wordpress.org/photos/photo/27366162cb/)
* buns.webp: Fresh seeded buns on a baking tray by Vishnu Chandra, [source](https://wordpress.org/photos/photo/5126a2a565/)
* curry.webp: Bowl of creamy curry by KafleG, [source](https://wordpress.org/photos/photo/4036585371/)
* table.webp: Glass on a restaurant table in warm light by Sam Alderson, [source](https://wordpress.org/photos/photo/1436710de3/)
* peak.webp: Snow-covered mountain under a deep blue sky by ashimkarki, [source](https://wordpress.org/photos/photo/8546aa3daf/)
* ridge.webp: Mountain ridges in morning haze by Marco Hernández Amador, [source](https://wordpress.org/photos/photo/5596af3d76/)
* waterfall.webp: Waterfall and a turquoise pool in the forest by monicasolorzanosa, [source](https://wordpress.org/photos/photo/8966ad2700/)
* beach.webp: Waves on a sandy beach under a bright sky by CHiSA, [source](https://wordpress.org/photos/photo/3296b22aad/)
* hills.webp: Green hills in evening light by Keily Nuñez Chaves, [source](https://wordpress.org/photos/photo/8956afd4b7/)
* house.webp: Bright house interior with stairs and a dining table by jubybivin, [source](https://wordpress.org/photos/photo/3646b01489/)
* library.webp: Library shelves in a bright room by Sumi Subedi, [source](https://wordpress.org/photos/photo/7956b25083/)
* classroom.webp: Classroom with wooden chairs by gabrielloayza, [source](https://wordpress.org/photos/photo/8676a6e6e5/)

Fonts, all under the SIL Open Font License 1.1: Inter, DM Sans, Plus Jakarta Sans, Space Grotesk, Fraunces, Lora.

Icons: [Lucide](https://lucide.dev), ISC License.

== Changelog ==

= 2.0.0 =
* New name: MantraBrain Starter Sites is now Blocklify AI.
* New: a studio in which you build a website from ready sections, with any theme, and launch it as pages of normal blocks.
* New: complete websites to start with.
* New: AI that plans pages, writes texts, makes sections and carries out wishes, with a provider of your choice. Optional.
* New: header, footer and design for the whole site.
* New: a contact form with its messages in WordPress.
* New: sections for products of Ambikly and WooCommerce.
* New: history. Every import and launch can be undone.
* New: the import runs in small steps, goes on after an interruption and checks all files before it changes anything.
* New: themes and plugins can add starter sites, sections and AI providers.
* Changed: needs WordPress 6.5 and PHP 7.4.
* Changed: an import keeps your menus and widgets, so that the undo can bring them back. Before, they were deleted.

= 1.1.9 - 2026/08/21 =
* Update - WordPress 7.1 compatibility. Every WordPress function the plugin calls was cross-checked against the 7.1 codebase; the plugin also lints cleanly on PHP 5.6 through 8.4.
* Security - The `query-demos` AJAX endpoint could be called by any logged-in user. It now requires the `switch_themes` capability, matching the Starter Sites screen it serves.
* Fix - The bundled translation template was still named `mantranews-starter-sites.pot` after the rebrand, so translators generated files under the wrong name. It is now `mantrabrain-starter-sites.pot`, matching the text domain.

= 1.1.8 - 2025/08/28 =
* Update - 6.8 compatibility

= 1.1.7 - 2024/03/21 =
* Update - 6.5 compatibility

= 1.1.6 - 2023/07/22 =
* Update - 6.3 compatibility

= 1.1.5 - 2023/03/31 =
* Update - 6.2 compatibility

= 1.1.4 - 2022/01/26 =
* Added - Theme Compatibility issue fixed
* Update - 5.9 compatibility

= 1.1.2 - 2021/07/23 =
* Added - Theme Compatibility issue fixed
* Update - Version tested 5.8

= 1.0.13 - 2020/07/10 =
* Added - Sweetalert2
* Removed - Removed unnecessary preview
= 1.0.12 - 2020/06/17 =
* Fixed - Version tested & MagazineNP Compatibility issue fixed
= 1.0.11 - 2020/06/11 =
* Fixed - Version tested & MagazineNP Compatible
= 1.0.10 - 2020/02/20 =
* Fixed - Version tested
= 1.0.9 - 2019/12/31 =
* Fixed - Version tested
* Added - Yatri Theme Support
= 1.0.8 - 2019/12/10 =
* Fixed - Version tested
= 1.0.7 - 2019/09/12 =
* Fixed - Agecy ecommerce addons import updated
= 1.0.6 - 2019/08/01 =
* Fixed - Frontend loading issue fixed
= 1.0.5 - 2019/08/01 =
* Fixed - Minor issue fixes
= 1.0.4 - 2019/07/19 =
* Fixed - Minor fixes
* Added - Dashboard Widget
= 1.0.3 - 2019/06/19 =
* Fixed - Add New Theme for Demo Import
= 1.0.2 - 2019/03/14 =
* Fixed - Demo importer issue fixed for free theme
= 1.0.1 - 2019/03/10 =
* Import issue fixed
= 1.0.0 - 2019/02/03 =
* Initial Release

== Upgrade Notice ==

= 2.0.0 =
A new plugin under the same roof: website builder, AI and a safer importer. Needs WordPress 6.5 and PHP 7.4. Your website stays as it is.
