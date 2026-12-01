<?php
/**
 * Related posts — same category first, falls back to latest posts.
 *
 * @package leisured
 */

$current_id = get_the_ID();
$cat_ids    = wp_get_post_categories( $current_id );

$related = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => 3,
		'post__not_in'        => array( $current_id ),
		'category__in'        => $cat_ids,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);

if ( ! $related->have_posts() ) {
	$related = new WP_Query(
		array(
			'post_type'           => 'post',
			'posts_per_page'      => 3,
			'post__not_in'        => array( $current_id ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
}

if ( ! $related->have_posts() ) {
	return;
}
?>
<section class="c-block c-related">
	<div class="o-wrapper">
		<div class="c-related__head">
			<h2 class="c-related__title"><?php esc_html_e( 'Keep reading', 'leisured' ); ?></h2>
			<a class="c-button c-button--bordered" href="<?php echo esc_url( leisured_blog_url() ); ?>"><?php echo leisured_button_inner( __( 'View all articles', 'leisured' ), 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		</div>
		<div class="c-blog__grid">
			<?php
			while ( $related->have_posts() ) :
				$related->the_post();
				get_template_part( 'template-parts/blog/card', null, array( 'heading' => 'h3' ) );
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
