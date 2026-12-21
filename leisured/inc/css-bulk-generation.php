<?php
/**
 * Bulk CSS regeneration + the Appearance → Page CSS settings screen.
 *
 * - Admin bar "Regenerate CSS" button and a button on the settings screen.
 * - Regenerates every post of every type that has `flexible_content` rows
 *   (published, draft, pending, private, scheduled — all WPML languages).
 * - Deletes generated files whose post no longer has rows or no longer exists.
 * - Warns when assets/css/blocks/*.css changed since the last regeneration.
 * - Lets admins change the output folder (relative to uploads/).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const LEISURED_CSS_SIG_OPTION   = 'leisured_blocks_css_signature';
const LEISURED_CSS_SETTINGS_URL = 'themes.php?page=leisured-page-css';


/*-------- Bulk generation ------------*/

/** IDs of every post (any type, any language) that has flexible content rows. */
function leisured_flexible_post_ids() {
	$types = array_diff( get_post_types(), [ 'attachment', 'revision', 'nav_menu_item', 'acf-field-group', 'acf-field' ] );

	return get_posts( [
		'post_type'        => array_values( $types ),
		'post_status'      => [ 'publish', 'draft', 'pending', 'private', 'future' ],
		'posts_per_page'   => -1,
		'fields'           => 'ids',
		'suppress_filters' => true, // all WPML languages
		'no_found_rows'    => true,
		'meta_query'       => [
			[
				'key'     => LEISURED_FC_FIELD,
				'compare' => 'EXISTS',
			],
		],
	] );
}

/**
 * Regenerate every post's CSS and remove files that no longer belong to a post.
 *
 * @return int Number of files written.
 */
function cg_generate_all_pages_css() {
	$dir = leisured_post_css_dir();
	if ( ! file_exists( $dir ) ) {
		wp_mkdir_p( $dir );
	}

	$valid = [];
	foreach ( leisured_flexible_post_ids() as $post_id ) {
		$filename = generate_post_css_file( $post_id );
		if ( $filename ) {
			$valid[] = $filename;
		}
	}

	// Only generated files (post-*.css) are touched; anything else in the folder is left alone.
	foreach ( glob( $dir . 'post-*.css' ) ?: [] as $file ) {
		if ( ! in_array( basename( $file ), $valid, true ) ) {
			wp_delete_file( $file );
		}
	}

	update_option( LEISURED_CSS_SIG_OPTION, leisured_blocks_css_signature(), false );

	return count( $valid );
}

/** Delete generated files from a folder (used after the output folder changes). */
function leisured_delete_generated_css_in( $folder ) {
	foreach ( glob( leisured_post_css_dir( $folder ) . 'post-*.css' ) ?: [] as $file ) {
		wp_delete_file( $file );
	}
}


/*-------- Admin bar button ------------*/

add_action( 'admin_bar_menu', 'cg_register_adminbar_button', 100 );
function cg_register_adminbar_button( $admin_bar ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$admin_bar->add_node( [
		'id'    => 'cg-regenerate-css',
		'title' => __( 'Regenerate CSS', 'leisured' ),
		'href'  => cg_regenerate_url(),
		'meta'  => [ 'title' => __( 'Regenerate CSS for every post that uses flexible content', 'leisured' ) ],
	] );
}

function cg_regenerate_url() {
	return add_query_arg(
		[
			'cg_generate_all_css' => 1,
			'cg_nonce'            => wp_create_nonce( 'cg-generate-css' ),
		],
		admin_url( LEISURED_CSS_SETTINGS_URL )
	);
}

add_action( 'admin_init', 'cg_process_css_regeneration' );
function cg_process_css_regeneration() {
	if ( ! isset( $_GET['cg_generate_all_css'] ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to do this.', 'leisured' ) );
	}

	if ( ! isset( $_GET['cg_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['cg_nonce'] ) ), 'cg-generate-css' ) ) {
		wp_die( esc_html__( 'Invalid request. Nonce verification failed.', 'leisured' ) );
	}

	set_transient( 'cg_css_regen_count', cg_generate_all_pages_css(), 30 );

	wp_safe_redirect( remove_query_arg( [ 'cg_generate_all_css', 'cg_nonce' ] ) );
	exit;
}


/*-------- Notices ------------*/

add_action( 'admin_notices', 'cg_css_regen_notice' );
function cg_css_regen_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$count = get_transient( 'cg_css_regen_count' );
	if ( $count !== false ) {
		delete_transient( 'cg_css_regen_count' );
		printf(
			'<div class="notice notice-success is-dismissible"><p><strong>%s</strong><br>%s</p></div>',
			esc_html( sprintf( 'CSS regenerated: %d file(s) written to uploads/%s/.', (int) $count, leisured_post_css_folder() ) ),
			esc_html__( 'Files for posts without flexible content rows were removed.', 'leisured' )
		);
		return;
	}

	// Separate mode loads the block files directly, so edits never need a regenerate.
	if ( leisured_post_css_mode() === 'combined' && get_option( LEISURED_CSS_SIG_OPTION ) !== leisured_blocks_css_signature() ) {
		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'Layout CSS in assets/css/blocks/ has changed since pages were last generated.', 'leisured' ),
			esc_url( cg_regenerate_url() ),
			esc_html__( 'Regenerate CSS now', 'leisured' )
		);
	}
}


/*-------- Settings: Appearance → Page CSS ------------*/

add_action( 'admin_init', function () {
	register_setting( 'leisured_page_css', LEISURED_CSS_FOLDER_OPTION, [
		'type'              => 'string',
		'default'           => LEISURED_CSS_FOLDER_DEFAULT,
		'sanitize_callback' => 'leisured_sanitize_css_folder',
		'show_in_rest'      => false,
	] );

	register_setting( 'leisured_page_css', LEISURED_CSS_MODE_OPTION, [
		'type'              => 'string',
		'default'           => LEISURED_CSS_MODE_DEFAULT,
		'sanitize_callback' => 'leisured_sanitize_css_mode',
		'show_in_rest'      => false,
	] );
} );

// Mode changed: the generated files differ per mode (with / without layout CSS), so rebuild them all.
function leisured_css_mode_changed( $old, $new ) {
	if ( leisured_sanitize_css_mode( $old ) !== leisured_sanitize_css_mode( $new ) ) {
		set_transient( 'cg_css_regen_count', cg_generate_all_pages_css(), 30 );
	}
}
add_action( 'update_option_' . LEISURED_CSS_MODE_OPTION, 'leisured_css_mode_changed', 10, 2 );
add_action( 'add_option_' . LEISURED_CSS_MODE_OPTION, function ( $option, $value ) {
	leisured_css_mode_changed( LEISURED_CSS_MODE_DEFAULT, $value );
}, 10, 2 );

// Folder changed: regenerate into the new folder, then clear the old one.
function leisured_css_folder_changed( $old, $new ) {
	$old = leisured_sanitize_css_folder( $old );
	$new = leisured_sanitize_css_folder( $new );
	if ( $old === $new ) {
		return;
	}

	set_transient( 'cg_css_regen_count', cg_generate_all_pages_css(), 30 );
	leisured_delete_generated_css_in( $old );
}
add_action( 'update_option_' . LEISURED_CSS_FOLDER_OPTION, 'leisured_css_folder_changed', 10, 2 );

// First save: the option did not exist yet, so the previous folder was the default.
add_action( 'add_option_' . LEISURED_CSS_FOLDER_OPTION, function ( $option, $value ) {
	leisured_css_folder_changed( LEISURED_CSS_FOLDER_DEFAULT, $value );
}, 10, 2 );

add_action( 'admin_menu', function () {
	add_theme_page( 'Page CSS', 'Page CSS', 'manage_options', 'leisured-page-css', 'leisured_render_page_css_settings' );
} );

function leisured_render_page_css_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$dir    = leisured_post_css_dir();
	$files  = glob( $dir . 'post-*.css' ) ?: [];
	$blocks = array_filter( glob( leisured_blocks_css_dir() . '*.css' ) ?: [], function ( $f ) { return substr( $f, -8 ) !== '.min.css'; } );
	$stale  = get_option( LEISURED_CSS_SIG_OPTION ) !== leisured_blocks_css_signature();
	?>
	<div class="wrap">
		<h1>Page CSS</h1>
		<p>Each post that uses flexible content gets one stylesheet, <code>post-{ID}-{slug}.css</code>, built from the layout files in <code>assets/css/blocks/</code> plus its section settings. It is rebuilt every time the post is saved.</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'leisured_page_css' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">CSS loading mode</th>
					<td>
						<?php $mode = leisured_post_css_mode(); ?>
						<fieldset>
							<legend class="screen-reader-text">CSS loading mode</legend>
							<label>
								<input type="radio" name="<?php echo esc_attr( LEISURED_CSS_MODE_OPTION ); ?>" value="separate" <?php checked( $mode, 'separate' ); ?>>
								<strong>Separate files</strong> — load each used layout file from <code>assets/css/blocks/</code> on its own.
							</label>
							<p class="description" style="margin:4px 0 12px 24px">Best for debugging and layout work: edits to a layout file show on the next page load, with no regenerate. More requests per page. <code>post-{ID}-{slug}.css</code> holds only the section settings.</p>
							<label>
								<input type="radio" name="<?php echo esc_attr( LEISURED_CSS_MODE_OPTION ); ?>" value="combined" <?php checked( $mode, 'combined' ); ?>>
								<strong>Combined file</strong> — bundle the used layout CSS and section settings into one <code>post-{ID}-{slug}.css</code>.
							</label>
							<p class="description" style="margin:4px 0 0 24px">Best for production: one request per page. After editing a layout file, click Regenerate CSS.</p>
						</fieldset>
						<p class="description">Switching mode regenerates every file.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="leisured-css-folder">Output folder</label></th>
					<td>
						<code>wp-content/uploads/</code>
						<input id="leisured-css-folder" type="text" class="regular-text code" name="<?php echo esc_attr( LEISURED_CSS_FOLDER_OPTION ); ?>" value="<?php echo esc_attr( leisured_post_css_folder() ); ?>">
						<p class="description">Relative to the uploads folder. Letters, numbers, <code>-</code>, <code>_</code> and <code>/</code> only. Changing it regenerates every file into the new folder and removes the generated files from the old one.</p>
						<p class="description">Current location: <code><?php echo esc_html( leisured_post_css_url() ); ?></code> — <?php echo esc_html( is_writable( $dir ) || ! file_exists( $dir ) ? 'writable' : 'NOT writable' ); ?>.</p>
					</td>
				</tr>
			</table>
			<?php submit_button( 'Save settings' ); ?>
		</form>

		<h2>Status</h2>
		<ul>
			<li>Generated files: <strong><?php echo count( $files ); ?></strong></li>
			<li>Layout files in <code>assets/css/blocks/</code>: <strong><?php echo count( $blocks ); ?></strong> (<?php echo esc_html( implode( ', ', array_map( function ( $f ) { return basename( $f, '.css' ); }, $blocks ) ) ); ?>)</li>
			<li>Mode: <strong><?php echo esc_html( ucfirst( leisured_post_css_mode() ) ); ?></strong></li>
			<?php if ( leisured_post_css_mode() === 'combined' ) : ?>
				<li>Layout files changed since the last regeneration: <strong><?php echo $stale ? 'Yes — regenerate' : 'No'; ?></strong></li>
			<?php endif; ?>
		</ul>

		<p><a class="button button-primary" href="<?php echo esc_url( cg_regenerate_url() ); ?>">Regenerate CSS for all posts</a></p>
	</div>
	<?php
}
