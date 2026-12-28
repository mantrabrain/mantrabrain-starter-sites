/* Three easy steps to a website: what, who, look. The preview shows the own site while people type. */
import { useState, useEffect, useRef } from '@wordpress/element';
import { __, _n, sprintf, boot, api, update, store, useStore, go, previewUrl, sectionBySlug, studioSections, factList } from './core.js';
import { Button, Icon, Notice, Text, Choice, Spinner, Mini, Toggle, cx, Logo } from './ui.jsx';
import { useStarter } from './starter.jsx';
import { Ways } from './screens.jsx';
import { Kinds } from './kinds.jsx';
import { FromPages } from './move.jsx';
import { KitNeeds, needOf } from './partners.jsx';
import { OpeningField, saidFacts } from './hours.jsx';

/* An error stands where people look, even when the page is long. */
const Failed = ( { children } ) => {
	const box = useRef();
	useEffect( () => {
		box.current.scrollIntoView( { block: 'center' } );
	}, [] );
	return <div ref={ box }><Notice kind="error">{ children }</Notice></div>;
};

/* What was written for the AI and by it stays in this tab until there is a website. */
const kept = {
	get: () => {
		try {
			return JSON.parse( window.sessionStorage.getItem( 'mantrio-ai-draft' ) ) || {};
		} catch ( e ) {
			return {};
		}
	},
	set: ( v ) => {
		try {
			v ? window.sessionStorage.setItem( 'mantrio-ai-draft', JSON.stringify( v ) ) : window.sessionStorage.removeItem( 'mantrio-ai-draft' );
		} catch ( e ) {} // No room or not allowed: it works without.
	},
};

const Frame = ( { children, step, steps, onBack, next, side } ) => {
	const body = useRef();
	const first = useRef( true );
	useEffect( () => {
		// A new step begins at its top, for eyes and for screen readers.
		if ( ! first.current ) {
			body.current.scrollTop = 0;
			const title = body.current.querySelector( 'h1' );
			title.tabIndex = -1;
			title.focus( { preventScroll: true } );
		}
		first.current = false;
	}, [ step ] );
	return <div className="mantrio-create">
		<div className="mantrio-create__main">
			<header>
				<Button kind="ghost" icon="x" label={ __( 'Close', 'mantrabrain-starter-sites' ) } href="#/" />
				<ol className="mantrio-stages">{ steps.map( ( s, i ) => <li key={ s } aria-current={ i === step ? 'step' : undefined } className={ i < step ? 'is-done' : '' }>{ s }</li> ) }</ol>
			</header>
			<div className="mantrio-create__body" ref={ body }>{ children }</div>
			<footer>{ onBack && <Button icon="arrow-left" onClick={ onBack }>{ __( 'Back', 'mantrabrain-starter-sites' ) }</Button> }{ next }</footer>
		</div>
		<div className="mantrio-create__side">{ side }</div>
	</div>;
};

/* Preview of a design with the facts and the look of the user, changed without loading it again. */
const LivePreview = ( { kit, facts, look } ) => {
	const frame = useRef();
	const box = useRef();
	const [ scale, setScale ] = useState( 0.5 );
	const [ ready, setReady ] = useState( '' );
	const said = saidFacts( { facts } );
	const apply = () => {
		const doc = frame.current?.contentDocument;
		if ( ! doc || ! doc.body ) {
			return;
		}
		doc.querySelectorAll( '[data-mantrio-fact]' ).forEach( ( el ) => {
			const name = el.dataset.mantrioFact;
			el.textContent = said[ name ] || ( name === 'name' ? facts.name : '' ) || boot.fact_labels[ name ] || '';
		} );
		const name = facts.name || boot.fact_labels.name;
		doc.querySelectorAll( '.site-title a, .site-title, .wp-block-site-title a, .logo-text a' ).forEach( ( el ) => {
			if ( ! el.children.length ) {
				el.textContent = name;
			}
		} );
		const css = boot.looks.find( ( l ) => l.id === look )?.css;
		let style = doc.getElementById( 'mantrio-look' );
		if ( css ) {
			if ( ! style ) {
				style = doc.createElement( 'style' );
				style.id = 'mantrio-look';
				doc.head.append( style );
			}
			style.textContent = css;
		}
	};
	useEffect( apply, [ facts, look, ready ] );
	useEffect( () => {
		const size = new ResizeObserver( () => box.current && setScale( Math.min( 1, box.current.offsetWidth / 1280 ) ) );
		size.observe( box.current );
		return () => size.disconnect();
	}, [] );
	return (
		<div className="mantrio-live" ref={ box } aria-busy={ ready !== kit }>
			<iframe key={ kit } ref={ frame } src={ previewUrl( 'starter:' + kit ) } title={ __( 'Preview of your website', 'mantrabrain-starter-sites' ) } tabIndex="-1" style={ { transform: `scale(${ scale })`, height: 100 / scale + '%' } } onLoad={ () => {
				frame.current.contentDocument?.addEventListener( 'click', ( e ) => e.preventDefault(), true );
				apply();
				setReady( kit );
			} } />
			{ ready !== kit && <span className="mantrio-live__wait"><Spinner size={ 26 } /></span> }
		</div>
	);
};

const Swatch = ( { look, on, pick } ) => {
	const c = look.styles.colors;
	const font = boot.fonts.find( ( f ) => f.id === look.styles.font_heading );
	return (
		<label className={ cx( 'mantrio-look', on && 'is-on' ) } style={ { background: c.base, color: c.ink, borderRadius: Math.min( 14, look.styles.radius + 4 ) } }>
			<input type="radio" name="mantrio-look" checked={ on } onChange={ pick } />
			<b style={ { fontFamily: font?.stack, fontWeight: look.styles.heading_weight } }>{ look.title }</b>
			<span>{ [ c.primary, c.dark, c.soft, c.line ].map( ( x, i ) => <i key={ i } style={ { background: x } } /> ) }</span>
			<em style={ { background: c.primary, color: c[ 'on-primary' ], borderRadius: Math.min( 20, look.styles.button_radius ) } }>{ __( 'Button', 'mantrabrain-starter-sites' ) }</em>
		</label>
	);
};
export const Looks = ( { value, onPick } ) => <div className="mantrio-looks" role="radiogroup" aria-label={ __( 'Look', 'mantrabrain-starter-sites' ) }>{ boot.looks.map( ( l ) => <Swatch key={ l.id } look={ l } on={ value === l.id } pick={ () => onPick( l ) } /> ) }</div>;

/* Fonts of the looks, for their names in the list. */
export const FontFaces = () => <style>{ boot.fonts.filter( ( f ) => f.file ).flatMap( ( f ) => ( f.own ? f.files : [ { url: f.file, weight: 'all' } ] ).map( ( x ) => `@font-face{font-family:"Mantrio ${ f.title }";src:url("${ x.url }") format("woff2");font-weight:${ x.weight === 'all' ? '100 900' : x.weight };font-display:swap}` ) ).join( '' ) }</style>;

export const FactFields = ( { facts, onChange, only } ) => {
	const set = ( name ) => ( v ) => onChange( { ...facts, [ name ]: v } );
	const fields = {
		name: { label: __( 'Name of the business', 'mantrabrain-starter-sites' ), autoComplete: 'organization' },
		tagline: { label: __( 'What you do, in a few words', 'mantrabrain-starter-sites' ), placeholder: __( 'Bread and cakes from Patan', 'mantrabrain-starter-sites' ) },
		phone: { label: __( 'Phone', 'mantrabrain-starter-sites' ), type: 'tel', autoComplete: 'tel' },
		email: { label: __( 'Email for visitors', 'mantrabrain-starter-sites' ), type: 'email', autoComplete: 'email' },
		address: { label: __( 'Address', 'mantrabrain-starter-sites' ), long: true, rows: 2 },
		hours: { placeholder: __( 'Monday to Friday, 9 to 17', 'mantrabrain-starter-sites' ) },
		shop: { label: __( 'Address of your shop page', 'mantrabrain-starter-sites' ), type: 'url', placeholder: 'https://' },
	};
	const setOpening = ( opening ) => {
		const { opening: was, ...next } = facts;
		onChange( opening ? { ...next, opening } : next );
	};
	return ( only || Object.keys( fields ) ).map( ( name ) => name === 'hours' ? <OpeningField key="hours" text={ facts.hours } opening={ facts.opening } placeholder={ fields.hours.placeholder } onText={ set( 'hours' ) } onOpening={ setOpening } /> : <Text key={ name } { ...fields[ name ] } value={ facts[ name ] || '' } onChange={ set( name ) } /> );
};

/* Take over what stands on a website somebody already has, whatever it was made with. */
const BringOver = ( { facts, setFacts, onText } ) => {
	const [ url, setUrl ] = useState( '' );
	const [ state, setState ] = useState( {} );
	const read = async ( e ) => {
		e.preventDefault();
		setState( { busy: true } );
		try {
			const found = await api( 'POST', '/read', { url } );
			const taken = Object.entries( found.facts ).filter( ( [ , v ] ) => v );
			const next = { ...facts, ...Object.fromEntries( taken ) };
			// The hours of that website, and not those of the settings.
			found.facts.hours && delete next.opening;
			setFacts( next, found.socials );
			onText && onText( found.text );
			setState( { taken: taken.map( ( [ k ] ) => k ), pages: found.pages, socials: found.socials.length } );
		} catch ( x ) {
			setState( { error: x.message } );
		}
	};
	return (
		<details className="mantrio-more"><summary>{ __( 'I have a website already', 'mantrabrain-starter-sites' ) }</summary><form className="mantrio-bring" onSubmit={ read }>
			<Text label={ __( 'Its address', 'mantrabrain-starter-sites' ) } value={ url } onChange={ setUrl } placeholder="example.com" inputMode="url" help={ onText ? __( 'Its facts and texts are read, so that you need not type them again.', 'mantrabrain-starter-sites' ) : __( 'Name, phone, address and networks are read from it, so that you need not type them again.', 'mantrabrain-starter-sites' ) } />
			<Button type="submit" small icon="download" busy={ state.busy } disabled={ ! url.trim() }>{ __( 'Bring it over', 'mantrabrain-starter-sites' ) }</Button>
			{ state.error && <Notice kind="error">{ state.error }</Notice> }
			{ state.taken && ( state.taken.length || state.pages.length
				? <Notice kind="success">{ [
					state.taken.length && sprintf( /* translators: %s: list such as "name, phone" */ __( 'Found: %s.', 'mantrabrain-starter-sites' ), factList( state.taken ) ),
					onText && state.pages.length && sprintf( /* translators: %s: list of pages */ __( 'Texts read from: %s.', 'mantrabrain-starter-sites' ), state.pages.join( ', ' ) ),
					__( 'Look over it below.', 'mantrabrain-starter-sites' ),
				].filter( Boolean ).join( ' ' ) }</Notice>
				: <Notice kind="warning">{ __( 'The page could be opened, but nothing useful stands in it. Some websites build their page only in the browser.', 'mantrabrain-starter-sites' ) }</Notice> ) }
		</form></details>
	);
};

export const Create = ( { args } ) => {
	const [ way, preset ] = [ args[ 0 ], args[ 1 ] && decodeURIComponent( args[ 1 ] ) ];
	if ( way === 'design' ) {
		return <FromDesign preset={ preset } />;
	}
	if ( way === 'ai' && boot.can.ai ) {
		return <FromAi />;
	}
	if ( way === 'pages' ) {
		return <FromPages />;
	}
	return (
		<div className="mantrio-create is-choice">
			<Button kind="ghost" icon="x" label={ __( 'Close', 'mantrabrain-starter-sites' ) } href="#/" />
			<Logo />
			<h1>{ __( 'How do you want to begin?', 'mantrabrain-starter-sites' ) }</h1>
			<Ways />
			<EmptyStart />
		</div>
	);
};

const EmptyStart = () => {
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	return <>
		<Button kind="ghost" busy={ busy } onClick={ async () => {
			setBusy( true );
			try {
				const { site } = await api( 'POST', '/sites', { facts: boot.facts, styles: boot.styles } );
				go( 'studio/' + site.id );
			} catch ( e ) {
				setError( e.message );
				setBusy( false );
			}
		} }>{ __( 'Or begin with an empty page', 'mantrabrain-starter-sites' ) }</Button>
		{ error && <Notice kind="error">{ error }</Notice> }
	</>;
};

const steps = [ __( 'What', 'mantrabrain-starter-sites' ), __( 'Who', 'mantrabrain-starter-sites' ), __( 'Look', 'mantrabrain-starter-sites' ) ];

const FromDesign = ( { preset } ) => {
	const [ { list, error: loadError } ] = useStarter();
	const kits = ( list || [] ).filter( ( s ) => s.kind === 'kit' && ! s.locked );
	const [ kit, setKit ] = useState( preset || 'any:business' );
	const [ step, setStep ] = useState( preset ? 1 : 0 );
	// The line of the website that is live now belongs to that one.
	const [ facts, setFacts ] = useState( () => ( store.sites?.some( ( s ) => s.public ) ? { ...boot.facts, tagline: '' } : boot.facts ) );
	const [ socials, setSocials ] = useState( [] );
	const [ look, setLook ] = useState( '' );
	const [ about, setAbout ] = useState( '' );
	const [ add, setAdd ] = useState( true );
	const [ state, setState ] = useState( {} );
	const chosen = kits.find( ( k ) => k.id === kit );

	const make = async () => {
		setState( { busy: true } );
		try {
			const need = needOf( kit );
			if ( add && need && need.can_install ) {
				await api( 'POST', need.path );
			}
			const { site } = await api( 'POST', '/sites', { kit, facts, socials, styles: look ? boot.looks.find( ( l ) => l.id === look ).styles : null } );
			update( { sites: [ { id: site.id, title: site.title, status: 'draft', pages: site.pages.length, live: 0, updated: site.updated, colors: [ site.styles.colors.primary ] }, ...store.sites ] } );
			go( 'studio/' + site.id );
			// A new plugin brings its own sections, so the screens start again.
			add && need && need.can_install && window.location.reload();
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};

	return (
		<Frame
			steps={ steps }
			step={ step }
			onBack={ step ? () => setStep( step - 1 ) : null }
			next={ step < 2
				? <Button kind="primary" iconEnd="arrow-right" onClick={ () => {
					// What somebody typed is a first line for the website, unless there is one already.
					if ( ! step && about.trim() && ! facts.tagline ) {
						setFacts( { ...facts, tagline: about.trim()[ 0 ].toUpperCase() + about.trim().slice( 1 ) } );
					}
					setStep( step + 1 );
				} } disabled={ ! list && ! preset }>{ __( 'Next', 'mantrabrain-starter-sites' ) }</Button>
				: <Button kind="primary" iconEnd="arrow-right" busy={ state.busy } onClick={ make }>{ __( 'Open my website', 'mantrabrain-starter-sites' ) }</Button> }
			side={ <LivePreview kit={ kit } facts={ facts } look={ look } /> }
		>
			<FontFaces />
			{ step === 0 && <>
				<h1>{ __( 'What is your website about?', 'mantrabrain-starter-sites' ) }</h1>
				{ loadError && ! kits.length && <Notice kind="warning">{ loadError }</Notice> }
				<Kinds kits={ kits } loading={ ! list } value={ kit } onPick={ setKit } text={ about } onText={ setAbout } />
			</> }
			{ step === 1 && <>
				<h1>{ __( 'Who are you?', 'mantrabrain-starter-sites' ) }</h1>
				<p>{ __( 'You write this once, and it stands everywhere on your site. Leave empty what you do not want to show.', 'mantrabrain-starter-sites' ) }</p>
				<BringOver facts={ facts } setFacts={ ( f, s ) => {
					setFacts( f );
					setSocials( s );
				} } />
				<FactFields facts={ facts } onChange={ setFacts } only={ [ 'name', 'tagline', 'phone', 'email', 'address', 'hours' ] } />
			</> }
			{ step === 2 && <>
				<h1>{ __( 'How should it look?', 'mantrabrain-starter-sites' ) }</h1>
				<p>{ __( 'Colours, fonts and corners in one click. Later you can change each of them.', 'mantrabrain-starter-sites' ) }</p>
				<Looks value={ look || chosen?.look } onPick={ ( l ) => setLook( l.id ) } />
				{ chosen && <p className="mantrio-muted">{ sprintf( /* translators: %s: list of pages */ __( 'Your website begins with these pages: %s.', 'mantrabrain-starter-sites' ), chosen.pages.join( ', ' ) ) }</p> }
				<KitNeeds kit={ kit } on={ add } set={ setAdd } />
				{ state.error && <Notice kind="error">{ state.error }</Notice> }
			</> }
		</Frame>
	);
};

const aiSteps = [ __( 'Describe', 'mantrabrain-starter-sites' ), __( 'Plan', 'mantrabrain-starter-sites' ), __( 'Look', 'mantrabrain-starter-sites' ), __( 'Write', 'mantrabrain-starter-sites' ) ];

const FromAi = () => {
	const { ai } = useStore();
	const [ was ] = useState( kept.get );
	const [ step, setStep ] = useState( was.step || 0 );
	const [ scope, setScope ] = useState( was.scope || 'site' );
	const [ facts, setFacts ] = useState( was.facts || boot.facts );
	const [ socials, setSocials ] = useState( was.socials || [] );
	const [ brief, setBrief ] = useState( was.brief || { about: '', audience: '', goal: '', tone: 'friendly and clear', language: '', extra: '', old: '' } );
	const [ plan, setPlan ] = useState( was.plan || null );
	const [ look, setLook ] = useState( was.look || '' );
	const [ state, setState ] = useState( was.step === 3 ? { paused: true } : {} );
	const [ pages, setPages ] = useState( was.pages || {} );
	const stop = useRef( false );
	const ask = { ...brief, name: facts.name };
	useEffect( () => () => {
		stop.current = true;
	}, [] );
	useEffect( () => {
		const done = Object.fromEntries( Object.entries( pages ).filter( ( [ , p ] ) => p?.sections ) );
		! state.finished && ( brief.about || brief.old ) && kept.set( { step, scope, facts, socials, brief, plan, look, pages: done } );
	}, [ step, scope, facts, socials, brief, plan, look, pages ] );
	useEffect( () => {
		const stay = ( e ) => e.preventDefault();
		state.busy && window.addEventListener( 'beforeunload', stay );
		return () => window.removeEventListener( 'beforeunload', stay );
	}, [ state.busy ] );

	if ( ! ai.ready ) {
		return (
			<div className="mantrio-create is-choice">
				<Button kind="ghost" icon="x" label={ __( 'Close', 'mantrabrain-starter-sites' ) } href="#/" />
				<i className="mantrio-create__mark"><Icon name="sparkles" size={ 26 } /></i>
				<h1>{ __( 'The AI needs a provider first', 'mantrabrain-starter-sites' ) }</h1>
				<p>{ __( 'Mantrio works with your own account at an AI service, so that you decide what it costs. Everything else works without it.', 'mantrabrain-starter-sites' ) }</p>
				<div className="mantrio-row">
					{ boot.can.manage ? <Button kind="primary" href="#/settings/ai">{ __( 'Set up a provider', 'mantrabrain-starter-sites' ) }</Button> : <Notice>{ __( 'Ask an administrator of this site to set one up.', 'mantrabrain-starter-sites' ) }</Notice> }
					<Button href="#/new/design">{ __( 'Start with a design instead', 'mantrabrain-starter-sites' ) }</Button>
				</div>
			</div>
		);
	}

	const makePlan = async () => {
		setState( { busy: true } );
		try {
			const data = await api( 'POST', '/ai/plan', { brief: ask, scope } );
			setPlan( data.plan );
			setLook( data.plan.look );
			! facts.tagline && setFacts( { ...facts, tagline: data.plan.tagline } );
			update( { ai: { ...store.ai, usage: data.usage } } );
			setState( {} );
			setStep( 1 );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};

	/* One page after the other, so that a failure costs one page and not all of them. */
	const write = async () => {
		setStep( 3 );
		setState( { busy: true } );
		stop.current = false;
		const made = { ...pages };
		for ( const page of plan.pages ) {
			if ( made[ page.id ]?.sections ) {
				continue;
			}
			if ( stop.current ) {
				return;
			}
			made[ page.id ] = { busy: true };
			setPages( { ...made } );
			try {
				const data = await api( 'POST', '/ai/page', { brief: ask, page: page.id, pages: plan.pages } );
				made[ page.id ] = data.page;
				update( { ai: { ...store.ai, usage: data.usage } } );
			} catch ( e ) {
				made[ page.id ] = { error: e.message };
				setPages( { ...made } );
				setState( { error: e.message } );
				return;
			}
			setPages( { ...made } );
		}
		try {
			const text = Object.entries( ask ).filter( ( [ , v ] ) => v ).map( ( [ k, v ] ) => k + ': ' + v.slice( 0, 2000 ) ).join( '\n' );
			const { site } = await api( 'POST', '/sites', { source: 'ai', scope, title: facts.name, facts, socials, brief: text, styles: boot.looks.find( ( l ) => l.id === look )?.styles, pages: plan.pages.map( ( p ) => made[ p.id ] ) } );
			setState( { finished: true } );
			kept.set( null );
			go( 'studio/' + site.id );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};

	const set = ( name ) => ( v ) => setBrief( { ...brief, [ name ]: v } );
	const editPage = ( i, change ) => {
		const list = plan.pages.map( ( p, n ) => ( n === i ? { ...p, ...change } : p ) );
		setPlan( { ...plan, pages: list } );
		setPages( ( old ) => ( { ...old, [ plan.pages[ i ].id ]: undefined } ) );
	};
	const move = ( i, by ) => {
		const list = [ ...plan.pages ];
		list.splice( i + by, 0, ...list.splice( i, 1 ) );
		setPlan( { ...plan, pages: list } );
	};
	const missing = ! facts.name.trim() ? __( 'Your business needs a name first.', 'mantrabrain-starter-sites' )
		: brief.about.trim().length < 15 && brief.old.length < 200 ? __( 'Write one or two sentences about what you do. Without them the AI could only guess.', 'mantrabrain-starter-sites' ) : '';
	const next = [
		<Button key="0" kind="primary" icon="sparkles" busy={ state.busy } onClick={ () => ( missing ? setState( { error: missing } ) : makePlan() ) }>{ __( 'Make a plan', 'mantrabrain-starter-sites' ) }</Button>,
		<Button key="1" kind="primary" iconEnd="arrow-right" disabled={ ! plan?.pages.length || plan.pages.some( ( p ) => ! p.sections.length || ! p.title.trim() ) } onClick={ () => setStep( 2 ) }>{ __( 'Next', 'mantrabrain-starter-sites' ) }</Button>,
		<Button key="2" kind="primary" icon="sparkles" onClick={ write }>{ plan ? sprintf( /* translators: %d: number of pages */ _n( 'Write %d page', 'Write %d pages', plan.pages.length, 'mantrabrain-starter-sites' ), plan.pages.length ) : '' }</Button>,
		( state.error || state.paused ) && <Button key="3" kind="primary" icon="refresh-cw" onClick={ write }>{ state.paused ? __( 'Go on writing', 'mantrabrain-starter-sites' ) : __( 'Try again', 'mantrabrain-starter-sites' ) }</Button>,
	][ step ];

	return (
		<Frame steps={ aiSteps } step={ step } onBack={ step && ! ( step === 3 && ! state.error && ! state.paused ) ? () => {
			setState( {} );
			setStep( step - 1 );
		} : null } next={ next } side={ step === 2 ? <LivePreview kit="any:business" facts={ facts } look={ look } /> : (
			<div className={ cx( 'mantrio-aside', plan && step > 0 && 'has-map' ) }>
				<h2>{ [ __( 'The more real, the better', 'mantrabrain-starter-sites' ), __( 'This is your plan', 'mantrabrain-starter-sites' ), '', __( 'What you get', 'mantrabrain-starter-sites' ) ][ step ] }</h2>
				{ step === 0 && <><p>{ __( 'Write as if you told a friend: what you sell, for whom, what is special, what people ask you. The AI uses only this and makes up no numbers, prices or reviews.', 'mantrabrain-starter-sites' ) }</p><p className="mantrio-muted">{ sprintf( /* translators: %s: name of an AI provider */ __( 'Your words go to %s.', 'mantrabrain-starter-sites' ), ai.label ) }</p></> }
				{ step === 1 && <p>{ __( 'Rename pages, take some out, or change their sections. Each page is written for exactly this plan.', 'mantrabrain-starter-sites' ) }</p> }
				{ step === 3 && <p>{ __( 'Normal WordPress pages that you can change in the studio by clicking. Where the AI did not know something, such as a price, it left a gap in [brackets] for you.', 'mantrabrain-starter-sites' ) }</p> }
				{ plan && step > 0 && <SiteMap plan={ plan } made={ step === 3 ? pages : null } /> }
			</div>
		) }>
			<FontFaces />
			{ step === 0 && <>
				<h1>{ __( 'Tell me about your business', 'mantrabrain-starter-sites' ) }</h1>
				<Choice label={ __( 'What do you need?', 'mantrabrain-starter-sites' ) } value={ scope } onChange={ setScope } options={ [ [ 'site', __( 'A whole website', 'mantrabrain-starter-sites' ) ], [ 'page', __( 'One landing page', 'mantrabrain-starter-sites' ) ] ] } />
				<BringOver facts={ facts } setFacts={ ( f, s ) => {
					setFacts( f );
					setSocials( s );
				} } onText={ set( 'old' ) } />
				<FactFields facts={ facts } onChange={ setFacts } only={ [ 'name' ] } />
				<Text long rows={ 6 } label={ __( 'What do you do?', 'mantrabrain-starter-sites' ) } value={ brief.about } onChange={ set( 'about' ) } maxLength={ 2000 } placeholder={ __( 'We bake bread and birthday cakes in a small shop. Everything is made in the morning. People can order cakes two days ahead …', 'mantrabrain-starter-sites' ) } />
				<Text label={ __( 'For whom?', 'mantrabrain-starter-sites' ) } value={ brief.audience } onChange={ set( 'audience' ) } placeholder={ __( 'Families nearby, and offices that order for meetings', 'mantrabrain-starter-sites' ) } />
				<Text label={ __( 'What should visitors do?', 'mantrabrain-starter-sites' ) } value={ brief.goal } onChange={ set( 'goal' ) } placeholder={ __( 'Call us or come by', 'mantrabrain-starter-sites' ) } />
				<details className="mantrio-more"><summary>{ __( 'Phone, address and tone', 'mantrabrain-starter-sites' ) }</summary>
					<FactFields facts={ facts } onChange={ setFacts } only={ [ 'phone', 'email', 'address', 'hours' ] } />
					<Text label={ __( 'How should it sound?', 'mantrabrain-starter-sites' ) } value={ brief.tone } onChange={ set( 'tone' ) } />
					<Text label={ __( 'Language', 'mantrabrain-starter-sites' ) } value={ brief.language } onChange={ set( 'language' ) } placeholder={ store.settings.ai_language || __( 'The one you write in', 'mantrabrain-starter-sites' ) } />
				</details>
			</> }
			{ step === 1 && plan && <>
				<h1>{ __( 'Does this fit?', 'mantrabrain-starter-sites' ) }</h1>
				<ol className="mantrio-plan">
					{ plan.pages.map( ( p, i ) => (
						<li key={ p.id }>
							<div className="mantrio-plan__head">
								<input type="text" value={ p.title } aria-label={ __( 'Name of the page', 'mantrabrain-starter-sites' ) } onChange={ ( e ) => editPage( i, { title: e.target.value } ) } />
								<Button kind="ghost" small icon="arrow-up" label={ __( 'Move up', 'mantrabrain-starter-sites' ) } disabled={ i < 2 } onClick={ () => move( i, -1 ) } />
								<Button kind="ghost" small icon="arrow-down" label={ __( 'Move down', 'mantrabrain-starter-sites' ) } disabled={ ! i || i === plan.pages.length - 1 } onClick={ () => move( i, 1 ) } />
								<Button kind="ghost" small icon="trash-2" label={ sprintf( __( 'Remove %s', 'mantrabrain-starter-sites' ), p.title ) } disabled={ ! i } onClick={ () => setPlan( { ...plan, pages: plan.pages.filter( ( x ) => x !== p ) } ) } />
							</div>
							<textarea rows={ 2 } value={ p.purpose } aria-label={ __( 'What the page is for', 'mantrabrain-starter-sites' ) } onChange={ ( e ) => editPage( i, { purpose: e.target.value } ) } />
							<ul className="mantrio-chips">
								{ p.sections.map( ( s ) => <li key={ s }>{ sectionBySlug[ s ]?.title || s }<button type="button" aria-label={ sprintf( __( 'Remove %s', 'mantrabrain-starter-sites' ), sectionBySlug[ s ]?.title || s ) } onClick={ () => editPage( i, { sections: p.sections.filter( ( x ) => x !== s ) } ) }><Icon name="x" size={ 13 } /></button></li> ) }
								<li className="is-add"><select value="" aria-label={ __( 'Add a section', 'mantrabrain-starter-sites' ) } onChange={ ( e ) => editPage( i, { sections: [ ...p.sections, e.target.value ] } ) }>
									<option value="">{ __( '+ Section', 'mantrabrain-starter-sites' ) }</option>
									{ boot.categories.map( ( c ) => {
										const list = studioSections.filter( ( s ) => s.category === c.slug && ! p.sections.includes( s.slug ) );
										return list.length ? <optgroup key={ c.slug } label={ c.title }>{ list.map( ( s ) => <option key={ s.slug } value={ s.slug }>{ s.title }</option> ) }</optgroup> : null;
									} ) }
								</select></li>
							</ul>
						</li>
					) ) }
				</ol>
				{ scope === 'site' && plan.pages.length < 10 && <Button icon="plus" onClick={ () => setPlan( { ...plan, pages: [ ...plan.pages, { id: 'page-' + Math.random().toString( 36 ).slice( 2, 7 ), title: __( 'New page', 'mantrabrain-starter-sites' ), purpose: '', sections: [ 'hero-plain', 'about-columns' ] } ] } ) }>{ __( 'Add a page', 'mantrabrain-starter-sites' ) }</Button> }
			</> }
			{ step === 2 && <><h1>{ __( 'How should it look?', 'mantrabrain-starter-sites' ) }</h1><p>{ __( 'The AI has chosen one. Take another if you like it better; the preview shows a sample text.', 'mantrabrain-starter-sites' ) }</p><Looks value={ look } onPick={ ( l ) => setLook( l.id ) } /></> }
			{ step === 3 && plan && <>
				<h1 aria-live="polite">{ state.paused ? __( 'Some pages are still missing', 'mantrabrain-starter-sites' ) : state.error ? __( 'One page did not work', 'mantrabrain-starter-sites' ) : __( 'Writing your pages', 'mantrabrain-starter-sites' ) }</h1>
				<ol className="mantrio-steps">
					{ plan.pages.map( ( p ) => {
						const s = pages[ p.id ];
						return <li key={ p.id } className={ s?.sections ? 'is-done' : s?.error ? 'is-failed' : s?.busy ? 'is-running' : 'is-waiting' }>{ s?.sections ? <Icon name="check" /> : s?.error ? <Icon name="triangle-alert" /> : s?.busy ? <Spinner /> : <i /> }{ p.title }</li>;
					} ) }
				</ol>
				<p className="mantrio-muted">{ state.paused ? __( 'You left while they were written. The finished ones are kept.', 'mantrabrain-starter-sites' ) : __( 'Keep this page open. A page can take up to a minute.', 'mantrabrain-starter-sites' ) }</p>
			</> }
			{ state.error && <Failed>{ state.error }</Failed> }
		</Frame>
	);
};

/* The plan as a picture: every page with its sections from top to bottom. */
const SiteMap = ( { plan, made } ) => (
	<div className="mantrio-map" aria-hidden="true">
		{ plan.pages.map( ( p ) => {
			const s = made && made[ p.id ];
			return <div key={ p.id } className={ cx( 'mantrio-map__page', made && ! s?.sections && 'is-open', s?.busy && 'is-busy' ) }>
				<strong>{ p.title }</strong>
				<div>{ p.sections.map( ( slug, i ) => ( sectionBySlug[ slug ]?.thumb ? <img key={ slug + i } src={ sectionBySlug[ slug ].thumb } alt="" /> : <span key={ slug + i } /> ) ) }</div>
			</div>;
		} ) }
	</div>
);

export { Mini, Toggle };
