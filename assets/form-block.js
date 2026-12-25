/* The contact form in the block editor. What it saves is a link to write an email, for the day the plugin is gone. */
( function ( blocks, element, i18n, blockEditor, components, ServerSideRender ) {
	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'blocklify-ai/form', {
		edit: function ( props ) {
			var set = function ( name ) {
				return function ( value ) {
					var part = {};
					part[ name ] = value;
					props.setAttributes( part );
				};
			};
			var text = function ( name, label, help ) {
				return el( components.TextControl, { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true, label: label, help: help, value: props.attributes[ name ], onChange: set( name ) } );
			};
			return el( 'div', blockEditor.useBlockProps(),
				el( blockEditor.InspectorControls, null, el( components.PanelBody, { title: __( 'Form', 'blocklify-ai' ) },
					text( 'button', __( 'Button', 'blocklify-ai' ) ),
					text( 'thanks', __( 'Thanks after sending', 'blocklify-ai' ) ),
					el( components.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Ask for the phone number', 'blocklify-ai' ), checked: props.attributes.phone, onChange: set( 'phone' ) } ),
					text( 'email', __( 'Your email address', 'blocklify-ai' ), __( 'Shown as a link if this plugin is ever removed. Messages go to the address in the Blocklify settings.', 'blocklify-ai' ) )
				) ),
				el( components.Disabled, null, el( ServerSideRender, { block: 'blocklify-ai/form', attributes: props.attributes } ) )
			);
		},
		save: function ( props ) {
			var email = props.attributes.email;
			return email ? el( 'p', null, el( 'a', { href: 'mailto:' + email }, email ) ) : null;
		},
	} );
}( window.wp.blocks, window.wp.element, window.wp.i18n, window.wp.blockEditor, window.wp.components, window.wp.serverSideRender.ServerSideRender || window.wp.serverSideRender ) );
