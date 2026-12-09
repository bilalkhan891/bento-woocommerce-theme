<?php
/**
 * Product card used in every product grid (shop, categories, home rails, related, wishlist).
 *
 * Overrides woocommerce/templates/content-product.php.
 *
 * @package MDHL
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}
$mdhl_link = $product->get_permalink();
?>
<li <?php wc_product_class( 'card', $product ); ?>>
	<div class="card-media">
		<a class="card-img" href="<?php echo esc_url( $mdhl_link ); ?>" tabindex="-1" aria-hidden="true">
			<?php echo $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'card-img-main' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup. ?>
			<?php echo mdhl_card_hover_image( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core image markup. ?>
		</a>
		<?php echo mdhl_card_badges( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
		<div class="card-actions">
			<?php mdhl_wishlist_button( $product->get_id() ); ?>
			<?php mdhl_quick_view_button( $product->get_id() ); ?>
		</div>
	</div>
	<div class="card-body">
		<h2 class="woocommerce-loop-product__title card-title"><a href="<?php echo esc_url( $mdhl_link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h2>
		<?php if ( $product->get_rating_count() > 0 ) : ?>
			<div class="card-rating"><?php echo wc_get_rating_html( $product->get_average_rating() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span>(<?php echo (int) $product->get_rating_count(); ?>)</span></div>
		<?php endif; ?>
		<span class="price"><?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce price markup. ?></span>
		<div class="card-buttons"><?php mdhl_card_buttons( $product ); ?></div>
	</div>
</li>
