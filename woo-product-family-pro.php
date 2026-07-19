<?php
/**
 * Plugin Name: Woo Product Family Pro
 * Plugin URI:  https://example.com/plugins/woo-product-family-pro
 * Description: Product Family system for WooCommerce — modular, secure, and performance-oriented foundation.
 * Version:     1.0.0
 * Author:      Your Name
 * Author URI:  https://example.com
 * Text Domain: woo-product-family-pro
 * Domain Path: /languages
 *
 * @package WooProductFamilyPro
 */

declare(strict_types=1);

namespace WooProductFamilyPro;

use WooProductFamilyPro\Core\Autoloader;
use WooProductFamilyPro\Core\Plugin;
use WooProductFamilyPro\Core\Activator;
use WooProductFamilyPro\Core\Deactivator;

/** Prevent direct access */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Composer-less PSR-4 autoloader registration.
 * We call our lightweight Autoloader which maps the top-level namespace to the includes/ directory.
 */
require_once __DIR__ . '/includes/core/autoloader.php';

Autoloader::register( 'WooProductFamilyPro\\', __DIR__ . '/includes/' );

/** Load constants first */
require_once __DIR__ . '/includes/core/constants.php';

/**
 * Activation and deactivation hooks.
 * We wrap calls with static methods so they can be referenced by WordPress.
 */
register_activation_hook( __FILE__, [ Activator::class, 'activate' ] );
register_deactivation_hook( __FILE__, [ Deactivator::class, 'deactivate' ] );

/** Bootstrap */
add_action(
	'plugins_loaded',
	function () : void {
		// Instantiate and run the plugin.
		$plugin = Plugin::instance( WPFP_VERSION, __FILE__ );
		$plugin->run();
	},
	0
);