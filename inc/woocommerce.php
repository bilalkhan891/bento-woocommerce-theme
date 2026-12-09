<?php
/**
 * WooCommerce layout: grid, sorting, product cards, archive toolbar, single-product extras.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Grid and sorting ---------- */

add_filter( 'loop_shop_per_page', fn() => 24 );
add_filter( 'loop_shop_columns', fn() => 4 );
add_filter(
	'woocommerce_output_related_products_args',
	function ( $args ) {
		$args['posts_per_page'] = 4;
		$args['columns']        = 4;
		return $args;
	}
);
add_filter( 'woocommerce_upsell_display_args', fn( $args ) => array_merge( $args, array( 'posts_per_page' => 4, 'columns' => 4 ) ) );

add_filter(
	'woocommerce_catalog_orderby',
	function () {
		return array(
			'menu_order' => __( 'Recommended', 'mdhl' ),
			'popularity' => __( 'Best selling', 'mdhl' ),
			'date'       => __( 'Newest', 'mdhl' ),
			'rating'     => __( 'Top rated', 'mdhl' ),
			'price'      => __( 'Price: low to high', 'mdhl' ),
			'price-desc' => __( 'Price: high to low', 'mdhl' ),
		);
	}
);

/* ---------- Badges ---------- */

/**
 * Sale badge shows the discount percentage ("-15%"), or "Sale" for ranges we can't express as one number.
 */
function mdhl_sale_percent( $product ) {
	if ( $product->is_type( 'variable' ) ) {
		$max    = 0;
		$prices = $product->get_variation_prices();
		foreach ( $prices['regular_price'] as $id => $regular ) {
			$sale = $prices['sale_price'][ $id ];
			if ( $regular > 0 && $sale < $regular ) {
				$max = max( $max, round( ( $regular - $sale ) / $regular * 100 ) );
			}
		}
		return (int) $max;
	}
	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	return ( $regular > 0 && $sale > 0 && $sale < $regular ) ? (int) round( ( $regular - $sale ) / $regular * 100 ) : 0;
}

function mdhl_card_badges( $product ) {
	$badges = '';
	if ( ! $product->is_in_stock() ) {
		$badges .= '<span class="badge badge-soldout">' . esc_html__( 'Sold out', 'mdhl' ) . '</span>';
	} elseif ( $product->is_on_sale() ) {
		$pct     = mdhl_sale_percent( $product );
		$badges .= '<span class="badge badge-sale">' . ( $pct ? esc_html( sprintf( '-%d%%', $pct ) ) : esc_html__( 'Sale', 'mdhl' ) ) . '</span>';
	}
	$created = $product->get_date_created();
	if ( $created && ( time() - $created->getTimestamp() ) < 30 * DAY_IN_SECONDS ) {
		$badges .= '<span class="badge badge-new">' . esc_html__( 'New', 'mdhl' ) . '</span>';
	}
	return $badges ? '<div class="card-badges">' . $badges . '</div>' : '';
}

add_filter(
	'woocommerce_sale_flash',
	function ( $html, $post, $product ) {
		$pct = mdhl_sale_percent( $product );
		return '<span class="onsale badge badge-sale">' . ( $pct ? esc_html( sprintf( '-%d%%', $pct ) ) : esc_html__( 'Sale', 'mdhl' ) ) . '</span>';
	},
	10,
	3
);

/* ---------- Product card buttons ---------- */

/**
 * Simple, in-stock, purchasable products get Add to cart + Buy now. Others link to the product page.
 */
function mdhl_card_buttons( $product ) {
	$id = $product->get_id();
	if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
		printf(
			'<a href="%1$s" rel="nofollow" class="button btn-cart" data-add-to-cart="%2$d" aria-label="%3$s">%4$s<span>%5$s</span></a>',
			esc_url( $product->add_to_cart_url() ),
			(int) $id,
			/* translators: %s: product name */
			esc_attr( sprintf( __( 'Add “%s” to your cart', 'mdhl' ), $product->get_name() ) ),
			mdhl_get_icon( 'bag', 18 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html__( 'Add to cart', 'mdhl' )
		);
		printf(
			'<a href="%1$s" rel="nofollow" class="button btn-buy">%2$s</a>',
			esc_url( mdhl_buy_now_url( $id ) ),
			esc_html__( 'Buy now', 'mdhl' )
		);
		return;
	}
	printf(
		'<a href="%1$s" class="button btn-cart btn-options">%2$s</a>',
		esc_url( $product->get_permalink() ),
		esc_html( $product->is_in_stock() && $product->is_type( 'variable' ) ? __( 'Select options', 'mdhl' ) : __( 'View product', 'mdhl' ) )
	);
}

/**
 * Second gallery image, shown when hovering a card on desktop.
 */
function mdhl_card_hover_image( $product ) {
	$gallery = $product->get_gallery_image_ids();
	if ( empty( $gallery ) ) {
		return '';
	}
	return wp_get_attachment_image(
		$gallery[0],
		'woocommerce_thumbnail',
		false,
		array(
			'class'   => 'card-img-hover',
			'alt'     => '',
			'loading' => 'lazy',
		)
	);
}

/* ---------- Archive: toolbar, chips, description below grid ---------- */

remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
remove_action( 'woocommerce_archive_description', 'woocommerce_product_archive_description', 10 );
add_action( 'woocommerce_after_shop_loop', 'woocommerce_taxonomy_archive_description', 30 );
add_action( 'woocommerce_after_shop_loop', 'woocommerce_product_archive_description', 30 );

/**
 * Sub-category chips under the archive title.
 */
function mdhl_category_chips() {
	$parent = is_product_category() ? get_queried_object_id() : 0;
	if ( ! is_shop() && ! is_product_category() ) {
		return;
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $parent,
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}
	echo '<nav class="chips" aria-label="' . esc_attr__( 'Categories', 'mdhl' ) . '">';
	foreach ( $terms as $term ) {
		printf( '<a class="chip" href="%s">%s</a>', esc_url( get_term_link( $term ) ), esc_html( $term->name ) );
	}
	echo '</nav>';
}
add_action( 'woocommerce_archive_description', 'mdhl_category_chips', 20 );

/**
 * Toolbar: Filter button, result count, sort select, active-filter chips.
 */
function mdhl_shop_toolbar() {
	if ( ! wc_get_loop_prop( 'is_paginated' ) || ! woocommerce_products_will_display() ) {
		return;
	}
	$total = (int) wc_get_loop_prop( 'total' );
	echo '<div class="shop-toolbar">';
	printf(
		'<button type="button" class="button btn-ghost" data-open="filter-drawer" aria-haspopup="dialog">%s<span>%s</span>%s</button>',
		mdhl_get_icon( 'filter', 18 ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_html__( 'Filter', 'mdhl' ),
		mdhl_active_filter_count() ? '<span class="pill">' . (int) mdhl_active_filter_count() . '</span>' : ''
	);
	/* translators: %d: number of products */
	echo '<p class="result-count">' . esc_html( sprintf( _n( '%d product', '%d products', $total, 'mdhl' ), $total ) ) . '</p>';
	woocommerce_catalog_ordering();
	echo '</div>';
	mdhl_active_filter_chips();
}
add_action( 'woocommerce_before_shop_loop', 'mdhl_shop_toolbar', 20 );

/* ---------- Single product ---------- */

/**
 * Quantity − / + buttons around every quantity input (product page, cart).
 */
add_action(
	'woocommerce_before_quantity_input_field',
	function () {
		echo '<button type="button" class="qty-btn" data-qty="-1" aria-label="' . esc_attr__( 'Decrease quantity', 'mdhl' ) . '">' . mdhl_get_icon( 'minus', 16 ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
);
add_action(
	'woocommerce_after_quantity_input_field',
	function () {
		echo '<button type="button" class="qty-btn" data-qty="1" aria-label="' . esc_attr__( 'Increase quantity', 'mdhl' ) . '">' . mdhl_get_icon( 'plus', 16 ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
);

/**
 * Promises box under the purchase area.
 */
add_action(
	'woocommerce_single_product_summary',
	function () {
		mdhl_promises( 'promises promises-box', true );
	},
	45
);

/**
 * Sticky add-to-cart bar on phones, shown once the main purchase button scrolls away.
 */
function mdhl_sticky_atc() {
	if ( ! is_product() ) {
		return;
	}
	$product = wc_get_product( get_queried_object_id() );
	if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return;
	}
	?>
	<div class="sticky-atc" data-sticky-atc hidden>
		<div class="sticky-atc-info">
			<?php echo wp_kses_post( $product->get_image( 'woocommerce_gallery_thumbnail', array( 'loading' => 'lazy' ) ) ); ?>
			<div><p class="sticky-atc-name"><?php echo esc_html( $product->get_name() ); ?></p><p class="price"><?php echo wp_kses_post( $product->get_price_html() ); ?></p></div>
		</div>
		<button type="button" class="button btn-cart" data-sticky-submit><?php echo esc_html( $product->is_type( 'simple' ) ? __( 'Add to cart', 'mdhl' ) : __( 'Choose options', 'mdhl' ) ); ?></button>
	</div>
	<?php
}
add_action( 'wp_footer', 'mdhl_sticky_atc', 5 );

/* ---------- Misc ---------- */

// The theme lays out pages itself; no WooCommerce sidebar.
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

add_filter(
	'woocommerce_breadcrumb_defaults',
	function ( $args ) {
		$args['delimiter']   = '<span class="sep" aria-hidden="true">/</span>';
		$args['wrap_before'] = '<nav class="woocommerce-breadcrumb breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'mdhl' ) . '">';
		return $args;
	}
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) {
			$classes[] = 'mdhl-archive';
		}
		return $classes;
	}
);

/* ---------- Product page layout A (classic split) ---------- */

// Stock + SKU line right under the title.
add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		if ( ! $product ) {
			return;
		}
		$in  = $product->is_in_stock();
		$sku = $product->get_sku();
		printf(
			'<p class="stock-line %1$s"><span class="dot" aria-hidden="true"></span>%2$s%3$s</p>',
			$in ? 'in' : 'out',
			esc_html( $in ? __( 'In stock', 'mdhl' ) : __( 'Out of stock', 'mdhl' ) ),
			$sku ? ' <span class="sku">· ' . esc_html__( 'SKU', 'mdhl' ) . ' ' . esc_html( $sku ) . '</span>' : ''
		);
	},
	6
);

// "Save X%" next to the price, only for real sale prices.
add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		if ( $product && $product->is_on_sale() ) {
			$pct = mdhl_sale_percent( $product );
			if ( $pct ) {
				/* translators: %d: discount percentage */
				echo '<p class="save-badge">' . esc_html( sprintf( __( 'Save %d%%', 'mdhl' ), $pct ) ) . '</p>';
			}
		}
	},
	11
);

// SKU and categories are shown elsewhere; drop the meta block.
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );

// "Delivery & returns" tab from the Customizer.
add_filter(
	'woocommerce_product_tabs',
	function ( $tabs ) {
		$text = mdhl_opt( 'delivery_returns' );
		if ( $text ) {
			$tabs['mdhl_delivery'] = array(
				'title'    => __( 'Delivery & returns', 'mdhl' ),
				'priority' => 40,
				'callback' => function () use ( $text ) {
					echo wp_kses_post( wpautop( esc_html( $text ) ) );
				},
			);
		}
		return $tabs;
	}
);
