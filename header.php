<?php
/**
 * Site header: announcement bar, logo, primary navigation, search/account/wishlist/cart.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;
$mdhl_announce = mdhl_opt( 'announcement' );
$mdhl_announce_link = mdhl_opt( 'announcement_link' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'mdhl' ); ?></a>

<?php if ( $mdhl_announce ) : ?>
<div class="announcement">
	<div class="container">
		<?php if ( $mdhl_announce_link ) : ?>
			<a href="<?php echo esc_url( $mdhl_announce_link ); ?>"><?php echo esc_html( $mdhl_announce ); ?></a>
		<?php else : ?>
			<p><?php echo esc_html( $mdhl_announce ); ?></p>
		<?php endif; ?>
	</div>
</div>
<?php endif; ?>

<header class="site-header" data-header>
	<div class="header-inner">
		<a class="site-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"><?php mdhl_logo(); ?></a>

		<nav class="primary-nav" aria-label="<?php esc_attr_e( 'Primary', 'mdhl' ); ?>">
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
		</nav>

		<button type="button" class="search-pill" data-open="search-dialog" aria-haspopup="dialog">
			<span><?php esc_html_e( 'Search MDHL products…', 'mdhl' ); ?></span>
			<span class="search-pill-btn" aria-hidden="true"><?php mdhl_icon( 'search', 18 ); ?></span>
		</button>

		<div class="header-tools">
			<button type="button" class="round-btn tool-search" data-open="search-dialog" aria-haspopup="dialog" aria-label="<?php esc_attr_e( 'Search', 'mdhl' ); ?>"><?php mdhl_icon( 'search', 20 ); ?></button>
			<?php if ( mdhl_is_wc() ) : ?>
				<a class="round-btn tool-desktop" href="<?php echo esc_url( mdhl_wishlist_url() ); ?>" aria-label="<?php esc_attr_e( 'Wishlist', 'mdhl' ); ?>"><?php mdhl_icon( 'heart', 20 ); ?><span class="tool-count" data-wl-count hidden>0</span></a>
				<a class="round-btn" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-open="cart-drawer" aria-label="<?php esc_attr_e( 'Cart', 'mdhl' ); ?>"><?php mdhl_icon( 'bag', 20 ); ?><span class="tool-count" data-cart-count<?php echo mdhl_cart_count() ? '' : ' hidden'; ?>><?php echo (int) mdhl_cart_count(); ?></span></a>
				<a class="account-pill tool-desktop" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><span><?php echo is_user_logged_in() ? esc_html__( 'My account', 'mdhl' ) : esc_html__( 'Sign in', 'mdhl' ); ?></span><span class="account-pill-icon" aria-hidden="true"><?php mdhl_icon( 'user', 18 ); ?></span></a>
			<?php endif; ?>
			<button type="button" class="round-btn menu-btn" data-open="menu-drawer" aria-haspopup="dialog" aria-label="<?php esc_attr_e( 'Menu', 'mdhl' ); ?>"><?php mdhl_icon( 'menu', 20 ); ?></button>
		</div>
	</div>
</header>

<div class="toast" role="status" aria-live="polite" data-toast hidden></div>

<main id="main" class="site-main">
