/* Say what should change, and it changes: the AI names steps, the studio carries them out on the page in view. */
import { useState, useEffect, useRef } from '@wordpress/element';
import { __, sprintf, boot, api, update, store, useStore, clone, uid, sectionBySlug, useKey } from './core.js';
import { Button, Icon, Notice, Spinner, cx } from './ui.jsx';
import { partOf, framesHere, seen } from './parts.jsx';

const ideas = [
	[ 'review', __( 'Find the weak points of my website', 'mantrabrain-starter-sites' ) ],
	[ '', __( 'Make all texts shorter and simpler', 'mantrabrain-starter-sites' ) ],
	[ '', __( 'Add a page with common questions', 'mantrabrain-starter-sites' ) ],
	[ '', __( 'Give it warmer, calmer colours', 'mantrabrain-starter-sites' ) ],
	[ '', __( 'Translate the whole website into Spanish', 'mantrabrain-starter-sites' ) ],
];

const allSections = ( doc, pageId ) => [
	...doc.pages.filter( ( p ) => ! pageId || p.id === pageId ).flatMap( ( p ) => p.sections ),
	...( ! pageId && doc.frame === 'own' ? [ partOf( doc, 'header' ), partOf( doc, 'footer' ) ].filter( Boolean ) : [] ),
].filter( ( s ) => sectionBySlug[ s.section ] && ! sectionBySlug[ s.section ].by_hand );

export const Assistant = ( { now, change, show, setStyles, changeLayout, selected, page, travelTo } ) => {
	const { ai } = useStore();
	const [ open, setOpen ] = useState( false );
	const [ wish, setWish ] = useState( '' );
	const [ rounds, setRounds ] = useState( [] );
	const [ busy, setBusy ] = useState( '' );
	const input = useRef();
	const end = useRef();
	const stop = useRef( null );
	const list = useRef( [] );

	useKey( ( e ) => ( e.metaKey || e.ctrlKey ) && e.key.toLowerCase() === 'j', ( e ) => {
		e.preventDefault();
		setOpen( true );
		setTimeout( () => input.current?.focus(), 30 );
	} );
	useEffect( () => {
		end.current?.scrollTo( { top: end.current.scrollHeight } );
	}, [ rounds, open ] );
	useEffect( () => () => stop.current?.abort(), [] );

	if ( ! boot.can.ai ) {
		return null;
	}

	const put = ( fn ) => {
		list.current = fn( list.current );
		setRounds( list.current );
	};
	const setRound = ( id, part ) => put( ( all ) => all.map( ( r ) => ( r.id === id ? { ...r, ...part } : r ) ) );
	const setStep = ( id, i, part ) => put( ( all ) => all.map( ( r ) => ( r.id === id ? { ...r, steps: r.steps.map( ( s, n ) => ( n === i ? { ...s, ...part } : s ) ) } : r ) ) );
	const ask = async ( path, data ) => {
		const answer = await api( 'POST', path, data, { signal: stop.current.signal } );
		update( { ai: { ...store.ai, usage: answer.usage } } );
		return answer;
	};

	/* Rewrite one section, unless it was removed or changed to another kind in the meantime. What somebody typed in the meantime stays. */
	const write = async ( id, text, options ) => {
		const before = allSections( now.current.doc ).find( ( s ) => s.id === id );
		if ( ! before ) {
			throw new Error( __( 'This section is not here any more.', 'mantrabrain-starter-sites' ) );
		}
		const { section } = await ask( '/ai/section', { site: seen( now.current.doc ), section: id, wish: text } );
		change( ( d ) => {
			const item = allSections( d ).find( ( s ) => s.id === id );
			if ( ! item || item.section !== section.section ) {
				return false;
			}
			const typed = Object.keys( item.data ).filter( ( k ) => JSON.stringify( item.data[ k ] ) !== JSON.stringify( before.data[ k ] ) );
			item.data = { ...section.data, ...Object.fromEntries( typed.map( ( k ) => [ k, item.data[ k ] ] ) ) };
			item.sample = section.sample;
		}, { ...options, draw: [ id ] } );
	};

	const place = ( sections, after ) => ( after === 'start' ? 0 : after ? sections.findIndex( ( s ) => s.id === after ) + 1 || sections.length : sections.length );

	const run = {
		write: ( s, o ) => write( s.section, s.wish, o ),
		write_all: async ( s, o, note ) => {
			const ids = allSections( now.current.doc, s.page ).map( ( x ) => x.id );
			let done = 0;
			let failed = null;
			const next = async () => {
				while ( ids.length && ! failed && ! stop.current.signal.aborted ) {
					try {
						await write( ids.shift(), s.wish, o );
						note( ++done );
					} catch ( e ) {
						failed = e;
					}
				}
			};
			note( 0, ids.length );
			await Promise.all( [ next(), next(), next() ] );
			if ( failed ) {
				throw failed;
			}
		},
		add: async ( s, o ) => {
			const { section } = await ask( '/ai/section', { site: now.current.doc, wish: s.wish, kind: s.kind } );
			const id = uid();
			change( ( d ) => {
				const p = d.pages.find( ( x ) => x.id === s.page );
				if ( ! p ) {
					return false;
				}
				p.sections.splice( place( p.sections, s.after ), 0, { ...section, id } );
			}, o );
			return { page: s.page, id };
		},
		remove: ( s, o ) => change( ( d ) => d.pages.forEach( ( p ) => {
			p.sections = p.sections.filter( ( x ) => x.id !== s.section );
		} ), o ),
		move: ( s, o ) => change( ( d ) => {
			const p = d.pages.find( ( x ) => x.sections.some( ( y ) => y.id === s.section ) );
			if ( ! p ) {
				return false;
			}
			const [ item ] = p.sections.splice( p.sections.findIndex( ( y ) => y.id === s.section ), 1 );
			p.sections.splice( place( p.sections, s.after ), 0, item );
		}, o ),
		layout: ( s, o ) => changeLayout( s.section, s.kind, o ),
		background: ( s, o ) => change( ( d ) => {
			const item = allSections( d ).find( ( x ) => x.id === s.section );
			if ( ! item ) {
				return false;
			}
			item.design.tone = s.value;
			item.design.bg?.kind !== 'photo' && delete item.design.bg;
		}, { ...o, draw: [ s.section ] } ),
		add_page: async ( s, o ) => {
			const doc = now.current.doc;
			const id = 'p' + uid().slice( 0, 6 );
			const pages = [ ...doc.pages.map( ( p ) => ( { id: p.id, title: p.title, purpose: '', sections: [] } ) ), { id, title: s.value, purpose: s.wish, sections: s.kinds } ];
			const { page: made } = await ask( '/ai/page', { brief: { name: doc.facts.name || doc.title, about: doc.brief || doc.facts.tagline, extra: s.wish }, page: id, pages } );
			change( ( d ) => {
				d.pages.push( { ...made, id, title: s.value, slug: '', home: false, menu: true, sections: made.sections.map( ( x ) => ( { ...x, id: uid() } ) ) } );
			}, o );
			return { page: id, id: '' };
		},
		rename_page: ( s, o ) => change( ( d ) => {
			const p = d.pages.find( ( x ) => x.id === s.page );
			if ( ! p ) {
				return false;
			}
			p.title = s.value;
		}, o ),
		remove_page: async ( s, o ) => {
			const left = now.current.doc.pages.filter( ( p ) => p.id !== s.page );
			if ( ! left.length ) {
				throw new Error( __( 'A website needs at least one page.', 'mantrabrain-starter-sites' ) );
			}
			if ( now.current.pageId === s.page ) {
				await show( left[ 0 ].id, '' );
			}
			change( ( d ) => {
				d.pages = d.pages.filter( ( p ) => p.id !== s.page );
				if ( d.scope === 'site' && ! d.pages.some( ( p ) => p.home ) ) {
					d.pages[ 0 ].home = true;
				}
			}, o );
		},
		menu: ( s, o ) => change( ( d ) => {
			const p = d.pages.find( ( x ) => x.id === s.page );
			if ( ! p ) {
				return false;
			}
			p.menu = s.value === 'yes';
		}, o ),
		fact: ( s, o ) => {
			if ( s.kind === 'hours' && now.current.doc.facts.opening ) {
				throw new Error( __( 'Your hours are kept day by day. Change them under Business.', 'mantrabrain-starter-sites' ) );
			}
			change( ( d ) => {
				d.facts = { ...d.facts, [ s.kind ]: s.value };
			}, o );
		},
		look: ( s, o ) => {
			const look = boot.looks.find( ( l ) => l.id === s.value );
			const { space, width, motion, whole_site: whole } = now.current.doc.styles;
			setStyles( { ...look.styles, space, width, motion, whole_site: whole }, { ...o, css: look.css } );
		},
		colours: async ( s, o ) => {
			const { styles } = await ask( '/ai/styles', { site: now.current.doc, wish: s.wish } );
			setStyles( styles.styles, { ...o, css: styles.css } );
		},
		seo: async ( s, o, note ) => {
			const ids = now.current.doc.pages.filter( ( p ) => ! s.page || p.id === s.page ).map( ( p ) => p.id );
			note( 0, ids.length );
			for ( const [ i, id ] of ids.entries() ) {
				const { seo } = await ask( '/ai/seo', { site: now.current.doc, page: id } );
				change( ( d ) => {
					const p = d.pages.find( ( x ) => x.id === id );
					if ( ! p ) {
						return false;
					}
					p.seo = { ...p.seo, ...seo };
				}, o );
				note( i + 1 );
			}
		},
	};

	/* Carry out steps in their order. All changes of a round are one step back. */
	const carry = async ( id, which ) => {
		const steps = list.current.find( ( r ) => r.id === id ).steps;
		const first = now.current.doc;
		const before = clone( first );
		for ( const i of which ) {
			if ( stop.current.signal.aborted ) {
				break;
			}
			const step = steps[ i ];
			setStep( id, i, { state: 'busy', error: '', done: 0, of: 0 } );
			try {
				const spot = await run[ step.do ]( step, { key: 'ai-' + id, join: true }, ( done, of ) => setStep( id, i, of === undefined ? { done } : { done, of } ) );
				setStep( id, i, { state: 'done', spot: spot && spot.page ? spot : step.section && ! [ 'remove' ].includes( step.do ) ? { page: now.current.doc.pages.find( ( p ) => p.sections.some( ( x ) => x.id === step.section ) )?.id, id: step.section } : step.page && step.do !== 'remove_page' ? { page: step.page, id: '' } : null } );
			} catch ( e ) {
				if ( stop.current.signal.aborted ) {
					setStep( id, i, { state: 'stopped' } );
					break;
				}
				setStep( id, i, { state: 'failed', error: e.message } );
				if ( [ 'ai_rate_limit', 'ai_monthly_limit', 'ai_not_ready' ].includes( e.code ) || e.lost ) {
					break;
				}
			}
		}
		put( ( all ) => all.map( ( r ) => ( r.id === id ? { ...r, before: r.before || before, after: now.current.doc, changed: r.changed || now.current.doc !== first } : r ) ) );
	};

	const begin = async ( text, review ) => {
		const id = uid();
		const talk = list.current.filter( ( r ) => r.say ).map( ( r ) => ( { wish: r.wish, say: r.say + ' ' + ( r.steps || [] ).filter( ( s ) => s.state === 'done' ).map( ( s ) => s.label ).join( '; ' ) } ) );
		put( ( all ) => [ ...all, { id, wish: text, review, busy: true } ] );
		setWish( '' );
		setOpen( true );
		setBusy( id );
		stop.current = new AbortController();
		try {
			const { plan } = await ask( '/ai/assist', { site: seen( now.current.doc ), wish: review ? '' : text, page: now.current.pageId, section: now.current.selected, talk, review: !! review } );
			setRound( id, { busy: false, say: plan.say, lost: plan.lost, steps: plan.steps } );
			if ( ! review ) {
				await carry( id, plan.steps.map( ( s, i ) => i ) );
			}
		} catch ( e ) {
			setRound( id, { busy: false, error: stop.current.signal.aborted ? __( 'Stopped.', 'mantrabrain-starter-sites' ) : e.message } );
		}
		setBusy( '' );
	};

	const again = async ( id, which ) => {
		setBusy( id );
		stop.current = new AbortController();
		await carry( id, which );
		setBusy( '' );
	};

	const back = ( r ) => {
		travelTo( r.before );
		setRound( r.id, { undone: true, before: null, after: null, changed: false, steps: r.steps.map( ( s ) => ( { ...s, state: s.state === 'done' ? 'undone' : s.state } ) ) } );
	};

	const where = selected ? sectionBySlug[ [ ...page.sections, ...framesHere( now.current.doc ) ].find( ( s ) => s?.id === selected )?.section ]?.title : page.title;

	return (
		<div className={ cx( 'mantrio-assist', open && 'is-open', ! open && ! busy && 'is-small', ! ai.ready && 'is-quiet', selected === 'announce' && ! open && 'is-away' ) } role="region" aria-label={ __( 'Assistant', 'mantrabrain-starter-sites' ) } onKeyDown={ ( e ) => {
			if ( open && e.key === 'Escape' ) {
				e.stopPropagation();
				document.activeElement.blur();
				setOpen( false );
			}
		} } onBlur={ ( e ) => {
			// Who only passes by with the Tab key, or goes back to the page, needs the room.
			const box = e.currentTarget;
			! rounds.length && ! wish && setTimeout( () => document.activeElement !== document.body && ! box.contains( document.activeElement ) && setOpen( false ) );
		} }>
			{ open && <div className="mantrio-assist__card">
				<header><strong>{ __( 'What should change?', 'mantrabrain-starter-sites' ) }</strong>{ ai.ready && rounds.length > 0 && ! busy && ideas.filter( ( [ kind ] ) => kind ).map( ( [ kind, text ] ) => <Button key={ text } small kind="ghost" icon="search" onClick={ () => begin( text, kind ) }>{ text }</Button> ) }<Button kind="ghost" small icon="x" label={ __( 'Close', 'mantrabrain-starter-sites' ) } onClick={ () => setOpen( false ) } /></header>
				{ ! ai.ready ? <div className="mantrio-assist__talk"><Notice action={ boot.can.manage && <Button small href="#/settings/ai">{ __( 'Set up a provider', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'Here you change the whole website by saying what you want: texts, pages, colours, the order. For that the AI needs your account at a provider first. Everything else in the studio works without it.', 'mantrabrain-starter-sites' ) }</Notice></div>
					: <div className="mantrio-assist__talk" ref={ end } aria-live="polite">
						{ ! rounds.length && <>
							<p className="mantrio-muted">{ sprintf( /* translators: %s: name of an AI provider */ __( 'It works on the page in front of you, and one click takes it back. Your texts go to %s.', 'mantrabrain-starter-sites' ), ai.label ) }</p>
							<div className="mantrio-row">{ ideas.map( ( [ kind, text ] ) => <Button key={ text } small icon={ kind ? 'search' : undefined } onClick={ () => begin( text, kind ) }>{ text }</Button> ) }</div>
						</> }
						{ rounds.map( ( r ) => (
							<section key={ r.id }>
								<p className="mantrio-assist__wish">{ r.wish }</p>
								{ r.busy && <p className="mantrio-assist__wait"><Spinner size={ 15 } />{ __( 'Reading your website', 'mantrabrain-starter-sites' ) }</p> }
								{ r.say && <p>{ r.say }</p> }
								{ r.steps?.length > 0 && <ol>{ r.steps.map( ( s, i ) => (
									<li key={ i } className={ 'is-' + ( s.state || 'open' ) }>
										{ s.state === 'busy' ? <Spinner size={ 15 } /> : <Icon size={ 15 } name={ { done: 'check', failed: 'triangle-alert', undone: 'undo-2' }[ s.state ] || 'arrow-right' } /> }
										<span>{ s.spot && s.state === 'done' ? <button type="button" onClick={ () => show( s.spot.page, s.spot.id ) }>{ s.label }</button> : s.label }{ s.of > 1 && s.state === 'busy' && <small> { s.done }/{ s.of }</small> }{ s.error && <em>{ s.error }</em> }</span>
										{ ! busy && ( ! s.state || [ 'failed', 'stopped', 'undone' ].includes( s.state ) ) && <Button small onClick={ () => again( r.id, [ i ] ) }>{ s.state === 'failed' ? __( 'Try again', 'mantrabrain-starter-sites' ) : __( 'Do it', 'mantrabrain-starter-sites' ) }</Button> }
									</li>
								) ) }</ol> }
								{ r.lost > 0 && <p className="mantrio-muted">{ __( 'A step that made no sense here was left out.', 'mantrabrain-starter-sites' ) }</p> }
								{ r.error && <Notice kind="error">{ r.error }</Notice> }
								{ r.after && r.after === now.current.doc && ! busy && r.changed && <Button small icon="undo-2" onClick={ () => back( r ) }>{ __( 'Take it back', 'mantrabrain-starter-sites' ) }</Button> }
							</section>
						) ) }
					</div> }
			</div> }
			<form onSubmit={ ( e ) => {
				e.preventDefault();
				! busy && wish.trim() && begin( wish.trim() );
			} }>
				<Icon name="sparkles" />
				<input ref={ input } type="text" value={ wish } maxLength={ 2000 } readOnly={ ! ai.ready } onFocus={ () => setOpen( true ) } onChange={ ( e ) => setWish( e.target.value ) } aria-label={ __( 'Say what should change', 'mantrabrain-starter-sites' ) } placeholder={ open && where ? sprintf( /* translators: %s: name of a section or page */ __( 'About "%s" or the whole website', 'mantrabrain-starter-sites' ), where ) : open ? __( 'Say what should change', 'mantrabrain-starter-sites' ) : __( 'Change with AI', 'mantrabrain-starter-sites' ) } />
				{ busy ? <Button small onClick={ () => stop.current.abort() }>{ __( 'Stop', 'mantrabrain-starter-sites' ) }</Button> : <Button small kind="primary" type="submit" icon="arrow-up" label={ __( 'Go', 'mantrabrain-starter-sites' ) } disabled={ ! wish.trim() || ! ai.ready } /> }
			</form>
		</div>
	);
};
