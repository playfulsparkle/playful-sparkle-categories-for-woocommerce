<?php
/**
 * WooCommerce category integration smoke test.
 *
 * Run inside WordPress: wp eval-file tests/wordpress-integration.php
 *
 * @package playful-sparkle-categories-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	fwrite( STDERR, "WordPress is not loaded.\n" );
	exit( 1 );
}

$failures = array();
$assert = static function ( $condition, $message ) use ( &$failures ) {
	if ( ! $condition ) {
		$failures[] = $message;
	}
};

$block_name = 'playful-sparkle-categories-for-woocommerce/product-subcategories';
$block = WP_Block_Type_Registry::get_instance()->get_registered( $block_name );
$assert( function_exists( 'playful_sparkle_wc_categories_render' ), 'The product categories plugin is not loaded.' );
$assert( class_exists( 'WooCommerce' ), 'WooCommerce is not loaded.' );
$assert( $block instanceof WP_Block_Type, 'The Product Subcategories block is not registered.' );
$assert( shortcode_exists( 'playful_sparkle_product_subcategories' ), 'The public shortcode is not registered.' );

if ( $failures ) {
	fwrite( STDERR, implode( "\n", $failures ) . "\n" );
	exit( 1 );
}

$original_query = $GLOBALS['wp_query'];
global $wp_styles;
$term_ids = array();
$post_ids = array();
$attachment_paths = array();
$GLOBALS['wp_query'] = new WP_Query();
try {
	$empty_output = render_block(
		array(
			'blockName'    => $block_name,
			'attrs'        => array(
				'showImage' => true,
				'showCount' => true,
			),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		)
	);
	$assert( '' === trim( $empty_output ), 'The block renders no output outside a shop or product category archive.' );

	$suffix = uniqid( 'pswc-integration-', true );
	$create_term = static function ( $name, $parent = 0 ) use ( &$term_ids, $suffix ) {
		$result = wp_insert_term( $name, 'product_cat', array( 'slug' => sanitize_title( $suffix . '-' . $name ), 'parent' => $parent ) );
		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( $result->get_error_message() );
		}
		$term_ids[] = (int) $result['term_id'];
		return (int) $result['term_id'];
	};
	$parent = $create_term( 'Parent' );
	$child = $create_term( 'Child', $parent );
	$grandchild = $create_term( 'Grandchild', $child );
	$sibling = $create_term( 'Sibling', $parent );
	$create_product = static function ( $status, $terms ) use ( &$post_ids, $suffix ) {
		$id = wp_insert_post( array( 'post_title' => $suffix, 'post_type' => 'product', 'post_status' => $status ), true );
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		$post_ids[] = $id;
		$result = wp_set_object_terms( $id, $terms, 'product_cat' );
		if ( is_wp_error( $result ) ) {
			throw new RuntimeException( $result->get_error_message() );
		}
		return $id;
	};
	$published = $create_product( 'publish', array( $child, $grandchild ) );
	$draft = $create_product( 'draft', array( $grandchild ) );
	$trashed = $create_product( 'publish', array( $grandchild ) );
	wp_trash_post( $trashed );

	$GLOBALS['wp_query'] = new WP_Query();
	$GLOBALS['wp_query']->is_post_type_archive = true;
	$GLOBALS['wp_query']->is_archive = true;
	$GLOBALS['wp_query']->queried_object = get_post_type_object( 'product' );
	$GLOBALS['wp_query']->query_vars['post_type'] = 'product';
	$shop = playful_sparkle_wc_categories_render( array( 'showImage' => false, 'showCount' => false ), true );
	$assert( false !== strpos( $shop, '>Parent</a>' ), 'The shop renders top-level categories.' );
	$assert( false === strpos( $shop, '>Grandchild</a>' ), 'The shop does not render nested categories.' );

	$GLOBALS['wp_query'] = new WP_Query();
	$GLOBALS['wp_query']->is_tax = true;
	$GLOBALS['wp_query']->queried_object = get_term( $parent, 'product_cat' );
	$GLOBALS['wp_query']->queried_object_id = $parent;
	$attributes = array( 'show_image' => 'no', 'show_count' => 'yes' );
	ob_start();
	do_action( 'wp_head' );
	ob_end_clean();
	foreach ( $block->style_handles as $handle ) {
		wp_dequeue_style( $handle );
		$wp_styles->done = array_values( array_diff( $wp_styles->done, array( $handle ) ) );
	}
	$output = playful_sparkle_wc_categories_shortcode( $attributes );
	$assert( false !== strpos( $output, '>Child</a>' ), 'Category archives render direct children.' );
	$assert( false !== strpos( $output, '>Sibling</a>' ), 'Category archives render empty direct children by default.' );
	$assert( false === strpos( $output, '>Grandchild</a>' ), 'Category archives do not list grandchildren.' );
	$assert( 1 === playful_sparkle_wc_categories_get_deep_count( $child ), 'Deep counts include descendants, exclude draft and trash, and count products once.' );
	$assert( '' === playful_sparkle_wc_categories_shortcode( $attributes + array( 'category_id' => 'invalid,1e2' ) ), 'Invalid nonempty allowlists fail closed.' );
	$assert( '' !== playful_sparkle_wc_categories_shortcode( $attributes + array( 'category_id' => (string) $parent ) ), 'A matching allowlist renders the shortcode.' );
	foreach ( $block->style_handles as $handle ) {
		$assert( wp_style_is( $handle, 'enqueued' ), 'Shortcode output enqueues the registered frontend block style.' );
	}
	ob_start();
	do_action( 'wp_footer' );
	$footer = ob_get_clean();
	foreach ( $block->style_handles as $handle ) {
		$assert( false !== strpos( $footer, $handle . '-css' ) || false !== strpos( $footer, $handle . '-inline-css' ), 'The shortcode style is printed after the head.' );
		wp_dequeue_style( $handle );
	}
	$block_output = render_block(
		array(
			'blockName'    => $block_name,
			'attrs'        => array( 'showImage' => false, 'showCount' => true ),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		)
	);
	$assert( false !== strpos( $block_output, '>Child</a>' ), 'The block uses the same category renderer.' );
	foreach ( $block->style_handles as $handle ) {
		$assert( wp_style_is( $handle, 'enqueued' ), 'Block rendering enqueues its frontend style.' );
	}
	$filtered = playful_sparkle_wc_categories_shortcode( $attributes + array( 'hide_empty' => 'yes' ) );
	$assert( false === strpos( $filtered, '>Sibling</a>' ), 'Hide empty excludes empty direct children.' );

	$upload = wp_upload_bits(
		$suffix . '.png',
		null,
		base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lV0AAAAASUVORK5CYII=' )
	);
	if ( ! empty( $upload['error'] ) ) {
		throw new RuntimeException( $upload['error'] );
	}
	$attachment_paths[] = $upload['file'];
	$attachment = wp_insert_attachment(
		array( 'post_title' => $suffix, 'post_mime_type' => 'image/png', 'post_status' => 'inherit' ),
		$upload['file'],
		0,
		true
	);
	if ( is_wp_error( $attachment ) ) {
		throw new RuntimeException( $attachment->get_error_message() );
	}
	$post_ids[] = $attachment;
	$term = get_term( $child, 'product_cat' );
	$taxonomy_generation = playful_sparkle_wc_categories_cache_generation();
	update_term_meta( $child, 'thumbnail_id', $attachment );
	$assert( $attachment === playful_sparkle_wc_categories_get_image_attachment_id( $term, 'thumbnail' ), 'WooCommerce thumbnail metadata selects the attachment.' );
	$assert( $taxonomy_generation === playful_sparkle_wc_categories_cache_generation(), 'Changing image metadata does not invalidate category caches.' );
	delete_term_meta( $child, 'thumbnail_id' );
	update_term_meta( $child, 'category_image_id', $attachment );
	$assert( $attachment === playful_sparkle_wc_categories_get_image_attachment_id( $term, 'thumbnail' ), 'The category-image fallback selects the attachment.' );
	update_term_meta( $child, 'thumbnail_id', PHP_INT_MAX );
	$assert( 0 === playful_sparkle_wc_categories_get_image_attachment_id( $term, 'thumbnail' ), 'Invalid primary attachments use the placeholder.' );
	delete_term_meta( $child, 'thumbnail_id' );
	delete_term_meta( $child, 'category_image_id' );
	update_option( 'z_taxonomy_image_' . $child, $attachment );
	$assert( $attachment === playful_sparkle_wc_categories_get_image_attachment_id( $term, 'thumbnail' ), 'The legacy image fallback selects the attachment.' );
	delete_option( 'z_taxonomy_image_' . $child );
	$assert( 0 === playful_sparkle_wc_categories_get_image_attachment_id( $term, 'thumbnail' ), 'Missing image metadata falls back to the placeholder.' );
	$assert( '' !== playful_sparkle_wc_categories_render_image( $term, 'thumbnail' ), 'The WooCommerce placeholder renders for a missing image.' );

	$count_generation = playful_sparkle_wc_categories_cache_generation( 'count' );
	wp_update_post( array( 'ID' => $published, 'post_title' => $suffix . ' edited' ) );
	$assert( $count_generation === playful_sparkle_wc_categories_cache_generation( 'count' ), 'Editing a product title does not invalidate counts.' );
	wp_update_post( array( 'ID' => $draft, 'post_status' => 'publish' ) );
	$assert( 2 === playful_sparkle_wc_categories_get_deep_count( $child ), 'Publishing a product invalidates its cached count.' );
	wp_set_object_terms( $published, array( $sibling ), 'product_cat' );
	$assert( 1 === playful_sparkle_wc_categories_get_deep_count( $child ), 'Changing categories invalidates the old subtree count.' );
	wp_delete_post( $draft, true );
	$assert( 0 === playful_sparkle_wc_categories_get_deep_count( $child ), 'Deleting a published product invalidates its cached count.' );
	wp_update_term( $child, 'product_cat', array( 'name' => 'Edited child' ) );
	$assert( false !== strpos( playful_sparkle_wc_categories_shortcode( $attributes ), '>Edited child</a>' ), 'Editing a category invalidates cached children.' );
	wp_delete_term( $sibling, 'product_cat' );
	$output = playful_sparkle_wc_categories_shortcode( $attributes );
	$assert( false === strpos( $output, '>Sibling</a>' ), 'Deleting a category invalidates cached children.' );
} finally {
	$GLOBALS['wp_query'] = $original_query;
	foreach ( array_reverse( $post_ids ) as $post_id ) {
		wp_delete_post( $post_id, true );
	}
	foreach ( array_reverse( $term_ids ) as $term_id ) {
		delete_option( 'z_taxonomy_image_' . $term_id );
		if ( term_exists( $term_id, 'product_cat' ) ) {
			wp_delete_term( $term_id, 'product_cat' );
		}
	}
	foreach ( $attachment_paths as $attachment_path ) {
		if ( file_exists( $attachment_path ) ) {
			wp_delete_file( $attachment_path );
		}
	}
}

if ( $failures ) {
	fwrite( STDERR, implode( "\n", $failures ) . "\n" );
	exit( 1 );
}

echo "WooCommerce category integration checks passed.\n";
