<?php
/**
 * Activation handler for Woo Product Family Pro.
 *
 * @package WooProductFamilyPro\Core
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Activator {
	/**
	 * Activation entry point.
	 *
	 * Ensures WooCommerce is active and stores plugin version.
	 *
	 * @return void
	 */
	public static function activate() : void {
		// Check WooCommerce presence.
		if ( ! class_exists( 'WooCommerce' ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput -- wp_die will escape automatically.
			deactivate_plugins( plugin_basename( WPFP_PLUGIN_FILE ) );
			wp_die(
				/* translators: 1: plugin name */
				esc_html( sprintf( __( '%1$s requires WooCommerce to be installed and active. The plugin has been deactivated.', WPFP_TEXT_DOMAIN ), 'Woo Product Family Pro' ) )
			);
		}

		// Save plugin version for future upgrades.
		add_option( 'woo_product_family_pro_version', WPFP_VERSION );
	}
}