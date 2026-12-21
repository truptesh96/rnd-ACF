<?php
/**
 * Post card — used by blog listing, archives, related posts and search results.
 * Must be called inside the loop (or after setup_postdata()).
 *
 * Args:
 *  - variant  string  '' (grid card) | 'featured' (horizontal hero card) | 'list' (search row)
 *  - heading  string  heading tag, default h2 (related posts pass h3)
 *  - excerpt  string  escaped HTML shown instead of the post excerpt (search snippet); '' = default
 *
 * No featured image → the site logo is shown small and centred on a tinted panel.
 *
 * @package leisured
 */

$args    = isset( $args ) && is_array( $args ) ? $args : array();
$variant = ! empty( $args['variant'] ) ? sanitize_html_class( $args['variant'] ) : '';
$tag     = ( ! empty( $args['heading'] ) && in_array( $args['heading'], array( 'h2', 'h3', 'h4' ), true ) ) ? $args['heading'] : 'h2';

$permalink = get_permalink();
$category  = 'post' === get_post_type() ? leisured_primary_category() : null;
if ( $category && is_category() && (int) get_queried_object_id() === (int) $category->term_id ) {
	$category = null; // Already on this category's archive — the chip would only repeat the page title.
}
$type_obj  = get_post_type_object( get_post_type() );
$has_thumb = has_post_thumbnail();
$size      = 'featured' === $variant ? 'large' : 'medium_large';

$classes = array( 'c-card' );
if ( $variant ) {
	$classes[] = 'c-card--' . $variant;
}
if ( ! $has_thumb ) {
	$classes[] = 'is-no-thumb';
}
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( $classes ); ?>>
	<a class="c-card__media<?php echo $has_thumb ? '' : ' c-logo-fallback'; ?>" href="<?php echo esc_url( $permalink ); ?>" tabindex="-1" aria-hidden="true">
		<?php
		if ( $has_thumb ) {
			the_post_thumbnail( $size, array( 'class' => 'c-card__img', 'loading' => 'lazy', 'alt' => '' ) );
		} else {
			echo leisured_get_logo_fallback();
		}
		?>
	</a>

	<div class="c-card__body">
		<div class="c-card__top">
			<?php if ( $category ) : ?>
				<a class="c-chip" href="<?php echo esc_url( get_category_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
			<?php elseif ( 'list' === $variant && $type_obj ) : ?>
				<span class="c-chip"><?php echo esc_html( $type_obj->labels->singular_name ); ?></span>
			<?php endif; ?>

			<?php if ( 'post' === get_post_type() ) : ?>
				<span class="c-card__meta">
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					<span class="c-dot" aria-hidden="true"></span>
					<?php
					/* translators: %d: minutes. */
					printf( esc_html__( '%d min read', 'leisured' ), (int) leisured_reading_time() );
					?>
				</span>
			<?php endif; ?>
		</div>

		<<?php echo esc_html( $tag ); ?> class="c-card__title">
			<a class="c-card__link" href="<?php echo esc_url( $permalink ); ?>"><?php the_title(); ?></a>
		</<?php echo esc_html( $tag ); ?>>

		<?php if ( ! empty( $args['excerpt'] ) ) : ?>
			<div class="c-card__excerpt u-line-clamp"><p><?php echo wp_kses( $args['excerpt'], array( 'mark' => array( 'class' => true ) ) ); ?></p></div>
		<?php elseif ( has_excerpt() || get_the_content() ) : ?>
			<div class="c-card__excerpt u-line-clamp"><?php echo wp_kses_post( wpautop( get_the_excerpt() ) ); ?></div>
		<?php endif; ?>

		<span class="c-card__more" aria-hidden="true">
			<?php esc_html_e( 'Read more', 'leisured' ); ?>
			<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
		</span>
	</div>
</article>
