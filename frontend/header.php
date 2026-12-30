<?php
/** Site header. */
defined( 'ABSPATH' ) || exit;
$has_wc = class_exists( 'WooCommerce' );
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#content">Skip to content</a>
<div class="cw-top">
	<div class="cw-container">
		<a href="<?php echo esc_url( cw_whatsapp() ); ?>">WhatsApp: +961 71 773 842</a>
		<span class="cw-top__right">
			<a href="<?php echo esc_url( cw_wc_url( 'shop' ) ); ?>"><?php echo cw_icon( 'bag', 15 ); // phpcs:ignore ?>Shop</a>
			<a href="<?php echo esc_url( cw_wc_url( 'myaccount' ) ); ?>"><?php echo cw_icon( 'user', 15 ); // phpcs:ignore ?>My Account</a>
		</span>
	</div>
</div>
<header class="cw-header">
	<div class="cw-container">
		<button type="button" class="cw-header__menu" data-cw-menu aria-expanded="false" aria-controls="cw-drawer" aria-label="Open menu"><?php echo cw_icon( 'menu', 24 ); // phpcs:ignore ?></button>
		<a class="cw-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo cw_logo( '2023/10/cwonline-small.png' ); // phpcs:ignore ?></a>
		<nav class="cw-nav" aria-label="Main">
			<div class="cw-nav__all">
				<button type="button" data-cw-departments aria-expanded="false">View All Products</button>
				<?php cw_departments( 'cw-nav__departments' ); ?>
			</div>
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'cw-nav__main', 'depth' => 2 ) );
			}
			?>
		</nav>
		<div class="cw-header__icons">
			<button type="button" class="cw-header__search" data-cw-search aria-expanded="false" aria-label="Search"><?php echo cw_icon( 'search' ); // phpcs:ignore ?></button>
			<a class="cw-header__account" href="<?php echo esc_url( cw_wc_url( 'myaccount' ) ); ?>" aria-label="My account"><?php echo cw_icon( 'user' ); // phpcs:ignore ?></a>
			<?php echo $has_wc ? cw_cart_link() : ''; // phpcs:ignore ?>
		</div>
	</div>
	<div class="cw-searchbar" hidden>
		<form class="cw-container" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
			<label class="screen-reader-text" for="cw-search-field">Search products</label>
			<input id="cw-search-field" type="search" name="s" placeholder="Search products or part numbers" autocomplete="off">
			<input type="hidden" name="post_type" value="product">
			<button type="submit">Search</button>
		</form>
	</div>
</header>
<div class="cw-drawer" id="cw-drawer" hidden>
	<div class="cw-drawer__panel">
		<button type="button" class="cw-drawer__close" data-cw-close aria-label="Close menu"><?php echo cw_icon( 'close', 24 ); // phpcs:ignore ?></button>
		<?php
		if ( has_nav_menu( 'primary' ) ) {
			wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'cw-drawer__list', 'depth' => 1 ) );
		}
		cw_departments( 'cw-drawer__list' );
		?>
	</div>
</div>
<div id="content" tabindex="-1">
