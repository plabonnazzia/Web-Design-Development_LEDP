<?php
/**
 * Archives: the job board, taxonomies, categories, dates.
 *
 * @package Kajkhoj_Starter
 */

get_header();

$is_board = is_post_type_archive( 'kajkhoj_job' ) || is_tax( array( 'kajkhoj_category', 'kajkhoj_location', 'kajkhoj_type' ) );
$found    = (int) $GLOBALS['wp_query']->found_posts;
?>

<header class="page-hero">
	<div class="wrap">
		<h1 class="page-hero__title">
			<?php
			if ( is_post_type_archive( 'kajkhoj_job' ) ) {
				esc_html_e( 'Jobs', 'kajkhoj-starter' );
			} else {
				the_archive_title();
			}
			?>
		</h1>

		<p class="page-hero__text">
			<?php
			printf(
				/* translators: %d: number of jobs. */
				esc_html( _n( '%d job open.', '%d jobs open.', $found, 'kajkhoj-starter' ) ),
				esc_html( (string) $found )
			);
			?>
			<?php if ( $is_board && function_exists( 'kajkhoj_filters_active' ) ) : ?>
				<?php echo esc_html( ' ' ); ?>
				<?php esc_html_e( 'Filters apply to this list.', 'kajkhoj-starter' ); ?>
			<?php endif; ?>
		</p>
	</div>
</header>

<div class="wrap section">
	<?php if ( $is_board && shortcode_exists( 'kajkhoj_filters' ) ) : ?>
		<?php echo do_shortcode( '[kajkhoj_filters]' ); ?>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<div class="job-list">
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
