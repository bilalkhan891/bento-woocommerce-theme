<?php
/**
 * Not found.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="container page-wrap narrow center">
	<h1 class="page-title"><?php esc_html_e( 'Page not found', 'mdhl' ); ?></h1>
	<p><?php esc_html_e( 'The page you were looking for has moved or no longer exists. Try a search instead.', 'mdhl' ); ?></p>
	<?php
	if ( function_exists( 'mdhl_search_form' ) ) {
		mdhl_search_form( 'notfound' );
	} else {
		get_search_form();
	}
	?>
	<p><a class="button" href="<?php echo esc_url( mdhl_shop_url() ); ?>"><?php esc_html_e( 'Go to the shop', 'mdhl' ); ?></a></p>
</div>
<?php
get_footer();
