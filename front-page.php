<?php
/**
 * Homepage: search-first hero (iStock/Getty/Shutterstock direction), categories as the secondary path,
 * LCS Choice picks, newest additions.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( ! lcs_wc_active() ) {
	echo '<div class="container page-body"><p>' . esc_html__( 'Activate WooCommerce to load the stock library.', 'lowcountry-stock' ) . '</p></div>';
	get_footer();
	return;
}

// Hero background: newest featured video (watermarked preview), else newest featured photo, else newest asset.
$lcs_hero = null;
foreach ( array( array( 'tax_query' => lcs_featured_tax_query() ), array() ) as $lcs_args ) { // phpcs:ignore WordPress.DB.SlowDBQuery
	$lcs_q = lcs_query_assets( array_merge( array( 'posts_per_page' => 6, 'fields' => 'ids' ), $lcs_args ) );
	foreach ( $lcs_q->posts as $lcs_pid ) {
		$lcs_a = lcs_asset( (int) $lcs_pid );
		if ( $lcs_a['is_video'] && $lcs_a['previews_ready'] ) {
			$lcs_hero = $lcs_a;
			break 2;
		}
		if ( ! $lcs_hero ) {
			$lcs_hero = $lcs_a;
		}
	}
	if ( $lcs_hero ) {
		break;
	}
}

$lcs_featured = lcs_query_assets(
	array(
		'posts_per_page' => 12,
		'tax_query'      => lcs_featured_tax_query(), // phpcs:ignore WordPress.DB.SlowDBQuery
	)
);
$lcs_latest   = lcs_query_assets( array( 'posts_per_page' => 18 ) );
?>

<section class="hero">
	<div class="hero__media" aria-hidden="true">
		<?php if ( $lcs_hero && $lcs_hero['is_video'] && $lcs_hero['previews_ready'] ) : ?>
			<video autoplay muted loop playsinline preload="metadata" poster="<?php echo esc_url( lcs_asset_url( $lcs_hero, 'poster' ) ); ?>" src="<?php echo esc_url( lcs_asset_url( $lcs_hero, 'preview' ) ); ?>"></video>
		<?php elseif ( $lcs_hero ) : ?>
			<img src="<?php echo esc_url( lcs_asset_url( $lcs_hero, $lcs_hero['is_video'] ? 'poster' : 'preview' ) ); ?>" alt="" fetchpriority="high">
		<?php endif; ?>
	</div>
	<div class="container hero__inner">
		<h1 class="hero__title"><?php echo esc_html( lcs_setting( 'hero_heading' ) ); ?></h1>
		<p class="hero__sub"><?php echo esc_html( lcs_setting( 'hero_subheading' ) ); ?></p>
		<?php lcs_search_form( array( 'size' => 'large' ) ); ?>
		<?php lcs_popular_searches(); ?>
	</div>
</section>

<section class="section">
	<div class="container">
		<div class="section__head">
			<h2><?php esc_html_e( 'Browse by place', 'lowcountry-stock' ); ?></h2>
			<a class="section__more" href="<?php echo esc_url( lcs_shop_url() ); ?>"><?php esc_html_e( 'See everything →', 'lowcountry-stock' ); ?></a>
		</div>
		<?php lcs_category_tiles(); ?>
	</div>
</section>

<?php if ( $lcs_featured->have_posts() ) : ?>
	<section class="section">
		<div class="container">
			<div class="section__head">
				<h2><?php esc_html_e( 'Lowcountry Stock Choice', 'lowcountry-stock' ); ?></h2>
				<p class="section__note"><?php esc_html_e( 'Hand-picked favorites from the library.', 'lowcountry-stock' ); ?></p>
			</div>
			<?php lcs_grid( $lcs_featured ); ?>
		</div>
	</section>
<?php endif; ?>

<section class="section section--sand">
	<div class="container value-props">
		<div>
			<h3><?php esc_html_e( 'Royalty-free licensing', 'lowcountry-stock' ); ?></h3>
			<p><?php esc_html_e( 'Pay once, with no subscription. Three simple licenses for social media, everyday business, and large-scale campaigns.', 'lowcountry-stock' ); ?></p>
		</div>
		<div>
			<h3><?php esc_html_e( 'Instant, full-res download', 'lowcountry-stock' ); ?></h3>
			<p><?php esc_html_e( 'Get the original file with no watermark right after checkout, and download it again any time.', 'lowcountry-stock' ); ?></p>
		</div>
		<div>
			<h3><?php esc_html_e( 'Shot in the Lowcountry', 'lowcountry-stock' ); ?></h3>
			<p><?php esc_html_e( 'Marsh, beach, downtown, and wildlife from Charleston to Hilton Head, by a local photographer.', 'lowcountry-stock' ); ?></p>
		</div>
	</div>
</section>

<?php if ( $lcs_latest->have_posts() ) : ?>
	<section class="section">
		<div class="container">
			<div class="section__head">
				<h2><?php esc_html_e( 'New in the library', 'lowcountry-stock' ); ?></h2>
				<a class="section__more" href="<?php echo esc_url( lcs_shop_url( array( 'orderby' => 'date' ) ) ); ?>"><?php esc_html_e( 'See all new →', 'lowcountry-stock' ); ?></a>
			</div>
			<?php lcs_grid( $lcs_latest ); ?>
		</div>
	</section>
<?php endif; ?>

<?php
get_footer();
