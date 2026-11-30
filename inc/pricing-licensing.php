<?php
/**
 * Pricing classes + two-tier licensing (Sep 16, 2026 decision: Standard License + Extended Commercial License,
 * both on every asset, chosen on the product page, license changes price).
 *
 * Price model: Standard price = per-asset override OR pricing-class default.
 *              Extended price = per-asset override OR Standard × multiplier (or + flat uplift).
 * The WooCommerce regular price is kept in sync with the Standard price so sorting/price filters work.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

function lcs_pricing_classes() {
	return array(
		'standard_photo' => array(
			'label' => __( 'Standard Photo', 'lowcountry-stock' ),
			'media' => 'image',
			'price' => (float) lcs_setting( 'price_standard_photo' ),
		),
		'premium_photo'  => array(
			'label' => __( 'Premium Photo', 'lowcountry-stock' ),
			'media' => 'image',
			'price' => (float) lcs_setting( 'price_premium_photo' ),
		),
		'standard_video' => array(
			'label' => __( 'Standard Video', 'lowcountry-stock' ),
			'media' => 'video',
			'price' => (float) lcs_setting( 'price_standard_video' ),
		),
		'premium_video'  => array(
			'label' => __( 'Premium Video', 'lowcountry-stock' ),
			'media' => 'video',
			'price' => (float) lcs_setting( 'price_premium_video' ),
		),
	);
}

function lcs_pricing_class( $product_id ) {
	$class = (string) get_post_meta( $product_id, '_lcs_pricing_class', true );
	return isset( lcs_pricing_classes()[ $class ] ) ? $class : '';
}

function lcs_suggest_pricing_class( $product_id ) {
	$a = lcs_asset( $product_id );
	return $a['is_video'] ? 'standard_video' : 'standard_photo';
}

function lcs_standard_price( $product_id ) {
	$override = (float) get_post_meta( $product_id, '_lcs_price_override', true );
	if ( $override > 0 ) {
		return round( $override, 2 );
	}
	$class   = lcs_pricing_class( $product_id ) ? lcs_pricing_class( $product_id ) : lcs_suggest_pricing_class( $product_id );
	$classes = lcs_pricing_classes();
	return round( (float) $classes[ $class ]['price'], 2 );
}

function lcs_extended_price( $product_id ) {
	$override = (float) get_post_meta( $product_id, '_lcs_extended_override', true );
	if ( $override > 0 ) {
		return round( $override, 2 );
	}
	$standard = lcs_standard_price( $product_id );
	$amount   = (float) lcs_setting( 'extended_amount' );
	if ( 'flat' === lcs_setting( 'extended_mode' ) ) {
		return round( $standard + max( 0, $amount ), 2 );
	}
	return (float) round( $standard * max( 1, $amount ) );
}

/**
 * License tiers with display name and bullet summary.
 */
function lcs_licenses() {
	$split = static function ( $text ) {
		return array_values( array_filter( array_map( 'trim', explode( "\n", (string) $text ) ) ) );
	};
	return array(
		'standard' => array(
			'name'    => (string) lcs_setting( 'license_standard_name' ),
			'summary' => $split( lcs_setting( 'license_standard_summary' ) ),
		),
		'extended' => array(
			'name'    => (string) lcs_setting( 'license_extended_name' ),
			'summary' => $split( lcs_setting( 'license_extended_summary' ) ),
		),
	);
}

function lcs_license_price( $product_id, $license ) {
	return 'extended' === $license ? lcs_extended_price( $product_id ) : lcs_standard_price( $product_id );
}

function lcs_license_terms_url() {
	$page_id = (int) lcs_setting( 'license_page_id' );
	return ( $page_id && 'publish' === get_post_status( $page_id ) ) ? get_permalink( $page_id ) : '';
}

/**
 * Keep the WooCommerce product in the asset shape: simple, virtual, sold individually, priced at Standard.
 */
function lcs_sync_product( $product_id ) {
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return;
	}
	$product->set_regular_price( wc_format_decimal( lcs_standard_price( $product_id ) ) );
	$product->set_sale_price( '' );
	$product->set_virtual( true );
	$product->set_downloadable( false );
	$product->set_sold_individually( true );
	$product->set_manage_stock( false );
	$product->set_stock_status( 'instock' );
	$product->save();
}

/**
 * Only assets with an uploaded master can be bought.
 */
add_filter(
	'woocommerce_is_purchasable',
	function ( $purchasable, $product ) {
		if ( ! $product instanceof WC_Product ) {
			return $purchasable;
		}
		return $purchasable && '' !== (string) get_post_meta( $product->get_id(), '_lcs_public_id', true );
	},
	10,
	2
);

/**
 * Catalog price display: "From $49". Admin list shows both tiers.
 */
add_filter(
	'woocommerce_get_price_html',
	function ( $html, $product ) {
		if ( ! $product instanceof WC_Product ) {
			return $html;
		}
		$id = $product->get_id();
		if ( is_admin() && ! wp_doing_ajax() ) {
			return wc_price( lcs_standard_price( $id ) ) . ' <span class="description">/ ' . wc_price( lcs_extended_price( $id ) ) . ' ext.</span>';
		}
		return '<span class="lcs-from">' . esc_html__( 'From', 'lowcountry-stock' ) . '</span> ' . wc_price( lcs_standard_price( $id ) );
	},
	10,
	2
);

/* ------------------------------------------------------------------ *
 * Cart
 * ------------------------------------------------------------------ */

/**
 * Store the chosen license on the cart line. Choosing a different license for an asset already in the
 * cart replaces that line (one license per asset per order).
 */
add_filter(
	'woocommerce_add_cart_item_data',
	function ( $data, $product_id ) {
		$license = isset( $_REQUEST['lcs_license'] ) ? sanitize_key( wp_unslash( $_REQUEST['lcs_license'] ) ) : 'standard'; // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce add-to-cart has no nonce.
		if ( ! isset( lcs_licenses()[ $license ] ) ) {
			$license = 'standard';
		}
		$data['lcs_license'] = $license;

		if ( WC()->cart ) {
			foreach ( WC()->cart->get_cart() as $key => $item ) {
				if ( (int) $item['product_id'] === (int) $product_id && ( isset( $item['lcs_license'] ) ? $item['lcs_license'] : '' ) !== $license ) {
					WC()->cart->remove_cart_item( $key );
					wc_add_notice( __( 'We updated the license for that asset in your cart.', 'lowcountry-stock' ), 'notice' );
				}
			}
		}
		return $data;
	},
	10,
	2
);

add_action(
	'woocommerce_before_calculate_totals',
	function ( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			$license = isset( $item['lcs_license'] ) ? $item['lcs_license'] : 'standard';
			$item['data']->set_price( lcs_license_price( $item['product_id'], $license ) );
		}
	},
	20
);

add_filter(
	'woocommerce_get_item_data',
	function ( $data, $item ) {
		$licenses = lcs_licenses();
		$license  = isset( $item['lcs_license'], $licenses[ $item['lcs_license'] ] ) ? $item['lcs_license'] : 'standard';
		$data[]   = array(
			'key'   => __( 'License', 'lowcountry-stock' ),
			'value' => $licenses[ $license ]['name'],
		);
		return $data;
	},
	10,
	2
);

add_action(
	'woocommerce_checkout_create_order_line_item',
	function ( $item, $cart_item_key, $values ) {
		$licenses = lcs_licenses();
		$license  = isset( $values['lcs_license'], $licenses[ $values['lcs_license'] ] ) ? $values['lcs_license'] : 'standard';
		$item->add_meta_data( '_lcs_license', $license, true );
		$item->add_meta_data( __( 'License', 'lowcountry-stock' ), $licenses[ $license ]['name'], true );
		$public_id = (string) get_post_meta( $values['product_id'], '_lcs_public_id', true );
		if ( $public_id ) {
			$item->add_meta_data( '_lcs_public_id_at_purchase', $public_id, true );
		}
	},
	10,
	3
);

add_filter(
	'woocommerce_hidden_order_itemmeta',
	function ( $hidden ) {
		return array_merge( $hidden, array( '_lcs_license', '_lcs_public_id_at_purchase', '_lcs_download_count', '_lcs_last_download' ) );
	}
);

/**
 * "Buy now" goes straight to checkout.
 */
add_filter(
	'woocommerce_add_to_cart_redirect',
	function ( $url ) {
		if ( ! empty( $_REQUEST['lcs_buy_now'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return wc_get_checkout_url();
		}
		return $url;
	}
);

/**
 * Cloudinary thumbnails wherever WooCommerce renders a product image (cart, mini-cart, admin list, emails).
 */
add_filter(
	'woocommerce_product_get_image',
	function ( $image, $product ) {
		if ( ! $product instanceof WC_Product ) {
			return $image;
		}
		$thumb = lcs_asset_url( $product->get_id(), 'thumb' );
		if ( ! $thumb ) {
			return $image;
		}
		return sprintf( '<img src="%s" alt="%s" class="attachment-woocommerce_thumbnail lcs-wc-thumb" loading="lazy" decoding="async" style="object-fit:cover;aspect-ratio:1/1">', esc_url( $thumb ), esc_attr( $product->get_name() ) );
	},
	10,
	2
);

/**
 * Cart/Checkout blocks thumbnails (Store API).
 */
add_filter(
	'woocommerce_store_api_cart_item_images',
	function ( $images, $cart_item ) {
		$thumb = lcs_asset_url( $cart_item['product_id'], 'thumb' );
		if ( ! $thumb ) {
			return $images;
		}
		return array(
			(object) array(
				'id'        => 0,
				'src'       => $thumb,
				'thumbnail' => $thumb,
				'srcset'    => '',
				'sizes'     => '',
				'name'      => get_the_title( $cart_item['product_id'] ),
				'alt'       => get_the_title( $cart_item['product_id'] ),
			),
		);
	},
	10,
	2
);

/**
 * License currently in the cart for an asset ('' if none).
 */
function lcs_cart_license_for( $product_id ) {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return '';
	}
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( (int) $item['product_id'] === (int) $product_id ) {
			return isset( $item['lcs_license'] ) ? $item['lcs_license'] : 'standard';
		}
	}
	return '';
}
