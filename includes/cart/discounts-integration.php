<?php
/**
 * Cart & Order Integration for Quantity Discounts
 *
 * Hooks into WooCommerce cart lifecycle to apply quantity discounts server-side,
 * display discount info in the cart, and persist discount metadata on order items.
 *
 * @package WooProductFamilyPro\Cart
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Cart;

use WooProductFamilyPro\Discounts\Quantity_Discount;
use WC_Cart;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Discounts_Integration {
	/**
	 * Register hooks.
	 */
	public static function register(): void {
		// Apply discounts before totals are calculated.
		add_action( 'woocommerce_before_calculate_totals', [ __CLASS__, 'apply_discounts_to_cart' ], 10, 1 );

		// Show discount info under cart item (in cart page)
		add_filter( 'woocommerce_get_item_data', [ __CLASS__, 'display_cart_item_data' ], 10, 2 );

		// Persist discount info to order line items during checkout order creation
		add_action( 'woocommerce_checkout_create_order_line_item', [ __CLASS__, 'add_order_item_meta' ], 10, 4 );

		// Validate add to cart (basic guard)
		add_filter( 'woocommerce_add_to_cart_validation', [ __CLASS__, 'validate_add_to_cart' ], 10, 5 );
	}

	/**
	 * Apply discounts to cart items.
	 *
	 * - Stores original unit price in cart item meta (wpfp_original_price) so we always compute from the base price.
	 * - Computes per-unit discount and sets the cart item unit price via set_price().
	 *
	 * @param WC_Cart $cart Cart object.
	 */
	public static function apply_discounts_to_cart( WC_Cart $cart ): void {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			// Skip admin edits unless AJAX (back compat).
			return;
		}

		if ( empty( $cart ) || ! method_exists( $cart, 'get_cart' ) ) {
			return;
		}

		$rules = Quantity_Discount::get_rules();
		if ( empty( $rules ) ) {
			// No rules configured.
			// Also remove any previously stored discount keys to keep cart clean.
			foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
				if ( isset( $cart_item['wpfp_original_price'] ) ) {
					unset( $cart->cart_contents[ $cart_item_key ]['wpfp_original_price'] );
				}
				if ( isset( $cart_item['wpfp_discount_per_unit'] ) ) {
					unset( $cart->cart_contents[ $cart_item_key ]['wpfp_discount_per_unit'] );
				}
			}
			return;
		}

		// Apply for each cart item.
		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			/** @var \WC_Product $product */
			$product = isset( $cart_item['data'] ) ? $cart_item['data'] : null;
			if ( ! $product ) {
				continue;
			}

			$qty = isset( $cart_item['quantity'] ) ? absint( $cart_item['quantity'] ) : 0;
			if ( $qty <= 0 ) {
				continue;
			}

			// Determine base price to compute discount from.
			// Preserve the original base price across requests in cart session to avoid reapplying.
			$base_price = isset( $cart_item['wpfp_original_price'] ) ? floatval( $cart_item['wpfp_original_price'] ) : (float) $product->get_price();

			// Save original price if not present
			if ( ! isset( $cart_item['wpfp_original_price'] ) ) {
				$cart->cart_contents[ $cart_item_key ]['wpfp_original_price'] = $base_price;
			}

			// Calculate discounted unit price
			$result = Quantity_Discount::calculate_price( (float) $base_price, $qty );
			$new_price = (float) $result['price'];
			$discount_per_unit = (float) $result['discount_per_unit'];

			// If a discount is applicable, set the price on the cart product.
			if ( $discount_per_unit > 0 ) {
				// Store discount info in cart item (used for display and to persist to order)
				$cart->cart_contents[ $cart_item_key ]['wpfp_discount_per_unit'] = $discount_per_unit;
				$cart->cart_contents[ $cart_item_key ]['wpfp_rule'] = $result['rule'];
			} else {
				// Remove any previous discount info
				if ( isset( $cart->cart_contents[ $cart_item_key ]['wpfp_discount_per_unit'] ) ) {
					unset( $cart->cart_contents[ $cart_item_key ]['wpfp_discount_per_unit'] );
				}
				if ( isset( $cart->cart_contents[ $cart_item_key ]['wpfp_rule'] ) ) {
					unset( $cart->cart_contents[ $cart_item_key ]['wpfp_rule'] );
				}
			}

			// Set price only if it differs to avoid unnecessary operations.
			$current_price = (float) $product->get_price();
			if ( (float) $current_price !== (float) $new_price ) {
				$cart->cart_contents[ $cart_item_key ]['data']->set_price( $new_price );
			}
		}
	}

	/**
	 * Display discount information beneath cart item on the cart page.
	 *
	 * @param array $item_data Existing item data.
	 * @param array $cart_item Cart item array.
	 * @return array
	 */
	public static function display_cart_item_data( array $item_data, array $cart_item ): array {
		if ( isset( $cart_item['wpfp_discount_per_unit'] ) && floatval( $cart_item['wpfp_discount_per_unit'] ) > 0 ) {
			$discount_per_unit = wc_price( floatval( $cart_item['wpfp_discount_per_unit'] ) );
			$qty = isset( $cart_item['quantity'] ) ? absint( $cart_item['quantity'] ) : 1;
			$total_discount = wc_price( floatval( $cart_item['wpfp_discount_per_unit'] ) * $qty );
			$item_data[] = [
				'key'   => __( 'Quantity Discount', WPFP_TEXT_DOMAIN ),
				'value' => sprintf( '%s %s', $discount_per_unit, sprintf( '(%s)', $total_discount ) ),
			];
		}
		return $item_data;
	}

	/**
	 * Persist discount metadata into order line items during checkout.
	 *
	 * @param WC_Order_Item_Product $item Order item.
	 * @param string $cart_item_key Cart item key.
	 * @param array  $values Cart item values.
	 */
	public static function add_order_item_meta( WC_Order_Item_Product $item, string $cart_item_key, array $values ): void {
		// If discount data exists in the cart item, persist it.
		if ( isset( $values['wpfp_original_price'] ) ) {
			$original = floatval( $values['wpfp_original_price'] );
			$item->add_meta_data( '_wpfp_original_unit_price', wc_format_decimal( (string) $original, wc_get_rounding_precision() ) );
		}

		if ( isset( $values['wpfp_discount_per_unit'] ) ) {
			$discount_per_unit = floatval( $values['wpfp_discount_per_unit'] );
			$qty = isset( $values['quantity'] ) ? absint( $values['quantity'] ) : 1;
			$total_discount = $discount_per_unit * $qty;

			$item->add_meta_data( '_wpfp_discount_per_unit', wc_format_decimal( (string) $discount_per_unit, wc_get_rounding_precision() ) );
			$item->add_meta_data( '_wpfp_total_discount', wc_format_decimal( (string) $total_discount, wc_get_rounding_precision() ) );
		}
	}

	/**
	 * Basic add-to-cart validation: ensure quantity positive.
	 *
	 * @param bool   $passed Current validation state.
	 * @param int    $product_id Product ID.
	 * @param int    $quantity Quantity being added.
	 * @param int    $variation_id Variation ID.
	 * @param array  $variations Posted variation attributes.
	 * @return bool
	 */
	public static function validate_add_to_cart( bool $passed, int $product_id, int $quantity, int $variation_id = 0, array $variations = [] ): bool {
		if ( $quantity <= 0 ) {
			$passed = false;
			wc_add_notice( __( 'Invalid product quantity.', WPFP_TEXT_DOMAIN ), 'error' );
		}
		return $passed;
	}
}