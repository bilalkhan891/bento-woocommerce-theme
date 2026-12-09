<?php
/**
 * Phone-only bottom bar: Home, Shop, (Filter on product listings | Search), Wishlist, Cart.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

if ( ! mdhl_is_wc() || is_checkout() ) {
	return;
}
$mdhl_listing = is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) );
?>
<nav class="mobile-bar" aria-label="<?php esc_attr_e( 'Quick links', 'mdhl' ); ?>">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>><?php mdhl_icon( 'home' ); ?><span><?php esc_html_e( 'Home', 'mdhl' ); ?></span></a>
	<a href="<?php echo esc_url( mdhl_shop_url() ); ?>"<?php echo is_shop() ? ' aria-current="page"' : ''; ?>><?php mdhl_icon( 'grid' ); ?><span><?php esc_html_e( 'Shop', 'mdhl' ); ?></span></a>
	<?php if ( $mdhl_listing ) : ?>
		<button type="button" data-open="filter-drawer" aria-haspopup="dialog"><?php mdhl_icon( 'filter' ); ?><span><?php esc_html_e( 'Filter', 'mdhl' ); ?></span></button>
	<?php else : ?>
		<button type="button" data-open="search-dialog" aria-haspopup="dialog"><?php mdhl_icon( 'search' ); ?><span><?php esc_html_e( 'Search', 'mdhl' ); ?></span></button>
	<?php endif; ?>
	<a href="<?php echo esc_url( mdhl_wishlist_url() ); ?>"><span class="bar-icon"><?php mdhl_icon( 'heart' ); ?><span class="count-badge" data-wl-count hidden>0</span></span><span><?php esc_html_e( 'Wishlist', 'mdhl' ); ?></span></a>
	<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-open="cart-drawer"<?php echo is_cart() ? ' aria-current="page"' : ''; ?>><span class="bar-icon"><?php mdhl_icon( 'bag' ); ?><span class="count-badge" data-cart-count<?php echo mdhl_cart_count() ? '' : ' hidden'; ?>><?php echo (int) mdhl_cart_count(); ?></span></span><span><?php esc_html_e( 'Cart', 'mdhl' ); ?></span></a>
</nav>
