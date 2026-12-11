<?php
/**
 * Search results.
 *
 * @package Kajkhoj_Starter
 */

get_header();

$found = (int) $GLOBALS['wp_query']->found_posts;
?>

<header class="page-hero">
	<div class="wrap">
		<h1 class="page-hero__title"><?php echo esc_html( '“' . get_search_query() . '”' ); ?></h1>
		<p class="page-hero__text">
			<?php
			printf(
				/* translators: %d: result count. */
				esc_html( _n( '%d result', '%d results', $found, 'kajkhoj-starter' ) ),
				esc_html( (string) $found )
			);
			?>
		</p>
		<div class="page-hero__search"><?php get_search_form(); ?></div>
	</div>
</header>

<div class="wrap section">
	<?php if ( have_posts() ) : ?>
		<div class="stack">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', 'kajkhoj_job' === get_post_type() ? 'job' : '' );
			endwhile;
			?>
		</div>
		<?php kajkhoj_starter_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</div>

<?php
get_footer();
