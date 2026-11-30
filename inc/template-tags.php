<?php
/**
 * Rendering helpers used by templates.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inline SVG icon.
 */
function lcs_icon( $name ) {
	$paths = array(
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'cart'     => '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20.5" r="1"/><circle cx="17" cy="20.5" r="1"/>',
		'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'play'     => '<path d="M8 5.5v13l11-6.5z" fill="currentColor" stroke="none"/>',
		'drone'    => '<circle cx="5" cy="5" r="2.5"/><circle cx="19" cy="5" r="2.5"/><circle cx="5" cy="19" r="2.5"/><circle cx="19" cy="19" r="2.5"/><path d="m7 7 3 3m7-3-3 3m-7 7 3-3m7 3-3-3"/><rect x="9.5" y="9.5" width="5" height="5" rx="1"/>',
		'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
		'check'    => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		'download' => '<path d="M12 4v11m0 0-4.5-4.5M12 15l4.5-4.5M5 20h14"/>',
		'chevron'  => '<path d="m6 9 6 6 6-6"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="icon icon--' . esc_attr( $name ) . '" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

function lcs_shop_url( array $args = array() ) {
	$base = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	return $args ? add_query_arg( $args, $base ) : $base;
}

/**
 * Search bar ("large" on the homepage hero, "compact" in the header and results page).
 */
function lcs_search_form( array $args = array() ) {
	$args  = wp_parse_args(
		$args,
		array(
			'size'      => 'compact',
			'value'     => '',
			'autofocus' => false,
			'media'     => '',
		)
	);
	$id    = 'lcs-search-' . wp_unique_id();
	$media = $args['media'];
	if ( '' === $media && isset( $_GET['media'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$media = sanitize_title( wp_unslash( $_GET['media'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	}
	?>
	<form role="search" method="get" class="lcs-search lcs-search--<?php echo esc_attr( $args['size'] ); ?>" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Search photos and videos', 'lowcountry-stock' ); ?></label>
		<select name="media" class="lcs-search__type" aria-label="<?php esc_attr_e( 'Media type', 'lowcountry-stock' ); ?>">
			<option value=""><?php esc_html_e( 'All', 'lowcountry-stock' ); ?></option>
			<option value="photo" <?php selected( $media, 'photo' ); ?>><?php esc_html_e( 'Photos', 'lowcountry-stock' ); ?></option>
			<option value="video" <?php selected( $media, 'video' ); ?>><?php esc_html_e( 'Videos', 'lowcountry-stock' ); ?></option>
		</select>
		<input type="search" id="<?php echo esc_attr( $id ); ?>" name="s" class="lcs-search__input" value="<?php echo esc_attr( $args['value'] ); ?>" placeholder="<?php esc_attr_e( 'Search marsh, Charleston, sunset, egrets…', 'lowcountry-stock' ); ?>" autocomplete="off" <?php echo $args['autofocus'] ? 'autofocus' : ''; ?>>
		<input type="hidden" name="post_type" value="product">
		<button type="submit" class="lcs-search__submit"><?php echo lcs_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="screen-reader-text"><?php esc_html_e( 'Search', 'lowcountry-stock' ); ?></span></button>
	</form>
	<?php
}

/**
 * Popular search chips.
 */
function lcs_popular_searches( $label = true ) {
	$terms = array_filter( array_map( 'trim', explode( ',', (string) lcs_setting( 'popular_searches' ) ) ) );
	if ( ! $terms ) {
		return;
	}
	echo '<div class="lcs-chips">';
	if ( $label ) {
		echo '<span class="lcs-chips__label">' . esc_html__( 'Popular:', 'lowcountry-stock' ) . '</span>';
	}
	foreach ( $terms as $term ) {
		printf(
			'<a class="lcs-chip" href="%s">%s</a>',
			esc_url(
				add_query_arg(
					array(
						's'         => rawurlencode( $term ),
						'post_type' => 'product',
					),
					home_url( '/' )
				)
			),
			esc_html( $term )
		);
	}
	echo '</div>';
}

/**
 * One result card in the justified grid.
 */
function lcs_card( $product_id ) {
	get_template_part( 'template-parts/asset-card', null, array( 'id' => (int) $product_id ) );
}

/**
 * Grid of cards from a WP_Query.
 */
function lcs_grid( WP_Query $query ) {
	if ( ! $query->have_posts() ) {
		return;
	}
	echo '<div class="asset-grid">';
	while ( $query->have_posts() ) {
		$query->the_post();
		lcs_card( get_the_ID() );
	}
	echo '</div>';
	wp_reset_postdata();
}

/**
 * Query published assets that have a file.
 */
function lcs_query_assets( array $args = array() ) {
	$defaults = array(
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'posts_per_page'      => 12,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'key'     => '_lcs_public_id',
				'compare' => 'EXISTS',
			),
		),
	);
	return new WP_Query( array_merge( $defaults, $args ) );
}

function lcs_featured_tax_query() {
	return array(
		array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'featured' ),
		),
	);
}

/**
 * Time-limited promotion banner (from Stock Settings).
 */
function lcs_promo_banner() {
	$text = trim( (string) lcs_setting( 'promo_text' ) );
	if ( '' === $text ) {
		return;
	}
	$ends = trim( (string) lcs_setting( 'promo_ends' ) );
	if ( $ends ) {
		$end = date_create( $ends, wp_timezone() );
		if ( $end && $end->getTimestamp() < time() ) {
			return;
		}
	}
	echo '<div class="promo-banner"><div class="container">' . esc_html( $text ) . '</div></div>';
}

/**
 * Fallback primary navigation when no menu is assigned: Browse (categories), Photos, Videos, Drone, Licensing.
 */
function lcs_default_nav() {
	$cats = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			'orderby'    => 'name',
		)
	);
	echo '<ul class="menu">';
	if ( $cats && ! is_wp_error( $cats ) ) {
		echo '<li class="menu-item menu-item-has-children"><details class="nav-dropdown"><summary>' . esc_html__( 'Browse', 'lowcountry-stock' ) . lcs_icon( 'chevron' ) . '</summary><ul class="sub-menu">'; // phpcs:ignore WordPress.Security.EscapeOutput
		foreach ( $cats as $cat ) {
			echo '<li><a href="' . esc_url( get_term_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a></li>';
		}
		echo '<li><a href="' . esc_url( lcs_shop_url() ) . '">' . esc_html__( 'Everything', 'lowcountry-stock' ) . '</a></li>';
		echo '</ul></details></li>';
	}
	echo '<li><a href="' . esc_url( lcs_shop_url( array( 'media' => 'photo' ) ) ) . '">' . esc_html__( 'Photos', 'lowcountry-stock' ) . '</a></li>';
	echo '<li><a href="' . esc_url( lcs_shop_url( array( 'media' => 'video' ) ) ) . '">' . esc_html__( 'Videos', 'lowcountry-stock' ) . '</a></li>';
	echo '<li><a href="' . esc_url( lcs_shop_url( array( 'capture' => 'drone' ) ) ) . '">' . esc_html__( 'Drone', 'lowcountry-stock' ) . '</a></li>';
	$terms = function_exists( 'lcs_license_terms_url' ) ? lcs_license_terms_url() : '';
	if ( $terms ) {
		echo '<li><a href="' . esc_url( $terms ) . '">' . esc_html__( 'Licensing', 'lowcountry-stock' ) . '</a></li>';
	}
	echo '</ul>';
}

/**
 * Category tiles for the homepage.
 */
function lcs_category_tiles() {
	$cats = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			'orderby'    => 'name',
		)
	);
	if ( ! $cats || is_wp_error( $cats ) ) {
		return;
	}
	echo '<div class="cat-tiles">';
	foreach ( $cats as $cat ) {
		$q     = lcs_query_assets(
			array(
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'product_cat',
						'terms'    => array( $cat->term_id ),
					),
				),
			)
		);
		$thumb = $q->posts ? lcs_asset_url( (int) $q->posts[0], 'thumb' ) : '';
		printf(
			'<a class="cat-tile" href="%1$s">%2$s<span class="cat-tile__label">%3$s<small>%4$s</small></span></a>',
			esc_url( get_term_link( $cat ) ),
			$thumb ? '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy" decoding="async">' : '<span class="cat-tile__blank"></span>',
			esc_html( $cat->name ),
			/* translators: %s: number of assets */
			esc_html( sprintf( _n( '%s asset', '%s assets', (int) $cat->count, 'lowcountry-stock' ), number_format_i18n( (int) $cat->count ) ) )
		);
	}
	echo '</div>';
}
