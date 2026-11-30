<?php
/**
 * Result card for the justified asset grid.
 *
 * @package LowcountryStock
 * @var array $args { id: int }
 */

defined( 'ABSPATH' ) || exit;

$lcs_id    = isset( $args['id'] ) ? (int) $args['id'] : get_the_ID();
$lcs_a     = lcs_asset( $lcs_id );
$lcs_thumb = lcs_asset_url( $lcs_a, 'thumb' );
$lcs_clip  = ( $lcs_a['is_video'] && $lcs_a['previews_ready'] ) ? lcs_asset_url( $lcs_a, 'clip' ) : '';
$lcs_ratio = max( 0.5, min( 2.4, (float) $lcs_a['ratio'] ) );
$lcs_tw    = $lcs_a['width'] ? (int) round( $lcs_ratio >= 1 ? 720 : 720 * $lcs_ratio ) : 720;
$lcs_th    = $lcs_a['width'] ? (int) round( $lcs_ratio >= 1 ? 720 / $lcs_ratio : 720 ) : 480;
$lcs_prod  = function_exists( 'wc_get_product' ) ? wc_get_product( $lcs_id ) : null;
$lcs_title = get_the_title( $lcs_id );
?>
<a class="asset-card<?php echo $lcs_a['is_video'] ? ' asset-card--video' : ''; ?>" href="<?php echo esc_url( get_permalink( $lcs_id ) ); ?>" style="--ar:<?php echo esc_attr( $lcs_ratio ); ?>" <?php echo $lcs_clip ? 'data-clip="' . esc_url( $lcs_clip ) . '"' : ''; ?>>
	<?php if ( $lcs_thumb ) : ?>
		<img src="<?php echo esc_url( $lcs_thumb ); ?>" alt="<?php echo esc_attr( $lcs_title ); ?>" width="<?php echo esc_attr( $lcs_tw ); ?>" height="<?php echo esc_attr( $lcs_th ); ?>" loading="lazy" decoding="async">
	<?php else : ?>
		<span class="asset-card__blank" aria-hidden="true"></span>
	<?php endif; ?>

	<span class="asset-card__badges">
		<?php if ( $lcs_prod && $lcs_prod->is_featured() ) : ?>
			<span class="badge badge--choice"><?php esc_html_e( 'LCS Choice', 'lowcountry-stock' ); ?></span>
		<?php endif; ?>
		<?php if ( $lcs_a['drone'] ) : ?>
			<span class="badge" title="<?php esc_attr_e( 'Drone / aerial', 'lowcountry-stock' ); ?>"><?php echo lcs_icon( 'drone' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="screen-reader-text"><?php esc_html_e( 'Drone', 'lowcountry-stock' ); ?></span></span>
		<?php endif; ?>
		<?php if ( $lcs_a['is_video'] ) : ?>
			<span class="badge badge--video"><?php echo lcs_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( lcs_format_duration( $lcs_a['duration'] ) ); ?></span>
		<?php endif; ?>
	</span>

	<span class="asset-card__meta">
		<span class="asset-card__title"><?php echo esc_html( $lcs_title ); ?></span>
		<?php if ( function_exists( 'lcs_standard_price' ) ) : ?>
			<span class="asset-card__price"><?php echo wp_kses_post( wc_price( lcs_standard_price( $lcs_id ) ) ); ?></span>
		<?php endif; ?>
	</span>
</a>
