<?php
/**
 * Uninstall handler for Woo Product Family Pro
 *
 * This file is executed when the plugin is uninstalled via the Plugins screen.
 * It must be placed in the plugin root and only run when WP_UNINSTALL_PLUGIN is defined.
 *
 * @package WooProductFamilyPro
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete plugin options and cleanup data.
 * Keep deletions minimal for now; product family terms/taxonomies will be managed in Phase 2.
 */
global $wpdb;

// Option keys used by the plugin (phase 1)
$option_keys = [
	'woo_product_family_pro_version',
	'woo_product_family_pro_settings',
];

foreach ( $option_keys as $key ) {
	delete_option( $key );
}

// If site option (multisite), cleanup too.
if ( is_multisite() ) {
	delete_site_option( 'woo_product_family_pro_settings' );
	delete_site_option( 'woo_product_family_pro_version' );
}