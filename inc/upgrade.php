<?php
/**
 * One-time data updates for sites that already ran an earlier version of the theme.
 *
 * Changing a default in code doesn't reach a site where Stock Settings was saved or the starter pages were
 * created. This brings those along, and only touches values that still match what an earlier version wrote.
 * Anything edited by hand is left alone. To add a step, bump LCS_DATA_VERSION in functions.php and guard the step
 * with its own version check, so earlier steps never run twice on the same site.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'lcs_maybe_upgrade', 30 );
function lcs_maybe_upgrade() {
	$from = (int) get_option( 'lcs_data_version', 0 );
	if ( $from >= (int) LCS_DATA_VERSION ) {
		return;
	}
	if ( $from < 2 ) {
		lcs_upgrade_three_licenses();
	}
	update_option( 'lcs_data_version', LCS_DATA_VERSION );
}

/**
 * Version 2 (Phase 3): three licenses and photo/video default prices replace two licenses and pricing classes.
 */
function lcs_upgrade_three_licenses() {
	$settings = get_option( 'lcs_settings', array() );
	if ( is_array( $settings ) && $settings ) {
		$updated    = $settings;
		$old_values = array(
			'license_standard_name'    => 'Standard License',
			'license_standard_summary' => "Websites, social media, and digital marketing\nReal estate listings and presentations\nPrint marketing and advertising\nEditorial and personal projects",
			'license_extended_summary' => "Everything in the Standard License\nProducts and merchandise for resale\nPrint-on-demand and physical goods\nBroadcast, film, and large-scale campaigns",
		);
		foreach ( $old_values as $key => $old ) {
			if ( isset( $updated[ $key ] ) && trim( str_replace( "\r\n", "\n", $updated[ $key ] ) ) === $old ) {
				unset( $updated[ $key ] ); // Fall back to the new default.
			}
		}
		foreach ( array( 'price_standard_photo', 'price_premium_photo', 'price_standard_video', 'price_premium_video', 'extended_mode', 'extended_amount' ) as $key ) {
			unset( $updated[ $key ] );
		}
		if ( $updated !== $settings ) {
			update_option( 'lcs_settings', $updated );
		}
	}

	// Starter pages: replace the wording only on drafts nobody has edited (matched by a hash of the old text).
	lcs_refresh_starter_page( 'license', '8bd3f5e7f51cc5880c0f524b7443df4a', lcs_license_page_content() );
	lcs_refresh_starter_page( 'faq', '12b56ea8f5c5db8ecc4ac1681e5c0839', lcs_faq_page_content() );

	foreach ( lcs_starter_search_words() as $word ) {
		if ( ! term_exists( $word, 'product_tag' ) ) {
			wp_insert_term( $word, 'product_tag' );
		}
	}

	lcs_queue_price_sync();
}

function lcs_refresh_starter_page( $slug, $old_hash, $content ) {
	$page = get_page_by_path( $slug );
	if ( ! $page || 'draft' !== $page->post_status || md5( trim( str_replace( "\r\n", "\n", $page->post_content ) ) ) !== $old_hash ) {
		return;
	}
	wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => wp_slash( $content ),
		)
	);
}
