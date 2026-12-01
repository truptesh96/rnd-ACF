<?php
/**
 * Fallback template — renders as a blog listing.
 *
 * @package leisured
 */

get_header();
?>

<main id="main" class="c-main c-template c-template--blog" role="main">
	<?php
	get_template_part(
		'template-parts/globals/page-hero',
		null,
		array(
			'eyebrow' => __( 'Insights & News', 'leisured' ),
			'title'   => __( 'Latest Articles', 'leisured' ),
		)
	);

		get_template_part( 'template-parts/blog/listing', null, array( 'filter' => true ) );
	?>
</main>

<?php
get_footer();
