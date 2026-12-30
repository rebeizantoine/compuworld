<?php
/** Laptop finder. */
defined( 'ABSPATH' ) || exit;
?>
<section class="v4-finder" data-finder="<?php echo esc_attr( wp_json_encode( cw_finder_data() ) ); ?>">
		<div class="v4-wrap v4-center">
			<h2>Need help choosing a laptop?</h2>
			<p class="v4-sub">Answer two questions and we will recommend the right models.</p>
			<div class="v4-seg v4-seg--tall" role="radiogroup" aria-label="What is it for">
				<span class="v4-seg__thumb" aria-hidden="true"></span>
				<button type="button" role="radio" aria-checked="true" data-k="use" data-v="laptops"><b>Everyday</b><small>Office, study, browsing</small></button>
				<button type="button" role="radio" aria-checked="false" data-k="use" data-v="gaming"><b>Performance</b><small>Gaming, design, 3D</small></button>
			</div>
			<div class="v4-seg v4-seg--tall" role="radiogroup" aria-label="Range">
				<span class="v4-seg__thumb" aria-hidden="true"></span>
				<button type="button" role="radio" aria-checked="true" data-k="tier" data-v="entry"><b>Entry level</b><small>Under $1,000</small></button>
				<button type="button" role="radio" aria-checked="false" data-k="tier" data-v="high"><b>High end</b><small>$1,000 and up</small></button>
			</div>
			<a class="v4-cta" href="<?php echo esc_url( home_url( '/product-category/laptops-lebanon/' ) ); ?>"><span class="v4-cta__label">Show laptops</span><span class="v4-cta__arrow" aria-hidden="true">→</span></a>
		</div>
	</section>
