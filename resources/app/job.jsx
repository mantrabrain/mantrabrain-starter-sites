/* Progress of an import, a launch or an undo. The server works in short steps; this asks for one after the other. */
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf, api, update, useStore, store, go, refresh, boot } from './core.js';
import { Button, Icon, Notice, Spinner, Confirm, Dialog, toast } from './ui.jsx';
import { Counts, UndoDialog } from './screens.jsx';
import { StillClosed } from './sign.jsx';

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

export const undoRecord = async ( record, theme = false ) => {
	await startJob( api( 'POST', '/undo', { record, theme } ) );
	go( 'job' );
};

const headline = ( job ) => {
	const isUndo = job.type === 'undo';
	if ( job.status === 'done' ) {
		const c = job.counts || {};
		return isUndo ? c.stay || c.kept || c.off ? __( 'Undone, but not everything', 'mantrabrain-starter-sites' ) : __( 'Everything is undone', 'mantrabrain-starter-sites' ) : __( 'Your site is ready', 'mantrabrain-starter-sites' );
	}
	if ( job.status === 'failed' ) {
		return __( 'It stopped on the way', 'mantrabrain-starter-sites' );
	}
	if ( job.status === 'cancelled' ) {
		return __( 'Stopped', 'mantrabrain-starter-sites' );
	}
	return isUndo ? sprintf( __( 'Taking back "%s"', 'mantrabrain-starter-sites' ), job.title ) : sprintf( __( 'Setting up "%s"', 'mantrabrain-starter-sites' ), job.title );
};

/* The launch in the studio: the title of the dialog says how far it is. */
export const JobDialog = ( { job, live, onClose } ) => {
	const { sign } = useStore();
	const done = job.status === 'done';
	const title = ! done ? headline( job )
		: ! live ? __( 'Your drafts are ready', 'mantrabrain-starter-sites' )
			: sign.on ? __( 'Your website is ready, behind the sign', 'mantrabrain-starter-sites' ) : __( 'Your website is live', 'mantrabrain-starter-sites' );
	return <Dialog title={ title } onClose={ onClose } locked={ ! [ 'done', 'cancelled' ].includes( job.status ) }>
		{ done && live && <StillClosed /> }
		<JobView job={ job } onDone={ onClose } />
	</Dialog>;
};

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
			toast( isUndo ? __( 'Stopped. Press Undo again to finish it.', 'mantrabrain-starter-sites' ) : __( 'Stopped. What was made so far can be undone.', 'mantrabrain-starter-sites' ) );
		} catch ( e ) {
			setError( e.message );
		}
	};
	const done = job.status === 'done';
	const current = job.steps.find( ( s ) => s.state === 'running' || s.state === 'failed' );
	return (
		<div className={ 'mantrio-job is-' + job.status }>
			<h1 className={ onDone ? 'screen-reader-text' : undefined } aria-live="polite">{ headline( job ) }</h1>

			{ ! done && job.status !== 'cancelled' && <>
				<div className="mantrio-bar" role="progressbar" aria-valuenow={ job.progress } aria-valuemin="0" aria-valuemax="100" aria-label={ current ? current.label : '' }><i style={ { width: job.progress + '%' } } /></div>
				<ol className="mantrio-steps">
					{ job.steps.map( ( s ) => (
						<li key={ s.name } className={ 'is-' + s.state }>
							{ s.state === 'done' ? <Icon name="check" /> : s.state === 'running' ? <Spinner /> : s.state === 'failed' ? <Icon name="triangle-alert" /> : <i /> }
							{ s.label }
							{ s.state === 'running' && job.total > 1 && <small>{ sprintf( /* translators: 1: number done, 2: number of all */ __( '%1$d of %2$d', 'mantrabrain-starter-sites' ), Math.min( job.done, job.total ), job.total ) }</small> }
						</li>
					) ) }
				</ol>
			</> }

			{ job.status === 'running' && ! job.lost && <p className="mantrio-job__hint">{ ! job.background ? __( 'Keep this page open until it is done.', 'mantrabrain-starter-sites' ) : __( 'You can close this page. The work goes on in the background and you find it here again.', 'mantrabrain-starter-sites' ) }</p> }
			{ job.status === 'running' && job.still && ! job.lost && <Notice>{ __( 'The server needs longer for this step. If it was restarted in between, the work goes on by itself within three minutes. Nothing is lost.', 'mantrabrain-starter-sites' ) }</Notice> }
			{ job.lost && <Notice kind="warning" action={ <Button small onClick={ resume }>{ __( 'Try again', 'mantrabrain-starter-sites' ) }</Button> }>{ job.lost }</Notice> }
			{ job.error && <Notice kind="error">{ job.error }</Notice> }
			{ error && <Notice kind="error">{ error }</Notice> }

			{ done && <Counts counts={ job.counts } /> }
			{ job.notes.length > 0 && ( done || job.status === 'failed' ) && (
				<details className="mantrio-job__notes" open={ isUndo || job.notes.length < 4 }>
					<summary>{ sprintf( /* translators: %d: number */ __( 'Good to know (%d)', 'mantrabrain-starter-sites' ), job.notes.length ) }</summary>
					<ul>{ job.notes.map( ( n, i ) => <li key={ i }>{ n }</li> ) }</ul>
				</details>
			) }

			{ done && ! isUndo && imported && <section className="mantrio-next">
				<h2>{ __( 'Make it yours', 'mantrabrain-starter-sites' ) }</h2>
				<ul>{ [
					job.result.customize && [ 'palette', __( 'Your name, logo and colours', 'mantrabrain-starter-sites' ), __( 'Opens the settings of the theme.', 'mantrabrain-starter-sites' ), job.result.customize ],
					job.result.edit && [ 'pencil', __( 'Your own words', 'mantrabrain-starter-sites' ), __( 'Opens the front page in the editor of WordPress.', 'mantrabrain-starter-sites' ), job.result.edit ],
					[ 'files', __( 'The other pages', 'mantrabrain-starter-sites' ), __( 'Change what you need, delete what you do not.', 'mantrabrain-starter-sites' ), boot.urls.pages ],
				].filter( Boolean ).map( ( [ icon, title, text, url ] ) => <li key={ title }><a href={ url }><Icon name={ icon } size={ 20 } /><span><strong>{ title }</strong>{ text }</span><Icon name="chevron-right" size={ 16 } /></a></li> ) }</ul>
			</section> }

			<div className="mantrio-job__actions">
				{ job.status === 'failed' && <Button kind="primary" icon="refresh-cw" onClick={ resume }>{ __( 'Continue', 'mantrabrain-starter-sites' ) }</Button> }
				{ ( job.status === 'failed' || job.status === 'running' ) && <Button onClick={ () => setStop( true ) }>{ __( 'Stop', 'mantrabrain-starter-sites' ) }</Button> }
				{ done && ! isUndo && <>
					<Button kind="primary" icon="external-link" href={ job.result.url } target="_blank" rel="noreferrer">{ imported || job.result.front ? __( 'Look at the site', 'mantrabrain-starter-sites' ) : __( 'Look at the pages', 'mantrabrain-starter-sites' ) }</Button>
					{ mine && <Button kind="ghost" icon="undo-2" onClick={ () => setUndo( true ) }>{ __( 'Undo', 'mantrabrain-starter-sites' ) }</Button> }
				</> }
				{ done && isUndo && <Button icon="external-link" href={ boot.urls.home } target="_blank" rel="noreferrer">{ __( 'Look at the site', 'mantrabrain-starter-sites' ) }</Button> }
				{ job.status === 'cancelled' && ! isUndo && ( store.history || [] ).some( ( i ) => i.id === job.record && i.undo ) && <Button kind="primary" icon="undo-2" onClick={ () => setUndo( true ) }>{ __( 'Undo', 'mantrabrain-starter-sites' ) }</Button> }
				{ ( done || job.status === 'cancelled' ) && ( onDone ? <Button onClick={ onDone }>{ __( 'Go on in the studio', 'mantrabrain-starter-sites' ) }</Button> : <Button kind={ isUndo ? 'primary' : 'ghost' } href="#/">{ __( 'Home', 'mantrabrain-starter-sites' ) }</Button> ) }
			</div>
			{ stop && <Confirm title={ __( 'Stop here?', 'mantrabrain-starter-sites' ) } yes={ __( 'Stop', 'mantrabrain-starter-sites' ) } danger onYes={ cancel } onClose={ () => setStop( false ) }><p>{ isUndo ? __( 'What is removed already stays removed. You can go on with Undo later.', 'mantrabrain-starter-sites' ) : __( 'What was made so far stays, and you can undo it.', 'mantrabrain-starter-sites' ) }</p></Confirm> }
			{ undo && <UndoDialog item={ { id: job.record, title: job.title, type: job.type } } onClose={ () => setUndo( false ) } /> }
		</div>
	);
};

export const JobScreen = () => {
	const { job } = useStore();
	useEffect( () => {
		! job && go( '' );
	}, [ job ] );
	return job ? <div className="mantrio-page"><div className="mantrio-panel"><JobView job={ job } /></div></div> : null;
};

/* A line on the other screens while something runs or waits for an answer. */
export const JobBar = () => {
	const { job } = useStore();
	const on = job && [ 'running', 'failed' ].includes( job.status );
	useEffect( () => {
		on && job.status === 'running' && drive();
	}, [ on ] );
	return on ? (
		<a className={ 'mantrio-jobbar is-' + job.status } href="#/job">
			{ job.status === 'running' ? <Spinner /> : <Icon name="triangle-alert" /> }
			<span>{ job.status === 'running' ? sprintf( /* translators: 1: name of a site, 2: percent */ __( '%1$s: %2$d%% done', 'mantrabrain-starter-sites' ), job.title, job.progress ) : sprintf( __( '%s stopped on the way and waits for you.', 'mantrabrain-starter-sites' ), job.title ) }</span>
			<strong>{ __( 'Show', 'mantrabrain-starter-sites' ) }</strong>
		</a>
	) : null;
};
