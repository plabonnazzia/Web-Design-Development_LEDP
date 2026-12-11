<?php
/**
 * Search results.
 *
 * @package Sheba
 */

get_header();
?>

<header class="page-hero">
	<div class="wrap">
		<p class="eyebrow"><?php esc_html_e( 'Search', 'sheba' ); ?></p>
		<h1 class="page-hero__title">
			<?php
			printf(
				/* translators: %s: query. */
				esc_html__( '“%s”', 'sheba' ),
				esc_html( get_search_query() )
			);
			?>
		</h1>
		<p class="page-hero__text">
			<?php
			printf(
				/* translators: %d: result count. */
				esc_html( _n( '%d result', '%d results', (int) $GLOBALS['wp_query']->found_posts, 'sheba' ) ),
				(int) $GLOBALS['wp_query']->found_posts
			);
			?>
		</p>
		<div class="page-hero__search"><?php get_search_form(); ?></div>
	</div>
</header>

<div class="wrap section">
	<?php if ( have_posts() ) : ?>
		<div class="card-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', 'sheba_doctor' === get_post_type() ? 'doctor' : 'card' );
			endwhile;
			?>
		</div>
		<?php sheba_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</div>

<?php
get_footer();
