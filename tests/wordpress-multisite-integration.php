<?php
/**
 * Multisite cache isolation test. Run only on a disposable WordPress network.
 *
 * @package playful-sparkle-categories-for-woocommerce
 */

if ( ! defined( 'ABSPATH' ) || ! is_multisite() ) {
	throw new RuntimeException( 'This test requires a disposable WordPress multisite network.' );
}

require_once ABSPATH . 'wp-admin/includes/ms.php';

$administrators = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
if ( ! $administrators ) {
	throw new RuntimeException( 'The network needs an administrator to create test sites.' );
}
$network = get_network();
$sites = array();
$results = array();
$suffix = uniqid( 'pswc-test-', true );
try {
	foreach ( array( 1, 2 ) as $count ) {
		$blog_id = wpmu_create_blog( $network->domain, $network->path . sanitize_title( $suffix . '-' . $count ) . '/', 'Temporary category test', $administrators[0] );
		if ( is_wp_error( $blog_id ) ) {
			throw new RuntimeException( $blog_id->get_error_message() );
		}
		$sites[] = $blog_id;
		switch_to_blog( $blog_id );
		try {
			WC_Install::create_tables();
			$parent = wp_insert_term( 'Shared parent', 'product_cat' );
			if ( is_wp_error( $parent ) ) {
				throw new RuntimeException( $parent->get_error_message() );
			}
			$parent_id = (int) $parent['term_id'];
			for ( $i = 0; $i < $count; ++$i ) {
				$child = wp_insert_term( 'Child ' . $i, 'product_cat', array( 'parent' => $parent_id ) );
				if ( is_wp_error( $child ) ) {
					throw new RuntimeException( $child->get_error_message() );
				}
				$product = wp_insert_post( array( 'post_type' => 'product', 'post_status' => 'publish', 'post_title' => 'Test product' ), true );
				if ( is_wp_error( $product ) ) {
					throw new RuntimeException( $product->get_error_message() );
				}
				wp_set_object_terms( $product, array( (int) $child['term_id'] ), 'product_cat' );
			}
			$results[] = array(
				'parent' => $parent_id,
				'descendants' => playful_sparkle_wc_categories_get_descendant_ids( $parent_id ),
				'count' => playful_sparkle_wc_categories_get_deep_count( $parent_id ),
			);
		} finally {
			restore_current_blog();
		}
	}
	if ( $results[0]['parent'] !== $results[1]['parent'] || count( $results[0]['descendants'] ) !== 2 || count( $results[1]['descendants'] ) !== 3 || 1 !== $results[0]['count'] || 2 !== $results[1]['count'] ) {
		throw new RuntimeException( 'Category data was not isolated across sites with identical term IDs.' );
	}
	switch_to_blog( $sites[0] );
	try {
		if ( 1 !== playful_sparkle_wc_categories_get_deep_count( $results[0]['parent'] ) ) {
			throw new RuntimeException( 'Restoring a previous site returned an incorrect cached count.' );
		}
	} finally {
		restore_current_blog();
	}
	echo "Multisite category cache isolation checks passed.\n";
} finally {
	foreach ( $sites as $site ) {
		wpmu_delete_blog( $site, true );
	}
}
