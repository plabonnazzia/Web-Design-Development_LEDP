<?php
/**
 * Empty state: no posts, no results, no archive items.
 *
 * @package Shikkha
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="no-results not-found">
	<h2 class="page-title h4"><?php esc_html_e( 'Nothing found', 'shikkha' ); ?></h2>

	<?php if ( is_search() ) : ?>
		<p>
			<?php
			printf(
				/* translators: %s: search query. */
				esc_html__( 'No results for “%s”. Try a shorter or different phrase.', 'shikkha' ),
				esc_html( get_search_query() )
			);
			?>
		</p>
	<?php elseif ( is_home() ) : ?>
		<p><?php esc_html_e( 'There are no posts yet.', 'shikkha' ); ?></p>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing matched here. Try a search instead.', 'shikkha' ); ?></p>
	<?php endif; ?>

	<div class="mt-3"><?php get_search_form(); ?></div>
</section>
