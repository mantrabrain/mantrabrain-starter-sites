/* While a screen of Mantrio is open and the connection for apps is on, it can show an app what a page looks like. */
import { boot, api, store } from './core.js';

let tool = null;
const load = () => tool || ( tool = new Promise( ( done, fail ) => {
	const script = document.createElement( 'script' );
	script.src = `${ boot.urls.assets }look.js?ver=${ encodeURIComponent( boot.version || '' ) }`;
	script.onload = () => done( window.mantrioLook );
	script.onerror = () => {
		tool = null;
		fail( new Error( 'look.js' ) );
	};
	document.head.append( script );
} ) );

const address = ( { site, page, nonce } ) => {
	const url = new URL( boot.urls.preview );
	url.protocol = window.location.protocol;
	url.host = window.location.host;
	Object.entries( { preview: site, page, nonce, plain: 1 } ).forEach( ( [ name, value ] ) => url.searchParams.set( 'mantrio_' + name, value ) );
	return url.toString();
};

/* Browsers wake a tab in the background once a minute only, but not a worker. */
const clock = ( tick ) => {
	try {
		const url = URL.createObjectURL( new Blob( [ 'setInterval(()=>postMessage(0),1000)' ], { type: 'text/javascript' } ) );
		const worker = new Worker( url );
		worker.onmessage = tick;
		worker.onerror = () => {
			worker.terminate();
			setInterval( tick, 1000 );
		};
	} catch ( e ) {
		setInterval( tick, 1000 );
	}
};

export const watch = () => {
	let wait = 2;
	let busy = false;
	clock( async () => {
		if ( busy || --wait > 0 || ! store.agent ) {
			return;
		}
		busy = true;
		wait = 15;
		try {
			const { job, soon } = await api( 'GET', '/agent/look' );
			wait = soon ? 3 : 15;
			if ( job ) {
				const look = await load();
				const seen = await look( { ...job, url: address( job ) } );
				await api( 'POST', '/agent/look/' + job.id, seen );
				wait = 1;
			}
		} catch ( e ) {
			// Without a connection it tries again later. An app that waits hears that nobody has answered.
			wait = e.out ? 120 : 15;
		}
		busy = false;
	} );
};
