<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * Inline SVG icon (theme icon convention: inline SVG in PHP, colour = currentColor).
 *
 * Buttons: <a|button class="c-button"><span class="c-button__label">Text</span><?php echo leisured_get_icon( 'arrow-right' ); ?></a|button>
 *
 * @param string $name  Icon key.
 * @param string $class Class on the <svg>; default c-button__icon.
 * @return string SVG markup ('' for unknown keys).
 */
function leisured_get_icon( $name, $class = 'c-button__icon' ) {
	$paths = array(
		'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'arrow-left'  => '<path d="M19 12H5M11 18l-6-6 6-6"/>',
		'home'        => '<path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 9.5V20h13V9.5"/>',
		'search'      => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'lock'        => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		'unlock'      => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.5-2"/>',
		'send'        => '<path d="M21 3 10 14"/><path d="M21 3 14 21l-4-7-7-4z"/>',
		'login'       => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5M15 12H3"/>',
		'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
	);
	$paths = apply_filters( 'leisured_icons', $paths );
	if ( empty( $paths[ $name ] ) ) {
		return '';
	}
	return sprintf(
		'<svg class="%1$s c-icn-svg c-icn-svg--%2$s" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">%3$s</svg>',
		esc_attr( $class ),
		esc_attr( $name ),
		$paths[ $name ]
	);
}

/**
 * Button inner markup: label span + optional icon.
 *
 * @param string $label    Visible text (escaped here).
 * @param string $icon     Icon key or ''.
 * @param string $position 'after' (default) | 'before'.
 * @return string
 */
function leisured_button_inner( $label, $icon = '', $position = 'after' ) {
	$text = '<span class="c-button__label">' . esc_html( $label ) . '</span>';
	$svg  = $icon ? leisured_get_icon( $icon ) : '';
	return 'before' === $position ? $svg . $text : $text . $svg;
}
