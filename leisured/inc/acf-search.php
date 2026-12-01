<?php
/**
 * ACF fields in search results.
 *
 * WordPress search only looks at the title, excerpt and content. Pages built with
 * Flexible Content keep their text in post meta, so they never matched. This adds
 * ACF content fields to the front-end search.
 *
 * How: every "post_content LIKE '%term%'" clause that WordPress builds gets
 * "OR EXISTS (a searchable ACF value LIKE '%term%')". Multi-word searches still need
 * every word to match somewhere, exclusions ("-word") are left alone, and EXISTS means
 * no JOIN, no duplicate rows and no DISTINCT.
 *
 * Which values count: a meta row is searched only when ACF's reference row next to it
 * ("_{meta_key}" = "field_…") points at a content field — text, textarea or wysiwyg —
 * whose name is not a setting (IDs, classes, gaps, gradients, code…). Works for fields
 * inside Flexible Content, repeaters and clones, because ACF stores the sub field key.
 *
 * Filters:
 *  - leisured_acf_search_enabled        (bool, WP_Query) Turn it off/on for a query.
 *  - leisured_acf_search_field_types    (string[])       Field types to search.
 *  - leisured_acf_search_exclude_fields (string[])       Field names never searched.
 *
 * @package leisured
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether this query should search ACF values: the front-end main search query.
 */
function leisured_acf_search_applies( $query ) {
	$applies = ! is_admin()
		&& $query instanceof WP_Query
		&& $query->is_main_query()
		&& $query->is_search()
		&& '' !== (string) $query->get( 's' );

	return (bool) apply_filters( 'leisured_acf_search_enabled', $applies, $query );
}

/**
 * Keys of the ACF fields whose values are searched (once per request).
 *
 * @return string[] Field keys, e.g. [ 'field_6a57606f5adc5', … ].
 */
function leisured_acf_search_field_keys() {
	static $keys = null;
	if ( null !== $keys ) {
		return $keys;
	}

	global $wpdb;

	$types   = (array) apply_filters( 'leisured_acf_search_field_types', array( 'text', 'textarea', 'wysiwyg' ) );
	$exclude = (array) apply_filters(
		'leisured_acf_search_exclude_fields',
		array(
			// Section / layout settings stored in text fields.
			'sec_id', 'sec_classes', 'column_card_class', 'column_widths', 'columns_gap', 'rows_gap',
			'min_column_width', 'min_height', 'wrapper_width', 'section_bg_gradient', 'section_bg_position',
			'media_overlay_gradient',
			// Code, not readable text.
			'icon_code', 'site_logo',
		)
	);

	$rows = $wpdb->get_results(
		"SELECT post_name, post_excerpt, post_content FROM {$wpdb->posts} WHERE post_type = 'acf-field' AND post_status = 'publish'"
	);

	$keys = array();
	foreach ( $rows as $row ) {
		$settings = maybe_unserialize( $row->post_content );
		$type     = is_array( $settings ) && isset( $settings['type'] ) ? $settings['type'] : '';
		if ( in_array( $type, $types, true ) && ! in_array( $row->post_excerpt, $exclude, true ) ) {
			$keys[] = $row->post_name;
		}
	}

	return $keys;
}

/**
 * Add the ACF condition next to every post_content LIKE clause.
 *
 * @param string   $search Search SQL from WP_Query (starts with " AND ").
 * @param WP_Query $query  The query.
 * @return string
 */
function leisured_acf_search_clause( $search, $query ) {
	if ( '' === $search || ! leisured_acf_search_applies( $query ) ) {
		return $search;
	}

	$keys = leisured_acf_search_field_keys();
	if ( ! $keys ) {
		return $search;
	}

	global $wpdb;

	$posts    = $wpdb->posts;
	$key_list = "'" . implode( "','", array_map( 'esc_sql', $keys ) ) . "'";
	$pattern  = '/\(\s*' . preg_quote( $posts, '/' ) . '\.post_content\s+LIKE\s+(\'(?:[^\'\\\\]|\\\\.)*\')\s*\)/';

	return preg_replace_callback(
		$pattern,
		function ( $match ) use ( $wpdb, $posts, $key_list ) {
			// $match[1] is WordPress's own escaped, quoted LIKE string — reused as is.
			return '(' . $match[0] . " OR EXISTS (
				SELECT 1 FROM {$wpdb->postmeta} acf_value
				INNER JOIN {$wpdb->postmeta} acf_ref
					ON acf_ref.post_id = acf_value.post_id
					AND acf_ref.meta_key = CONCAT('_', acf_value.meta_key)
				WHERE acf_value.post_id = {$posts}.ID
				AND acf_value.meta_value LIKE {$match[1]}
				AND acf_ref.meta_value IN ({$key_list})
			))";
		},
		$search
	);
}
add_filter( 'posts_search', 'leisured_acf_search_clause', 10, 2 );

/*-------- Result snippet ------------*/

/**
 * Plain text of a searchable source: no tags, shortcodes or entities, single spaces.
 */
function leisured_search_plain_text( $text ) {
	$text = wp_strip_all_tags( strip_shortcodes( (string) $text ), true );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, get_bloginfo( 'charset' ) );
	return trim( preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * Text around the first match of the search words, with every word wrapped in <mark>.
 * Looks in the content and excerpt first, then the searchable ACF fields (page order).
 *
 * @param int|null $post_id Post ID (default: current post).
 * @param int      $length  Approximate snippet length in characters.
 * @return string Escaped HTML, or '' when no search words are found.
 */
function leisured_search_snippet( $post_id = null, $length = 220 ) {
	global $wpdb, $wp_query;

	$post_id = $post_id ? (int) $post_id : get_the_ID();
	$terms   = array_filter( array_map( 'trim', (array) $wp_query->get( 'search_terms' ) ) );
	$terms   = array_values( array_filter( $terms, function ( $t ) { return '' !== $t && '-' !== $t[0]; } ) );
	if ( ! $post_id || ! $terms ) {
		return '';
	}

	$sources = array( get_post_field( 'post_content', $post_id ), get_post_field( 'post_excerpt', $post_id ) );

	$keys = leisured_acf_search_field_keys();
	if ( $keys ) {
		$key_list = "'" . implode( "','", array_map( 'esc_sql', $keys ) ) . "'";
		$values   = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT v.meta_value FROM {$wpdb->postmeta} v
				INNER JOIN {$wpdb->postmeta} r ON r.post_id = v.post_id AND r.meta_key = CONCAT('_', v.meta_key)
				WHERE v.post_id = %d AND r.meta_value IN ({$key_list}) AND v.meta_value <> ''
				ORDER BY v.meta_id",
				$post_id
			)
		);
		$sources = array_merge( $sources, $values );
	}

	// Pick the source containing the most search words (first one wins a tie).
	$best = null;
	foreach ( $sources as $source ) {
		$text = leisured_search_plain_text( $source );
		if ( '' === $text ) {
			continue;
		}

		// How many words it contains, and where the first one is.
		$found = 0;
		$pos   = false;
		foreach ( $terms as $term ) {
			$p = mb_stripos( $text, $term );
			if ( false !== $p ) {
				$found++;
				$pos = ( false === $pos || $p < $pos ) ? $p : $pos;
			}
		}
		if ( $found && ( ! $best || $found > $best['found'] ) ) {
			$best = array( 'text' => $text, 'pos' => $pos, 'found' => $found );
			if ( $found === count( $terms ) ) {
				break;
			}
		}
	}

	if ( $best ) {
		$text = $best['text'];
		$pos  = $best['pos'];

		// Window around the match, cut at word boundaries.
		$total = mb_strlen( $text );
		$start = max( 0, $pos - (int) ( $length * 0.3 ) );
		$end   = min( $total, $start + $length );
		if ( $start > 0 && false !== ( $space = mb_strpos( $text, ' ', $start ) ) && $space < $pos ) {
			$start = $space + 1;
		}
		if ( $end < $total && false !== ( $space = mb_strrpos( mb_substr( $text, 0, $end ), ' ' ) ) && $space > $pos ) {
			$end = $space;
		}

		$snippet = esc_html( mb_substr( $text, $start, $end - $start ) );
		$words   = array_map( function ( $t ) { return preg_quote( esc_html( $t ), '/' ); }, $terms );
		$snippet = preg_replace( '/(' . implode( '|', $words ) . ')/iu', '<mark class="c-search-mark">$1</mark>', $snippet );

		return ( $start > 0 ? '… ' : '' ) . $snippet . ( $end < $total ? ' …' : '' );
	}

	return '';
}
