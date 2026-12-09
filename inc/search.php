<?php
/**
 * Product search: search dialog with category select and live suggestions (?wc-ajax=mdhl_search).
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

function mdhl_search_form( $id = 'search' ) {
	$cats = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => 0,
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	$current = sanitize_title( wp_unslash( $_GET['product_cat'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>" data-live-search>
		<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>-q"><?php esc_html_e( 'Search products', 'mdhl' ); ?></label>
		<div class="search-row">
			<?php if ( ! is_wp_error( $cats ) && $cats ) : ?>
			<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>-cat"><?php esc_html_e( 'Category', 'mdhl' ); ?></label>
			<select id="<?php echo esc_attr( $id ); ?>-cat" name="product_cat">
				<option value=""><?php esc_html_e( 'All', 'mdhl' ); ?></option>
				<?php foreach ( $cats as $cat ) : ?>
					<option value="<?php echo esc_attr( $cat->slug ); ?>" <?php selected( $current, $cat->slug ); ?>><?php echo esc_html( $cat->name ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php endif; ?>
			<input type="search" id="<?php echo esc_attr( $id ); ?>-q" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search MDHL products…', 'mdhl' ); ?>" autocomplete="off" enterkeyhint="search">
			<input type="hidden" name="post_type" value="product">
			<button type="submit" class="icon-btn" aria-label="<?php esc_attr_e( 'Search', 'mdhl' ); ?>"><?php mdhl_icon( 'search' ); ?></button>
		</div>
		<div class="live-results" data-live-results aria-live="polite"></div>
	</form>
	<?php
}

add_action(
	'wc_ajax_mdhl_search',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$term = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );
		$cat  = sanitize_title( wp_unslash( $_GET['cat'] ?? '' ) );
		// phpcs:enable
		if ( mb_strlen( $term ) < 2 ) {
			wp_send_json_success( array( 'html' => '' ) );
		}
		$hidden = wc_get_product_visibility_term_ids();
		$tax    = array(
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => array_filter( array( $hidden['exclude-from-search'] ?? 0 ) ),
				'operator' => 'NOT IN',
			),
		);
		if ( $cat ) {
			$tax[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => $cat,
			);
		}
		$query = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				's'              => $term,
				'posts_per_page' => 6,
				'tax_query'      => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery
				'no_found_rows'  => false,
			)
		);
		ob_start();
		if ( $query->have_posts() ) {
			echo '<ul>';
			foreach ( $query->posts as $post ) {
				$product = wc_get_product( $post );
				if ( ! $product ) {
					continue;
				}
				printf(
					'<li><a href="%1$s">%2$s<span class="lr-name">%3$s</span><span class="lr-price">%4$s</span></a></li>',
					esc_url( $product->get_permalink() ),
					wp_kses_post( $product->get_image( 'woocommerce_gallery_thumbnail' ) ),
					esc_html( $product->get_name() ),
					wp_kses_post( $product->get_price_html() )
				);
			}
			echo '</ul>';
			$all = add_query_arg(
				array_filter(
					array(
						's'           => $term,
						'post_type'   => 'product',
						'product_cat' => $cat,
					)
				),
				home_url( '/' )
			);
			/* translators: %d: number of results */
			printf( '<a class="lr-all" href="%1$s">%2$s</a>', esc_url( $all ), esc_html( sprintf( _n( 'See %d result', 'See all %d results', $query->found_posts, 'mdhl' ), $query->found_posts ) ) );
		} else {
			echo '<p class="lr-empty">' . esc_html__( 'No products found.', 'mdhl' ) . '</p>';
		}
		wp_send_json_success( array( 'html' => ob_get_clean() ) );
	}
);

/**
 * Product searches use the shop layout (woocommerce.php) instead of the blog search template.
 */
add_filter(
	'template_include',
	function ( $template ) {
		if ( is_search() && 'product' === get_query_var( 'post_type' ) ) {
			$wc = locate_template( 'woocommerce.php' );
			return $wc ?: $template;
		}
		return $template;
	},
	20
);
