<?php
/**
 * Generic archive: categories, tags, dietary tags, authors, dates.
 *
 * @package Swad
 */

get_header();
?>

<header class="page-hero page-hero--slim">
	<div class="wrap">
		<h1 class="page-hero__title"><?php the_archive_title(); ?></h1>
		<?php the_archive_description( '<div class="page-hero__text">', '</div>' ); ?>
	</div>
</header>

<div class="wrap layout section">
	<div class="layout__main">
		<?php if ( have_posts() ) : ?>
			<div class="card-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/content', 'card' );
				endwhile;
				?>
			</div>

			<?php swad_pagination(); ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/content', 'none' ); ?>
		<?php endif; ?>
	</div>

	<?php get_sidebar(); ?>
</div>

<?php
get_footer();
