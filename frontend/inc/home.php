<?php
/**
 * Homepage product rows. Edit cw_home_rows() to change what the homepage shows.
 */
defined( 'ABSPATH' ) || exit;

/**
 * Keys: id, title, sub, cat (product_cat slug), exclude (slug to leave out),
 * search (words in the product name), brand (product_brand slug), sale (bool),
 * link + link_text ({n} = number of products), links (label => URL),
 * pick (cards shown), small (smaller cards), band (msi|vcom for the dark bands).
 */
function cw_home_rows() {
	$s = function ( $q ) {
		return home_url( '/?s=' . rawurlencode( $q ) . '&post_type=product' );
	};
	return array(
		array( 'id' => 'offers', 'title' => 'Offers.', 'sub' => 'Selected IT products at special prices.', 'sale' => true ),
		array( 'id' => 'laptops', 'title' => 'Laptops.', 'sub' => 'Business laptops from HP, Lenovo, Dell and Apple.', 'cat' => 'laptops-lebanon', 'exclude' => 'gaming-laptops-lebanon', 'link_text' => 'See all {n} ›', 'links' => array( 'High performance gaming laptops ›' => cw_cat_url( 'gaming-laptops-lebanon' ) ) ),
		array( 'id' => 'apple', 'title' => 'MacBook.', 'sub' => 'MacBook Neo, MacBook Air and MacBook Pro.', 'cat' => 'apple-laptops', 'search' => 'MacBook', 'link_text' => 'Shop all Apple ›' ),
		array( 'id' => 'tablets', 'title' => 'Tablets.', 'sub' => 'Apple iPad and Samsung Galaxy Tab for work and study.', 'cat' => 'tablets', 'link_text' => 'See all {n} ›', 'pick' => 12, 'small' => true ),
		array( 'id' => 'desktops', 'title' => 'Desktops.', 'sub' => 'All-in-one and tower PCs for office and home.', 'cat' => 'desktops-lebanon', 'link_text' => 'See all {n} ›' ),
		array( 'id' => 'monitors', 'title' => 'Monitors.', 'sub' => 'Office, gaming and professional displays.', 'cat' => 'monitors', 'link_text' => 'See all {n} ›' ),
		array(
			'id' => 'msi', 'band' => 'msi', 'title' => 'Built for gaming.', 'sub' => 'Graphics cards, motherboards, cooling, cases and storage by MSI.', 'cat' => 'msi', 'link_text' => 'Shop all MSI ›',
			'links' => array( 'Graphics cards' => $s( 'MSI RTX' ), 'Motherboards' => $s( 'MSI motherboard' ), 'Cooling' => $s( 'MSI CoreLiquid' ), 'Cases' => $s( 'MSI case' ), 'SSDs' => $s( 'MSI SPATIUM' ) ),
		),
		array( 'id' => 'graphics-cards', 'title' => 'Graphics cards.', 'sub' => 'GeForce RTX and NVIDIA RTX PRO.', 'cat' => 'graphics-card', 'link_text' => 'See all {n} ›', 'links' => array( 'NVIDIA RTX PRO' => cw_cat_url( 'workstation-graphics-cards-lebanon' ) ) ),
		array(
			'id' => 'components', 'title' => 'Build your PC.', 'sub' => 'Cases, power supplies, cooling and more.', 'cat' => 'internal-components', 'exclude' => 'graphics-card', 'link_text' => 'See all {n} ›',
			'links' => array( 'Graphics Card' => cw_cat_url( 'graphics-card' ), 'Motherboards' => cw_cat_url( 'motherboard' ), 'Cooling' => cw_cat_url( 'cooling' ), 'Power Supply' => cw_cat_url( 'power-supply' ), 'CPU' => cw_cat_url( 'cpu-central-processing-unit' ) ),
		),
		array( 'id' => 'storage', 'title' => 'Storage.', 'sub' => 'SSDs, hard drives, flash drives and memory cards.', 'cat' => 'storage', 'link_text' => 'See all {n} ›' ),
		array(
			'id' => 'peripherals', 'title' => 'Peripherals.', 'sub' => 'Keyboards, mice and headsets.', 'cat' => 'peripherals', 'link_text' => 'See all {n} ›',
			'links' => array( 'Mouse' => cw_cat_url( 'mouse-peripherals' ), 'Keyboard' => cw_cat_url( 'keyboard-peripherals' ), 'Mouse Pads' => cw_cat_url( 'mouse-pads' ) ),
		),
		array( 'id' => 'razer', 'title' => 'Razer.', 'sub' => 'Gaming mice, keyboards, headsets and accessories.', 'cat' => 'razer', 'link_text' => 'Shop all ›' ),
		array( 'id' => 'kodak', 'title' => 'Kodak.', 'sub' => 'Digital and instant cameras.', 'cat' => 'kodak', 'link_text' => 'Shop all ›', 'pick' => 12, 'small' => true ),
		array( 'id' => 'chairs-desks', 'title' => 'Chairs and desks.', 'sub' => 'For gaming and the office.', 'cat' => 'gaming-chairs-desks', 'link_text' => 'See all {n} ›' ),
		array(
			'id' => 'vcom', 'band' => 'vcom', 'title' => 'Every cable you need.', 'sub' => 'HDMI, USB-C, network, power and audio cables, adapters and hubs by VCOM.', 'search' => 'VCOM', 'link' => $s( 'VCOM' ), 'link_text' => 'Shop all VCOM ›', 'pick' => 12, 'small' => true,
			'links' => array( 'HDMI & video' => $s( 'VCOM HDMI' ), 'USB-C' => $s( 'VCOM USB-C' ), 'Hubs' => $s( 'VCOM hub' ), 'Power cables' => $s( 'VCOM power cable' ) ),
		),
		array( 'id' => 'networking', 'title' => 'Networking.', 'sub' => 'Routers, switches and access points.', 'cat' => 'networking', 'link_text' => 'See all {n} ›' ),
		array(
			'id' => 'accessories', 'title' => 'Accessories.', 'sub' => 'Bags, docks, power banks and more.', 'cat' => 'accessories', 'link_text' => 'See all {n} ›', 'pick' => 12, 'small' => true,
			'links' => array( 'Bags' => cw_cat_url( 'bags' ), 'Docking stations' => cw_cat_url( 'docking-stations' ), 'Power banks' => cw_cat_url( 'power-bank' ) ),
		),
	);
}

/** Up to 24 in-stock product IDs for a row, cached for an hour. main.js then picks a few at random. */
function cw_row_product_ids( $row ) {
	$key = 'cw_row2_' . $row['id'] . '_' . WC_Cache_Helper::get_transient_version( 'product' );
	$ids = get_transient( $key );
	if ( is_array( $ids ) ) {
		return $ids;
	}
	$args = array(
		'post_type'           => 'product',
		'post_status'         => 'publish',
		'posts_per_page'      => 24,
		'orderby'             => 'rand',
		'fields'              => 'ids',
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
		'tax_query'           => array( // phpcs:ignore
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'outofstock', 'exclude-from-catalog' ),
				'operator' => 'NOT IN',
			),
		),
	);
	if ( ! empty( $row['cat'] ) ) {
		$args['tax_query'][] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $row['cat'] );
	}
	if ( ! empty( $row['exclude'] ) ) {
		$args['tax_query'][] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $row['exclude'], 'operator' => 'NOT IN' );
	}
	if ( ! empty( $row['search'] ) ) {
		$args['s'] = $row['search'];
	}
	if ( ! empty( $row['sale'] ) ) {
		$args['post__in'] = array_merge( array( 0 ), wc_get_product_ids_on_sale() );
	}
	// Products with a picture first; the rest only fill the gaps.
	$ids = get_posts( array_merge( $args, array( 'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ) ) ) ); // phpcs:ignore
	if ( count( $ids ) < 10 ) {
		$args['posts_per_page'] = 10;
		$ids                    = array_slice( array_unique( array_merge( $ids, get_posts( $args ) ) ), 0, 10 );
	}
	set_transient( $key, $ids, HOUR_IN_SECONDS );
	return $ids;
}

/** Line above the product name: the saving if it is on sale, otherwise the brand. */
function cw_card_eyebrow( WC_Product $product ) {
	if ( $product->is_on_sale() && (float) $product->get_regular_price() > (float) $product->get_price() ) {
		$saving = (float) $product->get_regular_price() - (float) $product->get_price();
		$amount = floor( $saving ) === $saving ? number_format( $saving ) : number_format( $saving, 2 );
		return array( 'Save $' . $amount, ' is-save' );
	}
	$brands = taxonomy_exists( 'product_brand' ) ? get_the_terms( $product->get_id(), 'product_brand' ) : false;
	return array( $brands && ! is_wp_error( $brands ) ? $brands[0]->name : '', '' );
}

function cw_render_row( $row ) {
	$ids = cw_row_product_ids( $row );
	if ( ! $ids ) {
		return;
	}
	$band  = isset( $row['band'] ) ? $row['band'] : '';
	$pick  = isset( $row['pick'] ) ? $row['pick'] : 10;
	$link  = isset( $row['link'] ) ? $row['link'] : ( isset( $row['cat'] ) ? cw_cat_url( $row['cat'] ) : '' );
	$text  = isset( $row['link_text'] ) ? $row['link_text'] : '';
	$term  = isset( $row['cat'] ) ? get_term_by( 'slug', $row['cat'], 'product_cat' ) : null;
	$text  = str_replace( '{n}', $term ? number_format_i18n( $term->count ) : '', $text );
	$title = sprintf( '%s <span>%s</span>', esc_html( $row['title'] ), esc_html( $row['sub'] ) );
	$links = '';
	foreach ( isset( $row['links'] ) ? $row['links'] : array() as $label => $url ) {
		$links .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( $url ), esc_html( $label ) );
	}

	if ( $band ) {
		printf( '<section class="v4-%1$s" id="%1$s" aria-labelledby="v4-%1$s-title">', esc_attr( $band ) );
		if ( 'msi' === $band ) {
			echo '<span class="v4-msi__slash" aria-hidden="true"></span>';
		} else {
			get_template_part( 'template-parts/home', 'vcom-cable' );
		}
		printf(
			'<div class="v4-wrap"><div class="v4-%1$s__head"><div><p class="v4-%1$s__brand" aria-hidden="true">%2$s</p><h2 id="v4-%1$s-title">%3$s</h2></div><a class="v4-%1$s__all" href="%4$s">%5$s</a></div><ul class="v4-%1$s__links">%6$s</ul>',
			esc_attr( $band ),
			esc_html( strtoupper( $band ) ),
			$title, // phpcs:ignore -- escaped above.
			esc_url( $link ),
			esc_html( $text ),
			$links // phpcs:ignore -- escaped above.
		);
	} else {
		printf( '<section class="v4-band%s" id="%s"><div class="v4-wrap"><div class="v4-head"><h2>%s</h2>', 'offers' === $row['id'] ? '' : ' v4-band--tight', esc_attr( $row['id'] ), $title ); // phpcs:ignore
		if ( $link ) {
			printf( '<a href="%s">%s</a>', esc_url( $link ), esc_html( $text ) );
		}
		echo '</div>' . ( $links ? '<ul class="v4-mk-links">' . $links . '</ul>' : '' ); // phpcs:ignore
	}

	printf( '<div class="v4-row%s" data-pick="%d">', empty( $row['small'] ) ? '' : ' v4-row--sm', (int) $pick );
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( ! $product ) {
			continue;
		}
		list( $eyebrow, $class ) = cw_card_eyebrow( $product );
		printf(
			'<a class="v4-card" href="%s" data-price="%s"><span class="v4-card__eyebrow%s">%s</span><span class="v4-card__name">%s</span><span class="v4-card__img">%s</span><span class="v4-card__price">%s</span></a>',
			esc_url( $product->get_permalink() ),
			esc_attr( $product->get_price() ),
			esc_attr( $class ),
			esc_html( $eyebrow ),
			esc_html( $product->get_name() ),
			$product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ), // phpcs:ignore
			wp_kses_post( $product->get_price_html() )
		);
	}
	echo '</div></div></section>';
}

/** Counts and links behind the "Need help choosing a laptop?" buttons. */
function cw_finder_data() {
	$count = function ( $cat, $exclude, $min, $max ) {
		$tax = array( array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $cat ) );
		if ( $exclude ) {
			$tax[] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $exclude, 'operator' => 'NOT IN' );
		}
		$q = new WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'tax_query'      => $tax, // phpcs:ignore
				'meta_query'     => array( array( 'key' => '_price', 'value' => array( $min, $max ), 'compare' => 'BETWEEN', 'type' => 'DECIMAL(10,2)' ) ), // phpcs:ignore
			)
		);
		return (int) $q->found_posts;
	};
	$gaming = 'gaming-laptops-lebanon';
	return array(
		'counts' => array(
			'laptops' => array( 'entry' => $count( 'laptops-lebanon', $gaming, 0, 999.99 ), 'high' => $count( 'laptops-lebanon', $gaming, 1000, 999999 ) ),
			'gaming'  => array( 'entry' => $count( $gaming, '', 0, 999.99 ), 'high' => $count( $gaming, '', 1000, 999999 ) ),
		),
		'urls'   => array(
			'laptops' => cw_cat_url( 'laptops-lebanon' ),
			'gaming'  => cw_cat_url( $gaming ),
		),
	);
}
