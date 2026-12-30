import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';
import {
	useBlockProps,
	InspectorControls,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import {
	// WordPress's native dimension input is still experimental.
	// eslint-disable-next-line @wordpress/no-unsafe-wp-apis
	__experimentalUnitControl as UnitControl,
	Flex,
	FlexBlock,
	PanelBody,
	Placeholder,
	RangeControl,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import ServerSideRender from '@wordpress/server-side-render';

const pixelUnits = [ { value: 'px', label: 'px' } ];

/**
 * Product subcategory block attributes and editor controls.
 *
 * @typedef {Object} CategoryBlockAttributes
 * @property {'horizontal'|'vertical'}                          [layout='horizontal']             Category-grid layout.
 * @property {boolean}                                          [showImage=true]                  Whether category thumbnails are rendered.
 * @property {string}                                           [thumbnailResolution='thumbnail'] Registered WordPress image-size slug.
 * @property {number}                                           [thumbnailWidth=0]                Thumbnail width in pixels, or 0 for automatic width.
 * @property {number}                                           [thumbnailHeight=0]               Thumbnail height in pixels, or 0 for automatic height.
 * @property {number}                                           [thumbnailBorderRadius=6]         Thumbnail corner radius in pixels.
 * @property {'none'|'zoom-in'|'zoom-out'|'grayscale-to-color'} [thumbnailEffect='zoom-in']       Thumbnail hover effect.
 * @property {number}                                           [columnsDesktop=4]                Desktop column count for horizontal layout.
 * @property {number}                                           [columnsTablet=2]                 Tablet column count for horizontal layout.
 * @property {number}                                           [columnsMobile=1]                 Mobile column count for horizontal layout.
 * @property {boolean}                                          [showCount=true]                  Whether published product counts are shown.
 * @property {boolean}                                          [hideEmpty=false]                 Whether categories without published products are omitted.
 */

/**
 * Renders the block inspector and server-side category preview.
 *
 * @param {Object}                              props               Block edit properties supplied by Gutenberg.
 * @param {CategoryBlockAttributes}             props.attributes    Current block attributes.
 * @param {(update: Object<string, *>) => void} props.setAttributes Gutenberg attribute updater.
 * @param {{postId?: number}}                   [props.context]     Editor context, including the current post ID when available.
 * @return {import('@wordpress/element').WPElement} Block controls and server-side preview.
 */
export default function Edit( { attributes, setAttributes, context } ) {
	const blockProps = useBlockProps();
	const {
		layout,
		showImage,
		thumbnailResolution,
		thumbnailWidth,
		thumbnailHeight,
		thumbnailBorderRadius,
		thumbnailEffect,
		columnsDesktop,
		columnsTablet,
		columnsMobile,
		showCount,
		hideEmpty,
	} = attributes;
	const [ dimensionErrors, setDimensionErrors ] = useState( {} );
	/**
	 * Validates and applies a pixel-dimension block attribute.
	 *
	 * @param {'thumbnailWidth'|'thumbnailHeight'} attribute Attribute key to update.
	 * @param {string|number|undefined}            value     UnitControl value.
	 * @return {void}
	 */
	const updateDimension = ( attribute, value ) => {
		const quantity =
			typeof value === 'string' && value.endsWith( 'px' )
				? value.slice( 0, -2 )
				: ( value ?? '' );
		const number = Number( quantity );
		const valid =
			quantity === '' ||
			( /^\d+$/.test( String( quantity ) ) &&
				Number.isSafeInteger( number ) &&
				number <= 4096 );
		setDimensionErrors( ( errors ) => ( {
			...errors,
			[ attribute ]: ! valid,
		} ) );
		if ( valid ) {
			setAttributes( { [ attribute ]: quantity === '' ? 0 : number } );
		}
	};
	/**
	 * Produces validation help text for a pixel-dimension control.
	 *
	 * @param {'thumbnailWidth'|'thumbnailHeight'} attribute Attribute key to inspect.
	 * @return {string|undefined} Validation message or undefined when the value is valid.
	 */
	const dimensionHelp = ( attribute ) =>
		dimensionErrors[ attribute ]
			? __(
					'Enter a whole number from 0 to 4096.',
					'playful-sparkle-categories-for-woocommerce'
				)
			: undefined;

	const imageSizes = useSelect(
		( select ) => select( blockEditorStore ).getSettings().imageSizes || [],
		[]
	);
	const sizeOptions = [
		...( imageSizes || [] )
			.filter( ( { slug } ) => slug !== 'full' )
			.map( ( { slug, name } ) => ( {
				value: slug,
				label: name,
			} ) ),
		{
			value: 'full',
			label: __(
				'Full Size',
				'playful-sparkle-categories-for-woocommerce'
			),
		},
	];

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __(
						'Product subcategory settings',
						'playful-sparkle-categories-for-woocommerce'
					) }
				>
					<SelectControl
						label={ __(
							'Item layout',
							'playful-sparkle-categories-for-woocommerce'
						) }
						value={ layout }
						options={ [
							{
								value: 'horizontal',
								label: __(
									'Horizontal',
									'playful-sparkle-categories-for-woocommerce'
								),
							},
							{
								value: 'vertical',
								label: __(
									'Vertical',
									'playful-sparkle-categories-for-woocommerce'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { layout: value } )
						}
					/>
					<ToggleControl
						label={ __(
							'Show product counts',
							'playful-sparkle-categories-for-woocommerce'
						) }
						checked={ showCount }
						onChange={ ( value ) =>
							setAttributes( { showCount: value } )
						}
					/>
					<ToggleControl
						label={ __(
							'Hide empty categories',
							'playful-sparkle-categories-for-woocommerce'
						) }
						checked={ hideEmpty }
						onChange={ ( value ) =>
							setAttributes( { hideEmpty: value } )
						}
					/>
				</PanelBody>
				<PanelBody
					title={ __(
						'Thumbnail',
						'playful-sparkle-categories-for-woocommerce'
					) }
				>
					<ToggleControl
						label={ __(
							'Show category thumbnails',
							'playful-sparkle-categories-for-woocommerce'
						) }
						checked={ showImage }
						onChange={ ( value ) =>
							setAttributes( { showImage: value } )
						}
					/>
					<SelectControl
						label={ __(
							'Resolution',
							'playful-sparkle-categories-for-woocommerce'
						) }
						value={ thumbnailResolution }
						options={ sizeOptions }
						onChange={ ( value ) =>
							setAttributes( { thumbnailResolution: value } )
						}
						disabled={ ! showImage }
					/>
					<Flex
						align="start"
						gap={ 4 }
						style={ { marginBottom: 24 } }
					>
						<FlexBlock>
							<UnitControl
								label={ __(
									'Width',
									'playful-sparkle-categories-for-woocommerce'
								) }
								labelPosition="top"
								min={ 0 }
								max={ 4096 }
								step={ 1 }
								units={ pixelUnits }
								value={
									thumbnailWidth
										? `${ thumbnailWidth }px`
										: ''
								}
								placeholder={ __(
									'Auto',
									'playful-sparkle-categories-for-woocommerce'
								) }
								help={ dimensionHelp( 'thumbnailWidth' ) }
								onChange={ ( value ) =>
									updateDimension( 'thumbnailWidth', value )
								}
								disabled={ ! showImage }
								__next40pxDefaultSize
							/>
						</FlexBlock>
						<FlexBlock>
							<UnitControl
								label={ __(
									'Height',
									'playful-sparkle-categories-for-woocommerce'
								) }
								labelPosition="top"
								min={ 0 }
								max={ 4096 }
								step={ 1 }
								units={ pixelUnits }
								value={
									thumbnailHeight
										? `${ thumbnailHeight }px`
										: ''
								}
								placeholder={ __(
									'Auto',
									'playful-sparkle-categories-for-woocommerce'
								) }
								help={ dimensionHelp( 'thumbnailHeight' ) }
								onChange={ ( value ) =>
									updateDimension( 'thumbnailHeight', value )
								}
								disabled={ ! showImage }
								__next40pxDefaultSize
							/>
						</FlexBlock>
					</Flex>
					<RangeControl
						label={ __(
							'Thumbnail border radius (px)',
							'playful-sparkle-categories-for-woocommerce'
						) }
						value={ thumbnailBorderRadius }
						min={ 0 }
						max={ 100 }
						disabled={ ! showImage }
						onChange={ ( value ) =>
							setAttributes( { thumbnailBorderRadius: value } )
						}
					/>
					<SelectControl
						label={ __(
							'Thumbnail animation',
							'playful-sparkle-categories-for-woocommerce'
						) }
						value={ thumbnailEffect }
						options={ [
							{
								value: 'none',
								label: __(
									'No animation',
									'playful-sparkle-categories-for-woocommerce'
								),
							},
							{
								value: 'zoom-in',
								label: __(
									'Zoom in',
									'playful-sparkle-categories-for-woocommerce'
								),
							},
							{
								value: 'zoom-out',
								label: __(
									'Zoom out',
									'playful-sparkle-categories-for-woocommerce'
								),
							},
							{
								value: 'grayscale-to-color',
								label: __(
									'Grayscale to color',
									'playful-sparkle-categories-for-woocommerce'
								),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { thumbnailEffect: value } )
						}
						disabled={ ! showImage }
					/>
				</PanelBody>
				{ layout === 'horizontal' && (
					<PanelBody
						title={ __(
							'Responsive columns',
							'playful-sparkle-categories-for-woocommerce'
						) }
					>
						<RangeControl
							label={ __(
								'Desktop columns',
								'playful-sparkle-categories-for-woocommerce'
							) }
							value={ columnsDesktop }
							min={ 1 }
							max={ 6 }
							onChange={ ( value ) =>
								setAttributes( { columnsDesktop: value } )
							}
						/>
						<RangeControl
							label={ __(
								'Tablet columns',
								'playful-sparkle-categories-for-woocommerce'
							) }
							value={ columnsTablet }
							min={ 1 }
							max={ 4 }
							onChange={ ( value ) =>
								setAttributes( { columnsTablet: value } )
							}
						/>
						<RangeControl
							label={ __(
								'Mobile columns',
								'playful-sparkle-categories-for-woocommerce'
							) }
							value={ columnsMobile }
							min={ 1 }
							max={ 2 }
							onChange={ ( value ) =>
								setAttributes( { columnsMobile: value } )
							}
						/>
					</PanelBody>
				) }
			</InspectorControls>
			<div { ...blockProps }>
				<ServerSideRender
					block="playful-sparkle-categories-for-woocommerce/product-subcategories"
					attributes={ attributes }
					urlQueryArgs={
						context?.postId
							? { post_id: context.postId }
							: undefined
					}
					EmptyResponsePlaceholder={ () => (
						<Placeholder
							label={ __(
								'Product Subcategories',
								'playful-sparkle-categories-for-woocommerce'
							) }
							instructions={ __(
								'This block displays top-level categories on the WooCommerce shop page and child categories on product category archives.',
								'playful-sparkle-categories-for-woocommerce'
							) }
						/>
					) }
				/>
			</div>
		</>
	);
}
