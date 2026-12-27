import { createRoot, useEffect, Component } from '@wordpress/element';
import { useRoute, useStore, __, sprintf, boot } from './core.js';
import { Logo, Toasts, cx, Notice, Button, Empty } from './ui.jsx';
import { Home, Websites, History, Help } from './screens.jsx';
import { Starter } from './starter.jsx';
import { Create } from './create.jsx';
import { Settings } from './settings.jsx';
import { JobScreen, JobBar } from './job.jsx';
import { Studio } from './studio.jsx';
import { Messages } from './messages.jsx';

/* One broken screen must not take the whole app with it. */
class Guard extends Component {
	constructor( props ) {
		super( props );
		this.state = { error: null };
	}
	static getDerivedStateFromError( error ) {
		return { error };
	}
	render() {
		return this.state.error ? (
			<div className="bk-page">
				<Notice kind="error" action={ <Button onClick={ () => window.location.reload() }>{ __( 'Reload', 'blocklify-ai' ) }</Button> }>
					{ __( 'This screen stopped working. Your saved work is safe; reload the page to go on.', 'blocklify-ai' ) } <code>{ String( this.state.error.message || this.state.error ) }</code>
				</Notice>
			</div>
		) : this.props.children;
	}
}

const tabs = [
	[ '', __( 'Home', 'blocklify-ai' ) ],
	[ 'websites', __( 'My websites', 'blocklify-ai' ) ],
	[ 'sites', __( 'Starter sites', 'blocklify-ai' ) ],
	boot.messages && [ 'messages', __( 'Messages', 'blocklify-ai' ) ],
	[ 'history', __( 'History', 'blocklify-ai' ), 'import' ],
	[ 'settings', __( 'Settings', 'blocklify-ai' ), 'manage' ],
	[ 'help', __( 'Help', 'blocklify-ai' ) ],
].filter( Boolean );

const App = () => {
	const [ screen, ...rest ] = useRoute();
	const { theme, unread, history = [], lists } = useStore();
	// Everybody sees the launches they have made; only administrators see all.
	const allowed = ( t ) => ! t[ 2 ] || boot.can[ t[ 2 ] ] || ( t[ 0 ] === 'history' && history.length > 0 );
	const full = [ 'new', 'studio' ].includes( screen ) || ( screen === 'sites' && !! rest[ 0 ] );

	useEffect( () => {
		const root = document.getElementById( 'blocklify-ai' );
		const dark = window.matchMedia( '(prefers-color-scheme: dark)' );
		const set = () => {
			root.dataset.theme = theme === 'dark' || ( theme === 'auto' && dark.matches ) ? 'dark' : 'light';
			document.body.dataset.bkTheme = root.dataset.theme;
		};
		set();
		dark.addEventListener( 'change', set );
		return () => dark.removeEventListener( 'change', set );
	}, [ theme ] );

	useEffect( () => {
		document.body.classList.toggle( 'bk-full', full );
	}, [ full ] );

	useEffect( () => {
		// The menu of WordPress follows, and on a small screen the tab comes into view.
		document.querySelectorAll( '#adminmenu .current ~ li a, #adminmenu li.current a, #toplevel_page_blocklify-ai .wp-submenu a' ).forEach( ( a ) => {
			if ( a.closest( '#toplevel_page_blocklify-ai .wp-submenu' ) ) {
				const on = ( a.hash || '#/' ) === '#/' + screen;
				a.parentNode.classList.toggle( 'current', on );
				a.classList.toggle( 'current', on );
				on ? a.setAttribute( 'aria-current', 'page' ) : a.removeAttribute( 'aria-current' );
			}
		} );
		document.querySelectorAll( '.bk-top nav [aria-current], .bk-settings nav [aria-current]' ).forEach( ( a ) => {
			const nav = a.parentNode;
			nav.scrollLeft = a.offsetLeft - nav.offsetLeft - ( nav.clientWidth - a.offsetWidth ) / 2;
		} );
	}, [ screen, rest[ 0 ] ] );

	// A list that is gone leaves the menu of WordPress, too, without loading the page again.
	useEffect( () => {
		( boot.lists?.lists || [] ).forEach( ( { id } ) => {
			const entry = document.getElementById( 'menu-posts-bk_' + id );
			entry && ( entry.hidden = ! lists.lists.some( ( l ) => l.id === id ) );
		} );
	}, [ lists ] );

	const closed = tabs.find( ( t ) => t[ 0 ] === screen && ! allowed( t ) );
	const Screen = { '': Home, websites: Websites, sites: Starter, history: History, messages: boot.messages ? Messages : Home, settings: Settings, help: Help, job: JobScreen, new: Create, studio: Studio }[ screen ] || Home;

	return (
		<div className={ cx( 'bk-app', full && 'is-full' ) }>
			{ ! full && (
				<div className="bk-top">
					<a className="bk-top__name" href="#/"><Logo />Blocklify</a>
					<nav aria-label={ __( 'Blocklify', 'blocklify-ai' ) }>
						{ tabs.filter( allowed ).map( ( [ id, name ] ) => (
							<a key={ id } href={ '#/' + id } aria-current={ screen === id ? 'page' : undefined }>{ name }{ id === 'messages' && unread > 0 && <b className="bk-count"><span aria-hidden="true">{ unread > 99 ? '99+' : unread }</span><span className="screen-reader-text">{ sprintf( /* translators: %d: number */ __( '%d not read yet', 'blocklify-ai' ), unread ) }</span></b> }</a>
						) ) }
					</nav>
				</div>
			) }
			{ ! full && screen !== 'job' && <JobBar /> }
			<Guard key={ screen + ( full ? rest[ 0 ] : '' ) }>{ closed
				? <div className="bk-page"><Empty icon="lock" title={ closed[ 1 ] } action={ <Button href="#/">{ __( 'Home', 'blocklify-ai' ) }</Button> }>{ __( 'Only an administrator of this site can open this. Ask one if something should be different.', 'blocklify-ai' ) }</Empty></div>
				: <Screen args={ rest } /> }</Guard>
			<Toasts />
		</div>
	);
};

createRoot( document.getElementById( 'blocklify-ai' ) ).render( <App /> );
