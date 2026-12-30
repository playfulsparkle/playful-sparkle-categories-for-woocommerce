<?php
/**
 * Validation helpers for WooCommerce category block attributes.
 *
 * @package playful-sparkle-categories-for-woocommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Parse a numeric setting.
 *
 * @param mixed $value   Raw value.
 * @param int   $minimum Minimum.
 * @param int   $maximum Maximum.
 * @param int   $fallback Default.
 * @return int
 */
function playful_sparkle_wc_categories_parse_number( $value, $minimum, $maximum, $fallback ) {
	if ( ! is_numeric( $value ) || ! is_finite( (float) $value ) ) {
		return (int) $fallback;
	}

	return (int) max( $minimum, min( $maximum, round( (float) $value ) ) );
}

/** @return int */
function playful_sparkle_wc_categories_parse_dimension( $value ) {
	if ( is_int( $value ) || ( is_float( $value ) && is_finite( $value ) && floor( $value ) === $value ) ) {
		return $value >= 0 && $value <= 4096 ? (int) $value : 0;
	}
	if ( ! is_string( $value ) || ! preg_match( '/^\d+$/D', $value ) ) {
		return 0;
	}
	$value = ltrim( $value, '0' );
	return strlen( $value ) <= 4 && (int) $value <= 4096 ? (int) $value : 0;
}

/** @return string */
function playful_sparkle_wc_categories_parse_layout( $value ) {
	return in_array( $value, array( 'horizontal', 'vertical' ), true ) ? (string) $value : 'horizontal';
}

/** @return string */
function playful_sparkle_wc_categories_parse_thumbnail_effect( $value ) {
	return in_array( $value, array( 'none', 'zoom-in', 'zoom-out', 'grayscale-to-color' ), true ) ? (string) $value : 'zoom-in';
}

/** @return bool */
function playful_sparkle_wc_categories_parse_boolean( $value, $fallback ) {
	if ( is_bool( $value ) ) {
		return $value;
	}
	if ( is_int( $value ) && ( 0 === $value || 1 === $value ) ) {
		return 1 === $value;
	}
	if ( ! is_string( $value ) ) {
		return (bool) $fallback;
	}
	$value = strtolower( trim( $value ) );
	if ( in_array( $value, array( '1', 'true', 'yes', 'on' ), true ) ) {
		return true;
	}
	if ( in_array( $value, array( '0', 'false', 'no', 'off' ), true ) ) {
		return false;
	}
	return (bool) $fallback;
}

/** @return string */
function playful_sparkle_wc_categories_parse_image_size( $value ) {
	$value = is_string( $value ) ? sanitize_key( $value ) : 'thumbnail';
	$sizes = get_intermediate_image_sizes();
	$sizes[] = 'full';
	$sizes = array_values( array_unique( $sizes ) );
	return in_array( $value, $sizes, true ) ? $value : 'thumbnail';
}

/** @return int[] */
function playful_sparkle_wc_categories_parse_allowlist( $value ) {
	if ( ! is_string( $value ) ) {
		return array();
	}
	$ids = array();
	foreach ( explode( ',', $value ) as $part ) {
		$part = trim( $part );
		if ( ! preg_match( '/^\d+$/D', $part ) ) {
			continue;
		}
		$part = ltrim( $part, '0' );
		if ( '' !== $part && strlen( $part ) <= 9 ) {
			$ids[] = (int) $part;
		}
	}
	return array_values( array_unique( $ids ) );
}
