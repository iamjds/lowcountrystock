<?php
/**
 * Filter bar above results: media type, orientation, resolution, drone, category (search only), sort.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

$lcs_filters  = function_exists( 'lcs_effective_filters' ) ? lcs_effective_filters() : array();
$lcs_search   = get_search_query( false );
$lcs_is_tax   = is_tax( 'product_cat' );
$lcs_action   = $lcs_is_tax ? get_term_link( get_queried_object() ) : ( is_search() ? home_url( '/' ) : lcs_shop_url() );
$lcs_orderby  = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : ( is_search() ? 'relevance' : 'date' ); // phpcs:ignore WordPress.Security.NonceVerification
$lcs_cat      = isset( $_GET['product_cat'] ) ? sanitize_title( wp_unslash( $_GET['product_cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$lcs_media    = isset( $lcs_filters['media'] ) ? $lcs_filters['media'] : '';
$lcs_has_any  = false;
?>
<form class="filter-bar" method="get" action="<?php echo esc_url( $lcs_action ); ?>" data-autosubmit>
	<?php if ( is_search() ) : ?>
		<input type="hidden" name="s" value="<?php echo esc_attr( $lcs_search ); ?>">
		<input type="hidden" name="post_type" value="product">
	<?php endif; ?>

	<?php
	foreach ( lcs_filter_taxonomies() as $lcs_tax => $lcs_def ) :
		$lcs_terms = get_terms(
			array(
				'taxonomy'   => $lcs_tax,
				'hide_empty' => true,
				'orderby'    => 'term_id',
			)
		);
		if ( is_wp_error( $lcs_terms ) || ! $lcs_terms ) {
			continue;
		}
		if ( 'lcs_resolution' === $lcs_tax && $lcs_media ) {
			$lcs_terms = array_filter(
				$lcs_terms,
				static function ( $t ) use ( $lcs_media ) {
					return 0 === strpos( $t->slug, $lcs_media . '-' );
				}
			);
		}
		$lcs_current = isset( $lcs_filters[ $lcs_def['param'] ] ) ? $lcs_filters[ $lcs_def['param'] ] : '';
		$lcs_has_any = $lcs_has_any || '' !== $lcs_current;
		?>
		<label class="filter">
			<span class="screen-reader-text"><?php echo esc_html( $lcs_def['label'] ); ?></span>
			<select name="<?php echo esc_attr( $lcs_def['param'] ); ?>" class="<?php echo $lcs_current ? 'is-active' : ''; ?>">
				<option value=""><?php echo esc_html( $lcs_def['any'] ); ?></option>
				<?php
				foreach ( $lcs_terms as $lcs_term ) {
					$lcs_label = $lcs_term->name;
					if ( 'lcs_resolution' === $lcs_tax && ! $lcs_media ) {
						$lcs_label = ( 0 === strpos( $lcs_term->slug, 'video-' ) ? __( 'Video', 'lowcountry-stock' ) : __( 'Photo', 'lowcountry-stock' ) ) . ' · ' . $lcs_label;
					}
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $lcs_term->slug ), selected( $lcs_current, $lcs_term->slug, false ), esc_html( $lcs_label ) );
				}
				?>
			</select>
		</label>
	<?php endforeach; ?>

	<?php
	if ( is_search() ) :
		$lcs_cats = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			)
		);
		if ( $lcs_cats && ! is_wp_error( $lcs_cats ) ) :
			$lcs_has_any = $lcs_has_any || '' !== $lcs_cat;
			?>
			<label class="filter">
				<span class="screen-reader-text"><?php esc_html_e( 'Category', 'lowcountry-stock' ); ?></span>
				<select name="product_cat" class="<?php echo $lcs_cat ? 'is-active' : ''; ?>">
					<option value=""><?php esc_html_e( 'All categories', 'lowcountry-stock' ); ?></option>
					<?php foreach ( $lcs_cats as $lcs_c ) : ?>
						<option value="<?php echo esc_attr( $lcs_c->slug ); ?>" <?php selected( $lcs_cat, $lcs_c->slug ); ?>><?php echo esc_html( $lcs_c->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<?php
		endif;
	endif;
	?>

	<label class="filter filter--sort">
		<span class="filter__prefix"><?php esc_html_e( 'Sort', 'lowcountry-stock' ); ?></span>
		<select name="orderby">
			<?php if ( is_search() ) : ?>
				<option value="relevance" <?php selected( $lcs_orderby, 'relevance' ); ?>><?php esc_html_e( 'Best match', 'lowcountry-stock' ); ?></option>
			<?php endif; ?>
			<option value="date" <?php selected( $lcs_orderby, 'date' ); ?>><?php esc_html_e( 'Newest', 'lowcountry-stock' ); ?></option>
			<option value="popularity" <?php selected( $lcs_orderby, 'popularity' ); ?>><?php esc_html_e( 'Most popular', 'lowcountry-stock' ); ?></option>
			<option value="price" <?php selected( $lcs_orderby, 'price' ); ?>><?php esc_html_e( 'Price: low to high', 'lowcountry-stock' ); ?></option>
			<option value="price-desc" <?php selected( $lcs_orderby, 'price-desc' ); ?>><?php esc_html_e( 'Price: high to low', 'lowcountry-stock' ); ?></option>
		</select>
	</label>

	<noscript><button type="submit" class="lcs-btn"><?php esc_html_e( 'Apply', 'lowcountry-stock' ); ?></button></noscript>

	<?php if ( $lcs_has_any ) : ?>
		<a class="filter-bar__clear" href="<?php echo esc_url( is_search() ? add_query_arg( array( 's' => rawurlencode( $lcs_search ), 'post_type' => 'product', 'media' => '', 'capture' => '' ), home_url( '/' ) ) : $lcs_action ); ?>"><?php esc_html_e( 'Clear filters', 'lowcountry-stock' ); ?></a>
	<?php endif; ?>
</form>
