<?php
/**
 * The empty state — day 44.
 *
 * Shown when the Loop is empty: no posts, no search results, no archive items.
 * A good empty state is a navigation aid, not an apology.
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
			/* translators: %s: the search query the visitor typed. */
			printf(
				esc_html__( 'No results for “%s”. Try a shorter or different phrase.', 'shikkha' ),
				esc_html( get_search_query() )
			);
			?>
		</p>
	<?php elseif ( is_home() ) : ?>
		<p><?php esc_html_e( 'There are no posts yet. Check back later.', 'shikkha' ); ?></p>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing matched here. Try a search instead.', 'shikkha' ); ?></p>
	<?php endif; ?>

	<?php get_search_form(); ?>
</section>
