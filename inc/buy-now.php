<?php
/**
 * "Buy now": add the product to the cart and go straight to checkout.
 *
 * Cards use a link (?add-to-cart=ID&mdhl-buy-now=ID). The product page uses a second submit button
 * named mdhl-buy-now. Items already in the cart stay there.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

function mdhl_buy_now_url( $product_id ) {
	return add_query_arg(
		array(
			'add-to-cart'   => (int) $product_id,
			'mdhl-buy-now'  => (int) $product_id,
		),
		wc_get_checkout_url()
	);
}

/**
 * A simple product's form only sends add-to-cart through its own submit button. When the
 * Buy now button submits the form instead, copy its value across before WooCommerce's form handler runs (priority 20).
 */
add_action(
	'wp_loaded',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification -- mirrors WooCommerce's own add-to-cart request handling.
		if ( ! empty( $_REQUEST['mdhl-buy-now'] ) && empty( $_REQUEST['add-to-cart'] ) ) {
			$_REQUEST['add-to-cart'] = absint( $_REQUEST['mdhl-buy-now'] );
		}
		// phpcs:enable
	},
	19
);

add_filter(
	'woocommerce_add_to_cart_redirect',
	function ( $url ) {
		return empty( $_REQUEST['mdhl-buy-now'] ) ? $url : wc_get_checkout_url(); // phpcs:ignore WordPress.Security.NonceVerification
	},
	20
);

/**
 * Buy now button next to Add to cart on the product page.
 */
add_action(
	'woocommerce_after_add_to_cart_button',
	function () {
		global $product;
		if ( ! $product || ! in_array( $product->get_type(), array( 'simple', 'variable' ), true ) ) {
			return;
		}
		printf(
			'<button type="submit" name="mdhl-buy-now" value="%1$d" class="button btn-buy single_buy_now_button">%2$s</button>',
			(int) $product->get_id(),
			esc_html__( 'Buy now', 'mdhl' )
		);
	}
);
