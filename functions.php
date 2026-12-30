<?php
/**
 * Lowcountry Stock theme bootstrap.
 *
 * Module map (see README.md for the full phase mapping):
 *   inc/settings.php           Stock Settings screen + lcs_setting() getter
 *   inc/cloudinary.php         Cloudinary signing, signed delivery URLs, Admin/Upload API calls
 *   inc/taxonomies.php         Filter taxonomies (media type, orientation, resolution, drone) + plain-language labels
 *   inc/asset-meta.php         Asset record helpers, technical-value derivation, publish checklist
 *   inc/setup.php              Theme supports, menus, assets, head tags
 *   inc/template-tags.php      Rendering helpers used by templates
 *   inc/activation.php         Seed categories/terms/pages/role on theme activation
 *   inc/pricing-licensing.php  Default + custom prices, three licenses, cart/order logic (WooCommerce)
 *   inc/upgrade.php            One-time data updates when a deployed site gets a new version (WooCommerce)
 *   inc/admin-editor.php       Asset Upload Checklist editor, AJAX upload endpoints      (WooCommerce)
 *   inc/delivery.php           Verified downloads, emails, My Assets account page       (WooCommerce)
 *   inc/search.php             Natural search across tags/categories + catalog filters  (WooCommerce)
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

define( 'LCS_VERSION', '1.1.0' );
define( 'LCS_TERMS_VERSION', '1' );
define( 'LCS_DATA_VERSION', '2' );
define( 'LCS_DIR', get_template_directory() );
define( 'LCS_URI', get_template_directory_uri() );

require LCS_DIR . '/inc/settings.php';
require LCS_DIR . '/inc/cloudinary.php';
require LCS_DIR . '/inc/taxonomies.php';
require LCS_DIR . '/inc/asset-meta.php';
require LCS_DIR . '/inc/setup.php';
require LCS_DIR . '/inc/template-tags.php';
require LCS_DIR . '/inc/activation.php';

/**
 * Whether WooCommerce is active. Theme functions.php loads after plugins, so this is reliable here.
 */
function lcs_wc_active() {
	return class_exists( 'WooCommerce' );
}

if ( lcs_wc_active() ) {
	require LCS_DIR . '/inc/pricing-licensing.php';
	require LCS_DIR . '/inc/admin-editor.php';
	require LCS_DIR . '/inc/delivery.php';
	require LCS_DIR . '/inc/search.php';
	require LCS_DIR . '/inc/upgrade.php';
} else {
	add_action(
		'admin_notices',
		function () {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			echo '<div class="notice notice-error"><p><strong>Lowcountry Stock:</strong> ' .
				esc_html__( 'This theme requires WooCommerce. Install and activate WooCommerce to enable the asset catalog, licensing, checkout, and downloads.', 'lowcountry-stock' ) .
				'</p></div>';
		}
	);
}
