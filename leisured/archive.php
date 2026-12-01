<?php
/**
 * Archives — category, tag, author, date and custom post type archives.
 *
 * @package leisured
 */

get_header();

if ( is_category() ) {
	$eyebrow = __( 'Category', 'leisured' );
} elseif ( is_tag() ) {
	$eyebrow = __( 'Tag', 'leisured' );
} elseif ( is_author() ) {
	$eyebrow = __( 'Author', 'leisured' );
} elseif ( is_date() ) {
	$eyebrow = __( 'Archive', 'leisured' );
} else {
	$eyebrow = __( 'Browse', 'leisured' );
}
?>

<main id="main" class="c-main c-template c-template--archive" role="main">
	<?php
	get_template_part(
		'template-parts/globals/page-hero',
		null,
		array(
			'eyebrow'     => $eyebrow,
			'title'       => get_the_archive_title(),
			'description' => get_the_archive_description(),
		)
	);

	get_template_part( 'template-parts/blog/listing', null, array( 'filter' => is_category() ) );
	?>
</main>

<?php
get_footer();
