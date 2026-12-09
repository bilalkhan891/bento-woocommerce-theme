<?php
/**
 * Pages (also cart, checkout, my account and wishlist).
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<div class="container page-wrap">
		<header class="page-header"><h1 class="page-title"><?php the_title(); ?></h1></header>
		<div class="entry-content"><?php the_content(); ?></div>
		<?php
		wp_link_pages();
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	</div>
	<?php
endwhile;
get_footer();
