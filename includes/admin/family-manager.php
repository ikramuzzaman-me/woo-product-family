<?php
/**
 * Admin Family Manager.
 *
 * Provides the admin UI page for managing product families and product ordering.
 *
 * @package WooProductFamilyPro\Admin
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Admin;

use WooProductFamilyPro\Taxonomy\Family_Taxonomy;
use WooProductFamilyPro\Core\Term_Ordering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Family_Manager {
	/**
	 * Admin page slug.
	 */
	public const PAGE_SLUG = 'wpfp-family-manager';

	/**
	 * Register admin menu item.
	 */
	public static function register(): void {
		add_action(
			'admin_menu',
			function (): void {
				$capability = 'manage_woocommerce';

				add_submenu_page(
					'woocommerce',
					__( 'Product Families', WPFP_TEXT_DOMAIN ),
					__( 'Product Families', WPFP_TEXT_DOMAIN ),
					$capability,
					self::PAGE_SLUG,
					[ __CLASS__, 'render' ]
				);
			},
			20
		);
	}

	/**
	 * Render the admin page.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', WPFP_TEXT_DOMAIN ) );
		}

		// Enqueue assets specifically for family management.
		wp_enqueue_style( 'wpfp-admin-family' );
		wp_enqueue_script( 'wpfp-admin-family' );

		// Provide nonce for JS.
		wp_localize_script(
			'wpfp-admin-family',
			'WPFP_Family',
			[
				'ajax_url' => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'    => wp_create_nonce( 'wpfp_family_order' ),
			]
		);

		// Gather families (simple list; can be searched via GET param).
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$args   = [
			'taxonomy'   => Family_Taxonomy::TAXONOMY,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		];

		if ( $search !== '' ) {
			$args['name__like'] = $search; // will be ignored by WP core; we still pass for extension potential
			$args['search']     = $search;
		}

		$families = get_terms( $args );

		// Load template.
		$template = __DIR__ . '/../templates/admin/family-manager.php';
		if ( ! file_exists( $template ) ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'Product Families', WPFP_TEXT_DOMAIN ) . '</h1><p>' . esc_html__( 'Template missing.', WPFP_TEXT_DOMAIN ) . '</p></div>';
			return;
		}

		include $template;
	}
}