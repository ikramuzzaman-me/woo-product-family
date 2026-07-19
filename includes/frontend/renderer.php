<?php
/**
 * Frontend renderer for product layout.
 *
 * Collects product data and loads templates for display.
 *
 * @package WooProductFamilyPro\Frontend
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Frontend;

use WooProductFamilyPro\Admin\Settings\Settings_Manager;
use WooProductFamilyPro\Taxonomy\Family_Taxonomy;
use WooProductFamilyPro\Core\Term_Ordering;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Renderer {
	/**
	 * Render a product layout by returning the HTML string.
	 *
	 * @param WC_Product $product Product object.
	 * @return string Rendered HTML.
	 */
	public static function render_product( WC_Product $product ): string {
		// Prepare data
		$product_id = (int) $product->get_id();

		// Family membership: get terms for product
		$families = get_the_terms( $product_id, Family_Taxonomy::TAXONOMY );
		$family = false;
		$family_members = [];

		if ( is_array( $families ) && ! empty( $families ) ) {
			// For now pick first family if multiple (taxonomy is hierarchical and should be one family per product in typical usage)
			$family = array_shift( $families );
			// Get ordered members using Term_Ordering (may include this product)
			$family_members = Term_Ordering::get_ordered_products( (int) $family->term_id );
		}

		// Gallery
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

		// Price HTML (use WC function to keep formatting and tax config)
		$price_html = $product->get_price_html();

		// SKU
		$sku = $product->get_sku();

		// Stock
		$in_stock = $product->is_in_stock();
		$stock_qty = $product->get_stock_quantity();

		// Descriptions
		$short_desc = $product->get_short_description();
		$desc = $product->get_description();

		// Attributes / Additional Information: use WC core helper to generate attributes table markup.
		ob_start();
		wc_get_template( 'single-product/tabs/additional-information.php', [ 'product' => $product ], '', '' );
		$additional_info = ob_get_clean();

		// Settings
		$settings = Settings_Manager::instance()->get();
		$show_qty_discounts = ! empty( $settings['general']['enable_quantity_discounts'] );
		$test_button = $settings['test_button'] ?? [];

		// Pass data to template
		$data = [
			'product'           => $product,
			'product_id'        => $product_id,
			'family'            => $family,
			'family_members'    => $family_members,
			'gallery_ids'       => $gallery_ids,
			'price_html'        => $price_html,
			'sku'               => $sku,
			'in_stock'          => $in_stock,
			'stock_qty'         => $stock_qty,
			'short_desc'        => $short_desc,
			'desc'              => $desc,
			'additional_info'   => $additional_info,
			'show_qty_discounts' => $show_qty_discounts,
			'test_button'       => $test_button,
		];

		// Load template file
		$template = WPFP_PLUGIN_DIR . 'includes/templates/frontend/product-layout.php';

		if ( ! file_exists( $template ) ) {
			// Fail silently but return minimal markup as fallback
			return '<div class="wpfp-product-layout">' . wp_kses_post( $product->get_name() ) . '</div>';
		}

		// Extract data into local scope for templates and capture output
		ob_start();
		extract( $data, EXTR_SKIP ); // $product, $gallery_ids, etc. available in template
		include $template;
		return (string) ob_get_clean();
	}
}