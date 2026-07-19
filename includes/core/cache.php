<?php
/**
 * Simple cache helper for transient-based caching.
 *
 * Provides caching for product AJAX responses and invalidation on product changes.
 *
 * @package WooProductFamilyPro\Core
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Cache {
	/**
	 * Product data transient prefix.
	 */
	private const PROD_KEY_PREFIX = 'wpfp_prod_data_';

	/**
	 * Cache TTL in seconds (short to keep data fresh).
	 */
	private const PROD_TTL = 60; // 60 seconds

	/**
	 * Get cached product payload.
	 *
	 * @param int $product_id Product ID.
	 * @return false|array Cached payload or false when missing.
	 */
	public static function get_product_cache( int $product_id ) {
		if ( $product_id <= 0 ) {
			return false;
		}
		return get_transient( self::PROD_KEY_PREFIX . $product_id );
	}

	/**
	 * Set product cache.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $payload Payload to cache (must be serializable).
	 * @return bool
	 */
	public static function set_product_cache( int $product_id, array $payload ): bool {
		if ( $product_id <= 0 ) {
			return false;
		}
		return (bool) set_transient( self::PROD_KEY_PREFIX . $product_id, $payload, self::PROD_TTL );
	}

	/**
	 * Delete a product cache entry.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	public static function delete_product_cache( int $product_id ): bool {
		if ( $product_id <= 0 ) {
			return false;
		}
		return (bool) delete_transient( self::PROD_KEY_PREFIX . $product_id );
	}

	/**
	 * Register hooks to invalidate cache on product save/trash/delete.
	 */
	public static function register(): void {
		add_action( 'save_post_product', [ __CLASS__, 'on_product_save' ], 10, 3 );
		add_action( 'trash_post', [ __CLASS__, 'on_post_trash' ], 10, 1 );
		add_action( 'before_delete_post', [ __CLASS__, 'on_post_delete' ], 10, 1 );
	}

	/**
	 * Invalidate cache when a product is saved.
	 *
	 * @param int     $post_ID Post ID.
	 * @param WP_Post $post Post object.
	 * @param bool    $update True if updating existing post.
	 */
	public static function on_product_save( int $post_ID, $post, bool $update ): void {
		// Invalidate cached product AJAX payload.
		self::delete_product_cache( $post_ID );
	}

	/**
	 * Invalidate cache on trash (if product).
	 *
	 * @param int $post_id Post ID.
	 */
	public static function on_post_trash( int $post_id ): void {
		if ( get_post_type( $post_id ) === 'product' ) {
			self::delete_product_cache( $post_id );
		}
	}

	/**
	 * Invalidate cache on delete (if product).
	 *
	 * @param int $post_id Post ID.
	 */
	public static function on_post_delete( int $post_id ): void {
		if ( get_post_type( $post_id ) === 'product' ) {
			self::delete_product_cache( $post_id );
		}
	}
}