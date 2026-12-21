<?php
/**
 * Default template helpers — blog listing, single post, search, 404 and default pages.
 *
 * Everything here is site-agnostic: colours, fonts and widths come from the global
 * theme tokens (Customizer --clr-*, --color, --fs-head, --wrapperx), so the same
 * templates drop into any leisured-based site without edits.
 *
 * @package leisured
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Does a post have Flexible Content rows? Used by page.php to choose
 * the flexible builder vs the default (editor content) layout.
 *
 * @param int|null $post_id Post ID.
 * @return bool
 */
function leisured_has_flexible_content( $post_id = null ) {
	if ( ! function_exists( 'have_rows' ) ) {
		return false;
	}
	$post_id = $post_id ? $post_id : get_the_ID();
	$rows    = get_field( 'flexible_content', $post_id );
	return ! empty( $rows );
}

/**
 * Is the current view rendered by one of the default templates?
 *
 * @return bool
 */
function leisured_is_default_template_view() {
	// Locked content on any template (incl. flexible pages) uses the protected screen styles.
	if ( is_singular() && post_password_required( get_queried_object_id() ) ) {
		return true;
	}
	if ( is_home() || is_archive() || is_search() || is_404() || is_singular( 'post' ) ) {
		return true;
	}
	if ( is_page() && ! is_page_template() && ! leisured_has_flexible_content( get_queried_object_id() ) ) {
		return true;
	}
	return false;
}

/**
 * Enqueue the default-template stylesheet only where it is used.
 */
function leisured_enqueue_template_styles() {
	if ( ! leisured_is_default_template_view() ) {
		return;
	}
	$rel  = leisured_asset_rel( '/assets/css/templates.css' );
	$path = LEISURED_THEME_DIR . $rel;
	if ( file_exists( $path ) ) {
		wp_enqueue_style( 'leisured-templates', LEISURED_THEME_URI . $rel, array( 'leisured-style' ), (string) filemtime( $path ) );
	}
}
add_action( 'wp_enqueue_scripts', 'leisured_enqueue_template_styles', 20 );

/**
 * Body class hook for the default templates (scoping hook for per-site overrides).
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function leisured_template_body_class( $classes ) {
	if ( leisured_is_default_template_view() ) {
		$classes[] = 'has-default-template';
	}
	return $classes;
}
add_filter( 'body_class', 'leisured_template_body_class' );

/**
 * Site logo as an <img> (or text) for use as an image fallback.
 *
 * Order: Customizer custom logo → Site Options `site_logo` (SVG markup, image array or ID)
 * → site name. Inline SVG is converted to a data-URI <img> so repeating it across many
 * cards never duplicates SVG element IDs.
 *
 * @param string $class CSS class for the <img>.
 * @return string HTML.
 */
function leisured_get_logo_fallback( $class = 'c-logo-fallback__img' ) {
	$alt = get_bloginfo( 'name' );

	$custom_logo_id = get_theme_mod( 'custom_logo' );
	if ( $custom_logo_id ) {
		return wp_get_attachment_image( $custom_logo_id, 'medium', false, array( 'class' => $class, 'alt' => $alt, 'loading' => 'lazy' ) );
	}

	$logo = function_exists( 'get_field' ) ? get_field( 'site_logo', 'option' ) : '';

	if ( is_array( $logo ) && ! empty( $logo['ID'] ) ) {
		return wp_get_attachment_image( $logo['ID'], 'medium', false, array( 'class' => $class, 'alt' => $alt, 'loading' => 'lazy' ) );
	}
	if ( is_numeric( $logo ) && $logo ) {
		return wp_get_attachment_image( (int) $logo, 'medium', false, array( 'class' => $class, 'alt' => $alt, 'loading' => 'lazy' ) );
	}
	if ( is_string( $logo ) && false !== stripos( $logo, '<svg' ) ) {
		$svg = trim( substr( $logo, stripos( $logo, '<svg' ) ) );
		return sprintf(
			'<img class="%1$s" src="data:image/svg+xml;base64,%2$s" alt="%3$s" loading="lazy" decoding="async">',
			esc_attr( $class ),
			base64_encode( $svg ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			esc_attr( $alt )
		);
	}
	if ( is_string( $logo ) && filter_var( $logo, FILTER_VALIDATE_URL ) ) {
		return sprintf( '<img class="%1$s" src="%2$s" alt="%3$s" loading="lazy">', esc_attr( $class ), esc_url( $logo ), esc_attr( $alt ) );
	}

	return '<span class="c-logo-fallback__text">' . esc_html( $alt ) . '</span>';
}

/**
 * Estimated reading time in minutes.
 *
 * @param int|null $post_id Post ID.
 * @return int
 */
function leisured_reading_time( $post_id = null ) {
	$content = get_post_field( 'post_content', $post_id ? $post_id : get_the_ID() );
	$words   = str_word_count( wp_strip_all_tags( strip_shortcodes( $content ) ) );
	return max( 1, (int) ceil( $words / 220 ) );
}

/**
 * Is this the default "Uncategorized" category? Never shown in category listings.
 *
 * @param WP_Term|int $term Term or term ID.
 * @return bool
 */
function leisured_is_uncategorized( $term ) {
	$term = get_term( $term, 'category' );
	if ( ! $term || is_wp_error( $term ) ) {
		return false;
	}
	return 'uncategorized' === $term->slug || (int) get_option( 'default_category' ) === (int) $term->term_id;
}

/**
 * Primary category (Yoast/RankMath primary if present, else first), never Uncategorized.
 *
 * @param int|null $post_id Post ID.
 * @return WP_Term|null
 */
function leisured_primary_category( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$primary = get_post_meta( $post_id, '_yoast_wpseo_primary_category', true );
	if ( ! $primary ) {
		$primary = get_post_meta( $post_id, 'rank_math_primary_category', true );
	}
	if ( $primary ) {
		$term = get_term( (int) $primary, 'category' );
		if ( $term && ! is_wp_error( $term ) && ! leisured_is_uncategorized( $term ) ) {
			return $term;
		}
	}
	foreach ( get_the_category( $post_id ) as $cat ) {
		if ( ! leisured_is_uncategorized( $cat ) ) {
			return $cat;
		}
	}
	return null;
}

/**
 * Blog index URL (Posts page, or home when the front page shows posts).
 *
 * @return string
 */
function leisured_blog_url() {
	$page_for_posts = (int) get_option( 'page_for_posts' );
	return $page_for_posts ? get_permalink( $page_for_posts ) : home_url( '/' );
}

/**
 * Numbered pagination with the theme's markup.
 *
 * @param WP_Query|null $query Optional custom query.
 */
function leisured_pagination( $query = null ) {
	global $wp_query;
	$query = $query ? $query : $wp_query;
	if ( $query->max_num_pages < 2 ) {
		return;
	}
	$links = paginate_links(
		array(
			'total'     => $query->max_num_pages,
			'current'   => max( 1, get_query_var( 'paged' ) ),
			'type'      => 'array',
			'mid_size'  => 1,
			'prev_text' => '<span class="u-sr-text">' . esc_html__( 'Previous page', 'leisured' ) . '</span><span aria-hidden="true">&larr;</span>',
			'next_text' => '<span class="u-sr-text">' . esc_html__( 'Next page', 'leisured' ) . '</span><span aria-hidden="true">&rarr;</span>',
		)
	);
	if ( ! $links ) {
		return;
	}
	echo '<nav class="c-pagination" aria-label="' . esc_attr__( 'Posts pagination', 'leisured' ) . '"><ul class="c-pagination__list">';
	foreach ( $links as $link ) {
		echo '<li class="c-pagination__item">' . wp_kses_post( str_replace( 'page-numbers', 'c-pagination__link page-numbers', $link ) ) . '</li>';
	}
	echo '</ul></nav>';
}

/**
 * Excerpt length / more string for cards.
 */
add_filter(
	'excerpt_length',
	function () {
		return 24;
	},
	20
);
add_filter(
	'excerpt_more',
	function () {
		return '&hellip;';
	},
	20
);

/**
 * Archive titles without the "Category:" / "Tag:" prefix — the hero eyebrow carries it.
 */
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );

/**
 * Route every password form through template-parts/form-password.php.
 *
 * @param string  $output Default form HTML.
 * @param WP_Post $post   Post (WP 5.8+).
 * @return string
 */
function leisured_password_form( $output, $post = null ) {
	ob_start();
	get_template_part( 'template-parts/form', 'password', array( 'post_id' => $post ? $post->ID : get_the_ID() ) );
	return ob_get_clean();
}
add_filter( 'the_password_form', 'leisured_password_form', 10, 2 );

/**
 * Drop the "Protected:" prefix from titles — the protected screen labels it instead.
 */
add_filter(
	'protected_title_format',
	function () {
		return '%s';
	}
);
