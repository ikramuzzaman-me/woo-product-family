<?php
/**
 * Admin template: Family Manager.
 *
 * Variables available:
 * - $families : array of WP_Term objects returned by get_terms()
 *
 * @package WooProductFamilyPro\Templates\Admin
 */

declare(strict_types=1);

use WooProductFamilyPro\Taxonomy\Family_Taxonomy;
use WooProductFamilyPro\Core\Term_Ordering;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @var array $families */
$families = isset( $families ) ? $families : [];

$selected_term_id = isset( $_GET['term_id'] ) ? absint( wp_unslash( $_GET['term_id'] ) ) : 0;
$selected_term = $selected_term_id ? get_term( $selected_term_id, Family_Taxonomy::TAXONOMY ) : null;
?>
<div class="wrap wpfp-family-manager">
	<h1><?php echo esc_html( __( 'Product Families', WPFP_TEXT_DOMAIN ) ); ?></h1>

	<div class="wpfp-grid" style="display:flex;gap:24px;align-items:flex-start;">
		<div class="wpfp-card" style="flex:0 0 320px;">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="<?php echo esc_attr( \WooProductFamilyPro\Admin\Family_Manager::PAGE_SLUG ); ?>">
				<label for="wpfp-search"><?php echo esc_html( __( 'Search Families', WPFP_TEXT_DOMAIN ) ); ?></label>
				<input id="wpfp-search" type="search" name="s" value="<?php echo isset( $_GET['s'] ) ? esc_attr( wp_unslash( $_GET['s'] ) ) : ''; ?>" class="regular-text" />
				<button class="button" type="submit"><?php echo esc_html( __( 'Search', WPFP_TEXT_DOMAIN ) ); ?></button>
			</form>

			<hr />

			<ul class="wpfp-family-list" style="list-style:none;padding-left:0;">
				<?php if ( empty( $families ) ) : ?>
					<li><?php echo esc_html( __( 'No families found.', WPFP_TEXT_DOMAIN ) ); ?></li>
				<?php else : ?>
					<?php foreach ( $families as $family ) : ?>
						<li style="margin-bottom:8px;">
							<a class="<?php echo (int) $selected_term_id === (int) $family->term_id ? 'current' : ''; ?>" href="<?php echo esc_url( add_query_arg( [ 'page' => \WooProductFamilyPro\Admin\Family_Manager::PAGE_SLUG, 'term_id' => $family->term_id ], admin_url( 'admin.php' ) ) ); ?>">
								<?php echo esc_html( $family->name ); ?>
							</a>
							<br />
							<small><?php echo esc_html( sprintf( __( '%d products', WPFP_TEXT_DOMAIN ), (int) $family->count ) ); ?></small>
						</li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>
		</div>

		<div class="wpfp-card" style="flex:1;">
			<?php if ( ! $selected_term || is_wp_error( $selected_term ) ) : ?>
				<h2><?php echo esc_html( __( 'Select a family to manage', WPFP_TEXT_DOMAIN ) ); ?></h2>
				<p><?php echo esc_html( __( 'Click a family on the left to view and manage its products and ordering.', WPFP_TEXT_DOMAIN ) ); ?></p>
			<?php else : ?>
				<h2><?php echo esc_html( sprintf( __( 'Manage: %s', WPFP_TEXT_DOMAIN ), $selected_term->name ) ); ?></h2>

				<p>
					<strong><?php echo esc_html( __( 'Drag and drop the products below to set the display order inside this family.', WPFP_TEXT_DOMAIN ) ); ?></strong>
				</p>

				<div>
					<button id="wpfp-save-order" class="button button-primary"><?php echo esc_html( __( 'Save Order', WPFP_TEXT_DOMAIN ) ); ?></button>
					<span id="wpfp-save-status" style="margin-left:12px;"></span>
				</div>

				<hr />

				<div style="margin-bottom:12px;">
					<label for="wpfp-product-search"><?php echo esc_html( __( 'Search products to assign', WPFP_TEXT_DOMAIN ) ); ?></label>
					<input id="wpfp-product-search" type="search" class="regular-text" placeholder="<?php echo esc_attr( __( 'Search by title or SKU', WPFP_TEXT_DOMAIN ) ); ?>" />
					<button id="wpfp-search-button" class="button"><?php echo esc_html( __( 'Search', WPFP_TEXT_DOMAIN ) ); ?></button>
					<div id="wpfp-search-results" style="margin-top:8px;"></div>
				</div>

				<ul id="wpfp-product-list" class="wpfp-sortable" style="list-style:none;padding:0;margin:0;border:1px solid #e1e1e1;border-radius:6px;">
					<?php
					$ordered = Term_Ordering::get_ordered_products( (int) $selected_term->term_id );
					if ( empty( $ordered ) ) :
						?>
						<li style="padding:12px;"><?php echo esc_html( __( 'No products assigned to this family yet.', WPFP_TEXT_DOMAIN ) ); ?></li>
					<?php
					else :
						foreach ( $ordered as $pid ) :
							$_title = get_the_title( $pid );
							$_sku   = wc_get_product( $pid ) ? esc_html( wc_get_product( $pid )->get_sku() ) : '';
							?>
							<li class="wpfp-product-item" data-product-id="<?php echo esc_attr( $pid ); ?>" style="display:flex;align-items:center;padding:10px;border-bottom:1px solid #f1f1f1;cursor:move;">
								<span style="margin-right:12px;cursor:move;">☰</span>
								<div style="flex:1;">
									<strong><?php echo esc_html( $_title ); ?></strong>
									<div style="font-size:12px;color:#666;"><?php echo esc_html( sprintf( __( 'ID: %d', WPFP_TEXT_DOMAIN ), $pid ) ); ?> <?php if ( $_sku ) : ?> &ndash; <?php echo esc_html( sprintf( __( 'SKU: %s', WPFP_TEXT_DOMAIN ), $_sku ) ); ?><?php endif; ?></div>
								</div>
								<button class="button wpfp-remove-product"><?php echo esc_html( __( 'Remove', WPFP_TEXT_DOMAIN ) ); ?></button>
							</li>
						<?php
						endforeach;
					endif;
					?>
				</ul>
			<?php endif; ?>
		</div>
	</div>
</div>