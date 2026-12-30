<?php

use PHPUnit\Framework\TestCase;

final class RenderTemplateTest extends TestCase {
	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_block_template_can_render_repeatedly_after_renderer_is_loaded(): void {
		require __DIR__ . '/fixtures/renderer-wordpress-stubs.php';
		define( 'HOUR_IN_SECONDS', 3600 );
		require_once dirname( __DIR__ ) . '/src/render.php';
		$GLOBALS['test_queried_object'] = null;
		$GLOBALS['test_is_shop'] = true;
		$GLOBALS['test_is_search'] = false;
		$block = (object) array();
		$attributes = array( 'showImage' => false, 'showCount' => false );

		ob_start();
		include dirname( __DIR__ ) . '/src/block-render.php';
		include dirname( __DIR__ ) . '/src/block-render.php';
		$output = ob_get_clean();

		$this->assertSame( 2, substr_count( $output, 'Main Category 1' ) );
	}
}
