/* A website as a file: save it here, open it on another site. */
import { useState, useEffect, useRef } from '@wordpress/element';
import { __, _n, sprintf, boot, api, refresh, go, useLatest } from './core.js';
import { Button, Dialog, Icon, Notice, Spinner, Toggle, cx } from './ui.jsx';

const Lines = ( { icon, title, lines } ) => lines.length > 0 && <li><Icon name={ icon } /><div><strong>{ title }</strong>{ lines.map( ( line, i ) => <p key={ i }>{ line }</p> ) }</div></li>;

/* What is in a file, in one or two lines. */
const inside = ( { pages, photos, size, lists } ) => [
	[
		sprintf( /* translators: %d: number */ _n( '%d page', '%d pages', pages, 'mantrabrain-starter-sites' ), pages ),
		photos > 0 && sprintf( /* translators: 1: number, 2: size, for example 4 MB */ _n( '%1$d photo (%2$s)', '%1$d photos (%2$s)', photos, 'mantrabrain-starter-sites' ), photos, size ),
	].filter( Boolean ).join( ', ' ),
	lists.length > 0 && sprintf( /* translators: %s: names of lists, for example Properties */ __( 'Lists without their entries: %s', 'mantrabrain-starter-sites' ), lists.join( ', ' ) ),
].filter( Boolean );

export const SaveFileDialog = ( { id, title, save, onClose } ) => {
	const [ look, setLook ] = useState( null );
	const [ fonts, setFonts ] = useState( false );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ done, setDone ] = useState( null );
	useEffect( () => {
		( async () => {
			try {
				// In the studio: what was changed a moment ago has to be in the file, too.
				if ( save && ! await save() ) {
					throw new Error( __( 'Your last changes could not be saved, so they would be missing in the file. Try again in a moment.', 'mantrabrain-starter-sites' ) );
				}
				setLook( await api( 'GET', `/sites/${ id }/file` ) );
			} catch ( e ) {
				setError( e.message );
			}
		} )();
	}, [] );
	const make = async () => {
		setBusy( true );
		setError( '' );
		try {
			const file = await api( 'POST', `/sites/${ id }/file`, { fonts } );
			setDone( file );
			window.location.assign( file.url );
		} catch ( e ) {
			setError( e.message );
		}
		setBusy( false );
	};
	return (
		<Dialog title={ sprintf( /* translators: %s: name of a website */ __( 'Save "%s" as a file', 'mantrabrain-starter-sites' ), title ) } className="is-choice" onClose={ onClose } footer={ done
			? <Button kind="primary" onClick={ onClose }>{ __( 'Done', 'mantrabrain-starter-sites' ) }</Button>
			: <><Button onClick={ onClose }>{ __( 'Cancel', 'mantrabrain-starter-sites' ) }</Button><Button kind="primary" icon="download" busy={ busy } disabled={ ! look } onClick={ make }>{ __( 'Save the file', 'mantrabrain-starter-sites' ) }</Button></> }>
			{ done ? <>
				<Notice kind="success">{ sprintf( /* translators: 1: name of a file, 2: its size */ __( 'The file %1$s (%2$s) is with your downloads.', 'mantrabrain-starter-sites' ), done.name, done.size ) }</Notice>
				<p>{ __( 'On the other site, install Mantrio, go to My websites and choose "Open a file".', 'mantrabrain-starter-sites' ) }</p>
			</> : <>
				<p>{ __( 'You get one ZIP file. Keep it as a copy, or open it on another WordPress site that has Mantrio.', 'mantrabrain-starter-sites' ) }</p>
				{ ! look && ! error && <p><Spinner /> { __( 'Looking at what is in it', 'mantrabrain-starter-sites' ) }</p> }
				{ look && <ul className="mantrio-will">
					<Lines icon="package" title={ __( 'Comes along', 'mantrabrain-starter-sites' ) } lines={ [ ...inside( look ), __( 'Header, footer, menu, design, facts and announcement', 'mantrabrain-starter-sites' ) ] } />
					<Lines icon="shield-check" title={ __( 'Stays here', 'mantrabrain-starter-sites' ) } lines={ look.left } />
				</ul> }
				{ look?.fonts.length > 0 && <Toggle label={ sprintf( /* translators: %s: names of fonts */ __( 'Take the files of your own fonts along: %s', 'mantrabrain-starter-sites' ), look.fonts.join( ', ' ) ) } help={ __( 'Only if their licence allows it. Without them you upload the fonts again on the other site.', 'mantrabrain-starter-sites' ) } checked={ fonts } onChange={ setFonts } /> }
			</> }
			{ error && <Notice kind="error">{ error }</Notice> }
		</Dialog>
	);
};

const wait = ( ms ) => new Promise( ( done ) => setTimeout( done, ms ) );

/* From the file to the new website. Closed before the end, nothing of it stays. */
const OpenFileDialog = ( { file, onClose } ) => {
	const [ stage, setStage ] = useState( 'send' );
	const [ part, setPart ] = useState( 0 );
	const [ look, setLook ] = useState( null );
	const [ css, setCss ] = useState( false );
	const [ result, setResult ] = useState( null );
	const [ error, setError ] = useState( '' );
	const key = useRef( '' );
	const off = useRef( false );
	const forget = () => {
		off.current = true;
		if ( key.current ) {
			// A step may still be running. What cannot be cleared away now goes within a day.
			const gone = async ( again ) => api( 'DELETE', '/file/' + key.current ).catch( ( e ) => again > 0 && ( e.code === 'busy' || e.lost ) && wait( 3000 ).then( () => gone( again - 1 ) ) );
			gone( 5 );
		}
	};
	const send = async () => {
		let piece = boot.can.piece;
		let from = 0;
		let tries = 0;
		while ( ! off.current ) {
			const body = new FormData();
			body.append( 'file', file.slice( from, from + piece ), 'piece' );
			Object.entries( { key: key.current, from, size: file.size } ).forEach( ( [ name, value ] ) => body.append( name, value ) );
			try {
				const answer = await api( 'POST', '/file', undefined, { body } );
				key.current = answer.key;
				from = answer.got;
				tries = 0;
				if ( off.current ) {
					return forget();
				}
				setPart( from / file.size );
				if ( answer.look ) {
					setLook( answer.look );
					setCss( answer.look.css === 'plain' );
					setStage( 'look' );
					return;
				}
			} catch ( e ) {
				// Some servers take less at once than they say.
				const smaller = ( e.code === 'no_file' || e.lost || e.data.status === 413 ) && piece > 131072;
				if ( ++tries > 6 || ! ( smaller || e.lost || e.code === 'busy' ) ) {
					throw e;
				}
				piece = smaller ? Math.ceil( piece / 2 ) : piece;
				await wait( 700 * tries );
			}
		}
	};
	const work = async () => {
		setStage( 'work' );
		setPart( 0 );
		let tries = 0;
		while ( ! off.current ) {
			try {
				const answer = await api( 'POST', '/file/' + key.current, { css } );
				tries = 0;
				if ( answer.done ) {
					key.current = '';
					setResult( answer );
					setStage( 'done' );
					// The list behind the dialog. The website is there also without it.
					refresh().catch( () => {} );
					return;
				}
				setPart( answer.of ? answer.at / answer.of : 1 );
			} catch ( e ) {
				if ( ++tries > 6 || ! ( e.lost || e.code === 'busy' ) ) {
					throw e;
				}
				await wait( 1500 * tries );
			}
		}
	};
	const run = ( fn ) => fn().catch( ( e ) => ! off.current && setError( e.message ) );
	useEffect( () => {
		run( send );
		return forget;
	}, [] );

	const isMoving = ( stage === 'send' || stage === 'work' ) && ! error;
	const open = () => {
		onClose();
		go( 'studio/' + result.site.id );
	};
	const titles = look ? look.pages.filter( Boolean ) : [];
	const title = {
		send: __( 'Open a file', 'mantrabrain-starter-sites' ),
		look: look?.title || __( 'Open a file', 'mantrabrain-starter-sites' ),
		work: __( 'Making your website', 'mantrabrain-starter-sites' ),
		done: __( 'Your website is in the studio', 'mantrabrain-starter-sites' ),
	}[ stage ];
	const from = look && ( look.home && look.made ? sprintf( /* translators: 1: address of a website, 2: a date */ __( 'Saved on %1$s, %2$s.', 'mantrabrain-starter-sites' ), look.home, new Date( look.made * 1000 ).toLocaleDateString( document.documentElement.lang || undefined, { dateStyle: 'long' } ) ) : '' );
	return (
		<Dialog title={ title } className="is-choice" locked={ isMoving } onClose={ onClose } footer={ stage === 'done'
			? <><Button onClick={ onClose }>{ __( 'Close', 'mantrabrain-starter-sites' ) }</Button><Button kind="primary" onClick={ open }>{ __( 'Open in the studio', 'mantrabrain-starter-sites' ) }</Button></>
			: <>
				<Button onClick={ onClose }>{ stage === 'send' && error ? __( 'Close', 'mantrabrain-starter-sites' ) : __( 'Cancel', 'mantrabrain-starter-sites' ) }</Button>
				{ stage === 'look' && <Button kind="primary" onClick={ () => run( work ) }>{ __( 'Make a new website from it', 'mantrabrain-starter-sites' ) }</Button> }
				{ stage === 'work' && error && <Button kind="primary" onClick={ () => {
					setError( '' );
					run( work );
				} }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button> }
			</> }>
			{ isMoving && <div className="mantrio-importing">
				<p>{ stage === 'send' ? sprintf( /* translators: %s: name of a file */ __( 'Bringing %s here', 'mantrabrain-starter-sites' ), file.name ) : __( 'Bringing in the photos, then the pages. You can stop at any time.', 'mantrabrain-starter-sites' ) }</p>
				<progress max="1" value={ part } aria-label={ title } />
			</div> }
			{ stage === 'look' && <>
				<p>{ from } { __( 'It becomes a new website in the studio. Your other websites and your live site stay as they are.', 'mantrabrain-starter-sites' ) }</p>
				<ul className="mantrio-will">
					<Lines icon="package" title={ __( 'In the file', 'mantrabrain-starter-sites' ) } lines={ [ ...inside( { ...look, pages: look.pages.length } ), look.fonts.length > 0 && sprintf( /* translators: %s: names of fonts */ __( 'Own fonts: %s', 'mantrabrain-starter-sites' ), look.fonts.join( ', ' ) ) ].filter( Boolean ) } />
					<Lines icon="file-text" title={ __( 'Pages', 'mantrabrain-starter-sites' ) } lines={ titles.length ? [ titles.slice( 0, 12 ).join( ', ' ) + ( titles.length > 12 ? ' ' + sprintf( /* translators: %d: number */ __( 'and %d more', 'mantrabrain-starter-sites' ), titles.length - 12 ) : '' ) ] : [] } />
				</ul>
				{ look.notes.map( ( note, i ) => <Notice key={ i } kind="warning">{ note }</Notice> ) }
				{ look.css && <Toggle label={ __( 'Take its own CSS rules along', 'mantrabrain-starter-sites' ) } help={ look.css === 'web' ? __( 'They can load something from other servers. Take them only if you know who made the file.', 'mantrabrain-starter-sites' ) : __( 'Somebody has written rules for the look by hand. Without them, some things may look different.', 'mantrabrain-starter-sites' ) } checked={ css } onChange={ setCss } /> }
			</> }
			{ stage === 'done' && <>
				<Notice kind="success">{ sprintf( /* translators: 1: name of a website, 2: number */ _n( '"%1$s" is ready, with %2$d page. Visitors see nothing of it before you launch it.', '"%1$s" is ready, with %2$d pages. Visitors see nothing of it before you launch it.', result.site.pages, 'mantrabrain-starter-sites' ), result.site.title, result.site.pages ) }</Notice>
				{ result.notes.length > 0 && <ul className="mantrio-will"><Lines icon="info" title={ __( 'Look at this once', 'mantrabrain-starter-sites' ) } lines={ result.notes } /></ul> }
			</> }
			{ error && <Notice kind="error">{ error }</Notice> }
		</Dialog>
	);
};

const hasFile = ( e ) => [ ...( e.dataTransfer?.types || [] ) ].includes( 'Files' );

/* A button, or a strip below the ways to start. The file can also be dropped anywhere on the screen. */
export const OpenFile = ( { strip } ) => {
	const [ file, setFile ] = useState( null );
	const [ over, setOver ] = useState( false );
	const input = useRef();
	const may = useLatest( ! file );
	useEffect( () => {
		if ( ! boot.can.upload ) {
			return;
		}
		// Without this, the browser would leave the page and show the file.
		const drag = ( e ) => {
			if ( hasFile( e ) ) {
				e.preventDefault();
				setOver( may.current && ! document.querySelector( 'dialog[open]' ) );
			}
		};
		const leave = ( e ) => ! e.relatedTarget && setOver( false );
		const drop = ( e ) => {
			if ( hasFile( e ) ) {
				e.preventDefault();
				setOver( false );
				may.current && ! document.querySelector( 'dialog[open]' ) && e.dataTransfer.files[ 0 ] && setFile( e.dataTransfer.files[ 0 ] );
			}
		};
		const all = { dragenter: drag, dragover: drag, dragleave: leave, drop };
		Object.entries( all ).forEach( ( [ name, fn ] ) => window.addEventListener( name, fn ) );
		return () => Object.entries( all ).forEach( ( [ name, fn ] ) => window.removeEventListener( name, fn ) );
	}, [] );
	if ( ! boot.can.upload ) {
		return null;
	}
	return <>
		{ strip ? <button type="button" className={ cx( 'mantrio-openfile', over && 'is-over' ) } onClick={ () => input.current.click() }>
			<Icon name="upload" size={ 20 } />
			<span><strong>{ __( 'Open a website from a file', 'mantrabrain-starter-sites' ) }</strong>{ ' ' }{ __( 'You saved one with Mantrio on another site? Choose the ZIP file, or drop it here.', 'mantrabrain-starter-sites' ) }</span>
		</button> : <Button icon="upload" onClick={ () => input.current.click() }>{ __( 'Open a file', 'mantrabrain-starter-sites' ) }</Button> }
		<input ref={ input } type="file" accept=".zip,application/zip" hidden aria-label={ __( 'Open a website from a file', 'mantrabrain-starter-sites' ) } onChange={ ( e ) => {
			e.target.files[ 0 ] && setFile( e.target.files[ 0 ] );
			e.target.value = '';
		} } />
		{ over && ! strip && <div className="mantrio-dropover"><p><Icon name="upload" size={ 22 } />{ __( 'Drop the file to open the website in it', 'mantrabrain-starter-sites' ) }</p></div> }
		{ file && <OpenFileDialog file={ file } onClose={ () => setFile( null ) } /> }
	</>;
};
