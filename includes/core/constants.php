<?php
/**
 * Core plugin constants.
 *
 * @package WooProductFamilyPro\Core
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin version.
 */
if ( ! defined( 'WPFP_VERSION' ) ) {
	define( 'WPFP_VERSION', '1.0.0' );
}

/**
 * Plugin file path.
 */
if ( ! defined( 'WPFP_PLUGIN_FILE' ) ) {
	define( 'WPFP_PLUGIN_FILE', __DIR__ . '/../../woo-product-family-pro.php' );
}

/**
 * Plugin directory path.
 */
if ( ! defined( 'WPFP_PLUGIN_DIR' ) ) {
	define( 'WPFP_PLUGIN_DIR', plugin_dir_path( WPFP_PLUGIN_FILE ) );
}

/**
 * Plugin URL.
 */
if ( ! defined( 'WPFP_PLUGIN_URL' ) ) {
	define( 'WPFP_PLUGIN_URL', plugin_dir_url( WPFP_PLUGIN_FILE ) );
}

/**
 * Text domain.
 */
if ( ! defined( 'WPFP_TEXT_DOMAIN' ) ) {
	define( 'WPFP_TEXT_DOMAIN', 'woo-product-family-pro' );
}