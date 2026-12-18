<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * Inline SVG icon (theme icon convention: inline SVG in PHP, colour = currentColor).
 *
 * Buttons: <a|button class="c-button"><span class="c-button__label">Text</span><?php echo leisured_button_icon( 'arrow-right' ); ?></a|button>
 * (button icons are ALWAYS wrapped in <i class="c-button__icon"> — use leisured_button_icon(), not this directly.)
 *
 * @param string $name  Icon key.
 * @param string $class Extra class on the <svg>.
 * @return string SVG markup ('' for unknown keys).
 */
function leisured_get_icon( $name, $class = '' ) {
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
		'<svg class="%1$sc-icn-svg c-icn-svg--%2$s" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">%3$s</svg>',
		$class ? esc_attr( $class ) . ' ' : '',
		esc_attr( $name ),
		$paths[ $name ]
	);
}

/**
 * Button icon: the SVG always wrapped in <i class="c-button__icon"> (the circle), so label and icon
 * are two flex children that centre vertically.
 *
 * @param string $name  Icon key.
 * @param string $class Extra class(es) on the <i>.
 * @return string '' for unknown keys.
 */
function leisured_button_icon( $name, $class = '' ) {
	$svg = leisured_get_icon( $name );
	if ( '' === $svg ) {
		return '';
	}
	return '<i class="c-button__icon' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" aria-hidden="true">' . $svg . '</i>';
}

/**
 * Button label with the bottom-to-top roll hover: text + aria-hidden duplicate (same pattern as the
 * nav's .hover-state). Pass a second class for context hooks (e.g. c-search-form__submit-label).
 *
 * @param string $label Visible text (escaped here).
 * @param string $class Extra class(es) on the label span.
 * @return string
 */
function leisured_button_label( $label, $class = '' ) {
	$text = esc_html( $label );
	return '<span class="c-button__label' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '"><span class="c-button__text">' . $text . '</span><span aria-hidden="true" class="c-button__text hover-state">' . $text . '</span></span>';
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
	$text = leisured_button_label( $label );
	$svg  = $icon ? leisured_button_icon( $icon ) : '';
	return 'before' === $position ? $svg . $text : $text . $svg;
}
