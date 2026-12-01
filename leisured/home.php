<?php
/**
 * Blog index (Settings → Reading → Posts page).
 *
 * @package leisured
 */

get_header();

$page_for_posts = (int) get_option( 'page_for_posts' );
$blog_title     = $page_for_posts ? get_the_title( $page_for_posts ) : __( 'Blog', 'leisured' );
$blog_desc      = $page_for_posts ? get_the_excerpt( $page_for_posts ) : get_bloginfo( 'description' );
?>

<main id="main" class="c-main c-template c-template--blog" role="main">
	<?php
	get_template_part(
		'template-parts/globals/page-hero',
		null,
		array(
			'eyebrow'     => __( 'Insights & News', 'leisured' ),
			'title'       => $blog_title,
			'description' => $blog_desc,
		)
	);

	get_template_part( 'template-parts/blog/listing', null, array( 'featured' => true, 'filter' => true ) );
	?>
</main>

<?php
get_footer();
