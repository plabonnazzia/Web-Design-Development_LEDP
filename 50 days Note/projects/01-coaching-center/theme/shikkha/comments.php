<?php
/**
 * Comments template.
 *
 * @package Shikkha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Never render anything for a password-protected post
if ( post_password_required() ) {
	return;
}
?>

<div id="comments" class="comments-area mt-5">

	<?php if ( have_comments() ) : ?>
		<h2 class="comments-title h4">
			<?php
			$shikkha_count = (int) get_comments_number();

			printf(
				/* translators: %s: number of comments. */
				esc_html( _n( '%s comment', '%s comments', $shikkha_count, 'shikkha' ) ),
				esc_html( number_format_i18n( $shikkha_count ) )
			);
			?>
		</h2>

		<ol class="comment-list list-unstyled">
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
				'prev_text' => esc_html__( 'Older comments', 'shikkha' ),
				'next_text' => esc_html__( 'Newer comments', 'shikkha' ),
			)
		);
		?>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() > 0 ) : ?>
		<p class="no-comments small text-muted">
			<?php esc_html_e( 'Comments are closed.', 'shikkha' ); ?>
		</p>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'title_reply'          => esc_html__( 'Leave a comment (demo site)', 'shikkha' ),
			'comment_notes_before' => '<p class="comment-notes small">' . esc_html__( 'Your email is never published.', 'shikkha' ) . '</p>',
			'class_submit'         => 'btn btn-primary',
		)
	);
	?>
</div>
