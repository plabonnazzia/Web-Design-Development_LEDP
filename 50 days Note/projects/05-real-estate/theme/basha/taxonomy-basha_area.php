<?php
/**
 * Area archive — the taxonomy's own listing page.
 *
 * @package Basha
 */

get_header();

$basha_term = get_queried_object();
?>

<header class="page-hero">
	<div class="wrap">
		<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'basha' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'basha' ); ?></a>
			<span aria-hidden="true">/</span>
			<a href="<?php echo esc_url( basha_archive_url() ); ?>"><?php esc_html_e( 'Properties', 'basha' ); ?></a>
		</nav>

		<p class="eyebrow"><?php esc_html_e( 'Area', 'basha' ); ?></p>
		<h1 class="page-hero__title"><?php single_term_title(); ?></h1>

		<?php if ( $basha_term instanceof WP_Term && '' !== $basha_term->description ) : ?>
			<div class="page-hero__text"><?php echo wp_kses_post( wpautop( $basha_term->description ) ); ?></div>
		<?php endif; ?>

		<p class="page-hero__text">
			<?php
			printf(
				/* translators: %d: property count. */
				esc_html( _n( '%d property in this area.', '%d properties in this area.', (int) $GLOBALS['wp_query']->found_posts, 'basha' ) ),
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
