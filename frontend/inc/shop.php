<?php
/**
 * Shop, category and product page behaviour.
 */
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

// The theme styles everything itself, so WooCommerce's default stylesheets stay off.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

// Layout wrappers: breadcrumb, then sidebar and content side by side.
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
add_action(
	'woocommerce_before_main_content',
	function () {
		echo '<div class="cw-container">';
	},
	5
);
add_action(
	'woocommerce_before_main_content',
	function () {
		echo '<div class="cw-shop">';
		get_template_part( 'template-parts/shop-sidebar' );
		echo '<main class="cw-shop__main" id="main">';
	},
	30
);
add_action(
	'woocommerce_after_main_content',
	function () {
		echo '</main></div></div>';
	}
);
add_filter(
	'woocommerce_breadcrumb_defaults',
	function ( $d ) {
		$d['delimiter'] = '<span class="delimiter" aria-hidden="true">›</span>';
		return $d;
	}
);

// Category intro goes above the title, as on the live site.
remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
add_action(
	'woocommerce_shop_loop_header',
	function () {
		if ( is_product_taxonomy() && 0 === absint( get_query_var( 'paged' ) ) ) {
			woocommerce_taxonomy_archive_description();
		}
	},
	5
);

// Control bar.
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
add_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 15 );
add_action(
	'woocommerce_before_shop_loop',
	function () {
		echo '<div class="cw-bar"><button type="button" class="cw-bar__filters" data-cw-filters>' . cw_icon( 'filters', 18 ) . '<span>Filters</span></button>'; // phpcs:ignore
		echo '<div class="cw-bar__views" role="group" aria-label="View"><button type="button" data-view="grid" aria-pressed="true">Grid</button><button type="button" data-view="list" aria-pressed="false">List</button></div>';
		woocommerce_catalog_ordering();
		cw_per_page_select();
		cw_short_pagination();
		echo '</div>';
	},
	20
);

function cw_per_page_options() {
	return array( 24, 48, 96 );
}
function cw_per_page_select() {
	$current = (int) wc_get_loop_prop( 'per_page' );
	echo '<form class="cw-bar__ppp" method="get"><label class="screen-reader-text" for="cw-ppp">Products per page</label><select id="cw-ppp" name="ppp" onchange="this.form.submit()">';
	foreach ( cw_per_page_options() as $n ) {
		printf( '<option value="%1$d"%2$s>Show %1$d</option>', (int) $n, selected( $current, $n, false ) );
	}
	echo '</select>';
	wc_query_string_form_fields( null, array( 'ppp', 'submit', 'paged', 'product-page' ) );
	echo '</form>';
}
function cw_short_pagination() {
	$total   = (int) wc_get_loop_prop( 'total_pages' );
	$current = max( 1, (int) wc_get_loop_prop( 'current_page' ) );
	if ( $total < 2 ) {
		return;
	}
	echo '<nav class="cw-bar__pages" aria-label="Pages">';
	if ( $current > 1 ) {
		printf( '<a href="%s" aria-label="Previous page">←</a>', esc_url( get_pagenum_link( $current - 1, false ) ) );
	}
	printf( '<span><b>%d</b> of %d</span>', (int) $current, (int) $total );
	if ( $current < $total ) {
		printf( '<a href="%s" aria-label="Next page">→</a>', esc_url( get_pagenum_link( $current + 1, false ) ) );
	}
	echo '</nav>';
}
add_filter(
	'loop_shop_per_page',
	function () {
		$n = isset( $_GET['ppp'] ) ? absint( $_GET['ppp'] ) : 24; // phpcs:ignore
		return in_array( $n, cw_per_page_options(), true ) ? $n : 24;
	},
	20
);
add_filter( 'loop_shop_columns', function () { return 4; } );
add_filter( 'woocommerce_default_catalog_orderby', function () { return 'date'; } );

// Product cards: category, name, price and round cart button.
remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5 );
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
remove_action( 'woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10 );
remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
add_action(
	'woocommerce_shop_loop_item_title',
	function () {
		global $product;
		$terms = get_the_terms( $product->get_id(), 'product_cat' );
		echo '<span class="cw-card__cat">' . esc_html( $terms && ! is_wp_error( $terms ) ? implode( ', ', array_slice( wp_list_pluck( $terms, 'name' ), 0, 2 ) ) : '' ) . '</span>';
	},
	5
);
add_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
add_action(
	'woocommerce_after_shop_loop_item',
	function () {
		echo '<div class="cw-card__foot">';
		woocommerce_template_loop_price();
		woocommerce_template_loop_add_to_cart();
		echo '</div>';
	},
	10
);

// Category questions, imported per category.
add_action(
	'woocommerce_after_shop_loop',
	function () {
		if ( is_product_category() && 0 === absint( get_query_var( 'paged' ) ) ) {
			$faq = get_term_meta( get_queried_object_id(), 'cw_catfaq', true );
			if ( $faq ) {
				echo wp_kses_post( $faq );
			}
		}
	},
	5
);

// Product page.
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
add_action(
	'woocommerce_single_product_summary',
	function () {
		echo wp_kses_post( wc_get_product_category_list( get_the_ID(), ', ', '<span class="cw-card__cat">', '</span>' ) );
	},
	4
);
add_action(
	'woocommerce_single_product_summary',
	function () {
		$list = get_the_term_list( get_the_ID(), 'product_brand', '<div class="cw-brand">', ', ', '</div>' );
		if ( $list && ! is_wp_error( $list ) ) {
			echo wp_kses_post( $list );
		}
	},
	45
);
add_filter(
	'woocommerce_product_tabs',
	function ( $tabs ) {
		global $product;
		unset( $tabs['reviews'], $tabs['additional_information'] );
		if ( isset( $tabs['description'] ) ) {
			$tabs['description']['callback'] = function () {
				the_content();
				woocommerce_template_single_meta();
			};
		}
		$brands = $product ? get_the_terms( $product->get_id(), 'product_brand' ) : false;
		if ( $brands && ! is_wp_error( $brands ) ) {
			$tabs['brand'] = array(
				'title'    => 'Brand',
				'priority' => 30,
				'callback' => function () use ( $brands ) {
					foreach ( $brands as $b ) {
						printf( '<h3><a href="%s">%s</a></h3>%s', esc_url( get_term_link( $b ) ), esc_html( $b->name ), wp_kses_post( wpautop( $b->description ) ) );
					}
				},
			);
		}
		return $tabs;
	},
	98
);
add_filter( 'woocommerce_product_description_heading', '__return_false' );
add_filter(
	'woocommerce_output_related_products_args',
	function ( $args ) {
		$args['posts_per_page'] = 4;
		$args['columns']        = 4;
		return $args;
	}
);

// Keep the header cart badge and total in step with AJAX add to cart.
function cw_cart_link() {
	$cart = WC()->cart;
	return sprintf(
		'<a class="cw-cart" href="%s" aria-label="Cart">%s<span class="cw-cart__count">%d</span><span class="cw-cart__total">%s</span></a>',
		esc_url( wc_get_cart_url() ),
		cw_icon( 'bag', 24 ),
		$cart ? $cart->get_cart_contents_count() : 0,
		$cart ? wp_kses_post( $cart->get_cart_subtotal() ) : ''
	);
}
add_filter(
	'woocommerce_add_to_cart_fragments',
	function ( $fragments ) {
		$fragments['a.cw-cart'] = cw_cart_link();
		return $fragments;
	}
);
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_script( 'wc-cart-fragments' );
	}
);

/** Product search also matches part numbers (SKU), which the search box promises. */
add_filter(
	'posts_search',
	function ( $search, $query ) {
		global $wpdb;
		$term = trim( (string) $query->get( 's' ) );
		if ( '' === $search || '' === $term || is_admin() || 'product' !== $query->get( 'post_type' ) ) {
			return $search;
		}
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT product_id FROM {$wpdb->wc_product_meta_lookup} WHERE sku LIKE %s LIMIT 200", '%' . $wpdb->esc_like( $term ) . '%' ) );
		if ( ! $ids ) {
			return $search;
		}
		$ids = implode( ',', array_map( 'absint', $ids ) );
		return preg_replace( '/^\s*AND\s*/', " AND ( {$wpdb->posts}.ID IN ($ids) OR ", $search, 1 ) . ' ) ';
	},
	20,
	2
);

// Most addresses in Lebanon have no postcode.
add_filter(
	'woocommerce_get_country_locale',
	function ( $locale ) {
		$locale['LB']['postcode']['required'] = false;
		return $locale;
	}
);

// Hide the $5 delivery once delivery is free.
add_filter(
	'woocommerce_package_rates',
	function ( $rates ) {
		$free = array_filter( $rates, function ( $r ) { return 'free_shipping' === $r->get_method_id(); } );
		return $free ? array_filter( $rates, function ( $r ) { return 'flat_rate' !== $r->get_method_id(); } ) : $rates;
	}
);
