<?php
/**
 * Minimal WordPress and WooCommerce stubs for renderer PHPUnit coverage.
 *
 * @package playful-sparkle-categories-for-woocommerce
 */

/** Minimal product-category term fixture. */
class WP_Term {
	public $term_id;
	public $taxonomy = 'product_cat';
	public $name;

	/**
	 * Constructs a simple category term fixture.
	 *
	 * @param int    $term_id Category term ID.
	 * @param string $name    Category display name.
	 * @return void
	 */
	public function __construct( $term_id, $name ) {
		$this->term_id = $term_id;
		$this->name = $name;
	}
}

/** Minimal WP_Query fixture that records post-count requests. */
class WP_Query {
	public $found_posts;
	/**
	 * Builds a count fixture and records the query invocation.
	 *
	 * @param array $args Query arguments supplied by the renderer.
	 * @return void
	 */
	public function __construct( $args ) {
		$this->found_posts = $GLOBALS['test_counts'][ get_current_blog_id() ] ?? 0;
		$GLOBALS['test_query_calls'] = ( $GLOBALS['test_query_calls'] ?? 0 ) + 1;
	}
}

if ( empty( $GLOBALS['test_load_plugin'] ) ) {
	function playful_sparkle_wc_categories_is_available() { return true; }
}
function get_queried_object() { return $GLOBALS['test_queried_object']; }
function is_shop() { return $GLOBALS['test_is_shop']; }
function is_search() { return $GLOBALS['test_is_search']; }
function wp_is_serving_rest_request() { return $GLOBALS['test_is_rest']; }
function wc_get_page_id( $page ) { return 52; }
function sanitize_key( $value ) { return $value; }
function get_intermediate_image_sizes() { return array( 'thumbnail', 'medium', 'large' ); }
function get_current_blog_id() { return $GLOBALS['test_blog_id'] ?? 1; }
function get_transient( $key ) { return $GLOBALS['test_transients'][ $key ] ?? false; }
function set_transient( $key, $value, $expiration ) {
	if ( isset( $GLOBALS['test_transients'] ) ) {
		$GLOBALS['test_transients'][ $key ] = $value;
	}
	return true;
}
function is_wp_error( $value ) { return false; }
function absint( $value ) { return abs( (int) $value ); }
function get_term_link( $term, $taxonomy ) { return '/category/' . $term->term_id; }
function esc_url( $value ) { return $value; }
function esc_html( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function esc_attr__( $value, $domain ) { return esc_attr( $value ); }
function _n( $single, $plural, $number, $domain ) { return 1 === $number ? $single : $plural; }
function update_meta_cache( $type, $ids ) { $GLOBALS['test_primed_terms'][] = $ids; }
function _prime_post_caches( $ids, $terms, $meta ) { $GLOBALS['test_primed_posts'][] = $ids; }
function get_post( $id ) { return $id > 0 ? (object) array( 'ID' => $id ) : null; }
function update_postmeta_cache( $ids ) { $GLOBALS['test_primed_post_meta'][] = $ids; }
function get_term_meta( $term_id, $key, $single ) { return 'thumbnail_id' === $key ? $GLOBALS['test_attachment_id'] ?? 0 : 0; }
function get_option( $key, $default = false ) { return $default; }
function wp_attachment_is_image( $attachment_id ) { return $attachment_id > 0; }
function wp_get_attachment_image( $attachment_id, $size, $icon, $attributes ) {
	return '<img class="' . esc_attr( $attributes['class'] ) . '" alt="' . esc_attr( $attributes['alt'] ) . '">';
}
function wc_placeholder_img( $size, $attributes ) {
	$GLOBALS['test_rendered_image_sizes'][] = $size;
	return '<img class="' . esc_attr( $attributes['class'] ) . '" alt="' . esc_attr( $attributes['alt'] ) . '">';
}
function get_block_wrapper_attributes( $attributes ) { return 'class="' . esc_attr( $attributes['class'] ) . '" style="' . esc_attr( $attributes['style'] ) . '"'; }
function get_terms( $args ) {
	if ( isset( $args['child_of'] ) ) {
		return $GLOBALS['test_descendants'][ get_current_blog_id() ][ $args['child_of'] ] ?? array();
	}
	if ( isset( $GLOBALS['test_term_children'] ) ) {
		$terms = $GLOBALS['test_term_children'][ $args['parent'] ] ?? array();
		if ( $args['hide_empty'] ) {
			$terms = array_values( array_filter( $terms, function ( $term ) {
				return in_array( $term->term_id, $GLOBALS['test_nonempty_ids'], true );
			} ) );
		}
		return $terms;
	}
	if ( 0 === $args['parent'] ) {
		return array( new WP_Term( 20, 'Main Category 1' ), new WP_Term( 25, 'Main Category 2' ) );
	}
	return array( new WP_Term( 21, 'Sub Category 1' ) );
}
