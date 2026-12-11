<?php
/**
 * Search results.
 *
 * @package Basha
 */

get_header();

$basha_found = (int) $GLOBALS['wp_query']->found_posts;
?>

<header class="page-hero">
	<div class="wrap">
		<p class="eyebrow"><?php esc_html_e( 'Search', 'basha' ); ?></p>
		<h1 class="page-hero__title"><?php echo esc_html( '“' . get_search_query() . '”' ); ?></h1>
		<p class="page-hero__text">
			<?php
			printf(
				/* translators: %d: result count. */
				esc_html( _n( '%d result', '%d results', $basha_found, 'basha' ) ),
				esc_html( (string) $basha_found )
			);
			?>
		</p>
		<div class="page-hero__search"><?php get_search_form(); ?></div>
	</div>
</header>

<div class="wrap section">
	<?php
	if ( have_posts() ) {
		echo '<div class="card-grid card-grid--2">';

		while ( have_posts() ) {
			the_post();
			get_template_part( 'template-parts/content', 'card' );
		}

		echo '</div>';
		basha_pagination();
	} else {
		get_template_part( 'template-parts/content', 'none' );
	}
	?>
	<p class="search-tip">
		<?php esc_html_e( 'Looking for a property rather than a note? Use the property filters instead — they search price and size, which the normal search does not.', 'basha' ); ?>
		<a href="<?php echo esc_url( basha_archive_url() ); ?>"><?php esc_html_e( 'Open the listings', 'basha' ); ?></a>
	</p>
</div>

<?php
get_footer();
