/* The list in the block editor. What it saves is a link to the list, for the day the plugin is gone. */
( function ( blocks, element, i18n, blockEditor, components, ServerSideRender ) {
	var el = element.createElement;
	var __ = i18n.__;
	var about = window.blocklifyAiLists || {};
	var lists = about.lists || [];
	/* Lists that were shown to visitors since this editor is open. */
	var made = {};

	blocks.registerBlockType( 'blocklify-ai/list', {
		supports: { html: false, align: [ 'wide', 'full' ], },
		edit: function ( props ) {
			var a = props.attributes;
			var redraw = element.useState( 0 );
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
				return el( 'div', blockEditor.useBlockProps(), el( components.Placeholder, { icon: 'list-view', label: __( 'List', 'mantrabrain-starter-sites' ), instructions: __( 'This website has no lists yet. Make one in the Blocklify studio, under Pages.', 'mantrabrain-starter-sites' ) } ) );
			}

			var shown = a.fields.length ? a.fields.filter( function ( key ) {
				return key !== '-';
			} ) : list.fields.filter( function ( field ) {
				return field.card;
			} ).map( function ( field ) {
				return field.key;
			} );

			return el( 'div', blockEditor.useBlockProps(),
				el( blockEditor.InspectorControls, null,
					el( components.PanelBody, { title: __( 'List', 'mantrabrain-starter-sites' ) }, el( 'div', { style: { display: 'grid', gap: 16 } },
						select( 'list', __( 'List', 'mantrabrain-starter-sites' ), lists.map( function ( one ) {
							return [ one.id, one.many ];
						} ), { onChange: function ( id ) {
							var next = lists.filter( function ( one ) {
								return one.id === id;
							} )[ 0 ];
							props.setAttributes( { list: id, group: 0, order: '', fields: [], link: next.url, linkText: next.many } );
						} } ),
						select( 'show', __( 'Layout', 'mantrabrain-starter-sites' ), [ [ 'cards', __( 'Cards', 'mantrabrain-starter-sites' ) ], [ 'rows', __( 'Rows', 'mantrabrain-starter-sites' ) ], [ 'table', __( 'Table', 'mantrabrain-starter-sites' ) ], [ 'lead', __( 'One large, others beside it', 'mantrabrain-starter-sites' ) ], [ 'find', __( 'Only a search field', 'mantrabrain-starter-sites' ) ] ] ),
						a.show !== 'find' && a.show !== 'lead' ? select( 'filters', __( 'Search and filters', 'mantrabrain-starter-sites' ), [ [ '', __( 'None', 'mantrabrain-starter-sites' ) ], [ 'top', __( 'Above the entries', 'mantrabrain-starter-sites' ) ], [ 'side', __( 'Beside the entries', 'mantrabrain-starter-sites' ) ] ] ) : null,
						a.show === 'cards' ? el( components.RangeControl, { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true, label: __( 'Columns', 'mantrabrain-starter-sites' ), min: 1, max: 4, value: a.columns, onChange: set( 'columns' ) } ) : null,
						a.show !== 'find' ? el( components.RangeControl, { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true, label: a.filters ? __( 'How many on a page', 'mantrabrain-starter-sites' ) : __( 'How many', 'mantrabrain-starter-sites' ), min: 1, max: 60, value: a.count, onChange: set( 'count' ) } ) : null
					) ),
					a.show !== 'find' ? el( components.PanelBody, { title: __( 'Which entries', 'mantrabrain-starter-sites' ), initialOpen: false }, el( 'div', { style: { display: 'grid', gap: 16 } },
						list.groups.length ? select( 'group', list.group, [ [ 0, __( 'All', 'mantrabrain-starter-sites' ) ] ].concat( list.groups.map( function ( one ) {
							return [ one.id, one.name ];
						} ) ), { onChange: function ( id ) {
							props.setAttributes( { group: Number( id ) } );
						} } ) : null,
						select( 'order', __( 'Order', 'mantrabrain-starter-sites' ), [ [ '', __( 'As set for the list', 'mantrabrain-starter-sites' ) ] ].concat( Object.keys( list.orders ).map( function ( key ) {
							return [ key, list.orders[ key ] ];
						} ) ) ),
						el( components.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Only recommended entries', 'mantrabrain-starter-sites' ), checked: a.star, onChange: set( 'star' ) } )
					) ) : null,
					a.show !== 'find' ? el( components.PanelBody, { title: __( 'Fields to show', 'mantrabrain-starter-sites' ), initialOpen: false }, list.fields.map( function ( field ) {
						return el( 'div', { key: field.key, style: { marginBottom: 8 } }, el( components.CheckboxControl, { __nextHasNoMarginBottom: true, label: field.label, checked: shown.indexOf( field.key ) >= 0, onChange: function ( on ) {
							var left = on ? shown.concat( [ field.key ] ) : shown.filter( function ( key ) {
								return key !== field.key;
							} );
							/* An empty list means "as set for the list", so "none" has a sign of its own. */
							props.setAttributes( { fields: left.length ? left : [ '-' ] } );
						} } ) );
					} ) ) : null
				),
				! list.live && ! made[ list.id ] ? el( components.Notice, { status: 'warning', isDismissible: false, actions: about.can ? [ { label: __( 'Show it to visitors', 'mantrabrain-starter-sites' ), onClick: function () {
					window.wp.apiFetch( { path: '/blocklify-ai/v1/lists/' + list.id, method: 'PUT', data: { live: true } } ).then( function () {
						made[ list.id ] = true;
						redraw[ 1 ]( redraw[ 0 ] + 1 );
					}, function ( e ) {
						window.wp.data.dispatch( 'core/notices' ).createErrorNotice( e.message, { type: 'snackbar' } );
					} );
				} } ] : [] }, __( 'Only you see this list so far. Visitors see nothing here.', 'mantrabrain-starter-sites' ) ) : null,
				el( components.Disabled, null, el( ServerSideRender, { block: 'blocklify-ai/list', attributes: a, httpMethod: 'POST' } ) )
			);
		},
		save: function ( props ) {
			var a = props.attributes;
			return a.link && a.linkText ? el( 'p', null, el( 'a', { href: a.link }, a.linkText ) ) : null;
		},
	} );
}( window.wp.blocks, window.wp.element, window.wp.i18n, window.wp.blockEditor, window.wp.components, window.wp.serverSideRender.ServerSideRender || window.wp.serverSideRender ) );
