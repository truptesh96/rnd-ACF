<?php
/**
 * Per-post CSS generation.
 *
 * When a post that uses the `flexible_content` field is saved, this builds ONE
 * stylesheet for it in uploads/css/post-{ID}-{slug}.css containing:
 *   1. assets/css/blocks/{layout}.css for every layout the post uses
 *      (enabled rows only, each layout once, in order of first use), then
 *   2. the per-section setting variables (padding, colours, gaps, …).
 *
 * The post ID in the filename keeps files unique when WPML translations or
 * A/B-test / duplicated copies share a slug. The slug is only for readability.
 *
 * Works for any post type that has `flexible_content` rows. The bulk
 * "Regenerate CSS" tool (inc/css-bulk-generation.php) uses the same generator.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LEISURED_FC_FIELD = 'flexible_content';


/*-------- Paths & names ------------*/

const LEISURED_CSS_FOLDER_OPTION  = 'leisured_post_css_folder';
const LEISURED_CSS_FOLDER_DEFAULT = 'css';

/**
 * Clean a folder setting into a safe path relative to uploads/:
 * lowercase a-z 0-9 _ - segments, no "..", no leading/trailing slashes.
 */
function leisured_sanitize_css_folder( $folder ) {
	$segments = array_filter(
		array_map(
			function ( $s ) {
				return preg_replace( '/[^a-z0-9_-]+/', '', strtolower( $s ) );
			},
			explode( '/', str_replace( '\\', '/', (string) $folder ) )
		),
		function ( $s ) {
			return $s !== '' && trim( $s, '.' ) !== '';
		}
	);

	return $segments ? implode( '/', $segments ) : LEISURED_CSS_FOLDER_DEFAULT;
}

/** Folder for generated files, relative to uploads/. Set in Appearance → Page CSS. */
function leisured_post_css_folder() {
	return leisured_sanitize_css_folder( get_option( LEISURED_CSS_FOLDER_OPTION, LEISURED_CSS_FOLDER_DEFAULT ) );
}

const LEISURED_CSS_MODE_OPTION  = 'leisured_post_css_mode';
const LEISURED_CSS_MODE_DEFAULT = 'combined';

/**
 * How layout CSS reaches the page. Set in Appearance → Page CSS.
 *  - combined: layout CSS + section settings bundled into post-{ID}-{slug}.css (one request).
 *  - separate: each assets/css/blocks/{layout}.css is enqueued on its own, versioned by its
 *              mtime, so edits show without regenerating; post-{ID}-{slug}.css then holds
 *              only the section settings. Handy for debugging and work on a single layout.
 */
function leisured_sanitize_css_mode( $mode ) {
	return in_array( $mode, [ 'combined', 'separate' ], true ) ? $mode : LEISURED_CSS_MODE_DEFAULT;
}

function leisured_post_css_mode() {
	return leisured_sanitize_css_mode( get_option( LEISURED_CSS_MODE_OPTION, LEISURED_CSS_MODE_DEFAULT ) );
}

/**
 * Layouts used by a post's enabled rows, in order of first use, read straight from the
 * stored row list (no ACF loop), so it is cheap enough to run on every page view.
 */
function leisured_post_layouts( $post_id ) {
	$rows = get_post_meta( (int) $post_id, LEISURED_FC_FIELD, true );
	if ( ! is_array( $rows ) ) {
		return [];
	}

	$disabled = leisured_disabled_rows( $post_id );
	$layouts  = [];
	foreach ( array_values( $rows ) as $index => $layout ) {
		$layout = sanitize_key( (string) $layout );
		if ( $layout !== '' && ! in_array( $index, $disabled, true ) ) {
			$layouts[ $layout ] = true;
		}
	}

	return array_keys( $layouts );
}

function leisured_post_css_dir( $folder = null ) {
	return trailingslashit( wp_upload_dir()['basedir'] ) . ( $folder ?? leisured_post_css_folder() ) . '/';
}

function leisured_post_css_url( $folder = null ) {
	return trailingslashit( wp_upload_dir()['baseurl'] ) . ( $folder ?? leisured_post_css_folder() ) . '/';
}

function leisured_blocks_css_dir() {
	return LEISURED_THEME_DIR . '/assets/css/blocks/';
}

/**
 * post-{ID}-{slug}.css, or post-{ID}.css when the slug is empty or non-ASCII
 * (e.g. drafts, or WPML translations with non-Latin slugs).
 */
function leisured_post_css_filename( $post_id ) {
	$post_id = (int) $post_id;
	$slug    = strtolower( rawurldecode( (string) get_post_field( 'post_name', $post_id ) ) );
	$slug    = trim( substr( preg_replace( '/[^a-z0-9-]+/', '', $slug ), 0, 60 ), '-' );

	return $slug !== '' ? "post-{$post_id}-{$slug}.css" : "post-{$post_id}.css";
}

/** Delete every CSS file for a post ID (old slugs included), except $keep. */
function leisured_delete_post_css_files( $post_id, $keep = '' ) {
	$post_id = (int) $post_id;
	$dir     = leisured_post_css_dir();
	$files   = array_merge(
		glob( $dir . "post-{$post_id}.css" ) ?: [],
		glob( $dir . "post-{$post_id}-*.css" ) ?: []
	);

	foreach ( $files as $file ) {
		if ( basename( $file ) !== $keep ) {
			wp_delete_file( $file );
		}
	}
}

/** Signature of the block CSS files — changes whenever one is edited, added or removed. */
function leisured_blocks_css_signature() {
	$parts = [];
	foreach ( glob( leisured_blocks_css_dir() . '*.css' ) ?: [] as $file ) { // includes *.min.css twins
		$parts[] = basename( $file ) . ':' . filemtime( $file ) . ':' . filesize( $file );
	}
	return md5( implode( '|', $parts ) );
}


/*-------- Value helpers ------------*/

/** Strip characters that could break out of a CSS declaration. */
function leisured_css_value( $value ) {
	return trim( str_replace( [ '{', '}', ';', '<', '>' ], '', (string) $value ) );
}

/** #id for a valid CSS identifier, [id="…"] otherwise (spaces, leading digit, …). */
function leisured_css_id_selector( $id ) {
	$id = (string) $id;
	if ( preg_match( '/^[A-Za-z_][A-Za-z0-9_-]*$/', $id ) ) {
		return '#' . $id;
	}
	return '[id="' . str_replace( [ '\\', '"' ], [ '\\\\', '\\"' ], $id ) . '"]';
}

/** Image field may return a URL, an attachment ID or an array. */
function leisured_css_image_url( $image ) {
	if ( is_array( $image ) ) {
		$image = $image['url'] ?? '';
	} elseif ( is_numeric( $image ) ) {
		$image = wp_get_attachment_url( (int) $image );
	}
	return $image ? esc_url_raw( $image ) : '';
}

/** Rewrite relative url() paths so block CSS still resolves after being bundled into uploads/. */
function leisured_rebase_block_css_urls( $css ) {
	$base = trailingslashit( wp_make_link_relative( LEISURED_THEME_URI . '/assets/css/blocks' ) );

	return preg_replace_callback(
		'/url\(\s*([\'"]?)(?!data:|https?:|\/|#)([^\'")]+)\1\s*\)/i',
		function ( $m ) use ( $base ) {
			return 'url(' . $m[1] . $base . $m[2] . $m[1] . ')';
		},
		$css
	);
}

/** 0-based indexes of rows disabled in the flexible content editor (ACF 6.5+). */
function leisured_disabled_rows( $post_id, $field_name = LEISURED_FC_FIELD ) {
	$meta = get_post_meta( $post_id, '_' . $field_name . '_layout_meta', true );
	return ( ! empty( $meta['disabled'] ) && is_array( $meta['disabled'] ) ) ? array_map( 'intval', $meta['disabled'] ) : [];
}

/** Kept for backwards compatibility. */
function is_current_acf_row_disabled( $post_id, $field_name ) {
	return in_array( get_row_index() - 1, leisured_disabled_rows( $post_id, $field_name ), true );
}


/*-------- Generator ------------*/

/**
 * Build and write the CSS file for one post.
 *
 * @return string|false Filename written (or already up to date), false when the
 *                      post has nothing to style (any old file is removed).
 */
function generate_post_css_file( $post_id ) {
	$post_id = (int) $post_id;
	$post    = get_post( $post_id );

	if ( ! $post || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return false;
	}

	if ( in_array( $post->post_status, [ 'auto-draft', 'trash', 'inherit' ], true ) || ! function_exists( 'have_rows' ) ) {
		return false;
	}

	if ( ! metadata_exists( 'post', $post_id, LEISURED_FC_FIELD ) ) {
		leisured_delete_post_css_files( $post_id );
		return false;
	}

	$disabled = leisured_disabled_rows( $post_id );
	$layouts  = [];
	$sections = [];

	$has_value = function ( $v ) {
		return $v !== '' && $v !== null && $v !== false;
	};

	if ( have_rows( LEISURED_FC_FIELD, $post_id ) ) {
		while ( have_rows( LEISURED_FC_FIELD, $post_id ) ) {
			the_row();

			// get_row_index() is 1-based; ACF's disabled list is 0-based.
			if ( in_array( get_row_index() - 1, $disabled, true ) ) {
				continue;
			}

			$layout = sanitize_key( (string) get_row_layout() );
			if ( $layout !== '' ) {
				$layouts[ $layout ] = true;
			}

			// Same fallback as template-parts/common/common-section_settings.php.
			$selector = leisured_css_id_selector( get_sub_field( 'sec_id' ) ?: 'sec_' . get_row_index() );

			$rules = [
				'base'   => [],
				'768px'  => [],
				'1280px' => [],
				'1440px' => [],
			];

			if ( $has_value( $v = get_sub_field( 'section_bg_gradient' ) ) ) {
				$rules['base'][] = '--bg-gradient:' . leisured_css_value( $v ) . ';';
			}
			if ( $v = leisured_css_image_url( get_sub_field( 'section_bg_image' ) ) ) {
				$rules['base'][] = "--bg-image:url('" . str_replace( "'", '%27', $v ) . "');";
			}
			if ( $has_value( $v = get_sub_field( 'section_bg_position' ) ) ) {
				$rules['base'][] = '--bg-position:' . leisured_css_value( $v ) . ';';
			}
			if ( get_sub_field( 'section_bg_fixed' ) ) {
				$rules['base'][] = '--bg-fixed:fixed;';
			}
			// Columns Grid gap/columns are set inline by template-parts/flex-blocks/columns_grid.php.
			if ( $has_value( $v = get_sub_field( 'sec_bg_color' ) ) ) {
				$rules['base'][] = '--bg-color:' . leisured_css_value( $v ) . ';';
			}
			if ( $has_value( $v = get_sub_field( 'wrapper_width' ) ) ) {
				$rules['base'][] = '--wrapperx:' . leisured_css_value( $v ) . ';';
			}
			if ( $has_value( $v = get_sub_field( 'section_text_color' ) ) ) {
				$rules['base'][] = '--color:' . leisured_css_value( $v ) . ';';
			}
			if ( $has_value( $v = get_sub_field( 'mobile_background' ) ) ) {
				$rules['base'][] = 'background:' . leisured_css_value( $v ) . ';';
			}

			$spacing = [
				'base'   => [ 'sec_top_mobile', 'sec_btm_mobile' ],
				'768px'  => [ 'sec_top_tablet', 'sec_btm_tablet' ],
				'1440px' => [ 'sec_top_desktop', 'sec_btm_desktop' ],
			];
			foreach ( $spacing as $bp => $fields ) {
				if ( $has_value( $v = get_sub_field( $fields[0] ) ) ) {
					$rules[ $bp ][] = '--pt:' . (float) $v . 'px;';
				}
				if ( $has_value( $v = get_sub_field( $fields[1] ) ) ) {
					$rules[ $bp ][] = '--pb:' . (float) $v . 'px;';
				}
			}

			// Merge with an earlier row that used the same ID (last value wins, as before).
			foreach ( $rules as $bp => $decls ) {
				$sections[ $selector ][ $bp ] = array_merge( $sections[ $selector ][ $bp ] ?? [], $decls );
			}
		}
	}

	/* 1. Layout CSS — combined mode only; separate mode enqueues the block files directly. */
	$css  = '';
	$mode = leisured_post_css_mode();
	foreach ( $mode === 'combined' ? array_keys( $layouts ) : [] as $layout ) {
		$file = LEISURED_THEME_DIR . leisured_asset_rel( '/assets/css/blocks/' . $layout . '.css' );
		if ( is_readable( $file ) ) {
			$block = trim( (string) file_get_contents( $file ) );
			if ( $block !== '' ) {
				$css .= leisured_rebase_block_css_urls( $block ) . "\n\n";
			}
		}
	}

	/* 2. Section settings */
	$section_css = '';
	foreach ( $sections as $selector => $rules ) {
		if ( ! empty( $rules['base'] ) ) {
			$section_css .= "{$selector}{" . implode( '', $rules['base'] ) . "}\n";
		}
		foreach ( [ '768px', '1280px', '1440px' ] as $bp ) {
			if ( ! empty( $rules[ $bp ] ) ) {
				$section_css .= "@media (min-width:{$bp}){{$selector}{" . implode( '', $rules[ $bp ] ) . "}}\n";
			}
		}
	}
	if ( $section_css !== '' ) {
		$css .= "/* Section settings */\n" . $section_css;
	}

	if ( trim( $css ) === '' ) {
		leisured_delete_post_css_files( $post_id );
		return false;
	}

	$css = '/* Generated for post ' . $post_id . ' (' . $mode . ' mode). Layouts: ' . implode( ', ', array_keys( $layouts ) ) . " */\n\n" . $css;

	$dir      = leisured_post_css_dir();
	$filename = leisured_post_css_filename( $post_id );
	$path     = $dir . $filename;

	if ( ! file_exists( $dir ) ) {
		wp_mkdir_p( $dir );
	}

	// Skip the write when nothing changed so the file's mtime (cache-busting version) stays stable.
	if ( ! is_readable( $path ) || file_get_contents( $path ) !== $css ) {
		if ( file_put_contents( $path, $css ) === false ) {
			return false;
		}
	} else {
		touch( $path ); // Up to date, but mark it newer than its layout files.
	}

	// Removes files left behind by a previous slug.
	leisured_delete_post_css_files( $post_id, $filename );

	return $filename;
}


/*-------- Triggers ------------*/

/**
 * Queue a post and build its CSS once, at the end of the request, after every
 * ACF field and meta write has finished.
 */
function leisured_queue_post_css( $post_id ) {
	if ( ! is_numeric( $post_id ) || (int) $post_id <= 0 ) {
		return; // 'options', 'term_12', 'user_3', …
	}

	if ( empty( $GLOBALS['leisured_css_queue'] ) ) {
		$GLOBALS['leisured_css_queue'] = [];
		add_action( 'shutdown', 'leisured_run_post_css_queue' );
	}
	$GLOBALS['leisured_css_queue'][ (int) $post_id ] = true;
}

function leisured_run_post_css_queue() {
	$queue                         = array_keys( $GLOBALS['leisured_css_queue'] ?? [] );
	$GLOBALS['leisured_css_queue'] = [];

	foreach ( $queue as $post_id ) {
		generate_post_css_file( $post_id );
	}
}

// Normal saves (classic, block editor, quick edit, REST).
add_action( 'wp_after_insert_post', 'leisured_queue_post_css' );

// ACF saves, after ACF has written its values.
add_action( 'acf/save_post', 'leisured_queue_post_css', 20 );

// Rows copied by WPML, Duplicate Page, A/B-testing tools or imports, which write meta directly.
function leisured_queue_post_css_on_meta( $meta_id, $object_id, $meta_key ) {
	if ( $meta_key === LEISURED_FC_FIELD || $meta_key === '_' . LEISURED_FC_FIELD . '_layout_meta' ) {
		leisured_queue_post_css( $object_id );
	}
}
add_action( 'added_post_meta', 'leisured_queue_post_css_on_meta', 10, 3 );
add_action( 'updated_post_meta', 'leisured_queue_post_css_on_meta', 10, 3 );
add_action( 'deleted_post_meta', 'leisured_queue_post_css_on_meta', 10, 3 );

// Remove the file when a post is trashed or deleted (restoring a post regenerates it).
function delete_post_css_file( $post_id ) {
	leisured_delete_post_css_files( $post_id );
}
add_action( 'wp_trash_post', 'delete_post_css_file' );
add_action( 'before_delete_post', 'delete_post_css_file' );


/*-------- Front end ------------*/

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular() ) {
		return;
	}

	/**
	 * Lets A/B-testing tools that serve a variant at the original URL point to the variant's CSS.
	 */
	$post_id = (int) apply_filters( 'leisured_post_css_id', get_queried_object_id() );
	if ( $post_id <= 0 ) {
		return;
	}

	if ( ! metadata_exists( 'post', $post_id, LEISURED_FC_FIELD ) ) {
		return;
	}

	$deps = [ 'leisured-style' ];

	// Separate mode: one stylesheet per used layout, straight from the theme.
	if ( leisured_post_css_mode() === 'separate' ) {
		foreach ( leisured_post_layouts( $post_id ) as $layout ) {
			$rel  = leisured_asset_rel( '/assets/css/blocks/' . $layout . '.css' );
			$file = LEISURED_THEME_DIR . $rel;
			if ( is_readable( $file ) && filesize( $file ) > 0 ) {
				$handle = 'leisured-block-' . $layout;
				wp_enqueue_style( $handle, LEISURED_THEME_URI . $rel, [ 'leisured-style' ], (string) filemtime( $file ) );
				$deps[] = $handle;
			}
		}
	}

	$filename = leisured_post_css_filename( $post_id );
	$path     = leisured_post_css_dir() . $filename;

	// Combined mode: rebuild when a layout file it bundles (the .min twin, once gulp built one) is newer.
	$stale = false;
	if ( file_exists( $path ) && leisured_post_css_mode() === 'combined' ) {
		$built = filemtime( $path );
		foreach ( leisured_post_layouts( $post_id ) as $layout ) {
			$block = LEISURED_THEME_DIR . leisured_asset_rel( '/assets/css/blocks/' . $layout . '.css' );
			if ( is_readable( $block ) && filemtime( $block ) > $built ) {
				$stale = true;
				break;
			}
		}
	}

	// First view of a post that was never generated (e.g. after a migration), or a stale bundle: build it now.
	if ( $stale || ! file_exists( $path ) ) {
		$filename = generate_post_css_file( $post_id );
		$path     = $filename ? leisured_post_css_dir() . $filename : '';
	}

	if ( ! $path || ! is_readable( $path ) ) {
		return;
	}

	// Loads after the layout files so section settings win.
	wp_enqueue_style( 'leisured-post-css', leisured_post_css_url() . $filename, $deps, (string) filemtime( $path ) );
}, 20 );
