<?php
/**
 * Generic archive (categories, departments, dates).
 *
 * @package Sheba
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
