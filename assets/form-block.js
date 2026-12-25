/* The form in the block editor. What it saves is a link to write an email, for the day the plugin is gone. */
( function ( blocks, element, i18n, blockEditor, components, ServerSideRender ) {
	var el = element.createElement;
	var __ = i18n.__;
	var about = window.blocklifyAiForm || { kinds: {}, starts: [] };
	var picks = [ 'select', 'radio', 'checks' ];
	var next = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };
	var mix = function ( a, b ) {
		return Object.assign( {}, a, b );
	};
	var kinds = Object.keys( about.kinds ).map( function ( kind ) {
		return { value: kind, label: about.kinds[ kind ] };
	} );

	/* A form of version 2.0 has no list yet: these are the questions it shows. */
	var questions = function ( attributes ) {
		if ( attributes.fields && attributes.fields.length ) {
			return attributes.fields;
		}
		return [
			{ kind: 'person', label: __( 'Your name', 'blocklify-ai' ), need: true },
			{ kind: 'mail', label: __( 'Your email', 'blocklify-ai' ), need: true },
			attributes.phone && { kind: 'tel', label: __( 'Your phone number', 'blocklify-ai' ) },
			{ kind: 'longtext', label: __( 'Your message', 'blocklify-ai' ), need: true },
		].filter( Boolean );
	};

	var Question = function ( props ) {
		var q = props.q;
		var put = function ( name ) {
			return function ( value ) {
				var part = {};
				part[ name ] = value;
				props.put( part );
			};
		};
		var icon = function ( name, label, run, disabled ) {
			return el( components.Button, { size: 'small', icon: name, label: label, disabled: disabled, accessibleWhenDisabled: true, onClick: run } );
		};
		return el( components.PanelBody, { title: q.label || about.kinds[ q.kind ], initialOpen: !! props.isNew },
			el( components.SelectControl, mix( next, { label: __( 'Kind of answer', 'blocklify-ai' ), value: q.kind, options: kinds, onChange: put( 'kind' ) } ) ),
			el( components.TextControl, mix( next, { label: __( 'Question', 'blocklify-ai' ), value: q.label || '', onChange: put( 'label' ) } ) ),
			picks.indexOf( q.kind ) > -1 && el( components.TextareaControl, { __nextHasNoMarginBottom: true, label: __( 'Answers to choose from, one in each line', 'blocklify-ai' ), value: ( q.options || [] ).join( '\n' ), onChange: function ( value ) {
				props.put( { options: value.split( '\n' ) } );
			} } ),
			q.kind !== 'consent' && el( components.TextControl, mix( next, { label: __( 'Hint', 'blocklify-ai' ), value: q.hint || '', onChange: put( 'hint' ) } ) ),
			el( components.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Has to be answered', 'blocklify-ai' ), checked: !! q.need, onChange: put( 'need' ) } ),
			[ 'longtext', 'consent' ].indexOf( q.kind ) < 0 && el( components.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Half as wide', 'blocklify-ai' ), checked: !! q.half, onChange: put( 'half' ) } ),
			el( components.Flex, { justify: 'flex-start' },
				icon( 'arrow-up-alt2', __( 'Move up', 'blocklify-ai' ), function () {
					props.move( -1 );
				}, props.at === 0 ),
				icon( 'arrow-down-alt2', __( 'Move down', 'blocklify-ai' ), function () {
					props.move( 1 );
				}, props.at === props.count - 1 ),
				icon( 'trash', __( 'Remove', 'blocklify-ai' ), props.remove, props.count === 1 )
			)
		);
	};

	blocks.registerBlockType( 'blocklify-ai/form', {
		variations: about.starts.map( function ( start ) {
			return { name: start.name, title: start.title + ': ' + __( 'form', 'blocklify-ai' ), description: start.description, attributes: start.attributes, scope: [ 'inserter' ] };
		} ),
		edit: function ( props ) {
			var fresh = element.useState( -1 );
			var list = questions( props.attributes );
			var set = function ( name ) {
				return function ( value ) {
					var part = {};
					part[ name ] = value;
					props.setAttributes( part );
				};
			};
			var text = function ( name, label, help ) {
				return el( components.TextControl, mix( next, { label: label, help: help, value: props.attributes[ name ], onChange: set( name ) } ) );
			};
			return el( 'div', blockEditor.useBlockProps(),
				el( blockEditor.InspectorControls, null,
					el( components.PanelBody, { title: __( 'Form', 'blocklify-ai' ) },
						text( 'button', __( 'Button', 'blocklify-ai' ) ),
						el( components.TextareaControl, { __nextHasNoMarginBottom: true, label: __( 'Thanks after sending', 'blocklify-ai' ), value: props.attributes.thanks, onChange: set( 'thanks' ) } )
					),
					list.map( function ( q, i ) {
						return el( Question, { key: i, q: q, at: i, count: list.length, isNew: fresh[ 0 ] === i, put: function ( part ) {
							props.setAttributes( { fields: list.map( function ( x, n ) {
								return n === i ? mix( x, part ) : x;
							} ) } );
						}, move: function ( by ) {
							var moved = list.slice();
							moved.splice( i + by, 0, moved.splice( i, 1 )[ 0 ] );
							props.setAttributes( { fields: moved } );
						}, remove: function () {
							props.setAttributes( { fields: list.filter( function ( x, n ) {
								return n !== i;
							} ) } );
						} } );
					} ),
					el( components.PanelBody, null, el( components.Button, { variant: 'secondary', disabled: list.length > 19, onClick: function () {
						fresh[ 1 ]( list.length );
						props.setAttributes( { fields: list.concat( [ { kind: 'short', label: __( 'Your question', 'blocklify-ai' ) } ] ) } );
					} }, __( 'Add a question', 'blocklify-ai' ) ) ),
					el( components.PanelBody, { title: __( 'After somebody has sent it', 'blocklify-ai' ), initialOpen: false },
						text( 'formname', __( 'Name of this form', 'blocklify-ai' ), __( 'Only you see it. Messages are sorted by it.', 'blocklify-ai' ) ),
						text( 'mailto', __( 'Send the mail to', 'blocklify-ai' ), __( 'Empty: the address in the settings. Several are possible, with commas between them.', 'blocklify-ai' ) ),
						text( 'subject', __( 'Subject of the mail', 'blocklify-ai' ) ),
						text( 'goto', __( 'Address of a page of thanks', 'blocklify-ai' ), __( 'Empty: the text above. Only pages of this site.', 'blocklify-ai' ) ),
						el( components.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Send a copy to the sender', 'blocklify-ai' ), checked: props.attributes.copy, onChange: set( 'copy' ) } ),
						text( 'email', __( 'Your email address', 'blocklify-ai' ), __( 'Shown as a link if this plugin is ever removed.', 'blocklify-ai' ) )
					)
				),
				el( components.Disabled, null, el( ServerSideRender, { block: 'blocklify-ai/form', attributes: props.attributes, httpMethod: 'POST' } ) )
			);
		},
		save: function ( props ) {
			var email = props.attributes.email;
			return email ? el( 'p', null, el( 'a', { href: 'mailto:' + email }, email ) ) : null;
		},
	} );
}( window.wp.blocks, window.wp.element, window.wp.i18n, window.wp.blockEditor, window.wp.components, window.wp.serverSideRender.ServerSideRender || window.wp.serverSideRender ) );
