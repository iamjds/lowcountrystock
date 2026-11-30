<?php
/**
 * Asset record helpers. One WooCommerce product = one asset = one Cloudinary master.
 *
 * Meta stored on the product:
 *   _lcs_public_id, _lcs_resource_type (image|video), _lcs_format, _lcs_width, _lcs_height,
 *   _lcs_duration, _lcs_bytes, _lcs_original_filename, _lcs_camera, _lcs_uploaded_at,
 *   _lcs_previews_ready, _lcs_drone (yes|no), _lcs_pricing_class, _lcs_price_override, _lcs_extended_override
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta keys that describe the uploaded file (cleared on duplicate/remove).
 */
function lcs_file_meta_keys() {
	return array(
		'_lcs_public_id',
		'_lcs_resource_type',
		'_lcs_format',
		'_lcs_width',
		'_lcs_height',
		'_lcs_duration',
		'_lcs_bytes',
		'_lcs_original_filename',
		'_lcs_camera',
		'_lcs_uploaded_at',
		'_lcs_previews_ready',
	);
}

/**
 * Normalized asset data for a product.
 *
 * @param int $product_id Product ID.
 * @return array
 */
function lcs_asset( $product_id ) {
	$id     = (int) $product_id;
	$rt     = 'video' === get_post_meta( $id, '_lcs_resource_type', true ) ? 'video' : 'image';
	$width  = (int) get_post_meta( $id, '_lcs_width', true );
	$height = (int) get_post_meta( $id, '_lcs_height', true );

	return array(
		'id'             => $id,
		'public_id'      => (string) get_post_meta( $id, '_lcs_public_id', true ),
		'resource_type'  => $rt,
		'is_video'       => 'video' === $rt,
		'format'         => (string) get_post_meta( $id, '_lcs_format', true ),
		'width'          => $width,
		'height'         => $height,
		'ratio'          => ( $width && $height ) ? round( $width / $height, 4 ) : 1.5,
		'duration'       => (float) get_post_meta( $id, '_lcs_duration', true ),
		'bytes'          => (int) get_post_meta( $id, '_lcs_bytes', true ),
		'camera'         => (string) get_post_meta( $id, '_lcs_camera', true ),
		'drone'          => 'yes' === get_post_meta( $id, '_lcs_drone', true ),
		'previews_ready' => (bool) get_post_meta( $id, '_lcs_previews_ready', true ),
	);
}

/**
 * Signed URL for a preview variant.
 *
 * @param int|array $asset   Product ID or lcs_asset() array.
 * @param string    $variant thumb|preview|poster|clip.
 */
function lcs_asset_url( $asset, $variant ) {
	$a = is_array( $asset ) ? $asset : lcs_asset( $asset );
	if ( '' === $a['public_id'] ) {
		return '';
	}
	return LCS_Cloudinary::url( $a['public_id'], $a['resource_type'], $variant );
}

function lcs_orientation_slug( $w, $h ) {
	if ( ! $w || ! $h ) {
		return '';
	}
	$r = $w / $h;
	if ( $r > 1.05 ) {
		return 'landscape';
	}
	if ( $r < 0.95 ) {
		return 'portrait';
	}
	return 'square';
}

function lcs_resolution_slug( $resource_type, $w, $h ) {
	if ( ! $w || ! $h ) {
		return '';
	}
	if ( 'video' === $resource_type ) {
		$long = max( $w, $h );
		if ( $long >= 7680 ) {
			return 'video-8k';
		}
		if ( $long >= 3840 ) {
			return 'video-4k';
		}
		if ( $long >= 2560 ) {
			return 'video-2k';
		}
		if ( $long >= 1920 ) {
			return 'video-1080p';
		}
		if ( $long >= 1280 ) {
			return 'video-720p';
		}
		return 'video-sd';
	}
	$mp = ( $w * $h ) / 1000000;
	if ( $mp >= 40 ) {
		return 'photo-40mp';
	}
	if ( $mp >= 20 ) {
		return 'photo-20mp';
	}
	if ( $mp >= 12 ) {
		return 'photo-12mp';
	}
	return 'photo-small';
}

/**
 * Best-effort drone detection from camera metadata and filename (DJI_0123.MP4, Make=DJI, FC3582 …).
 *
 * @param array  $resource Cloudinary resource response.
 * @param string $filename Original filename.
 */
function lcs_detect_drone( array $resource, $filename = '' ) {
	if ( preg_match( '/^(DJI|AUTEL|SKYDIO)[_-]/i', (string) $filename ) ) {
		return true;
	}
	$meta = array();
	foreach ( array( 'media_metadata', 'image_metadata', 'video_metadata' ) as $key ) {
		if ( ! empty( $resource[ $key ] ) && is_array( $resource[ $key ] ) ) {
			$meta[] = $resource[ $key ];
		}
	}
	if ( ! $meta ) {
		return false;
	}
	$blob = wp_json_encode( $meta );
	return (bool) preg_match( '/\b(DJI|Autel|Skydio|Parrot|Hasselblad L\d[^"]*|FC\d{4})\b/i', (string) $blob );
}

/**
 * "Make Model" camera string from metadata, if present.
 */
function lcs_detect_camera( array $resource ) {
	$m = isset( $resource['media_metadata'] ) && is_array( $resource['media_metadata'] ) ? $resource['media_metadata'] : array();
	if ( ! $m && isset( $resource['image_metadata'] ) && is_array( $resource['image_metadata'] ) ) {
		$m = $resource['image_metadata'];
	}
	$make  = isset( $m['Make'] ) ? trim( (string) $m['Make'] ) : '';
	$model = isset( $m['Model'] ) ? trim( (string) $m['Model'] ) : '';
	return sanitize_text_field( trim( $make . ' ' . $model ) );
}

/**
 * Re-assign the auto-derived filter terms from stored file meta.
 */
function lcs_apply_asset_terms( $product_id ) {
	$a = lcs_asset( $product_id );
	if ( '' === $a['public_id'] ) {
		foreach ( array_keys( lcs_filter_taxonomies() ) as $tax ) {
			wp_set_object_terms( $product_id, array(), $tax );
		}
		return;
	}
	wp_set_object_terms( $product_id, $a['is_video'] ? 'video' : 'photo', 'lcs_media_type' );
	$orientation = lcs_orientation_slug( $a['width'], $a['height'] );
	wp_set_object_terms( $product_id, $orientation ? array( $orientation ) : array(), 'lcs_orientation' );
	$resolution = lcs_resolution_slug( $a['resource_type'], $a['width'], $a['height'] );
	wp_set_object_terms( $product_id, $resolution ? array( $resolution ) : array(), 'lcs_resolution' );
	wp_set_object_terms( $product_id, $a['drone'] ? 'drone' : 'ground', 'lcs_capture' );
}

/**
 * Required-before-publish checklist (Kathleen's Upload Checklist, Aug 12 decision).
 *
 * @return string[] Human-readable missing items (empty when ready).
 */
function lcs_asset_missing_items( $product_id ) {
	$missing = array();
	$post    = get_post( $product_id );
	if ( ! $post ) {
		return array( __( 'Asset not found', 'lowcountry-stock' ) );
	}
	if ( '' === (string) get_post_meta( $product_id, '_lcs_public_id', true ) ) {
		$missing[] = __( 'Upload the final high-resolution photo or video', 'lowcountry-stock' );
	}
	if ( '' === trim( $post->post_title ) || 'AUTO-DRAFT' === $post->post_title ) {
		$missing[] = __( 'Add a title', 'lowcountry-stock' );
	}
	if ( '' === trim( wp_strip_all_tags( $post->post_content ) ) ) {
		$missing[] = __( 'Write a short description', 'lowcountry-stock' );
	}
	$cats = wp_get_object_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
	$cats = is_wp_error( $cats ) ? array() : array_diff( array_map( 'intval', $cats ), array( (int) get_option( 'default_product_cat' ) ) );
	if ( ! $cats ) {
		$missing[] = __( 'Choose a browse category', 'lowcountry-stock' );
	}
	$tags = wp_get_object_terms( $product_id, 'product_tag', array( 'fields' => 'ids' ) );
	if ( is_wp_error( $tags ) || ! $tags ) {
		$missing[] = __( 'Add search words', 'lowcountry-stock' );
	}
	if ( function_exists( 'lcs_pricing_class' ) && ! lcs_pricing_class( $product_id ) ) {
		$missing[] = __( 'Choose a pricing class', 'lowcountry-stock' );
	}
	return $missing;
}

function lcs_format_duration( $seconds ) {
	$seconds = (int) round( (float) $seconds );
	if ( $seconds <= 0 ) {
		return '';
	}
	$h = intdiv( $seconds, 3600 );
	$m = intdiv( $seconds % 3600, 60 );
	$s = $seconds % 60;
	return $h ? sprintf( '%d:%02d:%02d', $h, $m, $s ) : sprintf( '%d:%02d', $m, $s );
}

function lcs_format_bytes( $bytes ) {
	return $bytes > 0 ? size_format( (int) $bytes, $bytes >= 1073741824 ? 2 : 1 ) : '';
}

/**
 * First term name of a taxonomy for display.
 */
function lcs_term_label( $product_id, $taxonomy ) {
	$terms = get_the_terms( $product_id, $taxonomy );
	return ( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : '';
}

/**
 * Exact resolution for display. Photos show the precise megapixel count (e.g. "24.2 MP") so buyers
 * know exactly what they are purchasing; videos keep their standard label (4K, 1080p …).
 * The range terms in the lcs_resolution taxonomy are still used for the search filter.
 *
 * @param int|array $asset Product ID or lcs_asset() array.
 */
function lcs_resolution_label( $asset ) {
	$a = is_array( $asset ) ? $asset : lcs_asset( $asset );
	if ( ! $a['is_video'] && $a['width'] && $a['height'] ) {
		$mp       = round( ( $a['width'] * $a['height'] ) / 1000000, 1 );
		$decimals = fmod( $mp, 1 ) ? 1 : 0;
		/* translators: %s: megapixel count */
		return sprintf( __( '%s MP', 'lowcountry-stock' ), number_format_i18n( $mp, $decimals ) );
	}
	return lcs_term_label( $a['id'], 'lcs_resolution' );
}
