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
		<main <?php post_class( 'cw-page cw-page--post' ); ?> id="main">
			<h1 class="cw-page__title"><?php the_title(); ?></h1>
			<p class="cw-page__meta"><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
			<?php the_post_thumbnail( 'large' ); ?>
			<div class="cw-prose"><?php the_content(); ?></div>
		</main>
	<?php endwhile; ?>
</div>
<?php
get_footer();
