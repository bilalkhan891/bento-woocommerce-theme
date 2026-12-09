<?php
/**
 * Small helpers used by templates.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

function mdhl_is_wc() {
	return class_exists( 'WooCommerce' );
}

function mdhl_shop_url() {
	return mdhl_is_wc() ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
}

function mdhl_cart_count() {
	return ( mdhl_is_wc() && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
}

function mdhl_wishlist_url() {
	$page = (int) get_option( 'mdhl_wishlist_page' );
	return $page ? get_permalink( $page ) : home_url( '/wishlist/' );
}

/**
 * Logo: a logo uploaded in the Customizer wins; otherwise the bundled MDHL SVG is inlined
 * (it uses currentColor, so it follows the brand/footer text colour); last resort is the site name.
 */
function mdhl_logo( $context = 'header' ) {
	if ( has_custom_logo() ) {
		$logo_id = (int) get_theme_mod( 'custom_logo' );
		echo wp_get_attachment_image(
			$logo_id,
			'medium',
			false,
			array(
				'class'    => 'site-logo-img',
				'alt'      => get_bloginfo( 'name' ),
				'loading'  => 'footer' === $context ? 'lazy' : 'eager',
				'decoding' => 'async',
			)
		);
		return;
	}
	static $svg = null;
	if ( null === $svg ) {
		$file = MDHL_DIR . '/assets/img/logo.svg';
		$svg  = file_exists( $file ) ? trim( (string) file_get_contents( $file ) ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	if ( $svg ) {
		// Wrapper + effect layers for the "charge & launch" logo animation (assets/css/main.css, assets/js/main.js).
		printf(
			'<span class="logo-wrap" style="--logo-mask:url(%1$s)">%2$s<span class="logo-glow" aria-hidden="true"></span><span class="logo-streaks" aria-hidden="true"></span><span class="logo-sheen" aria-hidden="true"></span></span>',
			esc_url( MDHL_URI . '/assets/img/logo.svg' ),
			$svg // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static theme file.
		);
		return;
	}
	echo '<span class="wordmark">' . esc_html( get_bloginfo( 'name' ) ?: 'MDHL' ) . '</span>';
}

/**
 * Social links from the Customizer.
 */
function mdhl_social_links() {
	$out = '';
	foreach ( array( 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube' ) as $key => $label ) {
		$url = mdhl_opt( $key );
		if ( $url ) {
			$out .= sprintf( '<a href="%s" target="_blank" rel="noopener" aria-label="%s">%s</a>', esc_url( $url ), esc_attr( $label ), mdhl_get_icon( $key, 20 ) );
		}
	}
	if ( $out ) {
		echo '<div class="social-links">' . $out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
	}
}

/**
 * The store promises (COD, delivery, returns…) as an icon list.
 */
function mdhl_promises( $class = 'promises', $with_sub = false ) {
	$icons = array( 1 => 'cash', 2 => 'truck', 3 => 'refresh', 4 => 'shield' );
	$items = '';
	foreach ( $icons as $n => $icon ) {
		$text = mdhl_opt( 'promise_' . $n );
		if ( $text ) {
			$sub    = $with_sub ? mdhl_opt( 'promise_' . $n . '_sub' ) : '';
			$items .= '<li>' . mdhl_get_icon( $icon, 22 ) . '<span><strong>' . esc_html( $text ) . '</strong>' . ( $sub ? '<small>' . esc_html( $sub ) . '</small>' : '' ) . '</span></li>';
		}
	}
	if ( $items ) {
		echo '<ul class="' . esc_attr( $class ) . '">' . $items . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
	}
}

function mdhl_primary_menu_fallback() {
	echo '<ul class="menu">';
	echo '<li class="menu-item"><a href="' . esc_url( mdhl_shop_url() ) . '">' . esc_html__( 'Shop', 'mdhl' ) . '</a></li>';
	if ( mdhl_is_wc() ) {
		echo mdhl_collections_menu_item(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
	}
	echo '</ul>';
}

/**
 * "Collections" dropdown: every top-level product category with its sub-categories.
 * Empty categories are shown too (products may still be drafts); "Uncategorized" is not.
 */
function mdhl_collections_menu_item() {
	$all = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			'orderby'    => 'name',
		)
	);
	if ( is_wp_error( $all ) || ! $all ) {
		return '';
	}
	$children = array();
	foreach ( $all as $term ) {
		$children[ (int) $term->parent ][] = $term;
	}
	$current = is_product_category() ? get_queried_object_id() : 0;
	$item    = function ( $term, $class = '' ) use ( $current ) {
		$aria = $current === $term->term_id ? ' aria-current="page"' : '';
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( get_term_link( $term ) ) . '"' . $aria . '>' . esc_html( $term->name ) . '</a>';
	};
	$out = '';
	foreach ( $children[0] ?? array() as $parent ) {
		$out .= '<li class="menu-item collection-group">' . $item( $parent, 'collection-title' );
		if ( ! empty( $children[ $parent->term_id ] ) ) {
			$out .= '<ul class="sub-menu">';
			foreach ( $children[ $parent->term_id ] as $child ) {
				$out .= '<li class="menu-item">' . $item( $child ) . '</li>';
			}
			$out .= '</ul>';
		}
		$out .= '</li>';
	}
	$active = is_product_category() ? ' current-menu-ancestor' : '';
	return '<li class="menu-item menu-item-has-children menu-collections' . $active . '"><a href="' . esc_url( mdhl_shop_url() ) . '" aria-haspopup="true">'
		. esc_html__( 'Collections', 'mdhl' ) . mdhl_get_icon( 'chevron', 14 ) . '</a><ul class="sub-menu collections-panel">' . $out . '</ul></li>';
}

/**
 * Dialog header with title and close button (used by every drawer/sheet).
 */
function mdhl_dialog_head( $title, $id ) {
	printf(
		'<div class="dialog-head"><h2 id="%1$s">%2$s</h2><button type="button" class="icon-btn" data-close aria-label="%3$s">%4$s</button></div>',
		esc_attr( $id ),
		esc_html( $title ),
		esc_attr__( 'Close', 'mdhl' ),
		mdhl_get_icon( 'close' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	);
}

/**
 * Product statuses shown on the home page. Filterable so a server render check can include drafts:
 * add_filter( 'mdhl_home_product_status', fn() => array( 'publish', 'draft' ) );
 */
function mdhl_home_product_status() {
	return apply_filters( 'mdhl_home_product_status', 'publish' );
}

/**
 * Number of products with the given status(es), for the "More products" card.
 */
function mdhl_home_product_count( $status = 'publish' ) {
	$counts = wp_count_posts( 'product' );
	$total  = 0;
	foreach ( (array) $status as $s ) {
		$total += isset( $counts->$s ) ? (int) $counts->$s : 0;
	}
	return $total;
}

/**
 * Image for a category tile: the category's own thumbnail, else the photo of its newest product
 * (published first, then drafts while the catalogue is being prepared). Returns an attachment ID or 0.
 */
function mdhl_category_image_id( $term ) {
	$thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $thumb ) {
		return $thumb;
	}
	foreach ( array( 'publish', array( 'publish', 'draft' ) ) as $status ) {
		$ids = wc_get_products(
			array(
				'status'   => $status,
				'category' => array( $term->slug ),
				'limit'    => 5,
				'orderby'  => 'date',
				'order'    => 'DESC',
				'return'   => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			$img = (int) get_post_thumbnail_id( $id );
			if ( $img ) {
				return $img;
			}
		}
	}
	return 0;
}
