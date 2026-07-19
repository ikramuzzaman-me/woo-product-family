/**
 * Frontend product switcher (AJAX) - accessibility & robustness improvements
 *
 * - Adds ARIA attributes and announcements
 * - Triggers WC events after add-to-cart replacement to reinitialize fragments/scripts
 * - Better error handling and loading states
 *
 * @package WooProductFamilyPro
 */

( function ( $ ) {
	'use strict';

	var ajaxUrl = ( typeof WPFP_Front_L10n !== 'undefined' && WPFP_Front_L10n.ajax_url ) ? WPFP_Front_L10n.ajax_url : window.ajaxurl;
	var nonce = ( typeof WPFP_Front_L10n !== 'undefined' && WPFP_Front_L10n.nonce ) ? WPFP_Front_L10n.nonce : '';

	function announce( message ) {
		var $ann = $( '#wpfp-announcer' );
		if ( $ann.length ) {
			$ann.text( message );
		}
	}

	function trigger_wc_reinit() {
		// Trigger events that commonly cause WooCommerce/theme scripts to re-bind
		$( document.body ).trigger( 'wc_fragment_refresh' );
		$( document.body ).trigger( 'wc_fragments_refreshed' );
		$( document.body ).trigger( 'updated_wc_div' );
		// Allow other scripts to react
		$( document ).trigger( 'wpfp_product_switched' );
	}

	$( document ).ready( function () {
		// Thumbnail keyboard & click behaviour: handled by gallery partial; add event delegation
		$( document ).on( 'click keydown', '.wpfp-thumb-btn', function ( e ) {
			// Allow Enter or Space to activate on keydown
			if ( e.type === 'keydown' ) {
				if ( e.key !== 'Enter' && e.key !== ' ' ) {
					return;
				}
				e.preventDefault();
			}
			var $btn = $( this );
			var aid = $btn.data( 'attachment-id' );
			if ( ! aid ) {
				return;
			}
			// Swap main image src to clicked thumbnail's src
			var $main = $btn.closest( '.wpfp-gallery-wrap' ).find( '.wpfp-gallery-main img' );
			var $img = $btn.find( 'img' ).first();
			if ( $main.length && $img.length ) {
				var newSrc = $img.attr( 'src' );
				$main.attr( 'src', newSrc );
				$main.attr( 'alt', $img.attr( 'alt' ) || '' );
			}
		} );

		// Bind to family member buttons
		$( document ).on( 'click', '.wpfp-family-member-btn', function ( e ) {
			e.preventDefault();
			var $btn = $( this );
			var pid = parseInt( $btn.data( 'product-id' ), 10 );
			if ( ! pid ) {
				return;
			}

			// If already active, do nothing
			if ( $btn.hasClass( 'wpfp-active' ) ) {
				return;
			}

			// UI: set loading state and ARIA
			$( '.wpfp-family-member-btn' ).attr( 'aria-pressed', 'false' ).removeClass( 'wpfp-active' );
			$btn.attr( 'aria-pressed', 'true' ).addClass( 'wpfp-loading' ).attr( 'aria-busy', 'true' );

			announce( WPFP_Front_L10n && WPFP_Front_L10n.loadingLabel ? WPFP_Front_L10n.loadingLabel : 'Loading product…' );

			$.post(
				ajaxUrl,
				{
					action: 'wpfp_get_product_data',
					nonce: nonce,
					product_id: pid
				}
			)
			.done( function ( response ) {
				if ( response && response.success && response.data ) {
					var data = response.data;

					// Update wrapper product id attribute
					$( '.wpfp-product-layout' ).attr( 'data-product-id', data.product_id );

					// Title
					if ( data.title_html ) {
						$( '.wpfp-product-title' ).text( data.title_html );
					}

					// Price (may contain HTML)
					if ( data.price_html ) {
						$( '.wpfp-price' ).replaceWith( '<div class="wpfp-price">' + data.price_html + '</div>' );
					}

					// SKU
					if ( typeof data.sku_html !== 'undefined' ) {
						var $sku = $( '.wpfp-sku' );
						if ( $sku.length ) {
							$sku.html( '' );
							if ( data.sku_html ) {
								$sku.html( '<span class="label">' + ( wpfpL10n && wpfpL10n.skuLabel ? wpfpL10n.skuLabel : 'SKU' ) + ':</span> ' + $('<div>').text(data.sku_html).html() );
							}
						}
					}

					// Stock
					if ( data.stock_html ) {
						$( '.wpfp-stock' ).html( '<span class="label">' + ( wpfpL10n && wpfpL10n.availabilityLabel ? wpfpL10n.availabilityLabel : 'Availability' ) + ':</span> <span>' + $('<div>').text(data.stock_html).html() + '</span>' );
					}

					// Announce price & availability
					var announceText = ( data.price_html ? $( '<div>' ).text( $( '<div>' ).html( data.price_html ).text() ).text() + '. ' : '' ) + ( data.stock_html ? data.stock_html : '' );
					announce( announceText );

					// Gallery
					if ( data.gallery_html ) {
						$( '.wpfp-product-gallery' ).html( data.gallery_html );
					}

					// Short description
					if ( typeof data.short_desc_html !== 'undefined' ) {
						var $short = $( '.wpfp-short-description' );
						if ( $short.length ) {
							$short.html( data.short_desc_html );
						}
					}

					// Long description
					if ( typeof data.desc_html !== 'undefined' ) {
						var $desc = $( '.wpfp-tab-description .wpfp-desc-content' );
						if ( $desc.length ) {
							$desc.html( data.desc_html );
						}
					}

					// Additional information
					if ( typeof data.additional_info_html !== 'undefined' ) {
						var $add = $( '.wpfp-tab-additional .wpfp-additional-content' );
						if ( $add.length ) {
							$add.html( data.additional_info_html );
						}
					}

					// Add to cart
					if ( typeof data.add_to_cart_html !== 'undefined' ) {
						var $atc = $( '.wpfp-add-to-cart' );
						if ( $atc.length ) {
							$atc.html( data.add_to_cart_html );
						}
					}

					// Quantity discounts
					if ( typeof data.quantity_discounts_html !== 'undefined' ) {
						var $qty = $( '.wpfp-quantity-discounts' );
						if ( $qty.length ) {
							$qty.html( data.quantity_discounts_html );
						}
					}

					// Test button (replace existing button area)
					if ( typeof data.test_button_html !== 'undefined' ) {
						var $old = $( '.wpfp-test-button' );
						if ( $old.length ) {
							$old.replaceWith( data.test_button_html );
						} else {
							$( '.wpfp-add-to-cart' ).after( data.test_button_html );
						}
					}

					// Update active/loading states and ARIA
					$( '.wpfp-family-member-btn' ).removeClass( 'wpfp-loading' ).attr( 'aria-busy', 'false' );
					$( '.wpfp-family-member-btn' ).attr( 'aria-pressed', 'false' ).removeClass( 'wpfp-active' );
					$btn.addClass( 'wpfp-active' ).attr( 'aria-pressed', 'true' ).attr( 'aria-busy', 'false' ).prop( 'disabled', false );

					// Trigger WC script reinitialization events after DOM changes
					trigger_wc_reinit();

					// Focus management: move focus to product title for context (accessible)
					var $title = $( '.wpfp-product-title' );
					if ( $title.length ) {
						$title.attr( 'tabindex', '-1' ).focus();
					}
				} else {
					var message = ( response && response.data ) ? response.data : ( WPFP_Front_L10n && WPFP_Front_L10n.errorLabel ? WPFP_Front_L10n.errorLabel : 'Unable to load product.' );
					alert( message );
					announce( message );
					$( '.wpfp-family-member-btn' ).removeClass( 'wpfp-loading' ).attr( 'aria-busy', 'false' );
				}
			} )
			.fail( function () {
				var err = WPFP_Front_L10n && WPFP_Front_L10n.errorLabel ? WPFP_Front_L10n.errorLabel : 'Request failed';
				alert( err );
				announce( err );
				$( '.wpfp-family-member-btn' ).removeClass( 'wpfp-loading' ).attr( 'aria-busy', 'false' );
			} );
		} );
	} );

	// Provide fallback labels if not localized
	window.wpfpL10n = window.wpfpL10n || {
		skuLabel: ( typeof wpfpL10n !== 'undefined' && wpfpL10n.skuLabel ) ? wpfpL10n.skuLabel : 'SKU',
		availabilityLabel: ( typeof wpfpL10n !== 'undefined' && wpfpL10n.availabilityLabel ) ? wpfpL10n.availabilityLabel : 'Availability'
	};
} )( jQuery );