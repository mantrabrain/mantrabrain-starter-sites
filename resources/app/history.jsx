/* Earlier versions of the website: look at them, keep one with a name, go back to one. */
import { useState, useEffect } from '@wordpress/element';
import { __, _n, sprintf, api, previewUrl, ago } from './core.js';
import { Button, Icon, Notice, Spinner, Text, Dialog, Confirm, Menu, Mini, toast, cx } from './ui.jsx';

const kinds = { auto: __( 'While you worked', 'mantrabrain-starter-sites' ), launch: __( 'Before a launch', 'mantrabrain-starter-sites' ), named: __( 'Kept by you', 'mantrabrain-starter-sites' ) };

export const Versions = ( { doc, pageId, save, restore, onClose } ) => {
	const [ list, setList ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ on, setOn ] = useState( '' );
	const [ name, setName ] = useState( '' );
	const [ busy, setBusy ] = useState( '' );
	const [ rename, setRename ] = useState( null );
	const path = `/sites/${ doc.id }/versions`;
	const load = async ( run ) => {
		try {
			const { versions } = await run();
			setList( versions );
			setOn( ( old ) => ( versions.some( ( v ) => v.id === old ) ? old : versions[ 0 ]?.id || '' ) );
			setError( '' );
			return true;
		} catch ( e ) {
			setError( e.message );
			return false;
		}
	};
	useEffect( () => {
		load( () => api( 'GET', path ) );
	}, [] );
	const keep = async ( e ) => {
		e.preventDefault();
		setBusy( 'keep' );
		const ok = await load( async () => {
			if ( ! await save() ) {
				throw new Error( __( 'Your last changes are not saved yet. Check your connection and try again.', 'mantrabrain-starter-sites' ) );
			}
			return api( 'POST', path, { name } );
		} );
		if ( ok ) {
			setName( '' );
			toast( __( 'This version is kept.', 'mantrabrain-starter-sites' ) );
		}
		setBusy( '' );
	};
	const back = async () => {
		setBusy( 'back' );
		try {
			const { site } = await api( 'GET', `${ path }/${ on }` );
			restore( site );
			onClose();
		} catch ( e ) {
			setError( e.message );
			setBusy( '' );
		}
	};
	const one = list?.find( ( v ) => v.id === on );
	const when = ( v ) => new Date( v.time * 1000 ).toLocaleString( document.documentElement.lang || undefined, { dateStyle: 'medium', timeStyle: 'short' } );
	return <Dialog title={ __( 'Earlier versions', 'mantrabrain-starter-sites' ) } onClose={ onClose } wide className="is-versions" footer={ one && <Button kind="primary" icon="undo-2" busy={ busy === 'back' } onClick={ back }>{ __( 'Go back to this version', 'mantrabrain-starter-sites' ) }</Button> }>
		{ error && <Notice kind="error">{ error }</Notice> }
		<div className="mantrio-versions">
			<div>
				<form onSubmit={ keep }><Text label={ __( 'Keep the website as it is now', 'mantrabrain-starter-sites' ) } value={ name } maxLength={ 80 } placeholder={ __( 'Before the new prices', 'mantrabrain-starter-sites' ) } onChange={ setName } /><Button type="submit" small icon="bookmark" busy={ busy === 'keep' } disabled={ ! name.trim() }>{ __( 'Keep', 'mantrabrain-starter-sites' ) }</Button></form>
				{ ! list && ! error && <Spinner /> }
				{ list?.length === 0 && <p>{ __( 'There is no earlier version yet. While you work, one is kept every few minutes, and one before each launch.', 'mantrabrain-starter-sites' ) }</p> }
				<ul>{ list?.map( ( v ) => <li key={ v.id } className={ cx( v.id === on && 'is-on' ) }>
					<button type="button" aria-pressed={ v.id === on } onClick={ () => setOn( v.id ) }><Icon name={ v.name ? 'bookmark' : v.kind === 'launch' ? 'rocket' : 'clock' } size={ 16 } /><span><strong>{ v.name || when( v ) }</strong><small>{ v.name ? when( v ) : kinds[ v.kind ] }, { ago( v.time ) }</small></span></button>
					<Menu label={ sprintf( /* translators: %s: name */ __( 'More for %s', 'mantrabrain-starter-sites' ), v.name || when( v ) ) } items={ [
						{ icon: 'pencil', label: v.name ? __( 'Rename', 'mantrabrain-starter-sites' ) : __( 'Give it a name, so that it stays', 'mantrabrain-starter-sites' ), run: () => setRename( { id: v.id, name: v.name } ) },
						{ icon: 'trash-2', label: __( 'Remove', 'mantrabrain-starter-sites' ), danger: true, run: () => load( () => api( 'DELETE', `${ path }/${ v.id }` ) ) },
					] } />
				</li> ) }</ul>
			</div>
			{ one && <div className="mantrio-versions__view"><p>{ sprintf( /* translators: %d: number of pages */ _n( '%d page', '%d pages', one.pages, 'mantrabrain-starter-sites' ), one.pages ) }, { sprintf( /* translators: %d: number of sections */ _n( '%d section', '%d sections', one.sections, 'mantrabrain-starter-sites' ), one.sections ) }{ one.user && ', ' + one.user }</p><Mini key={ on } src={ previewUrl( doc.id, pageId ) + '&mantrio_version=' + on } title={ __( 'This version', 'mantrabrain-starter-sites' ) } /><p className="mantrio-muted">{ __( 'Launched pages stay as they are until you launch again. You can undo this step, too.', 'mantrabrain-starter-sites' ) }</p></div> }
		</div>
		{ rename && <Confirm title={ __( 'Name of this version', 'mantrabrain-starter-sites' ) } yes={ __( 'Save', 'mantrabrain-starter-sites' ) } onClose={ () => setRename( null ) } onYes={ () => load( () => api( 'PUT', `${ path }/${ rename.id }`, { name: rename.name } ) ) }><Text label={ __( 'Name', 'mantrabrain-starter-sites' ) } value={ rename.name } maxLength={ 80 } onChange={ ( v ) => setRename( { ...rename, name: v } ) } /></Confirm> }
	</Dialog>;
};
