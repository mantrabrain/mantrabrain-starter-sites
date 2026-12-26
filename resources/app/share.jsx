/* Show the website to others with a link, and read what they write about it. */
import { useState, useEffect, useCallback } from '@wordpress/element';
import { __, sprintf, api, sectionBySlug, toPlain } from './core.js';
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

export const ShareDialog = ( { share, act, save, onClose, notes } ) => {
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
		const field = e.currentTarget.closest( '.bk-copy' ).querySelector( 'input' );
		let done = false;
		try {
			await window.navigator.clipboard.writeText( share.url );
			done = true;
		} catch ( x ) {
			// Sites without https have no clipboard for scripts.
			field.select();
			done = document.execCommand( 'copy' );
		}
		toast( done ? __( 'The link is copied.', 'blocklify-ai' ) : __( 'Copy the marked link with the keys.', 'blocklify-ai' ) );
	};
	const days = <Select label={ __( 'It works for', 'blocklify-ai' ) } value={ share?.days } onChange={ ( v ) => run( { do: 'days', days: Number( v ) } ) } options={ [ 7, 30, 90 ].map( ( d ) => [ d, sprintf( /* translators: %d: number */ __( '%d days', 'blocklify-ai' ), d ) ] ) } />;
	return <Dialog title={ __( 'Show it to others', 'blocklify-ai' ) } onClose={ onClose } footer={ share && ( share.on
		? <><Button busy={ busy === 'off' } onClick={ () => run( { do: 'off' } ) }>{ __( 'Switch the link off', 'blocklify-ai' ) }</Button><Button kind="primary" icon="external-link" href={ share.url } target="_blank">{ __( 'See it as they do', 'blocklify-ai' ) }</Button></>
		: <Button kind="primary" icon="link" busy={ busy === 'on' } onClick={ () => run( { do: 'on' } ) }>{ __( 'Make a link', 'blocklify-ai' ) }</Button> ) }>
		{ ! share && <Spinner /> }
		{ share && ! share.on && <>
			<p>{ __( 'With a link your customer, partner or team sees the website before it is live, on any device and without an account. They can leave notes right on the page, and you find them here.', 'blocklify-ai' ) }</p>
			{ days }
			<p className="bk-muted">{ __( 'Whoever has the link can open it. Search engines are told to stay away. Nobody can change anything.', 'blocklify-ai' ) }</p>
		</> }
		{ share?.on && <>
			<div className="bk-copy"><input type="text" readOnly value={ share.url } aria-label={ __( 'Link', 'blocklify-ai' ) } onFocus={ ( e ) => e.target.select() } /><Button icon="copy" onClick={ copy }>{ __( 'Copy', 'blocklify-ai' ) }</Button></div>
			<p className="bk-muted">{ sprintf( /* translators: %s: date */ __( 'It works until %s and always shows what is saved in the studio. Everybody with the link can read the notes.', 'blocklify-ai' ), share.until ) }</p>
			{ days }
			<Toggle label={ __( 'Send me a mail when there are notes', 'blocklify-ai' ) } help={ __( 'One an hour at most.', 'blocklify-ai' ) } checked={ share.mail } onChange={ ( v ) => run( { do: 'mail', mail: v } ) } />
			<div className="bk-row">
				{ share.notes.length > 0 && <Button small icon="message-square" onClick={ notes }>{ sprintf( /* translators: %d: number */ __( 'Read the notes (%d)', 'blocklify-ai' ), share.notes.length ) }</Button> }
				<Button small icon="refresh-cw" busy={ busy === 'renew' } onClick={ async () => ( await run( { do: 'renew' } ) ) && toast( __( 'There is a new link. The one before no longer works.', 'blocklify-ai' ) ) }>{ __( 'Make a new link', 'blocklify-ai' ) }</Button>
			</div>
		</> }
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
	return <section className="bk-notes" aria-label={ __( 'Notes from others', 'blocklify-ai' ) }>
		<h3>{ __( 'Notes from others', 'blocklify-ai' ) }</h3>
		{ ! shown.length && <p className="bk-muted">{ __( 'All notes are done.', 'blocklify-ai' ) }</p> }
		<ul>{ shown.map( ( n ) => {
			const page = doc.pages.find( ( p ) => p.id === n.page );
			const item = page?.sections.find( ( s ) => s.id === n.section ) || ( [ 'header', 'footer' ].includes( n.section ) && ( doc.parts?.find( ( p ) => p.key === page?.[ n.section ] ) || doc[ n.section ] ) );
			const place = item ? toPlain( item.data.title || '' ).split( '\n' )[ 0 ] || sectionBySlug[ item.section ]?.title : '';
			return <li key={ n.id } className={ cx( n.done && 'is-done' ) }>
				<header><strong>{ n.name || __( 'Somebody', 'blocklify-ai' ) }</strong><small>{ n.ago }</small>
					<Menu label={ __( 'More for this note', 'blocklify-ai' ) } items={ [
						n.done && { icon: 'rotate-ccw', label: __( 'Open it again', 'blocklify-ai' ), run: () => act( { do: 'open', note: n.id } ) },
						{ icon: 'trash-2', label: __( 'Remove', 'blocklify-ai' ), danger: true, run: () => act( { do: 'remove', note: n.id } ) },
					] } />
				</header>
				<p tabIndex={ n.text.length > 280 ? 0 : undefined }>{ n.text }</p>
				<footer>
					{ page ? <button type="button" className="bk-linkish" onClick={ () => show( page.id, item ? n.section : '' ) }>{ place ? `${ page.title } › ${ place }` : page.title }</button> : <span className="bk-muted">{ __( 'The page is gone', 'blocklify-ai' ) }</span> }
					{ ! n.done && <Button small icon="check" onClick={ () => act( { do: 'done', note: n.id } ) }>{ __( 'Done', 'blocklify-ai' ) }</Button> }
				</footer>
			</li>;
		} ) }</ul>
		{ done > 0 && <button type="button" className="bk-linkish" onClick={ () => setAll( ! all ) }>{ all ? __( 'Hide what is done', 'blocklify-ai' ) : sprintf( /* translators: %d: number */ __( 'Show what is done (%d)', 'blocklify-ai' ), done ) }</button> }
	</section>;
};
