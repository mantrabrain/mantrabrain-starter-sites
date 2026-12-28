/* Reviews from customers: from a message into the draft of a website, and out again. People decide; nothing goes live here. */
import { useState, useEffect } from '@wordpress/element';
import { __, _n, sprintf, api, update } from './core.js';
import { Button, Card, Confirm, Dialog, Icon, Notice, Select, Spinner, Text, Toggle, toast } from './ui.jsx';
import { Copy, copyText } from './agent.jsx';

const names = ( rows ) => [ ...new Set( rows.map( ( r ) => r.title ) ) ].join( ', ' );
const stands = ( r ) => r.drafts.length + r.live.length > 0;

/* Stars as people know them, with the words of the answer for everybody. */
export const Stars = ( { text } ) => {
	const n = parseInt( text, 10 ) || 0;
	return <span className="mantrio-stars"><span aria-hidden="true">{ [ 1, 2, 3, 4, 5 ].map( ( i ) => <i key={ i } className={ i <= n ? 'is-on' : '' }><Icon name="star" size={ 18 } /></i> ) }</span><span>{ text }</span></span>;
};

/* What to open after something has changed: only a launch changes what visitors see. */
const Where = ( { review: { drafts, live } } ) => {
	const sites = drafts.filter( ( d, i ) => drafts.findIndex( ( x ) => x.site === d.site ) === i );
	const old = live.filter( ( l ) => ! l.site || ! drafts.some( ( d ) => d.site === l.site ) );
	return <ul className="mantrio-review__where">
		{ live.map( ( l ) => <li key={ 'l' + l.url }><Icon name="eye" size={ 16 } /><span>{ __( 'Visitors see it:', 'mantrabrain-starter-sites' ) } <a href={ l.url } target="_blank" rel="noreferrer">{ l.title }</a></span></li> ) }
		{ sites.map( ( d ) => <li key={ 'd' + d.site }><Icon name="pencil" size={ 16 } /><span>{ __( 'In the draft:', 'mantrabrain-starter-sites' ) } <a href={ '#/studio/' + d.site }>{ d.title }</a>{ ! live.some( ( l ) => l.site === d.site ) && <small>{ __( 'Visitors see it when you launch this website.', 'mantrabrain-starter-sites' ) }</small> }</span></li> ) }
		{ old.map( ( l ) => <li key={ 'o' + l.url }><Icon name="triangle-alert" size={ 16 } /><span>{ l.site
			? <>{ __( 'It is out of the draft. Launch again, so that visitors do not see it any more:', 'mantrabrain-starter-sites' ) } <a href={ '#/studio/' + l.site }>{ l.name }</a></>
			: <>{ __( 'No website in the studio belongs to this page. Take the review out by hand:', 'mantrabrain-starter-sites' ) } <a href={ l.edit || l.url }>{ l.title }</a></> }</span></li> ) }
	</ul>;
};

const Show = ( { message, review, onClose, onDone } ) => {
	const [ sites, setSites ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ site, setSite ] = useState( '' );
	const [ place, setPlace ] = useState( 'new' );
	const [ page, setPage ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const choose = ( id, list = sites ) => {
		const s = list.find( ( x ) => x.id === id );
		setSite( id );
		setPlace( s.sections.find( ( x ) => x.count < x.most )?.id || 'new' );
		setPage( s.pages[ 0 ]?.id || '' );
	};
	useEffect( () => {
		api( 'GET', '/reviews/' + message.id ).then( ( d ) => {
			setSites( d.websites );
			const first = d.websites.find( ( s ) => s.sections.length ) || d.websites[ 0 ];
			first && choose( first.id, d.websites );
		} ).catch( ( e ) => setError( e.message ) );
	}, [] );
	const now = sites?.find( ( s ) => s.id === site );
	const section = now?.sections.find( ( s ) => s.id === place );
	const full = section && section.count >= section.most;
	const run = async () => {
		setBusy( true );
		setError( '' );
		try {
			const d = await api( 'POST', '/reviews/' + message.id, { site, page: section ? section.page : page, section: section ? place : '' } );
			update( { sites: d.sites } );
			toast( sprintf( /* translators: %s: name of a website */ __( 'The review is in the draft of "%s".', 'mantrabrain-starter-sites' ), now.title ) );
			onDone();
			onClose();
		} catch ( e ) {
			setError( e.message );
			setBusy( false );
		}
	};
	const words = message.answers.find( ( a ) => a.kind === 'longtext' )?.value;
	const stars = message.answers.find( ( a ) => a.kind === 'rating' )?.value;
	return <Dialog title={ __( 'Show on the website', 'mantrabrain-starter-sites' ) } onClose={ onClose } footer={ <>
		<Button onClick={ onClose }>{ __( 'Cancel', 'mantrabrain-starter-sites' ) }</Button>
		{ ( ! sites || sites.length > 0 ) && <Button kind="primary" busy={ busy } disabled={ ! now || full || ( ! section && ! page ) } onClick={ run }>{ __( 'Put into the draft', 'mantrabrain-starter-sites' ) }</Button> }
	</> }>
		{ ! sites && ! error && <Spinner size={ 24 } /> }
		{ sites && ! sites.length && <Notice action={ <Button small href="#/websites" onClick={ onClose }>{ __( 'My websites', 'mantrabrain-starter-sites' ) }</Button> }>{ __( 'You have no website in the studio yet. Make one first.', 'mantrabrain-starter-sites' ) }</Notice> }
		{ now && <>
			<blockquote className="mantrio-review__words">
				{ stars && <Stars text={ stars } /> }
				<p dir="auto">{ words }</p>
				<footer dir="auto">{ message.name }</footer>
			</blockquote>
			<Select label={ __( 'Website', 'mantrabrain-starter-sites' ) } value={ site } onChange={ ( id ) => choose( id ) } options={ sites.map( ( s ) => [ s.id, s.title ] ) } />
			<Select label={ __( 'Where', 'mantrabrain-starter-sites' ) } value={ place } onChange={ setPlace } error={ full ? __( 'This section is full. Take one out in the studio, or choose another section.', 'mantrabrain-starter-sites' ) : '' } options={ [ ...now.sections.map( ( s ) => [ s.id, sprintf( /* translators: 1: page and title of a section, 2: how many reviews, e.g. "3 reviews" */ __( '%1$s (%2$s)', 'mantrabrain-starter-sites' ), s.title, sprintf( /* translators: %d: number of reviews */ _n( '%d review', '%d reviews', s.count, 'mantrabrain-starter-sites' ), s.count ) ) ] ), [ 'new', __( 'A new section with reviews', 'mantrabrain-starter-sites' ) ] ] } />
			{ ! section && <Select label={ __( 'Page', 'mantrabrain-starter-sites' ) } help={ __( 'The section comes at the end of this page. You can move it in the studio.', 'mantrabrain-starter-sites' ) } value={ page } onChange={ setPage } options={ now.pages.map( ( p ) => [ p.id, p.title ] ) } /> }
			{ now.unsaved && <Notice kind="warning">{ __( 'This website has changes that are not saved yet. Save them in the studio first. Otherwise you have to choose later between those changes and this review.', 'mantrabrain-starter-sites' ) }</Notice> }
			<p className="mantrio-muted">{ __( 'Words, name, stars and date are taken over exactly as they came. No AI touches them. If you show only some of your reviews, say so on the page. Visitors see nothing before you launch.', 'mantrabrain-starter-sites' ) }</p>
		</> }
		{ review.drafts.length > 0 && <p className="mantrio-muted">{ sprintf( /* translators: %s: names of websites */ __( 'It is in the draft of %s already.', 'mantrabrain-starter-sites' ), names( review.drafts ) ) }</p> }
		{ error && <Notice kind="error">{ error }</Notice> }
	</Dialog>;
};

/* Out of the drafts. Says what stays, because pages and copies are not in our hands. */
export const TakeOut = ( { review, title, yes, optional, no, lead, onClose, onDone } ) => {
	const [ out, setOut ] = useState( true );
	const [ never, setNever ] = useState( !! no );
	return <Confirm title={ title } yes={ yes } danger onClose={ onClose } onYes={ async () => {
		if ( out ) {
			const d = await api( 'POST', '/reviews', { do: 'out', key: review.key, no: never ? 1 : 0 } );
			update( { sites: d.sites } );
			toast( d.where.live.length ? __( 'Out of the drafts. Launch again, so that visitors do not see it any more.', 'mantrabrain-starter-sites' ) : __( 'The review is out of the drafts.', 'mantrabrain-starter-sites' ) );
		}
		await onDone();
	} }>
		{ lead && <p>{ lead }</p> }
		{ review.drafts.length > 0 && <p>{ sprintf( /* translators: %s: names of websites */ __( 'It is in the draft of: %s.', 'mantrabrain-starter-sites' ), names( review.drafts ) ) }</p> }
		{ optional && review.drafts.length > 0 && <Toggle label={ __( 'Take it out of the drafts, too', 'mantrabrain-starter-sites' ) } checked={ out } onChange={ setOut } /> }
		{ no === undefined && <Toggle label={ __( 'The customer does not want it shown any more', 'mantrabrain-starter-sites' ) } help={ __( 'It also goes out of earlier versions and unsaved changes, and cannot be put on the website again.', 'mantrabrain-starter-sites' ) } checked={ never } onChange={ setNever } /> }
		{ review.live.length > 0 && <Notice kind="warning">{ sprintf( /* translators: %s: titles of pages */ __( 'Visitors see it on: %s. That stays so until you launch the website again.', 'mantrabrain-starter-sites' ), names( review.live ) ) }</Notice> }
		{ ( never || no ) && <p className="mantrio-muted">{ __( 'Old copies can remain in backups, in the revisions WordPress keeps of a page, and in what is kept to undo a launch.', 'mantrabrain-starter-sites' ) }</p> }
	</Confirm>;
};

/* What a message with a review can do, under its answers. */
export const ReviewBox = ( { message, onChange } ) => {
	const [ open, setOpen ] = useState( '' );
	const r = message.review;
	const used = stands( r );
	if ( ! used && ! r.can ) {
		return null;
	}
	return <section className="mantrio-review" aria-labelledby="mantrio-review">
		<h3 id="mantrio-review">{ r.live.length ? __( 'This review is on your website', 'mantrabrain-starter-sites' ) : used ? __( 'This review is in your draft', 'mantrabrain-starter-sites' ) : __( 'A review for your website', 'mantrabrain-starter-sites' ) }</h3>
		{ used && <Where review={ r } /> }
		{ r.why ? <p>{ r.why }</p> : ! used && <p>{ __( 'The customer allows you to show it with the name.', 'mantrabrain-starter-sites' ) }</p> }
		{ r.can && ( ! r.why || r.drafts.length > 0 ) && <div className="mantrio-row">
			{ ! r.why && <Button small kind={ used ? 'plain' : 'primary' } icon="star" onClick={ () => setOpen( 'show' ) }>{ used ? __( 'Show in another place', 'mantrabrain-starter-sites' ) : __( 'Show on the website', 'mantrabrain-starter-sites' ) }</Button> }
			{ r.drafts.length > 0 && <Button small icon="eye-off" onClick={ () => setOpen( 'out' ) }>{ __( 'Take it off the website', 'mantrabrain-starter-sites' ) }</Button> }
		</div> }
		{ open === 'show' && <Show message={ message } review={ r } onClose={ () => setOpen( '' ) } onDone={ onChange } /> }
		{ open === 'out' && <TakeOut review={ r } title={ __( 'Take this review off the website?', 'mantrabrain-starter-sites' ) } yes={ __( 'Take it out', 'mantrabrain-starter-sites' ) } onClose={ () => setOpen( '' ) } onDone={ onChange } /> }
	</section>;
};

/* Reviews whose message is gone, because it was deleted, its time was over, or the person asked for it. */
export const GoneReviews = ( { list, onChange } ) => {
	const [ open, setOpen ] = useState( null );
	const keep = async ( key ) => {
		try {
			await api( 'POST', '/reviews', { do: 'keep', key } );
			onChange();
		} catch ( e ) {
			toast( e.message, { kind: 'error' } );
		}
	};
	return <>
		{ list.map( ( r ) => <Card key={ r.key } className="mantrio-review is-gone" title={ r.drafts[ 0 ]?.name ? sprintf( /* translators: %s: name of a person */ __( 'The message with the review by %s is deleted', 'mantrabrain-starter-sites' ), r.drafts[ 0 ].name ) : __( 'The message with this review is deleted', 'mantrabrain-starter-sites' ) }>
			<p>{ __( 'The review itself still stands here. Did the person ask you to delete everything? Then take it out, too.', 'mantrabrain-starter-sites' ) }</p>
			<Where review={ r } />
			<div className="mantrio-row">
				{ r.drafts.length > 0 && <Button small icon="eye-off" onClick={ () => setOpen( r ) }>{ __( 'Take it out of the drafts', 'mantrabrain-starter-sites' ) }</Button> }
				<Button small kind="ghost" onClick={ () => keep( r.key ) }>{ r.drafts.length ? __( 'It may stay', 'mantrabrain-starter-sites' ) : __( 'Hide this note', 'mantrabrain-starter-sites' ) }</Button>
			</div>
		</Card> ) }
		{ open && <TakeOut review={ open } no title={ __( 'Take this review off the website?', 'mantrabrain-starter-sites' ) } yes={ __( 'Take it out', 'mantrabrain-starter-sites' ) } onClose={ () => setOpen( null ) } onDone={ onChange } /> }
	</>;
};

/* A link and a few friendly words to send. Nothing is sent from here. */
export const AskCustomer = ( { onClose } ) => {
	const [ d, setD ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ url, setUrl ] = useState( '' );
	const [ text, setText ] = useState( '' );
	useEffect( () => {
		api( 'GET', '/reviews/ask' ).then( ( got ) => {
			setD( got );
			setUrl( got.pages[ 0 ]?.url || '' );
			setText( got.text.replace( 'LINK', got.pages[ 0 ]?.url || '' ) );
		} ).catch( ( e ) => setError( e.message ) );
	}, [] );
	const change = ( next ) => {
		setText( text.replace( url, next ) );
		setUrl( next );
	};
	return <Dialog title={ __( 'Ask a customer for a review', 'mantrabrain-starter-sites' ) } onClose={ onClose } footer={ d?.pages.length > 0 && <>
		<Button onClick={ onClose }>{ __( 'Close', 'mantrabrain-starter-sites' ) }</Button>
		<Button kind="primary" icon="copy" onClick={ () => copyText( text ) }>{ __( 'Copy the text', 'mantrabrain-starter-sites' ) }</Button>
	</> }>
		{ error && <Notice kind="error">{ error }</Notice> }
		{ ! d && ! error && <Spinner size={ 24 } /> }
		{ d && d.pages.length > 0 && <>
			{ d.pages.length > 1 && <Select label={ __( 'Page with the form', 'mantrabrain-starter-sites' ) } value={ url } onChange={ change } options={ d.pages.map( ( p ) => [ p.url, p.title ] ) } /> }
			<div><p className="mantrio-review__label">{ __( 'Link to the form', 'mantrabrain-starter-sites' ) }</p><Copy text={ url } label={ __( 'Link to the form', 'mantrabrain-starter-sites' ) } /></div>
			<Text long rows={ 8 } dir="auto" label={ __( 'Text for your mail or message', 'mantrabrain-starter-sites' ) } help={ __( 'Change it as you like, copy it and send it yourself.', 'mantrabrain-starter-sites' ) } value={ text } onChange={ setText } />
			<p className="mantrio-muted">{ __( 'Ask all customers, not only the happy ones, and promise nothing in return. Then your reviews are honest.', 'mantrabrain-starter-sites' ) }</p>
		</> }
		{ d && ! d.pages.length && d.waiting.length > 0 && <>
			<p>{ __( 'The form for reviews is in the draft of your website, but visitors cannot open it yet. Launch the website, then you find the link here.', 'mantrabrain-starter-sites' ) }</p>
			<div className="mantrio-row">{ d.waiting.map( ( s ) => <Button key={ s.id } href={ '#/studio/' + s.id } onClick={ onClose }>{ s.title }</Button> ) }</div>
		</> }
		{ d && ! d.pages.length && ! d.waiting.length && <>
			<p>{ __( 'You need a page with the form for reviews first:', 'mantrabrain-starter-sites' ) }</p>
			<ol className="mantrio-review__steps">
				<li>{ __( 'Open your website and choose "Section", then "Forms".', 'mantrabrain-starter-sites' ) }</li>
				<li>{ __( 'Choose the form "Ask for a review". A page of its own is best.', 'mantrabrain-starter-sites' ) }</li>
				<li>{ __( 'Launch the website. Then you find the link and a ready text here.', 'mantrabrain-starter-sites' ) }</li>
			</ol>
			<div className="mantrio-row"><Button kind="primary" href="#/websites" onClick={ onClose }>{ __( 'My websites', 'mantrabrain-starter-sites' ) }</Button></div>
		</> }
	</Dialog>;
};
