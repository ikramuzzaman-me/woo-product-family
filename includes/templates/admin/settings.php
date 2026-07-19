<?php
/**
 * Settings page template.
 *
 * Uses the WordPress Settings API and Settings_Manager for fields.
 *
 * @package WooProductFamilyPro\Templates\Admin
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WooProductFamilyPro\Admin\Settings\Settings_Manager;

$settings = Settings_Manager::instance()->get();
?>
<div class="wrap wpfp-settings-wrap">
	<h1><?php echo esc_html( __( 'Woo Product Family Pro Settings', WPFP_TEXT_DOMAIN ) ); ?></h1>

	<form method="post" action="options.php">
		<?php
		settings_fields( \WooProductFamilyPro\Admin\Settings\Settings_Manager::OPTION_KEY );
		do_settings_sections( \WooProductFamilyPro\Admin\Settings\Settings_Manager::OPTION_KEY );
		submit_button( __( 'Save Changes', WPFP_TEXT_DOMAIN ) );
		?>
	</form>

	<hr />

	<div class="wpfp-settings-preview" style="margin-top:24px;">
		<h2><?php echo esc_html__( 'Preview (placeholder)', WPFP_TEXT_DOMAIN ); ?></h2>
		<p><?php echo esc_html__( 'Live preview will be available in Phase 7 (Style Manager improvements). For now changes are saved and available to frontend modules.', WPFP_TEXT_DOMAIN ); ?></p>

		<div class="wpfp-product-layout" style="margin-top:16px;">
			<div class="wpfp-product-grid">
				<div class="wpfp-product-gallery">
					<div style="width:100%;height:160px;background:#f5f5f5;border-radius:8px"></div>
				</div>
				<div class="wpfp-product-summary">
					<h1 class="wpfp-product-title"><?php echo esc_html__( 'Sample Product Title', WPFP_TEXT_DOMAIN ); ?></h1>
					<div class="wpfp-product-meta">
						<div class="wpfp-price"><?php echo esc_html( wc_price( 29.99 ) ); ?></div>
						<div class="wpfp-sku"><span class="label"><?php echo esc_html__( 'SKU:', WPFP_TEXT_DOMAIN ); ?></span> <span>PROD-001</span></div>
					</div>
					<div class="wpfp-add-to-cart">
						<a class="button"><?php echo esc_html__( 'Add to cart', WPFP_TEXT_DOMAIN ); ?></a>
					</div>
					<div class="wpfp-short-description" style="margin-top:12px;">
						<p><?php echo esc_html__( 'Short description sample text to preview typography and spacing.', WPFP_TEXT_DOMAIN ); ?></p>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>