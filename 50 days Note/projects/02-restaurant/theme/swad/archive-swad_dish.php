<?php
/**
 * The menu archive (/menu/).
 *
 * Unlike archive.php this page is not a feed of articles: it is the restaurant's
 * menu, grouped into its sections, with the full shortcode doing the grouping.
 * The loop is still here for the "nothing yet" case and for pagination.
 *
 * @package Swad
 */

get_header();
?>

<header class="page-hero page-hero--slim">
	<div class="wrap">
		<p class="section__eyebrow"><?php esc_html_e( 'Our kitchen', 'swad' ); ?></p>
		<?php
		// The page is the restaurant's menu. "Dishes" (the CPT plural) is the
		// wrong word here, so the archive label is used instead.
		$swad_pt    = get_post_type_object( 'swad_dish' );
		$swad_label = ( $swad_pt && ! empty( $swad_pt->labels->archives ) )
			? $swad_pt->labels->archives
			: __( 'Menu', 'swad' );
		?>
		<h1 class="page-hero__title"><?php echo esc_html( $swad_label ); ?></h1>
		<p class="page-hero__text">
			<?php esc_html_e( 'Prices in taka, VAT included. Dishes marked sold out were finished in today’s service — ask the waiter, we sometimes have one more.', 'swad' ); ?>
		</p>
	</div>
</header>

<div class="wrap section">
	<?php if ( shortcode_exists( 'swad_menu' ) ) : ?>
		<?php echo do_shortcode( '[swad_menu limit="200"]' ); ?>
	<?php elseif ( have_posts() ) : ?>
		<div class="card-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', 'dish' );
			endwhile;
			?>
		</div>

		<?php swad_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</div>

<?php
get_footer();
