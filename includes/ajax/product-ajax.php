<?php
/**
 * AJAX product loader for frontend switching.
 *
 * Provides an endpoint that returns all HTML fragments and data required to
 * update the product layout client-side without a full page reload.
 *
 * Endpoint: action = wpfp_get_product_data
 *
 * Security:
 * - Nonce: 'wpfp_front' (parameter name: nonce)
 * - No special capability required (public), but nonce prevents CSRF.
 *
 * Cached for short period to reduce repeated server-side template rendering.
 *
 * @package WooProductFamilyPro\Ajax
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Ajax;

use WooProductFamilyPro\Admin\Settings\Settings_Manager;
use WooProductFamilyPro\Core\Cache;
use WooProductFamilyPro\Taxonomy\Family_Taxonomy;
use WooProductFamilyPro\Core\Term_Ordering;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Product_Ajax {
	/**
	 * Register AJAX handlers (both authenticated and unauthenticated).
	 */
	public static function register(): void {
		add_action( 'wp_ajax_wpfp_get_product_data', [ __CLASS__, 'get_product_data' ] );
		add_action( 'wp_ajax_nopriv_wpfp_get_product_data', [ __CLASS__, 'get_product_data' ] );
	}

	/**
	 * AJAX: Return product data for the given product_id.
	 *
	 * POST params:
	 * - product_id (int) required
	 * - nonce (string) required (wpfp_front)
	 *
	 * Response: wp_send_json_success( [ 'product_id' => ..., 'title_html' => '...', ... ] )
	 */
	public static function get_product_data(): void {
		// Verify nonce
		check_ajax_referer( 'wpfp_front', 'nonce' );

		// Validate input
		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		if ( $product_id <= 0 ) {
			wp_send_json_error( __( 'Invalid product ID', WPFP_TEXT_DOMAIN ), 400 );
		}

		// Return cached payload when available
		$cached = Cache::get_product_cache( $product_id );
		if ( is_array( $cached ) ) {
			wp_send_json_success( $cached );
		}

		// Ensure WooCommerce product exists
		$product = wc_get_product( $product_id );
		if ( ! $product || ! $product instanceof WC_Product ) {
			wp_send_json_error( __( 'Product not found', WPFP_TEXT_DOMAIN ), 404 );
		}

		// Prepare data safely
		// Title
		$title_html = esc_html( $product->get_name() );

		// Price HTML (use WooCommerce formatting)
		$price_html = $product->get_price_html();
		// Allow safe tags for price; sanitize via wp_kses with allowed tags
		$allowed_tags = wp_kses_allowed_html( 'post' );
		$price_html = wp_kses( $price_html, $allowed_tags );

		// SKU
		$sku = $product->get_sku();
		$sku_html = $sku ? esc_html( $sku ) : '';

		// Stock
		$in_stock = $product->is_in_stock();
		$stock_qty = $product->get_stock_quantity();
		$stock_html = $in_stock ? esc_html__( 'In stock', WPFP_TEXT_DOMAIN ) : esc_html__( 'Out of stock', WPFP_TEXT_DOMAIN );
		if ( null !== $stock_qty ) {
			$stock_html .= ' (' . absint( $stock_qty ) . ')';
		}

		// Short and long descriptions
		$short_desc = wpautop( wp_kses_post( $product->get_short_description() ) );
		$desc = wpautop( wp_kses_post( $product->get_description() ) );

		// Additional information (reuse WC template)
		ob_start();
		global $product as $wp_product_backup;
		$GLOBALS['product'] = $product;
		wc_get_template( 'single-product/tabs/additional-information.php', [ 'product' => $product ] );
		$additional_info_html = ob_get_clean();
		if ( isset( $wp_product_backup ) ) {
			$GLOBALS['product'] = $wp_product_backup;
		} else {
			unset( $GLOBALS['product'] );
		}

		// Gallery HTML: reuse partial template (sets $gallery_ids_local)
		$gallery_ids = [];
		$main_image_id = $product->get_image_id();
		if ( $main_image_id ) {
			$gallery_ids[] = (int) $main_image_id;
		}
		$attachment_ids = $product->get_gallery_image_ids();
		if ( is_array( $attachment_ids ) && ! empty( $attachment_ids ) ) {
			foreach ( $attachment_ids as $aid ) {
				$aid = (int) $aid;
				if ( $aid === $main_image_id ) {
					continue;
				}
				$gallery_ids[] = $aid;
			}
		}

		ob_start();
		$gallery_ids_local = $gallery_ids;
		$gallery_template = WPFP_PLUGIN_DIR . 'includes/templates/frontend/partials/gallery.php';
		if ( file_exists( $gallery_template ) ) {
			include $gallery_template;
		} else {
			echo '<div class="wpfp-gallery-empty">' . esc_html__( 'No image available', WPFP_TEXT_DOMAIN ) . '</div>';
		}
		$gallery_html = (string) ob_get_clean();

		// Add to cart HTML: render product type specific template
		ob_start();
		global $product as $wp_product_backup2;
		$GLOBALS['product'] = $product;

		$type = (string) $product->get_type();
		$template_path = 'single-product/add-to-cart/' . $type . '.php';

		// Fallback to simple if template not present
		$html = wc_get_template_html( $template_path, [ 'product' => $product ] );
		if ( empty( $html ) ) {
			$html = wc_get_template_html( 'single-product/add-to-cart/simple.php', [ 'product' => $product ] );
		}
		echo $html;

		$add_to_cart_html = ob_get_clean();
		if ( isset( $wp_product_backup2 ) ) {
			$GLOBALS['product'] = $wp_product_backup2;
		} else {
			unset( $GLOBALS['product'] );
		}

		// Quantity discounts placeholder: show configured rules (no calculation)
		$settings = Settings_Manager::instance()->get();
		$qty_rules = $settings['quantity_discounts'] ?? [];
		ob_start();
		if ( empty( $qty_rules ) ) {
			echo '<div class="wpfp-qty-placeholder"><em>' . esc_html__( 'No quantity discounts configured.', WPFP_TEXT_DOMAIN ) . '</em></div>';
		} else {
			echo '<table class="wpfp-qty-table" cellspacing="0" cellpadding="6">';
			echo '<thead><tr><th>' . esc_html__( 'Quantity', WPFP_TEXT_DOMAIN ) . '</th><th>' . esc_html__( 'Type', WPFP_TEXT_DOMAIN ) . '</th><th>' . esc_html__( 'Value', WPFP_TEXT_DOMAIN ) . '</th></tr></thead><tbody>';
			foreach ( $qty_rules as $r ) {
				$qty = absint( $r['qty'] );
				$type = $r['type'] === 'fixed' ? esc_html__( 'Fixed', WPFP_TEXT_DOMAIN ) : esc_html__( 'Percent', WPFP_TEXT_DOMAIN );
				$value = $r['value'] + 0;
				echo '<tr><td>' . $qty . '</td><td>' . $type . '</td><td>' . esc_html( $value ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		$quantity_discounts_html = (string) ob_get_clean();

		// Test result button fragment
		$test_button = $settings['test_button'] ?? [];
		$test_button_html = '';
		if ( ! empty( $test_button['enabled'] ) && ! empty( $test_button['url'] ) ) {
			$test_text = isset( $test_button['text'] ) ? esc_html( $test_button['text'] ) : esc_html__( 'Test Result', WPFP_TEXT_DOMAIN );
			$test_url_sanitized = esc_url( $test_button['url'] );
			$test_button_html = '<a class="button wpfp-test-button" href="' . $test_url_sanitized . '" target="_blank" rel="noopener noreferrer">' . $test_text . '</a>';
		}

		// Response payload
		$payload = [
			'product_id'               => $product_id,
			'title_html'               => $title_html,
			'price_html'               => $price_html,
			'sku_html'                 => $sku_html,
			'stock_html'               => $stock_html,
			'short_desc_html'          => $short_desc,
			'desc_html'                => $desc,
			'additional_info_html'     => $additional_info_html,
			'gallery_html'             => $gallery_html,
			'add_to_cart_html'         => $add_to_cart_html,
			'quantity_discounts_html'  => $quantity_discounts_html,
			'test_button_html'         => $test_button_html,
		];

		// Cache payload for a short time.
		Cache::set_product_cache( $product_id, $payload );

		wp_send_json_success( $payload );
	}
}