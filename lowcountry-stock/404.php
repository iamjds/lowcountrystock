<?php
/**
 * 404.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container page-body empty-state">
	<h1 class="page-title"><?php esc_html_e( 'That page drifted out with the tide', 'lowcountry-stock' ); ?></h1>
	<p><?php esc_html_e( 'Try searching the library instead:', 'lowcountry-stock' ); ?></p>
	<?php lcs_search_form( array( 'size' => 'large' ) ); ?>
	<?php lcs_popular_searches(); ?>
</div>
<?php
get_footer();
