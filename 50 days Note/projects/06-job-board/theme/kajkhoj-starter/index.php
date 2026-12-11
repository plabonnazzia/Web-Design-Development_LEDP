<?php
/**
 * The loop, and the fallback for everything else.
 *
 * @package Kajkhoj_Starter
 */

get_header();
?>

<div class="wrap layout">
	<div class="layout__main">
		<?php if ( is_home() && ! is_front_page() ) : ?>
			<header class="page-head">
				<h1 class="page-head__title"><?php single_post_title(); ?></h1>
			</header>
		<?php endif; ?>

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

	<?php get_sidebar(); ?>
</div>

<?php
get_footer();
