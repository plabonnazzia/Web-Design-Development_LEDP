<?php
/**
 * The listings archive: filters in the sidebar, the grid from the main query.
 *
 * @package Basha
 */

get_header();

$basha_filters = function_exists( 'basha_core_read_filters' ) ? basha_core_read_filters() : array();
$basha_total   = (int) $GLOBALS['wp_query']->found_posts;
?>

<header class="page-hero">
	<div class="wrap">
		<nav class="crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'basha' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'basha' ); ?></a>
			<span aria-hidden="true">/</span>
			<span aria-current="page"><?php esc_html_e( 'Properties', 'basha' ); ?></span>
		</nav>

		<h1 class="page-hero__title"><?php esc_html_e( 'Properties', 'basha' ); ?></h1>

		<p class="page-hero__text">
			<?php
			printf(
				/* translators: %d: result count. */
				esc_html( _n( '%d property matches.', '%d properties match.', $basha_total, 'basha' ) ),
				esc_html( (string) $basha_total )
			);

			if ( function_exists( 'basha_core_filters_active' ) && basha_core_filters_active( $basha_filters ) ) {
				echo ' ';
				esc_html_e( 'Filters are active — clear them to see everything.', 'basha' );
			}
			?>
		</p>
	</div>
</header>

<div class="wrap listing-layout section">
	<div class="listing-layout__main">
		<?php
		// A price sort over a mixed set compares a ৳18,000 monthly rent with a
		// ৳3.8 crore sale price. Say so rather than pretend it is meaningful.
		$basha_price_sort = in_array( $basha_filters['sort'] ?? 'newest', array( 'price-asc', 'price-desc' ), true );
		$basha_no_purpose = '' === ( $basha_filters['purpose'] ?? '' );

		if ( $basha_price_sort && $basha_no_purpose ) :
			?>
			<div class="notice notice--info">
				<p><?php esc_html_e( 'You are sorting sale prices and monthly rents in one list. Pick "For sale" or "For rent" to compare like with like.', 'basha' ); ?></p>
			</div>
			<?php
		endif;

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

	<aside class="listing-layout__side" aria-label="<?php esc_attr_e( 'Filter properties', 'basha' ); ?>">
		<?php if ( shortcode_exists( 'basha_search' ) ) : ?>
			<?php echo do_shortcode( '[basha_search title="' . esc_attr__( 'Filter', 'basha' ) . '" compact="1"]' ); ?>
		<?php endif; ?>

		<?php get_sidebar(); ?>
	</aside>
</div>

<?php
get_footer();
