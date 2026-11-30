<?php
/**
 * Stock-site search + filters.
 *
 * - Every word must match the title, description, OR any search word / category / location term,
 *   so "Charleston rain birds" finds assets tagged that way even if the title doesn't say it.
 * - Media words ("video", "photos", "footage") and drone words ("drone", "aerial") become filters,
 *   unless the visitor already picked that filter.
 * - Light plural folding (birds → bird, marshes → marsh).
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Parse a search string.
 *
 * @return array{words:string[],media:string,drone:bool}
 */
function lcs_parse_search( $s ) {
	$s     = strtolower( remove_accents( wp_strip_all_tags( (string) $s ) ) );
	$raw   = preg_split( "/[^a-z0-9']+/", $s, -1, PREG_SPLIT_NO_EMPTY );
	$stop  = array( 'a', 'an', 'the', 'of', 'in', 'on', 'at', 'and', 'or', 'with', 'for', 'to', 'by', 'from', 'near', 'stock', 'royalty', 'free' );
	$media = array(
		'photo'       => 'photo',
		'photos'      => 'photo',
		'photograph'  => 'photo',
		'photography' => 'photo',
		'image'       => 'photo',
		'images'      => 'photo',
		'picture'     => 'photo',
		'pictures'    => 'photo',
		'pic'         => 'photo',
		'pics'        => 'photo',
		'video'       => 'video',
		'videos'      => 'video',
		'footage'     => 'video',
		'clip'        => 'video',
		'clips'       => 'video',
		'broll'       => 'video',
	);
	$drone = array( 'drone', 'drones', 'aerial', 'aerials' );
	$out   = array(
		'words' => array(),
		'media' => '',
		'drone' => false,
	);
	foreach ( (array) $raw as $w ) {
		$w = trim( $w, "'" );
		if ( '' === $w || in_array( $w, $stop, true ) ) {
			continue;
		}
		if ( isset( $media[ $w ] ) ) {
			$out['media'] = $media[ $w ];
			continue;
		}
		if ( in_array( $w, $drone, true ) ) {
			$out['drone'] = true;
			continue;
		}
		if ( strlen( $w ) > 4 && preg_match( '/(sh|ch|x|ss)es$/', $w ) ) {
			$w = substr( $w, 0, -2 );
		} elseif ( strlen( $w ) > 3 && 's' === substr( $w, -1 ) && 'ss' !== substr( $w, -2 ) ) {
			$w = substr( $w, 0, -1 );
		}
		$out['words'][] = $w;
	}
	$out['words'] = array_values( array_unique( $out['words'] ) );
	return $out;
}

/**
 * Filters chosen via URL params, validated against real term slugs.
 *
 * @return array<string,string> param => slug
 */
function lcs_request_filters() {
	$out = array();
	foreach ( lcs_filter_taxonomies() as $tax => $def ) {
		$val = isset( $_GET[ $def['param'] ] ) ? sanitize_title( wp_unslash( $_GET[ $def['param'] ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$out[ $def['param'] ] = ( '' !== $val && term_exists( $val, $tax ) ) ? $val : '';
	}
	return $out;
}

/**
 * URL filters plus filters inferred from the search text.
 */
function lcs_effective_filters() {
	$f = lcs_request_filters();
	$s = get_search_query( false );
	if ( '' !== $s ) {
		$p = lcs_parse_search( $s );
		if ( '' === $f['media'] && $p['media'] ) {
			$f['media'] = $p['media'];
		}
		if ( '' === $f['capture'] && $p['drone'] ) {
			$f['capture'] = 'drone';
		}
	}
	return $f;
}

add_action(
	'woocommerce_product_query',
	function ( $q ) {
		$filters = lcs_request_filters();
		if ( $q->is_search() ) {
			$p = lcs_parse_search( $q->get( 's' ) );
			if ( '' === $filters['media'] && $p['media'] ) {
				$filters['media'] = $p['media'];
			}
			if ( '' === $filters['capture'] && $p['drone'] ) {
				$filters['capture'] = 'drone';
			}
		}
		$tax_query = (array) $q->get( 'tax_query' );
		foreach ( lcs_filter_taxonomies() as $tax => $def ) {
			if ( ! empty( $filters[ $def['param'] ] ) ) {
				$tax_query[] = array(
					'taxonomy' => $tax,
					'field'    => 'slug',
					'terms'    => array( $filters[ $def['param'] ] ),
				);
			}
		}
		if ( ! isset( $tax_query['relation'] ) ) {
			$tax_query['relation'] = 'AND';
		}
		$q->set( 'tax_query', $tax_query );
	}
);

/**
 * Replace WordPress' default search clause for front-end product searches.
 */
add_filter(
	'posts_search',
	function ( $search, $q ) {
		if ( is_admin() || ! $q->is_search() ) {
			return $search;
		}
		$pt = $q->get( 'post_type' );
		if ( ! ( 'product' === $pt || ( is_array( $pt ) && in_array( 'product', $pt, true ) ) ) ) {
			return $search;
		}

		global $wpdb;
		$parsed = lcs_parse_search( $q->get( 's' ) );
		$taxes  = "'product_tag','product_cat','lcs_location'";
		$parts  = array();
		foreach ( $parsed['words'] as $word ) {
			$like    = '%' . $wpdb->esc_like( $word ) . '%';
			$parts[] = $wpdb->prepare(
				"({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s OR {$wpdb->posts}.post_content LIKE %s OR {$wpdb->posts}.ID IN (
					SELECT tr.object_id FROM {$wpdb->term_relationships} tr
					INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
					INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
					WHERE tt.taxonomy IN ({$taxes}) AND t.name LIKE %s
				))", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names and fixed taxonomy list.
				$like,
				$like,
				$like,
				$like
			);
		}
		$sql = $parts ? ' AND (' . implode( ' AND ', $parts ) . ')' : '';
		if ( ! is_user_logged_in() ) {
			$sql .= " AND ({$wpdb->posts}.post_password = '')";
		}
		return $sql;
	},
	20,
	2
);

add_filter(
	'loop_shop_per_page',
	function () {
		return 36;
	},
	20
);

/**
 * A plain WordPress search (no post_type) becomes a product search.
 */
add_action(
	'template_redirect',
	function () {
		if ( is_search() && ! is_admin() && empty( $_GET['post_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect(
				add_query_arg(
					array(
						's'         => rawurlencode( get_search_query( false ) ),
						'post_type' => 'product',
					),
					home_url( '/' )
				)
			);
			exit;
		}
	},
	5
);
