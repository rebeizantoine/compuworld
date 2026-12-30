<?php
/**
 * Small helpers shared by the templates.
 */
defined( 'ABSPATH' ) || exit;

/** URL of a file in wp-content/uploads, using the same path as the live site. */
function cw_upload( $path ) {
	$uploads = wp_get_upload_dir();
	return $uploads['baseurl'] . '/' . ltrim( $path, '/' );
}

/** True when an imported upload is present on disk. */
function cw_has_upload( $path ) {
	$uploads = wp_get_upload_dir();
	return file_exists( $uploads['basedir'] . '/' . ltrim( $path, '/' ) );
}

/** Logo image, or the shop name as text until the images are imported. */
function cw_logo( $path, $class = '' ) {
	if ( cw_has_upload( $path ) ) {
		return sprintf( '<img class="%s" src="%s" alt="CompuWorld">', esc_attr( $class ), esc_url( cw_upload( $path ) ) );
	}
	return '<strong class="cw-logo-text">CompuWorld</strong>';
}

function cw_whatsapp( $message = '' ) {
	return 'https://wa.me/96171773842' . ( $message ? '?text=' . rawurlencode( $message ) : '' );
}

/** Link to a page by its live slug, falling back to the URL it has on the live site. */
function cw_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : home_url( "/$slug/" );
}

function cw_wc_url( $page ) {
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( $page ) : home_url( '/' );
}

/** Product category link by slug. Returns the live URL shape if the term is missing. */
function cw_cat_url( $slug ) {
	$link = get_term_link( $slug, 'product_cat' );
	return is_wp_error( $link ) ? home_url( "/product-category/$slug/" ) : $link;
}

/** Inline line icon. */
function cw_icon( $name, $size = 22 ) {
	$paths = array(
		'search'  => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14z M20 20l-4-4',
		'user'    => 'M12 4a4 4 0 1 0 0 8 4 4 0 0 0 0-8z M4 21c0-4 3.500-6 8-6s8 2 8 6',
		'bag'     => 'M5 8h14l1 13H4z M9 10V6a3 3 0 0 1 6 0v4',
		'menu'    => 'M3 6h18 M3 12h18 M3 18h18',
		'close'   => 'M5 5l14 14 M19 5L5 19',
		'filters' => 'M4 7h10 M18 7h2 M4 17h2 M10 17h10 M16 5v4 M8 15v4',
		'cart'    => 'M3 4h2l2.500 11h10L20 7H6 M9 19.500h.01 M16 19.500h.01',
	);
	return sprintf(
		'<svg aria-hidden="true" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="%2$s"/></svg>',
		$size,
		$paths[ $name ]
	);
}

/** The departments list: the imported menu, or the top-level categories. */
function cw_departments( $class ) {
	if ( has_nav_menu( 'departments' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'departments',
				'container'      => false,
				'menu_class'     => $class,
				'depth'          => 1,
			)
		);
		return;
	}
	if ( taxonomy_exists( 'product_cat' ) ) {
		echo '<ul class="' . esc_attr( $class ) . '">';
		wp_list_categories(
			array(
				'taxonomy' => 'product_cat',
				'title_li' => '',
				'depth'    => 1,
			)
		);
		echo '</ul>';
	}
}
