/* The fields of an entry: in the sidebar of the block editor, or in a box of the classic editor. */
( function ( wp, data ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var C = wp.components;
	var images = data.images;
	var wide = { width: '100%' };

	function choose( many, now, done ) {
		var frame = wp.media( { title: many ? __( 'Choose photos', 'mantrabrain-starter-sites' ) : __( 'Choose a photo', 'mantrabrain-starter-sites' ), library: { type: 'image' }, multiple: many ? 'add' : false } );
		frame.on( 'open', function () {
			frame.state().get( 'selection' ).add( now.map( function ( id ) {
				var one = wp.media.attachment( id );
				one.fetch();
				return one;
			} ) );
		} );
		frame.on( 'select', function () {
			done( frame.state().get( 'selection' ).map( function ( one ) {
				var file = one.toJSON();
				images[ file.id ] = file.sizes && file.sizes.thumbnail ? file.sizes.thumbnail.url : file.url;
				return file.id;
			} ) );
		} );
		frame.open();
	}

	function Photos( props ) {
		var many = props.field.type === 'gallery';
		var ids = many ? props.value || [] : ( props.value ? [ Number( props.value ) ] : [] );
		var set = function ( next ) {
			props.onChange( many ? next : ( next[ 0 ] ? String( next[ 0 ] ) : '' ) );
		};
		return el( C.BaseControl, { __nextHasNoMarginBottom: true, id: 'mantrio-f-' + props.field.key, label: props.field.label },
			ids.length ? el( 'div', { style: { display: 'flex', flexWrap: 'wrap', gap: 6, marginBottom: 8 } }, ids.map( function ( id, i ) {
				return el( 'span', { key: id, style: { position: 'relative', display: 'block', width: 72, height: 72 } },
					el( 'img', { src: images[ id ] || '', alt: '', style: { width: 72, height: 72, objectFit: 'cover', borderRadius: 4, display: 'block' } } ),
					el( 'button', {
						type: 'button',
						'aria-label': __( 'Remove this photo', 'mantrabrain-starter-sites' ) + ' ' + ( i + 1 ),
						style: { position: 'absolute', top: 3, right: 3, width: 24, height: 24, border: 0, borderRadius: 12, background: '#1e1e1e', color: '#fff', cursor: 'pointer', lineHeight: '22px', padding: 0, fontSize: 16 },
						onClick: function () {
							set( ids.filter( function ( one ) {
								return one !== id;
							} ) );
						},
					}, el( 'svg', { width: 14, height: 14, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 2.5, strokeLinecap: 'round', 'aria-hidden': true, focusable: false, style: { display: 'block', margin: 'auto' } }, el( 'path', { d: 'M18 6 6 18M6 6l12 12' } ) ) )
				);
			} ) ) : null,
			el( 'div', null, el( C.Button, { id: 'mantrio-f-' + props.field.key, variant: 'secondary', onClick: function () {
				choose( many, ids, set );
			} }, many ? ( ids.length ? __( 'Add or change photos', 'mantrabrain-starter-sites' ) : __( 'Choose photos', 'mantrabrain-starter-sites' ) ) : ( ids.length ? __( 'Change the photo', 'mantrabrain-starter-sites' ) : __( 'Choose a photo', 'mantrabrain-starter-sites' ) ) ) )
		);
	}

	function Field( props ) {
		var field = props.field;
		var value = props.value;
		var set = props.onChange;
		var base = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true, label: field.label, value: value || '', onChange: set };
		var types = { price: 'text', number: 'text', date: 'date', link: 'url', email: 'email', phone: 'tel' };

		switch ( field.type ) {
			case 'long':
				return el( C.TextareaControl, { __nextHasNoMarginBottom: true, label: field.label, value: value || '', onChange: set, rows: 4 } );
			case 'yes':
				return el( C.ToggleControl, { __nextHasNoMarginBottom: true, label: field.label, checked: !! value, onChange: function ( on ) {
					set( on ? '1' : '' );
				} } );
			case 'choice':
				return el( C.SelectControl, Object.assign( base, { options: [ { value: '', label: '–' } ].concat( field.choices.map( function ( one ) {
					return { value: one, label: one };
				} ) ) } ) );
			case 'choices':
				return el( 'fieldset', null,
					el( 'legend', { style: { marginBottom: 8, fontSize: 11, fontWeight: 500, textTransform: 'uppercase' } }, field.label ),
					field.choices.map( function ( one ) {
						var now = value || [];
						return el( 'div', { key: one, style: { marginBottom: 6 } }, el( C.CheckboxControl, { __nextHasNoMarginBottom: true, label: one, checked: now.indexOf( one ) >= 0, onChange: function ( on ) {
							set( field.choices.filter( function ( choice ) {
								return choice === one ? on : now.indexOf( choice ) >= 0;
							} ) );
						} } ) );
					} )
				);
			case 'photo':
			case 'gallery':
				return el( Photos, props );
			default:
				if ( field.type === 'price' ) {
					base.label += ' (' + data.currency + ( field.unit ? ' ' + field.unit : '' ) + ')';
				} else if ( field.unit ) {
					base.label += ' (' + field.unit + ')';
				}
				return el( C.TextControl, Object.assign( base, { type: types[ field.type ] || 'text' }, field.type === 'price' || field.type === 'number' ? { inputMode: 'decimal' } : {} ) );
		}
	}

	function Fields( props ) {
		return el( 'div', { style: { display: 'grid', gridTemplateColumns: props.columns ? 'repeat(auto-fit,minmax(240px,1fr))' : 'minmax(0,1fr)', gap: 16, alignItems: 'start' } },
			data.fields.map( function ( field ) {
				return el( 'div', { key: field.key, style: props.columns && [ 'long', 'gallery' ].indexOf( field.type ) >= 0 ? { gridColumn: '1/-1' } : wide }, el( Field, { field: field, value: props.values[ field.key ], onChange: function ( value ) {
					props.onChange( field.key, value );
				} } ) );
			} ),
			el( C.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Recommended', 'mantrabrain-starter-sites' ), help: __( 'Stands in sections that show recommended entries.', 'mantrabrain-starter-sites' ), checked: !! props.star, onChange: props.onStar } )
		);
	}

	/* Classic editor. */
	function Box() {
		var state = wp.element.useState( { values: data.values, star: data.star } );
		var now = state[ 0 ];
		wp.element.useEffect( function () {
			document.getElementById( 'mantrio-entry-values' ).value = JSON.stringify( now );
		}, [ now ] );
		return el( 'div', { style: { padding: '10px 0' } }, el( Fields, {
			columns: true,
			values: now.values,
			star: now.star,
			onChange: function ( key, value ) {
				state[ 1 ]( function ( old ) {
					var values = Object.assign( {}, old.values );
					values[ key ] = value;
					return { values: values, star: old.star };
				} );
			},
			onStar: function ( on ) {
				state[ 1 ]( function ( old ) {
					return { values: old.values, star: on ? '1' : '' };
				} );
			},
		} ) );
	}

	/* Block editor. */
	var Sidebar = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || ( wp.editPost && wp.editPost.PluginDocumentSettingPanel );

	function Panel() {
		var meta = wp.coreData.useEntityProp( 'postType', data.type, 'meta' );
		var now = meta[ 0 ] || {};
		var set = function ( key, value ) {
			var next = Object.assign( {}, now );
			next[ key ] = value;
			meta[ 1 ]( next );
		};
		// WordPress keeps panels of plugins closed. The facts are what an entry is about, so they open once.
		wp.element.useEffect( function () {
			var name = 'mantrio-entry/mantrio-entry';
			var is = wp.data.select( 'core/editor' );
			try {
				if ( ! window.localStorage.getItem( 'mantrio-entry-open' ) && is.isEditorPanelOpened && ! is.isEditorPanelOpened( name ) ) {
					wp.data.dispatch( 'core/editor' ).toggleEditorPanelOpened( name );
				}
				window.localStorage.setItem( 'mantrio-entry-open', '1' );
			} catch ( e ) {} // Without storage it stays as WordPress has it.
		}, [] );
		var values = {};
		data.fields.forEach( function ( field ) {
			values[ field.key ] = now[ 'mantrio_' + field.key ];
		} );
		return el( Sidebar, { name: 'mantrio-entry', title: data.title, initialOpen: true }, el( Fields, {
			values: values,
			star: now._mantrio_star,
			onChange: function ( key, value ) {
				set( 'mantrio_' + key, value );
			},
			onStar: function ( on ) {
				set( '_mantrio_star', on ? '1' : '' );
			},
		} ) );
	}

	var box = document.getElementById( 'mantrio-entry-fields' );

	if ( wp.plugins && Sidebar ) {
		wp.plugins.registerPlugin( 'mantrio-entry', { render: Panel, icon: null } );
	} else if ( box ) {
		if ( wp.element.createRoot ) {
			wp.element.createRoot( box ).render( el( Box ) );
		} else {
			wp.element.render( el( Box ), box );
		}
	}
}( window.wp, window.mantrioEntry ) );
