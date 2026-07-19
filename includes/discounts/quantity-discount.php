<?php
/**
 * Quantity Discount Engine
 *
 * Encapsulates logic for quantity discount rules and price calculations.
 *
 * Rules are global (from plugin settings) and must be provided as an ordered list
 * of arrays: [ 'qty' => int, 'type' => 'percent'|'fixed', 'value' => float ].
 *
 * - For 'percent' type: value is a percent (e.g., 5 means 5% off the unit price).
 * - For 'fixed' type: value is a fixed currency amount to subtract from unit price.
 *
 * All calculations are server-side and return safe numeric values.
 *
 * @package WooProductFamilyPro\Discounts
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Discounts;

use WooProductFamilyPro\Admin\Settings\Settings_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Quantity_Discount {
	/**
	 * Return the configured rules (validated) from settings.
	 *
	 * @return array<int, array{qty:int,type:string,value:float}>
	 */
	public static function get_rules(): array {
		$settings = Settings_Manager::instance()->get();
		$rules = $settings['quantity_discounts'] ?? [];
		if ( ! is_array( $rules ) ) {
			return [];
		}

		$validated = [];
		foreach ( $rules as $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			$qty = isset( $r['qty'] ) ? absint( $r['qty'] ) : 0;
			$type = isset( $r['type'] ) && in_array( $r['type'], [ 'percent', 'fixed' ], true ) ? $r['type'] : 'percent';
			$value = isset( $r['value'] ) ? floatval( $r['value'] ) : 0.0;
			if ( $qty <= 0 || $value <= 0.0 ) {
				continue;
			}
			$validated[] = [
				'qty'   => $qty,
				'type'  => $type,
				'value' => $value,
			];
		}

		// Sort by qty ascending to simplify matching (e.g., [1,3,5,10])
		usort( $validated, static function ( $a, $b ) {
			return $a['qty'] <=> $b['qty'];
		} );

		return $validated;
	}

	/**
	 * Find the applicable rule for a given quantity.
	 *
	 * The chosen rule is the highest qty threshold that is <= $quantity.
	 *
	 * @param int $quantity Quantity being purchased.
	 * @return array|null Matched rule array or null if none.
	 */
	public static function get_applicable_rule( int $quantity ): ?array {
		if ( $quantity <= 0 ) {
			return null;
		}
		$rules = self::get_rules();
		if ( empty( $rules ) ) {
			return null;
		}

		$applicable = null;
		foreach ( $rules as $rule ) {
			if ( $quantity >= $rule['qty'] ) {
				$applicable = $rule;
			}
		}
		return $applicable;
	}

	/**
	 * Calculate the discounted unit price for a product and quantity.
	 *
	 * - Uses $base_price as the price before quantity-discount application (e.g., sale price).
	 * - For 'percent' rule: price = base_price * (1 - value/100).
	 * - For 'fixed' rule: price = base_price - value (value is currency amount to subtract).
	 * - Price will never be negative; minimum 0.01 enforced.
	 *
	 * @param float $base_price Base unit price (before qty discount).
	 * @param int   $quantity Quantity for rule matching.
	 * @return array{price:float, discount_per_unit:float, rule:array|null}
	 */
	public static function calculate_price( float $base_price, int $quantity ): array {
		$rule = self::get_applicable_rule( $quantity );
		if ( $rule === null ) {
			return [
				'price'              => round( max( 0.0, $base_price ), wc_get_rounding_precision() ),
				'discount_per_unit'  => 0.0,
				'rule'               => null,
			];
		}

		$price = (float) $base_price;
		$discount = 0.0;

		if ( $rule['type'] === 'percent' ) {
			$discount = (float) ( $price * ( $rule['value'] / 100.0 ) );
		} else { // fixed
			$discount = (float) $rule['value'];
		}

		$new_price = $price - $discount;
		// Ensure price floor (cannot be negative or zero)
		$min_price = 0.01;
		if ( $new_price < $min_price ) {
			$discount = $price - $min_price;
			$new_price = $min_price;
		}

		// Round to WooCommerce decimal precision
		$precision = wc_get_rounding_precision();
		$new_price = round( $new_price, $precision );
		$discount = round( $discount, $precision );

		return [
			'price'             => $new_price,
			'discount_per_unit' => $discount,
			'rule'              => $rule,
		];
	}
}