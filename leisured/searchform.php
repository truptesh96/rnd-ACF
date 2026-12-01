<?php
/**
 * Search form loader — get_search_form() resolves here.
 * Markup lives in template-parts/forms/search-form.php (edit that file).
 *
 * @package leisured
 */

get_template_part( 'template-parts/forms/search-form', null, isset( $args ) && is_array( $args ) ? $args : array() );
