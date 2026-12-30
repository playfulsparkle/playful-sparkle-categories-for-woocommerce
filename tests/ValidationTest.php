<?php

use PHPUnit\Framework\TestCase;

/**
 * Covers allowlisted block and shortcode validation helpers.
 *
 * @package playful-sparkle-categories-for-woocommerce
 */
final class ValidationTest extends TestCase {
	/** @return void */
	public function test_layout_is_allowlisted(): void {
		$this->assertSame( 'horizontal', playful_sparkle_wc_categories_parse_layout( 'diagonal' ) );
		$this->assertSame( 'vertical', playful_sparkle_wc_categories_parse_layout( 'vertical' ) );
	}

	/** @return void */
	public function test_thumbnail_effect_is_allowlisted(): void {
		foreach ( array( 'none', 'zoom-in', 'zoom-out', 'grayscale-to-color' ) as $effect ) {
			$this->assertSame( $effect, playful_sparkle_wc_categories_parse_thumbnail_effect( $effect ) );
		}
		$this->assertSame( 'zoom-in', playful_sparkle_wc_categories_parse_thumbnail_effect( 'invalid' ) );
		$this->assertSame( 'zoom-in', playful_sparkle_wc_categories_parse_thumbnail_effect( array( 'none' ) ) );
	}

	/** @return void */
	public function test_numbers_are_bounded(): void {
		$this->assertSame( 6, playful_sparkle_wc_categories_parse_number( 99, 1, 6, 4 ) );
		$this->assertSame( 1, playful_sparkle_wc_categories_parse_number( 0, 1, 6, 4 ) );
		$this->assertSame( 4, playful_sparkle_wc_categories_parse_number( 'invalid', 1, 6, 4 ) );
	}

	/** @return void */
	public function test_allowlist_contains_unique_positive_ids(): void {
		$this->assertSame(
			array( 12, 34 ),
			playful_sparkle_wc_categories_parse_allowlist( '12,34,12,-2,invalid' )
		);
	}

	/** @return void */
	public function test_boolean_parser(): void {
		$this->assertTrue( playful_sparkle_wc_categories_parse_boolean( 'yes', false ) );
		$this->assertFalse( playful_sparkle_wc_categories_parse_boolean( 'no', true ) );
		$this->assertTrue( playful_sparkle_wc_categories_parse_boolean( array(), true ) );
		$this->assertFalse( playful_sparkle_wc_categories_parse_boolean( new stdClass(), false ) );
		$this->assertTrue( playful_sparkle_wc_categories_parse_boolean( 'unexpected', true ) );
	}

	/** @return void */
	public function test_dimensions_and_ids_reject_malformed_values(): void {
		foreach ( array( -1, 1.5, '1.5', '1e3', 4097, INF, array(), '1px' ) as $value ) {
			$this->assertSame( 0, playful_sparkle_wc_categories_parse_dimension( $value ) );
		}
		$this->assertSame( 0, playful_sparkle_wc_categories_parse_dimension( 0 ) );
		$this->assertSame( 4096, playful_sparkle_wc_categories_parse_dimension( '4096' ) );
		$this->assertSame( array( 12, 999999999 ), playful_sparkle_wc_categories_parse_allowlist( '12,012,1.5,1e2,999999999,1000000000' ) );
		$this->assertSame( 4, playful_sparkle_wc_categories_parse_number( INF, 1, 6, 4 ) );
	}
}
