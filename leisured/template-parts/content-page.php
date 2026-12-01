<?php
/**
 * Default page layout — pages without Flexible Content rows.
 *
 * @package leisured
 */
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'c-template c-template--page' ); ?>>
	<?php
	get_template_part(
		'template-parts/globals/page-hero',
		null,
		array(
			'title'       => get_the_title(),
			'description' => has_excerpt() ? wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 40 ) : '',
		)
	);
	?>

	<?php if ( has_post_thumbnail() ) : ?>
		<div class="o-wrapper c-post__media-wrap">
			<figure class="c-post__media">
				<?php the_post_thumbnail( 'full', array( 'class' => 'c-post__img', 'fetchpriority' => 'high' ) ); ?>
			</figure>
		</div>
	<?php endif; ?>

	<section class="c-block c-page-body">
		<div class="o-wrapper">
			<div class="c-prose c-page-body__content">
				<?php
				the_content();
				wp_link_pages(
					array(
						'before' => '<nav class="c-page-links">' . esc_html__( 'Pages:', 'leisured' ),
						'after'  => '</nav>',
					)
				);
				?>
			</div>

			<?php
			if ( comments_open() || get_comments_number() ) {
				echo '<div class="c-page-body__comments">';
				comments_template();
				echo '</div>';
			}
			?>
		</div>
	</section>
</article>
