<?php
/**
 * Pages (License Terms, FAQ, About, Contact, and the WooCommerce Cart / Checkout / My Account pages).
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

get_header();
$lcs_is_wc_page = lcs_wc_active() && ( is_cart() || is_checkout() || is_account_page() );
?>
<div class="container page-body<?php echo $lcs_is_wc_page ? ' page-body--wide' : ''; ?>">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article <?php post_class( 'entry' ); ?>>
			<h1 class="page-title"><?php the_title(); ?></h1>
			<div class="entry__content"><?php the_content(); ?></div>
		</article>
	<?php endwhile; ?>
</div>
<?php
get_footer();
