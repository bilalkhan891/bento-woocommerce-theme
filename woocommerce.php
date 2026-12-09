<?php
/**
 * WooCommerce wrapper: shop, categories, tags, product search and single products.
 *
 * @package MDHL
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container shop-layout">
	<?php woocommerce_breadcrumb(); ?>
	<?php woocommerce_content(); ?>
</div>
<?php
get_footer();
