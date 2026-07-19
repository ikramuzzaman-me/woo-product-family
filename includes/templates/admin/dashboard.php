<?php
/**
 * Admin dashboard template for Woo Product Family Pro.
 *
 * Minimal, secure, and ready for Phase 2 CRUD UI.
 *
 * @package WooProductFamilyPro\Templates\Admin
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="wrap wpfp-admin-wrap">
	<h1><?php echo esc_html( __( 'Product Family', 'woo-product-family-pro' ) ); ?></h1>

	<div class="wpfp-card" style="max-width:1200px;">
		<p>
			<?php
			echo esc_html__(
				'Welcome to Woo Product Family Pro – the plugin foundation is installed. In the next phase we will add the Product Family taxonomy, CRUD, product assignment, and ordering features.',
				'woo-product-family-pro'
			);
			?>
		</p>

		<hr />

		<h2><?php echo esc_html( __( 'System Info', 'woo-product-family-pro' ) ); ?></h2>
		<ul>
			<li><?php echo esc_html( sprintf( __( 'Plugin version: %s', 'woo-product-family-pro' ), WPFP_VERSION ) ); ?></li>
			<li><?php echo esc_html( sprintf( __( 'PHP version: %s', 'woo-product-family-pro' ), phpversion() ) ); ?></li>
			<li><?php echo esc_html( sprintf( __( 'WordPress version: %s', 'woo-product-family-pro' ), get_bloginfo( 'version' ) ) ); ?></li>
			<li><?php echo esc_html( sprintf( __( 'WooCommerce active: %s', 'woo-product-family-pro' ), class_exists( 'WooCommerce' ) ? __( 'Yes', 'woo-product-family-pro' ) : __( 'No', 'woo-product-family-pro' ) ) ); ?></li>
		</ul>
	</div>
</div>