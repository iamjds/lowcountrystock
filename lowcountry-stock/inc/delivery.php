<?php
/**
 * Post-purchase delivery.
 *
 * Download links point to a WordPress endpoint, never to Cloudinary directly. Each click re-verifies the
 * order (order key + paid status + line item), then redirects to a fresh 1-hour signed download of the
 * protected original. Links never expire and have no limit (Aug 12 decision), but the Cloudinary URL behind
 * them always does. Refunded or cancelled orders stop working automatically.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Asset line items in an order.
 *
 * @return WC_Order_Item_Product[]
 */
function lcs_order_asset_items( WC_Order $order ) {
	$items = array();
	foreach ( $order->get_items() as $item_id => $item ) {
		if ( $item instanceof WC_Order_Item_Product && get_post_meta( $item->get_product_id(), '_lcs_public_id', true ) ) {
			$items[ $item_id ] = $item;
		}
	}
	return $items;
}

function lcs_download_link( WC_Order $order, $item_id ) {
	return add_query_arg(
		array(
			'lcs_download' => (int) $item_id,
			'order'        => $order->get_id(),
			'key'          => $order->get_order_key(),
		),
		home_url( '/' )
	);
}

/**
 * Assets never need fulfilment, so paid orders complete immediately (and send the Completed email
 * containing the download links).
 */
add_filter(
	'woocommerce_order_item_needs_processing',
	function ( $needs, $product ) {
		if ( $product instanceof WC_Product && get_post_meta( $product->get_id(), '_lcs_public_id', true ) ) {
			return false;
		}
		return $needs;
	},
	10,
	2
);

add_action( 'template_redirect', 'lcs_handle_download', 1 );
function lcs_handle_download() {
	if ( empty( $_GET['lcs_download'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- authorised by the order key.
		return;
	}
	// phpcs:disable WordPress.Security.NonceVerification
	$item_id  = absint( $_GET['lcs_download'] );
	$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
	$key      = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
	// phpcs:enable

	$fail = static function ( $message, $status = 403 ) {
		wp_die(
			esc_html( $message ),
			esc_html__( 'Download unavailable', 'lowcountry-stock' ),
			array(
				'response'  => (int) $status,
				'back_link' => true,
			)
		);
	};

	$order = $order_id ? wc_get_order( $order_id ) : false;
	if ( ! $order || ! $key || ! hash_equals( (string) $order->get_order_key(), $key ) ) {
		$fail( __( 'This download link isn\'t valid. Please use the link from your order email or your account.', 'lowcountry-stock' ) );
	}
	if ( ! $order->is_paid() ) {
		$fail( __( 'This order hasn\'t been paid yet, so its downloads aren\'t available.', 'lowcountry-stock' ) );
	}
	$item = $order->get_item( $item_id );
	if ( ! $item instanceof WC_Order_Item_Product ) {
		$fail( __( 'That file isn\'t part of this order.', 'lowcountry-stock' ), 404 );
	}

	$product_id = $item->get_product_id();
	$public_id  = (string) get_post_meta( $product_id, '_lcs_public_id', true );
	$rt         = 'video' === get_post_meta( $product_id, '_lcs_resource_type', true ) ? 'video' : 'image';
	$format     = (string) get_post_meta( $product_id, '_lcs_format', true );

	if ( '' === $public_id || ! LCS_Cloudinary::is_configured() ) {
		$fail( __( 'This file is temporarily unavailable. Please contact us and we\'ll send it over right away.', 'lowcountry-stock' ), 503 );
	}

	$item->update_meta_data( '_lcs_download_count', (int) $item->get_meta( '_lcs_download_count' ) + 1 );
	$item->update_meta_data( '_lcs_last_download', time() );
	$item->save();

	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow', true );
	wp_redirect( LCS_Cloudinary::download_url( $public_id, $rt, $format ), 302 ); // phpcs:ignore WordPress.Security.SafeRedirect -- external Cloudinary host by design.
	exit;
}

/**
 * Download list for an order (HTML or plain text for emails).
 */
function lcs_render_order_downloads( WC_Order $order, $plain = false, $context = 'page' ) {
	if ( ! $order->is_paid() ) {
		return;
	}
	$items = lcs_order_asset_items( $order );
	if ( ! $items ) {
		return;
	}
	$terms_url = lcs_license_terms_url();

	if ( $plain ) {
		echo "\n" . esc_html( strtoupper( __( 'Your downloads', 'lowcountry-stock' ) ) ) . "\n\n";
		foreach ( $items as $item_id => $item ) {
			echo esc_html( $item->get_name() . ' (' . $item->get_meta( __( 'License', 'lowcountry-stock' ) ) . ')' ) . "\n" . esc_url_raw( lcs_download_link( $order, $item_id ) ) . "\n\n";
		}
		if ( $terms_url ) {
			echo esc_html__( 'License terms:', 'lowcountry-stock' ) . ' ' . esc_url_raw( $terms_url ) . "\n";
		}
		return;
	}

	$is_email = 'email' === $context;
	$cell     = $is_email ? 'padding:12px;border:1px solid #e5e5e5;text-align:left;vertical-align:middle;' : '';
	$button   = $is_email ? 'display:inline-block;padding:10px 16px;background:#245f74;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:600;' : '';
	?>
	<section class="lcs-downloads">
		<h2><?php esc_html_e( 'Your downloads', 'lowcountry-stock' ); ?></h2>
		<p><?php esc_html_e( 'Full-resolution originals, no watermark. These links stay active, so you can come back to them any time.', 'lowcountry-stock' ); ?></p>
		<table class="lcs-downloads__table shop_table" cellspacing="0" cellpadding="0" style="<?php echo $is_email ? 'width:100%;border-collapse:collapse;margin-bottom:24px;' : ''; ?>">
			<tbody>
			<?php foreach ( $items as $item_id => $item ) : ?>
				<?php $a = lcs_asset( $item->get_product_id() ); ?>
				<tr>
					<td style="<?php echo esc_attr( $cell ); ?>">
						<strong><?php echo esc_html( $item->get_name() ); ?></strong><br>
						<small>
							<?php
							echo esc_html(
								implode(
									' · ',
									array_filter(
										array(
											$item->get_meta( __( 'License', 'lowcountry-stock' ) ),
											$a['width'] ? $a['width'] . '×' . $a['height'] : '',
											strtoupper( $a['format'] ),
											lcs_format_bytes( $a['bytes'] ),
										)
									)
								)
							);
							?>
						</small>
					</td>
					<td style="<?php echo esc_attr( $cell ); ?>text-align:right;">
						<a class="button lcs-btn lcs-btn--primary" style="<?php echo esc_attr( $button ); ?>" href="<?php echo esc_url( lcs_download_link( $order, $item_id ) ); ?>"><?php esc_html_e( 'Download', 'lowcountry-stock' ); ?></a>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( $terms_url ) : ?>
			<p><small><?php esc_html_e( 'Your use of these files is covered by the', 'lowcountry-stock' ); ?> <a href="<?php echo esc_url( $terms_url ); ?>"><?php esc_html_e( 'Lowcountry Stock license terms', 'lowcountry-stock' ); ?></a>.</small></p>
		<?php endif; ?>
	</section>
	<?php
}

// Thank-you page + My Account → View order.
add_action(
	'woocommerce_order_details_before_order_table',
	function ( $order ) {
		if ( $order instanceof WC_Order ) {
			lcs_render_order_downloads( $order );
		}
	}
);

// Customer emails (Completed / Processing / Invoice). Never in admin copies.
add_action(
	'woocommerce_email_before_order_table',
	function ( $order, $sent_to_admin, $plain_text ) {
		if ( ! $sent_to_admin && $order instanceof WC_Order ) {
			lcs_render_order_downloads( $order, (bool) $plain_text, 'email' );
		}
	},
	10,
	3
);

/* ------------------------------------------------------------------ *
 * Guest checkout notice (Aug 10 decision): accounts are optional; tell guests what they do and don't get.
 * ------------------------------------------------------------------ */

function lcs_guest_checkout_notice_html() {
	$login = wc_get_page_permalink( 'myaccount' );
	return '<div class="lcs-guest-notice" role="note"><p><strong>' . esc_html__( 'Checking out as a guest?', 'lowcountry-stock' ) . '</strong> ' .
		esc_html__( 'Your download links arrive by email and stay active. Create an account to also keep your order history and re-download your files any time from My Assets.', 'lowcountry-stock' ) .
		' <a href="' . esc_url( $login ) . '">' . esc_html__( 'Sign in or create an account', 'lowcountry-stock' ) . '</a></p></div>';
}

// Classic (shortcode) checkout.
add_action(
	'woocommerce_before_checkout_form',
	function () {
		if ( ! is_user_logged_in() ) {
			echo lcs_guest_checkout_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in builder.
		}
	},
	5
);

// Block checkout (WooCommerce default).
add_filter(
	'render_block_woocommerce/checkout',
	function ( $content ) {
		return is_user_logged_in() ? $content : lcs_guest_checkout_notice_html() . $content;
	}
);

/* ------------------------------------------------------------------ *
 * My Account → My Assets (re-downloads for account holders)
 * ------------------------------------------------------------------ */

add_filter(
	'woocommerce_get_query_vars',
	function ( $vars ) {
		$vars['my-assets'] = 'my-assets';
		return $vars;
	}
);

add_filter(
	'woocommerce_account_menu_items',
	function ( $items ) {
		unset( $items['downloads'] );
		$out = array();
		foreach ( $items as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'dashboard' === $key ) {
				$out['my-assets'] = __( 'My Assets', 'lowcountry-stock' );
			}
		}
		return $out;
	}
);

add_filter(
	'woocommerce_endpoint_my-assets_title',
	function () {
		return __( 'My Assets', 'lowcountry-stock' );
	}
);

add_action(
	'woocommerce_account_my-assets_endpoint',
	function () {
		$orders = wc_get_orders(
			array(
				'customer_id' => get_current_user_id(),
				'status'      => wc_get_is_paid_statuses(),
				'limit'       => -1,
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);
		$rows   = array();
		foreach ( $orders as $order ) {
			foreach ( lcs_order_asset_items( $order ) as $item_id => $item ) {
				$rows[] = array( $order, $item_id, $item );
			}
		}
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'You haven\'t purchased any assets yet.', 'lowcountry-stock' ) . ' <a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Browse the library', 'lowcountry-stock' ) . '</a></p>';
			return;
		}
		echo '<ul class="lcs-my-assets">';
		foreach ( $rows as $row ) {
			list( $order, $item_id, $item ) = $row;
			$thumb                          = lcs_asset_url( $item->get_product_id(), 'thumb' );
			echo '<li class="lcs-my-assets__item">';
			if ( $thumb ) {
				echo '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy">';
			}
			echo '<div><strong><a href="' . esc_url( get_permalink( $item->get_product_id() ) ) . '">' . esc_html( $item->get_name() ) . '</a></strong><br><small>' .
				esc_html( $item->get_meta( __( 'License', 'lowcountry-stock' ) ) ) . ' · ' .
				/* translators: 1: order number, 2: date */
				esc_html( sprintf( __( 'Order #%1$s, %2$s', 'lowcountry-stock' ), $order->get_order_number(), wc_format_datetime( $order->get_date_created() ) ) ) .
				'</small></div>';
			echo '<a class="lcs-btn lcs-btn--primary" href="' . esc_url( lcs_download_link( $order, $item_id ) ) . '">' . esc_html__( 'Download', 'lowcountry-stock' ) . '</a>';
			echo '</li>';
		}
		echo '</ul>';
	}
);
