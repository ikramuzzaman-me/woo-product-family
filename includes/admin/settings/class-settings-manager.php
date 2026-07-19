<?php
/**
 * Settings Manager
 *
 * Registers plugin settings, sections and fields using the WordPress Settings API.
 * Provides a single accessor for validated settings for other modules.
 *
 * @package WooProductFamilyPro\Admin\Settings
 */

declare(strict_types=1);

namespace WooProductFamilyPro\Admin\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Settings_Manager {
	/**
	 * Option key used to store all settings.
	 */
	public const OPTION_KEY = 'wpfp_settings';

	/**
	 * Registered instance (singleton).
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		// Intentionally empty.
	}

	/**
	 * Initialize settings: register setting and fields.
	 */
	public function register(): void {
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	/**
	 * Return default settings schema.
	 *
	 * @return array
	 */
	public function get_defaults(): array {
		return [
			'general'     => [
				'enable_frontend' => true,
				'enable_quantity_discounts' => true,
			],
			'style'       => [
				'primary_color'   => '#1e88e5',
				'secondary_color' => '#ff4081',
				'button_bg'       => '#1e88e5',
				'button_text'     => '#ffffff',
				'border_radius'   => 6,
				'typography'      => [
					'base_font' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial',
					'font_size' => 15,
					'font_size_tablet' => 14,
					'font_size_mobile' => 13,
				],
			],
			'quantity_discounts' => [
				// example rows: [ [ 'qty' => 3, 'type' => 'percent', 'value' => 5 ], ... ]
			],
			'test_button' => [
				'enabled'  => false,
				'text'     => 'Test Result',
				'url'      => '',
				'position' => 'after_add_to_cart', // allowed: after_add_to_cart, before_description, custom
			],
		];
	}

	/**
	 * Register settings, sections and fields.
	 */
	public function register_settings(): void {
		register_setting(
			self::OPTION_KEY,
			self::OPTION_KEY,
			[ $this, 'sanitize_settings' ]
		);

		// Sections
		add_settings_section(
			'wpfp_general_section',
			__( 'General Settings', WPFP_TEXT_DOMAIN ),
			function () : void {
				echo '<p>' . esc_html__( 'General plugin settings.', WPFP_TEXT_DOMAIN ) . '</p>';
			},
			self::OPTION_KEY
		);

		add_settings_section(
			'wpfp_style_section',
			__( 'Style Manager', WPFP_TEXT_DOMAIN ),
			function () : void {
				echo '<p>' . esc_html__( 'Customize colors, typography and spacing for the frontend layout.', WPFP_TEXT_DOMAIN ) . '</p>';
			},
			self::OPTION_KEY
		);

		add_settings_section(
			'wpfp_quantity_section',
			__( 'Quantity Discounts', WPFP_TEXT_DOMAIN ),
			function () : void {
				echo '<p>' . esc_html__( 'Define quantity discount rules (unlimited rows). Discounts are applied server-side during cart/checkout in later phases.', WPFP_TEXT_DOMAIN ) . '</p>';
			},
			self::OPTION_KEY
		);

		add_settings_section(
			'wpfp_test_button_section',
			__( 'Test Result Button', WPFP_TEXT_DOMAIN ),
			function () : void {
				echo '<p>' . esc_html__( 'Configure the Test Result Button displayed on product pages.', WPFP_TEXT_DOMAIN ) . '</p>';
			},
			self::OPTION_KEY
		);

		// Fields: General
		add_settings_field(
			'general_enable_frontend',
			__( 'Enable Frontend Switcher', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_checkbox_field' ],
			self::OPTION_KEY,
			'wpfp_general_section',
			[
				'option_key' => 'general.enable_frontend',
				'label_for'  => 'general_enable_frontend',
				'description' => __( 'Enable the frontend product family switcher (shortcode output).', WPFP_TEXT_DOMAIN ),
			]
		);

		add_settings_field(
			'general_enable_quantity_discounts',
			__( 'Enable Quantity Discounts', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_checkbox_field' ],
			self::OPTION_KEY,
			'wpfp_general_section',
			[
				'option_key' => 'general.enable_quantity_discounts',
				'label_for'  => 'general_enable_quantity_discounts',
				'description' => __( 'Enable the quantity discount module (server-side pricing applied in later phases).', WPFP_TEXT_DOMAIN ),
			]
		);

		// Fields: Style Manager (colors & typography)
		add_settings_field(
			'style_primary_color',
			__( 'Primary Color', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_color_field' ],
			self::OPTION_KEY,
			'wpfp_style_section',
			[
				'option_key' => 'style.primary_color',
				'label_for'  => 'style_primary_color',
			]
		);

		add_settings_field(
			'style_secondary_color',
			__( 'Secondary Color', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_color_field' ],
			self::OPTION_KEY,
			'wpfp_style_section',
			[
				'option_key' => 'style.secondary_color',
				'label_for'  => 'style_secondary_color',
			]
		);

		add_settings_field(
			'style_border_radius',
			__( 'Border Radius (px)', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_number_field' ],
			self::OPTION_KEY,
			'wpfp_style_section',
			[
				'option_key' => 'style.border_radius',
				'label_for'  => 'style_border_radius',
				'min' => 0,
				'max' => 100,
			]
		);

		add_settings_field(
			'style_typography_font_size',
			__( 'Base Font Size (px)', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_number_field' ],
			self::OPTION_KEY,
			'wpfp_style_section',
			[
				'option_key' => 'style.typography.font_size',
				'label_for'  => 'style_typography_font_size',
				'min' => 10,
				'max' => 30,
			]
		);

		// Quantity Discounts UI (repeatable)
		add_settings_field(
			'quantity_rules',
			__( 'Quantity Discount Rules', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_quantity_rules_field' ],
			self::OPTION_KEY,
			'wpfp_quantity_section',
			[
				'option_key' => 'quantity_discounts',
			]
		);

		// Test Result Button
		add_settings_field(
			'test_button_enabled',
			__( 'Enable Test Result Button', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_checkbox_field' ],
			self::OPTION_KEY,
			'wpfp_test_button_section',
			[
				'option_key' => 'test_button.enabled',
				'label_for'  => 'test_button_enabled',
			]
		);

		add_settings_field(
			'test_button_text',
			__( 'Button Text', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_text_field' ],
			self::OPTION_KEY,
			'wpfp_test_button_section',
			[
				'option_key' => 'test_button.text',
				'label_for'  => 'test_button_text',
			]
		);

		add_settings_field(
			'test_button_url',
			__( 'Button URL', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_text_field' ],
			self::OPTION_KEY,
			'wpfp_test_button_section',
			[
				'option_key' => 'test_button.url',
				'label_for'  => 'test_button_url',
			]
		);

		add_settings_field(
			'test_button_position',
			__( 'Button Position', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_select_field' ],
			self::OPTION_KEY,
			'wpfp_test_button_section',
			[
				'option_key' => 'test_button.position',
				'label_for'  => 'test_button_position',
				'options'    => [
					'after_add_to_cart'  => __( 'After Add To Cart', WPFP_TEXT_DOMAIN ),
					'before_description' => __( 'Before Description', WPFP_TEXT_DOMAIN ),
					'custom'             => __( 'Custom (shortcode)', WPFP_TEXT_DOMAIN ),
				],
			]
		);
		add_settings_field(
			'style_base_font',
			__( 'Base Font Family', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_text_field' ],
			self::OPTION_KEY,
			'wpfp_style_section',
			[
				'option_key' => 'style.typography.base_font',
				'label_for'  => 'style_base_font',
			]
		);
		
		add_settings_field(
			'style_typography_tablet',
			__( 'Tablet Font Size (px)', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_number_field' ],
			self::OPTION_KEY,
			'wpfp_style_section',
			[
				'option_key' => 'style.typography.font_size_tablet',
				'label_for'  => 'style_typography_tablet',
				'min' => 10,
				'max' => 30,
			]
		);
		
		add_settings_field(
			'style_typography_mobile',
			__( 'Mobile Font Size (px)', WPFP_TEXT_DOMAIN ),
			[ $this, 'render_number_field' ],
			self::OPTION_KEY,
			'wpfp_style_section',
			[
				'option_key' => 'style.typography.font_size_mobile',
				'label_for'  => 'style_typography_mobile',
				'min' => 10,
				'max' => 30,
			]
		);
	}

	/**
	 * Sanitize and validate the entire settings array.
	 *
	 * @param mixed $input Raw input.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ): array {
		$defaults = $this->get_defaults();

		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$sanitized = $defaults;

		// General
		if ( isset( $input['general']['enable_frontend'] ) ) {
			$sanitized['general']['enable_frontend'] = (bool) $input['general']['enable_frontend'];
		}
		if ( isset( $input['general']['enable_quantity_discounts'] ) ) {
			$sanitized['general']['enable_quantity_discounts'] = (bool) $input['general']['enable_quantity_discounts'];
		}

		// Style
		if ( isset( $input['style']['primary_color'] ) ) {
			$sanitized['style']['primary_color'] = $this->sanitize_hex_color( $input['style']['primary_color'], $defaults['style']['primary_color'] );
		}
		if ( isset( $input['style']['secondary_color'] ) ) {
			$sanitized['style']['secondary_color'] = $this->sanitize_hex_color( $input['style']['secondary_color'], $defaults['style']['secondary_color'] );
		}
		if ( isset( $input['style']['button_bg'] ) ) {
			$sanitized['style']['button_bg'] = $this->sanitize_hex_color( $input['style']['button_bg'], $sanitized['style']['button_bg'] ?? $defaults['style']['button_bg'] );
		}
		if ( isset( $input['style']['button_text'] ) ) {
			$sanitized['style']['button_text'] = $this->sanitize_hex_color( $input['style']['button_text'], $sanitized['style']['button_text'] ?? $defaults['style']['button_text'] );
		}
		if ( isset( $input['style']['border_radius'] ) ) {
			$sanitized['style']['border_radius'] = $this->sanitize_int_range( $input['style']['border_radius'], 0, 100, $defaults['style']['border_radius'] );
		}
		if ( isset( $input['style']['typography']['font_size'] ) ) {
			$sanitized['style']['typography']['font_size'] = $this->sanitize_int_range( $input['style']['typography']['font_size'], 10, 30, $defaults['style']['typography']['font_size'] );
		}
		if ( isset( $input['style']['typography']['base_font'] ) ) {
			$sanitized['style']['typography']['base_font'] = sanitize_text_field( $input['style']['typography']['base_font'] );
		}
		if ( isset( $input['style']['typography']['font_size_tablet'] ) ) {
			$sanitized['style']['typography']['font_size_tablet'] = $this->sanitize_int_range( $input['style']['typography']['font_size_tablet'], 10, 30, $defaults['style']['typography']['font_size_tablet'] );
		}
		if ( isset( $input['style']['typography']['font_size_mobile'] ) ) {
			$sanitized['style']['typography']['font_size_mobile'] = $this->sanitize_int_range( $input['style']['typography']['font_size_mobile'], 10, 30, $defaults['style']['typography']['font_size_mobile'] );
		}

		// Quantity discounts: expect array of rows
		$sanitized['quantity_discounts'] = [];
		if ( ! empty( $input['quantity_discounts'] ) && is_array( $input['quantity_discounts'] ) ) {
			foreach ( $input['quantity_discounts'] as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$qty = isset( $row['qty'] ) ? absint( $row['qty'] ) : 0;
				$type = isset( $row['type'] ) && in_array( $row['type'], [ 'percent', 'fixed' ], true ) ? $row['type'] : 'percent';
				$value = isset( $row['value'] ) ? (float) $row['value'] : 0.0;
				if ( $qty <= 0 || $value <= 0 ) {
					continue;
				}
				$sanitized['quantity_discounts'][] = [
					'qty'   => $qty,
					'type'  => $type,
					'value' => $value,
				];
			}
			// Sort by qty ascending (smallest to largest)
			usort( $sanitized['quantity_discounts'], static function ( $a, $b ) {
				return $a['qty'] <=> $b['qty'];
			} );
		}

		// Test Result Button
		if ( isset( $input['test_button']['enabled'] ) ) {
			$sanitized['test_button']['enabled'] = (bool) $input['test_button']['enabled'];
		}
		if ( isset( $input['test_button']['text'] ) ) {
			$sanitized['test_button']['text'] = sanitize_text_field( $input['test_button']['text'] );
		}
		if ( isset( $input['test_button']['url'] ) ) {
			$sanitized['test_button']['url'] = esc_url_raw( trim( $input['test_button']['url'] ) );
		}
		if ( isset( $input['test_button']['position'] ) && in_array( $input['test_button']['position'], [ 'after_add_to_cart', 'before_description', 'custom' ], true ) ) {
			$sanitized['test_button']['position'] = $input['test_button']['position'];
		}

		/**
		 * Allow other modules to filter sanitized settings before saving.
		 *
		 * @param array $sanitized Settings array.
		 */
		$sanitized = apply_filters( 'wpfp_sanitized_settings', $sanitized );

		return $sanitized;
	}

	/**
	 * Helper to read sanitized settings (merges stored with defaults).
	 *
	 * @return array
	 */
	public function get(): array {
		$saved = get_option( self::OPTION_KEY, [] );
		$defaults = $this->get_defaults();
		if ( ! is_array( $saved ) ) {
			return $defaults;
		}
		return wp_parse_args( $saved, $defaults );
	}

	/* ------------------------------
	 * Field renderers (callbacks)
	 * ----------------------------- */

	/**
	 * Render a checkbox field.
	 *
	 * @param array $args Field args passed by add_settings_field.
	 */
	public function render_checkbox_field( $args ): void {
		$option_key = $args['option_key'] ?? '';
		$attr_id = $args['label_for'] ?? $option_key;
		$value = $this->get_option_by_dot( $option_key );
		$checked = $value ? 'checked' : '';
		?>
		<label for="<?php echo esc_attr( $attr_id ); ?>">
			<input type="hidden" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( str_replace( '.', '][', $option_key ) ); ?>]" value="0" />
			<input type="checkbox" id="<?php echo esc_attr( $attr_id ); ?>" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( str_replace( '.', '][', $option_key ) ); ?>]" value="1" <?php echo $checked ? 'checked' : ''; ?> />
			<?php if ( ! empty( $args['description'] ) ) : ?>
				<span class="description"><?php echo esc_html( $args['description'] ); ?></span>
			<?php endif; ?>
		</label>
		<?php
	}

	/**
	 * Render a color input (uses WP color picker).
	 *
	 * @param array $args Field args.
	 */
	public function render_color_field( $args ): void {
		$option_key = $args['option_key'] ?? '';
		$attr_id = $args['label_for'] ?? $option_key;
		$value = $this->get_option_by_dot( $option_key );
		?>
		<input type="text" id="<?php echo esc_attr( $attr_id ); ?>" class="wpfp-color-field" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( str_replace( '.', '][', $option_key ) ); ?>]" value="<?php echo esc_attr( $value ); ?>" />
		<?php
	}

	/**
	 * Render a number field.
	 *
	 * @param array $args Field args.
	 */
	public function render_number_field( $args ): void {
		$option_key = $args['option_key'] ?? '';
		$attr_id = $args['label_for'] ?? $option_key;
		$value = $this->get_option_by_dot( $option_key );
		$min = isset( $args['min'] ) ? (int) $args['min'] : 0;
		$max = isset( $args['max'] ) ? (int) $args['max'] : 9999;
		?>
		<input type="number" id="<?php echo esc_attr( $attr_id ); ?>" min="<?php echo esc_attr( $min ); ?>" max="<?php echo esc_attr( $max ); ?>" class="small-text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( str_replace( '.', '][', $option_key ) ); ?>]" value="<?php echo esc_attr( $value ); ?>" />
		<?php
	}

	/**
	 * Render a plain text field.
	 *
	 * @param array $args Field args.
	 */
	public function render_text_field( $args ): void {
		$option_key = $args['option_key'] ?? '';
		$attr_id = $args['label_for'] ?? $option_key;
		$value = $this->get_option_by_dot( $option_key );
		?>
		<input type="text" id="<?php echo esc_attr( $attr_id ); ?>" class="regular-text" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( str_replace( '.', '][', $option_key ) ); ?>]" value="<?php echo esc_attr( $value ); ?>" />
		<?php
	}

	/**
	 * Render a select field.
	 *
	 * @param array $args Field args.
	 */
	public function render_select_field( $args ): void {
		$option_key = $args['option_key'] ?? '';
		$options = $args['options'] ?? [];
		$attr_id = $args['label_for'] ?? $option_key;
		$value = $this->get_option_by_dot( $option_key );
		?>
		<select id="<?php echo esc_attr( $attr_id ); ?>" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[<?php echo esc_attr( str_replace( '.', '][', $option_key ) ); ?>]">
			<?php foreach ( $options as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $value, $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	/**
	 * Render the repeatable quantity discount rules field.
	 *
	 * @param array $args Field args.
	 */
	public function render_quantity_rules_field( $args ): void {
		$rules = $this->get()['quantity_discounts'] ?? [];
		?>
		<div id="wpfp-quantity-rules">
			<table class="wpfp-qty-table widefat" cellspacing="0">
				<thead>
					<tr>
						<th><?php echo esc_html( __( 'Quantity', WPFP_TEXT_DOMAIN ) ); ?></th>
						<th><?php echo esc_html( __( 'Type', WPFP_TEXT_DOMAIN ) ); ?></th>
						<th><?php echo esc_html( __( 'Value', WPFP_TEXT_DOMAIN ) ); ?></th>
						<th><?php echo esc_html( __( 'Actions', WPFP_TEXT_DOMAIN ) ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $rules ) ) : ?>
						<tr class="wpfp-qty-row">
							<td><input type="number" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[quantity_discounts][0][qty]" value="" class="small-text" /></td>
							<td>
								<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[quantity_discounts][0][type]">
									<option value="percent">%</option>
									<option value="fixed"><?php echo esc_html( get_woocommerce_currency_symbol() ); ?></option>
								</select>
							</td>
							<td><input type="number" step="0.01" min="0" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[quantity_discounts][0][value]" value="" class="small-text" /></td>
							<td><button class="button wpfp-remove-row"><?php echo esc_html( __( 'Remove', WPFP_TEXT_DOMAIN ) ); ?></button></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $rules as $i => $row ) : ?>
							<tr class="wpfp-qty-row">
								<td><input type="number" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[quantity_discounts][<?php echo esc_attr( $i ); ?>][qty]" value="<?php echo esc_attr( $row['qty'] ); ?>" class="small-text" /></td>
								<td>
									<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[quantity_discounts][<?php echo esc_attr( $i ); ?>][type]">
										<option value="percent" <?php selected( $row['type'], 'percent' ); ?>>%</option>
										<option value="fixed" <?php selected( $row['type'], 'fixed' ); ?>><?php echo esc_html( get_woocommerce_currency_symbol() ); ?></option>
									</select>
								</td>
								<td><input type="number" step="0.01" min="0" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[quantity_discounts][<?php echo esc_attr( $i ); ?>][value]" value="<?php echo esc_attr( $row['value'] ); ?>" class="small-text" /></td>
								<td><button class="button wpfp-remove-row"><?php echo esc_html( __( 'Remove', WPFP_TEXT_DOMAIN ) ); ?></button></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>

			<p>
				<button id="wpfp-add-rule" class="button"><?php echo esc_html( __( 'Add Rule', WPFP_TEXT_DOMAIN ) ); ?></button>
			</p>
			<p class="description"><?php echo esc_html__( 'Rules are applied server-side. Define minimum quantity and either percent or fixed discount value.', WPFP_TEXT_DOMAIN ); ?></p>
		</div>
		<?php
	}

	/* ------------------------------
	 * Helpers
	 * ----------------------------- */

	/**
	 * Get an option value using dot notation path like 'style.primary_color'.
	 *
	 * @param string $dot Dot notation path.
	 * @return mixed
	 */
	private function get_option_by_dot( string $dot ) {
		$keys = explode( '.', $dot );
		$opts = $this->get();
		$cur = $opts;
		foreach ( $keys as $k ) {
			if ( is_array( $cur ) && array_key_exists( $k, $cur ) ) {
				$cur = $cur[ $k ];
			} else {
				return null;
			}
		}
		return $cur;
	}

	/**
	 * Sanitize hex color (simple validation).
	 *
	 * @param string $color Input color.
	 * @param string $fallback Fallback color.
	 * @return string
	 */
	private function sanitize_hex_color( string $color, string $fallback = '#000000' ): string {
		$color = trim( $color );
		// Accept #RRGGBB or #RGB
		if ( preg_match( '/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $color ) ) {
			return $color;
		}
		return $fallback;
	}

	/**
	 * Sanitize integer within range.
	 *
	 * @param mixed $value Input value.
	 * @param int $min Minimum.
	 * @param int $max Maximum.
	 * @param int $fallback Fallback.
	 * @return int
	 */
	private function sanitize_int_range( $value, int $min, int $max, int $fallback ): int {
		$int = intval( $value );
		if ( $int < $min || $int > $max ) {
			return $fallback;
		}
		return $int;
	}
}