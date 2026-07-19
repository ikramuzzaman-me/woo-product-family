<?php
/**
 * Lightweight PSR-4 compliant autoloader for the plugin.
 *
 * This supports mapping a namespace prefix to a base directory and will translate
 * namespace separators to directory separators. It is intentionally small and
 * suitable for the plugin's needs without requiring Composer.
 *
 * @package WooProductFamilyPro\Core
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Autoloader {
	/**
	 * Registered prefixes to base directories.
	 *
	 * @var array<string, string>
	 */
	private static array $prefixes = [];

	/**
	 * Register the autoloader for a top-level namespace.
	 *
	 * Example:
	 *   Autoloader::register( 'WooProductFamilyPro\\', __DIR__ . '/../' );
	 *
	 * @param string $prefix Namespace prefix (must end with backslash).
	 * @param string $base_dir Base directory for the namespace prefix.
	 */
	public static function register( string $prefix, string $base_dir ) : void {
		if ( substr( $prefix, -1 ) !== '\\' ) {
			$prefix .= '\\';
		}

		$base_dir = rtrim( $base_dir, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;

		self::$prefixes[ $prefix ] = $base_dir;

		spl_autoload_register( [ __CLASS__, 'loadClass' ], true, true );
	}

	/**
	 * Attempt to load a class for a registered prefix.
	 *
	 * @param string $class Fully-qualified class name.
	 */
	public static function loadClass( string $class ) : void {
		foreach ( self::$prefixes as $prefix => $base_dir ) {
			$len = strlen( $prefix );
			if ( 0 !== strncmp( $prefix, $class, $len ) ) {
				continue;
			}

			$relative_class = substr( $class, $len );
			$file           = $base_dir . str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class ) . '.php';

			if ( file_exists( $file ) ) {
				/** @noinspection PhpIncludeInspection */
				require_once $file;
			}
		}
	}
}