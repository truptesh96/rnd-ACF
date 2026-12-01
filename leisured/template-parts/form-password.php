<?php
/**
 * Password form for protected posts/pages — the ONLY password form markup.
 *
 * Wired to WordPress via the `the_password_form` filter (inc/template-functions.php),
 * so get_the_password_form(), the_content() and plugins all render this file.
 *
 * Args:
 *  - post_id int  defaults to the current post
 *
 * @package leisured
 */

$args     = isset( $args ) && is_array( $args ) ? $args : array();
$post_id  = ! empty( $args['post_id'] ) ? (int) $args['post_id'] : get_the_ID();
$field_id = 'pwbox-' . ( $post_id ? $post_id : wp_rand() );

// Cookie set + still locked + we came back from this same page's form → wrong password.
// (Referer check avoids a false error when the cookie belongs to another protected post.)
$referer   = wp_get_raw_referer();
$has_error = isset( $_COOKIE[ 'wp-postpass_' . COOKIEHASH ] )
	&& post_password_required( $post_id )
	&& $referer
	&& untrailingslashit( strtok( $referer, '?#' ) ) === untrailingslashit( strtok( get_permalink( $post_id ), '?#' ) );
?>
<form class="c-password-form post-password-form" action="<?php echo esc_url( site_url( 'wp-login.php?action=postpass', 'login_post' ) ); ?>" method="post">
	<label class="c-password-form__label" for="<?php echo esc_attr( $field_id ); ?>"><?php esc_html_e( 'Password', 'leisured' ); ?></label>
	<div class="c-password-form__row">
		<input class="c-password-form__input" name="post_password" id="<?php echo esc_attr( $field_id ); ?>" type="password" autocomplete="current-password" required
			<?php echo $has_error ? 'aria-invalid="true" aria-describedby="' . esc_attr( $field_id ) . '-error"' : ''; ?> />
		<button type="submit" class="c-button c-password-form__submit"><?php echo leisured_button_inner( __( 'Unlock', 'leisured' ), 'unlock', 'before' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<?php if ( $has_error ) : ?>
		<p class="c-password-form__error" id="<?php echo esc_attr( $field_id ); ?>-error" role="alert"><?php esc_html_e( 'That password is incorrect. Please try again.', 'leisured' ); ?></p>
	<?php endif; ?>
	<input type="hidden" name="redirect_to" value="<?php echo esc_url( get_permalink( $post_id ) ); ?>" />
</form>
