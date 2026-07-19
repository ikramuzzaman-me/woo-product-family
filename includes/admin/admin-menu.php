<?php
/**
 * Admin menu registration and page rendering.
 *
 * Provides a submenu under WooCommerce -> Product Family (placeholder page for Phase 1).
 *
 * @package WooProductFamilyPro\Admin
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Admin_Menu {
	/**
	 * Register admin menu.
	 *
	 * Submenu under WooCommerce for consistent experience.
	 */
	public static function register() : void {
		$capability = 'manage_woocommerce';

		// Ensure WooCommerce menu exists; if not, create a top-level menu fallback.
		$parent_slug = 'woocommerce';

		if ( ! self::menu_exists( 'woocommerce' ) ) {
			$parent_slug = 'wpfp-parent';
			add_menu_page(
				__( 'Woo Product Family', 'woo-product-family-pro' ),
				__( 'Product Family', 'woo-product-family-pro' ),
				$capability,
				$parent_slug,
				[ __CLASS__, 'render_dashboard' ],
				'dashicons-networking',
				56
			);
		}

		add_submenu_page(
			$parent_slug,
			__( 'Product Family', 'woo-product-family-pro' ),
			__( 'Product Family', 'woo-product-family-pro' ),
			$capability,
			'wpfp-family',
			[ __CLASS__, 'render_dashboard' ]
		);
	}

	/**
	 * Render the admin dashboard page.
	 *
	 * This loads a template from includes/templates/admin/dashboard.php.
	 */
	public static function render_dashboard() : void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'woo-product-family-pro' ) );
		}

		$template = __DIR__ . '/../templates/admin/dashboard.php';

		if ( ! file_exists( $template ) ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'Product Family', 'woo-product-family-pro' ) . '</h1><p>' . esc_html__( 'Template missing.', 'woo-product-family-pro' ) . '</p></div>';
			return;
		}

		// Load styles and scripts for admin page (registered earlier).
		wp_enqueue_style( 'wpfp-admin' );
		wp_enqueue_script( 'wpfp-admin' );

		// Include template.
		include $template;
	}

	/**
	 * Helper: check if a top-level menu slug exists.
	 *
	 * @param string $slug Menu slug.
	 * @return bool
	 */
	private static function menu_exists( string $slug ) : bool {
		global $menu;
		if ( empty( $menu ) ) {
			return false;
		}

		foreach ( $menu as $item ) {
			if ( isset( $item[2] ) && $item[2] === $slug ) {
				return true;
			}
		}
		return false;
	}
}