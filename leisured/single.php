<?php
/**
 * Single blog post.
 *
 * @package leisured
 */

get_header();
?>

<main id="main" class="c-main c-template c-template--single" role="main">
	<?php
	while ( have_posts() ) :
		the_post();

		if ( post_password_required() ) {
			get_template_part( 'template-parts/globals/password-protected' );
			continue;
		}

		$category = leisured_primary_category();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'c-post' ); ?>>

			<section class="c-block c-post-hero">
				<div class="o-wrapper c-post-hero__inner">
					<a class="c-back-link" href="<?php echo esc_url( leisured_blog_url() ); ?>">
						<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M11 18l-6-6 6-6"/></svg>
						<?php esc_html_e( 'Back to blog', 'leisured' ); ?>
					</a>

					<?php if ( $category ) : ?>
						<a class="c-chip" href="<?php echo esc_url( get_category_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
					<?php endif; ?>

					<?php the_title( '<h1 class="c-post-hero__title">', '</h1>' ); ?>

					<?php if ( has_excerpt() ) : ?>
						<p class="c-post-hero__lead"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 40 ) ); ?></p>
					<?php endif; ?>

					<div class="c-post-meta">
						<span class="c-post-meta__author">
							<?php echo get_avatar( get_the_author_meta( 'ID' ), 40, '', '', array( 'class' => 'c-post-meta__avatar' ) ); ?>
							<a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>"><?php the_author(); ?></a>
						</span>
						<span class="c-dot" aria-hidden="true"></span>
						<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
						<span class="c-dot" aria-hidden="true"></span>
						<span>
							<?php
							/* translators: %d: minutes. */
							printf( esc_html__( '%d min read', 'leisured' ), (int) leisured_reading_time() );
							?>
						</span>
					</div>
				</div>
			</section>

			<?php if ( has_post_thumbnail() ) : ?>
				<div class="o-wrapper c-post__media-wrap">
					<figure class="c-post__media">
						<?php the_post_thumbnail( 'full', array( 'class' => 'c-post__img', 'fetchpriority' => 'high' ) ); ?>
						<?php if ( get_the_post_thumbnail_caption() ) : ?>
							<figcaption><?php the_post_thumbnail_caption(); ?></figcaption>
						<?php endif; ?>
					</figure>
				</div>
			<?php endif; ?>

			<section class="c-block c-post__body">
				<div class="o-wrapper c-post__layout">

					<aside class="c-post__aside" aria-label="<?php esc_attr_e( 'Share this article', 'leisured' ); ?>">
						<?php get_template_part( 'template-parts/blog/share' ); ?>
					</aside>

					<div class="c-post__content">
						<div class="c-prose">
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
						$tags = get_the_tags();
						if ( $tags ) :
							?>
							<div class="c-post__tags">
								<span class="c-post__tags-label"><?php esc_html_e( 'Tags:', 'leisured' ); ?></span>
								<?php foreach ( $tags as $post_tag ) : ?>
									<a class="c-chip c-chip--outline" href="<?php echo esc_url( get_tag_link( $post_tag ) ); ?>">#<?php echo esc_html( $post_tag->name ); ?></a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>

						<?php get_template_part( 'template-parts/blog/author-box' ); ?>

						<?php get_template_part( 'template-parts/blog/post-nav' ); ?>

						<?php
						if ( comments_open() || get_comments_number() ) {
							comments_template();
						}
						?>
					</div>
				</div>
			</section>

		</article>

		<?php get_template_part( 'template-parts/blog/related' ); ?>

	<?php endwhile; ?>
</main>

<?php
get_footer();
