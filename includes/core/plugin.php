<?php
/**
 * Main plugin class.
 *
 * Responsible for bootstrapping plugin modules and registering hooks.
 *
 * @package WooProductFamilyPro\Core
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Core;

use WooProductFamilyPro\Admin\Admin_Menu;
use WooProductFamilyPro\Admin\Family_Manager;
use WooProductFamilyPro\Admin\Family_Columns;
use WooProductFamilyPro\Taxonomy\Family_Taxonomy;
use WooProductFamilyPro\Ajax\Family_Ajax;
use WooProductFamilyPro\Admin\Settings\Settings_Manager;
use WooProductFamilyPro\Admin\Settings\Settings_Page;
use WooProductFamilyPro\Frontend\Shortcode;
use WooProductFamilyPro\Ajax\Product_Ajax;
use WooProductFamilyPro\Discounts\Quantity_Discount;
use WooProductFamilyPro\Cart\Discounts_Integration;
use WooProductFamilyPro\Admin\Style_Manager;
use WooProductFamilyPro\Core\Cache;



if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Plugin {
	// ... existing properties and methods remain unchanged ...

	/**
	 * Register internal hooks.
	 */
	private function define_hooks() : void {
		// Load textdomain early.
		$this->loader->add_action( 'init', [ $this, 'load_textdomain' ], 5 );

		// Assets registration.
		$this->loader->add_action( 'admin_enqueue_scripts', [ $this->assets, 'register_admin_assets' ] );
		$this->loader->add_action( 'wp_enqueue_scripts', [ $this->assets, 'register_frontend_assets' ] );

		// Admin menu (base).
		$this->loader->add_action( 'admin_menu', [ Admin_Menu::class, 'register' ] );

		// Product Family taxonomy.
		$this->loader->add_action( 'init', [ Family_Taxonomy::class, 'register' ], 5 );

		// Admin family manager page.
		$this->loader->add_action( 'admin_menu', [ Family_Manager::class, 'register' ] );

		// Admin columns for taxonomy list.
		$this->loader->add_action( 'init', [ Family_Columns::class, 'register' ], 20 );

		// AJAX endpoints for family management.
		$this->loader->add_action( 'init', [ Family_Ajax::class, 'register' ], 20 );

		// Settings: register manager and settings page.
		$this->loader->add_action( 'admin_init', [ Settings_Manager::instance(), 'register' ] );
		$this->loader->add_action( 'admin_menu', [ Settings_Page::class, 'register' ] );

		// Runtime check for WooCommerce active and admin notices.
		$this->loader->add_action( 'plugins_loaded', [ $this, 'maybe_setup' ] );
	
		// inside define_hooks() or init registration area:
		$this->loader->add_action( 'init', [ Shortcode::class, 'register' ], 20 );
	
		$this->loader->add_action( 'init', [ Product_Ajax::class, 'register' ], 20 );
		// Register quantity discount integration (Phase 6)
		$this->loader->add_action( 'init', [ Discounts_Integration::class, 'register' ], 25 );
		// Style Manager (Phase 7)
		$this->loader->add_action( 'init', [ Style_Manager::class, 'register' ], 30 );
		$this->loader->add_action( 'init', [ Cache::class, 'register' ], 5 );
	}

}
