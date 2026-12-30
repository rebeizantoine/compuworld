<?php
/** Pages with their own full-width design. Contact has one; others show their content. */
defined( 'ABSPATH' ) || exit;
if ( ! is_page( 'contact-v2' ) ) {
	require __DIR__ . '/page.php';
	return;
}
get_header();
get_template_part( 'template-parts/contact' );
get_footer();
