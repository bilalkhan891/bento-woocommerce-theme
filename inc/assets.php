<?php
/**
 * Front-end CSS/JS and removal of unused core/WooCommerce assets.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

function mdhl_asset_version( $rel ) {
	$path = MDHL_DIR . $rel;
	return file_exists( $path ) ? MDHL_VERSION . '.' . filemtime( $path ) : MDHL_VERSION;
}

function mdhl_assets() {
	// Design system C "Bento Studio" (docs/context/design-system-bento.md): font → tokens → base theme → bento layer.
	wp_enqueue_style( 'mdhl-fonts', MDHL_URI . '/assets/css/fonts.css', array(), mdhl_asset_version( '/assets/css/fonts.css' ) );
	wp_enqueue_style( 'mdhl-tokens', MDHL_URI . '/assets/css/tokens-bento.css', array( 'mdhl-fonts' ), mdhl_asset_version( '/assets/css/tokens-bento.css' ) );
	wp_enqueue_style( 'mdhl', MDHL_URI . '/assets/css/main.css', array( 'mdhl-tokens' ), mdhl_asset_version( '/assets/css/main.css' ) );
	wp_enqueue_style( 'mdhl-bento', MDHL_URI . '/assets/css/bento.css', array( 'mdhl' ), mdhl_asset_version( '/assets/css/bento.css' ) );

	wp_enqueue_script(
		'mdhl',
		MDHL_URI . '/assets/js/main.js',
		array(),
		mdhl_asset_version( '/assets/js/main.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	$data = array(
		'ajax'     => mdhl_is_wc() ? WC_AJAX::get_endpoint( '%%endpoint%%' ) : '',
		'cartUrl'  => mdhl_is_wc() ? wc_get_cart_url() : '',
		'checkout' => mdhl_is_wc() ? wc_get_checkout_url() : '',
		'redirect' => mdhl_is_wc() ? get_option( 'woocommerce_cart_redirect_after_add', 'no' ) : 'no',
		'wishlist' => mdhl_wishlist_url(),
		'i18n'     => array(
			'added'     => __( 'Added to cart', 'mdhl' ),
			'error'     => __( 'Sorry, that could not be added. Please try again.', 'mdhl' ),
			'wlAdd'     => __( 'Add to wishlist', 'mdhl' ),
			'wlRemove'  => __( 'Remove from wishlist', 'mdhl' ),
			'wlEmpty'   => __( 'Your wishlist is empty.', 'mdhl' ),
			'loading'   => __( 'Loading…', 'mdhl' ),
			'noResults' => __( 'No products found.', 'mdhl' ),
			'chooseOptions' => __( 'Please choose the product options first.', 'mdhl' ),
			/* translators: %d: max number of photos */
			'maxPhotos' => __( 'Please choose up to %d photos.', 'mdhl' ),
			'price'     => __( 'Price:', 'mdhl' ),
			'qty'       => __( 'Quantity:', 'mdhl' ),
		),
	);
	wp_add_inline_script( 'mdhl', 'window.MDHL=' . wp_json_encode( $data ) . ';', 'before' );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) && ! is_singular( 'product' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'mdhl_assets', 20 );

/**
 * Remove head clutter and emoji.
 */
function mdhl_clean_head() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
}
add_action( 'init', 'mdhl_clean_head' );

/**
 * WooCommerce scripts the theme replaces with its own code.
 * Cart/checkout keep all their WooCommerce scripts.
 */
function mdhl_trim_wc_assets() {
	if ( ! mdhl_is_wc() ) {
		return;
	}
	// The theme does its own cart count, AJAX add to cart and drawers.
	wp_dequeue_script( 'wc-cart-fragments' );
	wp_dequeue_script( 'wc-add-to-cart' );
	wp_dequeue_style( 'woocommerce-smallscreen' );

	if ( ! is_woocommerce() && ! is_cart() && ! is_checkout() && ! is_account_page() ) {
		wp_dequeue_style( 'wc-blocks-style' );
	}
}
add_action( 'wp_enqueue_scripts', 'mdhl_trim_wc_assets', 99 );

/**
 * First page of a session: flag <html> before first paint so the logo intro plays without a flash.
 */
add_action(
	'wp_head',
	function () {
		echo "<script>try{if(!sessionStorage.getItem('mdhl_intro')&&!matchMedia('(prefers-reduced-motion: reduce)').matches){document.documentElement.classList.add('mdhl-intro');sessionStorage.setItem('mdhl_intro','1')}}catch(e){}</script>\n";
	},
	1
);

/**
 * Preload the self-hosted Geist font so text doesn't reflow after first paint.
 */
add_action(
	'wp_head',
	function () {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( MDHL_URI . '/assets/fonts/geist-latin-var.woff2' ) );
	},
	2
);
