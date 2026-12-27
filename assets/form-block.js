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

	var said = function ( words ) {
		return el( 'p', { style: { margin: '-8px 0 16px', color: '#a4400e', fontSize: 12 } }, words );
	};
	var Question = function ( props ) {
		var box = element.useRef();
		/* Who adds a question goes on in it. */
		element.useEffect( function () {
			var field = props.isNew && box.current && box.current.querySelector( 'input' );
			field && field.focus();
			field && field.select();
		}, [] );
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
		return el( components.PanelBody, { ref: box, title: q.label || about.kinds[ q.kind ], initialOpen: !! props.isNew },
			el( components.SelectControl, mix( next, { label: __( 'Kind of answer', 'blocklify-ai' ), value: q.kind, options: kinds, onChange: put( 'kind' ) } ) ),
			el( components.TextControl, mix( next, { label: __( 'Question', 'blocklify-ai' ), value: q.label || '', onChange: put( 'label' ) } ) ),
			picks.indexOf( q.kind ) > -1 && el( components.TextareaControl, { __nextHasNoMarginBottom: true, label: __( 'Answers to choose from, one in each line', 'blocklify-ai' ), value: ( q.options || [] ).join( '\n' ), onChange: function ( value ) {
				props.put( { options: value.split( '\n' ) } );
			} } ),
			picks.indexOf( q.kind ) > -1 && ! ( q.options || [] ).join( '' ).trim() && said( __( 'Without answers nobody can choose anything. Write at least two.', 'blocklify-ai' ) ),
			q.kind !== 'consent' && el( components.TextControl, mix( next, { label: __( 'Hint', 'blocklify-ai' ), value: q.hint || '', onChange: put( 'hint' ) } ) ),
			el( components.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Required', 'blocklify-ai' ), checked: !! q.need, onChange: put( 'need' ) } ),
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
			return { name: start.name, title: start.title, description: start.description, attributes: start.attributes, scope: [ 'inserter' ] };
		} ),
		edit: function ( props ) {
			var fresh = element.useState( -1 );
			var list = questions( props.attributes );
			/* Each question keeps its panel when it moves. */
			var ids = element.useRef( { next: 0, list: [] } );
			while ( ids.current.list.length < list.length ) {
				ids.current.list.push( ids.current.next++ );
			}
			ids.current.list.length = list.length;
			var wrong = String( props.attributes.mailto || '' ).split( ',' ).map( function ( one ) {
				return one.trim();
			} ).filter( function ( one ) {
				return one && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( one );
			} );
			var isForeign = false;
			try {
				isForeign = !! props.attributes.goto && new URL( props.attributes.goto, window.location.href ).host !== window.location.host;
			} catch ( e ) {
				isForeign = true;
			}
			var set = function ( name ) {
				return function ( value ) {
					var part = {};
					part[ name ] = value;
					props.setAttributes( part );
				};
			};
			var text = function ( name, label, help, more ) {
				return el( components.TextControl, mix( mix( next, more || {} ), { label: label, help: help, value: props.attributes[ name ], onChange: set( name ) } ) );
			};
			return el( 'div', blockEditor.useBlockProps(),
				el( blockEditor.InspectorControls, null,
					el( components.PanelBody, { title: __( 'Form', 'blocklify-ai' ) },
						text( 'button', __( 'Button', 'blocklify-ai' ), '', { placeholder: __( 'Send', 'blocklify-ai' ) } ),
						el( components.TextareaControl, { __nextHasNoMarginBottom: true, label: __( 'Thanks after sending', 'blocklify-ai' ), placeholder: __( 'Thank you. Your message has arrived, and we will answer soon.', 'blocklify-ai' ), value: props.attributes.thanks, onChange: set( 'thanks' ) } )
					),
					list.map( function ( q, i ) {
						return el( Question, { key: ids.current.list[ i ], q: q, at: i, count: list.length, isNew: fresh[ 0 ] === i, put: function ( part ) {
							props.setAttributes( { fields: list.map( function ( x, n ) {
								return n === i ? mix( x, part ) : x;
							} ) } );
						}, move: function ( by ) {
							ids.current.list.splice( i + by, 0, ids.current.list.splice( i, 1 )[ 0 ] );
							var moved = list.slice();
							moved.splice( i + by, 0, moved.splice( i, 1 )[ 0 ] );
							props.setAttributes( { fields: moved } );
						}, remove: function () {
							ids.current.list.splice( i, 1 );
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
						wrong.length > 0 && said( i18n.sprintf( /* translators: %s: what somebody has typed */ __( 'This is no email address, so nothing goes there: %s', 'blocklify-ai' ), wrong.join( ', ' ) ) ),
						text( 'subject', __( 'Subject of the mail', 'blocklify-ai' ) ),
						el( 'div', { style: { marginBottom: 16 } }, blockEditor.URLInput ? el( components.BaseControl, { __nextHasNoMarginBottom: true, label: __( 'Thank-you page', 'blocklify-ai' ), id: 'bk-goto', help: __( 'Empty: the text above. Write a word to find a page of this site.', 'blocklify-ai' ) }, el( blockEditor.URLInput, { value: props.attributes.goto, onChange: set( 'goto' ), disableSuggestions: false, isFullWidth: true, hasBorder: true, __nextHasNoMarginBottom: true } ) ) : text( 'goto', __( 'Thank-you page', 'blocklify-ai' ), __( 'Empty: the text above. Only pages of this site.', 'blocklify-ai' ) ) ),
						isForeign && said( __( 'This page is not on your site, so people see the text instead.', 'blocklify-ai' ) ),
						el( components.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Send a copy to the sender', 'blocklify-ai' ), checked: props.attributes.copy, onChange: set( 'copy' ) } ),
						el( components.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Add the sender to your newsletter', 'blocklify-ai' ), help: __( 'Choose the service in the settings of Blocklify, under Forms.', 'blocklify-ai' ), checked: props.attributes.news, onChange: set( 'news' ) } ),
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
