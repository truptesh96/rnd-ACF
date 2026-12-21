<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme-relative path of an asset, swapped for its gulp-built .min twin when one exists
 * (npm run build). SCRIPT_DEBUG serves the readable source instead.
 */
function leisured_asset_rel( $rel ) {
	if ( ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) ) {
		$min = preg_replace( '/(?<!\.min)\.(css|js)$/', '.min.$1', $rel );
		if ( $min !== $rel && is_readable( LEISURED_THEME_DIR . $min ) && filesize( LEISURED_THEME_DIR . $min ) > 0 ) {
			return $min;
		}
	}
	return $rel;
}

function leisured_enqueue_assets() {
    
    // Enqueue scripts
	// Version = file mtime so edited scripts are never served stale from the browser cache.
	// Shared accessible focus trap for every popup (nav popup, .c-dialog modals).
	$focus_trap = leisured_asset_rel( '/assets/js/focus-trap.js' );
	$libs       = leisured_asset_rel( '/assets/js/libs.js' );
	$main       = leisured_asset_rel( '/assets/js/main.js' );
	$style      = leisured_asset_rel( '/style.css' );
	wp_enqueue_script( 'leisured-focus-trap', LEISURED_THEME_URI . $focus_trap, array(), (string) filemtime( LEISURED_THEME_DIR . $focus_trap ), true );
	wp_enqueue_script( 'leisured-libs', LEISURED_THEME_URI . $libs, array( 'jquery', 'leisured-focus-trap' ), (string) filemtime( LEISURED_THEME_DIR . $libs ), true );
	wp_enqueue_script( 'leisured-main', LEISURED_THEME_URI . $main, array( 'jquery' ), (string) filemtime( LEISURED_THEME_DIR . $main ), true );

	// Enqueue styles
	// Version = file mtime so browsers/CDNs pick up every edit (ver=false used the WP version and served stale CSS).
	// Editorial Luxury fonts: Fraunces (headings) + Plus Jakarta Sans (body).
	wp_enqueue_style( 'leisured-fonts', 'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300..700&family=Plus+Jakarta+Sans:wght@300..700&display=swap', array(), null );
	wp_enqueue_style( 'leisured-style', LEISURED_THEME_URI . $style, array( 'leisured-fonts' ), (string) filemtime( LEISURED_THEME_DIR . $style ) );

}

add_action( 'wp_enqueue_scripts', 'leisured_enqueue_assets' );