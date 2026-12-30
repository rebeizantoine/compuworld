<?php
/**
 * CompuWorld theme setup.
 */
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/home.php';
require_once __DIR__ . '/inc/shop.php';

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'custom-logo' );
		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 300,
				'single_image_width'    => 600,
			)
		);
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );

		register_nav_menus(
			array(
				'departments' => 'View All Products menu',
				'primary'     => 'Main menu',
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$dir = get_template_directory();
		$uri = get_template_directory_uri();
		foreach ( array( 'site', 'shop' ) as $name ) {
			wp_enqueue_style( "compuworld-$name", "$uri/assets/$name.css", array(), (string) filemtime( "$dir/assets/$name.css" ) );
		}
		wp_enqueue_script( 'compuworld', "$uri/assets/main.js", array(), (string) filemtime( "$dir/assets/main.js" ), true );
		wp_localize_script(
			'compuworld',
			'cwData',
			array(
				'search' => home_url( '/' ),
				'api'    => rest_url( 'wc/store/v1/products' ),
			)
		);
	},
	20
);

/**
 * The live site uses a page template called "cw-home-v3-template" for the
 * homepage and the contact page. The same slug is kept here.
 */
add_filter(
	'theme_page_templates',
	function ( $templates ) {
		$templates['cw-home-v3-template'] = 'CompuWorld designed page';
		return $templates;
	}
);

add_filter(
	'template_include',
	function ( $template ) {
		if ( is_page() && ! is_front_page() && 'cw-home-v3-template' === get_page_template_slug() ) {
			return get_template_directory() . '/template-designed.php';
		}
		return $template;
	}
);
