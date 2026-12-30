<?php

use PHPUnit\Framework\TestCase;

/**
 * Verifies the category list markup remains keyboard and screen-reader accessible.
 *
 * @package playful-sparkle-categories-for-woocommerce
 */
final class AccessibilityTest extends TestCase {
	/**
	 * Checks that each category item exposes one meaningful accessible link.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @return void
	 */
	public function test_category_navigation_has_one_accessible_link_per_item(): void {
		require __DIR__ . '/fixtures/renderer-wordpress-stubs.php';
		define( 'HOUR_IN_SECONDS', 3600 );
		require_once dirname( __DIR__ ) . '/src/render.php';
		$GLOBALS['test_queried_object'] = null;
		$GLOBALS['test_is_shop'] = true;
		$GLOBALS['test_is_search'] = false;

		foreach ( array( false, true ) as $shortcode ) {
			foreach ( array( null, 0, 123 ) as $attachment_id ) {
				$GLOBALS['test_attachment_id'] = $attachment_id;
				$html = playful_sparkle_wc_categories_render(
					array( 'showImage' => null !== $attachment_id, 'showCount' => false ),
					$shortcode
				);
				$document = new DOMDocument();
				$this->assertTrue( $document->loadHTML( $html, LIBXML_NOERROR | LIBXML_NOWARNING ) );
				$xpath = new DOMXPath( $document );
				$items = $xpath->query( '//nav[@aria-label="Product categories"]/ul/li' );
				$this->assertCount( 2, $items );

				foreach ( $items as $item ) {
					$links = $xpath->query( './div/a[@class="ps-wc-categories__name" and string-length(normalize-space(.)) > 0]', $item );
					$this->assertCount( 1, $links );
					$this->assertCount( 1, $xpath->query( './/a[not(@tabindex="-1")]', $item ) );
					$images = $xpath->query( './a[@class="ps-wc-categories__thumbnail" and @aria-hidden="true" and @tabindex="-1"]/img[@alt=""]', $item );
					$this->assertCount( null === $attachment_id ? 0 : 1, $images );
					if ( null !== $attachment_id ) {
						$this->assertSame( $links->item( 0 )->getAttribute( 'href' ), $images->item( 0 )->parentNode->getAttribute( 'href' ) );
					}
				}
			}
		}
	}
}
