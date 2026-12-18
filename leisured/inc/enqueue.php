<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function leisured_enqueue_assets() {
    
    // Enqueue scripts
	// Version = file mtime so edited scripts are never served stale from the browser cache.
	// Shared accessible focus trap for every popup (nav popup, .c-dialog modals).
	wp_enqueue_script( 'leisured-focus-trap', LEISURED_THEME_URI . '/assets/js/focus-trap.js', array(), (string) filemtime( LEISURED_THEME_DIR . '/assets/js/focus-trap.js' ), true );
	wp_enqueue_script( 'leisured-libs', LEISURED_THEME_URI . '/assets/js/libs.js', array( 'jquery', 'leisured-focus-trap' ), (string) filemtime( LEISURED_THEME_DIR . '/assets/js/libs.js' ), true );
	wp_enqueue_script( 'leisured-main', LEISURED_THEME_URI . '/assets/js/main.js', array( 'jquery' ), (string) filemtime( LEISURED_THEME_DIR . '/assets/js/main.js' ), true );

	// Enqueue styles
	// Version = file mtime so browsers/CDNs pick up every edit (ver=false used the WP version and served stale CSS).
	// Editorial Luxury fonts: Fraunces (headings) + Plus Jakarta Sans (body).
	wp_enqueue_style( 'leisured-fonts', 'https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300..700&family=Plus+Jakarta+Sans:wght@300..700&display=swap', array(), null );
	wp_enqueue_style( 'leisured-style', LEISURED_THEME_URI . '/style.css', array( 'leisured-fonts' ), (string) filemtime( LEISURED_THEME_DIR . '/style.css' ) );

}

add_action( 'wp_enqueue_scripts', 'leisured_enqueue_assets' );