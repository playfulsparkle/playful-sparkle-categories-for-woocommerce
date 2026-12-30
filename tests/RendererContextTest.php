<?php

use PHPUnit\Framework\TestCase;

/**
 * Covers shop, category, REST preview, and presentation renderer contexts.
 *
 * @package playful-sparkle-categories-for-woocommerce
 */
final class RendererContextTest extends TestCase {
	/**
	 * Verifies direct children are selected for shop and category archive contexts.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @return void
	 */
	public function test_shop_and_category_contexts_render_their_direct_children(): void {
		require __DIR__ . '/fixtures/renderer-wordpress-stubs.php';
		define( 'HOUR_IN_SECONDS', 3600 );
		require_once dirname( __DIR__ ) . '/src/render.php';
		$GLOBALS['test_queried_object'] = null;
		$GLOBALS['test_is_shop'] = true;
		$GLOBALS['test_is_search'] = false;
		$attributes = array( 'showImage' => false, 'showCount' => false );

		$shop = playful_sparkle_wc_categories_render( $attributes, true );
		$this->assertStringContainsString( 'Main Category 1', $shop );
		$this->assertStringContainsString( 'Main Category 2', $shop );
		$this->assertStringNotContainsString( 'Sub Category 1', $shop );
		$this->assertSame( '', playful_sparkle_wc_categories_render( $attributes + array( 'categoryId' => array( 20 ) ), true ) );

		$GLOBALS['test_queried_object'] = new WP_Term( 20, 'Main Category 1' );
		$GLOBALS['test_is_shop'] = false;
		$category = playful_sparkle_wc_categories_render( $attributes, true );
		$this->assertStringContainsString( 'Sub Category 1', $category );
		$this->assertStringNotContainsString( 'Main Category 1', $category );
		$this->assertSame( '', playful_sparkle_wc_categories_render( $attributes + array( 'categoryId' => array( 25 ) ), true ) );

		$GLOBALS['test_queried_object'] = null;
		$this->assertSame( '', playful_sparkle_wc_categories_render( $attributes, true ) );
		$GLOBALS['test_is_shop'] = true;
		$GLOBALS['test_is_search'] = true;
		$this->assertSame( '', playful_sparkle_wc_categories_render( $attributes, true ) );
	}

	/**
	 * Verifies shop-preview context is honored only in REST requests.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @return void
	 */
	public function test_shop_post_context_is_used_only_for_rest_preview(): void {
		require __DIR__ . '/fixtures/renderer-wordpress-stubs.php';
		define( 'HOUR_IN_SECONDS', 3600 );
		require_once dirname( __DIR__ ) . '/src/render.php';
		$GLOBALS['test_queried_object'] = null;
		$GLOBALS['test_is_shop'] = false;
		$GLOBALS['test_is_search'] = false;
		$GLOBALS['test_is_rest'] = true;
		$attributes = array( 'showImage' => false, 'showCount' => false );
		$block = (object) array( 'context' => array( 'postId' => 52 ) );

		ob_start();
		include dirname( __DIR__ ) . '/src/block-render.php';
		$preview = ob_get_clean();
		$this->assertStringContainsString( 'Main Category 1', $preview );

		$block->context['postId'] = 53;
		ob_start();
		include dirname( __DIR__ ) . '/src/block-render.php';
		$this->assertSame( '', ob_get_clean() );

		$block->context['postId'] = 52;
		$GLOBALS['test_is_rest'] = false;
		ob_start();
		include dirname( __DIR__ ) . '/src/block-render.php';
		$this->assertSame( '', ob_get_clean() );
	}

	/**
	 * Verifies hide-empty filtering is independent for block and shortcode rendering.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @return void
	 */
	public function test_hide_empty_is_independent_for_block_and_shortcode(): void {
		$GLOBALS['test_load_plugin'] = true;
		require __DIR__ . '/fixtures/renderer-wordpress-stubs.php';
		define( 'HOUR_IN_SECONDS', 3600 );
		require __DIR__ . '/fixtures/plugin-hooks-stubs.php';
		require dirname( __DIR__ ) . '/playful-sparkle-categories-for-woocommerce.php';
		$GLOBALS['test_transients'] = array( 'ps_wc_categories_cache_version_1' => 'version' );
		$GLOBALS['test_queried_object'] = null;
		$GLOBALS['test_is_shop'] = true;
		$GLOBALS['test_is_search'] = false;
		$GLOBALS['test_term_children'] = array(
			0  => array( new WP_Term( 20, 'Main Category 1' ), new WP_Term( 25, 'Main Category 2' ) ),
			20 => array( new WP_Term( 21, 'Sub Category 1' ), new WP_Term( 22, 'Sub Category 2' ) ),
		);
		$GLOBALS['test_nonempty_ids'] = array( 20, 21 );
		$attributes = array( 'showImage' => false, 'showCount' => false );

		$all = playful_sparkle_wc_categories_render( $attributes, true );
		$filtered = playful_sparkle_wc_categories_render( $attributes + array( 'hideEmpty' => true ), true );
		$this->assertStringContainsString( 'Main Category 2', $all );
		$this->assertStringContainsString( 'Main Category 1', $filtered );
		$this->assertStringNotContainsString( 'Main Category 2', $filtered );

		$shortcode_attributes = array( 'show_image' => 'no', 'show_count' => 'no' );
		$this->assertStringNotContainsString( 'Main Category 2', playful_sparkle_wc_categories_shortcode( $shortcode_attributes + array( 'hide_empty' => 'yes' ) ) );
		$this->assertStringContainsString( 'Main Category 2', playful_sparkle_wc_categories_shortcode( $shortcode_attributes + array( 'hide_empty' => 'no' ) ) );
		$this->assertStringContainsString( 'Main Category 2', playful_sparkle_wc_categories_shortcode( $shortcode_attributes ) );

		$GLOBALS['test_queried_object'] = new WP_Term( 20, 'Main Category 1' );
		$GLOBALS['test_is_shop'] = false;
		$this->assertStringContainsString( 'Sub Category 2', playful_sparkle_wc_categories_render( $attributes, true ) );
		$filtered_children = playful_sparkle_wc_categories_render( $attributes + array( 'hideEmpty' => true ), true );
		$this->assertStringContainsString( 'Sub Category 1', $filtered_children );
		$this->assertStringNotContainsString( 'Sub Category 2', $filtered_children );
	}

	/**
	 * Verifies validated thumbnail presentation options reach block and shortcode markup.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @return void
	 */
	public function test_thumbnail_options_are_rendered_for_block_and_shortcode(): void {
		$GLOBALS['test_load_plugin'] = true;
		require __DIR__ . '/fixtures/renderer-wordpress-stubs.php';
		define( 'HOUR_IN_SECONDS', 3600 );
		require __DIR__ . '/fixtures/plugin-hooks-stubs.php';
		require dirname( __DIR__ ) . '/playful-sparkle-categories-for-woocommerce.php';
		$GLOBALS['test_queried_object'] = null;
		$GLOBALS['test_is_shop'] = true;
		$GLOBALS['test_is_search'] = false;

		$default = playful_sparkle_wc_categories_render( array( 'showCount' => false ) );
		$this->assertStringContainsString( 'ps-wc-categories--effect-zoom-in', $default );
		$this->assertStringContainsString( '--ps-wc-thumbnail-radius:6px;', $default );
		$this->assertStringNotContainsString( '--ps-wc-thumbnail-width:', $default );
		$this->assertStringNotContainsString( '--ps-wc-thumbnail-height:', $default );
		$block = playful_sparkle_wc_categories_render(
			array( 'showCount' => false, 'thumbnailBorderRadius' => 120, 'thumbnailEffect' => 'grayscale-to-color' )
		);
		$this->assertStringContainsString( 'ps-wc-categories--effect-grayscale-to-color', $block );
		$this->assertStringContainsString( '--ps-wc-thumbnail-radius:100px;', $block );

		$shortcode = playful_sparkle_wc_categories_shortcode(
			array( 'show_count' => 'no', 'thumbnail_border_radius' => '-5', 'thumbnail_effect' => 'zoom-out' )
		);
		$this->assertStringContainsString( 'ps-wc-categories--effect-zoom-out', $shortcode );
		$this->assertStringContainsString( '--ps-wc-thumbnail-radius:0px;', $shortcode );
		$invalid = playful_sparkle_wc_categories_shortcode(
			array( 'show_count' => 'no', 'thumbnail_border_radius' => 'invalid', 'thumbnail_effect' => 'invalid' )
		);
		$this->assertStringContainsString( 'ps-wc-categories--effect-zoom-in', $invalid );
		$this->assertStringContainsString( '--ps-wc-thumbnail-radius:6px;', $invalid );

		$dimensions = playful_sparkle_wc_categories_render(
			array( 'showCount' => false, 'thumbnailWidth' => 160, 'thumbnailHeight' => 90 )
		);
		$this->assertStringContainsString( 'ps-wc-categories--thumbnail-width', $dimensions );
		$this->assertStringContainsString( 'ps-wc-categories--thumbnail-dimensions', $dimensions );
		$this->assertStringContainsString( '--ps-wc-thumbnail-width:160px;', $dimensions );
		$this->assertStringContainsString( '--ps-wc-thumbnail-height:90px;', $dimensions );
		$shortcode_dimensions = playful_sparkle_wc_categories_shortcode(
			array( 'show_count' => 'no', 'thumbnail_width' => '125', 'thumbnail_height' => '80' )
		);
		$this->assertStringContainsString( '--ps-wc-thumbnail-width:125px;', $shortcode_dimensions );
		$this->assertStringContainsString( '--ps-wc-thumbnail-height:80px;', $shortcode_dimensions );
		$width_only = playful_sparkle_wc_categories_render(
			array( 'showCount' => false, 'thumbnailWidth' => 75 )
		);
		$this->assertStringContainsString( '--ps-wc-thumbnail-width:75px;', $width_only );
		$this->assertStringNotContainsString( '--ps-wc-thumbnail-height:', $width_only );
		$height_only = playful_sparkle_wc_categories_shortcode(
			array( 'show_count' => 'no', 'thumbnail_width' => '-1', 'thumbnail_height' => '80' )
		);
		$this->assertStringNotContainsString( 'ps-wc-categories--thumbnail-width', $height_only );
		$this->assertStringContainsString( 'ps-wc-categories--thumbnail-dimensions', $height_only );
		$this->assertStringNotContainsString( '--ps-wc-thumbnail-width:', $height_only );
		$this->assertStringContainsString( '--ps-wc-thumbnail-height:80px;', $height_only );
	}

	/**
	 * Verifies current and legacy thumbnail-size attributes resolve consistently.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @return void
	 */
	public function test_thumbnail_resolution_accepts_new_and_legacy_attributes(): void {
		$GLOBALS['test_load_plugin'] = true;
		require __DIR__ . '/fixtures/renderer-wordpress-stubs.php';
		define( 'HOUR_IN_SECONDS', 3600 );
		require __DIR__ . '/fixtures/plugin-hooks-stubs.php';
		require dirname( __DIR__ ) . '/playful-sparkle-categories-for-woocommerce.php';
		$GLOBALS['test_queried_object'] = null;
		$GLOBALS['test_is_shop'] = true;
		$GLOBALS['test_is_search'] = false;

		$block_cases = array(
			array( array(), 'thumbnail' ),
			array( array( 'thumbnailResolution' => 'large' ), 'large' ),
		);
		foreach ( $block_cases as list( $attributes, $expected ) ) {
			$GLOBALS['test_rendered_image_sizes'] = array();
			playful_sparkle_wc_categories_render( $attributes + array( 'showCount' => false ) );
			$this->assertSame( array( $expected, $expected ), $GLOBALS['test_rendered_image_sizes'] );
		}

		$saved_block_cases = array(
			array( array( 'imageSize' => 'medium' ), 'medium' ),
			array( array( 'imageSize' => 'medium', 'thumbnailSize' => 'thumbnail' ), 'thumbnail' ),
			array( array( 'thumbnailSize' => 'large' ), 'large' ),
			array( array( 'thumbnailSize' => 'large', 'thumbnailResolution' => 'medium' ), 'medium' ),
		);
		foreach ( $saved_block_cases as list( $saved, $expected ) ) {
			$GLOBALS['test_rendered_image_sizes'] = array();
			$block = (object) array( 'parsed_block' => array( 'attrs' => $saved ) );
			$attributes = array( 'showCount' => false, 'thumbnailResolution' => $saved['thumbnailResolution'] ?? 'thumbnail' );
			ob_start();
			include dirname( __DIR__ ) . '/src/block-render.php';
			ob_end_clean();
			$this->assertSame( array( $expected, $expected ), $GLOBALS['test_rendered_image_sizes'] );
		}

		$shortcode_cases = array(
			array( array(), 'thumbnail' ),
			array( array( 'image_size' => 'medium' ), 'medium' ),
			array( array( 'thumbnail_size' => 'large' ), 'large' ),
			array( array( 'image_size' => 'medium', 'thumbnail_size' => 'thumbnail' ), 'thumbnail' ),
			array( array( 'thumbnail_resolution' => 'medium', 'thumbnail_size' => 'large' ), 'medium' ),
		);
		foreach ( $shortcode_cases as list( $attributes, $expected ) ) {
			$GLOBALS['test_rendered_image_sizes'] = array();
			playful_sparkle_wc_categories_shortcode( $attributes + array( 'show_count' => 'no' ) );
			$this->assertSame( array( $expected, $expected ), $GLOBALS['test_rendered_image_sizes'] );
		}
	}
}
