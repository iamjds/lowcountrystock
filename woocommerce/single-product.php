<?php
/**
 * Asset detail page: watermarked preview, license selector (changes price), add to cart / buy now,
 * technical details, search-word chips, related assets.
 *
 * Overrides WooCommerce's single-product.php.
 *
 * @package LowcountryStock
 * @version 1.6.4
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );

while ( have_posts() ) :
	the_post();
	$lcs_id       = get_the_ID();
	$lcs_product  = wc_get_product( $lcs_id );
	$lcs_a        = lcs_asset( $lcs_id );
	$lcs_licenses = lcs_licenses();
	$lcs_terms    = lcs_license_terms_url();
	$lcs_draft    = lcs_license_draft_url();
	$lcs_in_cart  = lcs_cart_license_for( $lcs_id );
	$lcs_selected = $lcs_in_cart ? $lcs_in_cart : lcs_default_license();
	$lcs_cats     = get_the_terms( $lcs_id, 'product_cat' );
	$lcs_cat      = ( $lcs_cats && ! is_wp_error( $lcs_cats ) ) ? $lcs_cats[0] : null;
	$lcs_tags     = get_the_terms( $lcs_id, 'product_tag' );
	$lcs_locs     = get_the_terms( $lcs_id, 'lcs_location' );
	$lcs_ratio    = max( 0.4, min( 2.6, (float) $lcs_a['ratio'] ) );
	$lcs_search   = static function ( $term ) {
		return add_query_arg(
			array(
				's'         => rawurlencode( $term ),
				'post_type' => 'product',
			),
			home_url( '/' )
		);
	};

	$lcs_details = array_filter(
		array(
			__( 'Media type', 'lowcountry-stock' )  => lcs_term_label( $lcs_id, 'lcs_media_type' ),
			__( 'Resolution', 'lowcountry-stock' )  => lcs_resolution_label( $lcs_a ),
			__( 'Dimensions', 'lowcountry-stock' )  => $lcs_a['width'] ? number_format_i18n( $lcs_a['width'] ) . ' × ' . number_format_i18n( $lcs_a['height'] ) . ' px' : '',
			__( 'Duration', 'lowcountry-stock' )    => $lcs_a['is_video'] ? lcs_format_duration( $lcs_a['duration'] ) : '',
			__( 'Orientation', 'lowcountry-stock' ) => lcs_term_label( $lcs_id, 'lcs_orientation' ),
			__( 'File format', 'lowcountry-stock' ) => strtoupper( $lcs_a['format'] ),
			__( 'File size', 'lowcountry-stock' )   => lcs_format_bytes( $lcs_a['bytes'] ),
			__( 'Capture', 'lowcountry-stock' )     => $lcs_a['drone'] ? __( 'Drone / aerial', 'lowcountry-stock' ) : __( 'Ground-level', 'lowcountry-stock' ),
			__( 'Location', 'lowcountry-stock' )    => ( $lcs_locs && ! is_wp_error( $lcs_locs ) ) ? implode( ', ', wp_list_pluck( $lcs_locs, 'name' ) ) : '',
			__( 'Category', 'lowcountry-stock' )    => $lcs_cat ? $lcs_cat->name : '',
		)
	);
	?>
	<div class="container asset-page">
		<?php woocommerce_output_all_notices(); ?>

		<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'lowcountry-stock' ); ?>">
			<a href="<?php echo esc_url( lcs_shop_url() ); ?>"><?php esc_html_e( 'Stock', 'lowcountry-stock' ); ?></a>
			<?php if ( $lcs_cat ) : ?>
				<span aria-hidden="true">/</span> <a href="<?php echo esc_url( get_term_link( $lcs_cat ) ); ?>"><?php echo esc_html( $lcs_cat->name ); ?></a>
			<?php endif; ?>
		</nav>

		<div class="asset-page__grid">
			<div class="asset-viewer">
				<div class="asset-viewer__frame" style="--ar:<?php echo esc_attr( $lcs_ratio ); ?>">
					<?php if ( $lcs_a['is_video'] && $lcs_a['previews_ready'] ) : ?>
						<video controls playsinline muted loop preload="metadata" controlslist="nodownload noremoteplayback" disablepictureinpicture poster="<?php echo esc_url( lcs_asset_url( $lcs_a, 'poster' ) ); ?>" src="<?php echo esc_url( lcs_asset_url( $lcs_a, 'preview' ) ); ?>"></video>
					<?php elseif ( $lcs_a['public_id'] ) : ?>
						<img src="<?php echo esc_url( lcs_asset_url( $lcs_a, $lcs_a['is_video'] ? 'poster' : 'preview' ) ); ?>" alt="<?php echo esc_attr( get_the_title() ); ?>" fetchpriority="high" decoding="async">
						<?php if ( $lcs_a['is_video'] ) : ?>
							<p class="asset-viewer__processing"><?php esc_html_e( 'Video preview is processing. Check back in a few minutes.', 'lowcountry-stock' ); ?></p>
						<?php endif; ?>
					<?php else : ?>
						<span class="asset-card__blank"></span>
					<?php endif; ?>
				</div>
				<p class="asset-viewer__note">
					<?php
					echo $lcs_a['is_video']
						? esc_html__( 'Preview is watermarked, reduced in size, and shortened. Your download is the full-length, full-resolution original with no watermark.', 'lowcountry-stock' )
						: esc_html__( 'Preview is watermarked and reduced in size. Your download is the full-resolution original with no watermark.', 'lowcountry-stock' );
					?>
				</p>
			</div>

			<aside class="asset-buy">
				<?php if ( $lcs_product && $lcs_product->is_featured() ) : ?>
					<span class="badge badge--choice"><?php esc_html_e( 'Lowcountry Stock Choice', 'lowcountry-stock' ); ?></span>
				<?php endif; ?>
				<h1 class="asset-buy__title"><?php the_title(); ?></h1>

				<?php if ( $lcs_product && $lcs_product->is_purchasable() ) : ?>
					<form class="license-form" method="post" action="<?php echo esc_url( get_permalink() ); ?>" data-license-form>
						<fieldset>
							<legend><?php esc_html_e( 'Choose a license', 'lowcountry-stock' ); ?></legend>
							<?php
							foreach ( $lcs_licenses as $lcs_key => $lcs_license ) :
								$lcs_price = lcs_license_price( $lcs_id, $lcs_key );
								?>
								<label class="license-option">
									<input type="radio" name="lcs_license" value="<?php echo esc_attr( $lcs_key ); ?>" data-price="<?php echo esc_attr( wp_strip_all_tags( html_entity_decode( wc_price( $lcs_price ) ) ) ); ?>" <?php checked( $lcs_selected, $lcs_key ); ?>>
									<span class="license-option__body">
										<span class="license-option__head">
											<span class="license-option__name"><?php echo esc_html( $lcs_license['name'] ); ?></span>
											<span class="license-option__price"><?php echo wp_kses_post( wc_price( $lcs_price ) ); ?></span>
										</span>
										<?php if ( $lcs_license['tagline'] ) : ?>
											<span class="license-option__tagline"><?php echo esc_html( $lcs_license['tagline'] ); ?></span>
										<?php endif; ?>
										<?php if ( $lcs_license['summary'] ) : ?>
											<ul class="license-option__uses">
												<?php foreach ( $lcs_license['summary'] as $lcs_line ) : ?>
													<li><?php echo lcs_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $lcs_line ); ?></li>
												<?php endforeach; ?>
											</ul>
										<?php endif; ?>
										<?php if ( $lcs_license['note'] ) : ?>
											<span class="license-option__note"><?php echo esc_html( $lcs_license['note'] ); ?></span>
										<?php endif; ?>
									</span>
								</label>
							<?php endforeach; ?>
						</fieldset>

						<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $lcs_id ); ?>">
						<input type="hidden" name="quantity" value="1">
						<div class="license-form__actions">
							<button type="submit" class="lcs-btn lcs-btn--primary lcs-btn--block" name="lcs_add" value="1">
								<?php echo $lcs_in_cart ? esc_html__( 'Update cart', 'lowcountry-stock' ) : esc_html__( 'Add to cart', 'lowcountry-stock' ); ?>
								<span data-license-price></span>
							</button>
							<button type="submit" class="lcs-btn lcs-btn--ghost lcs-btn--block" name="lcs_buy_now" value="1"><?php esc_html_e( 'Buy now', 'lowcountry-stock' ); ?></button>
						</div>
						<?php if ( $lcs_in_cart ) : ?>
							<p class="license-form__incart"><?php echo lcs_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php esc_html_e( 'In your cart.', 'lowcountry-stock' ); ?> <a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'View cart', 'lowcountry-stock' ); ?></a></p>
						<?php endif; ?>
					</form>
				<?php else : ?>
					<p class="notice-box"><?php esc_html_e( 'This asset isn\'t available for purchase right now.', 'lowcountry-stock' ); ?></p>
				<?php endif; ?>

				<ul class="asset-includes">
					<li><?php echo lcs_icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php
						$lcs_spec = array_filter( array( $lcs_a['width'] ? $lcs_a['width'] . '×' . $lcs_a['height'] : '', strtoupper( $lcs_a['format'] ), lcs_format_bytes( $lcs_a['bytes'] ) ) );
						/* translators: %s: file spec e.g. 6000×4000 · JPG · 18 MB */
						echo esc_html( sprintf( __( 'Instant download: original file (%s)', 'lowcountry-stock' ), implode( ' · ', $lcs_spec ) ) );
						?>
					</li>
					<li><?php echo lcs_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Royalty-free. Pay once, no subscription.', 'lowcountry-stock' ); ?></li>
					<li><?php echo lcs_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Re-download any time from your email or account', 'lowcountry-stock' ); ?></li>
				</ul>
				<?php if ( lcs_setting( 'license_special_uses' ) ) : ?>
					<p class="asset-buy__special"><?php echo esc_html( lcs_setting( 'license_special_uses' ) ); ?></p>
				<?php endif; ?>
				<?php if ( ! $lcs_terms && $lcs_draft ) : ?>
					<p class="asset-buy__terms"><a href="<?php echo esc_url( $lcs_draft ); ?>"><?php esc_html_e( 'Review the draft license terms →', 'lowcountry-stock' ); ?></a> <small><?php esc_html_e( '(only site editors see this link)', 'lowcountry-stock' ); ?></small></p>
				<?php endif; ?>
				<?php if ( $lcs_terms ) : ?>
					<p class="asset-buy__terms"><a href="<?php echo esc_url( $lcs_terms ); ?>"><?php esc_html_e( 'Compare licenses and read the full terms →', 'lowcountry-stock' ); ?></a></p>
				<?php endif; ?>
			</aside>
		</div>

		<div class="asset-page__info">
			<section class="asset-page__about">
				<h2><?php esc_html_e( 'About this asset', 'lowcountry-stock' ); ?></h2>
				<div class="entry__content"><?php the_content(); ?></div>
				<?php if ( $lcs_tags && ! is_wp_error( $lcs_tags ) ) : ?>
					<h3><?php esc_html_e( 'Related searches', 'lowcountry-stock' ); ?></h3>
					<div class="lcs-chips">
						<?php foreach ( array_slice( $lcs_tags, 0, 24 ) as $lcs_tag ) : ?>
							<a class="lcs-chip" href="<?php echo esc_url( $lcs_search( $lcs_tag->name ) ); ?>"><?php echo esc_html( $lcs_tag->name ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</section>
			<section class="asset-page__details">
				<h2><?php esc_html_e( 'Details', 'lowcountry-stock' ); ?></h2>
				<dl class="spec-list">
					<?php foreach ( $lcs_details as $lcs_label => $lcs_value ) : ?>
						<div><dt><?php echo esc_html( $lcs_label ); ?></dt><dd><?php echo esc_html( $lcs_value ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			</section>
		</div>

		<?php
		if ( $lcs_cat ) :
			$lcs_related = lcs_query_assets(
				array(
					'posts_per_page' => 12,
					'post__not_in'   => array( $lcs_id ),
					'orderby'        => 'rand',
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'taxonomy' => 'product_cat',
							'terms'    => array( $lcs_cat->term_id ),
						),
					),
				)
			);
			if ( $lcs_related->have_posts() ) :
				?>
				<section class="section">
					<div class="section__head">
						<?php /* translators: %s: category name */ ?>
						<h2><?php echo esc_html( sprintf( __( 'More from %s', 'lowcountry-stock' ), $lcs_cat->name ) ); ?></h2>
						<a class="section__more" href="<?php echo esc_url( get_term_link( $lcs_cat ) ); ?>"><?php esc_html_e( 'See all →', 'lowcountry-stock' ); ?></a>
					</div>
					<?php lcs_grid( $lcs_related ); ?>
				</section>
				<?php
			endif;
		endif;
		?>
	</div>
	<?php
endwhile;

get_footer( 'shop' );
