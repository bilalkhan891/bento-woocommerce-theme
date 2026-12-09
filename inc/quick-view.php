<?php
/**
 * Quick view: the eye button on a card opens a dialog with the product's key details and buttons.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

function mdhl_quick_view_button( $product_id ) {
	printf(
		'<button type="button" class="icon-btn qv-btn" data-quick-view="%1$d" aria-label="%2$s">%3$s</button>',
		(int) $product_id,
		esc_attr__( 'Quick view', 'mdhl' ),
		mdhl_get_icon( 'eye', 20 ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	);
}

add_action(
	'wc_ajax_mdhl_quick_view',
	function () {
		$product = wc_get_product( absint( $_GET['id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $product || 'publish' !== $product->get_status() || ! $product->is_visible() ) {
			wp_send_json_error( array( 'message' => __( 'That product could not be found.', 'mdhl' ) ), 404 );
		}
		$id     = $product->get_id();
		$simple = $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock();
		ob_start();
		?>
		<div class="qv">
			<div class="qv-media">
				<?php echo wp_kses_post( $product->get_image( 'woocommerce_single', array( 'loading' => 'eager' ) ) ); ?>
				<?php echo mdhl_card_badges( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			</div>
			<div class="qv-info">
				<h2 class="qv-title"><?php echo esc_html( $product->get_name() ); ?></h2>
				<?php if ( $product->get_average_rating() > 0 ) : ?>
					<?php echo wp_kses_post( wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() ) ); ?>
				<?php endif; ?>
				<p class="price"><?php echo wp_kses_post( $product->get_price_html() ); ?></p>
				<div class="qv-desc"><?php echo wp_kses_post( wpautop( wp_trim_words( $product->get_short_description() ?: $product->get_description(), 40 ) ) ); ?></div>
				<?php echo wp_kses_post( wc_get_stock_html( $product ) ); ?>
				<?php if ( $simple ) : ?>
					<form class="cart qv-form" method="post" action="<?php echo esc_url( $product->get_permalink() ); ?>" data-ajax-cart>
						<?php
						woocommerce_quantity_input(
							array(
								'min_value'   => $product->get_min_purchase_quantity(),
								'max_value'   => $product->get_max_purchase_quantity(),
								'input_value' => $product->get_min_purchase_quantity(),
							),
							$product
						);
						?>
						<button type="submit" name="add-to-cart" value="<?php echo (int) $id; ?>" class="button btn-cart"><?php esc_html_e( 'Add to cart', 'mdhl' ); ?></button>
						<button type="submit" name="mdhl-buy-now" value="<?php echo (int) $id; ?>" class="button btn-buy"><?php esc_html_e( 'Buy now', 'mdhl' ); ?></button>
					</form>
				<?php endif; ?>
				<a class="qv-more" href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $simple ? __( 'View full details', 'mdhl' ) : __( 'Choose options on the product page', 'mdhl' ) ); ?> <?php mdhl_icon( 'arrow', 16 ); ?></a>
			</div>
		</div>
		<?php
		wp_send_json_success( array( 'html' => ob_get_clean() ) );
	}
);

add_action(
	'wp_footer',
	function () {
		echo '<dialog class="modal" id="quick-view" aria-label="' . esc_attr__( 'Quick view', 'mdhl' ) . '">';
		echo '<button type="button" class="icon-btn modal-close" data-close aria-label="' . esc_attr__( 'Close', 'mdhl' ) . '">' . mdhl_get_icon( 'close' ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<div data-qv-body></div></dialog>';
	},
	8
);
