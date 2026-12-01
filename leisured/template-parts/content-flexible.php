<?php
/**
 * Flexible Content renderer. Password protection is enforced here so every
 * template that renders flexible rows (page.php, Flexible Content Template, CPTs) is covered.
 */
if ( post_password_required() ) {
	get_template_part( 'template-parts/globals/password-protected' );
	return;
}

if ( have_rows( 'flexible_content', get_the_ID() ) ) :
	while ( have_rows( 'flexible_content', get_the_ID() ) ) :
		the_row();
		get_template_part( 'template-parts/flex-blocks/' . get_row_layout() );
	endwhile;
endif;
