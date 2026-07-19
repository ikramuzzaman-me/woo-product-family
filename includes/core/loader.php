<?php
/**
 * Hook loader: a minimal class to keep actions and filters organized.
 *
 * @package WooProductFamilyPro\Core
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Loader {
	/**
	 * Actions to register.
	 *
	 * @var array<int, array{string, string, int}>
	 */
	private array $actions = [];

	/**
	 * Filters to register.
	 *
	 * @var array<int, array{string, string, int}>
	 */
	private array $filters = [];

	/**
	 * Add action.
	 *
	 * @param string $hook Hook name.
	 * @param callable $component Object/class method.
	 * @param int $priority Priority.
	 */
	public function add_action( string $hook, $component, int $priority = 10 ) : void {
		$this->actions[] = [ $hook, $component, $priority ];
	}

	/**
	 * Add filter.
	 *
	 * @param string $hook Hook name.
	 * @param callable $component Object/class method.
	 * @param int $priority Priority.
	 */
	public function add_filter( string $hook, $component, int $priority = 10 ) : void {
		$this->filters[] = [ $hook, $component, $priority ];
	}

	/**
	 * Register all hooks with WordPress.
	 */
	public function run() : void {
		foreach ( $this->actions as $action ) {
			add_action( $action[0], $action[1], $action[2] );
		}

		foreach ( $this->filters as $filter ) {
			add_filter( $filter[0], $filter[1], $filter[2] );
		}
	}
}