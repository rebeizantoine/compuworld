<?php
/**
 * Plugin Name: CompuWorld Importer
 * Description: Copies the public catalogue, pages, posts and images from compuworld.me into this local WordPress site. Read-only on the live site.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 */
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-cw-importer.php';

add_action(
	'admin_menu',
	function () {
		add_management_page( 'CompuWorld Import', 'CompuWorld Import', 'manage_options', 'cw-import', 'cw_import_screen' );
	}
);

function cw_import_screen() {
	$state = CW_Importer::state();
	?>
	<div class="wrap">
		<h1>CompuWorld Import</h1>
		<p>This copies the public products, categories, brands, pages, posts and images from <strong><?php echo esc_html( CW_Importer::source() ); ?></strong> into this site. It only reads the live site.</p>
		<p><strong>Use it on a new, empty WordPress site.</strong> It replaces the menus, homepage setting and shop pages here. Keep this tab open while it runs. If it stops, press the button again and it carries on from the same place.</p>
		<p><label><input type="checkbox" id="cw-images" checked> Download images (takes the longest)</label></p>
		<p><label>Most images to download <input type="number" id="cw-max" min="0" step="100" value="500" class="small-text"></label> (0 = all of them)</p>
		<p>
			<button class="button button-primary" id="cw-go"><?php echo 'new' === $state['stage'] ? 'Start import' : ( 'done' === $state['stage'] ? 'Import again' : 'Continue import' ); ?></button>
			<button class="button" id="cw-stop" disabled>Pause</button>
		</p>
		<p id="cw-status" role="status" style="font-size:15px"></p>
		<pre id="cw-log" style="background:#fff;border:1px solid #ccd0d4;padding:12px;max-height:340px;overflow:auto;white-space:pre-wrap"><?php echo esc_html( implode( "\n", $state['log'] ) ); ?></pre>
	</div>
	<script>
	( function () {
		var go = document.getElementById( 'cw-go' ), stop = document.getElementById( 'cw-stop' ), running = false, fails = 0;
		var status = document.getElementById( 'cw-status' ), log = document.getElementById( 'cw-log' );
		var restart = <?php echo wp_json_encode( 'done' === $state['stage'] || 'new' === $state['stage'] ); ?>;
		function step() {
			if ( ! running ) { return; }
			var body = new URLSearchParams( { action: 'cw_import_step', nonce: <?php echo wp_json_encode( wp_create_nonce( 'cw_import' ) ); ?>, images: document.getElementById( 'cw-images' ).checked ? '1' : '0', max: document.getElementById( 'cw-max' ).value || '0', restart: restart ? '1' : '0' } );
			fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) { return r.json(); } ).then( function ( r ) {
				if ( ! r.success ) { throw new Error( r.data || 'The server refused the request.' ); }
				fails = 0; restart = false;
				status.textContent = r.data.message;
				log.textContent = r.data.log.join( '\n' );
				log.scrollTop = log.scrollHeight;
				if ( r.data.stage === 'done' ) { end( 'Finished. ' + r.data.message ); return; }
				step();
			} ).catch( function ( e ) {
				fails++;
				if ( fails < 4 ) { status.textContent = 'Problem: ' + e.message + ' Trying again…'; setTimeout( step, 4000 * fails ); return; }
				end( 'Stopped: ' + e.message + ' Press the button to carry on.' );
			} );
		}
		function end( text ) { running = false; go.disabled = false; stop.disabled = true; go.textContent = 'Continue import'; status.textContent = text; }
		go.addEventListener( 'click', function () { running = true; fails = 0; go.disabled = true; stop.disabled = false; status.textContent = 'Starting…'; step(); } );
		stop.addEventListener( 'click', function () { end( 'Paused.' ); } );
	}() );
	</script>
	<?php
}

add_action(
	'wp_ajax_cw_import_step',
	function () {
		check_ajax_referer( 'cw_import', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'You need to be an administrator.' );
		}
		try {
			if ( ! empty( $_POST['restart'] ) && '1' === $_POST['restart'] ) {
				CW_Importer::reset();
			}
			$importer = new CW_Importer( array( 'images' => ! empty( $_POST['images'] ) && '1' === $_POST['images'], 'max_images' => isset( $_POST['max'] ) ? absint( $_POST['max'] ) : 0 ) );
			wp_send_json_success( $importer->step() );
		} catch ( Throwable $e ) {
			wp_send_json_error( $e->getMessage() );
		}
	}
);

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Import everything: wp compuworld import [--no-images] [--max-images=<n>] [--limit=<n>] [--reset]
	 */
	WP_CLI::add_command(
		'compuworld import',
		function ( $args, $flags ) {
			if ( isset( $flags['reset'] ) ) {
				CW_Importer::reset();
			}
			$importer = new CW_Importer(
				array(
					'images' => WP_CLI\Utils\get_flag_value( $flags, 'images', true ),
					'max_images' => isset( $flags['max-images'] ) ? absint( $flags['max-images'] ) : 0,
					'limit'  => isset( $flags['limit'] ) ? absint( $flags['limit'] ) : 0,
					'batch'  => 25,
				)
			);
			$importer->resume_images();
			$last  = '';
			$fails = 0;
			do {
				try {
					$state = $importer->step();
					$fails = 0;
				} catch ( Throwable $e ) {
					if ( ++$fails > 3 ) {
						WP_CLI::error( $e->getMessage() . ' Run the command again to carry on.' );
					}
					WP_CLI::warning( $e->getMessage() . ' Trying again.' );
					sleep( 4 * $fails );
					continue;
				}
				if ( $state['message'] !== $last ) {
					WP_CLI::log( $state['message'] );
					$last = $state['message'];
				}
				wp_cache_flush_runtime();
			} while ( empty( $state ) || 'done' !== $state['stage'] );
			WP_CLI::log( implode( "\n", array_slice( $state['log'], -12 ) ) );
			WP_CLI::success( 'Import finished.' );
		}
	);
}
