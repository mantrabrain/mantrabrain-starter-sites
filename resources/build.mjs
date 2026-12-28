/* Builds assets/app.js and assets/editor.js. Names stay readable, so that translations of __() are found in them. */
import { build, context } from 'esbuild';
import { existsSync, readFileSync, writeFileSync } from 'node:fs';

const icons = `app-window-mac chevrons-right arrow-left arrow-right arrow-up arrow-down check chevron-down chevron-left chevron-right copy eye external-link ellipsis
	file-text globe history house image info laptop layers layout-grid layout-template link list loader-circle lock monitor moon
	palette pencil phone plus redo-2 refresh-cw rocket search settings shield-check smartphone sparkles sun tablet trash-2
	triangle-alert type undo-2 upload wand-sparkles x circle-help menu plug star eye-off mail map-pin clock shopping-bag
	grip-vertical panel-top panel-bottom panel-left-open panel-left-close download store heading pilcrow mouse-pointer-click hash
	quote circle-play minus move-vertical code package newspaper briefcase-business utensils flower-2 hammer graduation-cap plane
	calendar-days heart-pulse users bed-double megaphone user calendar inbox square-check circle-dot list-checks chevrons-up-down
	mail-open rotate-ccw ban text-cursor-input arrow-down-right arrow-up-right scissors clipboard-copy clipboard-paste bookmark keyboard
	sliders-horizontal paintbrush languages command briefcase car cooking-pot list-plus
	images save file-down square-split-horizontal table chart-bar monitor-smartphone share-2 message-square replace text-search files hourglass variable file-input`.split( /\s+/ );

/* Icons people can put on their pages. They are drawn by CSS, see src/Design/Classes.php. */
const shown = `star heart check circle-check shield-check award badge-check thumbs-up sparkles zap flame leaf sun moon droplet
	clock calendar-days map-pin map compass globe phone mail message-circle users user baby smile hand-heart handshake
	house building-2 store shopping-bag shopping-cart gift tag percent credit-card wallet coins package truck plane car bike bus ship
	utensils coffee wine cake-slice wrench hammer paintbrush scissors ruler lightbulb plug laptop smartphone camera image music
	book-open graduation-cap briefcase-business trophy target chart-line lock key-round eye stethoscope heart-pulse dumbbell paw-print
	tree-pine flower-2 mountain waves tent recycle headphones wifi download file-text arrow-right quote circle-help`.split( /\s+/ );

const inner = ( name ) => readFileSync( new URL( `../node_modules/lucide-static/icons/${ name }.svg`, import.meta.url ), 'utf8' ).replace( /<!--[\s\S]*?-->/g, '' ).replace( /<svg[\s\S]*?>|<\/svg>/g, '' ).replace( /\s+/g, ' ' ).replace( /> </g, '><' ).trim();
const php = ( file, names ) => writeFileSync( new URL( `../src/Design/${ file }.php`, import.meta.url ), `<?php\n/**\n * Made by resources/build.mjs from Lucide (ISC License, https://lucide.dev).\n *\n * @package Mantrio\n */\n\ndefined( 'ABSPATH' ) || exit;\n\nreturn array(\n${ names.map( ( name ) => `\t'${ name }' => '${ inner( name ) }',` ).join( '\n' ) }\n);\n` );

/* All the others, without the marks of companies. The picker reads them, with words to find them, when it is opened. */
const brands = `airplay apple chrome codepen codesandbox dribbble facebook figma framer github gitlab instagram linkedin pocket rail-symbol slack trello twitch twitter youtube bitcoin copyleft creative-commons`.split( ' ' );
const words = JSON.parse( readFileSync( new URL( '../node_modules/lucide-static/tags.json', import.meta.url ), 'utf8' ) );
const every = Object.keys( words ).sort().filter( ( name ) => ! brands.includes( name ) && existsSync( new URL( `../node_modules/lucide-static/icons/${ name }.svg`, import.meta.url ) ) );
const more = every.filter( ( name ) => ! shown.includes( name ) );
php( 'icons', shown );
php( 'icons-more', more );

/* Groups by the words of the icons: the first one that fits. */
const groups = {
	shop: /\b(shop|shopping|cart|store|payment|money|currency|price|sale|discount|purchase|commerce|package|delivery|coin|bank|receipt|gift)/,
	food: /\b(food|drink|fruit|vegetable|restaurant|cooking|kitchen|meal|beverage|dessert|meat|bread|cake|coffee|tea|beer|wine|sweet)/,
	travel: /\b(travel|transport|transportation|vehicle|navigation|map|location|flight|trip|car|train|boat|ship|luggage|hotel|camping|compass|road)/,
	nature: /\b(nature|plant|tree|flower|animal|pet|weather|sun|rain|snow|cloud|water|mountain|forest|leaf|season|fish|bird|moon)/,
	home: /\b(home|house|furniture|building|room|door|bed|lamp|light|tool|tools|repair|construction|appliance|garden|clean|cleaning)/,
	health: /\b(health|medical|medicine|hospital|doctor|heart|fitness|sport|sports|gym|exercise|body|care|dental|wellness|disability|accessibility)/,
	people: /\b(people|person|user|human|team|family|child|baby|hand|face|emoji|emotion|account|community|friend|social)/,
	learn: /\b(education|school|book|read|reading|study|science|learn|student|university|art|music|instrument|movie|film|game|games|toy|theater|photo|picture|camera|paint|creative)/,
	work: /\b(business|office|work|chart|graph|statistics|analytics|report|calendar|time|clock|schedule|mail|email|message|phone|call|contact|security|protection|award|achievement|law|legal|idea|goal)/,
	tech: /\b(computer|device|technology|software|code|coding|internet|network|server|data|database|electronics|wireless|battery|power|robot|ai|cyber|screen|storage)/,
	signs: /\b(arrow|direction|arrows|next|previous|check|tick|done|add|plus|close|remove|warning|alert|info|sign|shape|star|symbol|number|letter)/,
};
const find = ( text ) => Object.keys( groups ).find( ( g ) => groups[ g ].test( text ) );
const of = ( name ) => find( name.replace( /-/g, ' ' ) ) || find( words[ name ].join( ' ' ).toLowerCase() ) || '';
writeFileSync( new URL( '../assets/icons.json', import.meta.url ), JSON.stringify( { license: 'Lucide, ISC License, https://lucide.dev', popular: shown, icons: Object.fromEntries( every.map( ( name ) => [ name, [ inner( name ), of( name ), [ ...new Set( words[ name ].map( ( w ) => w.toLowerCase() ) ) ].filter( ( w ) => ! name.split( '-' ).includes( w ) ).join( ' ' ) ] ] ) ) } ) );
icons.push( ...shown.filter( ( name ) => ! icons.includes( name ) ) );

const list = icons.map( ( name ) => {
	const svg = readFileSync( new URL( `../node_modules/lucide-static/icons/${ name }.svg`, import.meta.url ), 'utf8' );
	return `\t'${ name }': '${ svg.replace( /<!--[\s\S]*?-->/g, '' ).replace( /<svg[\s\S]*?>|<\/svg>/g, '' ).replace( /\s+/g, ' ' ).replace( /> </g, '><' ).trim() }',`;
} );
writeFileSync( new URL( './app/icons.js', import.meta.url ), `/* Made by resources/build.mjs from Lucide (ISC License, https://lucide.dev). */\nexport default {\n${ list.join( '\n' ) }\n};\n` );

const globals = {
	name: 'wp-globals',
	setup( b ) {
		b.onResolve( { filter: /^@wordpress\// }, ( a ) => ( { path: a.path, namespace: 'wp' } ) );
		b.onLoad( { filter: /.*/, namespace: 'wp' }, ( a ) => ( {
			contents: `module.exports = window.wp[ '${ a.path.replace( '@wordpress/', '' ).replace( /-(\w)/g, ( m, c ) => c.toUpperCase() ) }' ];`,
		} ) );
	},
};

const options = {
	entryPoints: { app: 'resources/app/index.jsx', editor: 'resources/app/editor.jsx', look: 'resources/app/look.js' },
	outdir: 'assets',
	bundle: true,
	format: 'iife',
	target: 'es2019',
	charset: 'utf8',
	jsx: 'transform',
	jsxFactory: 'h',
	jsxFragment: 'Fragment',
	inject: [ 'resources/app/jsx.js' ],
	minifySyntax: true,
	minifyWhitespace: true,
	legalComments: 'none',
	banner: { js: '/* Mantrio. Source: resources/app in https://github.com/mantrabrain/mantrabrain-starter-sites */' },
	plugins: [ globals ],
	logLevel: 'info',
};

if ( process.argv.includes( '--watch' ) ) {
	await ( await context( options ) ).watch();
} else {
	await build( options );
}
