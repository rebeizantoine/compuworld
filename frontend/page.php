<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="cw-container">
	<?php
	if ( function_exists( 'woocommerce_breadcrumb' ) ) {
		woocommerce_breadcrumb();
	}
	while ( have_posts() ) :
		the_post();
		?>
		<main <?php post_class( 'cw-page' ); ?> id="main">
			<h1 class="cw-page__title"><?php the_title(); ?></h1>
			<div class="cw-prose"><?php the_content(); ?></div>
		</main>
	<?php endwhile; ?>
</div>
<?php
get_footer();
