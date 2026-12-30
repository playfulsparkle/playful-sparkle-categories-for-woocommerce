<?php
/**
 * Plugin Name:       Playful Sparkle Product Categories for WooCommerce
 * Description:       Display WooCommerce product subcategories in a configurable Gutenberg block and shortcode.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Playful Sparkle
 * Author URI:        https://playfulsparkle.com/
 * Plugin URI:        https://github.com/playfulsparkle/playful-sparkle-categories-for-woocommerce
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       playful-sparkle-categories-for-woocommerce
 * Domain Path:       /languages
 *
 * @package playful-sparkle-categories-for-woocommerce
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/src/validate.php';
require_once __DIR__ . '/src/render.php';

/**
 * Whether WooCommerce is available.
 *
 * @return bool
 */
function playful_sparkle_wc_categories_is_available() {
	return class_exists( 'WooCommerce' ) && function_exists( 'wc_placeholder_img' );
}

/**
 * Show an administration notice when WooCommerce is unavailable.
 *
 * @return void
 */
function playful_sparkle_wc_categories_admin_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-warning"><p>';
	echo esc_html__( 'Playful Sparkle Product Categories for WooCommerce requires WooCommerce to be installed and active.', 'playful-sparkle-categories-for-woocommerce' );
	echo '</p></div>';
}

/**
 * Register the block and shortcode when WooCommerce is available.
 *
 * @return void
 */
function playful_sparkle_wc_categories_register() {
	if ( ! playful_sparkle_wc_categories_is_available() ) {
		add_action( 'admin_notices', 'playful_sparkle_wc_categories_admin_notice' );
		return;
	}

	if ( function_exists( 'register_block_collection' ) ) {
		register_block_collection(
			'playful-sparkle',
			array(
				'title' => __( 'Playful Sparkle', 'playful-sparkle-categories-for-woocommerce' ),
			)
		);
	}

	if ( file_exists( __DIR__ . '/build/block.json' ) ) {
		register_block_type( __DIR__ . '/build' );
	}

	add_shortcode( 'playful_sparkle_product_subcategories', 'playful_sparkle_wc_categories_shortcode' );
}
add_action( 'init', 'playful_sparkle_wc_categories_register', 10 );

/**
 * Render the public shortcode.
 *
 * @param array|string $attributes Shortcode attributes.
 * @return string
 */
function playful_sparkle_wc_categories_shortcode( $attributes ) {
	$attributes = is_array( $attributes ) ? $attributes : array();

	$parsed = array(
		'layout'                => playful_sparkle_wc_categories_parse_layout( $attributes['layout'] ?? 'horizontal' ),
		'showImage'             => playful_sparkle_wc_categories_parse_boolean( $attributes['show_image'] ?? 'yes', true ),
		'thumbnailResolution'   => playful_sparkle_wc_categories_parse_image_size( $attributes['thumbnail_resolution'] ?? $attributes['thumbnail_size'] ?? $attributes['image_size'] ?? 'thumbnail' ),
		'thumbnailWidth'        => playful_sparkle_wc_categories_parse_dimension( $attributes['thumbnail_width'] ?? 0 ),
		'thumbnailHeight'       => playful_sparkle_wc_categories_parse_dimension( $attributes['thumbnail_height'] ?? 0 ),
		'thumbnailBorderRadius' => playful_sparkle_wc_categories_parse_number( $attributes['thumbnail_border_radius'] ?? 6, 0, 100, 6 ),
		'thumbnailEffect'       => playful_sparkle_wc_categories_parse_thumbnail_effect( $attributes['thumbnail_effect'] ?? 'zoom-in' ),
		'columnsDesktop'        => playful_sparkle_wc_categories_parse_number( $attributes['columns_desktop'] ?? 4, 1, 6, 4 ),
		'columnsTablet'         => playful_sparkle_wc_categories_parse_number( $attributes['columns_tablet'] ?? 2, 1, 4, 2 ),
		'columnsMobile'         => playful_sparkle_wc_categories_parse_number( $attributes['columns_mobile'] ?? 1, 1, 2, 1 ),
		'showCount'             => playful_sparkle_wc_categories_parse_boolean( $attributes['show_count'] ?? 'yes', true ),
		'hideEmpty'             => playful_sparkle_wc_categories_parse_boolean( $attributes['hide_empty'] ?? 'no', false ),
	);

	if ( isset( $attributes['category_id'] ) && ( ! is_string( $attributes['category_id'] ) || '' !== trim( $attributes['category_id'] ) ) ) {
		$parsed['categoryId'] = playful_sparkle_wc_categories_parse_allowlist( $attributes['category_id'] );
	}

	$output = playful_sparkle_wc_categories_render( $parsed, true );
	if ( '' === $output ) {
		return '';
	}

	$block = WP_Block_Type_Registry::get_instance()->get_registered( 'playful-sparkle-categories-for-woocommerce/product-subcategories' );
	if ( $block ) {
		foreach ( $block->style_handles as $handle ) {
			wp_enqueue_style( $handle );
		}
		if ( did_action( 'wp_footer' ) ) {
			ob_start();
			wp_print_styles( $block->style_handles );
			$output = ob_get_clean() . $output;
		}
	}
	return $output;
}

/**
 * Increment the cache generation for product category changes.
 *
 * @return void
 */
function playful_sparkle_wc_categories_bump_cache_version() {
	playful_sparkle_wc_categories_cache_generation( 'taxonomy', true );
}

/**
 * Invalidate caches for product category taxonomy changes.
 *
 * @param int    $term_id  Term ID.
 * @param int    $tt_id    Term taxonomy ID.
 * @param string $taxonomy Taxonomy.
 * @return void
 */
function playful_sparkle_wc_categories_term_changed( $term_id, $tt_id = 0, $taxonomy = '' ) {
	if ( 'product_cat' === $taxonomy ) {
		playful_sparkle_wc_categories_bump_cache_version();
	}
}
add_action( 'created_product_cat', 'playful_sparkle_wc_categories_bump_cache_version', 10, 0 );
add_action( 'edited_product_cat', 'playful_sparkle_wc_categories_bump_cache_version', 10, 0 );
add_action( 'delete_term', 'playful_sparkle_wc_categories_term_changed', 10, 3 );

/**
 * Invalidate counts when WordPress updates a product-category term count.
 *
 * @param int    $term_taxonomy_id Term taxonomy ID.
 * @param string $taxonomy         Taxonomy name.
 * @return void
 */
function playful_sparkle_wc_categories_term_count_changed( $term_taxonomy_id, $taxonomy ) {
	if ( 'product_cat' === $taxonomy && ! playful_sparkle_wc_categories_transition_context( 'skip' ) ) {
		playful_sparkle_wc_categories_cache_generation( 'count', true );
	}
}
add_action( 'edited_term_taxonomy', 'playful_sparkle_wc_categories_term_count_changed', 10, 2 );

/**
 * Tracks whether an active product status transition should suppress count invalidation.
 *
 * The static stack keeps the skip state isolated to a single transition lifecycle.
 * WordPress invokes the push and pop operations around the same status hook pair.
 *
 * @param string $operation Operation to perform: push, pop, or changed.
 * @param bool   $skip      Initial skip state for a pushed transition context.
 * @return bool Whether the current transition context is marked to skip invalidation.
 */
function playful_sparkle_wc_categories_transition_context( $operation, $skip = false ) {
	static $stack = array();
	if ( 'push' === $operation ) {
		$stack[] = $skip;
	} elseif ( 'pop' === $operation ) {
		array_pop( $stack );
	} elseif ( 'changed' === $operation && $stack ) {
		$stack[ count( $stack ) - 1 ] = false;
	}
	return $stack ? end( $stack ) : false;
}

/**
 * Invalidate counts when a product enters or leaves the published state.
 *
 * @param string  $new_status New post status.
 * @param string  $old_status Previous post status.
 * @param WP_Post $post       Post object.
 * @return void
 */
function playful_sparkle_wc_categories_product_status_changed( $new_status, $old_status, $post ) {
	playful_sparkle_wc_categories_transition_context(
		'push',
		'product' === $post->post_type && ( 'publish' === $new_status ) === ( 'publish' === $old_status )
	);
	if ( 'product' === $post->post_type && ( 'publish' === $new_status ) !== ( 'publish' === $old_status ) ) {
		playful_sparkle_wc_categories_cache_generation( 'count', true );
	}
}
add_action( 'transition_post_status', 'playful_sparkle_wc_categories_product_status_changed', 1, 3 );

/**
 * Closes the transition context opened by the product status callback.
 *
 * Hooked to transition_post_status with a maximum priority so context cleanup runs
 * after the status-change invalidation callback.
 *
 * @return void
 */
function playful_sparkle_wc_categories_product_status_finished() {
	playful_sparkle_wc_categories_transition_context( 'pop' );
}
add_action( 'transition_post_status', 'playful_sparkle_wc_categories_product_status_finished', PHP_INT_MAX, 0 );

/**
 * Invalidates published product counts after a product post is deleted.
 *
 * Hooked to the deleted_post action. Draft and private products do not invalidate
 * the published-product cache because they are excluded from the rendered count.
 *
 * @param int     $post_id Deleted post ID.
 * @param WP_Post $post    Deleted post object.
 * @return void
 */
function playful_sparkle_wc_categories_product_deleted( $post_id, $post ) {
	if ( 'product' === $post->post_type && 'publish' === $post->post_status ) {
		playful_sparkle_wc_categories_cache_generation( 'count', true );
	}
}
add_action( 'deleted_post', 'playful_sparkle_wc_categories_product_deleted', 10, 2 );

/**
 * Invalidates published product counts after category relationships are added or removed.
 *
 * Hooked to added_term_relationship and deleted_term_relationships. The callback
 * also marks the active status-transition context as changed when applicable.
 *
 * @param int          $object_id          Related object ID.
 * @param int[]        $term_taxonomy_ids  Term taxonomy IDs affected by the relationship change.
 * @param string       $taxonomy           Taxonomy name.
 * @return void
 */
function playful_sparkle_wc_categories_relationship_mutated( $object_id, $term_taxonomy_ids, $taxonomy ) {
	if ( 'product_cat' === $taxonomy && 'product' === get_post_type( $object_id ) && 'publish' === get_post_status( $object_id ) ) {
		playful_sparkle_wc_categories_transition_context( 'changed' );
		playful_sparkle_wc_categories_cache_generation( 'count', true );
	}
}
add_action( 'added_term_relationship', 'playful_sparkle_wc_categories_relationship_mutated', 10, 3 );
add_action( 'deleted_term_relationships', 'playful_sparkle_wc_categories_relationship_mutated', 10, 3 );

/**
 * Invalidate caches when product-category relationships change.
 *
 * @param int    $object_id Object ID.
 * @param array  $terms     Term IDs.
 * @param array  $tt_ids    Term taxonomy IDs.
 * @param string $taxonomy  Taxonomy.
 * @param bool   $append    Whether terms were appended.
 * @param array  $old_tt_ids Previous term taxonomy IDs.
 * @return void
 */
function playful_sparkle_wc_categories_relationship_changed( $object_id, $terms, $tt_ids, $taxonomy, $append, $old_tt_ids ) {
	if ( 'product_cat' !== $taxonomy || 'product' !== get_post_type( $object_id ) || 'publish' !== get_post_status( $object_id ) ) {
		return;
	}
	if ( $append ) {
		// WordPress passes no old IDs for append; actual additions update term counts.
		return;
	}
	$new_ids = array_map( 'intval', $tt_ids );
	$old_ids = array_map( 'intval', $old_tt_ids );
	sort( $new_ids );
	sort( $old_ids );
	if ( $new_ids !== $old_ids ) {
		playful_sparkle_wc_categories_cache_generation( 'count', true );
	}
}
add_action( 'set_object_terms', 'playful_sparkle_wc_categories_relationship_changed', 10, 6 );
