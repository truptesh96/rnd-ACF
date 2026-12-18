<?php
/**
 * Search form — single source of truth for every search form on the site.
 *
 * Rendered by searchform.php (so get_search_form() everywhere uses it) or directly:
 * get_template_part( 'template-parts/forms/search-form', null, array( 'variant' => 'lg' ) );
 *
 * Args (all optional):
 *  - variant     string  '' | 'lg' | 'inline'  → adds .c-search-form--{variant}
 *  - placeholder string
 *  - label       string  accessible label (visually hidden)
 *  - button      string  submit label (visually hidden, icon is shown)
 *  - post_type   string  restrict results to one post type (e.g. 'post')
 *  - class       string  extra classes
 *
 * @package leisured
 */

$args = isset( $args ) && is_array( $args ) ? $args : array();

static $leisured_search_form_count = 0;
$leisured_search_form_count++;

$variant     = ! empty( $args['variant'] ) ? sanitize_html_class( $args['variant'] ) : '';
$placeholder = ! empty( $args['placeholder'] ) ? $args['placeholder'] : _x( 'Search articles, pages…', 'placeholder', 'leisured' );
$label       = ! empty( $args['label'] ) ? $args['label'] : __( 'Search for:', 'leisured' );
$button      = ! empty( $args['button'] ) ? $args['button'] : _x( 'Search', 'submit button', 'leisured' );
$post_type   = ! empty( $args['post_type'] ) ? $args['post_type'] : '';
$field_id    = 'search-field-' . $leisured_search_form_count; 

$classes = array( 'c-search-form' );
if ( $variant ) {
	$classes[] = 'c-search-form--' . $variant;
}
if ( ! empty( $args['class'] ) ) {
	$classes[] = $args['class'];
}
?>
<form role="search" method="get" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="u-sr-text" for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
	<div class="c-search-form__field">
		<svg class="c-search-form__icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
		<input type="search" id="<?php echo esc_attr( $field_id ); ?>" class="c-search-form__input" name="s"
			placeholder="<?php echo esc_attr( $placeholder ); ?>"
			value="<?php echo esc_attr( get_search_query() ); ?>"
			autocomplete="off" />
		<?php if ( $post_type ) : ?>
			<input type="hidden" name="post_type" value="<?php echo esc_attr( $post_type ); ?>" />
		<?php endif; ?>
	</div>
	<button type="submit" class="c-button c-search-form__submit">
		<?php echo leisured_button_label( $button, 'c-search-form__submit-label' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php echo leisured_button_icon( 'arrow-right', 'c-search-form__submit-icon' ); ?>
	</button>
</form>
