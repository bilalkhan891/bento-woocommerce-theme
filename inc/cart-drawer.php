<?php
/**
 * AJAX add to cart and the slide-in cart drawer.
 *
 * Endpoints (WooCommerce AJAX, ?wc-ajax=…):
 *   mdhl_add_to_cart  POST product_id|add-to-cart, quantity, variation_id, attribute_*
 *   mdhl_cart         GET  drawer HTML + count + nonce for cart updates
 *   mdhl_cart_set     POST key, qty, nonce   (qty 0 removes the line)
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

function mdhl_cart_drawer_html() {
	ob_start();
	$cart = WC()->cart;
	if ( ! $cart || $cart->is_empty() ) {
		echo '<div class="drawer-empty">' . mdhl_get_icon( 'bag', 40 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p>' . esc_html__( 'Your cart is empty.', 'mdhl' ) . '</p>';
		echo '<a class="button" href="' . esc_url( mdhl_shop_url() ) . '">' . esc_html__( 'Start shopping', 'mdhl' ) . '</a></div>';
		return ob_get_clean();
	}
	echo '<ul class="mini-cart">';
	foreach ( $cart->get_cart() as $key => $item ) {
		$product = $item['data'];
		if ( ! $product || ! $product->exists() || $item['quantity'] < 1 ) {
			continue;
		}
		$link = $product->is_visible() ? $product->get_permalink( $item ) : '';
		$max  = $product->get_max_purchase_quantity();
		?>
		<li class="mini-cart-item" data-key="<?php echo esc_attr( $key ); ?>">
			<a class="mini-cart-thumb" href="<?php echo esc_url( $link ); ?>" tabindex="-1"><?php echo wp_kses_post( $product->get_image( 'woocommerce_gallery_thumbnail' ) ); ?></a>
			<div class="mini-cart-info">
				<a class="mini-cart-name" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
				<?php echo wp_kses_post( wc_get_formatted_cart_item_data( $item ) ); ?>
				<span class="mini-cart-price"><?php echo wp_kses_post( $cart->get_product_subtotal( $product, $item['quantity'] ) ); ?></span>
				<div class="mini-cart-qty">
					<button type="button" class="qty-btn" data-cart-qty="<?php echo (int) $item['quantity'] - 1; ?>" aria-label="<?php esc_attr_e( 'Decrease quantity', 'mdhl' ); ?>"><?php mdhl_icon( 'minus', 14 ); ?></button>
					<span aria-label="<?php esc_attr_e( 'Quantity', 'mdhl' ); ?>"><?php echo (int) $item['quantity']; ?></span>
					<button type="button" class="qty-btn" data-cart-qty="<?php echo (int) $item['quantity'] + 1; ?>" aria-label="<?php esc_attr_e( 'Increase quantity', 'mdhl' ); ?>"<?php disabled( $max > 0 && $item['quantity'] >= $max ); ?>><?php mdhl_icon( 'plus', 14 ); ?></button>
					<button type="button" class="link-btn" data-cart-qty="0"><?php mdhl_icon( 'trash', 16 ); ?><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'mdhl' ); ?></span></button>
				</div>
			</div>
		</li>
		<?php
	}
	echo '</ul>';
	?>
	<div class="drawer-foot">
		<p class="mini-cart-total"><span><?php esc_html_e( 'Subtotal', 'mdhl' ); ?></span><strong><?php echo wp_kses_post( $cart->get_cart_subtotal() ); ?></strong></p>
		<p class="mini-cart-note"><?php esc_html_e( 'Delivery charges are calculated at checkout.', 'mdhl' ); ?></p>
		<a class="button btn-buy btn-block" href="<?php echo esc_url( wc_get_checkout_url() ); ?>"><?php esc_html_e( 'Checkout', 'mdhl' ); ?></a>
		<a class="button btn-ghost btn-block" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View cart', 'mdhl' ); ?></a>
	</div>
	<?php
	return ob_get_clean();
}

function mdhl_cart_payload( $extra = array() ) {
	WC()->cart->calculate_totals();
	return array_merge(
		array(
			'count' => mdhl_cart_count(),
			'html'  => mdhl_cart_drawer_html(),
			'nonce' => wp_create_nonce( 'mdhl-cart' ),
		),
		$extra
	);
}

add_action(
	'wc_ajax_mdhl_cart',
	function () {
		nocache_headers();
		wp_send_json_success( mdhl_cart_payload() );
	}
);

add_action(
	'wc_ajax_mdhl_add_to_cart',
	function () {
		nocache_headers();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- same contract as WooCommerce's own add-to-cart.
		$product_id   = absint( $_POST['product_id'] ?? ( $_POST['add-to-cart'] ?? 0 ) );
		$quantity     = empty( $_POST['quantity'] ) ? 1 : wc_stock_amount( wp_unslash( $_POST['quantity'] ) );
		$variation_id = absint( $_POST['variation_id'] ?? 0 );
		$variation    = array();
		foreach ( $_POST as $key => $value ) {
			if ( is_string( $key ) && 0 === strpos( $key, 'attribute_' ) && is_scalar( $value ) ) {
				$variation[ sanitize_title( wp_unslash( $key ) ) ] = wc_clean( wp_unslash( $value ) );
			}
		}
		// phpcs:enable

		$product = $product_id ? wc_get_product( $product_id ) : null;
		if ( ! $product || $quantity < 1 ) {
			wp_send_json_error( array( 'message' => __( 'That product could not be found.', 'mdhl' ) ) );
		}
		// A variation's own ID sent as product_id: use its parent.
		if ( $product->is_type( 'variation' ) ) {
			$variation_id = $product->get_id();
			$product_id   = $product->get_parent_id();
			$variation    = $variation ?: $product->get_variation_attributes();
		}

		$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variation );
		if ( $passed && false !== WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation ) ) {
			do_action( 'woocommerce_ajax_added_to_cart', $product_id );
			wc_clear_notices();
			wp_send_json_success( mdhl_cart_payload( array( 'message' => __( 'Added to cart', 'mdhl' ) ) ) );
		}

		$errors = wc_get_notices( 'error' );
		wc_clear_notices();
		$message = $errors ? wp_strip_all_tags( is_array( $errors[0] ) ? $errors[0]['notice'] : $errors[0] ) : __( 'Sorry, that could not be added. Please try again.', 'mdhl' );
		wp_send_json_error(
			array(
				'message' => $message,
				'url'     => get_permalink( $product_id ),
			)
		);
	}
);

add_action(
	'wc_ajax_mdhl_cart_set',
	function () {
		nocache_headers();
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'mdhl-cart' ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session expired. Please refresh the page.', 'mdhl' ) ), 403 );
		}
		$key = sanitize_text_field( wp_unslash( $_POST['key'] ?? '' ) );
		$qty = max( 0, (int) ( $_POST['qty'] ?? 0 ) );
		$cart = WC()->cart;
		if ( ! $key || ! $cart->get_cart_item( $key ) ) {
			wp_send_json_error( array( 'message' => __( 'That item is no longer in your cart.', 'mdhl' ) ) );
		}
		if ( 0 === $qty ) {
			$cart->remove_cart_item( $key );
		} else {
			$item    = $cart->get_cart_item( $key );
			$product = $item['data'];
			$max     = $product->get_max_purchase_quantity();
			if ( $max > 0 && $qty > $max ) {
				$qty = $max;
			}
			$cart->set_quantity( $key, $qty, true );
		}
		wp_send_json_success( mdhl_cart_payload() );
	}
);

/**
 * Drawer shell, filled by main.js.
 */
add_action(
	'wp_footer',
	function () {
		if ( is_cart() || is_checkout() ) {
			return;
		}
		echo '<dialog class="drawer drawer-right" id="cart-drawer" aria-labelledby="cart-drawer-title">';
		mdhl_dialog_head( __( 'Your cart', 'mdhl' ), 'cart-drawer-title' );
		echo '<div class="drawer-body" data-cart-body><p class="drawer-loading">' . esc_html__( 'Loading…', 'mdhl' ) . '</p></div>';
		echo '</dialog>';
	},
	7
);
