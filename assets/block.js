( function ( wp ) {
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var c = wp.components;
	var hasKey = !! ( window.furystreamBlock && window.furystreamBlock.hasKey );
	var ID_RE = /^[A-Za-z0-9]{12}$/;

	function Picker( props ) {
		var s = useState( '' ), q = s[ 0 ], setQ = s[ 1 ];
		var l = useState( [] ), items = l[ 0 ], setItems = l[ 1 ];
		var n = useState( '' ), next = n[ 0 ], setNext = n[ 1 ];
		var b = useState( false ), busy = b[ 0 ], setBusy = b[ 1 ];
		var e = useState( '' ), err = e[ 0 ], setErr = e[ 1 ];

		function load( cursor, append ) {
			var path = '/furystream/v1/files?q=' + encodeURIComponent( q ) + ( cursor ? '&cursor=' + encodeURIComponent( cursor ) : '' );
			setBusy( true );
			setErr( '' );
			wp.apiFetch( { path: path } ).then( function ( r ) {
				setItems( append ? items.concat( r.data ) : r.data );
				setNext( r.next_cursor || '' );
				setBusy( false );
			} ).catch( function ( x ) {
				setErr( ( x && x.message ) || __( 'Could not load videos.', 'furystream' ) );
				setBusy( false );
			} );
		}

		useEffect( function () {
			var t = setTimeout( function () { load( '', false ); }, 300 );
			return function () { clearTimeout( t ); };
		}, [ q ] );

		return el( 'div', { className: 'furystream-picker' },
			el( c.SearchControl || c.TextControl, { value: q, onChange: setQ, label: __( 'Search your videos', 'furystream' ), placeholder: __( 'Search your videos', 'furystream' ) } ),
			err ? el( 'p', { style: { color: '#b32d2e' } }, err ) : null,
			busy ? el( c.Spinner ) : null,
			el( 'div', { style: { display: 'grid', gridTemplateColumns: 'repeat(auto-fill,minmax(120px,1fr))', gap: '8px' } },
				items.map( function ( f ) {
					return el( 'button', {
						type: 'button',
						key: f.file_id,
						className: 'components-button',
						style: { display: 'block', textAlign: 'left', height: 'auto', padding: '4px', border: '1px solid #ddd' },
						onClick: function () { props.onPick( f.file_id ); }
					},
						f.thumbnail_url ? el( 'img', { src: f.thumbnail_url, alt: '', style: { width: '100%', display: 'block' } } ) : null,
						el( 'span', { style: { fontSize: '12px' } }, f.title )
					);
				} )
			),
			next ? el( c.Button, { variant: 'secondary', onClick: function () { load( next, true ); } }, __( 'Load more', 'furystream' ) ) : null
		);
	}

	wp.blocks.registerBlockType( 'furystream/video', {
		apiVersion: 2,
		title: 'FuryStream',
		description: __( 'Embed a FuryStream video.', 'furystream' ),
		category: 'embed',
		icon: 'video-alt3',
		attributes: {
			fileId: { type: 'string', default: '' },
			width: { type: 'string', default: '100%' },
			ratio: { type: 'string', default: '16/9' },
			mode: { type: 'string', default: 'iframe' }
		},
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var valid = ID_RE.test( a.fileId );
			return el( 'div', useBlockProps(),
				el( InspectorControls, null,
					el( c.PanelBody, { title: __( 'Player', 'furystream' ) },
						el( c.TextControl, { label: __( 'Width', 'furystream' ), value: a.width, onChange: function ( v ) { set( { width: v } ); } } ),
						el( c.TextControl, { label: __( 'Aspect ratio', 'furystream' ), value: a.ratio, onChange: function ( v ) { set( { ratio: v } ); } } ),
						el( c.SelectControl, {
							label: __( 'Embed type', 'furystream' ),
							value: a.mode,
							options: [ { label: 'iframe', value: 'iframe' }, { label: 'script tag', value: 'tag' } ],
							onChange: function ( v ) { set( { mode: v } ); }
						} )
					)
				),
				el( c.TextControl, {
					label: __( 'FuryStream file ID', 'furystream' ),
					value: a.fileId,
					onChange: function ( v ) { set( { fileId: v.trim() } ); },
					help: a.fileId && ! valid ? __( 'Use 12 letters and digits.', 'furystream' ) : ''
				} ),
				valid ? el( 'p', null, __( 'The video shows on the published page.', 'furystream' ) + ' (' + a.fileId + ')' ) : null,
				hasKey ? el( Picker, { onPick: function ( id ) { set( { fileId: id } ); } } ) : el( 'p', { style: { fontSize: '12px', color: '#666' } }, __( 'Add an API key in the FuryStream settings to pick from your videos.', 'furystream' ) )
			);
		},
		save: function () { return null; }
	} );
} )( window.wp );
