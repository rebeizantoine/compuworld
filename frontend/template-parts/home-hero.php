<?php
/** Homepage hero, search and category icons. */
defined( 'ABSPATH' ) || exit;
?>
<section class="v4-hero">
		<div class="v4-wrap">
			<h1 class="v4-title"><span class="v4-display">We have IT all.</span> <span class="v4-since">Since 1991</span></h1>
			<p class="v4-links"><a href="https://wa.me/96171773842?text=Hello%20CompuWorld%2C%20I%20would%20like%20a%20business%20quote%20for%3A%20" target="_blank" rel="noopener">Get a business quote ›</a></p>			<form class="v4-search" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
				<label for="v4-q" class="screen-reader-text">Search products</label>
				<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
				<input id="v4-q" type="search" name="s" placeholder="Search products or part numbers" autocomplete="off">
				<input type="hidden" name="post_type" value="product">
			</form>
		</div>
	</section>

	<nav class="v4-catnav" aria-label="Shop by category">
		<div class="v4-wrap">
			<div class="v4-cats">
									<a href="<?php echo esc_url( home_url( '/product-category/laptops-lebanon/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16v10H4z M2 19h20"/></svg><span>Laptops</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/desktops-lebanon/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h10v18H7z M10 7h4 M12 17h.01"/></svg><span>Desktops</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/apple-laptops/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 7c-1-1.5-3-2-4.5-1C5 7.5 5 11 6.5 14S10 20 12 19c2 1 4-1.5 5.5-5s1.5-6.5-1-8C15 5 13 5.5 12 7z M12 7c0-2 1-3.5 3-4"/></svg><span>Apple</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/tablets/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18H6z M11 18h2"/></svg><span>Tablets</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/monitors/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h18v12H3z M8 20h8 M12 16v4"/></svg><span>Monitors</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/gaming-lebanon/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9h12a4 4 0 0 1 3.6 5.6l-1 2a2 2 0 0 1-3.2.4L15 15H9l-2.4 2a2 2 0 0 1-3.2-.4l-1-2A4 4 0 0 1 6 9z M8 11v3 M6.5 12.5h3"/></svg><span>Gaming</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/internal-components/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7h10v10H7z M10 10h4v4h-4z M9 3v4 M15 3v4 M9 17v4 M15 17v4 M3 9h4 M3 15h4 M17 9h4 M17 15h4"/></svg><span>Components</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/internal-components/graphics-card/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h18v10H3z M7 17v3 M11 17v3 M15 12a2.5 2.5 0 1 0 0-.01 M6 10h4"/></svg><span>Graphics cards</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/storage/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h14v16H5z M5 15h14 M15 17.5h.01"/></svg><span>Storage</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/peripherals/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 1 6 6v6a6 6 0 0 1-12 0V9a6 6 0 0 1 6-6z M12 7v3"/></svg><span>Peripherals</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/gaming-lebanon/gaming-chairs-desks/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3h10v9H7z M5 12h14 M12 12v5 M8 21l4-4 4 4"/></svg><span>Chairs &amp; desks</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/networking/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15h16v4H4z M8 17h.01 M8 12a6 6 0 0 1 8 0 M5.5 9.5a10 10 0 0 1 13 0"/></svg><span>Networking</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/cables/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20c0-6 4-7 8-7s8-1 8-7 M17 3h4v4h-4z"/></svg><span>Cables</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/ups-batteries/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h16v8H3z M19 11h2v2h-2 M10 9.5l-2 3h4l-2 3"/></svg><span>Power</span></a>
									<a href="<?php echo esc_url( home_url( '/product-category/printers/' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M7 9V3h10v6 M5 9h14v7H5z M7 14h10v7H7z"/></svg><span>Printers</span></a>
									<a href="<?php echo esc_url( home_url( '/?s=Kaspersky&post_type=product' ) ); ?>"><svg aria-hidden="true" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z M9 12l2 2 4-4"/></svg><span>Antivirus</span></a>
							</div>
		</div>
	</nav>
