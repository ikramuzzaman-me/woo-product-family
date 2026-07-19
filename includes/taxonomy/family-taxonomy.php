<?php
/**
 * Product Family taxonomy registration.
 *
 * Registers the 'product_family' taxonomy for products.
 *
 * @package WooProductFamilyPro\Taxonomy
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Taxonomy;

use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Family_Taxonomy {
	/**
	 * Taxonomy slug.
	 */
	public const TAXONOMY = 'product_family';

	/**
	 * Register hooks.
	 */
	public static function register(): void {
		add_action( 'init', [ __CLASS__, 'register_taxonomy' ], 5 );
		add_action( 'delete_term', [ __CLASS__, 'on_term_delete' ], 10, 3 );
	}

	/**
	 * Register taxonomy.
	 */
	public static function register_taxonomy(): void {
		$labels = [
			'name'                       => __( 'Product Families', WPFP_TEXT_DOMAIN ),
			'singular_name'              => __( 'Product Family', WPFP_TEXT_DOMAIN ),
			'search_items'               => __( 'Search Families', WPFP_TEXT_DOMAIN ),
			'all_items'                  => __( 'All Families', WPFP_TEXT_DOMAIN ),
			'parent_item'                => __( 'Parent Family', WPFP_TEXT_DOMAIN ),
			'parent_item_colon'          => __( 'Parent Family:', WPFP_TEXT_DOMAIN ),
			'edit_item'                  => __( 'Edit Family', WPFP_TEXT_DOMAIN ),
			'update_item'                => __( 'Update Family', WPFP_TEXT_DOMAIN ),
			'add_new_item'               => __( 'Add New Family', WPFP_TEXT_DOMAIN ),
			'new_item_name'              => __( 'New Family Name', WPFP_TEXT_DOMAIN ),
			'separate_items_with_commas' => __( 'Separate families with commas', WPFP_TEXT_DOMAIN ),
			'add_or_remove_items'        => __( 'Add or remove families', WPFP_TEXT_DOMAIN ),
			'choose_from_most_used'      => __( 'Choose from the most used families', WPFP_TEXT_DOMAIN ),
			'not_found'                  => __( 'No families found.', WPFP_TEXT_DOMAIN ),
			'menu_name'                  => __( 'Product Family', WPFP_TEXT_DOMAIN ),
		];

		$args = [
			'labels'            => $labels,
			'public'            => true,
			'hierarchical'      => true,
			'show_ui'           => true,
			'show_in_menu'      => false, // We'll provide a custom UI via plugin menu.
			'show_admin_column' => true,
			'rewrite'           => [ 'slug' => 'product-family' ],
			'show_in_rest'      => true,
		];

		register_taxonomy( self::TAXONOMY, [ 'product' ], $args );
	}

	/**
	 * Cleanup term-meta when a family is deleted.
	 *
	 * @param int      $term_id Term ID.
	 * @param int|null $tt_id   Term taxonomy ID.
	 * @param string   $taxonomy Taxonomy name.
	 */
	public static function on_term_delete( int $term_id, ?int $tt_id, string $taxonomy ): void {
		if ( $taxonomy !== self::TAXONOMY ) {
			return;
		}

		delete_term_meta( $term_id, 'wpfp_product_order' );
	}
}