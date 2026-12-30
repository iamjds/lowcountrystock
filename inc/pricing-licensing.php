<?php
/**
 * Licensing + pricing (confirmed by Kathleen, Dec 29, 2026): three licenses on every photo and video,
 * chosen on the product page, and the license sets the price.
 *
 * Price model: per-asset custom price for that license, OR the default for the media type (photo/video) and
 * license from Stock Settings. There are no Standard/Premium classes and no drone surcharge.
 * The WooCommerce regular price is kept in sync with the lowest license price ("From $19") so sorting works.
 *
 * License keys are stored on cart lines and orders, so never rename them. The names buyers see are settings.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

/**
 * License tiers in display order: name, tagline, bullet summary, and an optional "not included" note.
 */
function lcs_licenses() {
	$out = array();
	foreach ( lcs_license_keys() as $key ) {
		$out[ $key ] = array(
			'name'    => (string) lcs_setting( "license_{$key}_name" ),
			'tagline' => (string) lcs_setting( "license_{$key}_tagline" ),
			'summary' => array_values( array_filter( array_map( 'trim', explode( "\n", (string) lcs_setting( "license_{$key}_summary" ) ) ) ) ),
			'note'    => (string) lcs_setting( "license_{$key}_note" ),
		);
	}
	return $out;
}

/**
 * License used when none was chosen. It's the lowest tier, so it matches the "From" price.
 */
function lcs_default_license() {
	return lcs_license_keys()[0];
}

/**
 * Post meta key holding an asset's custom price for each license.
 */
function lcs_price_override_keys() {
	return array(
		'social'   => '_lcs_social_override',
		'standard' => '_lcs_price_override',
		'extended' => '_lcs_extended_override',
	);
}

/**
 * Default price for a media type and license.
 *
 * @param string $resource_type image|video.
 * @param string $license       License key.
 */
function lcs_default_price( $resource_type, $license ) {
	$media = 'video' === $resource_type ? 'video' : 'photo';
	return round( (float) lcs_setting( "price_{$media}_{$license}" ), 2 );
}

/**
 * Custom price set on one asset for one license (0 when it uses the default).
 */
function lcs_price_override( $product_id, $license ) {
	$override = (float) get_post_meta( $product_id, lcs_price_override_keys()[ $license ], true );
	return $override > 0 ? round( $override, 2 ) : 0.0;
}

function lcs_has_custom_price( $product_id ) {
	foreach ( lcs_license_keys() as $license ) {
		if ( lcs_price_override( $product_id, $license ) > 0 ) {
			return true;
		}
	}
	return false;
}

function lcs_license_price( $product_id, $license ) {
	if ( ! in_array( $license, lcs_license_keys(), true ) ) {
		$license = lcs_default_license();
	}
	$override = lcs_price_override( $product_id, $license );
	return $override > 0 ? $override : lcs_default_price( lcs_asset( $product_id )['resource_type'], $license );
}

/**
 * Lowest price an asset can be bought for.
 */
function lcs_from_price( $product_id ) {
	$prices = array();
	foreach ( lcs_license_keys() as $license ) {
		$prices[] = lcs_license_price( $product_id, $license );
	}
	return min( $prices );
}

function lcs_from_price_html( $product_id ) {
	return '<span class="lcs-from">' . esc_html__( 'From', 'lowcountry-stock' ) . '</span> ' . wc_price( lcs_from_price( $product_id ) );
}

function lcs_license_terms_url() {
	$page_id = (int) lcs_setting( 'license_page_id' );
	return ( $page_id && 'publish' === get_post_status( $page_id ) ) ? get_permalink( $page_id ) : '';
}

/**
 * Preview link to the unpublished License Terms page, for people who can edit it ('' for everyone else).
 */
function lcs_license_draft_url() {
	$page_id = (int) lcs_setting( 'license_page_id' );
	if ( ! $page_id || 'draft' !== get_post_status( $page_id ) || ! current_user_can( 'edit_post', $page_id ) ) {
		return '';
	}
	return (string) get_preview_post_link( $page_id );
}

/**
 * Keep the WooCommerce product in the asset shape: simple, virtual, sold individually, priced at the lowest license.
 */
function lcs_sync_product( $product_id ) {
	$product = wc_get_product( $product_id );
	if ( ! $product ) {
		return;
	}
	$product->set_regular_price( wc_format_decimal( lcs_from_price( $product_id ) ) );
	$product->set_sale_price( '' );
	$product->set_virtual( true );
	$product->set_downloadable( false );
	$product->set_sold_individually( true );
	$product->set_manage_stock( false );
	$product->set_stock_status( 'instock' );
	$product->save();
}

/**
 * When the default prices change, update the stored WooCommerce price on every asset. Runs in the background
 * in batches (Action Scheduler ships with WooCommerce). Buyers see new prices immediately either way; the
 * stored price only drives sorting and structured data.
 */
function lcs_queue_price_sync( $page = 1 ) {
	if ( function_exists( 'as_enqueue_async_action' ) ) {
		as_enqueue_async_action( 'lcs_sync_prices', array( (int) $page ), 'lowcountry-stock' );
	} else {
		do_action( 'lcs_sync_prices', (int) $page );
	}
}

add_action(
	'lcs_sync_prices',
	function ( $page ) {
		$per_page = 50;
		$ids      = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'posts_per_page' => $per_page,
				'paged'          => max( 1, (int) $page ),
			)
		);
		foreach ( $ids as $id ) {
			if ( (float) get_post_meta( $id, '_regular_price', true ) !== lcs_from_price( $id ) ) {
				lcs_sync_product( $id );
			}
		}
		if ( count( $ids ) === $per_page ) {
			lcs_queue_price_sync( (int) $page + 1 );
		}
	}
);

function lcs_settings_prices( $settings ) {
	$settings = array_merge( lcs_settings_defaults(), is_array( $settings ) ? $settings : array() );
	$out      = array();
	foreach ( lcs_license_keys() as $license ) {
		$out[] = (float) $settings[ "price_photo_{$license}" ];
		$out[] = (float) $settings[ "price_video_{$license}" ];
	}
	return $out;
}

add_action(
	'update_option_lcs_settings',
	function ( $old, $new ) {
		if ( lcs_settings_prices( $old ) !== lcs_settings_prices( $new ) ) {
			lcs_queue_price_sync();
		}
	},
	10,
	2
);

add_action(
	'add_option_lcs_settings',
	function ( $option, $new ) {
		if ( lcs_settings_prices( array() ) !== lcs_settings_prices( $new ) ) {
			lcs_queue_price_sync();
		}
	},
	10,
	2
);

/**
 * WooCommerce's Quick Edit and Bulk Edit can write a price of their own. Put the asset price back.
 */
add_action( 'woocommerce_product_quick_edit_save', 'lcs_resync_after_inline_edit' );
add_action( 'woocommerce_product_bulk_edit_save', 'lcs_resync_after_inline_edit' );
function lcs_resync_after_inline_edit( $product ) {
	lcs_sync_product( $product->get_id() );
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
 * Catalog price display: "From $49". Admin list shows every license price.
 */
add_filter(
	'woocommerce_get_price_html',
	function ( $html, $product ) {
		if ( ! $product instanceof WC_Product ) {
			return $html;
		}
		$id = $product->get_id();
		if ( is_admin() && ! wp_doing_ajax() ) {
			$prices = array();
			foreach ( lcs_license_keys() as $license ) {
				$prices[] = wc_price( lcs_license_price( $id, $license ) );
			}
			$note = lcs_has_custom_price( $id ) ? '<br><span class="lcs-pill">' . esc_html__( 'Custom price', 'lowcountry-stock' ) . '</span>' : '';
			return implode( ' / ', $prices ) . $note;
		}
		return lcs_from_price_html( $id );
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
		$license = isset( $_REQUEST['lcs_license'] ) ? sanitize_key( wp_unslash( $_REQUEST['lcs_license'] ) ) : lcs_default_license(); // phpcs:ignore WordPress.Security.NonceVerification -- WooCommerce add-to-cart has no nonce.
		if ( ! isset( lcs_licenses()[ $license ] ) ) {
			$license = lcs_default_license();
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
			$license = isset( $item['lcs_license'] ) ? $item['lcs_license'] : lcs_default_license();
			$item['data']->set_price( lcs_license_price( $item['product_id'], $license ) );
		}
	},
	20
);

add_filter(
	'woocommerce_get_item_data',
	function ( $data, $item ) {
		$licenses = lcs_licenses();
		$license  = isset( $item['lcs_license'], $licenses[ $item['lcs_license'] ] ) ? $item['lcs_license'] : lcs_default_license();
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
		$license  = isset( $values['lcs_license'], $licenses[ $values['lcs_license'] ] ) ? $values['lcs_license'] : lcs_default_license();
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
			return isset( $item['lcs_license'] ) ? $item['lcs_license'] : lcs_default_license();
		}
	}
	return '';
}
