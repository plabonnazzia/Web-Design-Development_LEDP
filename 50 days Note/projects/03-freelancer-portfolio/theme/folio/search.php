<?php
/**
 * Search results.
 *
 * @package Folio
 */

get_header();
?>

<header class="page-hero">
	<div class="wrap">
		<p class="eyebrow"><?php esc_html_e( 'Search', 'folio' ); ?></p>
		<h1 class="page-hero__title">
			<?php
			printf(
				/* translators: %s: search query. */
				esc_html__( '“%s”', 'folio' ),
				esc_html( get_search_query() )
			);
			?>
		</h1>
		<p class="page-hero__text">
			<?php
			printf(
				/* translators: %d: result count. */
				esc_html( _n( '%d result', '%d results', (int) $GLOBALS['wp_query']->found_posts, 'folio' ) ),
				(int) $GLOBALS['wp_query']->found_posts
			);
			?>
		</p>
		<div class="page-hero__search"><?php get_search_form(); ?></div>
	</div>
</header>

<div class="wrap section">
	<?php if ( have_posts() ) : ?>
		<div class="work-grid work-grid--cols-3">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', 'folio_project' === get_post_type() ? 'project' : 'card' );
			endwhile;
			?>
		</div>

		<?php folio_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</div>

<?php
get_footer();
