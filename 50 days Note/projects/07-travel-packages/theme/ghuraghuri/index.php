<?php
/**
 * The blog index and the ultimate fallback.
 *
 * @package Ghuraghuri
 */

get_header();
?>

<div class="wrap section">
	<?php if ( is_home() && ! is_front_page() ) : ?>
		<h1 class="page-title"><?php single_post_title(); ?></h1>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<div class="post-list">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', 'ghuraghuri_package' === get_post_type() ? 'package' : '' );
			endwhile;
			?>
		</div>
		<?php ghuraghuri_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</div>

<?php
get_footer();
