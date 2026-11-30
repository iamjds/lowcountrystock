<?php
/**
 * Product searches render through woocommerce/archive-product.php. Plain searches are redirected to a
 * product search in inc/search.php; this is the fallback if WooCommerce is inactive.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

if ( lcs_wc_active() ) {
	get_header();
	get_template_part( 'template-parts/catalog' );
	get_footer();
	return;
}

require get_index_template();
