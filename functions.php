<?php
/**
 * MDHL Store theme bootstrap.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

define( 'MDHL_VERSION', '0.2.4' );
define( 'MDHL_DIR', get_template_directory() );
define( 'MDHL_URI', get_template_directory_uri() );

foreach ( array( 'setup', 'options', 'icons', 'template-tags', 'assets' ) as $mdhl_file ) {
	require_once MDHL_DIR . '/inc/' . $mdhl_file . '.php';
}

if ( class_exists( 'WooCommerce' ) ) {
	foreach ( array( 'woocommerce', 'buy-now', 'whatsapp', 'cart-drawer', 'wishlist', 'quick-view', 'filters', 'search', 'reviews' ) as $mdhl_file ) {
		require_once MDHL_DIR . '/inc/' . $mdhl_file . '.php';
	}
}
