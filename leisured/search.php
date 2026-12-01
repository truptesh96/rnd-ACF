<?php
/**
 * Search results.
 *
 * @package leisured
 */

get_header();

global $wp_query;
$total = (int) $wp_query->found_posts;
$query = get_search_query();

if ( $query ) {
	/* translators: 1: result count, 2: search term. */
	$summary = sprintf( _n( '%1$s result for “%2$s”', '%1$s results for “%2$s”', $total, 'leisured' ), number_format_i18n( $total ), esc_html( $query ) );
} else {
	$summary = __( 'Type a keyword to search the site.', 'leisured' );
}
?>

<main id="main" class="c-main c-template c-template--search" role="main">
	<?php
	get_template_part(
		'template-parts/globals/page-hero',
		null,
		array(
			'eyebrow'     => __( 'Search', 'leisured' ),
			'title'       => __( 'Search results', 'leisured' ),
			'description' => $summary,
			'search'      => true,
		)
	);
	?>

	<section class="c-block c-search-results">
		<div class="o-wrapper">
			<?php if ( have_posts() && $query ) : ?>
				<div class="c-search-results__list">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/content', 'search' );
					endwhile;
					?>
				</div>
				<?php leisured_pagination(); ?>
			<?php else : ?>
				<?php get_template_part( 'template-parts/content', 'none' ); ?>
			<?php endif; ?>
		</div>
	</section>
</main>

<?php
get_footer();
