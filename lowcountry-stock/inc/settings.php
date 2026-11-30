<?php
/**
 * Stock Settings: Cloudinary connection, previews/watermark, pricing classes, license tiers, storefront copy.
 *
 * Everything is stored in a single `lcs_settings` option. Cloudinary credentials may instead be defined
 * in wp-config.php (recommended), in which case the fields are locked here.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default values. Prices are placeholders until Kathleen confirms exact launch prices.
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

		// Pricing (Standard License price per class; Extended is derived).
		'price_standard_photo'     => 39,
		'price_premium_photo'      => 69,
		'price_standard_video'     => 69,
		'price_premium_video'      => 119,
		'extended_mode'            => 'multiplier',
		'extended_amount'          => 3,

		// Licenses.
		'license_standard_name'    => 'Standard License',
		'license_standard_summary' => "Websites, social media, and digital marketing\nReal estate listings and presentations\nPrint marketing and advertising\nEditorial and personal projects",
		'license_extended_name'    => 'Extended Commercial License',
		'license_extended_summary' => "Everything in the Standard License\nProducts and merchandise for resale\nPrint-on-demand and physical goods\nBroadcast, film, and large-scale campaigns",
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
			'title'  => __( 'Pricing classes', 'lowcountry-stock' ),
			'desc'   => __( 'Standard License price for each class. Any asset can override its own price. Working ranges: Standard Photo $29–79, Premium Photo $49–129, Standard Video $49–129, Premium Video $79–199.', 'lowcountry-stock' ),
			'fields' => array(
				'price_standard_photo' => array( 'label' => __( 'Standard Photo', 'lowcountry-stock' ), 'type' => 'number', 'min' => 0, 'step' => '0.01' ),
				'price_premium_photo'  => array( 'label' => __( 'Premium Photo', 'lowcountry-stock' ), 'type' => 'number', 'min' => 0, 'step' => '0.01' ),
				'price_standard_video' => array( 'label' => __( 'Standard Video', 'lowcountry-stock' ), 'type' => 'number', 'min' => 0, 'step' => '0.01' ),
				'price_premium_video'  => array( 'label' => __( 'Premium Video', 'lowcountry-stock' ), 'type' => 'number', 'min' => 0, 'step' => '0.01' ),
				'extended_mode'        => array(
					'label'   => __( 'Extended Commercial uplift', 'lowcountry-stock' ),
					'type'    => 'select',
					'options' => array(
						'multiplier' => __( 'Multiply the Standard price', 'lowcountry-stock' ),
						'flat'       => __( 'Add a flat amount to the Standard price', 'lowcountry-stock' ),
					),
				),
				'extended_amount'      => array( 'label' => __( 'Uplift amount', 'lowcountry-stock' ), 'type' => 'number', 'min' => 0, 'step' => '0.01', 'help' => __( 'e.g. 3 = three times the Standard price (multiplier), or 100 = Standard + $100 (flat). Multiplied prices round to the nearest dollar.', 'lowcountry-stock' ) ),
			),
		),
		'licenses'   => array(
			'title'  => __( 'License tiers', 'lowcountry-stock' ),
			'desc'   => __( 'Shown on every asset page. One line per bullet. Full legal terms live on the License Terms page.', 'lowcountry-stock' ),
			'fields' => array(
				'license_standard_name'    => array( 'label' => __( 'Standard tier name', 'lowcountry-stock' ), 'type' => 'text' ),
				'license_standard_summary' => array( 'label' => __( 'Standard tier bullets', 'lowcountry-stock' ), 'type' => 'textarea' ),
				'license_extended_name'    => array( 'label' => __( 'Extended tier name', 'lowcountry-stock' ), 'type' => 'text' ),
				'license_extended_summary' => array( 'label' => __( 'Extended tier bullets', 'lowcountry-stock' ), 'type' => 'textarea' ),
				'license_page_id'          => array( 'label' => __( 'License Terms page', 'lowcountry-stock' ), 'type' => 'page' ),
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
			<li><strong>Pricing class</strong>: pick Standard or Premium. Override the price only when one asset needs a different price.</li>
			<li><strong>Publish.</strong> If something is missing, the asset is saved as a draft and the checklist tells you what to add.</li>
		</ol>
		<h2><?php esc_html_e( 'Filled in automatically', 'lowcountry-stock' ); ?></h2>
		<p>Thumbnails, watermarked previews, video previews, media type (photo/video), orientation, resolution, and video length all come from the file itself. Drone footage is detected from DJI and other drone camera data when possible. Check the “Drone footage?” setting before you publish.</p>
		<h2><?php esc_html_e( 'Uploading several similar shots', 'lowcountry-stock' ); ?></h2>
		<p>In the Assets list, hover an existing asset and click <strong>Duplicate</strong>. The copy keeps the category, search words, location, and pricing but starts with no file. Upload the new file, change the title, and adjust anything that is different.</p>
		<h2><?php esc_html_e( 'Please don\'t', 'lowcountry-stock' ); ?></h2>
		<p>Don't upload files directly in the Cloudinary dashboard. They would have no title, category, price, or search words on the website. Always upload through this screen.</p>
	</div>
	<?php
}
