import { createRoot, useEffect, Component } from '@wordpress/element';
import { useRoute, useStore, __, sprintf, boot } from './core.js';
import { Logo, Toasts, cx, Notice, Button } from './ui.jsx';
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
	const { theme, unread } = useStore();
	const full = [ 'new', 'studio' ].includes( screen );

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

	const Screen = { '': Home, websites: Websites, sites: Starter, history: History, messages: boot.messages ? Messages : Home, settings: Settings, help: Help, job: JobScreen, new: Create, studio: Studio }[ screen ] || Home;

	return (
		<div className={ cx( 'bk-app', full && 'is-full' ) }>
			{ ! full && (
				<header className="bk-top">
					<a className="bk-top__name" href="#/"><Logo />Blocklify AI</a>
					<nav aria-label={ __( 'Blocklify AI', 'blocklify-ai' ) }>
						{ tabs.filter( ( t ) => ! t[ 2 ] || boot.can[ t[ 2 ] ] ).map( ( [ id, name ] ) => (
							<a key={ id } href={ '#/' + id } aria-current={ screen === id ? 'page' : undefined }>{ name }{ id === 'messages' && unread > 0 && <b className="bk-count"><span aria-hidden="true">{ unread > 99 ? '99+' : unread }</span><span className="screen-reader-text">{ sprintf( /* translators: %d: number */ __( '%d not read yet', 'blocklify-ai' ), unread ) }</span></b> }</a>
						) ) }
					</nav>
				</header>
			) }
			{ ! full && screen !== 'job' && <JobBar /> }
			<Guard key={ screen + ( full ? rest[ 0 ] : '' ) }><Screen args={ rest } /></Guard>
			<Toasts />
		</div>
	);
};

createRoot( document.getElementById( 'blocklify-ai' ) ).render( <App /> );
