<?php
/**
 * Imports the public side of compuworld.me in small, resumable steps.
 */
defined( 'ABSPATH' ) || exit;

class CW_Importer {

	const STATE = 'cw_import_state';
	const MAPS  = 'cw_import_maps';

	/** Pages that depend on plugins or are old duplicates: kept, but as drafts. */
	const DRAFT_PAGES = array( 'wishlist', 'wishlist-2', 'compare', 'compare-products', 'electro-shop', 'shop22', 'cart', 'checkout' );
	/** An old 1.2 MB copy of the homepage saved under a contact address. */
	const SKIP_PAGES = array( 'contact-v2-2' );
	const SHORTCODES = array(
		'cart-2'           => '[woocommerce_cart]',
		'checkout-2'       => '[woocommerce_checkout]',
		'my-account'       => '[woocommerce_my_account]',
		'track-your-order' => '[woocommerce_order_tracking]',
	);
	const HOME_SLUG = 'compuworld-lebanon';

	/** Images used by the theme itself. */
	const THEME_IMAGES = array( '2023/10/cwonline-small.png', '2023/10/CW1.png', '2023/11/cropped-CompuworldC-32x32.png' );

	private $opts;
	private $state;
	private $maps;

	public function __construct( $opts = array() ) {
		$this->opts  = array_merge( array( 'images' => true, 'max_images' => 0, 'limit' => 0, 'batch' => 6 ), $opts );
		$this->state = self::state();
		$this->maps  = get_option( self::MAPS, array() );
	}

	public static function source() {
		return untrailingslashit( defined( 'CW_IMPORT_SOURCE' ) ? CW_IMPORT_SOURCE : 'https://www.compuworld.me' );
	}

	public static function state() {
		return array_merge(
			array( 'stage' => 'new', 'page' => 1, 'message' => '', 'log' => array(), 'total' => 0, 'done' => 0, 'failed' => 0 ),
			(array) get_option( self::STATE, array() )
		);
	}

	public static function reset() {
		delete_option( self::STATE );
	}

	/** Do one batch and return the state. */
	public function step() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			throw new RuntimeException( 'Activate WooCommerce first.' );
		}
		if ( $this->bare_host( home_url() ) === $this->bare_host( self::source() ) ) {
			throw new RuntimeException( 'This importer must not run on the live site.' );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 180 ); // phpcs:ignore
		}
		wp_raise_memory_limit( 'image' );

		$next = array(
			'new'      => 'terms',
			'terms'    => 'products',
			'products' => 'pages',
			'pages'    => 'posts',
			'posts'    => 'catfaq',
			'catfaq'   => 'setup',
			'setup'    => 'images',
			'images'   => 'done',
		);
		$stage = $this->state['stage'];
		if ( 'done' === $stage ) {
			return $this->state;
		}
		$finished = 'new' === $stage ? true : $this->{"stage_$stage"}();
		if ( $finished ) {
			$this->state['stage'] = $next[ $stage ];
			$this->state['page']  = 1;
			if ( 'done' === $this->state['stage'] ) {
				$this->report();
			}
		} else {
			$this->state['page']++;
		}
		update_option( self::STATE, $this->state, false );
		update_option( self::MAPS, $this->maps, false );
		return $this->state;
	}

	/* ---------------------------------------------------------------- stages */

	private function stage_terms() {
		$sets = array(
			'cat'   => array( 'product_cat', '/wp-json/wc/store/v1/products/categories' ),
			'tag'   => array( 'product_tag', '/wp-json/wc/store/v1/products/tags' ),
			'brand' => array( 'product_brand', '/wp-json/wp/v2/pwb-brand' ),
			'nbr'   => array( 'product_brand', '/wp-json/wc/store/v1/products/brands' ),
		);
		foreach ( $sets as $key => $set ) {
			list( $taxonomy, $path ) = $set;
			if ( ! taxonomy_exists( $taxonomy ) ) {
				continue;
			}
			$this->maps[ $key ] = array();
			$terms              = $this->get_all( $path );
			// Parents first, so children can point at them.
			for ( $pass = 0; $pass < 6 && $terms; $pass++ ) {
				foreach ( $terms as $i => $t ) {
					$parent = isset( $t['parent'] ) ? (int) $t['parent'] : 0;
					if ( $parent && ! isset( $this->maps[ $key ][ $parent ] ) && $pass < 5 ) {
						continue;
					}
					$id = $this->save_term( $taxonomy, $t, $parent && isset( $this->maps[ $key ][ $parent ] ) ? $this->maps[ $key ][ $parent ] : 0 );
					if ( $id ) {
						$this->maps[ $key ][ (int) $t['id'] ] = $id;
					}
					if ( 'cat' === $key ) {
						$this->maps['cat_links'][ $id ] = $t['permalink'];
					}
					unset( $terms[ $i ] );
				}
			}
			$this->log( sprintf( '%s: %d imported', array( 'cat' => 'Categories', 'tag' => 'Tags', 'brand' => 'Brands', 'nbr' => 'Extra brands' )[ $key ], count( $this->maps[ $key ] ) ) );
		}
		$attributes = $this->get_json( '/wp-json/wc/store/v1/products/attributes' );
		foreach ( $attributes['body'] as $a ) {
			$slug = preg_replace( '/^pa_/', '', $a['taxonomy'] );
			if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
				$made = wc_create_attribute( array( 'name' => $this->text( $a['name'] ), 'slug' => $slug, 'has_archives' => ! empty( $a['has_archives'] ) ) );
				if ( is_wp_error( $made ) ) {
					$this->log( 'Attribute skipped: ' . $a['name'] . ' (' . $made->get_error_message() . ')' );
				}
			}
		}
		$this->message( 'Categories, brands and attributes are in.' );
		return true;
	}

	private function save_term( $taxonomy, $t, $parent ) {
		$name     = $this->text( $t['name'] );
		$existing = get_term_by( 'slug', $t['slug'], $taxonomy );
		// Term descriptions here contain links, which WordPress strips by default. They are still cleaned with kses.
		remove_filter( 'pre_term_description', 'wp_filter_kses' );
		$args = array( 'slug' => $t['slug'], 'parent' => $parent, 'description' => isset( $t['description'] ) ? wp_slash( wp_kses_post( $this->localise( $t['description'] ) ) ) : '' );
		$res  = $existing ? wp_update_term( $existing->term_id, $taxonomy, array_merge( $args, array( 'name' => $name ) ) ) : wp_insert_term( $name, $taxonomy, $args );
		add_filter( 'pre_term_description', 'wp_filter_kses' );
		if ( is_wp_error( $res ) ) {
			$this->log( "Term skipped: $name (" . $res->get_error_message() . ')' );
			return 0;
		}
		return (int) $res['term_id'];
	}

	private function stage_products() {
		$per  = $this->opts['limit'] ? min( 40, $this->opts['limit'] ) : 40;
		$page = $this->state['page'];
		$res  = $this->get_json( "/wp-json/wc/store/v1/products?per_page=$per&page=$page&orderby=date&order=asc" );
		if ( 1 === $page ) {
			$this->state['expected'] = 0;
			$this->state['done']     = 0;
		}
		$this->state['expected'] = max( $this->state['expected'], $res['total'] );
		$ids   = wp_list_pluck( $res['body'], 'id' );
		$extra = array();
		if ( $ids ) {
			// The Store API leaves out the old brand plugin's brands and the publish date.
			$more = $this->get_json( '/wp-json/wp/v2/product?per_page=100&_fields=id,date,pwb-brand,product_brand&include=' . implode( ',', $ids ) );
			foreach ( $more['body'] as $m ) {
				$extra[ $m['id'] ] = $m;
			}
		}
		wp_defer_term_counting( true );
		foreach ( $res['body'] as $p ) {
			try {
				$this->save_product( $p, isset( $extra[ $p['id'] ] ) ? $extra[ $p['id'] ] : array() );
				$this->state['done']++;
			} catch ( Throwable $e ) {
				$this->log( 'Product skipped: ' . $p['name'] . ' (' . $e->getMessage() . ')' );
			}
		}
		wp_defer_term_counting( false );
		$this->message( sprintf( 'Products: %d of %s', $this->state['done'], $this->state['expected'] ? $this->state['expected'] : 'unknown' ) );
		return $this->is_last( $res, $per, $page ) || ( $this->opts['limit'] && $this->state['done'] >= $this->opts['limit'] );
	}

	private function save_product( $p, $extra ) {
		$id      = $this->find_post( 'product', $p['id'] );
		$product = $id ? wc_get_product( $id ) : new WC_Product_Simple();
		$unit    = pow( 10, (int) $p['prices']['currency_minor_unit'] );
		$price   = function ( $v ) use ( $unit ) {
			return '' === (string) $v || null === $v ? '' : wc_format_decimal( (float) $v / $unit, 2 );
		};
		$html = $this->localise( $p['description'], $files );
		$short = $this->localise( $p['short_description'], $files2 );

		$product->set_name( $this->text( $p['name'] ) );
		$product->set_slug( $p['slug'] );
		$product->set_status( 'publish' );
		$product->set_description( wp_kses_post( $html ) );
		$product->set_short_description( wp_kses_post( $short ) );
		$product->set_regular_price( $price( $p['prices']['regular_price'] ) );
		$product->set_sale_price( ! empty( $p['on_sale'] ) ? $price( $p['prices']['sale_price'] ) : '' );
		$product->set_stock_status( ! empty( $p['is_on_backorder'] ) ? 'onbackorder' : ( $p['is_in_stock'] ? 'instock' : 'outofstock' ) );
		$product->set_reviews_allowed( false );
		$product->set_category_ids( $this->map_ids( 'cat', wp_list_pluck( $p['categories'], 'id' ) ) );
		$product->set_tag_ids( $this->map_ids( 'tag', wp_list_pluck( $p['tags'], 'id' ) ) );
		$product->set_attributes( $this->attributes( $p['attributes'] ) );
		if ( ! empty( $p['weight'] ) ) {
			$product->set_weight( $p['weight'] );
		}
		if ( ! empty( $extra['date'] ) ) {
			$product->set_date_created( $extra['date'] );
		}
		if ( ! empty( $p['sku'] ) && $p['sku'] !== $product->get_sku() ) {
			try {
				$product->set_sku( $p['sku'] );
			} catch ( WC_Data_Exception $e ) {
				$this->log( 'Duplicate part number left off: ' . $p['sku'] . ' (' . $p['name'] . ')' );
			}
		}
		$images = array();
		foreach ( $p['images'] as $img ) {
			$images[] = array( 'src' => $img['src'], 'alt' => $this->text( $img['alt'] ) );
		}
		$product->update_meta_data( '_cw_source_id', (int) $p['id'] );
		$product->update_meta_data( '_cw_images', $images );
		$product->update_meta_data( '_cw_files', array_values( array_unique( array_merge( $files, $files2 ) ) ) );
		$product->update_meta_data( '_cw_pending', '1' );
		$id = $product->save();

		$brands = array_merge(
			$this->map_ids( 'brand', isset( $extra['pwb-brand'] ) ? $extra['pwb-brand'] : array() ),
			$this->map_ids( 'nbr', isset( $extra['product_brand'] ) ? $extra['product_brand'] : array() )
		);
		wp_set_object_terms( $id, array_values( array_unique( $brands ) ), 'product_brand' );
	}

	private function attributes( $list ) {
		$out = array();
		foreach ( $list as $i => $a ) {
			$attribute = new WC_Product_Attribute();
			$names     = array_map( array( $this, 'text' ), wp_list_pluck( $a['terms'], 'name' ) );
			$taxonomy  = isset( $a['taxonomy'] ) ? $a['taxonomy'] : '';
			$attr_id   = $taxonomy ? wc_attribute_taxonomy_id_by_name( $taxonomy ) : 0;
			if ( $attr_id ) {
				if ( ! taxonomy_exists( $taxonomy ) ) {
					register_taxonomy( $taxonomy, 'product', array( 'hierarchical' => false ) );
				}
				$terms = array();
				foreach ( $a['terms'] as $k => $t ) {
					$term = get_term_by( 'slug', $t['slug'], $taxonomy );
					$term = $term ? $term->term_id : wp_insert_term( $names[ $k ], $taxonomy, array( 'slug' => $t['slug'] ) );
					if ( is_wp_error( $term ) ) {
						continue;
					}
					$terms[] = is_array( $term ) ? $term['term_id'] : $term;
				}
				$attribute->set_id( $attr_id );
				$attribute->set_name( $taxonomy );
				$attribute->set_options( $terms );
			} else {
				$attribute->set_name( $this->text( $a['name'] ) );
				$attribute->set_options( $names );
			}
			$attribute->set_position( $i );
			$attribute->set_visible( true );
			$out[] = $attribute;
		}
		return $out;
	}

	private function stage_pages() {
		$page = $this->state['page'];
		$res  = $this->get_json( "/wp-json/wp/v2/pages?per_page=10&page=$page&_fields=id,slug,title,content,template,date" );
		foreach ( $res['body'] as $p ) {
			if ( in_array( $p['slug'], self::SKIP_PAGES, true ) ) {
				continue;
			}
			$content = $p['content']['rendered'];
			if ( isset( self::SHORTCODES[ $p['slug'] ] ) ) {
				$content = self::SHORTCODES[ $p['slug'] ];
			} elseif ( self::HOME_SLUG === $p['slug'] ) {
				$content = ''; // The theme draws the homepage from live product data.
			}
			$this->save_post( 'page', $p, $content, in_array( $p['slug'], self::DRAFT_PAGES, true ) ? 'draft' : 'publish' );
		}
		$this->message( 'Pages: ' . ( ( $page - 1 ) * 10 + count( $res['body'] ) ) . ' read' );
		return $this->is_last( $res, 10, $page );
	}

	private function stage_posts() {
		$page = $this->state['page'];
		$res  = $this->get_json( "/wp-json/wp/v2/posts?per_page=10&page=$page&_embed=wp:featuredmedia" );
		foreach ( $res['body'] as $p ) {
			$id    = $this->save_post( 'post', $p, $p['content']['rendered'], 'publish' );
			$image = isset( $p['_embedded']['wp:featuredmedia'][0]['source_url'] ) ? $p['_embedded']['wp:featuredmedia'][0] : null;
			if ( $image ) {
				update_post_meta( $id, '_cw_images', array( array( 'src' => $image['source_url'], 'alt' => isset( $image['alt_text'] ) ? $image['alt_text'] : '' ) ) );
			}
		}
		$this->message( 'Posts: ' . ( ( $page - 1 ) * 10 + count( $res['body'] ) ) . ' read' );
		return $this->is_last( $res, 10, $page );
	}

	private function save_post( $type, $p, $content, $status ) {
		$id = $this->find_post( $type, $p['id'] );
		if ( ! $id ) {
			$same = get_page_by_path( $p['slug'], OBJECT, $type );
			$id   = $same ? $same->ID : 0;
		}
		$content = preg_replace( '#<script\b[^>]*>.*?</script>#is', '', $content );
		$content = $this->localise( $content, $files );
		$id      = wp_insert_post(
			wp_slash(
				array(
					'ID'            => $id,
					'post_type'     => $type,
					'post_status'   => $status,
					'post_name'     => $p['slug'],
					'post_title'    => $this->text( $p['title']['rendered'] ),
					'post_content'  => $content,
					'post_date'     => $p['date'],
					'post_date_gmt' => get_gmt_from_date( $p['date'] ),
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		update_post_meta( $id, '_cw_source_id', (int) $p['id'] );
		update_post_meta( $id, '_cw_files', $files );
		update_post_meta( $id, '_cw_pending', '1' );
		if ( 'page' === $type && ! empty( $p['template'] ) && 'cw-home-v3-template' === $p['template'] ) {
			update_post_meta( $id, '_wp_page_template', 'cw-home-v3-template' );
		}
		return $id;
	}

	/** The questions under each category are not in the API, so they are read from the public category page. */
	private function stage_catfaq() {
		$links = isset( $this->maps['cat_links'] ) ? $this->maps['cat_links'] : array();
		$size  = $this->opts['batch'];
		$slice = array_slice( $links, ( $this->state['page'] - 1 ) * $size, $size, true );
		foreach ( $slice as $term_id => $link ) {
			try {
				$html = $this->request( $link )['raw'];
			} catch ( RuntimeException $e ) {
				$this->log( 'Category questions not read: ' . $link );
				continue;
			}
			if ( preg_match( '#<section class="cw-catfaq".*?</section>#s', $html, $m ) ) {
				update_term_meta( $term_id, 'cw_catfaq', wp_slash( wp_kses_post( $this->localise( $m[0] ) ) ) );
			}
		}
		$this->message( sprintf( 'Category questions: %d of %d categories checked', min( $this->state['page'] * $size, count( $links ) ), count( $links ) ) );
		return $this->state['page'] * $size >= count( $links );
	}

	/** Settings, menus and shipping, taken from what the public site shows. */
	private function stage_setup() {
		$options = array(
			'blogname'                                    => 'CompuWorld',
			'blogdescription'                             => 'Computer Store in Lebanon Since 1991',
			'timezone_string'                             => 'Asia/Beirut',
			'blog_public'                                 => '0',
			'permalink_structure'                         => '/%postname%/',
			'woocommerce_currency'                        => 'USD',
			'woocommerce_default_country'                 => 'LB',
			'woocommerce_price_num_decimals'              => '2',
			'woocommerce_brand_permalink'                 => 'brand',
			'woocommerce_coming_soon'                     => 'no',
			'woocommerce_permalinks'                      => array( 'product_base' => '/product', 'category_base' => 'product-category', 'tag_base' => 'product-tag', 'attribute_base' => '', 'use_verbose_page_rules' => false ),
			'woocommerce_cod_settings'                    => array( 'enabled' => 'yes', 'title' => 'Cash on delivery', 'description' => 'Pay with cash upon delivery.', 'instructions' => 'Pay with cash upon delivery.' ),
		);
		foreach ( $options as $name => $value ) {
			update_option( $name, $value );
		}
		foreach ( array( 'shop' => 'shop-2', 'cart' => 'cart-2', 'checkout' => 'checkout-2', 'myaccount' => 'my-account' ) as $key => $slug ) {
			$page = get_page_by_path( $slug );
			if ( $page ) {
				update_option( "woocommerce_{$key}_page_id", $page->ID );
			}
		}
		$home = get_page_by_path( self::HOME_SLUG );
		if ( $home ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $home->ID );
		}

		$this->shipping();
		$this->menus();
		flush_rewrite_rules();
		delete_option( 'woocommerce_queue_flush_rewrite_rules' );
		update_option( 'woocommerce_queue_flush_rewrite_rules', 'yes' );
		wc_update_product_lookup_tables_column( 'min_max_price' );
		$this->message( 'Menus, shop pages, shipping and settings are in.' );
		return true;
	}

	/** Free over $100, otherwise $5, as the live site says. */
	private function shipping() {
		foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
			if ( 'Lebanon' === $zone['zone_name'] ) {
				return;
			}
		}
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( 'Lebanon' );
		$zone->add_location( 'LB', 'country' );
		$zone->save();
		$methods = array(
			'free_shipping' => array( 'title' => 'Free delivery', 'requires' => 'min_amount', 'min_amount' => '100' ),
			'flat_rate'     => array( 'title' => 'Delivery', 'cost' => '5', 'tax_status' => 'none' ),
			'local_pickup'  => array( 'title' => 'Pick up in Dekwaneh or Jeita', 'cost' => '', 'tax_status' => 'none' ),
		);
		foreach ( $methods as $type => $settings ) {
			$instance = $zone->add_shipping_method( $type );
			update_option( "woocommerce_{$type}_{$instance}_settings", $settings );
		}
	}

	private function menus() {
		$departments = array( 'apple-laptops', 'bags', 'cables', 'accessories', 'desktops-lebanon', 'docking-stations', 'gaming-lebanon', 'gaming-laptops-lebanon', 'internal-components', 'laptops-lebanon', 'monitors', 'networking', 'peripherals', 'pos-tools', 'printers', 'storage', 'tablets', 'toners_cartridges', 'ups-batteries' );
		$menu        = $this->new_menu( 'All Departments' );
		foreach ( $departments as $slug ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $term ) {
				wp_update_nav_menu_item( $menu, 0, array( 'menu-item-type' => 'taxonomy', 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $term->term_id, 'menu-item-title' => $term->name, 'menu-item-status' => 'publish' ) );
			}
		}
		$main  = $this->new_menu( 'Main menu' );
		$deals = get_term_by( 'slug', 'deals', 'product_tag' );
		if ( $deals ) {
			wp_update_nav_menu_item( $main, 0, array( 'menu-item-type' => 'taxonomy', 'menu-item-object' => 'product_tag', 'menu-item-object-id' => $deals->term_id, 'menu-item-title' => 'HOT SALES', 'menu-item-status' => 'publish' ) );
		}
		$this->menu_page( $main, 'contact-v2', 'Contact' );
		$this->menu_page( $main, 'about-compuworld', 'About Us' );
		$business = $this->menu_page( $main, 'business-it-supply-lebanon', 'Business IT' );
		foreach ( array( 'lenovo-lebanon' => 'Lenovo', 'hp-lebanon' => 'HP', 'nvidia-rtx-pro-lebanon' => 'NVIDIA RTX PRO', 'online-ups-lebanon' => 'Online UPS' ) as $slug => $title ) {
			$this->menu_page( $main, $slug, $title, $business );
		}
		set_theme_mod( 'nav_menu_locations', array_merge( (array) get_theme_mod( 'nav_menu_locations', array() ), array( 'departments' => $menu, 'primary' => $main ) ) );
	}

	private function new_menu( $name ) {
		$old = wp_get_nav_menu_object( $name );
		if ( $old ) {
			wp_delete_nav_menu( $old->term_id );
		}
		return wp_create_nav_menu( $name );
	}

	private function menu_page( $menu, $slug, $title, $parent = 0 ) {
		$page = get_page_by_path( $slug );
		if ( ! $page || ( $parent && is_wp_error( $parent ) ) ) {
			return 0;
		}
		return wp_update_nav_menu_item( $menu, 0, array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $page->ID, 'menu-item-title' => $title, 'menu-item-parent-id' => $parent, 'menu-item-status' => 'publish' ) );
	}

	private function stage_images() {
		if ( ! $this->opts['images'] ) {
			$this->message( 'Images were left out. Run the import again with images on to add them.' );
			return true;
		}
		if ( 1 === $this->state['page'] ) {
			$this->state['failed'] = 0;
			foreach ( array_merge( self::THEME_IMAGES, $this->homepage_tiles() ) as $path ) {
				$this->try_file( self::source() . '/wp-content/uploads/' . $path );
			}
			$icon = $this->attach( self::source() . '/wp-content/uploads/2023/11/cropped-CompuworldC-32x32.png', 0, 'CompuWorld' );
			if ( $icon ) {
				update_option( 'site_icon', $icon );
			}
		}
		$max = (int) $this->opts['max_images'];
		if ( $max ) {
			$room = $max - $this->image_count();
			$ids  = $room > 0 ? $this->next_items( min( $this->opts['batch'], $room ) ) : array();
			foreach ( $ids as $id ) {
				$this->fetch_images( $id, true );
			}
			$have = $this->image_count();
			if ( ! $ids || $have >= $max ) {
				$this->message( sprintf( 'Images: stopped at %d (the limit is %d). Products without a picture show a placeholder.', $have, $max ) );
				return true;
			}
			$this->message( sprintf( 'Images: %d of %d', $have, $max ) );
			return false;
		}

		$query = new WP_Query( $this->pending_args( array( 'post_type' => array( 'product', 'page', 'post' ), 'posts_per_page' => $this->opts['batch'] ) ) );
		foreach ( $query->posts as $id ) {
			$this->fetch_images( $id, false );
		}
		$left = max( 0, $query->found_posts - count( $query->posts ) );
		$this->message( sprintf( 'Images: %d items left', $left ) );
		return 0 === $left;
	}

	/** If an earlier run stopped at an image limit, go back and fetch more. */
	public function resume_images() {
		$max = (int) $this->opts['max_images'];
		if ( 'done' !== $this->state['stage'] || ! $this->opts['images'] || ( $max && $this->image_count() >= $max ) ) {
			return;
		}
		$pending = new WP_Query( $this->pending_args( array( 'post_type' => array( 'product', 'page', 'post' ), 'posts_per_page' => 1 ) ) );
		if ( $pending->found_posts ) {
			$this->state['stage'] = 'images';
			$this->state['page']  = 2;
		}
	}

	/** _cw_pending: 1 = no images yet, 2 = main image only (a limit was set). */
	private function pending_args( $args ) {
		return array_merge(
			array(
				'post_status' => array( 'publish', 'draft' ),
				'fields'      => 'ids',
				'meta_query'  => array( array( 'key' => '_cw_pending', 'value' => $this->opts['max_images'] ? array( '1' ) : array( '1', '2' ), 'compare' => 'IN' ) ), // phpcs:ignore
			),
			$args
		);
	}

	/** Original pictures so far: the media library plus pictures inside pages. */
	private function image_count() {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment'" ) + ( isset( $this->state['extra'] ) ? $this->state['extra'] : 0 );
	}

	/** With a limit: pages first, then one in-stock product from each category in turn, so every category gets pictures. */
	private function next_items( $n ) {
		$ids = get_posts( $this->pending_args( array( 'post_type' => array( 'page', 'post' ), 'post_status' => 'publish', 'numberposts' => $n ) ) );
		if ( $ids ) {
			return $ids;
		}
		$cats  = array_values( isset( $this->maps['cat'] ) ? $this->maps['cat'] : array() );
		$count = count( $cats );
		$at    = isset( $this->state['cat_at'] ) ? $this->state['cat_at'] : 0;
		for ( $i = 0; $i < $count && count( $ids ) < $n; $i++, $at++ ) {
			$args                 = $this->pending_args( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => 1, 'post__not_in' => $ids ) );
			$args['meta_query'][] = array( 'key' => '_stock_status', 'value' => 'instock' );
			$args['tax_query']    = array( array( 'taxonomy' => 'product_cat', 'terms' => $cats[ $at % $count ] ) ); // phpcs:ignore
			$ids                  = array_merge( $ids, get_posts( $args ) );
		}
		$this->state['cat_at'] = $count ? $at % $count : 0;
		return $ids ? $ids : get_posts( $this->pending_args( array( 'post_type' => 'product', 'numberposts' => $n ) ) );
	}

	private function fetch_images( $id, $main_only ) {
		$product = 'product' === get_post_type( $id );
		$images  = array_filter( (array) get_post_meta( $id, '_cw_images', true ) );
		$ids     = array();
		foreach ( $main_only ? array_slice( $images, 0, 1 ) : $images as $img ) {
			$att = ! empty( $img['src'] ) ? $this->attach( $img['src'], $id, $img['alt'] ) : 0;
			if ( $att ) {
				$ids[] = $att;
			}
		}
		if ( $ids ) {
			set_post_thumbnail( $id, array_shift( $ids ) );
			if ( $product && ! $main_only ) {
				update_post_meta( $id, '_product_image_gallery', implode( ',', $ids ) );
			}
		}
		$files = array_filter( (array) get_post_meta( $id, '_cw_files', true ) );
		$skip  = $main_only && $product && $files;
		if ( ! $skip ) {
			foreach ( $files as $url ) {
				if ( $this->try_file( $url ) && $main_only ) {
					$this->state['extra'] = ( isset( $this->state['extra'] ) ? $this->state['extra'] : 0 ) + 1;
				}
			}
		}
		if ( $main_only && ( $skip || ( $product && count( $images ) > 1 ) ) ) {
			update_post_meta( $id, '_cw_pending', '2' );
		} else {
			delete_post_meta( $id, '_cw_pending' );
		}
		clean_post_cache( $id );
	}

	/** Pictures on the homepage tiles, read from the theme so there is one list. */
	private function homepage_tiles() {
		$file = get_template_directory() . '/template-parts/home-tiles.php';
		return file_exists( $file ) && preg_match_all( "/cw_upload\( '([^']+)' \)/", file_get_contents( $file ), $m ) ? $m[1] : array(); // phpcs:ignore
	}

	private function report() {
		global $wpdb;
		$count = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_cw_source_id' WHERE p.post_type = 'product' AND p.post_status = 'publish'" );
		$this->log( sprintf( 'Products here: %d. Products on the live site: %s.', $count, ! empty( $this->state['expected'] ) ? $this->state['expected'] : 'not reported' ) );
		$this->log( sprintf( 'Images that could not be downloaded: %d', $this->state['failed'] ) );
		WC_Cache_Helper::get_transient_version( 'product', true );
		$this->message( sprintf( '%d products imported.', $count ) );
	}

	/* ----------------------------------------------------------------- files */

	private function try_file( $url ) {
		try {
			return $this->download( $url );
		} catch ( RuntimeException $e ) {
			$this->state['failed']++;
			$this->log( 'Image missed: ' . $url . ' (' . $e->getMessage() . ')' );
			return '';
		}
	}

	/** Save an image under the same uploads path it has on the live site. Returns that relative path. */
	private function download( $url ) {
		$parts = wp_parse_url( html_entity_decode( $url ) );
		if ( empty( $parts['host'] ) || $this->bare_host( $url ) !== $this->bare_host( self::source() ) ) {
			throw new RuntimeException( 'not on the source site' );
		}
		$path = rawurldecode( $parts['path'] );
		$at   = strpos( $path, '/wp-content/uploads/' );
		$rel  = false === $at ? '' : substr( $path, $at + 20 );
		if ( '' === $rel || 0 !== validate_file( $rel ) || preg_match( '/[<>:"|?*\\\\\x00-\x1f]/', $rel ) || ! preg_match( '/\.(jpe?g|png|gif|webp|avif)$/i', $rel ) ) {
			throw new RuntimeException( 'unsupported file' );
		}
		$dest = wp_get_upload_dir()['basedir'] . '/' . $rel;
		if ( file_exists( $dest ) && filesize( $dest ) > 0 ) {
			return $rel;
		}
		if ( ! wp_mkdir_p( dirname( $dest ) ) ) {
			throw new RuntimeException( 'could not create the folder' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$encoded = implode( '/', array_map( 'rawurlencode', explode( '/', $rel ) ) );
		$tmp     = wp_tempnam( basename( $rel ) );
		$res     = wp_remote_get( self::source() . '/wp-content/uploads/' . $encoded, array( 'timeout' => 60, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => 30 * MB_IN_BYTES, 'user-agent' => 'CompuWorld local importer' ) );
		$error   = is_wp_error( $res ) ? $res->get_error_message() : ( 200 !== wp_remote_retrieve_response_code( $res ) ? 'HTTP ' . wp_remote_retrieve_response_code( $res ) : '' );
		if ( ! $error && ! wp_get_image_mime( $tmp ) ) {
			$error = 'not an image';
		}
		if ( $error ) {
			wp_delete_file( $tmp );
			throw new RuntimeException( $error );
		}
		copy( $tmp, $dest );
		wp_delete_file( $tmp );
		chmod( $dest, 0644 ); // phpcs:ignore
		return $rel;
	}

	/** Download a file and add it to the media library once. */
	private function attach( $url, $parent, $alt ) {
		global $wpdb;
		$rel = $this->try_file( $url );
		if ( '' === $rel ) {
			return 0;
		}
		$id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s LIMIT 1", $rel ) );
		if ( $id ) {
			return $id;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$file = wp_get_upload_dir()['basedir'] . '/' . $rel;
		$id   = wp_insert_attachment(
			wp_slash(
				array(
					'post_mime_type' => wp_get_image_mime( $file ),
					'post_title'     => pathinfo( $rel, PATHINFO_FILENAME ),
					'post_status'    => 'inherit',
				)
			),
			$file,
			$parent
		);
		try {
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
		} catch ( Throwable $e ) {
			$this->log( 'Thumbnails not made for ' . $rel );
		}
		if ( $alt ) {
			update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $alt ) );
		}
		return $id;
	}

	/* --------------------------------------------------------------- helpers */

	/** Point links and images at this site. $files collects the uploads that are used. */
	private function localise( $html, &$files = null ) {
		$files = array();
		$html  = (string) $html;
		if ( '' === $html ) {
			return '';
		}
		$html = preg_replace( '/\s(?:srcset|sizes)=("[^"]*"|\'[^\']*\')/i', '', $html );
		$base = '(?:https?:)?//(?:www\.)?' . preg_quote( preg_replace( '#^https?://(www\.)?#', '', self::source() ), '#' );
		if ( preg_match_all( "#$base(/wp-content/uploads/[^\"'()<>\s]+?\.(?:jpe?g|png|gif|webp|avif))#i", $html, $m ) ) {
			foreach ( array_unique( $m[1] ) as $path ) {
				$files[] = self::source() . $path;
			}
		}
		return preg_replace( "#$base(?=[/\"'\s<?\#]|$)#i", untrailingslashit( home_url() ), $html );
	}

	private function map_ids( $key, $ids ) {
		$out = array();
		foreach ( (array) $ids as $id ) {
			if ( isset( $this->maps[ $key ][ $id ] ) ) {
				$out[] = $this->maps[ $key ][ $id ];
			}
		}
		return $out;
	}

	private function find_post( $type, $source_id ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID WHERE p.post_type = %s AND p.post_status <> 'trash' AND m.meta_key = '_cw_source_id' AND m.meta_value = %s LIMIT 1", $type, $source_id ) );
	}

	private function text( $s ) {
		return trim( wp_strip_all_tags( html_entity_decode( (string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}

	private function bare_host( $url ) {
		$p = wp_parse_url( $url );
		return preg_replace( '/^www\./', '', strtolower( isset( $p['host'] ) ? $p['host'] : '' ) ) . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	}

	private function get_all( $path ) {
		$out  = array();
		$page = 1;
		do {
			$res = $this->get_json( "$path?per_page=100&page=$page" );
			$out = array_merge( $out, $res['body'] );
			$page++;
		} while ( ! $this->is_last( $res, 100, $page - 1 ) );
		return $out;
	}

	/** The live site's cache sometimes drops the paging headers, so a short page also means the end. */
	private function is_last( $res, $per, $page ) {
		return count( $res['body'] ) < $per || ( $res['pages'] && $page >= $res['pages'] );
	}

	private function get_json( $path ) {
		try {
			$res = $this->request( self::source() . $path );
		} catch ( RuntimeException $e ) {
			// Asking for the page after the last one is an error in the WordPress API.
			if ( 400 === $e->getCode() && preg_match( '/[?&]page=(\d+)/', $path, $m ) && $m[1] > 1 ) {
				return array( 'body' => array(), 'total' => 0, 'pages' => 0 );
			}
			throw $e;
		}
		$body = json_decode( $res['raw'], true );
		if ( ! is_array( $body ) ) {
			throw new RuntimeException( "The live site sent an unexpected answer for $path." );
		}
		return array( 'body' => $body, 'total' => (int) $res['total'], 'pages' => (int) $res['pages'] );
	}

	private function request( $url ) {
		if ( $this->bare_host( $url ) !== $this->bare_host( self::source() ) ) {
			throw new RuntimeException( 'Refusing to read another site.' );
		}
		$error = '';
		for ( $try = 1; $try <= 3; $try++ ) {
			usleep( 150000 ); // Go easy on the live shop.
			$res  = wp_remote_get( $url, array( 'timeout' => 60, 'user-agent' => 'CompuWorld local importer' ) );
			$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
			if ( 200 === $code ) {
				return array(
					'raw'   => wp_remote_retrieve_body( $res ),
					'total' => wp_remote_retrieve_header( $res, 'x-wp-total' ),
					'pages' => wp_remote_retrieve_header( $res, 'x-wp-totalpages' ),
				);
			}
			$error = is_wp_error( $res ) ? $res->get_error_message() : "HTTP $code";
			if ( $code >= 400 && $code < 500 && 429 !== $code ) {
				break;
			}
			sleep( 2 * $try );
		}
		throw new RuntimeException( "Could not read $url ($error).", $code );
	}

	private function message( $text ) {
		$this->state['message'] = $text;
		if ( ! $this->state['log'] || end( $this->state['log'] ) !== $text ) {
			$this->log( $text );
		}
	}

	private function log( $line ) {
		$this->state['log'][] = $line;
		$this->state['log']   = array_slice( $this->state['log'], -400 );
	}
}
