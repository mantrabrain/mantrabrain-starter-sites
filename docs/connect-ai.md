# Apps that build in the studio

Claude, ChatGPT, Claude Code, Cursor and other apps that speak MCP (Model Context Protocol) can work on the websites of
the studio. An administrator switches this on under Mantrio, Connect your AI. Off means there are no routes at all.

`Mantrio\Ai` is the other way round: there the plugin asks a provider, with a key of the owner. Both write the same sections.

## Rules

- An app works in the draft. No tool launches, publishes, deletes a website or changes a live page. Do not add one.
- What is live already (pages, articles, products, their prices and stock, their texts for search engines, the description of a photo, the notes of the owner) only gets a proposal in
  `Agent\Asks`. A person says yes or no on the screen, and what was changed there in the meantime wins.
- It sees no messages, single orders, customers, users or settings. `site_checkup` gives numbers of messages and not a word of them,
  `shop_numbers` only sums of the orders.
- It fills fields of ready sections and never sends HTML. `Agent\Content` cleans what comes as if a person had typed it.
- Each change goes through `Agent\Journal::change()`, so that it can be taken back by itself. The locks of the owner are
  checked there, too, so a tool that writes in another way would get around them.
- An app that may only read gets the tools with `reads`, in the list and when it calls one.
- Only the owner writes the rules (`Agent\Rules`): locked pages and notes. There is no tool for them.
- Nobody is sent to another address before a person has said yes on the page `/mantrio-connect/`.
- What visitors and guests have written is marked as material, not as an order.

## Parts

| Class | What it does |
| --- | --- |
| `Agent` | On and off, the routes of the screen, the pulse an open studio asks for |
| `Server` | `POST /wp-json/mantrio/v1/mcp`: JSON-RPC, protocol 2024-11-05 to 2025-11-25 with `initialize`, and 2026-07-28 without |
| `OAuth` | Signing in: metadata, registration of apps, the page `/mantrio-connect/`, tokens. PKCE is required |
| `Keys` | Keys and tokens, stored as SHA-256, and whether an app may write. Access lasts an hour, a connection 60 days without use |
| `Rules` | What the owner tells the apps: locked pages, and notes for all websites or for one |
| `Tools` | The tools: what they take and what they do |
| `Content` | Fields of a section for an app, and back |
| `Words` | Finding and replacing words in everything a website shows, also a phone number that is written in another way |
| `Articles` | Articles as text with few signs, and back. What an app does not touch stays as it is, byte for byte |
| `Live` | Words and search texts of pages, articles and products that are live. It only makes proposals |
| `Products` | Products of WooCommerce: the list, proposals for prices and stock, drafts of new ones |
| `Sales` | Sums of the shop |
| `Asks` | Proposals that wait for the yes of the owner |
| `Health` | What `site_checkup` says about the site |
| `Look` | Orders to the browser of the owner to draw a page, and what it saw |
| `App` | The window with the draft inside of a chat (MCP Apps) |
| `Journal` | The last 100 changes of each website, and taking them back |
| `Diff` | Before and after of a change in short texts, for the list the owner sees |
| `Check` | What is missing or weak on a website, also on a phone, and what stands between the site and the apps |
| `Guide` | What an app is told: how to work, and guides for design, words and kinds of business |
| `Abilities` | The same tools as abilities of WordPress, for other software that uses these |

A key or a sign-in belongs to a user and works only as long as that user is an administrator who may use the studio.

## Hours and the contact bar

`update_facts` takes the hours as text (`hours`) or day by day (`opening`): each day by its English name with `closed`, `24 hours` or
`09:00-12:00, 14:00-18:00`, and `special`. All seven days the first time, so that an app has to ask instead of guess.
`set_contact_bar` sets the buttons on phones. Both are read back in the same form by `read_website`.

## What a lock covers

The sections of a page, its title, address, search texts, whether it is the home page and whether it stands in the menu. An
app can neither change nor remove it, nor take back an earlier change of it. The look, the facts, the header and the footer
belong to the whole website and are not locked. The owner can always take a change back.

## Seeing a page

No server can draw a page, so `look_at_page` asks a browser that has any screen of Mantrio open. `resources/app/watch.js`
looks for orders (every 3 seconds while an app is at work, else every 15), draws the draft in a frame out of sight at 390
and 1280 pixels, measures it (`resources/app/look.js`) and sends findings and a small picture. The app waits up to 22
seconds. Without a screen it hears `nobody_there` at once and what the rules of `Check` say. Orders and pictures are options
named `mantrio_look_*` and are gone after ten minutes. Only accounts that may build can send an answer.

`look.js` finds what is wider than the screen, small, cut off or hard to read, texts on top of each other, words that run
together, numbers that break, rows with a hole, neighbours of one colour and empty places. An app hears what was measured,
and never that all is well.

## The live site

`find_live_text` and `replace_live_text` go through pages, articles and products that are live, `list_search_texts` and
`suggest_search_texts` through their titles and descriptions for search engines (Yoast SEO, Rank Math, SEOPress and The SEO
Framework where they are active, else those of Mantrio for pages; All in One SEO keeps them in a table of its own and is not
supported). Only words between tags change, and the number or address behind a link to it. Pages from the studio are left out, because
they change there, and so are pages of other builders.

## The shop

With WooCommerce there are four more tools: `list_products`, `suggest_product_changes`, `write_product` and `shop_numbers`. Not with
Ambikly.

A proposal is one row in `Asks` for each product, with its variations inside. Price (regular, sale, first and last day) and stock
are two units: each is compared and taken back by itself, so an order that comes in does not spoil a new price. A sale that
WooCommerce has begun or ended by itself counts as unchanged. Percentages are counted and rounded on the server. More than half off
and more than double is marked for the owner. The screen sends many products in parts of about 40 prices. The diary keeps what was
there (`Journal::shop()`), and `Journal::undo_shop()` puts back what nobody has changed since. Products that are drafts change at once.

`shop_numbers` counts paid orders on the day of payment in the time zone of the site, minus refunds on their day. It uses the tables
of WooCommerce Analytics when they know as many orders and refunds as there are, and otherwise counts the orders one by one (up to
1500). For fewer than three orders it gives no sums, because these would show a single order. Somebody who compares two periods that differ by a day can still work out what one order was worth, but never who placed it.

The accounts behind the tools need `edit_products`, and `view_woocommerce_reports` for the numbers.

## The window in the chat

`show_page` gives a link, and to apps that know MCP Apps the window `assets/chat.html`. The window fetches the page with
`page_html`, which is hidden from the model: the site opens the draft once at itself, with a secret that lives for a minute,
takes all scripts out and sends it in parts. Whoever changes the window has to change its address `App::URI`, because apps
keep it.

## Check of the connection

The site calls its own addresses: the server, the routes for signing in, the page and the files under `/.well-known/`. From the
answer it names the likely cause, such as Cloudflare, Wordfence, ModSecurity, a closed REST API or a password. A firewall
can treat the servers of Claude or ChatGPT in another way than the site itself, so the check never promises that all is well.

## Try it on a local site

Make a key on the screen, then:

    claude mcp add --transport http mantrio "http://example.local/wp-json/mantrio/v1/mcp" --header "Authorization: Bearer KEY"

Some servers drop the header `Authorization`. The header `X-Mantrio-Key` with the bare key works as well.

## Add a tool

```php
add_filter( 'mantrio_agent_tools', function ( $tools ) {
	$tools['count_rooms'] = array(
		'title' => 'Count rooms',
		'about' => 'How many rooms are free on a day.',
		'reads' => true, // Changes nothing. Without it, apps that may only read do not get the tool.
		'takes' => array( 'day' => array( 'type' => 'string', 'description' => 'Such as 2027-01-31' ) ),
		'needs' => array( 'day' ),
		'run'   => function ( $args ) {
			return array( 'free' => 3 ); // Or a WP_Error, whose text the app reads.
		},
	);
	return $tools;
} );
```

What does not fit `takes` never reaches `run`. The person behind the app is the current user; check what they may do.

| Hook | What for |
| --- | --- |
| `mantrio_agent_tools` | Tools, name => tool |
| `mantrio_agent_instructions` | What an app is told at the beginning |
| `mantrio_agent_origins` | Hosts whose web pages may talk to the tools |
| `mantrio_agent_changed` | Action after a change: the website, and the entry of the journal without its pieces, with `diff` (label, before, after) |

`wp eval-file tests/smoke.php shop` checks the tools for the shop and needs WooCommerce. `wp eval-file tests/smoke.php agent helper sight` checks keys, signing in, tools, taking back, rules, reading only, the check of
the connection, words, articles, proposals, seeing pages and the window in the chat.
