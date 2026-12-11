<?php
/**
 * Generic archive.
 *
 * @package Basha
 */

get_header();
?>

<header class="page-hero">
	<div class="wrap">
		<h1 class="page-hero__title"><?php the_archive_title(); ?></h1>
		<?php the_archive_description( '<div class="page-hero__text">', '</div>' ); ?>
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
</div>

<?php
get_footer();
