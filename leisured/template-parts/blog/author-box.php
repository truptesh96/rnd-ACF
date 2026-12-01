<?php
/**
 * Author box — shown only when the author has a biographical description.
 *
 * @package leisured
 */

$author_id = (int) get_the_author_meta( 'ID' );
$bio       = get_the_author_meta( 'description', $author_id );
if ( ! $bio ) {
	return;
}
?>
<div class="c-author-box">
	<?php echo get_avatar( $author_id, 80, '', '', array( 'class' => 'c-author-box__avatar' ) ); ?>
	<div class="c-author-box__body">
		<p class="c-eyebrow"><?php esc_html_e( 'Written by', 'leisured' ); ?></p>
		<p class="c-author-box__name"><a href="<?php echo esc_url( get_author_posts_url( $author_id ) ); ?>"><?php echo esc_html( get_the_author_meta( 'display_name', $author_id ) ); ?></a></p>
		<div class="c-author-box__bio"><?php echo wp_kses_post( wpautop( $bio ) ); ?></div>
	</div>
</div>
