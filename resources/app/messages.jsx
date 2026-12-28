/* Messages: what people have sent through the forms. */
import { useState, useEffect, useRef } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf, boot, api, update, store, go, ago, useLatest } from './core.js';
import { Button, Icon, Badge, Empty, Confirm, Menu, Notice, Spinner, Select, Choice, toast, cx } from './ui.jsx';
import { AskCustomer, GoneReviews, ReviewBox, Stars, TakeOut } from './reviews.jsx';

/* The number in the menu of WordPress, too. */
const setUnread = ( unread ) => {
	update( { unread } );
	const link = document.querySelector( '#adminmenu a[href$="#/messages"] .awaiting-mod' );
	if ( link ) {
		// WordPress gives the badge a display of its own, which is stronger than "hidden".
		link.style.display = unread ? '' : 'none';
		link.firstElementChild.textContent = unread;
	}
};

const nobody = __( 'No name', 'mantrabrain-starter-sites' );

/* Web addresses in an answer can be opened, but nothing is fetched by itself. */
const Words = ( { text } ) => text.split( /(https?:\/\/[^\s<>"]+)/ ).map( ( part, i ) => ( i % 2 ? <a key={ i } href={ part } target="_blank" rel="noreferrer noopener nofollow">{ part }</a> : part ) );

const Answer = ( { answer: { label, kind, value, url, size } } ) => <div>
	<dt>{ label }</dt>
	<dd>{ ! value ? <span className="mantrio-muted">{ __( 'No answer', 'mantrabrain-starter-sites' ) }</span>
		: url ? <a className="mantrio-file" href={ url }><Icon name="download" size={ 16 } /><span>{ value }</span><small>{ size }</small></a>
			: kind === 'rating' ? <Stars text={ value } />
				: kind === 'mail' ? <a href={ 'mailto:' + value }><bdi dir="ltr">{ value }</bdi></a>
				: kind === 'tel' ? <a href={ 'tel:' + value.replace( /[^\d+]/g, '' ) }><bdi dir="ltr">{ value }</bdi></a>
					: <Words text={ value } /> }</dd>
</div>;

const One = ( { id, act, onGone } ) => {
	const [ m, setM ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ leave, setLeave ] = useState( '' );
	const head = useRef();
	const load = () => {
		setError( '' );
		api( 'GET', '/messages/' + id ).then( ( d ) => {
			setM( d.message );
			setUnread( d.unread );
			act( 'seen', id );
			// Where people read on the phone the list is gone now.
			head.current?.focus( { preventScroll: true } );
		} ).catch( ( e ) => ( e.code === 'no_message' ? onGone( e.message ) : setError( e.message ) ) );
	};
	useEffect( load, [ id ] );
	if ( error ) {
		return <Notice kind="error" action={ <Button small onClick={ load }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button> }>{ error }</Notice>;
	}
	if ( ! m ) {
		return <Spinner size={ 24 } />;
	}
	/* The server can say that it has sent a mail, and not that it has arrived. */
	const again = async () => {
		try {
			await api( 'POST', '/messages', { do: 'mail', ids: [ id ] } );
			toast( __( 'The server has sent the mail.', 'mantrabrain-starter-sites' ) );
			load();
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
		}
	};
	/* A review that stands somewhere does not go with its message. The owner decides about it in the same step. */
	const remove = ( what ) => ( m.review?.can && m.review.drafts.length + m.review.live.length ? setLeave( what ) : act( what, id ) );
	const answer = `mailto:${ m.email }?subject=${ encodeURIComponent( sprintf( /* translators: %s: name of a form */ __( 'Re: %s', 'mantrabrain-starter-sites' ), m.form || __( 'your message', 'mantrabrain-starter-sites' ) ) ) }`;
	return <>
		<header>
			<div>
				<h2 ref={ head } tabIndex="-1">{ m.name || m.email || nobody }</h2>
				<p>{ m.form && <Badge>{ m.form }</Badge> } <span>{ m.date }</span>{ m.page && <> <a href={ m.page.url } target="_blank" rel="noreferrer">{ m.page.title }</a></> }</p>
			</div>
			<div className="mantrio-row">
				{ m.state === '' && m.email && <Button kind="primary" small icon="mail" href={ answer }>{ __( 'Answer', 'mantrabrain-starter-sites' ) }</Button> }
				{ m.state === '' && <Button small icon="trash-2" onClick={ () => remove( 'trash' ) }>{ __( 'Delete', 'mantrabrain-starter-sites' ) }</Button> }
				{ m.state !== '' && <Button small icon="rotate-ccw" onClick={ () => act( 'restore', id ) }>{ m.state === 'spam' ? __( 'Not spam', 'mantrabrain-starter-sites' ) : __( 'Bring back', 'mantrabrain-starter-sites' ) }</Button> }
				{ m.state !== '' && <Button small icon="trash-2" onClick={ () => remove( 'delete' ) }>{ __( 'Delete for good', 'mantrabrain-starter-sites' ) }</Button> }
				{ m.state === '' && <Menu label={ __( 'More', 'mantrabrain-starter-sites' ) } items={ [
					{ icon: 'mail', label: __( 'Mark as not read', 'mantrabrain-starter-sites' ), run: () => act( 'unread', id ) },
					{ icon: 'rotate-ccw', label: __( 'Send the mail about it again', 'mantrabrain-starter-sites' ), run: again },
					{ icon: 'ban', label: __( 'This is spam', 'mantrabrain-starter-sites' ), run: () => act( 'spam', id ) },
				] } /> }
			</div>
		</header>
		{ ! m.mailed && <Notice kind="warning" action={ m.state === '' && <Button small icon="mail" onClick={ again }>{ __( 'Send it again', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'The email about this message could not be sent. The site cannot send mail at the moment; your host or a mail plugin can help.', 'mantrabrain-starter-sites' ) }</Notice> }
		{ m.notes?.length > 0 && <p className="mantrio-row">{ m.notes.map( ( n ) => <Badge key={ n.text } kind={ n.kind }>{ n.text }</Badge> ) }</p> }
		{ m.news === 'yes' && <p><Badge kind="good">{ __( 'Sent to your newsletter', 'mantrabrain-starter-sites' ) }</Badge></p> }
		{ m.news && m.news !== 'yes' && <Notice kind="warning">{ sprintf( /* translators: %s: what went wrong */ __( 'The address is not in your newsletter yet: %s', 'mantrabrain-starter-sites' ), m.news ) }</Notice> }
		{ m.hook && m.hook !== 'yes' && <Notice kind="warning">{ sprintf( /* translators: %s: what went wrong */ __( 'This message has not reached your other service yet: %s', 'mantrabrain-starter-sites' ), m.hook ) }</Notice> }
		<dl>{ m.answers.map( ( a, i ) => <Answer key={ i } answer={ a } /> ) }</dl>
		{ m.review && <ReviewBox message={ m } onChange={ () => {
			load();
			act( 'changed', id );
		} } /> }
		{ leave && <TakeOut review={ m.review } no={ leave === 'delete' } optional title={ leave === 'delete' ? __( 'Delete this message for good?', 'mantrabrain-starter-sites' ) : __( 'Delete this message?', 'mantrabrain-starter-sites' ) } lead={ leave === 'delete' ? __( 'This cannot be undone. Its review stands on your website.', 'mantrabrain-starter-sites' ) : __( 'Its review stands on your website.', 'mantrabrain-starter-sites' ) } yes={ __( 'Delete', 'mantrabrain-starter-sites' ) } onClose={ () => setLeave( '' ) } onDone={ () => act( leave, id, true ) } /> }
		{ applyFilters( 'mantrio.message', [] ).map( ( More, i ) => <More key={ i } message={ m } reload={ load } /> ) }
	</>;
};

export const Messages = ( { args } ) => {
	const open = Number( args[ 0 ] ) || 0;
	const [ filter, setFilter ] = useState( { find: '', form: '', state: '' } );
	const [ words, setWords ] = useState( '' );
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const [ ask, setAsk ] = useState( null );
	const [ asking, setAsking ] = useState( false );
	const run = useRef( 0 );
	const now = useLatest( { filter, data, open } );

	/* A page of the list; the next one is put behind what is there. */
	const load = async ( page = 1, quiet ) => {
		const mine = ++run.current;
		! quiet && setBusy( true );
		try {
			const d = await api( 'GET', '/messages?' + new URLSearchParams( { ...now.current.filter, page } ) );
			if ( mine === run.current ) {
				setData( ( old ) => ( { ...d, page, items: page > 1 && old ? [ ...old.items, ...d.items.filter( ( x ) => ! old.items.some( ( y ) => y.id === x.id ) ) ] : d.items } ) );
				setUnread( d.unread );
				setError( '' );
			}
		} catch ( e ) {
			mine === run.current && setError( e.message );
		}
		mine === run.current && setBusy( false );
	};
	useEffect( () => {
		load();
	}, [ filter ] );
	useEffect( () => {
		const wait = setTimeout( () => words !== filter.find && setFilter( ( f ) => ( { ...f, find: words } ) ), 300 );
		return () => clearTimeout( wait );
	}, [ words ] );
	useEffect( () => {
		// New ones come in while the screen is open.
		const on = () => document.visibilityState === 'visible' && ( now.current.data?.page || 1 ) < 2 && load( 1, true );
		document.addEventListener( 'visibilitychange', on );
		const every = setInterval( on, 60000 );
		return () => {
			document.removeEventListener( 'visibilitychange', on );
			clearInterval( every );
		};
	}, [] );

	const send = async ( what, ids = [], more = {} ) => {
		try {
			const d = await api( 'POST', '/messages', { do: what, ids, ...more } );
			setUnread( d.unread );
			setData( ( old ) => ( { ...old, ...d } ) );
			return true;
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
			return false;
		}
	};

	const act = async ( what, id, sure ) => {
		const items = now.current.data?.items || [];
		if ( what === 'seen' ) {
			setData( ( old ) => old && { ...old, unread: store.unread, items: old.items.map( ( x ) => ( x.id === id ? { ...x, unread: false } : x ) ) } );
			return;
		}
		if ( what === 'changed' ) {
			load( 1, true );
			return;
		}
		if ( what === 'delete' && ! sure && ask === null ) {
			setAsk( { id } );
			return;
		}
		if ( ! await send( what, [ id ] ) ) {
			return;
		}
		if ( what === 'unread' ) {
			setData( ( old ) => ( { ...old, items: old.items.map( ( x ) => ( x.id === id ? { ...x, unread: true } : x ) ) } ) );
			go( 'messages' );
			return;
		}
		// Go on with the next one, as in a mail program.
		const at = items.findIndex( ( x ) => x.id === id );
		const next = at > -1 && window.innerWidth > 960 ? items[ at + 1 ] || items[ at - 1 ] : null;
		setData( ( old ) => ( { ...old, items: old.items.filter( ( x ) => x.id !== id ), total: old.total - 1 } ) );
		go( next ? 'messages/' + next.id : 'messages' );
		load( 1, true );
		const text = { trash: __( 'Message deleted.', 'mantrabrain-starter-sites' ), spam: __( 'Moved to spam.', 'mantrabrain-starter-sites' ), restore: __( 'Moved to your messages.', 'mantrabrain-starter-sites' ), delete: __( 'Deleted for good.', 'mantrabrain-starter-sites' ) }[ what ];
		toast( text, [ 'trash', 'spam' ].includes( what ) ? { action: { label: __( 'Undo', 'mantrabrain-starter-sites' ), run: async () => {
			await send( 'restore', [ id ] );
			await load( 1, true );
			go( 'messages/' + id );
		} } } : {} );
	};

	const csv = boot.messages.csv + '&' + new URLSearchParams( filter );
	const none = data && ! data.all && ! data.spam && ! data.trash;
	const set = ( part ) => {
		setFilter( { ...filter, ...part } );
		open && go( 'messages' );
	};
	const count = ( name, n ) => ( n ? `${ name } ${ n }` : name );

	return (
		<div className="mantrio-page">
			<div className="mantrio-page__head">
				<div>
					<h1>{ __( 'Messages', 'mantrabrain-starter-sites' ) }</h1>
					<p>{ sprintf( /* translators: %s: email address */ __( 'Everything people send through your forms. Each one also goes by email to %s, or to the address set in the form.', 'mantrabrain-starter-sites' ), store.settings.form_email || boot.messages.mail ) }</p>
				</div>
				{ data && <div className="mantrio-row">
					{ boot.can.reviews && <Button icon="star" onClick={ () => setAsking( true ) }>{ __( 'Ask a customer', 'mantrabrain-starter-sites' ) }</Button> }
					{ ! none && <>
					<Button icon="download" href={ csv }>{ __( 'Download as a table', 'mantrabrain-starter-sites' ) }</Button>
					<Menu label={ __( 'More', 'mantrabrain-starter-sites' ) } items={ [
						data.unread > 0 && { icon: 'mail-open', label: __( 'Mark all as read', 'mantrabrain-starter-sites' ), run: async () => ( await send( 'readall' ) ) && load( 1, true ) },
						boot.can.manage && { icon: 'clock', label: __( 'How long messages are kept', 'mantrabrain-starter-sites' ), href: '#/settings' },
					].filter( Boolean ) } />
					</> }
				</div> }
			</div>
			{ asking && <AskCustomer onClose={ () => setAsking( false ) } /> }
			{ data?.gone?.length > 0 && <GoneReviews list={ data.gone } onChange={ () => load( 1, true ) } /> }
			{ error && <Notice kind="error" action={ <Button small onClick={ () => load() }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button> }>{ error }</Notice> }
			{ ! data && ! error && <Spinner size={ 26 } /> }
			{ none && <Empty icon="inbox" title={ __( 'No messages yet', 'mantrabrain-starter-sites' ) } action={ <Button kind="primary" href="#/websites">{ __( 'My websites', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'Put a form on a page: open a website, choose "Section" and then "Forms". What people write there arrives here and in your mailbox.', 'mantrabrain-starter-sites' ) }</Empty> }
			{ data && ! none && <>
				<div className="mantrio-inbox__filter">
					<div className="mantrio-search"><Icon name="search" /><input type="search" value={ words } onChange={ ( e ) => setWords( e.target.value ) } placeholder={ __( 'Name, email or words', 'mantrabrain-starter-sites' ) } aria-label={ __( 'Search messages', 'mantrabrain-starter-sites' ) } /></div>
					{ ( data.forms.length > 1 || filter.form ) && <Select label={ __( 'Form', 'mantrabrain-starter-sites' ) } value={ filter.form } onChange={ ( form ) => set( { form } ) } options={ [ [ '', __( 'All forms', 'mantrabrain-starter-sites' ) ], ...data.forms.map( ( f ) => [ f.id, `${ f.name } (${ f.count })` ] ) ] } /> }
					<Choice label={ __( 'Show', 'mantrabrain-starter-sites' ) } hideLabel value={ filter.state } onChange={ ( state ) => set( { state } ) } options={ [ [ '', __( 'All', 'mantrabrain-starter-sites' ) ], [ 'unread', count( __( 'Not read', 'mantrabrain-starter-sites' ), data.unread ) ], ...( data.shows || [] ), [ 'spam', count( __( 'Spam', 'mantrabrain-starter-sites' ), data.spam ) ], [ 'trash', count( __( 'Deleted', 'mantrabrain-starter-sites' ), data.trash ) ] ] } />
				</div>
				{ [ 'spam', 'trash' ].includes( filter.state ) && data.items.length > 0 && <Notice action={ <Button small onClick={ () => setAsk( { all: filter.state } ) }>{ __( 'Delete all now', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'What is here is deleted for good after 30 days.', 'mantrabrain-starter-sites' ) }</Notice> }
				<div className={ cx( 'mantrio-inbox', open > 0 ? 'is-open' : ! data.items.length && 'is-none' ) }>
					<div className="mantrio-inbox__list" aria-busy={ busy }>
						{ data.items.length ? <ul>{ data.items.map( ( m ) => (
							<li key={ m.id }><a href={ '#/messages/' + m.id } aria-current={ open === m.id ? 'true' : undefined } className={ m.unread ? 'is-new' : '' }>
								<strong>{ m.unread && <i title={ __( 'Not read yet', 'mantrabrain-starter-sites' ) }><span className="screen-reader-text">{ __( 'Not read yet', 'mantrabrain-starter-sites' ) }</span></i> }<span>{ m.name || m.email || nobody }</span></strong>
								<time dateTime={ new Date( m.time * 1000 ).toISOString() } title={ m.date }>{ ago( m.time ) }</time>
								<span>{ m.text || m.email }</span>
								{ ( ( data.forms.length > 1 && m.form ) || m.notes?.length > 0 ) && <small>{ [ data.forms.length > 1 && m.form, ...( m.notes || [] ).map( ( n ) => n.text ) ].filter( Boolean ).join( ' · ' ) }</small> }
							</a></li>
						) ) }</ul> : <p className="mantrio-muted">{ filter.find || filter.form ? __( 'Nothing found. Try fewer words, or all forms.', 'mantrabrain-starter-sites' ) : filter.state === 'unread' ? __( 'You have read everything.', 'mantrabrain-starter-sites' ) : __( 'Nothing here.', 'mantrabrain-starter-sites' ) }</p> }
						{ data.page < data.pages && <Button small busy={ busy } onClick={ () => load( data.page + 1 ) }>{ __( 'Show older ones', 'mantrabrain-starter-sites' ) }</Button> }
					</div>
					<article className="mantrio-inbox__one">
						{ open > 0 ? <>
							<Button className="mantrio-inbox__back" small kind="ghost" icon="arrow-left" href="#/messages">{ __( 'All messages', 'mantrabrain-starter-sites' ) }</Button>
							<One key={ open } id={ open } act={ act } onGone={ ( text ) => {
								toast( text );
								go( 'messages' );
							} } />
						</> : <div className="mantrio-inbox__none"><Icon name="mail-open" size={ 26 } /><p>{ __( 'Choose a message to read it.', 'mantrabrain-starter-sites' ) }</p></div> }
					</article>
				</div>
			</> }
			{ ask && <Confirm title={ ask.all ? __( 'Delete all of these?', 'mantrabrain-starter-sites' ) : __( 'Delete this message for good?', 'mantrabrain-starter-sites' ) } yes={ __( 'Delete', 'mantrabrain-starter-sites' ) } danger onClose={ () => setAsk( null ) } onYes={ async () => {
				if ( ask.all ) {
					await send( 'empty', [], { state: ask.all } );
					go( 'messages' );
					await load();
				} else {
					await act( 'delete', ask.id );
				}
			} }><p>{ __( 'This cannot be undone. Files that came with it are deleted, too.', 'mantrabrain-starter-sites' ) }</p></Confirm> }
		</div>
	);
};
