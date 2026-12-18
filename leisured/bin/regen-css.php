<?php
/**
 * Regenerate the bundled per-page layout CSS (same as Appearance → Page CSS → Regenerate).
 * CLI only. Used by bin/watch.js:  php bin/regen-css.php
 */
if ( PHP_SAPI !== 'cli' ) {
	exit;
}

$_SERVER['HTTP_HOST']   = $_SERVER['HTTP_HOST'] ?? 'localhost:8888';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/rnd/';
define( 'WP_USE_THEMES', false );

$root = dirname( __DIR__, 4 );
require $root . '/wp-load.php';

if ( ! function_exists( 'cg_generate_all_pages_css' ) ) {
	fwrite( STDERR, "cg_generate_all_pages_css() not found - is the leisured theme active?\n" );
	exit( 1 );
}

$count = cg_generate_all_pages_css();
echo sprintf( "CSS regenerated: %d file(s) written to uploads/%s/\n", $count, leisured_post_css_folder() );
