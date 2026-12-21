<?php 
/**
 * Template Name: Landing Page Template
 *
 * @package leisured
 */

get_header(); 
    
if ( post_password_required() ) {
	get_template_part( 'template-parts/globals/password-protected' );
	return;
}

?>
 
<?php get_footer(); ?>
