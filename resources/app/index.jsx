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
			<div className="mantrio-page">
				<Notice kind="error" action={ <Button onClick={ () => window.location.reload() }>{ __( 'Reload', 'mantrabrain-starter-sites' ) }</Button> }>
					{ __( 'This screen stopped working. Your saved work is safe; reload the page to go on.', 'mantrabrain-starter-sites' ) } <code>{ String( this.state.error.message || this.state.error ) }</code>
				</Notice>
			</div>
		) : this.props.children;
	}
}

const tabs = [
	[ '', __( 'Home', 'mantrabrain-starter-sites' ) ],
	[ 'websites', __( 'My websites', 'mantrabrain-starter-sites' ) ],
	[ 'sites', __( 'Starter sites', 'mantrabrain-starter-sites' ) ],
	boot.messages && [ 'messages', __( 'Messages', 'mantrabrain-starter-sites' ) ],
	[ 'history', __( 'History', 'mantrabrain-starter-sites' ), 'import' ],
	[ 'settings', __( 'Settings', 'mantrabrain-starter-sites' ), 'manage' ],
	[ 'help', __( 'Help', 'mantrabrain-starter-sites' ) ],
].filter( Boolean );

const App = () => {
	const [ screen, ...rest ] = useRoute();
	const { theme, unread, history = [], lists } = useStore();
	// Everybody sees the launches they have made; only administrators see all.
	const allowed = ( t ) => ! t[ 2 ] || boot.can[ t[ 2 ] ] || ( t[ 0 ] === 'history' && history.length > 0 );
	const full = [ 'new', 'studio' ].includes( screen ) || ( screen === 'sites' && !! rest[ 0 ] );

	useEffect( () => {
		const root = document.getElementById( 'mantrio' );
		const dark = window.matchMedia( '(prefers-color-scheme: dark)' );
		const set = () => {
			root.dataset.theme = theme === 'dark' || ( theme === 'auto' && dark.matches ) ? 'dark' : 'light';
			document.body.dataset.mantrioTheme = root.dataset.theme;
		};
		set();
		dark.addEventListener( 'change', set );
		return () => dark.removeEventListener( 'change', set );
	}, [ theme ] );

	useEffect( () => {
		document.body.classList.toggle( 'mantrio-full', full );
	}, [ full ] );

	useEffect( () => {
		// The menu of WordPress follows, and on a small screen the tab comes into view.
		document.querySelectorAll( '#adminmenu .current ~ li a, #adminmenu li.current a, #toplevel_page_mantrio .wp-submenu a' ).forEach( ( a ) => {
			if ( a.closest( '#toplevel_page_mantrio .wp-submenu' ) ) {
				const on = ( a.hash || '#/' ) === '#/' + screen;
				a.parentNode.classList.toggle( 'current', on );
				a.classList.toggle( 'current', on );
				on ? a.setAttribute( 'aria-current', 'page' ) : a.removeAttribute( 'aria-current' );
			}
		} );
		document.querySelectorAll( '.mantrio-top nav [aria-current], .mantrio-settings nav [aria-current]' ).forEach( ( a ) => {
			const nav = a.parentNode;
			nav.scrollLeft = a.offsetLeft - nav.offsetLeft - ( nav.clientWidth - a.offsetWidth ) / 2;
		} );
	}, [ screen, rest[ 0 ] ] );

	// A list that is gone leaves the menu of WordPress, too, without loading the page again.
	useEffect( () => {
		( boot.lists?.lists || [] ).forEach( ( { id } ) => {
			const entry = document.getElementById( 'menu-posts-mantrio_' + id );
			entry && ( entry.hidden = ! lists.lists.some( ( l ) => l.id === id ) );
		} );
	}, [ lists ] );

	const closed = tabs.find( ( t ) => t[ 0 ] === screen && ! allowed( t ) );
	const Screen = { '': Home, websites: Websites, sites: Starter, history: History, messages: boot.messages ? Messages : Home, settings: Settings, help: Help, job: JobScreen, new: Create, studio: Studio }[ screen ] || Home;

	return (
		<div className={ cx( 'mantrio-app', full && 'is-full' ) }>
			{ ! full && (
				<div className="mantrio-top">
					<a className="mantrio-top__name" href="#/"><Logo />Mantrio</a>
					<nav aria-label={ __( 'Mantrio', 'mantrabrain-starter-sites' ) }>
						{ tabs.filter( allowed ).map( ( [ id, name ] ) => (
							<a key={ id } href={ '#/' + id } aria-current={ screen === id ? 'page' : undefined }>{ name }{ id === 'messages' && unread > 0 && <b className="mantrio-count"><span aria-hidden="true">{ unread > 99 ? '99+' : unread }</span><span className="screen-reader-text">{ sprintf( /* translators: %d: number */ __( '%d not read yet', 'mantrabrain-starter-sites' ), unread ) }</span></b> }</a>
						) ) }
					</nav>
				</div>
			) }
			{ ! full && screen !== 'job' && <JobBar /> }
			<Guard key={ screen + ( full ? rest[ 0 ] : '' ) }>{ closed
				? <div className="mantrio-page"><Empty icon="lock" title={ closed[ 1 ] } action={ <Button href="#/">{ __( 'Home', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'Only an administrator of this site can open this. Ask one if something should be different.', 'mantrabrain-starter-sites' ) }</Empty></div>
				: <Screen args={ rest } /> }</Guard>
			<Toasts />
		</div>
	);
};

createRoot( document.getElementById( 'mantrio' ) ).render( <App /> );
