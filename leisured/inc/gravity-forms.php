<?php
/**
 * Gravity Forms — render every form button as <button class="c-button">
 * with <span class="c-button__label"> + SVG icon, so GF buttons share the
 * exact markup (and CSS abilities) of every other theme button.
 *
 * Icons can be changed/removed per button type:
 * add_filter( 'leisured_gform_button_icon', fn( $icon, $type, $form ) => '', 10, 3 );
 *
 * @package leisured
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Convert a GF <input> button to <button> with label span + icon.
 *
 * @param string $html Original button HTML.
 * @param array  $form GF form.
 * @param string $type submit|next|previous|save.
 * @return string
 */
function leisured_gform_button( $html, $form, $type ) {
	if ( ! class_exists( 'DOMDocument' ) || '' === trim( (string) $html ) ) {
		return $html;
	}

	$dom = new DOMDocument();
	libxml_use_internal_errors( true );
	$dom->loadHTML( '<?xml encoding="utf-8" ?><div id="leisured-gf">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();

	$xpath = new DOMXPath( $dom );
	$el    = $xpath->query( '//input[@type="submit" or @type="button"] | //button' )->item( 0 );
	if ( ! $el ) {
		return $html; // e.g. image buttons — leave untouched.
	}

	$default_icons = array(
		'submit'   => 'arrow-right',
		'next'     => 'arrow-right',
		'previous' => 'arrow-left',
		'save'     => '',
	);
	$icon = apply_filters( 'leisured_gform_button_icon', isset( $default_icons[ $type ] ) ? $default_icons[ $type ] : '', $type, $form );

	// Label: input value, or existing button text.
	$label = 'input' === $el->nodeName ? $el->getAttribute( 'value' ) : trim( $el->textContent );

	$button = $dom->createElement( 'button' );
	foreach ( iterator_to_array( $el->attributes ) as $attr ) {
		if ( 'value' === $attr->name && 'input' === $el->nodeName ) {
			continue;
		}
		$button->setAttribute( $attr->name, $attr->value );
	}
	$button->setAttribute( 'type', $el->getAttribute( 'type' ) ? $el->getAttribute( 'type' ) : 'submit' );

	$classes = array_filter( explode( ' ', $button->getAttribute( 'class' ) ) );
	$classes = array_merge( $classes, array( 'c-button', 'c-button--gform', 'c-button--gform-' . $type ) );
	$button->setAttribute( 'class', implode( ' ', array_unique( $classes ) ) );

	// Inner markup: label span (+ icon).
	$inner = leisured_button_inner( $label, $icon, 'previous' === $type ? 'before' : 'after' );
	$frag  = $dom->createDocumentFragment();
	$frag->appendXML( $inner );
	$button->appendChild( $frag );

	$el->parentNode->replaceChild( $button, $el );

	$wrap = $dom->getElementById( 'leisured-gf' );
	$out  = '';
	foreach ( $wrap->childNodes as $child ) {
		$out .= $dom->saveHTML( $child );
	}
	return $out;
}

add_filter(
	'gform_submit_button',
	function ( $html, $form ) {
		return leisured_gform_button( $html, $form, 'submit' );
	},
	10,
	2
);
add_filter(
	'gform_next_button',
	function ( $html, $form ) {
		return leisured_gform_button( $html, $form, 'next' );
	},
	10,
	2
);
add_filter(
	'gform_previous_button',
	function ( $html, $form ) {
		return leisured_gform_button( $html, $form, 'previous' );
	},
	10,
	2
);
add_filter(
	'gform_savecontinue_link',
	function ( $html, $form ) {
		return leisured_gform_button( $html, $form, 'save' );
	},
	10,
	2
);
