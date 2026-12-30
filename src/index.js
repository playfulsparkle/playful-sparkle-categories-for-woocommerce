import { registerBlockType } from '@wordpress/blocks';

import './style.css';
import './editor.css';

import Edit from './edit';
import metadata from './block.json';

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
			isEligible: ( attributes ) =>
				attributes.thumbnailResolution === undefined &&
				( typeof attributes.thumbnailSize === 'string' ||
					typeof attributes.imageSize === 'string' ),
			migrate: ( { imageSize, thumbnailSize, ...attributes } ) => ( {
				...attributes,
				thumbnailResolution: thumbnailSize ?? imageSize,
			} ),
			save: () => null,
		},
	],
} );
