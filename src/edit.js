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
