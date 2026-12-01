<?php
/**
 * Pages.
 *
 * 1. Password protected  → protected screen (regardless of layout).
 * 2. Has Flexible rows   → ACF flexible builder.
 * 3. Otherwise           → default page: hero + editor content.
 *
 * @package leisured
 */

get_header();
?>

<main id="primary" class="c-main" role="main">
	<?php
	while ( have_posts() ) :
		the_post();

		if ( post_password_required() ) {
			get_template_part( 'template-parts/globals/password-protected' );
		} elseif ( leisured_has_flexible_content() ) {
			get_template_part( 'template-parts/content', 'flexible' );
		} else {
			get_template_part( 'template-parts/content', 'page' );
		}
	endwhile;
	?>
</main>

<?php
get_footer();
