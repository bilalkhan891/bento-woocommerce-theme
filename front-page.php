<?php
/**
 * Home page (standard store order): hero banner, promises bar, shop by category, product rails (new, sale, best sellers).
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

get_header();

$mdhl_hero_img = (int) mdhl_opt( 'hero_image' );
$mdhl_status   = mdhl_home_product_status();
$mdhl_picks    = array();
if ( mdhl_is_wc() ) {
	// Products with a photo. Featured (★ in wp-admin → Products) come first, so the owner picks the hero;
	// then the newest. The first one is the hero banner product.
	$mdhl_base  = array(
		'status'     => $mdhl_status,
		'limit'      => 12,
		'orderby'    => 'date',
		'order'      => 'DESC',
		'visibility' => 'catalog',
	);
	$mdhl_all   = array_merge( wc_get_products( $mdhl_base + array( 'featured' => true ) ), wc_get_products( $mdhl_base ) );
	$mdhl_picks = array();
	foreach ( $mdhl_all as $mdhl_p ) {
		if ( $mdhl_p->get_image_id() && ! isset( $mdhl_picks[ $mdhl_p->get_id() ] ) ) {
			$mdhl_picks[ $mdhl_p->get_id() ] = $mdhl_p;
		}
	}
	$mdhl_picks = array_values( $mdhl_picks );
}
$mdhl_hero_product = $mdhl_picks[0] ?? null;
$mdhl_cats         = mdhl_is_wc() ? get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'parent'     => 0,
		'hide_empty' => false, // products may still be drafts; same as the Collections menu
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		'orderby'    => 'menu_order',
	)
) : array();
?>
<section class="container home-hero-wrap">
	<div class="home-hero">
		<div class="home-hero-copy">
			<?php if ( mdhl_opt( 'hero_eyebrow' ) ) : ?>
				<p class="home-hero-tag"><?php echo esc_html( mdhl_opt( 'hero_eyebrow' ) ); ?></p>
			<?php endif; ?>
			<h1><?php echo esc_html( mdhl_opt( 'hero_title' ) ); ?></h1>
			<?php if ( mdhl_opt( 'hero_text' ) ) : ?>
				<p class="home-hero-text"><?php echo esc_html( mdhl_opt( 'hero_text' ) ); ?></p>
			<?php endif; ?>
			<div class="home-hero-actions">
				<a class="arrow-pill" href="<?php echo esc_url( mdhl_shop_url() ); ?>"><?php echo esc_html( mdhl_opt( 'hero_button' ) ?: __( 'Shop now', 'mdhl' ) ); ?><span class="arrow-circle" aria-hidden="true"><?php mdhl_icon( 'arrow-up', 18 ); ?></span></a>
				<?php if ( ! is_wp_error( $mdhl_cats ) && $mdhl_cats ) : ?>
					<a class="button btn-ghost btn-lg" href="#categories"><?php esc_html_e( 'Browse categories', 'mdhl' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<div class="home-hero-media">
			<?php if ( $mdhl_hero_product ) : ?>
				<a class="home-hero-product" href="<?php echo esc_url( $mdhl_hero_product->get_permalink() ); ?>">
					<?php echo $mdhl_hero_product->get_image( 'woocommerce_single', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => $mdhl_hero_product->get_name() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span class="price-chip"><span class="price-chip-name"><?php echo esc_html( $mdhl_hero_product->get_name() ); ?></span><?php echo $mdhl_hero_product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</a>
			<?php elseif ( $mdhl_hero_img ) : ?>
				<?php echo wp_get_attachment_image( $mdhl_hero_img, 'large', false, array( 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high' ) ); ?>
			<?php else : ?>
				<span class="home-hero-logo" aria-hidden="true"><?php mdhl_logo( 'footer' ); ?></span>
			<?php endif; ?>
		</div>
	</div>
</section>

<section class="container promises-strip" aria-label="<?php esc_attr_e( 'Our promises', 'mdhl' ); ?>">
	<?php mdhl_promises(); ?>
</section>

<?php if ( ! is_wp_error( $mdhl_cats ) && $mdhl_cats ) : ?>
<section class="section" id="categories">
	<div class="container">
		<div class="section-head"><h2><?php esc_html_e( 'Shop by category', 'mdhl' ); ?></h2><a href="<?php echo esc_url( mdhl_shop_url() ); ?>"><?php esc_html_e( 'View all', 'mdhl' ); ?> <?php mdhl_icon( 'arrow', 16 ); ?></a></div>
		<ul class="cat-grid">
			<?php foreach ( $mdhl_cats as $mdhl_cat ) : ?>
				<?php $mdhl_thumb = mdhl_category_image_id( $mdhl_cat ); ?>
				<li>
					<a class="cat-tile" href="<?php echo esc_url( get_term_link( $mdhl_cat ) ); ?>">
						<span class="cat-tile-img">
							<?php
							if ( $mdhl_thumb ) {
								echo wp_get_attachment_image( $mdhl_thumb, 'woocommerce_thumbnail', false, array( 'loading' => 'lazy', 'alt' => '' ) );
							} else {
								echo '<span class="cat-tile-letter" aria-hidden="true">' . esc_html( mb_substr( $mdhl_cat->name, 0, 1 ) ) . '</span>';
							}
							?>
						</span>
						<span class="cat-tile-name"><?php echo esc_html( $mdhl_cat->name ); ?></span>
						<?php if ( $mdhl_cat->count ) : ?>
							<?php /* translators: %d: number of products */ ?>
							<span class="cat-tile-count"><?php echo esc_html( sprintf( _n( '%d product', '%d products', $mdhl_cat->count, 'mdhl' ), $mdhl_cat->count ) ); ?></span>
						<?php endif; ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
<?php endif; ?>

<?php if ( mdhl_is_wc() ) : ?>

	<?php
	$mdhl_rails = array(
		array(
			'title' => __( 'New arrivals', 'mdhl' ),
			'link'  => add_query_arg( 'orderby', 'date', mdhl_shop_url() ),
			'args'  => array( 'orderby' => 'date', 'order' => 'DESC' ),
		),
		array(
			'title' => __( 'On sale', 'mdhl' ),
			'link'  => add_query_arg( 'on_sale', 1, mdhl_shop_url() ),
			'args'  => array( 'include' => wc_get_product_ids_on_sale() ?: array( 0 ) ),
		),
		array(
			'title' => __( 'Best sellers', 'mdhl' ),
			'link'  => add_query_arg( 'orderby', 'popularity', mdhl_shop_url() ),
			'args'  => array( 'orderby' => 'popularity', 'order' => 'DESC' ),
		),
	);
	$mdhl_seen = array();
	foreach ( $mdhl_rails as $mdhl_rail ) :
		$mdhl_query = array_merge(
			array(
				'status'     => $mdhl_status,
				'limit'      => 8,
				'visibility' => 'catalog',
			),
			$mdhl_rail['args']
		);
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$mdhl_query['stock_status'] = 'instock';
		}
		$mdhl_products = wc_get_products( $mdhl_query );
		$mdhl_products = array_filter( $mdhl_products );
		if ( count( $mdhl_products ) < 2 ) {
			continue;
		}
		// Skip a best-sellers rail identical to "New arrivals" (a new store with no sales yet).
		$mdhl_ids = array_map( fn( $p ) => $p->get_id(), $mdhl_products );
		if ( in_array( $mdhl_ids, $mdhl_seen, true ) ) {
			continue;
		}
		$mdhl_seen[] = $mdhl_ids;
		?>
		<section class="section">
			<div class="container">
				<div class="section-head"><h2><?php echo esc_html( $mdhl_rail['title'] ); ?></h2><a href="<?php echo esc_url( $mdhl_rail['link'] ); ?>"><?php esc_html_e( 'View all', 'mdhl' ); ?> <?php mdhl_icon( 'arrow', 16 ); ?></a></div>
				<div class="woocommerce rail">
					<?php
					wc_set_loop_prop( 'columns', 4 );
					woocommerce_product_loop_start();
					foreach ( $mdhl_products as $mdhl_product ) {
						$GLOBALS['post'] = get_post( $mdhl_product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
						setup_postdata( $GLOBALS['post'] );
						wc_get_template_part( 'content', 'product' );
					}
					woocommerce_product_loop_end();
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endforeach; ?>


<?php endif; ?>

<?php
if ( have_posts() && 'page' === get_option( 'show_on_front' ) ) :
	while ( have_posts() ) :
		the_post();
		if ( trim( get_the_content() ) ) :
			?>
			<section class="section"><div class="container entry-content"><?php the_content(); ?></div></section>
			<?php
		endif;
	endwhile;
endif;

get_footer();
