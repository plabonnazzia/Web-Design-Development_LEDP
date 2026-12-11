<?php
/**
 * Comments.
 *
 * @package Basha
 */

if ( post_password_required() || ( ! comments_open() && ! have_comments() ) ) {
	return;
}
?>

<section class="comments" id="comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments__title">
			<?php
			printf(
				/* translators: %s: comment count. */
				esc_html( _n( '%s comment', '%s comments', get_comments_number(), 'basha' ) ),
				esc_html( number_format_i18n( get_comments_number() ) )
			);
			?>
		</h2>

		<ol class="comments__list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 44,
				)
			);
			?>
		</ol>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'title_reply'         => __( 'Say something', 'basha' ),
			'title_reply_before'  => '<h2 class="comments__form-title">',
			'title_reply_after'   => '</h2>',
			'class_submit'        => 'btn btn--primary',
			'comment_notes_after' => '<p class="comments__note">' . esc_html__( 'Demo site — comments are not moderated by anyone real.', 'basha' ) . '</p>',
		)
	);
	?>
</section>
