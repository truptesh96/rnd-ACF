<?php
/**
 * Empty state — no posts / no search results. Suggests recent articles.
 *
 * @package leisured
 */

$recent = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => 3,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
?>
<div class="c-empty">
	<span class="c-empty__icon" aria-hidden="true">
		<svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" focusable="false"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5M8.5 11h5"/></svg>
	</span>
	<h2 class="c-empty__title"><?php esc_html_e( 'Nothing found', 'leisured' ); ?></h2>
	<p class="c-empty__text">
		<?php
		if ( is_search() ) {
			esc_html_e( 'We couldn’t find anything matching your search. Try different or more general keywords.', 'leisured' );
		} else {
			esc_html_e( 'There’s nothing here yet. Try searching for what you need.', 'leisured' );
		}
		?>
	</p>
	<?php
	if ( ! is_search() ) {
		get_search_form();
	}
	?>
</div>

<?php if ( $recent->have_posts() ) : ?>
	<div class="c-empty__suggest">
		<h2 class="c-related__title"><?php esc_html_e( 'Recent articles', 'leisured' ); ?></h2>
		<div class="c-blog__grid">
			<?php
			while ( $recent->have_posts() ) :
				$recent->the_post();
				get_template_part( 'template-parts/blog/card', null, array( 'heading' => 'h3' ) );
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
<?php endif; ?>
