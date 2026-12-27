/* The Mantrio panel in the block editor: ready sections, and AI help for the selected block. */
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

const Mark = () => <svg width="20" height="20" viewBox="0 0 20 20" aria-hidden="true"><path fill="currentColor" d="M3.58 1.04A0.3 0.3 0 0 1 3.88 1.04L10 4.57L16.12 1.04A0.3 0.3 0 0 1 16.42 1.04L19.26 2.67A0.3 0.3 0 0 1 19.36 2.78L10 8.19L0.64 2.78A0.3 0.3 0 0 1 0.74 2.67z"/><path fill="currentColor" opacity="0.78" d="M3.73 19A0.3 0.3 0 0 1 3.58 18.96L0.74 17.33A0.3 0.3 0 0 1 0.59 17.07L0.59 2.93A0.3 0.3 0 0 1 0.64 2.78L10 8.19L10 11.76A0.3 0.3 0 0 1 9.85 11.72L3.73 8.19zM16.27 19A0.3 0.3 0 0 1 16.12 18.96L13.28 17.33A0.3 0.3 0 0 1 13.13 17.07L13.13 10L16.27 8.19z"/><path fill="currentColor" opacity="0.54" d="M3.73 8.19L6.87 10L6.87 17.07A0.3 0.3 0 0 1 6.72 17.33L3.88 18.96A0.3 0.3 0 0 1 3.73 19zM16.27 8.19L10.15 11.72A0.3 0.3 0 0 1 10 11.76L10 8.19L19.36 2.78A0.3 0.3 0 0 1 19.41 2.93L19.41 17.07A0.3 0.3 0 0 1 19.26 17.33L16.42 18.96A0.3 0.3 0 0 1 16.27 19z"/></svg>;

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
			<div className="mantrio-ed-list">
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
				<div className="mantrio-ed-actions">{ Object.entries( boot.ai.actions ).map( ( [ id, label ] ) => <Button key={ id } variant="secondary" size="compact" isBusy={ state.busy === id } disabled={ !! state.busy } onClick={ () => run( id ) }>{ label }</Button> ) }</div>
				<TextareaControl __nextHasNoMarginBottom label={ __( 'Or say it in your words', 'mantrabrain-starter-sites' ) } value={ wish } onChange={ setWish } rows={ 2 } maxLength={ 500 } />
				<Button variant="primary" isBusy={ state.busy === 'wish' } disabled={ !! state.busy || ! wish.trim() } onClick={ () => run( '' ) }>{ __( 'Change it', 'mantrabrain-starter-sites' ) }</Button>
				<p className="mantrio-ed-note">{ __( 'Undo brings the old text back.', 'mantrabrain-starter-sites' ) }</p>
			</> }
			{ state.error && <Notice status="error" isDismissible={ false }>{ state.error }</Notice> }
		</PanelBody>
	);
};

const Panel = () => <>
	<PluginSidebarMoreMenuItem target="mantrio" icon={ <Mark /> }>Mantrio</PluginSidebarMoreMenuItem>
	<PluginSidebar name="mantrio" title="Mantrio" icon={ <Mark /> }>
		{ boot.studio && <PanelBody>
			<p>{ __( 'This page comes from the studio. What you change here stays here: the studio then asks before it replaces the page.', 'mantrabrain-starter-sites' ) }</p>
			<Button variant="secondary" href={ boot.studio }>{ __( 'Edit in Studio', 'mantrabrain-starter-sites' ) }</Button>
		</PanelBody> }
		<Sections />
		{ boot.can.ai && ( boot.ai.ready ? <><AiSection /><AiText /></> : <PanelBody title={ __( 'AI help', 'mantrabrain-starter-sites' ) }>
			<p>{ __( 'No AI provider is set up yet, so there is nothing here that could write.', 'mantrabrain-starter-sites' ) }</p>
			{ boot.can.manage && <ExternalLink href={ boot.urls.ai }>{ __( 'Set up a provider', 'mantrabrain-starter-sites' ) }</ExternalLink> }
		</PanelBody> ) }
		{ boot.can.ai && boot.ai.ready && <PanelBody><p className="mantrio-ed-note">{ sprintf( /* translators: %s: name of an AI provider */ __( 'Your words go to %s.', 'mantrabrain-starter-sites' ), boot.ai.label ) }</p></PanelBody> }
	</PluginSidebar>
</>;

PluginSidebar && registerPlugin( 'mantrio', { render: Panel } );
