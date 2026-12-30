<?php
/**
 * Stock Settings: Cloudinary connection, previews/watermark, default prices, licenses, storefront copy.
 *
 * Everything is stored in a single `lcs_settings` option. Cloudinary credentials may instead be defined
 * in wp-config.php (recommended), in which case the fields are locked here.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

/**
 * License keys in display order. Stored on cart lines and orders, so don't rename them.
 */
function lcs_license_keys() {
	return array( 'social', 'standard', 'extended' );
}

/**
 * Default values. Prices and license wording are Kathleen's (Sep 21, 2026), confirmed Dec 29, 2026, when the
 * first license was renamed from "Social" to "Personal & Social".
 */
function lcs_settings_defaults() {
	return array(
		// Cloudinary.
		'cloud_name'               => '',
		'api_key'                  => '',
		'api_secret'               => '',
		'folder'                   => 'lowcountry-stock/masters',
		'use_asset_folder'         => 1,
		'delete_on_replace'        => 1,

		// Previews.
		'watermark_text'           => 'Lowcountry Stock',
		'watermark_overlay'        => '',
		'watermark_opacity'        => 45,
		'video_preview_seconds'    => 30,

		// Default prices, by media type and license.
		'price_photo_social'       => 19,
		'price_photo_standard'     => 39,
		'price_photo_extended'     => 99,
		'price_video_social'       => 39,
		'price_video_standard'     => 69,
		'price_video_extended'     => 149,

		// Licenses.
		'license_social_name'      => 'Personal & Social License',
		'license_social_tagline'   => 'For personal use and social media.',
		'license_social_summary'   => "Posts, Reels, Stories, and other social media content\nPersonal projects and displays",
		'license_social_note'      => 'Does not include paid advertising or business use outside of social media.',
		'license_standard_name'    => 'Standard Commercial License',
		'license_standard_tagline' => 'For everyday business and marketing use.',
		'license_standard_summary' => "Social media, websites, and email marketing\nBrochures and digital and print advertising\nReal estate and property marketing\nTourism marketing and other standard promotional uses",
		'license_standard_note'    => '',
		'license_extended_name'    => 'Extended Commercial License',
		'license_extended_tagline' => 'For broader, large-scale commercial use.',
		'license_extended_summary' => "Everything in the Standard Commercial License\nRegional or national campaigns\nHigh-volume distribution\nOther large-scale commercial applications",
		'license_extended_note'    => '',
		'license_special_uses'     => 'Resale, redistribution, merchandise, products for resale, and other special uses are not included in any license. They require separate licensing and written permission from Lowcountry Stock.',
		'license_page_id'          => 0,

		// Storefront.
		'hero_heading'             => 'Lowcountry photos, video & drone footage',
		'hero_subheading'          => 'Royalty-free stock shot across Charleston and the South Carolina coast. Instant download, simple licensing.',
		'popular_searches'         => 'marsh, Charleston, sunset, beach, birds, Spanish moss, rain, harbor',
		'promo_text'               => '',
		'promo_ends'               => '',
	);
}

/**
 * Read one setting (with defaults applied).
 *
 * @param string $key Setting key.
 * @return mixed
 */
function lcs_setting( $key ) {
	$opts     = get_option( 'lcs_settings', array() );
	$opts     = is_array( $opts ) ? $opts : array();
	$defaults = lcs_settings_defaults();
	if ( array_key_exists( $key, $opts ) ) {
		return $opts[ $key ];
	}
	return isset( $defaults[ $key ] ) ? $defaults[ $key ] : null;
}

/**
 * Settings fields for one license.
 *
 * @param string $key   License key.
 * @param string $label Short label for the settings screen.
 */
function lcs_license_fields( $key, $label ) {
	return array(
		/* translators: %s: license */
		"license_{$key}_name"    => array( 'label' => sprintf( __( '%s: name', 'lowcountry-stock' ), $label ), 'type' => 'text' ),
		/* translators: %s: license */
		"license_{$key}_tagline" => array( 'label' => sprintf( __( '%s: one-line description', 'lowcountry-stock' ), $label ), 'type' => 'text' ),
		/* translators: %s: license */
		"license_{$key}_summary" => array( 'label' => sprintf( __( '%s: what it includes', 'lowcountry-stock' ), $label ), 'type' => 'textarea', 'help' => __( 'One use per line.', 'lowcountry-stock' ) ),
		/* translators: %s: license */
		"license_{$key}_note"    => array( 'label' => sprintf( __( '%s: what it doesn\'t include', 'lowcountry-stock' ), $label ), 'type' => 'text', 'help' => __( 'Optional.', 'lowcountry-stock' ) ),
	);
}

/**
 * Field schema for the settings screen.
 */
function lcs_settings_schema() {
	return array(
		'cloudinary' => array(
			'title'  => __( 'Cloudinary connection', 'lowcountry-stock' ),
			'desc'   => __( 'Masters are uploaded straight from the browser to Cloudinary as authenticated (private) assets. WordPress only stores the Cloudinary ID and metadata. For production, define these as constants in site config (wp-config.php or a must-use plugin) instead (see README).', 'lowcountry-stock' ),
			'fields' => array(
				'cloud_name'        => array( 'label' => __( 'Cloud name', 'lowcountry-stock' ), 'type' => 'text', 'const' => 'LCS_CLOUDINARY_CLOUD_NAME' ),
				'api_key'           => array( 'label' => __( 'API key', 'lowcountry-stock' ), 'type' => 'text', 'const' => 'LCS_CLOUDINARY_API_KEY' ),
				'api_secret'        => array( 'label' => __( 'API secret', 'lowcountry-stock' ), 'type' => 'password', 'const' => 'LCS_CLOUDINARY_API_SECRET', 'help' => __( 'Leave blank to keep the saved secret.', 'lowcountry-stock' ) ),
				'folder'            => array( 'label' => __( 'Masters folder', 'lowcountry-stock' ), 'type' => 'text', 'help' => __( 'Letters, numbers, dashes, underscores and slashes only.', 'lowcountry-stock' ) ),
				'use_asset_folder'  => array( 'label' => __( 'Also file uploads into this Media Library folder (dynamic folder mode)', 'lowcountry-stock' ), 'type' => 'checkbox' ),
				'delete_on_replace' => array( 'label' => __( 'Delete the old Cloudinary file when an asset\'s file is replaced, removed, or the asset is permanently deleted', 'lowcountry-stock' ), 'type' => 'checkbox' ),
			),
		),
		'previews'   => array(
			'title'  => __( 'Previews & watermark', 'lowcountry-stock' ),
			'desc'   => __( 'Changing these after uploads changes every preview URL. Use "Rebuild previews" on video assets afterwards so Cloudinary pre-generates the new versions.', 'lowcountry-stock' ),
			'fields' => array(
				'watermark_text'        => array( 'label' => __( 'Watermark text', 'lowcountry-stock' ), 'type' => 'text' ),
				'watermark_overlay'     => array( 'label' => __( 'Watermark logo (Cloudinary public ID)', 'lowcountry-stock' ), 'type' => 'text', 'help' => __( 'Optional. Upload a white, transparent PNG logo to Cloudinary as a public asset and paste its public ID here. When set, a tiled logo replaces the text watermark.', 'lowcountry-stock' ) ),
				'watermark_opacity'     => array( 'label' => __( 'Watermark opacity (%)', 'lowcountry-stock' ), 'type' => 'number', 'min' => 5, 'max' => 100 ),
				'video_preview_seconds' => array( 'label' => __( 'Video preview length (seconds)', 'lowcountry-stock' ), 'type' => 'number', 'min' => 5, 'max' => 120 ),
			),
		),
		'pricing'    => array(
			'title'  => __( 'Default prices', 'lowcountry-stock' ),
			'desc'   => __( 'What every photo and every video costs under each license. Changing a price here updates every asset that uses the default. Assets with a custom price keep it. Drone photos and videos use the same prices.', 'lowcountry-stock' ),
			'fields' => array(
				'price_photo_social'   => array( 'label' => __( 'Photo: Personal & Social', 'lowcountry-stock' ), 'type' => 'number', 'min' => 1, 'step' => '0.01' ),
				'price_photo_standard' => array( 'label' => __( 'Photo: Standard Commercial', 'lowcountry-stock' ), 'type' => 'number', 'min' => 1, 'step' => '0.01' ),
				'price_photo_extended' => array( 'label' => __( 'Photo: Extended Commercial', 'lowcountry-stock' ), 'type' => 'number', 'min' => 1, 'step' => '0.01' ),
				'price_video_social'   => array( 'label' => __( 'Video: Personal & Social', 'lowcountry-stock' ), 'type' => 'number', 'min' => 1, 'step' => '0.01' ),
				'price_video_standard' => array( 'label' => __( 'Video: Standard Commercial', 'lowcountry-stock' ), 'type' => 'number', 'min' => 1, 'step' => '0.01' ),
				'price_video_extended' => array( 'label' => __( 'Video: Extended Commercial', 'lowcountry-stock' ), 'type' => 'number', 'min' => 1, 'step' => '0.01' ),
			),
		),
		'licenses'   => array(
			'title'  => __( 'Licenses', 'lowcountry-stock' ),
			'desc'   => __( 'Shown on every asset page. The full terms live on the License Terms page, so keep the two in step.', 'lowcountry-stock' ),
			'fields' => array_merge(
				lcs_license_fields( 'social', __( 'Personal & Social', 'lowcountry-stock' ) ),
				lcs_license_fields( 'standard', __( 'Standard Commercial', 'lowcountry-stock' ) ),
				lcs_license_fields( 'extended', __( 'Extended Commercial', 'lowcountry-stock' ) ),
				array(
					'license_special_uses' => array( 'label' => __( 'Special uses', 'lowcountry-stock' ), 'type' => 'textarea', 'help' => __( 'Shown near the license choices on every asset page.', 'lowcountry-stock' ) ),
					'license_page_id'      => array( 'label' => __( 'License Terms page', 'lowcountry-stock' ), 'type' => 'page' ),
				)
			),
		),
		'storefront' => array(
			'title'  => __( 'Storefront', 'lowcountry-stock' ),
			'desc'   => '',
			'fields' => array(
				'hero_heading'     => array( 'label' => __( 'Homepage heading', 'lowcountry-stock' ), 'type' => 'text' ),
				'hero_subheading'  => array( 'label' => __( 'Homepage subheading', 'lowcountry-stock' ), 'type' => 'textarea' ),
				'popular_searches' => array( 'label' => __( 'Popular searches (comma separated)', 'lowcountry-stock' ), 'type' => 'text' ),
				'promo_text'       => array( 'label' => __( 'Promotion banner text', 'lowcountry-stock' ), 'type' => 'text', 'help' => __( 'Optional. Pair with a WooCommerce coupon for time-limited promotions, e.g. "20% off all drone footage this weekend with code MARSH20".', 'lowcountry-stock' ) ),
				'promo_ends'       => array( 'label' => __( 'Hide banner after', 'lowcountry-stock' ), 'type' => 'datetime-local' ),
			),
		),
	);
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'lcs_settings_group',
			'lcs_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'lcs_sanitize_settings',
				'default'           => array(),
			)
		);
	}
);

/**
 * Sanitize the settings array against the schema.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function lcs_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$old   = get_option( 'lcs_settings', array() );
	$old   = is_array( $old ) ? $old : array();
	$out   = $old;

	foreach ( lcs_settings_schema() as $section ) {
		foreach ( $section['fields'] as $key => $field ) {
			if ( ! empty( $field['const'] ) && defined( $field['const'] ) ) {
				continue; // Locked by wp-config.
			}
			$raw = isset( $input[ $key ] ) ? $input[ $key ] : null;
			switch ( $field['type'] ) {
				case 'checkbox':
					$out[ $key ] = empty( $raw ) ? 0 : 1;
					break;
				case 'number':
					$val = is_numeric( $raw ) ? (float) $raw : (float) lcs_settings_defaults()[ $key ];
					if ( isset( $field['min'] ) ) {
						$val = max( (float) $field['min'], $val );
					}
					if ( isset( $field['max'] ) ) {
						$val = min( (float) $field['max'], $val );
					}
					$out[ $key ] = $val;
					break;
				case 'password':
					$raw = is_string( $raw ) ? trim( $raw ) : '';
					if ( '' !== $raw ) {
						$out[ $key ] = sanitize_text_field( $raw );
					}
					break;
				case 'textarea':
					$out[ $key ] = sanitize_textarea_field( (string) $raw );
					break;
				case 'select':
					$out[ $key ] = isset( $field['options'][ $raw ] ) ? $raw : key( $field['options'] );
					break;
				case 'page':
					$out[ $key ] = absint( $raw );
					break;
				default:
					$out[ $key ] = sanitize_text_field( (string) $raw );
			}
		}
	}

	if ( isset( $out['folder'] ) ) {
		$out['folder'] = trim( preg_replace( '#[^a-zA-Z0-9_\-/]#', '', $out['folder'] ), '/' );
		if ( '' === $out['folder'] ) {
			$out['folder'] = lcs_settings_defaults()['folder'];
		}
	}
	return $out;
}

add_action(
	'admin_menu',
	function () {
		$parent = post_type_exists( 'product' ) ? 'edit.php?post_type=product' : 'options-general.php';
		add_submenu_page(
			$parent,
			__( 'Lowcountry Stock Settings', 'lowcountry-stock' ),
			__( 'Stock Settings', 'lowcountry-stock' ),
			'manage_options',
			'lcs-settings',
			'lcs_render_settings_page'
		);
		add_submenu_page(
			$parent,
			__( 'How to Upload an Asset', 'lowcountry-stock' ),
			__( 'Upload Guide', 'lowcountry-stock' ),
			post_type_exists( 'product' ) ? 'edit_products' : 'manage_options',
			'lcs-guide',
			'lcs_render_guide_page'
		);
	},
	60
);

/**
 * Render the settings screen.
 */
function lcs_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts = get_option( 'lcs_settings', array() );
	$opts = is_array( $opts ) ? $opts : array();
	?>
	<div class="wrap lcs-settings">
		<h1><?php esc_html_e( 'Lowcountry Stock Settings', 'lowcountry-stock' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'lcs_settings_group' ); ?>
			<?php foreach ( lcs_settings_schema() as $section_id => $section ) : ?>
				<h2 class="title"><?php echo esc_html( $section['title'] ); ?></h2>
				<?php if ( $section['desc'] ) : ?>
					<p class="description"><?php echo esc_html( $section['desc'] ); ?></p>
				<?php endif; ?>
				<table class="form-table" role="presentation">
					<?php
					foreach ( $section['fields'] as $key => $field ) :
						$locked = ! empty( $field['const'] ) && defined( $field['const'] );
						$value  = array_key_exists( $key, $opts ) ? $opts[ $key ] : lcs_settings_defaults()[ $key ];
						$name   = 'lcs_settings[' . $key . ']';
						$id     = 'lcs_' . $key;
						?>
						<tr>
							<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
							<td>
								<?php
								if ( $locked ) {
									echo '<code>' . esc_html( 'password' === $field['type'] ? '••••••••' : constant( $field['const'] ) ) . '</code> ';
									/* translators: %s: constant name */
									echo '<span class="description">' . esc_html( sprintf( __( 'Defined in site config (%s).', 'lowcountry-stock' ), $field['const'] ) ) . '</span>';
								} else {
									switch ( $field['type'] ) {
										case 'checkbox':
											printf( '<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label>', esc_attr( $id ), esc_attr( $name ), checked( ! empty( $value ), true, false ), esc_html__( 'Enabled', 'lowcountry-stock' ) );
											break;
										case 'textarea':
											printf( '<textarea id="%1$s" name="%2$s" rows="4" class="large-text">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
											break;
										case 'select':
											printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
											foreach ( $field['options'] as $opt_value => $opt_label ) {
												printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $opt_value ), selected( $value, $opt_value, false ), esc_html( $opt_label ) );
											}
											echo '</select>';
											break;
										case 'page':
											wp_dropdown_pages(
												array(
													'name'             => esc_attr( $name ),
													'id'               => esc_attr( $id ),
													'selected'         => (int) $value,
													'show_option_none' => esc_html__( '— Select —', 'lowcountry-stock' ),
													'option_none_value' => '0',
													'post_status'      => array( 'publish', 'draft', 'private' ),
												)
											);
											break;
										case 'password':
											$has = ! empty( $opts[ $key ] );
											printf( '<input type="password" id="%1$s" name="%2$s" value="" class="regular-text" autocomplete="new-password" placeholder="%3$s">', esc_attr( $id ), esc_attr( $name ), $has ? esc_attr__( 'Saved — enter a new value to replace', 'lowcountry-stock' ) : '' );
											break;
										default:
											$type  = in_array( $field['type'], array( 'number', 'datetime-local' ), true ) ? $field['type'] : 'text';
											$extra = '';
											foreach ( array( 'min', 'max', 'step' ) as $attr ) {
												if ( isset( $field[ $attr ] ) ) {
													$extra .= sprintf( ' %s="%s"', $attr, esc_attr( $field[ $attr ] ) );
												}
											}
											printf( '<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="regular-text"%5$s>', esc_attr( $type ), esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), $extra ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $extra escaped above.
									}
								}
								if ( ! empty( $field['help'] ) && ! $locked ) {
									echo '<p class="description">' . esc_html( $field['help'] ) . '</p>';
								}
								?>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php if ( 'cloudinary' === $section_id ) : ?>
					<p>
						<button type="button" class="button" id="lcs-test-connection" data-nonce="<?php echo esc_attr( wp_create_nonce( 'lcs_test_connection' ) ); ?>"><?php esc_html_e( 'Test connection', 'lowcountry-stock' ); ?></button>
						<span id="lcs-test-result" class="lcs-test-result" aria-live="polite"></span>
					</p>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Plain-language upload guide for Kathleen (and any future Asset Manager).
 */
function lcs_render_guide_page() {
	?>
	<div class="wrap lcs-guide">
		<h1><?php esc_html_e( 'How to upload a new asset', 'lowcountry-stock' ); ?></h1>
		<ol>
			<li><strong>Assets → Add New Asset.</strong></li>
			<li><strong>Upload the final file</strong> in the “Asset Upload Checklist” box. Use the full-resolution export, the exact file a buyer receives. It goes straight to Cloudinary, so large files are fine. Keep the tab open until it finishes.</li>
			<li><strong>Title</strong>: what a buyer sees, e.g. “Morning fog over the Ashley River marsh”.</li>
			<li><strong>Description</strong>: one or two sentences about the scene, place, and time of day.</li>
			<li><strong>Browse Category</strong> (right side): pick the one broad group it belongs in, like Marsh or Beach.</li>
			<li><strong>Search Words</strong> (right side): words someone might type to find it, e.g. <em>salt marsh, egret, fog, sunrise, Charleston</em>. Use as many as you like. Customers never see this list; it only powers search.</li>
			<li><strong>Location</strong> (optional): the town or landmark, e.g. Folly Beach, Shem Creek.</li>
			<li><strong>Pricing</strong>: nothing to do for most assets. Photos and videos each get their default price for all three licenses, and drone work costs the same. For an exceptional piece, type a custom price next to any license. Clear the box to go back to the default.</li>
			<li><strong>Publish.</strong> If something is missing, the asset is saved as a draft and the checklist tells you what to add.</li>
		</ol>
		<h2><?php esc_html_e( 'Filled in automatically', 'lowcountry-stock' ); ?></h2>
		<p>Thumbnails, watermarked previews, video previews, media type (photo/video), orientation, resolution, and video length all come from the file itself. Drone footage is detected from DJI and other drone camera data when possible. Check the “Drone footage?” setting before you publish.</p>
		<h2><?php esc_html_e( 'Checking licenses and prices', 'lowcountry-stock' ); ?></h2>
		<p>Every photo and video offers the same three licenses, and the buyer picks one on the asset's page. The Assets list shows each asset's three prices in order (Personal &amp; Social / Standard Commercial / Extended Commercial) and marks the ones with a custom price. The site owner can change the default prices and license wording for everything in <strong>Assets → Stock Settings</strong>.</p>
		<h2><?php esc_html_e( 'Uploading several similar shots', 'lowcountry-stock' ); ?></h2>
		<p>In the Assets list, hover an existing asset and click <strong>Duplicate</strong>. The copy keeps the category, search words, location, and pricing but starts with no file. Upload the new file, change the title, and adjust anything that is different.</p>
		<h2><?php esc_html_e( 'Please don\'t', 'lowcountry-stock' ); ?></h2>
		<p>Don't upload files directly in the Cloudinary dashboard. They would have no title, category, price, or search words on the website. Always upload through this screen.</p>
	</div>
	<?php
}
