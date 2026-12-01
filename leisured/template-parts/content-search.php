<?php
/**
 * Search result row.
 *
 * @package leisured
 */

// Snippet: the text around the search words (content or ACF fields), words highlighted — inc/acf-search.php.
get_template_part(
	'template-parts/blog/card',
	null,
	array(
		'variant' => 'list',
		'excerpt' => function_exists( 'leisured_search_snippet' ) ? leisured_search_snippet() : '',
	)
);
