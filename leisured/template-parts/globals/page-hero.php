<?php
/**
 * Default page hero — used by blog listing, archives, search, 404 and default pages.
 *
 * Args (all optional):
 *  - eyebrow     string  small label above the title
 *  - title       string  (HTML allowed, escaped with wp_kses_post)
 *  - description string  (HTML allowed)
 *  - search      bool    render the search form under the text
 *  - search_args array   args passed to the search form
 *  - align       string  'center' (default) | 'left'
 *  - class       string  extra classes
 *
 * @package leisured
 */

$args        = isset( $args ) && is_array( $args ) ? $args : array();
$eyebrow     = isset( $args['eyebrow'] ) ? $args['eyebrow'] : '';
$hero_title  = isset( $args['title'] ) ? $args['title'] : '';
$description = isset( $args['description'] ) ? $args['description'] : '';
$align       = ( isset( $args['align'] ) && 'left' === $args['align'] ) ? 'is-left' : 'is-center';
$extra       = isset( $args['class'] ) ? $args['class'] : '';
?>
<section class="c-block c-page-hero <?php echo esc_attr( trim( $align . ' ' . $extra ) ); ?>">
	<div class="o-wrapper c-page-hero__inner">
		<?php if ( $eyebrow ) : ?>
			<p class="c-eyebrow c-page-hero__eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
		<?php endif; ?>

		<?php if ( $hero_title ) : ?>
			<h1 class="c-page-hero__title"><?php echo wp_kses_post( $hero_title ); ?></h1>
		<?php endif; ?>

		<?php if ( $description ) : ?>
			<div class="c-page-hero__desc"><?php echo wp_kses_post( wpautop( $description ) ); ?></div>
		<?php endif; ?>

		<?php if ( ! empty( $args['search'] ) ) : ?>
			<div class="c-page-hero__search">
				<?php get_search_form( array_merge( array( 'variant' => 'lg' ), isset( $args['search_args'] ) ? (array) $args['search_args'] : array() ) ); ?>
			</div>
		<?php endif; ?>
	</div>
</section>
