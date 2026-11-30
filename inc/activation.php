<?php
/**
 * One-time setup when the theme is activated: launch categories, filter terms, starter pages (as drafts),
 * WooCommerce account/checkout options, Asset Manager role, rewrite flush (My Assets endpoint).
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_switch_theme', 'lcs_activate' );
function lcs_activate() {
	lcs_register_taxonomies();
	delete_option( 'lcs_terms_version' );
	lcs_maybe_seed_terms();

	if ( taxonomy_exists( 'product_cat' ) ) {
		foreach ( lcs_launch_categories() as $slug => $name ) {
			if ( ! term_exists( $slug, 'product_cat' ) ) {
				wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
			}
		}
	}

	lcs_seed_pages();

	if ( lcs_wc_active() ) {
		update_option( 'woocommerce_enable_guest_checkout', 'yes' );
		update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
		update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
		update_option( 'woocommerce_registration_generate_password', 'yes' );
		update_option( 'woocommerce_default_catalog_orderby', 'date' );
		update_option( 'woocommerce_cart_redirect_after_add', 'no' );
	}

	lcs_register_roles();
	flush_rewrite_rules();
}

/**
 * Future VA / assistant role: can manage assets and their terms, nothing else.
 */
function lcs_register_roles() {
	if ( get_role( 'lcs_asset_manager' ) ) {
		return;
	}
	add_role(
		'lcs_asset_manager',
		__( 'Asset Manager', 'lowcountry-stock' ),
		array(
			'read'                      => true,
			'upload_files'              => true,
			'view_admin_dashboard'      => true,
			'edit_product'              => true,
			'read_product'              => true,
			'delete_product'            => true,
			'edit_products'             => true,
			'edit_others_products'      => true,
			'edit_published_products'   => true,
			'edit_private_products'     => true,
			'publish_products'          => true,
			'read_private_products'     => true,
			'delete_products'           => true,
			'delete_published_products' => true,
			'manage_product_terms'      => true,
			'edit_product_terms'        => true,
			'assign_product_terms'      => true,
		)
	);
}

/**
 * Starter pages, created as DRAFTS so nothing unapproved goes public.
 */
function lcs_seed_pages() {
	$pages = array(
		'license' => array(
			'title'   => 'License Terms',
			'content' => lcs_license_page_content(),
		),
		'faq'     => array(
			'title'   => 'FAQ',
			'content' => lcs_faq_page_content(),
		),
		'about'   => array(
			'title'   => 'About',
			'content' => "<!-- wp:paragraph -->\n<p>[Kathleen's story: who shoots Lowcountry Stock, where, and why.]</p>\n<!-- /wp:paragraph -->",
		),
		'contact' => array(
			'title'   => 'Contact',
			'content' => "<!-- wp:paragraph -->\n<p>Questions about licensing, custom shoots, or a download? Email <a href=\"mailto:hello@lowcountrystock.com\">hello@lowcountrystock.com</a>.</p>\n<!-- /wp:paragraph -->",
		),
	);
	foreach ( $pages as $slug => $page ) {
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			$id = $existing->ID;
		} else {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_name'    => $slug,
					'post_title'   => $page['title'],
					'post_content' => $page['content'],
				)
			);
		}
		if ( 'license' === $slug && $id && ! is_wp_error( $id ) && ! (int) lcs_setting( 'license_page_id' ) ) {
			$opts                    = get_option( 'lcs_settings', array() );
			$opts                    = is_array( $opts ) ? $opts : array();
			$opts['license_page_id'] = (int) $id;
			update_option( 'lcs_settings', $opts );
		}
	}
}

function lcs_license_page_content() {
	$h = static function ( $text ) {
		return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$text}</h2>\n<!-- /wp:heading -->\n";
	};
	$p = static function ( $text ) {
		return "<!-- wp:paragraph -->\n<p>{$text}</p>\n<!-- /wp:paragraph -->\n";
	};
	$l = static function ( array $items ) {
		$li = '';
		foreach ( $items as $item ) {
			$li .= "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->\n";
		}
		return "<!-- wp:list -->\n<ul class=\"wp-block-list\">{$li}</ul>\n<!-- /wp:list -->\n";
	};

	return $p( '<strong>DRAFT, pending Kathleen\'s approval. Replace with the final adapted terms before publishing this page.</strong>' )
		. $p( 'Every Lowcountry Stock photo and video is licensed, not sold. Your purchase gives you a non-exclusive, royalty-free right to use the file under the license you chose. Copyright stays with Lowcountry Stock.' )
		. $h( 'Standard License' )
		. $p( 'For most business and personal uses:' )
		. $l( array( 'Websites, blogs, and social media', 'Real estate listings, brochures, and presentations', 'Digital and print advertising and marketing', 'Editorial and personal projects' ) )
		. $h( 'Extended Commercial License' )
		. $p( 'Everything in the Standard License, plus:' )
		. $l( array( 'Merchandise and products for resale (prints, apparel, home goods)', 'Print-on-demand items', 'Templates and designs where the asset is a main part of the value', '[Broadcast / large-campaign uses: confirm with Kathleen]' ) )
		. $h( 'Not allowed under either license' )
		. $l( array( 'Reselling, sharing, or redistributing the file itself, alone or in collections, including on other stock sites', 'Sublicensing or transferring the license to someone else', 'Use in trademarks, logos, or anything that claims ownership of the image', 'Unlawful, defamatory, or misleading uses' ) )
		. $h( 'Exclusive rights and custom requests' )
		. $p( 'Licenses are non-exclusive. For exclusive use, buyouts, or custom shoots, please contact us.' );
}

function lcs_faq_page_content() {
	$qa  = array(
		'What do I get when I buy?'                => 'The full-resolution original file, with no watermark, available to download right after checkout.',
		'Which license do I need?'                 => 'The Standard License covers websites, social media, marketing, listings, and presentations. Choose the Extended Commercial License if the asset will be part of a product you sell, like prints, merchandise, or print-on-demand.',
		'Do I need an account?'                    => 'No, guest checkout works. Your download links arrive by email. With an account you can re-download everything from My Assets at any time.',
		'Can I download again later?'              => 'Yes. Your links don\'t expire. Use the link in your order email or sign in to My Assets.',
		'Why do previews have a watermark?'        => 'Previews are watermarked and reduced in size to protect the work. Your purchased download has no watermark.',
	);
	$out = '';
	foreach ( $qa as $q => $a ) {
		$out .= "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">{$q}</h3>\n<!-- /wp:heading -->\n<!-- wp:paragraph -->\n<p>{$a}</p>\n<!-- /wp:paragraph -->\n";
	}
	return $out;
}
