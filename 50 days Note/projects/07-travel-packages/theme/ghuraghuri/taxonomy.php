<?php
/**
 * Region and trip-style archives: a short intro, then the archive loop.
 *
 * @package Ghuraghuri
 */

get_header();

$gh_term = get_queried_object();
?>

<header class="page-hero">
	<div class="wrap">
		<p class="crumbs">
			<a href="<?php echo esc_url( ghuraghuri_tours_url() ); ?>"><?php esc_html_e( 'Tours', 'ghuraghuri' ); ?></a>
			<span aria-hidden="true">/</span>
			<span><?php echo esc_html( $gh_term instanceof WP_Term ? $gh_term->name : '' ); ?></span>
		</p>
		<h1 class="page-hero__title"><?php echo esc_html( $gh_term instanceof WP_Term ? $gh_term->name : '' ); ?></h1>
		<?php if ( $gh_term instanceof WP_Term && '' !== $gh_term->description ) : ?>
			<p class="page-hero__text"><?php echo esc_html( $gh_term->description ); ?></p>
		<?php endif; ?>
	</div>
</header>

<div class="wrap section">
	<?php if ( shortcode_exists( 'ghuraghuri_filters' ) ) : ?>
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
