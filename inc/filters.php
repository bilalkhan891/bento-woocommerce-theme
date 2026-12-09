<?php
/**
 * Filter drawer for shop/category/search pages: categories, price, availability, sale, attributes.
 *
 * URL parameters (all GET):
 *   min_price, max_price          WooCommerce native
 *   filter_{attr}=a,b             WooCommerce native layered nav (query_type_{attr}=or)
 *   in_stock=1, on_sale=1         handled below
 * Checkbox arrays (mdhl_f_{attr}[]) are folded into filter_{attr} so the form also works without JS.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fold mdhl_f_{attr}[] checkboxes into WooCommerce's filter_{attr}=a,b before WC reads them.
 */
add_action(
	'init',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only catalogue filters.
		foreach ( array_keys( $_GET ) as $key ) {
			if ( ! is_string( $key ) || 0 !== strpos( $key, 'mdhl_f_' ) ) {
				continue;
			}
			$attr   = sanitize_title( substr( $key, 7 ) );
			$values = array_filter( array_map( 'sanitize_title', (array) wp_unslash( $_GET[ $key ] ) ) );
			unset( $_GET[ $key ] );
			if ( $attr && $values ) {
				$_GET[ 'filter_' . $attr ]     = implode( ',', $values );
				$_GET[ 'query_type_' . $attr ] = 'or';
			}
		}
		// phpcs:enable
	},
	1
);

add_action(
	'woocommerce_product_query',
	function ( $q ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['in_stock'] ) ) {
			$meta   = (array) $q->get( 'meta_query' );
			$meta[] = array(
				'key'   => '_stock_status',
				'value' => 'instock',
			);
			$q->set( 'meta_query', $meta );
		}
		if ( ! empty( $_GET['on_sale'] ) ) {
			$ids = wc_get_product_ids_on_sale();
			$in  = $q->get( 'post__in' );
			$ids = $in ? array_intersect( $in, $ids ) : $ids;
			$q->set( 'post__in', $ids ? array_values( $ids ) : array( 0 ) );
		}
		// phpcs:enable
	}
);

/**
 * Filterable attribute taxonomies that have products.
 */
function mdhl_filter_attributes() {
	$out = array();
	foreach ( wc_get_attribute_taxonomies() as $tax ) {
		$taxonomy = wc_attribute_taxonomy_name( $tax->attribute_name );
		$terms    = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
			)
		);
		if ( ! is_wp_error( $terms ) && $terms ) {
			$out[ $tax->attribute_name ] = array(
				'label' => $tax->attribute_label,
				'terms' => $terms,
			);
		}
	}
	return $out;
}

/**
 * Every active filter as [label, url-without-it].
 */
function mdhl_active_filters() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$active = array();
	if ( isset( $_GET['min_price'] ) || isset( $_GET['max_price'] ) ) {
		$min      = isset( $_GET['min_price'] ) ? wc_price( (float) $_GET['min_price'], array( 'decimals' => 0 ) ) : '';
		$max      = isset( $_GET['max_price'] ) ? wc_price( (float) $_GET['max_price'], array( 'decimals' => 0 ) ) : '';
		$active[] = array( wp_strip_all_tags( trim( $min . ' – ' . $max, ' –' ) ), remove_query_arg( array( 'min_price', 'max_price', 'paged' ) ) );
	}
	if ( ! empty( $_GET['in_stock'] ) ) {
		$active[] = array( __( 'In stock', 'mdhl' ), remove_query_arg( array( 'in_stock', 'paged' ) ) );
	}
	if ( ! empty( $_GET['on_sale'] ) ) {
		$active[] = array( __( 'On sale', 'mdhl' ), remove_query_arg( array( 'on_sale', 'paged' ) ) );
	}
	foreach ( WC_Query::get_layered_nav_chosen_attributes() as $taxonomy => $data ) {
		$attr = wc_attribute_taxonomy_slug( $taxonomy );
		foreach ( $data['terms'] as $slug ) {
			$term = get_term_by( 'slug', $slug, $taxonomy );
			if ( ! $term ) {
				continue;
			}
			$rest     = array_diff( $data['terms'], array( $slug ) );
			$url      = $rest ? add_query_arg( 'filter_' . $attr, implode( ',', $rest ) ) : remove_query_arg( array( 'filter_' . $attr, 'query_type_' . $attr ) );
			$active[] = array( $term->name, remove_query_arg( 'paged', $url ) );
		}
	}
	// phpcs:enable
	return $active;
}

function mdhl_active_filter_count() {
	return count( mdhl_active_filters() );
}

function mdhl_active_filter_chips() {
	$active = mdhl_active_filters();
	if ( ! $active ) {
		return;
	}
	echo '<div class="chips chips-active">';
	foreach ( $active as $filter ) {
		printf( '<a class="chip chip-remove" href="%1$s" aria-label="%2$s">%3$s %4$s</a>', esc_url( $filter[1] ), esc_attr( sprintf( /* translators: %s: filter */ __( 'Remove filter: %s', 'mdhl' ), $filter[0] ) ), esc_html( $filter[0] ), mdhl_get_icon( 'close', 14 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	printf( '<a class="chip-clear" href="%s">%s</a>', esc_url( mdhl_filter_base_url() ), esc_html__( 'Clear all', 'mdhl' ) );
	echo '</div>';
}

/**
 * The archive URL filters are applied to (no filters, no page number).
 */
function mdhl_filter_base_url() {
	if ( is_product_taxonomy() ) {
		$link = get_term_link( get_queried_object() );
		return is_wp_error( $link ) ? mdhl_shop_url() : $link;
	}
	if ( is_search() ) {
		return add_query_arg(
			array(
				's'         => get_search_query(),
				'post_type' => 'product',
			),
			home_url( '/' )
		);
	}
	return mdhl_shop_url();
}

function mdhl_price_bounds() {
	global $wpdb;
	$bounds = wp_cache_get( 'mdhl_price_bounds' );
	if ( false === $bounds ) {
		$bounds = $wpdb->get_row( "SELECT FLOOR(MIN(min_price)) AS min, CEIL(MAX(max_price)) AS max FROM {$wpdb->wc_product_meta_lookup}", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_set( 'mdhl_price_bounds', $bounds, '', HOUR_IN_SECONDS );
	}
	return $bounds ?: array( 'min' => 0, 'max' => 0 );
}

/**
 * Category tree with counts; the current category and its ancestors start open.
 */
function mdhl_category_tree( $parent = 0 ) {
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $parent,
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return '';
	}
	$current   = is_product_category() ? get_queried_object_id() : 0;
	$ancestors = $current ? get_ancestors( $current, 'product_cat' ) : array();
	$out       = '<ul>';
	foreach ( $terms as $term ) {
		$aria = $current === $term->term_id ? ' aria-current="page"' : '';
		$kids = mdhl_category_tree( $term->term_id );
		$link = sprintf( '<a href="%1$s"%2$s><span>%3$s</span><span class="count">%4$d</span></a>', esc_url( get_term_link( $term ) ), $aria, esc_html( $term->name ), (int) $term->count );
		if ( $kids ) {
			$open = ( $current === $term->term_id || in_array( $term->term_id, $ancestors, true ) ) ? ' open' : '';
			$out .= '<li><details' . $open . '><summary>' . $link . mdhl_get_icon( 'chevron', 16 ) . '</summary>' . $kids . '</details></li>';
		} else {
			$out .= '<li>' . $link . '</li>';
		}
	}
	return $out . '</ul>';
}

/**
 * The drawer itself (printed in the footer on product archives).
 */
function mdhl_filter_drawer() {
	if ( ! is_shop() && ! is_product_taxonomy() && ! ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) {
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$bounds  = mdhl_price_bounds();
	$chosen  = WC_Query::get_layered_nav_chosen_attributes();
	$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
	?>
	<dialog class="drawer drawer-left" id="filter-drawer" aria-labelledby="filter-drawer-title">
		<?php mdhl_dialog_head( __( 'Filter products', 'mdhl' ), 'filter-drawer-title' ); ?>
		<form class="drawer-body filter-form" method="get" action="<?php echo esc_url( mdhl_filter_base_url() ); ?>" data-filter-form>
			<?php if ( is_search() ) : ?>
				<input type="hidden" name="s" value="<?php echo esc_attr( get_search_query() ); ?>">
				<input type="hidden" name="post_type" value="product">
			<?php endif; ?>
			<?php if ( $orderby ) : ?>
				<input type="hidden" name="orderby" value="<?php echo esc_attr( $orderby ); ?>">
			<?php endif; ?>

			<?php $tree = mdhl_category_tree(); ?>
			<?php if ( $tree ) : ?>
			<fieldset class="filter-group">
				<legend><?php esc_html_e( 'Categories', 'mdhl' ); ?></legend>
				<div class="cat-tree">
					<ul><li><a href="<?php echo esc_url( mdhl_shop_url() ); ?>"<?php echo is_shop() ? ' aria-current="page"' : ''; ?>><span><?php esc_html_e( 'All products', 'mdhl' ); ?></span></a></li></ul>
					<?php echo $tree; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built. ?>
				</div>
			</fieldset>
			<?php endif; ?>

			<?php if ( $bounds['max'] > 0 ) : ?>
			<fieldset class="filter-group">
				<legend><?php esc_html_e( 'Price', 'mdhl' ); ?> (<?php echo esc_html( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ); ?>)</legend>
				<div class="price-inputs">
					<label><span class="screen-reader-text"><?php esc_html_e( 'Minimum price', 'mdhl' ); ?></span><input type="number" inputmode="numeric" name="min_price" min="0" step="1" placeholder="<?php echo esc_attr( (int) $bounds['min'] ); ?>" value="<?php echo isset( $_GET['min_price'] ) ? esc_attr( (int) $_GET['min_price'] ) : ''; ?>"></label>
					<span aria-hidden="true">–</span>
					<label><span class="screen-reader-text"><?php esc_html_e( 'Maximum price', 'mdhl' ); ?></span><input type="number" inputmode="numeric" name="max_price" min="0" step="1" placeholder="<?php echo esc_attr( (int) $bounds['max'] ); ?>" value="<?php echo isset( $_GET['max_price'] ) ? esc_attr( (int) $_GET['max_price'] ) : ''; ?>"></label>
				</div>
			</fieldset>
			<?php endif; ?>

			<fieldset class="filter-group">
				<legend><?php esc_html_e( 'Availability', 'mdhl' ); ?></legend>
				<label class="check"><input type="checkbox" name="in_stock" value="1" <?php checked( ! empty( $_GET['in_stock'] ) ); ?>> <?php esc_html_e( 'In stock only', 'mdhl' ); ?></label>
				<label class="check"><input type="checkbox" name="on_sale" value="1" <?php checked( ! empty( $_GET['on_sale'] ) ); ?>> <?php esc_html_e( 'On sale', 'mdhl' ); ?></label>
			</fieldset>

			<?php foreach ( mdhl_filter_attributes() as $attr => $data ) : ?>
				<?php $selected = $chosen[ wc_attribute_taxonomy_name( $attr ) ]['terms'] ?? array(); ?>
				<fieldset class="filter-group">
					<legend><?php echo esc_html( $data['label'] ); ?></legend>
					<?php foreach ( $data['terms'] as $term ) : ?>
						<label class="check"><input type="checkbox" name="mdhl_f_<?php echo esc_attr( $attr ); ?>[]" value="<?php echo esc_attr( $term->slug ); ?>" <?php checked( in_array( $term->slug, $selected, true ) ); ?>> <?php echo esc_html( $term->name ); ?> <span class="count"><?php echo (int) $term->count; ?></span></label>
					<?php endforeach; ?>
				</fieldset>
			<?php endforeach; ?>

			<div class="drawer-foot filter-actions">
				<a class="button btn-ghost" href="<?php echo esc_url( mdhl_filter_base_url() ); ?>"><?php esc_html_e( 'Clear', 'mdhl' ); ?></a>
				<button type="submit" class="button"><?php esc_html_e( 'Show results', 'mdhl' ); ?></button>
			</div>
		</form>
	</dialog>
	<?php
	// phpcs:enable
}
add_action( 'wp_footer', 'mdhl_filter_drawer', 4 );
