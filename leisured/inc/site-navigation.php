<?php
/**
 * Site navigation — everything for the header menus in one place.
 *
 *  - Customizer → Site Navigation:
 *      · Enable desktop menu   (leisured_desktop_menu)  off = hamburger + popup on every screen size.
 *      · Menu levels           (leisured_menu_levels)   2 / 3 / 4 — applies to desktop AND mobile.
 *  - Menu source: theme location "Primary Menu", falling back to a menu with the slug "site-menu".
 *  - Assets: assets/css/site-navigation.css + assets/js/site-navigation.js (all nav styles/behaviour).
 *  - Desktop breakpoint: 1280px — change it in site-navigation.css AND site-navigation.js (DESKTOP_MQ).
 *
 * Markup comes from render_accessible_menu() (inc/custom_menu.php) in "toggles" mode:
 * every parent link is followed by a <button aria-expanded aria-controls> that opens its submenu.
 *
 * @package leisured
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LEISURED_NAV_MAX_LEVELS = 4; // Highest choice offered in the Customizer (renderer supports 5).

/*-------- Settings ------------*/

function leisured_desktop_menu_enabled() {
	return (bool) get_theme_mod( 'leisured_desktop_menu', false );
}

/** Menu levels rendered in both menus (2–4, default 3). */
function leisured_menu_levels() {
	$levels = (int) get_theme_mod( 'leisured_menu_levels', 3 );
	return max( 2, min( LEISURED_NAV_MAX_LEVELS, $levels ) );
}

add_action(
	'customize_register',
	function ( WP_Customize_Manager $wp_customize ) {
		$wp_customize->add_section(
			'leisured_navigation',
			array(
				'title'       => __( 'Site Navigation', 'leisured' ),
				'description' => __( 'Menu items are managed in Appearance → Menus (location: Primary Menu).', 'leisured' ),
				'priority'    => 30,
			)
		);

		$wp_customize->add_setting(
			'leisured_desktop_menu',
			array(
				'default'           => false,
				'sanitize_callback' => 'leisured_sanitize_checkbox',
			)
		);
		$wp_customize->add_control(
			'leisured_desktop_menu',
			array(
				'label'       => __( 'Enable desktop menu', 'leisured' ),
				'description' => __( 'Shows the menu in the header with dropdowns on screens 1280px and wider. Smaller screens keep the hamburger popup.', 'leisured' ),
				'section'     => 'leisured_navigation',
				'type'        => 'checkbox',
			)
		);

		$wp_customize->add_setting(
			'leisured_menu_levels',
			array(
				'default'           => 3,
				'sanitize_callback' => function ( $value ) {
					return max( 2, min( LEISURED_NAV_MAX_LEVELS, absint( $value ) ) );
				},
			)
		);
		$wp_customize->add_control(
			'leisured_menu_levels',
			array(
				'label'       => __( 'Menu levels', 'leisured' ),
				'description' => __( 'How many levels of the menu are shown (desktop dropdowns and mobile popup).', 'leisured' ),
				'section'     => 'leisured_navigation',
				'type'        => 'select',
				'choices'     => array(
					2 => __( '2 levels', 'leisured' ),
					3 => __( '3 levels', 'leisured' ),
					4 => __( '4 levels', 'leisured' ),
				),
			)
		);
	}
);

/*-------- Menu ------------*/

/** Menu items: "primary" theme location first, then the menu with slug "site-menu". */
function leisured_site_menu_items() {
	$identifiers = apply_filters( 'leisured_site_menu_identifiers', array( 'primary', 'site-menu' ) );
	foreach ( $identifiers as $identifier ) {
		$items = get_menu_items_by_identifier( $identifier );
		if ( $items ) {
			return $items;
		}
	}
	return array();
}

/**
 * Print a menu tree.
 *
 * @param string $prefix BEM-style block name: 'c-nav' (mobile popup) or 'c-dnav' (desktop).
 */
function leisured_render_site_menu( $prefix ) {
	$items = leisured_site_menu_items();
	if ( ! $items ) {
		return;
	}
	render_accessible_menu(
		build_menu_tree( $items ),
		0,
		$prefix,
		array(
			'max_levels' => leisured_menu_levels(),
			'toggles'    => true,
		)
	);
}

/** Desktop menu for header.php (prints nothing when the option is off or there is no menu). */
function leisured_desktop_menu() {
	if ( ! leisured_desktop_menu_enabled() || ! leisured_site_menu_items() ) {
		return;
	}
	echo '<nav class="c-dnav" id="desktop-menu" aria-label="' . esc_attr__( 'Main', 'leisured' ) . '">';
	leisured_render_site_menu( 'c-dnav' );
	echo '</nav>';
}

/*-------- Body class + assets ------------*/

add_filter(
	'body_class',
	function ( $classes ) {
		if ( leisured_desktop_menu_enabled() ) {
			$classes[] = 'has-desktop-menu';
		}
		return $classes;
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$css = leisured_asset_rel( '/assets/css/site-navigation.css' );
		$js  = leisured_asset_rel( '/assets/js/site-navigation.js' );

		wp_enqueue_style( 'leisured-site-navigation', LEISURED_THEME_URI . $css, array( 'leisured-style' ), (string) filemtime( LEISURED_THEME_DIR . $css ) );
		wp_enqueue_script( 'leisured-site-navigation', LEISURED_THEME_URI . $js, array( 'leisured-libs' ), (string) filemtime( LEISURED_THEME_DIR . $js ), true );
	},
	15
);
