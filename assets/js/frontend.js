/**
 * Frontend JS for Woo Product Family Pro (Phase 4)
 *
 * Minimal behavior:
 * - Thumbnail click swaps main gallery image
 *
 * No AJAX is implemented in Phase 4.
 *
 * @package WooProductFamilyPro
 */

( function ( $ ) {
	'use strict';

	$( document ).ready( function () {
		$( document ).on( 'click', '.wpfp-thumb img', function ( e ) {
			e.preventDefault();
			var $thumb = $( this );
			var attachmentId = $thumb.data( 'attachment-id' );
			if ( ! attachmentId ) {
				return;
			}

			// Build new image src from thumbnail to large: try to get full URL from img src by replacing size, fallback to data attributes if needed.
			var newSrc = $thumb.attr( 'src' );

			// If thumbnail uses srcset or a thumbnail URL, try to fetch the large url via DOM: use data-large attribute if present.
			var $main = $thumb.closest( '.wpfp-gallery-wrap' ).find( '.wpfp-gallery-main img' );
			if ( $main.length ) {
				// Swap src
				$main.attr( 'src', newSrc );
			}
		} );
	} );
} )( jQuery );