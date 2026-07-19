<?php
/**
 * Frontend product layout template (accessibility improvements).
 *
 * Variables available via extraction:
 * - WC_Product $product
 * - int $product_id
 * - WP_Term|false $family
 * - array $family_members
 * ...
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product_title = esc_html( $product->get_name() );
$price_html = wp_kses_post( $price_html );
$sku_html = $sku ? esc_html( $sku ) : '';
$stock_html = $in_stock ? esc_html__( 'In stock', WPFP_TEXT_DOMAIN ) : esc_html__( 'Out of stock', WPFP_TEXT_DOMAIN );
$short_desc_html = wp_kses_post( wpautop( $short_desc ) );
$desc_html = wp_kses_post( wpautop( $desc ) );

$test_enabled = ! empty( $test_button['enabled'] );
$test_text = isset( $test_button['text'] ) ? esc_html( $test_button['text'] ) : esc_html__( 'Test Result', WPFP_TEXT_DOMAIN );
$test_url = isset( $test_button['url'] ) ? esc_url( $test_button['url'] ) : '';
$test_position = isset( $test_button['position'] ) ? sanitize_text_field( $test_button['position'] ) : 'after_add_to_cart';
?>

<div class="wpfp-product-layout" data-product-id="<?php echo esc_attr( $product_id ); ?>">
	<?php if ( $family && is_array( $family_members ) && count( $family_members ) > 1 ) : ?>
		<div class="wpfp-family-switcher" role="tablist" aria-label="<?php echo esc_attr( sprintf( __( 'Family: %s', WPFP_TEXT_DOMAIN ), $family->name ) ); ?>">
			<?php foreach ( $family_members as $member_id ) : ?>
				<?php
				$member_id = absint( $member_id );
				$label = get_the_title( $member_id );
				$is_active = $member_id === $product_id;
				?>
				<button type="button"
					class="wpfp-family-member-btn <?php echo $is_active ? 'wpfp-active' : ''; ?>"
					data-product-id="<?php echo esc_attr( $member_id ); ?>"
					aria-pressed="<?php echo $is_active ? 'true' : 'false'; ?>"
					aria-label="<?php echo esc_attr( $label ); ?>"
					>
					<?php echo esc_html( $label ); ?>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<!-- Live region for assistive announcements (price/availability) -->
	<div id="wpfp-announcer" class="screen-reader-text" role="status" aria-live="polite" aria-atomic="true"></div>

	<div class="wpfp-product-grid">
		<div class="wpfp-product-gallery">
			<?php
			$gallery_ids_local = $gallery_ids ?? [];
			include WPFP_PLUGIN_DIR . 'includes/templates/frontend/partials/gallery.php';
			?>
		</div>

		<div class="wpfp-product-summary">
			<h1 class="wpfp-product-title"><?php echo $product_title; ?></h1>

			<div class="wpfp-product-meta">
				<div class="wpfp-price"><?php echo $price_html; ?></div>
				<div class="wpfp-sku"><?php if ( $sku_html ) : ?><span class="label"><?php echo esc_html__( 'SKU:', WPFP_TEXT_DOMAIN ); ?></span> <span><?php echo $sku_html; ?></span><?php endif; ?></div>
				<div class="wpfp-stock"><span class="label"><?php echo esc_html__( 'Availability:', WPFP_TEXT_DOMAIN ); ?></span> <span><?php echo esc_html( $stock_html ); ?></span></div>
			</div>

			<div class="wpfp-add-to-cart" aria-live="polite">
				<?php woocommerce_template_single_add_to_cart(); ?>
			</div>

			<?php if ( $test_enabled && $test_position === 'after_add_to_cart' && $test_url ) : ?>
				<div class="wpfp-test-button" style="margin-top:12px;">
					<a class="button" href="<?php echo esc_url( $test_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo $test_text; ?></a>
				</div>
			<?php endif; ?>

			<div class="wpfp-short-description">
				<?php echo $short_desc_html; ?>
			</div>

			<?php if ( $show_qty_discounts ) : ?>
				<div class="wpfp-quantity-discounts">
					<h4><?php echo esc_html__( 'Quantity Discounts', WPFP_TEXT_DOMAIN ); ?></h4>
					<p><?php echo esc_html__( 'Discount rules apply at cart/checkout. Rules configured in plugin settings.', WPFP_TEXT_DOMAIN ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( $test_enabled && $test_position === 'before_description' && $test_url ) : ?>
				<div class="wpfp-test-button" style="margin-top:12px;">
					<a class="button" href="<?php echo esc_url( $test_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo $test_text; ?></a>
				</div>
			<?php endif; ?>

		</div>
	</div>

	<div class="wpfp-product-tabs">
		<div class="wpfp-tab-description">
			<h2><?php echo esc_html__( 'Description', WPFP_TEXT_DOMAIN ); ?></h2>
			<div class="wpfp-desc-content"><?php echo $desc_html; ?></div>
		</div>

		<div class="wpfp-tab-additional">
			<h2><?php echo esc_html__( 'Additional Information', WPFP_TEXT_DOMAIN ); ?></h2>
			<div class="wpfp-additional-content"><?php echo wp_kses_post( $additional_info ); ?></div>
		</div>
	</div>

	<?php if ( $test_enabled && $test_position === 'custom' && $test_url ) : ?>
		<div class="wpfp-test-button wpfp-test-button-custom" style="margin-top:12px;">
			<a class="button" href="<?php echo esc_url( $test_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo $test_text; ?></a>
		</div>
	<?php endif; ?>
</div>