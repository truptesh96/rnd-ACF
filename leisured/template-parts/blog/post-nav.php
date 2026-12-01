<?php
/**
 * Previous / next post navigation.
 *
 * @package leisured
 */

$prev_post = get_previous_post();
$next_post = get_next_post();
if ( ! $prev_post && ! $next_post ) {
	return;
}
?>
<nav class="c-post-nav" aria-label="<?php esc_attr_e( 'More articles', 'leisured' ); ?>">
	<?php if ( $prev_post ) : ?>
		<a class="c-post-nav__link is-prev" href="<?php echo esc_url( get_permalink( $prev_post ) ); ?>" rel="prev">
			<span class="c-post-nav__dir">&larr; <?php esc_html_e( 'Previous', 'leisured' ); ?></span>
			<span class="c-post-nav__title"><?php echo esc_html( get_the_title( $prev_post ) ); ?></span>
		</a>
	<?php endif; ?>
	<?php if ( $next_post ) : ?>
		<a class="c-post-nav__link is-next" href="<?php echo esc_url( get_permalink( $next_post ) ); ?>" rel="next">
			<span class="c-post-nav__dir"><?php esc_html_e( 'Next', 'leisured' ); ?> &rarr;</span>
			<span class="c-post-nav__title"><?php echo esc_html( get_the_title( $next_post ) ); ?></span>
		</a>
	<?php endif; ?>
</nav>
