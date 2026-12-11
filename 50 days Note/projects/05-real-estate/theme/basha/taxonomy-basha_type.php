<?php
/**
 * Property-type archive (Apartment, Plot…). Same grid, different heading.
 *
 * @package Basha
 */

get_header();
?>

<header class="page-hero">
	<div class="wrap">
		<p class="eyebrow"><?php esc_html_e( 'Property type', 'basha' ); ?></p>
		<h1 class="page-hero__title"><?php single_term_title(); ?></h1>
		<p class="page-hero__text">
			<?php
			printf(
				/* translators: %d: property count. */
				esc_html( _n( '%d property matches.', '%d properties match.', (int) $GLOBALS['wp_query']->found_posts, 'basha' ) ),
				(int) $GLOBALS['wp_query']->found_posts
			);
			?>
		</p>
	</div>
</header>

<div class="wrap section">
	<?php
	if ( have_posts() ) {
		echo '<div class="property-grid property-grid--cols-3">';

		while ( have_posts() ) {
			the_post();
			get_template_part( 'template-parts/card', 'property' );
		}

		echo '</div>';
		basha_pagination();
	} else {
		get_template_part( 'template-parts/content', 'none' );
	}
	?>
</div>

<?php
get_footer();
