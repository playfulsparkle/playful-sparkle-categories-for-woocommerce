import { createElement, createRoot, flushSync } from '@wordpress/element';
import {
	// eslint-disable-next-line @wordpress/no-unsafe-wp-apis
	__experimentalUnitControl as UnitControl,
	PanelBody,
	RangeControl,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import ServerSideRender from '@wordpress/server-side-render';
import Edit from './edit';

jest.mock( '@wordpress/block-editor', () => ( {
	useBlockProps: () => ( {} ),
	InspectorControls: ( { children } ) => children,
	store: 'block-editor',
} ) );

jest.mock( '@wordpress/components', () => {
	const Component = ( { children } ) => children || null;
	return {
		__experimentalUnitControl: jest.fn( () => null ),
		Flex: Component,
		FlexBlock: Component,
		PanelBody: jest.fn( Component ),
		Placeholder: Component,
		RangeControl: jest.fn( () => null ),
		SelectControl: jest.fn( () => null ),
		ToggleControl: jest.fn( () => null ),
	};
} );

jest.mock( '@wordpress/data', () => ( { useSelect: jest.fn( () => [] ) } ) );
jest.mock( '@wordpress/server-side-render', () => jest.fn( () => null ) );

/**
 * Renders a React element into an isolated DOM container and returns its HTML.
 *
 * @param {import('@wordpress/element').WPElement} element Element to render.
 * @return {string} Serialized container HTML after the temporary root is unmounted.
 */
function renderToString( element ) {
	const container = document.createElement( 'div' );
	const root = createRoot( container );
	flushSync( () => root.render( element ) );
	const markup = container.innerHTML;
	flushSync( () => root.unmount() );
	return markup;
}

describe( 'Product Subcategories editor preview', () => {
	beforeEach( () => ServerSideRender.mockClear() );

	test( 'passes the selected post context to the renderer', () => {
		renderToString(
			createElement( Edit, {
				attributes: {},
				setAttributes: jest.fn(),
				context: { postId: 52 },
			} )
		);
		expect( ServerSideRender.mock.calls[ 0 ][ 0 ].urlQueryArgs ).toEqual( {
			post_id: 52,
		} );
	} );

	test( 'leaves the default renderer context unchanged when none is provided', () => {
		renderToString(
			createElement( Edit, {
				attributes: {},
				setAttributes: jest.fn(),
			} )
		);
		expect(
			ServerSideRender.mock.calls[ 0 ][ 0 ].urlQueryArgs
		).toBeUndefined();
	} );

	test( 'updates the hide-empty setting and passes it to the preview', () => {
		ToggleControl.mockClear();
		const setAttributes = jest.fn();
		const attributes = { hideEmpty: false };
		renderToString( createElement( Edit, { attributes, setAttributes } ) );
		const toggle = ToggleControl.mock.calls
			.map( ( [ props ] ) => props )
			.find( ( props ) => props.label === 'Hide empty categories' );
		expect( toggle.checked ).toBe( false );
		toggle.onChange( true );
		expect( setAttributes ).toHaveBeenCalledWith( { hideEmpty: true } );
		expect( ServerSideRender.mock.calls[ 0 ][ 0 ].attributes ).toBe(
			attributes
		);
	} );

	describe( 'Product Subcategories layout controls', () => {
		test.each( [
			[ 'vertical', false ],
			[ 'horizontal', true ],
		] )( 'shows column controls for the %s layout', ( layout, visible ) => {
			RangeControl.mockClear();
			PanelBody.mockClear();
			renderToString(
				createElement( Edit, {
					attributes: { layout, columnsDesktop: 5 },
					setAttributes: jest.fn(),
				} )
			);

			const columns = RangeControl.mock.calls.filter( ( [ props ] ) =>
				[
					'Desktop columns',
					'Tablet columns',
					'Mobile columns',
				].includes( props.label )
			);
			expect( columns ).toHaveLength( visible ? 3 : 0 );
			expect(
				PanelBody.mock.calls.some(
					( [ props ] ) => props.title === 'Responsive columns'
				)
			).toBe( visible );
		} );

		test( 'preserves column settings when switching layouts', () => {
			let attributes = {
				layout: 'horizontal',
				columnsDesktop: 5,
				columnsTablet: 3,
				columnsMobile: 2,
			};
			const setAttributes = jest.fn( ( update ) => {
				attributes = { ...attributes, ...update };
			} );
			const render = () =>
				renderToString(
					createElement( Edit, { attributes, setAttributes } )
				);
			const layoutControl = () =>
				SelectControl.mock.calls
					.map( ( [ props ] ) => props )
					.filter( ( props ) => props.label === 'Item layout' )
					.pop();

			SelectControl.mockClear();
			render();
			layoutControl().onChange( 'vertical' );
			expect( setAttributes ).toHaveBeenLastCalledWith( {
				layout: 'vertical',
			} );
			render();
			layoutControl().onChange( 'horizontal' );
			RangeControl.mockClear();
			render();
			const columns = RangeControl.mock.calls
				.map( ( [ props ] ) => props )
				.filter( ( props ) => props.label.endsWith( 'columns' ) );
			expect( columns.map( ( props ) => props.value ) ).toEqual( [
				5, 3, 2,
			] );
		} );

		test( 'deduplicates full size and updates thumbnail options', () => {
			RangeControl.mockClear();
			SelectControl.mockClear();
			UnitControl.mockClear();
			useSelect.mockReturnValueOnce( [
				{ slug: 'thumbnail', name: 'Thumbnail' },
				{ slug: 'full', name: 'Full Size' },
			] );
			const setAttributes = jest.fn();
			renderToString(
				createElement( Edit, {
					attributes: {
						showImage: true,
						thumbnailBorderRadius: 6,
						thumbnailEffect: 'zoom-in',
					},
					setAttributes,
				} )
			);
			const size = SelectControl.mock.calls
				.map( ( [ props ] ) => props )
				.find( ( props ) => props.label === 'Resolution' );
			expect( size.options.map( ( option ) => option.value ) ).toEqual( [
				'thumbnail',
				'full',
			] );
			size.onChange( 'full' );
			expect( setAttributes ).toHaveBeenCalledWith( {
				thumbnailResolution: 'full',
			} );
			const width = UnitControl.mock.calls
				.map( ( [ props ] ) => props )
				.find( ( props ) => props.label === 'Width' );
			const height = UnitControl.mock.calls
				.map( ( [ props ] ) => props )
				.find( ( props ) => props.label === 'Height' );
			expect( width.value ).toBe( '' );
			expect( height.value ).toBe( '' );
			expect( width.placeholder ).toBe( 'Auto' );
			expect( height.placeholder ).toBe( 'Auto' );
			expect( width.units ).toEqual( [ { value: 'px', label: 'px' } ] );
			expect( height.units ).toEqual( width.units );
			width.onChange( '160px' );
			height.onChange( '90px' );
			expect( setAttributes ).toHaveBeenCalledWith( {
				thumbnailWidth: 160,
			} );
			expect( setAttributes ).toHaveBeenCalledWith( {
				thumbnailHeight: 90,
			} );
			width.onChange( undefined );
			expect( setAttributes ).toHaveBeenCalledWith( {
				thumbnailWidth: 0,
			} );
			setAttributes.mockClear();
			height.onChange( '-2px' );
			height.onChange( '4097px' );
			height.onChange( '1e2px' );
			expect( setAttributes ).not.toHaveBeenCalled();
			height.onChange( '4096px' );
			expect( setAttributes ).toHaveBeenCalledWith( {
				thumbnailHeight: 4096,
			} );
			const radius = RangeControl.mock.calls
				.map( ( [ props ] ) => props )
				.find(
					( props ) => props.label === 'Thumbnail border radius (px)'
				);
			expect( [
				radius.value,
				radius.min,
				radius.max,
				radius.disabled,
			] ).toEqual( [ 6, 0, 100, false ] );
			radius.onChange( 24 );
			expect( setAttributes ).toHaveBeenCalledWith( {
				thumbnailBorderRadius: 24,
			} );
			const effect = SelectControl.mock.calls
				.map( ( [ props ] ) => props )
				.find( ( props ) => props.label === 'Thumbnail animation' );
			expect( effect.options.map( ( option ) => option.value ) ).toEqual(
				[ 'none', 'zoom-in', 'zoom-out', 'grayscale-to-color' ]
			);
			effect.onChange( 'zoom-out' );
			expect( setAttributes ).toHaveBeenCalledWith( {
				thumbnailEffect: 'zoom-out',
			} );
		} );

		test( 'disables thumbnail settings when images are hidden', () => {
			RangeControl.mockClear();
			SelectControl.mockClear();
			UnitControl.mockClear();
			renderToString(
				createElement( Edit, {
					attributes: { showImage: false },
					setAttributes: jest.fn(),
				} )
			);
			const controls = [
				...RangeControl.mock.calls,
				...SelectControl.mock.calls,
				...UnitControl.mock.calls,
			]
				.map( ( [ props ] ) => props )
				.filter( ( props ) =>
					[
						'Resolution',
						'Width',
						'Height',
						'Thumbnail border radius (px)',
						'Thumbnail animation',
					].includes( props.label )
				);
			expect( controls ).toHaveLength( 5 );
			for ( const control of controls ) {
				expect( control.disabled ).toBe( true );
			}
		} );

		test( 'shows saved thumbnail dimensions in pixels', () => {
			UnitControl.mockClear();
			renderToString(
				createElement( Edit, {
					attributes: {
						showImage: true,
						thumbnailWidth: 160,
						thumbnailHeight: 90,
					},
					setAttributes: jest.fn(),
				} )
			);
			const values = UnitControl.mock.calls.map( ( [ props ] ) => [
				props.label,
				props.value,
			] );
			expect( values ).toEqual( [
				[ 'Width', '160px' ],
				[ 'Height', '90px' ],
			] );
		} );

		test( 'reports invalid thumbnail dimensions', () => {
			const container = document.createElement( 'div' );
			const root = createRoot( container );
			UnitControl.mockClear();
			const setAttributes = jest.fn();
			try {
				flushSync( () =>
					root.render(
						createElement( Edit, {
							attributes: { showImage: true },
							setAttributes,
						} )
					)
				);
				const width = () =>
					UnitControl.mock.calls
						.map( ( [ props ] ) => props )
						.filter( ( props ) => props.label === 'Width' )
						.pop();
				flushSync( () => width().onChange( '-2px' ) );
				expect( width().help ).toBe(
					'Enter a whole number from 0 to 4096.'
				);
				expect( setAttributes ).not.toHaveBeenCalled();
				flushSync( () => width().onChange( '120px' ) );
				expect( width().help ).toBeUndefined();
				expect( setAttributes ).toHaveBeenCalledWith( {
					thumbnailWidth: 120,
				} );
			} finally {
				flushSync( () => root.unmount() );
			}
		} );
	} );
} );
