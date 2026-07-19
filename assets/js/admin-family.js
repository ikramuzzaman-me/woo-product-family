/**
 * Admin JS for Family Manager
 *
 * - Enables jQuery UI Sortable on #wpfp-product-list
 * - Saves order via AJAX to wpfp_save_product_order
 * - Product search and assignment via AJAX
 *
 * @package WooProductFamilyPro
 */

( function ( $ ) {
	'use strict';

	$( document ).ready( function () {
		var $list = $( '#wpfp-product-list' );
		if ( $list.length ) {
			$list.sortable( {
				axis: 'y',
				cursor: 'move',
				placeholder: 'wpfp-sortable-placeholder',
				forcePlaceholderSize: true
			} );
		}

		$( '#wpfp-save-order' ).on( 'click', function ( e ) {
			e.preventDefault();

			var $btn = $( this );
			$btn.prop( 'disabled', true );
			$( '#wpfp-save-status' ).text( '' );

			var termId = parseInt( new URLSearchParams( window.location.search ).get( 'term_id' ), 10 ) || 0;
			if ( ! termId ) {
				$( '#wpfp-save-status' ).text( 'Invalid family.' );
				$btn.prop( 'disabled', false );
				return;
			}

			var ids = [];
			$list.find( '.wpfp-product-item' ).each( function () {
				ids.push( parseInt( $( this ).data( 'product-id' ), 10 ) );
			} );

			$.post(
				WPFP_Family.ajax_url,
				{
					action: 'wpfp_save_product_order',
					nonce: WPFP_Family.nonce,
					term_id: termId,
					product_ids: ids
				},
				function ( response ) {
					if ( response.success ) {
						$( '#wpfp-save-status' ).text( response.data );
					} else {
						$( '#wpfp-save-status' ).text( response.data ? response.data : 'Error' );
					}
					$btn.prop( 'disabled', false );
				}
			).fail( function () {
				$( '#wpfp-save-status' ).text( 'Request failed' );
				$btn.prop( 'disabled', false );
			} );
		} );

		// Remove product from family in UI (front-end removal; actual assignment change requires server call)
		$( document ).on( 'click', '.wpfp-remove-product', function ( e ) {
			e.preventDefault();
			if ( ! confirm( 'Remove this product from the family list? This will only remove it from this ordering; use product edit to change family membership.' ) ) {
				return;
			}
			$( this ).closest( '.wpfp-product-item' ).remove();
		} );

		// Product search + assign (AJAX)
		$( '#wpfp-search-button' ).on( 'click', function ( e ) {
			e.preventDefault();
			var q = $( '#wpfp-product-search' ).val();
			var termId = parseInt( new URLSearchParams( window.location.search ).get( 'term_id' ), 10 ) || 0;
			if ( ! q ) {
				$( '#wpfp-search-results' ).html( '<em>No query provided.</em>' );
				return;
			}
			if ( ! termId ) {
				$( '#wpfp-search-results' ).html( '<em>Open a family to assign products.</em>' );
				return;
			}
			$( '#wpfp-search-results' ).html( '<em>Searching…</em>' );
			$.get( WPFP_Family.ajax_url, {
				action: 'wpfp_search_products',
				nonce: WPFP_Family.nonce,
				q: q,
				term_id: termId
			} ).done( function ( response ) {
				if ( response.success && response.data.length ) {
					var html = '<ul style="list-style:none;padding-left:0;margin:0">';
					$.each( response.data, function ( i, item ) {
						html += '<li style="padding:6px 0;display:flex;gap:8px;align-items:center;"><span style="flex:1;">' + $('<div>').text(item.text).html() + '</span><button class="button wpfp-assign-product" data-product-id="' + item.id + '">Assign</button></li>';
					} );
					html += '</ul>';
					$( '#wpfp-search-results' ).html( html );
				} else {
					$( '#wpfp-search-results' ).html( '<em>No products found.</em>' );
				}
			} ).fail( function () {
				$( '#wpfp-search-results' ).html( '<em>Search failed.</em>' );
			} );
		} );

		// Assign product to family (AJAX action: wp_set_object_terms)
		$( document ).on( 'click', '.wpfp-assign-product', function ( e ) {
			e.preventDefault();
			var $btn = $( this );
			var pid = parseInt( $btn.data( 'product-id' ), 10 );
			var termId = parseInt( new URLSearchParams( window.location.search ).get( 'term_id' ), 10 ) || 0;
			if ( ! pid || ! termId ) {
				alert( 'Invalid parameters.' );
				return;
			}

			$btn.prop( 'disabled', true ).text( 'Assigning…' );

			$.post( WPFP_Family.ajax_url, {
				action: 'wpfp_assign_product',
				nonce: WPFP_Family.nonce,
				term_id: termId,
				product_id: pid
			} ).done( function ( response ) {
				if ( response.success ) {
					// Append item to list
					var html = '<li class="wpfp-product-item" data-product-id="' + pid + '" style="display:flex;align-items:center;padding:10px;border-bottom:1px solid #f1f1f1;cursor:move;">'
						+ '<span style="margin-right:12px;cursor:move;">☰</span>'
						+ '<div style="flex:1;"><strong>' + $('<div>').text(response.data.title).html() + '</strong>'
						+ '<div style="font-size:12px;color:#666;">ID: ' + pid + '</div></div>'
						+ '<button class="button wpfp-remove-product">Remove</button></li>';
					$( '#wpfp-product-list' ).append( html );
					$btn.text( 'Assigned' );
				} else {
					alert( response.data ? response.data : 'Assign failed' );
					$btn.prop( 'disabled', false ).text( 'Assign' );
				}
			} ).fail( function () {
				alert( 'Request failed' );
				$btn.prop( 'disabled', false ).text( 'Assign' );
			} );
		} );
	} );
} )( jQuery );