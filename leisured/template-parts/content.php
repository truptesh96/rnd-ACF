<?php
/**
 * Generic post in a loop — delegates to the blog card.
 *
 * @package leisured
 */

get_template_part( 'template-parts/blog/card', null, isset( $args ) && is_array( $args ) ? $args : array() );
