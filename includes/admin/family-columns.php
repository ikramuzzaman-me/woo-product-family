<?php
/**
 * Adds custom columns to the product_family taxonomy list table.
 *
 * @package WooProductFamilyPro\Admin
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Admin;

use WooProductFamilyPro\Taxonomy\Family_Taxonomy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Family_Columns {
	/**
	 * Register hooks.
	 */
	public static function register(): void {
		add_filter( 'manage_edit-product_family_columns', [ __CLASS__, 'add_columns' ] );
		add_filter( 'manage_product_family_custom_column', [ __CLASS__, 'render_column' ], 10, 3 );
	}

	/**
	 * Add columns.
	 *
	 * @param array $columns Existing columns.
	 * @return array Modified columns.
	 */
	public static function add_columns( array $columns ): array {
		$new = [];
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( $key === 'description' ) {
				$new['wpfp_product_count'] = __( 'Products', WPFP_TEXT_DOMAIN );
			}
		}
		return $new;
	}

	/**
	 * Render custom columns.
	 *
	 * @param string $output  Current output.
	 * @param string $column  Column name.
	 * @param int    $term_id Term ID.
	 * @return string
	 */
	public static function render_column( string $output, string $column, int $term_id ): string {
		if ( $column === 'wpfp_product_count' ) {
			$term = get_term( $term_id, Family_Taxonomy::TAXONOMY );
			if ( ! $term || is_wp_error( $term ) ) {
				return '';
			}
			$count = (int) $term->count;
			$manage_url = esc_url( add_query_arg( [ 'page' => Family_Manager::PAGE_SLUG, 'term_id' => $term_id ], admin_url( 'admin.php' ) ) );
			return sprintf( '<a href="%s">%d</a>', $manage_url, $count );
		}
		return $output;
	}
}