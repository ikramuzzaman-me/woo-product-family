<?php
/**
 * Settings Page controller.
 *
 * Registers the settings menu under the plugin area and renders the settings template.
 *
 * @package WooProductFamilyPro\Admin\Settings
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Settings_Page {
	/**
	 * Page slug.
	 */
	public const SLUG = 'wpfp-settings';

	/**
	 * Register the settings admin page.
	 */
	public static function register(): void {
		add_action(
			'admin_menu',
			function (): void {
				$cap = 'manage_woocommerce';
				add_submenu_page(
					'woocommerce',
					__( 'WPF Pro Settings', WPFP_TEXT_DOMAIN ),
					__( 'WPF Settings', WPFP_TEXT_DOMAIN ),
					$cap,
					self::SLUG,
					[ __CLASS__, 'render' ]
				);
			},
			30
		);
	}

	/**
	 * Render the settings page.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Insufficient permissions', WPFP_TEXT_DOMAIN ) );
		}

		// Enqueue settings assets in the admin for this page.
		wp_enqueue_style( 'wpfp-admin-settings' );
		wp_enqueue_script( 'wpfp-admin-settings' );

		// Provide nonce for potential AJAX later.
		wp_localize_script(
			'wpfp-admin-settings',
			'WPFP_Settings',
			[
				'nonce' => wp_create_nonce( 'wpfp_settings_nonce' ),
			]
		);

		$template = WPFP_PLUGIN_DIR . 'includes/templates/admin/settings.php';
		if ( ! file_exists( $template ) ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'Settings', WPFP_TEXT_DOMAIN ) . '</h1><p>' . esc_html__( 'Template missing.', WPFP_TEXT_DOMAIN ) . '</p></div>';
			return;
		}

		include $template;
	}
}