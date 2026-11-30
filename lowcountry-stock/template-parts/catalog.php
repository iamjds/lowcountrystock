<?php
/**
 * Catalog / search results / category page body.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

global $wp_query;
$lcs_term   = is_tax() ? get_queried_object() : null;
$lcs_search = get_search_query( false );
$lcs_found  = (int) $wp_query->found_posts;

if ( '' !== $lcs_search ) {
	/* translators: %s: search terms */
	$lcs_heading = sprintf( __( '“%s”', 'lowcountry-stock' ), $lcs_search );
	$lcs_kicker  = __( 'Search results', 'lowcountry-stock' );
} elseif ( $lcs_term ) {
	$lcs_heading = $lcs_term->name;
	$lcs_kicker  = __( 'Category', 'lowcountry-stock' );
} else {
	$lcs_heading = __( 'All stock', 'lowcountry-stock' );
	$lcs_kicker  = __( 'Browse', 'lowcountry-stock' );
}
?>
<div class="catalog">
	<div class="container">
		<?php
		if ( function_exists( 'woocommerce_output_all_notices' ) ) {
			woocommerce_output_all_notices();
		}
		?>
		<header class="catalog__title">
			<p class="kicker"><?php echo esc_html( $lcs_kicker ); ?></p>
			<h1><?php echo esc_html( $lcs_heading ); ?></h1>
			<p class="catalog__count">
				<?php
				/* translators: %s: number of results */
				echo esc_html( sprintf( _n( '%s result', '%s results', $lcs_found, 'lowcountry-stock' ), number_format_i18n( $lcs_found ) ) );
				?>
			</p>
			<?php if ( $lcs_term && $lcs_term->description ) : ?>
				<div class="catalog__desc"><?php echo wp_kses_post( wpautop( $lcs_term->description ) ); ?></div>
			<?php endif; ?>
		</header>

		<?php get_template_part( 'template-parts/filter-bar' ); ?>

		<?php if ( have_posts() ) : ?>
			<div class="asset-grid">
				<?php
				while ( have_posts() ) {
					the_post();
					lcs_card( get_the_ID() );
				}
				?>
			</div>
			<nav class="pagination" aria-label="<?php esc_attr_e( 'Results pages', 'lowcountry-stock' ); ?>">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'total'     => (int) $wp_query->max_num_pages,
							'current'   => max( 1, (int) get_query_var( 'paged' ) ),
							'prev_text' => __( '← Previous', 'lowcountry-stock' ),
							'next_text' => __( 'Next →', 'lowcountry-stock' ),
						)
					)
				);
				?>
			</nav>
		<?php else : ?>
			<div class="empty-state">
				<h2><?php esc_html_e( 'No matches yet', 'lowcountry-stock' ); ?></h2>
				<p><?php esc_html_e( 'Try fewer words, clear a filter, or start with one of these:', 'lowcountry-stock' ); ?></p>
				<?php lcs_popular_searches( false ); ?>
			</div>
		<?php endif; ?>
	</div>
</div>
