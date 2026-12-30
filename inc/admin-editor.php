<?php
/**
 * Custom asset editor: the "Asset Upload Checklist" on the product screen.
 *
 * Flow: browser asks WordPress for a short-lived signed upload → uploads the master straight to Cloudinary
 * (chunked for large files) → WordPress fetches the authoritative resource details from the Admin API,
 * saves metadata, assigns filter terms and syncs the price. Previews are created by Cloudinary (eager, async)
 * and the editor polls until they're ready.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

/* ------------------------------------------------------------------ *
 * Plain-language admin: rename Products → Assets, trim irrelevant panels
 * ------------------------------------------------------------------ */

add_filter(
	'woocommerce_register_post_type_product',
	function ( $args ) {
		$args['labels'] = array_merge(
			(array) $args['labels'],
			array(
				'name'               => __( 'Assets', 'lowcountry-stock' ),
				'singular_name'      => __( 'Asset', 'lowcountry-stock' ),
				'all_items'          => __( 'All Assets', 'lowcountry-stock' ),
				'menu_name'          => __( 'Assets', 'lowcountry-stock' ),
				'add_new'            => __( 'Add New Asset', 'lowcountry-stock' ),
				'add_new_item'       => __( 'Add New Asset', 'lowcountry-stock' ),
				'edit_item'          => __( 'Edit Asset', 'lowcountry-stock' ),
				'new_item'           => __( 'New Asset', 'lowcountry-stock' ),
				'view_item'          => __( 'View Asset', 'lowcountry-stock' ),
				'search_items'       => __( 'Search Assets', 'lowcountry-stock' ),
				'not_found'          => __( 'No assets found', 'lowcountry-stock' ),
				'not_found_in_trash' => __( 'No assets found in Trash', 'lowcountry-stock' ),
			)
		);
		$args['menu_icon'] = 'dashicons-camera-alt';
		return $args;
	}
);

add_filter(
	'enter_title_here',
	function ( $text, $post ) {
		return 'product' === $post->post_type ? __( 'Asset title, e.g. "Morning fog over the Ashley River marsh"', 'lowcountry-stock' ) : $text;
	},
	10,
	2
);

add_filter(
	'woocommerce_product_data_tabs',
	function ( $tabs ) {
		unset( $tabs['shipping'], $tabs['linked_product'], $tabs['attribute'], $tabs['variations'] );
		return $tabs;
	},
	99
);

add_filter(
	'product_type_selector',
	function ( $types ) {
		return array( 'simple' => isset( $types['simple'] ) ? $types['simple'] : __( 'Simple product', 'woocommerce' ) );
	},
	99
);

add_filter(
	'product_type_options',
	function ( $options ) {
		unset( $options['virtual'], $options['downloadable'] );
		return $options;
	},
	99
);

add_action(
	'woocommerce_product_options_general_product_data',
	function () {
		echo '<p class="lcs-price-note">' . esc_html__( 'Prices are set in the Asset Upload Checklist above. Use WooCommerce coupons for time-limited promotions.', 'lowcountry-stock' ) . '</p>';
	}
);

add_action(
	'add_meta_boxes_product',
	function () {
		add_meta_box( 'lcs-asset-editor', __( 'Asset Upload Checklist', 'lowcountry-stock' ), 'lcs_render_asset_editor', 'product', 'normal', 'high' );
	},
	5
);

add_action(
	'add_meta_boxes',
	function () {
		remove_meta_box( 'postimagediv', 'product', 'side' );
		remove_meta_box( 'woocommerce-product-images', 'product', 'side' );
		remove_meta_box( 'postexcerpt', 'product', 'normal' );
		remove_meta_box( 'product_branddiv', 'product', 'side' );
		remove_meta_box( 'tagsdiv-product_brand', 'product', 'side' );
		remove_meta_box( 'commentsdiv', 'product', 'normal' );
	},
	40
);

/**
 * The WooCommerce "Product data" box is hidden with CSS (admin.css) rather than removed: it carries the
 * nonce that triggers woocommerce_process_product_meta, which saves pricing and syncs the product.
 * Stock status, sold-individually and virtual are set automatically on save (lcs_sync_product).
 */

/**
 * Trim Assets submenu items Lowcountry Stock doesn't use.
 */
add_action(
	'admin_menu',
	function () {
		$parent = 'edit.php?post_type=product';
		remove_submenu_page( $parent, 'edit-tags.php?taxonomy=product_brand&amp;post_type=product' );
		remove_submenu_page( $parent, 'edit-tags.php?taxonomy=product_brand&post_type=product' );
		remove_submenu_page( $parent, 'product_attributes' );
		remove_submenu_page( $parent, 'product-reviews' );
	},
	999
);

/* ------------------------------------------------------------------ *
 * Editor UI
 * ------------------------------------------------------------------ */

/**
 * Data the editor JS needs to render the current file state.
 */
function lcs_editor_payload( $post_id ) {
	$a     = lcs_asset( $post_id );
	$names = static function ( $tax ) use ( $post_id ) {
		$t = wp_get_object_terms( $post_id, $tax, array( 'fields' => 'names' ) );
		return ( is_wp_error( $t ) || ! $t ) ? '' : implode( ', ', $t );
	};
	return array(
		'has_master'        => '' !== $a['public_id'],
		'public_id'         => $a['public_id'],
		'resource_type'     => $a['resource_type'],
		'dimensions'        => $a['width'] ? sprintf( '%s × %s px', number_format_i18n( $a['width'] ), number_format_i18n( $a['height'] ) ) : '',
		'duration'          => $a['is_video'] ? lcs_format_duration( $a['duration'] ) : '',
		'filesize'          => lcs_format_bytes( $a['bytes'] ),
		'format'            => strtoupper( $a['format'] ),
		'media_type'        => $names( 'lcs_media_type' ),
		'orientation'       => $names( 'lcs_orientation' ),
		'resolution'        => lcs_resolution_label( $a ),
		'drone'             => $a['drone'],
		'camera'            => $a['camera'],
		'original_filename' => (string) get_post_meta( $post_id, '_lcs_original_filename', true ),
		'previews_ready'    => $a['previews_ready'],
		'thumb_url'         => lcs_asset_url( $a, 'thumb' ),
		'preview_url'       => lcs_asset_url( $a, 'preview' ),
		'poster_url'        => $a['is_video'] ? lcs_asset_url( $a, 'poster' ) : '',
		'post_status'       => get_post_status( $post_id ),
	);
}

/**
 * Default prices for the editor: resource type => license => price.
 */
function lcs_editor_default_prices() {
	$out = array();
	foreach ( array( 'image', 'video' ) as $type ) {
		foreach ( lcs_license_keys() as $license ) {
			$out[ $type ][ $license ] = lcs_default_price( $type, $license );
		}
	}
	return $out;
}

function lcs_render_asset_editor( $post ) {
	wp_nonce_field( 'lcs_asset_save', 'lcs_asset_nonce' );
	$configured = LCS_Cloudinary::is_configured();
	$drone      = get_post_meta( $post->ID, '_lcs_drone', true );
	$licenses   = lcs_licenses();
	?>
	<div id="lcs-editor" class="lcs-editor">
		<?php if ( ! $configured ) : ?>
			<div class="notice notice-warning inline"><p>
				<?php
				printf(
					/* translators: %s: settings link */
					esc_html__( 'Cloudinary isn\'t connected yet, so uploads are disabled. Add the credentials in %s.', 'lowcountry-stock' ),
					'<a href="' . esc_url( admin_url( 'edit.php?post_type=product&page=lcs-settings' ) ) . '">' . esc_html__( 'Assets → Stock Settings', 'lowcountry-stock' ) . '</a>'
				);
				?>
			</p></div>
		<?php endif; ?>

		<div class="lcs-editor__grid">
			<div class="lcs-editor__main">
				<h3 class="lcs-editor__h"><?php esc_html_e( '1. Final file', 'lowcountry-stock' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Upload the full-resolution export, the exact file a buyer will download. It goes straight to Cloudinary. Keep this tab open until it finishes.', 'lowcountry-stock' ); ?></p>

				<div class="lcs-drop" data-lcs-drop <?php echo $configured ? '' : 'aria-disabled="true"'; ?>>
					<input type="file" id="lcs-file-input" accept="image/*,video/*,.tif,.tiff,.dng,.heic,.mov,.mxf" <?php disabled( ! $configured ); ?>>
					<label for="lcs-file-input">
						<span class="dashicons dashicons-upload" aria-hidden="true"></span>
						<strong data-lcs-drop-label><?php esc_html_e( 'Drop a photo or video here, or click to choose', 'lowcountry-stock' ); ?></strong>
						<span class="description"><?php esc_html_e( 'JPG, TIFF, PNG, HEIC · MP4, MOV', 'lowcountry-stock' ); ?></span>
					</label>
				</div>

				<div class="lcs-progress" data-lcs-progress hidden>
					<div class="lcs-progress__bar"><span data-lcs-progress-bar></span></div>
					<p class="lcs-progress__text"><span data-lcs-progress-text></span> <button type="button" class="button-link" data-lcs-cancel><?php esc_html_e( 'Cancel', 'lowcountry-stock' ); ?></button></p>
				</div>
				<div class="notice notice-error inline" data-lcs-error hidden><p></p></div>

				<div class="lcs-file" data-lcs-file hidden>
					<div class="lcs-file__preview" data-lcs-preview></div>
					<div class="lcs-file__details">
						<dl data-lcs-details></dl>
						<p class="lcs-file__status" data-lcs-status></p>
						<p class="lcs-file__actions">
							<button type="button" class="button" data-lcs-replace><?php esc_html_e( 'Replace file', 'lowcountry-stock' ); ?></button>
							<button type="button" class="button" data-lcs-refresh><?php esc_html_e( 'Check previews', 'lowcountry-stock' ); ?></button>
							<button type="button" class="button" data-lcs-rebuild><?php esc_html_e( 'Rebuild previews', 'lowcountry-stock' ); ?></button>
							<button type="button" class="button-link button-link-delete" data-lcs-remove><?php esc_html_e( 'Remove file', 'lowcountry-stock' ); ?></button>
						</p>
					</div>
				</div>

				<h3 class="lcs-editor__h"><?php esc_html_e( '2. Drone footage?', 'lowcountry-stock' ); ?></h3>
				<p>
					<select name="lcs_drone" id="lcs_drone">
						<option value="no" <?php selected( 'yes' !== $drone ); ?>><?php esc_html_e( 'No, ground-level', 'lowcountry-stock' ); ?></option>
						<option value="yes" <?php selected( 'yes', $drone ); ?>><?php esc_html_e( 'Yes, drone / aerial', 'lowcountry-stock' ); ?></option>
					</select>
					<span class="description" data-lcs-drone-hint></span>
				</p>

				<h3 class="lcs-editor__h"><?php esc_html_e( '3. Pricing', 'lowcountry-stock' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Every photo and video offers these three licenses at the default price. For an exceptional piece, type a custom price next to any license. Leave a box empty to use the default.', 'lowcountry-stock' ); ?></p>
				<table class="lcs-pricing">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'License', 'lowcountry-stock' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Default price', 'lowcountry-stock' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Custom price', 'lowcountry-stock' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Buyer pays', 'lowcountry-stock' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $licenses as $key => $license ) : ?>
							<?php $override = lcs_price_override( $post->ID, $key ); ?>
							<tr data-lcs-license="<?php echo esc_attr( $key ); ?>">
								<th scope="row"><label for="<?php echo esc_attr( 'lcs_override_' . $key ); ?>"><?php echo esc_html( $license['name'] ); ?></label></th>
								<td data-lcs-default></td>
								<td><input type="number" min="0" step="0.01" name="lcs_override[<?php echo esc_attr( $key ); ?>]" id="<?php echo esc_attr( 'lcs_override_' . $key ); ?>" value="<?php echo $override > 0 ? esc_attr( $override ) : ''; ?>" placeholder="<?php esc_attr_e( 'Use default', 'lowcountry-stock' ); ?>"></td>
								<td data-lcs-final></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p class="lcs-price-warning" data-lcs-price-warning hidden></p>
			</div>

			<aside class="lcs-editor__side">
				<h3 class="lcs-editor__h"><?php esc_html_e( 'Before you publish', 'lowcountry-stock' ); ?></h3>
				<ul class="lcs-checklist" data-lcs-checklist>
					<li data-check="file"><?php esc_html_e( 'Final photo or video uploaded', 'lowcountry-stock' ); ?></li>
					<li data-check="title"><?php esc_html_e( 'Title', 'lowcountry-stock' ); ?></li>
					<li data-check="description"><?php esc_html_e( 'Description (main editor)', 'lowcountry-stock' ); ?></li>
					<li data-check="category"><?php esc_html_e( 'Browse category: the broad group, e.g. Marsh', 'lowcountry-stock' ); ?></li>
					<li data-check="tags"><?php esc_html_e( 'Search words: what someone might type', 'lowcountry-stock' ); ?></li>
				</ul>
				<p class="description"><?php esc_html_e( 'Filled in automatically from the file: thumbnails, watermarked previews, video preview, media type, orientation, resolution, video length, and default prices.', 'lowcountry-stock' ); ?></p>
				<p><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product&page=lcs-guide' ) ); ?>"><?php esc_html_e( 'Open the upload guide', 'lowcountry-stock' ); ?></a></p>
			</aside>
		</div>
	</div>
	<?php
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen     = get_current_screen();
		$is_product = $screen && 'product' === $screen->post_type;
		if ( ! $is_product ) {
			return;
		}
		wp_enqueue_style( 'lcs-admin', LCS_URI . '/assets/css/admin.css', array(), LCS_VERSION );
		wp_enqueue_script( 'lcs-admin', LCS_URI . '/assets/js/admin.js', array(), LCS_VERSION, true );

		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			$post_id = get_the_ID();
			if ( ! $post_id && isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				$post_id = absint( $_GET['post'] ); // phpcs:ignore WordPress.Security.NonceVerification
			}
			wp_localize_script(
				'lcs-admin',
				'LCSEditor',
				array(
					'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
					'nonce'      => wp_create_nonce( 'lcs_asset_editor' ),
					'postId'     => (int) $post_id,
					'defaultCat' => (int) get_option( 'default_product_cat' ),
					'currency'   => html_entity_decode( get_woocommerce_currency_symbol() ),
					'licenses'   => wp_list_pluck( lcs_licenses(), 'name' ),
					'prices'     => lcs_editor_default_prices(),
					'asset'      => $post_id ? lcs_editor_payload( $post_id ) : null,
					'i18n'       => array(
						'replaceConfirm' => __( 'Replace the current file? The old file will be removed from Cloudinary.', 'lowcountry-stock' ),
						'removeConfirm'  => __( 'Remove this file? It will be deleted from Cloudinary and the asset will go back to draft.', 'lowcountry-stock' ),
						'unsupported'    => __( 'That file type isn\'t supported. Upload a photo (JPG, TIFF, PNG, HEIC) or a video (MP4, MOV).', 'lowcountry-stock' ),
						'uploading'      => __( 'Uploading', 'lowcountry-stock' ),
						'saving'         => __( 'Saving file details…', 'lowcountry-stock' ),
						'leaveWarning'   => __( 'An upload is in progress. Leaving now will cancel it.', 'lowcountry-stock' ),
						'processing'     => __( 'Cloudinary is generating the watermarked previews. This takes a few seconds for photos and a few minutes for long videos.', 'lowcountry-stock' ),
						'ready'          => __( 'Previews are ready.', 'lowcountry-stock' ),
						'stillWorking'   => __( 'Still processing. Click "Check previews" in a few minutes.', 'lowcountry-stock' ),
						'droneDetected'  => __( 'Detected from the file\'s camera data. Change it if that\'s wrong.', 'lowcountry-stock' ),
						/* translators: 1: license name, 2: lower license name */
						'priceOrder'     => __( 'Check this: %1$s now costs less than %2$s. You may want a custom price on both.', 'lowcountry-stock' ),
						'photo'          => __( 'photo', 'lowcountry-stock' ),
						'video'          => __( 'video', 'lowcountry-stock' ),
						'missing'        => __( 'Still needed before this asset can go live:', 'lowcountry-stock' ),
						'allSet'         => __( 'Checklist complete. Ready to publish.', 'lowcountry-stock' ),
					),
				)
			);
		}
	}
);

/* ------------------------------------------------------------------ *
 * AJAX endpoints
 * ------------------------------------------------------------------ */

function lcs_editor_guard() {
	check_ajax_referer( 'lcs_asset_editor' );
	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	if ( ! $post_id || 'product' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		wp_send_json_error( array( 'message' => __( 'You do not have permission to edit this asset.', 'lowcountry-stock' ) ), 403 );
	}
	if ( ! LCS_Cloudinary::is_configured() ) {
		wp_send_json_error( array( 'message' => __( 'Cloudinary is not connected yet. Add the credentials in Assets → Stock Settings.', 'lowcountry-stock' ) ), 400 );
	}
	return $post_id;
}

function lcs_request_resource_type() {
	$rt = isset( $_POST['resource_type'] ) ? sanitize_key( wp_unslash( $_POST['resource_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- verified in lcs_editor_guard().
	if ( ! in_array( $rt, array( 'image', 'video' ), true ) ) {
		wp_send_json_error( array( 'message' => __( 'Unsupported file type.', 'lowcountry-stock' ) ), 400 );
	}
	return $rt;
}

add_action(
	'wp_ajax_lcs_sign_upload',
	function () {
		$post_id = lcs_editor_guard();
		$rt      = lcs_request_resource_type();
		wp_send_json_success( LCS_Cloudinary::upload_params( $post_id, $rt ) );
	}
);

add_action(
	'wp_ajax_lcs_finalize_upload',
	function () {
		$post_id   = lcs_editor_guard();
		$rt        = lcs_request_resource_type();
		$public_id = isset( $_POST['public_id'] ) ? sanitize_text_field( wp_unslash( $_POST['public_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$prefix    = LCS_Cloudinary::folder() . '/lcs-' . $post_id . '-';
		if ( ! preg_match( '#^[a-zA-Z0-9_\-/]+$#', $public_id ) || 0 !== strpos( $public_id, $prefix ) ) {
			wp_send_json_error( array( 'message' => __( 'Unexpected upload reference. Please try uploading again.', 'lowcountry-stock' ) ), 400 );
		}

		$resource = LCS_Cloudinary::get_resource( $public_id, $rt );
		if ( is_wp_error( $resource ) ) {
			wp_send_json_error( array( 'message' => sprintf( /* translators: %s error */ __( 'Uploaded, but WordPress could not read the file details from Cloudinary: %s', 'lowcountry-stock' ), $resource->get_error_message() ) ), 502 );
		}

		// Fallbacks from the browser's upload response, in case the Admin API omits a field.
		$client = isset( $_POST['upload'] ) ? json_decode( wp_unslash( $_POST['upload'] ), true ) : array(); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded then cast field by field.
		$client = is_array( $client ) ? $client : array();
		$pick   = static function ( $key ) use ( $resource, $client ) {
			if ( isset( $resource[ $key ] ) && '' !== $resource[ $key ] ) {
				return $resource[ $key ];
			}
			return isset( $client[ $key ] ) ? $client[ $key ] : null;
		};

		$filename = sanitize_file_name( isset( $client['original_filename'] ) ? (string) $client['original_filename'] : '' );
		$old_id   = (string) get_post_meta( $post_id, '_lcs_public_id', true );
		$old_rt   = (string) get_post_meta( $post_id, '_lcs_resource_type', true );

		update_post_meta( $post_id, '_lcs_public_id', $public_id );
		update_post_meta( $post_id, '_lcs_resource_type', $rt );
		update_post_meta( $post_id, '_lcs_format', sanitize_key( (string) $pick( 'format' ) ) );
		update_post_meta( $post_id, '_lcs_width', absint( $pick( 'width' ) ) );
		update_post_meta( $post_id, '_lcs_height', absint( $pick( 'height' ) ) );
		update_post_meta( $post_id, '_lcs_duration', 'video' === $rt ? round( (float) $pick( 'duration' ), 2 ) : 0 );
		update_post_meta( $post_id, '_lcs_bytes', absint( $pick( 'bytes' ) ) );
		update_post_meta( $post_id, '_lcs_original_filename', $filename );
		update_post_meta( $post_id, '_lcs_camera', lcs_detect_camera( $resource ) );
		update_post_meta( $post_id, '_lcs_uploaded_at', time() );
		update_post_meta( $post_id, '_lcs_previews_ready', 0 );
		update_post_meta( $post_id, '_lcs_drone', lcs_detect_drone( $resource, $filename ) ? 'yes' : 'no' );

		lcs_apply_asset_terms( $post_id );
		lcs_sync_product( $post_id );

		if ( $old_id && $old_id !== $public_id ) {
			lcs_maybe_destroy_master( $old_id, $old_rt ? $old_rt : $rt, $post_id );
		}

		wp_send_json_success( lcs_editor_payload( $post_id ) );
	}
);

add_action(
	'wp_ajax_lcs_preview_status',
	function () {
		$post_id = lcs_editor_guard();
		$a       = lcs_asset( $post_id );
		if ( '' === $a['public_id'] ) {
			wp_send_json_error( array( 'message' => __( 'No file uploaded yet.', 'lowcountry-stock' ) ) );
		}
		$ready = LCS_Cloudinary::previews_ready( $a['public_id'], $a['resource_type'] );
		update_post_meta( $post_id, '_lcs_previews_ready', $ready ? 1 : 0 );
		wp_send_json_success( lcs_editor_payload( $post_id ) );
	}
);

add_action(
	'wp_ajax_lcs_rebuild_previews',
	function () {
		$post_id = lcs_editor_guard();
		$a       = lcs_asset( $post_id );
		if ( '' === $a['public_id'] ) {
			wp_send_json_error( array( 'message' => __( 'No file uploaded yet.', 'lowcountry-stock' ) ) );
		}
		$result = LCS_Cloudinary::regenerate( $a['public_id'], $a['resource_type'] );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		update_post_meta( $post_id, '_lcs_previews_ready', 0 );
		wp_send_json_success( lcs_editor_payload( $post_id ) );
	}
);

add_action(
	'wp_ajax_lcs_remove_master',
	function () {
		$post_id = lcs_editor_guard();
		$a       = lcs_asset( $post_id );
		if ( $a['public_id'] ) {
			lcs_maybe_destroy_master( $a['public_id'], $a['resource_type'], $post_id );
		}
		foreach ( lcs_file_meta_keys() as $key ) {
			delete_post_meta( $post_id, $key );
		}
		lcs_apply_asset_terms( $post_id );
		if ( in_array( get_post_status( $post_id ), array( 'publish', 'future' ), true ) ) {
			wp_update_post(
				array(
					'ID'          => $post_id,
					'post_status' => 'draft',
				)
			);
		}
		wp_send_json_success( lcs_editor_payload( $post_id ) );
	}
);

/**
 * Delete a master from Cloudinary unless disabled or still used by another asset (e.g. a duplicate).
 */
function lcs_maybe_destroy_master( $public_id, $resource_type, $exclude_post_id ) {
	if ( ! lcs_setting( 'delete_on_replace' ) || ! LCS_Cloudinary::is_configured() ) {
		return;
	}
	$others = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'any',
			'meta_key'       => '_lcs_public_id', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $public_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			'post__not_in'   => array( (int) $exclude_post_id ),
			'fields'         => 'ids',
			'posts_per_page' => 1,
		)
	);
	if ( $others ) {
		return;
	}
	LCS_Cloudinary::destroy( $public_id, $resource_type );
}

/* ------------------------------------------------------------------ *
 * Save + publish gate
 * ------------------------------------------------------------------ */

add_action(
	'woocommerce_process_product_meta',
	function ( $post_id ) {
		if ( ! isset( $_POST['lcs_asset_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lcs_asset_nonce'] ) ), 'lcs_asset_save' ) ) {
			return;
		}
		$overrides = isset( $_POST['lcs_override'] ) && is_array( $_POST['lcs_override'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['lcs_override'] ) ) : array();
		foreach ( lcs_price_override_keys() as $license => $meta ) {
			$val = isset( $overrides[ $license ] ) ? wc_format_decimal( $overrides[ $license ], 2 ) : '';
			if ( '' !== $val && (float) $val > 0 ) {
				update_post_meta( $post_id, $meta, $val );
			} else {
				delete_post_meta( $post_id, $meta );
			}
		}
		$drone = isset( $_POST['lcs_drone'] ) && 'yes' === $_POST['lcs_drone'] ? 'yes' : 'no';
		update_post_meta( $post_id, '_lcs_drone', $drone );

		lcs_apply_asset_terms( $post_id );
		lcs_sync_product( $post_id );
	},
	50
);

/**
 * Runs after WooCommerce has saved everything (save_post priority 1). Incomplete assets can't go live.
 */
add_action( 'save_post', 'lcs_publish_gate', 99, 2 );
function lcs_publish_gate( $post_id, $post ) {
	if ( 'product' !== $post->post_type || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	if ( ! in_array( $post->post_status, array( 'publish', 'future' ), true ) ) {
		return;
	}
	$missing = lcs_asset_missing_items( $post_id );
	if ( ! $missing ) {
		return;
	}
	remove_action( 'save_post', 'lcs_publish_gate', 99 );
	wp_update_post(
		array(
			'ID'          => $post_id,
			'post_status' => 'draft',
		)
	);
	add_action( 'save_post', 'lcs_publish_gate', 99, 2 );
	set_transient( 'lcs_publish_blocked_' . get_current_user_id(), $missing, 120 );
}

add_filter(
	'redirect_post_location',
	function ( $location, $post_id ) {
		if ( 'product' === get_post_type( $post_id ) && get_transient( 'lcs_publish_blocked_' . get_current_user_id() ) ) {
			$location = add_query_arg( 'message', 10, $location ); // "Product draft updated."
		}
		return $location;
	},
	10,
	2
);

add_action(
	'admin_notices',
	function () {
		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type ) {
			return;
		}
		$key     = 'lcs_publish_blocked_' . get_current_user_id();
		$missing = get_transient( $key );
		if ( $missing && 'post' === $screen->base ) {
			delete_transient( $key );
			echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Saved as a draft. This asset can\'t be published yet.', 'lowcountry-stock' ) . '</strong></p><ul class="lcs-missing">';
			foreach ( (array) $missing as $item ) {
				echo '<li>' . esc_html( $item ) . '</li>';
			}
			echo '</ul></div>';
		}
		if ( ! LCS_Cloudinary::is_configured() && current_user_can( 'manage_options' ) && in_array( $screen->base, array( 'edit', 'post' ), true ) ) {
			echo '<div class="notice notice-warning"><p>' . wp_kses_post(
				sprintf(
					/* translators: %s: settings URL */
					__( 'Lowcountry Stock: connect Cloudinary in <a href="%s">Assets → Stock Settings</a> to enable uploads and previews.', 'lowcountry-stock' ),
					esc_url( admin_url( 'edit.php?post_type=product&page=lcs-settings' ) )
				)
			) . '</p></div>';
		}
	}
);

/* ------------------------------------------------------------------ *
 * Duplicate / delete
 * ------------------------------------------------------------------ */

/**
 * "Duplicate" keeps category, search words, location, pricing and drone flag but never the file,
 * so replacing the copy's file can't touch the original's master.
 */
add_filter(
	'woocommerce_duplicate_product_exclude_meta',
	function ( $exclude ) {
		return array_merge( (array) $exclude, lcs_file_meta_keys() );
	}
);

add_action(
	'woocommerce_product_duplicate',
	function ( $duplicate ) {
		lcs_apply_asset_terms( $duplicate->get_id() );
	}
);

add_action(
	'before_delete_post',
	function ( $post_id ) {
		if ( 'product' !== get_post_type( $post_id ) ) {
			return;
		}
		$a = lcs_asset( $post_id );
		if ( $a['public_id'] ) {
			lcs_maybe_destroy_master( $a['public_id'], $a['resource_type'], $post_id );
		}
	}
);

/* ------------------------------------------------------------------ *
 * Assets list columns
 * ------------------------------------------------------------------ */

add_filter(
	'manage_edit-product_columns',
	function ( $columns ) {
		unset( $columns['sku'], $columns['is_in_stock'], $columns['taxonomy-product_brand'] );
		if ( isset( $columns['product_tag'] ) ) {
			$columns['product_tag'] = __( 'Search Words', 'lowcountry-stock' );
		}
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'name' === $key ) {
				$out['lcs_file']  = __( 'File', 'lowcountry-stock' );
				$out['lcs_ready'] = __( 'Checklist', 'lowcountry-stock' );
			}
		}
		return $out;
	},
	20
);

/**
 * Assets can have dozens of search words. Show the first few so rows stay short; hover for the rest.
 */
add_filter(
	'woocommerce_admin_product_term_list',
	function ( $html, $taxonomy, $product_id, $links, $terms ) {
		$show = 5;
		if ( 'product_tag' !== $taxonomy || ! is_array( $terms ) || count( $links ) <= $show + 1 ) {
			return $html;
		}
		$rest = array_slice( wp_list_pluck( $terms, 'name' ), $show );
		return implode( ', ', array_slice( $links, 0, $show ) )
			/* translators: %d: number of search words not shown */
			. ' <span class="lcs-more" title="' . esc_attr( implode( ', ', $rest ) ) . '">' . esc_html( sprintf( __( '+%d more', 'lowcountry-stock' ), count( $rest ) ) ) . '</span>';
	},
	10,
	5
);

add_action(
	'manage_product_posts_custom_column',
	function ( $column, $post_id ) {
		if ( 'lcs_file' === $column ) {
			$a = lcs_asset( $post_id );
			if ( ! $a['public_id'] ) {
				echo '<span class="lcs-pill lcs-pill--warn">' . esc_html__( 'No file', 'lowcountry-stock' ) . '</span>';
				return;
			}
			$bits = array_filter(
				array(
					lcs_term_label( $post_id, 'lcs_media_type' ),
					lcs_resolution_label( $a ),
					$a['is_video'] ? lcs_format_duration( $a['duration'] ) : '',
					$a['drone'] ? __( 'Drone', 'lowcountry-stock' ) : '',
				)
			);
			echo esc_html( implode( ' · ', $bits ) );
			if ( ! $a['previews_ready'] && $a['is_video'] ) {
				echo '<br><span class="description">' . esc_html__( 'Previews processing', 'lowcountry-stock' ) . '</span>';
			}
		}
		if ( 'lcs_ready' === $column ) {
			$missing = lcs_asset_missing_items( $post_id );
			if ( ! $missing ) {
				echo '<span class="lcs-pill lcs-pill--ok">' . esc_html__( 'Ready', 'lowcountry-stock' ) . '</span>';
			} else {
				/* translators: %d: number of missing items */
				echo '<span class="lcs-pill lcs-pill--warn" title="' . esc_attr( implode( "\n", $missing ) ) . '">' . esc_html( sprintf( _n( '%d item missing', '%d items missing', count( $missing ), 'lowcountry-stock' ), count( $missing ) ) ) . '</span>';
			}
		}
	},
	20,
	2
);
