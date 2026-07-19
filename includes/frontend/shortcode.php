<?php
/**
 * Frontend shortcode registration.
 *
 * Registers [wc_family_product] and handles attribute parsing and product resolution.
 *
 * @package WooProductFamilyPro\Frontend
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Frontend;

use WooProductFamilyPro\Admin\Settings\Settings_Manager;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Shortcode {
	/**
	 * Register shortcode on init.
	 */
	public static function register(): void {
		add_shortcode( 'wc_family_product', [ __CLASS__, 'render_shortcode' ] );
	}

	/**
	 * Shortcode callback.
	 *
	 * Attributes:
	 * - product_id (int) optional. If omitted, uses global product context.
	 *
	 * @param array<string,string> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( array $atts = [] ): string {
		$atts = shortcode_atts(
			[
				'product_id' => '',
			],
			$atts,
			'wc_family_product'
		);

		$product_id = isset( $atts['product_id'] ) && $atts['product_id'] !== '' ? absint( $atts['product_id'] ) : 0;

		// Resolve product
		$product = null;

		if ( $product_id > 0 ) {
			$product = wc_get_product( $product_id );
		} else {
			// Try global product (i.e., shortcode inside single product template)
			global $product as $global_product;
			/** @var WC_Product|null $global_product */
			if ( isset( $global_product ) && $global_product instanceof WC_Product ) {
				$product = $global_product;
			} else {
				// Try current post
				$post_id = get_the_ID();
				if ( $post_id ) {
					$product = wc_get_product( $post_id );
				}
			}
		}

		if ( ! $product || ! $product instanceof WC_Product ) {
			return '';
		}

		// Enqueue frontend assets (registered in Assets manager).
		wp_enqueue_style( 'wpfp-frontend' );
		wp_enqueue_script( 'wpfp-frontend' );

		// Localize frontend script with data required later (nonce + ajax_url)
		wp_localize_script(
			'wpfp-frontend',
			'WPFP_Front_L10n',
			[
				'ajax_url' => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'    => wp_create_nonce( 'wpfp_front' ),
			]
		);

		// If product belongs to a family with more than 1 member, enqueue switcher script.
		$families = get_the_terms( $product->get_id(), Family_Taxonomy::TAXONOMY );
		if ( is_array( $families ) && ! empty( $families ) ) {
			$family = array_shift( $families );
			$members = \WooProductFamilyPro\Core\Term_Ordering::get_ordered_products( (int) $family->term_id );
			if ( is_array( $members ) && count( $members ) > 1 ) {
				wp_enqueue_script( 'wpfp-frontend-switcher' );
				// Provide l10n labels used by the switcher script
				wp_localize_script(
					'wpfp-frontend-switcher',
					'WPFP_Front_L10n',
					[
						'ajax_url' => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
						'nonce'    => wp_create_nonce( 'wpfp_front' ),
					]
				);
				// Provide JS labels
				wp_localize_script(
					'wpfp-frontend-switcher',
					'wpfpL10n',
					[
						'skuLabel' => __( 'SKU', WPFP_TEXT_DOMAIN ),
						'availabilityLabel' => __( 'Availability', WPFP_TEXT_DOMAIN ),
					]
				);
			}
		}

	}
}