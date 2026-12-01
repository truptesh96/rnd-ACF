<?php
/**
 * Full-screen "protected content" section — shown instead of the page body
 * whenever post_password_required() is true (flexible, default, single, page templates).
 *
 * @package leisured
 */
?>
<section class="c-block c-protected">
	<div class="o-wrapper">
		<div class="c-protected__card">
			<span class="c-protected__icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
			</span>
			<p class="c-eyebrow"><?php esc_html_e( 'Protected content', 'leisured' ); ?></p>
			<h1 class="c-protected__title"><?php the_title(); ?></h1>
			<p class="c-protected__text"><?php esc_html_e( 'This content is password protected. Enter the password below to view it.', 'leisured' ); ?></p>
			<?php echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput -- theme template. ?>
		</div>
	</div>
</section>
