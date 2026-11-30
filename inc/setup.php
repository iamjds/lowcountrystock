<?php
/**
 * Theme supports, menus, front-end assets, head tags.
 *
 * @package LowcountryStock
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'lowcountry-stock', LCS_DIR . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 80,
				'width'       => 320,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_theme_support( 'woocommerce' );

		register_nav_menus(
			array(
				'primary' => __( 'Primary navigation', 'lowcountry-stock' ),
				'footer'  => __( 'Footer navigation', 'lowcountry-stock' ),
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'lcs-fonts', 'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Inter:wght@400;500;600&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_enqueue_style( 'lcs-main', LCS_URI . '/assets/css/main.css', array( 'lcs-fonts' ), LCS_VERSION );
		wp_enqueue_script(
			'lcs-main',
			LCS_URI . '/assets/js/main.js',
			array(),
			LCS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
);

/**
 * Drop WooCommerce layout CSS (our templates handle layout); keep the general form/cart styles.
 */
add_filter(
	'woocommerce_enqueue_styles',
	function ( $styles ) {
		unset( $styles['woocommerce-layout'], $styles['woocommerce-smallscreen'] );
		return $styles;
	}
);

add_action(
	'wp_head',
	function () {
		echo '<link rel="preconnect" href="https://res.cloudinary.com" crossorigin>' . "\n";
		echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
	},
	1
);

/**
 * Social share image for asset pages: the watermarked preview.
 */
add_action(
	'wp_head',
	function () {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		$a   = lcs_asset( get_queried_object_id() );
		$img = lcs_asset_url( $a, $a['is_video'] ? 'poster' : 'preview' );
		if ( $img ) {
			printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $img ) );
			printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( get_the_title() ) );
			echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		}
	},
	5
);

add_filter(
	'body_class',
	function ( $classes ) {
		$classes[] = 'lcs';
		return $classes;
	}
);
