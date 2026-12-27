/* Progress of an import, a launch or an undo. The server works in short steps; this asks for one after the other. */
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf, api, update, useStore, store, go, refresh, boot } from './core.js';
import { Button, Icon, Notice, Spinner, Confirm, Dialog, toast } from './ui.jsx';
import { Counts, UndoDialog } from './screens.jsx';

let running = false;

/* Only one loop, no matter how many parts of the screen look at the job. */
export const drive = async () => {
	if ( running ) {
		return;
	}
	running = true;
	let misses = 0;
	let at = '';
	let since = Date.now();
	while ( store.job && store.job.status === 'running' ) {
		try {
			const data = await api( 'POST', '/job/advance' );
			const now = data.job && [ data.job.id, data.job.progress, data.job.done, data.job.steps.findIndex( ( x ) => x.state === 'running' ) ].join();
			if ( now !== at ) {
				at = now;
				since = Date.now();
			}
			// After a restart of the server the job is still locked for up to three minutes.
			update( data.job ? { ...data, job: { ...data.job, still: Date.now() - since > 20000 } } : data );
			misses = 0;
		} catch ( e ) {
			// A short break in the connection is no reason to give up; the server goes on where it was.
			if ( ++misses > 5 ) {
				update( { job: { ...store.job, lost: e.message } } );
				break;
			}
			await new Promise( ( r ) => setTimeout( r, 1500 * misses ) );
		}
	}
	running = false;
	if ( store.job && ! [ 'running' ].includes( store.job.status ) ) {
		refresh().catch( () => {} );
	}
};

export const startJob = async ( request ) => {
	update( await request );
	drive();
};

export const undoRecord = async ( record ) => {
	await startJob( api( 'POST', '/undo', { record } ) );
	go( 'job' );
};

const headline = ( job ) => {
	const isUndo = job.type === 'undo';
	if ( job.status === 'done' ) {
		return isUndo ? __( 'It is undone', 'blocklify-ai' ) : __( 'Your site is ready', 'blocklify-ai' );
	}
	if ( job.status === 'failed' ) {
		return __( 'It stopped on the way', 'blocklify-ai' );
	}
	if ( job.status === 'cancelled' ) {
		return __( 'Stopped', 'blocklify-ai' );
	}
	return isUndo ? sprintf( __( 'Taking back "%s"', 'blocklify-ai' ), job.title ) : sprintf( __( 'Setting up "%s"', 'blocklify-ai' ), job.title );
};

/* The launch in the studio: the title of the dialog says how far it is. */
export const JobDialog = ( { job, live, onClose } ) => <Dialog title={ job.status === 'done' ? live ? __( 'Your website is live', 'blocklify-ai' ) : __( 'Your drafts are ready', 'blocklify-ai' ) : headline( job ) } onClose={ onClose } locked={ ! [ 'done', 'cancelled' ].includes( job.status ) }><JobView job={ job } onDone={ onClose } /></Dialog>;

export const JobView = ( { job, onDone } ) => {
	const [ stop, setStop ] = useState( false );
	const [ undo, setUndo ] = useState( false );
	// A launch runs as an import, too; only the history knows the difference.
	const imported = ! onDone && ( store.history || [] ).some( ( i ) => i.id === job.record && i.type === 'import' );
	const mine = boot.can.import || ( store.history || [] ).some( ( i ) => i.id === job.record );
	const [ error, setError ] = useState( '' );
	useEffect( () => {
		drive();
	}, [ job.id ] );
	const resume = async () => {
		setError( '' );
		try {
			if ( job.lost ) {
				update( await api( 'GET', '/job' ) );
				drive();
			} else {
				await startJob( api( 'POST', '/job/resume' ) );
			}
		} catch ( e ) {
			setError( e.message );
		}
	};
	const isUndo = job.type === 'undo';
	const cancel = async () => {
		setError( '' );
		try {
			update( await api( 'POST', '/job/cancel' ) );
			refresh().catch( () => {} );
			toast( isUndo ? __( 'Stopped. Press Undo again to finish it.', 'blocklify-ai' ) : __( 'Stopped. What was made so far can be undone.', 'blocklify-ai' ) );
		} catch ( e ) {
			setError( e.message );
		}
	};
	const done = job.status === 'done';
	const current = job.steps.find( ( s ) => s.state === 'running' || s.state === 'failed' );
	return (
		<div className={ 'bk-job is-' + job.status }>
			<h1 className={ onDone ? 'screen-reader-text' : undefined } aria-live="polite">{ headline( job ) }</h1>

			{ ! done && job.status !== 'cancelled' && <>
				<div className="bk-bar" role="progressbar" aria-valuenow={ job.progress } aria-valuemin="0" aria-valuemax="100" aria-label={ current ? current.label : '' }><i style={ { width: job.progress + '%' } } /></div>
				<ol className="bk-steps">
					{ job.steps.map( ( s ) => (
						<li key={ s.name } className={ 'is-' + s.state }>
							{ s.state === 'done' ? <Icon name="check" /> : s.state === 'running' ? <Spinner /> : s.state === 'failed' ? <Icon name="triangle-alert" /> : <i /> }
							{ s.label }
							{ s.state === 'running' && job.total > 1 && <small>{ sprintf( /* translators: 1: number done, 2: number of all */ __( '%1$d of %2$d', 'blocklify-ai' ), Math.min( job.done, job.total ), job.total ) }</small> }
						</li>
					) ) }
				</ol>
			</> }

			{ job.status === 'running' && ! job.lost && <p className="bk-job__hint">{ ! job.background ? __( 'Keep this page open until it is done.', 'blocklify-ai' ) : __( 'You can close this page. The work goes on in the background and you find it here again.', 'blocklify-ai' ) }</p> }
			{ job.status === 'running' && job.still && ! job.lost && <Notice>{ __( 'The server needs longer for this step. If it was restarted in between, the work goes on by itself within three minutes. Nothing is lost.', 'blocklify-ai' ) }</Notice> }
			{ job.lost && <Notice kind="warning" action={ <Button small onClick={ resume }>{ __( 'Try again', 'blocklify-ai' ) }</Button> }>{ job.lost }</Notice> }
			{ job.error && <Notice kind="error">{ job.error }</Notice> }
			{ error && <Notice kind="error">{ error }</Notice> }

			{ done && <Counts counts={ job.counts } /> }
			{ job.notes.length > 0 && ( done || job.status === 'failed' ) && (
				<details className="bk-job__notes" open={ isUndo || job.notes.length < 4 }>
					<summary>{ sprintf( /* translators: %d: number */ __( 'Good to know (%d)', 'blocklify-ai' ), job.notes.length ) }</summary>
					<ul>{ job.notes.map( ( n, i ) => <li key={ i }>{ n }</li> ) }</ul>
				</details>
			) }

			{ done && ! isUndo && imported && <section className="bk-next">
				<h2>{ __( 'Make it yours', 'blocklify-ai' ) }</h2>
				<ul>{ [
					job.result.customize && [ 'palette', __( 'Your name, logo and colours', 'blocklify-ai' ), __( 'Opens the settings of the theme.', 'blocklify-ai' ), job.result.customize ],
					job.result.edit && [ 'pencil', __( 'Your own words', 'blocklify-ai' ), __( 'Opens the front page in the editor of WordPress.', 'blocklify-ai' ), job.result.edit ],
					[ 'files', __( 'The other pages', 'blocklify-ai' ), __( 'Change what you need, delete what you do not.', 'blocklify-ai' ), boot.urls.pages ],
				].filter( Boolean ).map( ( [ icon, title, text, url ] ) => <li key={ title }><a href={ url }><Icon name={ icon } size={ 20 } /><span><strong>{ title }</strong>{ text }</span><Icon name="chevron-right" size={ 16 } /></a></li> ) }</ul>
			</section> }

			<div className="bk-job__actions">
				{ job.status === 'failed' && <Button kind="primary" icon="refresh-cw" onClick={ resume }>{ __( 'Continue', 'blocklify-ai' ) }</Button> }
				{ ( job.status === 'failed' || job.status === 'running' ) && <Button onClick={ () => setStop( true ) }>{ __( 'Stop', 'blocklify-ai' ) }</Button> }
				{ done && ! isUndo && <>
					<Button kind="primary" icon="external-link" href={ job.result.url } target="_blank" rel="noreferrer">{ imported || job.result.front ? __( 'Look at the site', 'blocklify-ai' ) : __( 'Look at the pages', 'blocklify-ai' ) }</Button>
					{ mine && <Button kind="ghost" icon="undo-2" onClick={ () => setUndo( true ) }>{ __( 'Undo', 'blocklify-ai' ) }</Button> }
				</> }
				{ done && isUndo && <Button icon="external-link" href={ boot.urls.home } target="_blank" rel="noreferrer">{ __( 'Look at the site', 'blocklify-ai' ) }</Button> }
				{ job.status === 'cancelled' && ! isUndo && ( store.history || [] ).some( ( i ) => i.id === job.record && i.undo ) && <Button kind="primary" icon="undo-2" onClick={ () => setUndo( true ) }>{ __( 'Undo', 'blocklify-ai' ) }</Button> }
				{ ( done || job.status === 'cancelled' ) && ( onDone ? <Button onClick={ onDone }>{ __( 'Go on in the studio', 'blocklify-ai' ) }</Button> : <Button kind={ isUndo ? 'primary' : 'ghost' } href="#/">{ __( 'Home', 'blocklify-ai' ) }</Button> ) }
			</div>
			{ stop && <Confirm title={ __( 'Stop here?', 'blocklify-ai' ) } yes={ __( 'Stop', 'blocklify-ai' ) } danger onYes={ cancel } onClose={ () => setStop( false ) }><p>{ isUndo ? __( 'What is removed already stays removed. You can go on with Undo later.', 'blocklify-ai' ) : __( 'What was made so far stays, and you can undo it.', 'blocklify-ai' ) }</p></Confirm> }
			{ undo && <UndoDialog item={ { id: job.record, title: job.title, type: job.type } } onClose={ () => setUndo( false ) } /> }
		</div>
	);
};

export const JobScreen = () => {
	const { job } = useStore();
	useEffect( () => {
		! job && go( '' );
	}, [ job ] );
	return job ? <div className="bk-page"><div className="bk-panel"><JobView job={ job } /></div></div> : null;
};

/* A line on the other screens while something runs or waits for an answer. */
export const JobBar = () => {
	const { job } = useStore();
	const on = job && [ 'running', 'failed' ].includes( job.status );
	useEffect( () => {
		on && job.status === 'running' && drive();
	}, [ on ] );
	return on ? (
		<a className={ 'bk-jobbar is-' + job.status } href="#/job">
			{ job.status === 'running' ? <Spinner /> : <Icon name="triangle-alert" /> }
			<span>{ job.status === 'running' ? sprintf( /* translators: 1: name of a site, 2: percent */ __( '%1$s: %2$d%% done', 'blocklify-ai' ), job.title, job.progress ) : sprintf( __( '%s stopped on the way and waits for you.', 'blocklify-ai' ), job.title ) }</span>
			<strong>{ __( 'Show', 'blocklify-ai' ) }</strong>
		</a>
	) : null;
};
