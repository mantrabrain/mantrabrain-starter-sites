/* Earlier versions of the website: look at them, keep one with a name, go back to one. */
import { useState, useEffect } from '@wordpress/element';
import { __, _n, sprintf, api, previewUrl, ago } from './core.js';
import { Button, Icon, Notice, Spinner, Text, Dialog, Confirm, Menu, Mini, toast, cx } from './ui.jsx';

const kinds = { auto: __( 'While you worked', 'blocklify-ai' ), launch: __( 'Before a launch', 'blocklify-ai' ), named: __( 'Kept by you', 'blocklify-ai' ) };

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
		load( async () => {
			await save();
			return api( 'GET', path );
		} );
	}, [] );
	const keep = async ( e ) => {
		e.preventDefault();
		setBusy( 'keep' );
		const ok = await load( async () => {
			if ( ! await save() ) {
				throw new Error( __( 'Your last changes are not saved yet. Check your connection and try again.', 'blocklify-ai' ) );
			}
			return api( 'POST', path, { name } );
		} );
		if ( ok ) {
			setName( '' );
			toast( __( 'This version is kept.', 'blocklify-ai' ) );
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
	return <Dialog title={ __( 'Earlier versions', 'blocklify-ai' ) } onClose={ onClose } wide className="is-versions" footer={ one && <Button kind="primary" icon="undo-2" busy={ busy === 'back' } onClick={ back }>{ __( 'Go back to this version', 'blocklify-ai' ) }</Button> }>
		{ error && <Notice kind="error">{ error }</Notice> }
		<div className="bk-versions">
			<div>
				<form onSubmit={ keep }><Text label={ __( 'Keep the website as it is now', 'blocklify-ai' ) } value={ name } maxLength={ 80 } placeholder={ __( 'Before the new prices', 'blocklify-ai' ) } onChange={ setName } /><Button type="submit" small icon="bookmark" busy={ busy === 'keep' } disabled={ ! name.trim() }>{ __( 'Keep', 'blocklify-ai' ) }</Button></form>
				{ ! list && ! error && <Spinner /> }
				{ list?.length === 0 && <p>{ __( 'There is no earlier version yet. While you work, one is kept every few minutes, and one before each launch.', 'blocklify-ai' ) }</p> }
				<ul>{ list?.map( ( v ) => <li key={ v.id } className={ cx( v.id === on && 'is-on' ) }>
					<button type="button" aria-pressed={ v.id === on } onClick={ () => setOn( v.id ) }><Icon name={ v.name ? 'bookmark' : v.kind === 'launch' ? 'rocket' : 'clock' } size={ 16 } /><span><strong>{ v.name || when( v ) }</strong><small>{ v.name ? when( v ) : kinds[ v.kind ] }, { ago( v.time ) }</small></span></button>
					<Menu label={ sprintf( /* translators: %s: name */ __( 'More for %s', 'blocklify-ai' ), v.name || when( v ) ) } items={ [
						{ icon: 'pencil', label: v.name ? __( 'Rename', 'blocklify-ai' ) : __( 'Give it a name, so that it stays', 'blocklify-ai' ), run: () => setRename( { id: v.id, name: v.name } ) },
						{ icon: 'trash-2', label: __( 'Remove', 'blocklify-ai' ), danger: true, run: () => load( () => api( 'DELETE', `${ path }/${ v.id }` ) ) },
					] } />
				</li> ) }</ul>
			</div>
			{ one && <div className="bk-versions__view"><p>{ sprintf( /* translators: %d: number of pages */ _n( '%d page', '%d pages', one.pages, 'blocklify-ai' ), one.pages ) }, { sprintf( /* translators: %d: number of sections */ _n( '%d section', '%d sections', one.sections, 'blocklify-ai' ), one.sections ) }{ one.user && ', ' + one.user }</p><Mini key={ on } src={ previewUrl( doc.id, pageId ) + '&bk_version=' + on } title={ __( 'This version', 'blocklify-ai' ) } /><p className="bk-muted">{ __( 'Launched pages stay as they are until you launch again. You can undo this step, too.', 'blocklify-ai' ) }</p></div> }
		</div>
		{ rename && <Confirm title={ __( 'Name of this version', 'blocklify-ai' ) } yes={ __( 'Save', 'blocklify-ai' ) } onClose={ () => setRename( null ) } onYes={ () => load( () => api( 'PUT', `${ path }/${ rename.id }`, { name: rename.name } ) ) }><Text label={ __( 'Name', 'blocklify-ai' ) } value={ rename.name } maxLength={ 80 } onChange={ ( v ) => setRename( { ...rename, name: v } ) } /></Confirm> }
	</Dialog>;
};
