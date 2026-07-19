<?php
/**
 * Assets manager: registers scripts and styles for admin and frontend.
 *
 * Assets are registered (not forcibly enqueued) so modules can decide when to enqueue.
 *
 * @package WooProductFamilyPro\Core
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Assets {
	/**
	 * Register admin assets.
	 *
	 * @param string $hook Current admin page hook suffix.
	 */
	public function register_admin_assets( string $hook = '' ) : void {
		$ver = WPFP_VERSION;

		// Core admin assets (phase 1).
		wp_register_style(
			'wpfp-admin',
			WPFP_PLUGIN_URL . 'assets/css/admin.css',
			[],
			$ver,
			'all'
		);

		wp_register_script(
			'wpfp-admin',
			WPFP_PLUGIN_URL . 'assets/js/admin.js',
			[ 'jquery' ],
			$ver,
			true
		);

		// Family manager assets (phase 2).
		wp_register_style(
			'wpfp-admin-family',
			WPFP_PLUGIN_URL . 'assets/css/admin-family.css',
			[],
			$ver,
			'all'
		);

		wp_register_script(
			'wpfp-admin-family',
			WPFP_PLUGIN_URL . 'assets/js/admin-family.js',
			[ 'jquery', 'jquery-ui-sortable' ],
			$ver,
			true
		);

		// Settings page assets (phase 3).
		wp_register_style(
			'wpfp-admin-settings',
			WPFP_PLUGIN_URL . 'assets/css/admin-settings.css',
			[],
			$ver,
			'all'
		);

		wp_register_script(
			'wpfp-admin-settings',
			WPFP_PLUGIN_URL . 'assets/js/admin-settings.js',
			[ 'jquery', 'wp-color-picker' ],
			$ver,
			true
		);

		// Localize script example: safe strings for JS usage
		wp_localize_script(
			'wpfp-admin',
			'WPFP_Admin',
			[
				'ajax_url' => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'    => wp_create_nonce( 'wpfp_admin' ),
			]
		);

		// Localize settings script with currency symbol
		wp_localize_script(
			'wpfp-admin-settings',
			'WPFP_Settings_L10n',
			[
				'currency_symbol' => get_woocommerce_currency_symbol(),
			]
		);
	}

	/**
	 * Register frontend assets.
	 */
	public function register_frontend_assets() : void {
		$ver = WPFP_VERSION;

		wp_register_style(
			'wpfp-frontend',
			WPFP_PLUGIN_URL . 'assets/css/frontend.css',
			[],
			$ver,
			'all'
		);

		wp_register_script(
			'wpfp-frontend',
			WPFP_PLUGIN_URL . 'assets/js/frontend.js',
			[ 'jquery' ],
			$ver,
			true
		);

		wp_localize_script(
			'wpfp-frontend',
			'WPFP_Front',
			[
				'ajax_url' => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'    => wp_create_nonce( 'wpfp_front' ),
			]
		);

		wp_register_script(
			'wpfp-frontend-switcher',
			WPFP_PLUGIN_URL . 'assets/js/frontend-switcher.js',
			[ 'jquery', 'wpfp-frontend' ],
			$ver,
			true
		);
	}
}