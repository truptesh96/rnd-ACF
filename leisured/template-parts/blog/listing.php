<?php
/**
 * Blog listing body — category filter, optional featured post, card grid, pagination.
 * Shared by home.php (Posts page), archive.php and index.php.
 *
 * Args:
 *  - featured bool  show the first post of page 1 as a wide featured card (blog index only)
 *  - filter   bool  show the category filter pills
 *
 * @package leisured
 */

$args     = isset( $args ) && is_array( $args ) ? $args : array();
$featured = ! empty( $args['featured'] ) && ! is_paged();
$filter   = ! empty( $args['filter'] );
?>
<section class="c-block c-blog">
	<div class="o-wrapper">

		<?php
		if ( $filter ) :
			$cats = array_slice( array_filter( get_categories( array( 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) ), function ( $c ) { return ! leisured_is_uncategorized( $c ); } ), 0, 12 );
			if ( count( $cats ) > 1 ) :
				$current = is_category() ? get_queried_object_id() : 0;
				?>
				<nav class="c-filter" aria-label="<?php esc_attr_e( 'Blog categories', 'leisured' ); ?>">
					<ul class="c-filter__list">
						<li><a class="c-filter__link<?php echo $current ? '' : ' is-active'; ?>" href="<?php echo esc_url( leisured_blog_url() ); ?>" <?php echo $current ? '' : 'aria-current="page"'; ?>><?php esc_html_e( 'All', 'leisured' ); ?></a></li>
						<?php foreach ( $cats as $cat ) : ?>
							<li><a class="c-filter__link<?php echo $current === $cat->term_id ? ' is-active' : ''; ?>" href="<?php echo esc_url( get_category_link( $cat ) ); ?>" <?php echo $current === $cat->term_id ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $cat->name ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
				<?php
			endif;
		endif;
		?>

		<?php if ( have_posts() ) : ?>

			<?php
			if ( $featured ) :
				the_post();
				get_template_part( 'template-parts/blog/card', null, array( 'variant' => 'featured' ) );
			endif;
			?>

			<?php if ( have_posts() ) : ?>
				<div class="c-blog__grid">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/blog/card' );
					endwhile;
					?>
				</div>
			<?php endif; ?>

			<?php leisured_pagination(); ?>

		<?php else : ?>
			<?php get_template_part( 'template-parts/content', 'none' ); ?>
		<?php endif; ?>

	</div>
</section>
