/**
 * Block cart and checkout: shows the customs notice sent by the server in the Store API cart data
 * (extensions["tributia-canarias-ceuta-melilla"].customs_notice) and hides it when it is no longer needed.
 */
( function () {
	'use strict';

	if ( ! window.wp || ! window.wp.data ) {
		return;
	}

	var data = window.wp.data;
	var NAMESPACE = 'tributia-canarias-ceuta-melilla';
	var ID = 'ccmig-customs-notice';
	// One context only: the checkout page also shows the notices of the cart context, so creating the
	// notice in both would show it twice.
	var CONTEXT = document.querySelector( '.wp-block-woocommerce-checkout, .wc-block-checkout' ) ? 'wc/checkout' : 'wc/cart';
	var shown = null;

	data.subscribe( function () {
		var cartStore = data.select( 'wc/store/cart' );
		if ( ! cartStore || typeof cartStore.getCartData !== 'function' ) {
			return;
		}
		var cart = cartStore.getCartData() || {};
		var extensions = cart.extensions || {};
		var text = ( extensions[ NAMESPACE ] && extensions[ NAMESPACE ].customs_notice ) || '';
		if ( text === shown ) {
			return;
		}
		shown = text;
		var notices = data.dispatch( 'core/notices' );
		notices.removeNotice( ID, CONTEXT );
		if ( text ) {
			notices.createNotice( 'info', text, { id: ID, context: CONTEXT, isDismissible: false } );
		}
	} );
}() );
