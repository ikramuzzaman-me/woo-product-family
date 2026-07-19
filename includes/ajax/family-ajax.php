<?php
/**
 * AJAX endpoints for family management.
 *
 * - save_product_order: persist the dragged order for a family.
 * - search_products: product search for assignment UI.
 * - assign_product: assign a product to the family (server-side).
 *
 * @package WooProductFamilyPro\Ajax
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Ajax;

use WooProductFamilyPro\Core\Term_Ordering;
use WooProductFamilyPro\Taxonomy\Family_Taxonomy;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Family_Ajax {
	/**
	 * Register AJAX hooks.
	 */
	public static function register(): void {
		add_action( 'wp_ajax_wpfp_save_product_order', [ __CLASS__, 'save_product_order' ] );
		add_action( 'wp_ajax_wpfp_search_products', [ __CLASS__, 'search_products' ] );
		add_action( 'wp_ajax_wpfp_assign_product', [ __CLASS__, 'assign_product' ] );
	}

	/**
	 * Save product order for a family (AJAX).
	 */
	public static function save_product_order(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( __( 'Insufficient permissions', WPFP_TEXT_DOMAIN ), 403 );
		}

		check_ajax_referer( 'wpfp_family_order', 'nonce' );

		$term_id = isset( $_POST['term_id'] ) ? absint( wp_unslash( $_POST['term_id'] ) ) : 0;
		$ids     = isset( $_POST['product_ids'] ) && is_array( $_POST['product_ids'] ) ? array_map( 'absint', wp_unslash( $_POST['product_ids'] ) ) : [];

		if ( $term_id <= 0 ) {
			wp_send_json_error( __( 'Invalid term ID', WPFP_TEXT_DOMAIN ), 400 );
		}

		$term = get_term( $term_id );
		if ( ! $term || is_wp_error( $term ) || $term->taxonomy !== Family_Taxonomy::TAXONOMY ) {
			wp_send_json_error( __( 'Family not found', WPFP_TEXT_DOMAIN ), 404 );
		}

		$valid_ids = [];
		foreach ( $ids as $pid ) {
			if ( has_term( $term_id, Family_Taxonomy::TAXONOMY, $pid ) ) {
				$valid_ids[] = $pid;
			}
		}

		$success = Term_Ordering::save_order( $term_id, $valid_ids );
		if ( $success ) {
			wp_send_json_success( __( 'Order saved', WPFP_TEXT_DOMAIN ) );
		}

		wp_send_json_error( __( 'Unable to save order', WPFP_TEXT_DOMAIN ) );
	}

	/**
	 * Search products for assignment (AJAX).
	 *
	 * Expects 'q' GET parameter. Returns an array of {id, text}.
	 */
	public static function search_products(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( __( 'Insufficient permissions', WPFP_TEXT_DOMAIN ), 403 );
		}

		check_ajax_referer( 'wpfp_family_order', 'nonce' );

		$term_id = isset( $_GET['term_id'] ) ? absint( wp_unslash( $_GET['term_id'] ) ) : 0;
		$q       = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';

		$args = [
			'post_type'      => 'product',
			'post_status'    => [ 'publish', 'private' ],
			's'              => $q,
			'posts_per_page' => 15,
			'fields'         => 'ids',
		];

		$query = new \WP_Query( $args );
		$results = [];

		if ( $query->have_posts() ) {
			foreach ( $query->posts as $pid ) {
				$pid = absint( $pid );
				$results[] = [
					'id'   => $pid,
					'text' => get_the_title( $pid ) . ' (#' . $pid . ')',
				];
			}
		}

		wp_send_json_success( $results );
	}

	/**
	 * Assign a product to a family term (AJAX).
	 *
	 * Expects POST: term_id, product_id
	 */
	public static function assign_product(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( __( 'Insufficient permissions', WPFP_TEXT_DOMAIN ), 403 );
		}

		check_ajax_referer( 'wpfp_family_order', 'nonce' );

		$term_id    = isset( $_POST['term_id'] ) ? absint( wp_unslash( $_POST['term_id'] ) ) : 0;
		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;

		if ( $term_id <= 0 || $product_id <= 0 ) {
			wp_send_json_error( __( 'Invalid parameters', WPFP_TEXT_DOMAIN ), 400 );
		}

		$term = get_term( $term_id );
		if ( ! $term || is_wp_error( $term ) || $term->taxonomy !== Family_Taxonomy::TAXONOMY ) {
			wp_send_json_error( __( 'Family not found', WPFP_TEXT_DOMAIN ), 404 );
		}

		// Assign term to product; append to existing terms.
		$assigned = wp_set_object_terms( $product_id, (int) $term_id, Family_Taxonomy::TAXONOMY, true );
		if ( is_wp_error( $assigned ) ) {
			wp_send_json_error( __( 'Unable to assign product', WPFP_TEXT_DOMAIN ) );
		}

		// Return basic product info so JS can append it to the list.
		$product_title = get_the_title( $product_id );

		wp_send_json_success( [ 'title' => $product_title ] );
	}
}