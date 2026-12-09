<?php
/**
 * Wishlist stored in a browser cookie (mdhl_wl = "12.45.78"), so cached pages stay cacheable.
 * main.js toggles hearts and counts; the Wishlist page fetches its cards from ?wc-ajax=mdhl_wishlist.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

function mdhl_wishlist_button( $product_id, $class = 'icon-btn wl-btn' ) {
	printf(
		'<button type="button" class="%1$s" data-wishlist="%2$d" aria-pressed="false" aria-label="%3$s">%4$s</button>',
		esc_attr( $class ),
		(int) $product_id,
		esc_attr__( 'Add to wishlist', 'mdhl' ),
		mdhl_get_icon( 'heart', 20 ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	);
}

/**
 * Heart on the product page, after the purchase buttons.
 */
add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		if ( $product ) {
			echo '<div class="single-secondary">';
			printf(
				'<button type="button" class="link-btn wl-btn" data-wishlist="%1$d" aria-pressed="false">%2$s<span data-wl-label>%3$s</span></button>',
				(int) $product->get_id(),
				mdhl_get_icon( 'heart', 18 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				esc_html__( 'Add to wishlist', 'mdhl' )
			);
			echo '</div>';
		}
	},
	36
);

add_shortcode(
	'mdhl_wishlist',
	function () {
		return '<div class="wishlist-page" data-wishlist-page><p class="drawer-loading">' . esc_html__( 'Loading…', 'mdhl' ) . '</p></div>';
	}
);

/**
 * Render product cards for the IDs the browser sends.
 */
add_action(
	'wc_ajax_mdhl_wishlist',
	function () {
		nocache_headers();
		$raw = sanitize_text_field( wp_unslash( $_GET['ids'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$ids = array_slice( array_filter( array_map( 'absint', explode( '.', $raw ) ) ), 0, 60 );
		if ( ! $ids ) {
			wp_send_json_success( array( 'html' => '' ) );
		}
		$products = wc_get_products(
			array(
				'include' => $ids,
				'status'  => 'publish',
				'limit'   => 60,
				'orderby' => 'post__in',
			)
		);
		ob_start();
		woocommerce_product_loop_start();
		foreach ( $products as $product ) {
			if ( ! $product->is_visible() ) {
				continue;
			}
			$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			$GLOBALS['post']    = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			setup_postdata( $GLOBALS['post'] );
			wc_get_template_part( 'content', 'product' );
		}
		woocommerce_product_loop_end();
		wp_reset_postdata();
		wp_send_json_success(
			array(
				'html'  => ob_get_clean(),
				'valid' => array_map( fn( $p ) => $p->get_id(), $products ),
			)
		);
	}
);
