<?php
/**
 * Site footer.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;
$lcs_terms = function_exists( 'lcs_license_terms_url' ) ? lcs_license_terms_url() : '';
?>
</main>

<footer class="site-footer">
	<div class="container site-footer__grid">
		<div class="site-footer__brand">
			<p class="site-footer__name"><?php bloginfo( 'name' ); ?></p>
			<p><?php esc_html_e( 'Royalty-free photos, video and drone footage of the South Carolina Lowcountry.', 'lowcountry-stock' ); ?></p>
		</div>
		<div>
			<p class="site-footer__h"><?php esc_html_e( 'Browse', 'lowcountry-stock' ); ?></p>
			<ul>
				<li><a href="<?php echo esc_url( lcs_shop_url( array( 'media' => 'photo' ) ) ); ?>"><?php esc_html_e( 'Photos', 'lowcountry-stock' ); ?></a></li>
				<li><a href="<?php echo esc_url( lcs_shop_url( array( 'media' => 'video' ) ) ); ?>"><?php esc_html_e( 'Videos', 'lowcountry-stock' ); ?></a></li>
				<li><a href="<?php echo esc_url( lcs_shop_url( array( 'capture' => 'drone' ) ) ); ?>"><?php esc_html_e( 'Drone footage', 'lowcountry-stock' ); ?></a></li>
				<li><a href="<?php echo esc_url( lcs_shop_url() ); ?>"><?php esc_html_e( 'Everything', 'lowcountry-stock' ); ?></a></li>
			</ul>
		</div>
		<div>
			<p class="site-footer__h"><?php esc_html_e( 'Help', 'lowcountry-stock' ); ?></p>
			<?php
			if ( has_nav_menu( 'footer' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => false,
						'depth'          => 1,
					)
				);
			} else {
				echo '<ul>';
				if ( $lcs_terms ) {
					echo '<li><a href="' . esc_url( $lcs_terms ) . '">' . esc_html__( 'License terms', 'lowcountry-stock' ) . '</a></li>';
				}
				foreach ( array( 'faq' => __( 'FAQ', 'lowcountry-stock' ), 'about' => __( 'About', 'lowcountry-stock' ), 'contact' => __( 'Contact', 'lowcountry-stock' ) ) as $lcs_slug => $lcs_label ) {
					$lcs_page = get_page_by_path( $lcs_slug );
					if ( $lcs_page && 'publish' === $lcs_page->post_status ) {
						echo '<li><a href="' . esc_url( get_permalink( $lcs_page ) ) . '">' . esc_html( $lcs_label ) . '</a></li>';
					}
				}
				if ( lcs_wc_active() ) {
					echo '<li><a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'My account & downloads', 'lowcountry-stock' ) . '</a></li>';
				}
				echo '</ul>';
			}
			?>
		</div>
	</div>
	<div class="container site-footer__legal">
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'All images and footage are protected by copyright.', 'lowcountry-stock' ); ?></p>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
