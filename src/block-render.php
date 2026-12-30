<?php
/**
 * Dynamic block render template.
 *
 * @package playful-sparkle-categories-for-woocommerce
 */

defined( 'ABSPATH' ) || exit;

$playful_sparkle_preview_shop = isset( $block->context['postId'] )
	&& wp_is_serving_rest_request()
	&& (int) $block->context['postId'] > 0
	&& (int) $block->context['postId'] === wc_get_page_id( 'shop' );

$playful_sparkle_saved_attributes = $block->parsed_block['attrs'] ?? array();
$playful_sparkle_attributes = $attributes ?? array();
if ( ! isset( $playful_sparkle_saved_attributes['thumbnailResolution'] ) ) {
	if ( isset( $playful_sparkle_saved_attributes['thumbnailSize'] ) ) {
		$playful_sparkle_attributes['thumbnailResolution'] = $playful_sparkle_saved_attributes['thumbnailSize'];
	} elseif ( isset( $playful_sparkle_saved_attributes['imageSize'] ) ) {
		$playful_sparkle_attributes['thumbnailResolution'] = $playful_sparkle_saved_attributes['imageSize'];
	}
}

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- This renderer escapes dynamic values and returns block-safe markup.
echo playful_sparkle_wc_categories_render( $playful_sparkle_attributes, false, $playful_sparkle_preview_shop );
