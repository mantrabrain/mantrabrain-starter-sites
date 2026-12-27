/* The Blocklify panel in the block editor: ready sections, and AI help for the selected block. */
import { useState } from '@wordpress/element';
import { registerPlugin } from '@wordpress/plugins';
import * as editorPackage from '@wordpress/editor';
import * as editPost from '@wordpress/edit-post';
import { PanelBody, Button, TextareaControl, SelectControl, Notice, ExternalLink } from '@wordpress/components';
import { useSelect, useDispatch } from '@wordpress/data';
import { parse } from '@wordpress/blocks';
import { store as blockStore } from '@wordpress/block-editor';
import { __, sprintf, boot, api, toHtml, toPlain, studioSections as every } from './core.js';

const studioSections = every.filter( ( s ) => ! s.by_hand );

const { PluginSidebar, PluginSidebarMoreMenuItem } = editorPackage.PluginSidebar ? editorPackage : editPost || {};

const Mark = () => <svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><path fill="currentColor" d="M4.2 2h8.3a3.5 3.5 0 0 1 3.5 3.5v0a3.5 3.5 0 0 1-3.5 3.5h-10a0.5 0.5 0 0 1-0.5-0.5v-4.3a2.2 2.2 0 0 1 2.2-2.2zM2.5 10h3a0.5 0.5 0 0 1 0.5 0.5v7a0.5 0.5 0 0 1-0.5 0.5h-1.3a2.2 2.2 0 0 1-2.2-2.2v-5.3a0.5 0.5 0 0 1 0.5-0.5zM7.5 10h6.5a4 4 0 0 1 4 4v0a4 4 0 0 1-4 4h-6.5a0.5 0.5 0 0 1-0.5-0.5v-7a0.5 0.5 0 0 1 0.5-0.5z" /></svg>;

/* Blocks whose text the AI can write, and the attribute it is in. */
const textIn = { 'core/paragraph': 'content', 'core/heading': 'content', 'core/list-item': 'content', 'core/button': 'text' };

/* Put blocks after the selected section, or at the end of the page. */
const useInsert = () => {
	const { insertBlocks } = useDispatch( blockStore );
	const place = useSelect( ( select ) => {
		const s = select( blockStore );
		const id = s.getSelectedBlockClientId();
		return id ? s.getBlockIndex( s.getBlockHierarchyRootClientId( id ) ) + 1 : undefined;
	}, [] );
	return ( html ) => insertBlocks( parse( html ), place, '', true );
};

const Sections = () => {
	const cats = boot.categories.filter( ( c ) => studioSections.some( ( s ) => s.category === c.slug ) );
	const [ cat, setCat ] = useState( cats[ 0 ].slug );
	const [ state, setState ] = useState( {} );
	const insert = useInsert();
	const add = async ( slug ) => {
		setState( { busy: slug } );
		try {
			insert( ( await api( 'POST', '/blocks', { section: slug } ) ).blocks );
			setState( {} );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};
	return (
		<PanelBody title={ __( 'Add a section', 'mantrabrain-starter-sites' ) }>
			<SelectControl __nextHasNoMarginBottom __next40pxDefaultSize label={ __( 'Purpose', 'mantrabrain-starter-sites' ) } value={ cat } onChange={ setCat } options={ cats.map( ( c ) => ( { value: c.slug, label: c.title } ) ) } />
			{ state.error && <Notice status="error" isDismissible={ false }>{ state.error }</Notice> }
			<div className="bk-ed-list">
				{ studioSections.filter( ( s ) => s.category === cat ).map( ( s ) => (
					<button key={ s.slug } type="button" disabled={ !! state.busy } aria-busy={ state.busy === s.slug } onClick={ () => add( s.slug ) }>
						{ s.thumb && <img src={ s.thumb } alt="" loading="lazy" /> }<span>{ s.title }</span>
					</button>
				) ) }
			</div>
		</PanelBody>
	);
};

const AiSection = () => {
	const [ wish, setWish ] = useState( '' );
	const [ state, setState ] = useState( {} );
	const insert = useInsert();
	const title = useSelect( ( select ) => select( 'core/editor' ).getEditedPostAttribute( 'title' ), [] );
	const write = async () => {
		setState( { busy: true } );
		try {
			const { section } = await api( 'POST', '/ai/section', { wish, site: { title: boot.facts.name, facts: boot.facts, pages: [ { id: 'page', title, sections: [] } ] } } );
			insert( ( await api( 'POST', '/blocks', { section: section.section, data: section.data } ) ).blocks );
			setWish( '' );
			setState( { done: true } );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};
	return (
		<PanelBody title={ __( 'Write a section with AI', 'mantrabrain-starter-sites' ) }>
			<TextareaControl __nextHasNoMarginBottom label={ __( 'What should it say?', 'mantrabrain-starter-sites' ) } value={ wish } onChange={ setWish } maxLength={ 1000 } help={ __( 'The more facts you give, the fewer gaps in [brackets] are left.', 'mantrabrain-starter-sites' ) } />
			<Button variant="primary" isBusy={ state.busy } disabled={ state.busy || ! wish.trim() } onClick={ write }>{ __( 'Write it', 'mantrabrain-starter-sites' ) }</Button>
			{ state.error && <Notice status="error" isDismissible={ false }>{ state.error }</Notice> }
			{ state.done && <Notice status="success" isDismissible={ false }>{ __( 'The section is on the page. Read it before you publish.', 'mantrabrain-starter-sites' ) }</Notice> }
		</PanelBody>
	);
};

const AiText = () => {
	const [ wish, setWish ] = useState( '' );
	const [ state, setState ] = useState( {} );
	const block = useSelect( ( select ) => select( blockStore ).getSelectedBlock(), [] );
	const { updateBlockAttributes } = useDispatch( blockStore );
	const name = block && textIn[ block.name ];
	const html = name ? String( block.attributes[ name ] || '' ) : '';
	const run = async ( action ) => {
		const id = block.clientId;
		setState( { busy: action || 'wish' } );
		try {
			const { text } = await api( 'POST', '/ai/text', { text: toPlain( html ), action, wish, about: [ boot.facts.name, boot.facts.tagline ].filter( Boolean ).join( '\n' ) } );
			updateBlockAttributes( id, { [ name ]: toHtml( text ) } );
			setState( {} );
		} catch ( e ) {
			setState( { error: e.message } );
		}
	};
	return (
		<PanelBody title={ __( 'Improve a text with AI', 'mantrabrain-starter-sites' ) }>
			{ ! html ? <p>{ __( 'Select a paragraph, title, list entry or button with text.', 'mantrabrain-starter-sites' ) }</p> : <>
				<div className="bk-ed-actions">{ Object.entries( boot.ai.actions ).map( ( [ id, label ] ) => <Button key={ id } variant="secondary" size="compact" isBusy={ state.busy === id } disabled={ !! state.busy } onClick={ () => run( id ) }>{ label }</Button> ) }</div>
				<TextareaControl __nextHasNoMarginBottom label={ __( 'Or say it in your words', 'mantrabrain-starter-sites' ) } value={ wish } onChange={ setWish } rows={ 2 } maxLength={ 500 } />
				<Button variant="primary" isBusy={ state.busy === 'wish' } disabled={ !! state.busy || ! wish.trim() } onClick={ () => run( '' ) }>{ __( 'Change it', 'mantrabrain-starter-sites' ) }</Button>
				<p className="bk-ed-note">{ __( 'Undo brings the old text back.', 'mantrabrain-starter-sites' ) }</p>
			</> }
			{ state.error && <Notice status="error" isDismissible={ false }>{ state.error }</Notice> }
		</PanelBody>
	);
};

const Panel = () => <>
	<PluginSidebarMoreMenuItem target="blocklify-ai" icon={ <Mark /> }>Blocklify</PluginSidebarMoreMenuItem>
	<PluginSidebar name="blocklify-ai" title="Blocklify" icon={ <Mark /> }>
		{ boot.studio && <PanelBody>
			<p>{ __( 'This page comes from the studio. What you change here stays here: the studio then asks before it replaces the page.', 'mantrabrain-starter-sites' ) }</p>
			<Button variant="secondary" href={ boot.studio }>{ __( 'Edit in Studio', 'mantrabrain-starter-sites' ) }</Button>
		</PanelBody> }
		<Sections />
		{ boot.can.ai && ( boot.ai.ready ? <><AiSection /><AiText /></> : <PanelBody title={ __( 'AI help', 'mantrabrain-starter-sites' ) }>
			<p>{ __( 'No AI provider is set up yet, so there is nothing here that could write.', 'mantrabrain-starter-sites' ) }</p>
			{ boot.can.manage && <ExternalLink href={ boot.urls.ai }>{ __( 'Set up a provider', 'mantrabrain-starter-sites' ) }</ExternalLink> }
		</PanelBody> ) }
		{ boot.can.ai && boot.ai.ready && <PanelBody><p className="bk-ed-note">{ sprintf( /* translators: %s: name of an AI provider */ __( 'Your words go to %s.', 'mantrabrain-starter-sites' ), boot.ai.label ) }</p></PanelBody> }
	</PluginSidebar>
</>;

PluginSidebar && registerPlugin( 'blocklify-ai', { render: Panel } );
