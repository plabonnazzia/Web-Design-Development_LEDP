<?php
/**
 * Comments.
 *
 * @package Kajkhoj_Starter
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
				esc_html( _n( '%s comment', '%s comments', get_comments_number(), 'kajkhoj-starter' ) ),
				esc_html( number_format_i18n( get_comments_number() ) )
			);
			?>
		</h2>
		<ol class="comments__list">
			<?php
			wp_list_comments(
				array(
					'style'      => 'ol',
					'short_ping' => true,
				)
			);
			?>
		</ol>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'class_submit'        => 'btn btn--primary',
			'comment_notes_after' => '<p class="comments__note">' . esc_html__( 'Demo board — comments go nowhere useful.', 'kajkhoj-starter' ) . '</p>',
		)
	);
	?>
</section>
