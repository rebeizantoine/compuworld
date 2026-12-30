<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="cw-container">
	<main class="cw-page" id="main">
		<h1 class="cw-page__title">We can't find that page.</h1>
		<p>Search for a product above, or <a href="<?php echo esc_url( cw_wc_url( 'shop' ) ); ?>">browse the shop</a>.</p>
	</main>
</div>
<?php
get_footer();
