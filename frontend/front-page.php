<?php
/** Homepage. The product rows are set up in inc/home.php. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main class="cw-home v4" id="cw-main">
	<?php
	get_template_part( 'template-parts/home-hero' );
	if ( class_exists( 'WooCommerce' ) ) {
		foreach ( cw_home_rows() as $row ) {
			cw_render_row( $row );
		}
		get_template_part( 'template-parts/home-finder' );
	}
	get_template_part( 'template-parts/home-tiles' );
	get_template_part( 'template-parts/home-closing' );
	?>
</main>
<?php
get_footer();
