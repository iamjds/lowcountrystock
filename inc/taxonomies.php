<?php
/**
 * Taxonomy model (Phase 1 rule):
 *   Categories  = WooCommerce product_cat  → visible browse/navigation ("Browse Categories")
 *   Tags        = WooCommerce product_tag  → internal search words ("Search Words"), not shown as navigation
 *   Attributes  = lcs_* taxonomies below   → visible filters, auto-assigned from the uploaded file
 *   Location    = lcs_location             → optional place names, searchable and shown on the asset page
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Customer-facing filters, in display order. "param" is the GET parameter used on catalog URLs.
 */
function lcs_filter_taxonomies() {
	return array(
		'lcs_media_type'  => array(
			'label' => __( 'Media type', 'lowcountry-stock' ),
			'param' => 'media',
			'any'   => __( 'Photos & videos', 'lowcountry-stock' ),
		),
		'lcs_orientation' => array(
			'label' => __( 'Orientation', 'lowcountry-stock' ),
			'param' => 'orientation',
			'any'   => __( 'Any orientation', 'lowcountry-stock' ),
		),
		'lcs_resolution'  => array(
			'label' => __( 'Resolution', 'lowcountry-stock' ),
			'param' => 'resolution',
			'any'   => __( 'Any resolution', 'lowcountry-stock' ),
		),
		'lcs_capture'     => array(
			'label' => __( 'Drone', 'lowcountry-stock' ),
			'param' => 'capture',
			'any'   => __( 'Drone & ground', 'lowcountry-stock' ),
		),
	);
}

/**
 * Fixed filter terms. Resolution slugs are prefixed by media type so the filter bar can show only the
 * relevant set once a media type is chosen.
 */
function lcs_seed_term_definitions() {
	return array(
		'lcs_media_type'  => array(
			'photo' => 'Photos',
			'video' => 'Videos',
		),
		'lcs_orientation' => array(
			'landscape' => 'Landscape',
			'portrait'  => 'Portrait',
			'square'    => 'Square',
		),
		'lcs_resolution'  => array(
			'photo-40mp'  => '40+ MP',
			'photo-20mp'  => '20–40 MP',
			'photo-12mp'  => '12–20 MP',
			'photo-small' => 'Under 12 MP',
			'video-8k'    => '8K',
			'video-4k'    => '4K Ultra HD',
			'video-2k'    => '2.7K / QHD',
			'video-1080p' => '1080p Full HD',
			'video-720p'  => '720p HD',
			'video-sd'    => 'Under HD',
		),
		'lcs_capture'     => array(
			'drone'  => 'Drone / aerial',
			'ground' => 'Ground-level',
		),
	);
}

/**
 * Launch browse categories (confirmed Aug 12, 2026).
 */
function lcs_launch_categories() {
	return array(
		'marsh'             => 'Marsh',
		'beach'             => 'Beach',
		'downtown-historic' => 'Downtown / Historic',
		'wildlife'          => 'Wildlife',
		'waterways'         => 'Waterways',
		'landscapes'        => 'Landscapes',
	);
}

/**
 * Starter search words from Kathleen's list of real customer searches (Sep 21, 2026). They're suggested as she
 * types in the Search Words box. Nothing is assigned to an asset automatically.
 */
function lcs_starter_search_words() {
	return array( 'marsh', 'sunrise', 'sunset', 'lowcountry landscape', 'wildlife', 'dock', 'birds', 'Spanish moss', 'beach', 'coastal lifestyle', 'lowcountry', 'waterways', 'dolphin', 'oyster bed', 'tidal creek', 'heron', 'egret', 'spoonbill', 'live oak' );
}

add_action( 'init', 'lcs_register_taxonomies', 5 );
function lcs_register_taxonomies() {
	$caps = array(
		'manage_terms' => 'manage_product_terms',
		'edit_terms'   => 'edit_product_terms',
		'delete_terms' => 'delete_product_terms',
		'assign_terms' => 'assign_product_terms',
	);

	foreach ( lcs_filter_taxonomies() as $tax => $def ) {
		register_taxonomy(
			$tax,
			array( 'product' ),
			array(
				'label'        => $def['label'],
				'public'       => false,
				'show_ui'      => false,
				'show_in_rest' => false,
				'hierarchical' => false,
				'query_var'    => false,
				'rewrite'      => false,
				'capabilities' => $caps,
			)
		);
	}

	register_taxonomy(
		'lcs_location',
		array( 'product' ),
		array(
			'labels'             => array(
				'name'                       => __( 'Location', 'lowcountry-stock' ),
				'singular_name'              => __( 'Location', 'lowcountry-stock' ),
				'menu_name'                  => __( 'Locations', 'lowcountry-stock' ),
				'add_new_item'               => __( 'Add new location', 'lowcountry-stock' ),
				'separate_items_with_commas' => __( 'Optional: town, island, or landmark, e.g. Folly Beach, Shem Creek, Rainbow Row.', 'lowcountry-stock' ),
				'choose_from_most_used'      => __( 'Choose from locations used before', 'lowcountry-stock' ),
			),
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_admin_column'  => true,
			'show_in_quick_edit' => true,
			'show_in_rest'       => false,
			'hierarchical'       => false,
			'query_var'          => false,
			'rewrite'            => false,
			'capabilities'       => $caps,
		)
	);
}

add_action( 'init', 'lcs_maybe_seed_terms', 20 );
function lcs_maybe_seed_terms() {
	if ( get_option( 'lcs_terms_version' ) === LCS_TERMS_VERSION ) {
		return;
	}
	foreach ( lcs_seed_term_definitions() as $tax => $terms ) {
		foreach ( $terms as $slug => $name ) {
			if ( ! term_exists( $slug, $tax ) ) {
				wp_insert_term( $name, $tax, array( 'slug' => $slug ) );
			}
		}
	}
	update_option( 'lcs_terms_version', LCS_TERMS_VERSION );
}

/**
 * Plain-language labels for Kathleen (Phase 1: "don't assume she understands WooCommerce taxonomy language").
 */
add_filter(
	'woocommerce_taxonomy_args_product_cat',
	function ( $args ) {
		$args['labels']['name']      = __( 'Browse Categories', 'lowcountry-stock' );
		$args['labels']['menu_name'] = __( 'Categories', 'lowcountry-stock' );
		return $args;
	}
);

add_filter(
	'woocommerce_taxonomy_args_product_tag',
	function ( $args ) {
		$args['labels'] = array_merge(
			(array) $args['labels'],
			array(
				'name'                       => __( 'Search Words', 'lowcountry-stock' ),
				'menu_name'                  => __( 'Search Words', 'lowcountry-stock' ),
				'singular_name'              => __( 'Search word', 'lowcountry-stock' ),
				'add_new_item'               => __( 'Add new search word', 'lowcountry-stock' ),
				'separate_items_with_commas' => __( 'Words a customer might type to find this, separated by commas, e.g. salt marsh, egret, sunrise, fog. Customers don\'t see this list. It only powers search.', 'lowcountry-stock' ),
				'choose_from_most_used'      => __( 'Choose from search words used before', 'lowcountry-stock' ),
				'not_found'                  => __( 'No search words yet.', 'lowcountry-stock' ),
			)
		);
		return $args;
	}
);
