<?php
/**
 * Shared server-side renderer for the block and shortcode.
 *
 * @package playful-sparkle-categories-for-woocommerce
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/validate.php';

/**
 * Retrieves or invalidates a per-blog cache-generation token.
 *
 * The token scopes child, descendant, and product-count transient keys. Invalidation
 * creates a unique value once per request and stores it for one hour.
 *
 * @param string $group      Cache scope: taxonomy or count.
 * @param bool   $invalidate Whether to advance the generation for this scope.
 * @return string Current or newly invalidated cache-generation token.
 */
function playful_sparkle_wc_categories_cache_generation( $group = 'taxonomy', $invalidate = false ) {
	static $generations = array();
	$blog_id = (int) get_current_blog_id();
	$request_key = $blog_id . '_' . $group;
	$key = 'ps_wc_categories_' . $group . '_version_' . $blog_id;
	if ( $invalidate ) {
		if ( ! isset( $generations[ $request_key ] ) || ! $generations[ $request_key ]['dirty'] ) {
			$version = uniqid( 'pswc_', true );
			set_transient( $key, $version, HOUR_IN_SECONDS );
			$generations[ $request_key ] = array( 'version' => $version, 'dirty' => true );
		}
		return $generations[ $request_key ]['version'];
	}
	if ( ! isset( $generations[ $request_key ] ) ) {
		$version = get_transient( $key );
		if ( false === $version ) {
			$version = uniqid( 'pswc_', true );
			set_transient( $key, $version, HOUR_IN_SECONDS );
		}
		$generations[ $request_key ] = array( 'version' => (string) $version, 'dirty' => false );
	}
	$generations[ $request_key ]['dirty'] = false;
	return $generations[ $request_key ]['version'];
}

/**
 * Retrieves immediate product-category children for a parent term.
 *
 * Results are cached in the WordPress transient API and in a per-request static cache.
 * The cache key includes the current blog and taxonomy/count generation values.
 *
 * @param int  $parent_id Product-category term ID, or 0 for top-level categories.
 * @param bool $hide_empty Whether to exclude categories without published products.
 * @return WP_Term[] Direct child terms sorted by name; empty on query failure.
 */
function playful_sparkle_wc_categories_get_children( $parent_id, $hide_empty = false ) {
	static $request_cache = array();
	$key = (int) $parent_id;
	$cache_key = $key . ( $hide_empty ? '_nonempty' : '' );
	$blog_id = (int) get_current_blog_id();
	$generation = playful_sparkle_wc_categories_cache_generation();
	if ( $hide_empty ) {
		$generation .= '_' . playful_sparkle_wc_categories_cache_generation( 'count' );
	}
	$request_key = $blog_id . '_' . $cache_key . '_' . $generation;
	if ( array_key_exists( $request_key, $request_cache ) ) {
		return $request_cache[ $request_key ];
	}

	$transient_key = 'ps_wc_categories_children_' . $request_key;
	$cached = get_transient( $transient_key );
	if ( is_array( $cached ) ) {
		$request_cache[ $request_key ] = $cached;
		return $cached;
	}

	$children = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $key,
			'hide_empty' => $hide_empty,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	if ( is_wp_error( $children ) ) {
		$request_cache[ $request_key ] = array();
		return array();
	}

	$request_cache[ $request_key ] = $children;
	set_transient( $transient_key, $children, HOUR_IN_SECONDS );
	return $children;
}

/**
 * Retrieves a category term and all of its descendants.
 *
 * @param int $term_id Product-category term ID.
 * @return int[] Unique term IDs containing the requested term and descendants.
 */
function playful_sparkle_wc_categories_get_descendant_ids( $term_id ) {
	static $request_cache = array();
	$term_id = absint( $term_id );
	$blog_id = (int) get_current_blog_id();
	$request_key = $blog_id . '_' . $term_id . '_' . playful_sparkle_wc_categories_cache_generation();
	if ( isset( $request_cache[ $request_key ] ) ) {
		return $request_cache[ $request_key ];
	}
	$transient_key = 'ps_wc_categories_descendants_' . $request_key;
	$cached = get_transient( $transient_key );
	if ( is_array( $cached ) ) {
		$request_cache[ $request_key ] = $cached;
		return $cached;
	}

	$descendants = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'child_of'   => $term_id,
			'fields'     => 'ids',
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $descendants ) ) {
		$descendants = array();
	}

	$ids = array_values( array_unique( array_merge( array( $term_id ), array_map( 'absint', $descendants ) ) ) );
	$request_cache[ $request_key ] = $ids;
	set_transient( $transient_key, $ids, HOUR_IN_SECONDS );
	return $ids;
}

/**
 * Counts published products assigned to a category subtree.
 *
 * The count includes the category itself and all descendant category IDs. It uses
 * a WordPress product query and caches the found post count for one hour.
 *
 * @param int $term_id Root product-category term ID.
 * @return int Number of published products in the category subtree.
 */
function playful_sparkle_wc_categories_get_deep_count( $term_id ) {
	static $request_cache = array();
	$term_id = absint( $term_id );
	$blog_id = (int) get_current_blog_id();
	$request_key = $blog_id . '_' . $term_id . '_' . playful_sparkle_wc_categories_cache_generation() . '_' . playful_sparkle_wc_categories_cache_generation( 'count' );
	if ( isset( $request_cache[ $request_key ] ) ) {
		return $request_cache[ $request_key ];
	}
	$transient_key = 'ps_wc_categories_count_' . $request_key;
	$cached = get_transient( $transient_key );
	if ( false !== $cached ) {
		$count = max( 0, (int) $cached );
		$request_cache[ $request_key ] = $count;
		return $count;
	}

	$ids = playful_sparkle_wc_categories_get_descendant_ids( $term_id );
	$query = new WP_Query(
		array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Counting descendants requires the product-category taxonomy relation.
			'tax_query'              => array(
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $ids,
					'operator' => 'IN',
				),
			),
		)
	);

	$count = max( 0, (int) $query->found_posts );
	$request_cache[ $request_key ] = $count;
	set_transient( $transient_key, $count, HOUR_IN_SECONDS );
	return $count;
}

/**
 * Resolves a category thumbnail attachment ID from supported metadata sources.
 *
 * The WooCommerce thumbnail metadata key is checked first, followed by the
 * category_image_id key and the legacy z_taxonomy_image option.
 *
 * @param WP_Term $term       Product-category term.
 * @param string  $image_size Registered image-size slug (used by callers for validation context).
 * @return int Attachment post ID, or 0 when no valid image attachment is found.
 */
function playful_sparkle_wc_categories_get_image_attachment_id( $term, $image_size ) {
	$attachment_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $attachment_id <= 0 ) {
		$attachment_id = (int) get_term_meta( $term->term_id, 'category_image_id', true );
	}
	if ( $attachment_id <= 0 ) {
		$attachment_id = (int) get_option( 'z_taxonomy_image_' . $term->term_id, 0 );
	}
	if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
		return 0;
	}
	return $attachment_id;
}

/**
 * Builds category thumbnail markup or the WooCommerce placeholder.
 *
 * @param WP_Term $term       Product-category term.
 * @param string  $image_size Registered WordPress image-size slug.
 * @return string Escaped attachment or placeholder markup, or an empty string.
 */
function playful_sparkle_wc_categories_render_image( $term, $image_size ) {
	$attachment_id = playful_sparkle_wc_categories_get_image_attachment_id( $term, $image_size );
	$attributes = array(
		'class' => 'ps-wc-categories__image',
		'alt'   => '',
	);
	if ( $attachment_id > 0 ) {
		return wp_get_attachment_image( $attachment_id, $image_size, false, $attributes ) ?: '';
	}
	if ( function_exists( 'wc_placeholder_img' ) ) {
		return wc_placeholder_img( $image_size, $attributes );
	}
	return '';
}

/**
 * Primes WordPress object caches for category and attachment images.
 *
 * This batch-primes term metadata and attachment posts used while rendering a child
 * category list, reducing repeated database lookups.
 *
 * @param array<int, WP_Term|mixed> $children Candidate child terms.
 * @return void
 */
function playful_sparkle_wc_categories_prime_images( $children ) {
	$term_ids = array();
	foreach ( $children as $child ) {
		if ( $child instanceof WP_Term ) {
			$term_ids[] = (int) $child->term_id;
		}
	}
	if ( ! $term_ids ) {
		return;
	}
	update_meta_cache( 'term', $term_ids );
	$attachment_ids = array();
	foreach ( $term_ids as $term_id ) {
		$id = (int) get_term_meta( $term_id, 'thumbnail_id', true );
		if ( $id <= 0 ) {
			$id = (int) get_term_meta( $term_id, 'category_image_id', true );
		}
		if ( $id <= 0 ) {
			$id = (int) get_option( 'z_taxonomy_image_' . $term_id, 0 );
		}
		if ( $id > 0 ) {
			$attachment_ids[] = $id;
		}
	}
	if ( $attachment_ids ) {
		$attachment_ids = array_unique( $attachment_ids );
		// Core's cache primer preserves attachment statuses and skips already-cached posts.
		_prime_post_caches( $attachment_ids, false, false );
		$existing_ids = array_filter( $attachment_ids, 'get_post' );
		if ( $existing_ids ) {
			// WordPress needs attached-file metadata before it can validate an image.
			update_postmeta_cache( $existing_ids );
		}
	}
}

/**
 * Normalizes and validates presentation attributes for the shared renderer.
 *
 * @param mixed $raw_attributes Raw block or shortcode presentation attributes.
 * @return array<string, mixed> Validated renderer attributes.
 */
function playful_sparkle_wc_categories_normalize_attributes( $raw_attributes ) {
	$raw_attributes = is_array( $raw_attributes ) ? $raw_attributes : array();

	return array(
		'layout'                => playful_sparkle_wc_categories_parse_layout( $raw_attributes['layout'] ?? 'horizontal' ),
		'showImage'             => playful_sparkle_wc_categories_parse_boolean( $raw_attributes['showImage'] ?? true, true ),
		'thumbnailResolution'   => playful_sparkle_wc_categories_parse_image_size( $raw_attributes['thumbnailResolution'] ?? 'thumbnail' ),
		'thumbnailWidth'        => playful_sparkle_wc_categories_parse_dimension( $raw_attributes['thumbnailWidth'] ?? 0 ),
		'thumbnailHeight'       => playful_sparkle_wc_categories_parse_dimension( $raw_attributes['thumbnailHeight'] ?? 0 ),
		'thumbnailBorderRadius' => playful_sparkle_wc_categories_parse_number( $raw_attributes['thumbnailBorderRadius'] ?? 6, 0, 100, 6 ),
		'thumbnailEffect'       => playful_sparkle_wc_categories_parse_thumbnail_effect( $raw_attributes['thumbnailEffect'] ?? 'zoom-in' ),
		'columnsDesktop'        => playful_sparkle_wc_categories_parse_number( $raw_attributes['columnsDesktop'] ?? 4, 1, 6, 4 ),
		'columnsTablet'         => playful_sparkle_wc_categories_parse_number( $raw_attributes['columnsTablet'] ?? 2, 1, 4, 2 ),
		'columnsMobile'         => playful_sparkle_wc_categories_parse_number( $raw_attributes['columnsMobile'] ?? 1, 1, 2, 1 ),
		'showCount'             => playful_sparkle_wc_categories_parse_boolean( $raw_attributes['showCount'] ?? true, true ),
		'hideEmpty'             => playful_sparkle_wc_categories_parse_boolean( $raw_attributes['hideEmpty'] ?? false, false ),
	);
}

/**
 * Resolves the category archive or shop page that supplies direct children.
 *
 * @param array $raw_attributes Raw block or shortcode attributes.
 * @param bool  $preview_shop   Whether the WooCommerce shop is the REST preview context.
 * @return int|false Parent term ID, or false when the current context is unsupported.
 */
function playful_sparkle_wc_categories_resolve_parent_id( $raw_attributes, $preview_shop ) {
	$current_term = get_queried_object();
	if ( $current_term instanceof WP_Term && 'product_cat' === $current_term->taxonomy ) {
		$parent_id = (int) $current_term->term_id;
	} elseif ( ( $preview_shop || is_shop() ) && ! is_search() ) {
		$parent_id = 0;
	} else {
		return false;
	}

	if ( isset( $raw_attributes['categoryId'] ) ) {
		$allowlist = is_array( $raw_attributes['categoryId'] ) ? $raw_attributes['categoryId'] : array();
		if ( ! in_array( $parent_id, $allowlist, true ) ) {
			return false;
		}
	}

	return $parent_id;
}

/**
 * Builds the class and style values shared by block and shortcode wrappers.
 *
 * @param array $attributes Validated presentation attributes.
 * @return array{class:string, style:string} Wrapper class and style values.
 */
function playful_sparkle_wc_categories_get_wrapper_presentation( $attributes ) {
	$class_names = array(
		'ps-wc-categories',
		'ps-wc-categories--layout-' . $attributes['layout'],
		'ps-wc-categories--effect-' . $attributes['thumbnailEffect'],
	);
	if ( $attributes['thumbnailWidth'] > 0 ) {
		$class_names[] = 'ps-wc-categories--thumbnail-width';
	}
	if ( $attributes['thumbnailWidth'] > 0 || $attributes['thumbnailHeight'] > 0 ) {
		$class_names[] = 'ps-wc-categories--thumbnail-dimensions';
	}

	$style = sprintf(
		'--ps-wc-desktop-columns:%1$d;--ps-wc-tablet-columns:%2$d;--ps-wc-mobile-columns:%3$d;--ps-wc-thumbnail-radius:%4$dpx;',
		$attributes['columnsDesktop'],
		$attributes['columnsTablet'],
		$attributes['columnsMobile'],
		$attributes['thumbnailBorderRadius']
	);
	if ( $attributes['thumbnailWidth'] > 0 ) {
		$style .= sprintf( '--ps-wc-thumbnail-width:%dpx;', $attributes['thumbnailWidth'] );
	}
	if ( $attributes['thumbnailHeight'] > 0 ) {
		$style .= sprintf( '--ps-wc-thumbnail-height:%dpx;', $attributes['thumbnailHeight'] );
	}

	return array(
		'class' => implode( ' ', $class_names ),
		'style' => $style,
	);
}

/**
 * Builds a single escaped category-list item.
 *
 * @param WP_Term $child      Product-category term.
 * @param array   $attributes Validated presentation attributes.
 * @return string Escaped category item markup.
 */
function playful_sparkle_wc_categories_render_category_item( $child, $attributes ) {
	$term_link = get_term_link( $child, 'product_cat' );
	if ( is_wp_error( $term_link ) || ! is_string( $term_link ) || '' === $term_link ) {
		return '';
	}

	$url = esc_url( $term_link );
	$name = esc_html( $child->name );
	$markup = '<li class="ps-wc-categories__item">';
	if ( $attributes['showImage'] ) {
		$image = playful_sparkle_wc_categories_render_image( $child, $attributes['thumbnailResolution'] );
		$markup .= '<a class="ps-wc-categories__thumbnail" href="' . $url . '" aria-hidden="true" tabindex="-1">' . $image . '</a>';
	}
	$markup .= '<div class="ps-wc-categories__content">';
	$markup .= '<a class="ps-wc-categories__name" href="' . $url . '">' . $name . '</a>';
	if ( $attributes['showCount'] ) {
		$count = playful_sparkle_wc_categories_get_deep_count( $child->term_id );
		$count_label = sprintf(
			/* translators: %d: Number of published products in the category subtree. */
			_n( '%d product', '%d products', $count, 'playful-sparkle-categories-for-woocommerce' ),
			$count
		);
		$markup .= '<span class="ps-wc-categories__count">' . esc_html( $count_label ) . '</span>';
	}

	return $markup . '</div></li>';
}

/**
 * Shared block and shortcode renderer.
 *
 * Validates presentation attributes, determines the current category or shop context,
 * queries direct children, and produces accessible, escaped list markup. The function
 * returns an empty string outside a supported context or when no children are available.
 *
 * @param array{
 *     layout?: string,
 *     showImage?: bool|string|int,
 *     thumbnailResolution?: string,
 *     thumbnailWidth?: int|string,
 *     thumbnailHeight?: int|string,
 *     thumbnailBorderRadius?: int|float|string,
 *     thumbnailEffect?: string,
 *     columnsDesktop?: int|float|string,
 *     columnsTablet?: int|float|string,
 *     columnsMobile?: int|float|string,
 *     showCount?: bool|string|int,
 *     hideEmpty?: bool|string|int,
 *     categoryId?: int[]|string
 * }|mixed $raw_attributes Block or mapped shortcode attributes.
 * @param bool $shortcode    Whether to render shortcode wrapper attributes instead of block wrapper attributes.
 * @param bool $preview_shop Whether to treat the WooCommerce shop page as a root context in REST preview.
 * @return string Escaped category navigation markup, or an empty string.
 */
function playful_sparkle_wc_categories_render( $raw_attributes, $shortcode = false, $preview_shop = false ) {
	if ( ! playful_sparkle_wc_categories_is_available() ) {
		return '';
	}
	$raw_attributes = is_array( $raw_attributes ) ? $raw_attributes : array();
	$attributes = playful_sparkle_wc_categories_normalize_attributes( $raw_attributes );
	$parent_id = playful_sparkle_wc_categories_resolve_parent_id( $raw_attributes, $preview_shop );
	if ( false === $parent_id ) {
		return '';
	}

	$children = playful_sparkle_wc_categories_get_children( $parent_id, $attributes['hideEmpty'] );
	if ( empty( $children ) ) {
		return '';
	}
	if ( $attributes['showImage'] ) {
		playful_sparkle_wc_categories_prime_images( $children );
	}

	$presentation = playful_sparkle_wc_categories_get_wrapper_presentation( $attributes );

	if ( $shortcode ) {
		$wrapper_attributes = 'class="' . esc_attr( $presentation['class'] ) . '" style="' . esc_attr( $presentation['style'] ) . '"';
	} else {
		$wrapper_attributes = get_block_wrapper_attributes(
			array(
				'class' => $presentation['class'],
				'style' => $presentation['style'],
			)
		);
	}

	$markup = '<div ' . $wrapper_attributes . '><nav aria-label="' . esc_attr__( 'Product categories', 'playful-sparkle-categories-for-woocommerce' ) . '"><ul class="ps-wc-categories__grid">';
	foreach ( $children as $child ) {
		if ( ! ( $child instanceof WP_Term ) ) {
			continue;
		}
		$markup .= playful_sparkle_wc_categories_render_category_item( $child, $attributes );
	}
	$markup .= '</ul></nav></div>';

	return $markup;
}
