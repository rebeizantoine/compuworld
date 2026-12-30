<?php
/** Blog, archives and non-product search. */
defined( 'ABSPATH' ) || exit;
get_header();
?>
<div class="cw-container">
	<main class="cw-page" id="main">
		<h1 class="cw-page__title"><?php echo is_search() ? esc_html( 'Search: ' . get_search_query( false ) ) : ( is_archive() ? wp_kses_post( get_the_archive_title() ) : 'Blog' ); ?></h1>
		<?php if ( have_posts() ) : ?>
			<div class="cw-posts">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<a class="cw-posts__item" href="<?php the_permalink(); ?>">
						<?php the_post_thumbnail( 'medium' ); ?>
						<strong><?php the_title(); ?></strong>
						<span><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></span>
					</a>
				<?php endwhile; ?>
			</div>
			<?php the_posts_pagination(); ?>
		<?php else : ?>
			<p>Nothing found. Try another search.</p>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer();
