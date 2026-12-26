/* The blocks of Blocklify in the block editor: ready arrangements, small blocks, and more settings for those of WordPress. */
( function ( wp ) {
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var C = wp.components;
	var E = wp.blockEditor;
	var SSR = wp.serverSideRender.ServerSideRender || wp.serverSideRender;
	var about = window.blocklifyAiBlocks || { ready: [], drawn: {}, icons: '', data: [], now: {}, fields: [], parts: [], networks: [] };
	var next = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };
	var mix = function ( a, b ) {
		return Object.assign( {}, a, b );
	};
	var template = function ( block ) {
		return [ block.name, block.attributes, block.innerBlocks.map( template ) ];
	};

	var SOURCE = 'blocklify-ai/data';
	var text = function ( label, value, onChange, more ) {
		return el( C.TextControl, mix( next, mix( { label: label, value: value, onChange: onChange }, more || {} ) ) );
	};

	/* ---- Icons ---- */

	var svg = function ( inner, size ) {
		return el( 'svg', { style: { fill: 'none' }, xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 24 24', width: size || 24, height: size || 24, fill: 'none', stroke: 'currentColor', strokeWidth: 1.75, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': true, focusable: false, dangerouslySetInnerHTML: { __html: inner } } );
	};
	/* The icons of our own blocks, in the green of Blocklify. */
	var drawn = function ( name ) {
		return about.drawn[ name ] ? { src: svg( about.drawn[ name ] ), foreground: '#0f7a55' } : undefined;
	};
	wp.hooks.addFilter( 'blocks.registerBlockType', 'blocklify-ai/icons', function ( settings, name ) {
		var icon = /^blocklify-ai\//.test( name ) && drawn( name.slice( 13 ) );
		return icon ? mix( settings, { icon: icon } ) : settings;
	} );

	/* Drawings of all icons, read once when the first one is needed. */
	var all = null;
	var waiting = null;
	var useIcons = function () {
		var state = wp.element.useState( all );
		wp.element.useEffect( function () {
			var here = true;
			if ( ! all ) {
				waiting = waiting || window.fetch( about.icons ).then( function ( r ) {
					return r.json();
				} ).then( function ( set ) {
					all = set;
					return set;
				} );
				waiting.then( function ( set ) {
					here && state[ 1 ]( set );
				}, function () {
					waiting = null;
				} );
			}
			return function () {
				here = false;
			};
		}, [] );
		return state[ 0 ];
	};
	var iconOf = function ( name ) {
		return ( String( name || '' ).match( /(?:^|\s)bk-pic-(?!disc(?:\s|$))([a-z0-9-]+)/ ) || [] )[ 1 ];
	};
	/* The rule that a page gets from the server, for the icon that was just chosen. */
	var Shape = function ( props ) {
		var set = useIcons();
		var icon = set && set.icons[ props.name ];
		return icon ? el( 'style', null, '.bk-pic-' + props.name + '{--bk-i:url("data:image/svg+xml,' + encodeURIComponent( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' + icon[ 0 ] + '</svg>' ) + '")}' ) : null;
	};

	/* ---- Ready arrangements of WordPress blocks ---- */

	var add = function () {
		about.ready.forEach( function ( row ) {
			var block = wp.blocks.parse( row.html )[ 0 ];
			if ( ! block || ! wp.blocks.getBlockType( block.name ) ) {
				return;
			}
			var inner = block.innerBlocks.map( template );
			/* Many themes leave no room between blocks. A section over the full width has its own. */
			var style = block.attributes.style || {};
			var room = block.attributes.align === 'full' || ( style.spacing && style.spacing.margin ) ? block.attributes : mix( block.attributes, { style: mix( style, { spacing: mix( style.spacing || {}, { margin: { top: '24px', bottom: '24px' } } ) } ) } );
			wp.blocks.registerBlockVariation( block.name, {
				name: 'blocklify-' + row.name,
				title: row.title,
				description: row.text,
				category: 'blocklify',
				icon: drawn( row.name ),
				keywords: [ 'blocklify' ].concat( row.words ),
				scope: [ 'inserter' ],
				attributes: room,
				innerBlocks: inner,
				example: { attributes: block.attributes, innerBlocks: block.innerBlocks, viewportWidth: 700 },
			} );
		} );
		/* So that the settings say "Icon", and not "Spacer". */
		wp.blocks.registerBlockVariation( 'core/spacer', { name: 'blocklify-pic', title: __( 'Icon', 'blocklify-ai' ), description: __( 'Choose another icon, and how large it is. Its colour is that of the text around it.', 'blocklify-ai' ), icon: drawn( 'icon' ), scope: [], attributes: { className: 'bk-pic bk-pic-star' }, isActive: function ( a ) {
			return !! iconOf( a.className );
		} } );
		wp.blocks.updateCategory && wp.blocks.updateCategory( 'blocklify', { icon: el( 'svg', { viewBox: '0 0 28 28', width: 20, height: 20, 'aria-hidden': true, focusable: false }, el( 'rect', { width: 28, height: 28, rx: 7, fill: '#0f7a55' } ), el( 'path', { d: 'M8 7h6.5a3.5 3.5 0 0 1 0 7H8zM8 14h8.5a3.5 3.5 0 0 1 0 7H8z', fill: 'none', stroke: '#fff', strokeWidth: 2.4, strokeLinejoin: 'round' } ) ) } );
		if ( ! wp.blocks.getBlockBindingsSource ) {
			return;
		}
		[
			[ 'core/paragraph', 'text', __( 'Dynamic text', 'blocklify-ai' ), __( 'Phone, opening hours, date, author, a field of an entry: WordPress fills it in when the page is read.', 'blocklify-ai' ), { content: 'fact:phone' } ],
			[ 'core/image', 'photo', __( 'Photo of the entry', 'blocklify-ai' ), __( 'Shows the photo of the article or product it stands on.', 'blocklify-ai' ), { url: 'entry:photo' } ],
		].forEach( function ( row ) {
			var bindings = {};
			Object.keys( row[ 4 ] ).forEach( function ( key ) {
				bindings[ key ] = { source: SOURCE, args: { key: row[ 4 ][ key ] } };
			} );
			wp.blocks.registerBlockVariation( row[ 0 ], { name: 'blocklify-' + row[ 1 ], title: row[ 2 ], description: row[ 3 ], category: 'blocklify', icon: drawn( row[ 1 ] ), keywords: [ 'blocklify', 'dynamic', 'custom field', 'meta' ], scope: [ 'inserter' ], attributes: { metadata: { bindings: bindings } } } );
		} );
	};
	/* The blocks of WordPress are registered when the editor starts, after this script. */
	var is_done = false;
	var ready = function () {
		if ( ! is_done && wp.blocks.getBlockType( 'core/group' ) && wp.blocks.getBlockType( 'core/query' ) ) {
			is_done = true;
			stop && stop();
			setTimeout( add, 0 );
		}
	};
	var stop = wp.data.subscribe( ready );
	ready();

	/* ---- Dynamic data ---- */

	var labelOf = function ( key ) {
		var row = about.data.filter( function ( one ) {
			return one[ 0 ] === key;
		} )[ 0 ];
		return row ? row[ 1 ] : String( key || '' ).replace( /^field:/, '' );
	};
	/* What a value says now, as far as the editor knows it. Otherwise its name in brackets. */
	var sample = function ( key, select, context ) {
		var type = context && context.postType;
		var id = context && context.postId;
		var store = select && select( 'core' );
		var post = store && type && id && /^(entry|field):/.test( key ) ? store.getEditedEntityRecord( 'postType', type, id ) : null;
		var value = about.now[ key ];
		if ( post ) {
			if ( key === 'entry:title' ) {
				value = post.title && post.title.raw !== undefined ? post.title.raw : post.title;
			} else if ( key === 'entry:excerpt' ) {
				value = post.excerpt && post.excerpt.raw !== undefined ? post.excerpt.raw : post.excerpt;
			} else if ( key === 'entry:link' ) {
				value = post.link;
			} else if ( key === 'entry:date' || key === 'entry:changed' ) {
				value = wp.date ? wp.date.dateI18n( wp.date.getSettings().formats.date, key === 'entry:date' ? post.date : post.modified ) : '';
			} else if ( key === 'entry:photo' ) {
				var media = post.featured_media ? store.getMedia ? store.getMedia( post.featured_media, { context: 'view' } ) : null : null;
				value = media ? media.source_url : '';
			} else if ( key.indexOf( 'field:' ) === 0 && post.meta && typeof post.meta[ key.slice( 6 ) ] === 'string' ) {
				value = post.meta[ key.slice( 6 ) ];
			}
		}
		return value ? String( value ) : '';
	};
	if ( wp.blocks.registerBlockBindingsSource ) {
		wp.blocks.registerBlockBindingsSource( {
			name: SOURCE,
			usesContext: [ 'postId', 'postType' ],
			getValues: function ( o ) {
				var values = {};
				Object.keys( o.bindings ).forEach( function ( name ) {
					var a = o.bindings[ name ].args || {};
					var value = sample( a.key, o.select, o.context );
					values[ name ] = name === 'content' || name === 'text' ? ( a.before || '' ) + ( value ? wp.escapeHtml ? wp.escapeHtml.escapeHTML( value ) : value : '[' + labelOf( a.key ) + ']' ) + ( a.after || '' ) : value || undefined;
				} );
				return values;
			},
		} );
	}

	var choices = function ( kind ) {
		var groups = {};
		about.data.forEach( function ( row ) {
			if ( row[ 3 ] === kind ) {
				( groups[ row[ 2 ] ] = groups[ row[ 2 ] ] || [] ).push( [ row[ 0 ], row[ 1 ] ] );
			}
		} );
		if ( about.fields.length ) {
			groups[ __( 'Fields of the entry', 'blocklify-ai' ) ] = about.fields.map( function ( key ) {
				return [ 'field:' + key, key ];
			} );
		}
		return groups;
	};
	/* Attributes that can be filled, by block. */
	var FILLED = {
		'core/paragraph': [ [ 'content', __( 'Text', 'blocklify-ai' ), 'text' ] ],
		'core/heading': [ [ 'content', __( 'Text', 'blocklify-ai' ), 'text' ] ],
		'core/button': [ [ 'text', __( 'Text', 'blocklify-ai' ), 'text' ], [ 'url', __( 'Link', 'blocklify-ai' ), 'url' ] ],
		'core/image': [ [ 'url', __( 'Picture', 'blocklify-ai' ), 'image' ] ],
	};

	var Filled = function ( props ) {
		var meta = props.attributes.metadata || {};
		var binds = meta.bindings || {};
		var isOn = false;
		var set = function ( name, args ) {
			var next = mix( binds, {} );
			delete next[ name ];
			if ( args ) {
				next[ name ] = { source: SOURCE, args: args };
			}
			var data = mix( meta, {} );
			delete data.bindings;
			if ( Object.keys( next ).length ) {
				data.bindings = next;
			}
			props.setAttributes( { metadata: Object.keys( data ).length ? data : undefined } );
		};
		var rows = FILLED[ props.name ].map( function ( row ) {
			var bind = binds[ row[ 0 ] ];
			if ( bind && bind.source !== SOURCE ) {
				return null;
			}
			var args = ( bind && bind.args ) || {};
			var groups = choices( row[ 2 ] );
			isOn = isOn || !! args.key;
			var word = function ( part, label ) {
				return text( label, args[ part ] || '', function ( v ) {
					var more = mix( args, {} );
					delete more[ part ];
					if ( v ) {
						more[ part ] = v;
					}
					set( row[ 0 ], more );
				} );
			};
			return el( 'div', { key: row[ 0 ], style: { display: 'grid', gap: 16, marginBottom: 16 } },
				el( C.SelectControl, mix( next, { label: row[ 1 ], value: args.key || '', onChange: function ( v ) {
					set( row[ 0 ], v ? mix( args, { key: v } ) : null );
				} } ),
					el( 'option', { value: '' }, __( 'What I write here', 'blocklify-ai' ) ),
					Object.keys( groups ).map( function ( name ) {
						return el( 'optgroup', { key: name, label: name }, groups[ name ].map( function ( one ) {
							return el( 'option', { key: one[ 0 ], value: one[ 0 ] }, one[ 1 ] );
						} ) );
					} )
				),
				args.key && row[ 2 ] === 'text' ? el( Fragment, null,
					word( 'before', __( 'Before it, such as "Price:"', 'blocklify-ai' ) ),
					word( 'after', __( 'After it, such as "per person"', 'blocklify-ai' ) ),
					word( 'other', __( 'When there is none', 'blocklify-ai' ) )
				) : null
			);
		} );
		return el( C.PanelBody, { title: __( 'Dynamic data', 'blocklify-ai' ), initialOpen: isOn }, rows, el( 'p', { style: { margin: 0, color: '#757575', fontSize: 12 } }, props.name === 'core/paragraph' || props.name === 'core/heading' ? __( 'WordPress fills it in when the page is read. For one word in a sentence, use "Dynamic word" in the toolbar.', 'blocklify-ai' ) : __( 'WordPress fills it in when the page is read.', 'blocklify-ai' ) ) );
	};

	/* One word in a sentence. */
	var R = wp.richText;
	var WORD = 'blocklify-ai/word';
	R.registerFormatType( WORD, {
		title: __( 'Dynamic word', 'blocklify-ai' ),
		tagName: 'span',
		className: 'bk-data',
		attributes: { key: 'data-bk-data', other: 'data-bk-other' },
		edit: function ( props ) {
			var state = wp.element.useState( false );
			var context = wp.data.useSelect( function ( select ) {
				var editor = select( 'core/editor' );
				return editor ? { postType: editor.getCurrentPostType(), postId: editor.getCurrentPostId() } : {};
			}, [] );
			var now = ( props.isActive && props.activeAttributes ) || {};
			var anchor = R.useAnchor( { editableContentElement: props.contentRef.current, settings: { name: WORD, tagName: 'span', className: 'bk-data', isActive: props.isActive } } );
			var groups = choices( 'text' );
			/* Where the word stands that the cursor is in. */
			var range = function () {
				var at = props.value.start;
				var has = function ( i ) {
					return ( props.value.formats[ i ] || [] ).some( function ( f ) {
						return f.type === WORD;
					} );
				};
				if ( ! props.isActive ) {
					return [ props.value.start, props.value.end ];
				}
				var from = has( at ) ? at : at - 1;
				var to = from;
				while ( from > 0 && has( from - 1 ) ) {
					from--;
				}
				while ( has( to ) ) {
					to++;
				}
				return [ from, to ];
			};
			var put = function ( key ) {
				var where = range();
				var words = sample( key, wp.data.select, context ) || '[' + labelOf( key ) + ']';
				var word = R.applyFormat( R.create( { text: words } ), { type: WORD, attributes: { key: key } }, 0, words.length );
				props.onChange( R.insert( props.value, word, where[ 0 ], where[ 1 ] ) );
				state[ 1 ]( false );
				props.onFocus();
			};
			var change = function ( other ) {
				var where = range();
				var attributes = { key: now.key };
				if ( other ) {
					attributes.other = other;
				}
				props.onChange( R.applyFormat( props.value, { type: WORD, attributes: attributes }, where[ 0 ], where[ 1 ] ) );
			};
			return el( Fragment, null,
				el( E.RichTextToolbarButton, { icon: svg( about.drawn.data ), title: __( 'Dynamic word', 'blocklify-ai' ), isActive: props.isActive, onClick: function () {
					state[ 1 ]( ! state[ 0 ] );
				} } ),
				state[ 0 ] && el( C.Popover, { anchor: anchor, placement: 'bottom', onClose: function () {
					state[ 1 ]( false );
				} }, el( 'div', { style: { width: 280, padding: 16, display: 'grid', gap: 16 } },
					el( C.SelectControl, mix( next, { label: __( 'What stands here', 'blocklify-ai' ), value: now.key || '', onChange: function ( v ) {
						v && put( v );
					} } ),
						el( 'option', { value: '' }, __( 'Choose one', 'blocklify-ai' ) ),
						Object.keys( groups ).map( function ( name ) {
							return el( 'optgroup', { key: name, label: name }, groups[ name ].map( function ( one ) {
								return el( 'option', { key: one[ 0 ], value: one[ 0 ] }, one[ 1 ] );
							} ) );
						} )
					),
					props.isActive && text( __( 'When there is none', 'blocklify-ai' ), now.other || '', change, { help: __( 'For example "friend" in place of a name.', 'blocklify-ai' ) } ),
					props.isActive && el( C.Button, { variant: 'secondary', isDestructive: true, onClick: function () {
						var where = range();
						props.onChange( R.remove( props.value, where[ 0 ], where[ 1 ] ) );
						state[ 1 ]( false );
						props.onFocus();
					} }, __( 'Remove', 'blocklify-ai' ) )
				) )
			);
		},
	} );

	/* ---- Small blocks ---- */

	var small = function ( name, saved, fields, empty ) {
		wp.blocks.registerBlockType( 'blocklify-ai/' + name, {
			edit: function ( props ) {
				var a = props.attributes;
				var set = function ( key, also ) {
					return function ( value ) {
						var part = {};
						part[ key ] = value;
						props.setAttributes( also ? mix( part, also( mix( a, part ) ) ) : part );
					};
				};
				return el( 'div', E.useBlockProps(),
					el( E.InspectorControls, null, el( C.PanelBody, null, fields( a, set ) ) ),
					a.textAlign !== undefined && el( E.BlockControls, { group: 'block' }, el( E.AlignmentControl, { value: a.textAlign, onChange: function ( v ) {
						props.setAttributes( { textAlign: v || '' } );
					} } ) ),
					( empty && empty( a ) ) || el( C.Disabled, null, el( SSR, { block: 'blocklify-ai/' + name, attributes: a, skipBlockSupportAttributes: true } ) )
				);
			},
			save: function ( props ) {
				return saved( props.attributes );
			},
		} );
	};
	small( 'countdown', function ( a ) {
		return a.note ? el( 'p', null, a.note ) : null;
	}, function ( a, set ) {
		var note = function ( b ) {
			var day = b.day ? new Date( b.day + 'T12:00:00Z' ).toLocaleDateString( document.documentElement.lang || undefined, { dateStyle: 'long', timeZone: 'UTC' } ) : '';
			return { note: ( b.label + ' ' + day ).trim() };
		};
		return el( Fragment, null,
			text( __( 'Day', 'blocklify-ai' ), a.day, set( 'day', note ), { type: 'date' } ),
			text( __( 'Time', 'blocklify-ai' ), a.time, set( 'time' ), { type: 'time' } ),
			text( __( 'Above it', 'blocklify-ai' ), a.label, set( 'label', note ) ),
			text( __( 'What stands there when the time is over', 'blocklify-ai' ), a.done, set( 'done' ), { help: __( 'Empty: the countdown goes away.', 'blocklify-ai' ) } )
		);
	} );
	small( 'map', function ( a ) {
		return a.link ? el( 'p', null, el( 'a', { href: a.link }, a.address ) ) : null;
	}, function ( a, set ) {
		return el( Fragment, null,
			text( __( 'Address', 'blocklify-ai' ), a.address, set( 'address', function ( b ) {
				return { link: b.address.trim() ? 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent( b.address.trim() ) : '' };
			} ) ),
			el( C.RangeControl, mix( next, { label: __( 'How close', 'blocklify-ai' ), min: 3, max: 20, value: a.zoom, onChange: set( 'zoom' ) } ) ),
			el( C.RangeControl, mix( next, { label: __( 'Height', 'blocklify-ai' ), min: 180, max: 900, step: 10, value: a.height, onChange: set( 'height' ) } ) )
		);
	} );
	small( 'share', function () {
		return null;
	}, function ( a, set ) {
		return el( Fragment, null,
			text( __( 'Before the links', 'blocklify-ai' ), a.label, set( 'label' ) ),
			about.networks.map( function ( n ) {
				return el( C.CheckboxControl, { __nextHasNoMarginBottom: true, key: n.value, label: n.label, checked: a.to.indexOf( n.value ) > -1, onChange: function ( on ) {
					set( 'to' )( on ? a.to.concat( n.value ) : a.to.filter( function ( x ) {
						return x !== n.value;
					} ) );
				} } );
			} )
		);
	} );
	small( 'contents', function () {
		return null;
	}, function ( a, set ) {
		return el( Fragment, null,
			text( __( 'Title', 'blocklify-ai' ), a.label, set( 'label' ), { placeholder: __( 'On this page', 'blocklify-ai' ) } ),
			el( C.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Smaller headings, too', 'blocklify-ai' ), checked: a.deep, onChange: set( 'deep' ) } )
		);
	} );

	small( 'plugin', function () {
		return null;
	}, function ( a, set ) {
		var known = about.parts.some( function ( one ) {
			return one.value === a.part;
		} );
		return el( C.SelectControl, mix( next, { label: __( 'What it shows', 'blocklify-ai' ), value: a.part, options: [ { value: '', label: __( 'Choose one', 'blocklify-ai' ) } ].concat( a.part && ! known ? [ { value: a.part, label: a.part } ] : [], about.parts ), onChange: set( 'part' ), help: about.parts.length ? '' : __( 'No plugin with forms is active here. The block "Form" of Blocklify needs none.', 'blocklify-ai' ) } ) );
	}, function ( a ) {
		return a.part ? null : el( C.Placeholder, { icon: svg( about.drawn.plugin ), label: __( 'From another plugin', 'blocklify-ai' ), instructions: about.parts.length ? __( 'Choose the form or the list in the settings of the block.', 'blocklify-ai' ) : __( 'No plugin with forms is active here. The block "Form" of Blocklify needs none.', 'blocklify-ai' ) } );
	} );

	/* ---- More settings for blocks of WordPress ---- */

	var RULE = /(?:^|\s)bk-(?:from-\d{8}|until-\d{8}|days-\d{1,7}|who-(?:in|out))(?=\s|$)/g;
	var read = function ( name ) {
		var when = {};
		( String( name || '' ).match( RULE ) || [] ).forEach( function ( one ) {
			var p = one.trim().split( '-' );
			when[ p[ 1 ] ] = p[ 2 ];
		} );
		return when;
	};
	var write = function ( name, when ) {
		return [ String( name || '' ).replace( RULE, '' ).trim() ].concat( [ 'from', 'until', 'days', 'who' ].filter( function ( k ) {
			return when[ k ];
		} ).map( function ( k ) {
			return 'bk-' + k + '-' + when[ k ];
		} ) ).filter( Boolean ).join( ' ' ) || undefined;
	};
	var dayName = function ( n ) {
		return new Intl.DateTimeFormat( document.documentElement.lang || undefined, { weekday: 'long', timeZone: 'UTC' } ).format( new Date( Date.UTC( 2024, 0, n ) ) );
	};

	var When = function ( props ) {
		var when = read( props.attributes.className );
		var set = function ( key, value ) {
			var part = {};
			part[ key ] = value;
			props.setAttributes( { className: write( props.attributes.className, mix( when, part ) ) } );
		};
		var date = function ( key, label ) {
			return text( label, ( when[ key ] || '' ).replace( /^(\d{4})(\d\d)(\d\d)$/, '$1-$2-$3' ), function ( v ) {
				set( key, ( v || '' ).replace( /-/g, '' ) );
			}, { type: 'date' } );
		};
		var days = when.days || '1234567';
		return el( C.PanelBody, { title: __( 'When it is shown', 'blocklify-ai' ), initialOpen: Object.keys( when ).length > 0 },
			date( 'from', __( 'From', 'blocklify-ai' ) ),
			date( 'until', __( 'Until, that day included', 'blocklify-ai' ) ),
			el( 'fieldset', { style: { marginBottom: 16 } }, [ 1, 2, 3, 4, 5, 6, 7 ].map( function ( n ) {
				var on = days.indexOf( n ) > -1;
				return el( C.CheckboxControl, { __nextHasNoMarginBottom: true, key: n, label: dayName( n ), checked: on, disabled: on && days.length === 1, onChange: function () {
					var list = on ? days.replace( String( n ), '' ) : ( days + n ).split( '' ).sort().join( '' );
					set( 'days', list.length === 7 ? '' : list );
				} } );
			} ) ),
			el( C.SelectControl, mix( next, { label: __( 'Who sees it', 'blocklify-ai' ), value: when.who || '', options: [ { value: '', label: __( 'Everybody', 'blocklify-ai' ) }, { value: 'in', label: __( 'Logged in', 'blocklify-ai' ) }, { value: 'out', label: __( 'Not logged in', 'blocklify-ai' ) } ], onChange: function ( v ) {
				set( 'who', v );
			}, help: __( 'The editor always shows the block. It follows the clock of your site.', 'blocklify-ai' ) } ) )
		);
	};

	var topics = [ [ 'popular', __( 'Popular', 'blocklify-ai' ) ], [ 'shop', __( 'Shop and money', 'blocklify-ai' ) ], [ 'work', __( 'Work and contact', 'blocklify-ai' ) ], [ 'food', __( 'Food', 'blocklify-ai' ) ], [ 'travel', __( 'Travel', 'blocklify-ai' ) ], [ 'home', __( 'House and tools', 'blocklify-ai' ) ], [ 'health', __( 'Health and sport', 'blocklify-ai' ) ], [ 'people', __( 'People', 'blocklify-ai' ) ], [ 'nature', __( 'Nature', 'blocklify-ai' ) ], [ 'learn', __( 'Learning and art', 'blocklify-ai' ) ], [ 'tech', __( 'Technology', 'blocklify-ai' ) ], [ 'signs', __( 'Arrows and signs', 'blocklify-ai' ) ], [ 'all', __( 'All', 'blocklify-ai' ) ] ];
	var Picker = function ( props ) {
		var set = useIcons();
		var find = wp.element.useState( '' );
		var topic = wp.element.useState( 'popular' );
		var most = wp.element.useState( 160 );
		var names = [];
		if ( set ) {
			var words = find[ 0 ].toLowerCase().split( /\s+/ ).filter( Boolean );
			names = words.length ? Object.keys( set.icons ).filter( function ( n ) {
				return words.every( function ( w ) {
					return n.indexOf( w ) > -1 || ( ' ' + set.icons[ n ][ 2 ] ).indexOf( ' ' + w ) > -1;
				} );
			} ).sort( function ( a, b ) {
				return ( b.indexOf( words[ 0 ] ) === 0 ) - ( a.indexOf( words[ 0 ] ) === 0 ) || a.length - b.length;
			} ) : topic[ 0 ] === 'popular' ? set.popular : Object.keys( set.icons ).filter( function ( n ) {
				return topic[ 0 ] === 'all' || set.icons[ n ][ 1 ] === topic[ 0 ];
			} );
		}
		return el( C.Modal, { title: __( 'Choose an icon', 'blocklify-ai' ), onRequestClose: props.onClose, size: 'large' },
			el( 'div', { style: { display: 'grid', gap: 16, minHeight: 420, alignContent: 'start' } },
				el( C.SearchControl, { __nextHasNoMarginBottom: true, label: __( 'Search', 'blocklify-ai' ), placeholder: __( 'For example: coffee, delivery, heart', 'blocklify-ai' ), value: find[ 0 ], onChange: function ( v ) {
					find[ 1 ]( v );
					most[ 1 ]( 160 );
				} } ),
				! find[ 0 ] && el( 'div', { style: { display: 'flex', flexWrap: 'wrap', gap: 6 }, role: 'group', 'aria-label': __( 'Topic', 'blocklify-ai' ) }, topics.map( function ( one ) {
					return el( C.Button, { key: one[ 0 ], size: 'compact', variant: topic[ 0 ] === one[ 0 ] ? 'primary' : 'secondary', 'aria-pressed': topic[ 0 ] === one[ 0 ], onClick: function () {
						topic[ 1 ]( one[ 0 ] );
						most[ 1 ]( 160 );
					} }, one[ 1 ] );
				} ) ),
				! set && el( C.Spinner ),
				set && find[ 0 ] && ! names.length && el( 'p', null, __( 'No icon has this word. The names are English: try another one, such as "truck" for delivery.', 'blocklify-ai' ) ),
				el( 'div', { style: { display: 'grid', gridTemplateColumns: 'repeat(auto-fill,minmax(48px,1fr))', gap: 4 } }, names.slice( 0, most[ 0 ] ).map( function ( n ) {
					return el( C.Button, { key: n, label: n.replace( /-/g, ' ' ), showTooltip: true, isPressed: n === props.value, style: { width: '100%', height: 48, justifyContent: 'center' }, onClick: function () {
						props.onPick( n );
						props.onClose();
					} }, svg( set.icons[ n ][ 0 ] ) );
				} ) ),
				names.length > most[ 0 ] && el( C.Button, { variant: 'secondary', style: { justifySelf: 'center' }, onClick: function () {
					most[ 1 ]( most[ 0 ] + 320 );
				} }, __( 'Show more', 'blocklify-ai' ) )
			)
		);
	};

	/* The spacer of WordPress changes its size by itself in a row, so an icon is drawn here. */
	var Pic = function ( props ) {
		return el( 'div', E.useBlockProps( { style: { height: props.attributes.height || '40px' } } ) );
	};

	var Icons = function ( props ) {
		var name = props.attributes.className;
		var now = iconOf( name );
		var disc = /(?:^|\s)bk-pic-disc(?:\s|$)/.test( name );
		var open = wp.element.useState( false );
		var set = useIcons();
		var put = function ( icon, round ) {
			props.setAttributes( { className: [ 'bk-pic', 'bk-pic-' + icon, round ? 'bk-pic-disc' : '' ].concat( name.split( /\s+/ ).filter( function ( c ) {
				return ! /^bk-pic/.test( c );
			} ) ).filter( Boolean ).join( ' ' ) } );
		};
		var choose = function () {
			open[ 1 ]( true );
		};
		return el( Fragment, null,
			el( E.BlockControls, { group: 'other' }, el( C.ToolbarButton, { onClick: choose }, __( 'Change icon', 'blocklify-ai' ) ) ),
			el( E.InspectorControls, null, el( C.PanelBody, { title: __( 'Icon', 'blocklify-ai' ) }, el( 'div', { style: { display: 'grid', gap: 16 } },
				el( C.Button, { variant: 'secondary', onClick: choose, style: { height: 56, gap: 12, justifyContent: 'flex-start' } }, set && set.icons[ now ] ? svg( set.icons[ now ][ 0 ], 28 ) : null, el( 'span', null, __( 'Change icon', 'blocklify-ai' ) ) ),
				el( C.RangeControl, mix( next, { label: __( 'Size', 'blocklify-ai' ), min: 16, max: 240, value: parseInt( props.attributes.height, 10 ) || 40, onChange: function ( v ) {
					props.setAttributes( { height: v + 'px' } );
				} } ) ),
				el( C.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'On a coloured ground', 'blocklify-ai' ), checked: disc, onChange: function ( v ) {
					put( now, v );
				} } )
			) ) ),
			open[ 0 ] && el( Picker, { value: now, onPick: function ( icon ) {
				put( icon, disc );
			}, onClose: function () {
				open[ 1 ]( false );
			} } )
		);
	};

	wp.hooks.addFilter( 'editor.BlockEdit', 'blocklify-ai/more', wp.compose.createHigherOrderComponent( function ( Edit ) {
		return function ( props ) {
			var pic = props.name === 'core/spacer' && iconOf( props.attributes.className );
			var more = props.isSelected && (
				( [ 'core/group', 'core/cover' ].indexOf( props.name ) > -1 && el( When, props ) ) ||
				( FILLED[ props.name ] && wp.blocks.getBlockBindingsSource && el( Filled, props ) )
			);
			return pic || more ? el( Fragment, null,
				pic && el( Shape, { name: pic } ),
				pic ? el( Pic, props ) : el( Edit, props ),
				pic && props.isSelected && el( Icons, props ),
				more && el( E.InspectorControls, null, more )
			) : el( Edit, props );
		};
	}, 'withBlocklify' ) );
}( window.wp ) );
