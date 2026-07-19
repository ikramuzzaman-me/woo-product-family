/**
 * Admin Settings JS
 *
 * Handles:
 * - wpColorPicker initialization
 * - repeatable quantity discount rows (add/remove)
 * - live preview updates for Style Manager
 *
 * @package WooProductFamilyPro
 */

( function ( $ ) {
	'use strict';

	function get_preview_container() {
		return $( '.wpfp-settings-preview .wpfp-product-layout' );
	}

	function apply_preview_vars() {
		var $preview = get_preview_container();
		if ( ! $preview.length ) {
			return;
		}

		var primary = $( '#style_primary_color' ).val() || '#1e88e5';
		var secondary = $( '#style_secondary_color' ).val() || '#ff4081';
		var buttonBg = $( '#style_button_bg' ).val() || primary;
		var buttonText = $( '#style_button_text' ).val() || '#ffffff';
		var borderRadius = $( '#style_border_radius' ).val() || 6;
		var fontFamily = $( '#style_base_font' ).val() || 'system-ui, -apple-system, \"Segoe UI\", Roboto, \"Helvetica Neue\", Arial';
		var fontSize = $( '#style_typography_font_size' ).val() || 15;
		var fontTablet = $( '#style_typography_tablet' ).val() || Math.max(14, Math.round(fontSize * 0.95));
		var fontMobile = $( '#style_typography_mobile' ).val() || Math.max(13, Math.round(fontSize * 0.9));
		var spacing = $( '#style_spacing' ).length ? $( '#style_spacing' ).val() : 12;

		// Apply CSS variables to preview container
		$preview.css( 'font-family', fontFamily );
		$preview.css( '--wpfp-primary', primary );
		$preview.css( '--wpfp-secondary', secondary );
		$preview.css( '--wpfp-button-bg', buttonBg );
		$preview.css( '--wpfp-button-text', buttonText );
		$preview.css( '--wpfp-border-radius', borderRadius + 'px' );
		$preview.css( '--wpfp-font-size', fontSize + 'px' );
		$preview.css( '--wpfp-spacing', spacing + 'px' );

		// Responsive adjustments via inline styles for preview only
		var styleId = 'wpfp-preview-responsive-style';
		var $style = $( '#' + styleId );
		var css = '';
		css += '@media (max-width:980px){.wpfp-settings-preview .wpfp-product-layout{font-size:' + fontTablet + 'px}}';
		css += '@media (max-width:640px){.wpfp-settings-preview .wpfp-product-layout{font-size:' + fontMobile + 'px}}';

		if ( $style.length ) {
			$style.text( css );
		} else {
			$( 'head' ).append( '<style id="' + styleId + '">' + css + '</style>' );
		}
	}

	$( document ).ready( function () {
		// Initialize WP color picker for color fields with class .wpfp-color-field
		if ( typeof $.fn.wpColorPicker !== 'undefined' ) {
			$( '.wpfp-color-field' ).wpColorPicker( {
				defaultColor: '#1e88e5',
				change: function () {
					apply_preview_vars();
				},
			} );
		}

		// Initialize preview when settings page loads
		apply_preview_vars();

		// Live update on input changes for typography and spacing
		$( document ).on( 'input change', '#style_typography_font_size, #style_typography_tablet, #style_typography_mobile, #style_border_radius, #style_base_font, #style_spacing, #style_button_bg, #style_button_text, #style_primary_color, #style_secondary_color', function () {
			apply_preview_vars();
		} );

		// Quantity rules: adding and removing rows (unchanged)
		$( '#wpfp-add-rule' ).on( 'click', function ( e ) {
			e.preventDefault();
			var $tbody = $( '#wpfp-quantity-rules tbody' );
			var rowCount = $tbody.find( 'tr.wpfp-qty-row' ).length;
			var index = rowCount;
			var currency = ( typeof WPFP_Settings_L10n !== 'undefined' && WPFP_Settings_L10n.currency_symbol ) ? WPFP_Settings_L10n.currency_symbol : '';
			var html = '<tr class="wpfp-qty-row">' +
				'<td><input type="number" name="wpfp_settings[quantity_discounts][' + index + '][qty]" value="" class="small-text" /></td>' +
				'<td><select name="wpfp_settings[quantity_discounts][' + index + '][type]"><option value="percent">%</option><option value="fixed">' + $('<div>').text(currency).html() + '</option></select></td>' +
				'<td><input type="number" step="0.01" min="0" name="wpfp_settings[quantity_discounts][' + index + '][value]" value="" class="small-text" /></td>' +
				'<td><button class="button wpfp-remove-row">Remove</button></td>' +
				'</tr>';
			$tbody.append( html );
		} );

		// Remove row
		$( document ).on( 'click', '.wpfp-remove-row', function ( e ) {
			e.preventDefault();
			$( this ).closest( 'tr.wpfp-qty-row' ).remove();
		} );
	} );
} )( jQuery );