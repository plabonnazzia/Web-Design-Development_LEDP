<?php
/**
 * The doctors index.
 *
 * @package Sheba
 */

get_header();
?>

<header class="page-hero">
	<div class="wrap">
		<p class="eyebrow"><?php esc_html_e( 'The team', 'sheba' ); ?></p>
		<?php
		$sheba_pt    = get_post_type_object( 'sheba_doctor' );
		$sheba_label = ( $sheba_pt && ! empty( $sheba_pt->labels->archives ) ) ? $sheba_pt->labels->archives : __( 'Doctors', 'sheba' );
		?>
		<h1 class="page-hero__title"><?php echo esc_html( $sheba_label ); ?></h1>
		<p class="page-hero__text">
			<?php esc_html_e( 'Filter by department, then look at the next free slot on each card. Everything here is demo content.', 'sheba' ); ?>
		</p>
	</div>
</header>

<div class="wrap section">
	<?php if ( shortcode_exists( 'sheba_doctors' ) ) : ?>
		<?php echo do_shortcode( '[sheba_doctors count="24" columns="3"]' ); ?>
	<?php elseif ( have_posts() ) : ?>
		<div class="card-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', 'doctor' );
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
