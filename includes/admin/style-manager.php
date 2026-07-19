<?php
/**
 * Style Manager
 *
 * Generates dynamic CSS from plugin style settings and injects it where needed.
 *
 * Responsibilities:
 * - Build CSS variables and rules from saved settings.
 * - Cache generated CSS in a transient for performance.
 * - Attach generated CSS to the frontend (when wpfp-frontend is enqueued).
 * - Attach preview CSS to the settings admin page.
 * - Clear cache when settings change.
 *
 * @package WooProductFamilyPro\Admin
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Admin;

use WooProductFamilyPro\Admin\Settings\Settings_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Style_Manager {
	/**
	 * Transient key for cached CSS.
	 */
	private const TRANSIENT_KEY = 'wpfp_dynamic_css_v1';

	/**
	 * Register hooks.
	 */
	public static function register(): void {
		// Inject dynamic CSS on frontend when assets are enqueued.
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'maybe_add_frontend_css' ], 20 );

		// Inject preview css in settings admin page.
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'maybe_add_admin_preview_css' ], 20 );

		// Clear transient when settings update.
		add_action( 'update_option_' . Settings_Manager::OPTION_KEY, [ __CLASS__, 'clear_cache_on_settings_save' ], 10, 3 );
	}

	/**
	 * Build CSS string from settings.
	 *
	 * @return string CSS content (no <style> wrapper).
	 */
	public static function build_css(): string {
		// Try transient first.
		$cached = get_transient( self::TRANSIENT_KEY );
		if ( is_string( $cached ) && $cached !== '' ) {
			return $cached;
		}

		$settings = Settings_Manager::instance()->get();
		$style = $settings['style'] ?? [];

		// Safe defaults
		$primary = isset( $style['primary_color'] ) ? sanitize_hex_color( $style['primary_color'] ) : '#1e88e5';
		$secondary = isset( $style['secondary_color'] ) ? sanitize_hex_color( $style['secondary_color'] ) : '#ff4081';
		$button_bg = isset( $style['button_bg'] ) ? sanitize_hex_color( $style['button_bg'] ) : $primary;
		$button_text = isset( $style['button_text'] ) ? sanitize_hex_color( $style['button_text'] ) : '#ffffff';
		$border_radius = isset( $style['border_radius'] ) ? intval( $style['border_radius'] ) : 6;

		$typography = $style['typography'] ?? [];
		$font_family = isset( $typography['base_font'] ) ? wp_strip_all_tags( $typography['base_font'] ) : 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial';
		$font_size_desktop = isset( $typography['font_size'] ) ? intval( $typography['font_size'] ) : 15;
		$font_size_tablet = isset( $typography['font_size_tablet'] ) ? intval( $typography['font_size_tablet'] ) : max( 14, (int) round( $font_size_desktop * 0.95 ) );
		$font_size_mobile = isset( $typography['font_size_mobile'] ) ? intval( $typography['font_size_mobile'] ) : max( 13, (int) round( $font_size_desktop * 0.9 ) );

		// Spacing & other variables (can be extended)
		$spacing = isset( $style['spacing'] ) ? intval( $style['spacing'] ) : 12;

		// Build CSS variables and rules. Use :root and a plugin-scoped wrapper for specificity.
		$css_vars = sprintf(
			':root{--wpfp-primary:%1$s;--wpfp-secondary:%2$s;--wpfp-button-bg:%3$s;--wpfp-button-text:%4$s;--wpfp-border-radius:%5$spx;--wpfp-font-family:%6$s;--wpfp-font-size:%7$spx;--wpfp-spacing:%8$spx;}',
			esc_html( $primary ),
			esc_html( $secondary ),
			esc_html( $button_bg ),
			esc_html( $button_text ),
			esc_html( $border_radius ),
			( strpos( $font_family, ',' ) !== false ) ? $font_family : '"' . esc_js( $font_family ) . '"',
			esc_html( (string) $font_size_desktop ),
			esc_html( (string) $spacing )
		);

		$css = [];
		$css[] = '/* Woo Product Family Pro - dynamic styles */';
		// Variables (scoped to plugin wrapper to avoid leaking if themes conflict)
		$css[] = '.wpfp-product-layout {' . $css_vars . '}';

		// Base font rules
		$css[] = '.wpfp-product-layout { font-family: var(--wpfp-font-family); font-size: var(--wpfp-font-size); }';
		$css[] = '.wpfp-product-layout .wpfp-product-title { color: var(--wpfp-primary); }';

		// Buttons
		$css[] = '.wpfp-product-layout .button, .wpfp-product-layout .wpfp-test-button .button { background: var(--wpfp-button-bg); color: var(--wpfp-button-text); border-radius: var(--wpfp-border-radius); }';

		// Price emphasis
		$css[] = '.wpfp-product-layout .wpfp-price { color: var(--wpfp-primary); font-weight:700; }';

		// Spacing
		$css[] = '.wpfp-product-layout .wpfp-product-grid { gap: calc(var(--wpfp-spacing) * 1px); }';

		// Gallery thumb states
		$css[] = '.wpfp-product-layout .wpfp-thumb img { border-color: rgba(0,0,0,0.06); }';
		$css[] = '.wpfp-product-layout .wpfp-thumb img:hover { outline: 2px solid var(--wpfp-secondary); }';

		// Responsive typography
		$css[] = '@media (max-width: 980px) { .wpfp-product-layout { font-size: ' . esc_html( (string) $font_size_tablet ) . 'px; } }';
		$css[] = '@media (max-width: 640px) { .wpfp-product-layout { font-size: ' . esc_html( (string) $font_size_mobile ) . 'px; } }';

		$final_css = implode( "\n", $css );

		// Cache CSS for 12 hours to reduce CPU.
		set_transient( self::TRANSIENT_KEY, $final_css, 12 * HOUR_IN_SECONDS );

		return $final_css;
	}

	/**
	 * Add dynamic CSS to frontend when wpfp-frontend is enqueued.
	 *
	 * This ensures CSS only loads on pages where the plugin's frontend assets are used.
	 */
	public static function maybe_add_frontend_css(): void {
		// Only add CSS if our registered style exists.
		if ( wp_style_is( 'wpfp-frontend', 'registered' ) ) {
			$css = self::build_css();
			if ( $css !== '' ) {
				wp_add_inline_style( 'wpfp-frontend', $css );
			}
		}
	}

	/**
	 * Add dynamic CSS to the settings preview admin page.
	 *
	 * Only when Settings Page script/style is enqueued.
	 */
	public static function maybe_add_admin_preview_css( string $hook = '' ): void {
		// Only add if our admin settings style is registered and current page is settings page.
		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		// Our settings page slug: woocommerce_page_wpfp-settings
		if ( $screen->id !== 'woocommerce_page_' . \WooProductFamilyPro\Admin\Settings\Settings_Page::SLUG ) {
			return;
		}

		if ( wp_style_is( 'wpfp-admin-settings', 'registered' ) ) {
			$css = self::build_css();
			if ( $css !== '' ) {
				// Scope preview to preview container for admin safety.
				$scoped = str_replace( '.wpfp-product-layout', '.wpfp-settings-preview .wpfp-product-layout', $css );
				wp_add_inline_style( 'wpfp-admin-settings', $scoped );
			}
		}
	}

	/**
	 * Clear cached CSS when settings change.
	 *
	 * @param mixed $old_value Old option value.
	 * @param mixed $value New option value.
	 * @param string $option Option name.
	 */
	public static function clear_cache_on_settings_save( $old_value, $value, string $option ): void {
		delete_transient( self::TRANSIENT_KEY );
	}
}