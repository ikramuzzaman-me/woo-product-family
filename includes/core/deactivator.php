<?php
/**
 * Deactivation handler for Woo Product Family Pro.
 *
 * @package WooProductFamilyPro\Core
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Deactivator {
	/**
	 * Deactivation tasks.
	 *
	 * @return void
	 */
	public static function deactivate() : void {
		// Placeholder for deactivation tasks (clear caches, transient cleanup).
		// Keep lightweight and safe; no heavy operations on deactivation.
	}
}