<?php
/**
 * Cloudinary integration (no SDK dependency).
 *
 * - Masters are uploaded as type "authenticated": no public URL exists for the original.
 * - Previews are delivered through *signed* authenticated URLs for a fixed set of watermarked /
 *   reduced transformations, so visitors can't request other transformations (e.g. the full-size original).
 * - Derived previews are created eagerly (async) at upload time so large videos never depend on
 *   on-the-fly transformation limits.
 * - Purchased originals are delivered through short-lived signed private-download URLs.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

class LCS_Cloudinary {

	const API        = 'https://api.cloudinary.com/v1_1/';
	const CDN        = 'https://res.cloudinary.com/';
	const CHUNK_SIZE = 20971520; // 20 MB chunks for large uploads.

	/**
	 * Resolve credentials: CLOUDINARY_URL → LCS_CLOUDINARY_* constants → Stock Settings.
	 *
	 * @return array{cloud_name:string,api_key:string,api_secret:string}
	 */
	public static function config() {
		$c   = array(
			'cloud_name' => '',
			'api_key'    => '',
			'api_secret' => '',
		);
		$url = defined( 'CLOUDINARY_URL' ) ? CLOUDINARY_URL : getenv( 'CLOUDINARY_URL' );
		if ( $url && preg_match( '#^cloudinary://([^:]+):([^@]+)@([^?/]+)#', trim( (string) $url ), $m ) ) {
			$c = array(
				'cloud_name' => $m[3],
				'api_key'    => $m[1],
				'api_secret' => $m[2],
			);
		}
		$map = array(
			'cloud_name' => 'LCS_CLOUDINARY_CLOUD_NAME',
			'api_key'    => 'LCS_CLOUDINARY_API_KEY',
			'api_secret' => 'LCS_CLOUDINARY_API_SECRET',
		);
		foreach ( $map as $key => $const ) {
			if ( defined( $const ) && constant( $const ) ) {
				$c[ $key ] = (string) constant( $const );
			} elseif ( '' === $c[ $key ] ) {
				$c[ $key ] = (string) lcs_setting( $key );
			}
		}
		return array_map( 'trim', $c );
	}

	public static function is_configured() {
		$c = self::config();
		return '' !== $c['cloud_name'] && '' !== $c['api_key'] && '' !== $c['api_secret'];
	}

	/**
	 * Folder that holds masters (no leading/trailing slash).
	 */
	public static function folder() {
		$folder = trim( preg_replace( '#[^a-zA-Z0-9_\-/]#', '', (string) lcs_setting( 'folder' ) ), '/' );
		return '' !== $folder ? $folder : 'lowcountry-stock/masters';
	}

	/**
	 * Cloudinary API request signature (SHA-1).
	 *
	 * @param array $params Request params.
	 * @return string
	 */
	public static function sign( array $params ) {
		$c = self::config();
		unset( $params['file'], $params['cloud_name'], $params['resource_type'], $params['api_key'], $params['signature'] );
		$params = array_filter(
			$params,
			static function ( $v ) {
				return null !== $v && '' !== $v;
			}
		);
		ksort( $params );
		$pairs = array();
		foreach ( $params as $k => $v ) {
			if ( is_array( $v ) ) {
				$v = implode( ',', $v );
			}
			$pairs[] = $k . '=' . $v;
		}
		return sha1( implode( '&', $pairs ) . $c['api_secret'] );
	}

	/* ------------------------------------------------------------------ *
	 * Transformations
	 * ------------------------------------------------------------------ */

	/**
	 * Encode text for a Cloudinary text overlay (commas/slashes must be double-escaped).
	 */
	protected static function encode_text( $text ) {
		$text = '' !== trim( (string) $text ) ? (string) $text : 'Lowcountry Stock';
		return str_replace( array( '%2C', '%2F' ), array( '%252C', '%252F' ), rawurlencode( $text ) );
	}

	/**
	 * Watermark layer chain.
	 *
	 * @param string $size "small" (corner mark for thumbnails) or "large" (preview watermark).
	 */
	public static function watermark( $size = 'large' ) {
		$opacity = max( 5, min( 100, (int) lcs_setting( 'watermark_opacity' ) ) );
		$overlay = trim( (string) lcs_setting( 'watermark_overlay' ) );

		if ( '' !== $overlay ) {
			$id = str_replace( '/', ':', preg_replace( '#[^a-zA-Z0-9_\-/]#', '', $overlay ) );
			if ( 'small' === $size ) {
				return "l_{$id},fl_relative,w_0.22,o_{$opacity}/fl_layer_apply,g_south_east,x_14,y_14";
			}
			return "l_{$id},fl_relative,w_0.3,o_{$opacity}/fl_layer_apply,fl_tiled";
		}

		$text = self::encode_text( lcs_setting( 'watermark_text' ) );
		if ( 'small' === $size ) {
			$small = min( 100, $opacity + 20 );
			return "l_text:Arial_26_bold:{$text},co_rgb:FFFFFF,o_{$small}/fl_layer_apply,g_south_east,x_16,y_12";
		}
		return "l_text:Arial_88_bold:{$text},co_rgb:FFFFFF,o_{$opacity}/fl_layer_apply,g_center";
	}

	/**
	 * Every derived version the site uses. Each must stay in sync with eager() so it's pre-generated.
	 *
	 * @return array<string, array<string, array{t:string,ext:string}>>
	 */
	public static function variants() {
		$seconds = max( 5, min( 120, (int) lcs_setting( 'video_preview_seconds' ) ) );
		$small   = self::watermark( 'small' );
		$large   = self::watermark( 'large' );

		$variants = array(
			'image' => array(
				'thumb'   => array( 't' => "c_limit,w_720,h_720/q_auto:eco/{$small}", 'ext' => 'jpg' ),
				'preview' => array( 't' => "c_limit,w_1600,h_1600/q_auto:good/{$large}", 'ext' => 'jpg' ),
			),
			'video' => array(
				'thumb'   => array( 't' => "so_10p,c_limit,w_720,h_720/q_auto:eco/{$small}", 'ext' => 'jpg' ),
				'poster'  => array( 't' => "so_10p,c_limit,w_1600,h_1600/q_auto:good/{$large}", 'ext' => 'jpg' ),
				'clip'    => array( 't' => "du_8,c_limit,w_640,h_640,ac_none/q_auto:eco/{$small}", 'ext' => 'mp4' ),
				'preview' => array( 't' => "du_{$seconds},c_limit,w_1280,h_1280,ac_none/q_auto/{$large}", 'ext' => 'mp4' ),
			),
		);
		return apply_filters( 'lcs_cloudinary_variants', $variants );
	}

	/**
	 * Eager transformation string for the upload/explicit APIs.
	 */
	public static function eager( $resource_type ) {
		$out = array();
		foreach ( self::variants()[ $resource_type ] as $variant ) {
			$out[] = $variant['t'] . '/' . $variant['ext'];
		}
		return implode( '|', $out );
	}

	/**
	 * Signed delivery URL for an authenticated asset + transformation.
	 */
	public static function signed_url( $public_id, $resource_type, $transformation, $ext ) {
		$c         = self::config();
		$source    = $public_id . '.' . $ext;
		$to_sign   = $transformation . '/' . $source;
		$signature = substr( strtr( base64_encode( sha1( $to_sign . $c['api_secret'], true ) ), '+/', '-_' ), 0, 8 ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		return self::CDN . rawurlencode( $c['cloud_name'] ) . '/' . $resource_type . '/authenticated/s--' . $signature . '--/' . $transformation . '/' . self::encode_path( $source );
	}

	/**
	 * URL for a named variant ("thumb", "preview", "poster", "clip").
	 */
	public static function url( $public_id, $resource_type, $variant ) {
		if ( ! $public_id || ! self::is_configured() ) {
			return '';
		}
		$variants = self::variants();
		if ( empty( $variants[ $resource_type ][ $variant ] ) ) {
			return '';
		}
		$v = $variants[ $resource_type ][ $variant ];
		return self::signed_url( $public_id, $resource_type, $v['t'], $v['ext'] );
	}

	protected static function encode_path( $path ) {
		return implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) );
	}

	/* ------------------------------------------------------------------ *
	 * Upload signing (browser → Cloudinary)
	 * ------------------------------------------------------------------ */

	/**
	 * Signed parameters for one direct browser upload of a master file.
	 *
	 * @param int    $post_id       Product ID.
	 * @param string $resource_type "image" or "video".
	 * @return array
	 */
	public static function upload_params( $post_id, $resource_type ) {
		$c      = self::config();
		$folder = self::folder();
		$params = array(
			'timestamp'   => time(),
			'public_id'   => $folder . '/lcs-' . (int) $post_id . '-' . strtolower( wp_generate_password( 10, false, false ) ),
			'type'        => 'authenticated',
			'eager'       => self::eager( $resource_type ),
			'eager_async' => 'true',
			'overwrite'   => 'false',
			'tags'        => 'lowcountry-stock,wp-asset-' . (int) $post_id,
			'context'     => 'wp_post_id=' . (int) $post_id,
		);
		if ( lcs_setting( 'use_asset_folder' ) ) {
			$params['asset_folder'] = $folder;
		}
		$params['signature'] = self::sign( $params );
		$params['api_key']   = $c['api_key'];

		return array(
			'upload_url' => self::API . rawurlencode( $c['cloud_name'] ) . '/' . $resource_type . '/upload',
			'params'     => $params,
			'chunk_size' => self::CHUNK_SIZE,
		);
	}

	/* ------------------------------------------------------------------ *
	 * Server-side API calls
	 * ------------------------------------------------------------------ */

	protected static function parse_response( $response ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 400 || ! is_array( $body ) ) {
			$message = is_array( $body ) && ! empty( $body['error']['message'] ) ? $body['error']['message'] : sprintf( 'Cloudinary request failed (HTTP %d).', $code );
			return new WP_Error( 'lcs_cloudinary', $message, array( 'status' => $code ) );
		}
		return $body;
	}

	protected static function admin_get( $path, array $query = array() ) {
		$c   = self::config();
		$url = self::API . rawurlencode( $c['cloud_name'] ) . '/' . $path;
		if ( $query ) {
			$url = add_query_arg( $query, $url );
		}
		return self::parse_response(
			wp_remote_get(
				$url,
				array(
					'timeout' => 20,
					'headers' => array( 'Authorization' => 'Basic ' . base64_encode( $c['api_key'] . ':' . $c['api_secret'] ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				)
			)
		);
	}

	protected static function upload_api( $resource_type, $action, array $params ) {
		$c                   = self::config();
		$params['timestamp'] = time();
		$params['signature'] = self::sign( $params );
		$params['api_key']   = $c['api_key'];
		return self::parse_response(
			wp_remote_post(
				self::API . rawurlencode( $c['cloud_name'] ) . '/' . $resource_type . '/' . $action,
				array(
					'timeout' => 30,
					'body'    => $params,
				)
			)
		);
	}

	/**
	 * Authoritative resource details (dimensions, duration, format, bytes, camera metadata).
	 */
	public static function get_resource( $public_id, $resource_type ) {
		return self::admin_get(
			'resources/' . $resource_type . '/authenticated/' . self::encode_path( $public_id ),
			array( 'media_metadata' => 'true' )
		);
	}

	public static function destroy( $public_id, $resource_type ) {
		return self::upload_api(
			$resource_type,
			'destroy',
			array(
				'public_id'  => $public_id,
				'type'       => 'authenticated',
				'invalidate' => 'true',
			)
		);
	}

	/**
	 * Re-create all preview derivatives (e.g. after watermark settings change).
	 */
	public static function regenerate( $public_id, $resource_type ) {
		return self::upload_api(
			$resource_type,
			'explicit',
			array(
				'public_id'   => $public_id,
				'type'        => 'authenticated',
				'eager'       => self::eager( $resource_type ),
				'eager_async' => 'true',
			)
		);
	}

	public static function ping() {
		return self::admin_get( 'ping' );
	}

	/**
	 * Whether the key preview derivatives respond (eager async processing finished).
	 */
	public static function previews_ready( $public_id, $resource_type ) {
		$check = 'video' === $resource_type ? array( 'thumb', 'preview' ) : array( 'thumb' );
		foreach ( $check as $variant ) {
			$res = wp_remote_head(
				self::url( $public_id, $resource_type, $variant ),
				array(
					'timeout'     => 10,
					'redirection' => 2,
				)
			);
			if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Short-lived signed download of the protected original.
	 *
	 * @param string $public_id     Public ID.
	 * @param string $resource_type image|video.
	 * @param string $format        Original format (jpg, tif, mov, mp4…).
	 * @param int    $ttl           Seconds the link stays valid.
	 */
	public static function download_url( $public_id, $resource_type, $format, $ttl = 3600 ) {
		$c      = self::config();
		$params = array(
			'public_id'  => $public_id,
			'format'     => $format,
			'type'       => 'authenticated',
			'attachment' => 'true',
			'expires_at' => time() + (int) $ttl,
			'timestamp'  => time(),
		);
		$params['signature'] = self::sign( $params );
		$params['api_key']   = $c['api_key'];
		return self::API . rawurlencode( $c['cloud_name'] ) . '/' . $resource_type . '/download?' . http_build_query( $params, '', '&', PHP_QUERY_RFC3986 );
	}
}

/**
 * Settings screen "Test connection".
 */
add_action(
	'wp_ajax_lcs_test_connection',
	function () {
		check_ajax_referer( 'lcs_test_connection' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'lowcountry-stock' ) ), 403 );
		}
		if ( ! LCS_Cloudinary::is_configured() ) {
			wp_send_json_error( array( 'message' => __( 'Add the cloud name, API key and API secret, save, then test again.', 'lowcountry-stock' ) ) );
		}
		$result = LCS_Cloudinary::ping();
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		$c = LCS_Cloudinary::config();
		/* translators: %s: cloud name */
		wp_send_json_success( array( 'message' => sprintf( __( 'Connected to Cloudinary environment "%s".', 'lowcountry-stock' ), $c['cloud_name'] ) ) );
	}
);
