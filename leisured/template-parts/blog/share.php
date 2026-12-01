<?php
/**
 * Share links — inline SVG icons (theme icon convention), no third-party scripts.
 *
 * @package leisured
 */

$url   = rawurlencode( get_permalink() );
$title = rawurlencode( wp_strip_all_tags( get_the_title() ) );

$networks = array(
	'facebook' => array(
		'label' => __( 'Share on Facebook', 'leisured' ),
		'href'  => 'https://www.facebook.com/sharer/sharer.php?u=' . $url,
		'icon'  => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v2H8v4h2v6h4v-6h3l1-4h-4V8z"/>',
	),
	'x'        => array(
		'label' => __( 'Share on X', 'leisured' ),
		'href'  => 'https://twitter.com/intent/tweet?url=' . $url . '&text=' . $title,
		'icon'  => '<path d="M4 4l16 16M20 4 4 20"/>',
	),
	'linkedin' => array(
		'label' => __( 'Share on LinkedIn', 'leisured' ),
		'href'  => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
		'icon'  => '<path d="M6 9v11M6 5v.01M10 20v-6a3 3 0 0 1 6 0v6M10 9v11"/>',
	),
	'email'    => array(
		'label' => __( 'Share by email', 'leisured' ),
		'href'  => 'mailto:?subject=' . $title . '&body=' . $url,
		'icon'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
	),
);
?>
<div class="c-share">
	<span class="c-share__label"><?php esc_html_e( 'Share', 'leisured' ); ?></span>
	<ul class="c-share__list">
		<?php foreach ( $networks as $key => $network ) : ?>
			<li>
				<a class="c-share__link c-share__link--<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $network['href'] ); ?>" <?php echo 'email' === $key ? '' : 'target="_blank" rel="noopener noreferrer"'; ?>>
					<span class="u-sr-text"><?php echo esc_html( $network['label'] ); ?></span>
					<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?php echo $network['icon']; // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG paths. ?></svg>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
