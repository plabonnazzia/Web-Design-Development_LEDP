<?php
/**
 * Comments. Wrapped so it degrades safely when the post type does not support
 * them: a dish page never shows a comment box, because a CPT without
 * 'comments' in its supports array has nowhere to store them.
 *
 * @package Swad
 */

if ( post_password_required() ) {
	return;
}

if ( ! comments_open() && ! have_comments() ) {
	return;
}
?>

<section class="comments" id="comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="comments__title">
			<?php
			printf(
				/* translators: %s: comment count. */
				esc_html( _n( '%s comment', '%s comments', get_comments_number(), 'swad' ) ),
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
					'avatar_size' => 48,
				)
			);
			?>
		</ol>

		<?php
		the_comments_pagination(
			array(
				'prev_text' => esc_html__( 'Older comments', 'swad' ),
				'next_text' => esc_html__( 'Newer comments', 'swad' ),
			)
		);
		?>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'title_reply'          => __( 'Leave a comment', 'swad' ),
			'title_reply_before'   => '<h2 class="comments__form-title">',
			'title_reply_after'    => '</h2>',
			'class_submit'         => 'btn btn--primary',
			'comment_notes_before' => '<p class="comments__note">' . esc_html__( 'Your email address is never published.', 'swad' ) . '</p>',
		)
	);
	?>
</section>
