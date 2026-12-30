import metadata from './block.json';
import { parse, serialize, setCategories } from '@wordpress/blocks';

jest.mock( 'uuid', () => ( { v4: () => 'test-client-id' } ) );
jest.mock( 'marked', () => ( { Marked: class {} } ) );
jest.mock( './edit', () => () => null );
jest.mock( '@wordpress/blocks', () => {
	const blocks = jest.requireActual( '@wordpress/blocks' );
	return {
		...blocks,
		registerBlockType: ( name, settings ) =>
			blocks.registerBlockType(
				{ ...jest.requireActual( './block.json' ), name },
				settings
			),
	};
} );

describe( 'Product Subcategories block metadata', () => {
	beforeAll( () => {
		setCategories( [
			{ slug: 'playful-sparkle', title: 'Playful Sparkle' },
		] );
		require( './index' );
	} );

	test( 'applies presentation defaults to a new block', () => {
		const blocks = parse(
			'<!-- wp:playful-sparkle-categories-for-woocommerce/product-subcategories /-->'
		);
		expect( blocks[ 0 ].attributes ).toMatchObject( {
			layout: 'horizontal',
			showImage: true,
			thumbnailResolution: 'thumbnail',
			thumbnailWidth: 0,
			thumbnailHeight: 0,
			thumbnailBorderRadius: 6,
			thumbnailEffect: 'zoom-in',
			columnsDesktop: 4,
			columnsTablet: 2,
			columnsMobile: 1,
			showCount: true,
			hideEmpty: false,
		} );
	} );

	test( 'ignores the removed spacing setting in saved blocks', () => {
		const blocks = parse(
			`<!-- wp:${ metadata.name } {"layout":"vertical","contentSpacing":"compact"} /-->`
		);
		expect( blocks[ 0 ].isValid ).toBe( true );
		expect( blocks[ 0 ].attributes.layout ).toBe( 'vertical' );
		expect( blocks[ 0 ].attributes.contentSpacing ).toBeUndefined();
		expect( serialize( blocks ) ).not.toContain( '"contentSpacing"' );
	} );

	test.each( [
		[ '"imageSize":"medium"', 'medium' ],
		[ '"thumbnailSize":"large"', 'large' ],
		[ '"imageSize":"medium","thumbnailSize":"large"', 'large' ],
	] )( 'migrates saved resolution %s', ( saved, expected ) => {
		const blocks = parse( `<!-- wp:${ metadata.name } {${ saved }} /-->` );
		expect( blocks[ 0 ].attributes.thumbnailResolution ).toBe( expected );
		expect( blocks[ 0 ].attributes.thumbnailSize ).toBeUndefined();
		expect( blocks[ 0 ].attributes.imageSize ).toBeUndefined();
		expect( serialize( blocks ) ).toContain(
			`"thumbnailResolution":"${ expected }"`
		);
		expect( serialize( blocks ) ).not.toContain( '"thumbnailSize"' );
		expect( serialize( blocks ) ).not.toContain( '"imageSize"' );
	} );

	test( 'prefers the current resolution over legacy sizes', () => {
		const blocks = parse(
			`<!-- wp:${ metadata.name } {"imageSize":"medium","thumbnailSize":"large","thumbnailResolution":"thumbnail"} /-->`
		);
		expect( blocks[ 0 ].attributes.thumbnailResolution ).toBe(
			'thumbnail'
		);
		expect( blocks[ 0 ].attributes.thumbnailSize ).toBeUndefined();
		expect( blocks[ 0 ].attributes.imageSize ).toBeUndefined();
	} );
} );
