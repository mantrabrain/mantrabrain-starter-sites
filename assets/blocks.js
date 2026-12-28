/* The blocks of Mantrio in the block editor: ready arrangements, small blocks, and more settings for those of WordPress. */
( function ( wp ) {
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var C = wp.components;
	var E = wp.blockEditor;
	var SSR = wp.serverSideRender.ServerSideRender || wp.serverSideRender;
	var about = window.mantrioBlocks || { ready: [], drawn: {}, icons: '', data: [], now: {}, here: {}, post: 0, facts: '', fields: [], parts: [], networks: [] };
	var next = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };
	var mix = function ( a, b ) {
		return Object.assign( {}, a, b );
	};
	var template = function ( block ) {
		return [ block.name, block.attributes, block.innerBlocks.map( template ) ];
	};

	var SOURCE = 'mantrio/data';
	var text = function ( label, value, onChange, more ) {
		return el( C.TextControl, mix( next, mix( { label: label, value: value, onChange: onChange }, more || {} ) ) );
	};

	/* ---- Icons ---- */

	var svg = function ( inner, size ) {
		return el( 'svg', { style: { fill: 'none' }, xmlns: 'http://www.w3.org/2000/svg', viewBox: '0 0 24 24', width: size || 24, height: size || 24, fill: 'none', stroke: 'currentColor', strokeWidth: 1.75, strokeLinecap: 'round', strokeLinejoin: 'round', 'aria-hidden': true, focusable: false, dangerouslySetInnerHTML: { __html: inner } } );
	};
	/* The icons of our own blocks, in the green of Mantrio. */
	var drawn = function ( name ) {
		return about.drawn[ name ] ? { src: svg( about.drawn[ name ] ), foreground: '#0f7a55' } : undefined;
	};
	wp.hooks.addFilter( 'blocks.registerBlockType', 'mantrio/icons', function ( settings, name ) {
		var icon = /^mantrio\//.test( name ) && drawn( name.slice( 'mantrio/'.length ) );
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
		return ( String( name || '' ).match( /(?:^|\s)mantrio-pic-(?!disc(?:\s|$))([a-z0-9-]+)/ ) || [] )[ 1 ];
	};
	/* The rule that a page gets from the server, for the icon that was just chosen. */
	var Shape = function ( props ) {
		var set = useIcons();
		var icon = set && set.icons[ props.name ];
		return icon ? el( 'style', null, '.mantrio-pic-' + props.name + '{--mantrio-i:url("data:image/svg+xml,' + encodeURIComponent( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#000" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' + icon[ 0 ] + '</svg>' ) + '")}' ) : null;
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
			var room = block.attributes.align === 'full' ? block.attributes : mix( block.attributes, { style: mix( style, { spacing: mix( style.spacing || {}, { margin: { top: '24px', bottom: '24px' } } ) } ) } );
			/* So that the list of blocks says "Price", and not "Group". WordPress gives each query a number of its own. */
			room = mix( room, { metadata: mix( room.metadata || {}, { name: row.title.replace( / \(.*$/, '' ) } ) } );
			delete room.queryId;
			delete room.anchor;
			wp.blocks.registerBlockVariation( block.name, {
				name: 'mantrio-' + row.name,
				title: row.title,
				description: row.text,
				category: 'mantrio',
				icon: drawn( row.name ),
				keywords: [ 'mantrio' ].concat( row.words ),
				scope: [ 'inserter' ],
				attributes: room,
				innerBlocks: inner,
				example: { attributes: block.attributes, innerBlocks: block.innerBlocks, viewportWidth: 700 },
			} );
		} );
		/* So that the settings say "Icon", and not "Spacer". */
		wp.blocks.registerBlockVariation( 'core/spacer', { name: 'mantrio-pic', title: __( 'Icon', 'mantrabrain-starter-sites' ), description: __( 'Choose another icon, how large it is, and its colour.', 'mantrabrain-starter-sites' ), icon: drawn( 'icon' ), scope: [], attributes: { className: 'mantrio-pic mantrio-pic-star' }, isActive: function ( a ) {
			return !! iconOf( a.className );
		} } );
		wp.blocks.updateCategory && wp.blocks.updateCategory( 'mantrio', { icon: el( 'svg', { viewBox: '0 0 28 28', width: 20, height: 20, 'aria-hidden': true, focusable: false }, el( 'rect', { width: 28, height: 28, rx: 7, fill: '#0f7a55' } ),
			el( 'path', { d: 'M7.47 5A0.42 0.42 0 0 1 7.89 5L14 8.53L20.11 5A0.42 0.42 0 0 1 20.53 5L23.27 6.58A0.42 0.42 0 0 1 23.43 6.73L17.16 10.35L14 8.53L10.84 10.35L4.57 6.73A0.42 0.42 0 0 1 4.73 6.58z', fill: '#fff' } ),
			el( 'path', { d: 'M7.68 23.06A0.42 0.42 0 0 1 7.47 23L4.73 21.42A0.42 0.42 0 0 1 4.52 21.06L4.52 6.94A0.42 0.42 0 0 1 4.57 6.73L10.84 10.35L10.84 14L7.68 12.18zM20.32 23.06A0.42 0.42 0 0 1 20.11 23L17.37 21.42A0.42 0.42 0 0 1 17.16 21.06L17.16 14L20.32 12.18z', fill: '#d6ede3' } ),
			el( 'path', { d: 'M7.68 12.18L10.84 14L10.84 21.06A0.42 0.42 0 0 1 10.63 21.42L7.89 23A0.42 0.42 0 0 1 7.68 23.06zM20.32 12.18L17.16 14L17.16 10.35L23.43 6.73A0.42 0.42 0 0 1 23.48 6.94L23.48 21.06A0.42 0.42 0 0 1 23.27 21.42L20.53 23A0.42 0.42 0 0 1 20.32 23.06z', fill: '#7dc0a2' } ),
			el( 'path', { d: 'M14 12.18L10.84 10.35L14 8.53L17.16 10.35z', fill: '#ffe6b0' } ),
			el( 'path', { d: 'M10.84 10.35L14 12.18L14 15.76A0.42 0.42 0 0 1 13.79 15.7L10.84 14z', fill: '#ffc34d' } ),
			el( 'path', { d: 'M17.16 10.35L17.16 14L14.21 15.7A0.42 0.42 0 0 1 14 15.76L14 12.18z', fill: '#e0981a' } )
		) } );
		if ( ! wp.blocks.getBlockBindingsSource ) {
			return;
		}
		[
			[ 'core/paragraph', 'text', __( 'Dynamic text', 'mantrabrain-starter-sites' ), __( 'Phone, opening hours, date, author, a field of an entry: WordPress fills it in when the page is read.', 'mantrabrain-starter-sites' ), { content: 'fact:phone' } ],
			[ 'core/image', 'photo', __( 'Photo of the entry', 'mantrabrain-starter-sites' ), __( 'Shows the photo of the article or product it stands on.', 'mantrabrain-starter-sites' ), { url: 'entry:photo' } ],
		].forEach( function ( row ) {
			var bindings = {};
			Object.keys( row[ 4 ] ).forEach( function ( key ) {
				bindings[ key ] = { source: SOURCE, args: { key: row[ 4 ][ key ] } };
			} );
			wp.blocks.registerBlockVariation( row[ 0 ], { name: 'mantrio-' + row[ 1 ], title: row[ 2 ], description: row[ 3 ], category: 'mantrio-data', icon: drawn( row[ 1 ] ), keywords: [ 'mantrio', 'dynamic', 'custom field', 'meta' ], scope: [ 'inserter' ], attributes: { metadata: { bindings: bindings } } } );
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
				var media = post.featured_media ? store.getEntityRecord( 'postType', 'attachment', post.featured_media, { context: 'view' } ) : null;
				value = media ? media.source_url : '';
			} else if ( key.indexOf( 'field:' ) === 0 && post.meta && typeof post.meta[ key.slice( 6 ) ] === 'string' ) {
				value = post.meta[ key.slice( 6 ) ];
			}
		}
		/* Author, categories, protected fields: what they said when the editor was opened. */
		if ( ! value && ( ! id || id === about.post ) ) {
			value = about.here[ key ];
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
					values[ name ] = name === 'content' || name === 'text' ? value ? ( a.before || '' ) + ( wp.escapeHtml ? wp.escapeHtml.escapeHTML( value ) : value ) + ( a.after || '' ) : a.other || '[' + labelOf( a.key ) + ']' : value || undefined;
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
			groups[ __( 'Fields of the entry', 'mantrabrain-starter-sites' ) ] = about.fields.map( function ( key ) {
				return [ 'field:' + key, key ];
			} );
		}
		return groups;
	};
	/* Attributes that can be filled, by block. */
	var FILLED = {
		'core/paragraph': [ [ 'content', __( 'Text', 'mantrabrain-starter-sites' ), 'text' ] ],
		'core/heading': [ [ 'content', __( 'Text', 'mantrabrain-starter-sites' ), 'text' ] ],
		'core/button': [ [ 'text', __( 'Text', 'mantrabrain-starter-sites' ), 'text' ], [ 'url', __( 'Link', 'mantrabrain-starter-sites' ), 'url' ] ],
		'core/image': [ [ 'url', __( 'Picture', 'mantrabrain-starter-sites' ), 'image' ] ],
	};

	/* A fact nobody has written yet: visitors would see nothing. */
	var Missing = function ( props ) {
		var fact = { 'fact:call': 'fact:phone', 'fact:write': 'fact:email' }[ props.of ] || props.of;
		return /^fact:/.test( fact || '' ) && ! about.now[ fact ] ? el( C.Notice, { status: 'warning', isDismissible: false },
			wp.i18n.sprintf( /* translators: %s: for example Phone */ __( '%s: nothing is written yet, so visitors see nothing here.', 'mantrabrain-starter-sites' ), labelOf( fact ) ), ' ',
			about.facts ? el( 'a', { href: about.facts, target: '_blank', rel: 'noreferrer' }, __( 'Write it in the settings', 'mantrabrain-starter-sites' ) ) : __( 'An administrator writes it in the settings of Mantrio.', 'mantrabrain-starter-sites' )
		) : null;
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
					el( 'option', { value: '' }, __( 'What I write here', 'mantrabrain-starter-sites' ) ),
					Object.keys( groups ).map( function ( name ) {
						return el( 'optgroup', { key: name, label: name }, groups[ name ].map( function ( one ) {
							return el( 'option', { key: one[ 0 ], value: one[ 0 ] }, one[ 1 ] );
						} ) );
					} )
				),
				args.key && row[ 2 ] === 'text' ? el( Fragment, null,
					word( 'before', __( 'Before it, such as "Price:"', 'mantrabrain-starter-sites' ) ),
					word( 'after', __( 'After it, such as "per person"', 'mantrabrain-starter-sites' ) ),
					word( 'other', __( 'When there is none', 'mantrabrain-starter-sites' ) )
				) : null,
				el( Missing, { of: args.key } )
			);
		} );
		return el( C.PanelBody, { title: __( 'Dynamic data', 'mantrabrain-starter-sites' ), initialOpen: isOn }, rows, el( 'p', { style: { margin: 0, color: '#757575', fontSize: 12 } }, props.name === 'core/paragraph' || props.name === 'core/heading' ? __( 'WordPress fills it in when the page is read. For one word in a sentence, use "Dynamic word" in the toolbar.', 'mantrabrain-starter-sites' ) : __( 'WordPress fills it in when the page is read.', 'mantrabrain-starter-sites' ) ) );
	};

	/* One word in a sentence. */
	var R = wp.richText;
	var WORD = 'mantrio/word';
	R.registerFormatType( WORD, {
		title: __( 'Dynamic word', 'mantrabrain-starter-sites' ),
		tagName: 'span',
		className: 'mantrio-data',
		attributes: { key: 'data-mantrio-data', other: 'data-mantrio-other' },
		edit: function ( props ) {
			var state = wp.element.useState( false );
			var draft = wp.element.useState( { key: '', other: '' } );
			var context = wp.data.useSelect( function ( select ) {
				var editor = select( 'core/editor' );
				return editor ? { postType: editor.getCurrentPostType(), postId: editor.getCurrentPostId() } : {};
			}, [] );
			var now = ( props.isActive && props.activeAttributes ) || {};
			var anchor = R.useAnchor( { editableContentElement: props.contentRef.current, settings: { name: WORD, tagName: 'span', className: 'mantrio-data', isActive: props.isActive } } );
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
			/* Without the plugin this stays in the text, so the name of somebody who writes does not belong there. */
			var put = function ( key, other ) {
				var where = range();
				var words = key === 'visitor:name' ? other || __( 'friend', 'mantrabrain-starter-sites' ) : sample( key, wp.data.select, context ) || other || labelOf( key );
				var attributes = { key: key };
				if ( other ) {
					attributes.other = other;
				}
				var word = R.applyFormat( R.create( { text: words } ), { type: WORD, attributes: attributes }, 0, words.length );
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
				el( E.RichTextToolbarButton, { icon: svg( about.drawn.data, 20 ), title: __( 'Dynamic word', 'mantrabrain-starter-sites' ), isActive: props.isActive, onClick: function () {
					draft[ 1 ]( { key: '', other: '' } );
					state[ 1 ]( ! state[ 0 ] );
				} } ),
				state[ 0 ] && el( C.Popover, { anchor: anchor, placement: 'bottom-start', offset: 8, onClose: function () {
					state[ 1 ]( false );
				} }, el( 'div', { style: { width: 280, padding: 16, display: 'grid', gap: 16 } },
					el( C.SelectControl, mix( next, { label: __( 'What stands here', 'mantrabrain-starter-sites' ), value: props.isActive ? now.key || '' : draft[ 0 ].key, onChange: function ( v ) {
						if ( props.isActive ) {
							v && put( v, now.other );
						} else {
							draft[ 1 ]( mix( draft[ 0 ], { key: v } ) );
						}
					} } ),
						el( 'option', { value: '' }, __( 'Choose one', 'mantrabrain-starter-sites' ) ),
						Object.keys( groups ).map( function ( name ) {
							return el( 'optgroup', { key: name, label: name }, groups[ name ].map( function ( one ) {
								return el( 'option', { key: one[ 0 ], value: one[ 0 ] }, one[ 1 ] );
							} ) );
						} )
					),
					text( __( 'When there is none', 'mantrabrain-starter-sites' ), props.isActive ? now.other || '' : draft[ 0 ].other, props.isActive ? change : function ( v ) {
						draft[ 1 ]( mix( draft[ 0 ], { other: v } ) );
					}, { help: __( 'For example "friend" in place of a name.', 'mantrabrain-starter-sites' ) } ),
					el( Missing, { of: props.isActive ? now.key : draft[ 0 ].key } ),
					! props.isActive && el( C.Button, { variant: 'primary', disabled: ! draft[ 0 ].key, accessibleWhenDisabled: true, onClick: function () {
						put( draft[ 0 ].key, draft[ 0 ].other );
					} }, __( 'Insert', 'mantrabrain-starter-sites' ) ),
					props.isActive && el( C.Button, { variant: 'secondary', isDestructive: true, onClick: function () {
						var where = range();
						props.onChange( R.remove( props.value, where[ 0 ], where[ 1 ] ) );
						state[ 1 ]( false );
						props.onFocus();
					} }, __( 'Remove', 'mantrabrain-starter-sites' ) )
				) )
			);
		},
	} );

	/* ---- Small blocks ---- */

	var Nothing = function () {
		return el( C.Placeholder, { icon: svg( about.drawn.note ), label: __( 'Visitors see nothing here', 'mantrabrain-starter-sites' ), instructions: __( 'What this block shows is empty or not here any more. Choose something else in its settings.', 'mantrabrain-starter-sites' ) } );
	};
	/* An empty block asks for the one thing it needs. */
	var Ask = function ( props ) {
		var state = wp.element.useState( '' );
		var give = function ( e ) {
			e.preventDefault();
			state[ 0 ].trim() && props.onGive( state[ 0 ].trim() );
		};
		return el( C.Placeholder, { icon: svg( about.drawn[ props.icon ] ), label: props.title, instructions: props.about }, el( 'form', { onSubmit: give, style: { display: 'flex', flexWrap: 'wrap', gap: 8, alignItems: 'flex-end', width: '100%' } },
			el( 'div', { style: { flex: '1 1 220px', maxWidth: 420 } }, text( props.label, state[ 0 ], state[ 1 ], props.more ) ),
			el( C.Button, { type: 'submit', variant: 'primary', __next40pxDefaultSize: true, disabled: ! state[ 0 ].trim(), accessibleWhenDisabled: true }, __( 'Show it', 'mantrabrain-starter-sites' ) )
		) );
	};
	var small = function ( name, saved, fields, empty ) {
		wp.blocks.registerBlockType( 'mantrio/' + name, {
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
					( empty && empty( a, set, props ) ) || el( C.Disabled, null, el( SSR, { block: 'mantrio/' + name, attributes: a, httpMethod: 'POST', skipBlockSupportAttributes: true, EmptyResponsePlaceholder: Nothing } ) )
				);
			},
			save: function ( props ) {
				return saved( props.attributes );
			},
		} );
	};
	var countNote = function ( b ) {
		var day = b.day ? new Date( b.day + 'T12:00:00Z' ).toLocaleDateString( document.documentElement.lang || undefined, { dateStyle: 'long', timeZone: 'UTC' } ) : '';
		return { note: ( ( b.label || '' ) + ' ' + day ).trim() };
	};
	small( 'countdown', function ( a ) {
		return a.note ? el( 'p', null, a.note ) : null;
	}, function ( a, set ) {
		return el( Fragment, null,
			text( __( 'Day', 'mantrabrain-starter-sites' ), a.day, set( 'day', countNote ), { type: 'date' } ),
			text( __( 'Time', 'mantrabrain-starter-sites' ), a.time, set( 'time' ), { type: 'time', help: __( 'Empty is midnight. It follows the clock of your site.', 'mantrabrain-starter-sites' ) } ),
			text( __( 'Text above', 'mantrabrain-starter-sites' ), a.label, set( 'label', countNote ) ),
			text( __( 'Text when it is over', 'mantrabrain-starter-sites' ), a.done, set( 'done' ), { help: __( 'Empty: the countdown goes away.', 'mantrabrain-starter-sites' ) } ),
			el( C.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Numbers in boxes', 'mantrabrain-starter-sites' ), checked: a.look === 'boxes', onChange: function ( on ) {
				set( 'look' )( on ? 'boxes' : '' );
			} } ),
			el( C.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Seconds, too', 'mantrabrain-starter-sites' ), checked: a.seconds, onChange: set( 'seconds' ) } )
		);
	}, function ( a, set ) {
		return a.day ? null : el( Ask, { icon: 'countdown', title: __( 'Countdown', 'mantrabrain-starter-sites' ), about: __( 'Until which day does it count?', 'mantrabrain-starter-sites' ), label: __( 'Day', 'mantrabrain-starter-sites' ), more: { type: 'date' }, onGive: set( 'day', countNote ) } );
	} );
	var mapLink = function ( b ) {
		return { link: b.address.trim() ? 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent( b.address.trim() ) : '' };
	};
	small( 'map', function ( a ) {
		return a.link ? el( 'p', null, el( 'a', { href: a.link }, a.address ) ) : null;
	}, function ( a, set ) {
		return el( Fragment, null,
			text( __( 'Address', 'mantrabrain-starter-sites' ), a.address, set( 'address', mapLink ) ),
			el( C.RangeControl, mix( next, { label: __( 'Zoom', 'mantrabrain-starter-sites' ), min: 3, max: 20, value: a.zoom, onChange: set( 'zoom' ) } ) ),
			el( C.RangeControl, mix( next, { label: __( 'Height', 'mantrabrain-starter-sites' ), min: 180, max: 900, step: 10, value: a.height, onChange: set( 'height' ) } ) )
		);
	}, function ( a, set ) {
		return a.address.trim() ? null : el( Ask, { icon: 'map', title: __( 'Map', 'mantrabrain-starter-sites' ), about: __( 'Write the address as you would write it on a letter.', 'mantrabrain-starter-sites' ), label: __( 'Address', 'mantrabrain-starter-sites' ), onGive: set( 'address', mapLink ) } );
	} );
	/* A film that is loaded after a click. The photo in front is a normal image block. */
	wp.blocks.registerBlockType( 'mantrio/video', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = function ( key ) {
				return function ( value ) {
					var part = {};
					part[ key ] = value;
					props.setAttributes( part );
				};
			};
			var box = E.useBlockProps( { className: 'mantrio-video is-edited' } );
			var photo = E.useInnerBlocksProps( {}, { allowedBlocks: [ 'core/image' ], template: [ [ 'core/image', {} ] ], renderAppender: false } );
			var known = /^https?:\/\/(?:[a-z]+\.)?(?:youtube(?:-nocookie)?\.com|youtu\.be|vimeo\.com)\//i.test( a.url );
			return el( 'div', box,
				el( E.InspectorControls, null, el( C.PanelBody, null,
					text( __( 'Address of the video', 'mantrabrain-starter-sites' ), a.url, set( 'url' ), { type: 'url', help: __( 'From YouTube or Vimeo.', 'mantrabrain-starter-sites' ) } ),
					text( __( 'Title on the video', 'mantrabrain-starter-sites' ), a.title, set( 'title' ) )
				) ),
				! a.url.trim() ? el( Ask, { icon: 'video', title: __( 'Video that loads after a click', 'mantrabrain-starter-sites' ), about: __( 'Paste the address of a film on YouTube or Vimeo.', 'mantrabrain-starter-sites' ), label: __( 'Address of the video', 'mantrabrain-starter-sites' ), onGive: set( 'url' ) } ) : el( 'div', { className: 'mantrio-video__front' },
					el( 'p', { style: { margin: '0 0 10px' } }, '▶ ' + ( a.title || __( 'Play the video', 'mantrabrain-starter-sites' ) ) ),
					el( 'div', photo ),
					! known && el( C.Notice, { status: 'warning', isDismissible: false }, __( 'Only films from YouTube and Vimeo can wait for a click. Visitors see a link here. For others use the block "Embed" or "Video".', 'mantrabrain-starter-sites' ) )
				)
			);
		},
		save: function ( props ) {
			var a = props.attributes;
			return a.url ? el( Fragment, null, el( E.InnerBlocks.Content ), el( 'p', null, el( 'a', { href: a.url }, a.title || a.url ) ) ) : null;
		},
	} );
	small( 'share', function () {
		return null;
	}, function ( a, set ) {
		return el( Fragment, null,
			text( __( 'Text before the links', 'mantrabrain-starter-sites' ), a.label, set( 'label' ) ),
			el( C.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Signs in place of names', 'mantrabrain-starter-sites' ), checked: a.icons, onChange: set( 'icons' ) } ),
			el( 'fieldset', null, el( 'legend', { style: { marginBottom: 8, fontWeight: 500 } }, __( 'Share on', 'mantrabrain-starter-sites' ) ), about.networks.map( function ( n ) {
				return el( C.CheckboxControl, { __nextHasNoMarginBottom: true, key: n.value, label: n.label, checked: a.to.indexOf( n.value ) > -1, onChange: function ( on ) {
					set( 'to' )( on ? a.to.concat( n.value ) : a.to.filter( function ( x ) {
						return x !== n.value;
					} ) );
				} } );
			} ) )
		);
	}, function ( a ) {
		return a.to.length ? null : el( C.Placeholder, { icon: svg( about.drawn.share ), label: __( 'Share buttons', 'mantrabrain-starter-sites' ), instructions: __( 'Tick at least one network in the settings. Until then visitors see nothing here.', 'mantrabrain-starter-sites' ) } );
	} );
	/* The headings of the page as they are now. */
	var Headings = function ( props ) {
		var list = wp.data.useSelect( function ( select ) {
			var found = [];
			var walk = function ( blocks ) {
				blocks.forEach( function ( b ) {
					var level = b.name === 'core/heading' ? b.attributes.level || 2 : 0;
					if ( level === 2 || ( level === 3 && props.a.deep ) ) {
						var words = wp.richText.create( { html: String( b.attributes.content || '' ) } ).text.trim();
						words && found.push( level + words );
					}
					walk( b.innerBlocks );
				} );
			};
			walk( select( 'core/block-editor' ).getBlocks() );
			return found.join( '\n' );
		}, [ props.a.deep ] ).split( '\n' ).filter( Boolean );
		var rows = [];
		list.forEach( function ( one ) {
			if ( one[ 0 ] === '3' && rows.length ) {
				rows[ rows.length - 1 ][ 1 ].push( one.slice( 1 ) );
			} else {
				rows.push( [ one.slice( 1 ), [] ] );
			}
		} );
		return el( 'div', { className: 'mantrio-contents' }, el( 'p', null, props.a.label || __( 'On this page', 'mantrabrain-starter-sites' ) ), rows.length ? el( 'ol', null, rows.map( function ( row, i ) {
			return el( 'li', { key: i }, el( 'a', null, row[ 0 ] ), row[ 1 ].length > 0 && el( 'ul', null, row[ 1 ].map( function ( one, n ) {
				return el( 'li', { key: n }, el( 'a', null, one ) );
			} ) ) );
		} ) ) : el( 'p', { style: { fontWeight: 400 } }, __( 'The headings of the page stand here. As long as there are none, visitors do not see this box.', 'mantrabrain-starter-sites' ) ) );
	};
	small( 'contents', function () {
		return null;
	}, function ( a, set ) {
		return el( Fragment, null,
			text( __( 'Title', 'mantrabrain-starter-sites' ), a.label, set( 'label' ), { placeholder: __( 'On this page', 'mantrabrain-starter-sites' ) } ),
			el( C.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Smaller headings, too', 'mantrabrain-starter-sites' ), checked: a.deep, onChange: set( 'deep' ) } )
		);
	}, function ( a ) {
		return el( Headings, { a: a } );
	} );

	small( 'way', function () {
		return null;
	}, function () {
		return el( 'p', null, __( 'It fills itself in on every page. The front page does not show it.', 'mantrabrain-starter-sites' ) );
	} );

	/* The first block is the button, the rest stands in the window. */
	wp.blocks.registerBlockType( 'mantrio/window', {
		edit: function ( props ) {
			var box = E.useBlockProps( { className: 'mantrio-window is-edited' } );
			return el( Fragment, null,
				el( E.InspectorControls, null, el( C.PanelBody, null,
					text( __( 'Name of the window', 'mantrabrain-starter-sites' ), props.attributes.name, function ( v ) {
						props.setAttributes( { name: v } );
					}, { help: __( 'Read aloud when it opens. Empty: the words on the button.', 'mantrabrain-starter-sites' ) } )
				) ),
				el( 'div', E.useInnerBlocksProps( box, { template: [
					[ 'core/buttons', { lock: { remove: true, move: true } }, [ [ 'core/button', { text: __( 'More about it', 'mantrabrain-starter-sites' ) } ] ] ],
					[ 'core/heading', { level: 3, placeholder: __( 'Title of the window', 'mantrabrain-starter-sites' ) } ],
					[ 'core/paragraph', { placeholder: __( 'What stands in the window. Put any block here, for example a form.', 'mantrabrain-starter-sites' ) } ],
				] } ) )
			);
		},
		save: function () {
			return el( E.InnerBlocks.Content );
		},
	} );

	small( 'plugin', function () {
		return null;
	}, function ( a, set ) {
		var known = about.parts.some( function ( one ) {
			return one.value === a.part;
		} );
		return el( C.SelectControl, mix( next, { label: __( 'What it shows', 'mantrabrain-starter-sites' ), value: a.part, options: [ { value: '', label: __( 'Choose one', 'mantrabrain-starter-sites' ) } ].concat( a.part && ! known ? [ { value: a.part, label: a.part } ] : [], about.parts ), onChange: set( 'part' ), help: about.parts.length ? '' : __( 'No plugin with forms is active here. The block "Form" of Mantrio needs none.', 'mantrabrain-starter-sites' ) } ) );
	}, function ( a ) {
		return a.part ? null : el( C.Placeholder, { icon: svg( about.drawn.plugin ), label: __( 'From another plugin', 'mantrabrain-starter-sites' ), instructions: about.parts.length ? __( 'Choose the form or the list in the settings of the block.', 'mantrabrain-starter-sites' ) : __( 'No plugin with forms is active here. The block "Form" of Mantrio needs none.', 'mantrabrain-starter-sites' ) } );
	} );

	/* ---- More settings for blocks of WordPress ---- */

	var RULE = /(?:^|\s)mantrio-(?:from-\d{8}|until-\d{8}|days-\d{1,7}|who-(?:in|out))(?=\s|$)/g;
	/* Blocks that can be shown only at some times or to some people. */
	var TIMED = [ 'core/group', 'core/cover', 'core/columns', 'core/heading', 'core/paragraph', 'core/image', 'core/buttons', 'core/media-text', 'core/query', 'core/gallery', 'core/video', 'core/embed', 'mantrio/countdown', 'mantrio/map', 'mantrio/video', 'mantrio/share', 'mantrio/contents', 'mantrio/way', 'mantrio/window', 'mantrio/form', 'mantrio/list' ];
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
			return 'mantrio-' + k + '-' + when[ k ];
		} ) ).filter( Boolean ).join( ' ' ) || undefined;
	};
	var dayName = function ( n ) {
		return new Intl.DateTimeFormat( document.documentElement.lang || undefined, { weekday: 'long', timeZone: 'UTC' } ).format( new Date( Date.UTC( 2024, 0, n ) ) );
	};

	/* The same in a few words, for the note on the block. */
	var inWords = function ( when ) {
		var date = function ( v ) {
			return new Date( v.replace( /^(\d{4})(\d\d)(\d\d)$/, '$1-$2-$3' ) + 'T12:00:00Z' ).toLocaleDateString( document.documentElement.lang || undefined, { day: 'numeric', month: 'short', timeZone: 'UTC' } );
		};
		var words = [];
		when.from && words.push( wp.i18n.sprintf( /* translators: %s: day */ __( 'from %s', 'mantrabrain-starter-sites' ), date( when.from ) ) );
		when.until && words.push( wp.i18n.sprintf( /* translators: %s: day */ __( 'until %s', 'mantrabrain-starter-sites' ), date( when.until ) ) );
		when.days && words.push( when.days.split( '' ).map( function ( n ) {
			return new Intl.DateTimeFormat( document.documentElement.lang || undefined, { weekday: 'short', timeZone: 'UTC' } ).format( new Date( Date.UTC( 2024, 0, n ) ) );
		} ).join( ', ' ) );
		when.who && words.push( when.who === 'in' ? __( 'logged in', 'mantrabrain-starter-sites' ) : __( 'not logged in', 'mantrabrain-starter-sites' ) );
		return words.join( ' · ' );
	};
	var isNever = function ( when ) {
		return when.from && when.until && when.until < when.from;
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
		return el( C.PanelBody, { title: __( 'When it is shown', 'mantrabrain-starter-sites' ), initialOpen: Object.keys( when ).length > 0 },
			isNever( when ) && el( C.Notice, { status: 'warning', isDismissible: false }, __( 'Like this nobody ever sees it: the last day is before the first one.', 'mantrabrain-starter-sites' ) ),
			date( 'from', __( 'From', 'mantrabrain-starter-sites' ) ),
			date( 'until', __( 'Until, that day included', 'mantrabrain-starter-sites' ) ),
			el( 'fieldset', { style: { marginBottom: 16 } }, el( 'legend', { style: { marginBottom: 8, fontWeight: 500 } }, __( 'On these days', 'mantrabrain-starter-sites' ) ), [ 1, 2, 3, 4, 5, 6, 7 ].map( function ( n ) {
				var on = days.indexOf( n ) > -1;
				return el( C.CheckboxControl, { __nextHasNoMarginBottom: true, key: n, label: dayName( n ), checked: on, disabled: on && days.length === 1, onChange: function () {
					var list = on ? days.replace( String( n ), '' ) : ( days + n ).split( '' ).sort().join( '' );
					set( 'days', list.length === 7 ? '' : list );
				} } );
			} ) ),
			el( C.SelectControl, mix( next, { label: __( 'Who sees it', 'mantrabrain-starter-sites' ), value: when.who || '', options: [ { value: '', label: __( 'Everybody', 'mantrabrain-starter-sites' ) }, { value: 'in', label: __( 'Logged in', 'mantrabrain-starter-sites' ) }, { value: 'out', label: __( 'Guests', 'mantrabrain-starter-sites' ) } ], onChange: function ( v ) {
				set( 'who', v );
			}, help: __( 'The editor always shows the block. It follows the clock of your site.', 'mantrabrain-starter-sites' ) } ) )
		);
	};

	var topics = [ [ 'popular', __( 'Popular', 'mantrabrain-starter-sites' ) ], [ 'shop', __( 'Shop and money', 'mantrabrain-starter-sites' ) ], [ 'work', __( 'Work and contact', 'mantrabrain-starter-sites' ) ], [ 'food', __( 'Food', 'mantrabrain-starter-sites' ) ], [ 'travel', __( 'Travel', 'mantrabrain-starter-sites' ) ], [ 'home', __( 'House and tools', 'mantrabrain-starter-sites' ) ], [ 'health', __( 'Health and sport', 'mantrabrain-starter-sites' ) ], [ 'people', __( 'People', 'mantrabrain-starter-sites' ) ], [ 'nature', __( 'Nature', 'mantrabrain-starter-sites' ) ], [ 'learn', __( 'Learning and art', 'mantrabrain-starter-sites' ) ], [ 'tech', __( 'Technology', 'mantrabrain-starter-sites' ) ], [ 'signs', __( 'Arrows and signs', 'mantrabrain-starter-sites' ) ], [ 'all', __( 'All', 'mantrabrain-starter-sites' ) ] ];
	var Picker = function ( props ) {
		var set = useIcons();
		var find = wp.element.useState( '' );
		var topic = wp.element.useState( 'popular' );
		var most = wp.element.useState( 160 );
		var field = wp.element.useRef();
		wp.element.useEffect( function () {
			var wait = setTimeout( function () {
				field.current && field.current.focus();
			}, 60 );
			return function () {
				clearTimeout( wait );
			};
		}, [] );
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
		return el( C.Modal, { title: __( 'Choose an icon', 'mantrabrain-starter-sites' ), onRequestClose: props.onClose, size: 'large' },
			el( 'div', { style: { display: 'grid', gap: 16, minHeight: 420, alignContent: 'start' } },
				el( C.SearchControl, { ref: field, __nextHasNoMarginBottom: true, label: __( 'Search', 'mantrabrain-starter-sites' ), placeholder: __( 'For example: coffee, delivery, heart', 'mantrabrain-starter-sites' ), value: find[ 0 ], onChange: function ( v ) {
					find[ 1 ]( v );
					most[ 1 ]( 160 );
				} } ),
				! find[ 0 ] && el( 'div', { style: { display: 'flex', flexWrap: 'wrap', gap: 6 }, role: 'group', 'aria-label': __( 'Topic', 'mantrabrain-starter-sites' ) }, topics.map( function ( one ) {
					return el( C.Button, { key: one[ 0 ], size: 'compact', variant: topic[ 0 ] === one[ 0 ] ? 'primary' : 'secondary', 'aria-pressed': topic[ 0 ] === one[ 0 ], onClick: function () {
						topic[ 1 ]( one[ 0 ] );
						most[ 1 ]( 160 );
					} }, one[ 1 ] );
				} ) ),
				! set && el( C.Spinner ),
				set && find[ 0 ] && ! names.length && el( 'p', null, __( 'No icon has this word. The names are English: try another one, such as "truck" for delivery.', 'mantrabrain-starter-sites' ) ),
				el( 'div', { style: { display: 'grid', gridTemplateColumns: 'repeat(auto-fill,minmax(48px,1fr))', gap: 4 } }, names.slice( 0, most[ 0 ] ).map( function ( n ) {
					return el( C.Button, { key: n, label: n.replace( /-/g, ' ' ), showTooltip: true, isPressed: n === props.value, style: { width: '100%', height: 48, justifyContent: 'center' }, onClick: function () {
						props.onPick( n );
						props.onClose();
					} }, svg( set.icons[ n ][ 0 ] ) );
				} ) ),
				names.length > most[ 0 ] && el( C.Button, { variant: 'secondary', style: { justifySelf: 'center' }, onClick: function () {
					most[ 1 ]( most[ 0 ] + 320 );
				} }, __( 'Show more', 'mantrabrain-starter-sites' ) )
			)
		);
	};

	/* The spacer of WordPress changes its size by itself in a row, so an icon is drawn here. */
	var Pic = function ( props ) {
		return el( 'div', E.useBlockProps( { style: { height: props.attributes.height || '40px' } } ) );
	};

	/* An icon has the colour of the text around it: of the row it stands in alone. */
	var Colour = function ( props ) {
		var row = wp.data.useSelect( function ( select ) {
			var store = select( 'core/block-editor' );
			var id = store.getBlockRootClientId( props.id );
			return id && store.getBlockName( id ) === 'core/group' && store.getBlockOrder( id ).length === 1 ? id : '';
		}, [ props.id ] );
		var style = wp.data.useSelect( function ( select ) {
			return row ? select( 'core/block-editor' ).getBlockAttributes( row ).style : null;
		}, [ row ] ) || {};
		var update = wp.data.useDispatch( 'core/block-editor' ).updateBlockAttributes;
		var colors = E.useSettings ? E.useSettings( 'color.palette' )[ 0 ] : [];
		return row ? el( C.BaseControl, { __nextHasNoMarginBottom: true, id: 'mantrio-icon-colour' }, el( C.BaseControl.VisualLabel, null, __( 'Colour', 'mantrabrain-starter-sites' ) ), el( C.ColorPalette, { 'aria-label': __( 'Colour', 'mantrabrain-starter-sites' ), colors: colors || [], value: style.color && /^#/.test( style.color.text || '' ) ? style.color.text : undefined, onChange: function ( v ) {
			update( row, { textColor: undefined, style: mix( style, { color: mix( style.color || {}, { text: v || undefined } ) } ) } );
		} } ) ) : null;
	};

	var Icons = function ( props ) {
		var name = props.attributes.className;
		var now = iconOf( name );
		var disc = /(?:^|\s)mantrio-pic-disc(?:\s|$)/.test( name );
		var open = wp.element.useState( false );
		var set = useIcons();
		var put = function ( icon, round ) {
			props.setAttributes( { className: [ 'mantrio-pic', 'mantrio-pic-' + icon, round ? 'mantrio-pic-disc' : '' ].concat( name.split( /\s+/ ).filter( function ( c ) {
				return ! /^mantrio-pic/.test( c );
			} ) ).filter( Boolean ).join( ' ' ) } );
		};
		var choose = function () {
			open[ 1 ]( true );
		};
		return el( Fragment, null,
			el( E.BlockControls, { group: 'other' }, el( C.ToolbarButton, { onClick: choose }, __( 'Change icon', 'mantrabrain-starter-sites' ) ) ),
			el( E.InspectorControls, null, el( C.PanelBody, { title: __( 'Icon', 'mantrabrain-starter-sites' ) }, el( 'div', { style: { display: 'grid', gap: 16 } },
				el( C.Button, { variant: 'secondary', onClick: choose, style: { height: 56, gap: 12, justifyContent: 'flex-start' } }, set && set.icons[ now ] ? svg( set.icons[ now ][ 0 ], 28 ) : null, el( 'span', null, __( 'Change icon', 'mantrabrain-starter-sites' ) ) ),
				el( C.RangeControl, mix( next, { label: __( 'Size', 'mantrabrain-starter-sites' ), min: 16, max: 240, value: parseInt( props.attributes.height, 10 ) || 40, onChange: function ( v ) {
					props.setAttributes( { height: v + 'px' } );
				} } ) ),
				el( Colour, { id: props.clientId } ),
				el( C.ToggleControl, { __nextHasNoMarginBottom: true, label: __( 'Coloured background', 'mantrabrain-starter-sites' ), checked: disc, onChange: function ( v ) {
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

	/* Somebody selects the row, and means the icon in it. */
	var IconOfRow = function ( props ) {
		var child = wp.data.useSelect( function ( select ) {
			var inner = select( 'core/block-editor' ).getBlocks( props.clientId );
			return inner.length === 1 && inner[ 0 ].name === 'core/spacer' && iconOf( inner[ 0 ].attributes.className ) ? inner[ 0 ] : null;
		}, [ props.clientId ] );
		var update = wp.data.useDispatch( 'core/block-editor' ).updateBlockAttributes;
		return child ? el( Icons, { clientId: child.clientId, attributes: child.attributes, setAttributes: function ( part ) {
			update( child.clientId, part );
		} } ) : null;
	};

	/* One control for what is spread over several blocks: a bar, a rating, the tabs. */
	var Simple = function ( props ) {
		var name = String( props.attributes.className || '' );
		var kind = ( name.match( /(?:^|\s)mantrio-(level|rating|tabs)(?=\s|$)/ ) || [] )[ 1 ];
		var inner = wp.data.useSelect( function ( select ) {
			return kind ? select( 'core/block-editor' ).getBlocks( props.clientId ) : null;
		}, [ props.clientId, kind ] );
		var act = wp.data.useDispatch( 'core/block-editor' );
		if ( ! kind || ! inner || ! inner.length ) {
			return null;
		}
		var panel = function ( title, control ) {
			return el( E.InspectorControls, null, el( C.PanelBody, { title: title }, control ) );
		};
		if ( kind === 'level' ) {
			var bar = inner.filter( function ( b ) {
				return b.attributes.layout && /%$/.test( b.attributes.layout.contentSize || '' );
			} )[ 0 ];
			var row = inner[ 0 ].innerBlocks || [];
			var says = row[ row.length - 1 ];
			return bar ? panel( __( 'Progress bar', 'mantrabrain-starter-sites' ), el( C.RangeControl, mix( next, { label: __( 'Percent', 'mantrabrain-starter-sites' ), min: 0, max: 100, value: parseInt( bar.attributes.layout.contentSize, 10 ) || 0, onChange: function ( v ) {
				v = v || 0;
				act.updateBlockAttributes( bar.clientId, { layout: mix( bar.attributes.layout, { contentSize: v + '%' } ) } );
				if ( says && says.name === 'core/paragraph' && row.length > 1 ) {
					var old = String( says.attributes.content || '' );
					act.updateBlockAttributes( says.clientId, { content: /\d+\s*%/.test( old ) ? old.replace( /\d+\s*%/, v + '%' ) : v + '%' } );
				}
			} } ) ) ) : null;
		}
		if ( kind === 'rating' ) {
			var stars = inner[ 0 ];
			var text = String( stars.attributes.content || '' );
			return /^[★☆]+$/.test( text ) ? panel( __( 'Stars', 'mantrabrain-starter-sites' ), el( C.RangeControl, mix( next, { label: __( 'Stars', 'mantrabrain-starter-sites' ), min: 0, max: 5, value: ( text.match( /★/g ) || [] ).length, onChange: function ( v ) {
				v = v || 0;
				act.updateBlockAttributes( stars.clientId, { content: '★'.repeat( v ) + '☆'.repeat( 5 - v ) } );
			} } ) ) ) : null;
		}
		var add = function () {
			var last = inner.filter( function ( b ) {
				return b.name === 'core/details';
			} ).pop();
			if ( last ) {
				var copy = wp.blocks.cloneBlock( last, { summary: __( 'New tab', 'mantrabrain-starter-sites' ), showContent: false } );
				act.insertBlock( copy, inner.length, props.clientId );
			}
		};
		var full = inner.length > 11;
		return el( Fragment, null,
			el( E.BlockControls, { group: 'other' }, el( C.ToolbarButton, { onClick: add, disabled: full }, __( 'Add a tab', 'mantrabrain-starter-sites' ) ) ),
			panel( __( 'Tabs', 'mantrabrain-starter-sites' ), el( Fragment, null,
				el( C.Button, { variant: 'secondary', onClick: add, disabled: full, accessibleWhenDisabled: true }, __( 'Add a tab', 'mantrabrain-starter-sites' ) ),
				el( 'p', { style: { margin: '12px 0 0', color: '#757575', fontSize: 12 } }, __( 'Click a title to change it. To remove a tab, select it and press the delete key.', 'mantrabrain-starter-sites' ) )
			) )
		);
	};

	wp.hooks.addFilter( 'editor.BlockEdit', 'mantrio/more', wp.compose.createHigherOrderComponent( function ( Edit ) {
		return function ( props ) {
			var pic = props.name === 'core/spacer' && iconOf( props.attributes.className );
			var fills = FILLED[ props.name ] && wp.blocks.getBlockBindingsSource;
			var timed = TIMED.indexOf( props.name ) > -1;
			if ( ! pic && ! fills && ! timed ) {
				return el( Edit, props );
			}
			/* The same places whether it is selected or not, so that the block itself is not drawn anew by a click. */
			return el( Fragment, null,
				pic ? el( Shape, { name: pic } ) : null,
				pic ? el( Pic, props ) : el( Edit, props ),
				pic && props.isSelected ? el( Icons, props ) : null,
				props.isSelected && props.name === 'core/group' ? el( Fragment, null, el( IconOfRow, props ), el( Simple, props ) ) : null,
				props.isSelected && ( fills || timed ) ? el( E.InspectorControls, null, fills ? el( Filled, props ) : null, timed ? el( When, props ) : null ) : null
			);
		};
	}, 'withMantrio' ) );

	/* A note on blocks that not everybody sees. */
	wp.hooks.addFilter( 'editor.BlockListBlock', 'mantrio/when', wp.compose.createHigherOrderComponent( function ( One ) {
		return function ( props ) {
			var name = props.attributes && props.attributes.className;
			var words = name && TIMED.indexOf( props.name ) > -1 && /mantrio-(?:from|until|days|who)-/.test( name ) ? inWords( read( name ) ) : '';
			return el( One, words ? mix( props, { wrapperProps: mix( props.wrapperProps || {}, { 'data-mantrio-when': words } ) } ) : props );
		};
	}, 'withMantrioNote' ) );
}( window.wp ) );
