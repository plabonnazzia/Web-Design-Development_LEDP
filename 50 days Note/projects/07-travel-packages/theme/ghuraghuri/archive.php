<?php
/**
 * The tour board and its taxonomy archives.
 *
 * @package Ghuraghuri
 */

get_header();

$is_board = is_post_type_archive( 'ghuraghuri_package' ) || is_tax( array( 'ghuraghuri_region', 'ghuraghuri_style' ) );
$found    = (int) $GLOBALS['wp_query']->found_posts;
$notice   = ghuraghuri_mod( 'ghuraghuri_notice', '' );
?>

<header class="page-hero">
	<div class="wrap">
		<h1 class="page-hero__title">
			<?php
			if ( is_post_type_archive( 'ghuraghuri_package' ) ) {
				esc_html_e( 'Tours', 'ghuraghuri' );
			} else {
				the_archive_title();
			}
			?>
		</h1>

		<p class="page-hero__text">
			<?php
			printf(
				/* translators: %d: number of tours. */
				esc_html( _n( '%d trip on the calendar.', '%d trips on the calendar.', $found, 'ghuraghuri' ) ),
				esc_html( (string) $found )
			);
			?>
		</p>
	</div>
</header>

<div class="wrap section">
	<?php if ( '' !== $notice ) : ?>
		<div class="notice notice--inline"><p><?php echo esc_html( $notice ); ?></p></div>
	<?php endif; ?>

	<?php if ( $is_board && shortcode_exists( 'ghuraghuri_filters' ) ) : ?>
		<?php echo do_shortcode( '[ghuraghuri_filters]' ); ?>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<div class="tour-grid tour-grid--cols-3">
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
