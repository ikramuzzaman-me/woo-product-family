<?php
/**
 * Term ordering for products inside a family.
 *
 * Persists an explicit product ID order for a product_family term in term meta.
 *
 * @package WooProductFamilyPro\Core
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Core;

use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Term_Ordering {
	/**
	 * Term meta key used to store product order array.
	 */
	public const META_KEY = 'wpfp_product_order';

	/**
	 * Save the product order for a family term.
	 *
	 * @param int   $term_id     Term ID.
	 * @param array $product_ids Ordered list of product IDs.
	 * @return bool True on success.
	 */
	public static function save_order( int $term_id, array $product_ids ): bool {
		$product_ids = array_values( array_filter( array_map( 'absint', $product_ids ) ) );
		if ( $term_id <= 0 ) {
			return false;
		}

		return (bool) update_term_meta( $term_id, self::META_KEY, $product_ids );
	}

	/**
	 * Get the stored order array (may be empty).
	 *
	 * @param int $term_id Term ID.
	 * @return array<int> Ordered product IDs as stored.
	 */
	public static function get_stored_order( int $term_id ): array {
		$stored = get_term_meta( $term_id, self::META_KEY, true );
		if ( ! is_array( $stored ) ) {
			return [];
		}
		return array_map( 'absint', $stored );
	}

	/**
	 * Return products for the term merged with stored order.
	 *
	 * - Products present in stored order come first in that order.
	 * - Any products assigned to the term but not present in stored order are appended (by date).
	 *
	 * @param int $term_id Term ID.
	 * @return array<int> Product IDs in the correct order.
	 */
	public static function get_ordered_products( int $term_id ): array {
		$term_id = absint( $term_id );
		if ( $term_id <= 0 ) {
			return [];
		}

		$stored = self::get_stored_order( $term_id );

		// Query all products that are assigned to this family term.
		$query = new WP_Query(
			[
				'post_type'      => 'product',
				'post_status'    => [ 'publish', 'private', 'draft' ],
				'fields'         => 'ids',
				'nopaging'       => true,
				'tax_query'      => [
					[
						'taxonomy' => 'product_family',
						'terms'    => $term_id,
						'field'    => 'term_id',
					],
				],
				'orderby'        => 'date',
				'order'          => 'DESC',
				'cache_results'  => true,
			]
		);

		$all_ids = is_array( $query->posts ) ? array_map( 'absint', $query->posts ) : [];

		// Merge: keep stored order first (only those still assigned), then append missing.
		$final = [];

		foreach ( $stored as $pid ) {
			if ( in_array( $pid, $all_ids, true ) ) {
				$final[] = $pid;
			}
		}

		foreach ( $all_ids as $pid ) {
			if ( ! in_array( $pid, $final, true ) ) {
				$final[] = $pid;
			}
		}

		return $final;
	}
}