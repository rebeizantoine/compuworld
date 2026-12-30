<?php
/** Category list beside shop and product pages. */
defined( 'ABSPATH' ) || exit;
$current = is_product_category() ? get_queried_object() : null;
$counts  = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $current ? $current->term_id : 0, 'hide_empty' => true ) );
$sub     = $current && ! is_wp_error( $counts ) && $counts;
$top     = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true ) );
?>
<aside class="cw-side" id="cw-side" aria-label="Product categories">
	<?php if ( $sub ) : ?>
		<p class="cw-side__title"><?php echo esc_html( $current->name ); ?></p>
		<ul>
			<?php foreach ( $counts as $t ) : ?>
				<li><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a> <span>(<?php echo (int) $t->count; ?>)</span></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<p class="cw-side__title"><a href="<?php echo esc_url( cw_wc_url( 'shop' ) ); ?>">Show All Categories</a></p>
	<ul>
		<?php foreach ( is_wp_error( $top ) ? array() : $top as $t ) : ?>
			<li<?php echo $current && $current->term_id === $t->term_id ? ' class="is-current"' : ''; ?>><a href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( $t->name ); ?></a> <span>(<?php echo (int) $t->count; ?>)</span></li>
		<?php endforeach; ?>
	</ul>
</aside>
