<?php
/**
 * Fallback template: blog index and anything without a more specific template.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="container page-wrap">
	<header class="page-header">
		<h1 class="page-title">
			<?php
			if ( is_search() ) {
				/* translators: %s: search terms */
				printf( esc_html__( 'Search results for “%s”', 'mdhl' ), esc_html( get_search_query() ) );
			} elseif ( is_archive() ) {
				echo wp_kses_post( get_the_archive_title() );
			} elseif ( is_home() && ! is_front_page() ) {
				single_post_title();
			} else {
				esc_html_e( 'Latest posts', 'mdhl' );
			}
			?>
		</h1>
		<?php the_archive_description( '<div class="archive-description">', '</div>' ); ?>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="post-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/post-card' );
			endwhile;
			?>
		</div>
		<?php the_posts_pagination( array( 'mid_size' => 1 ) ); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing found.', 'mdhl' ); ?></p>
		<?php get_search_form(); ?>
	<?php endif; ?>
</div>
<?php
get_footer();
