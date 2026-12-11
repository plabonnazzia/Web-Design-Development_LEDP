<?php
/**
 * Generic archive (categories, tags, skills, dates).
 *
 * @package Folio
 */

get_header();
?>

<header class="page-hero">
	<div class="wrap">
		<h1 class="page-hero__title"><?php the_archive_title(); ?></h1>
		<?php the_archive_description( '<div class="page-hero__text">', '</div>' ); ?>
	</div>
</header>

<div class="wrap section">
	<?php if ( have_posts() ) : ?>
		<div class="work-grid work-grid--cols-3">
			<?php
			while ( have_posts() ) :
				the_post();
				// On a skill archive the items are projects; everywhere else they are posts.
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
