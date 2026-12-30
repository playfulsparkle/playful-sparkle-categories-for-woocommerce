<?php

use PHPUnit\Framework\TestCase;

/**
 * Covers cache generations and shortcode/hook behavior.
 *
 * @package playful-sparkle-categories-for-woocommerce
 */
final class CacheAndShortcodeTest extends TestCase {
	/**
	 * Verifies request caches are isolated by blog and invalidation generation.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @return void
	 */
	public function test_request_caches_follow_blog_and_generation(): void {
		$GLOBALS['test_load_plugin'] = true;
		require __DIR__ . '/fixtures/renderer-wordpress-stubs.php';
		require __DIR__ . '/fixtures/plugin-hooks-stubs.php';
		define( 'HOUR_IN_SECONDS', 3600 );
		require dirname( __DIR__ ) . '/playful-sparkle-categories-for-woocommerce.php';
		$GLOBALS['test_transients'] = array();
		$GLOBALS['test_descendants'] = array( 1 => array( 20 => array( 21 ) ), 2 => array( 20 => array( 22, 23 ) ) );
		$GLOBALS['test_counts'] = array( 1 => 3, 2 => 7 );

		$GLOBALS['test_blog_id'] = 1;
		$this->assertSame( array( 20, 21 ), playful_sparkle_wc_categories_get_descendant_ids( 20 ) );
		$this->assertSame( 3, playful_sparkle_wc_categories_get_deep_count( 20 ) );
		$GLOBALS['test_blog_id'] = 2;
		$this->assertSame( array( 20, 22, 23 ), playful_sparkle_wc_categories_get_descendant_ids( 20 ) );
		$this->assertSame( 7, playful_sparkle_wc_categories_get_deep_count( 20 ) );
		$GLOBALS['test_blog_id'] = 1;
		$this->assertSame( 3, playful_sparkle_wc_categories_get_deep_count( 20 ) );
		$this->assertSame( 2, $GLOBALS['test_query_calls'] );
		$GLOBALS['test_counts'][1] = 4;
		playful_sparkle_wc_categories_term_count_changed( 20, 'product_cat' );
		$this->assertSame( 4, playful_sparkle_wc_categories_get_deep_count( 20 ) );
		$GLOBALS['test_descendants'][1][20] = array( 24 );
		playful_sparkle_wc_categories_term_changed( 20, 20, 'product_cat' );
		$this->assertSame( array( 20, 24 ), playful_sparkle_wc_categories_get_descendant_ids( 20 ) );
	}

	/**
	 * Verifies taxonomy, status, term-count, and relationship hooks invalidate cache scopes.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @return void
	 */
	public function test_invalidation_hooks_filter_taxonomy_status_and_relationships(): void {
		$GLOBALS['test_load_plugin'] = true;
		require __DIR__ . '/fixtures/renderer-wordpress-stubs.php';
		require __DIR__ . '/fixtures/plugin-hooks-stubs.php';
		define( 'HOUR_IN_SECONDS', 3600 );
		require dirname( __DIR__ ) . '/playful-sparkle-categories-for-woocommerce.php';
		$GLOBALS['test_transients'] = array();
		$this->assertSame( 3, $GLOBALS['test_hooks']['delete_term'][0][3] );
		$this->assertSame( 2, $GLOBALS['test_hooks']['edited_term_taxonomy'][0][3] );
		$this->assertSame( 6, $GLOBALS['test_hooks']['set_object_terms'][0][3] );
		$this->assertArrayNotHasKey( 'save_post_product', $GLOBALS['test_hooks'] );
		$taxonomy = playful_sparkle_wc_categories_cache_generation();
		playful_sparkle_wc_categories_term_changed( 1, 2, 'post_tag' );
		$this->assertSame( $taxonomy, playful_sparkle_wc_categories_cache_generation() );
		playful_sparkle_wc_categories_term_changed( 1, 2, 'product_cat' );
		$this->assertNotSame( $taxonomy, playful_sparkle_wc_categories_cache_generation() );
		$count = playful_sparkle_wc_categories_cache_generation( 'count' );
		$post = (object) array( 'post_type' => 'product' );
		playful_sparkle_wc_categories_product_status_changed( 'publish', 'publish', $post );
		playful_sparkle_wc_categories_term_count_changed( 2, 'product_cat' );
		playful_sparkle_wc_categories_product_status_finished();
		playful_sparkle_wc_categories_relationship_changed( 5, array(), array( 3, 2 ), 'product_cat', false, array( 2, 3 ) );
		$this->assertSame( $count, playful_sparkle_wc_categories_cache_generation( 'count' ) );
		playful_sparkle_wc_categories_product_status_changed( 'publish', 'draft', $post );
		playful_sparkle_wc_categories_product_status_finished();
		$this->assertNotSame( $count, playful_sparkle_wc_categories_cache_generation( 'count' ) );
		$count = playful_sparkle_wc_categories_cache_generation( 'count' );
		playful_sparkle_wc_categories_relationship_changed( 5, array(), array( 2 ), 'product_cat', false, array( 2, 3 ) );
		$this->assertNotSame( $count, playful_sparkle_wc_categories_cache_generation( 'count' ) );
	}

	/**
	 * Verifies shortcode styles, allowlists, and removed attribute compatibility.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @return void
	 */
	public function test_shortcode_styles_and_allowlist(): void {
		$GLOBALS['test_load_plugin'] = true;
		require __DIR__ . '/fixtures/renderer-wordpress-stubs.php';
		require __DIR__ . '/fixtures/plugin-hooks-stubs.php';
		define( 'HOUR_IN_SECONDS', 3600 );
		require dirname( __DIR__ ) . '/playful-sparkle-categories-for-woocommerce.php';
		$GLOBALS['test_queried_object'] = new WP_Term( 20, 'Category' );
		$GLOBALS['test_is_shop'] = false;
		$GLOBALS['test_is_search'] = false;
		$attributes = array( 'show_image' => 'no', 'show_count' => 'no' );
		$this->assertSame( '', playful_sparkle_wc_categories_shortcode( $attributes + array( 'category_id' => 'invalid,1e2' ) ) );
		$this->assertStringContainsString( 'Sub Category 1', playful_sparkle_wc_categories_shortcode( $attributes + array( 'category_id' => '20' ) ) );
		$this->assertSame( array( 'test-block-style' ), $GLOBALS['test_enqueued_styles'] );
		$GLOBALS['test_actions']['wp_footer'] = 1;
		$this->assertStringContainsString( '<link id="test-block-style-css">', playful_sparkle_wc_categories_shortcode( $attributes ) );
		$this->assertSame(
			playful_sparkle_wc_categories_shortcode( $attributes ),
			playful_sparkle_wc_categories_shortcode( $attributes + array( 'content_spacing' => 'compact' ) )
		);
		$this->assertSame(
			playful_sparkle_wc_categories_render( array( 'showImage' => false, 'showCount' => false ), true ),
			playful_sparkle_wc_categories_render( array( 'showImage' => false, 'showCount' => false, 'contentSpacing' => 'none' ), true )
		);
		$this->assertArrayNotHasKey( 'test_primed_terms', $GLOBALS );
	}

	/**
	 * Verifies image metadata and posts are primed only when thumbnails are enabled.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @return void
	 */
	public function test_images_are_primed_in_batches_only_when_enabled(): void {
		require __DIR__ . '/fixtures/renderer-wordpress-stubs.php';
		define( 'HOUR_IN_SECONDS', 3600 );
		require dirname( __DIR__ ) . '/src/render.php';
		$GLOBALS['test_queried_object'] = null;
		$GLOBALS['test_is_shop'] = true;
		$GLOBALS['test_is_search'] = false;
		$GLOBALS['test_attachment_id'] = 42;
		playful_sparkle_wc_categories_render( array( 'showImage' => false, 'showCount' => false ), true );
		$this->assertArrayNotHasKey( 'test_primed_terms', $GLOBALS );
		playful_sparkle_wc_categories_render( array( 'showImage' => true, 'showCount' => false ), true );
		$this->assertSame( array( array( 20, 25 ) ), $GLOBALS['test_primed_terms'] );
		$this->assertSame( array( array( 42 ) ), $GLOBALS['test_primed_posts'] );
		$this->assertSame( array( array( 42 ) ), $GLOBALS['test_primed_post_meta'] );
	}
}
