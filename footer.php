<?php
/**
 * Site footer, dialogs (menu, search) and the phone bottom bar.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;
?>
</main>

<?php if ( ! is_front_page() ) : ?>
<section class="footer-promises" aria-label="<?php esc_attr_e( 'Our promises', 'mdhl' ); ?>">
	<div class="container"><?php mdhl_promises(); ?></div>
</section>
<?php endif; ?>

<footer class="site-footer">
	<div class="container footer-grid">
		<div class="footer-about">
			<a class="site-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"><?php mdhl_logo( 'footer' ); ?></a>
			<p><?php echo esc_html( mdhl_opt( 'footer_about' ) ); ?></p>
			<?php mdhl_social_links(); ?>
		</div>

		<div class="footer-col">
			<h2><?php esc_html_e( 'Shop', 'mdhl' ); ?></h2>
			<nav aria-label="<?php esc_attr_e( 'Footer shop links', 'mdhl' ); ?>">
				<?php if ( has_nav_menu( 'footer_shop' ) ) : ?>
					<?php wp_nav_menu( array( 'theme_location' => 'footer_shop', 'container' => false, 'depth' => 1 ) ); ?>
				<?php else : ?>
					<ul class="menu">
						<li><a href="<?php echo esc_url( mdhl_shop_url() ); ?>"><?php esc_html_e( 'All products', 'mdhl' ); ?></a></li>
						<?php if ( mdhl_is_wc() ) : ?>
						<li><a href="<?php echo esc_url( add_query_arg( 'on_sale', 1, mdhl_shop_url() ) ); ?>"><?php esc_html_e( 'On sale', 'mdhl' ); ?></a></li>
						<li><a href="<?php echo esc_url( add_query_arg( 'orderby', 'date', mdhl_shop_url() ) ); ?>"><?php esc_html_e( 'New arrivals', 'mdhl' ); ?></a></li>
						<li><a href="<?php echo esc_url( mdhl_wishlist_url() ); ?>"><?php esc_html_e( 'Wishlist', 'mdhl' ); ?></a></li>
						<?php endif; ?>
					</ul>
				<?php endif; ?>
			</nav>
		</div>

		<div class="footer-col">
			<h2><?php esc_html_e( 'Help', 'mdhl' ); ?></h2>
			<nav aria-label="<?php esc_attr_e( 'Footer help links', 'mdhl' ); ?>">
				<?php if ( has_nav_menu( 'footer_help' ) ) : ?>
					<?php wp_nav_menu( array( 'theme_location' => 'footer_help', 'container' => false, 'depth' => 1 ) ); ?>
				<?php else : ?>
					<ul class="menu">
						<?php if ( mdhl_is_wc() ) : ?>
						<li><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'My account & orders', 'mdhl' ); ?></a></li>
						<li><a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Cart', 'mdhl' ); ?></a></li>
						<?php endif; ?>
						<?php if ( get_privacy_policy_url() ) : ?>
						<li><a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Privacy policy', 'mdhl' ); ?></a></li>
						<?php endif; ?>
					</ul>
				<?php endif; ?>
			</nav>
		</div>

		<?php ob_start(); ?>
				<?php if ( mdhl_is_wc() && mdhl_whatsapp_number() ) : ?>
					<li><?php mdhl_icon( 'whatsapp', 18 ); ?><a href="<?php echo esc_url( mdhl_whatsapp_url( '' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Chat on WhatsApp', 'mdhl' ); ?></a></li>
				<?php endif; ?>
				<?php if ( mdhl_opt( 'phone' ) ) : ?>
					<li><?php mdhl_icon( 'phone', 18 ); ?><a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', mdhl_opt( 'phone' ) ) ); ?>"><?php echo esc_html( mdhl_opt( 'phone' ) ); ?></a></li>
				<?php endif; ?>
				<?php if ( is_email( mdhl_opt( 'email' ) ) ) : ?>
					<li><?php mdhl_icon( 'mail', 18 ); ?><a href="mailto:<?php echo esc_attr( antispambot( mdhl_opt( 'email' ) ) ); ?>"><?php echo esc_html( antispambot( mdhl_opt( 'email' ) ) ); ?></a></li>
				<?php endif; ?>
				<?php if ( mdhl_opt( 'address' ) ) : ?>
					<li><?php mdhl_icon( 'pin', 18 ); ?><span><?php echo nl2br( esc_html( mdhl_opt( 'address' ) ) ); ?></span></li>
				<?php endif; ?>
				<?php if ( mdhl_opt( 'hours' ) ) : ?>
					<li><?php mdhl_icon( 'clock', 18 ); ?><span><?php echo esc_html( mdhl_opt( 'hours' ) ); ?></span></li>
				<?php endif; ?>
		<?php $mdhl_contact = trim( ob_get_clean() ); ?>
		<?php if ( $mdhl_contact ) : // Hidden until a phone, email, WhatsApp, address or hours is set in the Customizer. ?>
		<div class="footer-col footer-contact">
			<h2><?php esc_html_e( 'Contact', 'mdhl' ); ?></h2>
			<ul class="contact-list"><?php echo $mdhl_contact; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></ul>
		</div>
		<?php endif; ?>
	</div>

	<div class="container footer-bottom">
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></p>
		<?php if ( mdhl_opt( 'payment_text' ) ) : ?>
			<p class="payment-line"><?php echo esc_html( mdhl_opt( 'payment_text' ) ); ?></p>
		<?php endif; ?>
		<?php if ( mdhl_opt( 'credit' ) ) : ?>
			<p><?php echo esc_html( mdhl_opt( 'credit' ) ); ?></p>
		<?php endif; ?>
		<p class="site-credit"><?php esc_html_e( 'Designed and Developed by', 'mdhl' ); ?> <a href="https://bilalafridi.com/" target="_blank" rel="noopener">Bilal Afridi</a></p>
	</div>
</footer>

<dialog class="drawer drawer-left" id="menu-drawer" aria-labelledby="menu-drawer-title">
	<?php mdhl_dialog_head( __( 'Menu', 'mdhl' ), 'menu-drawer-title' ); ?>
	<nav class="drawer-body drawer-nav" aria-label="<?php esc_attr_e( 'Mobile', 'mdhl' ); ?>">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'depth'          => 2,
				'fallback_cb'    => 'mdhl_primary_menu_fallback',
			)
		);
		?>
		<?php if ( mdhl_is_wc() ) : ?>
		<ul class="menu drawer-account">
			<li><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php mdhl_icon( 'user', 18 ); ?> <?php esc_html_e( 'My account', 'mdhl' ); ?></a></li>
			<li><a href="<?php echo esc_url( mdhl_wishlist_url() ); ?>"><?php mdhl_icon( 'heart', 18 ); ?> <?php esc_html_e( 'Wishlist', 'mdhl' ); ?></a></li>
		</ul>
		<?php endif; ?>
	</nav>
</dialog>

<dialog class="modal modal-top" id="search-dialog" aria-label="<?php esc_attr_e( 'Search', 'mdhl' ); ?>">
	<button type="button" class="icon-btn modal-close" data-close aria-label="<?php esc_attr_e( 'Close', 'mdhl' ); ?>"><?php mdhl_icon( 'close' ); ?></button>
	<?php if ( function_exists( 'mdhl_search_form' ) ) : ?>
		<?php mdhl_search_form( 'search-dialog' ); ?>
	<?php else : ?>
		<?php get_search_form(); ?>
	<?php endif; ?>
</dialog>

<?php get_template_part( 'template-parts/mobile-bar' ); ?>
<?php wp_footer(); ?>
</body>
</html>
