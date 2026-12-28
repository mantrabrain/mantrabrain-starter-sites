/* Show the website to others with a link, and read what they write about it. */
import { useState, useEffect, useCallback } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf, api, sectionBySlug, toPlain, titleOf } from './core.js';
import { Button, Icon, Notice, Spinner, Select, Toggle, Dialog, Menu, toast, cx } from './ui.jsx';

export const useShare = ( id ) => {
	const [ share, setShare ] = useState( null );
	const load = useCallback( () => api( 'GET', `/sites/${ id }/share` ).then( setShare ).catch( () => {} ), [ id ] );
	useEffect( () => {
		load();
		// Somebody may have written in the meantime.
		window.addEventListener( 'focus', load );
		return () => window.removeEventListener( 'focus', load );
	}, [ id ] );
	const act = async ( data ) => {
		try {
			setShare( await api( 'POST', `/sites/${ id }/share`, data ) );
			return true;
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
			return false;
		}
	};
	return { share, act, open: ( share?.notes || [] ).filter( ( n ) => ! n.done ) };
};

/* Somebody with the link has said that the website is fine. */
export const Answer = ( { share, act } ) => share?.answer && <Notice kind={ share.answer.changed ? 'info' : 'success' } action={ <Button small icon="x" label={ __( 'Remove this answer', 'mantrabrain-starter-sites' ) } onClick={ () => act( { do: 'forget' } ) } /> }>
	{ sprintf( /* translators: 1: name of a person, 2: date and time */ __( '%1$s said on %2$s: the website is fine like this.', 'mantrabrain-starter-sites' ), share.answer.name, share.answer.date ) }
	{ share.answer.changed && ' ' + __( 'It has changed since then.', 'mantrabrain-starter-sites' ) }
</Notice>;

export const ShareDialog = ( { id, share, act, save, onClose, notes } ) => {
	const [ busy, setBusy ] = useState( '' );
	const run = async ( data ) => {
		setBusy( data.do );
		// They see what is saved, so that comes first.
		await save();
		const ok = await act( data );
		setBusy( '' );
		return ok;
	};
	const copy = async ( e ) => {
		const field = e.currentTarget.closest( '.mantrio-copy' ).querySelector( 'input' );
		let done = false;
		try {
			await window.navigator.clipboard.writeText( share.url );
			done = true;
		} catch ( x ) {
			// Sites without https have no clipboard for scripts.
			field.select();
			done = document.execCommand( 'copy' );
		}
		toast( done ? __( 'The link is copied.', 'mantrabrain-starter-sites' ) : __( 'Copy the marked link with the keys.', 'mantrabrain-starter-sites' ) );
	};
	const days = <Select label={ __( 'It works for', 'mantrabrain-starter-sites' ) } value={ share?.days } onChange={ ( v ) => run( { do: 'days', days: Number( v ) } ) } options={ [ 7, 30, 90 ].map( ( d ) => [ d, sprintf( /* translators: %d: number */ __( '%d days', 'mantrabrain-starter-sites' ), d ) ] ) } />;
	return <Dialog title={ __( 'Show it to others', 'mantrabrain-starter-sites' ) } onClose={ onClose } footer={ share && ( share.on
		? <><Button busy={ busy === 'off' } onClick={ () => run( { do: 'off' } ) }>{ __( 'Switch the link off', 'mantrabrain-starter-sites' ) }</Button><Button kind="primary" icon="external-link" href={ share.url } target="_blank">{ __( 'See it as they do', 'mantrabrain-starter-sites' ) }</Button></>
		: <Button kind="primary" icon="link" busy={ busy === 'on' } onClick={ () => run( { do: 'on' } ) }>{ __( 'Make a link', 'mantrabrain-starter-sites' ) }</Button> ) }>
		{ ! share && <Spinner /> }
		{ share && ! share.on && <>
			<p>{ __( 'With a link your customer, partner or team sees the website before it is live, on any device and without an account. They can leave notes right on the page or say that it is fine, and you find it here.', 'mantrabrain-starter-sites' ) }</p>
			{ days }
			<p className="mantrio-muted">{ __( 'Whoever has the link can open it. Search engines are told to stay away. Nobody can change anything.', 'mantrabrain-starter-sites' ) }</p>
		</> }
		<Answer share={ share } act={ act } />
		{ share?.on && <>
			<div className="mantrio-copy"><input type="text" readOnly value={ share.url } aria-label={ __( 'Link', 'mantrabrain-starter-sites' ) } onFocus={ ( e ) => e.target.select() } /><Button icon="copy" onClick={ copy }>{ __( 'Copy', 'mantrabrain-starter-sites' ) }</Button></div>
			<p className="mantrio-muted">{ sprintf( /* translators: %s: date */ __( 'It works until %s and always shows what is saved in the studio. Everybody with the link can read the notes.', 'mantrabrain-starter-sites' ), share.until ) }</p>
			{ days }
			<Toggle label={ __( 'Send me a mail when there are notes or an answer', 'mantrabrain-starter-sites' ) } help={ __( 'For notes one an hour at most.', 'mantrabrain-starter-sites' ) } checked={ share.mail } onChange={ ( v ) => run( { do: 'mail', mail: v } ) } />
			<div className="mantrio-row">
				{ share.notes.length > 0 && <Button small icon="message-square" onClick={ notes }>{ sprintf( /* translators: %d: number */ __( 'Read the notes (%d)', 'mantrabrain-starter-sites' ), share.notes.length ) }</Button> }
				<Button small icon="refresh-cw" busy={ busy === 'renew' } onClick={ async () => ( await run( { do: 'renew' } ) ) && toast( __( 'There is a new link. The one before no longer works.', 'mantrabrain-starter-sites' ) ) }>{ __( 'Make a new link', 'mantrabrain-starter-sites' ) }</Button>
			</div>
		</> }
		{ share && applyFilters( 'mantrio.share', [] ).map( ( More, i ) => <More key={ i } site={ id } share={ share } /> ) }
	</Dialog>;
};

/* The notes, in the panel. */
export const Notes = ( { doc, share, act, show } ) => {
	const [ all, setAll ] = useState( false );
	const list = share?.notes || [];
	const done = list.filter( ( n ) => n.done ).length;
	const shown = list.filter( ( n ) => all || ! n.done );
	if ( ! list.length ) {
		return null;
	}
	return <section className="mantrio-notes" aria-label={ __( 'Notes from others', 'mantrabrain-starter-sites' ) }>
		<h3>{ __( 'Notes from others', 'mantrabrain-starter-sites' ) }</h3>
		{ ! shown.length && <p className="mantrio-muted">{ __( 'All notes are done.', 'mantrabrain-starter-sites' ) }</p> }
		<ul>{ shown.map( ( n ) => {
			const page = doc.pages.find( ( p ) => p.id === n.page );
			const item = page?.sections.find( ( s ) => s.id === n.section ) || ( [ 'header', 'footer' ].includes( n.section ) && ( doc.parts?.find( ( p ) => p.key === page?.[ n.section ] ) || doc[ n.section ] ) );
			const place = item ? titleOf( item ) : '';
			return <li key={ n.id } className={ cx( n.done && 'is-done' ) }>
				<header><strong>{ n.name || __( 'Somebody', 'mantrabrain-starter-sites' ) }</strong><small>{ n.ago }</small>
					<Menu label={ __( 'More for this note', 'mantrabrain-starter-sites' ) } items={ [
						n.done && { icon: 'rotate-ccw', label: __( 'Open it again', 'mantrabrain-starter-sites' ), run: () => act( { do: 'open', note: n.id } ) },
						{ icon: 'trash-2', label: __( 'Remove', 'mantrabrain-starter-sites' ), danger: true, run: () => act( { do: 'remove', note: n.id } ) },
					] } />
				</header>
				<p tabIndex={ n.text.length > 280 ? 0 : undefined }>{ n.text }</p>
				<footer>
					{ page ? <button type="button" className="mantrio-linkish" onClick={ () => show( page.id, item ? n.section : '' ) }>{ place ? `${ page.title } › ${ place }` : page.title }</button> : <span className="mantrio-muted">{ __( 'The page is gone', 'mantrabrain-starter-sites' ) }</span> }
					{ ! n.done && <Button small icon="check" onClick={ () => act( { do: 'done', note: n.id } ) }>{ __( 'Done', 'mantrabrain-starter-sites' ) }</Button> }
				</footer>
			</li>;
		} ) }</ul>
		{ done > 0 && <button type="button" className="mantrio-linkish" onClick={ () => setAll( ! all ) }>{ all ? __( 'Hide what is done', 'mantrabrain-starter-sites' ) : sprintf( /* translators: %d: number */ __( 'Show what is done (%d)', 'mantrabrain-starter-sites' ), done ) }</button> }
	</section>;
};
