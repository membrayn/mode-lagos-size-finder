( function ( blocks, element ) {
	var el = element.createElement;
	blocks.registerBlockType( 'sfw/size-finder', {
		title: 'Size Finder',
		description: 'Shows the "What\'s my size?" button for the current product.',
		icon: 'editor-ruler',
		category: 'widgets',
		attributes: { productId: { type: 'number', default: 0 } },
		edit: function () {
			return el(
				'div',
				{ style: { padding: '12px 16px', border: '1px dashed #999', borderRadius: '8px', textAlign: 'center' } },
				"What's my size? button (Size Finder)"
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element );
