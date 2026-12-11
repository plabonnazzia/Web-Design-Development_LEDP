<?php
/**
 * The work index (/work/).
 *
 * Uses the same grid shortcode as the front page — one implementation, two
 * entry points. The filter chips are links, so ?skill=css is shareable and works
 * with JavaScript disabled.
 *
 * @package Folio
 */

get_header();
?>

<header class="page-hero">
	<div class="wrap">
		<p class="eyebrow"><?php esc_html_e( 'Portfolio', 'folio' ); ?></p>

		<?php
		$folio_pt    = get_post_type_object( 'folio_project' );
		$folio_label = ( $folio_pt && ! empty( $folio_pt->labels->archives ) ) ? $folio_pt->labels->archives : __( 'Work', 'folio' );
		?>
		<h1 class="page-hero__title"><?php echo esc_html( $folio_label ); ?></h1>

		<p class="page-hero__text">
			<?php esc_html_e( 'Every project here is a demo built for this course — the clients are fictional, the code is not. Each card opens a case study with the brief, the build and what went wrong.', 'folio' ); ?>
		</p>
	</div>
</header>

<div class="wrap section" id="work">
	<?php if ( shortcode_exists( 'folio_grid' ) ) : ?>
		<?php echo do_shortcode( '[folio_grid count="60" columns="3"]' ); ?>
	<?php elseif ( have_posts() ) : ?>
		<div class="work-grid work-grid--cols-3">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', 'project' );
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
