( function( blocks, blockEditor, element ) {
	const { registerBlockType } = blocks;
	const { InnerBlocks, useBlockProps } = blockEditor;
	const { createElement: el } = element;

	registerBlockType( 'twentyfour-child/custom-section', {
		edit: function () {
			const blockProps = useBlockProps( { className: 'custom-section-editor' } );
			return el(
				'div',
				blockProps,
				el( InnerBlocks, { allowedBlocks: ['core/paragraph', 'core/heading', 'core/image'] } )
			);
		},
		save: function () {
			const blockProps = useBlockProps.save();
			return el(
				'div',
				blockProps,
				el( InnerBlocks.Content )
			);
		}
	});
} )( window.wp.blocks, window.wp.blockEditor, window.wp.element );
