<?php
/**
 * Shop, category, and product-search results.
 *
 * Overrides WooCommerce's archive-product.php.
 *
 * @package LowcountryStock
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );
get_template_part( 'template-parts/catalog' );
get_footer( 'shop' );
