<?php
/**
 * Single blog post.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'container page-wrap narrow' ); ?>>
		<header class="page-header">
			<p class="post-meta"><?php echo esc_html( get_the_date() ); ?></p>
			<h1 class="page-title"><?php the_title(); ?></h1>
		</header>
		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="post-hero"><?php the_post_thumbnail( 'large', array( 'loading' => 'eager' ) ); ?></figure>
		<?php endif; ?>
		<div class="entry-content"><?php the_content(); ?></div>
		<?php
		wp_link_pages();
		the_post_navigation();
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	</article>
	<?php
endwhile;
get_footer();
