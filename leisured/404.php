<?php
/**
 * 404 — page not found.
 *
 * @package leisured
 */

get_header();
?>

<main id="main" class="c-main c-template c-template--404" role="main">
	<section class="c-block c-404">
		<div class="o-wrapper c-404__inner">
			<p class="c-404__code" aria-hidden="true">404</p>
			<p class="c-eyebrow"><?php esc_html_e( 'Error 404', 'leisured' ); ?></p>
			<h1 class="c-404__title"><?php esc_html_e( 'Page not found', 'leisured' ); ?></h1>
			<p class="c-404__text"><?php esc_html_e( 'The page you’re looking for may have been moved, renamed or no longer exists. Try a search, or head back to the homepage.', 'leisured' ); ?></p>

			<div class="c-404__search">
				<?php get_search_form( array( 'variant' => 'lg' ) ); ?>
			</div>

			<div class="o-flex c-btn-wrap c-404__actions">
				<a class="c-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo leisured_button_inner( __( 'Back to homepage', 'leisured' ), 'home', 'before' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<?php if ( get_option( 'page_for_posts' ) ) : ?>
					<a class="c-button c-button--bordered" href="<?php echo esc_url( leisured_blog_url() ); ?>"><?php echo leisured_button_inner( __( 'Visit the blog', 'leisured' ), 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<?php endif; ?>
			</div>
		</div>
	</section>
</main>

<?php
get_footer();
