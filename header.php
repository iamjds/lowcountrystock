<?php
/**
 * Site header.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'lowcountry-stock' ); ?></a>

<?php lcs_promo_banner(); ?>

<header class="site-header<?php echo is_front_page() ? ' site-header--home' : ''; ?>">
	<div class="container site-header__inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php
			if ( has_custom_logo() ) {
				$lcs_logo = wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'brand__logo', 'alt' => get_bloginfo( 'name' ) ) );
				echo wp_kses_post( $lcs_logo );
			} else {
				?>
				<svg class="brand__mark" viewBox="0 0 40 40" width="34" height="34" aria-hidden="true"><circle cx="20" cy="20" r="19" fill="var(--sea)"/><path d="M6 25c5-4 9-4 14 0s9 4 14 0" stroke="#fff" stroke-width="2.4" fill="none" stroke-linecap="round"/><path d="M13 22V13m4 9V10m4 12v-8m4 8V12" stroke="var(--sand)" stroke-width="2" stroke-linecap="round"/></svg>
				<span class="brand__name"><?php bloginfo( 'name' ); ?></span>
				<?php
			}
			?>
		</a>

		<?php if ( ! is_front_page() ) : ?>
			<div class="site-header__search"><?php lcs_search_form( array( 'value' => get_search_query( false ) ) ); ?></div>
		<?php endif; ?>

		<nav class="primary-nav" id="primary-nav" aria-label="<?php esc_attr_e( 'Primary', 'lowcountry-stock' ); ?>">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'depth'          => 2,
					)
				);
			} elseif ( taxonomy_exists( 'product_cat' ) ) {
				lcs_default_nav();
			}
			?>
		</nav>

		<div class="header-actions">
			<?php if ( lcs_wc_active() ) : ?>
				<a class="header-action" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
					<?php echo lcs_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="header-action__label"><?php echo is_user_logged_in() ? esc_html__( 'Account', 'lowcountry-stock' ) : esc_html__( 'Sign in', 'lowcountry-stock' ); ?></span>
				</a>
				<?php $lcs_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0; ?>
				<a class="header-action header-action--cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
					<?php echo lcs_icon( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Cart', 'lowcountry-stock' ); ?></span>
					<?php if ( $lcs_count ) : ?>
						<span class="cart-count"><?php echo esc_html( number_format_i18n( $lcs_count ) ); ?></span>
					<?php endif; ?>
				</a>
			<?php endif; ?>
			<button class="header-action nav-toggle" type="button" aria-controls="primary-nav" aria-expanded="false">
				<?php echo lcs_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'lowcountry-stock' ); ?></span>
			</button>
		</div>
	</div>
</header>

<main id="main" class="site-main">
