import { registerBlockType } from '@wordpress/blocks';

import './style.css';
import './editor.css';

import Edit from './edit';
import metadata from './block.json';

/**
 * Registers the dynamic Gutenberg block with the current editor settings.
 *
 * The save callback intentionally returns null because render.php provides server markup.
 * The deprecated definition migrates legacy thumbnail image-size attributes.
 */
registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic block: markup is produced by render.php.
	save: () => null,
	deprecated: [
		{
			attributes: {
				...metadata.attributes,
				imageSize: { type: 'string' },
				thumbnailSize: { type: 'string' },
			},
			/**
			 * Checks whether legacy thumbnail-size attributes require migration.
			 *
			 * @param {Object} attributes Saved block attributes.
			 * @return {boolean} Whether thumbnailResolution is absent and a legacy size exists.
			 */
			isEligible: ( attributes ) =>
				attributes.thumbnailResolution === undefined &&
				( typeof attributes.thumbnailSize === 'string' ||
					typeof attributes.imageSize === 'string' ),
			/**
			 * Converts legacy imageSize or thumbnailSize into thumbnailResolution.
			 *
			 * @param {Object} legacyAttributes               Legacy saved attributes.
			 * @param {string} legacyAttributes.imageSize     Legacy image size, if present.
			 * @param {string} legacyAttributes.thumbnailSize Legacy thumbnail size, if present.
			 * @return {Object} Attributes with legacy size fields removed.
			 */
			migrate: ( { imageSize, thumbnailSize, ...attributes } ) => ( {
				...attributes,
				thumbnailResolution: thumbnailSize ?? imageSize,
			} ),
			save: () => null,
		},
	],
} );
