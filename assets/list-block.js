/* The list in the block editor. What it saves is a link to the list, for the day the plugin is gone. */
( function ( blocks, element, i18n, blockEditor, components, ServerSideRender ) {
	var el = element.createElement;
	var __ = i18n.__;
	var lists = window.blocklifyAiLists || [];

	blocks.registerBlockType( 'blocklify-ai/list', {
		supports: { html: false, align: [ 'wide', 'full' ], inserter: lists.length > 0 },
		edit: function ( props ) {
			var a = props.attributes;
			var list = lists.filter( function ( one ) {
				return one.id === a.list;
			} )[ 0 ] || lists[ 0 ];
			var set = function ( name ) {
				return function ( value ) {
					var part = {};
					part[ name ] = value;
					props.setAttributes( part );
				};
			};
			var select = function ( name, label, options, more ) {
				return el( components.SelectControl, Object.assign( { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true, label: label, value: String( a[ name ] ), options: options.map( function ( one ) {
					return { value: String( one[ 0 ] ), label: one[ 1 ] };
				} ), onChange: set( name ) }, more || {} ) );
			};

			element.useEffect( function () {
				if ( ! a.list && list ) {
					props.setAttributes( { list: list.id, link: list.url, linkText: list.many } );
				}
			}, [] );

			if ( ! list ) {
				return el( 'div', blockEditor.useBlockProps(), el( components.Placeholder, { icon: 'list-view', label: __( 'List', 'blocklify-ai' ), instructions: __( 'This website has no lists yet. Make one in the Blocklify studio, under Pages.', 'blocklify-ai' ) } ) );
			}

			var shown = a.fields.length ? a.fields : list.fields.filter( function ( field ) {
				return field.card;
			} ).map( function ( field ) {
				return field.key;
			} );

			return el( 'div', blockEditor.useBlockProps(),
				el( blockEditor.InspectorControls, null,
					el( components.PanelBody, { title: __( 'List', 'blocklify-ai' ) }, el( 'div', { style: { display: 'grid', gap: 16 } },
						select( 'list', __( 'List', 'blocklify-ai' ), lists.map( function ( one ) {
							return [ one.id, one.many ];
						} ), { onChange: function ( id ) {
							var next = lists.filter( function ( one ) {
								return one.id === id;
							} )[ 0 ];
							props.setAttributes( { list: id, group: 0, order: '', fields: [], link: next.url, linkText: next.many } );
						} } ),
						select( 'show', __( 'Layout', 'blocklify-ai' ), [ [ 'cards', __( 'Cards', 'blocklify-ai' ) ], [ 'rows', __( 'Rows', 'blocklify-ai' ) ], [ 'table', __( 'Table', 'blocklify-ai' ) ], [ 'lead', __( 'One large, others beside it', 'blocklify-ai' ) ], [ 'find', __( 'Only a search field', 'blocklify-ai' ) ] ] ),
						a.show !== 'find' && a.show !== 'lead' ? select( 'filters', __( 'Search and filters', 'blocklify-ai' ), [ [ '', __( 'None', 'blocklify-ai' ) ], [ 'top', __( 'Above the entries', 'blocklify-ai' ) ], [ 'side', __( 'Beside the entries', 'blocklify-ai' ) ] ] ) : null,
						a.show === 'cards' ? el( components.RangeControl, { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true, label: __( 'Next to each other', 'blocklify-ai' ), min: 1, max: 4, value: a.columns, onChange: set( 'columns' ) } ) : null,
						a.show !== 'find' ? el( components.RangeControl, { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true, label: a.filters ? __( 'How many on a page', 'blocklify-ai' ) : __( 'How many', 'blocklify-ai' ), min: 1, max: 60, value: a.count, onChange: set( 'count' ) } ) : null
					) ),
					a.show !== 'find' ? el( components.PanelBody, { title: __( 'Which entries', 'blocklify-ai' ), initialOpen: false }, el( 'div', { style: { display: 'grid', gap: 16 } },
						list.groups.length ? select( 'group', list.group, [ [ 0, __( 'All', 'blocklify-ai' ) ] ].concat( list.groups.map( function ( one ) {
							return [ one.id, one.name ];
						} ) ), { onChange: function ( id ) {
							props.setAttributes( { group: Number( id ) } );
						} } ) : null,
						select( 'order', __( 'Order', 'blocklify-ai' ), [ [ '', __( 'As set for the list', 'blocklify-ai' ) ] ].concat( Object.keys( list.orders ).map( function ( key ) {
							return [ key, list.orders[ key ] ];
						} ) ) ),
						el( components.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Only recommended entries', 'blocklify-ai' ), checked: a.star, onChange: set( 'star' ) } )
					) ) : null,
					a.show !== 'find' ? el( components.PanelBody, { title: __( 'What stands on it', 'blocklify-ai' ), initialOpen: false }, list.fields.map( function ( field ) {
						return el( 'div', { key: field.key, style: { marginBottom: 8 } }, el( components.CheckboxControl, { __nextHasNoMarginBottom: true, label: field.label, checked: shown.indexOf( field.key ) >= 0, onChange: function ( on ) {
							props.setAttributes( { fields: on ? shown.concat( [ field.key ] ) : shown.filter( function ( key ) {
								return key !== field.key;
							} ) } );
						} } ) );
					} ) ) : null
				),
				el( components.Disabled, null, el( ServerSideRender, { block: 'blocklify-ai/list', attributes: a } ) )
			);
		},
		save: function ( props ) {
			var a = props.attributes;
			return a.link && a.linkText ? el( 'p', null, el( 'a', { href: a.link }, a.linkText ) ) : null;
		},
	} );
}( window.wp.blocks, window.wp.element, window.wp.i18n, window.wp.blockEditor, window.wp.components, window.wp.serverSideRender.ServerSideRender || window.wp.serverSideRender ) );
