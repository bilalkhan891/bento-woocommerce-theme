<?php
/**
 * Theme supports, menus, image sizes and first-run pages.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

function mdhl_setup() {
	load_theme_textdomain( 'mdhl', MDHL_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 120,
			'width'       => 360,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 1000,
			'product_grid'          => array(
				'default_columns' => 4,
				'min_columns'     => 2,
				'max_columns'     => 5,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus(
		array(
			'primary'     => __( 'Primary menu', 'mdhl' ),
			'footer_shop' => __( 'Footer: Shop links', 'mdhl' ),
			'footer_help' => __( 'Footer: Help links', 'mdhl' ),
		)
	);
}
add_action( 'after_setup_theme', 'mdhl_setup' );

function mdhl_content_width() {
	$GLOBALS['content_width'] = 1200;
}
add_action( 'after_setup_theme', 'mdhl_content_width', 0 );

/**
 * Create the Wishlist page once (it only holds a shortcode the theme fills in).
 */
function mdhl_create_pages() {
	$page_id = (int) get_option( 'mdhl_wishlist_page' );
	if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
		return;
	}
	$page_id = wp_insert_post(
		array(
			'post_title'   => __( 'Wishlist', 'mdhl' ),
			'post_name'    => 'wishlist',
			'post_content' => '[mdhl_wishlist]',
			'post_status'  => 'publish',
			'post_type'    => 'page',
		)
	);
	if ( $page_id && ! is_wp_error( $page_id ) ) {
		update_option( 'mdhl_wishlist_page', (int) $page_id );
	}
}
add_action( 'after_switch_theme', 'mdhl_create_pages' );
