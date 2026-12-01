<?php
/**
 * Comments.
 *
 * @package leisured
 */

if ( post_password_required() ) {
	return;
}
?>
<div id="comments" class="c-comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="c-comments__title">
			<?php
			$count = get_comments_number();
			/* translators: %s: comment count. */
			printf( esc_html( _n( '%s comment', '%s comments', $count, 'leisured' ) ), esc_html( number_format_i18n( $count ) ) );
			?>
		</h2>

		<ol class="c-comments__list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 48,
				)
			);
			?>
		</ol>

		<?php
		the_comments_navigation(
			array(
				'prev_text' => '&larr; ' . esc_html__( 'Older comments', 'leisured' ),
				'next_text' => esc_html__( 'Newer comments', 'leisured' ) . ' &rarr;',
			)
		);
		?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() ) : ?>
		<p class="c-comments__closed"><?php esc_html_e( 'Comments are closed.', 'leisured' ); ?></p>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'class_container'    => 'c-comment-form',
			'title_reply_before' => '<h2 id="reply-title" class="c-comments__title">',
			'title_reply_after'  => '</h2>',
			'class_submit'       => 'c-button',
			'submit_button'      => '<button name="%1$s" type="submit" id="%2$s" class="%3$s">' . leisured_button_inner( __( 'Post comment', 'leisured' ), 'send' ) . '</button>',
		)
	);
	?>
</div>
