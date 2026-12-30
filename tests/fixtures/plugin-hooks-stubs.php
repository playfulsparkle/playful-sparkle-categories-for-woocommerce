<?php
/**
 * Minimal WordPress hook and block-registry stubs for PHPUnit coverage.
 *
 * @package playful-sparkle-categories-for-woocommerce
 */

/** WooCommerce availability fixture. */
class WooCommerce {}
/** Minimal block registry fixture exposing registered style handles. */
class WP_Block_Type_Registry {
	public static function get_instance() { return new self(); }
	public function get_registered( $name ) { return (object) array( 'style_handles' => array( 'test-block-style' ) ); }
}

function add_action( ...$args ) { $GLOBALS['test_hooks'][ $args[0] ][] = $args; }
function wp_enqueue_style( $handle ) { $GLOBALS['test_enqueued_styles'][] = $handle; }
function did_action( $hook ) { return $GLOBALS['test_actions'][ $hook ] ?? 0; }
function wp_print_styles( $handles ) { echo '<link id="test-block-style-css">'; }
function get_post_type( $post_id ) { return $GLOBALS['test_post_types'][ $post_id ] ?? 'product'; }
function get_post_status( $post_id ) { return $GLOBALS['test_post_statuses'][ $post_id ] ?? 'publish'; }
