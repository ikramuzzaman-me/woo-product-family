<?php
/**
 * Gallery partial for product layout - accessibility improvements.
 *
 * Expects $gallery_ids_local array in scope.
 *
 * @package WooProductFamilyPro\Templates\Frontend\Partials
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var array $gallery_ids_local */
$gallery_ids_local = isset( $gallery_ids_local ) && is_array( $gallery_ids_local ) ? $gallery_ids_local : [];

if ( empty( $gallery_ids_local ) ) {
	// Placeholder image
	echo '<div class="wpfp-gallery-empty">' . esc_html__( 'No image available', WPFP_TEXT_DOMAIN ) . '</div>';
	return;
}

$main_id = $gallery_ids_local[0];
$main_img = wp_get_attachment_image( $main_id, 'large', false, [ 'class' => 'wpfp-main-image', 'loading' => 'lazy', 'alt' => get_post_meta( $main_id, '_wp_attachment_image_alt', true ) ?: get_the_title( $main_id ) ] );
?>
<div class="wpfp-gallery-wrap" role="region" aria-label="<?php echo esc_attr( __( 'Product images', WPFP_TEXT_DOMAIN ) ); ?>">
	<div class="wpfp-gallery-main" aria-live="polite">
		<?php echo $main_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- image markup from WP ?>
	</div>

	<?php if ( count( $gallery_ids_local ) > 1 ) : ?>
		<div class="wpfp-gallery-thumbs" role="tablist" aria-label="<?php echo esc_attr( __( 'Product thumbnails', WPFP_TEXT_DOMAIN ) ); ?>">
			<?php foreach ( $gallery_ids_local as $aid ) : ?>
				<?php
				$thumb_src = wp_get_attachment_image_src( $aid, 'thumbnail' );
				$alt_text = get_post_meta( $aid, '_wp_attachment_image_alt', true ) ?: get_the_title( $aid );
				$thumb_img = wp_get_attachment_image( $aid, 'thumbnail', false, [ 'class' => 'wpfp-thumb', 'data-attachment-id' => (int) $aid, 'loading' => 'lazy', 'alt' => $alt_text ] );
				?>
				<button type="button" class="wpfp-thumb-btn" aria-label="<?php echo esc_attr( sprintf( __( 'View image: %s', WPFP_TEXT_DOMAIN ), $alt_text ) ); ?>" data-attachment-id="<?php echo esc_attr( (int) $aid ); ?>">
					<div class="wpfp-thumb-wrap"><?php echo $thumb_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>